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
    protected $helpers = ['url', 'form', 'money', 'auth', 'tenant_settings', 'partner', 'app'];

    /**
     * Permission prefix for this controller (e.g. "employee").
     * Override in child controllers to set the conventional permission namespace.
     *
     * @var string|null
     */
    protected ?string $permissionPrefix = null;

    /**
     * @param CLIRequest|IncomingRequest $request
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * Resolve the conventional permission prefix for this controller.
     * Defaults to the lowercased controller basename without "Controller" suffix.
     */
    protected function permissionPrefix(): string
    {
        if ($this->permissionPrefix !== null && $this->permissionPrefix !== '') {
            return $this->permissionPrefix;
        }

        $short = (new \ReflectionClass($this))->getShortName();
        $short = preg_replace('/Controller$/', '', $short) ?? $short;

        return strtolower($short);
    }

    /**
     * Authorize an action using the conventional permission code:
     * "{permissionPrefix}.{verb}".
     */
    protected function authorizeAction(string $verb, ?int $branchId = null): void
    {
        authorize($this->permissionPrefix() . '.' . $verb, $branchId);
    }

    protected function adminContextData(): array
    {
        $context = Services::context();
        $auth    = Services::auth();

        $subscriptionBanner = null;
        if (! $context->isPlatformScope() && $context->tenantId() !== null) {
            try {
                $subSvc = Services::subscription();
                $subscriptionBanner = [
                    'expired' => $subSvc->isExpired(),
                    'readOnly' => $subSvc->isReadOnly(),
                    'isTrial' => $subSvc->isTrial(),
                    'daysRemaining' => $subSvc->daysRemaining(),
                ];
            } catch (\Throwable) {
                $subscriptionBanner = null;
            }
        }

        return [
            'currentUser'       => $context->user(),
            'tenantName'        => $auth->tenantName(),
            'permittedBranches' => $auth->permittedBranchRows(),
            'activeBranch'      => $auth->activeBranchRow(),
            'isPlatformScope'   => $context->isPlatformScope(),
            'subscriptionBanner' => $subscriptionBanner,
        ];
    }
}
