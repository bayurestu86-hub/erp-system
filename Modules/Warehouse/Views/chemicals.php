<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-body">
        <div class="row flex-between-center">
            <div class="col-sm-auto mb-2 mb-sm-0">
                <h5 class="mb-0">Master Kimia</h5>
                <p class="fs-10 mb-0">Daftar bahan kimia untuk proses dyeing dan finishing</p>
            </div>
            <div class="col-sm-auto">
                <a class="btn btn-falcon-default btn-sm me-1" href="<?= site_url('warehouse/chemicals/conversions') ?>">
                    <span class="fas fa-balance-scale me-1"></span>Konfigurasi Converter KG
                </a>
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

<div class="alert alert-info border-0" role="note">
    <span class="fas fa-info-circle me-2"></span>
    Master ini menyimpan identitas dan penggunaan kimia. Konversi satuan diatur secara global di menu Converter KG. Saldo per lokasi dikelola pada <a href="<?= site_url('warehouse/chemical-warehouses') ?>">Gudang Kimia</a>; lot/kedaluwarsa dan harga pembelian belum dicatat.
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="chemicalsTable">
                <thead class="bg-200">
                    <tr>
                        <th class="text-900">No</th>
                        <th class="text-900">Part No.</th>
                        <th class="text-900">Nama Dagang</th>
                        <th class="text-900">Tag Penggunaan</th>
                        <th class="text-900">Supplier</th>
                        <th class="text-900 text-end">Aksi</th>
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
            <form id="chemicalForm" action="<?= site_url('warehouse/chemicals/store') ?>" method="POST" data-full>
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
                </div>
                <div class="modal-footer">
                    <button class="btn btn-falcon-default" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" type="submit"><span class="fas fa-save me-1"></span>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var table = $('#chemicalsTable');
    if (table.length) {
        var escapeHtml = function (value) {
            return $('<div>').text(value == null ? '' : String(value)).html()
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        };
        var badgeClass = function (value) {
            var colors = ['primary', 'success', 'info', 'warning', 'danger', 'secondary'];
            var hash = Array.from(String(value).toLocaleLowerCase()).reduce(function (total, character) {
                return total + character.codePointAt(0);
            }, 0);
            return 'badge-subtle-' + colors[hash % colors.length];
        };
        table.DataTable({
            processing: true,
            serverSide: true,
            ajax: { url: '<?= site_url('warehouse/chemicals/datatable') ?>', type: 'POST' },
            columns: [
                {
                    data: null, orderable: false, searchable: false, className: 'text-center',
                    render: function (data, type, row, meta) { return meta.row + meta.settings._iDisplayStart + 1; }
                },
                { data: 'part_no', render: $.fn.dataTable.render.text() },
                { data: 'trade_name', render: $.fn.dataTable.render.text() },
                {
                    data: 'usage_tags',
                    render: function (value) {
                        return String(value || '').split(',').map(function (tag) {
                            tag = tag.trim();
                            return tag ? '<span class="badge ' + badgeClass(tag) + ' me-1">' + escapeHtml(tag) + '</span>' : '';
                        }).join('');
                    }
                },
                { data: 'supplier', render: $.fn.dataTable.render.text(), defaultContent: '' },
                {
                    data: null, orderable: false, searchable: false, className: 'text-end text-nowrap',
                    render: function (data, type, row) {
                        var id = Number(row.id);
                        return '<div class="d-inline-flex flex-nowrap align-items-center gap-2" role="group" aria-label="Aksi kimia">'
                            + '<button class="btn btn-link btn-sm p-0 text-600" type="button" title="Ubah" aria-label="Ubah kimia"'
                            + ' data-bs-toggle="modal" data-bs-target="#chemicalModal" data-mode="edit"'
                            + ' data-id="' + id + '" data-part-no="' + escapeHtml(row.part_no) + '"'
                            + ' data-trade-name="' + escapeHtml(row.trade_name) + '"'
                            + ' data-usage-tags="' + escapeHtml(row.usage_tags) + '" data-supplier="' + escapeHtml(row.supplier) + '">'
                            + '<span class="fas fa-edit"></span></button>'
                            + '<form class="d-inline-flex m-0" action="<?= site_url('warehouse/chemicals/delete') ?>/' + id + '" method="POST" data-full'
                            + ' onsubmit="return confirm(&quot;Hapus data kimia ini?&quot;)">'
                            + '<input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">'
                            + '<button class="btn btn-link btn-sm p-0 text-danger" type="submit" title="Hapus" aria-label="Hapus kimia">'
                            + '<span class="fas fa-trash-alt"></span></button></form></div>';
                    }
                }
            ],
            autoWidth: false,
            fixedHeader: { header: true, headerOffset: $('.navbar-top').outerHeight() || 0 },
            order: [[2, 'asc']],
            pageLength: 100,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
            language: {
                processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
                emptyTable: 'Belum ada data kimia',
                zeroRecords: 'Tidak ada data kimia yang cocok',
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_-_END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '(disaring dari _MAX_ data)',
                paginate: { first: '«', previous: '‹', next: '›', last: '»' }
            }
        });
    }

    var modal = document.getElementById('chemicalModal');
    if (!modal) { return; }
    modal.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        var edit = trigger && trigger.dataset.mode === 'edit';
        var form = document.getElementById('chemicalForm');
        document.getElementById('chemicalModalLabel').textContent = edit ? 'Ubah Kimia' : 'Tambah Kimia';
        form.action = edit
            ? '<?= site_url('warehouse/chemicals/update') ?>/' + encodeURIComponent(trigger.dataset.id)
            : '<?= site_url('warehouse/chemicals/store') ?>';
        document.getElementById('chemicalPartNo').value = edit ? trigger.dataset.partNo : '';
        document.getElementById('chemicalTradeName').value = edit ? trigger.dataset.tradeName : '';
        var usageTags = edit ? trigger.dataset.usageTags.split(',').map(function (tag) { return tag.trim(); }) : [];
        var supplier = edit ? trigger.dataset.supplier : '';
        window.ERPChoices.setChoice(document.getElementById('chemicalSupplier'), supplier);
        window.ERPChoices.setValues(document.getElementById('chemicalUsageTags'), usageTags);
        window.ERPChoices.setValues(document.getElementById('chemicalSupplier'), supplier);
    });
})();
</script>
<?= $this->endSection() ?>
