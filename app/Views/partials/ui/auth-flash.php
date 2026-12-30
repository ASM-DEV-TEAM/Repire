<?php

declare(strict_types=1);

$session = session();
$messages = [
    'success' => ['class' => 'text-success', 'icon' => 'bi-check-circle-fill'],
    'error'   => ['class' => 'text-danger', 'icon' => 'bi-exclamation-circle-fill'],
    'warning' => ['class' => 'text-warning-emphasis', 'icon' => 'bi-exclamation-triangle-fill'],
    'info'    => ['class' => 'text-primary-emphasis', 'icon' => 'bi-info-circle-fill'],
];

$active = null;
foreach ($messages as $key => $meta) {
    $message = $session->getFlashdata($key);
    if (is_string($message) && $message !== '') {
        $active = ['message' => $message] + $meta;
        break;
    }
}
?>
<div class="auth-flash-slot mb-3" aria-live="polite">
    <?php if ($active !== null): ?>
        <p class="small mb-0 d-flex align-items-start gap-2 <?= esc($active['class'], 'attr') ?>" role="alert">
            <i class="bi <?= esc($active['icon'], 'attr') ?> mt-1" aria-hidden="true"></i>
            <span><?= esc($active['message']) ?></span>
        </p>
    <?php endif; ?>
</div>
