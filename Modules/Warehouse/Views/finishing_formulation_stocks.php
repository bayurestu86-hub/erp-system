<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="card mb-3" id="formulationStockPageHeader">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0">Stok Formulasi</h5>
            <p class="fs-10 mb-0">
                <?php if ($warehouse !== null): ?>
                    <span class="badge badge-subtle-primary"><?= esc($warehouse['code']) ?></span> <span class="fw-semi-bold"><?= esc($warehouse['name']) ?></span>
                    <?= $warehouse['location'] !== '' ? ' · ' . esc($warehouse['location']) : '' ?>
                <?php else: ?>
                    <span>Saldo formulasi jadi berdasarkan gudang dan versi resep. Satuan stok menggunakan KG.</span>
                <?php endif; ?>
            </p>
            <?php if ($periodContext['mode'] === 'period' && $periodContext['selected'] !== null): ?>
                <p class="fs-10 mb-0">
                    Periode: <span class="fw-semi-bold"><?= esc($periodContext['selected']['name']) ?></span>
                    (<?= esc($periodContext['selected']['start_date']) ?> — <?= esc($periodContext['selected']['end_date']) ?>)
                </p>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="dropdown">
                <button class="btn btn-falcon-default btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="fas fa-warehouse me-1" aria-hidden="true"></span>Ganti Gudang
                </button>
                <div class="dropdown-menu dropdown-menu-end py-2">
                    <?php foreach ($warehouses as $option): ?>
                        <a class="dropdown-item d-flex justify-content-between align-items-center gap-3<?= $warehouse !== null && (int) $option['id'] === (int) $warehouse['id'] ? ' active' : '' ?>"
                            href="<?= site_url('warehouse/formulation-stocks?warehouse_id=' . (int) $option['id']) ?>"
                            <?= $warehouse !== null && (int) $option['id'] === (int) $warehouse['id'] ? 'aria-current="page"' : '' ?>>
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
            <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>">
                <span class="fas fa-arrow-left me-1"></span>Master Formulasi
            </a>
            <?php if ($warehouse !== null && $warehouse['status'] === 'active' && $periodContext['mode'] === 'period' && $periodContext['selected']['status'] === 'open'): ?>
                <div class="dropdown">
                    <button class="btn btn-falcon-default btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="fas fa-balance-scale me-1" aria-hidden="true"></span>Saldo Awal
                    </button>
                    <div class="dropdown-menu dropdown-menu-end py-2">
                        <button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#formulationOpeningBalanceModal">
                            <span class="fas fa-pen me-2" aria-hidden="true"></span>Input manual
                        </button>
                        <a class="dropdown-item" data-full href="<?= site_url('warehouse/formulation-stocks/opening-balances/import?warehouse_id=' . (int) $warehouse['id']) ?>">
                            <span class="fas fa-file-import me-2" aria-hidden="true"></span>Import dari Excel
                        </a>
                    </div>
                </div>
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

