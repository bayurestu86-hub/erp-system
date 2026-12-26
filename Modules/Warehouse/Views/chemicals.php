<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body">
        <div class="row flex-between-center">
            <div class="col-sm-auto mb-2 mb-sm-0">
                <h5 class="mb-0 erp-page-title">Master Kimia</h5>
                <p class="erp-page-subtitle">Daftar bahan kimia untuk proses dyeing dan finishing</p>
            </div>
            <div class="col-sm-auto erp-page-actions">
                <button class="btn btn-falcon-default btn-sm me-1" type="button" data-bs-toggle="modal" data-bs-target="#chemicalConversionModal">
                    <span class="fas fa-balance-scale me-1"></span>Converter KG
                </button>
                <a class="btn btn-falcon-default btn-sm me-1" data-full href="<?= site_url('warehouse/chemicals/import') ?>">
                    <span class="fas fa-file-import me-1"></span>Import
                </a>
                <button class="btn btn-falcon-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#chemicalModal" data-mode="create">
                    <span class="fas fa-plus me-1"></span>Tambah Kimia
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="chemicalsTable">
                <thead class="bg-body-tertiary">
                    <tr>
                        <th class="text-body">No</th>
                        <th class="text-body">Part No.</th>
                        <th class="text-body">Nama Dagang</th>
                        <th class="text-body">Tag Penggunaan</th>
                        <th class="text-body">Supplier</th>
                        <th class="text-body text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="chemicalModal" tabindex="-1" aria-labelledby="chemicalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="chemicalForm" action="<?= site_url('warehouse/chemicals/store') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="chemicalModalLabel">Tambah Kimia</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="chemicalPartNo">Part No.</label>
                        <input class="form-control" id="chemicalPartNo" name="part_no" type="text" maxlength="50" placeholder="Part number kimia" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="chemicalTradeName">Nama Dagang</label>
                        <input class="form-control" id="chemicalTradeName" name="trade_name" type="text" maxlength="150" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="chemicalUsageTags">Tag Penggunaan</label>
                        <select class="form-select" id="chemicalUsageTags" name="usage_tags[]" multiple required data-choices-add-choices data-placeholder="Pilih atau ketik tag penggunaan">
                            <?php foreach (array_unique(array_merge(['Dyeing', 'Finishing', 'Pretreatment'], $usageTags)) as $tag): ?>
                                <option value="<?= esc($tag, 'attr') ?>"><?= esc($tag) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Pilih tag yang ada atau tekan Enter untuk menambahkan tag baru.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="chemicalSupplier">Supplier (opsional)</label>
                        <select class="form-select" id="chemicalSupplier" name="supplier" data-choices-add-choices data-placeholder="Pilih atau ketik supplier (opsional)">
                            <option value=""></option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?= esc($supplier, 'attr') ?>"><?= esc($supplier) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Pilih supplier yang sudah ada atau tekan Enter untuk menambahkan supplier baru.</div>
                    </div>
                    <div class="mb-2">
                        <div class="form-check">
                            <input class="form-check-input" id="chemicalIsTracked" name="is_tracked" type="checkbox" value="1" checked>
                            <label class="form-check-label" for="chemicalIsTracked">Stok dilacak</label>
                        </div>
                        <div class="form-text">Matikan untuk bahan yang tidak dihitung stoknya, contohnya air. Bahan ini tidak punya saldo, tidak dialokasikan, dan tidak dipotong saat produksi.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-falcon-default" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" type="submit"><span class="fas fa-save me-1"></span>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="chemicalConversionModal" tabindex="-1" aria-labelledby="chemicalConversionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="chemicalConversionModalLabel">Konfigurasi Converter ke KG</h5>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="fs-10 text-body-secondary mb-3">
                    Atur faktor KG untuk setiap satuan. Faktor berlaku sama untuk semua bahan kimia; satuan yang belum diatur menggunakan faktor 1.
                    Contoh: 1 KG = 1 dan 1 G = 0.001.
                </p>
                <form action="<?= site_url('warehouse/chemicals/conversions/store') ?>" method="POST" class="row g-2 align-items-end mb-4">
                    <?= csrf_field() ?>
                    <div class="col-sm-4">
                        <label class="form-label" for="conversionUnit">Satuan</label>
                        <input class="form-control text-uppercase" id="conversionUnit" name="unit" maxlength="20" placeholder="KG, G, L..." required>
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label" for="conversionFactor">KG per 1 satuan</label>
                        <input class="form-control" id="conversionFactor" name="kg_factor" type="number" min="0.000000001" max="999999999" step="0.000000001" value="1" required>
                    </div>
                    <div class="col-sm-3">
                        <button class="btn btn-primary w-100" type="submit"><span class="fas fa-save me-1"></span>Simpan</button>
                    </div>
                </form>

                <h6 class="mb-2">Faktor Konversi Tersimpan</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle text-nowrap mb-0">
                        <thead>
                            <tr>
                                <th>Satuan</th>
                                <th>KG per 1 satuan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="chemicalConversionRows">
                            <?php foreach ($conversions as $conversion): ?>
                                <?php $conversionFormId = 'conversion-' . (int) $conversion['id']; ?>
                                <tr>
                                    <td>
                                        <form id="<?= esc($conversionFormId, 'attr') ?>" action="<?= site_url('warehouse/chemicals/conversions/update/' . $conversion['id']) ?>" method="POST">
                                            <?= csrf_field() ?>
                                            <input class="form-control form-control-sm text-uppercase" name="unit" value="<?= esc($conversion['unit'], 'attr') ?>" maxlength="20" required aria-label="Satuan">
                                        </form>
                                    </td>
                                    <td>
                                        <input class="form-control form-control-sm" form="<?= esc($conversionFormId, 'attr') ?>" name="kg_factor" type="number" min="0.000000001" max="999999999" step="0.000000001" value="<?= esc(rtrim(rtrim(number_format((float) $conversion['kg_factor'], 9, '.', ''), '0'), '.'), 'attr') ?>" required aria-label="KG per 1 satuan">
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-2">
                                            <button class="btn btn-falcon-primary btn-sm" type="submit" form="<?= esc($conversionFormId, 'attr') ?>">Simpan</button>
                                            <form action="<?= site_url('warehouse/chemicals/conversions/delete/' . $conversion['id']) ?>" method="POST" data-confirm="Hapus faktor konversi ini?" data-confirm-ok="Hapus">
                                                <?= csrf_field() ?>
                                                <button class="btn btn-falcon-default btn-sm text-danger" type="submit" aria-label="Hapus konversi"><span class="fas fa-trash-alt"></span></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($conversions === []): ?>
                                <tr>
                                    <td class="text-center text-body-secondary" colspan="3">Belum ada faktor khusus. Semua satuan menggunakan faktor default 1.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="alert alert-danger mt-3 mb-0 d-none" id="chemicalConversionLoadError" role="alert"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-falcon-default" type="button" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>


