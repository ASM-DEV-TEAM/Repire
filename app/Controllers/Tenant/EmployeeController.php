<?php

declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;
use App\Exceptions\DomainException;
use App\Models\EmployeeModel;
use App\Models\PersonModel;
use App\Models\UserModel;
use Config\Services;

class EmployeeController extends BaseController
{
    protected ?string $permissionPrefix = 'employee';

    public function index()
    {
        authorize('employee.view');
        $tenantId = Services::context()->requireTenantId();
        $branches = (new \App\Models\BranchModel())
            ->forTenant($tenantId)->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll();
        $staff   = Services::staffOnboarding()->listStaff($tenantId);
        $invites = Services::staffOnboarding()->listInvites($tenantId);

        if ($this->wantsJson()) {
            return $this->response->setJSON(['ok' => true, 'data' => $staff]);
        }

        return view('employee/index', array_merge($this->adminContextData(), [
            'pageTitle'    => 'Staff & Invites',
            'pageSubtitle' => 'Employee onboarding and per-branch permission deltas',
            'branches'     => is_array($branches) ? $branches : [],
            'employee'     => $staff,
            'invites'      => $invites,
            'employeeRoles'=> config(\Config\Auth::class)->employeeRoles(),
        ]));
    }

    public function show(int $id)
    {
        authorize('employee.view');
        $tenantId = Services::context()->requireTenantId();
        $row = $this->findEmployeeRow($tenantId, $id);
        if ($row === null) return $this->response->setStatusCode(404)->setJSON(['ok'=>false,'message'=>lang('Employee.messages.not_found')]);
        return $this->response->setJSON(['ok'=>true,'data'=>$row]);
    }

    public function create()
    {
        authorize('employee.create');
        $tenantId = Services::context()->requireTenantId();
        $actorId  = Services::context()->requireUserId();

        if (! Services::subscription()->canAddStaff($tenantId)) {
            return $this->fail('Staff limit reached for your plan.');
        }

        $branchAssignments = Services::staffOnboarding()->parseBranchAssignments(
            (array) $this->request->getPost('branch_ids'),
            (array) $this->request->getPost('deltas')
        );
        $payload = [
            'first_name'           => (string) $this->request->getPost('first_name'),
            'last_name'            => (string) $this->request->getPost('last_name'),
            'full_name'            => (string) $this->request->getPost('full_name'),
            'email'                => (string) $this->request->getPost('email'),
            'password'             => (string) $this->request->getPost('password'),
            'group_role'           => (string) $this->request->getPost('group_role'),
            'must_change_password' => $this->request->getPost('must_change_password') ? 1 : 0,
            'branch_assignments'   => $branchAssignments,
        ];
        if (trim($payload['email']) === '' || trim($payload['password']) === '' || trim($payload['group_role']) === '') {
            return $this->failValidation(['email' => 'Email, password and role are required.']);
        }
        try {
            Services::staffOnboarding()->createStaff($tenantId, $actorId, $payload);
        } catch (DomainException $e) {
            return $this->fail($e->getMessage());
        }
        if ($this->wantsJson()) return $this->response->setJSON(['ok'=>true,'message'=>'Staff member created successfully.']);
        return redirect()->to(site_url('employee'))->with('success', 'Staff member created successfully.');
    }

