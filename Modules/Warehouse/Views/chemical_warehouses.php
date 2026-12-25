<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-warehouse-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title">Master Gudang</h5>
            <p class="erp-page-subtitle">Kelola lokasi penyimpanan bahan kimia. Buka stok tiap gudang lewat tombol di kolom Aksi.</p>
        </div>
        <button class="btn btn-falcon-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#chemicalWarehouseModal" data-mode="create">
            <span class="fas fa-plus me-1"></span>Tambah Gudang
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="chemicalWarehousesTable">
                <thead class="bg-200">
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama Gudang</th>
                        <th>Lokasi</th>
                        <th class="text-center">Kimia</th>
                        <th class="text-center">Formulasi</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="chemicalWarehouseModal" tabindex="-1" aria-labelledby="chemicalWarehouseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="chemicalWarehouseForm" action="<?= site_url('warehouse/chemical-warehouses/store') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="chemicalWarehouseModalLabel">Tambah Gudang</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="chemicalWarehouseCode">Kode Gudang</label>
                            <input class="form-control" id="chemicalWarehouseCode" name="code" type="text" maxlength="30" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="chemicalWarehouseName">Nama Gudang</label>
                            <input class="form-control" id="chemicalWarehouseName" name="name" type="text" maxlength="120" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="chemicalWarehouseLocation">Lokasi</label>
                            <input class="form-control" id="chemicalWarehouseLocation" name="location" type="text" maxlength="255" placeholder="Lokasi penyimpanan">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="chemicalWarehouseStatus">Status</label>
                            <select class="form-select" id="chemicalWarehouseStatus" name="status" required>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="chemicalWarehouseDescription">Keterangan</label>
                            <textarea class="form-control" id="chemicalWarehouseDescription" name="description" rows="2" maxlength="2000" placeholder="Keterangan tambahan (opsional)"></textarea>
                        </div>
                    </div>
                    <div class="border-top mt-3 pt-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <span class="fw-semi-bold fs-10 text-body-secondary">Ringkasan isi gudang</span>
                            <span class="text-body-tertiary fs-10" id="chemicalWarehouseSummaryHint">Terhitung dari data stok dan formulasi yang terhubung</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis px-3 py-2">Kimia <span class="ms-1" id="chemicalWarehouseChemicalTotal">0</span></span>
                            <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2">Formulasi <span class="ms-1" id="chemicalWarehouseFormulationTotal">0</span></span>
                        </div>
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
    (function() {
        var table = $('#chemicalWarehousesTable');
        if (table.length) {
            var escapeHtml = function(value) {
                return $('<div>').text(value == null ? '' : String(value)).html()
                    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            };
            table.DataTable({
                processing: false,
                serverSide: true,
                ajax: {
                    url: '<?= site_url('warehouse/chemical-warehouses/datatable') ?>',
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
                        data: 'code',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'name',
                        render: $.fn.dataTable.render.text()
                    },
                    {
                        data: 'location',
                        render: $.fn.dataTable.render.text(),
                        defaultContent: ''
                    },
                    {
                        data: 'chemical_total',
                        className: 'text-center',
                        render: function(value) {
                            return '<span class="badge rounded-pill bg-info-subtle text-info-emphasis">' + Number(value || 0).toLocaleString('id-ID') + '</span>';
                        }
                    },
                    {
                        data: 'finishing_formulation_total',
                        className: 'text-center',
                        render: function(value, type, row) {
                            var total = Number(value || 0) + (String(row.formulation_types || '').split(',').indexOf('dyeing') !== -1 ? 1 : 0);
                            return '<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis">' + total.toLocaleString('id-ID') + '</span>';
                        }
                    },
                    {
                        data: 'status',
                        render: function(status) {
                            var active = status === 'active';
                            return '<span class="badge badge-subtle-' + (active ? 'success' : 'secondary') + '">' +
                                (active ? 'Aktif' : 'Nonaktif') + '</span>';
                        }
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end text-nowrap',
                        render: function(data, type, row) {
                            var id = Number(row.id);
                            var formulationLinks = '';
                            var assignedTypes = String(row.formulation_types || '').split(',');
                            if (assignedTypes.indexOf('dyeing') !== -1) {
                                formulationLinks += '<a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/dyeing-formulations') ?>" title="Master Formulasi Dyeing" aria-label="Master Formulasi Dyeing"><span class="fas fa-flask"></span></a>';
                            }
                            if (assignedTypes.indexOf('finishing') !== -1) {
                                formulationLinks += '<a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>" title="Master Formulasi Finishing" aria-label="Master Formulasi Finishing"><span class="fas fa-layer-group"></span></a>';
                            }
                            return '<div class="d-inline-flex flex-nowrap align-items-center gap-2" role="group" aria-label="Aksi gudang">' +
                                formulationLinks +
                                '<a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/chemical-stocks') ?>?warehouse_id=' + id + '" aria-label="Stok Kimia" title="Stok Kimia">' +
                                '<span class="fas fa-boxes me-1"></span><span class="d-none d-xl-inline"></span></a>' +
                                '<button class="btn btn-falcon-default btn-sm" type="button" aria-label="Ubah gudang"' +
                                ' data-bs-toggle="modal" data-bs-target="#chemicalWarehouseModal" data-mode="edit" data-id="' + id + '"' +
                                ' data-code="' + escapeHtml(row.code) + '" data-name="' + escapeHtml(row.name) + '"' +
                                ' data-location="' + escapeHtml(row.location) + '" data-description="' + escapeHtml(row.description) + '"' +
                                ' data-status="' + escapeHtml(row.status) + '" data-chemical-total="' + Number(row.chemical_total || 0) + '"' +
                                ' data-formulation-total="' + (Number(row.finishing_formulation_total || 0) + (String(row.formulation_types || '').split(',').indexOf('dyeing') !== -1 ? 1 : 0)) + '"><span class="fas fa-edit"></span></button>' +
                                '<form class="d-inline-flex m-0" action="<?= site_url('warehouse/chemical-warehouses/delete') ?>/' + id + '" method="POST"' +
                                ' data-confirm="' + escapeHtml('Hapus gudang ' + (row.name || '') + '?') + '" data-confirm-ok="Hapus">' +
                                '<input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">' +
                                '<button class="btn btn-falcon-default btn-sm text-danger" type="submit" aria-label="Hapus gudang">' +
                                '<span class="fas fa-trash-alt"></span></button></form></div>';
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
                    emptyTable: 'Belum ada gudang kimia',
                    zeroRecords: 'Tidak ada gudang yang cocok',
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

        var modal = document.getElementById('chemicalWarehouseModal');
        if (!modal) {
            return;
        }
        modal.addEventListener('show.bs.modal', function(event) {
            var trigger = event.relatedTarget;
            var edit = trigger && trigger.dataset.mode === 'edit';
            var form = document.getElementById('chemicalWarehouseForm');
            document.getElementById('chemicalWarehouseModalLabel').textContent = edit ? 'Ubah Gudang' : 'Tambah Gudang';
            form.action = edit ?
                '<?= site_url('warehouse/chemical-warehouses/update') ?>/' + encodeURIComponent(trigger.dataset.id) :
                '<?= site_url('warehouse/chemical-warehouses/store') ?>';
            document.getElementById('chemicalWarehouseCode').value = edit ? trigger.dataset.code : '';
            document.getElementById('chemicalWarehouseName').value = edit ? trigger.dataset.name : '';
            document.getElementById('chemicalWarehouseLocation').value = edit ? trigger.dataset.location : '';
            document.getElementById('chemicalWarehouseDescription').value = edit ? trigger.dataset.description : '';
            document.getElementById('chemicalWarehouseStatus').value = edit ? trigger.dataset.status : 'active';
            document.getElementById('chemicalWarehouseChemicalTotal').textContent = edit ? Number(trigger.dataset.chemicalTotal || 0).toLocaleString('id-ID') : '0';
            document.getElementById('chemicalWarehouseFormulationTotal').textContent = edit ? Number(trigger.dataset.formulationTotal || 0).toLocaleString('id-ID') : '0';
            document.getElementById('chemicalWarehouseSummaryHint').textContent = edit ? 'Ringkasan data gudang saat ini' : 'Jumlah akan terisi setelah gudang memiliki data';
        });
    })();
</script>
</div>
<?= $this->endSection() ?>