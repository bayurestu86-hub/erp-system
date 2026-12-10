<?php
/**
 * Layout halaman autentikasi (login, register, lock screen, logout)
 * mengikuti Falcon: pages/authentication/card/*.
 *
 * Section: content (form di kanan), panel_footer (teks bawah panel kiri), scripts.
 */
$erp = config('Erp');
?>
<!DOCTYPE html>
<html data-bs-theme="light" lang="id" dir="ltr">

<head>
    <?= $this->include('layouts/falcon_head') ?>
</head>

<body>
    <main class="main" id="top">
        <div class="container-fluid">
            <div class="row min-vh-100 flex-center g-0">
                <div class="col-lg-8 col-xxl-5 py-3 position-relative">
                    <img class="bg-auth-circle-shape" src="<?= base_url('falcon/assets/img/icons/spot-illustrations/bg-shape.png') ?>" alt="" width="250">
                    <img class="bg-auth-circle-shape-2" src="<?= base_url('falcon/assets/img/icons/spot-illustrations/shape-1.png') ?>" alt="" width="150">

                    <div class="card overflow-hidden z-1">
                        <div class="card-body p-0">
                            <div class="row g-0 h-100">

                                <!-- Panel kiri (gradient) -->
                                <div class="col-md-5 text-center bg-card-gradient">
                                    <div class="position-relative p-4 pt-md-5 pb-md-7" data-bs-theme="light">
                                        <div class="bg-holder bg-auth-card-shape" style="background-image:url(<?= base_url('falcon/assets/img/icons/spot-illustrations/half-circle.png') ?>);"></div>
                                        <div class="z-1 position-relative">
                                            <a class="link-light mb-4 font-sans-serif fs-5 d-inline-flex align-items-center fw-bolder text-decoration-none" href="<?= site_url('/') ?>">
                                                <img class="erp-auth-logo me-2" src="<?= base_url($erp->logo) ?>" alt="" width="44" height="44">
                                                <?= esc($erp->appName) ?>
                                            </a>
                                            <p class="opacity-75 text-white"><?= esc($erp->appTagline) ?></p>
                                        </div>
                                    </div>
                                    <div class="mt-3 mb-4 mt-md-4 mb-md-5" data-bs-theme="light">
                                        <?= $this->renderSection('panel_footer') ?>
                                    </div>
                                </div>

                                <!-- Panel kanan (form) -->
                                <div class="col-md-7 d-flex flex-center">
                                    <div class="p-4 p-md-5 flex-grow-1">
                                        <?= $this->include('layouts/falcon_flash') ?>
                                        <?= $this->renderSection('content') ?>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="<?= base_url('falcon/vendors/popper/popper.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/bootstrap/bootstrap.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/choices/choices.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/erp-choices.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/anchorjs/anchor.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/is/is.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/fontawesome/all.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/lodash/lodash.min.js') ?>"></script>
    <script src="<?= base_url('falcon/vendors/list.js/list.min.js') ?>"></script>
    <script src="<?= base_url('falcon/assets/js/theme.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>

</html>
