<?php

declare(strict_types=1);

namespace App\Exceptions;

use CodeIgniter\Exceptions\HTTPExceptionInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponsableInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use RuntimeException;

/**
 * Thrown when an authenticated actor lacks permission for an action.
 * Converts cleanly into an HTTP 403 response at the CodeIgniter kernel boundary.
 */
final class AuthorizationException extends RuntimeException implements HTTPExceptionInterface, ResponsableInterface
{
    public static function forPermission(string $expression): self
    {
        return new self(sprintf('You are not authorized to perform "%s".', $expression), 403);
    }

    public static function forRole(string $roles): self
    {
        return new self(sprintf('You do not have the required role (%s).', $roles), 403);
    }

    public static function forbidden(string $message = 'Forbidden.'): self
    {
        return new self($message, 403);
    }

    public function getResponse(): ResponseInterface
    {
        $request  = Services::request();
        $response = Services::response()->setStatusCode(403);

        if (
            $request instanceof IncomingRequest
            && ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json'))
        ) {
            return $response->setJSON([
                'error'   => 'Forbidden',
                'message' => $this->getMessage(),
            ]);
        }

        return $response->setBody($this->getMessage());
    }
}
