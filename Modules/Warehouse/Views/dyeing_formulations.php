<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="card">
    <div class="card-body">
        <h5 class="mb-1">Formulasi Dyeing</h5>
        <p class="text-700 mb-3">Master formulasi Dyeing belum tersedia. Metode dan struktur Dyeing akan dibuat terpisah dari Finishing.</p>
        <a class="btn btn-falcon-primary btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>">
            <span class="fas fa-layer-group me-1" aria-hidden="true"></span>Formulasi Finishing
        </a>
    </div>
</div>
<?= $this->endSection() ?>
