<?php

declare(strict_types=1);

namespace App\Filters;

use App\Contracts\PublicPage;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Applies browser-local cache policy to public static pages (views using layouts/public).
 * Versioned via app_version(); when the host/deploy version changes, ETag changes.
 */
final class PublicPageCacheFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $method = strtoupper($request->getMethod());
        if ($method !== 'GET' && $method !== 'HEAD') {
            return null;
        }

        if ($response->getStatusCode() !== 200) {
            return null;
        }

        $controller = Services::router()->controllerName();
        if (! is_string($controller) || $controller === '') {
            return null;
        }

        $controller = ltrim($controller, '\\');
        if (! is_a($controller, PublicPage::class, true)) {
            return null;
        }

        helper('app');

        $version = app_version();
        $etag    = '"pv-' . sha1($version) . '"';

        $response->removeHeader('Cache-Control');
        $response->setHeader('Cache-Control', 'private, max-age=0, must-revalidate');
        $response->setHeader('ETag', $etag);

        $ifNoneMatch = trim((string) $request->getHeaderLine('If-None-Match'));
        if ($ifNoneMatch !== '' && $ifNoneMatch === $etag) {
            $response->setStatusCode(304);
            $response->setBody('');
        }

        return null;
    }
}
