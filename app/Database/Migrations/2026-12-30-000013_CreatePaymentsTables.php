<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreatePaymentsTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'branch_id' => ['type' => 'INT', 'constraint' => 11],
            'payment_no' => ['type' => 'VARCHAR', 'constraint' => 40],
            'ref_type' => ['type' => 'VARCHAR', 'constraint' => 32],
            'ref_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'party_type' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'party_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'posted'],
            'total_cents' => ['type' => 'BIGINT', 'default' => 0],
            'received_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'paid_at' => ['type' => 'DATETIME', 'null' => true],
            'shift_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'note' => ['type' => 'TEXT', 'null' => true],
            'reversal_of_payment_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'payment_no'], 'uniq_payments_tenant_no');
        $this->forge->addKey(['tenant_id', 'ref_type', 'ref_id'], false, false, 'idx_payments_tenant_ref');
        $this->forge->addKey(['tenant_id', 'party_type', 'party_id'], false, false, 'idx_payments_tenant_party');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('received_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('shift_id', 'cash_shifts', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('payments', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'payment_id' => ['type' => 'INT', 'constraint' => 11],
            'method' => ['type' => 'VARCHAR', 'constraint' => 32],
            'account_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'amount_cents' => ['type' => 'BIGINT'],
            'reference_no' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'payment_id'], false, false, 'idx_payment_lines_tenant_payment');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('account_id', 'accounts', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('payment_lines', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('payment_lines', true);
        $this->forge->dropTable('payments', true);
    }
}
