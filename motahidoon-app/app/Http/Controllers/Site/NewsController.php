<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\BuildMeta;
use App\Services\NewsFeed;
use App\Services\SiteContent;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class NewsController extends Controller
{
    public function index(NewsFeed $feed, BuildMeta $meta, SiteContent $content): Response
    {
        $items = $feed->all();

        $pillars = collect($items)
            ->pluck('pillar')
            ->filter()
            ->unique('slug')
            ->values()
            ->all();

        return Inertia::render('News', [
            'items' => array_map(fn (array $item) => collect($item)->except(['body', 'images'])->all(), $items),
            'pillars' => $pillars,
        ])->withViewData([
            'meta' => $meta($content->ui()['الأخبار'] ?? 'الأخبار'),
        ]);
    }

    public function show(string $slug, NewsFeed $feed, BuildMeta $meta, SiteContent $content): Response
    {
        $article = $feed->find($slug) ?? throw new NotFoundHttpException();
        $org = $content->get('org');
        $description = $article['summary']
            ?? mb_strimwidth(trim(strip_tags((string) ($article['body'] ?? ''))), 0, 180, '…');

        // الغلاف ثم صور المعرض — روابط مطلقة لمحرّكات البحث
        $images = array_map(
            fn (string $u) => asset(ltrim($u, '/')),
            array_values(array_filter([$article['cover'], ...array_column($article['images'], 'url')])),
        );

        $jsonLd = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $article['title'],
            'description' => $description ?: null,
            'image' => $images ?: null,
            'datePublished' => $article['date'] ?? null,
            'mainEntityOfPage' => url()->current(),
            'publisher' => [
                '@type' => 'Organization',
                'name' => $org['name'],
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset($org['logoFull']),
                ],
            ],
        ]);

        return Inertia::render('NewsArticle', [
            'article' => $article,
            'related' => array_map(
                fn (array $item) => collect($item)->except(['body', 'images'])->all(),
                $feed->related($slug, $article['pillar']['slug'] ?? null, 3),
            ),
        ])->withViewData([
            'meta' => $meta($article['title'], $description ?: null, $article['cover'] ?? null, [
                'type' => 'article',
                'publishedAt' => $article['date'] ?? null,
                'jsonLd' => $jsonLd,
            ]),
        ]);
    }
}
