<?php

namespace App\Console\Commands;

use App\Enums\TranslationStatus;
use App\Models\Partner;
use Illuminate\Database\Eloquent\Model;
use App\Models\Pillar;
use App\Services\Content\ContentCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * تحديث المحتوى بعد كتيّب «حصاد 2026» (2026-12-02):
 *
 * ١. التسمية: «التجمع» ← «الائتلاف» في كلّ نصّ عربي في القاعدة (ومفاتيح نصوص
 *    الواجهة). يُستبدل الاسم وحده: المعرَّف بأل أو لل (مع و/ف/ب/ك قبلها)،
 *    والمجرّد قبل «متحدون» فقط — فيبقى الفعل («برامج تجمع بين…») و«التجمعات»
 *    (الحشود) كما هما. «ائتلاف» مذكّر كـ«تجمع» فلا يتغيّر ما حوله.
 *
 * ٢. الحقول المحجوزة («بانتظار اعتماد الائتلاف») التي في الكتيّب نصّها:
 *    تُملأ بنصّ الكتيّب حرفياً، وما كان فيه نصّ لا يُمسّ (قد يكون محرَّراً من
 *    اللوحة). ما لا نصّ له في الكتيّب يبقى محجوزاً — لا يُخترع.
 *
 * آمن للتكرار: التشغيل الثاني لا يجد ما يغيّره.
 */
final class ApplyIetilaf extends Command
{
    protected $signature = 'content:ietilaf {--dry-run : اعرض ما سيتغيّر دون كتابة}';

    protected $description = 'استبدل «التجمع» بـ«الائتلاف» واملأ الحقول المحجوزة من كتيّب حصاد 2026';

    /** جداول لا نصّ تحريري فيها، أو نصّها من الزوّار لا من الائتلاف */
    private const SKIP = [
        'migrations', 'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'media', 'contact_messages', 'translations',
    ];

    /** الدور في الائتلاف — العنوان الفرعي لكلّ مؤسسة في صفحتي «مؤسسات الائتلاف» (8–9) */
    private const PARTNER_ROLES = [
        'sufaraa' => 'الدعوة والعلم الشرعي',
        'basaer' => 'التعليم الشرعي',
        'itqan' => 'القرآن وعلومه',
        'wahat' => 'الرعاية الاجتماعية والتمكين النسائي',
        'saed' => 'الإغاثة والتنمية البشرية',
        'hamad' => 'الرعاية الصحية',
    ];

    /**
     * التعريف الدائم بالمجال — مصوغ بعربية تحريرية من مادّة الكتيّب نفسها
     * (2026-12-02، بطلب صاحب المشروع): لا رقم ولا واقعة خارج الكتيّب.
     * المصادر: الإغاثي ص 28 · التعليم الهدف 05 · النسائي ص 24 والأهداف 06
     * و08 و09 · الإعلام ص 38 · الصحة الهدف 07 وص 34.
     */
    private const PILLAR_DEFINITIONS = [
        'relief' => 'يتصدّى هذا القطاع للحاجات العاجلة التي تمسّ حياة الناس كلّ يوم؛ فيُنفّذ برامج الإطعام، ويوفّر المياه العذبة والسقيا والرغيف الخيري، ويقدّم المساعدات النقدية المباشرة والإيواء العاجل، ويلبّي احتياجات الأطفال، ويوزّع السلال الغذائية وسلال الخضار الطازجة.',
        'education' => 'يتصدّى هذا القطاع لآثار التجهيل والتسرّب المدرسي التي تتهدّد الجيل، فيُطلق مبادرات تعليمية متكاملة، ويُنشئ مراكز وبيئات تعليمية وتربوية بديلة ومستدامة؛ صونًا لحقّ الأبناء في التعلّم، وغرسًا للقيم في نفوسهم.',
        'women' => 'يُعنى هذا القطاع بالمرأة والفتاة، فيخصّهنّ ببرامج تجمع بين بناء الوعي وتعزيز القيم والتأهيل، ويحرص على أن تبقى صلتهنّ بالتعلّم موصولة، ويمتدّ عطاؤه إلى رعاية الأيتام وأسرهم، وتقديم الدعم النفسي للأمهات والأطفال.',
        'media' => 'يحمل هذا المكتب رسالة التوثيق والإبراز؛ إذ تُسهم المنصات الإلكترونية والأرشفة والأنظمة الإدارية والإنتاج الإعلامي في ضمان استمرارية العمل، وتيسير متابعته، وإيصال نتائجه إلى الجمهور والشركاء.',
        'health' => 'يقدّم هذا القطاع رعاية صحية متكاملة للمرضى، ولا سيّما الجرحى والمتضرّرين من الحرب، عبر ما يقدّمه مركز الحمد الطبي من خدمات صحية متخصّصة ومساندة مجتمعية.',
    ];

