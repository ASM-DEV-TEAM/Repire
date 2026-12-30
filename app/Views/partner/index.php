<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$entity   = (string) ($entity ?? 'customer');
$entities = $entity . 's';
$Lang     = ucfirst($entities);
$rows     = is_array(${$entities} ?? null) ? ${$entities} : [];
$canCreate = function_exists('can') && can($entities . '.create');
$canUpdate = function_exists('can') && can($entities . '.update');
$canDelete = function_exists('can') && can($entities . '.delete');
$withEmail = count(array_filter($rows, static fn ($r) => trim((string) ($r['email'] ?? '')) !== ''));
$withPhone = count(array_filter($rows, static fn ($r) => trim((string) ($r['phone'] ?? '')) !== ''));

$common = [
    'entity' => $entity,
    'rows' => $rows,
    'canCreate' => $canCreate,
    'canUpdate' => $canUpdate,
    'canDelete' => $canDelete,
    'summary' => [
        ['label' => lang($Lang . '.summary.total'), 'value' => count($rows), 'icon' => $entity === 'supplier' ? 'bi-truck' : 'bi-people', 'color' => 'text-bg-primary'],
        ['label' => lang($Lang . '.summary.withEmail'), 'value' => $withEmail, 'icon' => 'bi-envelope', 'color' => 'text-bg-success'],
        ['label' => lang($Lang . '.summary.withPhone'), 'value' => $withPhone, 'icon' => 'bi-telephone', 'color' => 'text-bg-warning'],
    ],
];