<?php if ($periodContext['mode'] === 'period' && $periodContext['selected'] !== null): ?>
    <?php
    $summaryCards = [
        ['label' => 'Jumlah Formulasi', 'key' => 'formulation_count', 'icon' => 'fa-layer-group', 'unit' => 'versi'],
        ['label' => 'Saldo Awal', 'key' => 'opening_total', 'icon' => 'fa-box-open', 'unit' => 'KG'],
        ['label' => 'Total Masuk', 'key' => 'incoming_total', 'icon' => 'fa-arrow-down', 'unit' => 'KG'],
        ['label' => 'Total Keluar', 'key' => 'outgoing_total', 'icon' => 'fa-arrow-up', 'unit' => 'KG'],
        ['label' => 'Saldo Akhir', 'key' => 'ending_total', 'icon' => 'fa-cubes', 'unit' => 'KG'],
    ];
    ?>
    <div class="row g-3 mb-3">
        <?php foreach ($summaryCards as $card): ?>
            <?php
            $value = $card['key'] === 'formulation_count'
                ? number_format((int) $stockSummary[$card['key']], 0, ',', '.')
                : rtrim(rtrim(number_format((float) $stockSummary[$card['key']], 3, ',', '.'), '0'), ',');
            $isIncoming = $card['key'] === 'incoming_total';
            $isOutgoing = $card['key'] === 'outgoing_total';
            if (($isIncoming || $isOutgoing) && (float) $stockSummary[$card['key']] !== 0.0) {
                $value = ($isIncoming ? '+' : '-') . $value;
            }
            $valueClass = $isIncoming ? 'text-success' : ($isOutgoing ? 'text-danger' : '');
            ?>
            <div class="col-12 col-sm-6 col-xl">
                <div class="card h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-700 fs-10 mb-1"><?= esc($card['label']) ?></p>
                            <h5 class="mb-0 <?= esc($valueClass) ?>"><?= esc($value) ?> <small class="fs-10 text-700"><?= esc($card['unit']) ?></small></h5>
                        </div>
                        <span class="fas <?= esc($card['icon']) ?> fs-2 text-primary" aria-hidden="true"></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($warehouses === []): ?>
    <div class="alert alert-warning" role="alert">Buat gudang terlebih dahulu sebelum mencatat stok formulasi.</div>
<?php endif; ?>
<?php if ($warehouse !== null && $warehouse['status'] !== 'active'): ?>
    <div class="alert alert-warning" role="alert">Gudang nonaktif. Saldo dan riwayat dapat dilihat, tetapi transaksi baru tidak dapat dicatat.</div>
<?php endif; ?>
<?php if ($periodContext['mode'] !== 'period' || $periodContext['selected'] === null): ?>
    <div class="alert alert-warning" role="alert">Pilih satu periode akuntansi dari menu periode di bagian atas untuk melihat saldo dan riwayat.</div>
<?php elseif ($periodContext['selected']['status'] !== 'open'): ?>
    <div class="alert alert-info" role="alert">Periode ini hanya dapat dilihat. Pencatatan saldo awal dan transaksi hanya tersedia pada periode terbuka.</div>
<?php endif; ?>

