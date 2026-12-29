<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Global filter enforcing platform scope (`tenant_id IS NULL`) on `App\Controllers\Platform\*`.
 */
final class PlatformFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! ControllerScope::isPlatform()) {
            return null;
        }

        $context = Services::context();

        if ($context->user() === null) {
            return redirect()->to(site_url('login'));
        }

        if (! $context->isPlatformScope() || $context->tenantId() !== null) {
            return Services::response()
                ->setStatusCode(403)
                ->setBody('Platform console access is restricted to platform administrators.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
