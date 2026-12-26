<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body">
        <div class="row flex-between-center">
            <div class="col-sm-auto mb-2 mb-sm-0">
                <h5 class="mb-0 erp-page-title">Periode Akuntansi</h5>
                <p class="erp-page-subtitle">Kelola rentang waktu dan status pembukuan</p>
            </div>
            <div class="col-sm-auto erp-page-actions">
                <button class="btn btn-falcon-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#periodModal" data-mode="create">
                    <span class="fas fa-plus me-1"></span>Tambah Periode
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="accountingPeriodsTable">
                <thead class="bg-body-tertiary">
                    <tr>
                        <th class="text-body">No</th>
                        <th class="text-body">Nama Periode</th>
                        <th class="text-body">Tanggal Mulai</th>
                        <th class="text-body">Tanggal Akhir</th>
                        <th class="text-body">Status</th>
                        <th class="text-body text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="periodModal" tabindex="-1" aria-labelledby="periodModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="periodForm" action="<?= site_url('accounting/periods/store') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="periodModalLabel">Tambah Periode</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="periodName">Nama Periode</label>
                        <input class="form-control" id="periodName" name="name" type="text" maxlength="100" placeholder="Contoh: Tahun Fiskal 2026" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="periodDateRangeDisplay">Rentang Periode</label>
                        <input
                            class="form-control datetimepicker"
                            id="periodDateRange"
                            type="text"
                            placeholder="Pilih tanggal mulai dan akhir"
                            autocomplete="off"
                            data-options='{"mode":"range","dateFormat":"Y-m-d","altInput":true,"altFormat":"d M Y","allowInput":false}'
                            aria-label="Pilih tanggal mulai dan akhir periode"
                            required
                        >
                        <input id="periodStartDate" name="start_date" type="hidden" required>
                        <input id="periodEndDate" name="end_date" type="hidden" required>
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="periodStatus">Status</label>
                        <select class="form-select" id="periodStatus" name="status" required>
                            <option value="open">Terbuka</option>
                            <option value="closed">Ditutup</option>
                            <option value="locked">Terkunci</option>
                        </select>
                        <div class="form-text">Rentang periode tidak boleh bertumpang tindih. Jika periode baru berstatus Terbuka, periode lain yang masih Terbuka akan otomatis ditutup.</div>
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
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var table = $('#accountingPeriodsTable');
    if (table.length) {
        var escapeHtml = function (value) {
            return $('<div>').text(value == null ? '' : String(value)).html()
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        };
        table.DataTable({
            processing: true,
            serverSide: true,
            ajax: { url: '<?= site_url('accounting/periods/datatable') ?>', type: 'POST' },
            columns: [
                {
                    data: null, orderable: false, searchable: false, className: 'text-center',
                    render: function (data, type, row, meta) { return meta.row + meta.settings._iDisplayStart + 1; }
                },
                { data: 'name', render: $.fn.dataTable.render.text() },
                {
                    data: 'start_date',
                    render: function (value, type) {
                        if (type !== 'display' || !value) { return value || ''; }
                        var date = new Date(value + 'T00:00:00');
                        return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                    }
                },
                {
                    data: 'end_date',
                    render: function (value, type) {
                        if (type !== 'display' || !value) { return value || ''; }
                        var date = new Date(value + 'T00:00:00');
                        return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                    }
                },
                {
                    data: 'status',
                    render: function (value) {
                        var labels = { open: 'Terbuka', closed: 'Ditutup', locked: 'Terkunci' };
                        var colors = { open: 'success', closed: 'warning', locked: 'danger' };
                        return '<span class="badge badge-subtle-' + (colors[value] || 'secondary') + '">'
                            + escapeHtml(labels[value] || value) + '</span>';
                    }
                },
                {
                    data: null, orderable: false, searchable: false, className: 'text-end text-nowrap',
                    render: function (data, type, row) {
                        var id = Number(row.id);
                        return '<div class="d-inline-flex flex-nowrap align-items-center gap-2" role="group" aria-label="Aksi periode">'
                            + '<button class="btn btn-falcon-default btn-sm" type="button" aria-label="Ubah periode"'
                            + ' data-bs-toggle="modal" data-bs-target="#periodModal" data-mode="edit"'
                            + ' data-id="' + id + '" data-name="' + escapeHtml(row.name) + '"'
                            + ' data-start-date="' + escapeHtml(row.start_date) + '" data-end-date="' + escapeHtml(row.end_date) + '"'
                            + ' data-status="' + escapeHtml(row.status) + '"><span class="fas fa-edit"></span></button>'
                            + '<form class="d-inline-flex m-0" action="<?= site_url('accounting/periods/delete') ?>/' + id + '" method="POST"'
                            + ' data-confirm="' + escapeHtml('Hapus periode ' + (row.name || '') + '?') + '" data-confirm-ok="Hapus">'
                            + '<input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">'
                            + '<button class="btn btn-falcon-default btn-sm text-danger" type="submit" aria-label="Hapus periode">'
                            + '<span class="fas fa-trash-alt"></span></button></form></div>';
                    }
                }
            ],
            autoWidth: false,
            fixedHeader: { header: true, headerOffset: $('.navbar-top').outerHeight() || 0 },
            order: [[2, 'desc']],
            pageLength: 100,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
            language: {
                processing: '<div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
                emptyTable: 'Belum ada periode akuntansi',
                zeroRecords: 'Tidak ada periode yang cocok',
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_-_END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '(disaring dari _MAX_ data)',
                paginate: { first: '«', previous: '‹', next: '›', last: '»' }
            }
        });
    }

    var modal = document.getElementById('periodModal');
    if (!modal) { return; }
    var rangeInput = document.getElementById('periodDateRange');
    var startDateInput = document.getElementById('periodStartDate');
    var endDateInput = document.getElementById('periodEndDate');
    var dateRangePicker;
    var syncRangeFields = function (selectedDates, dateString, instance) {
        startDateInput.value = selectedDates.length > 0
            ? instance.formatDate(selectedDates[0], 'Y-m-d')
            : '';
        endDateInput.value = selectedDates.length > 1
            ? instance.formatDate(selectedDates[1], 'Y-m-d')
            : '';
    };
    var initializeDateRangePicker = function () {
        if (!window.flatpickr) { return; }
        dateRangePicker = rangeInput._flatpickr || window.flatpickr(
            rangeInput,
            JSON.parse(rangeInput.getAttribute('data-options'))
        );
        if (dateRangePicker.altInput) {
            dateRangePicker.altInput.id = 'periodDateRangeDisplay';
        }
        dateRangePicker.config.onChange.push(syncRangeFields);
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeDateRangePicker, { once: true });
    } else {
        initializeDateRangePicker();
    }

    modal.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        var edit = trigger && trigger.dataset.mode === 'edit';
        var form = document.getElementById('periodForm');
        document.getElementById('periodModalLabel').textContent = edit ? 'Ubah Periode' : 'Tambah Periode';
        form.action = edit
            ? '<?= site_url('accounting/periods/update') ?>/' + encodeURIComponent(trigger.dataset.id)
            : '<?= site_url('accounting/periods/store') ?>';
        document.getElementById('periodName').value = edit ? trigger.dataset.name : '';
        if (dateRangePicker) {
            var dates = edit ? [trigger.dataset.startDate, trigger.dataset.endDate] : [];
            dateRangePicker.setDate(dates, false, 'Y-m-d');
            syncRangeFields(dateRangePicker.selectedDates, '', dateRangePicker);
        } else {
            startDateInput.value = edit ? trigger.dataset.startDate : '';
            endDateInput.value = edit ? trigger.dataset.endDate : '';
        }
        var statusSelect = document.getElementById('periodStatus');
        var statusValue = edit ? trigger.dataset.status : 'open';
        statusSelect.value = statusValue;
        if (window.ERPChoices) {
            window.ERPChoices.setValues(statusSelect, statusValue);
        }
    });
})();
</script>
<?= $this->endSection() ?>