    /** الترجمات بالمستوى نفسه — تُكتب «بانتظار المراجعة» ليعتمدها المدير من اللوحة */
    private const TRANSLATIONS = [
        'partners' => [
            'sufaraa' => ['en' => 'Islamic outreach and religious scholarship', 'tr' => "Davet ve şer'î ilimler"],
            'basaer' => ['en' => 'Islamic legal education', 'tr' => "Şer'î eğitim"],
            'itqan' => ['en' => "The Qur'an and its sciences", 'tr' => "Kur'an ve ilimleri"],
            'wahat' => ['en' => "Social care and women's empowerment", 'tr' => 'Sosyal bakım ve kadının güçlendirilmesi'],
            'saed' => ['en' => 'Relief and human development', 'tr' => 'Yardım ve insani kalkınma'],
            'hamad' => ['en' => 'Healthcare', 'tr' => 'Sağlık hizmetleri'],
        ],
        'pillars' => [
            'relief' => [
                'en' => "This sector meets the urgent needs that touch people's lives every day. It runs feeding programmes, supplies fresh drinking water and charitable bread, provides direct cash assistance and emergency shelter, meets children's needs, and distributes food parcels and baskets of fresh vegetables.",
                'tr' => 'Bu sektör, insanların gündelik hayatına dokunan acil ihtiyaçlara karşılık verir: beslenme programları yürütür, temiz içme suyu ve hayır ekmeği sağlar, doğrudan nakdî yardım ve acil barınma sunar, çocukların ihtiyaçlarını karşılar; gıda kolileri ile taze sebze sepetleri dağıtır.',
            ],
            'education' => [
                'en' => "This sector confronts the loss of learning and the school dropout that threaten a whole generation. It launches integrated educational initiatives and builds alternative, sustainable centres and learning environments — safeguarding children's right to an education and instilling lasting values.",
                'tr' => 'Bu sektör, bütün bir nesli tehdit eden eğitimsizlik ve okul terkinin etkileriyle mücadele eder. Bütüncül eğitim girişimleri başlatır; alternatif ve sürdürülebilir eğitim merkezleri ile öğrenme ortamları kurar. Böylece çocukların eğitim hakkını korur ve onlara kalıcı değerler kazandırır.',
            ],
            'women' => [
                'en' => 'This sector is devoted to women and girls, offering programmes that bring together awareness-building, the strengthening of values and practical training, while keeping their bond with learning unbroken. Its care reaches orphans and their families, and extends psychological support to mothers and children.',
                'tr' => 'Bu sektör kadınlara ve genç kızlara adanmıştır; bilinç inşasını, değerlerin güçlendirilmesini ve mesleki yetkinleştirmeyi bir araya getiren programlar sunar ve onların öğrenmeyle bağının kopmamasını gözetir. Hizmeti yetimleri ve ailelerini kapsar; annelere ve çocuklara psikolojik destek de sağlar.',
            ],
            'media' => [
                'en' => 'This office carries the mission of documenting and showcasing the work. Its digital platforms, archiving, management systems and media production secure continuity, make the work easier to follow, and bring its results to the public and to partners.',
                'tr' => 'Bu ofis, çalışmaları belgeleme ve görünür kılma görevini üstlenir. Dijital platformlar, arşivleme, yönetim sistemleri ve medya üretimi işin sürekliliğini güvence altına alır, takibini kolaylaştırır ve sonuçlarını kamuoyuna ve ortaklara ulaştırır.',
            ],
            'health' => [
                'en' => 'This sector provides comprehensive healthcare to patients — above all the wounded and those harmed by the war — through the specialised health services and community support of Al-Hamd Medical Centre.',
                'tr' => "Bu sektör, başta yaralılar ve savaştan zarar görenler olmak üzere hastalara kapsamlı sağlık hizmeti sunar; bunu El-Hamd Tıp Merkezi'nin uzmanlaşmış sağlık hizmetleri ve toplumsal desteğiyle gerçekleştirir.",
            ],
        ],
    ];

