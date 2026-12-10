<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="mb-4" style="display: flex; justify-content: space-between; align-items: center;">
    <div>
        <h2 style="font-size: 20px; font-weight: 600; color: #0f172a; margin: 0;">User Management</h2>
        <p style="color: #64748b; margin: 0.5rem 0 0 0; font-size: 14px;">Manage system users and permissions</p>
    </div>
    <a href="<?= base_url('user/create') ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add User
    </a>
</div>

<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (empty($users)): ?>
            <div style="padding: 3rem; text-align: center;">
                <i class="bi bi-inbox" style="font-size: 48px; color: #cbd5e1; display: block; margin-bottom: 1rem;"></i>
                <div style="color: #64748b; margin-bottom: 1rem;">No users found</div>
                <a href="<?= base_url('user/create') ?>" class="btn btn-primary" style="font-size: 13px;">
                    <i class="bi bi-plus-circle"></i> Create first user
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive table-sticky-scroll">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <div style="width: 32px; height: 32px; background: #e0e7ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #2563eb; font-weight: 600; font-size: 13px;">
                                            <?= strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 500; color: #0f172a;"><?= esc($user['full_name']) ?></div>
                                            <div style="font-size: 13px; color: #64748b;">@<?= esc($user['username']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="color: #64748b; font-size: 14px;"><?= esc($user['email']) ?></div>
                                </td>
                                <td>
                                    <?php if ($user['role'] == 'admin'): ?>
                                        <span class="badge" style="background: #fef3c7; color: #92400e;">
                                            <i class="bi bi-shield-check"></i> Admin
                                        </span>
                                    <?php elseif ($user['role'] == 'manager'): ?>
                                        <span class="badge" style="background: #dbeafe; color: #1e40af;">
                                            <i class="bi bi-person-badge"></i> Manager
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #f3f4f6; color: #374151;">
                                            <i class="bi bi-person"></i> User
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['status'] == 'active'): ?>
                                        <span class="badge" style="background: #f0fdf4; color: #166534;">
                                            <i class="bi bi-check-circle"></i> Active
                                        </span>
                                    <?php elseif ($user['status'] == 'inactive'): ?>
                                        <span class="badge" style="background: #f3f4f6; color: #374151;">
                                            <i class="bi bi-dash-circle"></i> Inactive
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #fef2f2; color: #991b1b;">
                                            <i class="bi bi-exclamation-circle"></i> Suspended
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['last_login']): ?>
                                        <div style="color: #64748b; font-size: 13px;"><?= date('M d, Y H:i', strtotime($user['last_login'])) ?></div>
                                    <?php else: ?>
                                        <div style="color: #94a3b8; font-size: 13px;">Never logged in</div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <a href="<?= base_url('user/edit/' . $user['id']) ?>" class="btn btn-sm" style="background: #eff6ff; color: #2563eb; border: none; margin-right: 4px;">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="<?= base_url('user/delete/' . $user['id']) ?>" class="btn btn-sm" style="background: #fef2f2; color: #ef4444; border: none;" onclick="return confirm('Delete this user?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
