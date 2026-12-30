<?php

declare(strict_types=1);

$session = session();

$flashTypes = [
    'success' => [
        'toast'     => 'toast-success',
        'icon'      => 'bi-check-circle-fill',
        'title'     => 'Success',
        'role'      => 'status',
        'ariaLive'  => 'polite',
    ],
    'error' => [
        'toast'     => 'toast-danger',
        'icon'      => 'bi-exclamation-octagon-fill',
        'title'     => 'Error',
        'role'      => 'alert',
        'ariaLive'  => 'assertive',
    ],
    'warning' => [
        'toast'     => 'toast-warning',
        'icon'      => 'bi-exclamation-triangle-fill',
        'title'     => 'Warning',
        'role'      => 'alert',
        'ariaLive'  => 'assertive',
    ],
    'info' => [
        'toast'     => 'toast-info',
        'icon'      => 'bi-info-circle-fill',
        'title'     => 'Info',
        'role'      => 'status',
        'ariaLive'  => 'polite',
    ],
];

$validationErrors = $session->getFlashdata('errors');
?>
<div class="toast-container position-fixed top-0 end-0 p-3" id="repire-toast-container" aria-live="polite" aria-relevant="additions">
    <?php foreach ($flashTypes as $key => $meta): ?>
        <?php $message = $session->getFlashdata($key); ?>
        <?php if (is_string($message) && $message !== ''): ?>
            <div
                class="toast <?= esc($meta['toast'], 'attr') ?>"
                role="<?= esc($meta['role'], 'attr') ?>"
                aria-live="<?= esc($meta['ariaLive'], 'attr') ?>"
                aria-atomic="true"
                data-repire-autohide="true"
                data-bs-autohide="true"
                data-bs-delay="5000"
            >
                <div class="toast-header">
                    <i class="bi <?= esc($meta['icon'], 'attr') ?> me-2" aria-hidden="true"></i>
                    <strong class="me-auto"><?= esc($meta['title']) ?></strong>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body"><?= esc($message) ?></div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if (is_array($validationErrors) && $validationErrors !== []): ?>
        <div
            class="toast toast-danger"
            role="alert"
            aria-live="assertive"
            aria-atomic="true"
            data-repire-autohide="true"
            data-bs-autohide="true"
            data-bs-delay="5000"
        >
            <div class="toast-header">
                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                <strong class="me-auto">Please correct the following issues</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                <ul class="mb-0 ps-3">
                    <?php foreach ($validationErrors as $err): ?>
                        <li><?= esc((string) $err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>
</div>
