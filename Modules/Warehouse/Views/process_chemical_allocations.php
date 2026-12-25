<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-warehouse-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-3">
        <div>
            <h5 class="erp-page-title mb-1">Alokasi Kimia per Proses</h5>
            <p class="erp-page-subtitle mb-0">Alokasi bahan kimia dipisahkan berdasarkan Process ID, bukan hanya nomor formulasi.</p>
        </div>
        <a href="<?= site_url('production/process-batches') ?>" class="btn btn-falcon-default btn-sm align-self-start">Kembali ke Process Batch</a>
        <a href="<?= site_url('warehouse/process-chemical-consumption') ?>" class="btn btn-outline-primary btn-sm align-self-start">Pemakaian Aktual</a>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif ?>

<?php if ($period === null): ?>
    <div class="alert alert-warning">Pilih periode akuntansi yang terbuka sebelum melakukan alokasi chemical.</div>
<?php elseif ($period['status'] !== 'open'): ?>
    <div class="alert alert-warning">Periode <?= esc($period['name']) ?> sudah ditutup. Data hanya dapat dilihat; transaksi alokasi tidak dapat diubah.</div>
<?php else: ?>
    <div class="alert alert-info py-2">
        Periode aktif: <strong><?= esc($period['name']) ?></strong>
        <span class="ms-2">Tanggal <?= esc($period['start_date']) ?> s.d. <?= esc($period['end_date']) ?></span>
    </div>
<?php endif ?>

<?php if ($processes === []): ?>
    <div class="card mb-3"><div class="card-body text-center text-body-secondary py-4">
        Belum ada Process Detail dengan status yang mengizinkan alokasi.
    </div></div>
<?php else: ?>
    <div class="row g-3 mb-4">
        <?php foreach ($processes as $process): ?>
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex flex-column flex-md-row justify-content-between gap-2">
                        <div>
                            <h6 class="mb-1"><?= esc($process['batch_code']) ?> / <?= esc($process['process_code']) ?></h6>
                            <small class="text-body-secondary">
                                <?= esc($process['process_type']) ?> ·
                                <?= esc($process['part_no']) ?> V<?= esc($process['version']) ?> ·
                                <?= esc($process['group_name']) ?>
                            </small>
                            <div class="mt-2"><a class="btn btn-outline-primary btn-sm" href="<?= site_url('warehouse/process-chemical-requirements/' . (int) $process['process_id']) ?>">Pratinjau Kebutuhan Kimia</a></div>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary align-self-start"><?= esc(ucfirst($process['process_status'])) ?></span>
                    </div>
                    <div class="card-body">
                        <?php if ($period !== null && $period['status'] === 'open' && $warehouses !== []): ?>
                            <form method="post" action="<?= site_url('warehouse/process-chemical-allocations/store') ?>" class="row g-2 align-items-end allocation-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="process_id" value="<?= (int) $process['process_id'] ?>">
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Gudang</label>
                                    <select class="form-select warehouse-select" name="warehouse_id" required>
                                        <option value="">Pilih gudang...</option>
                                        <?php foreach ($warehouses as $warehouse): ?>
                                            <option value="<?= (int) $warehouse['id'] ?>"><?= esc($warehouse['code'] . ' · ' . $warehouse['name']) ?></option>
                                        <?php endforeach ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Bahan Kimia</label>
                                    <select class="form-select chemical-select" name="chemical_id" required disabled>
                                        <option value="">Pilih gudang terlebih dahulu...</option>
                                        <?php foreach ($warehouses as $warehouse): ?>
                                            <?php foreach (($stocksByWarehouse[(int) $warehouse['id']] ?? []) as $stock): ?>
                                                <option value="<?= (int) $stock['chemical_id'] ?>"
                                                    data-warehouse-id="<?= (int) $warehouse['id'] ?>"
                                                    data-unit="<?= esc($stock['unit']) ?>"
                                                    data-available="<?= esc($stock['available_quantity']) ?>">
                                                    <?= esc($stock['part_no'] . ' · ' . $stock['trade_name']) ?>
                                                    (Available <?= esc($stock['available_quantity']) ?> <?= esc($stock['unit']) ?>)
                                                </option>
                                            <?php endforeach ?>
                                        <?php endforeach ?>
                                    </select>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label">Jumlah</label>
                                    <input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator maxlength="24" inputmode="decimal" class="form-control" type="text" name="quantity" data-min-value="0.001" required placeholder="0.000">
                                </div>
                                <div class="col-6 col-md-1">
                                    <label class="form-label">Aksi</label>
                                    <select class="form-select" name="allocation_action">
                                        <option value="allocate">Alokasi</option>
                                        <option value="release">Release</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-2 d-grid">
                                    <button type="submit" class="btn btn-primary" <?= $period === null ? 'disabled' : '' ?>>Simpan</button>
                                </div>
                                <div class="col-12"><small class="text-body-secondary selected-stock-hint">Alokasi akan menambah allocated quantity gudang dan saldo khusus proses ini.</small></div>
                            </form>
                        <?php else: ?>
                            <p class="text-body-secondary mb-0">Perlu periode terbuka dan gudang kimia aktif untuk membuat alokasi.</p>
                        <?php endif ?>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>

