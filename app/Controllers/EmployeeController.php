<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\DomainException;
use Config\Services;

class EmployeeController extends BaseController
{
    public function index()
    {
        authorize('employee.view');

        $tenantId = Services::context()->requireTenantId();
        if (! Services::subscription()->canAddStaff($tenantId)) {
            return redirect()->to(site_url('app/employee'))->with('error', 'Staff limit reached for your plan.');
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
            'employee'             => $staff,
            'invites'           => $invites,
            'employeeRoles'        => config(\Config\Auth::class)->employeeRoles(),
        ]));
    }

    public function create()
    {
        authorize('employee.create');

        $tenantId = Services::context()->requireTenantId();
        $actorId  = Services::context()->requireUserId();

        $branchAssignments = Services::staffOnboarding()->parseBranchAssignments(
            (array) $this->request->getPost('branch_ids'),
            (array) $this->request->getPost('deltas')
        );

        $payload = [
            'full_name'           => (string) $this->request->getPost('full_name'),
            'email'               => (string) $this->request->getPost('email'),
            'password'            => (string) $this->request->getPost('password'),
            'group_role'          => (string) $this->request->getPost('group_role'),
            'must_change_password'=> $this->request->getPost('must_change_password') ? 1 : 0,
            'branch_assignments'  => $branchAssignments,
        ];

        if (trim($payload['email']) === '' || trim($payload['password']) === '' || trim($payload['group_role']) === '') {
            return redirect()->to(site_url('app/employee'))
                ->withInput()
                ->with('error', 'Email, password and role are required.');
        }

        try {
            Services::staffOnboarding()->createStaff($tenantId, $actorId, $payload);
        } catch (DomainException $e) {
            return redirect()->to(site_url('app/employee'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('app/employee'))
            ->with('success', 'Staff member created successfully.');
    }

    public function invite()
    {
        authorize('employee.invite');

        $tenantId = Services::context()->requireTenantId();
        if (! Services::subscription()->canAddStaff($tenantId)) {
            return redirect()->to(site_url('app/employee'))->with('error', 'Staff limit reached for your plan.');
        }
        $actorId  = Services::context()->requireUserId();

        $branchAssignments = Services::staffOnboarding()->parseBranchAssignments(
            (array) $this->request->getPost('branch_ids'),
            (array) $this->request->getPost('deltas')
        );

        $payload = [
            'email'              => (string) $this->request->getPost('email'),
            'group_role'         => (string) $this->request->getPost('group_role'),
            'branch_assignments' => $branchAssignments,
        ];

        if (trim($payload['group_role']) === '') {
            return redirect()->to(site_url('app/employee'))
                ->withInput()
                ->with('error', 'Role is required.');
        }

        try {
            $result = Services::staffOnboarding()->createInvite($tenantId, $actorId, $payload);
        } catch (DomainException $e) {
            return redirect()->to(site_url('app/employee'))
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('app/employee'))
            ->with('success', 'Invitation created. Share this link: ' . $result['url'])
            ->with('invite_url', $result['url']);
    }

}
