<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title">Master Formulasi Finishing</h5>
            <p class="erp-page-subtitle">Kelola header formulasi dan seluruh versi detail beserta komposisi bahannya.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2 erp-page-actions">
            <div class="dropdown">
                <button class="btn btn-falcon-default btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="fas fa-warehouse me-1" aria-hidden="true"></span>Ganti Gudang
                </button>
                <div class="dropdown-menu dropdown-menu-end py-2">
                    <?php
                    $currentSelected = !empty($assignedWarehouses) ? $assignedWarehouses[0] : null;
                    foreach ($warehouses as $warehouse):
                        $isActive = $warehouse['id'] == $currentSelected;
                    ?>
                        <form method="POST" action="<?= site_url('warehouse/finishing-formulations/warehouse-settings') ?>" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="warehouse_id" value="<?= $warehouse['id'] ?>">
                            <button type="submit" class="dropdown-item d-flex justify-content-between align-items-center gap-3<?= $isActive ? ' active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                                <span><span class="badge badge-subtle-primary"><?= esc($warehouse['code']) ?></span> <?= esc($warehouse['name']) ?></span>
                                <?php if (isset($warehouse['status']) && $warehouse['status'] !== 'active'): ?><span class="badge badge-subtle-secondary">Nonaktif</span><?php endif; ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
            <a class="btn btn-falcon-primary btn-sm" href="<?= site_url('warehouse/finishing-formulations/create') ?>">
                <span class="fas fa-plus me-1" aria-hidden="true"></span>Tambah Formula
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="btn-group mb-3" role="group" aria-label="Tampilan formulasi">
            <button type="button" class="btn btn-primary formulation-mode-button" data-mode="header">Header</button>
            <button type="button" class="btn btn-falcon-default formulation-mode-button" data-mode="detail">Version</button>
        </div>

        <div class="table-responsive scrollbar formulation-table-container" id="formulationHeaderContainer">
            <table class="table table-sm table-striped align-middle fs-10 mb-0 w-100" id="formulationHeadersTable">
                <thead class="bg-body-tertiary">
                    <tr>
                        <th>No</th>
                        <th>Group Name</th>
                        <th>Process Name</th>
                        <th>Segment</th>
                        <th>Note</th>
                        <th>Part No</th>
                        <th class="text-center">Versi Detail</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        <div class="table-responsive scrollbar formulation-table-container d-none" id="formulationDetailsContainer">
            <table class="table table-sm table-striped align-middle fs-10 mb-0 w-100 text-nowrap" id="formulationDetailsTable">
                <thead class="bg-body-tertiary">
                    <tr>
                        <th>No</th>
                        <th>Part No</th>
                        <th>Group Name</th>
                        <th>Process Name</th>
                        <th>Segment</th>
                        <th class="text-center">Version</th>
                        <th>Last Used</th>
                        <th>Status</th>
                        <th>Tag</th>
                        <th class="text-center">Dokumen</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
<div class="modal fade" id="formulationItemsModal" tabindex="-1" aria-labelledby="formulationItemsModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="formulationItemsModalTitle">Bahan dan Dosis</h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="text-center text-body-secondary py-2 d-none" id="formulationItemsMessage"></div>
                <div class="card card-body bg-body-tertiary mb-3 d-none" id="formulationVersionSummary" aria-live="polite"></div>
                <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2 mb-3">
                    <label class="form-label visually-hidden" for="formulationItemsSearch">Cari bahan atau dosis</label>
                    <div class="input-group flex-grow-1">
                        <span class="input-group-text"><span class="fas fa-search" aria-hidden="true"></span></span>
                        <input class="form-control" id="formulationItemsSearch" type="search" placeholder="Cari nama bahan, Part No, dosis, atau satuan">
                    </div>
                    <button class="btn btn-falcon-primary flex-shrink-0" id="printFormulationRecipe" type="button" disabled>
                        <span class="fas fa-print me-1" aria-hidden="true"></span>Cetak Resep
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
                        <thead class="bg-body-tertiary">
                            <tr>
                                <th class="text-center">No</th>
                                <th>Bahan</th>
                                <th class="text-end">Dosis</th>
                                <th>Satuan</th>
                            </tr>
                        </thead>
                        <tbody id="formulationItemsRows"></tbody>
                        <tfoot class="bg-body-tertiary" id="formulationItemsTotals"></tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>


