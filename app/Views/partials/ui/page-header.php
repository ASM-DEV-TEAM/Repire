<?php

declare(strict_types=1);

/**
 * AdminLTE 4 Page Header (`app/Views/partials/page_header.php`)
 * Renders the page title, optional subtitle, breadcrumbs, and optional action buttons slot.
 *
 * @var string|null                         $pageTitle
 * @var string|null                         $pageSubtitle
 * @var list<array{label: string, url?: string}> $breadcrumbs
 * @var list<array{label: string, url: string, class?: string, icon?: string}> $pageActions
 */
$title    = $pageTitle ?? '';
$subtitle = $pageSubtitle ?? '';
$crumbs   = $breadcrumbs ?? [];
$actions  = $pageActions ?? [];
?>
<?php if ($title !== '' || $subtitle !== '' || $crumbs !== [] || $actions !== []): ?>
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <?php if ($title !== ''): ?>
                        <h3 class="mb-0"><?= esc($title) ?></h3>
                    <?php endif; ?>
                    <?php if ($subtitle !== ''): ?>
                        <p class="text-body-secondary small mb-0 mt-1"><?= esc($subtitle) ?></p>
                    <?php endif; ?>
                </div>
                <div class="col-sm-6">
                    <div class="d-flex flex-wrap justify-content-sm-end align-items-center gap-2">
                        <?php if ($crumbs !== []): ?>
                            <ol class="breadcrumb float-sm-end mb-0">
                                <?php foreach ($crumbs as $idx => $crumb): ?>
                                    <?php $isLast = $idx === count($crumbs) - 1; ?>
                                    <li class="breadcrumb-item <?= $isLast ? 'active' : '' ?>" <?= $isLast ? 'aria-current="page"' : '' ?>>
                                        <?php if (! $isLast && ! empty($crumb['url'])): ?>
                                            <a href="<?= esc($crumb['url'], 'attr') ?>"><?= esc($crumb['label']) ?></a>
                                        <?php else: ?>
                                            <?= esc($crumb['label']) ?>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        <?php endif; ?>

                        <?php if ($actions !== []): ?>
                            <?php foreach ($actions as $action): ?>
                                <a href="<?= esc((string) ($action['url'] ?? '#'), 'attr') ?>"
                                   class="btn btn-sm <?= esc((string) ($action['class'] ?? 'btn-primary'), 'attr') ?>">
                                    <?php if (! empty($action['icon'])): ?>
                                        <i class="bi <?= esc((string) $action['icon'], 'attr') ?> me-1"></i>
                                    <?php endif; ?>
                                    <?= esc((string) ($action['label'] ?? '')) ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
