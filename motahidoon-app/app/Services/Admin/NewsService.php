<?php

namespace App\Services\Admin;

use App\Http\Requests\Admin\NewsRequest;
use App\Models\News;
use App\Models\NewsImage;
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
            ->with(['cover', 'pillar', 'translations', 'images.media'])
            ->get();
    }

    public function forEdit(News $news): News
    {
        return $news->load(['cover', 'pillar', 'translations', 'images.media']);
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

            $this->syncImages($news, $data, $by);

            return $news;
        });
    }

    /**
     * معرض الصور: يُحذف المطلوب حذفه، ثم يُرتَّب الباقي، ثم تُلحَق الجديدة آخره.
     * الصور بألوانها (bw: false). المعرّفات مقيّدة بهذا الخبر — لا يُمسّ معرض غيره.
     *
     * @param array<string, mixed> $data
     */
    private function syncImages(News $news, array $data, User $by): void
    {
        $existing = $news->images()->with('media')->get()->keyBy('id');

        foreach ($data['remove_images'] ?? [] as $id) {
            $image = $existing->pull((int) $id);
            if ($image !== null) {
                $this->deleteImage($image);
            }
        }

        foreach (array_values($data['image_order'] ?? []) as $i => $id) {
            $existing->get((int) $id)?->update(['position' => $i + 1]);
        }

        foreach ($data['images'] ?? [] as $file) {
            $news->images()->create(['media_id' => $this->media->upload($file, false, $by->id)->id]);
        }
    }

    private function deleteImage(NewsImage $image): void
    {
        $media = $image->media;
        $image->delete();
        if ($media !== null && ! $this->media->isReferenced($media)) {
            $this->media->delete($media);
        }
    }

    public function delete(News $news): void
    {
        DB::transaction(function () use ($news): void {
            $cover = $news->cover;
            // صور المعرض قبل الخبر: قيدها restrict على الملف، والملف يُحذف إن لم يُستعمل غيرها
            $news->images()->with('media')->get()->each(fn (NewsImage $i) => $this->deleteImage($i));
            $news->delete();
            if ($cover !== null && ! $this->media->isReferenced($cover)) {
                $this->media->delete($cover);
            }
        });
    }
}
