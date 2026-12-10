<?= $this->extend('layouts/falcon_auth') ?>

<?= $this->section('content') ?>
<div class="text-center">
    <img class="d-block mx-auto mb-4" src="<?= base_url('falcon/assets/img/icons/spot-illustrations/45.png') ?>" alt="shield" width="100">
    <h3>Sampai jumpa lagi!</h3>
    <p>Terima kasih telah menggunakan <?= esc(config('Erp')->appName) ?>.<br>Anda berhasil keluar.</p>
    <a class="btn btn-primary btn-sm mt-3" href="<?= site_url('auth/login') ?>"><span class="fas fa-chevron-left me-1" data-fa-transform="shrink-4 down-1"></span>Kembali ke Login</a>
</div>
<?= $this->endSection() ?>
