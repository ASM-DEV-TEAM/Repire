<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tenant party role tables: customers, suppliers.
 *
 * Personal/contact info lives in `people`; these tables hold role-specific data.
 */
final class CreatePeopleTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'person_id' => ['type' => 'INT', 'constraint' => 11],
            'code' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'is_walk_in' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('person_id', false, false, 'idx_customers_person');
        $this->forge->addKey(['tenant_id', 'code'], false, false, 'idx_customers_tenant_code');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('person_id', 'people', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('customers', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'person_id' => ['type' => 'INT', 'constraint' => 11],
            'company_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('person_id', false, false, 'idx_suppliers_person');
        $this->forge->addKey(['tenant_id', 'company_name'], false, false, 'idx_suppliers_tenant_company');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('person_id', 'people', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('suppliers', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('suppliers', true);
        $this->forge->dropTable('customers', true);
    }
}
