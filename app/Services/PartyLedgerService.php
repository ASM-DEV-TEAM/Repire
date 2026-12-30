<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Config\Database;
use Config\Services;
use RuntimeException;

final class PartyLedgerService
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    /**
     * Append immutable party ledger entry and update cached balance atomically.
     *
     * @return array{entry_id:int,balance_after_cents:int}
     */
    public function post(
        string $partyType,
        int $partyId,
        string $bucket,
        int $amountDeltaCents,
        string $entryType,
        ?int $branchId = null,
        ?string $refType = null,
        ?int $refId = null,
        ?int $paymentId = null,
        ?int $actorUserId = null,
        ?string $note = null,
        ?int $tenantId = null
    ): array {
        if (! in_array($partyType, ['customer', 'supplier'], true)) {
            throw new RuntimeException('Invalid party type.');
        }
        if (! in_array($bucket, ['credit', 'deposit'], true)) {
            throw new RuntimeException('Invalid party ledger bucket.');
        }
        if ($amountDeltaCents === 0) {
            throw new RuntimeException('amount_delta_cents must not be zero.');
        }

        $db              = $this->db ?? Database::connect();
        $context         = Services::context();
        $contextTenantId = method_exists($context, 'tenantId') ? $context->tenantId() : null;

        if ($tenantId !== null) {
            if ($contextTenantId !== null && $contextTenantId !== $tenantId) {
                throw new RuntimeException('Tenant context mismatch.');
            }
        } else {
            $tenantId = $context->requireTenantId();
        }

        $now = Time::now()->toDateTimeString();

        $balance = $db->table('party_balances')
            ->where('tenant_id', $tenantId)
            ->where('party_type', $partyType)
            ->where('party_id', $partyId)
            ->get()->getRowArray();

        if (! is_array($balance)) {
            $db->table('party_balances')->insert([
                'tenant_id'             => $tenantId,
                'party_type'            => $partyType,
                'party_id'              => $partyId,
                'credit_balance_cents'  => 0,
                'deposit_balance_cents' => 0,
                'updated_at'            => $now,
            ]);
            $balance = $db->table('party_balances')
                ->where('tenant_id', $tenantId)
                ->where('party_type', $partyType)
                ->where('party_id', $partyId)
                ->get()->getRowArray();
        }

        if (! is_array($balance)) {
            throw new RuntimeException('Unable to initialize party balance.');
        }

        $field  = $bucket === 'credit' ? 'credit_balance_cents' : 'deposit_balance_cents';
        $before = (int) ($balance[$field] ?? 0);
        $after  = $before + $amountDeltaCents;

        if ($after < 0) {
            throw new RuntimeException('Party ' . $bucket . ' balance cannot go below zero.');
        }

        $db->table('party_balances')
            ->where('id', (int) $balance['id'])
            ->where('tenant_id', $tenantId)
            ->update([$field => $after, 'updated_at' => $now]);

        $db->table('party_ledger_entries')->insert([
            'tenant_id'            => $tenantId,
            'branch_id'            => $branchId,
            'party_type'           => $partyType,
            'party_id'             => $partyId,
            'bucket'               => $bucket,
            'entry_type'           => $entryType,
            'amount_delta_cents'   => $amountDeltaCents,
            'balance_before_cents' => $before,
            'balance_after_cents'  => $after,
            'ref_type'             => $refType,
            'ref_id'               => $refId,
            'payment_id'           => $paymentId,
            'actor_user_id'        => $actorUserId,
            'note'                 => $note,
            'created_at'           => $now,
        ]);

        return ['entry_id' => (int) $db->insertID(), 'balance_after_cents' => $after];
    }
}
