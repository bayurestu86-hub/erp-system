<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<?php
$periodReady     = $periodContext['mode'] === 'period' && $periodContext['selected'] !== null;
$periodOpen      = $periodReady && $periodContext['selected']['status'] === 'open';
$warehouseActive = $warehouse !== null && $warehouse['status'] === 'active';
$canRecord       = $warehouseActive && $periodOpen && $warehouseAssigned;
$canOpening      = $canRecord && $openingEditable && $formulations !== [];
$reopen          = session()->getFlashdata('reopen');
$fmt = static function ($value): string {
    return rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
};
?>

<div class="card mb-3" id="formulationStockPageHeader">
    <div class="card-body">
        <div class="row align-items-center g-3">
            <div class="col-lg">
                <h4 class="mb-1">Stok Formulasi</h4>
                <div class="d-flex flex-wrap align-items-center gap-2 fs-10 text-600">
                    <?php if ($warehouse !== null): ?>
                        <span class="badge badge-subtle-primary"><?= esc($warehouse['code']) ?></span>
                        <span class="fw-semi-bold text-900"><?= esc($warehouse['name']) ?></span>
                        <?php if (trim((string) ($warehouse['location'] ?? '')) !== ''): ?>
                            <span>· <?= esc($warehouse['location']) ?></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span>Saldo formulasi berdasarkan gudang dan versi resep. Satuan stok KG.</span>
                    <?php endif; ?>
                    <?php if ($periodReady): ?>
                        <span>·</span>
                        <span>Periode <span class="fw-semi-bold text-900"><?= esc($periodContext['selected']['name']) ?></span>
                            (<?= esc($periodContext['selected']['start_date']) ?> — <?= esc($periodContext['selected']['end_date']) ?>)</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-auto d-flex flex-wrap align-items-center gap-2">
                <?= view('Modules\\Warehouse\\Views\\partials\\warehouse_switcher', [
                    'warehouses'  => $warehouses,
                    'currentId'   => $warehouse !== null ? (int) $warehouse['id'] : 0,
                    'urlPattern'  => site_url('warehouse/formulation-stocks') . '?warehouse_id=__ID__',
                    'footerUrl'   => site_url('warehouse/finishing-formulations'),
                    'footerLabel' => 'Atur gudang di Master Formulasi',
                ]) ?>
                <?php if ($canOpening): ?>
                    <button class="btn btn-falcon-default btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#formulationOpeningModal">
                        <span class="fas fa-balance-scale me-1" aria-hidden="true"></span>Input Saldo Awal
                    </button>
                <?php endif; ?>
                <?php if ($canRecord): ?>
                    <button class="btn btn-falcon-primary btn-sm" type="button" id="toggleFormulationStockMovementForm">
                        <span class="fas fa-exchange-alt me-1" aria-hidden="true"></span>Catat Stok
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($message = session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="status"><?= esc($message) ?></div>
<?php endif; ?>
<?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc($message) ?></div>
<?php endif; ?>
<?php if ($warehouses === []): ?>
    <div class="alert alert-warning" role="alert">Belum ada gudang untuk formulasi. Buat gudang lebih dulu, lalu tetapkan di <a href="<?= site_url('warehouse/finishing-formulations') ?>">Master Formulasi</a>.</div>
<?php endif; ?>
<?php if ($warehouse !== null && ! $warehouseAssigned): ?>
    <div class="alert alert-warning" role="alert">Gudang ini belum ditetapkan untuk formulasi finishing. Tetapkan di <a href="<?= site_url('warehouse/finishing-formulations') ?>">Master Formulasi</a>.</div>
<?php endif; ?>
<?php if ($warehouse !== null && ! $warehouseActive): ?>
    <div class="alert alert-warning" role="alert">Gudang nonaktif. Saldo dan riwayat dapat dilihat, tetapi transaksi baru tidak dapat dicatat.</div>
<?php endif; ?>
<?php if (! $periodReady): ?>
    <div class="alert alert-warning" role="alert">Pilih satu periode akuntansi dari menu periode di bagian atas untuk melihat saldo dan riwayat.</div>
<?php elseif (! $periodOpen): ?>
    <div class="alert alert-info" role="alert">Periode ini hanya dapat dilihat. Pencatatan saldo awal dan transaksi hanya tersedia pada periode terbuka.</div>
<?php endif; ?>

<?php if ($periodReady): ?>
    <div class="card mb-3">
        <div class="card-body py-3 d-flex flex-wrap align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <label class="form-label fs-10 text-600 mb-0 text-nowrap" for="formulationAsOf">Saldo per tanggal</label>
                <input class="form-control form-control-sm erp-maxw-160" type="date" id="formulationAsOf"
                       min="<?= esc($periodContext['selected']['start_date'], 'attr') ?>"
                       max="<?= esc($periodContext['selected']['end_date'], 'attr') ?>"
                       value="<?= esc((string) ($asOf ?? ''), 'attr') ?>">
                <button class="btn btn-falcon-default btn-sm" type="button" id="formulationAsOfReset">Akhir periode</button>
            </div>
            <p class="fs-10 text-600 mb-0 ms-md-auto" id="formulationAsOfHint">
                <?= $asOf !== null ? 'Saldo akhir dihitung sampai ' . esc($asOf) . ' (saldo awal + masuk − keluar).' : 'Menampilkan saldo akhir periode. Pilih tanggal untuk melihat saldo pada tanggal tertentu.' ?>
            </p>
        </div>
    </div>

    <div class="row row-cols-2 row-cols-xl-5 g-3 mb-3" id="formulationSummaryCards">
        <?php
        $cards = [
            ['key' => 'formulation_count', 'label' => 'Jumlah Formulasi', 'icon' => 'fa-layer-group', 'tone' => 'primary', 'unit' => 'versi'],
            ['key' => 'opening_total', 'label' => 'Saldo Awal', 'icon' => 'fa-box-open', 'tone' => 'info', 'unit' => 'KG'],
            ['key' => 'incoming_total', 'label' => 'Total Masuk', 'icon' => 'fa-arrow-down', 'tone' => 'success', 'unit' => 'KG'],
            ['key' => 'outgoing_total', 'label' => 'Total Keluar', 'icon' => 'fa-arrow-up', 'tone' => 'danger', 'unit' => 'KG'],
            ['key' => 'ending_total', 'label' => 'Saldo Akhir', 'icon' => 'fa-cubes', 'tone' => 'warning', 'unit' => 'KG'],
        ];
        foreach ($cards as $card):
            $raw = (float) $stockSummary[$card['key']];
            $isIn = $card['key'] === 'incoming_total';
            $isOut = $card['key'] === 'outgoing_total';
            $text = $card['key'] === 'formulation_count' ? number_format((int) $raw, 0, ',', '.') : $fmt($raw);
            if (($isIn || $isOut) && $raw !== 0.0) {
                $text = ($isIn ? '+' : '-') . $text;
            }
        ?>
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="icon-item icon-item-lg bg-<?= esc($card['tone'], 'attr') ?>-subtle text-<?= esc($card['tone'], 'attr') ?> flex-shrink-0">
                            <span class="fas <?= esc($card['icon'], 'attr') ?> fs-0" aria-hidden="true"></span>
                        </span>
                        <div class="min-w-0">
                            <p class="fs-11 text-600 text-uppercase mb-1"><?= esc($card['label']) ?></p>
                            <p class="fs-4 fw-bold mb-0 lh-1"><span data-summary="<?= esc($card['key'], 'attr') ?>"><?= esc($text) ?></span>
                                <span class="fs-10 fw-normal text-600"><?= esc($card['unit']) ?></span></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-header bg-body-tertiary pb-0">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tabBalanceBtn" data-bs-toggle="tab" data-bs-target="#tabBalance" type="button" role="tab" aria-controls="tabBalance" aria-selected="true">Saldo Formulasi</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tabMovementBtn" data-bs-toggle="tab" data-bs-target="#tabMovement" type="button" role="tab" aria-controls="tabMovement" aria-selected="false">Riwayat Stok</button>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tabBalance" role="tabpanel" aria-labelledby="tabBalanceBtn">
                    <p class="fs-10 text-600 mb-3">Semua versi formulasi gudang ini tampil otomatis sesuai pengaturan di Master Formulasi. Gunakan <span class="fas fa-flask" aria-hidden="true"></span> untuk melihat resep dan <span class="fas fa-pen" aria-hidden="true"></span> untuk mengubah saldo awal.</p>
                    <div class="row g-2 align-items-end mb-3" id="formulationStockFilters">
                        <div class="col-6 col-md-3 col-xl-2"><label class="form-label fs-11 mb-1" for="fsfPart">Part No</label><input class="form-control form-control-sm" id="fsfPart" type="search" name="part_no" placeholder="Cari part no"></div>
                        <div class="col-6 col-md-2 col-xl-1"><label class="form-label fs-11 mb-1" for="fsfVersion">Versi</label><input class="form-control form-control-sm" id="fsfVersion" type="number" min="1" name="version" placeholder="Semua"></div>
                        <div class="col-6 col-md-3 col-xl-2"><label class="form-label fs-11 mb-1" for="fsfGroup">Group</label><input class="form-control form-control-sm" id="fsfGroup" type="search" name="group_name" placeholder="Nama group"></div>
                        <div class="col-6 col-md-3 col-xl-2"><label class="form-label fs-11 mb-1" for="fsfProcess">Process</label><input class="form-control form-control-sm" id="fsfProcess" type="search" name="process_name" placeholder="Nama process"></div>
                        <div class="col-6 col-md-2 col-xl-1"><label class="form-label fs-11 mb-1" for="fsfStatus">Status</label><select class="form-select form-select-sm" id="fsfStatus" name="status"><option value="">Semua</option><option value="active">Aktif</option><option value="inactive">Tidak aktif</option></select></div>
                        <div class="col-6 col-md-2 col-xl-1"><label class="form-label fs-11 mb-1" for="fsfMin">Saldo ≥ KG</label><input class="form-control form-control-sm text-end" id="fsfMin" type="number" step="0.001" name="min_stock" placeholder="0"></div>
                        <div class="col-6 col-md-2 col-xl-1"><label class="form-label fs-11 mb-1" for="fsfMax">Saldo ≤ KG</label><input class="form-control form-control-sm text-end" id="fsfMax" type="number" step="0.001" name="max_stock" placeholder="∞"></div>
                        <div class="col-12 col-xl-auto"><button class="btn btn-falcon-default btn-sm w-100" type="button" id="formulationStockFilterReset"><span class="fas fa-undo me-1" aria-hidden="true"></span>Reset</button></div>
                    </div>
                    <div class="table-responsive scrollbar">
                        <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="formulationStockBalanceTable">
                            <thead class="bg-200">
                                <tr>
                                    <th>No</th>
                                    <th>Part No</th>
                                    <th>Version</th>
                                    <th>Group Name</th>
                                    <th>Process</th>
                                    <th>Status</th>
                                    <th class="text-end">Saldo Awal</th>
                                    <th class="text-end">Total Masuk</th>
                                    <th class="text-end">Total Keluar</th>
                                    <th class="text-end">Saldo Akhir</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="tabMovement" role="tabpanel" aria-labelledby="tabMovementBtn">
                    <div class="row g-2 align-items-end mb-3" id="formulationMovementFilters">
                        <div class="col-6 col-md-3 col-xl-2"><label class="form-label fs-11 mb-1" for="mfPart">Part No</label><input class="form-control form-control-sm" id="mfPart" type="search" name="part_no" placeholder="Cari part no"></div>
                        <div class="col-6 col-md-3 col-xl-3"><label class="form-label fs-11 mb-1" for="mfType">Jenis</label><select class="form-select form-select-sm" id="mfType" name="movement_type"><option value="">Semua jenis</option><option value="opening">Saldo awal</option><option value="opening_adjust">Koreksi saldo awal</option><option value="production_in">Penerimaan hasil formulasi</option><option value="issue">Pengeluaran / pemakaian</option><option value="adjust_in">Adjustment bertambah</option><option value="adjust_out">Adjustment berkurang</option></select></div>
                        <div class="col-6 col-md-2 col-xl-2"><label class="form-label fs-11 mb-1" for="mfFrom">Dari tanggal</label><input class="form-control form-control-sm" id="mfFrom" type="date" name="date_from"></div>
                        <div class="col-6 col-md-2 col-xl-2"><label class="form-label fs-11 mb-1" for="mfTo">Sampai tanggal</label><input class="form-control form-control-sm" id="mfTo" type="date" name="date_to"></div>
                        <div class="col-12 col-xl-auto"><button class="btn btn-falcon-default btn-sm w-100" type="button" id="formulationMovementFilterReset"><span class="fas fa-undo me-1" aria-hidden="true"></span>Reset</button></div>
                    </div>
                    <div class="table-responsive scrollbar">
                        <table class="table table-sm table-striped align-middle fs-10 mb-0 w-100 text-nowrap" id="formulationStockMovementTable">
                            <thead class="bg-200">
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Part No</th>
                                    <th>Version</th>
                                    <th>Jenis</th>
                                    <th>Referensi</th>
                                    <th class="text-end">Jumlah (KG)</th>
                                    <th>Dicatat Oleh</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canRecord): ?>
