<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>

<div class="card mb-3">
    <div class="card-body">
        <div class="row flex-between-center">
            <div class="col-sm-auto mb-2 mb-sm-0">
                <h5 class="mb-0">Tambah Pengguna Baru</h5>
                <p class="fs-10 mb-0">Buat akun pengguna sistem</p>
            </div>
            <div class="col-sm-auto">
                <a class="btn btn-falcon-default btn-sm" href="<?= base_url('user') ?>">
                    <span class="fas fa-arrow-left me-1"></span>Kembali ke Pengguna
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?= $this->include('Modules\User\Views\_form') ?>
    </div>
</div>

<?= $this->endSection() ?>
