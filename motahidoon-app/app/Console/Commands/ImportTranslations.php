<?php

namespace App\Console\Commands;

use App\Services\Content\ContentCache;
use App\Services\Content\TranslationImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use JsonException;

/**
 * يستورد الترجمات من ملفات resources/content/translations/{locale}.json.
 *
 * ملفّ لكلّ لغة، وكلّها بالشكل نفسه (شكل طبقة الترجمة site.{en,tr}.json):
 * تُضاف ترجمة جديدة بتعديل الملفّ ورفعه ثم تشغيل الأمر — لا يُستبدل ملفّ PHP.
 *
 * يكتب الناقص وحده بحالة machine (غير معتمدة حتى تُراجَع في اللوحة)، ولا يمسّ
 * ترجمة موجودة — ولو حُرّرت من اللوحة — إلا مع --force. آمن للتكرار.
 */
final class ImportTranslations extends Command
{
    protected $signature = 'content:translations
        {locale?* : اللغات المستوردة (en tr)؛ الافتراضي كلّ ملفّات المجلّد}
        {--force : استبدال الترجمات الموجودة بما في الملفّات}
        {--dry-run : اعرض ما سيُكتب دون حفظ}';

    protected $description = 'استورد الترجمات من resources/content/translations/{locale}.json';

    public function handle(TranslationImporter $importer, ContentCache $cache): int
    {
        $dir = resource_path('content/translations');
        $locales = $this->argument('locale') ?: array_map(
            fn (string $f) => basename($f, '.json'),
            glob("{$dir}/*.json") ?: [],
        );
        if ($locales === []) {
            $this->error("لا ملفّات ترجمة في {$dir}");

            return self::FAILURE;
        }

        $files = [];
        foreach ($locales as $locale) {
            if (! in_array($locale, ['en', 'tr'], true)) {
                $this->error("لغة غير مدعومة: {$locale} (المدعوم: en tr — العربية هي الأصل)");

                return self::FAILURE;
            }
            $path = "{$dir}/{$locale}.json";
            try {
                $files[$locale] = json_decode((string) @file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $this->error("{$path}: ملفّ مفقود أو JSON غير صالح — {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        $force = (bool) $this->option('force');
        $dry = (bool) $this->option('dry-run');
        $results = [];

        $cache->batch(function () use ($files, $importer, $force, $dry, &$results): void {
            DB::beginTransaction();
            try {
                foreach ($files as $locale => $t) {
                    $results[$locale] = $importer->import($locale, $t, onlyMissing: ! $force);
                }
                $dry ? DB::rollBack() : DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        });

        foreach ($results as $locale => $c) {
            $this->info(sprintf('%s %s: %d ترجمة %s، %d موجودة تُركت.',
                $dry ? '(تجربة)' : '✓', $locale, $c['written'], $dry ? 'ستُكتب' : 'كُتبت', $c['skipped']));
        }
        if (! $force && array_sum(array_column($results, 'skipped')) > 0) {
            $this->line('لاستبدال الموجودة بما في الملفّات: أضف --force');
        }

        return self::SUCCESS;
    }
}
