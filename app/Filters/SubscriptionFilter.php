<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Global filter enforcing subscription read-only mode on state-changing requests
 * across tenant controllers (while skipping external webhook/health/api paths).
 */
final class SubscriptionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! ControllerScope::isTenant()) {
            return null;
        }

        $method = strtoupper($request->getMethod());
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return null;
        }

        $rawPath = $request instanceof IncomingRequest
            ? $request->getPath()
            : $request->getUri()->getPath();

        $path      = trim($rawPath, '/');
        $whitelist = ['webhook', 'health', 'api'];
        foreach ($whitelist as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return null;
            }
        }

        $tenantId = Services::context()->tenantId();
        if ($tenantId === null) {
            return null;
        }

        if (Services::subscription()->isReadOnly($tenantId)) {
            // Allow billing actions so expired tenants can renew/submit payment.
            if ($path === 'subscription' || str_starts_with($path, 'subscription/')) {
                return null;
            }

            return redirect()->back()->with('error', 'Subscription expired. Read-only mode.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
