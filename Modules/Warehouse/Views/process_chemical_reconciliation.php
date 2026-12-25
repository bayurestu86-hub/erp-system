<?= $this->extend($pageLayout) ?>
<?= $this->section('content') ?>
<div class="erp-warehouse-page">
<div class="card mb-3 erp-page-header"><div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-3">
<div><h5 class="erp-page-title mb-1">Retur & Pengendalian Loss Kimia</h5><p class="erp-page-subtitle mb-0">Catat chemical yang dikembalikan secara fisik dan ajukan loss untuk persetujuan. Sisa issue bukan otomatis loss.</p></div>
<a href="<?= site_url('warehouse/process-chemical-consumption') ?>" class="btn btn-falcon-default btn-sm align-self-start">Pemakaian Aktual</a>
</div></div>
<?php if(session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif ?>
<?php if(session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif ?>
<?php if($period===null): ?><div class="alert alert-warning">Pilih periode akuntansi.</div>
<?php elseif($period['status']!=='open'): ?><div class="alert alert-warning">Periode tertutup. Data hanya dapat dilihat.</div>
<?php else: ?><div class="alert alert-info py-2">Periode aktif: <strong><?= esc($period['name']) ?></strong>. Return hanya dapat diposting ke periode asal issue.</div><?php endif ?>
<div class="card mb-3"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Batch / Process</th><th>Chemical</th><th>Gudang Asal</th><th class="text-end">Issued</th><th class="text-end">Consumed</th><th class="text-end">Returned</th><th class="text-end">Approved Loss</th><th class="text-end">Pending</th><th>Return / Loss Request</th></tr></thead><tbody>
<?php if($rows===[]): ?><tr><td colspan="9" class="text-center text-body-secondary py-4">Belum ada issue pada periode ini.</td></tr><?php endif ?>
<?php foreach($rows as $row): ?><tr>
<td><strong><?= esc($row['batch_code']) ?></strong><small class="d-block text-body-secondary"><?= esc($row['process_code']) ?> · Issue #<?= (int)$row['issue_id'] ?></small></td>
<td><?= esc($row['part_no'].' · '.$row['trade_name']) ?></td><td><?= esc($row['warehouse_code'].' · '.$row['warehouse_name']) ?></td>
<td class="text-end"><?= number_format((float)$row['issued_quantity'],3) ?> <?= esc($row['unit']) ?></td>
<td class="text-end"><?= number_format((float)$row['consumed_quantity'],3) ?></td><td class="text-end"><?= number_format((float)$row['returned_quantity'],3) ?></td><td class="text-end"><?= number_format((float)$row['approved_loss'],3) ?></td>
<td class="text-end fw-bold"><?= number_format((float)$row['pending_quantity'],3) ?> <?= esc($row['unit']) ?><?php if ((float)$row['pending_loss'] > 0): ?><small class="d-block text-warning">Loss menunggu: <?= number_format((float)$row['pending_loss'],3) ?></small><?php endif ?></td>
<td style="min-width:260px">
<?php if($period!==null && $period['status']==='open' && (float)$row['pending_quantity']>0): ?>
<form method="post" action="<?= site_url('warehouse/process-chemical-reconciliation/return') ?>" class="d-flex gap-1 mb-2"><?= csrf_field() ?><input type="hidden" name="issue_id" value="<?= (int)$row['issue_id'] ?>"><input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator maxlength="24" inputmode="decimal" class="form-control form-control-sm" style="max-width:100px" type="text" name="quantity" data-min-value="0.001" data-max-value="<?= esc($row['pending_quantity']) ?>" placeholder="Qty" required><input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Catatan return"><button class="btn btn-sm btn-outline-primary">Return</button></form>
<form method="post" action="<?= site_url('warehouse/process-chemical-reconciliation/loss-request') ?>" class="d-flex flex-column gap-1"><?= csrf_field() ?><input type="hidden" name="issue_id" value="<?= (int)$row['issue_id'] ?>"><div class="d-flex gap-1"><input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator maxlength="24" inputmode="decimal" class="form-control form-control-sm" style="max-width:100px" type="text" name="quantity" data-min-value="0.001" data-max-value="<?= esc($row['pending_quantity']) ?>" placeholder="Qty loss" required><input class="form-control form-control-sm" name="reason" maxlength="500" placeholder="Alasan wajib" required></div><button class="btn btn-sm btn-outline-warning align-self-start">Ajukan Loss</button></form>
<?php else: ?><span class="text-body-secondary">Read only / tidak ada sisa</span><?php endif ?>
</td></tr><?php endforeach ?>
</tbody></table></div></div>
<div class="card"><div class="card-header"><h6 class="mb-0">Loss Menunggu Persetujuan</h6></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Issue</th><th>Batch / Process</th><th>Chemical</th><th>Qty</th><th>Alasan</th><th>Keputusan</th></tr></thead><tbody>
<?php if($pendingLosses===[]): ?><tr><td colspan="6" class="text-center text-body-secondary py-3">Tidak ada loss request yang menunggu.</td></tr><?php endif ?>
<?php foreach($pendingLosses as $loss): ?><tr><td>#<?= (int)$loss['issue_id'] ?></td><td><?= esc($loss['batch_code'].' / '.$loss['process_code']) ?></td><td><?= esc($loss['trade_name']) ?></td><td><?= number_format((float)$loss['requested_quantity'],3) ?> <?= esc($loss['unit']) ?></td><td><?= esc($loss['reason']) ?></td><td>
<?php if($period!==null && $period['status']==='open'): ?><form method="post" action="<?= site_url('warehouse/process-chemical-reconciliation/loss-decision') ?>" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int)$loss['id'] ?>"><button name="decision" value="approved" class="btn btn-sm btn-success">Approve</button><button name="decision" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button></form><?php else: ?>Read only<?php endif ?>
</td></tr><?php endforeach ?>
</tbody></table></div></div>
</div>
<?= $this->endSection() ?>
