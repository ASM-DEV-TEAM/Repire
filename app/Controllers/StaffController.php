<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\DomainException;
use Config\Services;

class StaffController extends BaseController
{
    public function index()
    {
        authorize('staff.member.view');

        $tenantId = Services::context()->requireTenantId();
        if (! Services::subscription()->canAddStaff($tenantId)) {
            return redirect()->to(site_url('app/staff'))->with('error', 'Staff limit reached for your plan.');
        }
        $branches = (new \App\Models\BranchModel())
            ->forTenant($tenantId)
            ->where('is_active', 1)
            ->orderBy('is_main', 'DESC')
            ->orderBy('name', 'ASC')
            ->findAll();

        $staff   = Services::staffOnboarding()->listStaff($tenantId);
        $invites = Services::staffOnboarding()->listInvites($tenantId);

        return view('staff/index', array_merge($this->adminContextData(), [
            'pageTitle'         => 'Staff & Invites',
            'pageSubtitle'      => 'Employee onboarding and per-branch permission deltas',
            'branches'          => is_array($branches) ? $branches : [],
            'staff'             => $staff,
            'invites'           => $invites,
            'staffRoles'        => config(\Config\Auth::class)->staffRoles(),
        ]));
    }

    public function create()
    {
        authorize('staff.member.create');

        $tenantId = Services::context()->requireTenantId();
        $actorId  = Services::context()->requireUserId();

        $branchAssignments = $this->parseAssignments();

        $payload = [
            'full_name'           => (string) $this->request->getPost('full_name'),
            'email'               => (string) $this->request->getPost('email'),
            'password'            => (string) $this->request->getPost('password'),
            'group_role'          => (string) $this->request->getPost('group_role'),
            'must_change_password'=> $this->request->getPost('must_change_password') ? 1 : 0,
            'branch_assignments'  => $branchAssignments,
        ];

        if (trim($payload['email']) === '' || trim($payload['password']) === '' || trim($payload['group_role']) === '') {
            return redirect()->to(site_url('app/staff'))
                ->withInput()
                ->with('error', 'Email, password and role are required.');
        }

        try {
            Services::staffOnboarding()->createStaff($tenantId, $actorId, $payload);
        } catch (DomainException $e) {
            return redirect()->to(site_url('app/staff'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('app/staff'))
            ->with('success', 'Staff member created successfully.');
    }

    public function invite()
    {
        authorize('staff.member.invite');

        $tenantId = Services::context()->requireTenantId();
        if (! Services::subscription()->canAddStaff($tenantId)) {
            return redirect()->to(site_url('app/staff'))->with('error', 'Staff limit reached for your plan.');
        }
        $actorId  = Services::context()->requireUserId();

        $branchAssignments = $this->parseAssignments();

        $payload = [
            'email'              => (string) $this->request->getPost('email'),
            'group_role'         => (string) $this->request->getPost('group_role'),
            'branch_assignments' => $branchAssignments,
        ];

        if (trim($payload['group_role']) === '') {
            return redirect()->to(site_url('app/staff'))
                ->withInput()
                ->with('error', 'Role is required.');
        }

        try {
            $result = Services::staffOnboarding()->createInvite($tenantId, $actorId, $payload);
        } catch (DomainException $e) {
            return redirect()->to(site_url('app/staff'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('app/staff'))
            ->with('success', 'Invitation created. Share this link: ' . $result['url'])
            ->with('invite_url', $result['url']);
    }

    /**
     * @return list<array{branch_id: int, permission_deltas: list<string>}>
     */
    private function parseAssignments(): array
    {
        $branchIds = (array) $this->request->getPost('branch_ids');
        $deltaInputs = (array) $this->request->getPost('deltas');

        $raw = [];
        foreach ($branchIds as $branchId) {
            $bid = (int) $branchId;
            if ($bid <= 0) {
                continue;
            }

            $deltas = $deltaInputs[$bid] ?? $deltaInputs[(string) $bid] ?? '';
            $raw[] = [
                'branch_id'         => $bid,
                'permission_deltas' => is_array($deltas)
                    ? $deltas
                    : preg_split('/[\s,]+/', trim((string) $deltas), -1, PREG_SPLIT_NO_EMPTY),
            ];
        }

        return $raw;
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
