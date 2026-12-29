<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Global module gate for `Modules\<Module>\Controllers\*` (excluding `Guest\*`):
 * 1. Verifies the module is enabled on the tenant's subscription plan.
 * 2. Verifies the user holds at least one permission under `{module}.*`.
 */
final class ModuleGateFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $module = ControllerScope::moduleSlug();
        if ($module === null) {
            return null;
        }

        $tenantId = Services::context()->tenantId();
        if ($tenantId !== null && ! Services::subscription()->moduleEnabled($module, $tenantId)) {
            return $this->deny(
                $request,
                'ModuleDisabled',
                $module,
                'This module is not enabled on your subscription plan.'
            );
        }

        if (\can($module . '.*')) {
            return null;
        }

        return $this->deny(
            $request,
            'Forbidden',
            $module,
            'You are not authorized to access this module.'
        );
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function deny(
        RequestInterface $request,
        string $errorCode,
        string $module,
        string $message
    ): ResponseInterface {
        if (
            $request instanceof IncomingRequest
            && ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json'))
        ) {
            return Services::response()
                ->setStatusCode(403)
                ->setJSON([
                    'error'   => $errorCode,
                    'module'  => $module,
                    'message' => $message,
                ]);
        }

        return Services::response()
            ->setStatusCode(403)
            ->setBody($message);
    }
}