<?= $this->section('scripts') ?>
<script>
    (function() {
        var table = $('#chemicalsTable');
        if (table.length) {
            var escapeHtml = function(value) {
                return $('<div>').text(value == null ? '' : String(value)).html()
                    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            };
            var badgeClass = function(value) {
                var colors = ['primary', 'success', 'info', 'warning', 'danger', 'secondary'];
                var hash = Array.from(String(value).toLocaleLowerCase()).reduce(function(total, character) {
                    return total + character.codePointAt(0);
                }, 0);
                return 'badge-subtle-' + colors[hash % colors.length];
            };
            table.DataTable({
                processing: false,
                serverSide: true,
                ajax: {
                    url: '<?= site_url('warehouse/chemicals/datatable') ?>',
                    type: 'POST'
                },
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
                        data: 'trade_name',
                        render: function(data, type, row) {
                            if (type !== 'display') {
                                return data;
                            }
                            var badge = Number(row.is_tracked) === 0 ? ' <span class="badge badge-subtle-secondary">Tidak dilacak</span>' : '';
                            return escapeHtml(data) + badge;
                        }
                    },
                    {
                        data: 'usage_tags',
                        render: function(value) {
                            return String(value || '').split(',').map(function(tag) {
                                tag = tag.trim();
                                return tag ? '<span class="badge ' + badgeClass(tag) + ' me-1">' + escapeHtml(tag) + '</span>' : '';
                            }).join('');
                        }
                    },
                    {
                        data: 'supplier',
                        render: $.fn.dataTable.render.text(),
                        defaultContent: ''
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end text-nowrap',
                        render: function(data, type, row) {
                            var id = Number(row.id);
                            var protectedWater = ['air', 'softwater', 'softener water'].indexOf(String(row.trade_name || '').trim().toLocaleLowerCase()) !== -1;
                            return '<div class="d-inline-flex flex-nowrap align-items-center gap-2" role="group" aria-label="Aksi kimia">' +
                                '<button class="btn btn-falcon-default btn-sm" type="button" aria-label="Ubah kimia"' +
                                ' data-bs-toggle="modal" data-bs-target="#chemicalModal" data-mode="edit"' +
                                ' data-id="' + id + '" data-part-no="' + escapeHtml(row.part_no) + '"' +
                                ' data-trade-name="' + escapeHtml(row.trade_name) + '"' +
                                ' data-tracked="' + (Number(row.is_tracked) === 0 ? '0' : '1') + '"' +
                                ' data-usage-tags="' + escapeHtml(row.usage_tags) + '" data-supplier="' + escapeHtml(row.supplier) + '">' +
                                '<span class="fas fa-edit" aria-hidden="true"></span></button>' +
                                (protectedWater ? '' : '<form class="d-inline-flex m-0" action="<?= site_url('warehouse/chemicals/delete') ?>/' + id + '" method="POST"' +
                                    ' data-confirm="' + escapeHtml('Hapus data kimia ' + (row.trade_name || '') + '?') + '" data-confirm-ok="Hapus">' +
                                    '<input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">' +
                                    '<button class="btn btn-falcon-default btn-sm text-danger" type="submit" aria-label="Hapus kimia">' +
                                    '<span class="fas fa-trash-alt" aria-hidden="true"></span></button></form>') + '</div>';
                        }
                    }
                ],
                autoWidth: false,
                fixedHeader: {
                    header: true,
                    headerOffset: $('.navbar-top').outerHeight() || 0
                },
                order: [
                    [2, 'asc']
                ],
                pageLength: 100,
                language: {
                    emptyTable: 'Belum ada data kimia',
                    zeroRecords: 'Tidak ada data kimia yang cocok',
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
            });
        }

        var conversionModal = document.getElementById('chemicalConversionModal');
        if (conversionModal) {
            var conversionRows = document.getElementById('chemicalConversionRows');
            var conversionLoadError = document.getElementById('chemicalConversionLoadError');
            var conversionRequest = 0;
            var csrfTokenName = '<?= csrf_token() ?>';
            var csrfHash = '<?= csrf_hash() ?>';
            var formatConversionFactor = function(value) {
                var factor = Number(value);
                return Number.isFinite(factor) ? factor.toFixed(9).replace(/\.?0+$/, '') : '';
            };
            conversionModal.addEventListener('show.bs.modal', function() {
                var requestId = ++conversionRequest;
                conversionLoadError.classList.add('d-none');

                fetch('<?= site_url('warehouse/chemicals/conversions/data') ?>', {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json'
                    }
                }).then(function(response) {
                    if (!response.ok) {
                        throw new Error('Daftar faktor konversi gagal dimuat.');
                    }
                    return response.json();
                }).then(function(data) {
                    if (requestId !== conversionRequest) {
                        return;
                    }
                    if (!data || !Array.isArray(data.conversions)) {
                        throw new Error('Data faktor konversi tidak valid.');
                    }

                    if (data.csrfTokenName && data.csrfHash) {
                        csrfTokenName = data.csrfTokenName;
                        csrfHash = data.csrfHash;
                        document.querySelectorAll('#chemicalConversionModal input[name="<?= csrf_token() ?>"]').forEach(function(input) {
                            input.name = csrfTokenName;
                            input.value = csrfHash;
                        });
                    }

                    if (data.conversions.length === 0) {
                        conversionRows.innerHTML = '<tr><td class="text-center text-body-secondary" colspan="3">Belum ada faktor khusus. Semua satuan menggunakan faktor default 1.</td></tr>';
                        return;
                    }

                    conversionRows.innerHTML = data.conversions.map(function(conversion) {
                        var id = Number(conversion.id);
                        if (!Number.isSafeInteger(id) || id < 1) {
                            throw new Error('Data faktor konversi tidak valid.');
                        }
                        var formId = 'conversion-' + id;
                        var unit = escapeHtml(conversion.unit);
                        var factor = escapeHtml(formatConversionFactor(conversion.kg_factor));
                        var updateUrl = '<?= site_url('warehouse/chemicals/conversions/update') ?>/' + id;
                        var deleteUrl = '<?= site_url('warehouse/chemicals/conversions/delete') ?>/' + id;

                        return '<tr><td><form id="' + formId + '" action="' + updateUrl + '" method="POST">' +
                            '<input type="hidden" name="' + escapeHtml(csrfTokenName) + '" value="' + escapeHtml(csrfHash) + '">' +
                            '<input class="form-control form-control-sm text-uppercase" name="unit" value="' + unit + '" maxlength="20" required aria-label="Satuan">' +
                            '</form></td><td><input class="form-control form-control-sm" form="' + formId + '" name="kg_factor" type="number" min="0.000000001" max="999999999" step="0.000000001" value="' + factor + '" required aria-label="KG per 1 satuan">' +
                            '</td><td class="text-end"><div class="d-inline-flex gap-2"><button class="btn btn-falcon-primary btn-sm" type="submit" form="' + formId + '">Simpan</button>' +
                            '<form action="' + deleteUrl + '" method="POST" data-confirm="Hapus faktor konversi ini?" data-confirm-ok="Hapus">' +
                            '<input type="hidden" name="' + escapeHtml(csrfTokenName) + '" value="' + escapeHtml(csrfHash) + '">' +
                            '<button class="btn btn-falcon-default btn-sm text-danger" type="submit" aria-label="Hapus konversi"><span class="fas fa-trash-alt"></span></button>' +
                            '</form></div></td></tr>';
                    }).join('');
                }).catch(function(error) {
                    if (requestId !== conversionRequest) {
                        return;
                    }
                    conversionLoadError.textContent = error instanceof Error ? error.message : 'Daftar faktor konversi gagal dimuat.';
                    conversionLoadError.classList.remove('d-none');
                });
            });
        }
        if (conversionModal && new URLSearchParams(window.location.search).get('open') === 'conversions' && window.bootstrap) {
            var currentUrl = new URL(window.location.href);
            currentUrl.searchParams.delete('open');
            window.history.replaceState(window.history.state, '', currentUrl.pathname + currentUrl.search + currentUrl.hash);
            window.bootstrap.Modal.getOrCreateInstance(conversionModal).show();
        }

        var modal = document.getElementById('chemicalModal');
        if (!modal) {
            return;
        }
        modal.addEventListener('show.bs.modal', function(event) {
            var trigger = event.relatedTarget;
            var edit = trigger && trigger.dataset.mode === 'edit';
            var form = document.getElementById('chemicalForm');
            document.getElementById('chemicalModalLabel').textContent = edit ? 'Ubah Kimia' : 'Tambah Kimia';
            form.action = edit ?
                '<?= site_url('warehouse/chemicals/update') ?>/' + encodeURIComponent(trigger.dataset.id) :
                '<?= site_url('warehouse/chemicals/store') ?>';
            document.getElementById('chemicalPartNo').value = edit ? trigger.dataset.partNo : '';
            document.getElementById('chemicalTradeName').value = edit ? trigger.dataset.tradeName : '';
            document.getElementById('chemicalIsTracked').checked = edit ? trigger.dataset.tracked !== '0' : true;
            var usageTags = edit ? trigger.dataset.usageTags.split(',').map(function(tag) {
                return tag.trim();
            }) : [];
            var supplier = edit ? trigger.dataset.supplier : '';
            window.ERPChoices.setChoice(document.getElementById('chemicalSupplier'), supplier);
            window.ERPChoices.setValues(document.getElementById('chemicalUsageTags'), usageTags);
            window.ERPChoices.setValues(document.getElementById('chemicalSupplier'), supplier);
        });
    })();
</script>
<?= $this->endSection() ?>