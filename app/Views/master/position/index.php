<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
    /* Styling responsif mobile untuk halaman master jabatan */
    @media (max-width: 767.98px) {
        .desktop-table-view {
            display: none !important;
        }

        #positionCardsMobileWrapper {
            display: block !important;
        }

        /* Sembunyikan kontrol bawaan DataTables desktop di mobile */
        .dataTables_wrapper .row:first-child,
        .dataTables_wrapper .row:last-child {
            display: none !important;
        }

        /* Perbaikan scroll modal di browser Chrome Android */
        #positionModal .modal-dialog-scrollable {
            max-height: calc(100dvh - 1.5rem);
            margin: 0.75rem auto;
        }

        #positionModal .modal-dialog-scrollable form.modal-content {
            max-height: calc(100dvh - 1.5rem);
        }

        #positionModal .modal-body {
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            padding: 1rem !important;
        }
    }

    @media (min-width: 768px) {
        .desktop-table-view {
            display: block !important;
        }

        #positionCardsMobileWrapper {
            display: none !important;
        }
    }
</style>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1"><?= t('positions_title', 'Master Jabatan / Posisi') ?></h1>
        <p class="text-secondary mb-0 small"><?= t('positions_desc', 'Kelola hierarki level dan data jabatan karyawan perusahaan') ?></p>
    </div>
    <div>
        <?php if (can_access_action('create', 'master/position')): ?>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 px-3 rounded-pill shadow-xs w-100 w-sm-auto justify-content-center" style="min-height: 38px;" onclick="openCreatePosModal()">
                <i class="ti ti-plus fs-5"></i>
                <span><?= t('positions_btn_add', 'Tambah Jabatan') ?></span>
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card border shadow-xs rounded-3">
    <div class="card-body p-3 p-md-4">
        <!-- Desktop Table View -->
        <div class="table-responsive desktop-table-view">
            <table id="positionsTable" class="table table-hover align-middle mb-0 w-100">
                <thead class="table-light text-secondary" style="font-size: 0.8rem; letter-spacing: 0.02em;">
                    <tr>
                        <th class="ps-3" style="width: 15%;"><?= t('col_level', 'Tingkat / Level') ?></th>
                        <th style="width: 30%;"><?= t('col_position_name', 'Nama Jabatan') ?></th>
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
        <div id="positionCardsMobileWrapper" class="d-none">
            <!-- Mobile App-Style Search Bar -->
            <div class="mobile-search-bar mb-3">
                <div class="input-group shadow-xs rounded-3 overflow-hidden">
                    <span class="input-group-text bg-white border-end-0 text-secondary ps-3">
                        <i class="ti ti-search fs-5"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 border-end-0 ps-1" id="mobileSearchPositionInput" placeholder="<?= esc(t('position_mobile_search_placeholder', 'Cari jabatan, level, deskripsi...')) ?>" autocomplete="off">
                    <button class="btn btn-white border-start-0 text-secondary d-none" type="button" id="mobileSearchPositionClear" onclick="clearMobilePositionSearch()">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
            </div>

            <!-- Cards Container -->
            <div id="positionCardsMobile"></div>

            <!-- Load More Container -->
            <div id="positionCardsMobileLoadMore" class="text-center mt-3 pt-2 d-none">
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-4 py-2 w-100 shadow-xs" onclick="loadMoreMobilePositions()">
                    <i class="ti ti-chevron-down me-1"></i><span id="positionLoadMoreText"><?= t('load_more', 'Muat Lebih Banyak') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Jabatan (Dioptimalkan untuk Chrome Android) -->
