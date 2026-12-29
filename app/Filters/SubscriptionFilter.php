<?php
declare(strict_types=1);
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

final class SubscriptionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $method = strtoupper($request->getMethod());
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return null;
        }
        $path = trim($request->getUri()->getPath(), '/');
        $whitelist = ['webhook', 'health', 'api'];
        foreach ($whitelist as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return null;
            }
        }
        $tenantId = Services::context()->tenantId();
        if ($tenantId === null) {
            return null;
        }
        if (Services::subscription()->isReadOnly($tenantId)) {
            return redirect()->back()->with('error', 'Subscription expired. Read-only mode.');
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}