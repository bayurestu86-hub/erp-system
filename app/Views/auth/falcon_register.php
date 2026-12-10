<?= $this->extend('layouts/falcon_auth') ?>

<?= $this->section('panel_footer') ?>
<p class="text-white">Sudah punya akun?<br><a class="text-decoration-underline link-light" href="<?= site_url('auth/login') ?>">Masuk</a></p>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$err = static fn (string $f): ?string => session('errors.' . $f);
?>
<h3>Daftar</h3>

<form action="<?= site_url('auth/processRegister') ?>" method="POST" class="mt-3">
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label" for="full_name">Nama Lengkap</label>
        <input type="text" class="form-control <?= $err('full_name') ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= old('full_name') ?>" autocomplete="name" required>
        <?php if ($err('full_name')): ?><div class="invalid-feedback"><?= esc($err('full_name')) ?></div><?php endif; ?>
    </div>

    <div class="row gx-2">
        <div class="mb-3 col-sm-6">
            <label class="form-label" for="username">Username</label>
            <input type="text" class="form-control <?= $err('username') ? 'is-invalid' : '' ?>" id="username" name="username" value="<?= old('username') ?>" autocomplete="username" required>
            <?php if ($err('username')): ?><div class="invalid-feedback"><?= esc($err('username')) ?></div><?php endif; ?>
        </div>
        <div class="mb-3 col-sm-6">
            <label class="form-label" for="email">Alamat Email</label>
            <input type="email" class="form-control <?= $err('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required>
            <?php if ($err('email')): ?><div class="invalid-feedback"><?= esc($err('email')) ?></div><?php endif; ?>
        </div>
    </div>

    <div class="row gx-2">
        <div class="mb-3 col-sm-6">
            <label class="form-label" for="password">Password</label>
            <input type="password" class="form-control <?= $err('password') ? 'is-invalid' : '' ?>" id="password" name="password" autocomplete="new-password" required>
            <?php if ($err('password')): ?><div class="invalid-feedback"><?= esc($err('password')) ?></div><?php endif; ?>
        </div>
        <div class="mb-3 col-sm-6">
            <label class="form-label" for="password_confirm">Konfirmasi Password</label>
            <input type="password" class="form-control <?= $err('password_confirm') ? 'is-invalid' : '' ?>" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
            <?php if ($err('password_confirm')): ?><div class="invalid-feedback"><?= esc($err('password_confirm')) ?></div><?php endif; ?>
        </div>
    </div>

    <div class="mb-3">
        <button class="btn btn-primary d-block w-100 mt-3" type="submit">Daftar</button>
    </div>
</form>
<?= $this->endSection() ?>
