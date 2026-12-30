<?= $this->extend('layouts/adminlte') ?>
<?= $this->section('content') ?>
<?php
/** @var list<array<string,mixed>> $accounts */
/** @var list<array<string,mixed>> $shifts */
/** @var list<array<string,mixed>> $expenses */
/** @var list<array<string,mixed>> $payments */
/** @var list<array<string,mixed>> $customers */
/** @var list<array<string,mixed>> $suppliers */
$money = static fn (mixed $cents): string => number_format(((int) $cents) / 100, 2);
?>
<div class="row g-3">
  <div class="col-12 col-xl-5">
    <div class="card card-outline card-primary">
      <div class="card-header"><h3 class="card-title"><i class="bi bi-wallet2 me-2"></i>Accounts</h3></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm table-striped mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Branch</th><th class="text-end">Balance</th></tr></thead>
            <tbody>
            <?php foreach ($accounts as $a): ?>
              <tr>
                <td><code><?= esc((string) $a['code']) ?></code></td>
                <td><?= esc((string) $a['name']) ?></td>
                <td><span class="badge text-bg-secondary"><?= esc((string) $a['account_type']) ?></span></td>
                <td><?= esc($a['branch_id'] !== null ? (string) $a['branch_id'] : 'Tenant') ?></td>
                <td class="text-end"><?= esc($money($a['balance_cents'] ?? 0)) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if ($accounts === []): ?><tr><td colspan="5" class="text-center text-body-secondary py-3">No accounts.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php if (function_exists('can') && can('accounting.account.manage')): ?>
      <div class="card-footer">
        <form method="post" action="<?= esc(site_url('accounting/accounts'), 'attr') ?>" class="row g-2">
          <?= csrf_field() ?>
          <div class="col-4"><input name="code" class="form-control form-control-sm" placeholder="Code" required></div>
          <div class="col-8"><input name="name" class="form-control form-control-sm" placeholder="Account name" required></div>
          <div class="col-6">
            <select name="account_type" class="form-select form-select-sm">
              <?php foreach (['cash','bank','qr','card','ar','customer_deposit','other'] as $t): ?>
                <option value="<?= esc($t, 'attr') ?>"><?= esc($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-3">
            <select name="scope" class="form-select form-select-sm"><option value="branch">Branch</option><option value="tenant">Tenant</option></select>
          </div>
          <div class="col-3"><button class="btn btn-sm btn-primary w-100">Add</button></div>
        </form>
      </div>
      <?php endif; ?>
    </div>

    <div class="card card-outline card-warning">
      <div class="card-header"><h3 class="card-title"><i class="bi bi-clock-history me-2"></i>Cash Shifts</h3></div>
      <div class="card-body">
        <?php if (! empty($cashShiftEnabled)): ?>
          <?php if (function_exists('can') && can('accounting.shift.open')): ?>
          <form method="post" action="<?= esc(site_url('accounting/shifts/open'), 'attr') ?>" class="row g-2 mb-3">
            <?= csrf_field() ?>
            <div class="col-6"><select name="account_id" class="form-select form-select-sm"><?php foreach ($accounts as $a): if (($a['account_type'] ?? '') === 'cash'): ?><option value="<?= esc((string)$a['id'],'attr') ?>"><?= esc((string)$a['name']) ?></option><?php endif; endforeach; ?></select></div>
            <div class="col-3"><input name="opening_float_cents" type="number" class="form-control form-control-sm" placeholder="Open cents" value="0"></div>
            <div class="col-3"><button class="btn btn-sm btn-warning w-100">Open</button></div>
          </form>
          <?php endif; ?>
          <div class="table-responsive">
            <table class="table table-sm mb-0"><thead><tr><th>ID</th><th>Account</th><th>Status</th><th class="text-end">Counted</th><th></th></tr></thead><tbody>
              <?php foreach ($shifts as $s): ?>
                <tr>
                  <td>#<?= esc((string)$s['id']) ?></td>
                  <td><?= esc((string)$s['account_id']) ?></td>
                  <td><span class="badge <?= ($s['status'] ?? '') === 'open' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= esc((string)$s['status']) ?></span></td>
                  <td class="text-end"><?= esc($s['counted_closing_cents'] !== null ? $money($s['counted_closing_cents']) : '-') ?></td>
                  <td class="text-end">
                    <?php if (($s['status'] ?? '') === 'open' && function_exists('can') && can('accounting.shift.close')): ?>
                    <form method="post" action="<?= esc(site_url('accounting/shifts/'.$s['id'].'/close'), 'attr') ?>" class="d-flex gap-1 justify-content-end">
                      <?= csrf_field() ?>
                      <input name="counted_closing_cents" type="number" class="form-control form-control-sm" style="max-width:110px" placeholder="Counted cents" required>
                      <button class="btn btn-sm btn-outline-secondary">Close</button>
                    </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if ($shifts === []): ?><tr><td colspan="5" class="text-center text-body-secondary py-2">No shifts.</td></tr><?php endif; ?>
            </tbody></table>
          </div>
        <?php else: ?>
          <div class="text-body-secondary small">
            Cash shift is <span class="fw-semibold">disabled</span> for this shop. Payments/expenses can still be recorded.
            Enable it in <a href="<?= esc(site_url('settings'), 'attr') ?>">Settings → Accounting</a> when you need cash drawer control.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-7">
    <div class="card card-outline card-danger">
      <div class="card-header"><h3 class="card-title"><i class="bi bi-cash-stack me-2"></i>Record Expense</h3></div>
      <div class="card-body">
        <?php if (function_exists('can') && can('accounting.expense.create')): ?>
        <form method="post" action="<?= esc(site_url('accounting/expenses'), 'attr') ?>" class="row g-2">
          <?= csrf_field() ?>
          <div class="col-md-4"><select name="account_id" class="form-select form-select-sm" required><option value="">Account...</option><?php foreach ($accounts as $a): ?><option value="<?= esc((string)$a['id'],'attr') ?>"><?= esc((string)$a['name']) ?> (<?= esc((string)$a['account_type']) ?>)</option><?php endforeach; ?></select></div>
          <div class="col-md-2"><input name="amount_cents" type="number" min="1" class="form-control form-control-sm" placeholder="Amount cents" required></div>
          <div class="col-md-3"><input name="category" class="form-control form-control-sm" placeholder="Category" required></div>
          <div class="col-md-3"><input name="payee_name" class="form-control form-control-sm" placeholder="Payee (optional)"></div>
          <div class="col-md-9"><input name="note" class="form-control form-control-sm" placeholder="Note"></div>
          <div class="col-md-3"><button class="btn btn-sm btn-danger w-100">Save Expense</button></div>
        </form>
        <?php endif; ?>
        <hr>
        <div class="table-responsive">
          <table class="table table-sm mb-0"><thead><tr><th>Doc</th><th>Category</th><th>Account</th><th class="text-end">Amount</th><th>When</th></tr></thead><tbody>
          <?php foreach ($expenses as $e): ?>
            <tr><td><?= esc((string)$e['doc_no']) ?></td><td><?= esc((string)$e['category']) ?></td><td><?= esc((string)$e['account_id']) ?></td><td class="text-end"><?= esc($money($e['amount_cents'])) ?></td><td class="small text-body-secondary"><?= esc((string)($e['created_at'] ?? '')) ?></td></tr>
          <?php endforeach; ?>
          <?php if ($expenses === []): ?><tr><td colspan="5" class="text-center text-body-secondary py-2">No expenses.</td></tr><?php endif; ?>
          </tbody></table>
        </div>
      </div>
    </div>

    <div class="card card-outline card-success">
      <div class="card-header"><h3 class="card-title"><i class="bi bi-cash-coin me-2"></i>Record Payment (multi-method / partial)</h3></div>
      <div class="card-body">
        <?php if (function_exists('can') && can('accounting.payment.collect')): ?>
        <form method="post" action="<?= esc(site_url('accounting/payments'), 'attr') ?>">
          <?= csrf_field() ?>
          <div class="row g-2 mb-2">
            <div class="col-md-3"><input name="ref_type" class="form-control form-control-sm" placeholder="ref_type (manual)" value="manual"></div>
            <div class="col-md-2"><input name="ref_id" type="number" class="form-control form-control-sm" placeholder="ref_id"></div>
            <div class="col-md-2"><select name="party_type" class="form-select form-select-sm"><option value="">No party</option><option value="customer">customer</option><option value="supplier">supplier</option></select></div>
            <div class="col-md-2"><input name="party_id" type="number" class="form-control form-control-sm" placeholder="party_id"></div>
            <div class="col-md-3"><input name="note" class="form-control form-control-sm" placeholder="Note"></div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-2">
              <thead><tr><th>Method</th><th>Account</th><th>Amount (cents)</th><th>Reference</th></tr></thead>
              <tbody>
              <?php for ($i = 0; $i < 3; $i++): ?>
                <tr>
                  <td><select name="method[]" class="form-select form-select-sm"><option value="">-</option><?php foreach (['cash','transfer','qr','card','credit','deposit'] as $m): ?><option value="<?= $m ?>"><?= $m ?></option><?php endforeach; ?></select></td>
                  <td><select name="account_id[]" class="form-select form-select-sm"><option value="">-</option><?php foreach ($accounts as $a): ?><option value="<?= esc((string)$a['id'],'attr') ?>"><?= esc((string)$a['name']) ?> (<?= esc((string)$a['account_type']) ?>)</option><?php endforeach; ?></select></td>
                  <td><input name="amount_cents[]" type="number" min="0" class="form-control form-control-sm" placeholder="0"></td>
                  <td><input name="reference_no[]" class="form-control form-control-sm" placeholder="ref no"></td>
                </tr>
              <?php endfor; ?>
              </tbody>
            </table>
          </div>
          <button class="btn btn-sm btn-success">Record Payment</button>
        </form>
        <?php endif; ?>
        <hr>
        <div class="small text-body-secondary mb-2">Recent payments</div>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>No</th><th>Ref</th><th>Party</th><th class="text-end">Total</th><th>Status</th></tr></thead><tbody>
          <?php foreach ($payments as $p): ?>
            <tr><td><?= esc((string)$p['payment_no']) ?></td><td><?= esc((string)$p['ref_type']) ?>#<?= esc((string)($p['ref_id'] ?? '')) ?></td><td><?= esc((string)($p['party_type'] ?? '-')) ?> <?= esc((string)($p['party_id'] ?? '')) ?></td><td class="text-end"><?= esc($money($p['total_cents'])) ?></td><td><?= esc((string)$p['status']) ?></td></tr>
          <?php endforeach; ?>
          <?php if ($payments === []): ?><tr><td colspan="5" class="text-center text-body-secondary py-2">No payments.</td></tr><?php endif; ?>
        </tbody></table></div>
      </div>
    </div>

    <div class="card card-outline card-info">
      <div class="card-header"><h3 class="card-title"><i class="bi bi-piggy-bank me-2"></i>Deposit / Credit Settlement</h3></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <div class="fw-semibold mb-2">Receive Deposit</div>
            <form method="post" action="<?= esc(site_url('accounting/deposits'), 'attr') ?>" class="row g-2">
              <?= csrf_field() ?>
              <div class="col-6"><select name="party_type" class="form-select form-select-sm"><option value="customer">customer</option><option value="supplier">supplier</option></select></div>
              <div class="col-6"><input name="party_id" type="number" class="form-control form-control-sm" placeholder="party_id" required></div>
              <div class="col-12"><select name="receive_account_id" class="form-select form-select-sm" required><option value="">Receive into account...</option><?php foreach ($accounts as $a): if (in_array($a['account_type'], ['cash','bank','qr','card'], true)): ?><option value="<?= esc((string)$a['id'],'attr') ?>"><?= esc((string)$a['name']) ?></option><?php endif; endforeach; ?></select></div>
              <div class="col-12"><select name="deposit_liability_account_id" class="form-select form-select-sm" required><option value="">Deposit liability account...</option><?php foreach ($accounts as $a): if (($a['account_type'] ?? '') === 'customer_deposit'): ?><option value="<?= esc((string)$a['id'],'attr') ?>"><?= esc((string)$a['name']) ?></option><?php endif; endforeach; ?></select></div>
              <div class="col-6"><input name="amount_cents" type="number" min="1" class="form-control form-control-sm" placeholder="Amount cents" required></div>
              <div class="col-6"><select name="receive_method" class="form-select form-select-sm"><?php foreach (['cash','transfer','qr','card'] as $m): ?><option value="<?= $m ?>"><?= $m ?></option><?php endforeach; ?></select></div>
              <div class="col-12"><button class="btn btn-sm btn-info">Receive Deposit</button></div>
            </form>
          </div>
          <div class="col-md-6">
            <div class="fw-semibold mb-2">Settle Credit</div>
            <form method="post" action="<?= esc(site_url('accounting/credit-settlements'), 'attr') ?>" class="row g-2">
              <?= csrf_field() ?>
              <div class="col-6"><select name="party_type" class="form-select form-select-sm"><option value="customer">customer</option><option value="supplier">supplier</option></select></div>
              <div class="col-6"><input name="party_id" type="number" class="form-control form-control-sm" placeholder="party_id" required></div>
              <div class="col-12"><select name="receive_account_id" class="form-select form-select-sm" required><option value="">Receive/pay account...</option><?php foreach ($accounts as $a): if (in_array($a['account_type'], ['cash','bank','qr','card'], true)): ?><option value="<?= esc((string)$a['id'],'attr') ?>"><?= esc((string)$a['name']) ?></option><?php endif; endforeach; ?></select></div>
              <div class="col-12"><select name="ar_account_id" class="form-select form-select-sm" required><option value="">AR account...</option><?php foreach ($accounts as $a): if (($a['account_type'] ?? '') === 'ar'): ?><option value="<?= esc((string)$a['id'],'attr') ?>"><?= esc((string)$a['name']) ?></option><?php endif; endforeach; ?></select></div>
              <div class="col-6"><input name="amount_cents" type="number" min="1" class="form-control form-control-sm" placeholder="Amount cents" required></div>
              <div class="col-6"><select name="receive_method" class="form-select form-select-sm"><?php foreach (['cash','transfer','qr','card'] as $m): ?><option value="<?= $m ?>"><?= $m ?></option><?php endforeach; ?></select></div>
              <div class="col-12"><button class="btn btn-sm btn-outline-info">Settle Credit</button></div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="mt-3">
  <a class="btn btn-outline-primary btn-sm" href="<?= esc(site_url('accounting/ledger'), 'attr') ?>"><i class="bi bi-journal-text me-1"></i>Open Ledger</a>
</div>
<?= $this->endSection() ?>
