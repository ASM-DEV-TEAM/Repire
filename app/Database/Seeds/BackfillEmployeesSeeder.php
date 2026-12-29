<?php
declare(strict_types=1);

namespace App\Database\Seeds;

use App\Models\EmployeeModel;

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
            // branch deltas already migrated to employee_branches (if present).
        }
    }
}