<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

final class CreateAccountTransactionsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'account_id' => ['type' => 'INT', 'constraint' => 11],
            'branch_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'ref_type' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'ref_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'amount_delta_cents' => ['type' => 'BIGINT'],
            'balance_before_cents' => ['type' => 'BIGINT'],
            'balance_after_cents' => ['type' => 'BIGINT'],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'account_id'], false, false, 'idx_acctx_tenant_account');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('account_id', 'accounts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('account_transactions', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('account_transactions', true);
    }
}