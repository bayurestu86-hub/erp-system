<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="card mb-3" id="formulationStockPageHeader">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0">Stok Formulasi Finishing</h5>
            <p class="fs-10 mb-0">
                <?php if ($warehouse !== null): ?>
                    <span class="fw-semi-bold"><?= esc($warehouse['code']) ?> — <?= esc($warehouse['name']) ?></span>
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
            <label class="form-label mb-0 fs-10" for="formulationStockWarehouse">Gudang</label>
            <select class="form-select form-select-sm" id="formulationStockWarehouse" <?= $warehouses === [] ? 'disabled' : '' ?>>
                <?php foreach ($warehouses as $option): ?>
                    <option value="<?= (int) $option['id'] ?>" <?= $warehouse !== null && (int) $warehouse['id'] === (int) $option['id'] ? 'selected' : '' ?>>
                        <?= esc($option['code'] . ' — ' . $option['name']) ?><?= $option['status'] !== 'active' ? ' (Nonaktif)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>">
                <span class="fas fa-arrow-left me-1"></span>Master Formulasi
            </a>
            <?php if ($warehouse !== null && $warehouse['status'] === 'active' && $periodContext['mode'] === 'period' && $periodContext['selected']['status'] === 'open'): ?>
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
                        <th>No</th>
                        <th>Part No</th>
                        <th>Version</th>
                        <th>Group Name</th>
                        <th>Process</th>
                        <th>Status</th>
                        <th class="text-end">Saldo Awal (KG)</th>
                        <th class="text-end">Total Masuk (KG)</th>
                        <th class="text-end">Total Keluar (KG)</th>
                        <th class="text-end">Saldo Akhir (KG)</th>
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
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var warehouseSelect = document.getElementById('formulationStockWarehouse');
    var warehouseId = <?= json_encode($warehouse === null ? 0 : (int) $warehouse['id']) ?>;
    var periodAvailable = <?= json_encode($periodContext['mode'] === 'period' && $periodContext['selected'] !== null) ?>;
    var toggleButton = document.getElementById('toggleFormulationStockMovementForm');
    var toggleLabel = document.getElementById('toggleFormulationStockMovementFormLabel');
    var movementCard = document.getElementById('formulationStockMovementCard');
    var cancelButton = document.getElementById('cancelFormulationStockMovementForm');
    var balanceTable = $('#formulationStockBalanceTable');
    var movementTable = $('#formulationStockMovementTable');

    if (toggleButton && movementCard) {
        var setFormOpen = function (open) {
            movementCard.classList.toggle('d-none', !open);
            toggleButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (toggleLabel) {
                toggleLabel.textContent = open ? 'Tutup Form' : 'Catat Stok';
            }
        };
        toggleButton.addEventListener('click', function () {
            setFormOpen(movementCard.classList.contains('d-none'));
        });
        if (cancelButton) {
            cancelButton.addEventListener('click', function () {
                setFormOpen(false);
            });
        }
        <?php if (session()->getFlashdata('error')): ?>
            setFormOpen(true);
        <?php endif; ?>
    }

    var escapeHtml = function (value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    };
    var formatQuantity = function (value) {
        var quantity = Number(value);
        return Number.isFinite(quantity)
            ? quantity.toFixed(3).replace(/(\.\d*?[1-9])0+$|\.0+$/, '$1')
            : '';
    };
    var numberColumn = {
        data: null,
        orderable: false,
        searchable: false,
        className: 'text-center',
        render: function (data, type, row, meta) {
            return meta.row + meta.settings._iDisplayStart + 1;
        }
    };
    var language = {
        processing: 'Memuat...',
        search: 'Cari:',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_-_END_ dari _TOTAL_ data',
        infoEmpty: 'Tidak ada data',
        infoFiltered: '(disaring dari _MAX_ data)',
        zeroRecords: 'Data tidak ditemukan',
        paginate: { first: '«', previous: '‹', next: '›', last: '»' }
    };

    warehouseSelect.addEventListener('change', function () {
        var url = new URL(window.location.href);
        url.searchParams.set('warehouse_id', warehouseSelect.value);
        window.location.href = url.toString();
    });

    if (!periodAvailable || !warehouseId) {
        return;
    }

    var ajaxConfig = {
        type: 'POST',
        data: function (data) {
            data.warehouse_id = warehouseId;
            data['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';
        }
    };
    balanceTable.DataTable({
        processing: true,
        serverSide: true,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
        ajax: $.extend({}, ajaxConfig, { url: '<?= site_url('warehouse/formulation-stocks/stock/datatable') ?>' }),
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
                    return '<span class="badge badge-subtle-' + (active ? 'success' : 'secondary') + '">'
                        + (active ? 'Aktif' : 'Tidak Aktif') + '</span>';
                }
            },
            { data: 'opening_quantity', className: 'text-end', render: formatQuantity, defaultContent: '0' },
            { data: 'incoming_quantity', className: 'text-end text-success', render: formatQuantity, defaultContent: '0' },
            { data: 'outgoing_quantity', className: 'text-end text-danger', render: formatQuantity, defaultContent: '0' },
            { data: 'stock_quantity', className: 'text-end fw-bold', render: formatQuantity, defaultContent: '0' }
        ],
        order: [[1, 'asc'], [2, 'desc']],
        language: language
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
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
        ajax: $.extend({}, ajaxConfig, { url: '<?= site_url('warehouse/formulation-stocks/movements/datatable') ?>' }),
        columns: [
            numberColumn,
            { data: 'transaction_date', render: $.fn.dataTable.render.text() },
            { data: 'part_no', render: $.fn.dataTable.render.text() },
            { data: 'version', render: function (value) { return 'v' + Number(value); } },
            { data: 'movement_type', render: function (value) { return escapeHtml(movementLabels[value] || value); } },
            { data: 'reference', render: $.fn.dataTable.render.text() },
            {
                data: 'quantity',
                className: 'text-end',
                render: function (value, type, row) {
                    var isOut = row.movement_type === 'issue' || row.movement_type === 'adjust_out';
                    return (isOut ? '−' : '+') + formatQuantity(value);
                }
            },
            { data: 'created_by_name', render: $.fn.dataTable.render.text(), defaultContent: '—' },
            { data: 'note', render: $.fn.dataTable.render.text(), defaultContent: '' }
        ],
        order: [[1, 'desc']],
        language: language
    });
})();
</script>
<?= $this->endSection() ?>
