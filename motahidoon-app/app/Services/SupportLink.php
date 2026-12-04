<?php

namespace App\Services;

use App\Models\SiteSetting;

/**
 * وجهة زرّ الدعم ورمز QR — مكان واحد يقرؤه الموقع والتحويل (/qr) معاً.
 *
 *   زرّ الدعم: واتساب (الرقم والنصّ الجاهز نفسهما للزرّ العائم) أو رابط يدوي.
 *   رمز QR: يحمل عنوان الموقع الثابت /qr، والتحويل منه إلى qr_target إن
 *           أُدخل، وإلا إلى وجهة زرّ الدعم. فيبقى الرمز المطبوع صالحاً أيّاً
 *           تغيّرت الوجهة من اللوحة.
 */
final class SupportLink
{
    public const MODES = ['whatsapp', 'url'];

    /** وجهة زرّ الدعم بلغة الصفحة، أو null إن لم تُضبط. */
    public static function support(string $locale, string $orgName, ?SiteSetting $s = null): ?string
    {
        $s ??= SiteSetting::query()->first();
        if (! $s) {
            return null;
        }

        return ($s->support_mode ?? 'whatsapp') === 'url'
            ? ($s->donate_url ?: null)
            : WhatsAppLink::url($locale, $orgName, $s);
    }

    /** وجهة الرمز عند مسحه: المدخلة للرمز، وإلا وجهة زرّ الدعم. */
    public static function qrTarget(string $locale, string $orgName, ?SiteSetting $s = null): ?string
    {
        $s ??= SiteSetting::query()->first();

        return ($s?->qr_target ?: null) ?? self::support($locale, $orgName, $s);
    }
}
