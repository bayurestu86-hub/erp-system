<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<?php
$warehouseId = (int) $warehouse['id'];
$stockUrl = site_url('warehouse/chemical-warehouses/' . $warehouseId . '/stock');
$hasUploadedWorkbook = ! empty($hasUploadedWorkbook);
$importFields = $importFields ?? ['part_no', 'chemical_name', 'quantity', 'unit'];
$rowCount = count($importRows);
$defaultHeaderRow = $rowCount > 1 ? 1 : 0;
$defaultStartRow = $rowCount > 1 ? 2 : 1;
$fieldLabels = [
    'part_no'       => 'Part No.',
    'chemical_name' => 'Nama Kimia',
    'quantity'      => 'Saldo Available',
    'unit'          => 'Satuan',
];
?>
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title">Import Saldo Awal Kimia</h5>
            <p class="erp-page-subtitle">
                <span class="badge badge-subtle-primary"><?= esc($warehouse['code']) ?></span> <?= esc($warehouse['name']) ?>
                · Periode <?= esc($period['name']) ?>
                · Unggah file, pilih sheet, petakan kolom, dan import baris terpilih.
            </p>
        </div>
        <a class="btn btn-falcon-default btn-sm" data-full href="<?= $stockUrl ?>">
            <span class="fas fa-arrow-left me-1"></span>Stok
        </a>
    </div>
</div>

