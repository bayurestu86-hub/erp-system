<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <div style="margin-bottom: 1.5rem;">
            <h2 style="font-size: 20px; font-weight: 600; color: #0f172a; margin: 0;">Edit User</h2>
            <p style="color: #64748b; margin: 0.5rem 0 0 0; font-size: 14px;">Update user information</p>
        </div>

        <div class="card">
            <div class="card-body" style="padding: 2rem;">
                <form action="<?= base_url('user/update/' . $user['id']) ?>" method="post">
                    <?= csrf_field() ?>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label style="display: block; font-weight: 500; color: #0f172a; margin-bottom: 0.5rem; font-size: 14px;">Full Name</label>
                            <input type="text" name="full_name" class="form-control" placeholder="John Doe" required value="<?= old('full_name', $user['full_name']) ?>" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.625rem 0.75rem; font-size: 14px;">
                        </div>
                        <div class="col-md-6">
                            <label style="display: block; font-weight: 500; color: #0f172a; margin-bottom: 0.5rem; font-size: 14px;">Phone</label>
                            <input type="text" name="phone" class="form-control" placeholder="+62 812 3456 7890" value="<?= old('phone', $user['phone']) ?>" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.625rem 0.75rem; font-size: 14px;">
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label style="display: block; font-weight: 500; color: #0f172a; margin-bottom: 0.5rem; font-size: 14px;">Username</label>
                            <input type="text" name="username" class="form-control" placeholder="johndoe" required value="<?= old('username', $user['username']) ?>" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.625rem 0.75rem; font-size: 14px;">
                        </div>
                        <div class="col-md-6">
                            <label style="display: block; font-weight: 500; color: #0f172a; margin-bottom: 0.5rem; font-size: 14px;">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="john@example.com" required value="<?= old('email', $user['email']) ?>" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.625rem 0.75rem; font-size: 14px;">
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label style="display: block; font-weight: 500; color: #0f172a; margin-bottom: 0.5rem; font-size: 14px;">New Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Leave empty to keep current password" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.625rem 0.75rem; font-size: 14px;">
                            <small style="color: #64748b; display: block; margin-top: 0.25rem;">Leave empty if you don't want to change</small>
                        </div>
                        <div class="col-md-6">
                            <label style="display: block; font-weight: 500; color: #0f172a; margin-bottom: 0.5rem; font-size: 14px;">Role</label>
                            <select name="role" class="form-control" required style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.625rem 0.75rem; font-size: 14px;">
                                <option value="">Select role</option>
                                <option value="admin" <?= old('role', $user['role']) == 'admin' ? 'selected' : '' ?>>Administrator</option>
                                <option value="manager" <?= old('role', $user['role']) == 'manager' ? 'selected' : '' ?>>Manager</option>
                                <option value="user" <?= old('role', $user['role']) == 'user' ? 'selected' : '' ?>>User</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label style="display: block; font-weight: 500; color: #0f172a; margin-bottom: 0.5rem; font-size: 14px;">Status</label>
                        <select name="status" class="form-control" required style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.625rem 0.75rem; font-size: 14px;">
                            <option value="">Select status</option>
                            <option value="active" <?= old('status', $user['status']) == 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= old('status', $user['status']) == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            <option value="suspended" <?= old('status', $user['status']) == 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        </select>
                    </div>

                    <div style="display: flex; gap: 0.75rem;">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Update User
                        </button>
                        <a href="<?= base_url('user') ?>" class="btn" style="background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0;">
                            <i class="bi bi-x-circle"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
