<?php
declare(strict_types=1);
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

final class CreateSubscriptionPlansTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 32],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'description' => ['type' => 'TEXT', 'null' => true],
            'branch_limit' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'staff_limit' => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
            'enabled_modules' => ['type' => 'TEXT', 'null' => true],
            'price_cents' => ['type' => 'BIGINT', 'default' => 0],
            'billing_period_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 30],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code', 'uniq_subscription_plans_code');
        $this->forge->createTable('subscription_plans', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('subscription_plans', true);
    }
}