<div class="card">
    <div class="card-header"><h6 class="mb-0">Saldo Alokasi per Process ID</h6></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Batch / Proses</th><th>Gudang</th><th>Bahan Kimia</th><th class="text-end">Opening</th><th class="text-end">Sisa Alokasi</th><th>Satuan</th><th>Issue</th></tr></thead>
            <tbody>
                <?php if ($allocations === []): ?>
                    <tr><td colspan="7" class="text-center text-body-secondary py-4">Belum ada alokasi process-scoped pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($allocations as $allocation): ?>
                        <tr>
                            <td><strong><?= esc($allocation['batch_code']) ?></strong><small class="d-block text-body-secondary"><?= esc($allocation['process_code']) ?></small></td>
                            <td><?= esc($allocation['warehouse_code'] . ' · ' . $allocation['warehouse_name']) ?></td>
                            <td><?= esc($allocation['part_no'] . ' · ' . $allocation['trade_name']) ?></td>
                            <td class="text-end"><?= number_format((float) $allocation['opening_quantity'], 3) ?></td>
                            <td class="text-end fw-semibold"><?= number_format((float) $allocation['quantity'], 3) ?></td>
                            <td><?= esc($allocation['unit']) ?></td>
                            <td>
                                <?php if ($period !== null && $period['status'] === 'open' && (float) $allocation['quantity'] > 0): ?>
                                    <form method="post" action="<?= site_url('warehouse/process-chemical-allocations/issue') ?>" class="d-flex gap-1 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="allocation_id" value="<?= (int) $allocation['id'] ?>">
                                        <input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator maxlength="24" inputmode="decimal" class="form-control form-control-sm" style="max-width:110px" type="text" name="quantity" data-min-value="0.001" data-max-value="<?= esc($allocation['quantity']) ?>" placeholder="Qty" required>
                                        <input class="form-control form-control-sm" style="max-width:160px" type="text" name="note" maxlength="500" placeholder="Catatan (opsional)">
                                        <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Catat pengeluaran chemical dari gudang ke proses ini?')">Issue</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-body-secondary">—</span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(() => {
    document.querySelectorAll('.allocation-form').forEach(form => {
        const warehouse = form.querySelector('.warehouse-select');
        const chemical = form.querySelector('.chemical-select');
        const hint = form.querySelector('.selected-stock-hint');
        const action = form.querySelector('[name="allocation_action"]');

        function filterChemicals() {
            const warehouseId = warehouse.value;
            let availableCount = 0;
            chemical.value = '';
            chemical.querySelectorAll('option[data-warehouse-id]').forEach(option => {
                const visible = option.dataset.warehouseId === warehouseId;
                option.hidden = !visible;
                if (visible) availableCount++;
            });
            chemical.disabled = warehouseId === '' || availableCount === 0;
            if (warehouseId !== '' && availableCount === 0) {
                hint.textContent = 'Tidak ada saldo chemical pada gudang ini untuk periode terpilih.';
            } else {
                hint.textContent = 'Pilih chemical dan jumlah. Alokasi terikat pada Process ID ini.';
            }
        }

        warehouse.addEventListener('change', filterChemicals);
        chemical.addEventListener('change', () => {
            const selected = chemical.selectedOptions[0];
            if (!selected || !selected.dataset.unit) return;
            hint.textContent = 'Available saat halaman dimuat: ' + selected.dataset.available + ' ' + selected.dataset.unit + '. Saldo akan divalidasi ulang saat disimpan.';
        });
        action.addEventListener('change', () => {
            const selected = chemical.selectedOptions[0];
            if (action.value === 'release') {
                hint.textContent = 'Release hanya dapat dilakukan sampai jumlah yang sudah dialokasikan pada Process ID ini.';
            } else if (selected && selected.dataset.unit) {
                hint.textContent = 'Available saat halaman dimuat: ' + selected.dataset.available + ' ' + selected.dataset.unit + '.';
            }
        });
    });
})();
</script>
</div>
<?= $this->endSection() ?>