<div class="modal fade" id="formulationMovementModal" tabindex="-1" aria-labelledby="formulationMovementLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" action="<?= site_url('warehouse/formulation-stocks/movements/store') ?>" method="POST" id="formulationStockMovementForm">
            <?= csrf_field() ?>
            <input type="hidden" name="warehouse_id" value="<?= (int) $warehouse['id'] ?>">
            <div class="modal-header bg-body-tertiary">
                <div>
                    <h5 class="modal-title" id="formulationMovementLabel">Catat Stok Formulasi</h5>
                    <p class="fs-10 text-600 mb-0">Penerimaan hasil formulasi memotong kimia yang dialokasikan sesuai resep.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-lg-7">
                        <label class="form-label" for="formulationStockDetail">Versi formulasi</label>
                        <select class="form-select" id="formulationStockDetail" name="formulation_detail_id" required <?= $formulations === [] ? 'disabled' : '' ?>>
                            <option value="">Pilih versi formulasi</option>
                            <?php foreach ($formulations as $formulation): ?>
                                <option value="<?= (int) $formulation['id'] ?>" <?= (string) old('formulation_detail_id') === (string) $formulation['id'] ? 'selected' : '' ?>>
                                    <?= esc($formulation['part_no'] . ' · v' . $formulation['version'] . ' — ' . $formulation['group_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-lg-5">
                        <label class="form-label" for="formulationStockMovementType">Jenis transaksi</label>
                        <select class="form-select" id="formulationStockMovementType" name="movement_type" required>
                            <option value="production_in" <?= old('movement_type', 'production_in') === 'production_in' ? 'selected' : '' ?>>Penerimaan hasil formulasi</option>
                            <option value="issue" <?= old('movement_type') === 'issue' ? 'selected' : '' ?>>Pengeluaran / pemakaian produksi</option>
                            <option value="adjust_in" <?= old('movement_type') === 'adjust_in' ? 'selected' : '' ?>>Adjustment bertambah</option>
                            <option value="adjust_out" <?= old('movement_type') === 'adjust_out' ? 'selected' : '' ?>>Adjustment berkurang</option>
                        </select>
                    </div>
                    <div class="col-6 col-lg-4">
                        <label class="form-label" for="formulationStockDate">Tanggal</label>
                        <input class="form-control" id="formulationStockDate" name="transaction_date" type="date" value="<?= esc((string) old('transaction_date', $defaultDate), 'attr') ?>" required>
                    </div>
                    <div class="col-6 col-lg-4">
                        <label class="form-label" for="formulationStockQuantity">Jumlah (KG)</label>
                        <div class="input-group">
                            <input class="form-control" id="formulationStockQuantity" name="quantity" type="text" inputmode="decimal" maxlength="16" value="<?= esc((string) old('quantity'), 'attr') ?>" data-calculator data-calculator-precision="3" data-calculator-locale-format="false" data-calculator-trim-trailing-zeros="true" required placeholder="0.000">
                            <button class="btn btn-falcon-default" type="button" data-calculator-trigger="#formulationStockQuantity" aria-label="Buka kalkulator jumlah" title="Kalkulator">
                                <span class="fas fa-calculator" aria-hidden="true"></span>
                            </button>
                        </div>
                    </div>
                    <div class="col-12 col-lg-4">
                        <label class="form-label" for="formulationStockReference">Referensi</label>
                        <input class="form-control" id="formulationStockReference" name="reference" type="text" maxlength="100" value="<?= esc((string) old('reference'), 'attr') ?>" placeholder="No. order produksi / percobaan / batch" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="formulationStockNote">Catatan</label>
                        <textarea class="form-control" id="formulationStockNote" name="note" rows="2" maxlength="2000"><?= esc((string) old('note')) ?></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-falcon-default btn-sm" type="button" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary btn-sm" type="submit" <?= $formulations === [] ? 'disabled' : '' ?>>
                    <span class="fas fa-save me-1" aria-hidden="true"></span>Simpan Transaksi
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($canOpening): ?>
                <button class="btn btn-falcon-default btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#formulationOpeningModal">
                    <span class="fas fa-balance-scale me-1" aria-hidden="true"></span>Input Saldo Awal
                </button>
            <?php endif; ?>
            <?php if ($canRecord): ?>
                <button class="btn btn-falcon-primary btn-sm" type="button" id="toggleFormulationStockMovementForm" aria-expanded="false" aria-controls="formulationStockMovementCard">
                    <span class="fas fa-exchange-alt me-1" aria-hidden="true"></span><span id="toggleFormulationStockMovementFormLabel">Catat Stok</span>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($message = session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="status"><?= esc($message) ?></div>
<?php endif; ?>
<?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc($message) ?></div>
<?php endif; ?>
<?php if ($warehouses === []): ?>
    <div class="alert alert-warning" role="alert">Belum ada gudang untuk formulasi. Buat gudang lebih dulu, lalu tetapkan di <a href="<?= site_url('warehouse/finishing-formulations') ?>">Master Formulasi</a>.</div>
<?php endif; ?>
<?php if ($warehouse !== null && ! $warehouseAssigned): ?>
    <div class="alert alert-warning" role="alert">Gudang ini belum ditetapkan untuk formulasi finishing, jadi belum ada formulasi yang tampil. Tetapkan gudangnya di <a href="<?= site_url('warehouse/finishing-formulations') ?>">Master Formulasi</a>.</div>
<?php endif; ?>
<?php if ($warehouse !== null && ! $warehouseActive): ?>
    <div class="alert alert-warning" role="alert">Gudang nonaktif. Saldo dan riwayat dapat dilihat, tetapi transaksi baru tidak dapat dicatat.</div>
<?php endif; ?>
<?php if (! $periodReady): ?>
    <div class="alert alert-warning" role="alert">Pilih satu periode akuntansi dari menu periode di bagian atas untuk melihat saldo dan riwayat.</div>
<?php elseif (! $periodOpen): ?>
    <div class="alert alert-info" role="alert">Periode ini hanya dapat dilihat. Pencatatan saldo awal dan transaksi hanya tersedia pada periode terbuka.</div>
<?php endif; ?>

<?php if ($periodReady): ?>
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div>
                <label class="form-label fs-11 mb-1 text-700" for="formulationAsOf">Saldo per tanggal</label>
                <input class="form-control form-control-sm" type="date" id="formulationAsOf"
                       min="<?= esc($periodContext['selected']['start_date'], 'attr') ?>"
                       max="<?= esc($periodContext['selected']['end_date'], 'attr') ?>"
                       value="<?= esc((string) ($asOf ?? ''), 'attr') ?>">
            </div>
            <button class="btn btn-falcon-default btn-sm" type="button" id="formulationAsOfReset">Akhir periode</button>
            <p class="fs-10 mb-0 text-700 ms-md-auto" id="formulationAsOfHint">
                <?= $asOf !== null ? 'Saldo akhir dihitung sampai ' . esc($asOf) . ' (saldo awal + masuk − keluar).' : 'Menampilkan saldo akhir periode. Pilih tanggal untuk melihat saldo pada tanggal tertentu.' ?>
            </p>
        </div>
    </div>

    <div class="row row-cols-2 row-cols-xl-5 g-3 mb-3" id="formulationSummaryCards">
        <?php
        $cards = [
            ['key' => 'formulation_count', 'label' => 'Jumlah Formulasi', 'icon' => 'fa-layer-group', 'unit' => 'versi'],
            ['key' => 'opening_total', 'label' => 'Saldo Awal', 'icon' => 'fa-box-open', 'unit' => 'KG'],
            ['key' => 'incoming_total', 'label' => 'Total Masuk', 'icon' => 'fa-arrow-down', 'unit' => 'KG'],
            ['key' => 'outgoing_total', 'label' => 'Total Keluar', 'icon' => 'fa-arrow-up', 'unit' => 'KG'],
            ['key' => 'ending_total', 'label' => 'Saldo Akhir', 'icon' => 'fa-cubes', 'unit' => 'KG'],
        ];
        foreach ($cards as $card):
            $raw = (float) $stockSummary[$card['key']];
            $isIn = $card['key'] === 'incoming_total';
            $isOut = $card['key'] === 'outgoing_total';
            $text = $card['key'] === 'formulation_count' ? number_format((int) $raw, 0, ',', '.') : $fmt($raw);
            if (($isIn || $isOut) && $raw !== 0.0) {
                $text = ($isIn ? '+' : '-') . $text;
            }
            $valueClass = $isIn ? 'text-success' : ($isOut ? 'text-danger' : '');
        ?>
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-700 fs-10 mb-1"><?= esc($card['label']) ?></p>
                            <h5 class="mb-0 <?= esc($valueClass) ?>"><span data-summary="<?= esc($card['key'], 'attr') ?>"><?= esc($text) ?></span> <small class="fs-10 text-700"><?= esc($card['unit']) ?></small></h5>
                        </div>
                        <span class="fas <?= esc($card['icon']) ?> fs-2 text-primary" aria-hidden="true"></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card mb-3 d-none" id="formulationStockMovementCard">
    <div class="card-header bg-body-tertiary">
        <h6 class="mb-0">Catat Stok Formulasi</h6>
        <small class="text-700">Penerimaan hasil formulasi mengacu pada alokasi kimia. Pemakaian dan transfer keluar mengurangi stok formulasi.</small>
    </div>
    <div class="card-body">
        <form action="<?= site_url('warehouse/formulation-stocks/movements/store') ?>" method="POST" id="formulationStockMovementForm">
            <?= csrf_field() ?>
            <input type="hidden" name="warehouse_id" value="<?= $warehouse !== null ? (int) $warehouse['id'] : '' ?>">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label class="form-label" for="formulationStockDetail">Part No · Versi</label>
                    <select class="form-select" id="formulationStockDetail" name="formulation_detail_id" required <?= ! $canRecord || $formulations === [] ? 'disabled' : '' ?>>
                        <option value="">Pilih versi formulasi</option>
                        <?php foreach ($formulations as $formulation): ?>
                            <option value="<?= (int) $formulation['id'] ?>" <?= (string) old('formulation_detail_id') === (string) $formulation['id'] ? 'selected' : '' ?>>
                                <?= esc($formulation['part_no'] . ' · v' . $formulation['version'] . ' — ' . $formulation['group_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label" for="formulationStockMovementType">Jenis Transaksi</label>
                    <select class="form-select" id="formulationStockMovementType" name="movement_type" required <?= ! $canRecord ? 'disabled' : '' ?>>
                        <option value="production_in" <?= old('movement_type', 'production_in') === 'production_in' ? 'selected' : '' ?>>Penerimaan hasil formulasi</option>
                        <option value="issue" <?= old('movement_type') === 'issue' ? 'selected' : '' ?>>Pengeluaran / pemakaian produksi</option>
                        <option value="adjust_in" <?= old('movement_type') === 'adjust_in' ? 'selected' : '' ?>>Adjustment bertambah</option>
                        <option value="adjust_out" <?= old('movement_type') === 'adjust_out' ? 'selected' : '' ?>>Adjustment berkurang</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label" for="formulationStockDate">Tanggal</label>
                    <input class="form-control" id="formulationStockDate" name="transaction_date" type="date" value="<?= esc((string) old('transaction_date', $defaultDate), 'attr') ?>" required <?= ! $canRecord ? 'disabled' : '' ?>>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label" for="formulationStockQuantity">Jumlah (KG)</label>
                    <div class="input-group">
                        <input class="form-control" id="formulationStockQuantity" name="quantity" type="text" inputmode="decimal" maxlength="16" value="<?= esc((string) old('quantity'), 'attr') ?>" data-calculator data-calculator-precision="3" data-calculator-locale-format="false" data-calculator-trim-trailing-zeros="true" required placeholder="0.000" <?= ! $canRecord ? 'disabled' : '' ?>>
                        <button class="btn btn-falcon-default" type="button" data-calculator-trigger="#formulationStockQuantity" aria-label="Buka kalkulator jumlah" title="Kalkulator" <?= ! $canRecord ? 'disabled' : '' ?>>
                            <span class="fas fa-calculator" aria-hidden="true"></span>
                        </button>
                    </div>
                </div>
                <div class="col-12 col-lg-3">
                    <label class="form-label" for="formulationStockReference">Referensi</label>
                    <input class="form-control" id="formulationStockReference" name="reference" type="text" maxlength="100" value="<?= esc((string) old('reference'), 'attr') ?>" placeholder="No. order produksi / percobaan / batch" required <?= ! $canRecord ? 'disabled' : '' ?>>
                </div>
                <div class="col-12">
                    <label class="form-label" for="formulationStockNote">Catatan</label>
                    <textarea class="form-control" id="formulationStockNote" name="note" rows="2" maxlength="2000" <?= ! $canRecord ? 'disabled' : '' ?>><?= esc((string) old('note')) ?></textarea>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button class="btn btn-falcon-default me-2" type="button" id="cancelFormulationStockMovementForm">Batal</button>
                    <button class="btn btn-primary" type="submit" <?= ! $canRecord || $formulations === [] ? 'disabled' : '' ?>>
                        <span class="fas fa-save me-1" aria-hidden="true"></span>Simpan Transaksi
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header bg-body-tertiary">
        <h6 class="mb-0">Saldo Formulasi</h6>
        <small class="text-700">Semua versi formulasi gudang ini tampil otomatis sesuai pengaturan gudang di Master Formulasi. Saldo akhir mengikuti tanggal yang dipilih di atas.</small>
    </div>
    <div class="card-body">
        <div class="row g-2 align-items-end mb-3" id="formulationStockFilters">
            <div class="col-6 col-md-3 col-xl-2"><label class="form-label fs-11 mb-1" for="fsfPart">Part No</label><input class="form-control form-control-sm" id="fsfPart" type="search" name="part_no" placeholder="Cari part no"></div>
            <div class="col-6 col-md-2 col-xl-1"><label class="form-label fs-11 mb-1" for="fsfVersion">Versi</label><input class="form-control form-control-sm" id="fsfVersion" type="number" min="1" name="version" placeholder="Semua"></div>
            <div class="col-6 col-md-3 col-xl-2"><label class="form-label fs-11 mb-1" for="fsfGroup">Group</label><input class="form-control form-control-sm" id="fsfGroup" type="search" name="group_name" placeholder="Nama group"></div>
            <div class="col-6 col-md-3 col-xl-2"><label class="form-label fs-11 mb-1" for="fsfProcess">Process</label><input class="form-control form-control-sm" id="fsfProcess" type="search" name="process_name" placeholder="Nama process"></div>
            <div class="col-6 col-md-2 col-xl-1"><label class="form-label fs-11 mb-1" for="fsfStatus">Status</label><select class="form-select form-select-sm" id="fsfStatus" name="status"><option value="">Semua</option><option value="active">Aktif</option><option value="inactive">Tidak aktif</option></select></div>
            <div class="col-6 col-md-2 col-xl-1"><label class="form-label fs-11 mb-1" for="fsfMin">Saldo ≥ KG</label><input class="form-control form-control-sm text-end" id="fsfMin" type="number" step="0.001" name="min_stock" placeholder="0"></div>
            <div class="col-6 col-md-2 col-xl-1"><label class="form-label fs-11 mb-1" for="fsfMax">Saldo ≤ KG</label><input class="form-control form-control-sm text-end" id="fsfMax" type="number" step="0.001" name="max_stock" placeholder="∞"></div>
            <div class="col-12 col-xl-auto"><button class="btn btn-falcon-default btn-sm w-100" type="button" id="formulationStockFilterReset"><span class="fas fa-undo me-1" aria-hidden="true"></span>Reset</button></div>
        </div>
                <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="formulationStockBalanceTable">
                <thead class="bg-200">
                    <tr>
                        <th>No</th>
                        <th>Part No</th>
                        <th>Version</th>
                        <th>Group Name</th>
                        <th>Process</th>
                        <th>Status</th>
                        <th class="text-end">Saldo Awal</th>
                        <th class="text-end">Total Masuk</th>
                        <th class="text-end">Total Keluar</th>
                        <th class="text-end">Saldo Akhir</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-body-tertiary">
        <h6 class="mb-0">Riwayat Stok Formulasi</h6>
    </div>
    <div class="card-body">
        <div class="row g-2 align-items-end mb-3" id="formulationMovementFilters">
            <div class="col-6 col-md-3 col-xl-2"><label class="form-label fs-11 mb-1" for="mfPart">Part No</label><input class="form-control form-control-sm" id="mfPart" type="search" name="part_no" placeholder="Cari part no"></div>
            <div class="col-6 col-md-3 col-xl-3"><label class="form-label fs-11 mb-1" for="mfType">Jenis</label><select class="form-select form-select-sm" id="mfType" name="movement_type"><option value="">Semua jenis</option><option value="opening">Saldo awal</option><option value="opening_adjust">Koreksi saldo awal</option><option value="production_in">Penerimaan hasil formulasi</option><option value="issue">Pengeluaran / pemakaian</option><option value="adjust_in">Adjustment bertambah</option><option value="adjust_out">Adjustment berkurang</option></select></div>
            <div class="col-6 col-md-2 col-xl-2"><label class="form-label fs-11 mb-1" for="mfFrom">Dari tanggal</label><input class="form-control form-control-sm" id="mfFrom" type="date" name="date_from"></div>
            <div class="col-6 col-md-2 col-xl-2"><label class="form-label fs-11 mb-1" for="mfTo">Sampai tanggal</label><input class="form-control form-control-sm" id="mfTo" type="date" name="date_to"></div>
            <div class="col-12 col-xl-auto"><button class="btn btn-falcon-default btn-sm w-100" type="button" id="formulationMovementFilterReset"><span class="fas fa-undo me-1" aria-hidden="true"></span>Reset</button></div>
        </div>
                <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped align-middle fs-10 mb-0 w-100 text-nowrap" id="formulationStockMovementTable">
                <thead class="bg-200">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Part No</th>
                        <th>Version</th>
                        <th>Jenis</th>
                        <th>Referensi</th>
                        <th class="text-end">Jumlah (KG)</th>
                        <th>Dicatat Oleh</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($canOpening): ?>
    <div class="modal fade" id="formulationOpeningModal" tabindex="-1" aria-labelledby="formulationOpeningModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="<?= site_url('warehouse/formulation-stocks/opening-balances/store') ?>" id="formulationOpeningForm">
                <?= csrf_field() ?>
                <input type="hidden" name="warehouse_id" value="<?= (int) $warehouse['id'] ?>">
                <div class="modal-header bg-body-tertiary">
                    <div>
                        <h5 class="modal-title" id="formulationOpeningModalLabel">Input Saldo Awal Formulasi</h5>
                        <p class="fs-10 mb-0 text-700">Isi jumlah (KG) untuk versi yang punya saldo awal; baris kosong dilewati. Untuk mengubah saldo yang sudah ada, gunakan tombol Edit di tabel.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <input class="form-control form-control-sm erp-maxw-320" id="formulationOpeningFilter" type="search" placeholder="Cari part no / group / process" aria-label="Cari formulasi">
                        <span class="fs-10 text-700"><span id="formulationOpeningFilled">0</span> dari <?= count($formulations) ?> formulasi diisi</span>
                    </div>
                    <div class="table-responsive scrollbar">
                        <table class="table table-sm table-striped fs-10 mb-0 text-nowrap" id="formulationOpeningTable">
                            <thead class="bg-200">
                                <tr>
                                    <th>No</th>
                                    <th>Part No</th>
                                    <th>Version</th>
                                    <th>Group Name</th>
                                    <th>Process</th>
                                    <th class="text-end">Saldo Awal Saat Ini (KG)</th>
                                    <th class="erp-fixed-190 text-end">Saldo Awal Baru (KG)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($formulations as $index => $formulation):
                                    $current = (float) ($openingBalances[(int) $formulation['id']] ?? 0); ?>
                                    <tr data-search="<?= esc(mb_strtolower($formulation['part_no'] . ' ' . $formulation['group_name'] . ' ' . $formulation['process_name']), 'attr') ?>">
                                        <td class="text-center align-middle"><?= $index + 1 ?></td>
                                        <td class="align-middle"><?= esc($formulation['part_no']) ?></td>
                                        <td class="align-middle">v<?= (int) $formulation['version'] ?></td>
                                        <td class="align-middle"><?= esc($formulation['group_name']) ?></td>
                                        <td class="align-middle"><?= esc($formulation['process_name']) ?></td>
                                        <td class="text-end align-middle erp-num"><?= $current > 0 ? esc($fmt($current)) : '—' ?></td>
                                        <td class="align-middle erp-fixed-190">
                                            <?php if ($current > 0): ?>
                                                <span class="fs-11 text-700">Sudah ada. Gunakan Edit.</span>
                                            <?php else: ?>
                                                <input class="form-control form-control-sm text-end erp-num" type="text" inputmode="decimal" autocomplete="off" maxlength="16" placeholder="0"
                                                       name="quantities[<?= (int) $formulation['id'] ?>]"
                                                       aria-label="Saldo awal <?= esc($formulation['part_no'] . ' versi ' . $formulation['version'], 'attr') ?>">
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="me-auto d-flex flex-wrap gap-2 w-100 w-md-auto">
                        <input class="form-control form-control-sm erp-maxw-160" name="transaction_date" type="hidden" value="<?= esc($periodReady ? $periodContext['selected']['start_date'] : '', 'attr') ?>">
                        <input class="form-control form-control-sm erp-maxw-320" name="reference" type="text" maxlength="100" value="<?= esc((string) old('reference', 'Saldo awal ' . ($periodReady ? $periodContext['selected']['name'] : '')), 'attr') ?>" placeholder="Referensi" aria-label="Referensi saldo awal" required>
                    </div>
                    <button class="btn btn-falcon-default btn-sm" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary btn-sm" type="submit"><span class="fas fa-save me-1" aria-hidden="true"></span>Simpan Saldo Awal</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="formulationEditOpeningModal" tabindex="-1" aria-labelledby="formulationEditOpeningLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="<?= site_url('warehouse/formulation-stocks/opening-balances/update') ?>" id="formulationEditOpeningForm">
                <?= csrf_field() ?>
                <input type="hidden" name="warehouse_id" value="<?= (int) $warehouse['id'] ?>">
                <input type="hidden" name="formulation_detail_id" id="formulationEditDetailId" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="formulationEditOpeningLabel">Edit Saldo Awal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="fs-10 mb-2"><span class="fw-semi-bold" id="formulationEditLabel"></span></p>
                    <p class="fs-10 text-700 mb-3">Saldo awal saat ini: <span id="formulationEditCurrent" class="fw-semi-bold"></span> KG. Perubahan dicatat sebagai koreksi di riwayat, tidak menimpa angka lama.</p>
                    <div class="mb-2">
                        <label class="form-label" for="formulationEditQuantity">Saldo awal baru (KG)</label>
                        <input class="form-control" id="formulationEditQuantity" name="opening_quantity" type="text" inputmode="decimal" maxlength="16" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="formulationEditReference">Referensi</label>
                        <input class="form-control" id="formulationEditReference" name="reference" type="text" maxlength="100" value="Koreksi saldo awal" required>
                    </div>
                    <div>
                        <label class="form-label" for="formulationEditNote">Alasan / catatan</label>
                        <textarea class="form-control" id="formulationEditNote" name="note" rows="2" maxlength="2000"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-falcon-default btn-sm" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary btn-sm" type="submit">Simpan Koreksi</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="modal fade" id="formulationRecipeModal" tabindex="-1" aria-labelledby="formulationRecipeLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-body-tertiary">
                <div>
                    <h5 class="modal-title" id="formulationRecipeLabel">Rincian Resep</h5>
                    <p class="fs-10 mb-0 text-700" id="formulationRecipeMeta"></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning d-none" id="formulationRecipeWarning" role="alert"></div>
                <div class="table-responsive scrollbar">
                    <table class="table table-sm table-striped fs-10 mb-0 text-nowrap" id="formulationRecipeTable">
                        <thead class="bg-200">
                            <tr>
                                <th>No</th>
                                <th>Part No</th>
                                <th>Nama Kimia</th>
                                <th class="text-end">Dosis</th>
                                <th class="text-end">Kebutuhan (KG)</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var warehouseId = <?= json_encode($warehouse === null ? 0 : (int) $warehouse['id']) ?>;
    var periodAvailable = <?= json_encode($periodReady) ?>;
    var reopen = <?= json_encode($reopen) ?>;
    var summaryUrl = '<?= site_url('warehouse/formulation-stocks/summary') ?>';
    var recipeUrl = '<?= site_url('warehouse/formulation-stocks/recipe') ?>/';
    var movementModalEl = document.getElementById('formulationMovementModal');
    if (movementModalEl && window.bootstrap) {
        var movementModal = window.bootstrap.Modal.getOrCreateInstance(movementModalEl);
        var openMovement = document.getElementById('toggleFormulationStockMovementForm');
        if (openMovement) {
            openMovement.addEventListener('click', function () { movementModal.show(); });
        }
        // Gagal simpan transaksi: modal dibuka lagi dengan isian sebelumnya.
        if (reopen === null && <?= json_encode((bool) session()->getFlashdata('error')) ?>) { movementModal.show(); }
    }

    var openingModal = document.getElementById('formulationOpeningModal');
    if (openingModal && window.bootstrap) {
        var openingFilter = document.getElementById('formulationOpeningFilter');
        var openingFilled = document.getElementById('formulationOpeningFilled');
        var openingRows = openingModal.querySelectorAll('#formulationOpeningTable tbody tr');
        var openingInputs = openingModal.querySelectorAll('#formulationOpeningTable input[name^="quantities"]');
        var refreshFilled = function () {
            var filled = 0;
            Array.prototype.forEach.call(openingInputs, function (i) { if (i.value.trim() !== '') { filled++; } });
            openingFilled.textContent = filled;
        };
        openingFilter.addEventListener('input', function () {
            var term = openingFilter.value.trim().toLowerCase();
            Array.prototype.forEach.call(openingRows, function (row) {
                row.classList.toggle('d-none', term !== '' && row.getAttribute('data-search').indexOf(term) === -1);
            });
        });
        Array.prototype.forEach.call(openingInputs, function (i) { i.addEventListener('input', refreshFilled); });
        refreshFilled();
        if (reopen === 'opening') { window.bootstrap.Modal.getOrCreateInstance(openingModal).show(); }
    }

    if (!periodAvailable || !warehouseId) { return; }

    var escapeHtml = function (value) { return $('<div>').text(value == null ? '' : String(value)).html(); };
    var formatQuantity = function (value, type) {
        var quantity = Number(value);
        if (!Number.isFinite(quantity)) { return ''; }
        if (type !== undefined && type !== 'display') { return quantity; }
        return quantity.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
    };
    var tintCell = function (cssClass) { return function (td) { td.classList.add(cssClass); }; };
    var numberColumn = {
        data: null, orderable: false, searchable: false, className: 'text-center',
        render: function (data, type, row, meta) { return meta.row + meta.settings._iDisplayStart + 1; }
    };
    var offset = $('.navbar-top').outerHeight() || 0;
    var pagingLanguage = {
        processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
        emptyTable: 'Belum ada data', zeroRecords: 'Tidak ada data yang cocok', search: 'Cari:',
        lengthMenu: 'Tampilkan _MENU_ data', info: 'Menampilkan _START_-_END_ dari _TOTAL_ data',
        infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_ data)',
        paginate: { first: '«', previous: '‹', next: '›', last: '»' }
    };
    var pageSize = { pageLength: 100, lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']] };
    document.querySelectorAll('a[data-bs-toggle="tab"]').forEach(function (tab) {
        tab.addEventListener('shown.bs.tab', function () {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });
    });
    var asOfInput = document.getElementById('formulationAsOf');
    var asOfHint = document.getElementById('formulationAsOfHint');

    var currentAsOf = function () { return asOfInput ? asOfInput.value : ''; };
    var readFilters = function (container) {
        var out = {};
        container.querySelectorAll('input, select').forEach(function (el) {
            if (el.name) { out[el.name] = el.value; }
        });
        return out;
    };
    var stockFilterBox = document.getElementById('formulationStockFilters');
    var movementFilterBox = document.getElementById('formulationMovementFilters');

    var ajaxConfig = function (extra) {
        return {
            type: 'POST',
            data: function (data) {
                data.warehouse_id = warehouseId;
                data.as_of = currentAsOf();
                data[csrfName] = csrfHash;
                if (extra) { data.filters = extra(); }
            }
        };
    };

    var balanceTable = $('#formulationStockBalanceTable').DataTable({
        processing: true, serverSide: true, autoWidth: false,
        fixedHeader: { header: true, headerOffset: offset },
        pageLength: pageSize.pageLength, lengthMenu: pageSize.lengthMenu,
        ajax: $.extend({}, ajaxConfig(function () {
            var f = readFilters(stockFilterBox);
            return f;
        }), { url: '<?= site_url('warehouse/formulation-stocks/stock/datatable') ?>' }),
        columns: [
            numberColumn,
            { data: 'part_no', render: $.fn.dataTable.render.text() },
            { data: 'version', render: function (value) { return 'v' + Number(value); } },
            { data: 'group_name', render: $.fn.dataTable.render.text(), defaultContent: '' },
            { data: 'process_name', render: $.fn.dataTable.render.text(), defaultContent: '' },
            {
                data: 'status',
                render: function (value) {
                    var active = value === 'active';
                    return '<span class="badge badge-subtle-' + (active ? 'success' : 'secondary') + '">' + (active ? 'Aktif' : 'Tidak Aktif') + '</span>';
                }
            },
            { data: 'opening_quantity', className: 'text-end', render: formatQuantity, defaultContent: '0' },
            { data: 'incoming_quantity', className: 'text-end', createdCell: tintCell('text-success'), render: formatQuantity, defaultContent: '0' },
            { data: 'outgoing_quantity', className: 'text-end', createdCell: tintCell('text-danger'), render: formatQuantity, defaultContent: '0' },
            { data: 'stock_quantity', className: 'text-end fw-bold', render: formatQuantity, defaultContent: '0' },
            {
                data: null, orderable: false, searchable: false, className: 'text-center text-nowrap',
                render: function (row) {
                    var id = Number(row.formulation_detail_id);
                    var html = '<button class="btn btn-falcon-default btn-sm me-1" type="button" data-recipe-id="' + id + '" title="Rincian resep" aria-label="Rincian resep"><span class="fas fa-flask" aria-hidden="true"></span></button>';
                    <?php if ($canOpening): ?>
                    if (Number(row.can_edit_opening) === 1) {
                        html += '<button class="btn btn-falcon-default btn-sm" type="button" data-edit-opening="' + id + '" data-part="' + escapeHtml(row.part_no + ' v' + row.version) + '" data-current="' + Number(row.opening_quantity) + '" title="Edit saldo awal" aria-label="Edit saldo awal"><span class="fas fa-pen" aria-hidden="true"></span></button>';
                    }
                    <?php endif; ?>
                    return html;
                }
            }
        ],
        order: [[1, 'asc'], [2, 'desc']],
        language: Object.assign({}, pagingLanguage, { emptyTable: 'Belum ada formulasi di gudang ini' })
    });

    var movementTable = $('#formulationStockMovementTable').DataTable({
        processing: true, serverSide: true, autoWidth: false,
        fixedHeader: { header: true, headerOffset: offset },
        pageLength: pageSize.pageLength, lengthMenu: pageSize.lengthMenu,
        ajax: $.extend({}, ajaxConfig(function () { return readFilters(movementFilterBox); }), { url: '<?= site_url('warehouse/formulation-stocks/movements/datatable') ?>' }),
        columns: [
            numberColumn,
            { data: 'transaction_date', render: $.fn.dataTable.render.text() },
            { data: 'part_no', render: $.fn.dataTable.render.text() },
            { data: 'version', render: function (value) { return 'v' + Number(value); } },
            {
                data: 'movement_type',
                render: function (value) {
                    var labels = {
                        opening: 'Saldo awal', opening_adjust: 'Koreksi saldo awal', production_in: 'Penerimaan hasil formulasi',
                        issue: 'Pengeluaran / pemakaian', adjust_in: 'Adjustment bertambah', adjust_out: 'Adjustment berkurang'
                    };
                    return escapeHtml(labels[value] || value);
                }
            },
            { data: 'reference', render: $.fn.dataTable.render.text() },
            {
                data: 'quantity', className: 'text-end',
                render: function (value, type, row) {
                    if (type !== 'display') { return value; }
                    var n = Number(value);
                    var outgoing = row.movement_type === 'issue' || row.movement_type === 'adjust_out';
                    var sign = row.movement_type === 'opening_adjust' ? (n < 0 ? '−' : '+') : (outgoing ? '−' : '+');
                    return sign + formatQuantity(Math.abs(n));
                }
            },
            { data: 'created_by_name', render: $.fn.dataTable.render.text(), defaultContent: '—' },
            { data: 'note', render: $.fn.dataTable.render.text(), defaultContent: '' }
        ],
        order: [[1, 'desc']],
        language: Object.assign({}, pagingLanguage, { emptyTable: 'Belum ada transaksi' })
    });

    // Filter kolom: kirim ulang tabel saat nilai berubah (ditunda sedikit saat mengetik).
    var debounce = function (fn) { var t; return function () { clearTimeout(t); t = setTimeout(fn, 300); }; };
    stockFilterBox.querySelectorAll('input, select').forEach(function (el) {
        el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', debounce(function () { balanceTable.ajax.reload(); }));
    });
    movementFilterBox.querySelectorAll('input, select').forEach(function (el) {
        el.addEventListener(el.tagName === 'SELECT' || el.type === 'date' ? 'change' : 'input', debounce(function () { movementTable.ajax.reload(); }));
    });
    document.getElementById('formulationStockFilterReset').addEventListener('click', function () {
        stockFilterBox.querySelectorAll('input, select').forEach(function (el) { el.value = ''; });
        balanceTable.ajax.reload();
    });
    document.getElementById('formulationMovementFilterReset').addEventListener('click', function () {
        movementFilterBox.querySelectorAll('input, select').forEach(function (el) { el.value = ''; });
        movementTable.ajax.reload();
    });

    // Saldo per tanggal: ringkasan dan tabel ikut berubah tanpa muat ulang halaman.
    var refreshSummary = function () {
        var url = summaryUrl + '?warehouse_id=' + warehouseId + (currentAsOf() ? '&as_of=' + encodeURIComponent(currentAsOf()) : '');
        fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
            ['formulation_count', 'opening_total', 'incoming_total', 'outgoing_total', 'ending_total'].forEach(function (key) {
                var el = document.querySelector('[data-summary="' + key + '"]');
                if (!el) { return; }
                var v = Number(d[key] || 0);
                var text = key === 'formulation_count' ? v.toLocaleString('id-ID') : v.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
                if ((key === 'incoming_total' || key === 'outgoing_total') && v !== 0) { text = (key === 'incoming_total' ? '+' : '-') + text.replace('-', ''); }
                el.textContent = text;
            });
            if (asOfHint) {
                asOfHint.textContent = d.as_of
                    ? 'Saldo akhir dihitung sampai ' + d.as_of + ' (saldo awal + masuk − keluar).'
                    : 'Menampilkan saldo akhir periode. Pilih tanggal untuk melihat saldo pada tanggal tertentu.';
            }
        });
    };
    if (asOfInput) {
        asOfInput.addEventListener('change', function () { refreshSummary(); balanceTable.ajax.reload(null, false); });
    }
    document.getElementById('formulationAsOfReset').addEventListener('click', function () {
        if (asOfInput) { asOfInput.value = ''; }
        refreshSummary(); balanceTable.ajax.reload(null, false);
    });

    // Rincian resep.
    var recipeModalEl = document.getElementById('formulationRecipeModal');
    var recipeModal = window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(recipeModalEl) : null;
    $('#formulationStockBalanceTable').on('click', '[data-recipe-id]', function () {
        var id = this.getAttribute('data-recipe-id');
        var url = recipeUrl + id + '?warehouse_id=' + warehouseId + (currentAsOf() ? '&as_of=' + encodeURIComponent(currentAsOf()) : '');
        var tbody = document.querySelector('#formulationRecipeTable tbody');
        var warn = document.getElementById('formulationRecipeWarning');
        tbody.innerHTML = '<tr><td colspan="5" class="text-center">Memuat…</td></tr>';
        warn.classList.add('d-none');
        if (recipeModal) { recipeModal.show(); }
        fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
            if (d.error) { tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">' + escapeHtml(d.error) + '</td></tr>'; return; }
            document.getElementById('formulationRecipeLabel').textContent = 'Rincian Resep · ' + d.detail.part_no + ' v' + d.detail.version;
            document.getElementById('formulationRecipeMeta').textContent = 'Stok formulasi ' + formatQuantity(d.stock_kg) + ' KG' + (d.as_of ? ' pada ' + d.as_of : ' (saldo akhir periode)') + ' · ' + d.detail.group_name + ' · ' + d.detail.process_name;
            if (Math.abs(d.percent_total - 100) > 0.0001 && d.items.length) {
                warn.textContent = 'Total dosis persen resep ' + formatQuantity(d.percent_total) + '%, belum 100%. Periksa resep sebelum dipakai untuk perhitungan.';
                warn.classList.remove('d-none');
            }
            if (!d.items.length) { tbody.innerHTML = '<tr><td colspan="5" class="text-center">Resep ini belum punya komponen kimia.</td></tr>'; return; }
            tbody.innerHTML = d.items.map(function (item, i) {
                var kg = item.kg === null ? '<span class="text-600">satuan tidak dihitung</span>' : formatQuantity(item.kg);
                var untracked = item.is_tracked === false ? ' <span class="badge badge-subtle-secondary">Tidak dilacak</span>' : '';
                return '<tr><td class="text-center">' + (i + 1) + '</td><td>' + escapeHtml(item.part_no) + '</td><td>' + escapeHtml(item.trade_name) + untracked + '</td>'
                    + '<td class="text-end erp-num">' + formatQuantity(item.dosage) + ' ' + escapeHtml(item.dosage_unit) + '</td>'
                    + '<td class="text-end erp-num fw-bold">' + kg + '</td></tr>';
            }).join('');
        }).catch(function () {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Rincian resep gagal dimuat.</td></tr>';
        });
    });

    // Edit saldo awal (satu versi).
    var editModalEl = document.getElementById('formulationEditOpeningModal');
    if (editModalEl && window.bootstrap) {
        var editModal = window.bootstrap.Modal.getOrCreateInstance(editModalEl);
        $('#formulationStockBalanceTable').on('click', '[data-edit-opening]', function () {
            document.getElementById('formulationEditDetailId').value = this.getAttribute('data-edit-opening');
            document.getElementById('formulationEditLabel').textContent = this.getAttribute('data-part');
            document.getElementById('formulationEditCurrent').textContent = formatQuantity(this.getAttribute('data-current'));
            document.getElementById('formulationEditQuantity').value = this.getAttribute('data-current');
            editModal.show();
        });
    }
})();
</script>
<?= $this->endSection() ?>
