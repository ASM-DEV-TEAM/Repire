<?php

declare(strict_types=1);

namespace App\Controllers;

use Config\Services;

class DashboardController extends BaseController
{
    public function index()
    {
        $context = \Config\Services::context();

        if ($context->isPlatformScope()) {
            return $this->platform();
        }

        return $this->tenant();
    }

    public function tenant()
    {
        $context = Services::context();
        $auth    = Services::auth();

        return view('dashboard/tenant', array_merge($this->adminContextData(), [
            'pageTitle'    => 'Dashboard',
            'pageSubtitle' => 'Branch operations overview',
            'tenantName'   => $auth->tenantName(),
            'activeBranch' => $auth->activeBranchRow(),
            'permittedBranches' => $auth->permittedBranchRows(),
            'isPlatformScope'   => false,
        ]));
    }

    public function platform()
    {
        $context = Services::context();

        return view('dashboard/platform', array_merge($this->adminContextData(), [
            'pageTitle'         => 'Platform Console',
            'pageSubtitle'      => 'SaaS overview',
            'tenantName'        => 'Platform',
            'isPlatformScope'   => true,
            'permittedBranches' => [],
            'activeBranch'      => null,
        ]));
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
