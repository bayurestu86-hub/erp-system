<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>

<div class="card mb-3 erp-page-header">
    <div class="card-body">
        <div class="row flex-between-center">
            <div class="col-sm-auto">
                <h5 class="mb-0 erp-page-title"><span class="fas fa-industry me-2 text-primary"></span>Produksi</h5>
                <p class="erp-page-subtitle">Modul Production siap dikembangkan.</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body fs-10">
        <p class="mb-2">Letak file modul ini:</p>
        <ul class="mb-0">
            <li><code>Modules/Production/Controllers</code> &mdash; controller (extend <code>App\Controllers\BaseController</code>)</li>
            <li><code>Modules/Production/Views</code> &mdash; view (mulai dengan <code>$this->extend($pageLayout)</code>)</li>
            <li><code>Modules/Production/Models</code> &mdash; model</li>
            <li><code>Modules/Production/Config/Routes.php</code> &mdash; route modul</li>
            <li><code>Modules/Production/module.php</code> &mdash; menu sidebar</li>
        </ul>
    </div>
</div>

<?= $this->endSection() ?>