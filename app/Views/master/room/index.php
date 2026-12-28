<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
    /* Styling responsif mobile untuk halaman master ruangan */
    @media (max-width: 767.98px) {
        .desktop-table-view {
            display: none !important;
        }

        #roomCardsMobileWrapper {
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

        #roomCardsMobileWrapper {
            display: none !important;
        }
    }

    /* Fix Modal Scroll di Chrome Android & Mobile */
    #roomModal .modal-dialog-scrollable {
        max-height: calc(100% - 1.5rem);
    }

    #roomModal .modal-dialog-scrollable form.modal-content,
    #roomModal .modal-dialog-scrollable .modal-content {
        max-height: calc(100dvh - 2rem);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    #roomModal .modal-body {
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior: contain;
        flex: 1 1 auto;
    }

    #roomModal .modal-footer {
        flex-shrink: 0;
    }

    @media (max-width: 575.98px) {
        #roomModal .modal-dialog {
            margin: 0.75rem auto;
            max-width: calc(100% - 1.5rem);
            max-height: calc(100dvh - 1.5rem);
        }

        #roomModal .modal-dialog-scrollable form.modal-content {
            max-height: calc(100dvh - 1.5rem);
        }

        #roomModal .modal-body {
            padding: 1rem !important;
        }
    }
</style>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1"><?= t('rooms_title') ?></h1>
        <p class="text-secondary mb-0 small"><?= t('rooms_desc') ?></p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm bg-white" style="width: auto; min-width: 180px;">
            <span class="input-group-text bg-white border-end-0 text-muted ps-2 pe-1">
                <i class="ti ti-map-pin"></i>
            </span>
            <select id="roomsBranchFilter" class="form-select form-select-sm border-start-0 fw-semibold text-dark" style="box-shadow: none;" onchange="onBranchFilterChanged()">
                <option value=""><?= t('dash_all_branches') ?></option>
                <?php if (!empty($branches)): ?>
                    <?php foreach ($branches as $br): ?>
                        <option value="<?= $br['id'] ?>"><?= html_escape($br['name']) ?> (<?= html_escape($br['city']) ?>)</option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
        <?php if (can_access_action('create', 'master/room')): ?>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 px-3" style="min-height: 38px;" onclick="openCreateModal()">
                <i class="ti ti-plus fs-5"></i>
                <span><?= t('rooms_btn_add') ?></span>
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-3 p-md-4">
        <!-- Desktop Table View -->
        <div class="table-responsive desktop-table-view">
            <table id="roomsTable" class="table table-hover align-middle mb-0 w-100">
                <thead class="table-light text-secondary" style="font-size: 0.8rem; letter-spacing: 0.02em;">
                    <tr>
                        <th class="ps-3"><?= t('col_room_code_name') ?></th>
                        <th><?= t('col_branch') ?></th>
                        <th><?= t('col_floor') ?></th>
                        <th><?= t('col_capacity') ?></th>
                        <th><?= t('col_facilities') ?></th>
                        <th><?= t('col_color') ?></th>
                        <th><?= t('col_status') ?></th>
                        <th class="text-end pe-3"><?= t('col_actions') ?></th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.875rem;">
                    <!-- Data populated asynchronously via DataTables AJAX -->
                </tbody>
            </table>
        </div>

        <!-- Mobile Touch Cards View Wrapper -->
        <div id="roomCardsMobileWrapper" class="d-none">
            <!-- Mobile App-Style Search Bar -->
            <div class="mobile-search-bar mb-3">
                <div class="input-group shadow-xs rounded-3 overflow-hidden">
                    <span class="input-group-text bg-white border-end-0 text-secondary ps-3">
                        <i class="ti ti-search fs-5"></i>
                    </span>
                    <input type="text" class="form-control border-start-0 border-end-0 ps-1" id="mobileSearchRoomInput" placeholder="<?= esc(t('room_mobile_search_placeholder', 'Cari ruangan, gedung, lantai...')) ?>" autocomplete="off">
                    <button class="btn btn-white border-start-0 text-secondary d-none" type="button" id="mobileSearchRoomClear" onclick="clearMobileRoomSearch()">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
            </div>

            <!-- Cards Container -->
            <div id="roomCardsMobile"></div>

            <!-- Load More Container -->
            <div id="roomCardsMobileLoadMore" class="text-center mt-3 pt-2 d-none">
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-4 py-2 w-100 shadow-xs" onclick="loadMoreMobileRooms()">
                    <i class="ti ti-chevron-down me-1"></i><span id="roomLoadMoreText"><?= t('load_more', 'Muat Lebih Banyak') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Ruangan -->
