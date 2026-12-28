<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1"><?= t('profile_title') ?></h1>
        <p class="text-secondary mb-0 small"><?= t('profile_subtitle') ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-light text-secondary border px-3 py-2 small d-inline-flex align-items-center gap-1">
            <i class="ti ti-clock"></i>
            <span><?= t('profile_registered') ?> <?= !empty($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : '-' ?></span>
        </span>
    </div>
</div>

<div class="row g-4">
    <!-- KOLOM KIRI: IDENTITY CARD & STATS -->
    <div class="col-lg-4 col-xl-4">
        <!-- Card 1: Avatar & Main Profile -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 text-center">
                <!-- Avatar with camera overlay -->
                <div class="position-relative d-inline-block mb-3">
                    <div id="avatarContainer" class="rounded-circle overflow-hidden shadow-sm d-flex align-items-center justify-content-center border" style="width: 110px; height: 110px; background-color: #f1f5f9;">
                        <?php if (!empty($user['avatar']) && file_exists(FCPATH . 'uploads/avatars/' . $user['avatar'])): ?>
                            <img id="profileAvatarImg" src="<?= base_url('uploads/avatars/' . $user['avatar']) ?>" alt="Avatar" class="w-100 h-100 object-fit-cover">
                        <?php else: ?>
                            <div id="avatarInitial" class="w-100 h-100 d-flex align-items-center justify-content-center text-white fw-bold fs-2" style="background: linear-gradient(135deg, #E66239, #f97316);">
                                <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?>
                            </div>
                            <img id="profileAvatarImg" src="" alt="Avatar" class="w-100 h-100 object-fit-cover d-none">
                        <?php endif; ?>
                    </div>

                    <!-- Hidden File Input (accept all images for camera & gallery on mobile Android/iOS) -->
                    <input type="file" id="avatarFileInput" accept="image/*" class="d-none" onchange="handleAvatarSelected(this)">

                    <!-- Camera Trigger Button: using <label> for native touch event on Android/iOS -->
                    <label for="avatarFileInput" class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 p-0 d-flex align-items-center justify-content-center shadow cursor-pointer m-0" style="width: 34px; height: 34px; cursor: pointer; z-index: 5;" title="<?= t('profile_upload_photo') ?>">
                        <i class="ti ti-camera fs-6"></i>
                    </label>
                </div>

                <h2 class="fs-5 fw-bold text-dark mb-1"><?= html_escape($user['full_name']) ?></h2>
                <div class="text-secondary small mb-2">@<?= html_escape($user['username']) ?></div>

                <div class="mb-3">
                    <?php
                    $cur_role = $user['role'] ?? 2;
                    if ($cur_role === 1): ?>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1" style="font-size: 0.72rem;"><?= t('role_superadmin') ?></span>
                    <?php elseif ($cur_role === 3): ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1" style="font-size: 0.72rem;"><?= t('role_admin_ga') ?></span>
                    <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1" style="font-size: 0.72rem;"><?= t('role_employee') ?></span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($user['avatar'])): ?>
                    <button type="button" id="btnRemoveAvatar" class="btn btn-link text-danger btn-sm text-decoration-none p-0 mb-3" style="font-size: 0.75rem;" onclick="removeAvatar()">
                        <i class="ti ti-trash me-1"></i><?= t('profile_remove_photo') ?>
                    </button>
                <?php endif; ?>

                <?php if (!empty($user['bio'])): ?>
                    <p class="text-muted small mb-0 px-2 fst-italic">"<?= html_escape($user['bio']) ?>"</p>
                <?php endif; ?>
            </div>

            <!-- Meta details list -->
            <div class="border-top px-4 py-3 bg-light-subtle" style="font-size: 0.825rem;">
                <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-secondary d-flex align-items-center gap-2"><i class="ti ti-id text-muted"></i> <?= t('profile_nik') ?></span>
                    <span class="fw-semibold font-monospace text-dark"><?= html_escape($user['employee_id'] ?: '-') ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-secondary d-flex align-items-center gap-2"><i class="ti ti-building text-muted"></i> <?= t('profile_department') ?></span>
                    <span class="fw-semibold text-dark text-truncate" style="max-width: 170px;"><?= html_escape($user['department_name'] ?: ($user['department'] ?: '-')) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-secondary d-flex align-items-center gap-2"><i class="ti ti-id-badge-2 text-muted"></i> <?= t('profile_position') ?></span>
                    <span class="fw-semibold text-dark text-truncate" style="max-width: 170px;"><?= html_escape($user['position_name'] ?: '-') ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-secondary d-flex align-items-center gap-2"><i class="ti ti-map-pin text-muted"></i> <?= t('profile_branch') ?></span>
                    <span class="fw-semibold text-dark"><?= html_escape($user['branch_name'] ?: '-') ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-secondary d-flex align-items-center gap-2"><i class="ti ti-brand-whatsapp text-muted"></i> <?= t('profile_phone') ?></span>
                    <span class="fw-semibold text-dark font-monospace"><?= html_escape($user['phone'] ?: '-') ?></span>
                </div>
            </div>
        </div>

        <!-- Card 2: Activity Stats -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 0.875rem;">
                    <i class="ti ti-chart-bar text-primary"></i>
                    <span><?= t('profile_stat_title') ?></span>
                </h6>
            </div>
            <div class="card-body p-3">
                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-2.5 rounded-3 bg-light border">
                            <div class="fs-5 fw-bold text-primary mb-0"><?= (int) ($stats['meetings_attended'] ?? 0) ?></div>
                            <small class="text-secondary" style="font-size: 0.68rem;"><?= t('profile_stat_attended') ?></small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2.5 rounded-3 bg-light border">
                            <div class="fs-5 fw-bold text-dark mb-0"><?= (int) ($stats['meetings_created'] ?? 0) ?></div>
                            <small class="text-secondary" style="font-size: 0.68rem;"><?= t('profile_stat_created') ?></small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2.5 rounded-3 bg-light border">
                            <div class="fs-5 fw-bold text-success mb-0"><?= (int) ($stats['completed_tasks'] ?? 0) ?></div>
                            <small class="text-secondary" style="font-size: 0.68rem;"><?= t('profile_stat_completed') ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KOLOM KANAN: TABS (BIODATA, GANTI PASSWORD, AKTIVITAS) -->
    <div class="col-lg-8 col-xl-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom p-0">
                <ul class="nav nav-tabs card-header-tabs m-0 border-0 px-3 pt-2" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-medium py-3 px-3 d-flex align-items-center gap-2" id="info-tab" data-bs-toggle="tab" data-bs-target="#tabInfo" type="button" role="tab" aria-selected="true" style="font-size: 0.875rem;">
                            <i class="ti ti-user-edit fs-5"></i>
                            <span><?= t('profile_tab_info') ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-medium py-3 px-3 d-flex align-items-center gap-2" id="security-tab" data-bs-toggle="tab" data-bs-target="#tabSecurity" type="button" role="tab" aria-selected="false" style="font-size: 0.875rem;">
                            <i class="ti ti-lock-password fs-5"></i>
                            <span><?= t('profile_tab_security') ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-medium py-3 px-3 d-flex align-items-center gap-2" id="activity-tab" data-bs-toggle="tab" data-bs-target="#tabActivity" type="button" role="tab" aria-selected="false" style="font-size: 0.875rem;">
                            <i class="ti ti-calendar-event fs-5"></i>
                            <span><?= t('profile_tab_activity') ?></span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body p-4">
                <div class="tab-content" id="profileTabsContent">

                    <!-- TAB 1: INFORMASI PRIBADI -->
                    <div class="tab-pane fade show active" id="tabInfo" role="tabpanel" aria-labelledby="info-tab">
                        <form id="formProfileInfo" onsubmit="submitProfileInfo(event)">
                            <?= csrf_field() ?>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_fullname') ?></label>
                                    <?php if ((is_superadmin_role() || can_access_action('update', 'master/user')) && can_access_action('update', 'profile')): ?>
                                        <input type="text" class="form-control" name="full_name" value="<?= html_escape($user['full_name']) ?>" required>
                                    <?php else: ?>
                                        <input type="text" class="form-control bg-light" value="<?= html_escape($user['full_name']) ?>" readonly>
                                        <small class="text-muted" style="font-size: 0.7rem;"><?= t('profile_helper_name') ?></small>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_email') ?></label>
                                    <input type="email" class="form-control bg-light" value="<?= html_escape($user['email']) ?>" readonly>
                                    <small class="text-muted" style="font-size: 0.7rem;"><?= t('profile_helper_email') ?></small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_nik') ?></label>
                                    <input type="text" class="form-control bg-light font-monospace" value="<?= html_escape($user['employee_id'] ?: '-') ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_phone') ?> <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0 text-success"><i class="ti ti-brand-whatsapp"></i></span>
                                        <input type="text" class="form-control border-start-0" id="profilePhone" name="phone" value="<?= html_escape($user['phone'] ?? '') ?>" placeholder="<?= esc(t('profile_phone_placeholder', 'Contoh: 081234567890')) ?>" required>
                                    </div>
                                    <small class="text-muted" style="font-size: 0.7rem;"><?= t('profile_phone_help') ?></small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_department') ?></label>
                                    <input type="text" class="form-control bg-light" value="<?= html_escape($user['department_name'] ?: ($user['department'] ?: '-')) ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_position') ?></label>
                                    <input type="text" class="form-control bg-light" value="<?= html_escape($user['position_name'] ?: '-') ?>" readonly>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_branch') ?></label>
                                    <input type="text" class="form-control bg-light" value="<?= html_escape($user['branch_name'] ? ($user['branch_name'] . ' (' . ($user['branch_city'] ?? '') . ')') : '-') ?>" readonly>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_bio') ?></label>
                                    <textarea class="form-control" name="bio" rows="2" placeholder=""><?= html_escape($user['bio'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" id="btnSaveInfo" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4">
                                    <i class="ti ti-device-floppy fs-5"></i>
                                    <span><?= t('btn_save_changes') ?></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- TAB 2: KEAMANAN & GANTI PASSWORD -->
                    <div class="tab-pane fade" id="tabSecurity" role="tabpanel" aria-labelledby="security-tab">
                        <form id="formChangePassword" onsubmit="submitChangePassword(event)">
                            <?= csrf_field() ?>

                            <div class="alert alert-light border small text-secondary mb-4 d-flex align-items-start gap-2">
                                <i class="ti ti-info-circle fs-5 text-primary mt-0.5"></i>
                                <div>
                                    <?= t('profile_password_note') ?>
                                </div>
                            </div>

                            <div class="row g-3 mb-4" style="max-width: 600px;">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_pass_current') ?> <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="currentPassword" name="current_password" required placeholder="<?= t('profile_old_password_note') ?>">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassVisibility('currentPassword', this)">
                                            <i class="ti ti-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_pass_new') ?> <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="newPassword" name="new_password" required minlength="6" placeholder="<?= t('profile_password_cnt') ?>">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassVisibility('newPassword', this)">
                                            <i class="ti ti-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-dark"><?= t('profile_pass_confirm') ?> <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required minlength="6" placeholder="<?= t('profile_password_retype') ?>">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassVisibility('confirmPassword', this)">
                                            <i class="ti ti-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-start">
                                <button type="submit" id="btnChangePassword" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4">
                                    <i class="ti ti-shield-check fs-5"></i>
                                    <span><?= t('profile_pass_btn') ?></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- TAB 3: RAPAT & TASK SAYA -->
                    <div class="tab-pane fade" id="tabActivity" role="tabpanel" aria-labelledby="activity-tab">
                        <div class="row g-4">
                            <!-- Rapat Mendatang -->
                            <div class="col-md-6">
                                <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2" style="font-size: 0.875rem;">
                                    <i class="ti ti-calendar text-primary"></i>
                                    <span><?= t('meetings_profile_upcoming') ?></span>
                                </h6>
                                <?php if (!empty($stats['upcoming_meetings'])): ?>
                                    <div class="list-group list-group-flush border rounded-3 overflow-hidden">
                                        <?php foreach ($stats['upcoming_meetings'] as $m): ?>
                                            <div class="list-group-item p-3">
                                                <div class="d-flex justify-content-between align-items-start mb-1">
                                                    <span class="fw-semibold text-dark small text-truncate" style="max-width: 200px;"><?= html_escape($m['title']) ?></span>
                                                    <span class="badge" style="background-color: <?= html_escape($m['room_color'] ?? '#E66239') ?>; font-size: 0.65rem;">
                                                        <?= html_escape($m['room_name']) ?>
                                                    </span>
                                                </div>
                                                <div class="text-secondary small d-flex align-items-center gap-2" style="font-size: 0.72rem;">
                                                    <i class="ti ti-clock"></i>
                                                    <span><?= date('d M Y', strtotime($m['meeting_date'])) ?> &bull; <?= substr($m['start_time'], 0, 5) ?> - <?= substr($m['end_time'], 0, 5) ?> WIB</span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4 bg-light rounded-3 border">
                                        <i class="ti ti-calendar-off text-muted fs-3 mb-1 d-block"></i>
                                        <span class="text-secondary small"><?= t('meetings_profile_no_upcoming') ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Task / Action Items -->
                            <div class="col-md-6">
                                <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2" style="font-size: 0.875rem;">
                                    <i class="ti ti-list-check text-success"></i>
                                    <span><?= t('meetings_profile_my_task') ?></span>
                                </h6>
                                <?php if (!empty($stats['recent_tasks'])): ?>
                                    <div class="list-group list-group-flush border rounded-3 overflow-hidden">
                                        <?php foreach ($stats['recent_tasks'] as $t): ?>
                                            <div class="list-group-item p-3">
                                                <div class="d-flex justify-content-between align-items-start mb-1">
                                                    <span class="fw-semibold text-dark small text-truncate" style="max-width: 190px;"><?= html_escape($t['title']) ?></span>
                                                    <?php if ($t['status'] === 'completed'): ?>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.65rem;"><?= t('status_completed') ?></span>
                                                    <?php elseif ($t['status'] === 'in_progress'): ?>
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.65rem;"><?= t('status_in_progress') ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 0.65rem;"><?= t('status_pending') ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted small" style="font-size: 0.7rem;">
                                                    <?= t('meeting') ?>: <?= html_escape($t['meeting_title']) ?>
                                                    <?php if (!empty($t['due_date'])): ?>
                                                        &bull; <?= t('deadline') ?>: <?= date('d M Y', strtotime($t['due_date'])) ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4 bg-light rounded-3 border">
                                        <i class="ti ti-checkbox text-muted fs-3 mb-1 d-block"></i>
                                        <span class="text-secondary small"><?= t('task_done') ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Helper Notifikasi Toast / Alert
    function notifySuccess(msg) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: msg,
                showConfirmButton: false,
                timer: 3000
            });
        } else {
            alert(msg);
        }
    }

    function notifyError(msg) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: <?= jt('attention_title', 'Perhatian') ?>,
                text: msg,
                confirmButtonColor: '#E66239'
            });
        } else {
            alert(msg);
        }
    }

    // Kompresi Gambar Otomatis untuk Mengatasi Foto HP Android / iPhone yang berukuran besar (5-15MB)
    function compressImage(file, maxDimension = 1200, quality = 0.85) {
        return new Promise((resolve) => {
            if (!file.type || !file.type.startsWith('image/') || file.type === 'image/svg+xml') {
                return resolve(file);
            }

            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = function(event) {
                const img = new Image();
                img.src = event.target.result;
                img.onload = function() {
                    let width = img.width;
                    let height = img.height;

                    if (width > maxDimension || height > maxDimension) {
                        if (width > height) {
                            height = Math.round((height * maxDimension) / width);
                            width = maxDimension;
                        } else {
                            width = Math.round((width * maxDimension) / height);
                            height = maxDimension;
                        }
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);

                    canvas.toBlob((blob) => {
                        if (blob) {
                            const newName = file.name ? file.name.replace(/\.[^.]+$/, '.jpg') : 'avatar.jpg';
                            const compressedFile = new File([blob], newName, {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
                            resolve(compressedFile);
                        } else {
                            resolve(file);
                        }
                    }, 'image/jpeg', quality);
                };
                img.onerror = function() {
                    resolve(file);
                };
            };
            reader.onerror = function() {
                resolve(file);
            };
        });
    }

    // 1. Submit Update Biodata & Kontak
    function submitProfileInfo(e) {
        e.preventDefault();
        const form = document.getElementById('formProfileInfo');
        const btn = document.getElementById('btnSaveInfo');
        const originalText = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>${<?= jt('saving', 'Menyimpan...') ?>}`;

        const formData = new FormData(form);

        fetch('<?= site_url('profile/update-info') ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalText;

                if (data.success) {
                    notifySuccess(data.message);
                } else {
                    notifyError(data.message);
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                notifyError(<?= jt('failed_connection', 'Terjadi kesalahan jaringan saat memperbarui profil.') ?>);
            });
    }

    // 2. Upload Avatar (Didukung untuk Android, iPhone, dan Desktop)
    async function handleAvatarSelected(input) {
        if (!input.files || !input.files[0]) return;
        const originalFile = input.files[0];

        // Validasi tipe file
        if (originalFile.type && !originalFile.type.startsWith('image/')) {
            notifyError(<?= jt('profile_invalid_image', 'File yang dipilih bukan merupakan format gambar yang valid.') ?>);
            input.value = '';
            return;
        }

        Swal.fire({
            title: <?= jt('profile_processing_photo', 'Memproses Foto...') ?>,
            text: <?= jt('profile_processing_photo_desc', 'Menyiapkan dan mengoptimalkan ukuran foto...') ?>,
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        let fileToUpload = originalFile;
        try {
            // Otomatis kompresi foto kamera HP beresolusi tinggi ke ukuran efisien
            fileToUpload = await compressImage(originalFile, 1200, 0.85);
        } catch (err) {
            console.warn('Gagal kompresi, menggunakan file asli:', err);
        }

        Swal.update({
            title: <?= jt('profile_uploading_photo', 'Mengunggah Foto Profil...') ?>,
            text: <?= jt('tasks_modal_loading', 'Mohon tunggu sebentar...') ?>
        });

        const formData = new FormData();
        formData.append('avatar_file', fileToUpload);
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

        fetch('<?= site_url('profile/upload-avatar') ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => {
                if (!res.ok) {
                    throw new Error('HTTP status ' + res.status);
                }
                return res.json();
            })
            .then(data => {
                input.value = '';
                Swal.close();
                if (data.success) {
                    notifySuccess(data.message);

                    // Update preview foto di halaman profil dengan cache-buster
                    const cacheBusterUrl = data.avatar_url + '?t=' + Date.now();
                    const img = document.getElementById('profileAvatarImg');
                    const initial = document.getElementById('avatarInitial');
                    if (img) {
                        img.src = cacheBusterUrl;
                        img.classList.remove('d-none');
                    }
                    if (initial) initial.classList.add('d-none');

                    // Update juga avatar di topbar navbar langsung
                    const topbarAvatars = document.querySelectorAll('.avatar.avatar-sm, #topbar .avatar');
                    topbarAvatars.forEach(el => {
                        el.innerHTML = `<img src="${cacheBusterUrl}" alt="Avatar" class="w-100 h-100 object-fit-cover rounded-circle">`;
                    });

                    // Munculkan tombol Hapus Foto jika belum ada
                    let removeBtn = document.getElementById('btnRemoveAvatar');
                    if (!removeBtn) {
                        const btnHtml = `<button type="button" id="btnRemoveAvatar" class="btn btn-link text-danger btn-sm text-decoration-none p-0 mb-3" style="font-size: 0.75rem;" onclick="removeAvatar()"><i class="ti ti-trash me-1"></i>${<?= jt('profile_remove_photo', 'Hapus Foto') ?>}</button>`;
                        const roleBadge = document.querySelector('.card-body .mb-3');
                        if (roleBadge) roleBadge.insertAdjacentHTML('afterend', btnHtml);
                    }
                } else {
                    notifyError(data.message);
                }
            })
            .catch(err => {
                input.value = '';
                Swal.close();
                notifyError(<?= jt('profile_upload_failed', 'Gagal mengunggah foto profil. Silakan coba kembali.') ?>);
            });
    }

    // 3. Hapus Avatar
    function removeAvatar() {
        Swal.fire({
            title: <?= jt('profile_remove_photo_title', 'Hapus Foto Profil?') ?>,
            text: <?= jt('profile_remove_photo_desc', 'Foto profil Anda akan dihapus dan kembali menggunakan avatar inisial.') ?>,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#FB2C36',
            cancelButtonColor: '#525252',
            confirmButtonText: <?= jt('btn_yes_delete', 'Ya, Hapus') ?>,
            cancelButtonText: <?= jt('btn_cancel', 'Batal') ?>
        }).then(result => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

                fetch('<?= site_url('profile/remove-avatar') ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            notifySuccess(data.message);
                            setTimeout(() => {
                                window.location.reload();
                            }, 800);
                        } else {
                            notifyError(data.message);
                        }
                    })
                    .catch(err => {
                        notifyError(<?= jt('profile_remove_failed', 'Gagal menghapus foto profil.') ?>);
                    });
            }
        });
    }

    // 4. Submit Ganti Password
    function submitChangePassword(e) {
        e.preventDefault();
        const form = document.getElementById('formChangePassword');
        const btn = document.getElementById('btnChangePassword');
        const newPass = document.getElementById('newPassword').value;
        const confirmPass = document.getElementById('confirmPassword').value;

        if (newPass !== confirmPass) {
            notifyError(<?= jt('alert_confirm_pass', 'Konfirmasi kata sandi baru tidak cocok.') ?>);
            return;
        }

        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>${<?= jt('saving', 'Menyimpan...') ?>}`;

        const formData = new FormData(form);

        fetch('<?= site_url('profile/change-password') ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalText;

                if (data.success) {
                    notifySuccess(data.message);
                    form.reset();
                } else {
                    notifyError(data.message);
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                notifyError(<?= jt('password_reset_failed', 'Terjadi kesalahan saat memperbarui kata sandi.') ?>);
            });
    }

    // 5. Toggle Show/Hide Password
    function togglePassVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('ti-eye');
            icon.classList.add('ti-eye-off');
        } else {
            input.type = 'password';
            icon.classList.remove('ti-eye-off');
            icon.classList.add('ti-eye');
        }
    }
</script>
<?= $this->endSection() ?>