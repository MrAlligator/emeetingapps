<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
    .role-list-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }

    @media (min-width: 576px) and (max-width: 991.98px) {
        .role-list-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .role-item-card {
        cursor: pointer;
        padding: 0.75rem;
        border: 1px solid #e2e8f0;
        border-radius: 0.625rem;
        background-color: #ffffff;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .role-item-card:hover {
        background-color: #f8fafc;
        border-color: #cbd5e1;
    }

    .role-item-card.active {
        background-color: #eff6ff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 1px rgba(59, 130, 246, 0.15);
    }

    .role-action-btn {
        width: 34px;
        height: 34px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.5rem;
    }

    .matrix-table th,
    .matrix-table td {
        vertical-align: middle;
    }

    .matrix-check {
        width: 1.15rem;
        height: 1.15rem;
        cursor: pointer;
    }

    .matrix-check:disabled {
        cursor: not-allowed;
        opacity: 0.6;
    }

    /* Desktop/Tablet vs Mobile Matrix Views */
    .desktop-matrix-view {
        display: block;
    }

    .mobile-matrix-view {
        display: none;
    }

    @media (max-width: 767.98px) {
        .desktop-matrix-view {
            display: none !important;
        }

        .mobile-matrix-view {
            display: block !important;
        }

        .role-action-btn {
            width: 38px;
            height: 38px;
        }

        .matrix-header-actions {
            width: 100%;
        }

        #roleModal .modal-dialog {
            margin: 0.75rem auto;
            max-width: calc(100% - 1.5rem);
        }
    }

    /* Mobile Touch Permission Chips */
    .mobile-perm-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.5rem;
    }

    @media (max-width: 359.98px) {
        .mobile-perm-grid {
            grid-template-columns: 1fr;
        }
    }

    .perm-chip-label {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        min-height: 42px;
        padding: 0.45rem 0.65rem;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        background-color: #f8fafc;
        color: #334155;
        font-size: 0.8rem;
        font-weight: 500;
        cursor: pointer;
        user-select: none;
        margin: 0;
        transition: background-color 0.12s ease, border-color 0.12s ease;
    }

    .perm-chip-label.is-checked {
        background-color: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
        font-weight: 600;
    }

    .perm-chip-label.is-locked {
        opacity: 0.75;
        cursor: not-allowed;
    }

    .perm-chip-label .form-check-input {
        margin-top: 0;
        flex-shrink: 0;
        width: 1.05rem;
        height: 1.05rem;
    }
</style>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3 mb-md-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1"><?= t('access_page_title', 'Manajemen Role & Hak Akses') ?></h1>
        <p class="text-secondary mb-0 small"><?= t('access_page_desc', 'Kelola peran pengguna serta atur izin lihat, tambah, ubah, nonaktifkan/hapus, dan cetak per menu secara dinamis.') ?></p>
    </div>
    <div class="flex-shrink-0">
        <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 px-3 rounded-pill shadow-xs w-100 w-sm-auto justify-content-center" style="min-height: 40px;" onclick="openCreateRoleModal()">
            <i class="ti ti-shield-plus fs-5"></i>
            <span><?= t('access_btn_add_role', 'Tambah Role Baru') ?></span>
        </button>
    </div>
</div>

<?php if (!empty($is_demo_lock)): ?>
    <div class="alert alert-warning border-warning-subtle d-flex align-items-center gap-2 small py-2 px-3 mb-3 rounded-3">
        <i class="ti ti-lock-star fs-5"></i>
        <span><strong>Portfolio Demo Edition:</strong> <?= t('demo_lock_access_banner', 'Matriks hak akses ditampilkan dalam mode baca (read-only). Pembuatan role kustom & perubahan matriks dikunci pada versi publik.') ?></span>
    </div>
<?php endif; ?>

