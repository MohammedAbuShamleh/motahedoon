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

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $slug = $this->input('slug');
        if (is_string($slug)) {
            $slug = mb_strtolower(trim($slug));
            $slug = preg_replace('/\s+/u', '-', $slug) ?? $slug;
            $slug = preg_replace('/-+/u', '-', $slug) ?? $slug;
            $this->merge(['slug' => trim($slug, '-')]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('news')?->id;

        return [
            'slug' => [
                'required',
                'string',
                'max:120',
                'regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u',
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
            // معرض الصور: مرّة واحدة لكلّ اللغات
            'images' => ['nullable', 'array', 'max:30'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('admin.image_max_kb', 8192)],
            'image_order' => ['nullable', 'array'],
            'image_order.*' => ['integer'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            ...$this->translationRules(self::TRANSLATABLE, ReportSectionRequest::RICH_MAX),
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'translations.*.summary' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
