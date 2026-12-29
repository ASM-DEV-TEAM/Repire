<?php
declare(strict_types=1);

namespace App\Database\Seeds;

use App\Models\EmployeeModel;
use App\Models\UserBranchModel;
use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

class BackfillEmployeesSeeder extends Seeder
{
    public function run(): void
    {
        $users = new UserModel();
        $tenantUsers = $this->db->table('users')
            ->where('tenant_id IS NOT NULL', null, false)
            ->where('is_tenant_owner', 0)
            ->get()->getResultArray();

        foreach ($tenantUsers as $u) {
            $tenantId = (int) $u['tenant_id'];
            $userId = (int) $u['id'];
            $existing = $this->db->table('employees')->where('user_id', $userId)->get()->getRowArray();
            if ($existing) {
                continue;
            }
            $empId = (new EmployeeModel())->forTenant($tenantId)->insert([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'group_role' => (string) $u['group_role'],
                'status' => (string) ($u['status'] ?? 'active'),
                'must_change_password' => (int) ($u['must_change_password'] ?? 0),
            ]);
            if (! is_int($empId) || $empId <= 0) {
                continue;
            }
            $branches = (new UserBranchModel())->forTenant($tenantId)->where('user_id', $userId)->findAll();
            foreach ($branches as $b) {
                $this->db->table('employee_branches')->insert([
                    'tenant_id' => $tenantId,
                    'employee_id' => $empId,
                    'branch_id' => (int) $b['branch_id'],
                    'permission_deltas' => $b['permission_deltas'],
                ]);
            }
        }
    }
}