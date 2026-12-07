<?php

use App\Enums\TranslationStatus;
use App\Models\Translation;
use App\Models\UiString;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const STRINGS = [
        'الأخبار' => ['en' => 'News', 'tr' => 'Haberler'],
        'لا أخبار منشورة بعد' => ['en' => 'No news published yet', 'tr' => 'Henüz yayımlanmış haber yok'],
        'اقرأ المزيد' => ['en' => 'Read more', 'tr' => 'Devamını oku'],
        'أخبار ذات صلة' => ['en' => 'Related news', 'tr' => 'İlgili haberler'],
        'العودة إلى الأخبار' => ['en' => 'Back to news', 'tr' => 'Haberlere dön'],
        'مميز' => ['en' => 'Featured', 'tr' => 'Öne çıkan'],
    ];

    public function up(): void
    {
        $pos = (int) UiString::query()->max('position');

        foreach (self::STRINGS as $key => $locales) {
            $ui = UiString::query()->firstOrCreate(
                ['key' => $key],
                ['position' => ++$pos],
            );

            foreach ($locales as $locale => $value) {
                Translation::query()->firstOrCreate(
                    [
                        'translatable_type' => 'ui_string',
                        'translatable_id' => $ui->id,
                        'field' => 'value',
                        'locale' => $locale,
                    ],
                    [
                        'value' => $value,
                        'status' => TranslationStatus::Approved,
                    ],
                );
            }
        }
    }

    public function down(): void
    {
        $ids = UiString::query()->whereIn('key', array_keys(self::STRINGS))->pluck('id');
        if ($ids->isNotEmpty()) {
            Translation::query()
                ->where('translatable_type', 'ui_string')
                ->whereIn('translatable_id', $ids)
                ->delete();
            UiString::query()->whereIn('id', $ids)->delete();
        }
    }
};
