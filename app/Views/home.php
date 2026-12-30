<?php

declare(strict_types=1);

/** @var CodeIgniter\View\View $this */
/** @var list<array<string, mixed>> $plans */

$plans          = $plans ?? [];
$currentLocale  = $currentLocale ?? service('request')->getLocale();
$planCount      = count($plans);
$popularIndex   = $planCount === 3 ? 1 : ($planCount > 1 ? (int) floor($planCount / 2) : -1);

$featureIcons = [
    'repair'  => 'bi-wrench-adjustable-circle',
    'pos'     => 'bi-calculator',
    'branch'  => 'bi-diagram-3',
    'ledger'  => 'bi-shield-lock',
];
$aboutItems = ['repair', 'pos', 'branch', 'ledger'];
?>
<?= $this->extend('layouts/public') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/home.css'), 'attr') ?>?v=<?= esc(app_version(), 'attr') ?>">
<?= $this->endSection() ?>

<?= $this->section('head_scripts') ?>
<script>
(() => {
  try {
    var hasCookie = /(?:^|;\s*)repire_last_auth=1(?:;|$)/.test(document.cookie);
    if (hasCookie) localStorage.setItem('repire_last_auth', '1');
    else localStorage.removeItem('repire_last_auth');
  } catch (e) {}
})();
</script>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<header class="landing-hero" id="top">
    <div class="landing-stars" aria-hidden="true"></div>
    <div class="landing-glow landing-glow-a" aria-hidden="true"></div>
    <div class="landing-glow landing-glow-b" aria-hidden="true"></div>
    <div class="container position-relative">
        <div class="row align-items-center min-vh-100 py-5">
            <div class="col-lg-7 py-5">
                <span class="badge landing-eyebrow mb-3 px-3 py-2">
                    <i class="bi bi-stars me-1" aria-hidden="true"></i><?= esc(lang('Home.hero.eyebrow')) ?>
                </span>
                <h1 class="display-4 fw-bold text-white mb-3 landing-title">
                    <?= esc(lang('Home.hero.title')) ?>
                </h1>
                <p class="lead text-white-50 mb-4 landing-subtitle">
                    <?= esc(lang('Home.hero.subtitle')) ?>
                </p>
                <div class="d-flex flex-column flex-sm-row gap-3">
                    <a href="<?= esc(site_url('register'), 'attr') ?>" class="btn btn-primary btn-lg px-4 landing-cta-primary">
                        <i class="bi bi-building-add me-2" aria-hidden="true"></i><?= esc(lang('Home.hero.cta_primary')) ?>
                    </a>
                    <a href="<?= esc(site_url('login'), 'attr') ?>" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i><?= esc(lang('Home.hero.cta_secondary')) ?>
                    </a>
                </div>
                <p class="mt-4 mb-0 small text-white-50">
                    <i class="bi bi-check2-circle me-1 text-info" aria-hidden="true"></i><?= esc(lang('Home.hero.note')) ?>
                </p>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="landing-hero-panel card border-0 shadow-lg">
                    <div class="card-body p-4 p-xl-5">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <span class="brand-badge-icon shadow-sm" style="width:3rem;height:3rem;font-size:1.3rem;">
                                <i class="bi bi-tools" aria-hidden="true"></i>
                            </span>
                            <div>
                                <div class="text-white fw-bold fs-5">Repire</div>
                                <div class="text-white-50 small"><?= esc(lang('Home.footer.tagline')) ?></div>
                            </div>
                        </div>
                        <div class="d-grid gap-3">
                            <?php foreach ($aboutItems as $item): ?>
                                <div class="landing-mini-feature d-flex gap-3 align-items-start">
                                    <span class="landing-mini-icon"><i class="bi <?= esc($featureIcons[$item] ?? 'bi-star', 'attr') ?>" aria-hidden="true"></i></span>
                                    <div>
                                        <div class="text-white fw-semibold small"><?= esc(lang('Home.about.items.' . $item . '.title')) ?></div>
                                        <div class="text-white-50 small"><?= esc(lang('Home.about.items.' . $item . '.text')) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="landing-hero-fade" aria-hidden="true"></div>
</header>

