<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-warehouse-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-3">
        <div>
            <h5 class="erp-page-title mb-1">Immutable Requirement Snapshot</h5>
            <p class="erp-page-subtitle mb-0"><?= esc($run['run_code']) ?> · <?= esc($run['batch_code']) ?> / <?= esc($run['process_code']) ?></p>
            <small class="text-body-secondary"><?= esc($run['part_no']) ?> V<?= esc($run['version']) ?> · <?= esc($run['group_name']) ?> · <?= esc($run['created_at']) ?></small>
        </div>
        <a href="<?= site_url('warehouse/process-chemical-requirements/' . (int) $run['production_batch_process_id']) ?>?basis=<?= esc($run['basis_mode']) ?>" class="btn btn-falcon-default btn-sm align-self-start">Kembali ke Requirement Preview</a>
    </div>
</div>

<div class="alert alert-info py-2">
    Snapshot ini adalah rekaman historis. Nilainya tidak berubah ketika formulasi atau data Fabric Lot saat ini diperbarui. Snapshot tidak melakukan transaksi stok.
</div>

<div class="card mb-3">
    <div class="card-header"><h6 class="mb-0">Run Summary</h6></div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-6 col-lg-3"><small class="text-body-secondary d-block">Basis</small><strong><?= esc(ucfirst($run['basis_mode'])) ?></strong></div>
            <div class="col-6 col-lg-3"><small class="text-body-secondary d-block">Status</small><strong><?= esc(strtoupper(str_replace('_', ' ', $run['calculation_status']))) ?></strong></div>
            <div class="col-6 col-lg-3"><small class="text-body-secondary d-block">Calculated Lines</small><strong><?= (int) $run['calculated_line_count'] ?></strong></div>
            <div class="col-6 col-lg-3"><small class="text-body-secondary d-block">Blocked Lines</small><strong><?= (int) $run['blocked_line_count'] ?></strong></div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h6 class="mb-0">Fabric Lot Basis Snapshot</h6></div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Lot</th><th>Fabric</th><th class="text-end">Length (m)</th><th class="text-end">Weight (kg)</th></tr></thead>
            <tbody>
            <?php foreach (($basis['lots'] ?? []) as $lot): ?>
                <tr>
                    <td><?= esc($lot['lot_code'] ?? '-') ?></td>
                    <td><?= esc($lot['fabric_code'] ?? '-') ?></td>
                    <td class="text-end"><?= $lot['length_m'] !== null ? number_format((float) $lot['length_m'], 3, ',', '.') : '—' ?></td>
                    <td class="text-end"><?= $lot['weight_kg'] !== null ? number_format((float) $lot['weight_kg'], 3, ',', '.') : '—' ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6 class="mb-0">Chemical Requirement Lines</h6></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Chemical</th><th class="text-end">Dosage</th><th>Method</th><th class="text-end">Result</th><th>Status / Note</th></tr></thead>
            <tbody>
            <?php foreach ($lines as $line): ?>
                <tr>
                    <td>
                        <strong><?= esc($line['snapshot']['chemical_part_no'] ?? '-') ?></strong><br>
                        <small class="text-body-secondary"><?= esc($line['snapshot']['chemical_name'] ?? 'Chemical') ?></small>
                    </td>
                    <td class="text-end"><?= esc((string) $line['dosage']) ?> <?= esc($line['dosage_unit']) ?></td>
                    <td><?= esc($line['calculation_method']) ?></td>
                    <td class="text-end fw-semibold"><?= $line['result_quantity'] !== null ? number_format((float) $line['result_quantity'], 4, ',', '.') . ' ' . esc((string) $line['result_unit']) : '—' ?></td>
                    <td>
                        <span class="badge bg-secondary-subtle text-secondary"><?= esc(strtoupper(str_replace('_', ' ', $line['line_status']))) ?></span>
                        <div class="small text-body-secondary mt-1"><?= esc((string) $line['validation_note']) ?></div>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if ($lines === []): ?>
                <tr><td colspan="5" class="text-center text-body-secondary py-3">Snapshot tidak memiliki baris formulasi.</td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
</div>
<?= $this->endSection() ?>
