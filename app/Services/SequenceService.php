<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\TenantContextException;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Config\Database;
use Config\Services;
use DateTimeInterface;
use RuntimeException;
use Throwable;

/**
 * Portable, collision-free document numbering per tenant/branch/doc type/period.
 *
 * Format: {BRANCH}-{DOC}-{YYYYMM}-{0001}
 */
final class SequenceService
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    public function next(string $docType, ?int $branchId = null, ?int $tenantId = null, ?DateTimeInterface $at = null): string
    {
        $docType = strtolower(trim($docType));
        if (preg_match('/^[a-z0-9_]{1,32}$/', $docType) !== 1) {
            throw new \InvalidArgumentException('Document type must contain only lowercase letters, numbers or underscores.');
        }

        $context  = Services::context();
        $tenantId = $tenantId ?? $context->requireTenantId();
        $branchId = $branchId ?? $context->requireBranchId();

        if ($tenantId <= 0) {
            throw TenantContextException::invalidTenantId('sequence', $tenantId);
        }

        if ($branchId <= 0) {
            throw TenantContextException::invalidBranchId('sequence', $branchId);
        }

        $db       = $this->db ?? Database::connect();
        $period   = ($at ?? Time::now())->format('Ym');
        $branch   = $this->findBranch($db, $tenantId, $branchId);
        $code     = strtoupper((string) $branch['code']);

        $db->transException(true)->transStart();

        try {
            $sequence = $this->incrementSequence($db, $tenantId, $branchId, $docType, $period);
            $db->transComplete();
        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        return sprintf('%s-%s-%s-%04d', $code, strtoupper($docType), $period, $sequence);
    }

    /**
     * @return array<string, mixed>
     */
    private function findBranch(BaseConnection $db, int $tenantId, int $branchId): array
    {
        $branch = $db->table('branches')
            ->where('tenant_id', $tenantId)
            ->where('id', $branchId)
            ->get()
            ->getRowArray();

        if ($branch === null) {
            throw TenantContextException::branchMismatch('sequence branch lookup', $tenantId, $branchId);
        }

        return $branch;
    }

    private function incrementSequence(
        BaseConnection $db,
        int $tenantId,
        int $branchId,
        string $docType,
        string $periodKey
    ): int {
        $where = [
            'tenant_id'  => $tenantId,
            'branch_id'  => $branchId,
            'doc_type'   => $docType,
            'period_key' => $periodKey,
        ];

        // INSERT OR IGNORE (SQLite) / INSERT IGNORE (MySQL): portable bootstrap row.
        $db->table('branch_sequences')
            ->ignore(true)
            ->insert($where + ['last_seq' => 0]);

        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $updated = $db->table('branch_sequences')
                ->set('last_seq', 'last_seq + 1', false)
                ->where($where)
                ->update();

            if (! $updated) {
                continue;
            }

            $row = $db->table('branch_sequences')
                ->select('last_seq')
                ->where($where)
                ->get()
                ->getRowArray();

            if ($row === null) {
                continue;
            }

            return (int) $row['last_seq'];
        }

        throw new RuntimeException('Unable to allocate document sequence after multiple attempts.');
    }
}