<?= $this->section('scripts') ?>
<script>
    (function() {
        var endpoint = '<?= site_url('warehouse/finishing-formulations/datatable') ?>';
        var baseUrl = '<?= site_url('warehouse/finishing-formulations') ?>';
        var activeHeaderFilter = 0;
        var headerTable;
        var detailTable;

        // Global DataTables error handling
        if ($.fn.dataTable) {
            $.fn.dataTable.ext.errMode = function(settings, helpPage, message) {
                if (window.ERPToast) {
                    window.ERPToast.error('Gagal memuat data tabel: ' + message);
                } else {
                    console.error(message);
                }
            };
        }

        var escapeHtml = function(value) {
            return $('<div>').text(value == null ? '' : String(value)).html()
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        };
        var dataTableOptions = function(mode) {
            return {
                processing: false,
                serverSide: true,
                ajax: {
                    url: endpoint,
                    type: 'POST',
                    data: function(request) {
                        request.table_mode = mode;
                        if (mode === 'detail') {
                            request.header_id = activeHeaderFilter;
                        }
                    }
                },
                autoWidth: false,
                fixedHeader: {
                    header: true,
                    headerOffset: $('.navbar-top').outerHeight() || 0
                },
                pageLength: 100,
                lengthMenu: [
                    [10, 25, 50, 100, -1],
                    [10, 25, 50, 100, 'All / Semua']
                ],
                language: {
                    processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
                    emptyTable: mode === 'header' ? 'Belum ada header formulasi' : 'Belum ada versi detail',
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
                }
            };
        };

        headerTable = $('#formulationHeadersTable').DataTable($.extend(true, dataTableOptions('header'), {
            columns: [{
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'group_name',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'process_name',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'segment',
                    render: $.fn.dataTable.render.text(),
                    defaultContent: ''
                },
                {
                    data: 'note',
                    render: $.fn.dataTable.render.text(),
                    defaultContent: ''
                },
                {
                    data: 'part_numbers',
                    render: $.fn.dataTable.render.text(),
                    defaultContent: ''
                },
                {
                    data: 'version_count',
                    className: 'text-center'
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-end',
                    render: function(data, type, row) {
                        return '<div class="d-inline-flex gap-1">' +
                            '<a class="btn btn-falcon-default btn-sm" href="' + baseUrl + '/create/' + Number(row.id) +
                            '" aria-label="Tambah Version" title="Tambah Version"><span class="fas fa-plus" aria-hidden="true"></span></a>' +
                            '<button class="btn btn-falcon-default btn-sm show-header-details" type="button" data-header-id="' +
                            Number(row.id) + '" aria-label="Lihat versi detail"><span class="fas fa-list" aria-hidden="true"></span></button>' +
                            '</div>';
                    }
                }
            ],
            order: [
                [1, 'asc'],
                [2, 'asc'],
                [3, 'asc']
            ]
        }));

        detailTable = $('#formulationDetailsTable').DataTable($.extend(true, dataTableOptions('detail'), {
            columns: [{
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'part_no',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'group_name',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'process_name',
                    render: $.fn.dataTable.render.text()
                },
                {
                    data: 'segment',
                    render: function(value) {
                        if (!value) {
                            return '';
                        }
                        var palette = ['primary', 'info', 'success', 'warning', 'danger', 'secondary'];
                        var colorIndex = 0;
                        for (var index = 0; index < value.length; index++) {
                            colorIndex = (colorIndex * 31 + value.charCodeAt(index)) >>> 0;
                        }
                        return '<span class="badge badge-subtle-' + palette[colorIndex % palette.length] + '">' +
                            escapeHtml(value) + '</span>';
                    }
                },
                {
                    data: 'version',
                    className: 'text-center',
                    render: function(value, type) {
                        return type === 'display' ? 'v' + Number(value) : value;
                    }
                },
                {
                    data: 'last_used',
                    render: $.fn.dataTable.render.text(),
                    defaultContent: '—'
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
                    data: 'tag',
                    render: function(value) {
                        var colors = {
                            'Produksi': 'success',
                            'Litbang': 'info',
                            'Sampling': 'warning'
                        };
                        var color = colors[value] || 'secondary';
                        return '<span class="badge badge-subtle-' + color + '">' + escapeHtml(value || '') + '</span>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function(data, type, row) {
                        if (!row.document_path) {
                            return '—';
                        }
                        return '<a class="btn btn-falcon-default btn-sm" href="' + baseUrl + '/' + Number(row.detail_version_id) + '/document/0" aria-label="Unduh dokumen">' +
                            '<span class="fas fa-file-download" aria-hidden="true"></span></a>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-end text-nowrap',
                    render: function(data, type, row) {
                        var id = Number(row.detail_version_id);
                        var actions = '<div class="d-inline-flex gap-1">' +
                            '<button class="btn btn-falcon-default btn-sm show-detail-items" type="button" data-detail-id="' + id + '" aria-label="Detail bahan dan dosis">' +
                            '<span class="fas fa-eye" aria-hidden="true"></span></button>';
                        actions += '<a class="btn btn-falcon-default btn-sm" href="' + baseUrl + '/copy/' + id +
                            '" aria-label="Copy as new" title="Copy as new"><span class="fas fa-copy" aria-hidden="true"></span></a>';
                        if (Number(row.is_current) === 1) {
                            actions += '<a class="btn btn-falcon-default btn-sm" href="' + baseUrl + '/edit/' + id + '" aria-label="Buat versi baru"><span class="fas fa-edit" aria-hidden="true"></span></a>';
                        }
                        actions += '<a class="btn btn-falcon-default btn-sm" href="' + baseUrl + '/history/' + id + '" aria-label="Riwayat versi"><span class="fas fa-history" aria-hidden="true"></span></a>';
                        return actions + '</div>';
                    }
                }
            ],
            order: [
                [2, 'asc'],
                [1, 'asc'],
                [5, 'desc']
            ]
        }));

        var showTableMode = function(mode, headerId) {
            if (mode === 'detail') {
                activeHeaderFilter = Number(headerId) || 0;
            }
            $('.formulation-mode-button')
                .removeClass('btn-primary')
                .addClass('btn-falcon-default');
            $('.formulation-mode-button[data-mode="' + mode + '"]')
                .removeClass('btn-falcon-default')
                .addClass('btn-primary');
            $('#formulationHeaderContainer').toggleClass('d-none', mode !== 'header');
            $('#formulationDetailsContainer').toggleClass('d-none', mode !== 'detail');
            if (mode === 'header') {
                headerTable.columns.adjust();
                if (headerTable.fixedHeader) {
                    headerTable.fixedHeader.adjust();
                }
            } else {
                detailTable.columns.adjust();
                if (detailTable.fixedHeader) {
                    detailTable.fixedHeader.adjust();
                }
            }
        };

        $('.formulation-mode-button').on('click', function() {
            showTableMode($(this).data('mode'), 0);
            if ($(this).data('mode') === 'detail') {
                detailTable.search('').ajax.reload();
            }
        });

        $('#formulationHeadersTable').on('click', '.show-header-details', function() {
            showTableMode('detail', $(this).data('header-id'));
            detailTable.search('').ajax.reload();
        });

        var detailModal = document.getElementById('formulationItemsModal');
        var detailModalInstance = window.bootstrap.Modal.getOrCreateInstance(detailModal);
        var itemRows = document.getElementById('formulationItemsRows');
        var itemTotals = document.getElementById('formulationItemsTotals');
        var itemModalTitle = document.getElementById('formulationItemsModalTitle');
        var itemModalMessage = document.getElementById('formulationItemsMessage');
        var itemSearch = document.getElementById('formulationItemsSearch');
        var versionSummary = document.getElementById('formulationVersionSummary');
        var printRecipeButton = document.getElementById('printFormulationRecipe');
        var currentItems = [];
        var currentRecipe = null;
        var printBrand = <?= json_encode([
                                'name' => config('Erp')->appName,
                                'logo' => base_url(config('Erp')->logo),
                            ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        var formatDecimal = function(value) {
            var number = Number(value);
            if (!Number.isFinite(number)) {
                return String(value == null ? '' : value);
            }
            return number.toFixed(4).replace(/(\.\d*?[1-9])0+$|\.0+$/, '$1');
        };

        var setItemModalMessage = function(message) {
            itemModalMessage.textContent = message;
            itemModalMessage.classList.toggle('d-none', !message);
        };

        var segmentBadgeColor = function(segment) {
            var palette = ['primary', 'info', 'success', 'warning', 'danger', 'secondary'];
            var colorIndex = 0;
            for (var index = 0; index < segment.length; index++) {
                colorIndex = (colorIndex * 31 + segment.charCodeAt(index)) >>> 0;
            }
            return palette[colorIndex % palette.length];
        };

        var renderVersionSummary = function(recipe) {
            var fields = [
                ['Part No', recipe.part_no],
                ['Version', 'v' + recipe.version],
                ['Group Name', recipe.group_name],
                ['Process Name', recipe.process_name],
                ['Segment', recipe.segment, recipe.segment ? segmentBadgeColor(recipe.segment) : null],
                ['Status', recipe.status === 'active' ? 'Aktif' : 'Tidak Aktif', recipe.status === 'active' ? 'success' : 'secondary'],
                ['Tag', recipe.tag, {
                    'Produksi': 'success',
                    'Litbang': 'info',
                    'Sampling': 'warning'
                } [recipe.tag] || 'secondary'],
                ['Last Used', recipe.last_used],
                ['Dokumen', recipe.has_document ? 'Tersedia' : 'Tidak ada'],
                ['Note', recipe.note]
            ];
            var row = document.createElement('div');
            row.className = 'row g-2';

            fields.forEach(function(field) {
                if (field[1] == null || field[1] === '') {
                    return;
                }
                var column = document.createElement('div');
                column.className = 'col-12 col-sm-6 col-lg-4';
                var label = document.createElement('div');
                label.className = 'text-body-secondary fs-10';
                label.textContent = field[0];
                var value = document.createElement('div');
                value.className = 'fw-semi-bold text-break';
                if (field[2]) {
                    var badge = document.createElement('span');
                    badge.className = 'badge badge-subtle-' + field[2];
                    badge.textContent = field[1];
                    value.appendChild(badge);
                } else {
                    value.textContent = field[1];
                }
                column.append(label, value);
                row.appendChild(column);
            });

            versionSummary.replaceChildren(row);
            versionSummary.classList.remove('d-none');
        };

        var printRecipe = function() {
            if (!currentRecipe) {
                return;
            }

            var printWindow = window.open('', '_blank');
            if (!printWindow) {
                var popupError = 'Jendela cetak diblokir browser. Izinkan pop-up lalu coba lagi.';
                if (window.ERPToast) {
                    window.ERPToast.error(popupError);
                } else {
                    window.alert(popupError);
                }
                return;
            }
            printWindow.opener = null;

            var details = [
                ['Part No', currentRecipe.part_no],
                ['Version', 'v' + currentRecipe.version],
                ['Group Name', currentRecipe.group_name],
                ['Process Name', currentRecipe.process_name],
                ['Segment', currentRecipe.segment],
                ['Status', currentRecipe.status],
                ['Tag', currentRecipe.tag],
                ['Last Used', currentRecipe.last_used],
                ['Dokumen', currentRecipe.has_document ? 'Tersedia' : 'Tidak ada'],
                ['Note', currentRecipe.note]
            ].filter(function(field) {
                return field[1] != null && field[1] !== '';
            });
            var detailsHtml = details.map(function(field) {
                return '<tr><th>' + escapeHtml(field[0]) + '</th><td>' + escapeHtml(field[1]) + '</td></tr>';
            }).join('');
            var itemsHtml = currentItems.map(function(item, index) {
                return '<tr><td class="center">' + (index + 1) + '</td>' +
                    '<td>' + escapeHtml(item.trade_name || item.part_no) + '</td>' +
                    '<td class="right">' + escapeHtml(formatDecimal(item.dosage)) + ' ' +
                    escapeHtml(item.dosage_unit) + '</td></tr>';
            }).join('');
            var totalsHtml = currentRecipe.totals.map(function(total) {
                return '<tr><th colspan="2">Total ' + escapeHtml(total.unit) + '</th>' +
                    '<td class="right"><strong>' + escapeHtml(formatDecimal(total.amount)) + ' ' +
                    escapeHtml(total.unit) + '</strong></td></tr>';
            }).join('');
            var printedAt = new Date().toLocaleString('id-ID');

            printWindow.document.open();
            printWindow.document.write('<!doctype html><html lang="id"><head><meta charset="utf-8">' +
                '<title>Resep ' + escapeHtml(currentRecipe.part_no) + '</title>' +
                '<style>' +
                '@page{size:330mm 210mm;margin:4mm}' +
                '*{box-sizing:border-box}html,body{width:100%;height:100%;margin:0}' +
                'body{font:8px Arial,sans-serif;color:#111}' +
                '.recipe-panel{position:relative;display:flex;flex-direction:column;width:25%;height:100%;padding:0 3mm 0 0;border-right:1px dashed #555}' +
                '.print-header{display:flex;align-items:center;gap:3mm;border:1px solid #111;padding:1mm;margin-bottom:1mm}' +
                '.print-header img{width:9mm;height:9mm;object-fit:contain}' +
                '.print-header h1{font-size:8px;text-align:center;text-transform:uppercase;margin:0}' +
                '.print-header p{font-size:7px;text-align:center;text-transform:uppercase;margin:1mm 0 0}' +
                '.details,.items{width:100%;border-collapse:collapse;table-layout:fixed}' +
                '.details th,.details td,.items th,.items td{border:1px solid #555;padding:.45mm .7mm;vertical-align:top;overflow-wrap:anywhere}' +
                '.details th{width:27%;text-align:left;background:#eee;font-size:7px}' +
                '.details td{width:73%}' +
                '.items{margin-top:2mm}.items thead th{background:#eee;text-align:center}' +
                '.items th:first-child,.items td:first-child{width:12%}' +
                '.items th:last-child,.items td:last-child{width:29%}' +
                '.center{text-align:center!important}.right{text-align:right!important}' +
                '.print-footer{margin-top:auto;padding-top:2mm;font-size:7px}' +
                '@media print{html,body{width:100%;height:100%}.recipe-panel{height:100%}}' +
                '</style></head><body><main class="recipe-panel">' +
                '<header class="print-header"><img src="' + escapeHtml(printBrand.logo) + '" alt="Logo">' +
                '<div><h1>' + escapeHtml(printBrand.name) + '</h1><p>Resep Formulasi Finishing</p></div></header>' +
                '<table class="details"><tbody>' + detailsHtml + '</tbody></table>' +
                '<table class="items"><thead><tr><th>No</th><th>Bahan</th><th>Dosis</th></tr></thead>' +
                '<tbody>' + itemsHtml + '</tbody><tfoot>' + totalsHtml + '</tfoot></table>' +
                '<footer class="print-footer">Dicetak ' + escapeHtml(printedAt) + '</footer></main>' +
                '<script>window.addEventListener("load",function(){window.print();});<\/script>' +
                '</body></html>');
            printWindow.document.close();
        };

        var renderItemRows = function() {
            var query = itemSearch.value.trim().toLocaleLowerCase();
            var visibleItems = currentItems.filter(function(item) {
                return [
                    item.trade_name,
                    item.part_no,
                    item.dosage,
                    item.dosage_unit
                ].some(function(value) {
                    return String(value == null ? '' : value).toLocaleLowerCase().includes(query);
                });
            });

            itemRows.innerHTML = '';
            visibleItems.forEach(function(item, index) {
                var row = document.createElement('tr');
                row.innerHTML = '<td class="text-center">' + (index + 1) + '</td>' +
                    '<td>' + escapeHtml(item.trade_name || item.part_no) + '</td>' +
                    '<td>' + escapeHtml(formatDecimal(item.dosage)) + '</td>' +
                    '<td>' + escapeHtml(item.dosage_unit) + '</td>';
                itemRows.appendChild(row);
            });

            if (query && visibleItems.length === 0) {
                setItemModalMessage('Tidak ada bahan atau dosis yang cocok.');
            } else if (currentItems.length === 0) {
                setItemModalMessage('Belum ada bahan untuk versi ini.');
            } else {
                setItemModalMessage('');
            }
        };

        $('#formulationDetailsTable').on('click', '.show-detail-items', function() {
            var detailId = Number($(this).data('detail-id'));
            itemModalTitle.textContent = 'Bahan dan Dosis';
            itemRows.innerHTML = '';
            itemTotals.innerHTML = '';
            currentItems = [];
            currentRecipe = null;
            printRecipeButton.disabled = true;
            versionSummary.replaceChildren();
            versionSummary.classList.add('d-none');
            itemSearch.value = '';
            setItemModalMessage('Memuat data...');
            detailModalInstance.show();

            $.getJSON(baseUrl + '/' + detailId + '/items')
                .done(function(result) {
                    itemModalTitle.textContent = result.part_no + ' · v' + result.version;
                    currentItems = result.items;
                    currentRecipe = result;
                    printRecipeButton.disabled = false;
                    renderVersionSummary(result);
                    renderItemRows();
                    result.totals.forEach(function(total) {
                        var row = document.createElement('tr');
                        row.innerHTML = '<th>Total ' + escapeHtml(total.unit) + '</th>' +
                            '<td colspan="3" class="text-end fw-bold">' + escapeHtml(formatDecimal(total.amount)) + ' ' + escapeHtml(total.unit) + '</td>';
                        itemTotals.appendChild(row);
                    });
                })
                .fail(function(xhr) {
                    var errorMsg = xhr.responseJSON && xhr.responseJSON.error ?
                        xhr.responseJSON.error :
                        'Gagal memuat detail bahan. Silakan coba lagi.';
                    setItemModalMessage(errorMsg);
                    if (window.ERPToast) {
                        window.ERPToast.error(errorMsg);
                    }
                });
        });

        itemSearch.addEventListener('input', renderItemRows);
        printRecipeButton.addEventListener('click', printRecipe);
    })();

    // Handle warehouse settings form submission via AJAX
    document.addEventListener('DOMContentLoaded', function() {
        var warehouseForm = document.getElementById('warehouseSettingsForm');
        var warehouseSelect = document.getElementById('warehouseSelect');

        if (warehouseSelect && warehouseForm) {
            // Show flash messages as toasts if they exist
            <?php if ($message = session()->getFlashdata('success')): ?>
                if (window.ERPToast) window.ERPToast.success(<?= json_encode($message) ?>);
            <?php endif; ?>
            <?php if ($message = session()->getFlashdata('error')): ?>
                if (window.ERPToast) window.ERPToast.error(<?= json_encode($message) ?>);
            <?php endif; ?>

            warehouseSelect.addEventListener('change', function() {
                var formData = new FormData(warehouseForm);

                fetch(warehouseForm.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(function(response) {
                        return response.json().then(function(data) {
                            return {
                                ok: response.ok,
                                status: response.status,
                                data: data
                            };
                        });
                    })
                    .then(function(result) {
                        if (result.ok && result.data.status === 'success') {
                            if (window.ERPToast) {
                                window.ERPToast.success(result.data.message);
                            }
                        } else {
                            if (window.ERPToast) {
                                window.ERPToast.error(result.data.message || 'Gagal menyimpan pengaturan gudang.');
                            }
                        }
                    })
                    .catch(function(error) {
                        console.error('Error:', error);
                        if (window.ERPToast) {
                            window.ERPToast.error('Gagal menyimpan pengaturan gudang. ' + error.message);
                        }
                    });
            });
        }
    });
</script>
<?= $this->endSection() ?>