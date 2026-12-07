<?php

namespace App\Services;

use App\Http\Middleware\SetLocale;

/**
 * وسوم الرأس، تُرسَم خادمياً في قالب site.blade.php.
 *
 * الوصف العربي منقول حرفياً عن index.html الثابت. في اللغات الأخرى
 * يُستعمل شعار الائتلاف المترجَم بدل الوصف العربي — فقاعدة «لا خلط
 * للّغات» تسري على وسوم الرأس كما تسري على المتن.
 */
final class BuildMeta
{
    private const AR_DESCRIPTION = 'ائتلاف متحدون من أجل غزة: مظلة تضم مؤسسات خيرية ودعوية وتعليمية عاملة في قطاع غزة. المؤسسات الشريكة ومجالات العمل والتقارير الدورية.';

    private const OG_LOCALE = ['ar' => 'ar_AR', 'en' => 'en_US', 'tr' => 'tr_TR'];

    public function __construct(private readonly SiteContent $content) {}

    /**
     * @param  array{type?: string, publishedAt?: ?string, jsonLd?: ?array<string, mixed>}  $extra
     * @return array<string,mixed>
     */
    public function __invoke(
        ?string $pageTitle = null,
        ?string $description = null,
        ?string $image = null,
        array $extra = [],
    ): array {
        $locale = app()->getLocale();
        $org = $this->content->get('org');
        $name = $org['name'];
        $cleanDesc = $description !== null && trim($description) !== ''
            ? mb_strimwidth(trim(strip_tags($description)), 0, 200, '…')
            : ($locale === 'ar' ? self::AR_DESCRIPTION : $org['tagline']);
        $cleanImg = $image !== null && trim($image) !== ''
            ? ltrim($image, '/')
            : $org['logoFull'];

        return [
            'lang'        => $locale,
            'dir'         => $locale === 'ar' ? 'rtl' : 'ltr',
            'type'        => $extra['type'] ?? 'website',
            'title'       => $pageTitle ? "{$pageTitle} — {$name}" : $name,
            'description' => $cleanDesc,
            'image'       => $cleanImg,
            'ogLocale'    => self::OG_LOCALE[$locale] ?? 'ar_AR',
            'publishedAt' => $extra['publishedAt'] ?? null,
            'jsonLd'      => $extra['jsonLd'] ?? null,
            'canonical'   => url()->current().'?lang='.$locale,
            'alternates'  => collect(SetLocale::LOCALES)
                ->mapWithKeys(fn (string $c) => [$c => url()->current().'?lang='.$c])
                ->all(),
        ];
    }
}

