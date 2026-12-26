<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title">Master Formulasi Dyeing</h5>
            <p class="erp-page-subtitle">Kelola header formulasi dan seluruh versi detail beserta komposisi bahannya.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 erp-page-actions">
            <form method="POST" action="<?= site_url('warehouse/dyeing-formulations/warehouse-settings') ?>" class="d-flex align-items-center gap-2" id="warehouseSettingsForm">
                <?= csrf_field() ?>
                <label class="form-label mb-0 fs-10 text-body-secondary">Gudang:</label>
                <select class="form-select form-select-sm" name="warehouse_id" style="min-width: 200px;" data-choices required id="warehouseSelect">
                    <?php
                    $currentSelected = !empty($assignedWarehouses) ? $assignedWarehouses[0] : null;
                    foreach ($warehouses as $warehouse):
                    ?>
                        <option value="<?= $warehouse['id'] ?>" <?= $warehouse['id'] == $currentSelected ? 'selected' : '' ?>>
                            <?= esc($warehouse['code']) ?> — <?= esc($warehouse['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a class="btn btn-falcon-primary btn-sm" href="<?= site_url('warehouse/dyeing-formulations/create') ?>">
                <span class="fas fa-plus me-1" aria-hidden="true"></span>Tambah Formula
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="text-center text-body-secondary py-3">
            <p class="mb-2">Master formulasi Dyeing dalam pengembangan.</p>
            <a class="btn btn-falcon-secondary btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>">
                <span class="fas fa-layer-group me-1" aria-hidden="true"></span>Ke Formulasi Finishing
            </a>
        </div>
    </div>
</div>


<?= $this->section('scripts') ?>
<script>
    // Handle warehouse settings form submission via AJAX
    document.addEventListener('DOMContentLoaded', function() {
        var warehouseForm = document.getElementById('warehouseSettingsForm');
        var warehouseSelect = document.getElementById('warehouseSelect');

        if (warehouseSelect && warehouseForm) {
            // Show flash messages as toasts if they exist
            <?php if ($message = session()->getFlashdata('success')): ?>
                if (window.ERPToast) window.ERPToast.success(<?= json_encode($message) ?>);
            <?php endif; ?>
            <?php if ($message = session()->getFlashdata('error')): ?>
                if (window.ERPToast) window.ERPToast.error(<?= json_encode($message) ?>);
            <?php endif; ?>

            warehouseSelect.addEventListener('change', function() {
                var formData = new FormData(warehouseForm);

                fetch(warehouseForm.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(function(response) {
                        return response.json().then(function(data) {
                            return {
                                ok: response.ok,
                                status: response.status,
                                data: data
                            };
                        });
                    })
                    .then(function(result) {
                        if (result.ok && result.data.status === 'success') {
                            if (window.ERPToast) {
                                window.ERPToast.success(result.data.message);
                            }
                        } else {
                            if (window.ERPToast) {
                                window.ERPToast.error(result.data.message || 'Gagal menyimpan pengaturan gudang.');
                            }
                        }
                    })
                    .catch(function(error) {
                        console.error('Error:', error);
                        if (window.ERPToast) {
                            window.ERPToast.error('Gagal menyimpan pengaturan gudang. ' + error.message);
                        }
                    });
            });
        }
    });
</script>
<?= $this->endSection() ?>

</div>
<?= $this->endSection() ?>