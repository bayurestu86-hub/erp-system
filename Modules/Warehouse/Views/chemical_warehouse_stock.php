<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header" id="chemicalWarehouseStockPageHeader">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title">Stok Gudang Kimia</h5>
            <p class="erp-page-subtitle">
                <span class="badge badge-subtle-primary"><?= esc($warehouse['code']) ?></span> <span class="fw-semi-bold"><?= esc($warehouse['name']) ?></span>
                <?= $warehouse['location'] !== '' ? ' · ' . esc($warehouse['location']) : '' ?>
            </p>
            <?php if ($periodContext['mode'] === 'period' && $periodContext['selected'] !== null): ?>
                <p class="erp-page-subtitle">
                    Periode: <span class="fw-semi-bold"><?= esc($periodContext['selected']['name']) ?></span>
                    (<?= esc($periodContext['selected']['start_date']) ?> — <?= esc($periodContext['selected']['end_date']) ?>)
                </p>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 erp-page-actions">
            <div class="dropdown">
                <button class="btn btn-falcon-default btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="fas fa-warehouse me-1" aria-hidden="true"></span>Ganti Gudang
                </button>
                <div class="dropdown-menu dropdown-menu-end py-2">
                    <?php foreach ($warehouses as $option): ?>
                        <a class="dropdown-item d-flex justify-content-between align-items-center gap-3<?= (int) $option['id'] === (int) $warehouse['id'] ? ' active' : '' ?>"
                            href="<?= site_url('warehouse/chemical-warehouses/' . (int) $option['id'] . '/stock') ?>"
                            <?= (int) $option['id'] === (int) $warehouse['id'] ? 'aria-current="page"' : '' ?>>
                            <span><span class="badge badge-subtle-primary"><?= esc($option['code']) ?></span> <?= esc($option['name']) ?></span>
                            <?php if ($option['status'] !== 'active'): ?><span class="badge badge-subtle-secondary">Nonaktif</span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="<?= site_url('warehouse/chemical-warehouses') ?>">
                        <span class="fas fa-cog me-2" aria-hidden="true"></span>Kelola Master Gudang
                    </a>
                </div>
            </div>
            <button class="btn btn-falcon-default btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#chemicalWarehouseConfigModal" aria-label="Konfigurasi gudang" title="Konfigurasi gudang">
                <span class="fas fa-cog" aria-hidden="true"></span>
            </button>
            <?php if ($openingEditable && $periodContext['selected']['status'] === 'open' && $warehouse['status'] === 'active'): ?>
                <div class="dropdown">
                    <button class="btn btn-falcon-default btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="fas fa-balance-scale me-1" aria-hidden="true"></span>Saldo Awal
                    </button>
                    <div class="dropdown-menu dropdown-menu-end py-2">
                        <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#chemicalOpeningBalanceModal">
                            <span class="fas fa-pen me-2" aria-hidden="true"></span>Input manual
                        </button>
                        <a class="dropdown-item" data-full href="<?= site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/opening-balances/import') ?>">
                            <span class="fas fa-file-import me-2" aria-hidden="true"></span>Import dari Excel
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($warehouse['status'] === 'active' && $periodContext['mode'] === 'period' && $periodContext['selected']['status'] === 'open'): ?>
                <button class="btn btn-falcon-primary btn-sm" type="button" id="toggleChemicalStockMovementForm" aria-expanded="<?= $reopenForm === 'movement' ? 'true' : 'false' ?>" aria-controls="chemicalStockMovementForm">
                    <span class="fas fa-exchange-alt me-1" aria-hidden="true"></span><span id="toggleChemicalStockMovementFormLabel"><?= $reopenForm === 'movement' ? 'Tutup Form' : 'Catat Stok' ?></span>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($warehouse['status'] !== 'active'): ?>
    <div class="alert alert-warning" role="alert">Gudang nonaktif. Stok dapat dilihat, tetapi transaksi baru tidak dapat dicatat.</div>
<?php endif; ?>
<?php if ($periodContext['mode'] !== 'period' || $periodContext['selected'] === null): ?>
    <div class="alert alert-warning" role="alert">Pilih satu periode akuntansi dari menu periode di bagian atas untuk melihat saldo dan riwayat stok.</div>
<?php elseif ($periodContext['selected']['status'] !== 'open'): ?>
    <div class="alert alert-info" role="alert">Periode ini hanya dapat dilihat. Pencatatan saldo awal dan transaksi stok hanya tersedia pada periode terbuka.</div>
<?php endif; ?>

<?php if ($periodContext['mode'] === 'period' && $periodContext['selected'] !== null): ?>
    <?php
    $periodSource = $periodContext['selected']['start_date'] ?? '';
    ?>
    <div class="card mb-3 border-start border-3 border-primary">
        <div class="card-body py-3">
            <h6 class="mb-2">Cara membaca saldo kimia</h6>
            <div class="row g-2 small">
                <div class="col-12 col-md-4"><strong>Available</strong><div class="text-body-secondary">Stok yang masih bebas digunakan / belum dialokasikan.</div></div>
                <div class="col-12 col-md-4"><strong>Allocated</strong><div class="text-body-secondary">Stok yang sudah disisihkan untuk formulasi atau proses, tetapi belum di-issue.</div></div>
                <div class="col-12 col-md-4"><strong>On Hand</strong><div class="text-body-secondary">Jumlah fisik yang masih menjadi persediaan. Available + Allocated.</div></div>
            </div>
            <div class="small text-body-secondary mt-2">Periode pertama: isi saldo awal Available dan Allocated. Periode selanjutnya: saldo awal dibawa otomatis dari saldo akhir periode sebelumnya.</div>
        </div>
    </div>
    <?php
    $summaryCards = [
        ['label' => 'Jumlah Kimia', 'key' => 'chemical_count', 'icon' => 'fa-flask', 'unit' => 'bahan'],
        ['label' => 'Saldo Awal Available', 'key' => 'opening_available', 'icon' => 'fa-box-open', 'unit' => 'KG'],
        ['label' => 'Saldo Awal On Hand', 'key' => 'opening_on_hand', 'icon' => 'fa-layer-group', 'unit' => 'KG'],
        ['label' => 'Total Masuk', 'key' => 'incoming', 'icon' => 'fa-arrow-down', 'unit' => 'KG'],
        ['label' => 'Total Keluar', 'key' => 'outgoing', 'icon' => 'fa-arrow-up', 'unit' => 'KG'],
        ['label' => 'Total Allocation', 'key' => 'total_allocation', 'icon' => 'fa-layer-group', 'unit' => 'KG'],
        ['label' => 'Saldo Akhir Available', 'key' => 'ending_available', 'icon' => 'fa-box', 'unit' => 'KG'],
        ['label' => 'Saldo Akhir On Hand', 'key' => 'ending_on_hand', 'icon' => 'fa-cubes', 'unit' => 'KG'],
    ];
    ?>
    <?php
    $kpiTone = [
        'chemical_count' => 'primary', 'opening_available' => 'info', 'opening_on_hand' => 'info', 'incoming' => 'success',
        'outgoing' => 'danger', 'total_allocation' => 'warning', 'ending_available' => 'primary', 'ending_on_hand' => 'warning',
    ];
    ?>
    <div class="row row-cols-2 row-cols-xl-4 g-3 mb-3" id="chemicalSummaryCards">
        <?php foreach ($summaryCards as $card): ?>
            <?php
            $raw = (float) $stockSummary[$card['key']];
            $value = $card['key'] === 'chemical_count'
                ? number_format((int) $raw, 0, ',', '.')
                : rtrim(rtrim(number_format($raw, 3, ',', '.'), '0'), ',');
            $isIncoming = $card['key'] === 'incoming';
            $isOutgoing = $card['key'] === 'outgoing';
            if (($isIncoming || $isOutgoing) && $raw !== 0.0) {
                $value = ($isIncoming ? '+' : '-') . $value;
            }
            $tone = $kpiTone[$card['key']] ?? 'primary';
            ?>
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="icon-item icon-item-lg bg-<?= esc($tone, 'attr') ?>-subtle text-<?= esc($tone, 'attr') ?> flex-shrink-0">
                            <span class="fas <?= esc($card['icon'], 'attr') ?> fs-0" aria-hidden="true"></span>
                        </span>
                        <div class="min-w-0">
                            <p class="fs-11 text-600 text-uppercase mb-1"><?= esc($card['label']) ?></p>
                            <p class="fs-4 fw-bold mb-0 lh-1"><?= esc($value) ?> <span class="fs-10 fw-normal text-600"><?= esc($card['unit']) ?></span></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card mb-3" id="chemicalStockTabsCard">
    <div class="card-header bg-body-tertiary pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="chemTabBalanceBtn" data-bs-toggle="tab" data-bs-target="#chemTabBalance" type="button" role="tab" aria-controls="chemTabBalance" aria-selected="true">Saldo Bahan Kimia</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="chemTabMovementBtn" data-bs-toggle="tab" data-bs-target="#chemTabMovement" type="button" role="tab" aria-controls="chemTabMovement" aria-selected="false">Riwayat Stok</button>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content">
            <div class="tab-pane fade show active" id="chemTabBalance" role="tabpanel" aria-labelledby="chemTabBalanceBtn">
                <p class="fs-10 text-600 mb-3">Saldo On Hand mencakup stok gudang kimia dan ekuivalen kimia yang masih tersimpan di stok formulasi. Allocation mencakup alokasi kimia dan ekuivalen kimia dalam stok formulasi yang belum di-issue. Total card dikonversi ke KG menggunakan faktor konversi Master Kimia.</p>
                <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="chemicalWarehouseStockTable">
                <thead class="bg-body-tertiary">
                    <tr>
                        <th rowspan="2">No</th>
                        <th rowspan="2">Part No.</th>
                        <th rowspan="2">Nama Kimia</th>
                        <th rowspan="2">Satuan</th>
                        <th class="text-center" colspan="2">Saldo Awal</th>
                        <th class="text-end" rowspan="2">Total Masuk</th>
                        <th class="text-end" rowspan="2">Total Keluar</th>
                        <th class="text-center" colspan="3">Saldo Akhir</th>
                    </tr>
                    <tr>
                        <th class="text-end">Available</th>
                        <th class="text-end">On Hand</th>
                        <th class="text-end">Allocated</th>
                        <th class="text-end">Available</th>
                        <th class="text-end">On Hand</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
            </div>
            <div class="tab-pane fade" id="chemTabMovement" role="tabpanel" aria-labelledby="chemTabMovementBtn">
                <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="chemicalStockMovementsTable">
                <thead class="bg-body-tertiary">
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Part No.</th>
                        <th>Nama Dagang</th>
                        <th>Jenis</th>
                        <th class="text-end">Jumlah</th>
                        <th>Satuan</th>
                        <th>Referensi</th>
                        <th>Catatan</th>
                        <?php if ($periodContext['mode'] === 'period' && $periodContext['selected'] !== null && $periodContext['selected']['status'] === 'open'): ?>
                            <th class="text-center">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="chemicalStockMovementModal" tabindex="-1" aria-labelledby="chemicalStockMovementFormTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
