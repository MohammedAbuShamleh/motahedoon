<?php

namespace App\Services\Admin;

use App\Http\Requests\Admin\NewsRequest;
use App\Models\News;
use App\Models\User;
use App\Services\Media\MediaService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class NewsService
{
    public function __construct(
        private readonly MediaService $media,
        private readonly TranslationService $translations,
    ) {}

    /** @return Collection<int, News> */
    public function listing(): Collection
    {
        return News::query()
            ->latestFirst()
            ->with(['cover', 'pillar', 'translations'])
            ->get();
    }

    public function forEdit(News $news): News
    {
        return $news->load(['cover', 'pillar', 'translations']);
    }

    /** @param array<string, mixed> $data */
    public function save(?News $news, array $data, User $by): News
    {
        return DB::transaction(function () use ($news, $data, $by): News {
            $news ??= new News;

            $news->fill([
                'slug' => $data['slug'],
                'title' => $data['title'],
                'summary' => $data['summary'] ?? null,
                'body' => $data['body'] ?? null,
                'pillar_id' => $data['pillar_id'] ?: null,
                'published_at' => $data['published_at'] ?: now()->toDateString(),
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'is_published' => (bool) ($data['is_published'] ?? true),
                'cover_media_id' => $this->media->replace(
                    $data['cover'] ?? null,
                    $news->cover_media_id,
                    (bool) ($data['remove_cover'] ?? false),
                    false,
                    $by->id,
                ),
            ])->save();

            $this->translations->syncFields(
                $news,
                $data['translations'] ?? null,
                NewsRequest::TRANSLATABLE,
                $by,
            );

            return $news;
        });
    }

    public function delete(News $news): void
    {
        DB::transaction(function () use ($news): void {
            $cover = $news->cover;
            $news->delete();
            if ($cover !== null && ! $this->media->isReferenced($cover)) {
                $this->media->delete($cover);
            }
        });
    }
}
