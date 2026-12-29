<?php

declare(strict_types=1);

$session = session();

$flashTypes = [
    'success' => ['class' => 'alert-success', 'icon' => 'bi-check-circle-fill'],
    'error'   => ['class' => 'alert-danger', 'icon' => 'bi-exclamation-octagon-fill'],
    'warning' => ['class' => 'alert-warning', 'icon' => 'bi-exclamation-triangle-fill'],
    'info'    => ['class' => 'alert-info', 'icon' => 'bi-info-circle-fill'],
];

$validationErrors = $session->getFlashdata('errors');
?>
<?php foreach ($flashTypes as $key => $meta): ?>
    <?php $message = $session->getFlashdata($key); ?>
    <?php if (is_string($message) && $message !== ''): ?>
        <div class="alert <?= esc($meta['class'], 'attr') ?> alert-dismissible fade show d-flex align-items-center shadow-sm mb-3" role="alert">
            <i class="bi <?= esc($meta['icon'], 'attr') ?> me-2"></i>
            <div><?= esc($message) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php if (is_array($validationErrors) && $validationErrors !== []): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
        <div class="fw-semibold mb-1">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Please correct the following issues:
        </div>
        <ul class="mb-0 ps-3">
            <?php foreach ($validationErrors as $err): ?>
                <li><?= esc((string) $err) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