<div class="modal-content" id="chemicalStockMovementForm" data-create-action="<?= esc(site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/movements/store'), 'attr') ?>" data-movement-url="<?= esc(site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/movements'), 'attr') ?>">
    <div class="modal-header bg-body-tertiary d-flex justify-content-between align-items-center">
        <h6 class="mb-0" id="chemicalStockMovementFormTitle">Catat Stok</h6>
        <div class="d-flex gap-2">
            <button class="btn btn-falcon-default btn-sm d-none" type="button" id="cancelChemicalStockMovementEdit">Batal Edit</button>
            <button class="btn btn-falcon-default btn-sm" type="button" id="closeChemicalStockMovementForm" aria-label="Tutup form">
                <span class="fas fa-times me-1" aria-hidden="true"></span>Tutup
            </button>
        </div>
    </div>
    <form action="<?= site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/movements/store') ?>" method="POST">
        <?= csrf_field() ?>
        <div class="modal-body">
            <div class="chemical-movement-meta mb-3">
                <div class="chemical-movement-meta-item" id="chemicalStockTransactionDateGroup">
                    <label class="form-label" for="chemicalStockTransactionDate">Tanggal Transaksi</label>
                    <input class="form-control" id="chemicalStockTransactionDate" name="transaction_date" type="text" inputmode="none" autocomplete="off" placeholder="Pilih tanggal" data-min-date="<?= esc($periodContext['selected']['start_date'] ?? '') ?>" data-max-date="<?= esc($periodContext['selected']['end_date'] ?? '') ?>" value="<?= esc($transactionDateDefault) ?>" required>
                </div>
                <div class="chemical-movement-meta-item">
                    <label class="form-label" for="chemicalStockReference">Nomor Referensi</label>
                    <input class="form-control" id="chemicalStockReference" name="reference" type="text" maxlength="100" placeholder="No. dokumen / pihak luar">
                </div>
                <div id="chemicalStockMovementTypeGroup" class="chemical-movement-meta-item">
                    <label class="form-label" for="chemicalStockMovementType">Jenis Transaksi</label>
                    <select class="form-select" id="chemicalStockMovementType" name="movement_type" required data-choices-html data-placeholder="Pilih jenis transaksi">
                        <option value="">Pilih jenis transaksi</option>
                        <?php foreach (
                            [
                                ['value' => 'external_in', 'label' => 'Penerimaan dari luar', 'direction' => 'Masuk', 'color' => 'success'],
                                ['value' => 'external_out', 'label' => 'Pengeluaran ke luar', 'direction' => 'Keluar', 'color' => 'danger'],
                                ['value' => 'big_warehouse_in', 'label' => 'Stok masuk dari gudang besar', 'direction' => 'Masuk', 'color' => 'success'],
                                ['value' => 'big_warehouse_return', 'label' => 'Pengembalian ke gudang besar', 'direction' => 'Keluar', 'color' => 'danger'],
                                ['value' => 'in', 'label' => 'Stok masuk lainnya', 'direction' => 'Masuk', 'color' => 'success'],
                                ['value' => 'out', 'label' => 'Stok keluar lainnya', 'direction' => 'Keluar', 'color' => 'danger'],
                                ['value' => 'transfer_out', 'label' => 'Transfer ke gudang lain', 'direction' => 'Keluar', 'color' => 'danger'],
                                ['value' => 'transfer_in', 'label' => 'Transfer dari gudang lain', 'direction' => 'Masuk', 'color' => 'success'],
                                ['value' => 'adjust_in', 'label' => 'Adjustment Available bertambah', 'direction' => 'Masuk', 'color' => 'success'],
                                ['value' => 'adjust_out', 'label' => 'Adjustment Available berkurang', 'direction' => 'Keluar', 'color' => 'danger'],
                            ] as $movementOption
                        ): ?>
                            <?php
                            $movementOptionLabel = '<span class="badge badge-subtle-' . $movementOption['color'] . ' me-2">'
                                . $movementOption['direction'] . '</span>' . esc($movementOption['label']);
                            ?>
                            <option
                                value="<?= esc($movementOption['value']) ?>"
                                <?= $movementOption['value'] === 'big_warehouse_in' ? 'selected' : '' ?>
                                data-choices-label="<?= esc($movementOptionLabel) ?>"><?= esc($movementOption['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="chemical-movement-meta-item d-none" id="chemicalStockPurposeGroup">
                    <label class="form-label" for="chemicalStockPurpose">Tujuan eksternal</label>
                    <select class="form-select" id="chemicalStockPurpose" name="movement_purpose" disabled data-choices-add-choices data-placeholder="Pilih atau ketik tujuan">
                        <option value="">Pilih tujuan</option>
                        <option value="loan">Pinjaman</option>
                        <option value="sample">Sample</option>
                        <option value="Diminta">Diminta</option>
                        <option value="Diberikan">Diberikan</option>
                    </select>
                </div>
                <div class="chemical-movement-meta-item d-none" id="chemicalStockAdjustmentReasonGroup">
                    <label class="form-label" for="chemicalStockAdjustmentReason">Alasan adjustment</label>
                    <select class="form-select" id="chemicalStockAdjustmentReason" name="movement_purpose" disabled data-choices-add-choices data-placeholder="Pilih atau ketik alasan">
                        <option value="">Pilih alasan adjustment</option>
                        <option value="stock_count">Hasil stock opname</option>
                        <option value="data_correction">Koreksi kesalahan pencatatan</option>
                        <option value="damaged">Barang rusak</option>
                        <option value="expired">Barang kedaluwarsa</option>
                        <option value="other">Lainnya</option>
                    </select>
                </div>
            </div>
            <div class="mb-3 d-none" id="chemicalStockCounterpartGroup">
                <label class="form-label" for="chemicalStockCounterpartWarehouse">Gudang pasangan transfer</label>
                <select class="form-select" id="chemicalStockCounterpartWarehouse" name="counterpart_warehouse_id" data-placeholder="Pilih gudang">
                    <option value="">Pilih gudang</option>
                    <?php foreach ($otherWarehouses as $otherWarehouse): ?>
                        <option value="<?= (int) $otherWarehouse['id'] ?>"><?= esc($otherWarehouse['code']) ?> — <?= esc($otherWarehouse['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0" id="chemicalStockQuantityLabel">Bahan Kimia dan Jumlah</label>
                    <button class="btn btn-falcon-default btn-sm" type="button" id="addChemicalMovementItem">
                        <span class="fas fa-plus me-1"></span>Tambah Kimia
                    </button>
                </div>
                <table class="table table-sm align-middle mb-0 w-100" id="chemicalMovementItemsTable">
                    <thead>
                        <tr>
                            <th>Bahan Kimia</th>
                            <th class="erp-col-15">Jumlah</th>
                            <th class="erp-col-12">Satuan</th>
                            <th class="erp-col-15">Kategori</th>
                            <th class="erp-col-15">Expired Date</th>
                            <th class="erp-col-15">Batch/Lot No.</th>
                            <th class="erp-col-1"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <template id="chemicalMovementItemTemplate">
                <tr>
                    <td>
                        <?php
                        $transactionChemicalAvailability = [];
                        foreach ($transactionChemicals as $availableChemical) {
                            $transactionChemicalAvailability[(string) $availableChemical['id']] = [
                                'quantity' => (string) $availableChemical['available_quantity'],
                                'unit' => (string) $availableChemical['unit'],
                            ];
                        }
                        ?>
                        <select class="form-select form-select-sm" name="items[__INDEX__][chemical_id]" required data-placeholder="Pilih bahan kimia" data-choices-html data-available-map="<?= esc(json_encode($transactionChemicalAvailability, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>">
                            <option value="">Pilih bahan kimia</option>
                            <?php foreach ($transactionChemicals as $chemical): ?>
                                <?php
                                $usageBadges = [];
                                $usageColors = ['primary', 'success', 'info', 'warning', 'danger', 'secondary'];
                                foreach (explode(',', (string) ($chemical['usage_tags'] ?? '')) as $usageTag) {
                                    $usageTag = trim($usageTag);
                                    if ($usageTag === '') {
                                        continue;
                                    }
                                    $tagHash = array_sum(unpack('C*', mb_strtolower($usageTag)) ?: []);
                                    $usageBadges[] = '<span class="badge badge-subtle-' . $usageColors[$tagHash % count($usageColors)] . '">'
                                        . esc($usageTag) . '</span>';
                                }
                                $availableQuantity = rtrim(rtrim(number_format((float) $chemical['available_quantity'], 3, ',', '.'), '0'), ',');
                                $availableLabel = '<span class="badge badge-subtle-success chemical-choice-available">Available: '
                                    . $availableQuantity . ' ' . esc($chemical['unit']) . '</span>';
                                $chemicalLabel = '<div class="chemical-choice-heading"><div class="chemical-choice-name">'
                                    . esc($chemical['trade_name']) . '</div>'
                                    . '<span class="chemical-choice-tags">' . implode('', $usageBadges) . '</span></div>'
                                    . '<div class="chemical-choice-details"><small class="chemical-choice-part-no">' . esc($chemical['part_no']) . '</small>'
                                    . $availableLabel . '</div>';
                                ?>
                                <option
                                    value="<?= (int) $chemical['id'] ?>"
                                    data-available-quantity="<?= esc($chemical['available_quantity']) ?>"
                                    data-available-unit="<?= esc($chemical['unit']) ?>"
                                    data-choices-label="<?= esc($chemicalLabel) ?>"
                                    data-choices-search="<?= esc($chemical['trade_name'] . ' ' . $chemical['part_no'] . ' ' . ($chemical['usage_tags'] ?? ''), 'attr') ?>"><?= esc($chemical['part_no'] . ' — ' . $chemical['trade_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" class="form-control" name="items[__INDEX__][quantity]" type="text" inputmode="decimal" maxlength="24" data-calculator data-calculator-precision="3" data-calculator-locale-format="false" required disabled placeholder="0.000" data-min-value="0.001">
                            <button class="btn btn-falcon-default" type="button" data-calculator-trigger aria-label="Buka kalkulator jumlah" title="Kalkulator" disabled>
                                <span class="fas fa-calculator" aria-hidden="true"></span>
                            </button>
                        </div>
                        <div class="text-danger fs-10 mt-1 d-none" data-quantity-feedback role="alert"></div>
                    </td>
                    <td>
                        <select class="form-select form-select-sm" name="items[__INDEX__][unit]" required data-choices-add-choices data-placeholder="Pilih atau ketik">
                            <option value="">Pilih atau ketik</option>
                            <?php foreach ($unitOptions as $unit): ?>
                                <option value="<?= esc($unit) ?>"><?= esc($unit) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select class="form-select form-select-sm" name="items[__INDEX__][usage_category]" required data-choices-add-choices data-placeholder="Pilih atau ketik">
                            <option value="">Pilih kategori</option>
                            <option value="Produksi">Produksi</option>
                            <option value="Litbang">Litbang</option>
                            <option value="Diminta">Diminta</option>
                            <option value="Diberikan">Diberikan</option>
                        </select>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <input class="form-control" name="items[__INDEX__][expired_date]" type="text" inputmode="none" autocomplete="off" placeholder="Pilih tanggal" data-expiry-datepicker data-default-months="<?= esc($defaultExpiryMonths) ?>">
                            <button class="btn btn-falcon-default" type="button" data-clear-expiry aria-label="Hapus expired date" title="Hapus">
                                <span class="fas fa-times" aria-hidden="true"></span>
                            </button>
                        </div>
                        <div class="form-text fs-10">Otomatis: +<?= esc($defaultExpiryMonths) ?> bulan</div>
                    </td>
                    <td>
                        <input class="form-control form-control-sm" name="items[__INDEX__][batch_number]" type="text" maxlength="100" placeholder="Batch/Lot No.">
                    </td>
                    <td><button class="btn btn-falcon-default btn-sm" type="button" data-remove-movement-item aria-label="Hapus baris"><span class="fas fa-trash-alt"></span></button></td>
                </tr>
            </template>
            <div>
                <label class="form-label" for="chemicalStockNote">Catatan</label>
                <textarea class="form-control" id="chemicalStockNote" name="note" rows="2" maxlength="2000"></textarea>
            </div>
            <div class="form-text mt-2" id="chemicalStockBatchHelp">Satu batch (maksimal 100 kimia) menggunakan jenis transaksi, tanggal, referensi, dan catatan yang sama. Semua baris disimpan bersama; jika satu baris gagal, seluruh batch dibatalkan. On Hand = Available + Allocated.</div>
            <div class="form-check form-switch mt-3" id="chemicalStockReopenFormGroup">
                <input class="form-check-input" id="chemicalStockReopenForm" name="reopen_form" type="checkbox" value="1">
                <label class="form-check-label" for="chemicalStockReopenForm">Tampilkan kembali form kosong setelah simpan</label>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-falcon-default" type="button" id="cancelChemicalStockMovementForm">Batal</button>
            <button class="btn btn-falcon-secondary" type="button" id="clearChemicalStockMovementForm"><span class="fas fa-eraser me-1"></span>Kosongkan Form</button>
            <button class="btn btn-primary" type="submit" id="submitChemicalStockMovement"><span class="fas fa-save me-1"></span>Simpan Transaksi</button>
        </div>
    </form>
</div>
    </div>
</div>

<?php if ($openingEditable): ?>
    <div class="modal fade" id="chemicalOpeningBalanceModal" tabindex="-1" aria-labelledby="chemicalOpeningBalanceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="<?= site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/opening-balances/store') ?>" method="POST">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title" id="chemicalOpeningBalanceModalLabel">Catat Saldo Awal</h5>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-body-secondary fs-10">Khusus periode pertama, masukkan saldo fisik yang tersedia dan saldo kimia yang sudah berada di formulasi (Allocated). Sistem menghitung On Hand = Available + Allocated. Periode berikutnya akan mengambil saldo akhir sebelumnya secara otomatis.</p>
                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label class="form-label" for="chemicalOpeningChemical">Bahan Kimia</label>
                                <select class="form-select" id="chemicalOpeningChemical" name="chemical_id" required data-placeholder="Pilih bahan kimia" data-choices-html>
                                    <option value="">Pilih bahan kimia</option>
                                    <?php foreach ($chemicals as $chemical): ?>
                                        <?php
                                        $usageBadges = [];
                                        $usageColors = ['primary', 'success', 'info', 'warning', 'danger', 'secondary'];
                                        foreach (explode(',', (string) ($chemical['usage_tags'] ?? '')) as $usageTag) {
                                            $usageTag = trim($usageTag);
                                            if ($usageTag === '') {
                                                continue;
                                            }
                                            $tagHash = array_sum(unpack('C*', mb_strtolower($usageTag)) ?: []);
                                            $usageBadges[] = '<span class="badge badge-subtle-' . $usageColors[$tagHash % count($usageColors)] . '">'
                                                . esc($usageTag) . '</span>';
                                        }
                                        $chemicalLabel = '<div class="chemical-choice-name">' . esc($chemical['trade_name']) . '</div>'
                                            . '<div class="chemical-choice-details"><small class="chemical-choice-part-no">' . esc($chemical['part_no']) . '</small>'
                                            . '<span class="chemical-choice-tags">' . implode('', $usageBadges) . '</span></div>';
                                        ?>
                                        <option
                                            value="<?= (int) $chemical['id'] ?>"
                                            data-choices-label="<?= esc($chemicalLabel) ?>"
                                            data-choices-search="<?= esc($chemical['trade_name'] . ' ' . $chemical['part_no'] . ' ' . ($chemical['usage_tags'] ?? ''), 'attr') ?>"><?= esc($chemical['part_no'] . ' — ' . $chemical['trade_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <label class="form-label" for="chemicalOpeningQuantity">Saldo Awal Available</label>
                                <div class="input-group">
                                    <input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" class="form-control" id="chemicalOpeningQuantity" name="quantity" type="text" inputmode="decimal" autocomplete="off" maxlength="24" placeholder="0.000" data-calculator required>
                                    <button class="btn btn-falcon-default" type="button" data-calculator-trigger="#chemicalOpeningQuantity" aria-label="Buka kalkulator saldo awal Available" title="Kalkulator">
                                        <span class="fas fa-calculator" aria-hidden="true"></span>
                                    </button>
                                </div>
                                <small class="text-body-secondary">Stok bebas / belum dialokasikan.</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="chemicalOpeningAllocatedQuantity">Saldo Awal Allocated</label>
                                <input title="Klik untuk membuka kalkulator" data-calculator-trim-trailing-zeros="true" data-calculator-locale-format="false" data-calculator-precision="3" data-calculator class="form-control" id="chemicalOpeningAllocatedQuantity" name="allocated_quantity" type="text" inputmode="decimal" autocomplete="off" maxlength="24" placeholder="0,000" value="0">
                                <small class="text-body-secondary">Kimia yang sudah berada di stok formulasi.</small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="chemicalOpeningUnit">Satuan</label>
                                <select class="form-select" id="chemicalOpeningUnit" name="unit" required data-choices-add-choices data-placeholder="Pilih atau ketik satuan">
                                    <option value="">Pilih atau ketik satuan</option>
                                    <?php foreach ($unitOptions as $unit): ?>
                                        <option value="<?= esc($unit) ?>"><?= esc($unit) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" id="chemicalOpeningReopenForm" name="reopen_form" type="checkbox" value="1">
                            <label class="form-check-label" for="chemicalOpeningReopenForm">Tampilkan kembali form kosong setelah simpan</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-falcon-default" type="button" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit"><span class="fas fa-save me-1"></span>Simpan Saldo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Konfigurasi Gudang Kimia -->
<div class="modal fade" id="chemicalWarehouseConfigModal" tabindex="-1" aria-labelledby="chemicalWarehouseConfigModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="chemicalWarehouseConfigModalLabel">Konfigurasi Gudang Kimia</h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="chemicalWarehouseConfigForm" method="post" action="<?= site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/config') ?>">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="defaultExpiryMonths">Default Expired Date (Bulan) <span class="text-danger">*</span></label>
                        <input class="form-control" id="defaultExpiryMonths" name="default_expiry_months" type="number" min="1" max="120" placeholder="Contoh: 6" required>
                        <small class="text-body-secondary d-block mt-1">Jumlah bulan dari tanggal transaksi yang akan digunakan untuk menghitung tanggal kadaluwarsa otomatis.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-falcon-default" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" type="submit"><span class="fas fa-save me-1"></span>Simpan Konfigurasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function() {
        var configModal = document.getElementById('chemicalWarehouseConfigModal');
        if (configModal) {
            configModal.addEventListener('show.bs.modal', function() {
                fetch('<?= site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/config') ?>', {
                        method: 'GET'
                    })
                    .then(function(response) {
                        return response.json();
                    })
                    .then(function(data) {
                        if (data.success) {
                            document.getElementById('defaultExpiryMonths').value = data.config.default_expiry_months || 6;
                        }
                    })
                    .catch(function(error) {
                        console.error('Error loading config:', error);
                    });
            });

            document.getElementById('chemicalWarehouseConfigForm').addEventListener('submit', function(e) {
                e.preventDefault();
                var submitButton = this.querySelector('button[type="submit"]');
                var originalText = submitButton.innerHTML;
                submitButton.disabled = true;
                submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';

                var formData = new FormData(this);
                fetch(this.action, {
                        method: 'POST',
                        body: formData
                    })
                    .then(function(response) {
                        return response.json();
                    })
                    .then(function(data) {
                        submitButton.disabled = false;
                        submitButton.innerHTML = originalText;

                        if (data.success) {
                            window.ERPToast.success(data.message);
                            bootstrap.Modal.getInstance(configModal).hide();
                        } else {
                            window.ERPToast.error(data.message || 'Gagal menyimpan konfigurasi');
                        }
                    })
                    .catch(function(error) {
                        console.error('Error:', error);
                        submitButton.disabled = false;
                        submitButton.innerHTML = originalText;
                        window.ERPToast.error('Terjadi kesalahan saat menyimpan konfigurasi');
                    });
            });
        }
    })();
</script>

</div>
<?= $this->endSection() ?>


<?= $this->section('scripts') ?>
<script>
    (function() {
        var reopenForm = <?= json_encode($reopenForm, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        if (reopenForm) {
            var currentUrl = new URL(window.location.href);
            currentUrl.searchParams.delete('reopen_form');
            window.history.replaceState(null, '', currentUrl.pathname + currentUrl.search + currentUrl.hash);

            if (reopenForm === 'opening') {
                var openingModal = document.getElementById('chemicalOpeningBalanceModal');
                if (openingModal && window.bootstrap) {
                    window.bootstrap.Modal.getOrCreateInstance(openingModal).show();
                }
            }
        }

        var movementForm = document.getElementById('chemicalStockMovementForm');
        var movementModalEl = document.getElementById('chemicalStockMovementModal');
        var movementFormToggle = document.getElementById('toggleChemicalStockMovementForm');
        var movementFormToggleLabel = document.getElementById('toggleChemicalStockMovementFormLabel');
        var movementModal = movementModalEl && window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(movementModalEl) : null;

        function setMovementFormOpen(isOpen) {
            if (!movementModal || !movementFormToggle) {
                return;
            }
            if (movementFormToggle) {
                movementFormToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }
            if (movementFormToggleLabel) {
                movementFormToggleLabel.textContent = isOpen ? 'Tutup Form' : 'Catat Stok';
            }
            isOpen ? movementModal.show() : movementModal.hide();
        }
        if (movementFormToggle) {
            movementFormToggle.addEventListener('click', function() {
                setMovementFormOpen(true);
            });
        }
        if (movementModalEl) {
            movementModalEl.addEventListener('hidden.bs.modal', function() {
                if (movementFormToggle) {
                    movementFormToggle.setAttribute('aria-expanded', 'false');
                }
                if (movementFormToggleLabel) {
                    movementFormToggleLabel.textContent = 'Catat Stok';
                }
            });
        }
        if (<?= json_encode($reopenForm === 'movement') ?>) {
            setMovementFormOpen(true);
        }
        // Tab yang tadinya tersembunyi: sesuaikan lebar kolom DataTables saat ditampilkan.
        document.querySelectorAll('#chemicalStockTabsCard [data-bs-toggle="tab"]').forEach(function(tab) {
            tab.addEventListener('shown.bs.tab', function() {
                if (window.jQuery && window.jQuery.fn.dataTable) {
                    window.jQuery.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
                }
            });
        });
        ['closeChemicalStockMovementForm', 'cancelChemicalStockMovementForm'].forEach(function(id) {
            var closeButton = document.getElementById(id);
            if (closeButton) {
                closeButton.addEventListener('click', function() {
                    setMovementFormOpen(false);
                });
            }
        });

        var clearFormButton = document.getElementById('clearChemicalStockMovementForm');
        if (clearFormButton) {
            clearFormButton.addEventListener('click', function() {
                ERPConfirm.ask({
                    title: 'Kosongkan form?',
                    message: 'Semua data yang belum disimpan akan hilang.',
                    okText: 'Kosongkan',
                    variant: 'warning'
                }).then(function(yes) {
                    if (!yes) {
                        return;
                    }

                    var form = clearFormButton.closest('form');
                    form.reset();

                    // Clear all Choices.js select
                    if (window.ERPChoices) {
                        form.querySelectorAll('select').forEach(function(select) {
                            window.ERPChoices.setValues(select, '');
                        });
                    }

                    // Clear table rows - keep one empty row
                    var tbody = form.querySelector('#chemicalMovementItemsTable tbody');
                    if (tbody) {
                        var rows = tbody.querySelectorAll('tr');
                        rows.forEach(function(row, idx) {
                            if (idx === 0) {
                                row.querySelectorAll('input, textarea').forEach(function(inp) {
                                    inp.value = '';
                                });
                                row.querySelectorAll('select').forEach(function(sel) {
                                    if (window.ERPChoices) window.ERPChoices.setValues(sel, '');
                                    else sel.value = '';
                                });
                            } else {
                                row.remove();
                            }
                        });
                    }

                    validateMovementQuantities();
                });
            });
        }

        if (reopenForm === 'movement') {
            setMovementFormOpen(true);
        }

        var offset = $('.navbar-top').outerHeight() || 0;
        var numberColumn = {
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-center',
            render: function(data, type, row, meta) {
                return meta.row + meta.settings._iDisplayStart + 1;
            }
        };
        var pagingLanguage = {
            emptyTable: 'Belum ada data',
            zeroRecords: 'Tidak ada data yang cocok',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_-_END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(disaring dari _MAX_ data)',
            paginate: {
                first: '«',
                previous: '‹',
                next: '›',
                last: '»'
            }
        };
        var pageSize = {
            pageLength: 100,
            lengthMenu: [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, 'Semua']
            ]
        };
        var movementType = document.getElementById('chemicalStockMovementType');
        var counterpartGroup = document.getElementById('chemicalStockCounterpartGroup');
        var counterpartSelect = document.getElementById('chemicalStockCounterpartWarehouse');
        var purposeGroup = document.getElementById('chemicalStockPurposeGroup');
        var purposeSelect = document.getElementById('chemicalStockPurpose');
        var adjustmentReasonGroup = document.getElementById('chemicalStockAdjustmentReasonGroup');
        var adjustmentReasonSelect = document.getElementById('chemicalStockAdjustmentReason');
        var transactionDateInput = document.getElementById('chemicalStockTransactionDate');
        var referenceInput = document.getElementById('chemicalStockReference');
        var quantityLabel = document.getElementById('chemicalStockQuantityLabel');
        var movementFormElement = movementForm ? movementForm.querySelector('form') : null;
        var movementEditButtons = [
            document.getElementById('cancelChemicalStockMovementEdit')
        ];

        function quantityToMilli(value, isAvailable) {
            var normalized = String(value || '').trim().replace(/\s/g, '');
            if (!normalized) {
                return null;
            }
            if (!isAvailable) {
                if (normalized.indexOf(',') !== -1 && normalized.indexOf('.') !== -1) {
                    if (!/^(?:\d+|\d{1,3}(?:\.\d{3})+),\d{1,3}$/.test(normalized)) {
                        return null;
                    }
                    normalized = normalized.replace(/\./g, '').replace(',', '.');
                } else if (normalized.indexOf(',') !== -1) {
                    if (!/^\d+,\d{1,3}$/.test(normalized)) {
                        return null;
                    }
                    normalized = normalized.replace(',', '.');
                } else if (/^\d{1,3}(?:\.\d{3})+$/.test(normalized)) {
                    normalized = normalized.replace(/\./g, '');
                }
            }
            if (!/^\d{1,15}(?:\.\d{1,3})?$/.test(normalized)) {
                return null;
            }
            var quantity = Number(normalized);
            return Number.isFinite(quantity) ? Math.round(quantity * 1000) : null;
        }

        function quantityForInput(value) {
            var match = String(value || '').trim().match(/^(\d+)(?:\.(\d{1,3}))?$/);
            if (!match) {
                return String(value || '').trim();
            }
            var decimals = (match[2] || '').replace(/0+$/, '');
            return match[1] + (decimals ? ',' + decimals : '');
        }

        function validateMovementQuantities() {
            if (!movementItemsBody || !movementType) {
                return true;
            }
            var isOutgoing = ['out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return'].indexOf(movementType.value) !== -1;
            var valid = true;
            movementItemsBody.querySelectorAll('tr').forEach(function(row) {
                var quantityInput = row.querySelector('[name$="[quantity]"]');
                var chemicalSelect = row.querySelector('[name$="[chemical_id]"]');
                var feedback = row.querySelector('[data-quantity-feedback]');
                quantityInput.setCustomValidity('');
                feedback.textContent = '';
                feedback.classList.add('d-none');
                quantityInput.removeAttribute('aria-invalid');

                var chemicalSelected = chemicalSelect.value.trim() !== '';
                var quantityValue = quantityInput.value.trim();

                // Check if chemical is selected but quantity is empty
                if (chemicalSelected && !quantityValue) {
                    var emptyQuantityMessage = 'Jumlah wajib diisi karena bahan kimia sudah dipilih.';
                    quantityInput.setCustomValidity(emptyQuantityMessage);
                    quantityInput.setAttribute('aria-invalid', 'true');
                    feedback.textContent = emptyQuantityMessage;
                    feedback.classList.remove('d-none');
                    valid = false;
                    return;
                }

                if (!quantityValue) {
                    return;
                }

                var requestedMilli = quantityToMilli(quantityValue, false);
                if (requestedMilli === null || requestedMilli <= 0) {
                    var invalidQuantityMessage = 'Jumlah harus berupa angka positif dengan maksimal 3 desimal (contoh: 10 atau 10,5 atau 10.500,25).';
                    quantityInput.setCustomValidity(invalidQuantityMessage);
                    quantityInput.setAttribute('aria-invalid', 'true');
                    feedback.textContent = invalidQuantityMessage;
                    feedback.classList.remove('d-none');
                    valid = false;
                    return;
                }

                if (!isOutgoing || !chemicalSelect.value) {
                    return;
                }

                var availableByChemical;
                try {
                    availableByChemical = JSON.parse(chemicalSelect.dataset.availableMap || '{}');
                } catch (error) {
                    console.error('Unable to parse chemical availability data.', error);
                    availableByChemical = null;
                }

                var selectedChemicalAvailability = availableByChemical && availableByChemical[chemicalSelect.value];
                var availableMilli = selectedChemicalAvailability ?
                    quantityToMilli(selectedChemicalAvailability.quantity, true) :
                    null;

                if (availableMilli === null) {
                    var unavailableMessage = 'Informasi Available untuk bahan kimia ini tidak tersedia.';
                    quantityInput.setCustomValidity(unavailableMessage);
                    quantityInput.setAttribute('aria-invalid', 'true');
                    feedback.textContent = unavailableMessage;
                    feedback.classList.remove('d-none');
                    valid = false;
                    return;
                }

                if (requestedMilli <= availableMilli) {
                    return;
                }

                var availableLabel = Number(selectedChemicalAvailability.quantity).toLocaleString('id-ID', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 3
                });
                var message = 'Jumlah melebihi Available (' + availableLabel + ' ' + selectedChemicalAvailability.unit + '). Stok tidak mencukupi.';
                quantityInput.setCustomValidity(message);
                quantityInput.setAttribute('aria-invalid', 'true');
                feedback.textContent = message;
                feedback.classList.remove('d-none');
                valid = false;
            });
            return valid;
        }
        if (transactionDateInput && window.flatpickr && !transactionDateInput._flatpickr) {
            window.flatpickr(transactionDateInput, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                allowInput: true,
                disableMobile: true,
                minDate: transactionDateInput.dataset.minDate || null,
                maxDate: transactionDateInput.dataset.maxDate || null,
                defaultDate: transactionDateInput.value || null,
                appendTo: document.body,
                onReady: function(selectedDates, dateString, instance) {
                    instance.calendarContainer.classList.add('chemical-stock-date-picker');
                }
            });
        }

        function syncMovementFields() {
            if (!movementType) {
                return;
            }
            var type = movementType.value;
            var isTransfer = type === 'transfer_in' || type === 'transfer_out';
            var isExternal = type === 'external_in' || type === 'external_out';
            var isAdjustment = type === 'adjust_in' || type === 'adjust_out';
            counterpartGroup.classList.toggle('d-none', !isTransfer);
            counterpartSelect.required = isTransfer;
            purposeGroup.classList.toggle('d-none', !isExternal);
            if (window.ERPChoices) {
                window.ERPChoices.setDisabled(purposeSelect, !isExternal);
            } else {
                purposeSelect.disabled = !isExternal;
            }
            purposeSelect.required = isExternal;
            adjustmentReasonGroup.classList.toggle('d-none', !isAdjustment);
            if (window.ERPChoices) {
                window.ERPChoices.setDisabled(adjustmentReasonSelect, !isAdjustment);
            } else {
                adjustmentReasonSelect.disabled = !isAdjustment;
            }
            adjustmentReasonSelect.required = isAdjustment;
            referenceInput.required = false;
            quantityLabel.textContent = type === 'adjust_in' || type === 'adjust_out' ?
                'Bahan Kimia dan Selisih Penyesuaian' :
                'Bahan Kimia dan Jumlah';
            validateMovementQuantities();
        }
        if (movementType) {
            movementType.addEventListener('change', syncMovementFields);
            syncMovementFields();
        }

        var movementItemsBody = document.querySelector('#chemicalMovementItemsTable tbody');
        var movementItemTemplate = document.getElementById('chemicalMovementItemTemplate');
        var movementItemIndex = 0;

        function addMovementItem() {
            if (!movementItemsBody || !movementItemTemplate) {
                return;
            }
            var row = movementItemTemplate.content.firstElementChild.cloneNode(true);
            row.querySelectorAll('[name]').forEach(function(field) {
                field.name = field.name.replace(/__INDEX__/g, String(movementItemIndex));
                field.id = 'chemicalMovementItem' + movementItemIndex + field.name.match(/\[([^\]]+)\]$/)[1];
            });
            var quantityInput = row.querySelector('[name$="[quantity]"]');
            var calculatorButton = row.querySelector('[data-calculator-trigger]');
            row.querySelector('[data-calculator-trigger]').setAttribute('data-calculator-trigger', '#' + quantityInput.id);

            function syncQuantityAvailability() {
                var enabled = Boolean(row.querySelector('[name$="[chemical_id]"]').value);
                quantityInput.disabled = !enabled;
                calculatorButton.disabled = !enabled;
                if (!enabled) {
                    quantityInput.value = '';
                }
            }
            movementItemIndex += 1;
            movementItemsBody.appendChild(row);
            if (window.ERPChoices) {
                window.ERPChoices.init(row);
            }
            var chemicalSelect = row.querySelector('[name$="[chemical_id]"]');
            chemicalSelect.addEventListener('change', function() {
                syncQuantityAvailability();
                validateMovementQuantities();
            });
            syncQuantityAvailability();
            validateMovementQuantities();
        }

        function setMovementEditMode(isEditing, movement) {
            if (!movementForm || !movementFormElement || !movementItemsBody) {
                return;
            }
            var typeGroup = document.getElementById('chemicalStockMovementTypeGroup');
            var dateGroup = document.getElementById('chemicalStockTransactionDateGroup');
            var addItemButton = document.getElementById('addChemicalMovementItem');
            var clearButton = document.getElementById('clearChemicalStockMovementForm');
            var batchHelp = document.getElementById('chemicalStockBatchHelp');
            var reopenGroup = document.getElementById('chemicalStockReopenFormGroup');
            var submitButton = document.getElementById('submitChemicalStockMovement');
            var formTitle = document.getElementById('chemicalStockMovementFormTitle');
            var closeButton = document.getElementById('closeChemicalStockMovementForm');
            var cancelFormButton = document.getElementById('cancelChemicalStockMovementForm');

            movementForm.dataset.editing = isEditing ? 'true' : 'false';
            movementFormElement.action = isEditing ?
                movementForm.dataset.movementUrl + '/' + encodeURIComponent(movement.id) :
                movementForm.dataset.createAction;
            formTitle.textContent = isEditing ? 'Edit Stok' : 'Catat Stok';
            submitButton.innerHTML = isEditing ?
                '<span class="fas fa-save me-1"></span>Simpan Perubahan' :
                '<span class="fas fa-save me-1"></span>Simpan Transaksi';

            [addItemButton, clearButton, batchHelp, reopenGroup, closeButton, cancelFormButton].forEach(function(element) {
                if (element) {
                    element.classList.toggle('d-none', isEditing);
                }
            });
            movementEditButtons.forEach(function(button) {
                if (button) {
                    button.classList.toggle('d-none', !isEditing);
                }
            });
            typeGroup.classList.remove('d-none');
            dateGroup.classList.remove('d-none');
            movementType.disabled = isEditing;
            transactionDateInput.disabled = isEditing;
            if (window.ERPChoices) {
                window.ERPChoices.setDisabled(counterpartSelect, isEditing);
            } else {
                counterpartSelect.disabled = isEditing;
            }
            if (transactionDateInput._flatpickr) {
                if (isEditing) {
                    transactionDateInput._flatpickr._input.disabled = true;
                } else {
                    transactionDateInput._flatpickr._input.disabled = false;
                }
            }

            var row = movementItemsBody.querySelector('tr');
            if (row) {
                var chemicalSelect = row.querySelector('[name$="[chemical_id]"]');
                var quantityInput = row.querySelector('[name$="[quantity]"]');
                var unitSelect = row.querySelector('[name$="[unit]"]');
                var categorySelect = row.querySelector('[name$="[usage_category]"]');
                var removeButton = row.querySelector('[data-remove-movement-item]');
                chemicalSelect.disabled = isEditing;
                unitSelect.disabled = isEditing;
                categorySelect.required = !isEditing;
                if (window.ERPChoices) {
                    window.ERPChoices.setDisabled(chemicalSelect, isEditing);
                    window.ERPChoices.setDisabled(unitSelect, isEditing);
                }
                if (removeButton) {
                    removeButton.classList.toggle('d-none', isEditing);
                }
                quantityInput.disabled = false;
                row.querySelector('[data-calculator-trigger]').disabled = false;
            }
        }

        function resetMovementEdit() {
            if (!movementFormElement || !movementItemsBody) {
                return;
            }
            movementFormElement.reset();
            movementItemsBody.querySelectorAll('tr').forEach(function(row) {
                row.querySelectorAll('input').forEach(function(input) {
                    if (input._flatpickr) {
                        input._flatpickr.destroy();
                    }
                });
            });
            movementItemsBody.replaceChildren();
            movementItemIndex = 0;
            addMovementItem();
            if (window.ERPChoices) {
                window.ERPChoices.setValues(movementType, 'big_warehouse_in');
                window.ERPChoices.setValues(counterpartSelect, '');
                window.ERPChoices.setValues(purposeSelect, '');
                window.ERPChoices.setValues(adjustmentReasonSelect, '');
            }
            if (transactionDateInput._flatpickr) {
                transactionDateInput._flatpickr.setDate(transactionDateInput.defaultValue || '', false, 'Y-m-d');
            }
            setMovementEditMode(false);
            syncMovementFields();
            validateMovementQuantities();
        }

        function editMovement(movement) {
            if (!movementForm || !movementItemsBody || !movementFormElement) {
                return;
            }
            var rows = Array.prototype.slice.call(movementItemsBody.querySelectorAll('tr'));
            rows.slice(1).forEach(function(row) {
                row.querySelectorAll('input').forEach(function(input) {
                    if (input._flatpickr) {
                        input._flatpickr.destroy();
                    }
                });
                row.remove();
            });
            var row = movementItemsBody.querySelector('tr');
            if (!row) {
                addMovementItem();
                row = movementItemsBody.querySelector('tr');
            }

            var chemicalSelect = row.querySelector('[name$="[chemical_id]"]');
            var quantityInput = row.querySelector('[name$="[quantity]"]');
            var unitSelect = row.querySelector('[name$="[unit]"]');
            var categorySelect = row.querySelector('[name$="[usage_category]"]');
            var expiryInput = row.querySelector('[name$="[expired_date]"]');
            var batchInput = row.querySelector('[name$="[batch_number]"]');
            if (!chemicalSelect.dataset.originalAvailableMap) {
                chemicalSelect.dataset.originalAvailableMap = chemicalSelect.dataset.availableMap || '{}';
            }
            chemicalSelect.dataset.availableMap = chemicalSelect.dataset.originalAvailableMap;
            chemicalSelect.disabled = false;
            unitSelect.disabled = false;
            if (window.ERPChoices) {
                window.ERPChoices.setDisabled(chemicalSelect, false);
                window.ERPChoices.setDisabled(unitSelect, false);
                window.ERPChoices.setValues(chemicalSelect, String(movement.chemical_id));
                window.ERPChoices.setValues(unitSelect, movement.unit);
                window.ERPChoices.setChoice(categorySelect, movement.usage_category || '');
                window.ERPChoices.setValues(categorySelect, movement.usage_category || '');
            } else {
                chemicalSelect.value = String(movement.chemical_id);
                unitSelect.value = movement.unit;
                categorySelect.value = movement.usage_category || '';
            }
            chemicalSelect.dispatchEvent(new Event('change', {
                bubbles: true
            }));
            quantityInput.value = quantityForInput(movement.quantity);
            if (expiryInput._flatpickr) {
                expiryInput._flatpickr.setDate(movement.expired_date || '', false, 'Y-m-d');
            } else {
                expiryInput.value = movement.expired_date || '';
            }
            batchInput.value = movement.batch_number || '';
            referenceInput.value = movement.reference || '';
            document.getElementById('chemicalStockNote').value = movement.note || '';
            var typeOption = Array.prototype.find.call(movementType.options, function(option) {
                return option.value === movement.movement_type;
            });
            if (!typeOption && window.ERPChoices) {
                window.ERPChoices.setChoice(movementType, movement.movement_type);
            }
            if (typeOption) {
                if (window.ERPChoices) {
                    window.ERPChoices.setValues(movementType, movement.movement_type);
                } else {
                    movementType.value = movement.movement_type;
                }
            } else if (window.ERPChoices) {
                window.ERPChoices.setValues(movementType, movement.movement_type);
            } else {
                var movementTypeOption = document.createElement('option');
                movementTypeOption.value = movement.movement_type;
                movementTypeOption.textContent = movement.movement_type;
                movementType.appendChild(movementTypeOption);
                movementType.value = movement.movement_type;
            }
            var transactionDate = String(movement.created_at || '').slice(0, 10);
            if (transactionDateInput._flatpickr) {
                transactionDateInput._flatpickr.setDate(transactionDate, false, 'Y-m-d');
            } else {
                transactionDateInput.value = transactionDate;
            }
            if (window.ERPChoices) {
                window.ERPChoices.setValues(counterpartSelect, movement.counterpart_warehouse_id || '');
                window.ERPChoices.setValues(purposeSelect, movement.movement_purpose || '');
                window.ERPChoices.setValues(adjustmentReasonSelect, movement.movement_purpose || '');
            }
            syncMovementFields();
            if (['out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return'].indexOf(movement.movement_type) !== -1) {
                try {
                    var availability = JSON.parse(chemicalSelect.dataset.availableMap || '{}');
                    var current = availability[String(movement.chemical_id)];
                    if (current) {
                        var restoredMilli = quantityToMilli(current.quantity, true) + quantityToMilli(movement.quantity, true);
                        current.quantity = (restoredMilli / 1000).toFixed(3);
                        chemicalSelect.dataset.availableMap = JSON.stringify(availability);
                    }
                } catch (error) {
                    console.error('Unable to adjust availability for editing the existing movement.', error);
                }
            }

            setMovementEditMode(true, movement);
            if (movementFormToggle) {
                movementForm.classList.remove('d-none');
                movementFormToggle.setAttribute('aria-expanded', 'true');
                movementFormToggleLabel.textContent = 'Tutup Form';
            }
            movementForm.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
            quantityInput.focus({
                preventScroll: true
            });
            validateMovementQuantities();
        }

        if (window.erpChemicalMovementEditHandler) {
            document.removeEventListener('click', window.erpChemicalMovementEditHandler);
        }
        window.erpChemicalMovementEditHandler = function(event) {
            var editButton = event.target.closest && event.target.closest('[data-edit-movement]');
            if (!editButton || !movementForm) {
                return;
            }
            var movementId = editButton.dataset.editMovement;
            fetch(movementForm.dataset.movementUrl + '/' + encodeURIComponent(movementId), {
                    credentials: 'same-origin'
                })
                .then(function(response) {
                    if (!response.ok) {
                        throw new Error('Gagal memuat data transaksi.');
                    }
                    return response.json();
                })
                .then(function(data) {
                    if (!data.success) {
                        throw new Error(data.message || 'Gagal memuat data transaksi.');
                    }
                    if (!movementForm.isConnected) {
                        return;
                    }
                    editMovement(data.movement);
                })
                .catch(function(error) {
                    console.error('Unable to load chemical stock movement.', error);
                    if (window.ERPToast) {
                        window.ERPToast.error(error.message);
                    }
                });
        };
        document.addEventListener('click', window.erpChemicalMovementEditHandler);
        movementEditButtons.forEach(function(button) {
            if (button) {
                button.addEventListener('click', resetMovementEdit);
            }
        });
        if (movementItemsBody) {
            document.getElementById('addChemicalMovementItem').addEventListener('click', addMovementItem);
            movementItemsBody.addEventListener('input', function(event) {
                if (event.target.matches('[name$="[quantity]"]')) {
                    validateMovementQuantities();
                }
            });
            movementItemsBody.addEventListener('change', function(event) {
                if (event.target.matches('[name$="[chemical_id]"]')) {
                    validateMovementQuantities();
                }
            });
            movementItemsBody.closest('form').addEventListener('submit', function(event) {
                if (!validateMovementQuantities()) {
                    event.preventDefault();
                    movementItemsBody.querySelector('[aria-invalid="true"]').reportValidity();
                }
            });
            movementItemsBody.addEventListener('click', function(event) {
                var removeButton = event.target.closest('[data-remove-movement-item]');
                if (!removeButton) {
                    return;
                }
                var row = removeButton.closest('tr');
                if (movementItemsBody.querySelectorAll('tr').length === 1) {
                    row.querySelectorAll('input').forEach(function(input) {
                        input.value = '';
                    });
                    row.querySelectorAll('select').forEach(function(select) {
                        if (window.ERPChoices) {
                            window.ERPChoices.setValues(select, '');
                        } else {
                            select.value = '';
                        }
                    });
                    row.querySelector('[name$="[quantity]"]').disabled = true;
                    row.querySelector('[data-calculator-trigger]').disabled = true;
                    validateMovementQuantities();
                } else {
                    row.remove();
                    validateMovementQuantities();
                }
            });

            // Handle expired date with auto-calculation
            movementItemsBody.addEventListener('click', function(event) {
                var clearButton = event.target.closest('[data-clear-expiry]');
                if (!clearButton) {
                    return;
                }
                var row = clearButton.closest('tr');
                var expiredInput = row.querySelector('[name$="[expired_date]"]');
                if (expiredInput) {
                    expiredInput.value = '';
                    if (expiredInput._flatpickr) {
                        expiredInput._flatpickr.clear();
                    }
                }
            });

            // Initialize flatpickr for expired date fields in new rows
            var originalAppendChild = movementItemsBody.appendChild;
            movementItemsBody.appendChild = function(node) {
                originalAppendChild.call(movementItemsBody, node);
                initializeExpiredDatePicker(node);
            };

            function initializeExpiredDatePicker(rowElement) {
                var expiredInput = rowElement.querySelector('[name$="[expired_date]"][data-expiry-datepicker]');
                if (!expiredInput || expiredInput._flatpickr) {
                    return;
                }

                var defaultMonths = parseInt(expiredInput.dataset.defaultMonths) || 6;
                var transactionDate = transactionDateInput && transactionDateInput.value ?
                    new Date(transactionDateInput.value + 'T00:00:00') :
                    new Date();

                // Calculate default expired date (transaction date + X months)
                var defaultExpiredDate = new Date(transactionDate);
                defaultExpiredDate.setMonth(defaultExpiredDate.getMonth() + defaultMonths);

                if (window.flatpickr) {
                    window.flatpickr(expiredInput, {
                        dateFormat: 'Y-m-d',
                        altInput: true,
                        altFormat: 'd/m/Y',
                        allowInput: true,
                        disableMobile: true,
                        minDate: transactionDate || null,
                        defaultDate: defaultExpiredDate,
                        appendTo: document.body,
                        onOpen: function(selectedDates, dateString, instance) {
                            instance.calendarContainer.classList.add('chemical-expired-date-picker');
                        }
                    });
                }
            }

            // Re-calculate expired dates when transaction date changes
            if (transactionDateInput) {
                transactionDateInput.addEventListener('change', function() {
                    var transactionDate = this.value ? new Date(this.value + 'T00:00:00') : new Date();
                    movementItemsBody.querySelectorAll('tr').forEach(function(row) {
                        var expiredInput = row.querySelector('[name$="[expired_date]"]');
                        if (expiredInput && !expiredInput.value) {
                            var defaultMonths = parseInt(expiredInput.dataset.defaultMonths) || 6;
                            var defaultExpiredDate = new Date(transactionDate);
                            defaultExpiredDate.setMonth(defaultExpiredDate.getMonth() + defaultMonths);

                            if (expiredInput._flatpickr) {
                                expiredInput._flatpickr.setDate(defaultExpiredDate, true);
                            } else {
                                expiredInput.value = defaultExpiredDate.toISOString().split('T')[0];
                            }
                        }
                    });
                });
            }

            addMovementItem();
        }

        var openingQuantity = document.getElementById('chemicalOpeningQuantity');
        var openingUnit = document.getElementById('chemicalOpeningUnit');
        var openingChemical = document.getElementById('chemicalOpeningChemical');
        var openingInitialData = <?= json_encode($openingInitialData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        function loadOpeningDataForChemical() {
            var details = openingInitialData[openingChemical.value] || null;
            openingQuantity.value = details ? details.available : '';
            if (window.ERPChoices) {
                window.ERPChoices.setValues(openingUnit, details ? details.unit : '');
            } else {
                openingUnit.value = details ? details.unit : '';
            }
        }
        if (openingChemical) {
            openingChemical.addEventListener('change', loadOpeningDataForChemical);
        }

        var stockTable = $('#chemicalWarehouseStockTable');
        if (stockTable.length) {
            stockTable.DataTable({
                processing: false,
                serverSide: true,
                ajax: {
                    url: '<?= site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/stock/datatable') ?>',
                    type: 'POST'
                },
                columns: [
                    numberColumn,
                    {
                        data: 'part_no',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'trade_name',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'unit',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'opening_available_quantity',
                        className: 'text-end',
                        render: function(value, type) {
                            if (type !== 'display') {
                                return value;
                            }
                            return Number(value).toLocaleString('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 3
                            });
                        }
                    },
                    {
                        data: 'opening_quantity',
                        className: 'text-end',
                        render: function(value, type) {
                            if (type !== 'display') {
                                return value;
                            }
                            return Number(value).toLocaleString('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 3
                            });
                        }
                    },
                    {
                        data: 'total_incoming',
                        className: 'text-end',
                        render: function(value, type) {
                            if (type !== 'display') {
                                return value;
                            }
                            var quantity = Number(value) || 0;
                            var formatted = quantity.toLocaleString('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 3
                            });
                            return quantity === 0 ? formatted : '<span class="text-success">+' + formatted + '</span>';
                        }
                    },
                    {
                        data: 'total_outgoing',
                        className: 'text-end',
                        render: function(value, type) {
                            if (type !== 'display') {
                                return value;
                            }
                            var quantity = Number(value) || 0;
                            var formatted = quantity.toLocaleString('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 3
                            });
                            return quantity === 0 ? formatted : '<span class="text-danger">-' + formatted + '</span>';
                        }
                    },
                    {
                        data: 'allocated_quantity',
                        className: 'text-end',
                        render: function(value, type) {
                            if (type !== 'display') {
                                return value;
                            }
                            return Number(value).toLocaleString('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 3
                            });
                        }
                    },
                    {
                        data: 'available_quantity',
                        className: 'text-end',
                        render: function(value, type) {
                            if (type !== 'display') {
                                return value;
                            }
                            return Number(value).toLocaleString('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 3
                            });
                        }
                    },
                    {
                        data: 'on_hand_quantity',
                        className: 'text-end',
                        render: function(value, type) {
                            if (type !== 'display') {
                                return value;
                            }
                            return Number(value).toLocaleString('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 3
                            });
                        }
                    }
                ],
                autoWidth: false,
                fixedHeader: {
                    header: true,
                    headerOffset: offset
                },
                order: [
                    [2, 'asc']
                ],
                pageLength: pageSize.pageLength,
                lengthMenu: pageSize.lengthMenu,
                language: Object.assign({}, pagingLanguage, {
                    emptyTable: 'Belum ada stok di gudang ini'
                })
            });
        }

        var movementsTable = $('#chemicalStockMovementsTable');
        if (movementsTable.length) {
            movementsTable.DataTable({
                processing: false,
                serverSide: true,
                ajax: {
                    url: '<?= site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/movements/datatable') ?>',
                    type: 'POST'
                },
                columns: [
                    numberColumn,
                    {
                        data: 'created_at',
                        render: function(value, type) {
                            if (type !== 'display' || !value) {
                                return value || '';
                            }
                            var date = new Date(value.replace(' ', 'T'));
                            return date.toLocaleString('id-ID');
                        }
                    },
                    {
                        data: 'part_no',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'trade_name',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'movement_type',
                        render: function(value, type, row) {
                            if (type !== 'display') {
                                return value;
                            }
                            var labels = {
                                opening: ['primary', 'Saldo Awal'],
                                opening_allocate: ['info', 'Allocated dibawa'],
                                in: ['success', 'Masuk'],
                                out: ['warning', 'Keluar'],
                                external_in: ['success', 'Penerimaan eksternal'],
                                external_out: ['warning', 'Pengeluaran eksternal'],
                                big_warehouse_in: ['success', 'Stok masuk dari gudang besar'],
                                big_warehouse_return: ['warning', 'Pengembalian ke gudang besar'],
                                transfer_in: ['success', 'Transfer masuk'],
                                transfer_out: ['warning', 'Transfer keluar'],
                                allocate: ['info', 'Alokasi'],
                                release: ['secondary', 'Pengembalian allocated'],
                                adjust_in: ['success', 'Adjustment bertambah'],
                                adjust_out: ['warning', 'Adjustment berkurang']
                            };
                            var movement = labels[value] || ['secondary', value];
                            var movementLabel = $('<div>').text(movement[1]).html();
                            var result = '<span class="badge badge-subtle-' + movement[0] + '">' + movementLabel + '</span>';
                            if (row.movement_purpose) {
                                var purposeLabels = {
                                    loan: 'Pinjaman',
                                    sample: 'Sample',
                                    Diminta: 'Diminta',
                                    Diberikan: 'Diberikan',
                                    stock_count: 'Hasil stock opname',
                                    data_correction: 'Koreksi kesalahan pencatatan',
                                    damaged: 'Barang rusak',
                                    expired: 'Barang kedaluwarsa',
                                    other: 'Lainnya'
                                };
                                var purposeLabel = $('<div>').text(purposeLabels[row.movement_purpose] || row.movement_purpose).html();
                                result += ' <span class="badge badge-subtle-secondary">' + purposeLabel + '</span>';
                            }
                            if (row.counterpart_warehouse_name) {
                                result += '<div class="fs-10 text-body-secondary">' + $('<div>').text(row.counterpart_warehouse_name).html() + '</div>';
                            }
                            return result;
                        }
                    },
                    {
                        data: 'quantity',
                        className: 'text-end',
                        render: function(value, type) {
                            if (type !== 'display') {
                                return value;
                            }
                            return Number(value).toLocaleString('id-ID', {
                                minimumFractionDigits: 0,
                                maximumFractionDigits: 3
                            });
                        }
                    },
                    {
                        data: 'unit',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'reference',
                        render: $.fn.dataTable.render.text(),
                        defaultContent: ''
                    },
                    {
                        data: 'note',
                        render: $.fn.dataTable.render.text(),
                        defaultContent: ''
                    }
                    <?php if ($periodContext['mode'] === 'period' && $periodContext['selected'] !== null && $periodContext['selected']['status'] === 'open'): ?>, {
                            data: 'id',
                            className: 'text-center',
                            orderable: false,
                            searchable: false,
                            render: function(value, type, row) {
                                if (type !== 'display') {
                                    return value;
                                }
                                if (['opening', 'opening_allocate'].includes(row.movement_type)) {
                                    return '';
                                }
                                var editBtn = '<button type="button" class="btn btn-falcon-default btn-sm" data-edit-movement="' + value + '" aria-label="Ubah transaksi">' +
                                    '<span class="fas fa-edit"></span>' +
                                    '</button>';
                                var csrfToken = '<?= csrf_token() ?>';
                                var csrfHash = '<?= csrf_hash() ?>';
                                var deleteForm = '<form method="POST" action="<?= site_url('warehouse/chemical-warehouses/' . $warehouse['id'] . '/movements') ?>/' + value + '/delete" class="d-inline" data-confirm="Hapus transaksi ini? Tindakan ini tidak dapat dibatalkan." data-confirm-ok="Hapus">' +
                                    '<input type="hidden" name="' + csrfToken + '" value="' + csrfHash + '">' +
                                    '<button type="submit" class="btn btn-falcon-default btn-sm text-danger" aria-label="Hapus transaksi">' +
                                    '<span class="fas fa-trash-alt"></span>' +
                                    '</button>' +
                                    '</form>';
                                return '<div class="btn-group btn-group-sm">' + editBtn + deleteForm + '</div>';
                            }
                        }
                    <?php endif; ?>
                ],
                autoWidth: false,
                fixedHeader: {
                    header: true,
                    headerOffset: offset
                },
                order: [
                    [1, 'desc']
                ],
                pageLength: pageSize.pageLength,
                lengthMenu: pageSize.lengthMenu,
                language: Object.assign({}, pagingLanguage, {
                    emptyTable: 'Belum ada riwayat stok'
                })
            });
        }
    })();
</script>
<?= $this->endSection() ?>