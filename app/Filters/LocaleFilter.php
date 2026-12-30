<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class LocaleFilter implements FilterInterface
{
    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $raw    = $_SESSION['site_locale'] ?? session('site_locale');
        $locale = is_string($raw) ? $raw : '';
        $supported = config('App')->supportedLocales;

        if ($locale !== '' && in_array($locale, $supported, true)) {
            $request->setLocale($locale);
            // Keep session in sync for real requests.
            if (session('site_locale') !== $locale) {
                session()->set('site_locale', $locale);
            }
        }

        return null;
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
