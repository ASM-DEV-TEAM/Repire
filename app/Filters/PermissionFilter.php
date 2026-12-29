<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Route-level RBAC guard supporting wide-case expressions (`|`, `&`, `*`).
 */
final class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $expressions = is_array($arguments) ? $arguments : ($arguments === null ? [] : [$arguments]);
        $expression  = trim(implode('&', array_filter(array_map('strval', $expressions))));

        if ($expression === '') {
            return Services::response()->setStatusCode(403)->setBody('Forbidden.');
        }

        if (can($expression)) {
            return null;
        }

        if ($request instanceof \CodeIgniter\HTTP\IncomingRequest
            && ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json'))
        ) {
            return Services::response()
                ->setStatusCode(403)
                ->setJSON(['error' => 'Forbidden', 'permission' => $expression]);
        }

        return Services::response()
            ->setStatusCode(403)
            ->setBody('You are not authorized to access this resource.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