<div class="card theme-wizard mb-3" id="chemicalOpeningImportWizard">
    <div class="card-header bg-body-tertiary pt-3 pb-2">
        <ul class="nav nav-pills mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="chemicalOpeningImportTab1" data-wizard-step="1" data-bs-toggle="pill" data-bs-target="#chemicalOpeningImportPane1" type="button" role="tab" aria-controls="chemicalOpeningImportPane1" aria-selected="true">
                    <span class="fas fa-file-upload me-2"></span><span class="d-none d-md-inline-block fs-10">File &amp; Sheet</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $importRows === [] ? 'disabled' : '' ?>" id="chemicalOpeningImportTab2" data-wizard-step="2" data-bs-toggle="pill" data-bs-target="#chemicalOpeningImportPane2" type="button" role="tab" aria-controls="chemicalOpeningImportPane2" aria-selected="false" <?= $importRows === [] ? 'disabled aria-disabled="true"' : '' ?>>
                    <span class="fas fa-table me-2"></span><span class="d-none d-md-inline-block fs-10">Pemetaan &amp; Preview</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $importRows === [] ? 'disabled' : '' ?>" id="chemicalOpeningImportTab3" data-wizard-step="3" data-bs-toggle="pill" data-bs-target="#chemicalOpeningImportPane3" type="button" role="tab" aria-controls="chemicalOpeningImportPane3" aria-selected="false" <?= $importRows === [] ? 'disabled aria-disabled="true"' : '' ?>>
                    <span class="fas fa-file-import me-2"></span><span class="d-none d-md-inline-block fs-10">Import</span>
                </button>
            </li>
        </ul>
    </div>
    <div class="progress erp-h-2" role="progressbar" aria-label="Langkah wizard" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" id="chemicalOpeningWizardProgress" style="width:0%"></div>
    </div>
    <div class="card-body py-4">
        <div class="tab-content">
            <div class="tab-pane active px-sm-2 px-md-3" id="chemicalOpeningImportPane1" role="tabpanel" aria-labelledby="chemicalOpeningImportTab1">
                <h6 class="mb-1">1. Unggah file dan pilih sheet</h6>
                <p class="fs-10 text-body-secondary mb-3">Mendukung XLS, XLSX, CSV. Maksimal 5 MB, <?= (int) $maxRows ?> baris data, dan 40 kolom. Siapkan kolom Part No. atau Nama Kimia, Saldo Available, dan Satuan.</p>

                <form action="<?= site_url('warehouse/chemical-warehouses/' . $warehouseId . '/opening-balances/import/upload') ?>" method="POST" enctype="multipart/form-data" id="chemicalOpeningImportUpload">
                    <?= csrf_field() ?>
                    <input id="chemicalOpeningImportFile" name="import_file" type="file" accept=".xls,.xlsx,.csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" class="visually-hidden">
                    <label for="chemicalOpeningImportFile" id="chemicalOpeningImportDropzone" class="erp-pointer border border-2 border-dashed rounded-3 bg-body-tertiary p-4 text-center d-block">
                        <span class="fas fa-cloud-upload-alt fs-3 text-primary d-block mb-2"></span>
                        <span class="fw-semi-bold d-block">Seret dan jatuhkan file di sini, atau klik untuk memilih</span>
                        <span class="text-body-secondary fs-10 d-block mt-1">File spreadsheet .xls, .xlsx, atau .csv</span>
                        <span id="chemicalOpeningImportFileName" class="text-primary fs-10 d-block mt-2"></span>
                    </label>
                    <button class="btn btn-primary btn-sm mt-3" id="chemicalOpeningImportUploadButton" type="submit">
                        <span class="fas fa-upload me-1"></span>Unggah file
                    </button>
                </form>

                <div class="mt-3 d-none" id="chemicalOpeningUploadProgressWrap" aria-live="polite">
                    <div class="d-flex justify-content-between fs-10 mb-1">
                        <span id="chemicalOpeningUploadProgressLabel">Mengunggah file…</span>
                        <span id="chemicalOpeningUploadProgressText">0%</span>
                    </div>
                    <div class="progress erp-h-10" role="progressbar" aria-label="Progres unggah file" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="chemicalOpeningUploadProgress">
                        <div class="progress-bar progress-bar-striped" id="chemicalOpeningUploadProgressBar" style="width:0%"></div>
                    </div>
                </div>

                <form class="needs-validation mt-4" novalidate data-wizard-form="1" id="chemicalOpeningSheetForm">
                    <label class="form-label" for="chemicalOpeningImportSheet">Sheet Excel/CSV <span class="text-danger">*</span></label>
                    <select class="form-select" id="chemicalOpeningImportSheet" required data-placeholder="Unggah file untuk memilih sheet">
                        <option value="">Pilih sheet</option>
                        <?php foreach ($importSheets as $sheetIndex => $sheetName): ?>
                            <option value="<?= (int) $sheetIndex ?>" <?= is_array($selectedSheet) && (int) ($selectedSheet['index'] ?? -1) === $sheetIndex ? 'selected' : '' ?>>
                                <?= esc($sheetName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Unggah file dan pilih sheet terlebih dahulu.</div>
                    <button class="btn btn-falcon-primary btn-sm mt-3 <?= $hasUploadedWorkbook ? '' : 'd-none' ?>" type="button" id="chemicalOpeningValidateSheet" <?= $hasUploadedWorkbook ? '' : 'disabled' ?>>
                        <span class="fas fa-check-circle me-1"></span>Validasi sheet
                    </button>
                    <?php if ($importRows !== [] && is_array($selectedSheet)): ?>
                        <div class="alert alert-success py-2 fs-10 mt-3 mb-0" role="status">
                            Sheet <strong><?= esc($selectedSheet['name']) ?></strong> telah divalidasi (<?= $rowCount ?> baris preview).
                        </div>
                    <?php endif; ?>
                </form>

                <div class="mt-3 d-none" id="chemicalOpeningValidationProgressWrap" aria-live="polite">
                    <div class="fs-10 mb-1" id="chemicalOpeningValidationProgressLabel">Memvalidasi dan membaca sheet…</div>
                    <div class="progress erp-h-10" role="progressbar" aria-label="Validasi sheet sedang berjalan" aria-busy="true">
                        <div class="progress-bar progress-bar-striped progress-bar-animated w-100"></div>
                    </div>
                </div>
            </div>

            <div class="tab-pane px-sm-2 px-md-3" id="chemicalOpeningImportPane2" role="tabpanel" aria-labelledby="chemicalOpeningImportTab2">
                <?php if ($importRows === []): ?>
                    <div class="alert alert-warning mb-0" role="alert">Unggah file dan validasi sheet pada langkah pertama untuk menampilkan preview.</div>
                <?php else: ?>
                    <form class="needs-validation" novalidate data-wizard-form="2" id="chemicalOpeningMappingForm">
                        <h6 class="mb-1">2. Konfigurasi baris dan pemetaan field</h6>
                        <p class="fs-10 text-body-secondary mb-3">
                            Sheet terpilih: <strong><?= esc(is_array($selectedSheet) ? $selectedSheet['name'] : '') ?></strong>.
                            Header row = 0 jika file tidak memiliki header. Nomor baris memakai indeks asli spreadsheet.
                        </p>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-4 col-md-3">
                                <label class="form-label" for="chemicalOpeningHeaderRow">Baris header</label>
                                <input class="form-control form-control-sm" id="chemicalOpeningHeaderRow" type="number" min="0" max="<?= $rowCount ?>" value="<?= $defaultHeaderRow ?>">
                            </div>
                            <div class="col-sm-4 col-md-3">
                                <label class="form-label" for="chemicalOpeningStartRow">Baris awal data</label>
                                <input class="form-control form-control-sm" id="chemicalOpeningStartRow" type="number" min="1" max="<?= $rowCount ?>" value="<?= $defaultStartRow ?>">
                            </div>
                            <div class="col-sm-4 col-md-3 d-flex align-items-end">
                                <span class="fs-10 text-body-secondary mb-2"><span id="chemicalOpeningImportRowCount">0</span> baris data terdeteksi</span>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <?php foreach ($fieldLabels as $field => $label): ?>
                                <?php $isOptionalIdentity = in_array($field, ['part_no', 'chemical_name'], true); ?>
                                <div class="col-sm-6 col-xl-3">
                                    <label class="form-label" for="chemicalOpeningMap<?= esc(str_replace('_', '', ucwords($field, '_'))) ?>">
                                        <?= esc($label) ?><?= $isOptionalIdentity ? ' (opsional)' : ' <span class="text-danger">*</span>' ?>
                                    </label>
                                    <select class="form-select form-select-sm chemical-opening-import-mapping" id="chemicalOpeningMap<?= esc(str_replace('_', '', ucwords($field, '_'))) ?>" data-field="<?= esc($field) ?>" <?= $isOptionalIdentity ? '' : 'required' ?>>
                                        <option value="">Pilih kolom</option>
                                        <?php foreach (array_keys($importRows[0] ?? []) as $columnIndex): ?>
                                            <option value="<?= (int) $columnIndex ?>">Kolom <?= esc(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (! $isOptionalIdentity): ?>
                                        <div class="invalid-feedback">Pilih kolom sumber.</div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="alert alert-info py-2 fs-10 mb-3" role="note">
                            Pilih minimal salah satu identitas: <strong>Part No.</strong> atau <strong>Nama Kimia</strong>. Nama Kimia dicocokkan tepat tanpa membedakan huruf besar/kecil; nama yang sama pada beberapa bahan dianggap tidak dikenal. Jika keduanya dipetakan, keduanya harus cocok dengan bahan yang sama.
                        </div>
                    </form>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="input-group input-group-sm erp-maxw-280">
                                <span class="input-group-text"><span class="fas fa-search"></span></span>
                                <input class="form-control" id="chemicalOpeningImportSearch" type="search" placeholder="Cari di data preview..." aria-label="Cari di data preview">
                            </div>
                            <div class="erp-fixed-190">
                                <select class="form-select form-select-sm" id="chemicalOpeningImportStatusFilter" aria-label="Filter status baris">
                                    <option value="all" selected>Semua status</option>
                                    <option value="valid">Siap</option>
                                    <option value="unknown">Tidak ditemukan / ambigu</option>
                                    <option value="duplicate">Duplikat / saldo tercatat</option>
                                    <option value="conflict">Terhalang transaksi/alokasi</option>
                                    <option value="invalid">Tidak valid</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <label class="form-label fs-10 mb-0" for="chemicalOpeningImportPageSize">Tampilkan</label>
                            <div class="erp-fixed-140">
                                <select class="form-select form-select-sm" id="chemicalOpeningImportPageSize">
                                    <option value="50" selected>50</option>
                                    <option value="100">100</option>
                                    <option value="0">Semua</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-falcon-default btn-sm" type="button" id="chemicalOpeningImportSelectPage">Pilih halaman</button>
                            <button class="btn btn-falcon-default btn-sm" type="button" id="chemicalOpeningImportClearPage">Kosongkan halaman</button>
                            <button class="btn btn-falcon-warning btn-sm" type="button" id="chemicalOpeningImportRemoveDuplicates">
                                <span class="fas fa-broom me-1"></span>Hapus Duplikat
                            </button>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2 fs-10" id="chemicalOpeningImportStatusBadges" aria-live="polite"></div>

                    <div class="table-responsive scrollbar table-sticky-scroll border rounded">
                        <table class="table table-sm table-striped fs-10 mb-0" id="chemicalOpeningImportPreview">
                            <thead class="bg-body-tertiary"></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                        <span class="fs-10 text-body-secondary" id="chemicalOpeningImportPageInfo"></span>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-falcon-default" type="button" id="chemicalOpeningImportPrevious">Sebelumnya</button>
                            <button class="btn btn-falcon-default" type="button" id="chemicalOpeningImportNext">Berikutnya</button>
                        </div>
                    </div>
                    <div class="mt-2 fs-10 d-flex flex-wrap gap-3">
                        <span>
                            <span class="badge badge-subtle-danger me-1">Saldo sudah tercatat/duplikat</span>
                            <span class="text-body-secondary">Saldo periode ini sudah tercatat atau bahan muncul lebih dari sekali pada file.</span>
                        </span>
                        <span>
                            <span class="badge badge-subtle-danger me-1">Terhalang transaksi/alokasi</span>
                            <span class="text-body-secondary">Bahan sudah memiliki transaksi di periode ini atau alokasi pada periode berikutnya.</span>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane px-sm-2 px-md-3" id="chemicalOpeningImportPane3" role="tabpanel" aria-labelledby="chemicalOpeningImportTab3">
                <h6 class="mb-1">3. Import saldo awal terpilih</h6>
                <p class="fs-10 text-body-secondary">Data disimpan dalam batch. Progres menunjukkan jumlah baris yang sudah selesai diproses oleh server.</p>
                <div class="alert alert-info py-2 fs-10" id="chemicalOpeningImportSummary" role="status">
                    Pilih baris valid pada langkah sebelumnya untuk melihat ringkasan.
                </div>
                <div class="progress mb-2 d-none erp-h-15" id="chemicalOpeningImportProgress" role="progressbar" aria-label="Progres import saldo awal" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                    <div class="progress-bar progress-bar-striped progress-bar-animated" id="chemicalOpeningImportProgressBar" style="width:0%"></div>
                </div>
                <div class="d-flex justify-content-between fs-10 text-body-secondary mb-3" aria-live="polite">
                    <span id="chemicalOpeningImportProgressLabel">Siap memulai import.</span>
                    <span id="chemicalOpeningImportProgressText"></span>
                </div>
                <button class="btn btn-primary" type="button" id="chemicalOpeningImportStart" <?= $importRows === [] ? 'disabled' : '' ?>>
                    <span class="fas fa-file-import me-1"></span>Mulai import
                </button>
                <button class="btn btn-falcon-default ms-1" type="button" id="chemicalOpeningImportBackToPreview">
                    Preview
                </button>
                <button class="btn btn-falcon-default ms-1" type="button" id="chemicalOpeningImportDiscard">
                    Batalkan preview
                </button>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-between">
        <div class="previous">
            <button class="btn btn-falcon-default btn-sm d-none" type="button">Sebelumnya</button>
        </div>
        <div class="next">
            <button class="btn btn-primary btn-sm" type="button" <?= $importRows === [] ? 'disabled' : '' ?>>Berikutnya<span class="fas fa-chevron-right ms-1"></span></button>
        </div>
    </div>
</div>
<?= $this->endSection() ?>


<?= $this->section('scripts') ?>
<script>
    (function() {
        var wizard = document.getElementById('chemicalOpeningImportWizard');
        var fileInput = document.getElementById('chemicalOpeningImportFile');
        var dropzone = document.getElementById('chemicalOpeningImportDropzone');
        var uploadForm = document.getElementById('chemicalOpeningImportUpload');
        var sheetSelect = document.getElementById('chemicalOpeningImportSheet');
        var validateButton = document.getElementById('chemicalOpeningValidateSheet');
        var progressWizard = document.getElementById('chemicalOpeningWizardProgress');
        var hasUploadedWorkbook = <?= $hasUploadedWorkbook ? 'true' : 'false' ?>;
        var uploadInProgress = false;
        var validationInProgress = false;
        var stockUrl = <?= json_encode($stockUrl, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var validateUrl = <?= json_encode(site_url('warehouse/chemical-warehouses/' . $warehouseId . '/opening-balances/import/validate'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var startUrl = <?= json_encode(site_url('warehouse/chemical-warehouses/' . $warehouseId . '/opening-balances/import/start'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var batchUrl = <?= json_encode(site_url('warehouse/chemical-warehouses/' . $warehouseId . '/opening-balances/import/batch'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var discardUrl = <?= json_encode(site_url('warehouse/chemical-warehouses/' . $warehouseId . '/opening-balances/import/discard'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var sheets = <?= json_encode(array_map(static fn(int $index, string $name): array => ['index' => $index, 'name' => $name], array_keys($importSheets), $importSheets), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        function showToast(type, message) {
            if (window.ERPToast && typeof window.ERPToast[type] === 'function') {
                window.ERPToast[type](message);
            }
        }

        function getCsrfInput() {
            return uploadForm ? uploadForm.querySelector('input[type="hidden"]') : null;
        }

        function appendCsrf(formData) {
            var token = getCsrfInput();
            if (token && token.name) {
                formData.append(token.name, token.value);
            }
        }

        function updateCsrfToken(result) {
            if (!result || !result.csrfTokenName || !result.csrfHash) {
                return;
            }
            var token = getCsrfInput();
            if (!token) {
                return;
            }
            token.name = result.csrfTokenName;
            token.value = result.csrfHash;
        }

        function setBusy(button, busy, label) {
            if (!button) {
                return;
            }
            button.disabled = busy;
            if (busy) {
                button.dataset.originalHtml = button.innerHTML;
                button.innerHTML = '<span class="fas fa-spinner fa-spin me-1"></span>' + label;
            } else if (button.dataset.originalHtml) {
                button.innerHTML = button.dataset.originalHtml;
                delete button.dataset.originalHtml;
            }
        }

        function fillSheetChoices(sheetList, selectedValue) {
            if (!sheetSelect) {
                return;
            }
            var choices = [{
                value: '',
                label: 'Pilih sheet',
                selected: !selectedValue
            }];
            sheetList.forEach(function(sheet) {
                choices.push({
                    value: String(sheet.index),
                    label: sheet.name,
                    selected: String(sheet.index) === String(selectedValue)
                });
            });
            if (window.ERPChoices) {
                window.ERPChoices.setChoices(sheetSelect, choices, selectedValue || '');
            }
            if (validateButton) {
                validateButton.disabled = !hasUploadedWorkbook || sheetList.length === 0;
                validateButton.classList.toggle('d-none', !hasUploadedWorkbook || sheetList.length === 0);
            }
        }

        function checkFile(file) {
            if (!file) {
                return 'Pilih file terlebih dahulu.';
            }
            if (!/\.(xls|xlsx|csv)$/i.test(file.name)) {
                return 'Pilih file XLS, XLSX, atau CSV.';
            }
            if (file.size > 5 * 1024 * 1024) {
                return 'Ukuran file maksimal 5 MB.';
            }
            return '';
        }

        function setUploadProgress(percent, label, busy) {
            var wrap = document.getElementById('chemicalOpeningUploadProgressWrap');
            var bar = document.getElementById('chemicalOpeningUploadProgressBar');
            var progress = document.getElementById('chemicalOpeningUploadProgress');
            wrap.classList.remove('d-none');
            bar.classList.toggle('progress-bar-animated', Boolean(busy));
            bar.style.width = percent + '%';
            progress.setAttribute('aria-valuenow', String(percent));
            document.getElementById('chemicalOpeningUploadProgressLabel').textContent = label;
            document.getElementById('chemicalOpeningUploadProgressText').textContent = percent + '%';
        }

        function uploadFile(file) {
            if (uploadInProgress) {
                return;
            }
            var validationMessage = checkFile(file);
            if (validationMessage) {
                showToast('error', validationMessage);
                return;
            }
            var fileNameEl = document.getElementById('chemicalOpeningImportFileName');
            if (fileNameEl) {
                fileNameEl.textContent = file.name;
            }
            var formData = new FormData(uploadForm);
            formData.set('import_file', file);
            var xhr = new XMLHttpRequest();
            var button = document.getElementById('chemicalOpeningImportUploadButton');
            uploadInProgress = true;
            setBusy(button, true, 'Mengunggah...');
            setUploadProgress(0, 'Mengunggah file…', true);
            xhr.open('POST', uploadForm.action, true);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.withCredentials = true;
            xhr.upload.addEventListener('progress', function(event) {
                if (!event.lengthComputable) {
                    return;
                }
                var percent = Math.min(100, Math.round(event.loaded / event.total * 100));
                setUploadProgress(percent, percent === 100 ? 'File terkirim. Membaca daftar sheet…' : 'Mengunggah file…', percent === 100);
            });
            xhr.upload.addEventListener('load', function() {
                setUploadProgress(100, 'File terkirim. Membaca daftar sheet…', true);
            });
            xhr.addEventListener('load', function() {
                uploadInProgress = false;
                setBusy(button, false);
                var result;
                try {
                    result = JSON.parse(xhr.responseText);
                } catch (error) {
                    document.getElementById('chemicalOpeningUploadProgressWrap').classList.add('d-none');
                    showToast('error', 'Server mengembalikan respons yang tidak dapat dibaca.');
                    window.setTimeout(function() {
                        window.location.reload();
                    }, 500);
                    return;
                }
                updateCsrfToken(result);
                if (xhr.status < 200 || xhr.status >= 300) {
                    document.getElementById('chemicalOpeningUploadProgressWrap').classList.add('d-none');
                    showToast('error', result.message || 'Unggah file gagal.');
                    window.setTimeout(function() {
                        if (result.redirect) {
                            window.location.assign(result.redirect);
                        } else {
                            window.location.reload();
                        }
                    }, 500);
                    return;
                }
                setUploadProgress(100, 'Unggah selesai. Pilih sheet untuk validasi.', false);
                showToast('success', result.message);
                window.setTimeout(function() {
                    window.location.reload();
                }, 500);
            });
            xhr.addEventListener('error', function() {
                uploadInProgress = false;
                setBusy(button, false);
                document.getElementById('chemicalOpeningUploadProgressWrap').classList.add('d-none');
                showToast('error', 'Unggah file gagal karena masalah jaringan.');
                window.setTimeout(function() {
                    window.location.reload();
                }, 500);
            });
            xhr.send(formData);
        }

        if (fileInput) {
            fileInput.addEventListener('change', function() {
                var file = fileInput.files && fileInput.files[0];
                var fileError = file ? checkFile(file) : '';
                if (fileError) {
                    fileInput.value = '';
                    document.getElementById('chemicalOpeningImportFileName').textContent = '';
                    showToast('error', fileError);
                    return;
                }
                document.getElementById('chemicalOpeningImportFileName').textContent = file ? file.name : '';
            });
        }
        if (uploadForm) {
            uploadForm.addEventListener('submit', function(event) {
                event.preventDefault();
                uploadFile(fileInput.files && fileInput.files[0]);
            });
        }
        if (dropzone) {
            ['dragenter', 'dragover'].forEach(function(eventName) {
                dropzone.addEventListener(eventName, function(event) {
                    event.preventDefault();
                    dropzone.classList.add('border-primary');
                });
            });
            ['dragleave', 'drop'].forEach(function(eventName) {
                dropzone.addEventListener(eventName, function(event) {
                    event.preventDefault();
                    dropzone.classList.remove('border-primary');
                });
            });
            dropzone.addEventListener('drop', function(event) {
                var file = event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0];
                if (file) {
                    uploadFile(file);
                }
            });
        }

        function validateSelectedSheet() {
            if (validationInProgress) {
                return;
            }
            if (!sheetSelect.value) {
                sheetSelect.reportValidity();
                return;
            }
            var formData = new FormData();
            appendCsrf(formData);
            formData.append('sheet_index', sheetSelect.value);
            validationInProgress = true;
            document.getElementById('chemicalOpeningValidationProgressWrap').classList.remove('d-none');
            validateButton.disabled = true;
            fetch(validateUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            }).then(function(response) {
                return response.json().then(function(result) {
                    updateCsrfToken(result);
                    if (!response.ok) {
                        var err = new Error(result.message || 'Validasi sheet gagal.');
                        err.redirect = result.redirect || '';
                        throw err;
                    }
                    return result;
                });
            }).then(function(result) {
                window.location.assign(result.redirect);
            }).catch(function(error) {
                document.getElementById('chemicalOpeningValidationProgressWrap').classList.add('d-none');
                validationInProgress = false;
                validateButton.disabled = false;
                showToast('error', error.message || 'Validasi sheet gagal.');
                if (error && error.redirect) {
                    window.setTimeout(function() {
                        window.location.assign(error.redirect);
                    }, 500);
                }
            });
        }

        if (validateButton) {
            validateButton.addEventListener('click', validateSelectedSheet);
        }
        if (sheetSelect && validateButton) {
            if (sheets.length) {
                fillSheetChoices(sheets, '<?= esc(is_array($selectedSheet) ? (string) ($selectedSheet['index'] ?? '') : '', 'js') ?>');
            }
            sheetSelect.addEventListener('change', function() {
                if (sheetSelect.value) {
                    validateSelectedSheet();
                }
            });
        }

        // Fallback wizard controls when loaded via partial navigation (after DOMContentLoaded).
        if (wizard && document.readyState === 'complete' && !wizard.dataset.erpWizardBound) {
            wizard.dataset.erpWizardBound = 'true';
            (function() {
                var tabButtons = Array.prototype.slice.call(wizard.querySelectorAll('[data-wizard-step]'));
                var prevBtn = wizard.querySelector('.previous button');
                var nextBtn = wizard.querySelector('.next button');
                var footer = wizard.querySelector('.card-footer');
                var stepIndex = 0;
                if (nextBtn) {
                    nextBtn.addEventListener('click', function() {
                        if (stepIndex + 1 < tabButtons.length && window.bootstrap) {
                            window.bootstrap.Tab.getOrCreateInstance(tabButtons[stepIndex + 1]).show();
                        }
                    });
                }
                if (prevBtn) {
                    prevBtn.addEventListener('click', function() {
                        if (stepIndex - 1 >= 0 && window.bootstrap) {
                            window.bootstrap.Tab.getOrCreateInstance(tabButtons[stepIndex - 1]).show();
                        }
                    });
                }
                tabButtons.forEach(function(tab, index) {
                    tab.addEventListener('shown.bs.tab', function() {
                        stepIndex = index;
                        for (var i = 0; i < stepIndex; i++) {
                            tabButtons[i].classList.add('done');
                            if (i > 0) {
                                tabButtons[i - 1].classList.add('complete');
                            }
                        }
                        for (var j = stepIndex; j < tabButtons.length; j++) {
                            tabButtons[j].classList.remove('done');
                            if (j > 0) {
                                tabButtons[j - 1].classList.remove('complete');
                            }
                        }
                        if (footer) {
                            footer.classList.toggle('d-none', stepIndex > tabButtons.length - 2);
                        }
                        if (prevBtn) {
                            prevBtn.classList.toggle('d-none', !(stepIndex > 0 && stepIndex !== tabButtons.length - 1));
                        }
                    });
                });
            })();
        }

        if (wizard) {
            wizard.addEventListener('show.bs.tab', function(event) {
                var targetTab = event.target;
                if (!targetTab || !targetTab.dataset.wizardStep) {
                    return;
                }
                var activeTab = wizard.querySelector('[data-wizard-step].active');
                var currentStep = activeTab ? Number(activeTab.dataset.wizardStep) : 1;
                var targetStep = Number(targetTab.dataset.wizardStep);
                if (targetStep > currentStep + 1) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    showToast('info', 'Selesaikan langkah sebelumnya terlebih dahulu.');
                    return;
                }
                if (targetStep > currentStep) {
                    var stepForm = wizard.querySelector('[data-wizard-form="' + currentStep + '"]');
                    if (!stepForm || !stepForm.checkValidity()) {
                        event.preventDefault();
                        event.stopImmediatePropagation();
                        if (stepForm) {
                            stepForm.reportValidity();
                        }
                        return;
                    }
                    if (currentStep === 2 && typeof window.__openingBalanceValidateStep2 === 'function') {
                        if (!window.__openingBalanceValidateStep2()) {
                            event.preventDefault();
                            event.stopImmediatePropagation();
                        }
                    }
                }
            }, true);
            wizard.addEventListener('click', function(event) {
                var tab = event.target.closest('[data-wizard-step]');
                if (!tab) {
                    return;
                }
                var activeTab = wizard.querySelector('[data-wizard-step].active');
                var currentStep = activeTab ? Number(activeTab.dataset.wizardStep) : 1;
                var targetStep = Number(tab.dataset.wizardStep);
                if (targetStep > currentStep + 1) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    showToast('info', 'Selesaikan langkah sebelumnya terlebih dahulu.');
                }
            }, true);
            wizard.querySelectorAll('[data-bs-toggle="pill"]').forEach(function(tab, index) {
                tab.addEventListener('shown.bs.tab', function() {
                    var percent = Math.round(index / (wizard.querySelectorAll('[data-bs-toggle="pill"]').length - 1) * 100);
                    progressWizard.style.width = percent + '%';
                    progressWizard.parentElement.setAttribute('aria-valuenow', String(percent));
                });
            });
        }

        <?php if ($importRows !== []): ?>
                (function() {
                    var rows = <?= json_encode($importRows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    var existingChemicalIds = new Set(<?= json_encode($existingChemicalIds) ?>.map(Number));
                    var blockedChemicalIds = new Set(<?= json_encode($blockedChemicalIds) ?>.map(Number));
                    var chemicalIdByPartNo = Object.assign(Object.create(null), <?= json_encode((object) $chemicalIdsByPartNo, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                    var chemicalIdByName = Object.assign(Object.create(null), <?= json_encode((object) $chemicalIdsByName, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                    var chemicalNamesById = Object.assign(Object.create(null), <?= json_encode((object) $chemicalNamesById, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                    var chemicalPartsById = Object.assign(Object.create(null), <?= json_encode((object) $chemicalPartsById, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
                    var fields = <?= json_encode(array_values($importFields), JSON_UNESCAPED_UNICODE) ?>;
                    var fieldFallbackLabels = {
                        part_no: 'Part No.',
                        chemical_name: 'Nama Kimia',
                        quantity: 'Saldo Available',
                        unit: 'Satuan'
                    };
                    var fieldMaxLengths = {
                        part_no: 50,
                        chemical_name: 150,
                        quantity: 19,
                        unit: 20
                    };
                    var pageSize = 50;
                    var page = 0;
                    var sortField = '';
                    var sortDirection = 1;
                    var statusFilter = 'all';
                    var selectedRows = new Set();
                    var duplicateRows = new Set();
                    var editedValues = Object.create(null);
                    var selectionInitialized = false;
                    var headerInput = document.getElementById('chemicalOpeningHeaderRow');
                    var startInput = document.getElementById('chemicalOpeningStartRow');
                    var statusFilterSelect = document.getElementById('chemicalOpeningImportStatusFilter');
                    var statusBadgesWrap = document.getElementById('chemicalOpeningImportStatusBadges');
                    var mappings = Array.prototype.slice.call(document.querySelectorAll('.chemical-opening-import-mapping'));
                    var tableHead = document.querySelector('#chemicalOpeningImportPreview thead');
                    var tableBody = document.querySelector('#chemicalOpeningImportPreview tbody');

                    function cellText(value) {
                        return value === null || value === undefined ? '' : String(value).trim();
                    }

                    function fieldValue(row, rowNumber, field, mapping) {
                        if (editedValues[rowNumber] && Object.prototype.hasOwnProperty.call(editedValues[rowNumber], field)) {
                            return cellText(editedValues[rowNumber][field]);
                        }
                        var column = mapping[field];
                        return column < 0 ? '' : cellText(row[column]);
                    }

                    function columnName(index) {
                        var name = '';
                        while (index > 0) {
                            var remainder = (index - 1) % 26;
                            name = String.fromCharCode(65 + remainder) + name;
                            index = Math.floor((index - 1) / 26);
                        }
                        return name;
                    }

                    function escapeHtml(value) {
                        return String(value == null ? '' : value).replace(/[&<>"']/g, function(char) {
                            return {
                                '&': '&amp;',
                                '<': '&lt;',
                                '>': '&gt;',
                                '"': '&quot;',
                                "'": '&#39;'
                            } [char];
                        });
                    }

                    function sourceRows() {
                        var start = Number(startInput.value);
                        return rows.map(function(row, index) {
                                return {
                                    row: row,
                                    number: index + 1
                                };
                            })
                            .filter(function(item) {
                                return item.number >= start && item.row.some(function(value) {
                                    return cellText(value) !== '';
                                });
                            });
                    }

                    function headerFor(columnIndex) {
                        var headerRow = Number(headerInput.value);
                        if (headerRow < 1 || !rows[headerRow - 1]) {
                            return 'Kolom ' + columnName(columnIndex + 1);
                        }
                        return cellText(rows[headerRow - 1][columnIndex]) || ('Kolom ' + columnName(columnIndex + 1));
                    }

                    function updateMappingLabels() {
                        var cols = rows[0] || [];
                        mappings.forEach(function(select) {
                            var choices = [{
                                value: '',
                                label: 'Pilih kolom',
                                selected: !select.value
                            }];
                            cols.forEach(function(_, index) {
                                choices.push({
                                    value: String(index),
                                    label: columnName(index + 1) + ' — ' + headerFor(index),
                                    selected: select.value === String(index)
                                });
                            });
                            if (window.ERPChoices) {
                                window.ERPChoices.setChoices(select, choices, select.value);
                            }
                        });
                    }

                    function guessMappings(force) {
                        var aliasesByField = {
                            part_no: ['part no', 'part no.', 'part number', 'part_number', 'partno', 'pn', 'kode kimia', 'kode bahan', 'chemical code'],
                            chemical_name: ['nama kimia', 'nama dagang', 'chemical name', 'trade name', 'trade_name', 'description'],
                            quantity: ['saldo', 'saldo awal', 'saldo awal available', 'saldo available', 'quantity', 'qty', 'jumlah', 'available', 'stok'],
                            unit: ['satuan', 'unit', 'uom']
                        };
                        var headerRow = Number(headerInput.value);
                        var values = headerRow > 0 && rows[headerRow - 1] ? rows[headerRow - 1] : [];
                        mappings.forEach(function(select) {
                            var aliases = aliasesByField[select.dataset.field] || [];
                            var found = values.findIndex(function(value) {
                                return aliases.indexOf(cellText(value).toLocaleLowerCase()) !== -1;
                            });
                            if (found >= 0 && (force || !select.value)) {
                                if (window.ERPChoices) {
                                    window.ERPChoices.setValues(select, String(found));
                                } else {
                                    select.value = String(found);
                                }
                            }
                        });
                        updateMappingLabels();
                    }

                    function currentMapping() {
                        var mapping = {};
                        mappings.forEach(function(select) {
                            mapping[select.dataset.field] = select.value === '' ? -1 : Number(select.value);
                        });
                        return mapping;
                    }

                    function hasValidRowConfig() {
                        var headerRow = Number(headerInput.value);
                        var startRow = Number(startInput.value);
                        return Number.isInteger(headerRow) && headerRow >= 0 && headerRow < startRow &&
                            Number.isInteger(startRow) && startRow >= 1 && startRow <= rows.length;
                    }

                    function hasValidMapping(mapping) {
                        var mappedColumns = fields.map(function(field) {
                            return mapping[field];
                        }).filter(function(column) {
                            return column >= 0;
                        });
                        return (mapping.part_no >= 0 || mapping.chemical_name >= 0) &&
                            mapping.quantity >= 0 &&
                            mapping.unit >= 0 &&
                            new Set(mappedColumns).size === mappedColumns.length;
                    }

                    function resolveChemical(row, rowNumber, mapping) {
                        var partNo = fieldValue(row, rowNumber, 'part_no', mapping).toLocaleUpperCase();
                        var chemicalName = fieldValue(row, rowNumber, 'chemical_name', mapping).toLocaleUpperCase();
                        var partNoId = partNo && Object.prototype.hasOwnProperty.call(chemicalIdByPartNo, partNo) ? chemicalIdByPartNo[partNo] : null;
                        var nameId = chemicalName && Object.prototype.hasOwnProperty.call(chemicalIdByName, chemicalName) ? chemicalIdByName[chemicalName] : null;
                        var mismatch = Boolean(partNoId && nameId && Number(partNoId) !== Number(nameId));
                        var invalid = Boolean((partNo && !partNoId) || (chemicalName && !nameId) || mismatch);
                        return {
                            id: invalid ? null : (partNoId || nameId || null),
                            partNo: partNo,
                            name: chemicalName,
                            mismatch: mismatch,
                            invalid: invalid
                        };
                    }

                    function validateRow(row, mapping, rowNumber) {
                        if (!hasValidMapping(mapping)) {
                            return {
                                message: 'Pemetaan kolom belum lengkap',
                                category: 'invalid',
                                id: null,
                                identity: {
                                    id: null,
                                    partNo: '',
                                    name: ''
                                }
                            };
                        }
                        var identity = resolveChemical(row, rowNumber, mapping);
                        var quantity = fieldValue(row, rowNumber, 'quantity', mapping);
                        var unit = fieldValue(row, rowNumber, 'unit', mapping).toLocaleUpperCase();
                        if (!identity.partNo && !identity.name) {
                            return {
                                message: 'Part No. atau Nama Kimia wajib diisi',
                                category: 'invalid',
                                id: null,
                                identity: identity
                            };
                        }
                        if (Array.from(identity.partNo).length > fieldMaxLengths.part_no) {
                            return {
                                message: 'Part No. maksimal 50 karakter',
                                category: 'invalid',
                                id: null,
                                identity: identity
                            };
                        }
                        if (Array.from(identity.name).length > fieldMaxLengths.chemical_name) {
                            return {
                                message: 'Nama Kimia maksimal 150 karakter',
                                category: 'invalid',
                                id: null,
                                identity: identity
                            };
                        }
                        if (!/^\d{1,15}(?:[.,]\d{1,3})?$/.test(quantity)) {
                            return {
                                message: 'Jumlah tidak valid',
                                category: 'invalid',
                                id: identity.id,
                                identity: identity
                            };
                        }
                        if (!unit || Array.from(unit).length > fieldMaxLengths.unit) {
                            return {
                                message: 'Satuan wajib diisi (maksimal 20 karakter)',
                                category: 'invalid',
                                id: identity.id,
                                identity: identity
                            };
                        }
                        if (identity.mismatch) {
                            return {
                                message: 'Part No. dan Nama Kimia tidak cocok',
                                category: 'unknown',
                                id: null,
                                identity: identity
                            };
                        }
                        if (identity.partNo && !chemicalIdByPartNo[identity.partNo]) {
                            return {
                                message: 'Part No. tidak ditemukan',
                                category: 'unknown',
                                id: null,
                                identity: identity
                            };
                        }
                        if (identity.name && !chemicalIdByName[identity.name]) {
                            return {
                                message: 'Nama Kimia tidak ditemukan atau ambigu',
                                category: 'unknown',
                                id: null,
                                identity: identity
                            };
                        }
                        if (!identity.id) {
                            return {
                                message: 'Identitas kimia tidak ditemukan',
                                category: 'unknown',
                                id: null,
                                identity: identity
                            };
                        }
                        return {
                            message: '',
                            category: 'valid',
                            id: Number(identity.id),
                            identity: identity
                        };
                    }

                    function getDuplicateRows(items, mapping) {
                        var seen = new Set();
                        var duplicates = new Set();
                        if (!hasValidMapping(mapping)) {
                            return duplicates;
                        }
                        items.forEach(function(item) {
                            var validation = validateRow(item.row, mapping, item.number);
                            if (!validation.message && validation.id !== null) {
                                if (existingChemicalIds.has(validation.id) || seen.has(validation.id)) {
                                    duplicates.add(item.number);
                                } else {
                                    seen.add(validation.id);
                                }
                            }
                        });
                        return duplicates;
                    }

                    function rowStatus(item, mapping) {
                        var validation = validateRow(item.row, mapping, item.number);
                        if (duplicateRows.has(item.number)) {
                            return {
                                category: 'duplicate',
                                message: 'Saldo sudah tercatat/duplikat',
                                disabled: true,
                                validation: validation
                            };
                        }
                        if (validation.message) {
                            return {
                                category: validation.category,
                                message: validation.message,
                                disabled: true,
                                validation: validation
                            };
                        }
                        if (blockedChemicalIds.has(validation.id)) {
                            return {
                                category: 'conflict',
                                message: 'Terhalang transaksi/alokasi',
                                disabled: true,
                                validation: validation
                            };
                        }
                        return {
                            category: 'valid',
                            message: 'Siap',
                            disabled: false,
                            validation: validation
                        };
                    }

                    function renderStatusBadges(counts) {
                        if (!statusBadgesWrap) {
                            return;
                        }
                        var items = [{
                                key: 'all',
                                label: 'Semua',
                                count: counts.total,
                                tone: 'secondary'
                            },
                            {
                                key: 'valid',
                                label: 'Siap',
                                count: counts.valid,
                                tone: 'success'
                            },
                            {
                                key: 'unknown',
                                label: 'Tidak ditemukan/ambigu',
                                count: counts.unknown,
                                tone: 'warning'
                            },
                            {
                                key: 'duplicate',
                                label: 'Duplikat/tercatat',
                                count: counts.duplicate,
                                tone: 'danger'
                            },
                            {
                                key: 'conflict',
                                label: 'Terhalang transaksi/alokasi',
                                count: counts.conflict,
                                tone: 'danger'
                            },
                            {
                                key: 'invalid',
                                label: 'Tidak valid',
                                count: counts.invalid,
                                tone: 'danger'
                            }
                        ];
                        statusBadgesWrap.innerHTML = items.map(function(entry) {
                            var active = statusFilter === entry.key;
                            var cls = active ? 'btn-primary' : 'btn-falcon-default';
                            return '<button type="button" class="btn btn-sm py-0 px-2 fs-10 ' + cls + ' chemical-opening-status-pill" data-status-filter="' +
                                entry.key + '">' + escapeHtml(entry.label) + ' <span class="badge badge-subtle-' + entry.tone + ' ms-1">' +
                                entry.count + '</span></button>';
                        }).join('');
                    }

                    function updateSummary() {
                        var mapping = currentMapping();
                        var mappingOk = hasValidMapping(mapping);
                        var count = !mappingOk ? 0 : Array.from(selectedRows).filter(function(number) {
                            var row = rows[number - 1];
                            if (!row || duplicateRows.has(number)) {
                                return false;
                            }
                            var validation = validateRow(row, mapping, number);
                            return !validation.message && !blockedChemicalIds.has(validation.id);
                        }).length;
                        document.getElementById('chemicalOpeningImportSummary').textContent = count ?
                            count + ' baris valid dipilih untuk diimport. Duplikat, konflik periode, dan baris tidak valid akan dilewati.' :
                            'Belum ada baris valid yang dipilih. Pilih baris pada langkah sebelumnya.';
                        document.getElementById('chemicalOpeningImportStart').disabled = count === 0;
                    }

                    function render() {
                        var headerRow = Number(headerInput.value);
                        var startRow = Number(startInput.value);
                        if (!Number.isInteger(headerRow) || headerRow < 0 || headerRow > rows.length) {
                            headerInput.value = String(rows.length > 1 ? 1 : 0);
                        }
                        if (!Number.isInteger(startRow) || startRow < 1 || startRow > rows.length) {
                            startInput.value = String(rows.length > 1 ? 2 : 1);
                        }
                        var items = sourceRows();
                        var availableRows = new Set(items.map(function(item) {
                            return item.number;
                        }));
                        selectedRows.forEach(function(rowNumber) {
                            if (!availableRows.has(rowNumber)) {
                                selectedRows.delete(rowNumber);
                            }
                        });
                        var mapping = currentMapping();
                        var mappingReady = hasValidMapping(mapping);
                        duplicateRows = getDuplicateRows(items, mapping);

                        var counts = {
                            total: items.length,
                            valid: 0,
                            unknown: 0,
                            duplicate: 0,
                            conflict: 0,
                            invalid: 0
                        };

                        var rowModels = items.map(function(item) {
                            var status = rowStatus(item, mapping);
                            if (status.disabled) {
                                selectedRows.delete(item.number);
                            } else if (!selectionInitialized && mappingReady) {
                                selectedRows.add(item.number);
                            }
                            counts[status.category] = (counts[status.category] || 0) + 1;

                            var identity = status.validation.identity;
                            var partNoDisplay = mapping.part_no >= 0 ?
                                fieldValue(item.row, item.number, 'part_no', mapping) :
                                (identity.id ? (chemicalPartsById[identity.id] || '') : '');
                            var nameDisplay = mapping.chemical_name >= 0 ?
                                fieldValue(item.row, item.number, 'chemical_name', mapping) :
                                (identity.id ? (chemicalNamesById[identity.id] || '') : '');

                            return {
                                item: item,
                                number: item.number,
                                status: status,
                                values: {
                                    part_no: partNoDisplay,
                                    chemical_name: nameDisplay,
                                    quantity: fieldValue(item.row, item.number, 'quantity', mapping),
                                    unit: fieldValue(item.row, item.number, 'unit', mapping)
                                }
                            };
                        });
                        selectionInitialized = selectionInitialized || mappingReady;

                        renderStatusBadges(counts);

                        var query = document.getElementById('chemicalOpeningImportSearch').value.trim().toLocaleLowerCase();
                        var filtered = rowModels.filter(function(model) {
                            if (statusFilter !== 'all' && model.status.category !== statusFilter) {
                                return false;
                            }
                            if (!query) {
                                return true;
                            }
                            return String(model.number).indexOf(query) !== -1 ||
                                fields.some(function(field) {
                                    return String(model.values[field] || '').toLocaleLowerCase().indexOf(query) !== -1;
                                }) ||
                                model.status.message.toLocaleLowerCase().indexOf(query) !== -1 ||
                                model.item.row.some(function(value) {
                                    return cellText(value).toLocaleLowerCase().indexOf(query) !== -1;
                                }) ||
                                Object.keys(editedValues[model.number] || {}).some(function(field) {
                                    return cellText(editedValues[model.number][field]).toLocaleLowerCase().indexOf(query) !== -1;
                                });
                        });

                        if (sortField) {
                            filtered.sort(function(left, right) {
                                if (sortField === 'quantity') {
                                    var numA = Number(String(left.values.quantity || '').replace(',', '.'));
                                    var numB = Number(String(right.values.quantity || '').replace(',', '.'));
                                    if (!Number.isNaN(numA) && !Number.isNaN(numB) && numA !== numB) {
                                        return (numA - numB) * sortDirection;
                                    }
                                }
                                var a = String(left.values[sortField] || '').toLocaleLowerCase();
                                var b = String(right.values[sortField] || '').toLocaleLowerCase();
                                return a.localeCompare(b, undefined, {
                                        numeric: true,
                                        sensitivity: 'base'
                                    }) * sortDirection ||
                                    (left.number - right.number) * sortDirection;
                            });
                        }

                        var pageCount = pageSize === 0 ? 1 : Math.max(1, Math.ceil(filtered.length / pageSize));
                        page = Math.min(page, totalPagesClamp(pageCount));
                        var pageItems = pageSize === 0 ? filtered : filtered.slice(page * pageSize, (page + 1) * pageSize);

                        var mappedHeaders = fields.map(function(field) {
                            return mapping[field] < 0 ? fieldFallbackLabels[field] : headerFor(mapping[field]);
                        });
                        tableHead.innerHTML = '<tr><th><input type="checkbox" class="form-check-input" id="chemicalOpeningImportCheckVisible" aria-label="Pilih semua baris halaman"></th><th>Baris</th>' +
                            fields.map(function(field, index) {
                                var marker = sortField === field ? (sortDirection > 0 ? ' ↑' : ' ↓') : '';
                                return '<th><button class="btn btn-link btn-sm p-0 text-body chemical-opening-import-sort" type="button" data-sort-field="' +
                                    field + '" aria-label="Urutkan berdasarkan ' + escapeHtml(mappedHeaders[index]) + '">' +
                                    escapeHtml(mappedHeaders[index] + marker) + '</button></th>';
                            }).join('') + '<th>Status</th></tr>';

                        if (!hasValidRowConfig()) {
                            tableBody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-3">Pastikan baris header berada sebelum baris awal data.</td></tr>';
                        } else if (!mappingReady) {
                            tableBody.innerHTML = '<tr><td colspan="7" class="text-center text-body-secondary py-3">Pilih kolom Saldo Available, Satuan, serta minimal Part No. atau Nama Kimia (tanpa kolom ganda) untuk memvalidasi preview.</td></tr>';
                        } else {
                            tableBody.innerHTML = pageItems.map(function(model) {
                                var rowNumber = model.number;
                                var cells = fields.map(function(field) {
                                    var column = mapping[field];
                                    var value = model.values[field];
                                    if (column < 0) {
                                        return '<td><span class="text-body-secondary">' + escapeHtml(value) + '</span></td>';
                                    }
                                    return '<td><div class="d-flex align-items-center gap-1"><span class="chemical-opening-import-cell-value flex-grow-1">' +
                                        escapeHtml(value) + '</span><button class="btn btn-falcon-default btn-sm chemical-opening-import-edit" type="button"' +
                                        ' data-edit-row="' + rowNumber + '" data-edit-field="' + field + '" aria-label="Ubah ' + escapeHtml(field) + ' baris ' + rowNumber + '">' +
                                        '<span class="fas fa-pencil-alt"></span></button></div></td>';
                                }).join('');
                                var badgeTone = model.status.category === 'valid' ? 'success' : (model.status.category === 'unknown' ? 'warning' : 'danger');
                                var badge = '<span class="badge badge-subtle-' + badgeTone + '">' + escapeHtml(model.status.message) + '</span>';
                                return '<tr class="' + (model.status.disabled ? 'table-danger' : '') + '"><td><input type="checkbox" class="form-check-input chemical-opening-import-row" value="' + rowNumber + '"' +
                                    (selectedRows.has(rowNumber) ? ' checked' : '') + (model.status.disabled ? ' disabled' : '') + ' aria-label="Pilih baris ' + rowNumber + '"></td>' +
                                    '<td>' + rowNumber + '</td>' + cells + '<td>' + badge + '</td></tr>';
                            }).join('') || '<tr><td colspan="7" class="text-center text-body-secondary py-3">Tidak ada baris data yang cocok.</td></tr>';
                        }

                        document.getElementById('chemicalOpeningImportRowCount').textContent = String(items.length);
                        document.getElementById('chemicalOpeningImportPageInfo').textContent = filtered.length ?
                            (pageSize === 0 ? 'Menampilkan semua ' + filtered.length + ' baris' : 'Menampilkan ' + (page * pageSize + 1) + '–' + Math.min((page + 1) * pageSize, filtered.length) + ' dari ' + filtered.length + ' baris') :
                            'Tidak ada baris yang cocok';
                        document.getElementById('chemicalOpeningImportPrevious').disabled = pageSize === 0 || page === 0;
                        document.getElementById('chemicalOpeningImportNext').disabled = pageSize === 0 || page >= pageCount - 1;
                        var selectablePageItems = pageItems.filter(function(model) {
                            return !model.status.disabled;
                        });
                        document.getElementById('chemicalOpeningImportCheckVisible').checked = selectablePageItems.length > 0 &&
                            selectablePageItems.every(function(model) {
                                return selectedRows.has(model.number);
                            });
                        updateSummary();
                    }

                    function totalPagesClamp(pageCount) {
                        return Math.max(0, pageCount - 1);
                    }

                    function setImportProgress(processed, total, busy) {
                        var container = document.getElementById('chemicalOpeningImportProgress');
                        var bar = document.getElementById('chemicalOpeningImportProgressBar');
                        var percent = total ? Math.floor(processed / total * 100) : 0;
                        container.classList.remove('d-none');
                        bar.style.width = percent + '%';
                        bar.classList.toggle('progress-bar-animated', busy);
                        container.setAttribute('aria-valuenow', String(percent));
                        document.getElementById('chemicalOpeningImportProgressLabel').textContent = busy ?
                            'Menyimpan batch ke database…' :
                            percent === 100 ? 'Import selesai.' : 'Import dihentikan.';
                        document.getElementById('chemicalOpeningImportProgressText').textContent = processed + ' / ' + total + ' baris (' + percent + '%)';
                    }

                    window.__openingBalanceValidateStep2 = function() {
                        var mapping = currentMapping();
                        if (mapping.part_no < 0 && mapping.chemical_name < 0) {
                            showToast('warning', 'Pilih kolom Part No. atau Nama Kimia sebagai identitas bahan.');
                            return false;
                        }
                        var columns = fields.map(function(field) {
                            return mapping[field];
                        }).filter(function(column) {
                            return column >= 0;
                        });
                        if (new Set(columns).size !== columns.length) {
                            showToast('warning', 'Setiap field harus dipetakan ke kolom yang berbeda.');
                            return false;
                        }
                        if (!hasValidRowConfig()) {
                            showToast('warning', 'Pastikan baris header berada sebelum baris awal data.');
                            return false;
                        }
                        var chosenCount = Array.from(selectedRows).filter(function(number) {
                            var row = rows[number - 1];
                            if (!row || duplicateRows.has(number)) {
                                return false;
                            }
                            var validation = validateRow(row, mapping, number);
                            return !validation.message && !blockedChemicalIds.has(validation.id);
                        }).length;
                        if (chosenCount === 0) {
                            showToast('warning', 'Pilih setidaknya satu baris valid untuk diimport.');
                            return false;
                        }
                        return true;
                    };

                    headerInput.addEventListener('change', function() {
                        guessMappings(true);
                        page = 0;
                        render();
                    });
                    startInput.addEventListener('change', function() {
                        page = 0;
                        render();
                    });
                    mappings.forEach(function(select) {
                        select.addEventListener('change', function() {
                            var chosen = mappings.map(function(item) {
                                return item.value;
                            }).filter(Boolean);
                            if (new Set(chosen).size !== chosen.length) {
                                showToast('warning', 'Setiap field harus dipetakan ke kolom yang berbeda.');
                            }
                            page = 0;
                            render();
                        });
                    });
                    document.getElementById('chemicalOpeningImportSearch').addEventListener('input', function() {
                        page = 0;
                        render();
                    });
                    if (statusFilterSelect) {
                        statusFilterSelect.addEventListener('change', function() {
                            statusFilter = statusFilterSelect.value || 'all';
                            page = 0;
                            render();
                        });
                    }
                    if (statusBadgesWrap) {
                        statusBadgesWrap.addEventListener('click', function(event) {
                            var pill = event.target.closest('.chemical-opening-status-pill');
                            if (!pill) {
                                return;
                            }
                            statusFilter = pill.dataset.statusFilter || 'all';
                            if (statusFilterSelect) {
                                if (window.ERPChoices) {
                                    window.ERPChoices.setValues(statusFilterSelect, statusFilter);
                                } else {
                                    statusFilterSelect.value = statusFilter;
                                }
                            }
                            page = 0;
                            render();
                        });
                    }
                    document.getElementById('chemicalOpeningImportPageSize').addEventListener('change', function(event) {
                        pageSize = Number(event.target.value);
                        page = 0;
                        render();
                    });
                    tableHead.addEventListener('click', function(event) {
                        var button = event.target.closest('.chemical-opening-import-sort');
                        if (!button) {
                            return;
                        }
                        if (sortField === button.dataset.sortField) {
                            sortDirection *= -1;
                        } else {
                            sortField = button.dataset.sortField;
                            sortDirection = 1;
                        }
                        page = 0;
                        render();
                    });
                    document.getElementById('chemicalOpeningImportPrevious').addEventListener('click', function() {
                        page--;
                        render();
                    });
                    document.getElementById('chemicalOpeningImportNext').addEventListener('click', function() {
                        page++;
                        render();
                    });
                    tableHead.addEventListener('change', function(event) {
                        if (event.target.id !== 'chemicalOpeningImportCheckVisible') {
                            return;
                        }
                        tableBody.querySelectorAll('.chemical-opening-import-row:not(:disabled)').forEach(function(checkbox) {
                            if (event.target.checked) {
                                selectedRows.add(Number(checkbox.value));
                            } else {
                                selectedRows.delete(Number(checkbox.value));
                            }
                        });
                        render();
                    });
                    tableBody.addEventListener('change', function(event) {
                        if (!event.target.classList.contains('chemical-opening-import-row')) {
                            return;
                        }
                        var rowNumber = Number(event.target.value);
                        if (event.target.checked) {
                            selectedRows.add(rowNumber);
                        } else {
                            selectedRows.delete(rowNumber);
                        }
                        render();
                    });
                    tableBody.addEventListener('click', function(event) {
                        var editButton = event.target.closest('.chemical-opening-import-edit');
                        if (!editButton) {
                            return;
                        }
                        var rowNumber = Number(editButton.dataset.editRow);
                        var field = editButton.dataset.editField;
                        var mapping = currentMapping();
                        var column = mapping[field];
                        if (column < 0) {
                            showToast('warning', 'Pilih kolom untuk field ini sebelum mengubah nilainya.');
                            return;
                        }
                        var cell = editButton.closest('td');
                        var input = document.createElement('input');
                        input.type = 'text';
                        input.className = 'form-control form-control-sm';
                        input.maxLength = fieldMaxLengths[field] || 150;
                        input.value = fieldValue(rows[rowNumber - 1], rowNumber, field, mapping);
                        var save = document.createElement('button');
                        save.type = 'button';
                        save.className = 'btn btn-link btn-sm text-success p-0';
                        save.setAttribute('aria-label', 'Simpan nilai');
                        save.innerHTML = '<span class="fas fa-check"></span>';
                        var cancel = document.createElement('button');
                        cancel.type = 'button';
                        cancel.className = 'btn btn-link btn-sm text-danger p-0';
                        cancel.setAttribute('aria-label', 'Batalkan perubahan');
                        cancel.innerHTML = '<span class="fas fa-times"></span>';
                        cell.replaceChildren(input, save, cancel);
                        input.focus();
                        input.select();
                        save.addEventListener('click', function() {
                            var value = input.value.trim();
                            var originalValue = cellText(rows[rowNumber - 1][column]);
                            if (value === originalValue) {
                                if (editedValues[rowNumber]) {
                                    delete editedValues[rowNumber][field];
                                    if (Object.keys(editedValues[rowNumber]).length === 0) {
                                        delete editedValues[rowNumber];
                                    }
                                }
                            } else {
                                if (!editedValues[rowNumber]) {
                                    editedValues[rowNumber] = Object.create(null);
                                }
                                editedValues[rowNumber][field] = value;
                            }
                            render();
                            showToast('success', 'Nilai preview berhasil diperbarui.');
                        });
                        cancel.addEventListener('click', render);
                        input.addEventListener('keydown', function(keyEvent) {
                            if (keyEvent.key === 'Enter') {
                                keyEvent.preventDefault();
                                save.click();
                            }
                            if (keyEvent.key === 'Escape') {
                                render();
                            }
                        });
                    });
                    document.getElementById('chemicalOpeningImportSelectPage').addEventListener('click', function() {
                        tableBody.querySelectorAll('.chemical-opening-import-row:not(:disabled)').forEach(function(checkbox) {
                            selectedRows.add(Number(checkbox.value));
                        });
                        render();
                    });
                    document.getElementById('chemicalOpeningImportClearPage').addEventListener('click', function() {
                        tableBody.querySelectorAll('.chemical-opening-import-row').forEach(function(checkbox) {
                            selectedRows.delete(Number(checkbox.value));
                        });
                        render();
                    });
                    document.getElementById('chemicalOpeningImportRemoveDuplicates').addEventListener('click', function() {
                        duplicateRows.forEach(function(rowNumber) {
                            selectedRows.delete(rowNumber);
                        });
                        render();
                        showToast('success', 'Duplikat dikeluarkan dari pilihan. Data stok yang sudah ada tidak dihapus.');
                    });
                    document.getElementById('chemicalOpeningImportStart').addEventListener('click', function() {
                        var mapping = currentMapping();
                        var columns = fields.map(function(field) {
                            return mapping[field];
                        }).filter(function(column) {
                            return column >= 0;
                        });
                        if ((mapping.part_no < 0 && mapping.chemical_name < 0) ||
                            mapping.quantity < 0 || mapping.unit < 0 ||
                            new Set(columns).size !== columns.length) {
                            showToast('error', 'Petakan setiap field ke kolom yang berbeda sebelum import.');
                            return;
                        }
                        var chosenRows = Array.from(selectedRows).filter(function(number) {
                            var row = rows[number - 1];
                            if (!row || duplicateRows.has(number)) {
                                return false;
                            }
                            var validation = validateRow(row, mapping, number);
                            return !validation.message && !blockedChemicalIds.has(validation.id);
                        });
                        if (!chosenRows.length) {
                            showToast('error', 'Tidak ada baris valid yang dipilih.');
                            return;
                        }
                        if (!hasValidRowConfig()) {
                            showToast('error', 'Pastikan baris header berada sebelum baris awal data.');
                            return;
                        }
                        var formData = new FormData();
                        appendCsrf(formData);
                        formData.append('header_row', headerInput.value);
                        formData.append('start_row', startInput.value);
                        formData.append('selected_rows', JSON.stringify(chosenRows));
                        var chosenEdits = Object.create(null);
                        chosenRows.forEach(function(rowNumber) {
                            if (editedValues[rowNumber]) {
                                var rowEdits = Object.create(null);
                                var hasEdits = false;
                                Object.keys(editedValues[rowNumber]).forEach(function(field) {
                                    if (mapping[field] >= 0) {
                                        rowEdits[field] = editedValues[rowNumber][field];
                                        hasEdits = true;
                                    }
                                });
                                if (hasEdits) {
                                    chosenEdits[rowNumber] = rowEdits;
                                }
                            }
                        });
                        formData.append('edits', JSON.stringify(chosenEdits));
                        fields.forEach(function(field) {
                            formData.append('mapping[' + field + ']', String(mapping[field]));
                        });
                        var button = document.getElementById('chemicalOpeningImportStart');
                        var discardButton = document.getElementById('chemicalOpeningImportDiscard');
                        var backButton = document.getElementById('chemicalOpeningImportBackToPreview');
                        setBusy(button, true, 'Menyiapkan import…');
                        discardButton.disabled = true;
                        backButton.disabled = true;
                        document.getElementById('chemicalOpeningImportProgressLabel').textContent = 'Memvalidasi pilihan di server…';
                        var progress = document.getElementById('chemicalOpeningImportProgress');
                        var progressBar = document.getElementById('chemicalOpeningImportProgressBar');
                        progress.classList.remove('d-none');
                        progress.setAttribute('aria-busy', 'true');
                        progressBar.style.width = '100%';
                        progressBar.classList.add('progress-bar-animated');
                        fetch(startUrl, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        }).then(function(response) {
                            return response.json().then(function(result) {
                                updateCsrfToken(result);
                                if (!response.ok) {
                                    var err = new Error(result.message || 'Persiapan import gagal.');
                                    err.redirect = result.redirect || '';
                                    throw err;
                                }
                                return result;
                            });
                        }).then(function(result) {
                            var total = result.total;
                            var processed = 0;
                            progress.removeAttribute('aria-busy');
                            setImportProgress(processed, total, true);

                            function nextBatch() {
                                var batchData = new FormData();
                                appendCsrf(batchData);
                                fetch(batchUrl, {
                                    method: 'POST',
                                    body: batchData,
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest'
                                    },
                                    credentials: 'same-origin'
                                }).then(function(response) {
                                    return response.json().then(function(batch) {
                                        updateCsrfToken(batch);
                                        if (!response.ok) {
                                            setImportProgress(batch.processed || 0, total, false);
                                            var err = new Error(batch.message || 'Import batch gagal.');
                                            err.redirect = batch.redirect || '';
                                            throw err;
                                        }
                                        return batch;
                                    });
                                }).then(function(batch) {
                                    processed = batch.processed;
                                    setImportProgress(processed, total, !batch.done);
                                    if (batch.done) {
                                        setBusy(button, false);
                                        window.location.assign(batch.redirect || stockUrl);
                                        return;
                                    }
                                    window.setTimeout(nextBatch, 50);
                                }).catch(function(error) {
                                    setBusy(button, false);
                                    discardButton.disabled = false;
                                    backButton.disabled = false;
                                    setImportProgress(processed, total, false);
                                    showToast('error', error.message);
                                    if (error && error.redirect) {
                                        window.setTimeout(function() {
                                            window.location.assign(error.redirect);
                                        }, 500);
                                    }
                                });
                            }
                            nextBatch();
                        }).catch(function(error) {
                            setBusy(button, false);
                            discardButton.disabled = false;
                            backButton.disabled = false;
                            progress.removeAttribute('aria-busy');
                            progressBar.classList.remove('progress-bar-animated');
                            progressBar.style.width = '0%';
                            progress.setAttribute('aria-valuenow', '0');
                            document.getElementById('chemicalOpeningImportProgressLabel').textContent = 'Import belum dimulai.';
                            showToast('error', error.message);
                            if (error && error.redirect) {
                                window.setTimeout(function() {
                                    window.location.assign(error.redirect);
                                }, 500);
                            }
                        });
                    });
                    document.getElementById('chemicalOpeningImportBackToPreview').addEventListener('click', function() {
                        var previewTab = document.getElementById('chemicalOpeningImportTab2');
                        wizard.querySelectorAll('[data-wizard-step]').forEach(function(tab) {
                            var step = tab.dataset.wizardStep;
                            tab.disabled = false;
                            tab.classList.remove('disabled');
                            tab.setAttribute('data-bs-toggle', 'pill');
                            tab.setAttribute('data-bs-target', '#chemicalOpeningImportPane' + step);
                        });
                        window.bootstrap.Tab.getOrCreateInstance(previewTab).show();
                    });
                    document.getElementById('chemicalOpeningImportDiscard').addEventListener('click', function() {
                        var formData = new FormData();
                        appendCsrf(formData);
                        fetch(discardUrl, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        }).then(function(response) {
                            return response.json().catch(function() {
                                return {};
                            });
                        }).then(function(result) {
                            window.location.assign((result && result.redirect) ? result.redirect : stockUrl);
                        }).catch(function() {
                            window.location.assign(stockUrl);
                        });
                    });

                    updateMappingLabels();
                    guessMappings(false);
                    render();
                })();
        <?php endif; ?>
    })();
</script>
<?= $this->endSection() ?>