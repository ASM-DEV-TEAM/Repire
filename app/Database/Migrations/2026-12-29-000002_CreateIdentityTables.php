<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Core identity tables: people, users, employee_invites.
 *
 * - people: central tenant-scoped personal/contact info
 * - users: global login identity (platform or tenant)
 * - employee_invites: pending tenant staff invitations
 */
final class CreateIdentityTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'tax_id' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'address' => ['type' => 'TEXT', 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['tenant_id', 'first_name'], false, false, 'idx_people_tenant_first_name');
        $this->forge->addKey(['tenant_id', 'phone'], false, false, 'idx_people_tenant_phone');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('people', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'person_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 190],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => ''],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'group_role' => ['type' => 'VARCHAR', 'constraint' => 32],
            'is_root' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'must_change_password' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'active'],
            'permissions_version' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email', 'uniq_users_email');
        $this->forge->addKey(['tenant_id', 'group_role'], false, false, 'idx_users_tenant_role');
        $this->forge->addKey(['tenant_id', 'status'], false, false, 'idx_users_tenant_status');
        $this->forge->addKey('person_id', false, false, 'idx_users_person');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('person_id', 'people', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('users', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'tenant_id' => ['type' => 'INT', 'constraint' => 11],
            'invited_by_user_id' => ['type' => 'INT', 'constraint' => 11],
            'email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'group_role' => ['type' => 'VARCHAR', 'constraint' => 32],
            'branch_assignments_json' => ['type' => 'TEXT', 'null' => true],
            'token_hash' => ['type' => 'VARCHAR', 'constraint' => 64],
            'expires_at' => ['type' => 'DATETIME'],
            'accepted_user_id' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'accepted_at' => ['type' => 'DATETIME', 'null' => true],
            'revoked_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('token_hash', 'uniq_employee_invites_token_hash');
        $this->forge->addKey(['tenant_id', 'expires_at'], false, false, 'idx_employee_invites_tenant_expires');
        $this->forge->addKey('invited_by_user_id', false, false, 'idx_employee_invites_inviter');
        $this->forge->addKey('accepted_user_id', false, false, 'idx_employee_invites_accepted_user');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('invited_by_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('employee_invites', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('employee_invites', true);
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('people', true);
    }
}
