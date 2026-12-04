<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * زرّ الدعم ورمز QR:
 *  · support_mode: «whatsapp» يفتح محادثة واتساب كالزرّ العائم (الافتراضي)،
 *    و«url» يفتح donate_url المدخل يدوياً.
 *  · qr_target: وجهة الرمز. الرمز يحمل عنواناً ثابتاً في الموقع (/qr) يُحوَّل
 *    إليها — فتتغيّر الوجهة من اللوحة ولا يبطل رمزٌ طُبع. فارغ = يتبع زرّ الدعم.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->string('support_mode', 16)->default('whatsapp')->after('donate_label');
            $table->string('qr_target', 512)->nullable()->after('support_mode');
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->dropColumn(['support_mode', 'qr_target']);
        });
    }
};
