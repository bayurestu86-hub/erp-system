<?php
/**
 * Isi <head> bersama untuk semua layout (app + auth).
 * Variabel: $title (opsional)
 */
$erp       = config('Erp');
$pageTitle = ! empty($title) ? $title . ' - ' . $erp->appName : $erp->appName;
?>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#2c7be5">

<title><?= esc($pageTitle) ?></title>

<!-- Favicons (logo) -->
<link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('assets/img/apple-touch-icon.png') ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('assets/img/favicon-32.png') ?>">
<link rel="icon" type="image/png" sizes="16x16" href="<?= base_url('assets/img/favicon-16.png') ?>">
<link rel="shortcut icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">

<!-- Falcon config -->
<script src="<?= base_url('falcon/assets/js/config.js') ?>"></script>
<script src="<?= base_url('assets/js/erp-toast.js') ?>"></script>
<script src="<?= base_url('assets/js/erp-confirm.js') ?>"></script>
<script>
    // Layout aplikasi ini: Fluid + sidebar Vibrant (dirender dari server).
    // Sinkronkan ke localStorage agar JS Falcon tidak memakai nilai lama.
    try {
        localStorage.setItem('isFluid', 'true');
        localStorage.setItem('navbarStyle', 'vibrant');
        localStorage.setItem('navbarPosition', 'vertical');
    } catch (e) {}
</script>

<!-- Stylesheets -->
<link rel="preconnect" href="https://fonts.gstatic.com/">
<link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,500,600,700%7cPoppins:300,400,500,600,700,800,900&display=swap" rel="stylesheet">
<link href="<?= base_url('falcon/vendors/simplebar/simplebar.min.css') ?>" rel="stylesheet">
<link href="<?= base_url('falcon/vendors/choices/choices.min.css') ?>" rel="stylesheet">
<link href="<?= base_url('falcon/assets/css/theme.min.css') ?>" rel="stylesheet" id="style-default">
<link href="<?= base_url('falcon/assets/css/user.min.css') ?>" rel="stylesheet" id="user-style-default">
<link href="<?= base_url('assets/css/erp.css') . '?v=' . filemtime(FCPATH . 'assets/css/erp.css') ?>" rel="stylesheet">
