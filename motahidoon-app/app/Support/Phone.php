<?php

namespace App\Support;

/**
 * رقم الهاتف كما يُحفظ: «+» واحدة في أوّله إن كُتبت في أيّ موضع.
 *
 * الحقول في واجهة عربية تُكتب من اليمين، فتنتهي «+» أحياناً في آخر الرقم
 * («905530827711+») — فيبطل رابط tel: ويرفض التحقّقُ رقمَ واتساب صحيحاً.
 * يُصحَّح قبل التحقّق والحفظ (2026-12-04)، وبقية الكتابة (المسافات
 * والشرطات) كما هي. مرآته للعرض: resources/js/lib/phone.ts.
 */
final class Phone
{
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $v = trim(preg_replace('/\s+/u', ' ', $raw) ?? $raw);
        if ($v === '') {
            return null;
        }
        if (! str_contains($v, '+')) {
            return $v;
        }

        return '+'.trim(str_replace('+', '', $v));
    }
}
