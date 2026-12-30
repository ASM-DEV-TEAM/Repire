<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateSubscriptionBillingTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'plan_code' => ['type' => 'VARCHAR', 'constraint' => 32],
            'intent' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'new'],
            'amount_cents' => ['type' => 'BIGINT', 'default' => 0],
            'currency_code' => ['type' => 'VARCHAR', 'constraint' => 3, 'default' => 'THB'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending_payment'],
            'period_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 30],
            'starts_at' => ['type' => 'DATETIME', 'null' => true],
            'ends_at' => ['type' => 'DATETIME', 'null' => true],
            'payment_method' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'manual_transfer'],
            'provider_ref' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'payment_token_hash' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'payment_token_expires_at' => ['type' => 'DATETIME', 'null' => true],
            'note' => ['type' => 'TEXT', 'null' => true],
            'snapshot' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'reviewed_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_sub_orders_tenant_status');
        $this->forge->addKey('payment_token_hash', false, false, 'idx_sub_orders_token_hash');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('subscription_orders', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'order_id' => ['type' => 'INT', 'constraint' => 11],
            'amount_cents' => ['type' => 'BIGINT', 'default' => 0],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'submitted'],
            'method' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'manual_transfer'],
            'reference' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'note' => ['type' => 'TEXT', 'null' => true],
            'proof_path' => ['type' => 'TEXT', 'null' => true],
            'confirmed_by' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'confirmed_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'order_id'], false, false, 'idx_sub_payments_tenant_order');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'subscription_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('subscription_payments', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('subscription_payments', true);
        $this->forge->dropTable('subscription_orders', true);
    }
}
