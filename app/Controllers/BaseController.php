<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

/**
 * Thin HTTP BaseController (AGENTS.md 1.1: Controllers <= 150 lines).
 */
abstract class BaseController extends Controller
{
    /**
     * Helpers preloaded for all controllers.
     *
     * @var list<string>
     */
    protected $helpers = ['url', 'form', 'money', 'auth'];

    /**
     * @param CLIRequest|IncomingRequest $request
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
    }

    protected function adminContextData(): array
    {
        $context = Services::context();
        $auth    = Services::auth();

        return [
            'currentUser'       => $context->user(),
            'tenantName'        => $auth->tenantName(),
            'permittedBranches' => $auth->permittedBranchRows(),
            'activeBranch'      => $auth->activeBranchRow(),
            'isPlatformScope'   => $context->isPlatformScope(),
        ];
    }
}
