<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreatePartyLedgerTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'party_type' => ['type' => 'VARCHAR', 'constraint' => 32], // customer|supplier
            'party_id' => ['type' => 'INT', 'constraint' => 11],
            'credit_balance_cents' => ['type' => 'BIGINT', 'default' => 0],
            'deposit_balance_cents' => ['type' => 'BIGINT', 'default' => 0],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'party_type', 'party_id'], 'uniq_party_balances_tenant_party');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('party_balances', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'branch_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'party_type' => ['type' => 'VARCHAR', 'constraint' => 32],
            'party_id' => ['type' => 'INT', 'constraint' => 11],
            'bucket' => ['type' => 'VARCHAR', 'constraint' => 16], // credit|deposit
            'entry_type' => ['type' => 'VARCHAR', 'constraint' => 32],
            'amount_delta_cents' => ['type' => 'BIGINT'],
            'balance_before_cents' => ['type' => 'BIGINT'],
            'balance_after_cents' => ['type' => 'BIGINT'],
            'ref_type' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'ref_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'payment_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'actor_user_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'note' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'party_type', 'party_id', 'created_at'], false, false, 'idx_party_ledger_tenant_party_created');
        $this->forge->addKey(['tenant_id', 'ref_type', 'ref_id'], false, false, 'idx_party_ledger_tenant_ref');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('actor_user_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('party_ledger_entries', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('party_ledger_entries', true);
        $this->forge->dropTable('party_balances', true);
    }
}
