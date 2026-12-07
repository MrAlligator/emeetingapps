<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
    /* Styling responsif mobile untuk halaman master cabang */
    @media (max-width: 767.98px) {
        .desktop-table-view {
            display: none !important;
        }

        #branchCardsMobileWrapper {
            display: block !important;
        }

        /* Sembunyikan kontrol bawaan DataTables desktop di mobile */
        .dataTables_wrapper .row:first-child,
        .dataTables_wrapper .row:last-child {
            display: none !important;
        }
    }

    @media (min-width: 768px) {
        .desktop-table-view {
            display: block !important;
        }

        #branchCardsMobileWrapper {
            display: none !important;
        }
    }
</style>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1"><?= t('branches_title') ?></h1>
        <p class="text-secondary mb-0 small"><?= t('branches_desc') ?></p>
    </div>
    <div>
        <?php if (can_access_action('create', 'master/branch')): ?>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 px-3 rounded-pill shadow-xs w-100 w-sm-auto justify-content-center" style="min-height: 38px;" onclick="openCreateBranchModal()">
                <i class="ti ti-plus fs-5"></i>
                <span><?= t('branches_btn_add') ?></span>
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card border shadow-xs rounded-3">
    <div class="card-body p-3 p-md-4">
        <!-- Desktop Table View -->
        <div class="table-responsive desktop-table-view">
            <table id="branchesTable" class="table table-hover align-middle mb-0 w-100">
                <thead class="table-light text-secondary" style="font-size: 0.8rem; letter-spacing: 0.02em;">
                    <tr>
                        <th class="ps-3" style="width: 15%;"><?= t('col_branch_code') ?></th>
                        <th style="width: 25%;"><?= t('col_branch_name') ?></th>
                        <th style="width: 20%;"><?= t('col_city') ?></th>
                        <th style="width: 20%;"><?= t('col_address') ?></th>
                        <th style="width: 10%;"><?= t('col_status') ?></th>
                        <th class="text-end pe-3" style="width: 10%;"><?= t('col_actions') ?></th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.875rem;">
                    <!-- Data populated asynchronously via DataTables AJAX -->
                </tbody>
            </table>
        </div>

        <!-- Mobile Touch Cards View Wrapper -->
        <div id="branchCardsMobileWrapper" class="d-none">
            <!-- Mobile App-Style Search Bar -->
            <div class="mobile-search-bar mb-3">
                <div class="input-group shadow-xs rounded-3 overflow-hidden">
                    <span class="input-group-text bg-white border-end-0 text-secondary ps-3">
                        <i class="ti ti-search fs-5"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 border-end-0 ps-1" id="mobileSearchBranchInput" placeholder="<?= esc(t('branches_mobile_search_placeholder', 'Cari cabang, kota, kode, alamat...')) ?>" autocomplete="off">
                    <button class="btn btn-white border-start-0 text-secondary d-none" type="button" id="mobileSearchBranchClear" onclick="clearMobileBranchSearch()">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
            </div>

            <!-- Cards Container -->
            <div id="branchCardsMobile"></div>

            <!-- Load More Container -->
            <div id="branchCardsMobileLoadMore" class="text-center mt-3 pt-2 d-none">
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-4 py-2 w-100 shadow-xs" onclick="loadMoreMobileBranches()">
                    <i class="ti ti-chevron-down me-1"></i><span id="branchLoadMoreText"><?= t('load_more', 'Muat Lebih Banyak') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Kantor Cabang -->
