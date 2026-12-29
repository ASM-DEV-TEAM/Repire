<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 1.1 — Core Tenancy Tables: tenants, branches, branch_sequences.
 *
 * Portable SQLite3 <-> MySQL Forge definitions (no dialect-specific DDL).
 */
final class CreateTenancyTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'auto_increment' => true,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'default'    => 'active',
            ],
            'currency_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 3,
                'default'    => 'THB',
            ],
            'tax_rate_bps' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'enabled_modules' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'settings_json' => [
                'type' => 'TEXT',
                'null' => true,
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
        $this->forge->addUniqueKey('slug', 'uniq_tenants_slug');
        $this->forge->createTable('tenants', true);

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
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
            ],
            'address' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'is_main' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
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
        $this->forge->addUniqueKey(['tenant_id', 'code'], 'uniq_branches_tenant_code');
        $this->forge->addKey(['tenant_id', 'is_main'], false, false, 'idx_branches_tenant_main');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('branches', true);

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
            ],
            'doc_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
            ],
            'period_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
            ],
            'last_seq' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(
            ['tenant_id', 'branch_id', 'doc_type', 'period_key'],
            'uniq_branch_sequences_scope'
        );
        $this->forge->addKey('branch_id', false, false, 'idx_branch_sequences_branch');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('branch_sequences', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('branch_sequences', true);
        $this->forge->dropTable('branches', true);
        $this->forge->dropTable('tenants', true);
    }
}
