<?php

declare(strict_types=1);

namespace App\Controllers\Guest;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;

final class LocaleController extends BaseController
{
    public function switch(string $locale): RedirectResponse
    {
        $supported = config('App')->supportedLocales;
        if (in_array($locale, $supported, true)) {
            session()->set('site_locale', $locale);
        }

        $referer = (string) ($this->request->getServer('HTTP_REFERER') ?? '');
        $base    = rtrim((string) config('App')->baseURL, '/');
        $target  = '/';

        if ($referer !== '' && $base !== '' && str_starts_with($referer, $base)) {
            $target = $referer;
        } elseif ($referer !== '' && str_starts_with($referer, '/')) {
            $target = $referer;
        }

        return redirect()->to($target);
    }
}