    /**
     * تعديلات صاحب المشروع (2026-12-02) على ما كُتب سابقاً: تُطبَّق حيث تبقى
     * القيمة القديمة كما هي — المحرَّر من اللوحة لا يُمسّ.
     * [slug, الحقل, ['ar'|'en'|'tr' => [القديم, الجديد]]]
     */
    private const PARTNER_EDITS = [
        // الاسم أُعيد إلى أصله بطلب صاحب المشروع (تراجعٌ عن تعديلٍ سابق في اليوم نفسه)
        ['saed', 'name', [
            'ar' => ['جمعية ساعد للإغاثة والتنمية البشرية', 'جمعية ساعد للتنمية البشرية'],
            'en' => ['Saed Society for Relief and Human Development', 'Saed Society for Human Development'],
            'tr' => ['Sâid Yardım ve İnsani Kalkınma Derneği', 'Sâid İnsani Kalkınma Derneği'],
        ]],
        ['saed', 'role', [
            'ar' => ['الإغاثة والرعاية', 'الإغاثة والتنمية البشرية'],
            'en' => ['Relief and care', 'Relief and human development'],
            'tr' => ['Yardım ve bakım', 'Yardım ve insani kalkınma'],
        ]],
        ['itqan', 'role', [
            'ar' => ['القرآن الكريم وعلومه', 'القرآن وعلومه'],
            'en' => ["The Holy Qur'an and its sciences", "The Qur'an and its sciences"],
            'tr' => ["Kur'an-ı Kerim ve ilimleri", "Kur'an ve ilimleri"],
        ]],
    ];

    /** نصّ الكتيّب الحرفي الذي كتبه التشغيل الأول — يُستبدل بالمصوغ ما دام لم يُحرَّر من اللوحة */
    private const PILLAR_DEFINITIONS_V1 = [
        'relief' => 'تنفيذ برامج الإطعام، وتوفير المياه العذبة والسقيا، والرغيف الخيري، والمساعدات النقدية المباشرة، والإيواء العاجل، واحتياجات الأطفال، والسلال الغذائية وسلال الخضار الطازجة.',
        // ص 7، الهدف 05
        'education' => 'مواجهة آثار تجهيل الجيل والتسرب المدرسي عبر مبادرات تعليمية تكاملية، وإنشاء مراكز وبيئات تعليمية وتربوية بديلة ومستدامة.',
        // ص 24، جمعية واحة الأسرة
        'women' => 'وتبرز أهمية هذا المحور في استهداف النساء والفتيات ببرامج تجمع بين بناء الوعي، وتعزيز القيم، والتأهيل، واستدامة الصلة التعليمية.',
        // ص 38، الحوكمة والتحول الرقمي
        'media' => 'المنصات الإلكترونية والأرشفة والأنظمة الإدارية والإنتاج الإعلامي تدعم الاستمرارية، وتحسن قابلية المتابعة وإبراز النتائج.',
        // ص 7، الهدف 07
        'health' => 'تقديم الرعاية الصحية الكاملة للمرضى وخاصة الجرحى المتضررين من الحرب.',
    ];

    private const LETTER = '[\x{0620}-\x{064A}\x{066E}-\x{06D3}]';

    public static function rename(string $s): string
    {
        $l = self::LETTER;
        $s = (string) preg_replace_callback(
            "/(?<!{$l})([وفبك]?)(ال|لل)تجم\x{0651}?ع(?!{$l})/u",
            fn (array $m) => $m[1].($m[2] === 'لل' ? 'للائتلاف' : 'الائتلاف'),
            $s,
        );

        return (string) preg_replace("/(?<!{$l})تجم\x{0651}?ع(?=\s*[\"«']?\s*متحدون)/u", 'ائتلاف', $s);
    }

