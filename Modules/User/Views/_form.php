<?php
/**
 * Form bersama untuk Create & Edit user.
 *
 * @var array|null $user       data user (null saat create)
 * @var bool       $isEdit
 * @var string     $formAction
 */
// old() sudah meng-escape input lama; nilai default dari DB di-escape manual.
$val = static fn (string $field): string => (string) old($field, esc((string) ($user[$field] ?? '')));
$err = static fn (string $field): ?string => session('errors.' . $field);
?>
<form action="<?= $formAction ?>" method="POST">
    <?= csrf_field() ?>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="username">Username <span class="text-danger">*</span></label>
            <input type="text" class="form-control <?= $err('username') ? 'is-invalid' : '' ?>" id="username" name="username" value="<?= $val('username') ?>" required>
            <?php if ($err('username')): ?><div class="invalid-feedback"><?= esc($err('username')) ?></div><?php endif; ?>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
            <input type="email" class="form-control <?= $err('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= $val('email') ?>" required>
            <?php if ($err('email')): ?><div class="invalid-feedback"><?= esc($err('email')) ?></div><?php endif; ?>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="full_name">Nama Lengkap</label>
            <input type="text" class="form-control <?= $err('full_name') ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= $val('full_name') ?>">
            <?php if ($err('full_name')): ?><div class="invalid-feedback"><?= esc($err('full_name')) ?></div><?php endif; ?>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="phone">Telepon</label>
            <input type="text" class="form-control <?= $err('phone') ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= $val('phone') ?>">
            <?php if ($err('phone')): ?><div class="invalid-feedback"><?= esc($err('phone')) ?></div><?php endif; ?>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="password"><?= $isEdit ? 'Password Baru' : 'Password <span class="text-danger">*</span>' ?></label>
            <input type="password" class="form-control <?= $err('password') ? 'is-invalid' : '' ?>" id="password" name="password" autocomplete="new-password"
                <?= $isEdit ? 'placeholder="Kosongkan bila tidak diubah"' : 'required' ?>>
            <?php if ($err('password')): ?><div class="invalid-feedback"><?= esc($err('password')) ?></div><?php endif; ?>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="confirm_password"><?= $isEdit ? 'Konfirmasi Password Baru' : 'Konfirmasi Password <span class="text-danger">*</span>' ?></label>
            <input type="password" class="form-control <?= $err('confirm_password') ? 'is-invalid' : '' ?>" id="confirm_password" name="confirm_password" autocomplete="new-password"
                <?= $isEdit ? 'placeholder="Ulangi password baru"' : 'required' ?>>
            <?php if ($err('confirm_password')): ?><div class="invalid-feedback"><?= esc($err('confirm_password')) ?></div><?php endif; ?>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="role">Peran <span class="text-danger">*</span></label>
            <select class="form-select <?= $err('role') ? 'is-invalid' : '' ?>" id="role" name="role" required>
                <option value="">Pilih peran</option>
                <?php foreach (['admin' => 'Admin', 'manager' => 'Manager', 'user' => 'User'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= old('role', $user['role'] ?? '') === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($err('role')): ?><div class="invalid-feedback"><?= esc($err('role')) ?></div><?php endif; ?>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <?php foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= old('status', $user['status'] ?? 'active') === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <button type="submit" class="btn btn-falcon-primary">
                <span class="fas fa-save me-1"></span><?= $isEdit ? 'Perbarui' : 'Simpan' ?>
            </button>
            <a href="<?= base_url('user') ?>" class="btn btn-falcon-default ms-2">Batal</a>
        </div>
    </div>
</form>
