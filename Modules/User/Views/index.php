<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">

<div class="card mb-3 erp-page-header">
    <div class="card-body">
        <div class="row flex-between-center">
            <div class="col-sm-auto mb-2 mb-sm-0">
                <h5 class="mb-0 erp-page-title">Manajemen Pengguna</h5>
                <p class="erp-page-subtitle">Kelola akun pengguna dan hak akses</p>
            </div>
            <div class="col-sm-auto erp-page-actions">
                <a class="btn btn-falcon-primary btn-sm" href="<?= base_url('user/create') ?>">
                    <span class="fas fa-plus me-1" data-fa-transform="shrink-3"></span>Tambah Pengguna
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 w-100 text-nowrap" id="usersTable">
                <thead class="bg-body-tertiary">
                    <tr>
                        <th class="text-body">No</th>
                        <th class="text-body">Nama</th>
                        <th class="text-body">Email</th>
                        <th class="text-body">Peran</th>
                        <th class="text-body">Status</th>
                        <th class="text-body">Login Terakhir</th>
                        <th class="text-body text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    const esc = (s) => $('<div>').text(s ?? '').html();

    $('#usersTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: '<?= base_url('user/datatable') ?>', type: 'POST' },
        columns: [
            {
                data: null, orderable: false, searchable: false, className: 'text-center',
                render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1
            },
            {
                data: null,
                render: function (data, type, row) {
                    const initial = row.full_name ? row.full_name.charAt(0).toUpperCase() : 'U';
                    const bg = row.role === 'admin' ? 'bg-primary' : row.role === 'manager' ? 'bg-warning' : 'bg-secondary';
                    return `
                        <div class="d-flex align-items-center">
                            <div class="avatar avatar-m me-2">
                                <div class="avatar-name rounded-circle ${bg}"><span class="fs-9 text-white">${esc(initial)}</span></div>
                            </div>
                            <div class="flex-1">
                                <h6 class="mb-0 fs-10">${esc(row.full_name) || 'N/A'}</h6>
                                <p class="fs-11 mb-0 text-500">@${esc(row.username)}</p>
                            </div>
                        </div>`;
                }
            },
            { data: 'email', render: (d) => `<a class="text-800" href="mailto:${esc(d)}">${esc(d)}</a>` },
            {
                data: 'role',
                render: (d) => ({
                    admin:   '<span class="badge badge-subtle-primary"><span class="fas fa-crown me-1"></span>Admin</span>',
                    manager: '<span class="badge badge-subtle-warning"><span class="fas fa-user-tie me-1"></span>Manager</span>',
                    user:    '<span class="badge badge-subtle-secondary"><span class="fas fa-user me-1"></span>User</span>'
                }[d] || esc(d))
            },
            {
                data: 'status',
                render: (d) => d === 'active'
                    ? '<span class="badge badge-subtle-success"><span class="fas fa-check me-1"></span>Aktif</span>'
                    : '<span class="badge badge-subtle-danger"><span class="fas fa-ban me-1"></span>Nonaktif</span>'
            },
            {
                data: 'last_login',
                render: function (d) {
                    if (!d) return '<span class="text-500 fs-11">Belum pernah login</span>';
                    const date = new Date(d.replace(' ', 'T'));
                    return `<span class="fs-11">${date.toLocaleDateString('id-ID', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' })}</span>`;
                }
            },
            {
                data: null, orderable: false, searchable: false, className: 'text-end text-nowrap',
                render: (d, t, row) => `
                    <div class="d-inline-flex flex-nowrap align-items-center gap-2" role="group" aria-label="Aksi pengguna">
                        <a href="<?= base_url('user/edit/') ?>${row.id}" class="btn btn-falcon-default btn-sm" aria-label="Ubah pengguna"><span class="fas fa-edit"></span></a>
                        <form action="<?= base_url('user/delete/') ?>${row.id}" method="post" class="m-0"
                              data-confirm="Yakin ingin menghapus pengguna ini?" data-confirm-ok="Hapus">
                            <input type="hidden" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
                            <button type="submit" class="btn btn-falcon-default btn-sm text-danger" aria-label="Hapus pengguna">
                                <span class="fas fa-trash-alt"></span>
                            </button>
                        </form>
                    </div>`
            },
        ],
        autoWidth: false,
        fixedHeader: { header: true, headerOffset: $('.navbar-top').outerHeight() || 0 },
        order: [[1, 'asc']],
        pageLength: 100,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Semua']],
        language: {
            processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
            emptyTable: 'Belum ada pengguna',
            zeroRecords: 'Tidak ada pengguna yang cocok',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_-_END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(disaring dari _MAX_ data)',
            paginate: { first: '«', previous: '‹', next: '›', last: '»' }
        }
    });
});
</script>
<?= $this->endSection() ?>
