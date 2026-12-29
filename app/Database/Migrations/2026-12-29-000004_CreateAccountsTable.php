<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 2.6 - Early Accounting `accounts` table for tenant registration.
 *
 * Full Accounting schema (cash_shifts, expenses, account_transactions) is
 * created in Phase 6.1. This table is required now so tenant registration can
 * create the default Cash Drawer Account atomically.
 */
final class CreateAccountsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'tenant_id' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'branch_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'account_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'default'    => 'cash',
            ],
            'balance_cents' => [
                'type'       => 'BIGINT',
                'default'    => 0,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'code'], 'uniq_accounts_tenant_code');
        $this->forge->addKey(['tenant_id', 'branch_id'], false, false, 'idx_accounts_tenant_branch');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('accounts', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('accounts', true);
    }
}
