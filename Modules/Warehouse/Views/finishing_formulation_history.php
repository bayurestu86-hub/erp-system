<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title">Riwayat Versi Detail</h5>
            <p class="erp-page-subtitle"><?= esc($formulation['part_no']) ?> · <?= esc($formulation['group_name']) ?> · <?= esc($formulation['process_name']) ?> · Versi terbaru v<?= (int) $formulation['version'] ?></p>
        </div>
        <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>">
            <span class="fas fa-arrow-left me-1" aria-hidden="true"></span>Master Formulasi
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle fs-10 mb-0">
                <thead class="bg-body-tertiary">
                    <tr>
                        <th>Version</th>
                        <th>Header</th>
                        <th>Status</th>
                        <th>Tag</th>
                        <th>Last Used</th>
                        <th>Dibuat Oleh</th>
                        <th>Waktu Dibuat</th>
                        <th>Bahan</th>
                        <th>Dokumen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($versions as $version): ?>
                        <tr>
                            <td class="fw-semi-bold">v<?= (int) $version['version'] ?></td>
                            <td>
                                <div><?= esc($version['group_name']) ?> / <?= esc($version['process_name']) ?></div>
                                <div class="text-body-secondary"><?= esc($version['segment']) ?><?= $version['note'] !== '' ? ' · ' . esc($version['note']) : '' ?></div>
                            </td>
                            <td><?= $version['status'] === 'active' ? 'Aktif' : 'Tidak Aktif' ?></td>
                            <td><?= esc($version['tag']) ?></td>
                            <td><?= esc($version['last_used'] ?? '—') ?></td>
                            <td><?= esc($version['changed_by_name'] ?? 'Tidak diketahui') ?></td>
                            <td><?= esc($version['created_at'] ?? '') ?></td>
                            <td>
                                <?php foreach ($version['items'] as $item): ?>
                                    <div><?= esc($item['part_no'] ?? ('ID ' . ($item['chemical_id'] ?? ''))) ?>:
                                        <?= esc(rtrim(rtrim(number_format((float) $item['dosage'], 4, '.', ''), '0'), '.')) ?> <?= esc($item['dosage_unit']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                            <td>
                                <?php if (! empty($version['document_path'])): ?>
                                    <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/finishing-formulations/' . $version['id'] . '/document/0') ?>" aria-label="Unduh dokumen versi <?= (int) $version['version'] ?>">
                                        <span class="fas fa-file-download" aria-hidden="true"></span>
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($versions === []): ?>
                        <tr><td colspan="9" class="text-center text-body-secondary py-4">Belum ada versi formulasi.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
<?= $this->endSection() ?>
