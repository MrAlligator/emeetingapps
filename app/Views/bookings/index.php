<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
    .btn-filter {
        border: 1px solid #e2e8f0;
        background-color: #ffffff;
        color: #475569;
        font-weight: 500;
        font-size: 0.825rem;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        white-space: nowrap;
    }

    .btn-filter:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }

    .btn-filter.active {
        background-color: #E66239;
        border-color: #E66239;
        color: #ffffff !important;
    }

    .btn-filter.active .badge-count {
        background-color: #ffffff !important;
        color: #E66239 !important;
        border: none !important;
    }

    .badge-count {
        font-size: 0.7rem;
        padding: 0.15rem 0.45rem;
        border-radius: 10px;
        font-weight: 600;
    }

    /* Mobile Responsive Optimizations */
    @media (max-width: 767.98px) {
        #filterPills {
            display: flex;
            flex-wrap: wrap !important;
            gap: 6px !important;
        }

        #filterPills .btn-filter {
            padding: 0.3rem 0.6rem;
            font-size: 0.75rem;
        }

        /* Remove double-card padding on mobile */
        .card-custom-table {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }

        .card-custom-table>.card-body {
            padding: 0 !important;
        }

        /* Sembunyikan kontrol bawaan DataTables desktop di mobile */
        .dataTables_wrapper .row:first-child,
        .dataTables_wrapper .row:last-child {
            display: none !important;
        }

        .desktop-table-view {
            display: none !important;
        }

        #myBookingsCardsMobileWrapper {
            display: block !important;
        }
    }

    @media (min-width: 768px) {
        .desktop-table-view {
            display: block !important;
        }

        #myBookingsCardsMobileWrapper {
            display: none !important;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center gap-2 mb-3 pt-1">
    <div>
        <h1 class="fs-5 fs-sm-4 fw-bold text-dark mb-0"><?= esc($page_title ?? t('meetings_title')) ?></h1>
        <p class="text-secondary mb-0 small d-none d-sm-block"><?= esc($page_subtitle ?? t('meetings_subtitle')) ?></p>
    </div>
    <div>
        <?php if (can_access_action('create', 'my-bookings') || can_access_action('create', 'dashboard')): ?>
            <a href="<?= site_url('dashboard') ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 px-3 py-1 rounded-pill shadow-xs" style="white-space: nowrap;">
                <i class="ti ti-plus fs-6"></i>
                <span class="small fw-semibold"><?= t('meetings_btn_book_new') ?></span>
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Toolbar Filter Rapat -->
<div class="card card-custom mb-3 shadow-xs border">
    <div class="card-body p-3">
        <!-- Baris 1: Filter Status / Pelaksanaan -->
        <div class="d-flex flex-wrap gap-2 align-items-center" id="filterPills">
            <button type="button" class="btn btn-filter active" data-filter="all" onclick="setTimingFilter('all', this)">
                <?= t('meetings_filter_all') ?> <span class="badge bg-secondary text-white badge-count ms-1" id="countAll">0</span>
            </button>
            <button type="button" class="btn btn-filter" data-filter="pending_minutes" onclick="setTimingFilter('pending_minutes', this)">
                <span style="color:#d97706; font-size:0.75rem;">&#9679;</span> <?= t('meetings_filter_pending_minutes') ?>
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle badge-count ms-1" id="countPendingMinutes">0</span>
            </button>
            <button type="button" class="btn btn-filter" data-filter="upcoming" onclick="setTimingFilter('upcoming', this)">
                <span style="color:#059669; font-size:0.75rem;">&#9679;</span> <?= t('meetings_filter_upcoming') ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle badge-count ms-1" id="countUpcoming">0</span>
            </button>
            <button type="button" class="btn btn-filter" data-filter="completed" onclick="setTimingFilter('completed', this)">
                <span style="color:#64748b; font-size:0.75rem;">&#9679;</span> <?= t('meetings_filter_completed') ?>
                <span class="badge bg-light text-secondary border badge-count ms-1" id="countCompleted">0</span>
            </button>
            <button type="button" class="btn btn-filter" data-filter="cancelled" onclick="setTimingFilter('cancelled', this)">
                <span style="color:#dc2626; font-size:0.75rem;">&#9679;</span> <?= t('meetings_filter_cancelled') ?>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle badge-count ms-1" id="countCancelled">0</span>
            </button>
        </div>

        <hr class="my-3 opacity-25">

        <!-- Baris 2: Filter Peran, Ruangan & Reset -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap flex-fill">
                <div style="min-width: 140px;" class="flex-fill flex-sm-grow-0">
                    <select class="form-select form-select-sm" id="roleFilter" onchange="applyRoleFilter(this.value)">
                        <option value="all"><?= t('meetings_role_all') ?></option>
                        <option value="host"><?= t('meetings_role_host') ?></option>
                        <option value="participant"><?= t('meetings_role_participant') ?></option>
                    </select>
                </div>
                <div style="min-width: 160px;" class="flex-fill flex-sm-grow-0">
                    <select class="form-select form-select-sm" id="roomFilter" onchange="applyRoomFilter(this.value)">
                        <option value="all"><?= t('meetings_room_all') ?></option>
                    </select>
                </div>
            </div>
            <div class="ms-auto">
                <button type="button" class="btn btn-light btn-sm text-secondary border rounded-3 px-3 py-1 d-inline-flex align-items-center gap-1" id="btnResetFilter" onclick="resetAllFilters()" title="<?= esc(t('meetings_filter_reset_hint', 'Reset semua filter ke awal')) ?>">
                    <i class="ti ti-rotate-2"></i>
                    <span><?= t('meetings_filter_reset') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Table Card -->
<div class="card card-custom card-custom-table">
    <div class="card-body p-3 p-md-4">
        <!-- Desktop / Tablet Table View -->
        <div class="table-responsive desktop-table-view">
            <table id="myBookingsTable" class="table table-hover align-middle mb-0 w-100">
                <thead class="table-light text-slate-700" style="font-size: 0.825rem; letter-spacing: 0.02em;">
                    <tr>
                        <th class="ps-3"><?= t('col_code_date') ?></th>
                        <th><?= t('col_time') ?></th>
                        <th><?= t('col_room') ?></th>
                        <th><?= t('col_title_agenda') ?></th>
                        <th><?= t('col_your_role') ?></th>
                        <th><?= t('col_status') ?></th>
                        <th class="text-end pe-3"><?= t('col_actions') ?></th>
                    </tr>
                </thead>
                <tbody style="font-size: 0.9rem;">
                    <!-- Data loaded via DataTables AJAX -->
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards View (Android & Mobile Browsers) -->
        <div id="myBookingsCardsMobileWrapper">
            <!-- Mobile App-Style Search Bar -->
            <div class="px-2 pt-2 pb-3">
                <div class="input-group shadow-xs rounded-pill overflow-hidden border bg-white">
                    <span class="input-group-text bg-white border-0 text-muted ps-3 pe-2">
                        <i class="ti ti-search fs-5"></i>
                    </span>
                    <input type="text" class="form-control border-0 ps-1 shadow-none" id="mobileSearchBookingInput" placeholder="<?= t('dt_search_placeholder', 'Cari rapat, ruangan, agenda...') ?>" style="font-size: 0.875rem;">
                    <button class="btn btn-white border-0 text-muted pe-3 d-none" type="button" id="btnMobileClearBookingSearch" onclick="clearMobileBookingSearch()">
                        <i class="ti ti-x fs-6"></i>
                    </button>
                </div>
            </div>

            <!-- Mobile Cards Container -->
            <div id="myBookingsCardsMobile"></div>

            <!-- Load More Button -->
            <div id="myBookingsCardsMobileLoadMore" class="d-none text-center pt-2 pb-4">
                <button type="button" class="btn btn-light border text-secondary px-4 py-2 rounded-pill shadow-xs w-100 fw-semibold" style="font-size: 0.85rem;" onclick="loadMoreMobileBookings()">
                    <i class="ti ti-chevron-down me-1"></i> <span id="myBookingsLoadMoreText"><?= t('load_more', 'Muat Lebih Banyak') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pembatalan Rapat -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="cancelForm" onsubmit="submitCancelForm(event)">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_id" id="cancelBookingId" value="">

                <div class="modal-header border-bottom py-3 px-4 bg-white">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-danger-subtle text-danger d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="ti ti-calendar-cancel fs-5"></i>
                        </div>
                        <h5 class="modal-title fw-bold text-dark mb-0 fs-5" id="cancelModalLabel"><?= t('cancel_modal_title') ?></h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2 text-slate-800">
                        <?= t('cancel_modal_confirm_text') ?> <strong id="cancelMeetingTitle" class="text-dark">-</strong> <?= t('cancel_modal_at_date') ?> <span id="cancelMeetingDate" class="fw-semibold text-primary">-</span>?
                    </p>
                    <p class="small text-muted mb-3">
                        <?= t('cancel_modal_help') ?>
                    </p>
                    <div class="mb-2">
                        <label for="cancelReason" class="form-label small fw-semibold text-dark"><?= t('cancel_modal_reason_label') ?></label>
                        <textarea class="form-control rounded-3" id="cancelReason" name="reason" rows="2" placeholder="<?= t('cancel_modal_reason_placeholder') ?>" style="font-size: 0.875rem;"></textarea>
                    </div>
                    <div class="form-check p-2 ps-4 mt-3 bg-warning-subtle bg-opacity-50 border border-warning-subtle rounded-3 d-none" id="cancelSeriesBox">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="cancel_series" value="1" id="cancelSeriesCheck">
                        <label class="form-check-label small fw-semibold text-dark" for="cancelSeriesCheck">
                            <i class="ti ti-repeat text-warning me-1"></i><?= t('recurring_cancel_all_upcoming', 'Batalkan juga seluruh jadwal mendatang dalam rangkaian rapat rutin ini') ?>
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light bg-opacity-50 py-3 px-4">
                    <button type="button" class="btn btn-sm btn-light border text-secondary rounded-pill px-3 py-1" data-bs-dismiss="modal"><?= t('btn_close') ?></button>
                    <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 py-1 shadow-xs" id="btnSubmitCancel"><?= t('cancel_modal_btn_submit') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Meeting Tasks & Action Items -->
<div class="modal fade" id="meetingTasksModal" tabindex="-1" aria-labelledby="meetingTasksModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom py-3 px-4 bg-white align-items-start">
                <div class="pe-3">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 mb-2 fw-semibold d-inline-block" style="font-size: 0.725rem;"><?= t('tasks_modal_badge', 'Action Items & Tugas') ?></span>
                    <h5 class="modal-title fw-bold text-dark mb-0 fs-5" id="taskModalMeetingTitle">-</h5>
                </div>
                <button type="button" class="btn-close ms-auto mt-1" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark"><?= t('tasks_modal_list_title') ?></h6>
                        <div class="text-secondary small" style="font-size:0.75rem;"><?= t('tasks_modal_list_desc') ?></div>
                    </div>
                    <?php if (can_access_action('create', 'tasks')): ?>
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1 shadow-xs" id="btnToggleAddMeetingTask" onclick="toggleAddMeetingTaskCollapse()">
                            <i class="ti ti-plus"></i> <span><?= t('task_add') ?></span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Form Tambah Task (Collapse) -->
                <div class="collapse mb-3" id="collapseAddMeetingTask">
                    <div class="card card-body bg-light bg-opacity-50 border rounded-3 p-3">
                        <h6 class="fw-semibold small mb-2 text-dark"><?= t('tasks_modal_form_title') ?></h6>
                        <form id="formAddMeetingTask" onsubmit="submitAddMeetingTask(event)">
                            <input type="hidden" id="taskBookingId" name="booking_id" value="">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label for="taskAssigneeSelect" class="form-label small fw-medium mb-1"><?= t('tasks_modal_pic_label') ?> <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm rounded-3" id="taskAssigneeSelect" name="assigned_to" required>
                                        <!-- Dynamic options -->
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="taskDueDateInput" class="form-label small fw-medium mb-1"><?= t('tasks_modal_due_date_label') ?></label>
                                    <input type="date" class="form-control form-control-sm rounded-3" id="taskDueDateInput" name="due_date">
                                </div>
                                <div class="col-12">
                                    <label for="taskTitleInput" class="form-label small fw-medium mb-1"><?= t('tasks_modal_task_title') ?> <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm rounded-3" id="taskTitleInput" name="title" placeholder="<?= t('tasks_modal_task_title_placeholder') ?>" required maxlength="255">
                                </div>
                                <div class="col-12">
                                    <label for="taskDescInput" class="form-label small fw-medium mb-1"><?= t('tasks_modal_desc_label') ?></label>
                                    <textarea class="form-control form-control-sm rounded-3" id="taskDescInput" name="description" rows="2" placeholder="<?= t('tasks_modal_desc_placeholder') ?>"></textarea>
                                </div>
                                <div class="col-12 text-end pt-1">
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 me-1" onclick="toggleAddMeetingTaskCollapse()"><?= t('btn_cancel') ?></button>
                                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 shadow-xs" id="btnSubmitAddMeetingTask"><?= t('btn_save') ?></button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Task List Container -->
                <div id="meetingTasksListContainer">
                    <div class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                        <?= t('tasks_modal_loading') ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light bg-opacity-50 py-3 px-4">
                <button type="button" class="btn btn-light btn-sm text-secondary border rounded-pill px-3 py-1 ms-auto" data-bs-dismiss="modal"><?= t('btn_close') ?></button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Notulensi Rapat -->
<div class="modal fade" id="notulensiModal" tabindex="-1" aria-labelledby="notulensiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom py-3 px-4 bg-white align-items-start">
                <div class="pe-3">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-semibold" id="notulensiModalRoomBadge" style="font-size: 0.725rem;">-</span>
                        <span class="badge rounded-pill px-3 py-1 fw-semibold" id="notulensiModalStatusBadge" style="font-size: 0.725rem;">-</span>
                    </div>
                    <h5 class="modal-title fw-bold text-dark mb-0 fs-5" id="notulensiModalTitle">-</h5>
                </div>
                <button type="button" class="btn-close ms-auto mt-1" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="notulensiModalBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                    <?= t('notulensi_modal_loading') ?>
                </div>
            </div>
            <div class="modal-footer border-top bg-light bg-opacity-50 py-3 px-4">
                <button type="button" class="btn btn-light btn-sm text-secondary border rounded-pill px-3 py-1 ms-auto" data-bs-dismiss="modal"><?= t('btn_close') ?></button>
            </div>
        </div>
    </div>
</div>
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
    const canPrintSlip = <?= !empty($can_print) ? 'true' : 'false' ?>;
    let myBookingsTable;
    let currentTimingFilter = 'all'; // 'all', 'upcoming', 'completed', 'cancelled'
    let currentRoleFilter = 'all'; // 'all', 'host', 'participant'
    let currentRoomFilter = 'all'; // 'all', or specific room name
    let mobileBookingLimit = 20;
    let allFilteredBookings = [];
    let totalFilteredBookings = 0;

    // Di HP, kartu memuat satu halaman yang membesar tiap "Muat Lebih Banyak"
    const isMobileBookings = window.matchMedia('(max-width: 767.98px)').matches;

    function resetMobileBookingPage() {
        mobileBookingLimit = 20;
        if (isMobileBookings && myBookingsTable) myBookingsTable.page.len(mobileBookingLimit);
    }

    $(document).ready(function() {
        initMyBookingsTable();
    });

    function initMyBookingsTable() {
        myBookingsTable = $('#myBookingsTable').DataTable({
            processing: true,
            serverSide: true,
            searchDelay: 400,
            ajax: {
                url: '<?= $ajax_url ?? site_url("my-bookings/get_data") ?>',
                type: 'GET',
                data: function(d) {
                    d.timing = currentTimingFilter;
                    d.role = currentRoleFilter;
                    d.room = currentRoomFilter;
                    delete d.columns; // tidak dipakai server, memperpanjang URL
                },
                dataSrc: function(json) {
                    if (json && json.data) {
                        // Update badge counters
                        if (json.counts) {
                            $('#countAll').text(json.counts.all || 0);
                            $('#countPendingMinutes').text(json.counts.pending_minutes || 0);
                            $('#countUpcoming').text(json.counts.upcoming || 0);
                            $('#countCompleted').text(json.counts.completed || 0);
                            $('#countCancelled').text(json.counts.cancelled || 0);
                        }

                        // Populate room filter dropdown dynamically
                        if (json.rooms && Array.isArray(json.rooms)) {
                            const roomSelect = $('#roomFilter');
                            const currentSelected = roomSelect.val();
                            roomSelect.empty().append('<option value="all"><?= addslashes(t("meetings_room_all")) ?></option>');
                            json.rooms.forEach(r => {
                                const selected = (r === currentSelected) ? 'selected' : '';
                                roomSelect.append(`<option value="${escapeHtml(r)}" ${selected}>${escapeHtml(r)}</option>`);
                            });
                        }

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
                            <span class="font-monospace fw-semibold small text-primary">${escapeHtml(row.booking_code)}</span>
                            <div class="text-muted small">${formatDate(row.meeting_date)}</div>
                        </div>`;
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        const start = (row.start_time || '').substring(0, 5);
                        const end = (row.end_time || '').substring(0, 5);
                        return `<strong>${escapeHtml(start)}</strong> - ${escapeHtml(end)} WIB`;
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        const color = row.color_code || '#2563eb';
                        return `<div class="d-flex align-items-center gap-2">
                            <span style="display:inline-block; width:10px; height:10px; border-radius:50%; background-color:${escapeHtml(color)}; flex-shrink:0;"></span>
                            <div>
                                <div class="fw-semibold text-slate-900 d-flex align-items-center gap-1">
                                    <span>${escapeHtml(row.room_name)}</span>
                                    ${row.branch_name ? `<span class="badge bg-light text-secondary border" style="font-size:0.65rem;"><i class="ti ti-map-pin me-1"></i>${escapeHtml(row.branch_name)}</span>` : ''}
                                </div>
                                <div class="text-muted small" style="font-size: 0.75rem;">${escapeHtml(row.floor || '')}</div>
                            </div>
                        </div>`;
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        const agenda = row.agenda ? escapeHtml(row.agenda) : '<em class="text-muted"><?= addslashes(t("meeting_no_agenda")) ?></em>';
                        const recBadge = getRecurrenceBadgeHtml(row);
                        return `<div>
                            <div class="fw-semibold text-slate-900 d-flex align-items-center flex-wrap gap-1"><span>${escapeHtml(row.title)}</span>${recBadge}</div>
                            <div class="text-muted text-truncate small" style="max-width: 250px; font-size: 0.785rem;" title="${escapeHtml(row.agenda || '')}">${agenda}</div>
                            <div class="text-muted small" style="font-size: 0.75rem;"><?= addslashes(t("meeting_host_by")) ?> <strong>${escapeHtml(row.host_name)}</strong> (${escapeHtml(row.host_department || '-')})</div>
                        </div>`;
                    }
                },
                {
                    data: 'user_role',
                    render: function(role) {
                        if (role === 'host') {
                            return `<span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= addslashes(t("meeting_role_host")) ?></span>`;
                        } else if (role === 'participant') {
                            return `<span class="badge bg-light text-secondary border"><?= addslashes(t("meeting_role_participant")) ?></span>`;
                        } else {
                            return `<span class="badge bg-light text-muted border">-</span>`;
                        }
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        if (row.status === 'cancelled') {
                            let reasonHtml = '';
                            if (row.cancel_reason) {
                                reasonHtml = `<div class="text-muted small fst-italic text-truncate" style="max-width: 170px; font-size: 0.725rem;" title="${escapeHtml(row.cancel_reason)}">"${escapeHtml(row.cancel_reason)}"</div>`;
                            }
                            return `<div>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= addslashes(t("meeting_status_cancelled")) ?></span>
                                ${reasonHtml}
                            </div>`;
                        } else if (row.status === 'completed' || row.timing_state === 'completed') {
                            return `<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="ti ti-check me-1"></i><?= addslashes(t("meeting_status_completed")) ?></span>`;
                        } else if (row.timing_state === 'pending_minutes') {
                            return `<div>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle"><i class="ti ti-alert-triangle me-1"></i><?= addslashes(t("meeting_status_pending_min")) ?></span>
                                <div class="text-secondary small" style="font-size:0.7rem;"><?= addslashes(t("meeting_time_passed")) ?></div>
                            </div>`;
                        } else if (row.timing_state === 'ongoing') {
                            return `<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="ti ti-clock-play me-1"></i><?= addslashes(t("meeting_status_ongoing")) ?></span>`;
                        } else {
                            return `<span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= addslashes(t("meeting_status_upcoming")) ?></span>`;
                        }
                    }
                },
                {
                    data: null,
                    className: 'text-end pe-3',
                    orderable: false,
                    render: function(data, type, row) {
                        let btns = [];
                        if (row.status !== 'cancelled') {
                            const hasNotulensi = !!(row.notulensi && row.notulensi.trim().length > 0);
                            if (hasNotulensi) {
                                btns.push(`<button type="button" class="btn btn-outline-success btn-sm py-1 px-2 d-inline-flex align-items-center gap-1" onclick="openNotulensiModal(${row.id})" title="<?= addslashes(t("meeting_btn_notes")) ?>">
                                    <i class="ti ti-notes"></i> <?= addslashes(t("meeting_btn_notes")) ?>
                                </button>`);
                            } else if (row.can_submit_notulensi) {
                                const btnClass = (row.timing_state === 'pending_minutes') ? 'btn-warning text-dark fw-semibold' : 'btn-outline-primary';
                                btns.push(`<button type="button" class="btn ${btnClass} btn-sm py-1 px-2 d-inline-flex align-items-center gap-1" onclick="openNotulensiModal(${row.id})" title="<?= addslashes(t("meeting_btn_notes")) ?>">
                                    <i class="ti ti-edit"></i> <?= addslashes(t("meeting_btn_notes")) ?>
                                </button>`);
                            } else {
                                btns.push(`<button type="button" class="btn btn-light btn-sm text-secondary border py-1 px-2 d-inline-flex align-items-center gap-1" onclick="openNotulensiModal(${row.id})" title="<?= addslashes(t("meeting_btn_notes")) ?>">
                                    <i class="ti ti-notes"></i> <?= addslashes(t("meeting_btn_notes")) ?>
                                </button>`);
                            }

                            btns.push(`<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 d-inline-flex align-items-center gap-1" onclick="openMeetingTasksModal(${row.id})" title="<?= addslashes(t("meeting_btn_tasks")) ?>">
                                <i class="ti ti-list-check"></i> <?= addslashes(t("meeting_btn_tasks")) ?>
                            </button>`);

                            if (canPrintSlip) {
                                btns.push(`<a href="<?= site_url('my-bookings/print/') ?>${row.id}?auto=1" target="_blank" class="btn btn-outline-secondary btn-sm py-1 px-2 d-inline-flex align-items-center gap-1 shadow-2xs" title="${escapeHtml(<?= jt('print_door_pass', 'Cetak Slip Pintu') ?>)}">
                                    <i class="ti ti-printer"></i> <span>Slip</span>
                                </a>`);
                            }
                        }
                        if (row.can_edit) {
                            btns.push(`<a href="<?= site_url('dashboard?edit_booking=') ?>${parseInt(row.id, 10)}" class="btn btn-outline-primary btn-sm py-1 px-2 d-inline-flex align-items-center gap-1" title="${escapeHtml(<?= jt('booking_btn_edit', 'Ubah Jadwal') ?>)}">
                                <i class="ti ti-calendar-time"></i> ${escapeHtml(<?= jt('meeting_btn_edit', 'Ubah') ?>)}
                            </a>`);
                        }
                        if (row.can_check_in) {
                            const until = row.check_in_until ? ` (${escapeHtml(<?= jt('checkin_before', 'sebelum') ?>)} ${escapeHtml(row.check_in_until)})` : '';
                            btns.unshift(`<button type="button" class="btn btn-success btn-sm py-1 px-2 text-nowrap d-inline-flex align-items-center gap-1" onclick="checkInMeeting(${parseInt(row.id, 10)})">
                                <i class="ti ti-door-enter"></i> ${escapeHtml(<?= jt('checkin_btn', 'Check-in') ?>)}${until}
                            </button>`);
                        } else if (row.checked_in_at && ['upcoming', 'ongoing'].includes(row.timing_state)) {
                            btns.unshift(`<span class="badge bg-success-subtle text-success border border-success-subtle align-self-center"><i class="ti ti-check me-1"></i>${escapeHtml(<?= jt('checkin_done', 'Sudah check-in') ?>)} ${escapeHtml(row.checked_in_at.substring(11, 16))}</span>`);
                        }
                        if (row.can_finish) {
                            btns.push(`<button type="button" class="btn btn-outline-danger btn-sm py-1 px-2 d-inline-flex align-items-center gap-1" onclick="openNotulensiModal(${row.id})" title="<?= addslashes(t("meeting_btn_finish")) ?>">
                                <i class="ti ti-player-stop"></i> <?= addslashes(t("meeting_btn_finish")) ?>
                            </button>`);
                        }
                        if (row.can_cancel) {
                            btns.push(`<button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" data-title="${escapeHtml(row.title)}" data-date="${escapeHtml(row.meeting_date)}" data-recurring="${row.recurrence_group_id ? '1' : '0'}" onclick="openCancelModal(${parseInt(row.id, 10)}, this.dataset.title, this.dataset.date, this.dataset.recurring === '1')">
                                <?= addslashes(t("meeting_btn_cancel")) ?>
                            </button>`);
                        }
                        return btns.length > 0 ? `<div class="d-flex justify-content-end flex-wrap gap-1">${btns.join('')}</div>` : `<span class="text-muted small">-</span>`;
                    }
                }
            ],
            order: [],
            pageLength: isMobileBookings ? mobileBookingLimit : 10,
            lengthMenu: [
                [10, 25, 50, 100],
                ['10', '25', '50', '100']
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

                // Update mobile cards view on every filter, search, and page change
                try {
                    const api = this.api();
                    allFilteredBookings = api.rows().data().toArray();
                    totalFilteredBookings = api.page.info().recordsDisplay;
                    renderMobileCards();
                } catch (e) {
                    console.debug('Mobile cards render error:', e);
                }
            }
        });
    }

    // Render mobile cards synchronized with DataTables state
    function renderMobileCards() {
        const container = document.getElementById('myBookingsCardsMobile');
        const loadMoreBox = document.getElementById('myBookingsCardsMobileLoadMore');
        const loadMoreText = document.getElementById('myBookingsLoadMoreText');
        if (!container) return;

        const totalAvailable = totalFilteredBookings;
        const items = allFilteredBookings.slice(0, mobileBookingLimit);

        if (!items || items.length === 0) {
            container.innerHTML = `
                <div class="card border-0 bg-light py-5 text-center my-3 rounded-3">
                    <div class="card-body">
                        <i class="ti ti-calendar-off fs-1 text-muted opacity-50 mb-2"></i>
                        <h6 class="fw-bold text-dark mb-1"><?= addslashes(t('dt_zero_records')) ?></h6>
                        <p class="text-secondary small mb-0"><?= t('mybooking_table_notes') ?></p>
                    </div>
                </div>
            `;
            if (loadMoreBox) loadMoreBox.classList.add('d-none');
            return;
        }

        let html = '';
        items.forEach(row => {
            const start = (row.start_time || '').substring(0, 5);
            const end = (row.end_time || '').substring(0, 5);
            const color = row.color_code || '#E66239';

            // Role badge
            let roleBadge = '';
            if (row.user_role === 'host') {
                roleBadge = `<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.7rem;"><?= addslashes(t('meeting_role_host')) ?></span>`;
            } else if (row.user_role === 'participant') {
                roleBadge = `<span class="badge bg-light text-secondary border" style="font-size: 0.7rem;"><?= addslashes(t('meeting_role_participant')) ?></span>`;
            } else {
                roleBadge = `<span class="badge bg-light text-muted border" style="font-size: 0.7rem;">-</span>`;
            }

            // Status badge
            let statusBadge = '';
            if (row.status === 'cancelled') {
                statusBadge = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.68rem; padding: 0.3em 0.6em; white-space: nowrap;"><?= addslashes(t('meeting_status_cancelled')) ?></span>`;
            } else if (row.status === 'completed' || row.timing_state === 'completed') {
                statusBadge = `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem; padding: 0.3em 0.6em; white-space: nowrap;"><i class="ti ti-check me-1"></i><?= addslashes(t('meeting_status_completed')) ?></span>`;
            } else if (row.timing_state === 'pending_minutes') {
                statusBadge = `<span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 0.68rem; padding: 0.3em 0.6em; white-space: nowrap;"><i class="ti ti-alert-triangle me-1"></i><?= addslashes(t('meeting_status_pending_min')) ?></span>`;
            } else if (row.timing_state === 'ongoing') {
                statusBadge = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.68rem; padding: 0.3em 0.6em; white-space: nowrap;"><i class="ti ti-clock-play me-1"></i><?= addslashes(t('meeting_status_ongoing')) ?></span>`;
            } else {
                statusBadge = `<span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem; padding: 0.3em 0.6em; white-space: nowrap;"><?= addslashes(t('meeting_status_upcoming')) ?></span>`;
            }

            // Action buttons
            let btns = [];
            if (row.status !== 'cancelled') {
                const hasNotulensi = !!(row.notulensi && row.notulensi.trim().length > 0);
                if (hasNotulensi) {
                    btns.push(`<button type="button" class="btn btn-outline-success btn-sm py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" onclick="openNotulensiModal(${row.id})" style="font-size: 0.775rem;">
                        <i class="ti ti-notes"></i> <?= addslashes(t('meeting_btn_notes')) ?>
                    </button>`);
                } else if (row.can_submit_notulensi) {
                    const btnClass = (row.timing_state === 'pending_minutes') ? 'btn-warning text-dark fw-semibold' : 'btn-outline-primary';
                    btns.push(`<button type="button" class="btn ${btnClass} btn-sm py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" onclick="openNotulensiModal(${row.id})" style="font-size: 0.775rem;">
                        <i class="ti ti-edit"></i> <?= addslashes(t('meeting_btn_notes')) ?>
                    </button>`);
                } else {
                    btns.push(`<button type="button" class="btn btn-light btn-sm text-secondary border py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" onclick="openNotulensiModal(${row.id})" style="font-size: 0.775rem;">
                        <i class="ti ti-notes"></i> <?= addslashes(t('meeting_btn_notes')) ?>
                    </button>`);
                }

                btns.push(`<button type="button" class="btn btn-outline-primary btn-sm py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" onclick="openMeetingTasksModal(${row.id})" style="font-size: 0.775rem;">
                    <i class="ti ti-list-check"></i> <?= addslashes(t('meeting_btn_tasks')) ?>
                </button>`);

                if (canPrintSlip) {
                    btns.push(`<a href="<?= site_url('my-bookings/print/') ?>${row.id}?auto=1" target="_blank" class="btn btn-outline-secondary btn-sm py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size: 0.775rem;" title="${escapeHtml(<?= jt('print_door_pass', 'Cetak Slip Pintu') ?>)}">
                        <i class="ti ti-printer"></i> <span>Slip</span>
                    </a>`);
                }
            }
            if (row.can_edit) {
                btns.push(`<a href="<?= site_url('dashboard?edit_booking=') ?>${parseInt(row.id, 10)}" class="btn btn-outline-primary btn-sm py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 0.775rem;" title="${escapeHtml(<?= jt('booking_btn_edit', 'Ubah Jadwal') ?>)}">
                    <i class="ti ti-calendar-time"></i> ${escapeHtml(<?= jt('meeting_btn_edit', 'Ubah') ?>)}
                </a>`);
            }
            if (row.can_check_in) {
                const until = row.check_in_until ? ` (${escapeHtml(<?= jt('checkin_before', 'sebelum') ?>)} ${escapeHtml(row.check_in_until)})` : '';
                btns.unshift(`<button type="button" class="btn btn-success btn-sm py-1 px-3 rounded-pill text-nowrap d-inline-flex align-items-center gap-1" onclick="checkInMeeting(${parseInt(row.id, 10)})" style="font-size: 0.775rem;">
                    <i class="ti ti-door-enter"></i> ${escapeHtml(<?= jt('checkin_btn', 'Check-in') ?>)}${until}
                </button>`);
            } else if (row.checked_in_at && ['upcoming', 'ongoing'].includes(row.timing_state)) {
                btns.unshift(`<span class="badge bg-success-subtle text-success border border-success-subtle align-self-center"><i class="ti ti-check me-1"></i>${escapeHtml(<?= jt('checkin_done', 'Sudah check-in') ?>)} ${escapeHtml(row.checked_in_at.substring(11, 16))}</span>`);
            }
            if (row.can_finish) {
                btns.push(`<button type="button" class="btn btn-outline-danger btn-sm py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" onclick="openNotulensiModal(${row.id})" style="font-size: 0.775rem;">
                    <i class="ti ti-player-stop"></i> <?= addslashes(t('meeting_btn_finish')) ?>
                </button>`);
            }
            if (row.can_cancel) {
                btns.push(`<button type="button" class="btn btn-outline-secondary btn-sm py-1 px-3 rounded-pill" data-title="${escapeHtml(row.title)}" data-date="${escapeHtml(row.meeting_date)}" data-recurring="${row.recurrence_group_id ? '1' : '0'}" onclick="openCancelModal(${parseInt(row.id, 10)}, this.dataset.title, this.dataset.date, this.dataset.recurring === '1')" style="font-size: 0.775rem;">
                    <?= addslashes(t('meeting_btn_cancel')) ?>
                </button>`);
            }

            let cancelReasonHtml = '';
            if (row.status === 'cancelled' && row.cancel_reason) {
                cancelReasonHtml = `
                    <div class="mt-2 p-2 bg-danger-subtle bg-opacity-50 text-danger rounded small" style="font-size: 0.75rem;">
                        <i class="ti ti-info-circle me-1"></i> Alasan: "${escapeHtml(row.cancel_reason)}"
                    </div>
                `;
            }

            html += `
                <div class="card border shadow-xs mb-3 rounded-3 overflow-hidden bg-white">
                    <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1" style="max-width: calc(100% - 110px);">
                            <span style="display:inline-block; width:9px; height:9px; border-radius:50%; background-color:${escapeHtml(color)}; flex-shrink:0;"></span>
                            <span class="fw-bold text-dark text-truncate" style="font-size: 0.85rem;" title="${escapeHtml(row.room_name)}">${escapeHtml(row.room_name)}</span>
                            ${row.branch_name ? `<span class="badge bg-light text-secondary border px-2 py-1 flex-shrink-0" style="font-size: 0.65rem;">${escapeHtml(row.branch_name)}</span>` : ''}
                        </div>
                        <div class="flex-shrink-0 text-end">
                            ${statusBadge}
                        </div>
                    </div>

                    <div class="card-body p-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-2 text-secondary" style="font-size: 0.775rem;">
                            <div class="d-flex align-items-center gap-2">
                                <span class="font-monospace fw-semibold text-primary">
                                    <i class="ti ti-ticket opacity-75"></i> ${escapeHtml(row.booking_code)}
                                </span>
                                <span class="text-muted">&bull;</span>
                                <span class="text-muted"><i class="ti ti-calendar me-1"></i>${formatDate(row.meeting_date)}</span>
                            </div>
                            <div class="d-flex align-items-center gap-1 text-dark fw-medium ms-auto">
                                <i class="ti ti-clock me-1 text-muted"></i> ${escapeHtml(start)} - ${escapeHtml(end)} WIB
                            </div>
                        </div>

                        <h6 class="fw-bold text-dark mb-1 d-flex align-items-center flex-wrap gap-1" style="font-size: 0.925rem; line-height: 1.35;">
                            <span>${escapeHtml(row.title)}</span>${getRecurrenceBadgeHtml(row)}
                        </h6>

                        ${row.agenda ? `<p class="text-secondary small mb-2" style="font-size: 0.8rem; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">${escapeHtml(row.agenda)}</p>` : ''}
                        ${cancelReasonHtml}

                        <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top border-light-subtle mt-2" style="font-size: 0.75rem;">
                            <div class="text-muted text-truncate min-w-0 me-2">
                                <i class="ti ti-user me-1 text-secondary"></i><strong class="text-dark">${escapeHtml(row.host_name)}</strong> <span class="opacity-75">(${escapeHtml(row.host_department || '-')})</span>
                            </div>
                            <div class="flex-shrink-0">
                                ${roleBadge}
                            </div>
                        </div>
                    </div>

                    ${btns.length > 0 ? `
                        <div class="card-footer bg-light bg-opacity-50 border-top py-2 px-3 d-flex flex-wrap justify-content-end gap-2">
                            ${btns.join('')}
                        </div>
                    ` : ''}
                </div>
            `;
        });

        container.innerHTML = html;

        if (loadMoreBox) {
            if (totalAvailable > mobileBookingLimit) {
                loadMoreBox.classList.remove('d-none');
                if (loadMoreText) {
                    loadMoreText.textContent = `${<?= jt('load_more', 'Muat Lebih Banyak') ?>} (${items.length} / ${totalAvailable})`;
                }
            } else {
                loadMoreBox.classList.add('d-none');
            }
        }
    }

    function loadMoreMobileBookings() {
        mobileBookingLimit += 20;
        myBookingsTable.page.len(mobileBookingLimit).draw();
    }

    function clearMobileBookingSearch() {
        const input = document.getElementById('mobileSearchBookingInput');
        if (input) {
            input.value = '';
            $('#btnMobileClearBookingSearch').addClass('d-none');
            resetMobileBookingPage();
            if (myBookingsTable) {
                myBookingsTable.search('').draw();
            }
        }
    }

    let mobileSearchTimer = null;
    $(document).on('input', '#mobileSearchBookingInput', function() {
        const query = this.value;
        if (query.length > 0) {
            $('#btnMobileClearBookingSearch').removeClass('d-none');
        } else {
            $('#btnMobileClearBookingSearch').addClass('d-none');
        }
        clearTimeout(mobileSearchTimer);
        mobileSearchTimer = setTimeout(function() {
            resetMobileBookingPage();
            if (myBookingsTable) {
                myBookingsTable.search(query).draw();
            }
        }, 400);
    });

    // Filter Trigger Handlers
    function setTimingFilter(timing, btnElement) {
        currentTimingFilter = timing;
        resetMobileBookingPage();
        $('#filterPills .btn-filter').removeClass('active');
        $(btnElement).addClass('active');
        myBookingsTable.draw();
    }

    function applyRoleFilter(role) {
        currentRoleFilter = role;
        resetMobileBookingPage();
        myBookingsTable.draw();
    }

    function applyRoomFilter(room) {
        currentRoomFilter = room;
        resetMobileBookingPage();
        myBookingsTable.draw();
    }

    function resetAllFilters() {
        currentTimingFilter = 'all';
        currentRoleFilter = 'all';
        currentRoomFilter = 'all';
        resetMobileBookingPage();

        $('#filterPills .btn-filter').removeClass('active');
        $('#filterPills [data-filter="all"]').addClass('active');

        $('#roleFilter').val('all');
        $('#roomFilter').val('all');

        myBookingsTable.search('').draw();
    }

    const recurrenceRuleLabels = {
        daily: <?= jt('recurring_badge_daily', 'Rutin Harian') ?>,
        weekdays: <?= jt('recurring_badge_weekdays', 'Rutin Hari Kerja') ?>,
        weekly: <?= jt('recurring_badge_weekly', 'Rutin Mingguan') ?>,
        monthly: <?= jt('recurring_badge_monthly', 'Rutin Bulanan') ?>
    };

    function getRecurrenceBadgeHtml(row) {
        if (!row || !row.recurrence_group_id) return '';
        const label = recurrenceRuleLabels[row.recurrence_rule] || <?= jt('recurring_badge_default', 'Rapat Rutin') ?>;
        return `<span class="badge bg-info-subtle text-info border border-info-subtle fw-medium" style="font-size:0.65rem;"><i class="ti ti-repeat me-1"></i>${escapeHtml(label)}</span>`;
    }

    function openCancelModal(bookingId, title, date, isRecurring = false) {
        document.getElementById('cancelBookingId').value = bookingId;
        document.getElementById('cancelMeetingTitle').textContent = title;
        document.getElementById('cancelMeetingDate').textContent = formatDate(date);
        document.getElementById('cancelReason').value = '';
        const seriesBox = document.getElementById('cancelSeriesBox');
        const seriesCheck = document.getElementById('cancelSeriesCheck');
        if (seriesCheck) seriesCheck.checked = false;
        if (seriesBox) {
            if (isRecurring) {
                seriesBox.classList.remove('d-none');
            } else {
                seriesBox.classList.add('d-none');
            }
        }
        const modal = new bootstrap.Modal(document.getElementById('cancelModal'));
        modal.show();
    }

    function submitCancelForm(event) {
        event.preventDefault();
        const form = document.getElementById('cancelForm');
        const formData = new FormData(form);
        const btnSubmit = document.getElementById('btnSubmitCancel');

        Swal.fire({
            title: <?= json_encode(t('cancel_modal_title', 'Batalkan Rapat?')) ?>,
            text: <?= json_encode(t('cancel_modal_help', 'Slot ruangan akan langsung dibebaskan untuk karyawan lain.')) ?>,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: <?= json_encode(t('cancel_modal_btn_submit', 'Ya, Batalkan')) ?>,
            cancelButtonText: <?= json_encode(t('btn_cancel', 'Batal')) ?>,
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Memproses...';

                fetch('<?= site_url("my-bookings/cancel?format=json") ?>', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        btnSubmit.disabled = false;
                        btnSubmit.textContent = <?= jt('cancel_modal_btn_submit', 'Ya, Batalkan Rapat') ?>;

                        if (data.success) {
                            const modalEl = document.getElementById('cancelModal');
                            const modalInstance = bootstrap.Modal.getInstance(modalEl);
                            if (modalInstance) {
                                modalInstance.hide();
                            }

                            // Seamlessly reload DataTable!
                            myBookingsTable.ajax.reload(null, false);

                            Toast.fire({
                                icon: 'success',
                                title: data.message
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: <?= jt('cancel_failed_title', 'Gagal Membatalkan') ?>,
                                text: data.message,
                                confirmButtonColor: '#1e3a8a'
                            });
                        }
                    })
                    .catch(err => {
                        btnSubmit.disabled = false;
                        btnSubmit.textContent = <?= jt('cancel_modal_btn_submit', 'Ya, Batalkan Rapat') ?>;
                        console.error('Error cancelling booking:', err);
                        Swal.fire({
                            icon: 'error',
                            title: <?= jt('system_fail', 'Kesalahan Sistem') ?>,
                            text: <?= jt('failed_connection', 'Terjadi kesalahan saat menghubungi server.') ?>,
                            confirmButtonColor: '#1e3a8a'
                        });
                    });
            }
        });
    }

    function formatDate(dateStr) {
        if (!dateStr) return '-';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const isEnglish = <?= (session('lang') === 'en') ? 'true' : 'false' ?>;
        const months = isEnglish ? ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] : ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const d = parseInt(parts[2], 10);
        const m = parseInt(parts[1], 10) - 1;
        const y = parts[0];
        return `${d < 10 ? '0' + d : d} ${months[m] || parts[1]} ${y}`;
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    // ==========================================
    // Meeting Tasks & Action Items Handlers
    // ==========================================
    const currentUserId = <?= (int) ($current_user['id'] ?? 0) ?>;
    const canManageAllMeetings = <?= can_access_action('update', 'all-meetings') ? 'true' : 'false' ?>;
    const canUpdateOwnMeetings = <?= can_access_action('update', 'my-bookings') ? 'true' : 'false' ?>;
    const canUpdateTasks = <?= can_access_action('update', 'tasks') ? 'true' : 'false' ?>;
    const canDeleteTasks = <?= can_access_action('delete', 'tasks') ? 'true' : 'false' ?>;
    const canDeleteAllMeetings = <?= can_access_action('delete', 'all-meetings') ? 'true' : 'false' ?>;
    let activeTaskBookingId = null;

    function openMeetingTasksModal(bookingId) {
        activeTaskBookingId = bookingId;
        document.getElementById('taskBookingId').value = bookingId;

        // Hide collapse if open
        const collapseEl = document.getElementById('collapseAddMeetingTask');
        if (collapseEl && collapseEl.classList.contains('show')) {
            new bootstrap.Collapse(collapseEl, {
                toggle: false
            }).hide();
        }

        const modal = new bootstrap.Modal(document.getElementById('meetingTasksModal'));
        modal.show();

        loadMeetingTasks(bookingId);
    }

    function loadMeetingTasks(bookingId) {
        const container = document.getElementById('meetingTasksListContainer');
        container.innerHTML = `
            <div class="text-center py-4 text-muted">
                <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                ${escapeHtml(<?= jt('loading_task', 'Memuat daftar tugas...') ?>)}
            </div>
        `;

        fetch('<?= site_url("tasks/by-booking/") ?>' + bookingId)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    if (res.booking) {
                        const dateFormatted = res.booking.meeting_date ? formatDate(res.booking.meeting_date) : '';
                        const roomFormatted = res.booking.room_name ? (' - ' + res.booking.room_name) : '';
                        document.getElementById('taskModalMeetingTitle').textContent = (res.booking.title || '-') + (dateFormatted ? (' (' + dateFormatted + roomFormatted + ')') : '');
                    }
                    populateMeetingTaskAssignees(res.assignees || []);
                    renderMeetingTasks(res.tasks || [], res.can_manage);
                } else {
                    container.innerHTML = `<div class="alert alert-danger py-2 small">${escapeHtml(res.message || <?= jt('task_load_failed', 'Gagal memuat tugas.') ?>)}</div>`;
                }
            })
            .catch(err => {
                console.error('Error fetching tasks:', err);
                container.innerHTML = "<div class='alert alert-danger py-2 small'><?= t('failed_connection', 'Gangguan koneksi server.') ?></div>";
            });
    }

    function populateMeetingTaskAssignees(assignees) {
        const select = document.getElementById('taskAssigneeSelect');
        select.innerHTML = `<option value="" disabled selected>-- ${escapeHtml(<?= jt('tasks_select_pic', 'Pilih Peserta PIC') ?>)} --</option>`;
        if (Array.isArray(assignees)) {
            assignees.forEach(a => {
                select.innerHTML += `<option value="${a.id}">${escapeHtml(a.full_name)} (${escapeHtml(a.department || '-')})</option>`;
            });
        }
    }

    function renderMeetingTasks(tasks, canManageMeeting) {
        const container = document.getElementById('meetingTasksListContainer');

        if (!tasks || tasks.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-muted bg-light rounded border">
                    <i class="ti ti-checklist fs-2 d-block mb-1 text-secondary opacity-50"></i>
                    <div class="small fw-medium"><?= t('no_task') ?></div>
                    <div class="small text-secondary" style="font-size:0.75rem;"><?= t('task_tutor') ?></div>
                </div>
            `;
            return;
        }

        let html = '<div class="list-group list-group-flush border rounded">';
        tasks.forEach(t => {
            const isCompleted = (t.status === 'completed');
            const isInProgress = (t.status === 'in_progress');

            let statusPill = '';
            if (isCompleted) {
                statusPill = '<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.7rem;"><i class="ti ti-check me-1"></i><?= t('completed') ?></span>';
            } else if (isInProgress) {
                statusPill = '<span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size:0.7rem;"><i class="ti ti-loader me-1"></i><?= t('on_progress') ?></span>';
            } else {
                statusPill = '<span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.7rem;"><i class="ti ti-clock me-1"></i><?= t('waiting') ?></span>';
            }

            const isAssignee = (currentUserId === parseInt(t.assigned_to));
            const isCreator = (currentUserId === parseInt(t.created_by));
            const canEdit = canUpdateTasks && (isAssignee || isCreator || canManageMeeting || canManageAllMeetings);
            const canDel = canDeleteTasks && (isCreator || canManageMeeting || canDeleteAllMeetings || canManageAllMeetings);

            let actionBtns = '';
            if (canEdit) {
                if (t.status === 'pending') {
                    actionBtns = `
                        <button type="button" class="btn btn-outline-info btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="updateMeetingTaskStatus(${t.id}, 'in_progress')"><?= t('do') ?></button>
                        <button type="button" class="btn btn-outline-success btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="updateMeetingTaskStatus(${t.id}, 'completed')"><?= t('completed') ?></button>
                    `;
                } else if (t.status === 'in_progress') {
                    actionBtns = `
                        <button type="button" class="btn btn-success btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="updateMeetingTaskStatus(${t.id}, 'completed')"><?= t('completed') ?></button>
                    `;
                } else {
                    actionBtns = `
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="updateMeetingTaskStatus(${t.id}, 'in_progress')"><?= t('reopen') ?></button>
                    `;
                }
            }

            if (canDel) {
                actionBtns += `
                    <button type="button" class="btn btn-light btn-sm text-danger py-0 px-1 ms-1" title="${escapeHtml(<?= jt('delete_task_conf', 'Hapus Task?') ?>)}" onclick="deleteMeetingTask(${t.id})">
                        <i class="ti ti-trash"></i>
                    </button>
                `;
            }

            html += `
                <div class="list-group-item p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="fw-semibold text-dark ${isCompleted ? 'text-decoration-line-through text-muted' : ''}" style="font-size:0.875rem;">
                                    ${escapeHtml(t.title)}
                                </span>
                                ${statusPill}
                            </div>
                            ${t.description ? `<div class="text-secondary small mb-1" style="font-size:0.785rem;">${escapeHtml(t.description)}</div>` : ''}
                            <div class="d-flex flex-wrap align-items-center gap-2 text-secondary small" style="font-size:0.725rem;">
                                <span><i class="ti ti-user me-1"></i>PIC: <strong>${escapeHtml(t.assignee_name)}</strong></span>
                                ${t.due_date ? `<span>&bull; <i class="ti ti-calendar me-1"></i><?= t('deadline') ?>: <strong>${formatDate(t.due_date)}</strong></span>` : ''}
                                <span>&bull; <?= t('created_by') ?>: ${escapeHtml(t.creator_name)}</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            ${actionBtns}
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';

        container.innerHTML = html;
    }

    function toggleAddMeetingTaskCollapse() {
        const el = document.getElementById('collapseAddMeetingTask');
        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(el);
        bsCollapse.toggle();
    }

    function submitAddMeetingTask(event) {
        event.preventDefault();
        const form = document.getElementById('formAddMeetingTask');
        const btn = document.getElementById('btnSubmitAddMeetingTask');

        const formData = new FormData(form);
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

        btn.disabled = true;
        btn.textContent = '<?= t('saving') ?>';

        fetch('<?= site_url("tasks/store") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.textContent = '<?= t('save_task') ?>';

                if (res.status === 'success') {
                    form.reset();
                    toggleAddMeetingTaskCollapse();

                    Toast.fire({
                        icon: 'success',
                        title: res.message || '<?= t('added_task') ?>'
                    });

                    if (activeTaskBookingId) {
                        loadMeetingTasks(activeTaskBookingId);
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: <?= jt('task_add_failed', 'Gagal Menambah Task') ?>,
                        text: res.message || <?= jt('validation_alert') ?>
                    });
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.textContent = '<?= t('save_task') ?>';
                console.error('Error adding task:', err);
                Swal.fire({
                    icon: 'error',
                    title: '<?= t('system_fail') ?>',
                    text: "<?= t('failed_connection', 'Gangguan koneksi server.') ?>"
                });
            });
    }

    function updateMeetingTaskStatus(taskId, newStatus) {
        const formData = new FormData();
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
        formData.append('task_id', taskId);
        formData.append('status', newStatus);

        fetch('<?= site_url("tasks/update-status") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    if (activeTaskBookingId) {
                        loadMeetingTasks(activeTaskBookingId);
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: <?= jt('failed', 'Gagal') ?>,
                        text: res.message || <?= jt('status_fail') ?>
                    });
                }
            })
            .catch(err => console.error('Error updating status:', err));
    }

    function deleteMeetingTask(taskId) {
        Swal.fire({
            title: <?= jt('delete_task_conf', 'Hapus Task?') ?>,
            text: <?= jt('delete_task_alert') ?>,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: <?= jt('btn_delete', 'Hapus') ?>,
            cancelButtonText: <?= jt('cancel', 'Batal') ?>
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
                formData.append('task_id', taskId);

                fetch('<?= site_url("tasks/delete/") ?>' + taskId, {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') {
                            if (activeTaskBookingId) {
                                loadMeetingTasks(activeTaskBookingId);
                            }
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: <?= jt('task_fail', 'Gagal Menghapus') ?>,
                                text: res.message || <?= jt('task_fail') ?>
                            });
                        }
                    })
                    .catch(err => console.error('Error deleting task:', err));
            }
        });
    }

    // ==========================================
    // Meeting Minutes (Notulensi) Handlers
    // ==========================================
    let currentNotulensiBooking = null;

    function openNotulensiModal(bookingId) {
        currentNotulensiBooking = null;
        const modalEl = document.getElementById('notulensiModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();

        loadNotulensiDetail(bookingId);
    }

    function loadNotulensiDetail(bookingId) {
        const isEn = '<?= ($current_lang ?? "indonesian") === "english" ? "1" : "0" ?>' === '1';
        const bodyEl = document.getElementById('notulensiModalBody');
        bodyEl.innerHTML = `
            <div class="text-center py-4 text-muted">
                <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                <?= t('loading_notulen') ?>
            </div>
        `;

        fetch('<?= site_url("dashboard/detail/") ?>' + bookingId)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    const b = res.data;
                    currentNotulensiBooking = b;

                    // Header Info
                    document.getElementById('notulensiModalRoomBadge').textContent = b.room_name + (b.branch_name ? ` (${b.branch_name})` : '');
                    document.getElementById('notulensiModalTitle').textContent = b.title;

                    const statusBadge = document.getElementById('notulensiModalStatusBadge');
                    const hasNotulensi = !!(b.notulensi && b.notulensi.trim().length > 0);
                    const canSubmit = (((currentUserId === parseInt(b.user_id) && canUpdateOwnMeetings) || canManageAllMeetings) && b.status !== 'cancelled');

                    if (b.status === 'cancelled') {
                        statusBadge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fw-semibold';
                        statusBadge.innerHTML = '<i class="ti ti-x me-1"></i> <?= t('cancelled') ?>';
                    } else if (b.status === 'completed' || hasNotulensi) {
                        statusBadge.className = 'badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold';
                        statusBadge.innerHTML = '<i class="ti ti-check me-1"></i> <?= t('completed') ?>';
                    } else {
                        statusBadge.className = 'badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1 fw-semibold';
                        statusBadge.innerHTML = '<i class="ti ti-alert-triangle me-1"></i> <?= t('meetings_filter_pending_minutes') ?>';
                    }

                    renderNotulensiModalBody(b, canSubmit, hasNotulensi);
                } else {
                    bodyEl.innerHTML = `<div class="alert alert-danger py-2 small">${escapeHtml(res.message || '<?= t('failed_notulen') ?>')}</div>`;
                }
            })
            .catch(err => {
                console.error('Error fetching notulensi:', err);
                bodyEl.innerHTML = "<div class='alert alert-danger py-2 small'><?= t('failed_connection') ?></div>";
            });
    }

    function renderNotulensiModalBody(b, canSubmit, hasNotulensi) {
        const bodyEl = document.getElementById('notulensiModalBody');
        const isEn = '<?= ($current_lang ?? "indonesian") === "english" ? "1" : "0" ?>' === '1';

        let prepSection = '';
        if (b.things_to_bring && b.things_to_bring.trim().length > 0) {
            prepSection += `
                <div class="card border border-warning-subtle bg-warning bg-opacity-10 rounded-3 mb-3">
                    <div class="card-body py-2 px-3 d-flex align-items-start gap-2">
                        <div class="rounded-circle bg-warning bg-opacity-25 text-warning-emphasis d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 28px; height: 28px;">
                            <i class="ti ti-briefcase fs-6"></i>
                        </div>
                        <div class="small">
                            <strong class="text-dark d-block mb-1"><?= t('meetings_prep') ?></strong>
                            <span class="text-secondary" style="line-height: 1.45;">${escapeHtml(b.things_to_bring)}</span>
                        </div>
                    </div>
                </div>
            `;
        }
        if (b.attachment_file) {
            const fileUrl = '<?= site_url("my-bookings/attachment/") ?>' + parseInt(b.id, 10);
            prepSection += `
                <div class="card border border-light-subtle rounded-3 mb-3 bg-white">
                    <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 text-truncate me-2">
                            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">
                                <i class="ti ti-paperclip fs-6"></i>
                            </div>
                            <div class="text-truncate small">
                                <span class="text-muted d-block" style="font-size: 0.7rem;"><?= t('attch_material') ?></span>
                                <strong class="text-dark text-truncate">${escapeHtml(b.attachment_name || b.attachment_file)}</strong>
                            </div>
                        </div>
                        <a href="${fileUrl}" target="_blank" download class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1 text-nowrap" style="font-size: 0.775rem;">
                            <i class="ti ti-download"></i> <span><?= t('download') ?></span>
                        </a>
                    </div>
                </div>
            `;
        }

        const metaHeader = `
            <div class="card border border-light-subtle bg-light bg-opacity-50 rounded-3 mb-3">
                <div class="card-body p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex flex-column gap-1">
                            <div class="d-flex align-items-center gap-2 text-secondary small">
                                <span class="d-inline-flex align-items-center gap-1 text-dark fw-medium">
                                    <i class="ti ti-calendar text-primary"></i> ${formatDate(b.meeting_date)}
                                </span>
                                <span class="text-muted">&bull;</span>
                                <span class="d-inline-flex align-items-center gap-1 text-dark fw-medium">
                                    <i class="ti ti-clock text-primary"></i> ${escapeHtml((b.start_time || '').substring(0, 5))} - ${escapeHtml((b.end_time || '').substring(0, 5))} WIB
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-1 text-secondary small">
                                <i class="ti ti-user text-muted"></i>
                                <span><?= t('meetings_role_host') ?>: <strong class="text-dark">${escapeHtml(b.host_name)}</strong> <span class="text-muted">(${escapeHtml(b.host_department || '-')})</span></span>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-white text-primary border font-monospace px-3 py-1 rounded-2 shadow-xs" style="font-size: 0.775rem;">
                                <i class="ti ti-ticket me-1"></i>${escapeHtml(b.booking_code)}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            ${prepSection}
        `;

        if (hasNotulensi) {
            let formattedSubmittedAt = '';
            if (b.notulensi_submitted_at) {
                formattedSubmittedAt = escapeHtml(b.notulensi_submitted_at.substring(0, 16).replace('T', ' '));
            }

            bodyEl.innerHTML = metaHeader + `
                <div id="viewMyMeetingsNotulensi">
                    <div class="card border rounded-3 overflow-hidden mb-3 shadow-2xs">
                        <div class="card-header bg-white border-bottom py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.725rem;">
                                    <i class="ti ti-circle-check"></i> <?= t('official_notulen') ?>
                                </span>
                                <span class="text-muted small" style="font-size: 0.75rem;">
                                    <?= t('submittedby') ?> <strong class="text-dark">${escapeHtml(b.notulis_name || b.host_name)}</strong>
                                    ${formattedSubmittedAt ? `&bull; ${formattedSubmittedAt}` : ''}
                                </span>
                            </div>
                            ${canSubmit ? `
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-1 px-3 d-inline-flex align-items-center gap-1 ms-auto" style="font-size: 0.75rem;" onclick="toggleMyMeetingsEditNotulensi()">
                                    <i class="ti ti-edit"></i> <span><?= t('edit_notulen') ?></span>
                                </button>
                            ` : ''}
                        </div>
                        <div class="card-body p-3 bg-white">
                            <div class="p-3 rounded-3 bg-light bg-opacity-50 border border-light-subtle text-dark" style="white-space: pre-wrap; font-size: 0.875rem; line-height: 1.65; min-height: 90px; border-left: 3px solid #10b981 !important;">${escapeHtml(b.notulensi)}</div>
                        </div>
                    </div>
                </div>

                ${canSubmit ? `
                    <div id="formMyMeetingsNotulensiWrapper" class="d-none">
                        <div class="card border-primary border-opacity-25 bg-white rounded-3 mb-3 shadow-sm">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                    <h6 class="fw-bold text-dark mb-0 small d-flex align-items-center gap-1">
                                        <i class="ti ti-edit text-primary"></i> <?= t('update_notulen') ?>
                                    </h6>
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill py-1 px-3" style="font-size: 0.75rem;" onclick="toggleMyMeetingsEditNotulensi()"><?= t('btn_cancel') ?></button>
                                </div>
                                <form onsubmit="submitMyMeetingsNotulensi(event)">
                                    <input type="hidden" name="booking_id" value="${b.id}">
                                    <div class="mb-3">
                                        <textarea class="form-control rounded-3" name="notulensi" rows="6" required style="font-size: 0.875rem; line-height: 1.5;">${escapeHtml(b.notulensi)}</textarea>
                                    </div>
                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1" onclick="toggleMyMeetingsEditNotulensi()"><?= t('btn_cancel') ?></button>
                                        <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1 shadow-xs">
                                            <i class="ti ti-device-floppy"></i> <span><?= t('btn_save_changes') ?></span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                ` : ''}
            `;
        } else {
            if (canSubmit) {
                bodyEl.innerHTML = metaHeader + `
                    <div class="card border-primary border-opacity-25 bg-white rounded-3 shadow-sm">
                        <div class="card-body p-3">
                            <div class="alert alert-warning border border-warning-subtle mb-3 p-3 rounded-3 small d-flex align-items-start gap-2">
                                <i class="ti ti-alert-triangle text-warning fs-5 flex-shrink-0 mt-1"></i>
                                <div>
                                    <?= t('alert_notulen') ?>
                                </div>
                            </div>
                            <form onsubmit="submitMyMeetingsNotulensi(event)">
                                <input type="hidden" name="booking_id" value="${b.id}">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark mb-1">
                                        <?= t('summary_notulen') ?> <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control rounded-3" name="notulensi" rows="7" required placeholder="<?= t('placeholder_notulen') ?>" style="font-size:0.875rem;"></textarea>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                                    <span class="text-secondary small d-inline-flex align-items-center gap-1" style="font-size:0.75rem;">
                                        <i class="ti ti-shield-check text-success"></i> <?= t('sop_notulen') ?>
                                    </span>
                                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1 shadow-xs">
                                        <i class="ti ti-check"></i> <span><?= t('save_notulen') ?></span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                `;
            } else {
                var rawNote = '<?= t('note_notulen') ?>';
                let useNote = rawNote.replaceAll("________", () => escapeHtml(b.host_name));
                bodyEl.innerHTML = metaHeader + `
                    <div class="text-center py-5 text-muted bg-light bg-opacity-50 rounded-3 border">
                        <i class="ti ti-notes-off fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        <div class="fw-semibold text-dark small mb-1"><?= t('alert_notulen_2') ?></div>
                        <div class="small text-secondary px-3" style="font-size:0.785rem;">
                            ${useNote}
                        </div>
                    </div>
                `;
            }
        }
    }

    function toggleMyMeetingsEditNotulensi() {
        const formEl = document.getElementById('formMyMeetingsNotulensiWrapper');
        if (formEl) {
            formEl.classList.toggle('d-none');
        }
    }

    function submitMyMeetingsNotulensi(event) {
        event.preventDefault();
        const form = event.target;
        const btn = form.querySelector('button[type="submit"]');
        const formData = new FormData(form);
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

        if (btn) {
            btn.disabled = true;
            btn.textContent = '<?= t('saving') ?>';
        }

        fetch('<?= site_url("my-bookings/submit-notulensi") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = '<?= t('save_notulen_btn') ?>';
                }

                if (res.status === 'success') {
                    Toast.fire({
                        icon: 'success',
                        title: res.message || '<?= t('success_save_notulen') ?>'
                    });

                    // Reload DataTables and refresh modal
                    if (myBookingsTable) {
                        myBookingsTable.ajax.reload(null, false);
                    }
                    if (currentNotulensiBooking && currentNotulensiBooking.id) {
                        loadNotulensiDetail(currentNotulensiBooking.id);
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('failed_save_notulen') ?>',
                        text: res.message
                    });
                }
            })
            .catch(err => {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = '<?= t('save_notulen_btn') ?>';
                }
                console.error('Error submitting notulensi:', err);
                Swal.fire({
                    icon: 'error',
                    title: '<?= t('network_error') ?>',
                    text: "<?= t('failed_connection') ?>"
                });
            });
    }

    function checkInMeeting(bookingId) {
        const formData = new FormData();
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
        formData.append('booking_id', bookingId);

        fetch('<?= site_url("my-bookings/check-in") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                Swal.fire({
                    icon: res.success ? 'success' : 'error',
                    title: res.success ? <?= jt('checkin_btn', 'Check-in') ?> : <?= jt('failed', 'Gagal') ?>,
                    text: res.message
                });
                if (myBookingsTable) myBookingsTable.ajax.reload(null, false);
            })
            .catch(err => {
                console.error('Error checking in:', err);
                Swal.fire({
                    icon: 'error',
                    title: <?= jt('system_fail', 'Kesalahan Sistem') ?>,
                    text: <?= jt('failed_connection', 'Gagal terhubung ke server.') ?>
                });
            });
    }

    // Finish meeting early handler
    function finishMeetingEarly(bookingId, meetingTitle) {
        var rawNote = '<?= t('ask_finish_early') ?>';
        let useNote = rawNote.replaceAll("_____", escapeHtml(meetingTitle));
        Swal.fire({
            title: '<?= t('finish_early') ?>',
            html: useNote,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="ti ti-player-stop me-1"></i> <?= t('tasks_btn_complete') ?>',
            cancelButtonText: '<?= t('cancel') ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
                formData.append('booking_id', bookingId);

                fetch('<?= site_url("my-bookings/finish") ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') {
                            Toast.fire({
                                icon: 'success',
                                title: res.message
                            });
                            if (myBookingsTable) {
                                myBookingsTable.ajax.reload(null, false);
                            }
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: <?= jt('failed', 'Gagal') ?>,
                                text: res.message || <?= jt('meeting_close_failed', 'Gagal menyelesaikan rapat.') ?>
                            });
                        }
                    })
                    .catch(err => {
                        console.error('Error finishing booking:', err);
                        Swal.fire({
                            icon: 'error',
                            title: '<?= t('system_fail') ?>',
                            text: "<?= t('failed_connection') ?>"
                        });
                    });
            }
        });
    }

    // Auto-refresh table every 20s if tab is visible
    setInterval(() => {
        if (document.visibilityState === 'visible' && myBookingsTable) {
            myBookingsTable.ajax.reload(null, false);
        }
    }, 20000);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && myBookingsTable) {
            myBookingsTable.ajax.reload(null, false);
        }
    });
</script>

<?= $this->endSection() ?>