<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>
<div class="erp-app-page">
<div class="card mb-3 erp-page-header">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 erp-page-title">Import Master Kimia</h5>
            <p class="erp-page-subtitle">Unggah file, pilih sheet, petakan kolom, dan import baris terpilih.</p>
        </div>
        <a class="btn btn-falcon-default btn-sm" data-full href="<?= site_url('warehouse/chemicals') ?>">
            <span class="fas fa-arrow-left me-1"></span>Master Kimia
        </a>
    </div>
</div>

<div class="card theme-wizard mb-3" id="chemicalImportWizard">
    <div class="card-header bg-body-tertiary pt-3 pb-2">
        <ul class="nav nav-pills mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="chemicalImportTab1" data-wizard-step="1" data-bs-toggle="pill" data-bs-target="#chemicalImportPane1" type="button" role="tab" aria-controls="chemicalImportPane1" aria-selected="true">
                    <span class="fas fa-file-upload me-2"></span><span class="d-none d-md-inline-block fs-10">File &amp; Sheet</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $importRows === [] ? 'disabled' : '' ?>" id="chemicalImportTab2" data-wizard-step="2" data-bs-toggle="pill" data-bs-target="#chemicalImportPane2" type="button" role="tab" aria-controls="chemicalImportPane2" aria-selected="false" <?= $importRows === [] ? 'disabled aria-disabled="true"' : '' ?>>
                    <span class="fas fa-table me-2"></span><span class="d-none d-md-inline-block fs-10">Pemetaan &amp; Preview</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $importRows === [] ? 'disabled' : '' ?>" id="chemicalImportTab3" data-wizard-step="3" data-bs-toggle="pill" data-bs-target="#chemicalImportPane3" type="button" role="tab" aria-controls="chemicalImportPane3" aria-selected="false" <?= $importRows === [] ? 'disabled aria-disabled="true"' : '' ?>>
                    <span class="fas fa-file-import me-2"></span><span class="d-none d-md-inline-block fs-10">Import</span>
                </button>
            </li>
        </ul>
    </div>
    <div class="progress erp-h-2" role="progressbar" aria-label="Langkah wizard" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" id="chemicalWizardProgress" style="width:0%"></div>
    </div>
    <div class="card-body py-4">
        <div class="tab-content">
            <div class="tab-pane active px-sm-2 px-md-3" id="chemicalImportPane1" role="tabpanel" aria-labelledby="chemicalImportTab1">
                <h6 class="mb-1">1. Unggah file dan pilih sheet</h6>
                <p class="fs-10 text-body-secondary mb-3">Mendukung XLS, XLSX, CSV. Maksimal 5 MB, <?= (int) $maxRows ?> baris data, dan 40 kolom.</p>

                <form action="<?= site_url('warehouse/chemicals/import/upload') ?>" method="POST" enctype="multipart/form-data" id="chemicalImportUpload">
                    <?= csrf_field() ?>
                    <input id="chemicalImportFile" name="import_file" type="file" accept=".xls,.xlsx,.csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" class="visually-hidden">
                    <label for="chemicalImportFile" id="chemicalImportDropzone" class="erp-pointer border border-2 border-dashed rounded-3 bg-body-tertiary p-4 text-center d-block">
                        <span class="fas fa-cloud-upload-alt fs-3 text-primary d-block mb-2"></span>
                        <span class="fw-semi-bold d-block">Seret dan jatuhkan file di sini, atau klik untuk memilih</span>
                        <span class="text-body-secondary fs-10 d-block mt-1">File spreadsheet .xls, .xlsx, atau .csv</span>
                        <span id="chemicalImportFileName" class="text-primary fs-10 d-block mt-2"></span>
                    </label>
                    <button class="btn btn-primary btn-sm mt-3" id="chemicalImportUploadButton" type="submit">
                        <span class="fas fa-upload me-1"></span>Unggah file
                    </button>
                </form>

                <div class="mt-3 d-none" id="chemicalUploadProgressWrap" aria-live="polite">
                    <div class="d-flex justify-content-between fs-10 mb-1">
                        <span id="chemicalUploadProgressLabel">Mengunggah file…</span>
                        <span id="chemicalUploadProgressText">0%</span>
                    </div>
                    <div class="progress erp-h-10" role="progressbar" aria-label="Progres unggah file" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="chemicalUploadProgress">
                        <div class="progress-bar progress-bar-striped" id="chemicalUploadProgressBar" style="width:0%"></div>
                    </div>
                </div>

                <form class="needs-validation mt-4" novalidate data-wizard-form="1" id="chemicalSheetForm">
                    <label class="form-label" for="chemicalImportSheet">Sheet Excel/CSV <span class="text-danger">*</span></label>
                    <select class="form-select" id="chemicalImportSheet" required data-placeholder="Unggah file untuk memilih sheet">
                        <option value="">Pilih sheet</option>
                        <?php foreach ($importSheets as $sheetIndex => $sheetName): ?>
                            <option value="<?= (int) $sheetIndex ?>" <?= is_array($selectedSheet) && (int) ($selectedSheet['index'] ?? -1) === $sheetIndex ? 'selected' : '' ?>>
                                <?= esc($sheetName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Unggah file dan pilih sheet terlebih dahulu.</div>
                    <button class="btn btn-falcon-primary btn-sm mt-3 <?= $hasUploadedWorkbook ? '' : 'd-none' ?>" type="button" id="chemicalValidateSheet" <?= $hasUploadedWorkbook ? '' : 'disabled' ?>>
                        <span class="fas fa-check-circle me-1"></span>Validasi sheet
                    </button>
                    <?php if ($importRows !== [] && is_array($selectedSheet)): ?>
                        <div class="alert alert-success py-2 fs-10 mt-3 mb-0" role="status">
                            Sheet <strong><?= esc($selectedSheet['name']) ?></strong> telah divalidasi (<?= count($importRows) ?> baris preview).
                        </div>
                    <?php endif; ?>
                </form>

                <div class="mt-3 d-none" id="chemicalValidationProgressWrap" aria-live="polite">
                    <div class="fs-10 mb-1" id="chemicalValidationProgressLabel">Memvalidasi dan membaca sheet…</div>
                    <div class="progress erp-h-10" role="progressbar" aria-label="Validasi sheet sedang berjalan" aria-busy="true">
                        <div class="progress-bar progress-bar-striped progress-bar-animated w-100"></div>
                    </div>
                </div>
            </div>

            <div class="tab-pane px-sm-2 px-md-3" id="chemicalImportPane2" role="tabpanel" aria-labelledby="chemicalImportTab2">
                <?php if ($importRows === []): ?>
                    <div class="alert alert-warning mb-0" role="alert">Unggah file dan validasi sheet pada langkah pertama untuk menampilkan preview.</div>
                <?php else: ?>
                    <form class="needs-validation" novalidate data-wizard-form="2" id="chemicalMappingForm">
                        <h6 class="mb-1">2. Konfigurasi baris dan pemetaan field</h6>
                        <p class="fs-10 text-body-secondary mb-3">
                            Sheet terpilih: <strong><?= esc(is_array($selectedSheet) ? $selectedSheet['name'] : '') ?></strong>.
                            Header row = 0 jika file tidak memiliki header. Nomor baris memakai indeks asli spreadsheet.
                        </p>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-4 col-md-3">
                                <label class="form-label" for="chemicalHeaderRow">Baris header</label>
                                <input class="form-control form-control-sm" id="chemicalHeaderRow" type="number" min="0" max="<?= count($importRows) ?>" value="1">
                            </div>
                            <div class="col-sm-4 col-md-3">
                                <label class="form-label" for="chemicalStartRow">Baris awal data</label>
                                <input class="form-control form-control-sm" id="chemicalStartRow" type="number" min="1" max="<?= count($importRows) ?>" value="<?= count($importRows) > 1 ? 2 : 1 ?>">
                            </div>
                            <div class="col-sm-4 col-md-3 d-flex align-items-end">
                                <span class="fs-10 text-body-secondary mb-2"><span id="chemicalImportRowCount">0</span> baris data terdeteksi</span>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <?php
                            $fieldLabels = [
                                'part_no'    => 'Part No.',
                                'trade_name' => 'Nama Dagang',
                                'usage_tags' => 'Tag Penggunaan',
                                'supplier'   => 'Supplier',
                            ];
                            foreach ($fieldLabels as $field => $label):
                            ?>
                                <div class="col-sm-6 col-xl-3">
                                    <label class="form-label" for="chemicalMap<?= esc(ucfirst($field)) ?>"><?= esc($label) ?><?= $field === 'supplier' ? ' (opsional)' : ' <span class="text-danger">*</span>' ?></label>
                                    <select class="form-select form-select-sm chemical-import-mapping" id="chemicalMap<?= esc(ucfirst($field)) ?>" data-field="<?= esc($field) ?>" <?= $field === 'supplier' ? '' : 'required' ?>>
                                        <option value="">Pilih kolom</option>
                                        <?php foreach (array_keys($importRows[0]) as $columnIndex): ?>
                                            <option value="<?= (int) $columnIndex ?>">Kolom <?= esc(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex + 1)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($field !== 'supplier'): ?><div class="invalid-feedback">Pilih kolom sumber.</div><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </form>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="input-group input-group-sm erp-maxw-320">
                            <span class="input-group-text"><span class="fas fa-search"></span></span>
                            <input class="form-control" id="chemicalImportSearch" type="search" placeholder="Cari di data preview...">
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <label class="form-label fs-10 mb-0" for="chemicalImportPageSize">Tampilkan</label>
                            <div class="erp-fixed-140">
                                <select class="form-select form-select-sm" id="chemicalImportPageSize">
                                    <option value="50" selected>50</option>
                                    <option value="100">100</option>
                                    <option value="0">Semua</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-falcon-default btn-sm" type="button" id="chemicalImportSelectPage">Pilih halaman</button>
                            <button class="btn btn-falcon-default btn-sm" type="button" id="chemicalImportClearPage">Kosongkan halaman</button>
                            <button class="btn btn-falcon-warning btn-sm" type="button" id="chemicalImportRemoveDuplicates">
                                <span class="fas fa-broom me-1"></span>Hapus Duplikat
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive scrollbar table-sticky-scroll border rounded">
                        <table class="table table-sm table-striped fs-10 mb-0" id="chemicalImportPreview">
                            <thead class="bg-body-tertiary"></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="fs-10 text-body-secondary" id="chemicalImportPageInfo"></span>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-falcon-default" type="button" id="chemicalImportPrevious">Sebelumnya</button>
                            <button class="btn btn-falcon-default" type="button" id="chemicalImportNext">Berikutnya</button>
                        </div>
                    </div>
                    <div class="mt-2 fs-10">
                        <span class="badge badge-subtle-danger me-1">Duplikat Part No.</span>
                        <span class="text-body-secondary">Sudah ada di database atau duplikat pada file ini. Baris tersebut tidak akan disimpan.</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane px-sm-2 px-md-3" id="chemicalImportPane3" role="tabpanel" aria-labelledby="chemicalImportTab3">
                <h6 class="mb-1">3. Import data terpilih</h6>
                <p class="fs-10 text-body-secondary">Data disimpan dalam batch. Progres menunjukkan jumlah baris yang sudah selesai diproses oleh server.</p>
                <div class="alert alert-info py-2 fs-10" id="chemicalImportSummary" role="status">
                    Pilih baris valid pada langkah sebelumnya untuk melihat ringkasan.
                </div>
                <div class="progress mb-2 d-none erp-h-15" id="chemicalImportProgress" role="progressbar" aria-label="Progres import" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                    <div class="progress-bar progress-bar-striped progress-bar-animated" id="chemicalImportProgressBar" style="width:0%"></div>
                </div>
                <div class="d-flex justify-content-between fs-10 text-body-secondary mb-3" aria-live="polite">
                    <span id="chemicalImportProgressLabel">Siap memulai import.</span>
                    <span id="chemicalImportProgressText"></span>
                </div>
                <button class="btn btn-primary" type="button" id="chemicalImportStart" <?= $importRows === [] ? 'disabled' : '' ?>>
                    <span class="fas fa-file-import me-1"></span>Mulai import
                </button>
                <button class="btn btn-falcon-default ms-1" type="button" id="chemicalImportBackToPreview">
                    Preview
                </button>
                <button class="btn btn-falcon-default ms-1" type="button" id="chemicalImportDiscard">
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
        var fileInput = document.getElementById('chemicalImportFile');
        var dropzone = document.getElementById('chemicalImportDropzone');
        var uploadForm = document.getElementById('chemicalImportUpload');
        var sheetSelect = document.getElementById('chemicalImportSheet');
        var validateButton = document.getElementById('chemicalValidateSheet');
        var progressWizard = document.getElementById('chemicalWizardProgress');
        var hasUploadedWorkbook = <?= $hasUploadedWorkbook ? 'true' : 'false' ?>;
        var uploadInProgress = false;
        var validationInProgress = false;
        var sheets = <?= json_encode(array_map(static fn(int $index, string $name): array => ['index' => $index, 'name' => $name], array_keys($importSheets), $importSheets), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        function showToast(type, message) {
            if (window.ERPToast && typeof window.ERPToast[type] === 'function') {
                window.ERPToast[type](message);
            }
        }

        function updateCsrfToken(result) {
            if (!result || !result.csrfTokenName || !result.csrfHash || !uploadForm) {
                return;
            }
            var token = uploadForm.querySelector('input[type="hidden"]');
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
            window.ERPChoices.setChoices(sheetSelect, choices, selectedValue || '');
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
            var wrap = document.getElementById('chemicalUploadProgressWrap');
            var bar = document.getElementById('chemicalUploadProgressBar');
            var progress = document.getElementById('chemicalUploadProgress');
            wrap.classList.remove('d-none');
            bar.classList.toggle('progress-bar-animated', Boolean(busy));
            bar.style.width = percent + '%';
            progress.setAttribute('aria-valuenow', String(percent));
            document.getElementById('chemicalUploadProgressLabel').textContent = label;
            document.getElementById('chemicalUploadProgressText').textContent = percent + '%';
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
            var formData = new FormData(uploadForm);
            formData.set('import_file', file);
            var xhr = new XMLHttpRequest();
            var button = document.getElementById('chemicalImportUploadButton');
            uploadInProgress = true;
            setBusy(button, true, 'Mengunggah...');
            setUploadProgress(0, 'Mengunggah file…');
            xhr.open('POST', uploadForm.action, true);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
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
                    document.getElementById('chemicalUploadProgressWrap').classList.add('d-none');
                    showToast('error', 'Server mengembalikan respons yang tidak dapat dibaca.');
                    window.setTimeout(function() {
                        window.location.reload();
                    }, 500);
                    return;
                }
                updateCsrfToken(result);
                if (xhr.status < 200 || xhr.status >= 300) {
                    document.getElementById('chemicalUploadProgressWrap').classList.add('d-none');
                    showToast('error', result.message || 'Unggah file gagal.');
                    window.setTimeout(function() {
                        window.location.reload();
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
                document.getElementById('chemicalUploadProgressWrap').classList.add('d-none');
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
                if (file && checkFile(file)) {
                    fileInput.value = '';
                    document.getElementById('chemicalImportFileName').textContent = '';
                    showToast('error', checkFile(file));
                    return;
                }
                document.getElementById('chemicalImportFileName').textContent = file ? file.name : '';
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
            var csrf = uploadForm.querySelector('input[name^="<?= csrf_token() ?>"]');
            if (csrf) {
                formData.append(csrf.name, csrf.value);
            }
            formData.append('sheet_index', sheetSelect.value);
            validationInProgress = true;
            document.getElementById('chemicalValidationProgressWrap').classList.remove('d-none');
            validateButton.disabled = true;
            fetch('<?= site_url('warehouse/chemicals/import/validate') ?>', {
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
                        throw new Error(result.message || 'Validasi sheet gagal.');
                    }
                    return result;
                });
            }).then(function(result) {
                window.location.assign(result.redirect);
            }).catch(function(error) {
                document.getElementById('chemicalValidationProgressWrap').classList.add('d-none');
                validationInProgress = false;
                validateButton.disabled = false;
                showToast('error', error.message);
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

        var wizard = document.getElementById('chemicalImportWizard');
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
                    var rows = <?= json_encode($importRows, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    var existingPartNos = new Set(<?= json_encode($existingPartNos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>.map(function(value) {
                        return String(value).trim().toLocaleUpperCase();
                    }));
                    var fields = <?= json_encode($importFields) ?>;
                    var pageSize = 50;
                    var page = 0;
                    var sortField = '';
                    var sortDirection = 1;
                    var selectedRows = new Set();
                    var duplicateRows = new Set();
                    var editedValues = Object.create(null);
                    var selectionInitialized = false;
                    var headerInput = document.getElementById('chemicalHeaderRow');
                    var startInput = document.getElementById('chemicalStartRow');
                    var mappings = Array.prototype.slice.call(document.querySelectorAll('.chemical-import-mapping'));
                    var tableHead = document.querySelector('#chemicalImportPreview thead');
                    var tableBody = document.querySelector('#chemicalImportPreview tbody');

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

                    function guessMappings() {
                        mappings.forEach(function(select) {
                            var aliases = {
                                part_no: ['part no', 'part no.', 'part number', 'part_number', 'partno', 'pn'],
                                trade_name: ['nama dagang', 'trade name', 'trade_name', 'chemical name', 'nama kimia', 'description'],
                                usage_tags: ['tag penggunaan', 'usage tags', 'usage_tags', 'tag', 'process', 'application'],
                                supplier: ['supplier', 'vendor', 'pemasok']
                            } [select.dataset.field];
                            var values = Number(headerInput.value) > 0 && rows[Number(headerInput.value) - 1] ? rows[Number(headerInput.value) - 1] : [];
                            var found = values.findIndex(function(value) {
                                return aliases.indexOf(cellText(value).toLocaleLowerCase()) !== -1;
                            });
                            if (found >= 0) {
                                window.ERPChoices.setValues(select, String(found));
                            }
                        });
                        updateMappingLabels();
                    }

                    function updateMappingLabels() {
                        mappings.forEach(function(select) {
                            var choices = [{
                                value: '',
                                label: 'Pilih kolom',
                                selected: !select.value
                            }];
                            rows[0].forEach(function(_, index) {
                                choices.push({
                                    value: String(index),
                                    label: columnName(index + 1) + ' — ' + headerFor(index),
                                    selected: select.value === String(index)
                                });
                            });
                            window.ERPChoices.setChoices(select, choices, select.value);
                        });
                    }

                    function currentMapping() {
                        var mapping = {};
                        mappings.forEach(function(select) {
                            mapping[select.dataset.field] = select.value === '' ? -1 : Number(select.value);
                        });
                        return mapping;
                    }

                    function getDuplicateRows(items) {
                        var mapping = currentMapping();
                        var partColumn = mapping.part_no;
                        var seen = new Set();
                        var duplicates = new Set();
                        if (partColumn < 0) {
                            return duplicates;
                        }
                        items.forEach(function(item) {
                            var partNo = fieldValue(item.row, item.number, 'part_no', mapping).toLocaleUpperCase();
                            if (!partNo) {
                                return;
                            }
                            if (existingPartNos.has(partNo) || seen.has(partNo)) {
                                duplicates.add(item.number);
                            } else {
                                seen.add(partNo);
                            }
                        });
                        return duplicates;
                    }

                    function validateRow(row, mapping, rowNumber) {
                        for (var i = 0; i < fields.length; i++) {
                            var field = fields[i];
                            var column = mapping[field];
                            if (column < 0) {
                                if (field === 'supplier') {
                                    continue;
                                }
                                return 'Pemetaan kolom belum lengkap';
                            }
                            var value = fieldValue(row, rowNumber, field, mapping);
                            if (!value && field !== 'supplier') {
                                return 'Field wajib kosong: ' + field;
                            }
                            var max = field === 'part_no' ? 50 : field === 'trade_name' || field === 'supplier' ? 150 : 1000;
                            if (value.length > max) {
                                return 'Nilai terlalu panjang: ' + field;
                            }
                            if (field === 'part_no' && (value.length < 2 || !/^[\p{L}\p{N}._\/+@ -]+$/u.test(value))) {
                                return 'Part No. tidak valid';
                            }
                        }
                        return '';
                    }

                    function escapeHtml(value) {
                        return String(value).replace(/[&<>"']/g, function(char) {
                            return {
                                '&': '&amp;',
                                '<': '&lt;',
                                '>': '&gt;',
                                '"': '&quot;',
                                "'": '&#39;'
                            } [char];
                        });
                    }

                    function badgeClass(value) {
                        var colors = ['primary', 'success', 'info', 'warning', 'danger', 'secondary'];
                        var hash = 0;
                        Array.from(String(value).toLocaleLowerCase()).forEach(function(character) {
                            hash += character.codePointAt(0);
                        });
                        return 'badge-subtle-' + colors[hash % colors.length];
                    }

                    function formatCell(value, field) {
                        var text = cellText(value);
                        if (field !== 'usage_tags' || !text) {
                            return escapeHtml(text);
                        }
                        return text.split(/[,;|]+/).map(function(tag) {
                            tag = tag.trim();
                            return tag ? '<span class="badge ' + badgeClass(tag) + ' me-1">' + escapeHtml(tag) + '</span>' : '';
                        }).join('');
                    }

                    function render() {
                        var headerRow = Number(headerInput.value);
                        var startRow = Number(startInput.value);
                        if (!Number.isInteger(headerRow) || headerRow < 0 || headerRow > rows.length) {
                            headerInput.value = '1';
                        }
                        if (!Number.isInteger(startRow) || startRow < 1 || startRow > rows.length) {
                            startInput.value = '1';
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
                        duplicateRows = getDuplicateRows(items);
                        var mapping = currentMapping();
                        var mappingReady = fields.filter(function(field) {
                                return field !== 'supplier';
                            })
                            .every(function(field) {
                                return mapping[field] >= 0;
                            });
                        items.forEach(function(item) {
                            var invalid = validateRow(item.row, mapping, item.number) !== '';
                            if (duplicateRows.has(item.number) || invalid) {
                                selectedRows.delete(item.number);
                            } else if (!selectionInitialized) {
                                selectedRows.add(item.number);
                            }
                        });
                        selectionInitialized = selectionInitialized || mappingReady;
                        var query = document.getElementById('chemicalImportSearch').value.trim().toLocaleLowerCase();
                        var filtered = items.filter(function(item) {
                            return !query || item.row.some(function(value) {
                                    return cellText(value).toLocaleLowerCase().indexOf(query) !== -1;
                                }) ||
                                Object.keys(editedValues[item.number] || {}).some(function(field) {
                                    return cellText(editedValues[item.number][field]).toLocaleLowerCase().indexOf(query) !== -1;
                                });
                        });
                        var mapping = currentMapping();
                        if (sortField) {
                            filtered.sort(function(left, right) {
                                var a = fieldValue(left.row, left.number, sortField, mapping).toLocaleLowerCase();
                                var b = fieldValue(right.row, right.number, sortField, mapping).toLocaleLowerCase();
                                return a.localeCompare(b, undefined, {
                                        numeric: true,
                                        sensitivity: 'base'
                                    }) * sortDirection ||
                                    (left.number - right.number) * sortDirection;
                            });
                        }
                        var pageCount = pageSize === 0 ? 1 : Math.max(1, Math.ceil(filtered.length / pageSize));
                        page = Math.min(page, pageCount - 1);
                        var pageItems = pageSize === 0 ? filtered : filtered.slice(page * pageSize, (page + 1) * pageSize);
                        var mappedHeaders = fields.map(function(field) {
                            return mapping[field] < 0 ? field : headerFor(mapping[field]);
                        });
                        tableHead.innerHTML = '<tr><th><input type="checkbox" class="form-check-input" id="chemicalImportCheckVisible" aria-label="Pilih semua baris halaman"></th><th>Baris</th>' +
                            fields.map(function(field, index) {
                                var marker = sortField === field ? (sortDirection > 0 ? ' ↑' : ' ↓') : '';
                                return '<th><button class="btn btn-link btn-sm p-0 text-body chemical-import-sort" type="button" data-sort-field="' +
                                    field + '" aria-label="Urutkan berdasarkan ' + escapeHtml(mappedHeaders[index]) + '">' +
                                    escapeHtml(mappedHeaders[index] + marker) + '</button></th>';
                            }).join('') + '<th>Status</th></tr>';
                        tableBody.innerHTML = pageItems.map(function(item) {
                            var duplicate = duplicateRows.has(item.number);
                            var cells = fields.map(function(field) {
                                var value = fieldValue(item.row, item.number, field, mapping);
                                return '<td><div class="d-flex align-items-center gap-1"><span class="chemical-import-cell-value flex-grow-1">' +
                                    formatCell(value, field) + '</span><button class="btn btn-falcon-default btn-sm chemical-import-edit" type="button"' +
                                    ' data-edit-row="' + item.number + '" data-edit-field="' + field + '" aria-label="Ubah ' + escapeHtml(field) + ' baris ' + item.number + '">' +
                                    '<span class="fas fa-pencil-alt"></span></button></div></td>';
                            }).join('');
                            var message = duplicate ? 'Duplikat Part No.' : validateRow(item.row, mapping, item.number);
                            var badge = message ? '<span class="badge badge-subtle-danger">' + escapeHtml(message) + '</span>' : '<span class="badge badge-subtle-success">Siap</span>';
                            return '<tr class="' + (duplicate ? 'table-danger' : '') + '"><td><input type="checkbox" class="form-check-input chemical-import-row" value="' + item.number + '"' +
                                (selectedRows.has(item.number) ? ' checked' : '') + (duplicate ? ' disabled' : '') + ' aria-label="Pilih baris ' + item.number + '"></td>' +
                                '<td>' + item.number + '</td>' + cells + '<td>' + badge + '</td></tr>';
                        }).join('');
                        document.getElementById('chemicalImportRowCount').textContent = String(items.length);
                        document.getElementById('chemicalImportPageInfo').textContent = filtered.length ?
                            (pageSize === 0 ? 'Menampilkan semua ' + filtered.length + ' baris' : 'Menampilkan ' + (page * pageSize + 1) + '–' + Math.min((page + 1) * pageSize, filtered.length) + ' dari ' + filtered.length + ' baris') :
                            'Tidak ada baris yang cocok';
                        document.getElementById('chemicalImportPrevious').disabled = pageSize === 0 || page === 0;
                        document.getElementById('chemicalImportNext').disabled = pageSize === 0 || page >= pageCount - 1;
                        document.getElementById('chemicalImportCheckVisible').checked = pageItems.length > 0 &&
                            pageItems.every(function(item) {
                                return selectedRows.has(item.number);
                            });
                        updateSummary();
                    }

                    function updateSummary() {
                        var count = Array.from(selectedRows).filter(function(number) {
                            var row = rows[number - 1];
                            return row && !duplicateRows.has(number) && !validateRow(row, currentMapping(), number);
                        }).length;
                        document.getElementById('chemicalImportSummary').textContent = count ?
                            count + ' baris valid dipilih untuk diimport. Duplikat dan baris tidak valid akan dilewati.' :
                            'Belum ada baris valid yang dipilih. Pilih baris pada langkah sebelumnya.';
                        document.getElementById('chemicalImportStart').disabled = count === 0;
                    }

                    function setImportProgress(processed, total, busy) {
                        var container = document.getElementById('chemicalImportProgress');
                        var bar = document.getElementById('chemicalImportProgressBar');
                        var percent = total ? Math.floor(processed / total * 100) : 0;
                        container.classList.remove('d-none');
                        bar.style.width = percent + '%';
                        bar.classList.toggle('progress-bar-animated', busy);
                        container.setAttribute('aria-valuenow', String(percent));
                        document.getElementById('chemicalImportProgressLabel').textContent = busy ?
                            'Menyimpan batch ke database…' :
                            percent === 100 ? 'Import selesai.' : 'Import dihentikan.';
                        document.getElementById('chemicalImportProgressText').textContent = processed + ' / ' + total + ' baris (' + percent + '%)';
                    }

                    headerInput.addEventListener('change', function() {
                        guessMappings();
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
                            render();
                        });
                    });
                    document.getElementById('chemicalImportSearch').addEventListener('input', function() {
                        page = 0;
                        render();
                    });
                    document.getElementById('chemicalImportPageSize').addEventListener('change', function(event) {
                        pageSize = Number(event.target.value);
                        page = 0;
                        render();
                    });
                    tableHead.addEventListener('click', function(event) {
                        var button = event.target.closest('.chemical-import-sort');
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
                    document.getElementById('chemicalImportPrevious').addEventListener('click', function() {
                        page--;
                        render();
                    });
                    document.getElementById('chemicalImportNext').addEventListener('click', function() {
                        page++;
                        render();
                    });
                    tableHead.addEventListener('change', function(event) {
                        if (event.target.id !== 'chemicalImportCheckVisible') {
                            return;
                        }
                        tableBody.querySelectorAll('.chemical-import-row').forEach(function(checkbox) {
                            if (event.target.checked) {
                                selectedRows.add(Number(checkbox.value));
                            } else {
                                selectedRows.delete(Number(checkbox.value));
                            }
                        });
                        render();
                    });
                    tableBody.addEventListener('change', function(event) {
                        if (!event.target.classList.contains('chemical-import-row')) {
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
                        var editButton = event.target.closest('.chemical-import-edit');
                        if (!editButton) {
                            return;
                        }
                        var rowNumber = Number(editButton.dataset.editRow);
                        var field = editButton.dataset.editField;
                        var column = currentMapping()[field];
                        if (column < 0) {
                            showToast('warning', 'Pilih kolom untuk field ini sebelum mengubah nilainya.');
                            return;
                        }
                        var cell = editButton.closest('td');
                        var input = document.createElement('input');
                        input.type = 'text';
                        input.className = 'form-control form-control-sm';
                        input.maxLength = field === 'part_no' ? 50 : field === 'trade_name' || field === 'supplier' ? 150 : 1000;
                        input.value = fieldValue(rows[rowNumber - 1], rowNumber, field, currentMapping());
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
                    document.getElementById('chemicalImportSelectPage').addEventListener('click', function() {
                        tableBody.querySelectorAll('.chemical-import-row:not(:disabled)').forEach(function(checkbox) {
                            selectedRows.add(Number(checkbox.value));
                        });
                        render();
                    });
                    document.getElementById('chemicalImportClearPage').addEventListener('click', function() {
                        tableBody.querySelectorAll('.chemical-import-row').forEach(function(checkbox) {
                            selectedRows.delete(Number(checkbox.value));
                        });
                        render();
                    });
                    document.getElementById('chemicalImportRemoveDuplicates').addEventListener('click', function() {
                        duplicateRows.forEach(function(rowNumber) {
                            selectedRows.delete(rowNumber);
                        });
                        render();
                        showToast('success', 'Duplikat dikeluarkan dari pilihan. Data database tidak dihapus.');
                    });
                    document.getElementById('chemicalImportStart').addEventListener('click', function() {
                        var mapping = currentMapping();
                        var requiredMapping = fields.filter(function(field) {
                            return field !== 'supplier';
                        }).map(function(field) {
                            return mapping[field];
                        });
                        var columns = Object.keys(mapping).map(function(field) {
                            return mapping[field];
                        }).filter(function(column) {
                            return column >= 0;
                        });
                        if (requiredMapping.some(function(column) {
                                return column < 0;
                            }) || new Set(columns).size !== columns.length) {
                            showToast('error', 'Petakan setiap field ke kolom yang berbeda sebelum import.');
                            return;
                        }
                        var chosenRows = Array.from(selectedRows).filter(function(number) {
                            var row = rows[number - 1];
                            return row && !duplicateRows.has(number) && !validateRow(row, mapping, number);
                        });
                        if (!chosenRows.length) {
                            showToast('error', 'Tidak ada baris valid yang dipilih.');
                            return;
                        }
                        var headerRow = Number(headerInput.value);
                        var startRow = Number(startInput.value);
                        if (!Number.isInteger(headerRow) || headerRow < 0 || headerRow >= startRow ||
                            !Number.isInteger(startRow) || startRow < 1 || startRow > rows.length) {
                            showToast('error', 'Pastikan baris header berada sebelum baris awal data.');
                            return;
                        }
                        var formData = new FormData();
                        var csrf = uploadForm.querySelector('input[name^="<?= csrf_token() ?>"]');
                        if (csrf) {
                            formData.append(csrf.name, csrf.value);
                        }
                        formData.append('header_row', headerInput.value);
                        formData.append('start_row', startInput.value);
                        formData.append('selected_rows', JSON.stringify(chosenRows));
                        var chosenEdits = Object.create(null);
                        chosenRows.forEach(function(rowNumber) {
                            if (editedValues[rowNumber]) {
                                chosenEdits[rowNumber] = editedValues[rowNumber];
                            }
                        });
                        formData.append('edits', JSON.stringify(chosenEdits));
                        Object.keys(mapping).forEach(function(field) {
                            formData.append('mapping[' + field + ']', String(mapping[field]));
                        });
                        var button = document.getElementById('chemicalImportStart');
                        var discardButton = document.getElementById('chemicalImportDiscard');
                        var backButton = document.getElementById('chemicalImportBackToPreview');
                        setBusy(button, true, 'Menyiapkan import…');
                        discardButton.disabled = true;
                        backButton.disabled = true;
                        document.getElementById('chemicalImportProgressLabel').textContent = 'Memvalidasi pilihan di server…';
                        var progress = document.getElementById('chemicalImportProgress');
                        var progressBar = document.getElementById('chemicalImportProgressBar');
                        progress.classList.remove('d-none');
                        progress.setAttribute('aria-busy', 'true');
                        progressBar.style.width = '100%';
                        progressBar.classList.add('progress-bar-animated');
                        fetch('<?= site_url('warehouse/chemicals/import/start') ?>', {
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
                                    throw new Error(result.message || 'Persiapan import gagal.');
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
                                var csrf = uploadForm.querySelector('input[name^="<?= csrf_token() ?>"]');
                                if (csrf) {
                                    batchData.append(csrf.name, csrf.value);
                                }
                                fetch('<?= site_url('warehouse/chemicals/import/batch') ?>', {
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
                                            throw new Error(batch.message || 'Import batch gagal.');
                                        }
                                        return batch;
                                    });
                                }).then(function(batch) {
                                    processed = batch.processed;
                                    setImportProgress(processed, total, !batch.done);
                                    if (batch.done) {
                                        setBusy(button, false);
                                        window.location.assign(batch.redirect);
                                        return;
                                    }
                                    window.setTimeout(nextBatch, 50);
                                }).catch(function(error) {
                                    setBusy(button, false);
                                    discardButton.disabled = false;
                                    backButton.disabled = false;
                                    setImportProgress(processed, total, false);
                                    showToast('error', error.message);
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
                            document.getElementById('chemicalImportProgressLabel').textContent = 'Import belum dimulai.';
                            showToast('error', error.message);
                        });
                    });
                    document.getElementById('chemicalImportBackToPreview').addEventListener('click', function() {
                        var previewTab = document.getElementById('chemicalImportTab2');
                        wizard.querySelectorAll('[data-wizard-step]').forEach(function(tab) {
                            var step = tab.dataset.wizardStep;
                            tab.disabled = false;
                            tab.classList.remove('disabled');
                            tab.setAttribute('data-bs-toggle', 'pill');
                            tab.setAttribute('data-bs-target', '#chemicalImportPane' + step);
                        });
                        window.bootstrap.Tab.getOrCreateInstance(previewTab).show();
                    });
                    document.getElementById('chemicalImportDiscard').addEventListener('click', function() {
                        var formData = new FormData();
                        var csrf = uploadForm.querySelector('input[name^="<?= csrf_token() ?>"]');
                        if (csrf) {
                            formData.append(csrf.name, csrf.value);
                        }
                        fetch('<?= site_url('warehouse/chemicals/import/discard') ?>', {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        }).then(function() {
                            window.location.assign('<?= site_url('warehouse/chemicals') ?>');
                        });
                    });

                    updateMappingLabels();
                    guessMappings();
                    render();
                })();
        <?php endif; ?>
    })();
</script>
<?= $this->endSection() ?>