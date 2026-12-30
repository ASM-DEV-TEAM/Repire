<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Merge customers/suppliers into partners (customer|supplier|both).
 * Historical 000003 remains untouched.
 */
final class CreatePartnersTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'person_id' => ['type' => 'INT', 'constraint' => 11],
            'type' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'customer'],
            'code' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'company_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'is_walk_in' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'type'], false, false, 'idx_partners_tenant_type');
        $this->forge->addKey(['tenant_id', 'code'], false, false, 'idx_partners_tenant_code');
        $this->forge->addKey('person_id', false, false, 'idx_partners_person');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('person_id', 'people', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('partners', true);

        $this->copyCustomers();
        $this->copySuppliers();

        $this->forge->dropTable('suppliers', true);
        $this->forge->dropTable('customers', true);
    }

    public function down(): void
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

        $this->forge->dropTable('partners', true);
    }

    private function copyCustomers(): void
    {
        if (! $this->db->tableExists('customers')) {
            return;
        }

        $rows = $this->db->table('customers')->get()->getResultArray();
        foreach ($rows as $row) {
            $this->db->table('partners')->insert([
                'tenant_id' => (int) $row['tenant_id'],
                'person_id' => (int) $row['person_id'],
                'type' => 'customer',
                'code' => $row['code'] ?? null,
                'company_name' => null,
                'is_walk_in' => (int) ($row['is_walk_in'] ?? 0),
                'is_active' => 1,
                'created_at' => $row['created_at'] ?? null,
                'updated_at' => $row['updated_at'] ?? null,
            ]);
        }
    }

    private function copySuppliers(): void
    {
        if (! $this->db->tableExists('suppliers')) {
            return;
        }

        $rows = $this->db->table('suppliers')->get()->getResultArray();
        foreach ($rows as $row) {
            $this->db->table('partners')->insert([
                'tenant_id' => (int) $row['tenant_id'],
                'person_id' => (int) $row['person_id'],
                'type' => 'supplier',
                'code' => null,
                'company_name' => $row['company_name'] ?? null,
                'is_walk_in' => 0,
                'is_active' => (int) ($row['is_active'] ?? 1),
                'created_at' => $row['created_at'] ?? null,
                'updated_at' => $row['updated_at'] ?? null,
            ]);
        }
    }
}
