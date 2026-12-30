<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateCashShiftsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'branch_id' => ['type' => 'INT', 'constraint' => 11],
            'account_id' => ['type' => 'INT', 'constraint' => 11],
            'opened_by' => ['type' => 'INT', 'constraint' => 11],
            'closed_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'opened_at' => ['type' => 'DATETIME', 'null' => true],
            'closed_at' => ['type' => 'DATETIME', 'null' => true],
            'opening_float_cents' => ['type' => 'BIGINT', 'default' => 0],
            'expected_closing_cents' => ['type' => 'BIGINT', 'null' => true],
            'counted_closing_cents' => ['type' => 'BIGINT', 'null' => true],
            'variance_cents' => ['type' => 'BIGINT', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'open'],
            'note' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'branch_id', 'status'], false, false, 'idx_cash_shifts_tenant_branch_status');
        $this->forge->addKey(['tenant_id', 'account_id', 'status'], false, false, 'idx_cash_shifts_tenant_account_status');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('account_id', 'accounts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('opened_by', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('closed_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('cash_shifts', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('cash_shifts', true);
    }
}
