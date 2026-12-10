<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card" style="border-left: 3px solid #2563eb;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div style="color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Total Users</div>
                        <div style="font-size: 32px; font-weight: 700; color: #0f172a;"><?= $total_users ?></div>
                    </div>
                    <div style="width: 48px; height: 48px; background: #eff6ff; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-people" style="font-size: 24px; color: #2563eb;"></i>
                    </div>
                </div>
                <div style="color: #64748b; font-size: 13px;">
                    <i class="bi bi-graph-up" style="color: #10b981;"></i> All registered users
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card" style="border-left: 3px solid #10b981;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div style="color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Active Users</div>
                        <div style="font-size: 32px; font-weight: 700; color: #0f172a;"><?= $active_users ?></div>
                    </div>
                    <div style="width: 48px; height: 48px; background: #f0fdf4; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-person-check" style="font-size: 24px; color: #10b981;"></i>
                    </div>
                </div>
                <div style="color: #64748b; font-size: 13px;">
                    <i class="bi bi-check-circle" style="color: #10b981;"></i> Currently active
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card" style="border-left: 3px solid #f59e0b;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div style="color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Administrators</div>
                        <div style="font-size: 32px; font-weight: 700; color: #0f172a;"><?= $admin_users ?></div>
                    </div>
                    <div style="width: 48px; height: 48px; background: #fef3c7; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-shield-check" style="font-size: 24px; color: #f59e0b;"></i>
                    </div>
                </div>
                <div style="color: #64748b; font-size: 13px;">
                    <i class="bi bi-star" style="color: #f59e0b;"></i> Admin access
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Welcome to ERP System</h2>
            </div>
            <div class="card-body">
                <p style="color: #64748b; margin-bottom: 1.5rem;">
                    A comprehensive enterprise resource planning solution designed to streamline your business operations.
                </p>
                
                <div style="margin-top: 1.5rem;">
                    <h3 style="font-size: 14px; font-weight: 600; margin-bottom: 1rem;">Available Modules</h3>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div style="padding: 1rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <i class="bi bi-speedometer2" style="font-size: 20px; color: #2563eb;"></i>
                                    <div>
                                        <div style="font-weight: 600; font-size: 14px; color: #0f172a;">Dashboard</div>
                                        <div style="font-size: 13px; color: #64748b;">Overview and analytics</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div style="padding: 1rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <i class="bi bi-people" style="font-size: 20px; color: #2563eb;"></i>
                                    <div>
                                        <div style="font-weight: 600; font-size: 14px; color: #0f172a;">User Management</div>
                                        <div style="font-size: 13px; color: #64748b;">Manage system users</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
