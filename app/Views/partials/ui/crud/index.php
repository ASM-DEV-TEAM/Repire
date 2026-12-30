<?php
declare(strict_types=1);
/**
 * Reusable CRUD index shell (UI-only). Core logic/routes/controllers unchanged.
 * @var array $crud
 */
$entity   = (string) ($crud['entity'] ?? 'item');
$entities = $entity . 's';
$Entity   = ucfirst($entity);
$Lang     = ucfirst($entities); // i18n group matches file name (Customers/Suppliers)
$icon     = (string) ($crud['icon'] ?? 'bi-list');
$rows     = is_array($crud['rows'] ?? null) ? $crud['rows'] : [];
$canCreate = (bool) ($crud['canCreate'] ?? false);
$canUpdate = (bool) ($crud['canUpdate'] ?? false);
$canDelete = (bool) ($crud['canDelete'] ?? false);
$search = $crud['search'] ?? ['enabled' => false, 'name' => 'q', 'value' => ''];
$searchEnabled = (bool) ($search['enabled'] ?? false);
$searchName = (string) ($search['name'] ?? 'q');
$searchValue = (string) ($search['value'] ?? '');
$searchAction = (string) ($search['action'] ?? site_url($entities));
$searchPlaceholder = (string) ($search['placeholder'] ?? lang($Lang . '.searchPlaceholder'));
$title = (string) ($crud['title'] ?? lang($Lang . '.title'));
$createTitle = (string) ($crud['createTitle'] ?? lang($Lang . '.create'));
$editTitle = (string) ($crud['editTitle'] ?? lang($Lang . '.edit'));
$emptyText = (string) ($crud['empty'] ?? lang($Lang . '.empty'));
$modalId = (string) ($crud['modalId'] ?? $entity . 'Modal');
$tableId = (string) ($crud['tableId'] ?? $entities . '-table');
$summary = is_array($crud['summary'] ?? null) ? $crud['summary'] : [];
$columns = is_array($crud['columns'] ?? null) ? $crud['columns'] : [];
?>
<div data-repire-crud="true"
     data-create-url="<?= esc(site_url($entities), 'attr') ?>"
     data-update-url="<?= esc(site_url($entities . '/__ID__'), 'attr') ?>"
     data-show-url="<?= esc(site_url($entities . '/__ID__'), 'attr') ?>"
     data-create-title="<?= esc($createTitle, 'attr') ?>"
     data-edit-title="<?= esc($editTitle, 'attr') ?>">

    <?php if ($summary !== []): ?>
    <div class="row g-3 mb-3">
        <?php foreach ($summary as $card): ?>
            <div class="col-sm-6 col-xl-4">
                <div class="info-box shadow-sm mb-0">
                    <span class="info-box-icon <?= esc((string) ($card['color'] ?? 'text-bg-primary'), 'attr') ?>">
                        <i class="bi <?= esc((string) ($card['icon'] ?? 'bi-circle'), 'attr') ?>"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text"><?= esc((string) ($card['label'] ?? '')) ?></span>
                        <span class="info-box-number"><?= esc((string) ($card['value'] ?? '0')) ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="bi <?= esc($icon, 'attr') ?> me-2" aria-hidden="true"></i><?= esc($title) ?></h3>
            <div class="card-tools">
                <?php if ($canCreate): ?>
                    <button type="button" class="btn btn-primary btn-sm" data-crud-create>
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc($createTitle) ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($searchEnabled): ?>
        <div class="card-body border-bottom py-3">
            <form method="get" action="<?= esc($searchAction, 'attr') ?>" class="row g-2 align-items-center">
                <div class="col-sm-8 col-md-6 col-lg-4">
                    <label class="visually-hidden" for="<?= esc($entity, 'attr') ?>-search"><?= esc($searchPlaceholder) ?></label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input id="<?= esc($entity, 'attr') ?>-search" class="form-control" name="<?= esc($searchName, 'attr') ?>" value="<?= esc($searchValue, 'attr') ?>" placeholder="<?= esc($searchPlaceholder, 'attr') ?>">
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Search</button>
                    <?php if ($searchValue !== ''): ?>
                        <a href="<?= esc($searchAction, 'attr') ?>" class="btn btn-sm btn-outline-secondary">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="<?= esc($tableId, 'attr') ?>" class="table table-hover table-striped align-middle mb-0"
                       data-repire-table="true"
                       data-repire-source="<?= esc(site_url($entities), 'attr') ?>"
                       data-repire-render="<?= esc($entities, 'attr') ?>">
                    <thead class="table-light">
                        <tr>
                            <?php foreach ($columns as $col): ?>
                                <th class="<?= esc((string) ($col['class'] ?? ''), 'attr') ?>"><?= esc((string) ($col['label'] ?? '')) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="<?= esc((string) max(1, count($columns))) ?>" class="text-center text-body-secondary py-4"><?= esc($emptyText) ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $row): ?>
                                <?= $crud['renderRow']($row, $crud) ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="<?= esc($modalId, 'attr') ?>" tabindex="-1" aria-labelledby="<?= esc($modalId, 'attr') ?>Label" aria-hidden="true" data-crud-modal>
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="<?= esc($modalId, 'attr') ?>Label" data-crud-title><?= esc($createTitle) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?= esc(site_url($entities), 'attr') ?>" data-crud-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="">
                    <div class="modal-body">
                        <?= $crud['renderFields']($crud) ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= esc(lang($Lang . '.actions.cancel')) ?></button>
                        <button type="submit" class="btn btn-primary" data-crud-submit>
                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i><?= esc(lang($Lang . '.actions.save')) ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
<?= $crud['renderJsRenderer']($crud) ?>
</script>
<?= $this->endSection() ?>