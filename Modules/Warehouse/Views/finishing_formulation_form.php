<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<?php
$oldChemicalIds = old('chemical_id');
$oldDosages = old('dosage');
$oldUnits = old('dosage_unit');
if (is_array($oldChemicalIds) && is_array($oldDosages) && is_array($oldUnits)) {
    $formItems = [];
    foreach ($oldChemicalIds as $index => $chemicalId) {
        $formItems[] = [
            'chemical_id' => $chemicalId,
            'dosage'      => $oldDosages[$index] ?? '',
            'dosage_unit' => $oldUnits[$index] ?? '',
        ];
    }
} else {
    $formItems = $items;
}
if ($formItems === []) {
    $formItems = [['chemical_id' => '', 'dosage' => '', 'dosage_unit' => '']];
}
$fieldValue = static fn (string $key, string $fallback = ''): string => (string) old($key, $formulation[$key] ?? $fallback);
$groupOptions = array_values(array_unique(array_filter(array_merge($groupNames, [$fieldValue('group_name')]))));
$processOptions = array_values(array_unique(array_filter(array_merge($processNames, [$fieldValue('process_name')]))));
$segmentOptions = array_values(array_unique(array_filter(array_merge($segments, [$fieldValue('segment')]))));
$tagOptions = array_values(array_unique(array_filter(array_merge($tags, [$fieldValue('tag', 'Produksi')]))));
$formAction = $isEdit
    ? site_url('warehouse/finishing-formulations/update/' . $formulation['id'])
    : site_url('warehouse/finishing-formulations/store');
?>
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0"><?= esc($title) ?></h5>
            <p class="fs-10 mb-0">Dokumen PDF atau gambar maksimal 10 MB. Nomor versi diisi manual; versi sebelumnya tersimpan di riwayat.</p>
        </div>
        <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>">
            <span class="fas fa-arrow-left me-1" aria-hidden="true"></span>Master Finishing
        </a>
    </div>
</div>

<?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc($message) ?></div>
<?php endif; ?>