    public function handle(ContentCache $cache): int
    {
        $dry = (bool) $this->option('dry-run');
        $renamed = 0;
        $filled = 0;

        $run = function () use (&$renamed, &$filled, $dry): void {
            $renamed = $this->renameEverywhere($dry);
            $filled = $this->fillPending($dry) + $this->applyEdits($dry) + $this->fixTypos($dry);
        };

        if ($dry) {
            $run();
        } else {
            $cache->batch(fn () => DB::transaction($run));
        }

        $this->info(($dry ? '[معاينة] ' : '✓ ')."«التجمع» ← «الائتلاف»: {$renamed} حقلاً · حقول محجوزة مُلئت: {$filled}");

        return self::SUCCESS;
    }

    private function renameEverywhere(bool $dry): int
    {
        $count = 0;
        foreach (Schema::getTables() as $t) {
            $table = $t['name'];
            if (in_array($table, self::SKIP, true) || ! Schema::hasColumn($table, 'id')) {
                continue;
            }
            $cols = collect(Schema::getColumns($table))
                ->filter(fn (array $c) => preg_match('/char|text|json/i', $c['type_name']))
                ->pluck('name')->all();
            if ($cols === []) {
                continue;
            }

            $rows = DB::table($table)->where(function ($q) use ($cols): void {
                foreach ($cols as $c) {
                    $q->orWhere($c, 'like', '%تجم%');
                }
            })->get(['id', ...$cols]);

            foreach ($rows as $row) {
                $changes = [];
                foreach ($cols as $c) {
                    $v = $row->{$c};
                    if (is_string($v) && ($n = self::rename($v)) !== $v) {
                        $changes[$c] = $n;
                    }
                }
                if ($changes === []) {
                    continue;
                }
                $count += count($changes);
                foreach ($changes as $c => $n) {
                    $this->line("  {$table}#{$row->id}.{$c}");
                }
                if (! $dry) {
                    DB::table($table)->where('id', $row->id)->update($changes);
                }
            }
        }

        return $count;
    }

    private function fillPending(bool $dry): int
    {
        $count = 0;
        foreach (self::PARTNER_ROLES as $slug => $role) {
            $p = Partner::query()->where('slug', $slug)->first();
            if (! $p) {
                continue;
            }
            if (blank($p->role)) {
                $this->line("  الدور: {$p->name} ← {$role}");
                $count++;
                if (! $dry) {
                    $p->update(['role' => $role]);
                }
            }
            $count += $this->translate($p, 'role', self::TRANSLATIONS['partners'][$slug] ?? [], $dry);
        }
        foreach (self::PILLAR_DEFINITIONS as $slug => $def) {
            $p = Pillar::query()->where('slug', $slug)->first();
            if (! $p) {
                continue;
            }
            // فارغ، أو ما زال نصّ التشغيل الأول كما هو (لم يُحرَّر من اللوحة)
            $current = trim(strip_tags((string) $p->definition));
            if ($current === '' || $current === self::PILLAR_DEFINITIONS_V1[$slug]) {
                $this->line("  التعريف: {$slug}");
                $count++;
                if (! $dry) {
                    $p->update(['definition' => $def]);
                }
            }
            $count += $this->translate($p, 'definition', self::TRANSLATIONS['pillars'][$slug] ?? [], $dry);
        }

        return $count;
    }

    /**
     * أخطاء إدخال رُصدت في الموقع المنشور (2026-12-04):
     *  · الهاتف بـ«+» في آخره («905530827711+») — كُتب في حقل من اليمين؛
     *    رابط tel: به لا يتّصل. تُنقل «+» إلى أوّله.
     *  · «motahedoonfor Gaza Coalition» بلا مسافة في اسم الائتلاف المترجَم،
     *    ومنه إلى عنوان الصفحة ورسالة واتساب الجاهزة (تأخذ الاسم مكان :org)،
     *    وتهجئات الاسم اللاتيني المختلفة — كلّها إلى «Motahedoon» (spellName).
     */
    /** مرشّح أوّلي سريع في SQL؛ الحسم لـspellName */
    private const NAME_LIKE = ['%utahid%', '%otahid%', '%utahed%', '%otahed%', '%otahedd%'];

