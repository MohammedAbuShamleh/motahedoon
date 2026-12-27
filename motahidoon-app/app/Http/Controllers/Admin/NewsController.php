<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsRequest;
use App\Http\Resources\Admin\MediaResource;
use App\Http\Resources\Admin\Translations;
use App\Models\News;
use App\Models\NewsImage;
use App\Models\Pillar;
use App\Services\Admin\NewsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class NewsController extends Controller
{
    public function index(NewsService $service): Response
    {
        $items = $service->listing()->map(fn (News $n) => [
            'id' => $n->id,
            'slug' => $n->slug,
            'title' => $n->title,
            'summary' => $n->summary,
            'published_at' => $n->published_at?->toDateString(),
            'is_featured' => $n->is_featured,
            'is_published' => $n->is_published,
            'pillar' => $n->pillar ? ['id' => $n->pillar->id, 'short' => $n->pillar->short] : null,
            'cover' => MediaResource::brief($n->cover),
            'images_count' => $n->images->count(),
            'locales' => [
                'en' => filled($n->translated('title', 'en')),
                'tr' => filled($n->translated('title', 'tr')),
            ],
        ])->values()->all();

        return Inertia::render('Admin/News/Index', ['items' => $items]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/News/Form', [
            'item' => null,
            'pillars' => $this->pillars(),
        ]);
    }

    public function store(NewsRequest $request, NewsService $service): RedirectResponse
    {
        $news = $service->save(null, $request->validated(), $request->user());

        return to_route('admin.news.edit', $news)->with('success', 'تمت إضافة الخبر.');
    }

    public function edit(News $news, NewsService $service): Response
    {
        $news = $service->forEdit($news);

        return Inertia::render('Admin/News/Form', [
            'item' => [
                'id' => $news->id,
                'slug' => $news->slug,
                'title' => $news->title,
                'summary' => $news->summary,
                'body' => $news->body,
                'pillar_id' => $news->pillar_id,
                'published_at' => $news->published_at?->toDateString(),
                'is_featured' => $news->is_featured,
                'is_published' => $news->is_published,
                'cover' => MediaResource::brief($news->cover),
                // معرض الصور — مشترك بين اللغات
                'images' => $news->images->map(fn (NewsImage $i) => [
                    'id' => $i->id,
                    'url' => '/'.ltrim($i->media->path, '/'),
                ])->values()->all(),
                'translations' => Translations::of($news, NewsRequest::TRANSLATABLE),
            ],
            'pillars' => $this->pillars(),
        ]);
    }

    public function update(NewsRequest $request, News $news, NewsService $service): RedirectResponse
    {
        $service->save($news, $request->validated(), $request->user());

        return back()->with('success', 'تم حفظ الخبر.');
    }

    public function destroy(News $news, NewsService $service): RedirectResponse
    {
        $service->delete($news);

        return to_route('admin.news.index')->with('success', 'تم حذف الخبر.');
    }

    /** @return list<array{id: int, short: string}> */
    private function pillars(): array
    {
        return Pillar::query()->ordered()->get(['id', 'short'])
            ->map(fn (Pillar $p) => ['id' => $p->id, 'short' => $p->short])
            ->values()->all();
    }
}
