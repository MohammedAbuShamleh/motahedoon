<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * معرض صور الخبر: يُرفع مرّة واحدة ويظهر في كلّ اللغات — الصورة لا لغة لها.
 * كانت الصور تُدرج داخل نصّ كلّ لغة على حدة، فتُرفع ثلاث مرّات.
 * الصور بألوانها (لا أبيض وأسود): صور الأخبار توثيق لا زخرفة.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained('news')->cascadeOnDelete();
            // restrict: الملف لا يُحذف وهو معروض؛ NewsService يحذف السطر ثم الملف
            $table->foreignId('media_id')->constrained('media')->restrictOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['news_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_images');
    }
};
