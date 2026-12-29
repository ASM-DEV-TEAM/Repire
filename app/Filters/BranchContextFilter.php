<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Ensures an active branch is selected and belongs to the tenant context.
 */
final class BranchContextFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $context   = Services::context();
        $branchId  = $context->branchId();
        $tenantId  = $context->tenantId();

        if ($tenantId === null || $branchId === null || $context->isPlatformScope()) {
            return Services::response()
                ->setStatusCode(403)
                ->setBody('An active branch is required to access this page.');
        }

        if (! in_array($branchId, $context->permittedBranchIds(), true)) {
            return Services::response()
                ->setStatusCode(403)
                ->setBody('You do not have access to the selected branch.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
