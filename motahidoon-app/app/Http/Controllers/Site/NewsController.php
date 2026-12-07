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
            'items' => array_map(fn (array $item) => collect($item)->except('body')->all(), $items),
            'pillars' => $pillars,
        ])->withViewData([
            'meta' => $meta($content->ui()['الأخبار'] ?? 'الأخبار'),
        ]);
    }

    public function show(string $slug, NewsFeed $feed, BuildMeta $meta): Response
    {
        $article = $feed->find($slug) ?? throw new NotFoundHttpException();

        return Inertia::render('NewsArticle', [
            'article' => $article,
            'related' => array_map(
                fn (array $item) => collect($item)->except('body')->all(),
                $feed->related($slug, $article['pillar']['slug'] ?? null, 3),
            ),
        ])->withViewData([
            'meta' => $meta($article['title'], $article['summary'] ?? null, $article['cover'] ?? null),
        ]);
    }
}