<div class="modal fade" id="branchModal" tabindex="-1" aria-labelledby="branchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="branchForm" onsubmit="submitBranchForm(event)">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="branchId" value="">

                <div class="modal-header border-bottom py-3 px-4 bg-white">
                    <h5 class="modal-title fw-bold text-dark" id="branchModalLabel"><?= t('branches_btn_add') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="branchCode" class="form-label small fw-semibold text-dark"><?= t('col_branch_code') ?> <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace text-uppercase rounded-3" id="branchCode" name="code" required placeholder="<?= esc(t('branch_code_placeholder', 'Contoh: HQ-JKT')) ?>" maxlength="20">
                        </div>
                        <div class="col-md-7">
                            <label for="branchName" class="form-label small fw-semibold text-dark"><?= t('col_branch_name') ?> <span class="text-danger">*</span></label>
                            <input type="text" class="form-control rounded-3" id="branchName" name="name" required placeholder="<?= esc(t('branch_name_placeholder', 'Contoh: Kantor Pusat Jakarta')) ?>">
                        </div>
                        <div class="col-12">
                            <label for="branchCity" class="form-label small fw-semibold text-dark"><?= t('col_city') ?></label>
                            <input type="text" class="form-control rounded-3" id="branchCity" name="city" placeholder="<?= esc(t('branch_city_placeholder', 'Contoh: Jakarta Selatan')) ?>">
                        </div>
                        <div class="col-12">
                            <label for="branchAddress" class="form-label small fw-semibold text-dark"><?= t('col_address') ?></label>
                            <textarea class="form-control rounded-3" id="branchAddress" name="address" rows="3" placeholder="<?= esc(t('branch_address_placeholder', 'Alamat gedung / jalan / nomor kantor cabang...')) ?>"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch pt-1">
                                <input class="form-check-input" type="checkbox" role="switch" id="branchActive" name="is_active" value="1" checked>
                                <label class="form-check-label small fw-medium" for="branchActive"><?= t('status_active') ?></label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light bg-opacity-50 py-3 px-4">
                    <button type="button" class="btn btn-sm btn-light border text-secondary rounded-pill px-3 py-1" data-bs-dismiss="modal"><?= t('btn_cancel') ?></button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 py-1 shadow-xs" id="btnSubmitBranch"><?= t('btn_save') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    let branchesTable;
    let mobileBranchLimit = 20;
    let allFilteredBranches = [];

    document.addEventListener('DOMContentLoaded', function() {
        initBranchesTable();

        const searchInput = document.getElementById('mobileSearchBranchInput');
        const clearBtn = document.getElementById('mobileSearchBranchClear');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const val = this.value;
                if (clearBtn) {
                    if (val.length > 0) clearBtn.classList.remove('d-none');
                    else clearBtn.classList.add('d-none');
                }
                mobileBranchLimit = 20;
                if (branchesTable) {
                    branchesTable.search(val).draw();
                }
            });
        }
    });

    function clearMobileBranchSearch() {
        const input = document.getElementById('mobileSearchBranchInput');
        const clearBtn = document.getElementById('mobileSearchBranchClear');
        if (input) {
            input.value = '';
            if (clearBtn) clearBtn.classList.add('d-none');
            mobileBranchLimit = 20;
            if (branchesTable) {
                branchesTable.search('').draw();
            }
        }
    }

    function loadMoreMobileBranches() {
        mobileBranchLimit += 20;
        renderMobileBranchCards();
    }

    function initBranchesTable() {
        branchesTable = $('#branchesTable').DataTable({
            processing: true,
            serverSide: false,
            ajax: {
                url: '<?= site_url("master/branch/get-data") ?>',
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
                        const count = parseInt(row.room_count || 0);
                        return `<div>
                            <div class="fw-semibold text-dark">${escapeHtml(row.name)}</div>
                            <small class="text-secondary" style="font-size:0.75rem;"><i class="ti ti-door me-1"></i>${count} <?= t('rooms_active') ?></small>
                        </div>`;
                    }
                },
                {
                    data: 'city',
                    render: function(data) {
                        return data ? `<span class="text-secondary small"><i class="ti ti-map-pin me-1 text-danger"></i>${escapeHtml(data)}</span>` : '<span class="text-muted small fst-italic">-</span>';
                    }
                },
                {
                    data: 'address',
                    render: function(data) {
                        return data ? `<span class="text-secondary small">${escapeHtml(data)}</span>` : '<span class="text-muted small fst-italic">-</span>';
                    }
                },
                {
                    data: 'is_active',
                    render: function(data) {
                        const isActive = (data === 't' || data === true || data === 1 || data === '1');
                        if (isActive) {
                            return `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.75rem;">
                                <i class="ti ti-check me-1"></i><?= t('status_active') ?>
                            </span>`;
                        } else {
                            return `<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1" style="font-size: 0.75rem;">
                                <i class="ti ti-x me-1"></i><?= t('status_inactive') ?>
                            </span>`;
                        }
                    }
                },
                {
                    data: null,
                    className: 'text-end pe-3',
                    orderable: false,
                    render: function(data, type, row) {
                        const canUpdate = <?= can_access_action('update', 'master/branch') ? 'true' : 'false' ?>;
                        const canDelete = <?= can_access_action('delete', 'master/branch') ? 'true' : 'false' ?>;
                        const isActive = (row.is_active === 't' || row.is_active === true || row.is_active === 1 || row.is_active === '1');
                        const toggleTitle = isActive ? '<?= t('branch_deac_title') ?>' : '<?= t('branch_actv_title') ?>';
                        const toggleClass = isActive ? 'btn-outline-danger' : 'btn-outline-success';
                        const toggleIcon = isActive ? 'ti-toggle-right' : 'ti-toggle-left';

                        const btns = [];
                        if (canUpdate) {
                            btns.push(`<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2.5 rounded-pill d-inline-flex align-items-center gap-1" title="<?= t('branch_edit_title') ?>" onclick="openEditBranchModal(${row.id})" style="font-size: 0.775rem;">
                                <i class="ti ti-edit"></i> <?= t('edit') ?>
                            </button>`);
                        }
                        if (canDelete) {
                            btns.push(`<button type="button" class="btn ${toggleClass} btn-sm py-1 px-2.5 rounded-pill d-inline-flex align-items-center gap-1" title="${toggleTitle}" onclick="toggleBranchStatus(${row.id})" style="font-size: 0.775rem;">
                                <i class="ti ${toggleIcon}"></i>
                            </button>`);
                        }
                        return btns.length ? `<div class="d-inline-flex gap-1">${btns.join('')}</div>` : '<span class="text-muted small">-</span>';
                    }
                }
            ],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "<?= addslashes(t('branches_search')) ?>",
                lengthMenu: "<?= addslashes(t('dt_length_menu')) ?>",
                info: "<?= addslashes(t('dt_info')) ?>",
                infoEmpty: "<?= addslashes(t('dt_info_empty')) ?>",
                infoFiltered: "<?= addslashes(t('dt_info_filtered')) ?>",
                zeroRecords: "<?= addslashes(t('no_branches_found')) ?>",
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
                    allFilteredBranches = api.rows({ search: 'applied' }).data().toArray();
                    renderMobileBranchCards();
                } catch (e) {
                    console.error('Error rendering mobile branch cards:', e);
                }
            }
        });
    }

    function renderMobileBranchCards() {
        const container = document.getElementById('branchCardsMobile');
        const loadMoreWrapper = document.getElementById('branchCardsMobileLoadMore');
        const loadMoreText = document.getElementById('branchLoadMoreText');
        if (!container) return;

        if (!allFilteredBranches || allFilteredBranches.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 bg-light bg-opacity-50 border rounded-3 text-muted">
                    <i class="ti ti-building-off fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <h6 class="fw-bold text-dark mb-1"><?= addslashes(t('no_branches_found')) ?></h6>
                    <p class="small text-secondary mb-0">${escapeHtml(<?= jt('branches_table_notes', 'Belum ada kantor cabang yang sesuai dengan pencarian.') ?>)}</p>
                </div>
            `;
            if (loadMoreWrapper) loadMoreWrapper.classList.add('d-none');
            return;
        }

        const visibleItems = allFilteredBranches.slice(0, mobileBranchLimit);
        let html = '';
        visibleItems.forEach(b => {
            const isActive = (b.is_active === 't' || b.is_active === true || b.is_active === 1 || b.is_active === '1');
            const toggleTitle = isActive ? '<?= t('branch_deac_title') ?>' : '<?= t('branch_actv_title') ?>';
            const toggleClass = isActive ? 'btn-outline-danger' : 'btn-outline-success';
            const toggleIcon = isActive ? 'ti-toggle-right' : 'ti-toggle-left';
            const count = parseInt(b.room_count || 0);

            let statusBadge = isActive ?
                `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.725rem;"><i class="ti ti-check me-1"></i><?= t('status_active') ?></span>` :
                `<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1" style="font-size: 0.725rem;"><i class="ti ti-x me-1"></i><?= t('status_inactive') ?></span>`;

            html += `
                <div class="card border shadow-xs mb-3 rounded-3 overflow-hidden bg-white">
                    <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center gap-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2.5 py-1 rounded-2" style="font-size: 0.775rem;">
                            <i class="ti ti-tag me-1"></i>${escapeHtml(b.code || '-')}
                        </span>
                        <div>
                            ${statusBadge}
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <h6 class="fw-bold text-dark mb-1 fs-6">${escapeHtml(b.name || '-')}</h6>
                        <div class="text-secondary small mb-2.5" style="font-size: 0.785rem;">
                            <i class="ti ti-door me-1 text-primary"></i><strong>${count}</strong> <?= t('rooms_active') ?>
                        </div>

                        <div class="d-flex flex-column gap-1.5 pt-2 border-top border-light-subtle">
                            <div class="d-flex align-items-center gap-1.5 small text-secondary">
                                <i class="ti ti-map-pin text-danger flex-shrink-0"></i>
                                <span>${escapeHtml(<?= jt('col_city', 'Kota') ?>)}: <strong class="text-dark">${escapeHtml(b.city || '-')}</strong></span>
                            </div>
                            <div class="d-flex align-items-start gap-1.5 small text-secondary">
                                <i class="ti ti-building text-secondary flex-shrink-0 mt-0.5"></i>
                                <span class="text-truncate-2" style="line-height: 1.4;">${escapeHtml(b.address || '-')}</span>
                            </div>
                        </div>
                    </div>
                    ${(<?= can_access_action('update', 'master/branch') || can_access_action('delete', 'master/branch') ? 'true' : 'false' ?>) ? `
                    <div class="card-footer bg-light bg-opacity-50 border-top py-2 px-3 d-flex gap-2">
                        ${(<?= can_access_action('delete', 'master/branch') ? 'true' : 'false' ?>) ? `<button type="button" class="btn ${toggleClass} btn-sm rounded-pill flex-fill py-1.5 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" onclick="toggleBranchStatus(${b.id})" style="font-size: 0.785rem;">
                            <i class="ti ${toggleIcon}"></i> <span>${toggleTitle}</span>
                        </button>` : ''}
                        ${(<?= can_access_action('update', 'master/branch') ? 'true' : 'false' ?>) ? `<button type="button" class="btn btn-outline-primary btn-sm rounded-pill flex-fill py-1.5 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" onclick="openEditBranchModal(${b.id})" style="font-size: 0.785rem;">
                            <i class="ti ti-edit"></i> <span><?= t('edit') ?></span>
                        </button>` : ''}
                    </div>` : ''}
                </div>
            `;
        });

        container.innerHTML = html;

        // Tampilkan atau sembunyikan tombol Muat Lebih Banyak
        if (loadMoreWrapper && loadMoreText) {
            if (allFilteredBranches.length > mobileBranchLimit) {
                loadMoreWrapper.classList.remove('d-none');
                loadMoreText.textContent = `${<?= jt('load_more', 'Muat Lebih Banyak') ?>} (${visibleItems.length} / ${allFilteredBranches.length})`;
            } else {
                loadMoreWrapper.classList.add('d-none');
            }
        }
    }

    function openCreateBranchModal() {
        document.getElementById('branchForm').reset();
        document.getElementById('branchId').value = '';
        document.getElementById('branchActive').checked = true;
        document.getElementById('branchModalLabel').textContent = '<?= t('branches_btn_add') ?>';

        const modal = new bootstrap.Modal(document.getElementById('branchModal'));
        modal.show();
    }

    function openEditBranchModal(id) {
        const rowData = branchesTable.rows().data().toArray().find(r => parseInt(r.id) === parseInt(id));
        if (!rowData) return;

        document.getElementById('branchId').value = rowData.id;
        document.getElementById('branchCode').value = rowData.code || '';
        document.getElementById('branchName').value = rowData.name || '';
        document.getElementById('branchCity').value = rowData.city || '';
        document.getElementById('branchAddress').value = rowData.address || '';
        document.getElementById('branchActive').checked = (rowData.is_active === 't' || rowData.is_active === true || rowData.is_active === 1 || rowData.is_active === '1');
        document.getElementById('branchModalLabel').textContent = '<?= t('branch_edit_title') ?>';

        const modal = new bootstrap.Modal(document.getElementById('branchModal'));
        modal.show();
    }

    function submitBranchForm(event) {
        event.preventDefault();
        const btn = document.getElementById('btnSubmitBranch');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> <?= t('saving') ?>';

        const form = document.getElementById('branchForm');
        const formData = new FormData(form);

        fetch('<?= site_url("master/branch/save") ?>', {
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
                btn.innerHTML = '<?= t('save_branch') ?>';

                if (status === 200 && body.status === 'success') {
                    const modalEl = document.getElementById('branchModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();

                    Swal.fire({
                        icon: 'success',
                        title: '<?= t('success') ?>',
                        text: body.message,
                        timer: 1500,
                        showConfirmButton: false
                    });

                    branchesTable.ajax.reload(null, false);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('failed') ?>',
                        text: body.message
                    });
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<?= t('btn_save') ?>';
                Swal.fire({
                    icon: 'error',
                    title: '<?= t('network_error') ?>',
                    text: "<?= t('failed_connection') ?>"
                });
            });
    }

    function toggleBranchStatus(id) {
        const rowData = branchesTable.rows().data().toArray().find(r => parseInt(r.id) === parseInt(id));
        const isActive = rowData && (rowData.is_active === 't' || rowData.is_active === true || rowData.is_active === 1 || rowData.is_active === '1');
        const actionText = isActive ? '<?= t('branch_confirmation_disable') ?>' : '<?= t('branch_confirmation_enable') ?>';
        let rawTitle = '<?= t('branch_confirmation') ?>';
        let useTitle = rawTitle.replace("_____", actionText);

        Swal.fire({
            title: useTitle,
            text: isActive ? "<?= t('branch_confnotes_disable') ?>" : "<?= t('branch_confnotes_enable') ?>",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: isActive ? '#dc2626' : '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: `<?= t('yes') ?>, ${actionText}!`,
            cancelButtonText: '<?= t('cancel') ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                const fd = new FormData();
                fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

                fetch(`<?= site_url("master/branch/toggle") ?>/${id}`, {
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
                                title: '<?= t('status_updated') ?>',
                                text: body.message,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            branchesTable.ajax.reload(null, false);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: <?= jt('failed', 'Gagal') ?>,
                                text: body.message
                            });
                        }
                    })
                    .catch(err => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: "<?= t('failed_connection') ?>"
                        });
                    });
            }
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
</script>

<?= $this->endSection() ?>