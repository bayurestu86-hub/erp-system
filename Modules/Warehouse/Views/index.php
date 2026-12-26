<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">

<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title"><span class="fas fa-warehouse me-2 text-primary" aria-hidden="true"></span>Gudang</h5>
            <p class="erp-page-subtitle">Ringkasan stok bahan kimia dan formulasi.
                <?php if (! empty($isAdmin)): ?>
                    <?php if ($period !== null): ?>
                        Periode: <span class="fw-semi-bold"><?= esc($period['name']) ?></span>.
                    <?php else: ?>
                        Menampilkan semua periode; pilih satu periode di menu atas untuk mempersempit.
                    <?php endif; ?>
                <?php endif; ?>
            </p>
        </div>
        <?php if (! empty($isAdmin)): ?>
            <div class="d-flex flex-wrap gap-2 erp-page-actions">
                <a class="btn btn-falcon-primary btn-sm" href="<?= site_url('warehouse/chemical-stocks') ?>"><span class="fas fa-boxes me-1" aria-hidden="true"></span>Stok Kimia</a>
                <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/formulation-stocks') ?>">Stok Formulasi</a>
                <div class="dropdown">
                    <button class="btn btn-falcon-default btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Master</button>
                    <div class="dropdown-menu dropdown-menu-end py-2">
                        <a class="dropdown-item" href="<?= site_url('warehouse/chemical-warehouses') ?>">Master Gudang</a>
                        <a class="dropdown-item" href="<?= site_url('warehouse/chemicals') ?>">Master Kimia</a>
                        <a class="dropdown-item" href="<?= site_url('warehouse/dyeing-formulations') ?>">Formulasi Dyeing</a>
                        <a class="dropdown-item" href="<?= site_url('warehouse/finishing-formulations') ?>">Formulasi Finishing</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($isAdmin)): ?>
    <div class="alert alert-info" role="alert">Modul Gudang hanya tersedia untuk Administrator.</div>
<?php else: ?>
    <?php
    $fmtQty = static function ($value): string {
        $text = number_format((float) $value, 3, ',', '.');

        return rtrim(rtrim($text, '0'), ',');
    };
    $kpis = [
        [
            'icon' => 'fa-warehouse',
            'tone' => 'primary',
            'label' => 'Gudang aktif',
            'value' => number_format($warehouseTotals['active'], 0, ',', '.'),
            'note'  => 'dari ' . number_format($warehouseTotals['total'], 0, ',', '.') . ' gudang',
        ],
        [
            'icon' => 'fa-flask',
            'tone' => 'info',
            'label' => 'Master kimia',
            'value' => number_format($chemicalCount, 0, ',', '.'),
            'note'  => 'jenis bahan kimia terdaftar',
        ],
        [
            'icon' => 'fa-exchange-alt',
            'tone' => 'success',
            'label' => $period !== null ? 'Transaksi periode ini' : 'Transaksi (semua periode)',
            'value' => number_format($movementTotals['incoming'] + $movementTotals['outgoing'], 0, ',', '.'),
            'note'  => number_format($movementTotals['incoming'], 0, ',', '.') . ' masuk · ' . number_format($movementTotals['outgoing'], 0, ',', '.') . ' keluar',
        ],
    ];
    ?>
    <div class="row g-3 mb-3">
        <?php foreach ($kpis as $kpi): ?>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="erp-kpi-icon is-<?= esc($kpi['tone'], 'attr') ?>"><span class="fas <?= esc($kpi['icon'], 'attr') ?>" aria-hidden="true"></span></span>
                        <div>
                            <div class="fs-11 text-body-secondary"><?= esc($kpi['label']) ?></div>
                            <div class="erp-kpi-value"><?= esc($kpi['value']) ?></div>
                            <div class="fs-11 text-body-secondary"><?= esc($kpi['note']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Aktivitas per gudang</h6>
                    <a class="fs-11" href="<?= site_url('warehouse/chemical-warehouses') ?>">Master Gudang</a>
                </div>
                <div class="card-body pt-0">
                    <?php if ($warehouseRows === []): ?>
                        <div class="erp-empty-state">
                            <span class="fas fa-inbox" aria-hidden="true"></span>
                            <div>Belum ada gudang.</div>
                            <a class="btn btn-falcon-primary btn-sm mt-2" href="<?= site_url('warehouse/chemical-warehouses') ?>">Tambah Gudang</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive scrollbar">
                            <table class="table table-sm fs-10 mb-0">
                                <thead class="bg-body-tertiary">
                                    <tr>
                                        <th>Gudang</th>
                                        <th class="text-end">Transaksi</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($warehouseRows as $row): ?>
                                        <tr>
                                            <td class="align-middle">
                                                <span class="badge badge-subtle-primary"><?= esc($row['code']) ?></span> — <?= esc($row['name']) ?>
                                                <?php if ($row['status'] !== 'active'): ?><span class="badge badge-subtle-secondary ms-1">Nonaktif</span><?php endif; ?>
                                            </td>
                                            <td class="align-middle text-end erp-num"><?= number_format((int) $row['movement_count'], 0, ',', '.') ?></td>
                                            <td class="align-middle text-end">
                                                <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/chemical-warehouses/' . (int) $row['id'] . '/stock') ?>" aria-label="Buka stok <?= esc($row['name'], 'attr') ?>" title="Buka stok">
                                                    <span class="fas fa-boxes" aria-hidden="true"></span>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Transaksi terakhir</h6>
                    <span class="fs-11 text-body-secondary">Tanpa saldo awal</span>
                </div>
                <div class="card-body pt-0">
                    <?php if ($recentMovements === []): ?>
                        <div class="erp-empty-state">
                            <span class="fas fa-inbox" aria-hidden="true"></span>
                            <div>Belum ada transaksi<?= $period !== null ? ' pada periode ini' : '' ?>.</div>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive scrollbar">
                            <table class="table table-sm fs-10 mb-0 text-nowrap">
                                <thead class="bg-body-tertiary">
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Gudang</th>
                                        <th>Bahan kimia</th>
                                        <th>Jenis</th>
                                        <th class="text-end">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentMovements as $row):
                                        $label = $movementLabels[$row['movement_type']] ?? ['secondary', $row['movement_type']]; ?>
                                        <tr>
                                            <td><?= esc(date('d/m/Y H:i', strtotime((string) $row['created_at']))) ?></td>
                                            <td><a href="<?= site_url('warehouse/chemical-warehouses/' . (int) $row['warehouse_id'] . '/stock') ?>"><span class="badge badge-subtle-primary"><?= esc($row['warehouse_code']) ?></span></a></td>
                                            <td><?= esc($row['trade_name']) ?></td>
                                            <td><span class="badge badge-subtle-<?= esc($label[0], 'attr') ?>"><?= esc($label[1]) ?></span></td>
                                            <td class="text-end erp-num"><?= esc($fmtQty($row['quantity'])) ?> <?= esc($row['unit']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

</div>
<?= $this->endSection() ?>