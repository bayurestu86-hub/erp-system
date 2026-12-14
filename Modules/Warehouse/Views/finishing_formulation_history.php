<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0">Riwayat Formulasi Finishing</h5>
            <p class="fs-10 mb-0"><?= esc($formulation['part_no']) ?> · <?= esc($formulation['group_name']) ?> · <?= esc($formulation['process_name']) ?> · Versi aktif v<?= (int) $formulation['version'] ?></p>
        </div>
        <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>">
            <span class="fas fa-arrow-left me-1" aria-hidden="true"></span>Master Finishing
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle fs-10 mb-0">
                <thead class="bg-200">
                    <tr>
                        <th>Versi</th>
                        <th>Part No / Group</th>
                        <th>Process Name</th>
                        <th>Segment / Tag</th>
                        <th>Status</th>
                        <th>Last Used</th>
                        <th>Diubah Oleh</th>
                        <th>Waktu Snapshot</th>
                        <th>Bahan</th>
                        <th>Dokumen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($versions as $version): ?>
                        <?php $snapshot = is_array($version['snapshot']) ? $version['snapshot'] : []; ?>
                        <tr>
                            <td class="fw-semi-bold">v<?= (int) $version['version'] ?></td>
                            <td><?= esc($snapshot['part_no'] ?? '') ?> / <?= esc($snapshot['group_name'] ?? '') ?></td>
                            <td><?= esc($snapshot['process_name'] ?? $snapshot['application_method'] ?? '') ?></td>
                            <td><?= esc($snapshot['segment'] ?? '') ?> / <?= esc($snapshot['tag'] ?? '') ?></td>
                            <td>
                                <?php if (($snapshot['status'] ?? '') === 'active'): ?>
                                    Aktif
                                <?php elseif (($snapshot['status'] ?? '') === 'inactive'): ?>
                                    Tidak Aktif
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= esc($snapshot['last_used'] ?? '—') ?></td>
                            <td><?= esc($version['changed_by_name'] ?? 'Tidak diketahui') ?></td>
                            <td><?= esc($version['created_at'] ?? '') ?></td>
                            <td>
                                <?php foreach (($snapshot['items'] ?? []) as $item): ?>
                                    <div><?= esc($item['part_no'] ?? ('ID ' . ($item['chemical_id'] ?? ''))) ?>:
                                        <?= esc($item['dosage'] ?? '') ?> <?= esc($item['dosage_unit'] ?? '') ?>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                            <td>
                                <?php if (! empty($snapshot['document_path'])): ?>
                                    <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/finishing-formulations/' . $formulation['id'] . '/document/' . $version['version']) ?>" aria-label="Unduh dokumen versi <?= (int) $version['version'] ?>">
                                        <span class="fas fa-file-download" aria-hidden="true"></span>
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($versions === []): ?>
                        <tr><td colspan="10" class="text-center text-700 py-4">Belum ada riwayat perubahan. Versi sebelumnya disimpan ketika formulasi diperbarui.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
