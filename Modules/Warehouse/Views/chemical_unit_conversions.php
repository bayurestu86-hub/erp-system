<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title">Konfigurasi Converter ke KG</h5>
            <p class="erp-page-subtitle">Atur satu faktor KG untuk setiap satuan. Faktor berlaku sama untuk semua bahan kimia; konversi yang belum diatur menggunakan faktor 1.</p>
        </div>
        <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/chemicals') ?>">
            <span class="fas fa-arrow-left me-1"></span>Master Kimia
        </a>
    </div>
</div>

<div class="alert alert-info border-0" role="note">
    Contoh: 1 KG = faktor 1; 1 G = faktor 0.001. Satuan seperti L atau PCS juga menggunakan faktor global yang sama untuk semua bahan kimia. Faktor diterapkan pada card total gudang.
</div>

<div class="card mb-3">
    <div class="card-header bg-body-tertiary">
        <h6 class="mb-0">Tambah atau Ubah Konversi</h6>
    </div>
    <div class="card-body">
        <form action="<?= site_url('warehouse/chemicals/conversions/store') ?>" method="POST" class="row g-3 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-4">
                <label class="form-label" for="conversionUnit">Satuan</label>
                <input class="form-control text-uppercase" id="conversionUnit" name="unit" maxlength="20" placeholder="KG, G, L..." required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="conversionFactor">KG per 1 satuan</label>
                <input class="form-control" id="conversionFactor" name="kg_factor" type="number" min="0.000000001" max="999999999" step="0.000000001" value="1" required>
            </div>
            <div class="col-md-4">
                <button class="btn btn-primary w-100" type="submit"><span class="fas fa-save me-1"></span>Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-body-tertiary">
        <h6 class="mb-0">Faktor Konversi Tersimpan</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Satuan</th>
                        <th>KG per 1 satuan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($conversions as $conversion): ?>
                        <tr>
                            <td>
                                <form id="conversion-<?= (int) $conversion['id'] ?>" action="<?= site_url('warehouse/chemicals/conversions/update/' . $conversion['id']) ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <input class="form-control form-control-sm text-uppercase" name="unit" value="<?= esc($conversion['unit'], 'attr') ?>" maxlength="20" required>
                                </form>
                            </td>
                            <td>
                                <input class="form-control form-control-sm" form="conversion-<?= (int) $conversion['id'] ?>" name="kg_factor" type="number" min="0.000000001" max="999999999" step="0.000000001" value="<?= esc(rtrim(rtrim(number_format((float) $conversion['kg_factor'], 9, '.', ''), '0'), '.'), 'attr') ?>" required>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <button class="btn btn-falcon-primary btn-sm" type="submit" form="conversion-<?= (int) $conversion['id'] ?>">Simpan</button>
                                    <form action="<?= site_url('warehouse/chemicals/conversions/delete/' . $conversion['id']) ?>" method="POST" data-confirm="Hapus faktor konversi ini?" data-confirm-ok="Hapus">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-falcon-default btn-sm text-danger" type="submit" aria-label="Hapus konversi"><span class="fas fa-trash-alt"></span></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($conversions === []): ?>
                        <tr><td class="text-center text-body-secondary" colspan="3">Belum ada faktor khusus. Semua satuan menggunakan faktor default 1.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
<?= $this->endSection() ?>
