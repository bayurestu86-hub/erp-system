<?= $this->extend('layouts/falcon_auth') ?>

<?= $this->section('panel_footer') ?>
<p class="text-white mb-0">Bukan Anda?<br><a class="text-decoration-underline link-light" href="<?= site_url('auth/logout') ?>">Keluar</a></p>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-auto">
        <div class="d-md-flex align-items-center text-center text-md-start">
            <div class="avatar avatar-4xl mx-auto mx-md-0 me-md-4 mb-3 mb-md-0">
                <div class="avatar-name rounded-circle bg-primary"><span class="text-white fs-4"><?= esc($initial) ?></span></div>
            </div>
            <div class="flex-1">
                <h4>Hai, <?= esc($fullName) ?>!</h4>
                <p class="mb-0">Masukkan password Anda <br>untuk membuka kembali layar.</p>
            </div>
        </div>

        <form class="mt-4 row gx-2" action="<?= site_url('auth/unlock') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="col">
                <input class="form-control" type="password" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password" autofocus required>
            </div>
            <div class="col-4">
                <button class="btn btn-primary d-block w-100" type="submit">Buka</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    // Bila tab lain sudah membuka kunci, tab ini ikut (server akan mengarahkan ke halaman terakhir).
    window.addEventListener('storage', function (e) {
        if (e.key === 'erp:unlocked') location.reload();
    });
</script>
<?= $this->endSection() ?>
