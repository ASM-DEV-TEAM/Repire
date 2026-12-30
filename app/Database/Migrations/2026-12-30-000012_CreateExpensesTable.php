<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateExpensesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'branch_id' => ['type' => 'INT', 'constraint' => 11],
            'account_id' => ['type' => 'INT', 'constraint' => 11],
            'shift_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'doc_no' => ['type' => 'VARCHAR', 'constraint' => 40],
            'category' => ['type' => 'VARCHAR', 'constraint' => 64],
            'amount_cents' => ['type' => 'BIGINT'],
            'payee_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'note' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'doc_no'], 'uniq_expenses_tenant_doc_no');
        $this->forge->addKey(['tenant_id', 'branch_id', 'created_at'], false, false, 'idx_expenses_tenant_branch_created');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('account_id', 'accounts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('shift_id', 'cash_shifts', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('expenses', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('expenses', true);
    }
}
