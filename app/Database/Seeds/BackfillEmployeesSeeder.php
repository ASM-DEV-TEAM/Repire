<?php
declare(strict_types=1);

namespace App\Database\Seeds;

use App\Models\EmployeeModel;
use App\Models\PersonModel;
use CodeIgniter\Database\Seeder;

class BackfillEmployeesSeeder extends Seeder
{
    public function run(): void
    {
        $tenantUsers = $this->db->table('users')
            ->where('tenant_id IS NOT NULL', null, false)
            ->get()->getResultArray();

        foreach ($tenantUsers as $u) {
            $tenantId = (int) $u['tenant_id'];
            $userId = (int) $u['id'];

            $existing = $this->db->table('employees')->where('user_id', $userId)->get()->getRowArray();
            if (is_array($existing)) {
                continue;
            }

            $personId = isset($u['person_id']) ? (int) $u['person_id'] : 0;
            if ($personId <= 0) {
                $name = trim((string) ($u['full_name'] ?? ''));
                $parts = preg_split('/\s+/', $name, 2) ?: [];
                $first = trim((string) ($parts[0] ?? 'User'));
                $last = trim((string) ($parts[1] ?? ''));
                $personId = (new PersonModel())->forTenant($tenantId)->insert([
                    'first_name' => $first !== '' ? $first : 'User',
                    'last_name'  => $last,
                    'phone'      => $u['phone'] ?? null,
                    'email'      => $u['email'] ?? null,
                ]);
                if (! is_int($personId) || $personId <= 0) {
                    continue;
                }
                $this->db->table('users')->where('id', $userId)->update(['person_id' => $personId]);
            }

            (new EmployeeModel())->forTenant($tenantId)->insert([
                'person_id'  => $personId,
                'user_id'    => $userId,
                'group_role' => (string) ($u['group_role'] ?? 'staff'),
                'status'     => (string) ($u['status'] ?? 'active'),
            ]);
        }
    }
}
