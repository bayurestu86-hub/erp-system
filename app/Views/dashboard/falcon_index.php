<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<?php
$erp       = config('Erp');
$lockLabel = $erp->lockTimeout <= 0
    ? 'Nonaktif'
    : ($erp->lockTimeout >= 60 ? round($erp->lockTimeout / 60, 1) . ' menit idle' : $erp->lockTimeout . ' detik idle');
?>

<!-- Welcome -->
<div class="card mb-3 erp-vibrant erp-vibrant-primary erp-dashboard-welcome overflow-hidden">
    <div class="card-body position-relative py-4">
        <img class="erp-banner-logo d-none d-md-block" src="<?= base_url($erp->logo) ?>" alt="">
        <div class="position-relative">
            <h3 class="text-white mb-1">Selamat datang, <?= esc(session('full_name') ?: session('username')) ?>!</h3>
            <p class="mb-0 text-white opacity-75"><?= esc($erp->appName) ?> &mdash; ringkasan sistem Anda</p>
        </div>
    </div>
</div>

<!-- Vibrant stat cards (khusus admin) -->
<?php if ($stats !== null): ?>
<div class="row g-3 mb-3">
    <?php
    $cards = [
        ['Total Pengguna', $stats['total_users'], 'fa-users', 'erp-vibrant-primary'],
        ['Pengguna Aktif', $stats['active_users'], 'fa-user-check', 'erp-vibrant-success'],
        ['Administrator', $stats['admin_users'], 'fa-user-shield', 'erp-vibrant-warning'],
    ];
    foreach ($cards as [$label, $value, $icon, $variant]): ?>
        <div class="col-sm-6 col-lg-4">
            <div class="card erp-vibrant <?= $variant ?> overflow-hidden h-100">
                <div class="card-body position-relative">
                    <span class="fas <?= $icon ?> erp-stat-icon"></span>
                    <h6 class="text-white opacity-75"><?= $label ?></h6>
                    <div class="display-4 fs-3 mb-2 fw-normal font-sans-serif text-white"><?= (int) $value ?></div>
                    <a class="fw-semi-bold fs-10 text-white text-nowrap" href="<?= site_url('user') ?>">Lihat detail<span class="fas fa-angle-right ms-1"></span></a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Modul -->
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header bg-body-tertiary"><h6 class="mb-0">Modul</h6></div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ($modules as $module):
                        if ($module['roles'] !== [] && ! in_array(session('role'), $module['roles'], true)) {
                            continue;
                        }
                        $url = $module['url'] ?: ($module['children'][0]['url'] ?? ''); ?>
                        <div class="col-sm-6 col-lg-4">
                            <a class="erp-module-tile d-flex align-items-center text-decoration-none" href="<?= site_url((string) $url) ?>">
                                <span class="erp-module-icon me-3"><span class="<?= esc($module['icon']) ?>"></span></span>
                                <span class="fw-semi-bold text-body"><?= esc($module['title']) ?></span>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Info sistem -->
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header bg-body-tertiary"><h6 class="mb-0">Informasi Sistem</h6></div>
            <div class="card-body">
                <?php foreach (['Framework' => 'CodeIgniter ' . \CodeIgniter\CodeIgniter::CI_VERSION, 'PHP' => PHP_VERSION, 'Database' => \Config\Database::connect()->DBDriver, 'Kunci otomatis' => $lockLabel] as $k => $v): ?>
                    <div class="d-flex justify-content-between border-bottom border-dashed py-2">
                        <h6 class="mb-0 text-body fs-10"><?= $k ?></h6>
                        <span class="fs-10 text-600"><?= esc($v) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
</div>
<?= $this->endSection() ?>
