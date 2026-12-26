<?php
/** Topbar: toggler mobile, tema, tombol LOCK, menu user. */
use App\Libraries\AccountingPeriodContext;

$erp      = config('Erp');
$fullName = (string) (session('full_name') ?: session('username') ?: 'User');
$initial  = mb_strtoupper(mb_substr($fullName, 0, 1));
$role     = ucfirst((string) session('role'));
$periodContext = (new AccountingPeriodContext())->get();
$periodSelection = $periodContext['mode'] === 'all'
    ? 'all'
    : ($periodContext['mode'] === 'period' ? (string) $periodContext['selected']['id'] : '');
$periodLabel = $periodContext['mode'] === 'all'
    ? 'Semua Periode'
    : ($periodContext['selected']['name'] ?? 'Pilih Periode');
?>
<nav class="navbar navbar-light navbar-glass navbar-top navbar-expand">
    <button class="btn navbar-toggler-humburger-icon navbar-toggler me-1 me-sm-3" type="button" data-bs-toggle="collapse" data-bs-target="#navbarVerticalCollapse" aria-controls="navbarVerticalCollapse" aria-expanded="false" aria-label="Toggle Navigation">
        <span class="navbar-toggle-icon"><span class="toggle-line"></span></span>
    </button>

    <a class="navbar-brand me-1 me-sm-3" href="<?= site_url('dashboard') ?>">
        <div class="d-flex align-items-center">
            <img class="me-2 erp-logo" src="<?= base_url($erp->logo) ?>" alt="<?= esc($erp->appName) ?>" width="34" height="34">
            <span class="font-sans-serif text-primary"><?= esc($erp->appName) ?></span>
        </div>
    </a>

    <ul class="navbar-nav navbar-nav-icons ms-auto flex-row align-items-center">

        <!-- Konteks periode akuntansi -->
        <li class="nav-item dropdown me-2">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" id="periodContextDropdown" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                <span class="fas fa-calendar-alt"></span>
                <span class="d-none d-md-inline text-truncate" style="max-width:180px;"><?= esc($periodLabel) ?></span>
            </a>
            <div class="dropdown-menu dropdown-menu-end p-3" aria-labelledby="periodContextDropdown" style="min-width:280px;">
                <form action="" method="GET" data-full>
                    <label class="form-label fs-9" for="accountingPeriodSelect">Periode data</label>
                    <select class="form-select form-select-sm mb-2" id="accountingPeriodSelect" name="period_id" required>
                        <option value="" disabled <?= $periodSelection === '' ? 'selected' : '' ?>>Pilih periode</option>
                        <option value="all" <?= $periodSelection === 'all' ? 'selected' : '' ?>>Semua periode</option>
                        <?php foreach ($periodContext['periods'] as $period): ?>
                            <?php $periodStatus = ['open' => 'Terbuka', 'closed' => 'Ditutup', 'locked' => 'Terkunci']; ?>
                            <option value="<?= (int) $period['id'] ?>" <?= $periodSelection === (string) $period['id'] ? 'selected' : '' ?>>
                                <?= esc($period['name']) ?> — <?= esc($periodStatus[$period['status']] ?? $period['status']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($periodContext['mode'] === 'none'): ?>
                        <p class="text-warning fs-10 mb-2">Tidak ada periode terbuka untuk hari ini. Pilih periode untuk melihat datanya.</p>
                    <?php endif; ?>
                    <button class="btn btn-primary btn-sm w-100" type="submit">Terapkan</button>
                </form>
            </div>
        </li>

        <!-- Tema -->
        <li class="nav-item ps-2 pe-0">
            <div class="dropdown theme-control-dropdown">
                <a class="nav-link d-flex align-items-center dropdown-toggle fa-icon-wait fs-9 pe-1 py-0" href="#" role="button" id="themeSwitchDropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span class="fas fa-sun fs-7" data-fa-transform="shrink-2" data-theme-dropdown-toggle-icon="light"></span>
                    <span class="fas fa-moon fs-7" data-fa-transform="shrink-3" data-theme-dropdown-toggle-icon="dark"></span>
                    <span class="fas fa-adjust fs-7" data-fa-transform="shrink-2" data-theme-dropdown-toggle-icon="auto"></span>
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-caret border py-0 mt-3" aria-labelledby="themeSwitchDropdown">
                    <div class="bg-white dark__bg-1000 rounded-2 py-2">
                        <button class="dropdown-item d-flex align-items-center gap-2" type="button" value="light" data-theme-control="theme"><span class="fas fa-sun"></span>Terang<span class="fas fa-check dropdown-check-icon ms-auto text-600"></span></button>
                        <button class="dropdown-item d-flex align-items-center gap-2" type="button" value="dark" data-theme-control="theme"><span class="fas fa-moon"></span>Gelap<span class="fas fa-check dropdown-check-icon ms-auto text-600"></span></button>
                        <button class="dropdown-item d-flex align-items-center gap-2" type="button" value="auto" data-theme-control="theme"><span class="fas fa-adjust"></span>Otomatis<span class="fas fa-check dropdown-check-icon ms-auto text-600"></span></button>
                    </div>
                </div>
            </div>
        </li>

        <!-- Lock screen -->
        <li class="nav-item ps-2 pe-1">
            <a class="nav-link px-1 fa-icon-wait" href="<?= site_url('auth/lock') ?>" data-erp-lock data-bs-toggle="tooltip" data-bs-placement="bottom" title="Kunci layar" aria-label="Kunci layar">
                <span class="fas fa-lock fs-8"></span>
            </a>
        </li>

        <!-- User -->
        <li class="nav-item dropdown">
            <a class="nav-link pe-0 ps-2" id="navbarDropdownUser" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <div class="avatar avatar-xl">
                    <div class="avatar-name rounded-circle bg-primary"><span class="text-white"><?= esc($initial) ?></span></div>
                </div>
            </a>
            <div class="dropdown-menu dropdown-caret dropdown-menu-end py-0" aria-labelledby="navbarDropdownUser">
                <div class="bg-white dark__bg-1000 rounded-2 py-2">
                    <div class="px-3 py-2">
                        <h6 class="mb-0 text-900"><?= esc($fullName) ?></h6>
                        <p class="fs-11 mb-0 text-600"><?= esc($role) ?></p>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="<?= site_url('auth/lock') ?>" data-erp-lock><span class="fas fa-lock me-2 fs-10"></span>Kunci layar</a>
                    <form action="<?= site_url('auth/logout') ?>" method="POST" class="m-0" data-full>
                        <?= csrf_field() ?>
                        <button class="dropdown-item w-100 text-start" type="submit"><span class="fas fa-sign-out-alt me-2 fs-10"></span>Keluar</button>
                    </form>
                </div>
            </div>
        </li>
    </ul>
</nav>
