<?= $this->extend($pageLayout) ?>

<?= $this->section('head') ?>
<style>
    .finishing-form-select .choices.is-focused .choices__inner,
    .finishing-form-select .choices.is-open .choices__inner {
        border-color: #2c7be5;
        box-shadow: 0 0 0 .2rem rgba(44, 123, 229, .2);
    }

    .finishing-chemical-table .choices__list--dropdown .choices__item {
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .finishing-chemical-table {
        overflow-x: auto;
        overflow-y: visible;
    }

    .finishing-chemical-table .choices.is-open {
        z-index: 1090;
    }

    .finishing-chemical-table .choices__list--dropdown {
        width: min(440px, calc(100vw - 2rem));
        max-width: calc(100vw - 2rem);
    }

    .formulation-field-error {
        display: block;
        margin-top: .25rem;
        color: #e63757;
        font-size: .75rem;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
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
$fieldValue = static fn(string $key, string $fallback = ''): string => (string) old($key, $formulation[$key] ?? $initialHeader[$key] ?? $fallback);
$groupOptions = array_values(array_unique(array_filter(array_merge($groupNames, [$fieldValue('group_name')]))));
$processOptions = array_values(array_unique(array_filter(array_merge($processNames, [$fieldValue('process_name')]))));
$segmentOptions = array_values(array_unique(array_filter(array_merge($segments, [$fieldValue('segment')]))));
$tagOptions = array_values(array_unique(array_filter(array_merge($tags, [$fieldValue('tag', 'Produksi')]))));
$currentPartNo = $copyAsNew ? '' : strtoupper($fieldValue('part_no'));
$partNoOptions = $partNos;
if (! $isEdit && $currentPartNo !== '' && ! in_array($currentPartNo, array_column($partNoOptions, 'part_no'), true)) {
    $partNoOptions[] = ['part_no' => $currentPartNo, 'version' => 0];
}
$selectedPartVersion = 0;
foreach ($partNoOptions as $partNoOption) {
    if ($partNoOption['part_no'] === $currentPartNo) {
        $selectedPartVersion = (int) $partNoOption['version'];
        break;
    }
}
$formAction = $isEdit
    ? site_url('warehouse/finishing-formulations/update/' . $formulation['id'])
    : site_url('warehouse/finishing-formulations/store');
?>
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title"><?= esc($title) ?></h5>
            <p class="erp-page-subtitle">Lengkapi informasi header, detail versi, dan komposisi bahan formulasi.</p>
        </div>
        <a class="btn btn-falcon-default btn-sm" href="<?= site_url('warehouse/finishing-formulations') ?>">
            <span class="fas fa-arrow-left me-1" aria-hidden="true"></span>Master Formulasi
        </a>
    </div>
</div>

<?php if ($message = session()->getFlashdata('error')): ?>
    <div class="alert alert-danger" role="alert"><?= esc($message) ?></div>
<?php endif; ?>

<form action="<?= $formAction ?>" method="POST" enctype="multipart/form-data" id="finishingFormulationForm">
    <?= csrf_field() ?>
    <div class="card mb-3">
        <div class="card-header bg-body-tertiary">
            <h6 class="mb-0">Informasi Formulasi</h6>
            <small class="text-body-secondary">Lengkapi header dan detail versi dalam satu formulir.</small>
        </div>
        <div class="card-body">
            <div class="row g-2">
                <div class="col-12">
                    <h6 class="border-bottom pb-2 mb-0">Header</h6>
                    <small class="text-body-secondary">Data ini digunakan bersama oleh seluruh versi formulasi terkait.</small>
                </div>
                <div class="col-12 col-md-4 finishing-form-select">
                    <label class="form-label" for="finishingGroupName">Group Name</label>
                    <select class="form-select" id="finishingGroupName" name="group_name" data-choices-add-choices data-placeholder="Pilih atau ketik Group Name" data-required-message="Group Name wajib diisi." required>
                        <option value=""></option>
                        <?php foreach ($groupOptions as $option): ?>
                            <option value="<?= esc($option, 'attr') ?>" <?= $fieldValue('group_name') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4 finishing-form-select">
                    <label class="form-label" for="finishingProcessName">Process Name</label>
                    <select class="form-select" id="finishingProcessName" name="process_name" data-choices-add-choices data-placeholder="Pilih atau ketik Process Name" data-required-message="Process Name wajib diisi." required>
                        <option value=""></option>
                        <?php foreach ($processOptions as $option): ?>
                            <option value="<?= esc($option, 'attr') ?>" <?= $fieldValue('process_name') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4 finishing-form-select">
                    <label class="form-label" for="finishingSegment">Segment</label>
                    <select class="form-select" id="finishingSegment" name="segment" data-choices-add-choices data-placeholder="Pilih atau ketik Segment">
                        <option value=""></option>
                        <?php foreach ($segmentOptions as $option): ?>
                            <option value="<?= esc($option, 'attr') ?>" <?= $fieldValue('segment') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="finishingNote">Note (Header)</label>
                    <textarea class="form-control" id="finishingNote" name="note" rows="2" maxlength="5000" placeholder="Catatan untuk header formulasi"><?= esc($fieldValue('note')) ?></textarea>
                </div>
                <div class="col-12">
                    <hr class="my-2">
                </div>
                <div class="col-12">
                    <h6 class="border-bottom pb-2 mb-0">Detail Versi</h6>
                    <small class="text-body-secondary">Pilih Part No yang ada untuk membuat versi berikutnya, atau ketik Part No baru untuk memulai v1.</small>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="finishingPartNo">Part No <span class="text-danger" aria-hidden="true">*</span></label>
                    <?php if ($isEdit): ?>
                        <input class="form-control text-uppercase" id="finishingPartNo" name="part_no" maxlength="50" value="<?= esc($fieldValue('part_no'), 'attr') ?>" data-required-message="Part No wajib diisi." readonly required>
                    <?php else: ?>
                        <select class="form-select" id="finishingPartNo" name="part_no" data-choices-add-choices data-placeholder="Pilih atau ketik Part No" data-required-message="Part No wajib diisi." required>
                            <option value=""></option>
                            <?php foreach ($partNoOptions as $option): ?>
                                <?php $partNo = strtoupper((string) $option['part_no']); ?>
                                <option value="<?= esc($partNo, 'attr') ?>" <?= $currentPartNo === $partNo ? 'selected' : '' ?>>
                                    <?= esc($partNo) ?><?= (int) $option['version'] > 0 ? ' · v' . (int) $option['version'] : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="finishingPartNoHelp">Pilihan mengikuti Group Name. Ketik Part No baru jika belum tersedia.</div>
                        <div class="form-text text-danger d-none" id="finishingPartNoError" role="alert"></div>
                        <input type="hidden" id="finishingSourceVersion" name="source_version" value="<?= esc((string) old('source_version', $selectedPartVersion > 0 ? $selectedPartVersion : ''), 'attr') ?>">
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-1">
                    <label class="form-label" for="finishingVersion">Version <span class="text-danger" aria-hidden="true">*</span></label>
                    <input class="form-control" id="finishingVersion" value="v<?= $isEdit ? (int) $formulation['version'] + 1 : ($selectedPartVersion > 0 ? $selectedPartVersion + 1 : 1) ?>" readonly required aria-required="true">
                </div>
                <div class="col-12 col-md-2 finishing-form-select">
                    <label class="form-label" for="finishingStatus">Status <span class="text-danger" aria-hidden="true">*</span></label>
                    <select class="form-select" id="finishingStatus" name="status" data-placeholder="Pilih status" data-required-message="Status wajib dipilih." required>
                        <option value="active" <?= $fieldValue('status', 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
                        <option value="inactive" <?= $fieldValue('status', 'active') === 'inactive' ? 'selected' : '' ?>>Tidak Aktif</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 finishing-form-select">
                    <label class="form-label" for="finishingTag">Tag <span class="text-danger" aria-hidden="true">*</span></label>
                    <select class="form-select" id="finishingTag" name="tag" data-choices-add-choices data-placeholder="Pilih atau ketik Tag" data-required-message="Tag wajib diisi." required>
                        <option value=""></option>
                        <?php foreach ($tagOptions as $option): ?>
                            <option value="<?= esc($option, 'attr') ?>" <?= $fieldValue('tag', 'Produksi') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="finishingDocument">Dokumen</label>
                    <input class="form-control" id="finishingDocument" name="document" type="file" accept=".pdf,.png,.jpg,.jpeg,.webp">
                    <div class="form-text">PDF atau gambar, maksimal 10 MB.</div>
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
                <small class="text-body-secondary">Masukkan dosis dan satuan sesuai metode proses, misalnya g/L atau % owf.</small>
            </div>
            <button class="btn btn-falcon-default btn-sm" type="button" id="addFinishingChemical">
                <span class="fas fa-plus me-1" aria-hidden="true"></span>Tambah Bahan
            </button>
        </div>
        <div class="card-body">
            <div class="finishing-chemical-table">
                <table class="table table-sm align-middle mb-0" id="finishingChemicalTable">
                    <thead>
                        <tr>
                            <th style="width:48px">No</th>
                            <th style="min-width:260px">Bahan Kimia</th>
                            <th style="min-width:150px">Dosis <span class="text-danger" aria-hidden="true">*</span></th>
                            <th style="min-width:150px">Satuan Dosis</th>
                            <th style="width:60px"></th>
                        </tr>
                    </thead>
                    <tbody id="finishingChemicalRows">
                        <?php foreach ($formItems as $index => $item): ?>
                            <tr>
                                <td class="finishing-chemical-sequence"><?= $index + 1 ?></td>
                                <td>
                                    <select class="form-select form-select-sm" name="chemical_id[]" required data-choices-html data-placeholder="Pilih bahan kimia" data-required-message="Bahan kimia wajib dipilih.">
                                        <option value="">Pilih bahan kimia</option>
                                        <?php foreach ($chemicals as $chemical): ?>
                                            <?php
                                            $usageBadges = [];
                                            $usageColors = ['primary', 'success', 'info', 'warning', 'danger', 'secondary'];
                                            foreach (explode(',', (string) ($chemical['usage_tags'] ?? '')) as $usageTag) {
                                                $usageTag = trim($usageTag);
                                                if ($usageTag === '') {
                                                    continue;
                                                }
                                                $tagHash = array_sum(unpack('C*', mb_strtolower($usageTag)) ?: []);
                                                $usageBadges[] = '<span class="badge badge-subtle-' . $usageColors[$tagHash % count($usageColors)] . '">'
                                                    . esc($usageTag) . '</span>';
                                            }
                                            $chemicalLabel = '<div class="chemical-choice-heading"><div class="chemical-choice-name">'
                                                . esc($chemical['trade_name']) . '</div><span class="chemical-choice-tags">'
                                                . implode('', $usageBadges) . '</span></div>'
                                                . '<div class="chemical-choice-details"><small class="chemical-choice-part-no">'
                                                . esc($chemical['part_no']) . '</small></div>';
                                            ?>
                                            <option
                                                value="<?= (int) $chemical['id'] ?>"
                                                data-choices-label="<?= esc($chemicalLabel, 'attr') ?>"
                                                data-choices-search="<?= esc($chemical['trade_name'] . ' ' . $chemical['part_no'] . ' ' . ($chemical['usage_tags'] ?? ''), 'attr') ?>"
                                                <?= (string) ($item['chemical_id'] ?? '') === (string) $chemical['id'] ? 'selected' : '' ?>
                                            >
                                                <?= esc($chemical['part_no']) ?> — <?= esc($chemical['trade_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input
                                            class="form-control"
                                            id="finishingDosage<?= (int) $index ?>"
                                            name="dosage[]"
                                            type="text"
                                            inputmode="decimal"
                                            maxlength="24"
                                            value="<?= esc(rtrim(rtrim(number_format((float) ($item['dosage'] ?? 0), 4, '.', ''), '0'), '.'), 'attr') ?>"
                                            data-required-message="Dosis wajib diisi."
                                            data-calculator
                                            data-calculator-precision="4"
                                            data-calculator-locale-format="false"
                                            data-calculator-trim-trailing-zeros="true"
                                            required
                                            placeholder="0.0000"
                                        >
                                        <button class="btn btn-falcon-default" type="button" data-calculator-trigger="#finishingDosage<?= (int) $index ?>" aria-label="Buka kalkulator dosis" title="Kalkulator">
                                            <span class="fas fa-calculator" aria-hidden="true"></span>
                                        </button>
                                    </div>
                                </td>
                                <td>
                                    <select class="form-select form-select-sm" name="dosage_unit[]" required data-choices-add-choices data-placeholder="Pilih atau ketik satuan" data-required-message="Satuan dosis wajib diisi.">
                                        <option value="">Pilih atau ketik satuan</option>
                                        <?php foreach ($dosageUnits as $unit): ?>
                                            <option value="<?= esc($unit, 'attr') ?>" <?= (string) ($item['dosage_unit'] ?? '') === $unit ? 'selected' : '' ?>><?= esc($unit) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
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
</div>
<?= $this->endSection() ?>


<?= $this->section('scripts') ?>
<script>
    (function() {
        var form = document.getElementById('finishingFormulationForm');
        var versionInput = document.getElementById('finishingVersion');
        var partNoSelect = document.getElementById('finishingPartNo');
        var partNoEndpoint = <?= json_encode(site_url('warehouse/finishing-formulations/part-nos')) ?>;
        var partNoHelp = document.getElementById('finishingPartNoHelp');
        var partNoError = document.getElementById('finishingPartNoError');
        var sourceVersionInput = document.getElementById('finishingSourceVersion');
        var groupSelect = document.getElementById('finishingGroupName');
        var statusSelect = document.getElementById('finishingStatus');
        var tagSelect = document.getElementById('finishingTag');
        var availablePartNos = Object.create(null);
        var loadedPartNo = '';
        var partNoRequest = 0;
        var rows = document.getElementById('finishingChemicalRows');
        var addButton = document.getElementById('addFinishingChemical');
        var validationFeedbackSequence = 0;

        function setSelectValue(select, value) {
            if (!select) {
                return;
            }
            select.value = String(value || '');
            if (window.ERPChoices) {
                window.ERPChoices.setValues(select, select.value);
            }
        }

        function setPartNoDisabled(disabled) {
            if (!partNoSelect) {
                return;
            }
            partNoSelect.disabled = disabled;
            if (window.ERPChoices) {
                window.ERPChoices.setDisabled(partNoSelect, disabled);
            }
        }

        function setPartNoMessage(message, isError) {
            if (partNoError) {
                partNoError.textContent = isError ? message : '';
                partNoError.classList.toggle('d-none', !isError || !message);
            }
            if (partNoHelp && message && !isError) {
                partNoHelp.textContent = message;
            }
        }

        function setVersion(version) {
            versionInput.value = version ? 'v' + version : '';
        }

        function clearRecipe() {
            if (!rows) {
                return;
            }
            var recipeRows = Array.from(rows.querySelectorAll('tr'));
            recipeRows.slice(1).forEach(function(row) { row.remove(); });
            rows.querySelectorAll('tr').forEach(function(row) {
                row.querySelectorAll('input').forEach(function(input) { input.value = ''; });
                row.querySelectorAll('select').forEach(function(select) { setSelectValue(select, ''); });
            });
        }

        function showNewPartDefaults() {
            loadedPartNo = '';
            if (sourceVersionInput) {
                sourceVersionInput.value = '';
            }
            setVersion(1);
            setSelectValue(statusSelect, 'active');
            setSelectValue(tagSelect, 'Produksi');
            clearRecipe();
        }

        function applyPartVersion(data) {
            loadedPartNo = data.part_no;
            sourceVersionInput.value = data.version;
            setVersion(Number(data.version) + 1);
            setSelectValue(statusSelect, data.status);
            setSelectValue(tagSelect, data.tag);
            clearRecipe();
        }

        function loadPartDetails(partNo, groupName) {
            var requestId = ++partNoRequest;
            loadedPartNo = '';
            if (sourceVersionInput) {
                sourceVersionInput.value = '';
            }
            setVersion('');
            setPartNoMessage('Memuat versi terbaru...', false);
            $.getJSON(partNoEndpoint, { group_name: groupName, part_no: partNo })
                .done(function(result) {
                    if (requestId !== partNoRequest || partNoSelect.value !== partNo) {
                        return;
                    }
                    applyPartVersion(result.data);
                    setPartNoMessage('Versi terbaru dipilih. Isi komposisi kimia untuk versi ini.', false);
                })
                .fail(function(xhr) {
                    if (requestId !== partNoRequest) {
                        return;
                    }
                    setPartNoMessage(xhr.responseJSON && xhr.responseJSON.error
                        ? xhr.responseJSON.error
                        : 'Data Part No gagal dimuat. Silakan coba pilih kembali.', true);
                });
        }

        function renderPartNoChoices(parts, selectedPartNo, preserveSelection) {
            availablePartNos = Object.create(null);
            var choices = [{ value: '', label: '', placeholder: true }];
            parts.forEach(function(part) {
                var value = String(part.part_no);
                availablePartNos[value] = Number(part.version);
                choices.push({
                    value: value,
                    label: value + ' · v' + part.version,
                    customProperties: { searchText: value }
                });
            });
            if (selectedPartNo && !Object.prototype.hasOwnProperty.call(availablePartNos, selectedPartNo)) {
                choices.push({ value: selectedPartNo, label: selectedPartNo });
            }
            window.ERPChoices.setChoices(partNoSelect, choices, '');
            setSelectValue(partNoSelect, selectedPartNo);
            if (preserveSelection && Object.prototype.hasOwnProperty.call(availablePartNos, selectedPartNo)) {
                if (Number(sourceVersionInput.value) === availablePartNos[selectedPartNo]) {
                    loadedPartNo = selectedPartNo;
                } else {
                    loadPartDetails(selectedPartNo, groupSelect.value);
                }
            }
        }

        function loadPartNos(groupName, selectedPartNo, preserveSelection) {
            var requestId = ++partNoRequest;
            availablePartNos = Object.create(null);
            loadedPartNo = '';
            if (!groupName) {
                renderPartNoChoices([], '', false);
                setPartNoDisabled(false);
                setPartNoMessage('Pilih Group Name untuk melihat Part No yang tersedia.', false);
                return;
            }
            setPartNoDisabled(true);
            setPartNoMessage('Memuat Part No untuk Group Name...', false);
            $.getJSON(partNoEndpoint, { group_name: groupName })
                .done(function(result) {
                    if (requestId !== partNoRequest || groupSelect.value !== groupName) {
                        return;
                    }
                    renderPartNoChoices(result.data || [], selectedPartNo || '', preserveSelection);
                    setPartNoDisabled(false);
                    setPartNoMessage('Pilih Part No yang ada atau ketik Part No baru.', false);
                })
                .fail(function(xhr) {
                    if (requestId !== partNoRequest) {
                        return;
                    }
                    renderPartNoChoices([], selectedPartNo || '', false);
                    setPartNoDisabled(false);
                    setPartNoMessage(xhr.responseJSON && xhr.responseJSON.error
                        ? xhr.responseJSON.error
                        : 'Daftar Part No gagal dimuat. Part No baru tetap dapat diketik.', true);
                });
        }

        function clearFieldError(field) {
            var feedback = field.dataset.validationFeedbackId
                ? document.getElementById(field.dataset.validationFeedbackId)
                : null;
            if (feedback) {
                feedback.remove();
                delete field.dataset.validationFeedbackId;
            }
            field.removeAttribute('aria-invalid');
            field.removeAttribute('aria-describedby');
        }

        function showFieldError(field, message) {
            clearFieldError(field);
            var feedback = document.createElement('div');
            feedback.className = 'formulation-field-error';
            feedback.id = 'formulationValidation' + validationFeedbackSequence++;
            feedback.setAttribute('role', 'alert');
            feedback.textContent = message;
            var anchor = field.closest('.input-group') || field;
            anchor.insertAdjacentElement('afterend', feedback);
            field.dataset.validationFeedbackId = feedback.id;
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', feedback.id);
        }

        form.addEventListener('invalid', function(event) {
            var field = event.target;
            if (field.matches('select')) {
                return;
            }
            event.preventDefault();
            showFieldError(field, field.validity.valueMissing && field.dataset.requiredMessage
                ? field.dataset.requiredMessage
                : field.validationMessage || 'Field ini wajib diisi.');
        }, true);

        ['input', 'change'].forEach(function(eventName) {
            form.addEventListener(eventName, function(event) {
                if (event.target.matches('input, textarea, select') && event.target.checkValidity()) {
                    clearFieldError(event.target);
                }
            });
        });

        form.addEventListener('submit', function(event) {
            if (partNoSelect && Object.prototype.hasOwnProperty.call(availablePartNos, partNoSelect.value)
                && loadedPartNo !== partNoSelect.value) {
                event.preventDefault();
                setPartNoMessage('Tunggu sampai data versi terbaru selesai dimuat sebelum menyimpan.', true);
                if (groupSelect.value) {
                    loadPartDetails(partNoSelect.value, groupSelect.value);
                }
                return;
            }
            if (!versionInput.value.trim()) {
                event.preventDefault();
                showFieldError(versionInput, 'Version formulasi belum tersedia. Muat ulang halaman.');
                versionInput.focus();
            }
        });

        if (!rows || !addButton) {
            return;
        }

        var template = rows.querySelector('tr').cloneNode(true);
        template.querySelectorAll('.choices').forEach(function(wrapper) {
            var select = wrapper.querySelector('select');
            if (select) {
                wrapper.replaceWith(select);
            }
        });
        template.querySelectorAll('input').forEach(function(input) {
            input.value = '';
        });
        template.querySelectorAll('select').forEach(function(select) {
            select.selectedIndex = 0;
        });

        var dosageIds = Array.from(rows.querySelectorAll('[id^="finishingDosage"]'))
            .map(function(input) {
                return Number(input.id.replace('finishingDosage', ''));
            })
            .filter(Number.isInteger);
        var nextDosageId = dosageIds.length ? Math.max.apply(null, dosageIds) + 1 : 0;
        var updateSequence = function() {
            var allRows = Array.from(rows.querySelectorAll('tr'));
            allRows.forEach(function(row, index) {
                row.querySelector('.finishing-chemical-sequence').textContent = String(index + 1);
                row.querySelector('.move-finishing-chemical-up').disabled = index === 0;
                row.querySelector('.move-finishing-chemical-down').disabled = index === allRows.length - 1;
            });
        };
        addButton.addEventListener('click', function() {
            var row = template.cloneNode(true);
            var dosageInput = row.querySelector('[name="dosage[]"]');
            var dosageId = 'finishingDosage' + nextDosageId++;
            dosageInput.id = dosageId;
            row.querySelector('[data-calculator-trigger]').setAttribute('data-calculator-trigger', '#' + dosageId);
            rows.appendChild(row);
            if (window.ERPChoices) {
                window.ERPChoices.init(row);
            }
            updateSequence();
        });
        rows.addEventListener('showDropdown', function(event) {
            if (event.target.closest('.finishing-chemical-table')) {
                document.querySelector('.finishing-chemical-table').style.overflow = 'visible';
            }
        });
        rows.addEventListener('hideDropdown', function(event) {
            if (event.target.closest('.finishing-chemical-table')) {
                document.querySelector('.finishing-chemical-table').style.overflow = '';
            }
        });
        rows.addEventListener('click', function(event) {
            var button = event.target.closest('button');
            if (!button) {
                return;
            }
            var row = button.closest('tr');
            if (button.classList.contains('move-finishing-chemical-up') && row.previousElementSibling) {
                rows.insertBefore(row, row.previousElementSibling);
            } else if (button.classList.contains('move-finishing-chemical-down') && row.nextElementSibling) {
                rows.insertBefore(row.nextElementSibling, row);
            } else if (button.classList.contains('remove-finishing-chemical')) {
                if (rows.querySelectorAll('tr').length === 1) {
                    row.querySelectorAll('input').forEach(function(input) {
                        input.value = '';
                    });
                    row.querySelectorAll('select').forEach(function(select) {
                        select.selectedIndex = 0;
                    });
                } else {
                    row.remove();
                }
            }
            updateSequence();
        });
        updateSequence();

        if (partNoSelect && window.ERPChoices) {
            partNoSelect.addEventListener('change', function() {
                var selectedPartNo = partNoSelect.value.trim().toUpperCase();
                if (selectedPartNo !== partNoSelect.value) {
                    window.ERPChoices.setChoice(partNoSelect, selectedPartNo);
                    setSelectValue(partNoSelect, selectedPartNo);
                }
                if (!selectedPartNo) {
                    showNewPartDefaults();
                    setPartNoMessage('Pilih Part No yang ada atau ketik Part No baru.', false);
                } else if (Object.prototype.hasOwnProperty.call(availablePartNos, selectedPartNo)) {
                    loadPartDetails(selectedPartNo, groupSelect.value);
                } else {
                    showNewPartDefaults();
                    setPartNoMessage('Part No baru akan disimpan sebagai versi 1.', false);
                }
            });
            groupSelect.addEventListener('change', function() {
                partNoRequest++;
                showNewPartDefaults();
                loadPartNos(groupSelect.value, '', false);
            });
            loadPartNos(groupSelect.value, partNoSelect.value, true);
        }
    })();
</script>
<?= $this->endSection() ?>