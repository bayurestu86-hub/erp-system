<?php
/**
 * Layout aplikasi (full page): sidebar + topbar + konten + footer.
 *
 * Dipakai saat halaman dibuka langsung (URL / refresh). Saat pindah halaman
 * lewat navigasi parsial, controller memakai layouts/falcon_partial sehingga
 * hanya #page-content yang diganti.
 */
$erp  = config('Erp');
$lock = [
    'timeout'   => $erp->lockTimeout,
    'warning'   => $erp->lockWarning,
    'lockUrl'   => site_url('auth/lock'),
    'screenUrl' => site_url('auth/lock-screen'),
    'pingUrl'   => site_url('auth/ping'),
];
?>
<!DOCTYPE html>
<html data-bs-theme="light" lang="id" dir="ltr">

<head>
    <?= $this->include('layouts/falcon_head') ?>
    <link href="<?= base_url('falcon/vendors/flatpickr/flatpickr.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('falcon/vendors/datatables.net-bs5/dataTables.bootstrap5.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('falcon/vendors/datatables.net-fixedheader/fixedHeader.bootstrap5.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('falcon/vendors/select2/select2.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('falcon/vendors/select2-bootstrap-5-theme/select2-bootstrap-5-theme.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/erp-calculator.css') . '?v=' . filemtime(FCPATH . 'assets/css/erp-calculator.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/erp-ui.css') . '?v=' . filemtime(FCPATH . 'assets/css/erp-ui.css') ?>" rel="stylesheet">
    <?= $this->renderSection('head') ?>
</head>

<body>
    <main class="main" id="top">
        <!-- Fluid layout: container-fluid -->
        <div class="container-fluid" data-layout="container">

            <?= $this->include('layouts/falcon_sidebar') ?>

            <div class="content">
                <?= $this->include('layouts/falcon_navbar') ?>

                <!-- Area yang diganti saat navigasi parsial -->
                <div id="page-content">
                    <?= $this->include('layouts/falcon_flash') ?>
                    <?= $this->renderSection('content') ?>
                </div>

                <footer class="footer">
                    <div class="row g-0 justify-content-between fs-10 mt-4 mb-3">
                        <div class="col-12 col-sm-auto text-center">
                            <p class="mb-0 text-600">&copy; <?= date('Y') ?> <span class="fw-semi-bold"><?= esc($erp->appName) ?></span></p>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
    </main>

    <?php if (session('role') === 'admin'): ?>
        <?= $this->include('layouts/falcon_configuration') ?>
    <?php endif; ?>

    <script>
        window.ERP = <?= json_encode([
            'baseUrl' => base_url(),
            'partial' => $erp->partialNavigation,
            'lock'    => $lock,
        ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    </script>

    <script src="<?= base_url('falcon/vendors/jquery/jquery.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/select2/select2.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/popper/popper.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/bootstrap/bootstrap.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/choices/choices.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/erp-choices.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/anchorjs/anchor.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/is/is.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/fontawesome/all.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/lodash/lodash.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/list.js/list.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/simplebar/simplebar.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/datatables.net/dataTables.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/datatables.net-bs5/dataTables.bootstrap5.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/datatables.net-fixedheader/dataTables.fixedHeader.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/datatables.net-fixedheader/fixedHeader.bootstrap5.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/flatpickr/flatpickr.min.js') ?>"></script>
    <script src="<?= base_url('falcon/assets/js/theme.js') ?>"></script>
    <script src="<?= base_url('assets/js/erp-calculator.js?v=' . filemtime(FCPATH . 'assets/js/erp-calculator.js')) ?>"></script>

    <script src="<?= base_url('assets/js/erp-nav.js?v=' . filemtime(FCPATH . 'assets/js/erp-nav.js')) ?>"></script>
    <script src="<?= base_url('assets/js/erp-datatables.js') ?>"></script>
    <script src="<?= base_url('assets/js/erp-lock.js') ?>"></script>

    <!-- Script khusus halaman (pada render parsial ikut ada di dalam #page-content) -->
    <?= $this->renderSection('scripts') ?>
</body>

</html>
