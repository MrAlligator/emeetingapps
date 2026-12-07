<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
    /* Styling responsif mobile untuk halaman master divisi */
    @media (max-width: 767.98px) {
        .desktop-table-view {
            display: none !important;
        }

        #divisionCardsMobileWrapper {
            display: block !important;
        }

        /* Sembunyikan kontrol bawaan DataTables desktop di mobile */
        .dataTables_wrapper .row:first-child,
        .dataTables_wrapper .row:last-child {
            display: none !important;
        }

        /* Perbaikan scroll modal di browser Chrome Android */
        #deptModal .modal-dialog-scrollable {
            max-height: calc(100dvh - 1.5rem);
            margin: 0.75rem auto;
        }

        #deptModal .modal-dialog-scrollable form.modal-content {
            max-height: calc(100dvh - 1.5rem);
        }

        #deptModal .modal-body {
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            padding: 1rem !important;
        }
    }

    @media (min-width: 768px) {
        .desktop-table-view {
            display: block !important;
        }

        #divisionCardsMobileWrapper {
            display: none !important;
        }
    }
</style>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1"><?= t('departments_title', 'Master Divisi / Departemen') ?></h1>
        <p class="text-secondary mb-0 small"><?= t('departments_desc', 'Kelola daftar divisi dan departemen operasional perusahaan') ?></p>
    </div>
    <div>
        <?php if (can_access_action('create', 'master/division')): ?>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 px-3 rounded-pill shadow-xs w-100 w-sm-auto justify-content-center" style="min-height: 38px;" onclick="openCreateDeptModal()">
                <i class="ti ti-plus fs-5"></i>
                <span><?= t('departments_btn_add', 'Tambah Divisi') ?></span>
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card border shadow-xs rounded-3">
    <div class="card-body p-3 p-md-4">
        <!-- Desktop Table View -->
        <div class="table-responsive desktop-table-view">
            <table id="departmentsTable" class="table table-hover align-middle mb-0 w-100">
                <thead class="table-light text-secondary" style="font-size: 0.8rem; letter-spacing: 0.02em;">
                    <tr>
                        <th class="ps-3" style="width: 15%;"><?= t('col_dept_code', 'Kode Divisi') ?></th>
                        <th style="width: 30%;"><?= t('col_dept_name', 'Nama Divisi') ?></th>
                        <th style="width: 25%;"><?= t('col_description', 'Deskripsi') ?></th>
                        <th style="width: 15%;"><?= t('col_status', 'Status') ?></th>
                        <th class="text-end pe-3" style="width: 15%;"><?= t('col_actions', 'Aksi') ?></th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.875rem;">
                    <!-- Data populated asynchronously via DataTables AJAX -->
                </tbody>
            </table>
        </div>

        <!-- Mobile Touch Cards View Wrapper -->
        <div id="divisionCardsMobileWrapper" class="d-none">
            <!-- Mobile App-Style Search Bar -->
            <div class="mobile-search-bar mb-3">
                <div class="input-group shadow-xs rounded-3 overflow-hidden">
                    <span class="input-group-text bg-white border-end-0 text-secondary ps-3">
                        <i class="ti ti-search fs-5"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 border-end-0 ps-1" id="mobileSearchDivisionInput" placeholder="<?= esc(t('division_mobile_search_placeholder', 'Cari divisi, kode, atau deskripsi...')) ?>" autocomplete="off">
                    <button class="btn btn-white border-start-0 text-secondary d-none" type="button" id="mobileSearchDivisionClear" onclick="clearMobileDivisionSearch()">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
            </div>

            <!-- Cards Container -->
            <div id="divisionCardsMobile"></div>

            <!-- Load More Container -->
            <div id="divisionCardsMobileLoadMore" class="text-center mt-3 pt-2 d-none">
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-4 py-2 w-100 shadow-xs" onclick="loadMoreMobileDivisions()">
                    <i class="ti ti-chevron-down me-1"></i><span id="divisionLoadMoreText"><?= t('load_more', 'Muat Lebih Banyak') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Divisi (Dioptimalkan untuk Chrome Android) -->
