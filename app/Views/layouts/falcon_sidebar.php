<?php
/**
 * Sidebar vertikal (Falcon "navbar-vertical", gaya Vibrant).
 * Menu modul dibangun otomatis dari Modules/<Nama>/module.php.
 */

use App\Libraries\ModuleManager;

$erp     = config('Erp');
$current = uri_string();
$menu    = ModuleManager::menuFor(session('role'));

$linkClass = static fn (bool $active): string => 'nav-link' . ($active ? ' active' : '');
// Pola 'match'/'except' item menu diteruskan ke erp-nav.js (navigasi parsial).
$navPatterns = static function (array $item): string {
    $out = '';
    foreach (['match', 'except'] as $key) {
        if (! empty($item[$key])) {
            $out .= ' data-nav-' . $key . '="' . esc(json_encode(array_values($item[$key])), 'attr') . '"';
        }
    }

    return $out;
};
?>
<nav class="navbar navbar-light navbar-vertical navbar-expand-xl navbar-vibrant" id="erp-sidebar">
    <div class="d-flex align-items-center">
        <div class="toggle-icon-wrapper">
            <button class="btn navbar-toggler-humburger-icon navbar-vertical-toggle" data-bs-toggle="tooltip" data-bs-placement="left" title="Buka/tutup menu">
                <span class="navbar-toggle-icon"><span class="toggle-line"></span></span>
            </button>
        </div>
        <a class="navbar-brand" href="<?= site_url('dashboard') ?>">
            <div class="d-flex align-items-center py-3">
                <img class="me-2 erp-logo" src="<?= base_url($erp->logo) ?>" alt="<?= esc($erp->appName) ?>" width="34" height="34">
                <span class="font-sans-serif text-primary erp-brand-text"><?= esc($erp->appName) ?></span>
            </div>
        </a>
    </div>

    <div class="collapse navbar-collapse" id="navbarVerticalCollapse">
        <div class="navbar-vertical-content scrollbar">
            <ul class="navbar-nav flex-column mb-3" id="navbarVerticalNav">

                <!-- Main -->
                <li class="nav-item">
                    <div class="row navbar-vertical-label-wrapper mt-3 mb-2">
                        <div class="col-auto navbar-vertical-label">Utama</div>
                        <div class="col ps-0"><hr class="mb-0 navbar-vertical-divider"></div>
                    </div>
                    <a class="<?= $linkClass(ModuleManager::isActive('dashboard', $current)) ?>" href="<?= site_url('dashboard') ?>" data-nav-url="dashboard">
                        <div class="d-flex align-items-center">
                            <span class="nav-link-icon"><span class="fas fa-chart-pie"></span></span>
                            <span class="nav-link-text ps-1">Dashboard</span>
                        </div>
                    </a>
                </li>

                <!-- Modul ERP (otomatis) -->
                <?php foreach ($menu as $groupLabel => $modules): ?>
                    <li class="nav-item">
                        <div class="row navbar-vertical-label-wrapper mt-3 mb-2">
                            <div class="col-auto navbar-vertical-label"><?= esc($groupLabel) ?></div>
                            <div class="col ps-0"><hr class="mb-0 navbar-vertical-divider"></div>
                        </div>

                        <?php foreach ($modules as $module):
                            $icon = '<span class="nav-link-icon"><span class="' . esc($module['icon']) . '"></span></span>';

                            if ($module['children'] === []): ?>
                                <a class="<?= $linkClass(ModuleManager::isActive($module['url'], $current)) ?>" href="<?= site_url((string) $module['url']) ?>" data-nav-url="<?= esc(trim((string) $module['url'], '/')) ?>">
                                    <div class="d-flex align-items-center">
                                        <?= $icon ?><span class="nav-link-text ps-1"><?= esc($module['title']) ?></span>
                                    </div>
                                </a>
                            <?php else:
                                $open = ModuleManager::moduleIsActive($module, $current);
                                $id   = 'nav-' . strtolower($module['name']); ?>
                                <a class="nav-link dropdown-indicator<?= $open ? '' : ' collapsed' ?>" href="#<?= $id ?>" role="button" data-bs-toggle="collapse" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="<?= $id ?>">
                                    <div class="d-flex align-items-center">
                                        <?= $icon ?><span class="nav-link-text ps-1"><?= esc($module['title']) ?></span>
                                    </div>
                                </a>
                                <ul class="nav collapse<?= $open ? ' show' : '' ?>" id="<?= $id ?>">
                                    <?php foreach ($module['children'] as $childIndex => $child): ?>
                                        <li class="nav-item">
                                            <?php if (! empty($child['children'])):
                                                $childOpen = ModuleManager::childrenHaveActiveUrl($child['children'], $current);
                                                $childId = 'nav-' . strtolower($module['name']) . '-' . $childIndex; ?>
                                                <a class="nav-link dropdown-indicator<?= $childOpen ? '' : ' collapsed' ?>" href="#<?= esc($childId, 'attr') ?>" role="button" data-bs-toggle="collapse" aria-expanded="<?= $childOpen ? 'true' : 'false' ?>" aria-controls="<?= esc($childId, 'attr') ?>">
                                                    <div class="d-flex align-items-center"><span class="nav-link-text ps-1"><?= esc($child['title']) ?></span></div>
                                                </a>
                                                <ul class="nav collapse<?= $childOpen ? ' show' : '' ?>" id="<?= esc($childId, 'attr') ?>">
                                                    <?php foreach ($child['children'] as $grandchild): ?>
                                                        <li class="nav-item">
                                                            <?php if (! empty($grandchild['soon'])): ?>
                                                                <span class="nav-link disabled d-flex justify-content-between align-items-center" aria-disabled="true">
                                                                    <span class="nav-link-text ps-1 text-500"><?= esc($grandchild['title']) ?></span>
                                                                    <span class="badge badge-subtle-secondary">Segera</span>
                                                                </span>
                                                            <?php else: ?>
                                                            <a class="<?= $linkClass(ModuleManager::itemIsActive($grandchild, $current)) ?>" href="<?= site_url((string) ($grandchild['url'] ?? '')) ?>" data-nav-url="<?= esc(trim((string) ($grandchild['url'] ?? ''), '/')) ?>"<?= $navPatterns($grandchild) ?>>
                                                                <div class="d-flex align-items-center"><span class="nav-link-text ps-1"><?= esc($grandchild['title']) ?></span></div>
                                                            </a>
                                                            <?php endif; ?>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php else: ?>
                                                <a class="<?= $linkClass(ModuleManager::itemIsActive($child, $current)) ?>" href="<?= site_url((string) ($child['url'] ?? '')) ?>" data-nav-url="<?= esc(trim((string) ($child['url'] ?? ''), '/')) ?>"<?= $navPatterns($child) ?>>
                                                    <div class="d-flex align-items-center"><span class="nav-link-text ps-1"><?= esc($child['title']) ?></span></div>
                                                </a>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif;
                        endforeach; ?>
                    </li>
                <?php endforeach; ?>

                <?php if (session('role') === 'admin'): ?>
                    <li class="nav-item">
                        <div class="row navbar-vertical-label-wrapper mt-3 mb-2">
                            <div class="col-auto navbar-vertical-label">Sistem</div>
                            <div class="col ps-0"><hr class="mb-0 navbar-vertical-divider"></div>
                        </div>
                        <button class="nav-link border-0 bg-transparent w-100 text-start" type="button" data-bs-toggle="modal" data-bs-target="#erpConfigurationModal">
                            <div class="d-flex align-items-center">
                                <span class="nav-link-icon"><span class="fas fa-sliders-h"></span></span>
                                <span class="nav-link-text ps-1">Konfigurasi</span>
                            </div>
                        </button>
                    </li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>