    /**
     * تهجئة الاسم اللاتيني الموحّدة «Motahedoon» (بطلب صاحب المشروع 2026-12-04،
     * على نطاق motahedoon.ps): Mutahidoon وmotahidoon وMutahedoon وmotaheddon…
     * و«motahedoonfor» الملتصقة تُفكّ إلى «Motahedoon for». الاسم وحده يُمسّ:
     * ما كان جزءاً من مسار أو رابط أو بريد (mutahidoon-mark.png، motahedoon.ps)
     * يبقى كما هو — تغييره يكسر الصور والروابط.
     */
    public static function spellName(string $v): string
    {
        return (string) preg_replace_callback(
            '/(?<![\w\/\-.@])[Mm][ou]ta?h[ie]d+[ou]+n(for)?(?![\w\-.@\/])/u',
            fn (array $m) => isset($m[1]) && $m[1] !== '' ? 'Motahedoon for' : 'Motahedoon',
            $v,
        );
    }

    private function fixTypos(bool $dry): int
    {
        $n = 0;
        $s = DB::table('site_settings')->first();
        if ($s && is_string($s->contact_phone) && preg_match('/^\s*([^+]*?)\s*\+\s*$/u', $s->contact_phone, $m) && $m[1] !== '') {
            $fixed = '+'.$m[1];
            $this->line("  الهاتف: {$s->contact_phone} ← {$fixed}");
            $n++;
            if (! $dry) {
                DB::table('site_settings')->where('id', $s->id)->update(['contact_phone' => $fixed]);
            }
        }

        // الترجمات، ونصوص إعدادات الموقع (ومنها نصّ واتساب إن حُفظ في القاعدة)
        foreach (DB::table('translations')->where(function ($q): void {
            foreach (self::NAME_LIKE as $like) {
                $q->orWhere('value', 'like', $like);
            }
        })->get(['id', 'value']) as $t) {
            if (! is_string($t->value) || ($fixed = self::spellName($t->value)) === $t->value) {
                continue;
            }
            $this->line("  تهجئة الاسم: translations#{$t->id}");
            $n++;
            if (! $dry) {
                DB::table('translations')->where('id', $t->id)->update(['value' => $fixed]);
            }
        }
        if ($s) {
            $cols = collect(Schema::getColumns('site_settings'))
                ->filter(fn (array $c) => preg_match('/char|text|json/i', $c['type_name']))->pluck('name');
            $changes = [];
            foreach ($cols as $c) {
                $v = $s->{$c} ?? null;
                if (is_string($v) && ($fixed = self::spellName($v)) !== $v) {
                    $changes[$c] = $fixed;
                }
            }
            if ($changes !== []) {
                $this->line('  تهجئة الاسم: site_settings.'.implode(', ', array_keys($changes)));
                $n += count($changes);
                if (! $dry) {
                    DB::table('site_settings')->where('id', $s->id)->update($changes);
                }
            }
        }

        return $n;
    }

    private function applyEdits(bool $dry): int
    {
        $n = 0;
        foreach (self::PARTNER_EDITS as [$slug, $field, $byLocale]) {
            $p = Partner::query()->where('slug', $slug)->first();
            if (! $p) {
                continue;
            }
            foreach ($byLocale as $locale => [$old, $new]) {
                if ($locale === 'ar') {
                    if ($p->{$field} !== $old) {
                        continue;
                    }
                    $this->line("  تعديل: {$slug}.{$field} ← {$new}");
                    $n++;
                    if (! $dry) {
                        $p->update([$field => $new]);
                    }

                    continue;
                }
                $t = $p->translations()->where('field', $field)->where('locale', $locale)->where('value', $old)->first();
                if (! $t) {
                    continue;
                }
                $this->line("  تعديل {$locale}: {$slug}.{$field}");
                $n++;
                if (! $dry) {
                    $t->update(['value' => $new]);
                }
            }
        }

        return $n;
    }

    /** يكتب الترجمة الناقصة وحدها — الموجودة (آلية أو محرَّرة) لا تُمسّ. @param array<string,string> $byLocale */
    private function translate(Model $model, string $field, array $byLocale, bool $dry): int
    {
        $n = 0;
        foreach ($byLocale as $locale => $value) {
            $exists = $model->translations()->where('field', $field)->where('locale', $locale)
                ->whereNotNull('value')->where('value', '!=', '')->exists();
            if ($exists) {
                continue;
            }
            $this->line("  ترجمة {$locale}: {$model->slug}.{$field}");
            $n++;
            if (! $dry) {
                $model->translations()->updateOrCreate(
                    ['field' => $field, 'locale' => $locale],
                    ['value' => $value, 'status' => TranslationStatus::Pending],
                );
            }
        }

        return $n;
    }
}
