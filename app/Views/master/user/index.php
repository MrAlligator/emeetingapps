<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
    /* Styling responsif mobile untuk halaman master pengguna */
    @media (max-width: 767.98px) {
        .desktop-table-view {
            display: none !important;
        }

        #userCardsMobileWrapper {
            display: block !important;
        }

        /* Sembunyikan kontrol bawaan DataTables desktop di mobile */
        .dataTables_wrapper .row:first-child,
        .dataTables_wrapper .row:last-child {
            display: none !important;
        }

        /* Perbaikan scroll modal di browser Chrome Android */
        #userModal .modal-dialog,
        #resetPasswordModal .modal-dialog {
            max-height: calc(100dvh - 1.5rem);
            margin: 0.75rem auto;
        }

        #userModal .modal-content,
        #resetPasswordModal .modal-content {
            max-height: calc(100dvh - 1.5rem);
            display: flex;
            flex-direction: column;
        }

        #userModal .modal-body,
        #resetPasswordModal .modal-body {
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            padding: 1rem !important;
        }
    }

    @media (min-width: 768px) {
        .desktop-table-view {
            display: block !important;
        }

        #userCardsMobileWrapper {
            display: none !important;
        }
    }
</style>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1"><?= t('users_title', 'Manajemen Pengguna & Akun') ?></h1>
        <p class="text-secondary mb-0 small"><?= t('users_desc', 'Kelola daftar pengguna, kredensial login, dan hak akses sistem') ?></p>
    </div>
    <div>
        <?php if (can_access_action('create', 'master/user')): ?>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 px-3 rounded-pill shadow-xs w-100 w-sm-auto justify-content-center" style="min-height: 38px;" onclick="openCreateUserModal()">
                <i class="ti ti-user-plus fs-5"></i>
                <span><?= t('users_btn_add', 'Tambah Pengguna') ?></span>
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Toolbar -->
<div class="card border shadow-xs rounded-3 mb-3">
    <div class="card-body p-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-3">
                <label for="filterDept" class="form-label small fw-semibold text-secondary mb-1"><?= t('filter_department', 'Divisi / Departemen') ?></label>
                <select class="form-select form-select-sm" id="filterDept" onchange="onUserFilterChanged()">
                    <option value=""><?= t('filter_all_departments', 'Semua Departemen') ?></option>
                    <?php if (!empty($departments)): ?>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filterPos" class="form-label small fw-semibold text-secondary mb-1"><?= t('filter_position', 'Jabatan') ?></label>
                <select class="form-select form-select-sm" id="filterPos" onchange="onUserFilterChanged()">
                    <option value=""><?= t('filter_all_positions', 'Semua Jabatan') ?></option>
                    <?php if (!empty($positions)): ?>
                        <?php foreach ($positions as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= esc($p['name']) ?> (Lvl <?= (int)$p['level'] ?>)</option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filterRole" class="form-label small fw-semibold text-secondary mb-1"><?= t('filter_role', 'Hak Akses (Role)') ?></label>
                <select class="form-select form-select-sm" id="filterRole" onchange="onUserFilterChanged()">
                    <option value=""><?= t('filter_all_roles', 'Semua Role') ?></option>
                    <?php foreach ($roles as $rox) : ?>
                        <option value="<?= (int) $rox['id'] ?>"><?= esc($rox['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end pt-3 pt-md-0">
                <button type="button" class="btn btn-outline-secondary btn-sm w-100 d-inline-flex align-items-center justify-content-center gap-1" onclick="resetUserFilters()">
                    <i class="ti ti-refresh"></i>
                    <span><?= t('btn_reset_filter', 'Reset Filter') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Main Card -->
<div class="card border shadow-xs rounded-3">
    <div class="card-body p-3 p-md-4">
        <!-- Desktop Table View -->
        <div class="table-responsive desktop-table-view">
            <table id="usersTable" class="table table-hover align-middle mb-0 w-100">
                <thead class="table-light text-secondary" style="font-size: 0.8rem; letter-spacing: 0.02em;">
                    <tr>
                        <th class="ps-3" style="width: 25%;"><?= t('col_name_email', 'Nama & Email') ?></th>
                        <th style="width: 15%;"><?= t('users_username', 'Username') ?></th>
                        <th style="width: 15%;"><?= t('col_dept_name', 'Departemen') ?></th>
                        <th style="width: 15%;"><?= t('col_position_name', 'Jabatan') ?></th>
                        <th style="width: 12%;"><?= t('users_role', 'Role') ?></th>
                        <th style="width: 8%;"><?= t('col_status', 'Status') ?></th>
                        <th class="text-end pe-3" style="width: 10%;"><?= t('col_actions', 'Aksi') ?></th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.875rem;">
                    <!-- Data populated asynchronously via DataTables AJAX -->
                </tbody>
            </table>
        </div>

        <!-- Mobile Touch Cards View Wrapper -->
        <div id="userCardsMobileWrapper" class="d-none">
            <!-- Mobile App-Style Search Bar -->
            <div class="mobile-search-bar mb-3">
                <div class="input-group shadow-xs rounded-3 overflow-hidden">
                    <span class="input-group-text bg-white border-end-0 text-secondary ps-3">
                        <i class="ti ti-search fs-5"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 border-end-0 ps-1" id="mobileSearchUserInput" placeholder="<?= esc(t('dt_search_placeholder', 'Cari pengguna...')) ?>" autocomplete="off">
                    <button class="btn btn-white border-start-0 text-secondary d-none" type="button" id="mobileSearchUserClear" onclick="clearMobileUserSearch()">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
            </div>

            <!-- Cards Container -->
            <div id="userCardsMobile"></div>

            <!-- Load More Container -->
            <div id="userCardsMobileLoadMore" class="text-center mt-3 pt-2 d-none">
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-4 py-2 w-100 shadow-xs" onclick="loadMoreMobileUsers()">
                    <i class="ti ti-chevron-down me-1"></i><span id="userLoadMoreText"><?= t('load_more') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Pengguna -->
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="userForm" onsubmit="submitUserForm(event)">
                <input type="hidden" name="id" id="userId" value="">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="userModalLabel"><?= t('users_btn_add') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="userFullName" class="form-label small fw-semibold"><?= t('profile_fullname', 'Nama Lengkap') ?> <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="userFullName" name="full_name" required placeholder="<?= esc(t('users_fullname_placeholder', 'Contoh: Budi Pratama, S.Kom')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="userEmail" class="form-label small fw-semibold"><?= t('profile_email', 'Alamat Email') ?> <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="userEmail" name="email" required placeholder="budi@company.co.id">
                        </div>

                        <div class="col-md-6">
                            <label for="userUsername" class="form-label small fw-semibold"><?= t('users_username', 'Username') ?> <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace" id="userUsername" name="username" required placeholder="budi_pratama">
                        </div>
                        <div class="col-md-6">
                            <label for="userPassword" class="form-label small fw-semibold" id="labelUserPassword"><?= t('users_password', 'Password') ?> <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="userPassword" name="password" placeholder="">
                            <div class="form-text small text-muted" id="userPasswordHelp"><?= t('pass_note_min') ?></div>
                        </div>

                        <div class="col-md-4">
                            <label for="userDepartmentId" class="form-label small fw-semibold"><?= t('departments_name', 'Divisi / Departemen') ?> <span class="text-danger">*</span></label>
                            <select class="form-select" id="userDepartmentId" name="department_id" required>
                                <option value="" disabled selected>-- <?= t('departments_select') ?> --</option>
                                <?php if (!empty($departments)): ?>
                                    <?php foreach ($departments as $d): ?>
                                        <option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="userPositionId" class="form-label small fw-semibold"><?= t('positions_name', 'Jabatan') ?> <span class="text-danger">*</span></label>
                            <select class="form-select" id="userPositionId" name="position_id" required>
                                <option value="" disabled selected>-- <?= t('positions_select') ?> --</option>
                                <?php if (!empty($positions)): ?>
                                    <?php foreach ($positions as $p): ?>
                                        <option value="<?= $p['id'] ?>"><?= esc($p['name']) ?> (Level <?= (int)$p['level'] ?>)</option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="userRole" class="form-label small fw-semibold"><?= t('users_role', 'Hak Akses (Role)') ?> <span class="text-danger">*</span></label>
                            <select class="form-select" id="userRole" name="role" required>
                                <?php foreach ($roles as $ro) : ?>
                                    <?php if (!is_superadmin_role() && is_superadmin_role($ro['id'])) continue; ?>
                                    <option value="<?= (int) $ro['id'] ?>"><?= esc($ro['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="userEmployeeId" class="form-label small fw-semibold"><?= t('profile_nik', 'Nomor Induk Karyawan (NIK)') ?></label>
                            <input type="text" class="form-control font-monospace" id="userEmployeeId" name="employee_id" placeholder="">
                        </div>
                        <div class="col-md-4">
                            <label for="userPhone" class="form-label small fw-semibold"><?= t('profile_phone', 'Nomor Telepon / WhatsApp') ?></label>
                            <input type="text" class="form-control" id="userPhone" name="phone" placeholder="">
                        </div>
                        <div class="col-md-4">
                            <label for="userBranchId" class="form-label small fw-semibold"><?= t('branches_name', 'Cabang Kantor') ?></label>
                            <select class="form-select" id="userBranchId" name="branch_id">
                                <option value="" selected>-- <?= t('branches_select') ?> --</option>
                                <?php if (!empty($branches)): ?>
                                    <?php foreach ($branches as $br): ?>
                                        <option value="<?= $br['id'] ?>"><?= esc($br['name']) ?> (<?= esc($br['city']) ?>)</option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch pt-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="userActive" name="is_active" value="1" checked>
                                <label class="form-check-label small fw-medium" for="userActive"><?= t('users_helper', 'Akun aktif dan diizinkan login ke aplikasi') ?></label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= t('cancel', 'Batal') ?></button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitUser"><?= t('save_user', 'Simpan Pengguna') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Reset Password -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="resetPasswordForm" onsubmit="submitResetPassword(event)">
                <input type="hidden" name="id" id="resetUserId" value="">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="resetPasswordModalLabel"><?= t('reset_password', 'Reset Password Pengguna') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-secondary small mb-3">
                        <?= t('reset_password_user_text', 'Mereset password untuk pengguna') ?>: <strong class="text-dark" id="resetUserTargetName">-</strong> (<span class="font-monospace text-primary" id="resetUserTargetUsername">-</span>).
                    </p>
                    <div class="mb-3">
                        <label for="newPasswordInput" class="form-label small fw-semibold"><?= t('reset_password_new', 'Password Baru') ?> <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="newPasswordInput" name="new_password" required minlength="8" placeholder="<?= esc(t('profile_password_cnt', 'Minimal 8 karakter')) ?>">
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= t('cancel', 'Batal') ?></button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitReset"><?= t('reset_password_save', 'Reset Password Sekarang') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const canUpdateUser = <?= can_access_action('update', 'master/user') ? 'true' : 'false' ?>;
    const canDeleteUser = <?= can_access_action('delete', 'master/user') ? 'true' : 'false' ?>;
    const actorIsSuperadmin = <?= is_superadmin_role() ? 'true' : 'false' ?>;
    const userRoleNameMap = <?= json_encode(array_column($roles ?? [], 'name', 'id')) ?>;
    let usersTable;
    let csrfTokenName = '<?= csrf_token() ?>';
    let csrfHash = '<?= csrf_hash() ?>';
    let mobileUserLimit = 20;
    let allFilteredUsers = [];

    document.addEventListener('DOMContentLoaded', function() {
        initUsersTable();

        const searchInput = document.getElementById('mobileSearchUserInput');
        const clearBtn = document.getElementById('mobileSearchUserClear');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const val = this.value;
                if (clearBtn) {
                    if (val.length > 0) clearBtn.classList.remove('d-none');
                    else clearBtn.classList.add('d-none');
                }
                mobileUserLimit = 20;
                if (usersTable) {
                    usersTable.search(val).draw();
                }
            });
        }
    });

    function clearMobileUserSearch() {
        const input = document.getElementById('mobileSearchUserInput');
        const clearBtn = document.getElementById('mobileSearchUserClear');
        if (input) {
            input.value = '';
            if (clearBtn) clearBtn.classList.add('d-none');
            mobileUserLimit = 20;
            if (usersTable) {
                usersTable.search('').draw();
            }
        }
    }

    function loadMoreMobileUsers() {
        mobileUserLimit += 20;
        renderMobileCards();
    }

    function initUsersTable() {
        usersTable = $('#usersTable').DataTable({
            processing: true,
            serverSide: false,
            ajax: {
                url: '<?= site_url("master/user/get-data") ?>',
                type: 'GET',
                data: function(d) {
                    d.department_id = $('#filterDept').val();
                    d.position_id = $('#filterPos').val();
                    d.role = $('#filterRole').val();
                },
                dataSrc: function(json) {
                    return json.data || [];
                }
            },
            columns: [{
                    data: null,
                    className: 'ps-3',
                    render: function(data, type, row) {
                        const initial = (row.full_name || 'U').charAt(0).toUpperCase();
                        let avatarHtml = `<div class="avatar avatar-sm bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 34px; height: 34px; font-size: 0.85rem;">${escapeHtml(initial)}</div>`;
                        if (row.avatar) {
                            avatarHtml = `<div class="avatar avatar-sm rounded-circle overflow-hidden flex-shrink-0 border" style="width: 34px; height: 34px;"><img src="<?= base_url('uploads/avatars/') ?>${encodeURIComponent(row.avatar)}" class="w-100 h-100 object-fit-cover"></div>`;
                        }
                        const nikBadge = row.employee_id ? `<span class="badge bg-secondary-subtle text-secondary me-1 font-monospace" style="font-size:0.65rem;">${escapeHtml(row.employee_id)}</span>` : '';
                        return `
                            <div class="d-flex align-items-center gap-2">
                                ${avatarHtml}
                                <div class="lh-sm">
                                    <div class="fw-semibold text-dark">${escapeHtml(row.full_name)}</div>
                                    <div class="text-secondary" style="font-size:0.75rem;">${nikBadge}${escapeHtml(row.email)}</div>
                                </div>
                            </div>
                        `;
                    }
                },
                {
                    data: 'username',
                    render: function(data) {
                        return `<span class="font-monospace text-secondary small">${escapeHtml(data)}</span>`;
                    }
                },
                {
                    data: 'department_name',
                    render: function(data, type, row) {
                        const dept = data || row.department || '-';
                        return `<span class="badge bg-light text-dark border">${escapeHtml(dept)}</span>`;
                    }
                },
                {
                    data: 'position_name',
                    render: function(data) {
                        return data ? `<span class="fw-medium text-dark small">${escapeHtml(data)}</span>` : `<span class="text-muted small fst-italic">${escapeHtml(<?= jt('not_set', 'Belum diatur') ?>)}</span>`;
                    }
                },
                {
                    data: 'role',
                    render: function(data) {
                        const rid = parseInt(data, 10);
                        const label = escapeHtml((userRoleNameMap[rid] || 'EMPLOYEE').toUpperCase());
                        if (rid === 1) {
                            return `<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.7rem;">${label}</span>`;
                        } else if (rid === 3) {
                            return `<span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 0.7rem;">${label}</span>`;
                        } else {
                            return `<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size: 0.7rem;">${label}</span>`;
                        }
                    }
                },
                {
                    data: 'is_active',
                    render: function(data) {
                        const isActive = (data === true || data === 't' || data === 1 || data === '1');
                        if (isActive) {
                            return `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.7rem;">
                                <i class="ti ti-check me-1"></i>${escapeHtml(<?= jt('status_active', 'Aktif') ?>)}
                            </span>`;
                        } else {
                            return `<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.7rem;">
                                <i class="ti ti-x me-1"></i>${escapeHtml(<?= jt('status_inactive', 'Nonaktif') ?>)}
                            </span>`;
                        }
                    }
                },
                {
                    data: null,
                    className: 'text-end pe-3',
                    orderable: false,
                    render: function(data, type, row) {
                        const targetIsSuper = (parseInt(row.role, 10) === 1);
                        const allowUpdate = canUpdateUser && (actorIsSuperadmin || !targetIsSuper);
                        const allowDelete = canDeleteUser && (actorIsSuperadmin || !targetIsSuper);
                        const isActive = (row.is_active === true || row.is_active === 't' || row.is_active === 1 || row.is_active === '1');
                        const toggleTitle = isActive ? <?= jt('btn_deactivate', 'Nonaktifkan') ?> : <?= jt('btn_activate', 'Aktifkan') ?>;
                        const toggleClass = isActive ? 'btn-outline-danger' : 'btn-outline-success';
                        const toggleIcon = isActive ? 'ti-toggle-right' : 'ti-toggle-left';

                        const btns = [];
                        if (allowUpdate) {
                            btns.push(`<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" title="${escapeHtml(<?= jt('users_edit_title', 'Ubah Data Pengguna') ?>)}" onclick="openEditUserModal(${row.id})">
                                <i class="ti ti-edit"></i>
                            </button>`);
                            btns.push(`<button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" title="${escapeHtml(<?= jt('reset_password', 'Reset Password') ?>)}" onclick="openResetPasswordModal(${row.id})">
                                <i class="ti ti-key"></i>
                            </button>`);
                        }
                        if (allowDelete) {
                            btns.push(`<button type="button" class="btn ${toggleClass} btn-sm py-1 px-2" title="${toggleTitle}" onclick="toggleUserStatus(${row.id})">
                                <i class="ti ${toggleIcon}"></i>
                            </button>`);
                        }
                        return btns.length ? `<div class="d-inline-flex gap-1">${btns.join('')}</div>` : '<span class="text-muted small">-</span>';
                    }
                }
            ],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "<?= addslashes(t('dt_search_placeholder')) ?>",
                lengthMenu: "<?= addslashes(t('dt_length_menu')) ?>",
                info: "<?= addslashes(t('dt_info')) ?>",
                infoEmpty: "<?= addslashes(t('dt_info_empty')) ?>",
                infoFiltered: "<?= addslashes(t('dt_info_filtered')) ?>",
                zeroRecords: "<?= addslashes(t('dt_zero_records')) ?>",
                paginate: {
                    first: "<?= addslashes(t('dt_first')) ?>",
                    last: "<?= addslashes(t('dt_last')) ?>",
                    next: "<?= addslashes(t('dt_next')) ?>",
                    previous: "<?= addslashes(t('dt_previous')) ?>"
                }
            },
            drawCallback: function() {
                $('.dataTables_paginate .pagination').addClass('pagination-sm mb-0');
                $('.dataTables_length select').addClass('form-select form-select-sm d-inline-block w-auto');
                $('.dataTables_filter input').addClass('form-control form-control-sm d-inline-block w-auto');

                // Render kartu mobile secara otomatis
                try {
                    const api = this.api();
                    allFilteredUsers = api.rows({
                        search: 'applied'
                    }).data().toArray();
                    renderMobileCards();
                } catch (e) {
                    console.error('Error rendering mobile user cards:', e);
                }
            }
        });
    }

    function renderMobileCards() {
        const container = document.getElementById('userCardsMobile');
        const loadMoreWrapper = document.getElementById('userCardsMobileLoadMore');
        const loadMoreText = document.getElementById('userLoadMoreText');
        if (!container) return;

        if (!allFilteredUsers || allFilteredUsers.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-secondary">
                    <i class="ti ti-users-off fs-1 d-block mb-2 text-muted"></i>
                    <span><?= addslashes(t('dt_zero_records')) ?></span>
                </div>
            `;
            if (loadMoreWrapper) loadMoreWrapper.classList.add('d-none');
            return;
        }

        const visibleItems = allFilteredUsers.slice(0, mobileUserLimit);
        let html = '<div class="d-flex flex-column gap-2">';
        visibleItems.forEach(row => {
            const initial = (row.full_name || 'U').charAt(0).toUpperCase();
            let avatarHtml = `<div class="avatar avatar-sm bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.9rem;">${escapeHtml(initial)}</div>`;
            if (row.avatar) {
                avatarHtml = `<div class="avatar avatar-sm rounded-circle overflow-hidden flex-shrink-0 border" style="width: 38px; height: 38px;"><img src="<?= base_url('uploads/avatars/') ?>${encodeURIComponent(row.avatar)}" class="w-100 h-100 object-fit-cover"></div>`;
            }

            const isActive = (row.is_active === true || row.is_active === 't' || row.is_active === 1 || row.is_active === '1');
            const statusBadge = isActive ?
                `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.7rem;"><i class="ti ti-check me-1"></i>${escapeHtml(<?= jt('status_active', 'Aktif') ?>)}</span>` :
                `<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.7rem;"><i class="ti ti-x me-1"></i>${escapeHtml(<?= jt('status_inactive', 'Nonaktif') ?>)}</span>`;

            const rid = parseInt(row.role, 10);
            const rLabel = escapeHtml((userRoleNameMap[rid] || 'EMPLOYEE').toUpperCase());
            let roleBadge = `<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size:0.65rem;">${rLabel}</span>`;
            if (rid === 1) {
                roleBadge = `<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:0.65rem;">${rLabel}</span>`;
            } else if (rid === 3) {
                roleBadge = `<span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.65rem;">${rLabel}</span>`;
            }

            const dept = row.department_name || row.department || '-';
            const pos = row.position_name || '-';
            const nik = row.employee_id ? `<span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size:0.65rem;">${escapeHtml(row.employee_id)}</span>` : '';

            const toggleTitle = isActive ? '<?= t('btn_deactivate') ?>' : '<?= t('btn_activate') ?>';
            const toggleClass = isActive ? 'btn-outline-danger' : 'btn-outline-success';
            const toggleIcon = isActive ? 'ti-toggle-right' : 'ti-toggle-left';
            const targetIsSuper = (rid === 1);
            const allowUpdate = canUpdateUser && (actorIsSuperadmin || !targetIsSuper);
            const allowDelete = canDeleteUser && (actorIsSuperadmin || !targetIsSuper);

            html += `
                <div class="card border rounded-3 p-3 shadow-xs">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            ${avatarHtml}
                            <div>
                                <div class="fw-bold text-dark text-break" style="font-size: 0.95rem;">${escapeHtml(row.full_name)}</div>
                                <div class="text-secondary small font-monospace">${escapeHtml(row.username)}</div>
                            </div>
                        </div>
                        <div>${statusBadge}</div>
                    </div>
                    <div class="text-secondary small mb-2 d-flex flex-wrap gap-1 align-items-center">
                        ${nik}
                        <span><i class="ti ti-mail me-1"></i>${escapeHtml(row.email)}</span>
                    </div>
                    <div class="d-flex flex-wrap gap-1 align-items-center mb-3">
                        ${roleBadge}
                        <span class="badge bg-light text-dark border" style="font-size:0.65rem;"><i class="ti ti-building me-1"></i>${escapeHtml(dept)}</span>
                        <span class="badge bg-light text-dark border" style="font-size:0.65rem;"><i class="ti ti-briefcase me-1"></i>${escapeHtml(pos)}</span>
                    </div>
                    ${(allowUpdate || allowDelete) ? `
                    <div class="d-flex justify-content-end gap-1 pt-2 border-top">
                        ${allowUpdate ? `
                        <button type="button" class="btn btn-outline-primary btn-sm py-1 px-3 d-inline-flex align-items-center gap-1" onclick="openEditUserModal(${row.id})">
                            <i class="ti ti-edit"></i>
                            <span>${escapeHtml(<?= jt('btn_edit', 'Ubah') ?>)}</span>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" title="${escapeHtml(<?= jt('reset_password', 'Reset Password') ?>)}" onclick="openResetPasswordModal(${row.id})">
                            <i class="ti ti-key"></i>
                        </button>` : ''}
                        ${allowDelete ? `
                        <button type="button" class="btn ${toggleClass} btn-sm py-1 px-2" title="${toggleTitle}" onclick="toggleUserStatus(${row.id})">
                            <i class="ti ${toggleIcon}"></i>
                        </button>` : ''}
                    </div>` : ''}
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;

        // Tampilkan atau sembunyikan tombol Muat Lebih Banyak
        if (loadMoreWrapper && loadMoreText) {
            if (allFilteredUsers.length > mobileUserLimit) {
                loadMoreWrapper.classList.remove('d-none');
                loadMoreText.textContent = `${<?= jt('load_more', 'Muat Lebih Banyak') ?>} (${visibleItems.length} / ${allFilteredUsers.length})`;
            } else {
                loadMoreWrapper.classList.add('d-none');
            }
        }
    }

    function onUserFilterChanged() {
        mobileUserLimit = 20;
        if (usersTable) {
            usersTable.ajax.reload();
        }
    }

    function resetUserFilters() {
        document.getElementById('filterDept').value = '';
        document.getElementById('filterPos').value = '';
        document.getElementById('filterRole').value = '';
        clearMobileUserSearch();
        if (usersTable) {
            usersTable.search('').ajax.reload();
        }
    }

    function openCreateUserModal() {
        document.getElementById('userForm').reset();
        document.getElementById('userId').value = '';
        document.getElementById('userEmployeeId').value = '';
        document.getElementById('userPhone').value = '';
        document.getElementById('userBranchId').value = '';
        document.getElementById('userActive').checked = true;
        document.getElementById('userPassword').required = true;
        document.getElementById('labelUserPassword').innerHTML = 'Password <span class="text-danger">*</span>';
        document.getElementById('userPasswordHelp').textContent = '<?= t('pass_note_min') ?>';
        document.getElementById('userModalLabel').textContent = '<?= t('users_btn_add') ?>';

        const modal = new bootstrap.Modal(document.getElementById('userModal'));
        modal.show();
    }

    function openEditUserModal(id) {
        const rowData = usersTable.rows().data().toArray().find(r => parseInt(r.id) === parseInt(id));
        if (!rowData) return;

        document.getElementById('userId').value = rowData.id;
        document.getElementById('userFullName').value = rowData.full_name || '';
        document.getElementById('userEmail').value = rowData.email || '';
        document.getElementById('userUsername').value = rowData.username || '';
        document.getElementById('userEmployeeId').value = rowData.employee_id || '';
        document.getElementById('userPhone').value = rowData.phone || '';
        document.getElementById('userBranchId').value = rowData.branch_id || '';
        document.getElementById('userPassword').value = '';
        document.getElementById('userPassword').required = false;
        document.getElementById('labelUserPassword').innerHTML = 'Password (<?= t('note_pass_blank') ?>)';
        document.getElementById('userPasswordHelp').textContent = '<?= t('note_pass_edit') ?>';
        document.getElementById('userDepartmentId').value = rowData.department_id || '';
        document.getElementById('userPositionId').value = rowData.position_id || '';

        document.getElementById('userRole').value = String(rowData.role || 2);

        document.getElementById('userActive').checked = (rowData.is_active === true || rowData.is_active === 't' || rowData.is_active === 1 || rowData.is_active === '1');
        document.getElementById('userModalLabel').textContent = '<?= t('users_edit_title') ?>';

        const modal = new bootstrap.Modal(document.getElementById('userModal'));
        modal.show();
    }

    function submitUserForm(event) {
        event.preventDefault();
        const form = document.getElementById('userForm');
        const btn = document.getElementById('btnSubmitUser');
        const formData = new FormData(form);

        formData.append(csrfTokenName, csrfHash);

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span><?= t('saving') ?>';

        fetch('<?= site_url("master/user/save") ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = '<?= t('save_user') ?>';

                if (res.status === 'success') {
                    const modalEl = document.getElementById('userModal');
                    const modalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (modalInstance) modalInstance.hide();

                    usersTable.ajax.reload(null, false);

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message,
                        showConfirmButton: false,
                        timer: 2000
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('failed_save') ?>',
                        text: res.message
                    });
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<?= t('save_user') ?>';
                console.error('Error saving user:', err);
                Swal.fire({
                    icon: 'error',
                    title: '<?= t('network_error') ?>',
                    text: "<?= t('failed_connection') ?>"
                });
            });
    }

    function toggleUserStatus(id) {
        const rowData = usersTable.rows().data().toArray().find(r => parseInt(r.id) === parseInt(id));
        if (!rowData) return;
        const currentStatus = (rowData.is_active === true || rowData.is_active === 't' || rowData.is_active === 1 || rowData.is_active === '1');
        const name = rowData.full_name;
        const actionText = currentStatus ? '<?= t('branch_confirmation_disable') ?>' : '<?= t('branch_confirmation_enable') ?>';
        let notes = '<?= t('account_confirmation') ?>';
        let rawText1 = notes.replace("_____", actionText);
        let usednotes = rawText1.replace("___", name);

        Swal.fire({
            title: '<?= t('chage_status_title') ?>',
            text: usednotes,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: currentStatus ? '#ef4444' : '#10b981',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<?= t('yes') ?>',
            cancelButtonText: '<?= t('btn_cancel') ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('<?= site_url("master/user/toggle/") ?>' + id, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: encodeURIComponent(csrfTokenName) + '=' + encodeURIComponent(csrfHash)
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') {
                            usersTable.ajax.reload(null, false);
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: res.message,
                                showConfirmButton: false,
                                timer: 2000
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: '<?= t('failed') ?>',
                                text: res.message
                            });
                        }
                    })
                    .catch(err => console.error('Error toggling user:', err));
            }
        });
    }

    function openResetPasswordModal(id) {
        const rowData = usersTable.rows().data().toArray().find(r => parseInt(r.id) === parseInt(id));
        if (!rowData) return;

        document.getElementById('resetPasswordForm').reset();
        document.getElementById('resetUserId').value = id;
        document.getElementById('resetUserTargetName').textContent = rowData.full_name || '-';
        document.getElementById('resetUserTargetUsername').textContent = rowData.username || '-';

        const modal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));
        modal.show();
    }

    function submitResetPassword(event) {
        event.preventDefault();
        const form = document.getElementById('resetPasswordForm');
        const btn = document.getElementById('btnSubmitReset');
        const formData = new FormData(form);

        formData.append(csrfTokenName, csrfHash);

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mereset...';

        fetch('<?= site_url("master/user/reset-password") ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = '<?= t('reset_password') ?>';

                if (res.status === 'success') {
                    const modalEl = document.getElementById('resetPasswordModal');
                    const modalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (modalInstance) modalInstance.hide();

                    Swal.fire({
                        icon: 'success',
                        title: '<?= t('password_reset_succes') ?>',
                        text: res.message,
                        confirmButtonColor: '#1e3a8a'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('password_reset_failed') ?>',
                        text: res.message
                    });
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<?= t('reset_password') ?>';
                console.error('Error resetting password:', err);
                Swal.fire({
                    icon: 'error',
                    title: '<?= t('system_fail') ?>',
                    text: "<?= t('failed_connection') ?>",
                });
            });
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }
</script>

<?= $this->endSection() ?>