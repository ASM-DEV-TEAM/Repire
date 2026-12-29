<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Global filter enforcing active tenant context on `App\Controllers\Tenant\*`
 * and non-Guest `Modules\*\Controllers\*`.
 */
final class TenantContextFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! ControllerScope::isTenant()) {
            return null;
        }

        $context = Services::context();

        if ($context->user() === null) {
            return redirect()->to(site_url('login'));
        }

        if ($context->isPlatformScope() || $context->tenantId() === null) {
            return Services::response()
                ->setStatusCode(403)
                ->setBody('Tenant backoffice access requires a tenant user account.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