<div class="card mb-3 d-none" id="formulationStockMovementCard">
    <div class="card-header bg-body-tertiary">
        <h6 class="mb-0">Catat Stok Formulasi</h6>
        <small class="text-700">Penerimaan mencatat hasil formulasi jadi saja dan tidak mengubah saldo bahan kimia.</small>
    </div>
    <div class="card-body">
        <form action="<?= site_url('warehouse/formulation-stocks/movements/store') ?>" method="POST" id="formulationStockMovementForm">
            <?= csrf_field() ?>
            <input type="hidden" name="warehouse_id" value="<?= $warehouse !== null ? (int) $warehouse['id'] : '' ?>">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label class="form-label" for="formulationStockDetail">Part No · Versi</label>
                    <select class="form-select" id="formulationStockDetail" name="formulation_detail_id" data-placeholder="Pilih versi formulasi" required <?= $formulations === [] || $warehouse === null ? 'disabled' : '' ?>>
                        <option value=""></option>
                        <?php foreach ($formulations as $formulation): ?>
                            <option value="<?= (int) $formulation['id'] ?>" <?= (string) old('formulation_detail_id') === (string) $formulation['id'] ? 'selected' : '' ?>>
                                <?= esc($formulation['part_no'] . ' · v' . $formulation['version'] . ' — ' . $formulation['group_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label" for="formulationStockMovementType">Jenis Transaksi</label>
                    <select class="form-select" id="formulationStockMovementType" name="movement_type" required <?= $warehouse === null ? 'disabled' : '' ?>>
                        <option value="production_in" <?= old('movement_type', 'production_in') === 'production_in' ? 'selected' : '' ?>>Penerimaan hasil formulasi</option>
                        <option value="issue" <?= old('movement_type') === 'issue' ? 'selected' : '' ?>>Pengeluaran / pemakaian</option>
                        <option value="opening" <?= old('movement_type') === 'opening' ? 'selected' : '' ?>>Saldo awal</option>
                        <option value="adjust_in" <?= old('movement_type') === 'adjust_in' ? 'selected' : '' ?>>Adjustment bertambah</option>
                        <option value="adjust_out" <?= old('movement_type') === 'adjust_out' ? 'selected' : '' ?>>Adjustment berkurang</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label" for="formulationStockDate">Tanggal</label>
                    <input class="form-control" id="formulationStockDate" name="transaction_date" type="date" value="<?= esc((string) old('transaction_date', $defaultDate), 'attr') ?>" required <?= $warehouse === null ? 'disabled' : '' ?>>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="form-label" for="formulationStockQuantity">Jumlah (KG)</label>
                    <div class="input-group">
                        <input class="form-control" id="formulationStockQuantity" name="quantity" type="text" inputmode="decimal" maxlength="16" value="<?= esc((string) old('quantity'), 'attr') ?>" data-calculator data-calculator-precision="3" data-calculator-locale-format="false" data-calculator-trim-trailing-zeros="true" required placeholder="0.000" <?= $warehouse === null ? 'disabled' : '' ?>>
                        <button class="btn btn-falcon-default" type="button" data-calculator-trigger="#formulationStockQuantity" aria-label="Buka kalkulator jumlah" title="Kalkulator" <?= $warehouse === null ? 'disabled' : '' ?>>
                            <span class="fas fa-calculator" aria-hidden="true"></span>
                        </button>
                    </div>
                </div>
                <div class="col-12 col-lg-3">
                    <label class="form-label" for="formulationStockReference">Referensi</label>
                    <input class="form-control" id="formulationStockReference" name="reference" type="text" maxlength="100" value="<?= esc((string) old('reference'), 'attr') ?>" placeholder="No. batch / dokumen" required <?= $warehouse === null ? 'disabled' : '' ?>>
                </div>
                <div class="col-12">
                    <label class="form-label" for="formulationStockNote">Catatan</label>
                    <textarea class="form-control" id="formulationStockNote" name="note" rows="2" maxlength="2000" <?= $warehouse === null ? 'disabled' : '' ?>><?= esc((string) old('note')) ?></textarea>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button class="btn btn-falcon-default me-2" type="button" id="cancelFormulationStockMovementForm">Batal</button>
                    <button class="btn btn-primary" type="submit" <?= $warehouse === null || $warehouse['status'] !== 'active' || $periodContext['mode'] !== 'period' || $periodContext['selected'] === null || $periodContext['selected']['status'] !== 'open' || $formulations === [] ? 'disabled' : '' ?>>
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
        <small class="text-700">Saldo ditampilkan terpisah untuk setiap versi formulasi pada gudang dan periode terpilih.</small>
    </div>
    <div class="card-body">
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="formulationStockBalanceTable">
                <thead class="bg-200">
                    <tr>
                        <th rowspan="2">No</th>
                        <th rowspan="2">Part No</th>
                        <th rowspan="2">Versi</th>
                        <th rowspan="2">Grup</th>
                        <th rowspan="2">Proses</th>
                        <th rowspan="2">Segmen</th>
                        <th rowspan="2">Tag</th>
                        <th rowspan="2">Status</th>
                        <th rowspan="2">Pemakaian Terakhir</th>
                        <th colspan="4" class="text-center">Satuan (KG)</th>
                    </tr>
                    <tr>
                        <th class="text-end">Saldo Awal</th>
                        <th class="text-end">Stok Masuk</th>
                        <th class="text-end">Stok Keluar</th>
                        <th class="text-end">Saldo Akhir</th>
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

<?php if ($warehouse !== null && $warehouse['status'] === 'active' && $periodContext['mode'] === 'period' && $periodContext['selected']['status'] === 'open'): ?>
    <!-- Modal Input Saldo Awal Formulasi -->
    <div class="modal fade" id="formulationOpeningBalanceModal" tabindex="-1" aria-labelledby="formulationOpeningBalanceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="<?= site_url('warehouse/formulation-stocks/opening-balances/store') ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="warehouse_id" value="<?= (int) $warehouse['id'] ?>">
                    <div class="modal-header">
                        <h5 class="modal-title" id="formulationOpeningBalanceModalLabel">Catat Saldo Awal Formulasi</h5>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-700 fs-10">Masukkan saldo awal formulasi jadi di gudang <strong><?= esc($warehouse['name']) ?></strong> pada periode <strong><?= esc($periodContext['selected']['name']) ?></strong>.</p>
                        <div class="mb-3">
                            <label class="form-label" for="formulationOpeningFormulation">Formulasi</label>
                            <select class="form-select" id="formulationOpeningFormulation" name="formulation_detail_id" required data-placeholder="Pilih formulasi" data-choices-html>
                                <option value="">Pilih formulasi</option>
                                <?php foreach ($formulations as $formulation): ?>
                                    <?php
                                    // Generate segment badge color using hash
                                    $segmentColor = '';
                                    if (!empty($formulation['segment'])) {
                                        $palette = ['primary', 'info', 'success', 'warning', 'danger', 'secondary'];
                                        $colorIndex = 0;
                                        $segment = $formulation['segment'];
                                        for ($i = 0; $i < strlen($segment); $i++) {
                                            $colorIndex = ($colorIndex * 31 + ord($segment[$i])) & 0xFFFFFFFF;
                                        }
                                        $segmentColor = $palette[$colorIndex % count($palette)];
                                    }

                                    // Tag color mapping
                                    $tagColors = [
                                        'Produksi' => 'success',
                                        'Litbang' => 'info',
                                        'Sampling' => 'warning'
                                    ];
                                    $tagColor = $tagColors[$formulation['tag']] ?? 'secondary';

                                    // Build badges HTML
                                    $badges = '';
                                    if (!empty($formulation['segment'])) {
                                        $badges .= '<span class="badge badge-subtle-' . $segmentColor . ' me-1">' . esc($formulation['segment']) . '</span>';
                                    }
                                    if (!empty($formulation['tag'])) {
                                        $badges .= '<span class="badge badge-subtle-' . $tagColor . ' me-1">' . esc($formulation['tag']) . '</span>';
                                    }
                                    if ($formulation['status'] === 'active') {
                                        $badges .= '<span class="badge badge-subtle-success">Aktif</span>';
                                    } else {
                                        $badges .= '<span class="badge badge-subtle-secondary">Nonaktif</span>';
                                    }

                                    $displayLabel = '<div class="formulation-choice p-2">'
                                        . '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">'
                                        . '<div>'
                                        . '<div><strong style="font-size: 0.95rem;">' . esc($formulation['group_name'] ?? 'Tanpa Grup') . '</strong></div>'
                                        . '<div><small class="text-muted">' . esc($formulation['part_no']) . ' <strong>v' . (int) $formulation['version'] . '</strong></small></div>'
                                        . '</div>'
                                        . '<div class="text-end">'
                                        . '<span style="display: inline-block; background: #f0f0f0; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.8rem; font-weight: 600; color: #666;">'
                                        . esc($formulation['process_name'] ?? '')
                                        . '</span>'
                                        . '</div>'
                                        . '</div>'
                                        . '<div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">'
                                        . $badges
                                        . '</div>'
                                        . '</div>';

                                    $searchText = $formulation['part_no'] . ' v' . $formulation['version']
                                        . ' ' . ($formulation['group_name'] ?? '')
                                        . ' ' . ($formulation['process_name'] ?? '')
                                        . ' ' . ($formulation['segment'] ?? '')
                                        . ' ' . ($formulation['tag'] ?? '');
                                    ?>
                                    <option value="<?= (int) $formulation['id'] ?>"
                                        data-choices-label="<?= esc($displayLabel, 'attr') ?>"
                                        data-choices-search="<?= esc($searchText, 'attr') ?>"
                                        data-custom-properties='<?= json_encode([
                                                                    'group' => $formulation['group_name'] ?? '',
                                                                    'process' => $formulation['process_name'] ?? '',
                                                                    'segment' => $formulation['segment'] ?? '',
                                                                    'tag' => $formulation['tag'] ?? ''
                                                                ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>'>
                                        <?= esc($formulation['part_no']) ?> v<?= (int) $formulation['version'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="formulationOpeningQuantity">Saldo Awal (KG)</label>
                            <div class="input-group">
                                <input class="form-control" id="formulationOpeningQuantity" name="quantity" type="text" inputmode="decimal" autocomplete="off" maxlength="16" placeholder="0.000" data-calculator data-calculator-precision="3" data-calculator-locale-format="false" data-calculator-trim-trailing-zeros="true" required>
                                <button class="btn btn-falcon-default" type="button" data-calculator-trigger="#formulationOpeningQuantity" aria-label="Buka kalkulator saldo awal" title="Kalkulator">
                                    <span class="fas fa-calculator" aria-hidden="true"></span>
                                </button>
                            </div>
                        </div>
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" id="formulationOpeningReopenForm" name="reopen_form" type="checkbox" value="1">
                            <label class="form-check-label" for="formulationOpeningReopenForm">Tampilkan kembali form kosong setelah simpan</label>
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
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function() {
        var warehouseId = <?= json_encode($warehouse === null ? 0 : (int) $warehouse['id']) ?>;
        var periodAvailable = <?= json_encode($periodContext['mode'] === 'period' && $periodContext['selected'] !== null) ?>;
        var toggleButton = document.getElementById('toggleFormulationStockMovementForm');
        var toggleLabel = document.getElementById('toggleFormulationStockMovementFormLabel');
        var movementCard = document.getElementById('formulationStockMovementCard');
        var cancelButton = document.getElementById('cancelFormulationStockMovementForm');
        var balanceTable = $('#formulationStockBalanceTable');
        var movementTable = $('#formulationStockMovementTable');

        if (toggleButton && movementCard) {
            var setFormOpen = function(open) {
                movementCard.classList.toggle('d-none', !open);
                toggleButton.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (toggleLabel) {
                    toggleLabel.textContent = open ? 'Tutup Form' : 'Catat Stok';
                }
            };
            toggleButton.addEventListener('click', function() {
                setFormOpen(movementCard.classList.contains('d-none'));
            });
            if (cancelButton) {
                cancelButton.addEventListener('click', function() {
                    setFormOpen(false);
                });
            }
            <?php if (session()->getFlashdata('error')): ?>
                setFormOpen(true);
            <?php endif; ?>
        }

        var escapeHtml = function(value) {
            return $('<div>').text(value == null ? '' : String(value)).html();
        };
        var formatQuantity = function(value) {
            var quantity = Number(value);
            return Number.isFinite(quantity) ?
                quantity.toFixed(3).replace(/(\.\d*?[1-9])0+$|\.0+$/, '$1') :
                '';
        };
        var numberColumn = {
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-center',
            render: function(data, type, row, meta) {
                return meta.row + meta.settings._iDisplayStart + 1;
            }
        };

        if (!periodAvailable || !warehouseId) {
            return;
        }

        var ajaxConfig = {
            type: 'POST',
            data: function(data) {
                data.warehouse_id = warehouseId;
                data['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';
            }
        };
        balanceTable.DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            lengthMenu: [
                [10, 25, 50, -1],
                [10, 25, 50, 'Semua']
            ],
            ajax: $.extend({}, ajaxConfig, {
                url: '<?= site_url('warehouse/formulation-stocks/stock/datatable') ?>'
            }),
            columns: [
                numberColumn,
                {
                    data: 'part_no',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'version',
                    render: function(value) {
                        return 'v' + Number(value);
                    }
                },
                {
                    data: 'group_name',
                    render: $.fn.dataTable.render.text(),
                    defaultContent: ''
                },
                {
                    data: 'process_name',
                    render: $.fn.dataTable.render.text(),
                    defaultContent: ''
                },
                {
                    data: 'segment',
                    render: function(value) {
                        if (!value) return '';
                        var palette = ['primary', 'info', 'success', 'warning', 'danger', 'secondary'];
                        var colorIndex = 0;
                        for (var index = 0; index < value.length; index++) {
                            colorIndex = (colorIndex * 31 + value.charCodeAt(index)) >>> 0;
                        }
                        return '<span class="badge badge-subtle-' + palette[colorIndex % palette.length] + '">' +
                            escapeHtml(value) + '</span>';
                    },
                    defaultContent: ''
                },
                {
                    data: 'tag',
                    render: function(value) {
                        if (!value) return '';
                        var colors = {
                            'Produksi': 'success',
                            'Litbang': 'info',
                            'Sampling': 'warning'
                        };
                        var color = colors[value] || 'secondary';
                        return '<span class="badge badge-subtle-' + color + '">' + escapeHtml(value) + '</span>';
                    },
                    defaultContent: ''
                },
                {
                    data: 'status',
                    render: function(value) {
                        var active = value === 'active';
                        return '<span class="badge badge-subtle-' + (active ? 'success' : 'secondary') + '">' +
                            (active ? 'Aktif' : 'Tidak Aktif') + '</span>';
                    }
                },
                {
                    data: 'last_used',
                    render: $.fn.dataTable.render.text(),
                    defaultContent: '—'
                },
                {
                    data: 'opening_quantity',
                    className: 'text-end',
                    render: formatQuantity,
                    defaultContent: '0'
                },
                {
                    data: 'incoming_quantity',
                    className: 'text-end text-success',
                    render: formatQuantity,
                    defaultContent: '0'
                },
                {
                    data: 'outgoing_quantity',
                    className: 'text-end text-danger',
                    render: formatQuantity,
                    defaultContent: '0'
                },
                {
                    data: 'stock_quantity',
                    className: 'text-end fw-bold',
                    render: formatQuantity,
                    defaultContent: '0'
                }
            ],
            order: [
                [1, 'asc'],
                [2, 'desc']
            ],
            autoWidth: false,
            fixedHeader: {
                header: true
            },
            language: {
                paginate: {
                    first: '«',
                    previous: '‹',
                    next: '›',
                    last: '»'
                },
                lengthMenu: 'Tampilkan _MENU_ baris',
                info: 'Menampilkan _START_-_END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '(disaring dari _MAX_ data)',
                zeroRecords: 'Data tidak ditemukan',
                processing: 'Memproses...',
                search: 'Cari:'
            }
        });

        var movementLabels = {
            opening: 'Saldo awal',
            production_in: 'Penerimaan hasil formulasi',
            issue: 'Pengeluaran / pemakaian',
            adjust_in: 'Adjustment bertambah',
            adjust_out: 'Adjustment berkurang'
        };
        movementTable.DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            lengthMenu: [
                [10, 25, 50, -1],
                [10, 25, 50, 'Semua']
            ],
            ajax: $.extend({}, ajaxConfig, {
                url: '<?= site_url('warehouse/formulation-stocks/movements/datatable') ?>'
            }),
            columns: [
                numberColumn,
                {
                    data: 'transaction_date',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'part_no',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'version',
                    render: function(value) {
                        return 'v' + Number(value);
                    }
                },
                {
                    data: 'movement_type',
                    render: function(value) {
                        return escapeHtml(movementLabels[value] || value);
                    }
                },
                {
                    data: 'reference',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'quantity',
                    className: 'text-end',
                    render: function(value, type, row) {
                        var isOut = row.movement_type === 'issue' || row.movement_type === 'adjust_out';
                        return (isOut ? '−' : '+') + formatQuantity(value);
                    }
                },
                {
                    data: 'created_by_name',
                    render: $.fn.dataTable.render.text(),
                    defaultContent: '—'
                },
                {
                    data: 'note',
                    render: $.fn.dataTable.render.text(),
                    defaultContent: ''
                }
            ],
            order: [
                [1, 'desc']
            ],
            language: language
        });

        // Handle reopening modal saldo awal jika diminta
        var urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('reopen_opening_form') === '1') {
            var openingModal = document.getElementById('formulationOpeningBalanceModal');
            if (openingModal) {
                var modal = new bootstrap.Modal(openingModal);
                modal.show();
                // Clear URL parameter setelah modal dibuka
                urlParams.delete('reopen_opening_form');
                var newUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', newUrl);
            }
        }
    })();
</script>
<?= $this->endSection() ?>