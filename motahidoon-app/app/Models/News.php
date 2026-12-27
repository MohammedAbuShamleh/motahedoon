<?php

namespace App\Models;

use App\Traits\FlushesContentCache;
use App\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class News extends Model
{
    use FlushesContentCache, HasTranslations;

    protected $table = 'news';

    protected $fillable = [
        'slug',
        'title',
        'summary',
        'body',
        'pillar_id',
        'cover_media_id',
        'published_at',
        'is_featured',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    /** معرض الصور بترتيبه — مشترك بين اللغات */
    public function images(): HasMany
    {
        return $this->hasMany(NewsImage::class)->ordered();
    }

    public function pillar(): BelongsTo
    {
        return $this->belongsTo(Pillar::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }
}