<div class="row g-3">
    <!-- Panel Kiri / Atas: Daftar Role -->
    <div class="col-12 col-lg-4">
        <div class="card border shadow-xs rounded-3">
            <div class="card-header bg-white border-bottom py-3 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 0.9rem;">
                    <i class="ti ti-shield-lock text-primary fs-5"></i>
                    <span><?= t('access_roles_list', 'Daftar Role') ?></span>
                </h6>
                <span class="badge bg-light text-secondary border font-monospace" id="roleCountBadge"><?= count($roles ?? []) ?></span>
            </div>
            <div class="card-body p-2 p-sm-3" id="roleListContainer">
                <!-- Dirender via JS -->
            </div>
        </div>
    </div>

    <!-- Panel Kanan / Bawah: Matriks Hak Akses -->
    <div class="col-12 col-lg-8" id="matrixPanelCard">
        <div class="card border shadow-xs rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h6 class="fw-bold mb-0 text-dark" id="activeRoleTitle" style="font-size: 0.98rem;">-</h6>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" id="activeRoleCode" style="font-size: 0.7rem;">-</span>
                        </div>
                        <small class="text-secondary d-block mt-1" style="font-size: 0.75rem; line-height: 1.4;">
                            <?= t('access_matrix_hint', 'Centang hak akses di bawah lalu klik Simpan. Mencabut "Read" otomatis menyembunyikan menu dari Sidebar.') ?>
                        </small>
                    </div>

                    <div class="matrix-header-actions d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2 flex-shrink-0">
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm flex-fill d-inline-flex align-items-center justify-content-center gap-1 px-2" style="min-height: 38px;" onclick="toggleAllMatrix(true)">
                                <i class="ti ti-checks"></i>
                                <span><?= t('access_check_all', 'Pilih Semua') ?></span>
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm flex-fill d-inline-flex align-items-center justify-content-center gap-1 px-2" style="min-height: 38px;" onclick="toggleAllMatrix(false)">
                                <i class="ti ti-square-off"></i>
                                <span><?= t('access_uncheck_all', 'Kosongkan') ?></span>
                            </button>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-1 px-3 shadow-xs btn-save-matrix" style="min-height: 38px;" onclick="saveAccessMatrix()">
                            <i class="ti ti-device-floppy fs-5"></i>
                            <span><?= t('btn_save_changes', 'Simpan Perubahan') ?></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tampilan Tabel (Tablet & Desktop >= 768px) -->
            <div class="table-responsive desktop-matrix-view">
                <table class="table table-hover matrix-table mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light text-secondary" style="font-size: 0.75rem; letter-spacing: 0.02em;">
                        <tr>
                            <th class="ps-3" style="min-width: 200px;"><?= t('access_col_menu', 'MENU APLIKASI') ?></th>
                            <th class="text-center" style="width: 76px;">READ<br><small class="fw-normal text-muted"><?= t('access_act_read', 'Lihat') ?></small></th>
                            <th class="text-center" style="width: 76px;">CREATE<br><small class="fw-normal text-muted"><?= t('access_act_create', 'Tambah') ?></small></th>
                            <th class="text-center" style="width: 76px;">UPDATE<br><small class="fw-normal text-muted"><?= t('access_act_update', 'Ubah') ?></small></th>
                            <th class="text-center" style="width: 82px;">DELETE<br><small class="fw-normal text-muted"><?= t('access_act_delete', 'Nonaktif') ?></small></th>
                            <th class="text-center" style="width: 76px;">PRINT<br><small class="fw-normal text-muted"><?= t('access_act_print', 'Cetak') ?></small></th>
                            <th class="text-center pe-3" style="width: 72px;"><?= t('all', 'Semua') ?></th>
                        </tr>
                    </thead>
                    <tbody id="matrixTableBody">
                        <!-- Dirender via JS -->
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Kartu Sentuh (Mobile < 768px) -->
            <div class="mobile-matrix-view p-2" id="matrixMobileBody">
                <!-- Dirender via JS -->
            </div>

            <!-- Footer Simpan khusus Mobile agar tidak perlu scroll balik ke atas -->
            <div class="card-footer bg-light border-top p-3 d-md-none">
                <button type="button" class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-2 shadow-xs btn-save-matrix" style="min-height: 44px;" onclick="saveAccessMatrix()">
                    <i class="ti ti-device-floppy fs-5"></i>
                    <span class="fw-semibold"><?= t('btn_save_changes', 'Simpan Perubahan') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Role -->