<div class="modal fade" id="positionModal" tabindex="-1" aria-labelledby="positionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form id="positionForm" class="modal-content shadow rounded-4 border-0" onsubmit="submitPositionForm(event)">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="posId" value="">

            <div class="modal-header border-bottom py-3 px-4 bg-white">
                <h5 class="modal-title fw-bold text-dark" id="positionModalLabel"><?= t('positions_btn_add', 'Tambah Jabatan Baru') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="posName" class="form-label small fw-semibold text-dark"><?= t('col_position_name', 'Nama Jabatan') ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" id="posName" name="name" required>
                    </div>
                    <div class="col-md-4">
                        <label for="posLevel" class="form-label small fw-semibold text-dark"><?= t('col_level', 'Level') ?> <span class="text-danger">*</span></label>
                        <select class="form-select rounded-3" id="posLevel" name="level" required>
                            <option value="1"><?= t('pos_level_1', 'Level 1 (Staff / Pelaksana)') ?></option>
                            <option value="2"><?= t('pos_level_2', 'Level 2 (Senior Staff)') ?></option>
                            <option value="3"><?= t('pos_level_3', 'Level 3 (Supervisor)') ?></option>
                            <option value="4"><?= t('pos_level_4', 'Level 4 (Assistant Manager)') ?></option>
                            <option value="5"><?= t('pos_level_5', 'Level 5 (Manager)') ?></option>
                            <option value="6"><?= t('pos_level_6', 'Level 6 (General Manager)') ?></option>
                            <option value="7"><?= t('pos_level_7', 'Level 7 (Direksi / Eksekutif)') ?></option>
                            <option value="8"><?= t('pos_level_8', 'Level 8 (Komisaris / VP)') ?></option>
                            <option value="9"><?= t('pos_level_9', 'Level 9 (C-Level)') ?></option>
                            <option value="10"><?= t('pos_level_10', 'Level 10 (Owner / Presiden)') ?></option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="posDesc" class="form-label small fw-semibold text-dark"><?= t('col_description', 'Deskripsi') ?></label>
                        <textarea class="form-control rounded-3" id="posDesc" name="description" rows="3" placeholder="<?= esc(t('position_desc_placeholder', 'Tanggung jawab umum atau uraian posisi jabatan...')) ?>"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch pt-1">
                            <input class="form-check-input" type="checkbox" role="switch" id="posActive" name="is_active" value="1" checked>
                            <label class="form-check-label small fw-medium" for="posActive"><?= t('status_active') ?></label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light bg-opacity-50 py-3 px-4">
                <button type="button" class="btn btn-sm btn-light border text-secondary rounded-pill px-3 py-1" data-bs-dismiss="modal"><?= t('btn_cancel', 'Batal') ?></button>
                <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 py-1 shadow-xs" id="btnSubmitPos"><?= t('btn_save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
    let positionsTable;
    let mobilePositionLimit = 20;
    let allFilteredPositions = [];

    document.addEventListener('DOMContentLoaded', function() {
        initPositionsTable();

        const searchInput = document.getElementById('mobileSearchPositionInput');
        const clearBtn = document.getElementById('mobileSearchPositionClear');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const val = this.value;
                if (clearBtn) {
                    if (val.length > 0) clearBtn.classList.remove('d-none');
                    else clearBtn.classList.add('d-none');
                }
                mobilePositionLimit = 20;
                if (positionsTable) {
                    positionsTable.search(val).draw();
                }
            });
        }
    });

    function clearMobilePositionSearch() {
        const input = document.getElementById('mobileSearchPositionInput');
        const clearBtn = document.getElementById('mobileSearchPositionClear');
        if (input) {
            input.value = '';
            if (clearBtn) clearBtn.classList.add('d-none');
            mobilePositionLimit = 20;
            if (positionsTable) {
                positionsTable.search('').draw();
            }
        }
    }

    function loadMoreMobilePositions() {
        mobilePositionLimit += 20;
        renderMobilePositionCards();
    }

    function initPositionsTable() {
        positionsTable = $('#positionsTable').DataTable({
            processing: true,
            serverSide: false,
            ajax: {
                url: '<?= site_url("master/position/get-data") ?>',
                type: 'GET',
                dataSrc: function(json) {
                    return json.data || [];
                }
            },
            columns: [{
                    data: 'level',
                    className: 'ps-3',
                    render: function(data) {
                        const lvl = parseInt(data || 1);
                        let badgeColor = 'bg-secondary-subtle text-secondary border-secondary-subtle';
                        if (lvl >= 7) badgeColor = 'bg-danger-subtle text-danger border-danger-subtle';
                        else if (lvl >= 5) badgeColor = 'bg-warning-subtle text-warning border-warning-subtle';
                        else if (lvl >= 3) badgeColor = 'bg-info-subtle text-info border-info-subtle';
                        else if (lvl >= 1) badgeColor = 'bg-primary-subtle text-primary border-primary-subtle';

                        return `<span class="badge ${badgeColor} border font-monospace px-2.5 py-1">Level ${lvl}</span>`;
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        const count = parseInt(row.user_count || 0);
                        return `<div>
                            <div class="fw-semibold text-dark">${escapeHtml(row.name)}</div>
                            <small class="text-secondary" style="font-size:0.75rem;"><i class="ti ti-users me-1"></i>${count} ${escapeHtml(<?= jt('position_holders_unit', 'karyawan memegang jabatan ini') ?>)}</small>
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
                        const canUpdate = <?= can_access_action('update', 'master/position') ? 'true' : 'false' ?>;
                        const canDelete = <?= can_access_action('delete', 'master/position') ? 'true' : 'false' ?>;
                        const isActive = (row.is_active === 't' || row.is_active === true || row.is_active === 1 || row.is_active === '1');
                        const toggleTitle = isActive ? <?= jt('btn_deactivate', 'Nonaktifkan') ?> : <?= jt('btn_activate', 'Aktifkan') ?>;
                        const toggleClass = isActive ? 'btn-outline-danger' : 'btn-outline-success';
                        const toggleIcon = isActive ? 'ti-toggle-right' : 'ti-toggle-left';

                        const btns = [];
                        if (canUpdate) {
                            btns.push(`<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" title="${escapeHtml(<?= jt('position_edit_title', 'Ubah Jabatan') ?>)}" onclick="openEditPosModal(${row.id})">
                                <i class="ti ti-edit"></i> <?= t('btn_edit', 'Edit') ?>
                            </button>`);
                        }
                        if (canDelete) {
                            btns.push(`<button type="button" class="btn ${toggleClass} btn-sm py-1 px-2" title="${toggleTitle}" onclick="togglePosStatus(${row.id})">
                                <i class="ti ${toggleIcon}"></i>
                            </button>`);
                        }
                        return btns.length ? `<div class="d-inline-flex gap-1">${btns.join('')}</div>` : '<span class="text-muted small">-</span>';
                    }
                }
            ],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "<?= addslashes(t('position_search_placeholder', 'Cari jabatan...')) ?>",
                lengthMenu: "<?= addslashes(t('dt_length_menu', 'Tampilkan _MENU_ data')) ?>",
                info: "<?= addslashes(t('dt_info', 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data')) ?>",
                infoEmpty: "<?= addslashes(t('dt_info_empty', 'Menampilkan 0 data')) ?>",
                infoFiltered: "<?= addslashes(t('dt_info_filtered', '(difilter dari _MAX_ total data)')) ?>",
                zeroRecords: "<?= addslashes(t('no_positions_found', 'Tidak ada data jabatan ditemukan')) ?>",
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
                    allFilteredPositions = api.rows({ search: 'applied' }).data().toArray();
                    renderMobilePositionCards();
                } catch (e) {
                    console.error('Error rendering mobile position cards:', e);
                }
            }
        });
    }

    function renderMobilePositionCards() {
        const container = document.getElementById('positionCardsMobile');
        const loadMoreWrapper = document.getElementById('positionCardsMobileLoadMore');
        const loadMoreText = document.getElementById('positionLoadMoreText');
        if (!container) return;

        if (!allFilteredPositions || allFilteredPositions.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 bg-light bg-opacity-50 border rounded-3 text-muted">
                    <i class="ti ti-briefcase-off fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <h6 class="fw-bold text-dark mb-1"><?= addslashes(t('no_positions_found', 'Tidak ada data jabatan')) ?></h6>
                    <p class="small text-secondary mb-0">${escapeHtml(<?= jt('positions_table_notes', 'Belum ada jabatan yang sesuai dengan pencarian.') ?>)}</p>
                </div>
            `;
            if (loadMoreWrapper) loadMoreWrapper.classList.add('d-none');
            return;
        }

        const visibleItems = allFilteredPositions.slice(0, mobilePositionLimit);
        let html = '';
        visibleItems.forEach(p => {
            const isActive = (p.is_active === 't' || p.is_active === true || p.is_active === 1 || p.is_active === '1');
            const toggleTitle = isActive ? <?= jt('btn_deactivate', 'Nonaktifkan') ?> : <?= jt('btn_activate', 'Aktifkan') ?>;
            const toggleClass = isActive ? 'btn-outline-danger' : 'btn-outline-success';
            const toggleIcon = isActive ? 'ti-toggle-right' : 'ti-toggle-left';
            const count = parseInt(p.user_count || 0);
            const lvl = parseInt(p.level || 1);

            let badgeColor = 'bg-secondary-subtle text-secondary border-secondary-subtle';
            if (lvl >= 7) badgeColor = 'bg-danger-subtle text-danger border-danger-subtle';
            else if (lvl >= 5) badgeColor = 'bg-warning-subtle text-warning border-warning-subtle';
            else if (lvl >= 3) badgeColor = 'bg-info-subtle text-info border-info-subtle';
            else if (lvl >= 1) badgeColor = 'bg-primary-subtle text-primary border-primary-subtle';

            let statusBadge = isActive ?
                `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.725rem;"><i class="ti ti-check me-1"></i><?= t('status_active', 'Aktif') ?></span>` :
                `<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1" style="font-size: 0.725rem;"><i class="ti ti-x me-1"></i><?= t('status_inactive', 'Nonaktif') ?></span>`;

            html += `
                <div class="card border shadow-xs mb-3 rounded-3 overflow-hidden bg-white">
                    <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center gap-2">
                        <span class="badge ${badgeColor} border font-monospace px-2.5 py-1 rounded-2" style="font-size: 0.775rem;">
                            <i class="ti ti-hierarchy me-1"></i>Level ${lvl}
                        </span>
                        <div>
                            ${statusBadge}
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <h6 class="fw-bold text-dark mb-1 fs-6">${escapeHtml(p.name || '-')}</h6>
                        <div class="text-secondary small mb-2.5" style="font-size: 0.785rem;">
                            <i class="ti ti-users me-1 text-primary"></i><strong>${count}</strong> ${escapeHtml(<?= jt('position_holders_unit', 'karyawan memegang jabatan ini') ?>)}
                        </div>

                        <div class="pt-2 border-top border-light-subtle small text-secondary">
                            ${p.description ? escapeHtml(p.description) : `<span class="text-muted fst-italic">${escapeHtml(<?= jt('no_description', 'Tidak ada deskripsi') ?>)}</span>`}
                        </div>
                    </div>
                    ${(<?= can_access_action('update', 'master/position') || can_access_action('delete', 'master/position') ? 'true' : 'false' ?>) ? `
                    <div class="card-footer bg-light bg-opacity-50 border-top py-2 px-3 d-flex gap-2">
                        ${(<?= can_access_action('delete', 'master/position') ? 'true' : 'false' ?>) ? `<button type="button" class="btn ${toggleClass} btn-sm rounded-pill flex-fill py-1.5 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" onclick="togglePosStatus(${p.id})" style="font-size: 0.785rem;">
                            <i class="ti ${toggleIcon}"></i> <span>${toggleTitle}</span>
                        </button>` : ''}
                        ${(<?= can_access_action('update', 'master/position') ? 'true' : 'false' ?>) ? `<button type="button" class="btn btn-outline-primary btn-sm rounded-pill flex-fill py-1.5 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" onclick="openEditPosModal(${p.id})" style="font-size: 0.785rem;">
                            <i class="ti ti-edit"></i> <span><?= t('btn_edit', 'Edit') ?></span>
                        </button>` : ''}
                    </div>` : ''}
                </div>
            `;
        });

        container.innerHTML = html;

        // Tampilkan atau sembunyikan tombol Muat Lebih Banyak
        if (loadMoreWrapper && loadMoreText) {
            if (allFilteredPositions.length > mobilePositionLimit) {
                loadMoreWrapper.classList.remove('d-none');
                loadMoreText.textContent = `${<?= jt('load_more', 'Muat Lebih Banyak') ?>} (${visibleItems.length} / ${allFilteredPositions.length})`;
            } else {
                loadMoreWrapper.classList.add('d-none');
            }
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    function openCreatePosModal() {
        document.getElementById('positionForm').reset();
        document.getElementById('posId').value = '';
        document.getElementById('posLevel').value = '1';
        document.getElementById('posActive').checked = true;
        document.getElementById('positionModalLabel').textContent = '<?= t('positions_btn_add', 'Tambah Jabatan Baru') ?>';

        const modal = new bootstrap.Modal(document.getElementById('positionModal'));
        modal.show();
    }

    function openEditPosModal(id) {
        const rowData = positionsTable.rows().data().toArray().find(r => parseInt(r.id) === parseInt(id));
        if (!rowData) return;

        document.getElementById('posId').value = rowData.id;
        document.getElementById('posName').value = rowData.name || '';
        document.getElementById('posLevel').value = rowData.level || 1;
        document.getElementById('posDesc').value = rowData.description || '';
        document.getElementById('posActive').checked = (rowData.is_active === 't' || rowData.is_active === true || rowData.is_active === 1 || rowData.is_active === '1');
        document.getElementById('positionModalLabel').textContent = <?= jt('position_edit_title', 'Ubah Jabatan') ?>;

        const modal = new bootstrap.Modal(document.getElementById('positionModal'));
        modal.show();
    }

    function submitPositionForm(event) {
        event.preventDefault();
        const btn = document.getElementById('btnSubmitPos');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> <?= t('saving', 'Menyimpan...') ?>';

        const form = document.getElementById('positionForm');
        const formData = new FormData(form);

        fetch('<?= site_url("master/position/save") ?>', {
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
                    const modalEl = document.getElementById('positionModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();

                    Swal.fire({
                        icon: 'success',
                        title: '<?= t('success', 'Berhasil') ?>',
                        text: body.message,
                        timer: 1500,
                        showConfirmButton: false
                    });

                    positionsTable.ajax.reload(null, false);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: <?= jt('failed', 'Gagal') ?>,
                        text: body.message || <?= jt('failed_save', 'Terjadi kesalahan saat menyimpan jabatan.') ?>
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

    function togglePosStatus(id) {
        const rowData = positionsTable.rows().data().toArray().find(r => parseInt(r.id) === parseInt(id));
        const isActive = rowData && (rowData.is_active === 't' || rowData.is_active === true || rowData.is_active === 1 || rowData.is_active === '1');
        const actionText = isActive ? <?= jt('btn_deactivate', 'Nonaktifkan') ?> : <?= jt('btn_activate', 'Aktifkan') ?>;
        const confirmTpl = <?= jt('confirm_position', 'Konfirmasi _____ Jabatan?') ?>;

        Swal.fire({
            title: confirmTpl.replace('_____', actionText),
            text: isActive ? <?= jt('position_confnotes_disable', 'Jabatan yang dinonaktifkan tidak dapat dipilih pada penugasan karyawan baru.') ?> : <?= jt('position_confnotes_enable', 'Jabatan akan diaktifkan kembali.') ?>,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: isActive ? '#dc2626' : '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: `${<?= jt('yes', 'Ya') ?>}, ${actionText}!`,
            cancelButtonText: <?= jt('btn_cancel', 'Batal') ?>
        }).then((result) => {
            if (result.isConfirmed) {
                const fd = new FormData();
                fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

                fetch(`<?= site_url("master/position/toggle") ?>/${id}`, {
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
                            positionsTable.ajax.reload(null, false);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: '<?= t('failed', 'Gagal') ?>',
                                text: body.message || <?= jt('status_fail', 'Gagal mengubah status jabatan.') ?>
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