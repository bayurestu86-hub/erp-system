<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>

<div class="card mb-3">
    <div class="card-body">
        <div class="row flex-between-center">
            <div class="col-sm-auto">
                <h5 class="mb-0"><span class="fas fa-warehouse me-2 text-primary"></span>Gudang</h5>
                <p class="fs-10 mb-0">Kelola master bahan kimia, lokasi gudang, dan saldo stok.</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <span class="fas fa-boxes text-primary fs-4 mb-2"></span>
                <h6>Gudang Kimia</h6>
                <p class="fs-10 text-600">Kelola lokasi penyimpanan dan pantau stok serta riwayat transaksinya.</p>
                <a class="btn btn-falcon-primary btn-sm" href="<?= site_url('warehouse/chemical-warehouses') ?>">Gudang Kimia</a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <span class="fas fa-layer-group text-primary fs-4 mb-2"></span>
                <h6>Formulasi Finishing</h6>
                <p class="fs-10 text-600">Kelola formula, metode aplikasi, komposisi kimia, dokumen, dan riwayat versi finishing.</p>
                <a class="btn btn-falcon-primary btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>">Master Finishing</a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <span class="fas fa-boxes text-primary fs-4 mb-2"></span>
                <h6>Stok Formulasi</h6>
                <p class="fs-10 text-600">Pantau stok formulasi jadi per gudang dan versi, serta catat penerimaan, pengeluaran, saldo awal, dan adjustment.</p>
                <a class="btn btn-falcon-primary btn-sm" href="<?= site_url('warehouse/formulation-stocks') ?>">Stok Formulasi</a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <span class="fas fa-flask text-primary fs-4 mb-2"></span>
                <h6>Master Kimia</h6>
                <p class="fs-10 text-600">Kelola identitas, tag penggunaan, dan supplier bahan kimia.</p>
                <a class="btn btn-falcon-primary btn-sm" href="<?= site_url('warehouse/chemicals') ?>">Master Kimia</a>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>