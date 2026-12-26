<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-3">
        <div>
            <h5 class="erp-page-title mb-1">Process Batch</h5>
            <p class="erp-page-subtitle mb-0">Gabungkan Fabric Lot dari beberapa Production Order dalam satu batch, lalu tetapkan proses dan versi formulasi secara eksplisit.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-self-start"><a href="<?= site_url('warehouse/process-chemical-allocations') ?>" class="btn btn-primary btn-sm">Chemical Allocation</a><a href="<?= site_url('production') ?>" class="btn btn-falcon-default btn-sm">Kembali ke Produksi</a></div>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif ?>

<?php if ($lots === []): ?>
    <div class="alert alert-warning">Belum ada Fabric Lot berstatus Open. Buat Production Order dan Fabric Lot terlebih dahulu.</div>
<?php endif ?>
<?php if ($formulations === []): ?>
    <div class="alert alert-warning">Belum ada formulasi finishing berstatus Active yang dapat dipilih.</div>
<?php endif ?>

<div class="card mb-3">
    <div class="card-header">
        <h6 class="mb-0">Buat Process Batch</h6>
        <small class="text-body-secondary">Setiap proses harus memilih satu versi formulasi yang spesifik dan satu atau beberapa lot.</small>
    </div>
    <div class="card-body">
        <form method="post" action="<?= site_url('production/process-batches/store') ?>" id="batch-form">
            <?= csrf_field() ?>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Batch Code *</label>
                    <input class="form-control" name="batch_code" maxlength="40" required value="<?= esc(old('batch_code')) ?>" placeholder="PB-2026-001">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Batch Date *</label>
                    <input class="form-control" type="date" name="batch_date" required value="<?= esc(old('batch_date') ?: date('Y-m-d')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Catatan</label>
                    <input class="form-control" name="notes" value="<?= esc(old('notes')) ?>">
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h6 class="mb-0">Process Details</h6>
                    <small class="text-body-secondary">Tambahkan proses terpisah untuk Dipping, Coating, atau proses lain.</small>
                </div>
                <button type="button" class="btn btn-falcon-primary btn-sm" id="add-process">Tambah Proses</button>
            </div>

            <div id="process-list">
                <section class="border rounded-3 p-3 mb-3 process-card" data-index="0">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="mb-0">Proses #1</h6>
                        <button type="button" class="btn btn-link text-danger btn-sm remove-process">Hapus proses</button>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Process Code *</label>
                            <input class="form-control process-code" name="processes[0][process_code]" required placeholder="DIP-01">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Formulation Version *</label>
                            <select class="form-select formulation-select" name="processes[0][formulation_detail_id]" required>
                                <option value="">Pilih versi formulasi...</option>
                                <?php foreach ($formulations as $formula): ?>
                                    <option value="<?= (int) $formula['id'] ?>">
                                        <?= esc($formula['process_name'] . ' | ' . $formula['part_no'] . ' | V' . $formula['version'] . ' | ' . $formula['group_name']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <label class="form-label mb-0">Fabric Lots *</label>
                        <small class="text-body-secondary">Boleh lintas Production Order</small>
                    </div>
                    <?php if ($lots === []): ?>
                        <p class="text-body-secondary fs-10 mb-0">Tidak ada lot yang tersedia.</p>
                    <?php else: ?>
                        <div class="row g-2 lot-options">
                            <?php foreach ($lots as $lot): ?>
                                <div class="col-12 col-xl-6">
                                    <label class="d-flex align-items-start gap-2 border rounded-2 p-2 h-100">
                                        <input class="form-check-input mt-1 lot-checkbox" type="checkbox" name="processes[0][lot_ids][]" value="<?= (int) $lot['id'] ?>">
                                        <span class="min-w-0">
                                            <strong class="d-block"><?= esc($lot['lot_code']) ?> <span class="text-body-secondary fw-normal">· <?= esc($lot['fabric_code']) ?></span></strong>
                                            <small class="d-block text-body-secondary"><?= esc($lot['order_no']) ?><?= $lot['customer_name'] ? ' · ' . esc($lot['customer_name']) : '' ?></small>
                                            <small class="d-block text-body-secondary"><?= $lot['planned_length_m'] !== null ? esc($lot['planned_length_m']) . ' m' : '' ?><?= $lot['planned_weight_kg'] !== null ? ' · ' . esc($lot['planned_weight_kg']) . ' kg' : '' ?></small>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                </section>
            </div>

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary" <?= $lots === [] || $formulations === [] ? 'disabled' : '' ?>>Simpan Process Batch</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6 class="mb-0">Daftar Process Batch</h6></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Batch Code</th><th>Tanggal</th><th>Proses</th><th>Lot</th><th>Status</th></tr></thead>
            <tbody>
                <?php if ($batches === []): ?>
                    <tr><td colspan="5" class="text-center text-body-secondary py-4">Belum ada Process Batch.</td></tr>
                <?php else: ?>
                    <?php foreach ($batches as $batch): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($batch['batch_code']) ?></td>
                            <td><?= esc($batch['batch_date']) ?></td>
                            <td><?= number_format((int) $batch['process_count']) ?></td>
                            <td><?= number_format((int) $batch['lot_count']) ?></td>
                            <td><span class="badge bg-secondary-subtle text-secondary"><?= esc(ucfirst($batch['status'])) ?></span></td>
                        </tr>
                    <?php endforeach ?>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</div>

<template id="process-template">
    <section class="border rounded-3 p-3 mb-3 process-card">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="mb-0 process-heading"></h6>
            <button type="button" class="btn btn-link text-danger btn-sm remove-process">Hapus proses</button>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label">Process Code *</label>
                <input class="form-control process-code" required placeholder="COAT-01">
            </div>
            <div class="col-md-8">
                <label class="form-label">Formulation Version *</label>
                <select class="form-select formulation-select" required>
                    <option value="">Pilih versi formulasi...</option>
                    <?php foreach ($formulations as $formula): ?>
                        <option value="<?= (int) $formula['id'] ?>"><?= esc($formula['process_name'] . ' | ' . $formula['part_no'] . ' | V' . $formula['version'] . ' | ' . $formula['group_name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>
        <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="form-label mb-0">Fabric Lots *</label>
            <small class="text-body-secondary">Boleh lintas Production Order</small>
        </div>
        <div class="row g-2 lot-options">
            <?php foreach ($lots as $lot): ?>
                <div class="col-12 col-xl-6">
                    <label class="d-flex align-items-start gap-2 border rounded-2 p-2 h-100">
                        <input class="form-check-input mt-1 lot-checkbox" type="checkbox" value="<?= (int) $lot['id'] ?>">
                        <span class="min-w-0">
                            <strong class="d-block"><?= esc($lot['lot_code']) ?> <span class="text-body-secondary fw-normal">· <?= esc($lot['fabric_code']) ?></span></strong>
                            <small class="d-block text-body-secondary"><?= esc($lot['order_no']) ?><?= $lot['customer_name'] ? ' · ' . esc($lot['customer_name']) : '' ?></small>
                            <small class="d-block text-body-secondary"><?= $lot['planned_length_m'] !== null ? esc($lot['planned_length_m']) . ' m' : '' ?><?= $lot['planned_weight_kg'] !== null ? ' · ' . esc($lot['planned_weight_kg']) . ' kg' : '' ?></small>
                        </span>
                    </label>
                </div>
            <?php endforeach ?>
        </div>
    </section>
</template>

<script>
(() => {
    const list = document.getElementById('process-list');
    const template = document.getElementById('process-template');
    let nextIndex = 1;

    function configureCard(card, index) {
        card.dataset.index = index;
        card.querySelector('.process-heading').textContent = 'Proses #' + (index + 1);
        card.querySelector('.process-code').name = 'processes[' + index + '][process_code]';
        card.querySelector('.formulation-select').name = 'processes[' + index + '][formulation_detail_id]';
        card.querySelectorAll('.lot-checkbox').forEach(input => {
            input.name = 'processes[' + index + '][lot_ids][]';
        });
    }

    document.getElementById('add-process').addEventListener('click', () => {
        const card = template.content.firstElementChild.cloneNode(true);
        configureCard(card, nextIndex++);
        list.appendChild(card);
    });

    list.addEventListener('click', event => {
        if (!event.target.closest('.remove-process')) return;
        if (list.querySelectorAll('.process-card').length <= 1) return;
        event.target.closest('.process-card').remove();
    });

    const first = list.querySelector('.process-card');
    first.querySelector('.process-heading')?.remove();
    first.querySelector('.remove-process')?.remove();
})();
</script>
</div>
<?= $this->endSection() ?>