<div class="modal fade" id="deptModal" tabindex="-1" aria-labelledby="deptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form id="deptForm" class="modal-content shadow rounded-4 border-0" onsubmit="submitDeptForm(event)">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="deptId" value="">

            <div class="modal-header border-bottom py-3 px-4 bg-white">
                <h5 class="modal-title fw-bold text-dark" id="deptModalLabel"><?= t('departments_btn_add', 'Tambah Divisi Baru') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="deptCode" class="form-label small fw-semibold text-dark"><?= t('col_dept_code', 'Kode Divisi') ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control font-monospace text-uppercase rounded-3" id="deptCode" name="code" required maxlength="20" placeholder="<?= esc(t('division_code_placeholder', 'Contoh: IT, HR, FIN')) ?>">
                    </div>
                    <div class="col-md-7">
                        <label for="deptName" class="form-label small fw-semibold text-dark"><?= t('col_dept_name', 'Nama Divisi') ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" id="deptName" name="name" required placeholder="<?= esc(t('division_name_placeholder', 'Contoh: Information Technology')) ?>">
                    </div>
                    <div class="col-12">
                        <label for="deptDesc" class="form-label small fw-semibold text-dark"><?= t('col_description', 'Deskripsi') ?></label>
                        <textarea class="form-control rounded-3" id="deptDesc" name="description" rows="3" placeholder="<?= esc(t('division_desc_placeholder', 'Deskripsi tugas dan fungsi divisi...')) ?>"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch pt-1">
                            <input class="form-check-input" type="checkbox" role="switch" id="deptActive" name="is_active" value="1" checked>
                            <label class="form-check-label small fw-medium" for="deptActive"><?= t('status_active', 'Status Aktif') ?></label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light bg-opacity-50 py-3 px-4">
                <button type="button" class="btn btn-sm btn-light border text-secondary rounded-pill px-3 py-1" data-bs-dismiss="modal"><?= t('btn_cancel', 'Batal') ?></button>
                <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 py-1 shadow-xs" id="btnSubmitDept"><?= t('btn_save', 'Simpan') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
    let departmentsTable;
    let mobileDivisionLimit = 20;
    let allFilteredDivisions = [];

    document.addEventListener('DOMContentLoaded', function() {
        initDepartmentsTable();

        const searchInput = document.getElementById('mobileSearchDivisionInput');
        const clearBtn = document.getElementById('mobileSearchDivisionClear');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const val = this.value;
                if (clearBtn) {
                    if (val.length > 0) clearBtn.classList.remove('d-none');
                    else clearBtn.classList.add('d-none');
                }
                mobileDivisionLimit = 20;
                if (departmentsTable) {
                    departmentsTable.search(val).draw();
                }
            });
        }
    });

    function clearMobileDivisionSearch() {
        const input = document.getElementById('mobileSearchDivisionInput');
        const clearBtn = document.getElementById('mobileSearchDivisionClear');
        if (input) {
            input.value = '';
            if (clearBtn) clearBtn.classList.add('d-none');
            mobileDivisionLimit = 20;
            if (departmentsTable) {
                departmentsTable.search('').draw();
            }
        }
    }

    function loadMoreMobileDivisions() {
        mobileDivisionLimit += 20;
        renderMobileDivisionCards();
    }

    function initDepartmentsTable() {
        departmentsTable = $('#departmentsTable').DataTable({
            processing: true,
            serverSide: false,
            ajax: {
                url: '<?= site_url("master/division/get-data") ?>',
                type: 'GET',
                dataSrc: function(json) {
                    return json.data || [];
                }
            },
            columns: [{
                    data: 'code',
                    className: 'ps-3',
                    render: function(data) {
                        return `<span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">${escapeHtml(data)}</span>`;
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        const count = parseInt(row.user_count || 0);
                        return `<div>
                            <div class="fw-semibold text-dark">${escapeHtml(row.name)}</div>
                            <small class="text-secondary" style="font-size:0.75rem;"><i class="ti ti-users me-1"></i>${count} <?= t('employee_regis') ?></small>
                        </div>`;
                    }
                },
                {
                    data: 'description',
                    render: function(data) {
                        return data ? `<span class="text-secondary small">${escapeHtml(data)}</span>` : '<span class="text-muted small fst-italic">-</span>';
                    }
                },
                {
                    data: 'is_active',
                    render: function(data) {
                        const isActive = (data === 't' || data === true || data === 1 || data === '1');
                        if (isActive) {
                            return `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.75rem;">
                                <i class="ti ti-check me-1"></i><?= t('status_active', 'Aktif') ?>
                            </span>`;
                        } else {
                            return `<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size: 0.75rem;">
                                <i class="ti ti-x me-1"></i><?= t('status_inactive', 'Nonaktif') ?>
                            </span>`;
                        }
                    }
                },
                {
                    data: null,
                    className: 'text-end pe-3',
                    orderable: false,
                    render: function(data, type, row) {
                        const canUpdate = <?= can_access_action('update', 'master/division') ? 'true' : 'false' ?>;
                        const canDelete = <?= can_access_action('delete', 'master/division') ? 'true' : 'false' ?>;
                        const isActive = (row.is_active === 't' || row.is_active === true || row.is_active === 1 || row.is_active === '1');
                        const toggleTitle = isActive ? '<?= t('btn_deactivate') ?>' : '<?= t('btn_activate') ?>';
                        const toggleClass = isActive ? 'btn-outline-danger' : 'btn-outline-success';
                        const toggleIcon = isActive ? 'ti-toggle-right' : 'ti-toggle-left';

                        const btns = [];
                        if (canUpdate) {
                            btns.push(`<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" title="${escapeHtml(<?= jt('division_edit_title', 'Ubah Divisi') ?>)}" onclick="openEditDeptModal(${row.id})">
                                <i class="ti ti-edit"></i> <?= t('btn_edit', 'Edit') ?>
                            </button>`);
                        }
                        if (canDelete) {
                            btns.push(`<button type="button" class="btn ${toggleClass} btn-sm py-1 px-2" title="${toggleTitle}" onclick="toggleDeptStatus(${row.id})">
                                <i class="ti ${toggleIcon}"></i>
                            </button>`);
                        }
                        return btns.length ? `<div class="d-inline-flex gap-1">${btns.join('')}</div>` : '<span class="text-muted small">-</span>';
                    }
                }
            ],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "<?= addslashes(t('division_search_placeholder', 'Cari divisi...')) ?>",
                lengthMenu: "<?= addslashes(t('dt_length_menu', 'Tampilkan _MENU_ data')) ?>",
                info: "<?= addslashes(t('dt_info', 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data')) ?>",
                infoEmpty: "<?= addslashes(t('dt_info_empty', 'Menampilkan 0 data')) ?>",
                infoFiltered: "<?= addslashes(t('dt_info_filtered', '(difilter dari _MAX_ total data)')) ?>",
                zeroRecords: "<?= addslashes(t('no_divisions_found', 'Tidak ada data divisi ditemukan')) ?>",
                paginate: {
                    first: "<?= addslashes(t('dt_first', 'Pertama')) ?>",
                    last: "<?= addslashes(t('dt_last', 'Terakhir')) ?>",
                    next: "<?= addslashes(t('dt_next', 'Selanjutnya')) ?>",
                    previous: "<?= addslashes(t('dt_previous', 'Sebelumnya')) ?>"
                }
            },
            drawCallback: function() {
                $('.dataTables_paginate .pagination').addClass('pagination-sm mb-0');
                $('.dataTables_length select').addClass('form-select form-select-sm d-inline-block w-auto');
                $('.dataTables_filter input').addClass('form-control form-control-sm d-inline-block w-auto');

                // Render kartu mobile secara otomatis
                try {
                    const api = this.api();
                    allFilteredDivisions = api.rows({ search: 'applied' }).data().toArray();
                    renderMobileDivisionCards();
                } catch (e) {
                    console.error('Error rendering mobile division cards:', e);
                }
            }
        });
    }

    function renderMobileDivisionCards() {
        const container = document.getElementById('divisionCardsMobile');
        const loadMoreWrapper = document.getElementById('divisionCardsMobileLoadMore');
        const loadMoreText = document.getElementById('divisionLoadMoreText');
        if (!container) return;

        if (!allFilteredDivisions || allFilteredDivisions.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 bg-light bg-opacity-50 border rounded-3 text-muted">
                    <i class="ti ti-building-off fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <h6 class="fw-bold text-dark mb-1"><?= addslashes(t('no_divisions_found', 'Tidak ada data divisi')) ?></h6>
                    <p class="small text-secondary mb-0"><?= t('divisions_table_notes') ?></p>
                </div>
            `;
            if (loadMoreWrapper) loadMoreWrapper.classList.add('d-none');
            return;
        }

        const visibleItems = allFilteredDivisions.slice(0, mobileDivisionLimit);
        let html = '';
        visibleItems.forEach(d => {
            const isActive = (d.is_active === 't' || d.is_active === true || d.is_active === 1 || d.is_active === '1');
            const toggleTitle = isActive ? '<?= t('btn_deactivate') ?>' : '<?= t('btn_activate') ?>';
            const toggleClass = isActive ? 'btn-outline-danger' : 'btn-outline-success';
            const toggleIcon = isActive ? 'ti-toggle-right' : 'ti-toggle-left';
            const count = parseInt(d.user_count || 0);

            let statusBadge = isActive ?
                `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.725rem;"><i class="ti ti-check me-1"></i><?= t('status_active', 'Aktif') ?></span>` :
                `<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1" style="font-size: 0.725rem;"><i class="ti ti-x me-1"></i><?= t('status_inactive', 'Nonaktif') ?></span>`;

            html += `
                <div class="card border shadow-xs mb-3 rounded-3 overflow-hidden bg-white">
                    <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center gap-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2.5 py-1 rounded-2" style="font-size: 0.775rem;">
                            <i class="ti ti-tag me-1"></i>${escapeHtml(d.code || '-')}
                        </span>
                        <div>
                            ${statusBadge}
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <h6 class="fw-bold text-dark mb-1 fs-6">${escapeHtml(d.name || '-')}</h6>
                        <div class="text-secondary small mb-2.5" style="font-size: 0.785rem;">
                            <i class="ti ti-users me-1 text-primary"></i><strong>${count}</strong> <?= t('employee_regis') ?>
                        </div>

                        <div class="pt-2 border-top border-light-subtle small text-secondary">
                            ${d.description ? escapeHtml(d.description) : '<span class="text-muted fst-italic"><?= t('no_description') ?></span>'}
                        </div>
                    </div>
                    ${(<?= can_access_action('update', 'master/division') || can_access_action('delete', 'master/division') ? 'true' : 'false' ?>) ? `
                    <div class="card-footer bg-light bg-opacity-50 border-top py-2 px-3 d-flex gap-2">
                        ${(<?= can_access_action('delete', 'master/division') ? 'true' : 'false' ?>) ? `<button type="button" class="btn ${toggleClass} btn-sm rounded-pill flex-fill py-1.5 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" onclick="toggleDeptStatus(${d.id})" style="font-size: 0.785rem;">
                            <i class="ti ${toggleIcon}"></i> <span>${toggleTitle}</span>
                        </button>` : ''}
                        ${(<?= can_access_action('update', 'master/division') ? 'true' : 'false' ?>) ? `<button type="button" class="btn btn-outline-primary btn-sm rounded-pill flex-fill py-1.5 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" onclick="openEditDeptModal(${d.id})" style="font-size: 0.785rem;">
                            <i class="ti ti-edit"></i> <span><?= t('btn_edit', 'Edit') ?></span>
                        </button>` : ''}
                    </div>` : ''}
                </div>
            `;
        });

        container.innerHTML = html;

        // Tampilkan atau sembunyikan tombol Muat Lebih Banyak
        if (loadMoreWrapper && loadMoreText) {
            if (allFilteredDivisions.length > mobileDivisionLimit) {
                loadMoreWrapper.classList.remove('d-none');
                loadMoreText.textContent = `${<?= jt('load_more', 'Muat Lebih Banyak') ?>} (${visibleItems.length} / ${allFilteredDivisions.length})`;
            } else {
                loadMoreWrapper.classList.add('d-none');
            }
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    function openCreateDeptModal() {
        document.getElementById('deptForm').reset();
        document.getElementById('deptId').value = '';
        document.getElementById('deptActive').checked = true;
        document.getElementById('deptModalLabel').textContent = '<?= t('departments_btn_add', 'Tambah Divisi Baru') ?>';

        const modal = new bootstrap.Modal(document.getElementById('deptModal'));
        modal.show();
    }

    function openEditDeptModal(id) {
        const rowData = departmentsTable.rows().data().toArray().find(r => parseInt(r.id) === parseInt(id));
        if (!rowData) return;

        document.getElementById('deptId').value = rowData.id;
        document.getElementById('deptCode').value = rowData.code || '';
        document.getElementById('deptName').value = rowData.name || '';
        document.getElementById('deptDesc').value = rowData.description || '';
        document.getElementById('deptActive').checked = (rowData.is_active === 't' || rowData.is_active === true || rowData.is_active === 1 || rowData.is_active === '1');
        document.getElementById('deptModalLabel').textContent = <?= jt('division_edit_title', 'Ubah Divisi') ?>;

        const modal = new bootstrap.Modal(document.getElementById('deptModal'));
        modal.show();
    }

    function submitDeptForm(event) {
        event.preventDefault();
        const btn = document.getElementById('btnSubmitDept');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> <?= t('saving', 'Menyimpan...') ?>';

        const form = document.getElementById('deptForm');
        const formData = new FormData(form);

        fetch('<?= site_url("master/division/save") ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json().then(data => ({
                status: response.status,
                body: data
            })))
            .then(({
                status,
                body
            }) => {
                btn.disabled = false;
                btn.innerHTML = '<?= t('btn_save', 'Simpan') ?>';

                if (status === 200 && body.status === 'success') {
                    const modalEl = document.getElementById('deptModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();

                    Swal.fire({
                        icon: 'success',
                        title: '<?= t('success', 'Berhasil') ?>',
                        text: body.message,
                        timer: 1500,
                        showConfirmButton: false
                    });

                    departmentsTable.ajax.reload(null, false);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('failed', 'Gagal') ?>',
                        text: body.message
                    });
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<?= t('btn_save', 'Simpan') ?>';
                Swal.fire({
                    icon: 'error',
                    title: '<?= t('network_error', 'Kesalahan Jaringan') ?>',
                    text: <?= jt('failed_connection', 'Gagal terhubung ke server.') ?>
                });
            });
    }

    function toggleDeptStatus(id) {
        const rowData = departmentsTable.rows().data().toArray().find(r => parseInt(r.id) === parseInt(id));
        const isActive = rowData && (rowData.is_active === 't' || rowData.is_active === true || rowData.is_active === 1 || rowData.is_active === '1');
        const actionText = isActive ? '<?= t('btn_deactivate') ?>' : '<?= t('btn_activate') ?>';
        let rawTitle = '<?= t('confirm_division') ?>';
        let useTitle = rawTitle.replace('_____', actionText);

        Swal.fire({
            title: useTitle,
            text: isActive ? "<?= t('alert_deac_conf_div') ?>" : "<?= t('alert_act_conf_div') ?>",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: isActive ? '#dc2626' : '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: `<?= t('yes') ?>, ${actionText}!`,
            cancelButtonText: '<?= t('btn_cancel') ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                const fd = new FormData();
                fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

                fetch(`<?= site_url("master/division/toggle") ?>/${id}`, {
                        method: 'POST',
                        body: fd,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => response.json().then(data => ({
                        status: response.status,
                        body: data
                    })))
                    .then(({
                        status,
                        body
                    }) => {
                        if (status === 200 && body.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: '<?= t('success', 'Berhasil') ?>',
                                text: body.message,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            departmentsTable.ajax.reload(null, false);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: '<?= t('failed', 'Gagal') ?>',
                                text: body.message
                            });
                        }
                    })
                    .catch(err => {
                        Swal.fire({
                            icon: 'error',
                            title: '<?= t('network_error', 'Kesalahan Jaringan') ?>',
                            text: <?= jt('failed_connection', 'Gagal terhubung ke server.') ?>
                        });
                    });
            }
        });
    }
</script>

<?= $this->endSection() ?>