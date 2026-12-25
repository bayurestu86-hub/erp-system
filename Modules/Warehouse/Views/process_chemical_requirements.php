<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-warehouse-page">

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif ?>

<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-3">
        <div>
            <h5 class="erp-page-title mb-1">Theoretical Chemical Requirement</h5>
            <p class="erp-page-subtitle mb-0">Preview read-only berdasarkan versi formulasi yang terikat pada Process ID.</p>
        </div>
        <div class="d-flex gap-2 align-self-start">
            <a href="<?= site_url('warehouse/process-chemical-allocations') ?>" class="btn btn-falcon-default btn-sm">Chemical Allocation</a>
            <a href="<?= site_url('production/process-batches') ?>" class="btn btn-falcon-default btn-sm">Process Batch</a>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-3">
            <div>
                <h6 class="mb-1"><?= esc($process['batch_code']) ?> / <?= esc($process['process_code']) ?></h6>
                <div class="text-body-secondary small">
                    <?= esc($process['process_type']) ?> · <?= esc($process['part_no']) ?> V<?= esc($process['version']) ?>
                    · <?= esc($process['group_name']) ?> · Formulasi <?= esc(ucfirst($process['formulation_status'])) ?>
                </div>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Basis perhitungan">
                <a class="btn <?= $basisMode === 'planned' ? 'btn-primary' : 'btn-falcon-default' ?>" href="<?= site_url('warehouse/process-chemical-requirements/' . (int) $process['process_id']) ?>?basis=planned">Planned Basis</a>
                <a class="btn <?= $basisMode === 'actual' ? 'btn-primary' : 'btn-falcon-default' ?>" href="<?= site_url('warehouse/process-chemical-requirements/' . (int) $process['process_id']) ?>?basis=actual">Actual Basis</a>
            </div>
            <form method="post" action="<?= site_url('warehouse/process-chemical-requirements/' . (int) $process['process_id'] . '/snapshot') ?>" class="mt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="basis_mode" value="<?= esc($basisMode) ?>">
                <button type="submit" class="btn btn-outline-primary btn-sm">Simpan Immutable Snapshot</button>
                <small class="text-body-secondary ms-2">Merekam kondisi formulasi dan basis saat ini; tidak mengubah stok.</small>
            </form>
        </div>
    </div>
</div>

<div class="alert alert-warning py-2">
    Halaman ini hanya preview. Nilai berstatus <strong>Needs review / Needs input</strong> tidak boleh dipakai sebagai angka alokasi atau issue. Tidak ada perubahan stok.
</div>

<div class="card mb-3">
    <div class="card-header"><h6 class="mb-0">Fabric Lot Basis · <?= esc(ucfirst($basisMode)) ?></h6></div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead><tr><th>Lot</th><th>Fabric</th><th class="text-end">Length (m)</th><th class="text-end">Weight (kg)</th></tr></thead>
            <tbody>
            <?php if ($lotBasis === []): ?>
                <tr><td colspan="4" class="text-center text-body-secondary py-3">Belum ada Fabric Lot pada proses ini.</td></tr>
            <?php else: foreach ($lotBasis as $lot): ?>
                <tr>
                    <td><?= esc($lot['lot_code']) ?></td>
                    <td><?= esc($lot['fabric_code']) ?></td>
                    <td class="text-end"><?= $lot['length_m'] !== null ? number_format($lot['length_m'], 3, ',', '.') : 'Belum tersedia' ?></td>
                    <td class="text-end"><?= $lot['weight_kg'] !== null ? number_format($lot['weight_kg'], 3, ',', '.') : 'Belum tersedia' ?></td>
                </tr>
            <?php endforeach; endif ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6 class="mb-0">Formulation Chemical Lines</h6></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Chemical</th><th class="text-end">Dosage</th><th>Method</th><th class="text-end">Theoretical Requirement</th><th>Status / Validation</th></tr></thead>
            <tbody>
            <?php if ($requirements === []): ?>
                <tr><td colspan="5" class="text-center text-body-secondary py-4">Detail chemical tidak ditemukan pada versi formulasi ini.</td></tr>
            <?php else: foreach ($requirements as $line): ?>
                <tr>
                    <td><strong><?= esc($line['part_no']) ?></strong><br><small class="text-body-secondary"><?= esc($line['trade_name']) ?></small></td>
                    <td class="text-end"><?= esc((string) $line['dosage']) ?> <?= esc($line['dosage_unit']) ?></td>
                    <td><small><?= esc($line['method']) ?></small></td>
                    <td class="text-end fw-semibold">
                        <?= $line['quantity'] !== null ? number_format((float) $line['quantity'], 4, ',', '.') . ' ' . esc((string) $line['result_unit']) : '—' ?>
                    </td>
                    <td>
                        <span class="badge <?= $line['status'] === 'calculated_unverified' ? 'bg-info-subtle text-info' : 'bg-warning-subtle text-warning' ?>"><?= esc(strtoupper(str_replace('_', ' ', $line['status']))) ?></span>
                        <div class="small text-body-secondary mt-1"><?= esc($line['note']) ?></div>
                    </td>
                </tr>
            <?php endforeach; endif ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header"><h6 class="mb-0">Requirement Snapshot History · 10 Terakhir</h6></div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead><tr><th>Run Code</th><th>Basis</th><th>Status</th><th class="text-end">Lines</th><th class="text-end">Calculated</th><th class="text-end">Blocked</th><th>Created</th><th></th></tr></thead>
            <tbody>
            <?php if ($history === []): ?>
                <tr><td colspan="8" class="text-center text-body-secondary py-3">Belum ada snapshot tersimpan.</td></tr>
            <?php else: foreach ($history as $run): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($run['run_code']) ?></td>
                    <td><?= esc(ucfirst($run['basis_mode'])) ?></td>
                    <td><span class="badge bg-secondary-subtle text-secondary"><?= esc(strtoupper(str_replace('_', ' ', $run['calculation_status']))) ?></span></td>
                    <td class="text-end"><?= (int) $run['line_count'] ?></td>
                    <td class="text-end"><?= (int) $run['calculated_line_count'] ?></td>
                    <td class="text-end"><?= (int) $run['blocked_line_count'] ?></td>
                    <td><?= esc($run['created_at']) ?></td>
                    <td class="text-end"><a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/process-chemical-requirements/' . (int) $process['process_id'] . '/runs/' . (int) $run['id']) ?>">Detail</a></td>
                </tr>
            <?php endforeach; endif ?>
            </tbody>
        </table>
    </div>
</div>
</div>
<?= $this->endSection() ?>
