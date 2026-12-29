<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Coarse-grained module gate: blocks access to /app/{segment} when the
 * current user has no permission under "{segment}.*".
 *
 * Uses identity mapping (URL segment == permission prefix) by design:
 * controller = module, permission code = {segment}.{resource_or_action}.{verb}.
 */
final class ModuleGateFilter implements FilterInterface
{
    /**
     * Segments that are not permission-gated (handled by controllers/auth).
     *
     * @var list<string>
     */
    private array $skip = ['dashboard', 'branch'];

    public function before(RequestInterface $request, $arguments = null)
    {
        $path = trim($request->getUri()->getPath(), '/');
        $parts = explode('/', $path);
        if (($parts[0] ?? '') !== 'app' || ! isset($parts[1])) {
            return null;
        }

        $segment = $parts[1];
        if (in_array($segment, $this->skip, true)) {
            return null;
        }

        // Identity mapping: segment == permission prefix
        if (\can($segment . '.*')) {
            return null;
        }

        if ($request instanceof \CodeIgniter\HTTP\IncomingRequest
            && ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json'))
        ) {
            return Services::response()
                ->setStatusCode(403)
                ->setJSON(['error' => 'Forbidden', 'module' => $segment]);
        }

        return Services::response()
            ->setStatusCode(403)
            ->setBody('You are not authorized to access this module.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}