    public function invite()
    {
        authorize('employee.invite');
        $tenantId = Services::context()->requireTenantId();
        $actorId  = Services::context()->requireUserId();
        if (! Services::subscription()->canAddStaff($tenantId)) {
            return $this->fail('Staff limit reached for your plan.');
        }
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
            return $this->failValidation(['group_role' => 'Role is required.']);
        }
        try {
            $result = Services::staffOnboarding()->createInvite($tenantId, $actorId, $payload);
        } catch (DomainException $e) {
            return $this->fail($e->getMessage());
        }
        if ($this->wantsJson()) return $this->response->setJSON(['ok'=>true,'message'=>'Invitation created.','url'=>$result['url'] ?? '']);
        return redirect()->to(site_url('employee'))->with('success', 'Invitation created. Share this link: ' . $result['url'])->with('invite_url', $result['url']);
    }

    public function edit(int $id)
    {
        authorize('employee.update');
        $tenantId = Services::context()->requireTenantId();
        $row = $this->findEmployeeRow($tenantId, $id);
        if ($row === null) return redirect()->to(site_url('employee'))->with('error', lang('Employee.messages.not_found'));
        return view('employee/edit', array_merge($this->adminContextData(), [
            'pageTitle'    => lang('Employee.edit'),
            'employee'     => $row,
            'employeeRoles'=> config(\Config\Auth::class)->employeeRoles(),
        ]));
    }

    public function update(int $id)
    {
        authorize('employee.update');
        $tenantId = Services::context()->requireTenantId();
        $row = $this->findEmployeeRow($tenantId, $id);
        if ($row === null) return $this->failNotFound(lang('Employee.messages.not_found'));

        $firstName = trim((string) $this->request->getPost('first_name'));
        $lastName  = trim((string) $this->request->getPost('last_name'));
        $fullName  = trim((string) $this->request->getPost('full_name'));
        if ($firstName === '' && $fullName !== '') {
            $parts = preg_split('/\s+/', $fullName, 2) ?: [];
            $firstName = trim((string) ($parts[0] ?? ''));
            $lastName  = trim((string) ($parts[1] ?? ''));
        }
        if ($firstName === '' || strlen($firstName) > 100 || strlen($lastName) > 100) {
            return $this->failValidation(['first_name' => 'First name is required (max 100 chars).']);
        }

        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['active', 'suspended'], true)) $status = (string) ($row['status'] ?? 'active');
        if (($row['group_role'] ?? '') === 'owner') $status = 'active';

        (new PersonModel())->forTenant($tenantId)->update((int) $row['person_id'], ['first_name' => $firstName, 'last_name' => $lastName]);
        (new EmployeeModel())->forTenant($tenantId)->update((int) $row['id'], ['status' => $status]);
        $userId = (int) ($row['user_id'] ?? 0);
        if ($userId > 0) (new UserModel())->update($userId, ['status' => $status]);

        if ($this->wantsJson()) return $this->response->setJSON(['ok'=>true,'message'=>lang('Employee.messages.updated'),'data'=>$this->findEmployeeRow($tenantId,$id)]);
        return redirect()->to(site_url('employee'))->with('success', lang('Employee.messages.updated'));
    }

    public function suspend(int $id)
    {
        authorize('employee.suspend');
        $tenantId = Services::context()->requireTenantId();
        $row = $this->findEmployeeRow($tenantId, $id);
        if ($row === null) return $this->failNotFound(lang('Employee.messages.not_found'));
        if (($row['group_role'] ?? '') === 'owner') return $this->fail('Owner account cannot be suspended.');

        (new EmployeeModel())->forTenant($tenantId)->update((int) $row['id'], ['status' => 'suspended']);
        $userId = (int) ($row['user_id'] ?? 0);
        if ($userId > 0) (new UserModel())->update($userId, ['status' => 'suspended']);

        if ($this->wantsJson()) return $this->response->setJSON(['ok'=>true,'message'=>lang('Employee.messages.suspended'),'id'=>$id]);
        return redirect()->to(site_url('employee'))->with('success', lang('Employee.messages.suspended'));
    }

    public function delete(int $id)
    {
        authorize('employee.delete');
        $tenantId = Services::context()->requireTenantId();
        $row = $this->findEmployeeRow($tenantId, $id);
        if ($row === null) return $this->failNotFound(lang('Employee.messages.not_found'));
        if (($row['group_role'] ?? '') === 'owner') return $this->fail('Owner account cannot be deleted.');

        $db = \Config\Database::connect();
        $db->transException(true)->transStart();
        try {
            (new \App\Models\EmployeeBranchModel())->forTenant($tenantId)->where('employee_id', (int) $row['id'])->delete();
            (new EmployeeModel())->forTenant($tenantId)->delete((int) $row['id']);
            $userId = (int) ($row['user_id'] ?? 0);
            if ($userId > 0) (new UserModel())->delete($userId);
            $personId = (int) ($row['person_id'] ?? 0);
            if ($personId > 0) (new PersonModel())->forTenant($tenantId)->delete($personId);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            return $this->fail('Unable to delete staff member.');
        }

        if ($this->wantsJson()) return $this->response->setJSON(['ok'=>true,'message'=>lang('Employee.messages.deleted'),'id'=>$id]);
        return redirect()->to(site_url('employee'))->with('success', lang('Employee.messages.deleted'));
    }

    private function wantsJson(): bool
    {
        return $this->request->isAJAX() || str_contains((string) $this->request->getHeaderLine('Accept'), 'application/json');
    }
    /** @param array<string,string> $errors */
    private function failValidation(array $errors)
    {
        if ($this->wantsJson()) return $this->response->setStatusCode(422)->setJSON(['ok'=>false,'message'=>'Validation failed.','errors'=>$errors]);
        return redirect()->back()->withInput()->with('errors', $errors);
    }
    private function failNotFound(string $message)
    {
        if ($this->wantsJson()) return $this->response->setStatusCode(404)->setJSON(['ok'=>false,'message'=>$message]);
        return redirect()->to(site_url('employee'))->with('error', $message);
    }
    private function fail(string $message)
    {
        if ($this->wantsJson()) return $this->response->setStatusCode(400)->setJSON(['ok'=>false,'message'=>$message]);
        return redirect()->back()->withInput()->with('error', $message);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findEmployeeRow(int $tenantId, int $employeeId): ?array
    {
        if ($employeeId <= 0) return null;
        $row = \Config\Database::connect()->table('employees')
            ->select('employees.*, people.first_name, people.last_name, people.phone, people.email as contact_email, users.email, users.status as user_status')
            ->join('people', 'people.id = employees.person_id', 'left')
            ->join('users', 'users.id = employees.user_id', 'left')
            ->where('employees.tenant_id', $tenantId)
            ->where('employees.id', $employeeId)
            ->get()->getRowArray();
        if (! is_array($row)) return null;
        $row['full_name'] = PersonModel::displayName($row);
        return $row;
    }
}