<section class="landing-section landing-section-dark" id="about">
    <div class="container">
        <div class="text-center mb-5">
            <span class="landing-section-eyebrow"><?= esc(lang('Home.about.eyebrow')) ?></span>
            <h2 class="display-6 fw-bold text-white mt-2 mb-3"><?= esc(lang('Home.about.title')) ?></h2>
            <p class="text-white-50 mx-auto landing-section-subtitle"><?= esc(lang('Home.about.subtitle')) ?></p>
        </div>
        <div class="row g-4">
            <?php foreach ($aboutItems as $item): ?>
                <div class="col-md-6 col-xl-3">
                    <div class="card landing-feature-card h-100 border-0">
                        <div class="card-body p-4">
                            <div class="landing-feature-icon mb-3">
                                <i class="bi <?= esc($featureIcons[$item] ?? 'bi-star', 'attr') ?>" aria-hidden="true"></i>
                            </div>
                            <h3 class="h5 text-white fw-semibold mb-2"><?= esc(lang('Home.about.items.' . $item . '.title')) ?></h3>
                            <p class="text-white-50 mb-0 small"><?= esc(lang('Home.about.items.' . $item . '.text')) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="landing-section landing-section-deeper" id="plans">
    <div class="container">
        <div class="text-center mb-5">
            <span class="landing-section-eyebrow"><?= esc(lang('Home.plans.eyebrow')) ?></span>
            <h2 class="display-6 fw-bold text-white mt-2 mb-3"><?= esc(lang('Home.plans.title')) ?></h2>
            <p class="text-white-50 mx-auto landing-section-subtitle"><?= esc(lang('Home.plans.subtitle')) ?></p>
        </div>

        <?php if ($plans === []): ?>
            <div class="text-center py-5">
                <div class="landing-empty card border-0 mx-auto">
                    <div class="card-body p-5">
                        <i class="bi bi-stars fs-1 text-info d-block mb-3" aria-hidden="true"></i>
                        <p class="text-white-50 mb-0"><?= esc(lang('Home.plans.empty')) ?></p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4 justify-content-center">
                <?php foreach ($plans as $index => $plan): ?>
                    <?php
                        $isPopular = $index === $popularIndex;
                        $priceCents = (int) ($plan['price_cents'] ?? 0);
                        $days = (int) ($plan['billing_period_days'] ?? 30);
                        $periodLabel = $days === 30 ? lang('Home.plans.per_month') : str_replace('{days}', (string) $days, lang('Home.plans.per_period'));
                        $branchLimit = (int) ($plan['branch_limit'] ?? 0);
                        $staffLimit = (int) ($plan['staff_limit'] ?? 0);
                        $modules = is_array($plan['enabled_modules'] ?? null) ? $plan['enabled_modules'] : [];
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card landing-price-card h-100 border-0 <?= $isPopular ? 'is-popular' : '' ?>">
                            <?php if ($isPopular): ?>
                                <div class="landing-popular-badge">
                                    <span class="badge rounded-pill"><?= esc(lang('Home.plans.popular')) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="card-body p-4 p-xl-5 d-flex flex-column">
                                <div class="mb-4">
                                    <h3 class="h4 text-white fw-bold mb-1"><?= esc((string) ($plan['name'] ?? '')) ?></h3>
                                    <?php if (! empty($plan['description'])): ?>
                                        <p class="text-white-50 small mb-0"><?= esc((string) $plan['description']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-4">
                                    <span class="landing-price"><?= esc(format_money($priceCents)) ?></span>
                                    <span class="text-white-50 ms-1"><?= esc($periodLabel) ?></span>
                                </div>

                                <ul class="list-unstyled d-grid gap-2 mb-4 small">
                                    <li class="d-flex gap-2 text-white-75">
                                        <i class="bi bi-check2-circle text-info flex-shrink-0" aria-hidden="true"></i>
                                        <span><?= esc(str_replace('{0}', (string) $branchLimit, lang('Home.plans.branches'))) ?></span>
                                    </li>
                                    <li class="d-flex gap-2 text-white-75">
                                        <i class="bi bi-check2-circle text-info flex-shrink-0" aria-hidden="true"></i>
                                        <span><?= esc(str_replace('{0}', (string) $staffLimit, lang('Home.plans.staff'))) ?></span>
                                    </li>
                                    <?php foreach ($modules as $module): ?>
                                        <li class="d-flex gap-2 text-white-75">
                                            <i class="bi bi-check2-circle text-info flex-shrink-0" aria-hidden="true"></i>
                                            <span><?= esc(ucfirst((string) $module)) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="mt-auto">
                                    <a href="<?= esc(site_url('register'), 'attr') ?>" class="btn <?= $isPopular ? 'btn-primary' : 'btn-outline-light' ?> w-100">
                                        <?= esc(lang('Home.plans.cta')) ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= esc(base_url('assets/js/home.js'), 'attr') ?>?v=<?= esc(app_version(), 'attr') ?>"></script>
<?= $this->endSection() ?>
