<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 3.7.1 — Separate tenant staff into `employees` + `employee_branches`.
 * Additive only: keeps `users` and `user_branches` intact for backward compat.
 */
final class CreateEmployeeTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'user_id' => ['type' => 'INT', 'constraint' => 11],
            'group_role' => ['type' => 'VARCHAR', 'constraint' => 32],
            'status' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'active'],
            'must_change_password' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id', 'uniq_employees_user');
        $this->forge->addKey(['tenant_id', 'group_role'], false, false, 'idx_employees_tenant_role');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('employees', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'employee_id' => ['type' => 'INT', 'constraint' => 11],
            'branch_id' => ['type' => 'INT', 'constraint' => 11],
            'permission_deltas' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['employee_id', 'branch_id'], 'uniq_employee_branches_emp_branch');
        $this->forge->addKey(['tenant_id', 'branch_id'], false, false, 'idx_employee_branches_tenant_branch');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('employee_branches', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('employee_branches', true);
        $this->forge->dropTable('employees', true);
    }
}