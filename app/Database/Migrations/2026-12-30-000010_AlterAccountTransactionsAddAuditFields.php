<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 6 (Slice A) - Add missing audit fields to account_transactions.
 * Additive only: original migration 000005 is historical.
 */
final class AlterAccountTransactionsAddAuditFields extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('account_transactions', [
            'shift_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'trans_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
            ],
            'payment_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
            ],
            'actor_user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
        ]);

        $this->addIndexIfMissing('account_transactions', 'idx_acctx_tenant_branch_acct_created', ['tenant_id', 'branch_id', 'account_id', 'created_at']);
        $this->addIndexIfMissing('account_transactions', 'idx_acctx_tenant_ref', ['tenant_id', 'ref_type', 'ref_id']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('account_transactions', 'idx_acctx_tenant_branch_acct_created');
        $this->dropIndexIfExists('account_transactions', 'idx_acctx_tenant_ref');

        if ($this->db->DBDriver !== 'SQLite3') {
            $this->forge->dropColumn('account_transactions', ['actor_user_id', 'payment_method', 'trans_type', 'shift_id']);
        }
    }

    /** @param list<string> $columns */
    private function addIndexIfMissing(string $table, string $name, array $columns): void
    {
        if ($this->indexExists($table, $name)) {
            return;
        }

        $cols = implode(', ', array_map(fn (string $col): string => $this->db->protectIdentifiers($col), $columns));
        $this->db->query('CREATE INDEX ' . $this->db->protectIdentifiers($name) . ' ON ' . $this->db->protectIdentifiers($table) . ' (' . $cols . ')');
    }

    private function dropIndexIfExists(string $table, string $name): void
    {
        if (! $this->indexExists($table, $name)) {
            return;
        }

        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->query('DROP INDEX ' . $this->db->protectIdentifiers($name));
            return;
        }

        $this->db->query('DROP INDEX ' . $this->db->protectIdentifiers($name) . ' ON ' . $this->db->protectIdentifiers($table));
    }

    private function indexExists(string $table, string $name): bool
    {
        try {
            $indexes = $this->db->getIndexData($table);
        } catch (\Throwable) {
            return false;
        }

        foreach ($indexes as $index) {
            if (strtolower((string) ($index->name ?? '')) === strtolower($name)) {
                return true;
            }
        }

        return false;
    }
}
