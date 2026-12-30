<?php

declare(strict_types=1);

/**
 * AdminLTE 4 Footer (`app/Views/partials/footer.php`)
 *
 * @var int|null $year
 */
$currentYear = $year ?? (int) date('Y');
?>
<footer class="app-footer border-top bg-body">
    <div class="float-end d-none d-sm-inline text-body-secondary">
        <i class="bi bi-shield-check text-success me-1"></i>
        Repair &amp; POS SaaS
    </div>
    <strong>&copy; <?= esc((string) $currentYear) ?> Repire</strong>
    <span class="text-body-secondary">&mdash; Unix Discipline &amp; Pragmatic Hybrid HMVC.</span>
</footer>