<div class="modal fade" id="roomModal" tabindex="-1" aria-labelledby="roomModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="roomForm" class="modal-content shadow rounded-4 border-0" onsubmit="submitRoomForm(event)">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="roomId" value="">

            <div class="modal-header border-bottom py-3 px-4 bg-white">
                <h5 class="modal-title fw-bold text-dark" id="roomModalLabel"><?= t('rooms_btn_add') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="roomName" class="form-label small fw-semibold"><?= t('room_name') ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="roomName" name="name" required placeholder="<?= esc(t('room_name_placeholder', 'Contoh: Ruang Rapat Garuda')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="roomCode" class="form-label small fw-semibold"><?= t('room_code') ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control font-monospace" id="roomCode" name="code" required placeholder="ROOM-01">
                    </div>
                    <div class="col-md-4">
                        <label for="roomBranchId" class="form-label small fw-semibold"><?= t('branch') ?> <span class="text-danger">*</span></label>
                        <select class="form-select" id="roomBranchId" name="branch_id" required>
                            <option value="" disabled selected>-- <?= t('branches_select') ?> --</option>
                            <?php if (!empty($branches)): ?>
                                <?php foreach ($branches as $br): ?>
                                    <option value="<?= $br['id'] ?>"><?= html_escape($br['name']) ?> (<?= html_escape($br['city']) ?>)</option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="roomFloor" class="form-label small fw-semibold"><?= t('location') ?> <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="roomFloor" name="floor" required placeholder="<?= esc(t('room_floor_placeholder', 'Lantai 1')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="roomCapacity" class="form-label small fw-semibold"><?= t('capacity') ?> <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="roomCapacity" name="capacity" min="1" max="500" value="6" required>
                    </div>
                    <div class="col-md-4">
                        <label for="roomColor" class="form-label small fw-semibold"><?= t('label_color') ?></label>
                        <input type="color" class="form-control form-control-color w-100" id="roomColor" name="color_code" value="#2563eb">
                    </div>

                    <div class="col-12">
                        <label for="roomDesc" class="form-label small fw-semibold"><?= t('description') ?></label>
                        <textarea class="form-control" id="roomDesc" name="description" rows="2" placeholder="<?= esc(t('room_desc_placeholder', 'Keterangan fungsi ruangan atau catatan khusus')) ?>"></textarea>
                    </div>

                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label small fw-semibold mb-0"><?= t('facility') ?></label>
                            <button type="button" class="btn btn-outline-custom btn-sm py-1" onclick="addFacilityRow()">
                                + <?= t('add_facility') ?>
                            </button>
                        </div>
                        <div id="facilitiesContainer" class="d-flex flex-column gap-2">
                            <!-- Dynamic facility rows -->
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="roomActive" name="is_active" value="1" checked>
                            <label class="form-check-label small fw-semibold" for="roomActive"><?= t('room_can_order') ?></label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light py-2.5 px-4 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-outline-custom rounded-pill px-3" data-bs-dismiss="modal"><?= t('btn_cancel') ?></button>
                <button type="submit" class="btn btn-navy rounded-pill px-4" id="btnSaveRoom"><?= t('btn_save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
    let roomsTable;
    let roomDataMap = {};
    let facilityIndex = 0;
    let mobileRoomLimit = 20;
    let allFilteredRooms = [];

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2000,
        timerProgressBar: true
    });

    $(document).ready(function() {
        initRoomsDataTable();

        const searchInput = document.getElementById('mobileSearchRoomInput');
        const clearBtn = document.getElementById('mobileSearchRoomClear');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const val = this.value;
                if (clearBtn) {
                    if (val.length > 0) clearBtn.classList.remove('d-none');
                    else clearBtn.classList.add('d-none');
                }
                mobileRoomLimit = 20;
                if (roomsTable) {
                    roomsTable.search(val).draw();
                }
            });
        }
    });

    function clearMobileRoomSearch() {
        const input = document.getElementById('mobileSearchRoomInput');
        const clearBtn = document.getElementById('mobileSearchRoomClear');
        if (input) {
            input.value = '';
            if (clearBtn) clearBtn.classList.add('d-none');
            mobileRoomLimit = 20;
            if (roomsTable) {
                roomsTable.search('').draw();
            }
        }
    }

    function loadMoreMobileRooms() {
        mobileRoomLimit += 20;
        renderMobileRoomCards();
    }

    function onBranchFilterChanged() {
        mobileRoomLimit = 20;
        clearMobileRoomSearch();
        if (roomsTable) {
            roomsTable.ajax.reload();
        }
    }

    function openCreateModal() {
        document.getElementById('roomForm').reset();
        document.getElementById('roomId').value = '';
        document.getElementById('roomModalLabel').textContent = '<?= t('rooms_btn_add') ?>';
        document.getElementById('roomActive').checked = true;
        document.getElementById('facilitiesContainer').innerHTML = '';
        facilityIndex = 0;
        const modal = new bootstrap.Modal(document.getElementById('roomModal'));
        modal.show();
    }

    function openEditModalById(id) {
        const r = roomDataMap[id];
        if (!r) return;

        document.getElementById('roomForm').reset();
        document.getElementById('roomId').value = r.id;
        document.getElementById('roomModalLabel').textContent = '<?= t('room_update') ?> ' + r.name;
        document.getElementById('roomName').value = r.name || '';
        document.getElementById('roomCode').value = r.code || '';
        document.getElementById('roomBranchId').value = r.branch_id || '';
        document.getElementById('roomFloor').value = r.floor || '';
        document.getElementById('roomCapacity').value = r.capacity || 4;
        document.getElementById('roomColor').value = r.color_code || '#2563eb';
        document.getElementById('roomDesc').value = r.description || '';
        document.getElementById('roomActive').checked = (r.is_active === true || r.is_active == 1 || r.is_active === 't' || r.is_active === 'true');

        const container = document.getElementById('facilitiesContainer');
        container.innerHTML = '';
        facilityIndex = 0;

        if (r.facilities && Array.isArray(r.facilities) && r.facilities.length > 0) {
            r.facilities.forEach(f => {
                addFacilityRow(f.facility_name, f.quantity);
            });
        }

        const modal = new bootstrap.Modal(document.getElementById('roomModal'));
        modal.show();
    }

    function addFacilityRow(name = '', qty = 1) {
        const container = document.getElementById('facilitiesContainer');
        const idx = facilityIndex++;
        const row = document.createElement('div');
        row.className = 'd-flex align-items-center gap-2 facility-row';
        row.id = `facRow_${idx}`;
        row.innerHTML = `
            <input type="text" class="form-control form-control-sm" name="facilities[${idx}][name]" value="${escapeHtml(name)}" required>
            <input type="number" class="form-control form-control-sm" name="facilities[${idx}][quantity]" value="${qty}" min="1" max="99" style="width: 80px;" placeholder="Qty">
            <button type="button" class="btn btn-outline-danger btn-sm px-2" onclick="removeFacilityRow('facRow_${idx}')" title="<?= t('delete_facility') ?>">
                <i class="ti ti-trash"></i>
            </button>
        `;
        container.appendChild(row);
    }

    function removeFacilityRow(rowId) {
        const el = document.getElementById(rowId);
        if (el) el.remove();
    }

    function submitRoomForm(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSaveRoom');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> <?= t('saving') ?>';

        const form = document.getElementById('roomForm');
        const fd = new FormData(form);

        fetch('<?= site_url("master/room/save") ?>', {
                method: 'POST',
                body: fd,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalText;

                if (data.success || data.status === 'success') {
                    const modalEl = document.getElementById('roomModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();

                    roomsTable.ajax.reload(null, false);
                    Toast.fire({
                        icon: 'success',
                        title: data.message
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('failed_save') ?>',
                        text: data.message,
                        confirmButtonColor: '#E66239'
                    });
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                console.error('Error saving room:', err);
                Swal.fire({
                    icon: 'error',
                    title: '<?= t('system_fail') ?>',
                    text: "<?= t('failed_connection') ?>",
                    confirmButtonColor: '#E66239'
                });
            });
    }

    function initRoomsDataTable() {
        roomsTable = $('#roomsTable').DataTable({
            processing: true,
            serverSide: false,
            ajax: {
                url: '<?= site_url("master/room/get-data") ?>',
                type: 'GET',
                data: function(d) {
                    const bf = document.getElementById('roomsBranchFilter');
                    if (bf && bf.value) {
                        d.branch_id = bf.value;
                    }
                },
                dataSrc: function(json) {
                    roomDataMap = {};
                    if (json && json.data) {
                        json.data.forEach(r => {
                            roomDataMap[r.id] = r;
                        });
                        return json.data;
                    }
                    return [];
                }
            },
            columns: [{
                    data: null,
                    className: 'ps-3',
                    render: function(data, type, row) {
                        return `<div>
                            <span class="fw-semibold text-slate-900">${escapeHtml(row.name)}</span>
                            <div class="text-muted font-monospace small" style="font-size:0.775rem;">${escapeHtml(row.code)}</div>
                        </div>`;
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        if (row.branch_name) {
                            return `<span class="badge bg-light text-secondary border fw-medium"><i class="ti ti-map-pin me-1"></i>${escapeHtml(row.branch_name)} <span class="text-muted small">(${escapeHtml(row.branch_city || '')})</span></span>`;
                        }
                        return '<span class="text-muted small">-</span>';
                    }
                },
                {
                    data: 'floor',
                    render: function(data) {
                        return `<span class="badge bg-light text-dark border">${escapeHtml(data)}</span>`;
                    }
                },
                {
                    data: 'capacity',
                    render: function(data) {
                        return `<strong>${parseInt(data)}</strong> <?= t('dash_people_unit') ?>`;
                    }
                },
                {
                    data: 'facilities',
                    render: function(facs) {
                        if (!facs || facs.length === 0) {
                            return '<span class="text-muted small">- <?= t('no_facility') ?> -</span>';
                        }
                        let html = '<div class="d-flex flex-wrap gap-1">';
                        facs.forEach(f => {
                            let qty = parseInt(f.quantity, 10) > 1 ? ` (${parseInt(f.quantity, 10)})` : '';
                            html += `<span class="badge bg-light text-secondary border" style="font-size: 0.75rem;">${escapeHtml(f.facility_name)}${qty}</span>`;
                        });
                        html += '</div>';
                        return html;
                    }
                },
                {
                    data: 'color_code',
                    render: function(color) {
                        let c = color || '#2563eb';
                        return `<div class="d-flex align-items-center gap-2">
                            <span style="display:inline-block; width:16px; height:16px; border-radius:4px; background-color:${escapeHtml(c)}; border:1px solid #cbd5e1;"></span>
                            <span class="text-muted font-monospace small">${escapeHtml(c)}</span>
                        </div>`;
                    }
                },
                {
                    data: 'is_active',
                    render: function(isActive) {
                        const active = (isActive === true || isActive == 1 || isActive === 't' || isActive === 'true');
                        if (active) {
                            return `<span class="badge bg-success-subtle text-success border border-success-subtle"><?= t('status_active') ?></span>`;
                        } else {
                            return `<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle"><?= t('status_inactive') ?></span>`;
                        }
                    }
                },
                {
                    data: null,
                    className: 'text-end pe-3',
                    orderable: false,
                    render: function(data, type, row) {
                        const canUpdate = <?= can_access_action('update', 'master/room') ? 'true' : 'false' ?>;
                        const canDelete = <?= can_access_action('delete', 'master/room') ? 'true' : 'false' ?>;
                        const active = (row.is_active === true || row.is_active == 1 || row.is_active === 't' || row.is_active === 'true');
                        const toggleTitle = active ? "<?= t('branch_confirmation_disable', 'Nonaktifkan') ?>" : "<?= t('branch_confirmation_enable', 'Aktifkan') ?>";
                        const toggleClass = active ? 'btn-outline-danger' : 'btn-outline-success';
                        const toggleIcon = active ? 'ti-toggle-right' : 'ti-toggle-left';

                        const btns = [];
                        if (canUpdate) {
                            btns.push(`<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" title="<?= t('btn_edit', 'Edit') ?>" onclick="openEditModalById(${row.id})">
                                <i class="ti ti-edit"></i> <?= t('btn_edit', 'Edit') ?>
                            </button>`);
                        }
                        if (canDelete) {
                            btns.push(`<button type="button" class="btn ${toggleClass} btn-sm py-1 px-2" title="${toggleTitle}" data-name="${escapeHtml(row.name)}" onclick="toggleRoomStatusAjax(${parseInt(row.id, 10)}, this.dataset.name, ${active})">
                                <i class="ti ${toggleIcon}"></i>
                            </button>`);
                        }
                        return btns.length ? `<div class="d-inline-flex gap-1">${btns.join('')}</div>` : '<span class="text-muted small">-</span>';
                    }
                }
            ],
            pageLength: 10,
            lengthMenu: [
                [10, 25, 50, 100, -1],
                ['10', '25', '50', '100', '<?= addslashes(t("dt_all")) ?>']
            ],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "<?= addslashes(t('dt_search_placeholder')) ?>",
                lengthMenu: "<?= addslashes(t('dt_length_menu')) ?>",
                info: "<?= addslashes(t('dt_info')) ?>",
                infoEmpty: "<?= addslashes(t('dt_info_empty')) ?>",
                infoFiltered: "<?= addslashes(t('dt_info_filtered')) ?>",
                zeroRecords: "<?= addslashes(t('room_no_match')) ?>",
                paginate: {
                    first: "<?= addslashes(t('dt_first')) ?>",
                    last: "<?= addslashes(t('dt_last')) ?>",
                    next: "<?= addslashes(t('dt_next')) ?>",
                    previous: "<?= addslashes(t('dt_previous')) ?>"
                }
            },
            drawCallback: function() {
                // Style adjustments for clean enterprise aesthetic
                $('.dataTables_paginate .pagination').addClass('pagination-sm mb-0');
                $('.dataTables_length select').addClass('form-select form-select-sm d-inline-block w-auto');
                $('.dataTables_filter input').addClass('form-control form-control-sm d-inline-block w-auto');

                // Render kartu mobile secara otomatis untuk browser Android / layar kecil
                try {
                    const api = this.api();
                    allFilteredRooms = api.rows({
                        search: 'applied'
                    }).data().toArray();
                    renderMobileRoomCards();
                } catch (e) {
                    console.error('Error rendering mobile room cards:', e);
                }
            }
        });
    }

    function renderMobileRoomCards() {
        const container = document.getElementById('roomCardsMobile');
        const loadMoreWrapper = document.getElementById('roomCardsMobileLoadMore');
        const loadMoreText = document.getElementById('roomLoadMoreText');
        if (!container) return;

        if (!allFilteredRooms || allFilteredRooms.length === 0) {
            container.innerHTML = `
                <div class="text-center py-5 bg-light bg-opacity-50 border rounded-3 text-muted">
                    <i class="ti ti-door-off fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <h6 class="fw-bold text-dark mb-1"><?= t('no_rooms_found') ?></h6>
                    <p class="small text-secondary mb-0"><?= t('rooms_table_notes') ?></p>
                </div>
            `;
            if (loadMoreWrapper) loadMoreWrapper.classList.add('d-none');
            return;
        }

        const visibleItems = allFilteredRooms.slice(0, mobileRoomLimit);
        let html = '';
        visibleItems.forEach(r => {
            const active = (r.is_active === true || r.is_active == 1 || r.is_active === 't' || r.is_active === 'true');
            const color = r.color_code || '#2563eb';
            const toggleLabel = active ? "<?= t('branch_confirmation_disable') ?>" : "<?= t('branch_confirmation_enable') ?>";
            const toggleClass = active ? 'btn-outline-danger' : 'btn-outline-success';
            const toggleIcon = active ? 'ti-toggle-right' : 'ti-toggle-left';
            const capacity = parseInt(r.capacity || 0);

            let statusBadge = active ?
                `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1" style="font-size: 0.725rem;"><i class="ti ti-check me-1"></i><?= t('status_active') ?></span>` :
                `<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1" style="font-size: 0.725rem;"><i class="ti ti-x me-1"></i><?= t('status_inactive') ?></span>`;

            // Facilities badges
            let facHtml = '';
            if (r.facilities && Array.isArray(r.facilities) && r.facilities.length > 0) {
                facHtml = '<div class="d-flex flex-wrap gap-1 mt-1">';
                r.facilities.forEach(f => {
                    let qty = parseInt(f.quantity, 10) > 1 ? ` (${parseInt(f.quantity, 10)})` : '';
                    facHtml += `<span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">${escapeHtml(f.facility_name)}${qty}</span>`;
                });
                facHtml += '</div>';
            } else {
                facHtml = '<span class="text-muted small fst-italic" style="font-size: 0.75rem;">- <?= t('no_facility') ?> -</span>';
            }

            html += `
                <div class="card border shadow-xs mb-3 rounded-3 overflow-hidden bg-white">
                    <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span style="display:inline-block; width:12px; height:12px; border-radius:3px; background-color:${escapeHtml(color)}; flex-shrink:0;"></span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2.5 py-1 rounded-2" style="font-size: 0.775rem;">
                                ${escapeHtml(r.code || '-')}
                            </span>
                        </div>
                        <div>
                            ${statusBadge}
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <h6 class="fw-bold text-dark mb-1 fs-6">${escapeHtml(r.name || '-')}</h6>
                        <div class="text-secondary small mb-2 d-flex flex-wrap align-items-center gap-2" style="font-size: 0.8rem;">
                            <span><i class="ti ti-map-pin text-danger me-1"></i>${escapeHtml(r.branch_name || '-')}${r.branch_city ? ` (${escapeHtml(r.branch_city)})` : ''}</span>
                            <span>•</span>
                            <span><i class="ti ti-stairs text-secondary me-1"></i>${escapeHtml(r.floor || '-')}</span>
                            <span>•</span>
                            <span><i class="ti ti-users text-primary me-1"></i><strong>${capacity}</strong> <?= t('dash_people_unit') ?></span>
                        </div>

                        ${r.description ? `<p class="small text-muted mb-2 text-truncate-2" style="font-size:0.775rem; line-height:1.4;">${escapeHtml(r.description)}</p>` : ''}

                        <div class="pt-2 border-top border-light-subtle">
                            <div class="small fw-semibold text-secondary mb-1" style="font-size: 0.725rem; text-transform:uppercase; letter-spacing:0.04em;"><?= t('facility') ?>:</div>
                            ${facHtml}
                        </div>
                    </div>
                    ${(<?= can_access_action('update', 'master/room') || can_access_action('delete', 'master/room') ? 'true' : 'false' ?>) ? `
                    <div class="card-footer bg-light bg-opacity-50 border-top py-2 px-3 d-flex gap-2">
                        ${(<?= can_access_action('delete', 'master/room') ? 'true' : 'false' ?>) ? `<button type="button" class="btn ${toggleClass} btn-sm rounded-pill flex-fill py-1.5 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" data-name="${escapeHtml(r.name)}" onclick="toggleRoomStatusAjax(${parseInt(r.id, 10)}, this.dataset.name, ${active})" style="font-size: 0.785rem;">
                            <i class="ti ${toggleIcon}"></i> <span>${toggleLabel}</span>
                        </button>` : ''}
                        ${(<?= can_access_action('update', 'master/room') ? 'true' : 'false' ?>) ? `<button type="button" class="btn btn-outline-primary btn-sm rounded-pill flex-fill py-1.5 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs" onclick="openEditModalById(${r.id})" style="font-size: 0.785rem;">
                            <i class="ti ti-edit"></i> <span><?= t('btn_edit', 'Edit') ?></span>
                        </button>` : ''}
                    </div>` : ''}
                </div>
            `;
        });

        container.innerHTML = html;

        // Tampilkan atau sembunyikan tombol Muat Lebih Banyak
        if (loadMoreWrapper && loadMoreText) {
            if (allFilteredRooms.length > mobileRoomLimit) {
                loadMoreWrapper.classList.remove('d-none');
                loadMoreText.textContent = `${<?= jt('load_more', 'Muat Lebih Banyak') ?>} (${visibleItems.length} / ${allFilteredRooms.length})`;
            } else {
                loadMoreWrapper.classList.add('d-none');
            }
        }
    }

    function toggleRoomStatusAjax(roomId, roomName, isActive) {
        const actionText = isActive ? '<?= t('branch_confirmation_disable') ?>' : '<?= t('branch_confirmation_enable') ?>';
        const btnColor = isActive ? '#FB2C36' : '#00C951';
        let rawText = '<?= t('room_confirmation') ?>';
        let rawText1 = rawText.replace("_____", actionText);
        let useText = rawText1.replace("*****", roomName)

        Swal.fire({
            title: '<?= t('confirm_room_status') ?>',
            text: useText,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: btnColor,
            cancelButtonColor: '#525252',
            confirmButtonText: `<?= t('yes') ?>, ${isActive ? '<?= t('btn_deactivate') ?>' : '<?= t('btn_activate') ?>'}`,
            cancelButtonText: '<?= t('btn_cancel') ?>',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                const fd = new FormData();
                fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

                fetch(`<?= site_url("master/room/toggle") ?>/${roomId}`, {
                        method: 'POST',
                        body: fd,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success || data.status === 'success') {
                            // Reload DataTable seamlessly keeping current pagination page!
                            roomsTable.ajax.reload(null, false);
                            Toast.fire({
                                icon: 'success',
                                title: data.message
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: <?= jt('failed', 'Gagal') ?>,
                                text: data.message,
                                confirmButtonColor: '#E66239'
                            });
                        }
                    })
                    .catch(err => {
                        console.error('Error toggling room status:', err);
                        Swal.fire({
                            icon: 'error',
                            title: '<?= t('system_fail') ?>',
                            text: "<?= t('failed_connection') ?>",
                            confirmButtonColor: '#E66239'
                        });
                    });
            }
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }
</script>

<?= $this->endSection() ?>