<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

final class NewsRequest extends AdminRequest
{
    public const TRANSLATABLE = ['title', 'summary', 'body'];

    protected function richFields(): array
    {
        return ['body', 'translations.*.body'];
    }

    public function rules(): array
    {
        $id = $this->route('news')?->id;

        return [
            'slug' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('news', 'slug')->ignore($id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:'.ReportSectionRequest::RICH_MAX],
            'pillar_id' => ['nullable', 'integer', 'exists:pillars,id'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            'is_published' => ['boolean'],
            'cover' => ['nullable', 'image', 'max:'.config('admin.image_max_kb', 8192)],
            'remove_cover' => ['boolean'],
            ...$this->translationRules(self::TRANSLATABLE, ReportSectionRequest::RICH_MAX),
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'translations.*.summary' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
