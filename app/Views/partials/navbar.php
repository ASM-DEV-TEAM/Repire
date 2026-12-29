<?php

declare(strict_types=1);

/**
 * AdminLTE 4 Navigation Bar (`app/Views/partials/navbar.php`)
 * Contains: Active Branch Switcher, Quick Action shortcuts (`+ Repair Ticket`, `POS Register`),
 * and User Profile dropdown.
 *
 * @var array<int, array{id: int, code?: string, name: string}> $permittedBranches
 * @var array{id?: int, code?: string, name?: string}|null       $activeBranch
 * @var array{full_name?: string, email?: string, group_role?: string}|object|null $currentUser
 * @var bool                                                     $isPlatformScope
 */
$canCheck = static fn (string $expr): bool => function_exists('can') && auth_user() !== null ? can($expr) : true;

$branches       = $permittedBranches ?? [];
$currentBranch  = $activeBranch ?? null;
$activeBranchId = is_array($currentBranch)
    ? (int) ($currentBranch['id'] ?? 0)
    : (function_exists('branch_id') ? (int) (branch_id() ?? 0) : 0);
$branchLabel    = is_array($currentBranch) && isset($currentBranch['name'])
    ? (string) $currentBranch['name']
    : 'Main Branch';

$userObj = $currentUser ?? (function_exists('auth_user') ? auth_user() : null);
if (is_object($userObj)) {
    $userName  = (string) ($userObj->full_name ?? $userObj->email ?? 'Operator');
    $userEmail = (string) ($userObj->email ?? '');
    $userRole  = (string) ($userObj->group_role ?? 'employee');
} elseif (is_array($userObj)) {
    $userName  = (string) ($userObj['full_name'] ?? $userObj['email'] ?? 'Operator');
    $userEmail = (string) ($userObj['email'] ?? '');
    $userRole  = (string) ($userObj['group_role'] ?? 'employee');
} else {
    $userName  = 'Guest';
    $userEmail = '';
    $userRole  = 'guest';
}

$platformMode = $isPlatformScope ?? false;
?>
<nav class="navbar-nav ms-auto align-items-center gap-2" aria-label="Top navigation">
    <?php if (! $platformMode): ?>
        <!-- Active Branch Switcher (AGENTS.md 8.1) -->
        <?php if (count($branches) > 1): ?>
            <form action="<?= esc(site_url('app/branch/switch'), 'attr') ?>" method="post" class="d-none d-sm-inline-flex align-items-center m-0">
                <?= csrf_field() ?>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-body-secondary text-secondary" title="Active Branch">
                        <i class="bi bi-shop"></i>
                    </span>
                    <select name="branch_id" class="form-select form-select-sm fw-medium" aria-label="Active Branch" onchange="this.form.submit()">
                        <?php foreach ($branches as $branch): ?>
                            <?php $bId = (int) ($branch['id'] ?? 0); ?>
                            <option value="<?= esc((string) $bId, 'attr') ?>" <?= $bId === $activeBranchId ? 'selected' : '' ?>>
                                <?= esc((string) ($branch['name'] ?? 'Branch')) ?>
                                <?= ! empty($branch['code']) ? '(' . esc((string) $branch['code']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        <?php else: ?>
            <span class="badge text-bg-light border px-2 py-2 fw-medium d-none d-sm-inline-flex align-items-center">
                <i class="bi bi-shop text-primary me-1"></i>
                <?= esc($branchLabel) ?>
            </span>
        <?php endif; ?>

        <!-- Quick Action Shortcuts -->
        <?php if ($canCheck('repair.ticket.create')): ?>
            <a href="<?= esc(site_url('app/repairs/create'), 'attr') ?>" class="btn btn-sm btn-primary d-none d-md-inline-flex align-items-center">
                <i class="bi bi-plus-lg me-1"></i>
                <span>Repair Ticket</span>
            </a>
        <?php endif; ?>

        <?php if ($canCheck('pos.sale.create')): ?>
            <a href="<?= esc(site_url('app/pos'), 'attr') ?>" class="btn btn-sm btn-success d-none d-md-inline-flex align-items-center">
                <i class="bi bi-calculator me-1"></i>
                <span>POS Register</span>
            </a>
        <?php endif; ?>
    <?php endif; ?>

    <!-- User Profile Dropdown -->
    <div class="nav-item dropdown user-menu">
        <a href="#" class="nav-link dropdown-toggle d-flex align-items-center gap-2 px-2" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="badge rounded-pill text-bg-secondary text-uppercase"><?= esc($userRole) ?></span>
            <span class="d-none d-md-inline fw-medium text-body"><?= esc($userName) ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 230px;">
            <li class="px-2 py-2 border-bottom mb-2">
                <div class="fw-semibold text-truncate"><?= esc($userName) ?></div>
                <?php if ($userEmail !== ''): ?>
                    <div class="small text-body-secondary text-truncate"><?= esc($userEmail) ?></div>
                <?php endif; ?>
                <div class="small text-body-secondary mt-1">
                    <i class="bi bi-person-badge me-1"></i><?= esc($userRole) ?>
                </div>
            </li>
            <li>
                <a href="<?= esc(site_url($platformMode ? 'platform/dashboard' : 'app/dashboard'), 'attr') ?>" class="dropdown-item rounded">
                    <i class="bi bi-speedometer2 me-2"></i>Dashboard
                </a>
            </li>
            <li><hr class="dropdown-divider my-1"></li>
            <li>
                <form action="<?= esc(site_url('logout'), 'attr') ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="dropdown-item text-danger rounded">
                        <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>
