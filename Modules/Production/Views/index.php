<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">

<div class="card mb-3 erp-page-header">
    <div class="card-body">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="fas fa-industry text-primary" aria-hidden="true"></span>
                    <h5 class="mb-0 erp-page-title">Production Control</h5>
                </div>
                <p class="erp-page-subtitle">Pusat kendali proses produksi dyeing dan finishing.</p>
            </div>
            <div class="erp-page-actions">
                <a href="<?= site_url('production/orders') ?>" class="btn btn-primary btn-sm">
                    <span class="fas fa-clipboard-list me-1" aria-hidden="true"></span> Production Order
                </a>
                <a href="<?= site_url('warehouse/finishing-formulations') ?>" class="btn btn-falcon-default btn-sm">
                    <span class="fas fa-flask me-1" aria-hidden="true"></span> Master Formulasi
                </a>
                <a href="<?= site_url('warehouse/chemical-stocks') ?>" class="btn btn-falcon-default btn-sm">
                    <span class="fas fa-boxes me-1" aria-hidden="true"></span> Stok Kimia
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-xl-8">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-1">Alur Kerja Produksi</h6>
                    <p class="text-body-secondary fs-10 mb-0">Urutan kerja utama dari order hingga pencatatan aktual.</p>
                </div>
                <span class="badge bg-primary-subtle text-primary">Production workflow</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <div class="d-flex gap-3 h-100 p-3 rounded-3 bg-body-tertiary">
                            <div class="avatar avatar-xl">
                                <div class="avatar-name rounded-circle bg-primary-subtle text-primary">
                                    <span class="fas fa-clipboard-list" aria-hidden="true"></span>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <h6 class="mb-1">1. Production Order</h6>
                                <p class="fs-10 text-body-secondary mb-0">Gunakan order produksi sebagai dasar rencana proses dan kebutuhan material.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="d-flex gap-3 h-100 p-3 rounded-3 bg-body-tertiary">
                            <div class="avatar avatar-xl">
                                <div class="avatar-name rounded-circle bg-primary-subtle text-primary">
                                    <span class="fas fa-layer-group" aria-hidden="true"></span>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <h6 class="mb-1">2. Process Batch</h6>
                                <p class="fs-10 text-body-secondary mb-0">Kelompokkan kebutuhan proses berdasarkan batch, jenis proses, dan versi formulasi yang digunakan.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="d-flex gap-3 h-100 p-3 rounded-3 bg-body-tertiary">
                            <div class="avatar avatar-xl">
                                <div class="avatar-name rounded-circle bg-primary-subtle text-primary">
                                    <span class="fas fa-flask" aria-hidden="true"></span>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <h6 class="mb-1">3. Material Allocation</h6>
                                <p class="fs-10 text-body-secondary mb-0">Alokasikan chemical dan formulasi ke batch proses sesuai kebutuhan order, bukan berdasarkan FIFO.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="d-flex gap-3 h-100 p-3 rounded-3 bg-body-tertiary">
                            <div class="avatar avatar-xl">
                                <div class="avatar-name rounded-circle bg-primary-subtle text-primary">
                                    <span class="fas fa-weight-hanging" aria-hidden="true"></span>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <h6 class="mb-1">4. Actual Usage</h6>
                                <p class="fs-10 text-body-secondary mb-0">Catat pemakaian aktual, pengembalian, selisih, dan hasil penimbangan per batch.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card h-100">
            <div class="card-header">
                <h6 class="mb-1">Aturan Pengelompokan Batch</h6>
                <p class="text-body-secondary fs-10 mb-0">Prinsip yang harus dijaga pada transaksi produksi.</p>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="d-flex gap-2 mb-3">
                        <span class="fas fa-check-circle text-success mt-1" aria-hidden="true"></span>
                        <span class="fs-10">Satu batch dapat memuat beberapa jenis kain dengan formulasi yang sama.</span>
                    </li>
                    <li class="d-flex gap-2 mb-3">
                        <span class="fas fa-check-circle text-success mt-1" aria-hidden="true"></span>
                        <span class="fs-10">Satu lot dapat menggunakan lebih dari satu versi formulasi.</span>
                    </li>
                    <li class="d-flex gap-2 mb-3">
                        <span class="fas fa-check-circle text-success mt-1" aria-hidden="true"></span>
                        <span class="fs-10">Satu lot dapat memiliki proses berbeda yang berjalan bersamaan, seperti Dipping dan Coating.</span>
                    </li>
                    <li class="d-flex gap-2">
                        <span class="fas fa-check-circle text-success mt-1" aria-hidden="true"></span>
                        <span class="fs-10">Alokasi material mengikuti kebutuhan Production Order dan Process Batch.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
        <div>
            <h6 class="mb-1">Transaksi Produksi</h6>
            <p class="text-body-secondary fs-10 mb-0">Area kerja operasional produksi.</p>
        </div>
        <span class="badge bg-warning-subtle text-warning">Tahap pengembangan</span>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="border rounded-3 p-3 h-100">
                    <span class="fas fa-layer-group fs-5 text-primary mb-3" aria-hidden="true"></span>
                    <h6 class="mb-1">Process Batch</h6>
                    <p class="fs-10 text-body-secondary mb-0">Pembuatan batch proses dan pengelompokan lot kain.</p>
                    <a href="<?= site_url('production/process-batches') ?>" class="btn btn-falcon-default btn-sm mt-3">Buat Process Batch</a>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="border rounded-3 p-3 h-100">
                    <span class="fas fa-vials fs-5 text-primary mb-3" aria-hidden="true"></span>
                    <h6 class="mb-1">Chemical Allocation</h6>
                    <p class="fs-10 text-body-secondary mb-0">Permintaan, alokasi, dan serah-terima chemical per batch.</p>
                    <span class="badge bg-secondary-subtle text-secondary mt-3">Belum tersedia</span>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="border rounded-3 p-3 h-100">
                    <span class="fas fa-balance-scale fs-5 text-primary mb-3" aria-hidden="true"></span>
                    <h6 class="mb-1">Material Usage</h6>
                    <p class="fs-10 text-body-secondary mb-0">Realisasi pemakaian, pengembalian, dan rekonsiliasi.</p>
                    <span class="badge bg-secondary-subtle text-secondary mt-3">Belum tersedia</span>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="border rounded-3 p-3 h-100">
                    <span class="fas fa-chart-line fs-5 text-primary mb-3" aria-hidden="true"></span>
                    <h6 class="mb-1">Batch Monitoring</h6>
                    <p class="fs-10 text-body-secondary mb-0">Pemantauan status batch dan progres aktual proses.</p>
                    <span class="badge bg-secondary-subtle text-secondary mt-3">Belum tersedia</span>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
<?= $this->endSection() ?>
