<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1"><?= t('nav_sys_setting') ?></h1>
        <p class="text-secondary mb-0 small"><?= t('setting_menu_title') ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-sm" onclick="window.location.reload()">
            <i class="ti ti-refresh fs-5"></i>
            <span><?= t('refresh') ?></span>
        </button>
        <?php if (can_access_action('update', 'system-settings')): ?>
            <button type="submit" form="formSystemSettings" id="btnSubmitTop" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm px-3">
                <i class="ti ti-device-floppy fs-5"></i>
                <span><?= t('btn_save') ?></span>
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($is_demo_lock)): ?>
    <div class="alert alert-warning border-warning-subtle d-flex align-items-center gap-2 small py-2 px-3 mb-4 rounded-3">
        <i class="ti ti-lock-star fs-5"></i>
        <span><strong>Portfolio Demo Edition:</strong> <?= t('demo_lock_settings_banner', 'Halaman pengaturan ditampilkan dalam mode baca (read-only). Penyimpanan & upload branding dikunci pada versi publik.') ?></span>
    </div>
<?php endif; ?>

<form id="formSystemSettings" onsubmit="submitSettings(event)">
    <?= csrf_field() ?>
    <fieldset <?= !can_access_action('update', 'system-settings') ? 'disabled' : '' ?>>

    <div class="row g-4">
        <!-- Card 1: Identitas & Notifikasi -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 0.925rem;">
                        <i class="ti ti-building-skyscraper text-primary fs-5"></i>
                        <span><?= t('identity_notif') ?></span>
                    </h6>
                </div>
                <div class="card-body p-4">
                    <!-- Nama Perusahaan -->
                    <div class="mb-4">
                        <label for="companyName" class="form-label small fw-semibold text-dark">
                            <?= t('conf_company_name') ?> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="ti ti-building"></i>
                            </span>
                            <input type="text" class="form-control border-start-0" id="companyName" name="company_name" value="<?= html_escape($settings_map['company_name'] ?? '') ?>" required>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.725rem;">
                            <?= t('note_name_input') ?>
                        </small>
                    </div>

                    <!-- Logo Perusahaan, Logo Aplikasi & Icon -->
                    <div class="row g-3 mb-4">
                        <div class="col-sm-4">
                            <label for="companyLogo" class="form-label small fw-semibold text-dark"><?= t('company_logo') ?></label>
                            <div class="p-2 border rounded-3 bg-light text-center mb-2">
                                <img id="previewCompanyLogo" src="<?= company_asset_url('company_logo', 'assets/images/default-logo.svg') ?>" alt="<?= t('company_logo') ?>" style="max-height: 44px; max-width: 100%; object-fit: contain;">
                            </div>
                            <input type="file" class="form-control form-control-sm" id="companyLogo" name="company_logo" accept=".png,.jpg,.jpeg,.webp,.svg" onchange="previewBrandImg(this, 'previewCompanyLogo')">
                            <small class="text-muted d-block mt-1" style="font-size: 0.7rem;"><?= t('login_loader') ?></small>
                        </div>
                        <div class="col-sm-4">
                            <label for="appLogo" class="form-label small fw-semibold text-dark"><?= t('app_logo') ?></label>
                            <div class="p-2 border rounded-3 bg-light text-center mb-2">
                                <img id="previewAppLogo" src="<?= company_asset_url('app_logo', 'assets/images/default-logo.svg') ?>" alt="<?= t('app_logo') ?>" style="max-height: 44px; max-width: 100%; object-fit: contain;">
                            </div>
                            <input type="file" class="form-control form-control-sm" id="appLogo" name="app_logo" accept=".png,.jpg,.jpeg,.webp,.svg" onchange="previewBrandImg(this, 'previewAppLogo')">
                            <small class="text-muted d-block mt-1" style="font-size: 0.7rem;"><?= t('for_sidebar') ?></small>
                        </div>
                        <div class="col-sm-4">
                            <label for="companyIcon" class="form-label small fw-semibold text-dark"><?= t('icon') ?></label>
                            <div class="p-2 border rounded-3 bg-light text-center mb-2">
                                <img id="previewCompanyIcon" src="<?= company_asset_url('company_icon', 'assets/images/default-icon.svg') ?>" alt="Icon" style="max-height: 44px; max-width: 44px; object-fit: contain;">
                            </div>
                            <input type="file" class="form-control form-control-sm" id="companyIcon" name="company_icon" accept=".png,.jpg,.jpeg,.webp,.ico,.svg" onchange="previewBrandImg(this, 'previewCompanyIcon')">
                            <small class="text-muted d-block mt-1" style="font-size: 0.7rem;"><?= t('for_tab_browser') ?></small>
                        </div>
                    </div>

                    <!-- Notifikasi Email -->
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="fw-semibold text-dark mb-1 small"><?= t('email_notif_setting') ?></h6>
                                <p class="text-secondary mb-0" style="font-size: 0.725rem;">
                                    <?= t('email_notif_note') ?>
                                </p>
                            </div>
                            <div class="form-check form-switch fs-4 m-0 ms-3">
                                <?php $emailEnabled = (strtolower($settings_map['enable_email_notification'] ?? 'false') === 'true' || ($settings_map['enable_email_notification'] ?? 0) == 1); ?>
                                <input class="form-check-input" type="checkbox" id="enableEmail" name="enable_email_notification" value="1" <?= $emailEnabled ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Kebijakan Reservasi Rapat -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 0.925rem;">
                        <i class="ti ti-calendar-time text-primary fs-5"></i>
                        <span><?= t('policies_setting') ?></span>
                    </h6>
                </div>
                <div class="card-body p-4">
                    <!-- Batas Minimum Menit -->
                    <div class="mb-4">
                        <label for="minAdvanceMinutes" class="form-label small fw-semibold text-dark">
                            <?= t('minute_booking') ?> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="ti ti-clock-pause"></i>
                            </span>
                            <input type="number" class="form-control border-start-0 font-monospace" id="minAdvanceMinutes" name="booking_min_advance_minutes"
                                value="<?= (int) ($settings_map['booking_min_advance_minutes'] ?? 15) ?>"
                                min="0" max="1440" required>
                            <span class="input-group-text bg-light text-muted small"><?= t('minute') ?></span>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.725rem;">
                            <?= t('minute_booking_note') ?>
                        </small>
                    </div>

                    <!-- Batas Maksimum Hari -->
                    <div class="mb-4">
                        <label for="maxAdvanceDays" class="form-label small fw-semibold text-dark">
                            <?= t('days_booking') ?> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="ti ti-calendar-event"></i>
                            </span>
                            <input type="number" class="form-control border-start-0 font-monospace" id="maxAdvanceDays" name="booking_max_advance_days"
                                value="<?= (int) ($settings_map['booking_max_advance_days'] ?? 30) ?>"
                                min="1" max="365" required>
                            <span class="input-group-text bg-light text-muted small"><?= t('days_ahead') ?></span>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.725rem;">
                            <?= t('days_booking_note') ?>
                        </small>
                    </div>

                    <!-- Batas Maksimum Hari Rapat Rutin -->
                    <div class="mb-4">
                        <label for="maxRecurringDays" class="form-label small fw-semibold text-dark">
                            <?= t('days_recurring_booking', 'Batas Maksimum Rapat Rutin') ?> <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="ti ti-repeat"></i>
                            </span>
                            <input type="number" class="form-control border-start-0 font-monospace" id="maxRecurringDays" name="booking_max_recurring_days"
                                value="<?= (int) ($settings_map['booking_max_recurring_days'] ?? 90) ?>"
                                min="1" max="365" required>
                            <span class="input-group-text bg-light text-muted small"><?= t('days_ahead') ?></span>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.725rem;">
                            <?= t('days_recurring_booking_note', 'Jarak hari terjauh ke depan untuk rangkaian jadwal rapat rutin/berulang (maks. 24 sesi).') ?>
                        </small>
                    </div>

                    <!-- Batas Check-in Ruangan -->
                    <div class="mb-3">
                        <label for="checkInMinutes" class="form-label small fw-semibold text-dark">
                            <?= t('setting_checkin_label', 'Batas Check-in Ruangan') ?>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="ti ti-door-enter"></i>
                            </span>
                            <input type="number" class="form-control border-start-0 font-monospace" id="checkInMinutes" name="booking_checkin_minutes"
                                value="<?= (int) ($settings_map['booking_checkin_minutes'] ?? 0) ?>"
                                min="0" max="120" required>
                            <span class="input-group-text bg-light text-muted small"><?= t('minute') ?></span>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.725rem;">
                            <?= t('setting_checkin_note', 'Isi 0 untuk menonaktifkan. Jika > 0, rapat tanpa check-in dibatalkan setelah sekian menit dan ruangannya bebas lagi.') ?>
                        </small>
                    </div>

                    <!-- Auto-Close Rapat Lewat Tenggat -->
                    <div class="mb-2">
                        <label for="autoCloseHours" class="form-label small fw-semibold text-dark">
                            <?= t('setting_auto_close_label', 'Tutup Otomatis Rapat Lewat Tenggat') ?>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="ti ti-clock-check"></i>
                            </span>
                            <input type="number" class="form-control border-start-0 font-monospace" id="autoCloseHours" name="booking_auto_close_hours"
                                value="<?= (int) ($settings_map['booking_auto_close_hours'] ?? 0) ?>"
                                min="0" max="720" required>
                            <span class="input-group-text bg-light text-muted small"><?= t('setting_hours_unit', 'Jam') ?></span>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 0.725rem;">
                            <?= t('setting_auto_close_note', 'Isi 0 untuk menonaktifkan. Jika > 0 (mis. 24 atau 48 jam), rapat yang belum ditutup akan otomatis ditandai selesai.') ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <?php if (is_superadmin_role()): ?>
            <!-- Card 3: Ringkasan Seluruh Parameter Sistem (Khusus Superadmin) -->
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 0.925rem;">
                            <i class="ti ti-database-cog text-primary fs-5"></i>
                            <span><?= t('setting_params_title', 'Daftar Parameter Konfigurasi Sistem') ?></span>
                        </h6>
                        <span class="badge bg-light text-secondary border px-2.5 py-1.5 small font-monospace">
                            <?= count($settings ?? []) ?> <?= t('setting_params_registered', 'Parameter Terdaftar') ?>
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">No</th>
                                    <th style="width: 250px;"><?= t('setting_col_key', 'Kunci Parameter (Setting Key)') ?></th>
                                    <th style="width: 220px;"><?= t('setting_col_value', 'Nilai Konfigurasi') ?></th>
                                    <th><?= t('setting_col_desc', 'Keterangan / Fungsi') ?></th>
                                    <th style="width: 180px;"><?= t('setting_col_updated', 'Terakhir Diperbarui') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($settings)): ?>
                                    <?php $no = 1;
                                    foreach ($settings as $s): ?>
                                        <tr>
                                            <td class="text-center text-muted fw-semibold"><?= $no++ ?></td>
                                            <td>
                                                <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                                    <?= html_escape($s['setting_key']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($s['setting_key'] === 'enable_email_notification'): ?>
                                                    <?php $isTrue = (strtolower($s['setting_value']) === 'true' || $s['setting_value'] == 1); ?>
                                                    <span class="badge <?= $isTrue ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?>">
                                                        <i class="ti <?= $isTrue ? 'ti-check' : 'ti-x' ?> me-1"></i>
                                                        <?= $isTrue ? t('status_active', 'Aktif') . ' (true)' : t('status_inactive', 'Nonaktif') . ' (false)' ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="fw-semibold text-dark font-monospace">
                                                        <?= html_escape($s['setting_value']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-secondary small">
                                                <?= html_escape($s['description'] ?? '-') ?>
                                            </td>
                                            <td class="text-muted small">
                                                <i class="ti ti-clock me-1"></i>
                                                <?= !empty($s['updated_at']) ? date('d M Y H:i', strtotime($s['updated_at'])) : '-' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            <?= t('setting_params_empty', 'Belum ada parameter konfigurasi yang terdaftar di database.') ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    </fieldset>
</form>

<script>
    function previewBrandImg(input, previewId) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = e => {
                const img = document.getElementById(previewId);
                if (img) img.src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function submitSettings(e) {
        e.preventDefault();
        const form = document.getElementById('formSystemSettings');
        const btn = document.getElementById('btnSubmitTop');
        const originalText = btn ? btn.innerHTML : '';

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span><?= t('saving') ?>';
        }

        const formData = new FormData(form);

        fetch('<?= site_url('system-settings/save') ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json();
            })
            .then(data => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }

                if (data.success) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: data.message,
                            showConfirmButton: false,
                            timer: 2000
                        });
                    } else {
                        alert(data.message);
                    }

                    setTimeout(() => {
                        window.location.reload();
                    }, 800);
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: '<?= t('failed_save') ?>',
                            text: data.message,
                            confirmButtonColor: '#E66239'
                        });
                    } else {
                        alert(data.message);
                    }
                }
            })
            .catch(err => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('network_error') ?>',
                        text: '<?= t('alert_fail_save_setting') ?>',
                        confirmButtonColor: '#E66239'
                    });
                } else {
                    alert('<?= t('network_error') ?>');
                }
            });
    }
</script>
<?= $this->endSection() ?>