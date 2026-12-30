<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<?php
/** @var list<array<string,mixed>> $transactions */
/** @var list<array<string,mixed>> $accounts */
/** @var list<array<string,mixed>> $partyBalances */
$money = static fn (mixed $cents): string => number_format(((int) $cents) / 100, 2);
?>
<div class="card card-outline card-primary">
  <div class="card-header">
    <h3 class="card-title"><i class="bi bi-journal-text me-2"></i>Account Transactions (append-only)</h3>
    <div class="card-tools"><a href="<?= esc(site_url('accounting'), 'attr') ?>" class="btn btn-tool">Back</a></div>
  </div>
  <div class="card-body">
    <form method="get" action="<?= esc(site_url('accounting/ledger'), 'attr') ?>" class="row g-2 mb-3">
      <div class="col-md-4">
        <select name="account_id" class="form-select form-select-sm">
          <option value="0">All accounts</option>
          <?php foreach ($accounts as $a): ?>
            <option value="<?= esc((string)$a['id'], 'attr') ?>" <?= ((int)($selectedAccountId ?? 0) === (int)$a['id']) ? 'selected' : '' ?>><?= esc((string)$a['name']) ?> (<?= esc((string)$a['code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2"><button class="btn btn-sm btn-primary">Filter</button></div>
    </form>

    <div class="table-responsive">
      <table class="table table-sm table-striped align-middle">
        <thead><tr>
          <th>ID</th><th>Time</th><th>Account</th><th>Type</th><th>Method</th><th>Ref</th><th class="text-end">Delta</th><th class="text-end">Before</th><th class="text-end">After</th><th>Actor</th><th>Note</th>
        </tr></thead>
        <tbody>
        <?php foreach ($transactions as $tx): ?>
          <?php $delta = (int) ($tx['amount_delta_cents'] ?? 0); ?>
          <tr>
            <td><?= esc((string)$tx['id']) ?></td>
            <td class="small text-body-secondary"><?= esc((string)($tx['created_at'] ?? '')) ?></td>
            <td><?= esc((string)$tx['account_id']) ?></td>
            <td><?= esc((string)($tx['trans_type'] ?? '')) ?></td>
            <td><?= esc((string)($tx['payment_method'] ?? '')) ?></td>
            <td class="small"><?= esc((string)($tx['ref_type'] ?? '')) ?>#<?= esc((string)($tx['ref_id'] ?? '')) ?></td>
            <td class="text-end <?= $delta >= 0 ? 'text-success' : 'text-danger' ?>"><?= $delta >= 0 ? '+' : '' ?><?= esc($money($delta)) ?></td>
            <td class="text-end"><?= esc($money($tx['balance_before_cents'] ?? 0)) ?></td>
            <td class="text-end fw-semibold"><?= esc($money($tx['balance_after_cents'] ?? 0)) ?></td>
            <td><?= esc((string)($tx['actor_user_id'] ?? '')) ?></td>
            <td class="small"><?= esc((string)($tx['description'] ?? '')) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($transactions === []): ?><tr><td colspan="11" class="text-center text-body-secondary py-3">No transactions.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if ($partyBalances !== []): ?>
<div class="card card-outline card-info mt-3">
  <div class="card-header"><h3 class="card-title">Party Balance</h3></div>
  <div class="card-body p-0">
    <table class="table table-sm mb-0"><thead><tr><th>Party</th><th>ID</th><th class="text-end">Credit balance</th><th class="text-end">Deposit balance</th></tr></thead>
      <tbody>
      <?php foreach ($partyBalances as $b): ?>
        <tr><td><?= esc((string)$b['party_type']) ?></td><td><?= esc((string)$b['party_id']) ?></td><td class="text-end"><?= esc($money($b['credit_balance_cents'])) ?></td><td class="text-end"><?= esc($money($b['deposit_balance_cents'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
