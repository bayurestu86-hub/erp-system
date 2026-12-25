<?= $this->extend($pageLayout) ?>
<?= $this->section('content') ?>
<div class="erp-warehouse-page">
<div class="card mb-3 erp-page-header"><div class="card-body d-flex flex-column flex-lg-row justify-content-between gap-3">
<div><h5 class="erp-page-title mb-1">Neraca Massa Kimia per Proses</h5><p class="erp-page-subtitle mb-0">Rekonsiliasi kebutuhan formulasi, alokasi, issue, pemakaian aktual, return, loss, dan sisa yang belum dijelaskan.</p></div>
<div class="d-flex gap-2 flex-wrap"><a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/process-chemical-allocations') ?>">Allocation & Issue</a><a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/process-chemical-reconciliation') ?>">Return & Loss</a></div>
</div></div>
<?php if(session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif ?>
<div class="card mb-3"><div class="card-body d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
<div><label class="form-label" for="massBalancePeriod">Periode Akuntansi</label><form method="get"><select class="form-select" id="massBalancePeriod" name="period_id" onchange="this.form.submit()">
<?php foreach(($periodContext['periods'] ?? []) as $option): ?><option value="<?= (int)$option['id'] ?>" <?= $period!==null && (int)$period['id']===(int)$option['id']?'selected':'' ?>><?= esc($option['name']) ?> · <?= esc(ucfirst($option['status'])) ?></option><?php endforeach ?>
</select></form></div>
<?php if($period!==null): ?><div class="text-body-secondary small">Periode: <strong><?= esc($period['name']) ?></strong> (<?= esc($period['start_date']) ?> – <?= esc($period['end_date']) ?>)</div><?php endif ?>
</div></div>
<?php if($period===null): ?><div class="alert alert-warning">Pilih satu periode akuntansi. Dashboard tidak menjumlahkan transaksi dari periode berbeda.</div>
<?php else: ?>
<div class="row g-3 mb-3">
<?php foreach([['Process', $counts['processes']],['Chemical Lines',$counts['chemical_lines']],['Belum Rekonsiliasi',$counts['unreconciled_lines']],['Loss Menunggu',$counts['pending_loss_lines']],['Over Reconciled',$counts['over_reconciled_lines']],['Invalid Loss Reserve',$counts['invalid_pending_lines']]] as $stat): ?>
<div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-body-secondary small"><?= esc($stat[0]) ?></div><div class="fs-4 fw-semibold"><?= number_format((int)$stat[1]) ?></div></div></div></div>
<?php endforeach ?>
</div>
<div class="alert alert-info py-2 small">Angka kuantitas hanya dibandingkan dalam satuan yang sama. Requirement snapshot adalah referensi teoritis; status <strong>calculated_unverified</strong> belum menjadi otorisasi issue. Pending loss dicadangkan dan tidak mengurangi unreconciled sampai disetujui.</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr>
<th>Batch / Process</th><th>Production Order / Fabric Lot</th><th>Formulasi</th><th>Chemical</th><th class="text-end">Requirement</th><th class="text-end">Alokasi Sisa</th><th class="text-end">Issued</th><th class="text-end">Consumed</th><th class="text-end">Returned</th><th class="text-end">Approved Loss</th><th class="text-end">Unreconciled</th><th>Status</th>
</tr></thead><tbody>
<?php if($rows===[]): ?><tr><td colspan="12" class="text-center text-body-secondary py-5">Belum ada data mass balance pada periode ini.</td></tr><?php endif ?>
<?php foreach($rows as $row): ?>
<tr>
<td><strong><?= esc($row['batch_code']) ?></strong><small class="d-block text-body-secondary"><?= esc($row['process_code']) ?> · <?= esc($row['process_type']) ?></small></td>
<td><small>PO: <?= esc($row['production_orders'] ?: '—') ?><br>Lot: <?= esc($row['fabric_lots'] ?: '—') ?></small></td>
<td><?= esc($row['requirement_formulation'] ?? $row['formulation']) ?><?php if(isset($row['requirement_formulation']) && $row['requirement_formulation'] !== $row['formulation']): ?><small class="d-block text-warning">Process master: <?= esc($row['formulation']) ?></small><?php endif ?></td>
<td><strong><?= esc($row['part_no']) ?></strong><small class="d-block text-body-secondary"><?= esc($row['trade_name']) ?></small></td>
<td class="text-end"><?php if($row['requirement_quantity']!==null): ?><strong><?= number_format((float)$row['requirement_quantity'],3) ?></strong><small class="d-block text-body-secondary"><?= esc($row['unit']) ?> · <?= esc($row['requirement_basis'] ?? '') ?></small><?php else: ?><span class="text-body-secondary">Belum dihitung</span><small class="d-block text-warning"><?= esc($row['requirement_status']) ?></small><?php endif ?></td>
<td class="text-end"><?= number_format((float)$row['allocation_remaining'],3) ?> <?= esc($row['unit']) ?></td>
<td class="text-end"><?= number_format((float)$row['issued_quantity'],3) ?> <?= esc($row['unit']) ?></td>
<td class="text-end"><?= number_format((float)$row['consumed_quantity'],3) ?></td>
<td class="text-end"><?= number_format((float)$row['returned_quantity'],3) ?></td>
<td class="text-end"><?= number_format((float)$row['approved_loss'],3) ?></td>
<td class="text-end fw-semibold"><?= number_format((float)$row['unreconciled_quantity'],3) ?> <?= esc($row['unit']) ?><?php if($row['pending_loss']>0): ?><small class="d-block text-warning">Loss pending <?= number_format((float)$row['pending_loss'],3) ?> · Available <?= number_format((float)$row['unreserved_unreconciled'],3) ?></small><?php endif ?></td>
<td><?php if($row['balance_status']==='over_reconciled'): ?><span class="badge bg-danger">Over-reconciled</span><?php elseif($row['balance_status']==='invalid_pending_reservation'): ?><span class="badge bg-danger">Invalid Loss Reserve</span><?php elseif($row['issue_count']===0): ?><span class="badge bg-secondary">Not Issued</span><?php elseif($row['unreconciled_quantity']>0.0005): ?><span class="badge bg-warning text-dark">Pending</span><?php else: ?><span class="badge bg-success">Balanced</span><?php endif ?>
<?php if($row['requirement_variance']!==null): ?><small class="d-block text-body-secondary mt-1">Δ konsumsi/req: <?= number_format((float)$row['requirement_variance'],3) ?></small><?php endif ?>
<small class="d-block text-body-secondary"><?= esc($row['requirement_run'] ?? 'No snapshot') ?></small></td>
</tr>
<?php endforeach ?>
</tbody></table></div></div>
<?php endif ?>
</div>
<?= $this->endSection() ?>
