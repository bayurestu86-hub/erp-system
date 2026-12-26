<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-3">
        <div>
            <h5 class="erp-page-title mb-1">Production Order</h5>
            <p class="erp-page-subtitle mb-0">Kelola order produksi dan identitas Fabric Lot sebagai sumber traceability.</p>
        </div>
        <a href="<?= site_url('production') ?>" class="btn btn-falcon-default btn-sm align-self-start">Kembali ke Produksi</a>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif ?>

<div class="card mb-3">
    <div class="card-header"><h6 class="mb-0">Buat Production Order</h6></div>
    <div class="card-body">
        <form method="post" action="<?= site_url('production/orders/store') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Order Number *</label>
                    <input class="form-control" name="order_no" maxlength="60" required value="<?= esc(old('order_no')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Order Date *</label>
                    <input class="form-control" type="date" name="order_date" required value="<?= esc(old('order_date') ?: date('Y-m-d')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Due Date</label>
                    <input class="form-control" type="date" name="due_date" value="<?= esc(old('due_date')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Customer Code</label>
                    <input class="form-control" name="customer_code" maxlength="60" value="<?= esc(old('customer_code')) ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Customer Name</label>
                    <input class="form-control" name="customer_name" maxlength="180" value="<?= esc(old('customer_name')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea class="form-control" name="notes" rows="2"><?= esc(old('notes')) ?></textarea>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <h6 class="mb-0">Fabric Lots</h6>
                    <small class="text-body-secondary">Minimal satu lot. Isi meter dan/atau kg; satuan disimpan terpisah.</small>
                </div>
                <button class="btn btn-falcon-primary btn-sm" type="button" id="add-lot">Tambah Lot</button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle" id="lots-table">
                    <thead>
                        <tr>
                            <th>Lot Code *</th><th>Fabric Code *</th><th>Deskripsi</th>
                            <th>Meter</th><th>Berat (kg)</th><th></th>
                        </tr>
                    </thead>
                    <tbody id="lots-body">
                        <tr>
                            <td><input class="form-control form-control-sm" name="lots[0][lot_code]" required></td>
                            <td><input class="form-control form-control-sm" name="lots[0][fabric_code]" required></td>
                            <td><input class="form-control form-control-sm" name="lots[0][fabric_description]"></td>
                            <td><input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator maxlength="24" inputmode="decimal" class="form-control form-control-sm" type="text" data-min-value="0.001" name="lots[0][planned_length_m]"></td>
                            <td><input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator maxlength="24" inputmode="decimal" class="form-control form-control-sm" type="text" data-min-value="0.001" name="lots[0][planned_weight_kg]"></td>
                            <td><button type="button" class="btn btn-link text-danger p-1 remove-lot" aria-label="Hapus lot"><span class="fas fa-times"></span></button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end">
                <button class="btn btn-primary" type="submit">Simpan Production Order</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6 class="mb-0">Daftar Production Order</h6></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Order No</th><th>Tanggal</th><th>Customer</th><th>Jumlah Lot</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if ($orders === []): ?>
                <tr><td colspan="6" class="text-center text-body-secondary py-4">Belum ada Production Order.</td></tr>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($order['order_no']) ?></td>
                        <td><?= esc($order['order_date']) ?></td>
                        <td><?= esc($order['customer_name'] ?: $order['customer_code'] ?: '-') ?></td>
                        <td><?= number_format((int) $order['lot_count']) ?></td>
                        <td><span class="badge bg-success-subtle text-success"><?= esc(ucfirst($order['status'])) ?></span></td>
                        <td><button type="button" class="btn btn-sm btn-falcon-default view-lots" data-order-id="<?= (int) $order['id'] ?>" data-order-no="<?= esc($order['order_no']) ?>">Lihat Lot</button></td>
                    </tr>
                <?php endforeach ?>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="lots-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Fabric Lots — <span id="lots-order-title"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body" id="lots-modal-body"></div>
        </div>
    </div>
</div>

<script>
(() => {
    const body = document.getElementById('lots-body');
    let nextIndex = body.querySelectorAll('tr').length;
    document.getElementById('add-lot').addEventListener('click', () => {
        const index = nextIndex++;
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><input class="form-control form-control-sm" name="lots[${index}][lot_code]" required></td>
            <td><input class="form-control form-control-sm" name="lots[${index}][fabric_code]" required></td>
            <td><input class="form-control form-control-sm" name="lots[${index}][fabric_description]"></td>
            <td><input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator maxlength="24" inputmode="decimal" class="form-control form-control-sm" type="text" data-min-value="0.001" name="lots[${index}][planned_length_m]"></td>
            <td><input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator maxlength="24" inputmode="decimal" class="form-control form-control-sm" type="text" data-min-value="0.001" name="lots[${index}][planned_weight_kg]"></td>
            <td><button type="button" class="btn btn-link text-danger p-1 remove-lot" aria-label="Hapus lot"><span class="fas fa-times"></span></button></td>`;
        body.appendChild(row);
    });
    body.addEventListener('click', event => {
        const button = event.target.closest('.remove-lot');
        if (!button) return;
        if (body.querySelectorAll('tr').length > 1) button.closest('tr').remove();
    });
    document.querySelectorAll('.view-lots').forEach(button => {
        button.addEventListener('click', async () => {
            const response = await fetch('<?= site_url('production/orders') ?>/' + button.dataset.orderId + '/lots', {
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            if (!response.ok) return;
            const payload = await response.json();
            document.getElementById('lots-order-title').textContent = payload.order.order_no;
            const rows = payload.lots.map(lot => `
                <tr><td>${escapeHtml(lot.lot_code)}</td><td>${escapeHtml(lot.fabric_code)}</td>
                <td>${escapeHtml(lot.fabric_description || '-')}</td><td>${lot.planned_length_m ?? '-'}</td>
                <td>${lot.planned_weight_kg ?? '-'}</td><td>${escapeHtml(lot.status)}</td></tr>`).join('');
            document.getElementById('lots-modal-body').innerHTML =
                '<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Lot</th><th>Fabric</th><th>Deskripsi</th><th>Meter</th><th>Kg</th><th>Status</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('lots-modal')).show();
        });
    });
    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    }
})();
</script>
</div>
<?= $this->endSection() ?>
