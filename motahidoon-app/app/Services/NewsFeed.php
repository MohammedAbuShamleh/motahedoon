<?php

namespace App\Services;

use App\Models\Media;
use App\Models\News;
use App\Services\Content\ContentCache;

/**
 * أخبار الائتلاف للواجهة العامة — شجرة لكلّ لغة، مخبّأة مع شجرة المحتوى
 * وتُبطَل معها عند أيّ كتابة (FlushesContentCache على النموذج).
 *
 * قاعدة اللغات كبقية الموقع: العربية مصدر السجل، وفي الإنجليزية والتركية
 * لا يُعرض إلا ما تُرجم عنوانه.
 */
final class NewsFeed
{
    public function __construct(private readonly ContentCache $cache) {}

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $locale = app()->getLocale();

        return $this->cache->remember("news.{$locale}", fn () => $this->build($locale));
    }

    /** @return list<array<string, mixed>> */
    public function find(string $slug): ?array
    {
        return collect($this->all())->firstWhere('slug', $slug);
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit = 3): array
    {
        return collect($this->all())
            ->take($limit)
            ->map(fn (array $item) => collect($item)->except(['body', 'images'])->all())
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public function related(string $slug, ?string $pillarSlug = null, int $limit = 3): array
    {
        $others = collect($this->all())->reject(fn (array $item) => $item['slug'] === $slug);

        if ($pillarSlug !== null) {
            $same = $others->filter(fn (array $item) => ($item['pillar']['slug'] ?? null) === $pillarSlug);
            $rest = $others->reject(fn (array $item) => ($item['pillar']['slug'] ?? null) === $pillarSlug);
            $others = $same->concat($rest);
        }

        return $others->take($limit)->values()->all();
    }

    /** @return list<array<string, mixed>> */
    private function build(string $locale): array
    {
        $tr = fn ($q) => $q->where('locale', $locale);
        $items = News::query()
            ->published()
            ->latestFirst()
            ->with([
                'cover',
                'images.media',
                'pillar.translations' => $tr,
                'translations' => $tr,
            ])
            ->get();

        $foreign = $locale !== 'ar';
        $text = fn ($model, string $field): ?string => $foreign
            ? $model->translated($field, $locale)
            : $model->getAttribute($field);

        $out = [];
        foreach ($items as $item) {
            $title = $text($item, 'title');
            if ($title === null || trim($title) === '') {
                continue;
            }

            $pillar = null;
            if ($item->pillar !== null) {
                $pillarShort = $text($item->pillar, 'short') ?? ($foreign ? null : $item->pillar->short);
                if ($pillarShort !== null) {
                    $pillar = [
                        'slug' => $item->pillar->slug,
                        'short' => $pillarShort,
                    ];
                }
            }

            $out[] = [
                'id' => $item->id,
                'slug' => $item->slug,
                'title' => $title,
                'summary' => $text($item, 'summary'),
                'body' => $text($item, 'body'),
                'cover' => $this->url($item->cover),
                // المعرض واحد لكلّ اللغات: الصورة لا تُترجَم
                'images' => $item->images->map(fn ($i) => [
                    'url' => $this->url($i->media),
                    'width' => $i->media?->width,
                    'height' => $i->media?->height,
                ])->filter(fn (array $i) => $i['url'] !== null)->values()->all(),
                'date' => $item->published_at?->toDateString(),
                'featured' => $item->is_featured,
                'pillar' => $pillar,
            ];
        }

        return $out;
    }

    private function url(?Media $media): ?string
    {
        return $media === null ? null : '/'.ltrim($media->path, '/');
    }
}
