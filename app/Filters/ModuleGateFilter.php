<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Global gate for business HMVC module controllers (`Modules\<Name>\Controllers\*`, excluding `Guest\*`):
 * 1. Verifies the subscription feature toggle for that module slug is enabled for the tenant.
 * 2. Verifies the user holds at least one permission under the same permission domain (`{slug}.*`).
 *
 * Note: HMVC module slug, permission domain prefix, and subscription feature toggle may share names.
 */
final class ModuleGateFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $moduleSlug = ControllerScope::businessModuleSlug();
        if ($moduleSlug === null) {
            return null;
        }

        $tenantId = Services::context()->tenantId();
        if ($tenantId !== null && ! Services::subscription()->featureEnabled($moduleSlug, $tenantId)) {
            return $this->deny(
                $request,
                'ModuleDisabled',
                $moduleSlug,
                'This module is not enabled on your subscription plan.'
            );
        }

        if (\can($moduleSlug . '.*')) {
            return null;
        }

        return $this->deny(
            $request,
            'Forbidden',
            $moduleSlug,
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
