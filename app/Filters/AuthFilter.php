<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Auth;
use Config\Services;

/**
 * Resolves the session user into ContextService and blocks anonymous requests.
 */
final class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $context = Services::context();
        if ($context->user() !== null) {
            return null;
        }

        $userId = session()->get(config(Auth::class)->sessionUserKey);
        if (! is_numeric($userId)) {
            $this->storeIntendedUrl();
            return redirect()->to(site_url('login'))->with('error', 'Please sign in to continue.');
        }

        $auth = Services::auth();
        $user = $auth->findUserById((int) $userId);
        if ($user === null || ($user['status'] ?? '') !== 'active') {
            $auth->logout();
            session()->regenerate(true);

            $this->storeIntendedUrl();
            return redirect()->to(site_url('login'))->with('error', 'Your session has expired or your account is inactive.');
        }

        $auth->hydrateContext($user);

        return null;
    }

    private function storeIntendedUrl(): void
    {
        $request = \Config\Services::request();
        $path = trim($request->getUri()->getPath(), '/');
        if ($path === '' || $path === 'login') {
            return;
        }
        session()->set('intended_url', '/' . $path);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
