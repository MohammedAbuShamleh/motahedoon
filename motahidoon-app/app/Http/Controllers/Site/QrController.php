<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SiteContent;
use App\Services\SupportLink;
use Illuminate\Http\RedirectResponse;

/**
 * العنوان الذي يحمله رمز QR: يحوّل إلى الوجهة المضبوطة من اللوحة.
 * تحويل مؤقّت (302) لا دائم: المتصفّح لا يحفظه، فتسري الوجهة الجديدة فوراً.
 */
final class QrController extends Controller
{
    public function __invoke(SiteContent $content): RedirectResponse
    {
        $target = SupportLink::qrTarget(app()->getLocale(), (string) $content->get('org.name'));

        return $target ? redirect()->away($target) : redirect()->route('home');
    }
}
