<?php

declare(strict_types=1);

/**
 * Public Layout (`app/Views/layouts/public.php`)
 * Native Bootstrap 5 / AdminLTE 4 asset baseline for public pages.
 * Public-only: no auth/session-form/CSRF coupling.
 *
 * @var string|null $pageTitle
 * @var string|null $brandName
 * @var string|null $currentLocale
 * @var list<string>|null $supportedLocales
 */
helper('app');

$titleText      = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' — Repire' : 'Repire';
$brand          = $brandName ?? 'Repire';
$version        = app_version();
$currentLocale  = $currentLocale ?? service('request')->getLocale();
$supported      = $supportedLocales ?? config('App')->supportedLocales;
$localeLabels   = ['en' => 'EN', 'th' => 'TH'];
?>
<!DOCTYPE html>
<html lang="<?= esc($currentLocale, 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($titleText) ?></title>
    <meta name="description" content="<?= esc(lang('Home.hero.subtitle'), 'attr') ?>">

    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/icons/bootstrap-icons.min.css'), 'attr') ?>?v=<?= esc($version, 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/adminlte/css/adminlte.min.css'), 'attr') ?>?v=<?= esc($version, 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/theme.css'), 'attr') ?>?v=<?= esc($version, 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/repire.css'), 'attr') ?>?v=<?= esc($version, 'attr') ?>">
    <?= $this->renderSection('styles') ?>
    <?= $this->renderSection('head_scripts') ?>
</head>
<body class="repire-public-page repire-landing-page" data-dashboard-url="<?= esc(site_url('dashboard'), 'attr') ?>">
<nav class="navbar navbar-expand-lg navbar-dark repire-landing-nav fixed-top" id="landingNav">
    <div class="container">
        <a class="navbar-brand d-inline-flex align-items-center gap-2" href="<?= esc(site_url('/'), 'attr') ?>">
            <span class="brand-badge-icon shadow-sm">
                <i class="bi bi-tools" aria-hidden="true"></i>
            </span>
            <span class="fw-bold"><?= esc($brand) ?></span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#landingNavMenu" aria-controls="landingNavMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="landingNavMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item">
                    <a class="nav-link" href="<?= esc(site_url('/#plans'), 'attr') ?>"><?= esc(lang('Home.nav.plan')) ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= esc(site_url('/#about'), 'attr') ?>"><?= esc(lang('Home.nav.about')) ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= esc(site_url('login'), 'attr') ?>"><?= esc(lang('Home.nav.signin')) ?></a>
                </li>
                <li class="nav-item ms-lg-2">
                    <div class="nav-lang-switch d-inline-flex align-items-center gap-1" aria-label="<?= esc(lang('Home.nav.language'), 'attr') ?>">
                        <?php foreach ($supported as $locale): ?>
                            <?php $label = $localeLabels[$locale] ?? strtoupper($locale); ?>
                            <?php $isActive = $locale === $currentLocale; ?>
                            <a class="btn btn-sm <?= $isActive ? 'btn-light text-primary fw-semibold' : 'btn-outline-light' ?>"
                               href="<?= esc(site_url('lang/' . $locale), 'attr') ?>"
                               <?= $isActive ? 'aria-current="true"' : '' ?>>
                                <?= esc($label) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</nav>

<?= $this->renderSection('content') ?>

<footer class="repire-landing-footer py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-center text-md-start">
        <div>
            <span class="fw-semibold text-white"><?= esc($brand) ?></span>
            <span class="text-white-50 ms-2"><?= esc(lang('Home.footer.tagline')) ?></span>
        </div>
        <div class="text-white-50 small">
            &copy; <?= esc(date('Y')) ?> <?= esc($brand) ?>. <?= esc(lang('Home.footer.rights')) ?>
        </div>
    </div>
</footer>

<script src="<?= esc(base_url('assets/adminlte/js/bootstrap.bundle.min.js'), 'attr') ?>?v=<?= esc($version, 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/js/repire.js'), 'attr') ?>?v=<?= esc($version, 'attr') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
