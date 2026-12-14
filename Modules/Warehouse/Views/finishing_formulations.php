<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0">Master Formulasi Finishing</h5>
            <p class="fs-10 mb-0">Kelola formula finishing, Process Name, komposisi kimia, dokumen, dan riwayat versi.</p>
        </div>
        <a class="btn btn-falcon-primary btn-sm" href="<?= site_url('warehouse/finishing-formulations/create') ?>">
            <span class="fas fa-plus me-1" aria-hidden="true"></span>Tambah Formula
        </a>
    </div>
</div>

<?php if ($message = session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="status"><?= esc($message) ?></div>
<?php endif; ?>
<?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc($message) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="finishingFormulationGroupMode">
            <label class="form-check-label" for="finishingFormulationGroupMode">Tampilkan berdasarkan Group Name</label>
            <div class="form-text">Nonaktif: tampil semua versi. Aktif: tampil versi aktif dan dikelompokkan menurut Group Name.</div>
        </div>
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped align-middle fs-10 mb-0 w-100 text-nowrap" id="finishingFormulationsTable">
                <thead class="bg-200">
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
                        <th>Bahan</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Dokumen</th>
                        <th class="text-end">Aksi</th>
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
    var table = $('#finishingFormulationsTable');
    if (!table.length) { return; }
    var groupMode = $('#finishingFormulationGroupMode');

    var escapeHtml = function (value) {
        return $('<div>').text(value == null ? '' : String(value)).html()
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    };
    var dataTable = table.DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '<?= site_url('warehouse/finishing-formulations/datatable') ?>',
            type: 'POST',
            data: function (request) { request.table_mode = groupMode.prop('checked') ? 'group' : 'all'; }
        },
        columns: [
            {
                data: null, orderable: false, searchable: false, className: 'text-center',
                render: function (data, type, row, meta) { return meta.row + meta.settings._iDisplayStart + 1; }
            },
            { data: 'part_no', render: $.fn.dataTable.render.text() },
            { data: 'group_name', render: $.fn.dataTable.render.text() },
            { data: 'process_name', render: $.fn.dataTable.render.text() },
            { data: 'segment', render: $.fn.dataTable.render.text(), defaultContent: '' },
            {
                data: 'version', className: 'text-center',
                render: function (value, type) { return type === 'display' ? 'v' + Number(value) : value; }
            },
            { data: 'last_used', render: $.fn.dataTable.render.text(), defaultContent: '—' },
            {
                data: 'status',
                render: function (value) {
                    var active = value === 'active';
                    return '<span class="badge badge-subtle-' + (active ? 'success' : 'secondary') + '">'
                        + (active ? 'Aktif' : 'Tidak Aktif') + '</span>';
                }
            },
            { data: 'tag', render: $.fn.dataTable.render.text(), defaultContent: '' },
            {
                data: 'item_summary',
                render: function (value, type) {
                    if (type !== 'display') { return value || ''; }
                    var text = value || '—';
                    return '<span title="' + escapeHtml(text) + '">' + escapeHtml(text) + '</span>';
                },
                defaultContent: '—'
            },
            { data: 'total_summary', className: 'text-end', render: $.fn.dataTable.render.text(), defaultContent: '—' },
            {
                data: null, orderable: false, searchable: false, className: 'text-center',
                render: function (data, type, row) {
                    if (!row.document_path) { return '—'; }
                    var version = Number(row.is_current) === 1 ? 0 : Number(row.version);
                    var url = '<?= site_url('warehouse/finishing-formulations') ?>/' + Number(row.id) + '/document/' + version;
                    return '<a class="btn btn-falcon-default btn-sm" href="' + url + '" aria-label="Unduh dokumen">'
                        + '<span class="fas fa-file-download" aria-hidden="true"></span></a>';
                }
            },
            {
                data: null, orderable: false, searchable: false, className: 'text-end text-nowrap',
                render: function (data, type, row) {
                    var id = Number(row.id);
                    var baseUrl = '<?= site_url('warehouse/finishing-formulations') ?>';
                    var actions = '<div class="d-inline-flex gap-1">';
                    if (Number(row.is_current) === 1) {
                        actions += '<a class="btn btn-falcon-default btn-sm" href="' + baseUrl + '/edit/' + id + '" aria-label="Ubah formula"><span class="fas fa-edit" aria-hidden="true"></span></a>';
                    }
                    actions += '<a class="btn btn-falcon-default btn-sm" href="' + baseUrl + '/history/' + id + '" aria-label="Riwayat versi"><span class="fas fa-history" aria-hidden="true"></span></a>';
                    return actions + '</div>';
                }
            }
        ],
        autoWidth: false,
        fixedHeader: { header: true, headerOffset: $('.navbar-top').outerHeight() || 0 },
        order: [[2, 'asc'], [1, 'asc'], [5, 'desc']],
        pageLength: 100,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All / Semua']],
        drawCallback: function () {
            if (!groupMode.prop('checked')) { return; }
            var api = this.api();
            var rows = api.rows({ page: 'current' }).nodes();
            var lastGroup = null;
            api.column(2, { page: 'current' }).data().each(function (groupName, index) {
                if (groupName !== lastGroup) {
                    $(rows).eq(index).before(
                        '<tr class="table-primary formulation-group-row"><td colspan="13" class="fw-bold">'
                        + escapeHtml(groupName) + '</td></tr>'
                    );
                    lastGroup = groupName;
                }
            });
        },
        language: {
            processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
            emptyTable: 'Belum ada formulasi finishing',
            zeroRecords: 'Tidak ada formulasi yang cocok',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_-_END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(disaring dari _MAX_ data)',
            paginate: { first: '«', previous: '‹', next: '›', last: '»' }
        }
    });
    groupMode.on('change', function () { dataTable.ajax.reload(); });
})();
</script>
<?= $this->endSection() ?>
