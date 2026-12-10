<?= $this->extend('layouts/falcon_auth') ?>

<?= $this->section('panel_footer') ?>
<?php if (config('Erp')->allowRegistration): ?>
    <p class="text-white">Belum punya akun?<br><a class="text-decoration-underline link-light" href="<?= site_url('auth/register') ?>">Daftar sekarang</a></p>
<?php else: ?>
    <p class="text-white mb-0">Belum punya akun?<br>Hubungi administrator.</p>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<h3>Masuk ke Akun</h3>

<form action="<?= site_url('auth/processLogin') ?>" method="POST" class="mt-3">
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label" for="username">Username</label>
        <input type="text" class="form-control <?= session('errors.username') ? 'is-invalid' : '' ?>" id="username" name="username" value="<?= old('username') ?>" autocomplete="username" autofocus required>
        <?php if (session('errors.username')): ?><div class="invalid-feedback"><?= esc(session('errors.username')) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <input type="password" class="form-control <?= session('errors.password') ? 'is-invalid' : '' ?>" id="password" name="password" autocomplete="current-password" required>
        <?php if (session('errors.password')): ?><div class="invalid-feedback"><?= esc(session('errors.password')) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <button class="btn btn-primary d-block w-100 mt-3" type="submit">Masuk</button>
    </div>
</form>
<?= $this->endSection() ?>
