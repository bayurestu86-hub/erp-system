<?php
$erp = config('Erp');
?>
<div class="modal fade" id="erpConfigurationModal" tabindex="-1" aria-labelledby="erpConfigurationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form action="<?= site_url('configuration/save') ?>" method="POST" enctype="multipart/form-data" data-full>
                <?= csrf_field() ?>

                <div class="modal-header">
                    <h5 class="modal-title" id="erpConfigurationModalLabel">
                        <span class="fas fa-sliders-h me-2 text-primary"></span>Konfigurasi Sistem
                    </h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <script>
                    (function () {
                        var modal = document.getElementById('erpConfigurationModal');
                        if (!modal) { return; }

                        var dropzone = modal.querySelector('#configLogoDropzone');
                        var input = modal.querySelector('#configLogo');
                        var preview = modal.querySelector('#configLogoPreview');
                        var objectUrl = null;

                        function showFile(file) {
                            if (!file || !file.type.match(/^image\/(png|jpeg|webp)$/)) {
                                if (window.ERPToast) {
                                    window.ERPToast.error('Logo harus berformat PNG, JPG, atau WEBP.');
                                }
                                input.value = '';
                                return;
                            }

                            if (file.size > 2 * 1024 * 1024) {
                                if (window.ERPToast) {
                                    window.ERPToast.error('Ukuran logo maksimal 2 MB.');
                                }
                                input.value = '';
                                return;
                            }

                            if (objectUrl) { URL.revokeObjectURL(objectUrl); }
                            objectUrl = URL.createObjectURL(file);
                            preview.src = objectUrl;
                        }

                        if (dropzone && input && preview) {
                            input.addEventListener('change', function () {
                                showFile(input.files && input.files[0]);
                            });

                            ['dragenter', 'dragover'].forEach(function (eventName) {
                                dropzone.addEventListener(eventName, function (event) {
                                    event.preventDefault();
                                    dropzone.classList.add('border-primary');
                                });
                            });

                            ['dragleave', 'drop'].forEach(function (eventName) {
                                dropzone.addEventListener(eventName, function (event) {
                                    event.preventDefault();
                                    dropzone.classList.remove('border-primary');
                                });
                            });

                            dropzone.addEventListener('drop', function (event) {
                                var files = event.dataTransfer && event.dataTransfer.files;
                                if (!files || !files.length) { return; }

                                if (typeof DataTransfer !== 'undefined') {
                                    var transfer = new DataTransfer();
                                    transfer.items.add(files[0]);
                                    input.files = transfer.files;
                                }
                                showFile(files[0]);
                            });
                        }
                    })();
                </script>
                <script>
                    (function () {
                        var select = document.getElementById('configTheme');
                        var form = select ? select.closest('form') : null;
                        if (select) {
                            var saved = 'light';
                            try { saved = localStorage.getItem('theme') || 'light'; } catch (e) {}
                            if (['light', 'dark', 'auto'].indexOf(saved) !== -1) {
                                select.value = saved;
                            }
                        }
                        if (form && select) {
                            form.addEventListener('submit', function () {
                                try {
                                    localStorage.setItem('theme', select.value);
                                    document.documentElement.setAttribute('data-bs-theme', select.value);
                                } catch (e) {}
                            });
                        }
                    })();
                </script>

                <div class="modal-body">
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="config-general-tab" data-bs-toggle="tab" data-bs-target="#config-general" type="button" role="tab" aria-controls="config-general" aria-selected="true">
                                <span class="fas fa-info-circle me-1"></span>Umum
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="config-security-tab" data-bs-toggle="tab" data-bs-target="#config-security" type="button" role="tab" aria-controls="config-security" aria-selected="false">
                                <span class="fas fa-shield-alt me-1"></span>Keamanan
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="config-display-tab" data-bs-toggle="tab" data-bs-target="#config-display" type="button" role="tab" aria-controls="config-display" aria-selected="false">
                                <span class="fas fa-palette me-1"></span>Tampilan
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="config-general" role="tabpanel" aria-labelledby="config-general-tab">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="configAppName">Nama aplikasi</label>
                                    <input class="form-control" id="configAppName" name="app_name" type="text" maxlength="100" value="<?= esc($erp->appName) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Logo aplikasi</label>
                                    <div id="configLogoDropzone" class="border rounded-3 p-3 text-center bg-body-tertiary position-relative" style="min-height: 132px; cursor:pointer;">
                                        <input class="position-absolute w-100 h-100 start-0 top-0 opacity-0" id="configLogo" name="logo" type="file" accept="image/png,image/jpeg,image/webp">
                                        <img id="configLogoPreview" class="d-block mx-auto mb-2 rounded" src="<?= base_url($erp->logo) ?>" alt="Logo aplikasi" style="width:72px;height:72px;object-fit:contain;">
                                        <div class="small text-600">Seret & jatuhkan logo di sini</div>
                                        <button class="btn btn-sm btn-falcon-default mt-2" type="button" tabindex="-1">Pilih Logo</button>
                                    </div>
                                    <div class="form-text">PNG, JPG, atau WEBP. Maksimal 2 MB.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="configTagline">Tagline</label>
                                    <textarea class="form-control" id="configTagline" name="app_tagline" rows="2" maxlength="255" required><?= esc($erp->appTagline) ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="config-security" role="tabpanel" aria-labelledby="config-security-tab">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="configLockTimeout">Lock timeout</label>
                                    <div class="input-group">
                                        <input class="form-control" id="configLockTimeout" name="lock_timeout" type="number" min="0" max="86400" value="<?= (int) $erp->lockTimeout ?>" required>
                                        <span class="input-group-text">detik</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="configLockWarning">Peringatan lock</label>
                                    <div class="input-group">
                                        <input class="form-control" id="configLockWarning" name="lock_warning" type="number" min="5" max="3600" value="<?= (int) $erp->lockWarning ?>" required>
                                        <span class="input-group-text">detik</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="configUnlockAttempts">Percobaan unlock</label>
                                    <input class="form-control" id="configUnlockAttempts" name="unlock_max_attempts" type="number" min="1" max="20" value="<?= (int) $erp->unlockMaxAttempts ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="configLockGrace">Toleransi idle server</label>
                                    <div class="input-group">
                                        <input class="form-control" id="configLockGrace" name="lock_grace" type="number" min="0" max="86400" value="<?= (int) $erp->lockGrace ?>" required>
                                        <span class="input-group-text">detik</span>
                                    </div>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" id="configRegistration" name="allow_registration" type="checkbox" value="1" <?= $erp->allowRegistration ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="configRegistration">Izinkan pendaftaran mandiri</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="config-display" role="tabpanel" aria-labelledby="config-display-tab">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="configTheme">Tema default</label>
                                    <select class="form-select" id="configTheme" name="theme">
                                        <option value="light">Terang</option>
                                        <option value="dark">Gelap</option>
                                        <option value="auto">Otomatis</option>
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" id="configPartialNavigation" name="partial_navigation" type="checkbox" value="1" <?= $erp->partialNavigation ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="configPartialNavigation">Navigasi parsial</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button class="btn btn-falcon-default" type="button" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary" type="submit">
                        <span class="fas fa-save me-1"></span>Simpan Konfigurasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