<form action="<?= $formAction ?>" method="POST" enctype="multipart/form-data" id="finishingFormulationForm">
    <?= csrf_field() ?>
    <div class="card mb-3">
        <div class="card-header bg-body-tertiary"><h6 class="mb-0">Informasi Formula</h6></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="finishingPartNo">Part No</label>
                    <input class="form-control text-uppercase" id="finishingPartNo" name="part_no" maxlength="50" value="<?= esc($fieldValue('part_no'), 'attr') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="finishingGroupName">Group Name</label>
                    <select class="form-select finishing-select2" id="finishingGroupName" name="group_name" data-placeholder="Pilih atau ketik Group Name" required>
                        <option value=""></option>
                        <?php foreach ($groupOptions as $option): ?>
                            <option value="<?= esc($option, 'attr') ?>" <?= $fieldValue('group_name') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="finishingProcessName">Process Name</label>
                    <select class="form-select finishing-select2" id="finishingProcessName" name="process_name" data-placeholder="Pilih atau ketik Process Name" required>
                        <option value=""></option>
                        <?php foreach ($processOptions as $option): ?>
                            <option value="<?= esc($option, 'attr') ?>" <?= $fieldValue('process_name') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="finishingSegment">Segment</label>
                    <select class="form-select finishing-select2" id="finishingSegment" name="segment" data-placeholder="Pilih atau ketik Segment">
                        <option value=""></option>
                        <?php foreach ($segmentOptions as $option): ?>
                            <option value="<?= esc($option, 'attr') ?>" <?= $fieldValue('segment') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="finishingVersion">Version</label>
                    <input class="form-control" id="finishingVersion" name="version" type="number" min="1" max="2147483647" step="1" value="<?= esc($fieldValue('version', '1'), 'attr') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="finishingLastUsed">Last Used</label>
                    <input class="form-control" id="finishingLastUsed" value="<?= esc($fieldValue('last_used'), 'attr') ?>" placeholder="Belum pernah digunakan" readonly>
                    <div class="form-text">Dicatat otomatis saat formulasi digunakan.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="finishingStatus">Status</label>
                    <select class="form-select" id="finishingStatus" name="status" required>
                        <option value="active" <?= $fieldValue('status', 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
                        <option value="inactive" <?= $fieldValue('status', 'active') === 'inactive' ? 'selected' : '' ?>>Tidak Aktif</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="finishingTag">Tag</label>
                    <select class="form-select finishing-select2" id="finishingTag" name="tag" data-placeholder="Pilih atau ketik Tag" required>
                        <option value=""></option>
                        <?php foreach ($tagOptions as $option): ?>
                            <option value="<?= esc($option, 'attr') ?>" <?= $fieldValue('tag', 'Produksi') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="finishingNote">Note</label>
                    <textarea class="form-control" id="finishingNote" name="note" rows="3" maxlength="5000"><?= esc($fieldValue('note')) ?></textarea>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="finishingDocument">Dokumen</label>
                    <input class="form-control" id="finishingDocument" name="document" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp">
                    <div class="form-text">Format PDF, PNG, JPG, JPEG, WEBP. Kosongkan untuk mempertahankan dokumen yang sekarang.</div>
                    <?php if ($isEdit && ! empty($formulation['document_path'])): ?>
                        <a class="btn btn-falcon-default btn-sm mt-2" href="<?= site_url('warehouse/finishing-formulations/' . $formulation['id'] . '/document/0') ?>">
                            <span class="fas fa-file-download me-1" aria-hidden="true"></span>Unduh Dokumen v<?= (int) $formulation['version'] ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-body-tertiary d-flex justify-content-between align-items-center gap-2">
            <div>
                <h6 class="mb-0">Komposisi Kimia</h6>
                <small class="text-700">Masukkan dosis dan satuan sesuai metode proses, misalnya g/L atau % owf.</small>
            </div>
            <button class="btn btn-falcon-default btn-sm" type="button" id="addFinishingChemical">
                <span class="fas fa-plus me-1" aria-hidden="true"></span>Tambah Bahan
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0" id="finishingChemicalTable">
                    <thead>
                        <tr>
                            <th style="width:48px">No</th>
                            <th style="min-width:260px">Bahan Kimia</th>
                            <th style="min-width:150px">Dosis</th>
                            <th style="min-width:150px">Satuan Dosis</th>
                            <th style="width:60px"></th>
                        </tr>
                    </thead>
                    <tbody id="finishingChemicalRows">
                        <?php foreach ($formItems as $index => $item): ?>
                            <tr>
                                <td class="finishing-chemical-sequence"><?= $index + 1 ?></td>
                                <td>
                                    <select class="form-select form-select-sm" name="chemical_id[]" required>
                                        <option value="">Pilih bahan kimia</option>
                                        <?php foreach ($chemicals as $chemical): ?>
                                            <option value="<?= (int) $chemical['id'] ?>" <?= (string) ($item['chemical_id'] ?? '') === (string) $chemical['id'] ? 'selected' : '' ?>>
                                                <?= esc($chemical['part_no']) ?> — <?= esc($chemical['trade_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input class="form-control form-control-sm" name="dosage[]" type="number" min="0.000001" max="999999999999.999999" step="0.000001" value="<?= esc($item['dosage'] ?? '', 'attr') ?>" required></td>
                                <td><input class="form-control form-control-sm" name="dosage_unit[]" maxlength="30" placeholder="g/L, % owf..." value="<?= esc($item['dosage_unit'] ?? '', 'attr') ?>" required></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button class="btn btn-falcon-default btn-sm move-finishing-chemical-up" type="button" aria-label="Naikkan urutan">
                                            <span class="fas fa-chevron-up" aria-hidden="true"></span>
                                        </button>
                                        <button class="btn btn-falcon-default btn-sm move-finishing-chemical-down" type="button" aria-label="Turunkan urutan">
                                            <span class="fas fa-chevron-down" aria-hidden="true"></span>
                                        </button>
                                        <button class="btn btn-falcon-default btn-sm text-danger remove-finishing-chemical" type="button" aria-label="Hapus bahan">
                                            <span class="fas fa-trash-alt" aria-hidden="true"></span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($chemicals === []): ?>
                    <div class="alert alert-warning mt-3 mb-0" role="alert">Tambahkan bahan kimia di Master Kimia sebelum membuat formulasi.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mb-4">
        <a class="btn btn-falcon-default" href="<?= site_url('warehouse/finishing-formulations') ?>">Batal</a>
        <button class="btn btn-primary" type="submit" <?= $chemicals === [] ? 'disabled' : '' ?>>
            <span class="fas fa-save me-1" aria-hidden="true"></span>Simpan Formula
        </button>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    $('.finishing-select2').each(function () {
        var select = $(this);
        select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            tags: true,
            placeholder: select.data('placeholder'),
            allowClear: true
        });
    });

    var rows = document.getElementById('finishingChemicalRows');
    var addButton = document.getElementById('addFinishingChemical');
    if (!rows || !addButton) { return; }

    var template = rows.querySelector('tr').cloneNode(true);
    template.querySelectorAll('input').forEach(function (input) { input.value = ''; });
    template.querySelectorAll('select').forEach(function (select) { select.selectedIndex = 0; });

    var updateSequence = function () {
        var allRows = Array.from(rows.querySelectorAll('tr'));
        allRows.forEach(function (row, index) {
            row.querySelector('.finishing-chemical-sequence').textContent = String(index + 1);
            row.querySelector('.move-finishing-chemical-up').disabled = index === 0;
            row.querySelector('.move-finishing-chemical-down').disabled = index === allRows.length - 1;
        });
    };
    addButton.addEventListener('click', function () {
        rows.appendChild(template.cloneNode(true));
        updateSequence();
    });
    rows.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button) { return; }
        var row = button.closest('tr');
        if (button.classList.contains('move-finishing-chemical-up') && row.previousElementSibling) {
            rows.insertBefore(row, row.previousElementSibling);
        } else if (button.classList.contains('move-finishing-chemical-down') && row.nextElementSibling) {
            rows.insertBefore(row.nextElementSibling, row);
        } else if (button.classList.contains('remove-finishing-chemical')) {
            if (rows.querySelectorAll('tr').length === 1) {
                row.querySelectorAll('input').forEach(function (input) { input.value = ''; });
                row.querySelectorAll('select').forEach(function (select) { select.selectedIndex = 0; });
            } else {
                row.remove();
            }
        }
        updateSequence();
    });
    updateSequence();
})();
</script>
<?= $this->endSection() ?>