<div class="modal fade" id="roleModal" tabindex="-1" aria-labelledby="roleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="roleForm" onsubmit="submitRoleForm(event)">
                <input type="hidden" id="roleFormId" name="id" value="">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="roleModalLabel"><?= t('access_btn_add_role', 'Tambah Role Baru') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="mb-3">
                        <label for="roleFormName" class="form-label small fw-semibold"><?= t('access_role_name_label', 'Nama Tampilan Role') ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="roleFormName" name="name" required maxlength="100" placeholder="<?= esc(t('access_role_name_placeholder', 'Contoh: Manager / Resepsionis / Supervisor GA')) ?>">
                    </div>
                    <div class="mb-1">
                        <label for="roleFormCode" class="form-label small fw-semibold"><?= t('access_role_code_label', 'Kode Sistem (Slug)') ?></label>
                        <input type="text" class="form-control font-monospace" id="roleFormCode" name="role" maxlength="50" placeholder="<?= esc(t('access_role_code_placeholder', 'Otomatis dari nama jika dikosongkan (misal: supervisor_ga)')) ?>">
                        <small class="text-muted d-block mt-1" id="roleFormCodeHelp" style="font-size: 0.725rem;">
                            <?= t('access_role_code_hint', 'Huruf kecil dan garis bawah (_). Kode role inti sistem dikunci otomatis.') ?>
                        </small>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" style="min-height: 38px;" data-bs-dismiss="modal"><?= t('btn_cancel', 'Batal') ?></button>
                    <button type="submit" class="btn btn-primary btn-sm px-3" style="min-height: 38px;" id="btnSubmitRole"><?= t('btn_save', 'Simpan') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true
    });

    const csrfName = '<?= csrf_token() ?>';
    const csrfHash = '<?= csrf_hash() ?>';

    const I18N = <?= json_encode([
        'actRead'        => t('access_act_read', 'Lihat'),
        'actCreate'      => t('access_act_create', 'Tambah'),
        'actUpdate'      => t('access_act_update', 'Ubah'),
        'actDelete'      => t('access_act_delete', 'Nonaktif'),
        'actPrint'       => t('access_act_print', 'Cetak'),
        'peopleUnit'     => t('dash_people_unit', 'orang'),
        'btnEdit'        => t('btn_edit', 'Ubah'),
        'btnDelete'      => t('btn_delete', 'Hapus'),
        'btnCancel'      => t('btn_cancel', 'Batal'),
        'yes'            => t('yes', 'Ya'),
        'all'            => t('all', 'Semua'),
        'checkAll'       => t('access_check_all', 'Pilih Semua'),
        'loading'        => t('loading_text', 'Memuat matriks hak akses...'),
        'saving'         => t('saving', 'Menyimpan...'),
        'failed'         => t('failed', 'Gagal'),
        'connError'      => t('failed_connection', 'Gagal terhubung ke server.'),
        'lockedHint'     => t('access_locked_hint', 'Dikunci pada Superadmin agar tidak terkunci dari sistem'),
        'coreBadge'      => t('access_core_badge', 'Inti'),
        'noActiveMenus'  => t('access_no_active_menus', 'Tidak ada menu aktif.'),
        'addRoleTitle'   => t('access_btn_add_role', 'Tambah Role Baru'),
        'editRoleTitle'  => t('access_edit_role_title', 'Ubah Nama Role'),
        'delRoleConfirm' => t('access_delete_role_confirm', 'Hapus Role Ini?'),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    const ACTION_DEFS = [
        { key: 'read', label: I18N.actRead, code: 'Read' },
        { key: 'create', label: I18N.actCreate, code: 'Create' },
        { key: 'update', label: I18N.actUpdate, code: 'Update' },
        { key: 'delete', label: I18N.actDelete, code: 'Delete' },
        { key: 'print', label: I18N.actPrint, code: 'Print' }
    ];

    let rolesState = <?= json_encode($roles ?? []) ?>;
    let selectedRoleId = <?= (int) ($selected_role_id ?? 1) ?>;
    let matrixGroups = <?= json_encode($matrix_groups ?? []) ?>;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    document.addEventListener('DOMContentLoaded', function() {
        renderRoleList();
        renderMatrixAll();
    });

    function findMenuItem(menuId) {
        const target = parseInt(menuId, 10);
        for (const g of (matrixGroups || [])) {
            for (const it of (g.items || [])) {
                if (parseInt(it.menu_id, 10) === target) {
                    return it;
                }
            }
        }
        return null;
    }

    function renderRoleList() {
        const container = document.getElementById('roleListContainer');
        const badge = document.getElementById('roleCountBadge');
        if (badge) badge.textContent = rolesState.length;

        let html = '<div class="role-list-grid">';
        rolesState.forEach(r => {
            const rid = parseInt(r.id, 10);
            const isActive = (rid === selectedRoleId);
            const isCoreLocked = (rid === 1 || rid === 2);

            html += `
                <div class="role-item-card ${isActive ? 'active' : ''}" onclick="selectRole(${rid}, true)">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 0.9rem;">
                                ${escapeHtml(r.name || r.role)}
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span class="badge bg-white text-secondary border font-monospace" style="font-size: 0.68rem;">ID:${rid} &bull; ${escapeHtml(r.role)}</span>
                                <span class="badge bg-light text-dark border" style="font-size: 0.68rem;">
                                    <i class="ti ti-users me-1"></i>${parseInt(r.user_count || 0, 10)} ${escapeHtml(I18N.peopleUnit)}
                                </span>
                            </div>
                        </div>
                        <div class="d-inline-flex align-items-center gap-1 flex-shrink-0" onclick="event.stopPropagation()">
                            <button type="button" class="btn btn-light border text-primary role-action-btn" title="${escapeHtml(I18N.btnEdit)}" onclick="openEditRoleModal(${rid})">
                                <i class="ti ti-edit"></i>
                            </button>
                            ${!isCoreLocked ? `
                            <button type="button" class="btn btn-light border text-danger role-action-btn" title="${escapeHtml(I18N.btnDelete)}" onclick="confirmDeleteRole(${rid})">
                                <i class="ti ti-trash"></i>
                            </button>` : ''}
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;

        const currentRole = rolesState.find(r => parseInt(r.id, 10) === selectedRoleId);
        if (currentRole) {
            document.getElementById('activeRoleTitle').textContent = currentRole.name || currentRole.role;
            document.getElementById('activeRoleCode').textContent = `${currentRole.role} (ID: ${currentRole.id})`;
        }
    }

    function selectRole(roleId, scrollOnMobile = false) {
        if (roleId === selectedRoleId) {
            if (scrollOnMobile && window.innerWidth < 992) {
                document.getElementById('matrixPanelCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            return;
        }
        selectedRoleId = roleId;
        renderRoleList();

        const loadingHtml = `<div class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>${escapeHtml(I18N.loading)}</div>`;
        document.getElementById('matrixTableBody').innerHTML = `<tr><td colspan="7">${loadingHtml}</td></tr>`;
        document.getElementById('matrixMobileBody').innerHTML = loadingHtml;

        if (scrollOnMobile && window.innerWidth < 992) {
            document.getElementById('matrixPanelCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        fetch(`<?= site_url('master/access/matrix') ?>/${roleId}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    matrixGroups = data.groups || [];
                    renderMatrixAll();
                } else {
                    Swal.fire({ icon: 'error', title: I18N.failed, text: data.message || 'Failed to load matrix.' });
                }
            })
            .catch(() => {
                Swal.fire({ icon: 'error', title: 'Error', text: I18N.connError });
            });
    }

    function renderMatrixAll() {
        renderDesktopTable();
        renderMobileCards();
    }

    function renderDesktopTable() {
        const tbody = document.getElementById('matrixTableBody');
        if (!matrixGroups || matrixGroups.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">${escapeHtml(I18N.noActiveMenus)}</td></tr>`;
            return;
        }

        let html = '';
        matrixGroups.forEach(group => {
            html += `
                <tr class="table-light">
                    <td colspan="7" class="ps-3 py-2 fw-bold text-uppercase text-secondary" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                        <i class="ti ti-folder me-1 text-primary"></i>${escapeHtml(group.label)}
                    </td>
                </tr>
            `;

            (group.items || []).forEach(item => {
                const mid = parseInt(item.menu_id, 10);
                const locked = !!item.is_locked;

                html += `<tr>
                    <td class="ps-3 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="${escapeHtml(item.icon)} fs-5 text-secondary"></i>
                            <div>
                                <div class="fw-semibold text-dark d-flex align-items-center gap-2 flex-wrap">
                                    <span>${escapeHtml(item.label)}</span>
                                    ${locked ? `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size:0.62rem;" title="${escapeHtml(I18N.lockedHint)}"><i class="ti ti-lock"></i> ${escapeHtml(I18N.coreBadge)}</span>` : ''}
                                </div>
                                <small class="text-muted font-monospace" style="font-size: 0.7rem;">/${escapeHtml(item.routes)}</small>
                            </div>
                        </div>
                    </td>`;

                ACTION_DEFS.forEach(def => {
                    const act = def.key;
                    const checked = item[act] ? 'checked' : '';
                    const isActLocked = (locked && act !== 'print');
                    html += `
                        <td class="text-center">
                            <input type="checkbox"
                                class="form-check-input matrix-check"
                                ${checked}
                                ${isActLocked ? 'disabled' : ''}
                                onchange="updatePermissionState(${mid}, '${act}', this.checked)">
                        </td>
                    `;
                });

                html += `
                    <td class="text-center pe-3">
                        <button type="button" class="btn btn-light btn-sm border py-1 px-2 text-secondary" title="${escapeHtml(I18N.checkAll)}" onclick="toggleRow(${mid})">
                            <i class="ti ti-checks"></i>
                        </button>
                    </td>
                </tr>`;
            });
        });

        tbody.innerHTML = html;
    }

    function renderMobileCards() {
        const container = document.getElementById('matrixMobileBody');
        if (!matrixGroups || matrixGroups.length === 0) {
            container.innerHTML = `<div class="text-center py-4 text-muted small">${escapeHtml(I18N.noActiveMenus)}</div>`;
            return;
        }

        let html = '';
        matrixGroups.forEach(group => {
            html += `
                <div class="px-2 pt-2 pb-1 fw-bold text-uppercase text-secondary d-flex align-items-center gap-1" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                    <i class="ti ti-folder text-primary"></i>
                    <span>${escapeHtml(group.label)}</span>
                </div>
            `;

            (group.items || []).forEach(item => {
                const mid = parseInt(item.menu_id, 10);
                const locked = !!item.is_locked;

                html += `
                    <div class="border rounded-3 bg-white p-3 mb-2 shadow-2xs">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2 pb-2 border-bottom border-light-subtle">
                            <div class="d-flex align-items-start gap-2 min-w-0">
                                <i class="${escapeHtml(item.icon)} fs-5 text-primary mt-1 flex-shrink-0"></i>
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark d-flex align-items-center gap-1 flex-wrap" style="font-size: 0.9rem;">
                                        <span>${escapeHtml(item.label)}</span>
                                        ${locked ? `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size:0.62rem;"><i class="ti ti-lock"></i> ${escapeHtml(I18N.coreBadge)}</span>` : ''}
                                    </div>
                                    <div class="text-muted font-monospace text-truncate" style="font-size: 0.72rem;">/${escapeHtml(item.routes)}</div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-light btn-sm border px-2 py-1 text-secondary flex-shrink-0 d-inline-flex align-items-center gap-1" style="min-height: 34px; font-size: 0.75rem;" onclick="toggleRow(${mid})">
                                <i class="ti ti-checks"></i>
                                <span>${escapeHtml(I18N.all)}</span>
                            </button>
                        </div>
                        <div class="mobile-perm-grid">
                `;

                ACTION_DEFS.forEach(def => {
                    const act = def.key;
                    const isChecked = !!item[act];
                    const isActLocked = (locked && act !== 'print');

                    html += `
                        <label class="perm-chip-label ${isChecked ? 'is-checked' : ''} ${isActLocked ? 'is-locked' : ''}">
                            <input type="checkbox"
                                class="form-check-input"
                                ${isChecked ? 'checked' : ''}
                                ${isActLocked ? 'disabled' : ''}
                                onchange="updatePermissionState(${mid}, '${act}', this.checked)">
                            <span class="text-truncate">${escapeHtml(def.label)} <small class="opacity-75">(${def.code})</small></span>
                        </label>
                    `;
                });

                html += `
                        </div>
                    </div>
                `;
            });
        });

        container.innerHTML = html;
    }

    function updatePermissionState(menuId, action, isChecked) {
        const item = findMenuItem(menuId);
        if (!item) return;

        const locked = !!item.is_locked;
        if (locked && action !== 'print') return;

        item[action] = isChecked ? 1 : 0;

        if (action !== 'read' && isChecked) {
            item.read = 1;
        }
        if (action === 'read' && !isChecked) {
            ACTION_DEFS.forEach(def => {
                if (!(locked && def.key !== 'print')) {
                    item[def.key] = 0;
                }
            });
        }

        renderMatrixAll();
    }

    function toggleRow(menuId) {
        const item = findMenuItem(menuId);
        if (!item) return;

        const locked = !!item.is_locked;
        const editableKeys = ACTION_DEFS
            .map(d => d.key)
            .filter(k => !(locked && k !== 'print'));

        if (!editableKeys.length) return;

        const allChecked = editableKeys.every(k => !!item[k]);
        editableKeys.forEach(k => {
            item[k] = allChecked ? 0 : 1;
        });
        if (!allChecked && !locked) {
            item.read = 1;
        }

        renderMatrixAll();
    }

    function toggleAllMatrix(checkState) {
        (matrixGroups || []).forEach(g => {
            (g.items || []).forEach(item => {
                const locked = !!item.is_locked;
                ACTION_DEFS.forEach(def => {
                    if (!(locked && def.key !== 'print')) {
                        item[def.key] = checkState ? 1 : 0;
                    }
                });
            });
        });
        renderMatrixAll();
    }

    function saveAccessMatrix() {
        const saveBtns = document.querySelectorAll('.btn-save-matrix');
        const origHtmls = Array.from(saveBtns).map(b => b.innerHTML);
        saveBtns.forEach(b => {
            b.disabled = true;
            b.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>${escapeHtml(I18N.saving)}`;
        });

        const fd = new FormData();
        fd.append(csrfName, csrfHash);
        fd.append('role_id', selectedRoleId);

        (matrixGroups || []).forEach(g => {
            (g.items || []).forEach(item => {
                const mid = parseInt(item.menu_id, 10);
                ACTION_DEFS.forEach(def => {
                    if (item[def.key]) {
                        fd.append(`permissions[${mid}][${def.key}]`, '1');
                    }
                });
            });
        });

        fetch('<?= site_url("master/access/save-matrix") ?>', {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                saveBtns.forEach((b, idx) => {
                    b.disabled = false;
                    b.innerHTML = origHtmls[idx];
                });

                if (data.status === 'success') {
                    matrixGroups = data.groups || matrixGroups;
                    renderMatrixAll();
                    Toast.fire({ icon: 'success', title: data.message });
                } else {
                    Swal.fire({ icon: 'error', title: I18N.failed, text: data.message || 'Failed to save permissions.' });
                }
            })
            .catch(() => {
                saveBtns.forEach((b, idx) => {
                    b.disabled = false;
                    b.innerHTML = origHtmls[idx];
                });
                Swal.fire({ icon: 'error', title: 'Error', text: I18N.connError });
            });
    }

    function openCreateRoleModal() {
        document.getElementById('roleFormId').value = '';
        document.getElementById('roleFormName').value = '';
        document.getElementById('roleFormCode').value = '';
        document.getElementById('roleFormCode').readOnly = false;
        document.getElementById('roleModalLabel').textContent = I18N.addRoleTitle;
        new bootstrap.Modal(document.getElementById('roleModal')).show();
    }

    function openEditRoleModal(roleId) {
        const r = rolesState.find(item => parseInt(item.id, 10) === parseInt(roleId, 10));
        if (!r) return;

        const isCore = [1, 2, 3].includes(parseInt(r.id, 10));
        document.getElementById('roleFormId').value = r.id;
        document.getElementById('roleFormName').value = r.name || '';
        document.getElementById('roleFormCode').value = r.role || '';
        document.getElementById('roleFormCode').readOnly = isCore;
        document.getElementById('roleModalLabel').textContent = I18N.editRoleTitle;
        new bootstrap.Modal(document.getElementById('roleModal')).show();
    }

    function submitRoleForm(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitRole');
        const origText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>${escapeHtml(I18N.saving)}`;

        const fd = new FormData(document.getElementById('roleForm'));
        fd.append(csrfName, csrfHash);

        fetch('<?= site_url("master/access/save-role") ?>', {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json().then(body => ({ ok: res.ok, body })))
            .then(({ ok, body }) => {
                btn.disabled = false;
                btn.innerHTML = origText;

                if (ok && body.status === 'success') {
                    bootstrap.Modal.getInstance(document.getElementById('roleModal')).hide();
                    rolesState = body.roles || rolesState;
                    const newId = parseInt(body.id, 10);
                    Toast.fire({ icon: 'success', title: body.message });
                    if (newId && newId !== selectedRoleId) {
                        selectRole(newId, false);
                    } else {
                        renderRoleList();
                    }
                } else {
                    Swal.fire({ icon: 'error', title: I18N.failed, text: body.message || 'Failed to save role.' });
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerHTML = origText;
                Swal.fire({ icon: 'error', title: 'Error', text: I18N.connError });
            });
    }

    function confirmDeleteRole(roleId) {
        const r = rolesState.find(item => parseInt(item.id, 10) === parseInt(roleId, 10));
        if (!r) return;

        Swal.fire({
            title: I18N.delRoleConfirm,
            text: `Role "${r.name || r.role}"`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: `${I18N.yes}, ${I18N.btnDelete}`,
            cancelButtonText: I18N.btnCancel
        }).then(result => {
            if (!result.isConfirmed) return;

            const fd = new FormData();
            fd.append(csrfName, csrfHash);

            fetch(`<?= site_url('master/access/delete-role') ?>/${roleId}`, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.json().then(body => ({ ok: res.ok, body })))
                .then(({ ok, body }) => {
                    if (ok && body.status === 'success') {
                        rolesState = body.roles || [];
                        Toast.fire({ icon: 'success', title: body.message });
                        if (selectedRoleId === parseInt(roleId, 10)) {
                            selectedRoleId = 0;
                            selectRole(1, false);
                        } else {
                            renderRoleList();
                        }
                    } else {
                        Swal.fire({ icon: 'error', title: I18N.failed, text: body.message || 'Failed to delete role.' });
                    }
                })
                .catch(() => {
                    Swal.fire({ icon: 'error', title: 'Error', text: I18N.connError });
                });
        });
    }
</script>

<?= $this->endSection() ?>