if ($entity === 'supplier') {
    $crud = array_merge($common, [
        'icon' => 'bi-truck',
        'search' => ['enabled' => false, 'name' => 'q', 'value' => ''],
        'columns' => [
            ['label' => lang('Suppliers.fields.company_name')],
            ['label' => 'Contact'],
            ['label' => lang('Suppliers.fields.phone')],
            ['label' => lang('Suppliers.fields.email')],
            ['label' => 'Actions', 'class' => 'text-end text-nowrap'],
        ],
        'renderRow' => static function (array $row) use ($canUpdate, $canDelete): string {
            $id = esc((string) ($row['id'] ?? ''), 'attr');
            $edit = $canUpdate ? '<button type="button" class="btn btn-outline-secondary" data-crud-edit="' . $id . '"><i class="bi bi-pencil"></i><span class="d-none d-md-inline ms-1">' . esc(lang('Suppliers.actions.edit')) . '</span></button>' : '';
            $delete = $canDelete ? '<button type="button" class="btn btn-outline-danger" data-crud-delete="' . $id . '" data-crud-delete-url="' . esc(site_url('suppliers/' . ($row['id'] ?? 0) . '/delete'), 'attr') . '" data-confirm="' . esc(lang('Suppliers.deleteConfirm'), 'attr') . '"><i class="bi bi-trash"></i><span class="d-none d-md-inline ms-1">' . esc(lang('Suppliers.actions.delete')) . '</span></button>' : '';
            $actions = ($edit || $delete) ? '<div class="btn-group btn-group-sm" role="group">' . $edit . $delete . '</div>' : '<span class="text-body-secondary">—</span>';
            return '<tr data-id="' . $id . '"><td class="fw-medium">' . esc((string) ($row['company_name'] ?? '')) . '</td><td>' . esc((string) ($row['contact_name'] ?? '')) . '</td><td>' . esc((string) ($row['phone'] ?? '')) . '</td><td>' . esc((string) ($row['email'] ?? '')) . '</td><td class="text-end">' . $actions . '</td></tr>';
        },
        'renderFields' => static function (): string { ob_start(); ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="supplier-company-name"><?= esc(lang('Suppliers.fields.company_name')) ?> <span class="text-danger">*</span></label>
                <input id="supplier-company-name" type="text" name="company_name" class="form-control" maxlength="150" required>
                <div class="invalid-feedback d-none" data-error-for="company_name"></div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="supplier-first-name">Contact first name</label>
                <input id="supplier-first-name" type="text" name="first_name" class="form-control" maxlength="100">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="supplier-last-name">Contact last name</label>
                <input id="supplier-last-name" type="text" name="last_name" class="form-control" maxlength="100">
            </div>
            <div class="col-md-6"><label class="form-label" for="supplier-phone"><?= esc(lang('Suppliers.fields.phone')) ?></label><input id="supplier-phone" type="text" name="phone" class="form-control"></div>
            <div class="col-md-6"><label class="form-label" for="supplier-email"><?= esc(lang('Suppliers.fields.email')) ?></label><input id="supplier-email" type="email" name="email" class="form-control"></div>
            <div class="col-md-6"><label class="form-label" for="supplier-tax-id"><?= esc(lang('Suppliers.fields.tax_id')) ?></label><input id="supplier-tax-id" type="text" name="tax_id" class="form-control"></div>
            <div class="col-12"><label class="form-label" for="supplier-address"><?= esc(lang('Suppliers.fields.address')) ?></label><textarea id="supplier-address" name="address" class="form-control" rows="2"></textarea></div>
        </div>
        <?php return (string) ob_get_clean(); },
        'renderJsRenderer' => static function () use ($canUpdate, $canDelete): string {
            $cfg = ['canUpdate'=>$canUpdate,'canDelete'=>$canDelete,'deleteTpl'=>site_url('suppliers/__ID__/delete'),'companyLabel'=>lang('Suppliers.fields.company_name'),'contactLabel'=>'Contact','phoneLabel'=>lang('Suppliers.fields.phone'),'emailLabel'=>lang('Suppliers.fields.email'),'editLabel'=>lang('Suppliers.actions.edit'),'deleteLabel'=>lang('Suppliers.actions.delete'),'deleteConfirm'=>lang('Suppliers.deleteConfirm')];
            $json = json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return "window.RepireRenderers=window.RepireRenderers||{};window.RepireRenderers.suppliers=function(rows){const cfg={$json};const esc=(s)=>String(s??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('\"','&quot;').replaceAll(\"'\",\"&#039;\");return{columns:[{title:cfg.companyLabel,field:'company_name',formatter:'html'},{title:cfg.contactLabel,field:'contact_name',formatter:'html'},{title:cfg.phoneLabel,field:'phone',formatter:'html'},{title:cfg.emailLabel,field:'email',formatter:'html'},{title:'Actions',field:'actions',headerSort:false,hozAlign:'right',headerHozAlign:'right',formatter:'html',minWidth:140}],rows:rows.map((r)=>{const id=esc(r.id);let actions='<div class=\"btn-group btn-group-sm\" role=\"group\">';if(cfg.canUpdate)actions+=`<button type=\"button\" class=\"btn btn-outline-secondary\" data-crud-edit=\"\${id}\"><i class=\"bi bi-pencil\"></i><span class=\"d-none d-md-inline ms-1\">\${esc(cfg.editLabel)}</span></button>`;if(cfg.canDelete){const delUrl=esc(cfg.deleteTpl.replace('__ID__',String(r.id)));actions+=`<button type=\"button\" class=\"btn btn-outline-danger\" data-crud-delete=\"\${id}\" data-crud-delete-url=\"\${delUrl}\" data-confirm=\"\${esc(cfg.deleteConfirm)}\"><i class=\"bi bi-trash\"></i><span class=\"d-none d-md-inline ms-1\">\${esc(cfg.deleteLabel)}</span></button>`;}actions+='</div>';return{company_name:`<span class=\"fw-medium\">\${esc(r.company_name||'')}</span>`,contact_name:esc(r.contact_name||''),phone:esc(r.phone||''),email:esc(r.email||''),actions};})};};";
        },
    ]);
} else {
    $q = (string) ($q ?? '');
    $crud = array_merge($common, [
        'icon' => 'bi-people',
        'search' => ['enabled' => true, 'name' => 'q', 'value' => $q, 'action' => site_url('customers'), 'placeholder' => lang('Customers.searchPlaceholder')],
        'columns' => [
            ['label' => lang('Customers.fields.name')],
            ['label' => lang('Customers.fields.phone')],
            ['label' => lang('Customers.fields.email')],
            ['label' => 'Actions', 'class' => 'text-end text-nowrap'],
        ],
        'renderRow' => static function (array $row) use ($canUpdate, $canDelete): string {
            $id = esc((string) ($row['id'] ?? ''), 'attr');
            $edit = $canUpdate ? '<button type="button" class="btn btn-outline-secondary" data-crud-edit="' . $id . '"><i class="bi bi-pencil"></i><span class="d-none d-md-inline ms-1">' . esc(lang('Customers.actions.edit')) . '</span></button>' : '';
            $delete = $canDelete ? '<button type="button" class="btn btn-outline-danger" data-crud-delete="' . $id . '" data-crud-delete-url="' . esc(site_url('customers/' . ($row['id'] ?? 0) . '/delete'), 'attr') . '" data-confirm="' . esc(lang('Customers.deleteConfirm'), 'attr') . '"><i class="bi bi-trash"></i><span class="d-none d-md-inline ms-1">' . esc(lang('Customers.actions.delete')) . '</span></button>' : '';
            $actions = ($edit || $delete) ? '<div class="btn-group btn-group-sm" role="group">' . $edit . $delete . '</div>' : '<span class="text-body-secondary">—</span>';
            return '<tr data-id="' . $id . '"><td class="fw-medium">' . esc((string) ($row['full_name'] ?? '')) . '</td><td>' . esc((string) ($row['phone'] ?? '')) . '</td><td>' . esc((string) ($row['email'] ?? '')) . '</td><td class="text-end">' . $actions . '</td></tr>';
        },
        'renderFields' => static function (): string { ob_start(); ?>
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="customer-first-name">First name <span class="text-danger">*</span></label><input id="customer-first-name" type="text" name="first_name" class="form-control" maxlength="100" required><div class="invalid-feedback d-none" data-error-for="first_name"></div></div>
            <div class="col-md-4"><label class="form-label" for="customer-last-name">Last name</label><input id="customer-last-name" type="text" name="last_name" class="form-control" maxlength="100"></div>
            <div class="col-md-4"><label class="form-label" for="customer-phone"><?= esc(lang('Customers.fields.phone')) ?></label><input id="customer-phone" type="text" name="phone" class="form-control" autocomplete="tel"></div>
            <div class="col-md-6"><label class="form-label" for="customer-email"><?= esc(lang('Customers.fields.email')) ?></label><input id="customer-email" type="email" name="email" class="form-control" autocomplete="email"></div>
            <div class="col-md-6"><label class="form-label" for="customer-tax-id"><?= esc(lang('Customers.fields.tax_id')) ?></label><input id="customer-tax-id" type="text" name="tax_id" class="form-control"></div>
            <div class="col-12"><label class="form-label" for="customer-address"><?= esc(lang('Customers.fields.address')) ?></label><textarea id="customer-address" name="address" class="form-control" rows="2"></textarea></div>
            <div class="col-12"><label class="form-label" for="customer-notes"><?= esc(lang('Customers.fields.notes')) ?></label><textarea id="customer-notes" name="notes" class="form-control" rows="2"></textarea></div>
        </div>
        <?php return (string) ob_get_clean(); },
        'renderJsRenderer' => static function () use ($canUpdate, $canDelete): string {
            $cfg = ['canUpdate'=>$canUpdate,'canDelete'=>$canDelete,'deleteTpl'=>site_url('customers/__ID__/delete'),'nameLabel'=>lang('Customers.fields.name'),'phoneLabel'=>lang('Customers.fields.phone'),'emailLabel'=>lang('Customers.fields.email'),'editLabel'=>lang('Customers.actions.edit'),'deleteLabel'=>lang('Customers.actions.delete'),'deleteConfirm'=>lang('Customers.deleteConfirm')];
            $json = json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return "window.RepireRenderers=window.RepireRenderers||{};window.RepireRenderers.customers=function(rows){const cfg={$json};const esc=(s)=>String(s??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('\"','&quot;').replaceAll(\"'\",\"&#039;\");return{columns:[{title:cfg.nameLabel,field:'full_name',formatter:'html'},{title:cfg.phoneLabel,field:'phone',formatter:'html'},{title:cfg.emailLabel,field:'email',formatter:'html'},{title:'Actions',field:'actions',headerSort:false,hozAlign:'right',headerHozAlign:'right',formatter:'html',minWidth:140}],rows:rows.map((r)=>{const id=esc(r.id);let actions='<div class=\"btn-group btn-group-sm\" role=\"group\">';if(cfg.canUpdate)actions+=`<button type=\"button\" class=\"btn btn-outline-secondary\" data-crud-edit=\"\${id}\"><i class=\"bi bi-pencil\"></i><span class=\"d-none d-md-inline ms-1\">\${esc(cfg.editLabel)}</span></button>`;if(cfg.canDelete){const delUrl=esc(cfg.deleteTpl.replace('__ID__',String(r.id)));actions+=`<button type=\"button\" class=\"btn btn-outline-danger\" data-crud-delete=\"\${id}\" data-crud-delete-url=\"\${delUrl}\" data-confirm=\"\${esc(cfg.deleteConfirm)}\"><i class=\"bi bi-trash\"></i><span class=\"d-none d-md-inline ms-1\">\${esc(cfg.deleteLabel)}</span></button>`;}actions+='</div>';return{full_name:`<span class=\"fw-medium\">\${esc(r.full_name||'')}</span>`,phone:esc(r.phone||''),email:esc(r.email||''),actions};})};};";
        },
    ]);
}
?>
<?= view('partials/ui/crud/index', ['crud' => $crud]) ?>
<?= $this->endSection() ?>