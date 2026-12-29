<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Auth;
use Config\Services;

/**
 * Global authentication filter:
 * - Passively hydrates ContextService on `Auth\*` and `Guest\*` controllers without requiring login.
 * - Requires an active authenticated session on every other controller and closure (fail-closed).
 */
final class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $context = Services::context();
        if ($context->user() !== null) {
            return null;
        }

        $allowAnonymous = ControllerScope::isUnauthenticatedAllowed();
        $userId         = session()->get(config(Auth::class)->sessionUserKey);

        if (! is_numeric($userId)) {
            if ($allowAnonymous) {
                return null;
            }

            $this->storeIntendedUrl($request);

            return redirect()->to(site_url('login'))->with('error', 'Please sign in to continue.');
        }

        $auth = Services::auth();
        $user = $auth->findUserById((int) $userId);
        if ($user === null || ($user['status'] ?? '') !== 'active') {
            $auth->logout();
            session()->regenerate(true);

            if ($allowAnonymous) {
                return null;
            }

            $this->storeIntendedUrl($request);

            return redirect()->to(site_url('login'))->with('error', 'Your session has expired or your account is inactive.');
        }

        $auth->hydrateContext($user);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function storeIntendedUrl(RequestInterface $request): void
    {
        if (strtoupper($request->getMethod()) !== 'GET') {
            return;
        }

        $rawPath = $request instanceof IncomingRequest
            ? $request->getPath()
            : $request->getUri()->getPath();

        $path = trim($rawPath, '/');
        if ($path === '' || $path === 'login') {
            return;
        }

        session()->set('intended_url', '/' . $path);
    }
}
