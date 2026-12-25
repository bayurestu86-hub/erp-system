<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-warehouse-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-3">
        <div>
            <h5 class="erp-page-title mb-1">Pemakaian Aktual Kimia</h5>
            <p class="erp-page-subtitle mb-0">Catat jumlah chemical yang benar-benar digunakan dari setiap transaksi issue. Issue bukan berarti chemical sudah habis dikonsumsi.</p>
        </div>
        <a href="<?= site_url('warehouse/process-chemical-allocations') ?>" class="btn btn-falcon-default btn-sm align-self-start">Kembali ke Allocation / Issue</a>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif ?>

<?php if ($period === null): ?>
    <div class="alert alert-warning">Pilih periode akuntansi sebelum mencatat pemakaian aktual.</div>
<?php elseif ($period['status'] !== 'open'): ?>
    <div class="alert alert-warning">Periode <?= esc($period['name']) ?> tertutup. Data hanya dapat dilihat.</div>
<?php else: ?>
    <div class="alert alert-info py-2">Periode aktif: <strong><?= esc($period['name']) ?></strong></div>
<?php endif ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr><th>Batch / Process</th><th>Chemical</th><th>Gudang</th><th class="text-end">Issue</th><th class="text-end">Consumed</th><th class="text-end">Returned</th><th class="text-end">Approved Loss</th><th class="text-end">Pending Loss</th><th class="text-end">Available to Consume</th><th>Catat Pemakaian</th></tr>
            </thead>
            <tbody>
                <?php if ($issues === []): ?>
                    <tr><td colspan="10" class="text-center text-body-secondary py-4">Belum ada transaksi issue pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($issues as $issue): ?>
                        <tr>
                            <td><strong><?= esc($issue['batch_code']) ?></strong><small class="d-block text-body-secondary"><?= esc($issue['process_code']) ?></small></td>
                            <td><?= esc($issue['part_no'] . ' · ' . $issue['trade_name']) ?></td>
                            <td><?= esc($issue['warehouse_code'] . ' · ' . $issue['warehouse_name']) ?></td>
                            <td class="text-end"><?= number_format((float) $issue['issued_quantity'], 3) ?> <?= esc($issue['unit']) ?></td>
                            <td class="text-end"><?= number_format((float) $issue['consumed_quantity'], 3) ?> <?= esc($issue['unit']) ?></td>
                            <td class="text-end"><?= number_format((float) $issue['returned_quantity'], 3) ?> <?= esc($issue['unit']) ?></td>
                            <td class="text-end"><?= number_format((float) $issue['approved_loss'], 3) ?> <?= esc($issue['unit']) ?></td>
                            <td class="text-end"><?= number_format((float) $issue['pending_loss'], 3) ?> <?= esc($issue['unit']) ?></td>
                            <td class="text-end fw-semibold"><?= number_format((float) $issue['remaining_quantity'], 3) ?> <?= esc($issue['unit']) ?></td>
                            <td>
                                <?php if ($period !== null && $period['status'] === 'open' && (float) $issue['remaining_quantity'] > 0): ?>
                                    <form method="post" action="<?= site_url('warehouse/process-chemical-consumption/store') ?>" class="d-flex gap-1 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="issue_id" value="<?= (int) $issue['issue_id'] ?>">
                                        <input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator maxlength="24" inputmode="decimal" class="form-control form-control-sm" style="max-width:110px" type="text" name="quantity" data-min-value="0.001" data-max-value="<?= esc($issue['remaining_quantity']) ?>" placeholder="Qty" required>
                                        <input class="form-control form-control-sm" style="max-width:150px" type="text" name="note" maxlength="500" placeholder="Catatan (opsional)">
                                        <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-body-secondary">Selesai / Read only</span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
</div>
<?= $this->endSection() ?>
