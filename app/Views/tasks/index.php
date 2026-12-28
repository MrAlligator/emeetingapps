<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
    /* Mobile Responsive Optimizations */
    @media (max-width: 767.98px) {
        .desktop-table-view {
            display: none !important;
        }

        #taskCardsMobileWrapper {
            display: block !important;
        }

        .card-custom-task {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }

        .card-custom-task > .card-body {
            padding: 0 !important;
        }
    }

    @media (min-width: 768px) {
        .desktop-table-view {
            display: block !important;
        }

        #taskCardsMobileWrapper {
            display: none !important;
        }
    }
</style>

<!-- Page Header -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold text-dark mb-1"><?= t('tasks_page_title') ?></h1>
        <p class="text-secondary small mb-0"><?= t('tasks_page_desc') ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" onclick="loadMyTasks()">
            <i class="ti ti-refresh"></i> <?= t('btn_refresh') ?>
        </button>
    </div>
</div>

<!-- Metric Counters -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-secondary small fw-medium"><?= t('tasks_stat_total') ?></span>
                    <span class="badge bg-primary-subtle text-primary rounded-circle p-2 d-inline-flex align-items-center justify-content-center" style="width:32px; height:32px;">
                        <i class="ti ti-list-check fs-6"></i>
                    </span>
                </div>
                <div class="h3 fw-bold text-dark mb-0" id="counterTotal"><?= $counts['total'] ?></div>
                <div class="text-secondary small" style="font-size:0.75rem;"><?= t('tasks_stat_total_sub') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-secondary small fw-medium"><?= t('status_pending') ?></span>
                    <span class="badge bg-warning-subtle text-warning rounded-circle p-2 d-inline-flex align-items-center justify-content-center" style="width:32px; height:32px;">
                        <i class="ti ti-clock fs-6"></i>
                    </span>
                </div>
                <div class="h3 fw-bold text-warning mb-0" id="counterPending"><?= $counts['pending'] ?></div>
                <div class="text-secondary small" style="font-size:0.75rem;"><?= t('tasks_stat_pending_sub') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-secondary small fw-medium"><?= t('status_in_progress') ?></span>
                    <span class="badge bg-info-subtle text-info rounded-circle p-2 d-inline-flex align-items-center justify-content-center" style="width:32px; height:32px;">
                        <i class="ti ti-player-play fs-6"></i>
                    </span>
                </div>
                <div class="h3 fw-bold text-info mb-0" id="counterInProgress"><?= $counts['in_progress'] ?></div>
                <div class="text-secondary small" style="font-size:0.75rem;"><?= t('tasks_stat_inprogress_sub') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-secondary small fw-medium"><?= t('status_completed') ?></span>
                    <span class="badge bg-success-subtle text-success rounded-circle p-2 d-inline-flex align-items-center justify-content-center" style="width:32px; height:32px;">
                        <i class="ti ti-check fs-6"></i>
                    </span>
                </div>
                <div class="h3 fw-bold text-success mb-0" id="counterCompleted"><?= $counts['completed'] ?></div>
                <div class="text-secondary small" style="font-size:0.75rem;"><?= t('tasks_stat_completed_sub') ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Task Table Card -->
<div class="card card-custom-task">
    <div class="card-header py-3 bg-white border-bottom">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <!-- Filter Pills -->
            <div class="btn-group btn-group-sm" role="group" aria-label="Filter status task">
                <button type="button" class="btn btn-outline-secondary active" data-filter="all" onclick="filterTasks('all', this)">
                    <?= t('dt_all') ?>
                </button>
                <button type="button" class="btn btn-outline-secondary" data-filter="pending" onclick="filterTasks('pending', this)">
                    <?= t('status_pending') ?>
                </button>
                <button type="button" class="btn btn-outline-secondary" data-filter="in_progress" onclick="filterTasks('in_progress', this)">
                    <?= t('status_in_progress') ?>
                </button>
                <button type="button" class="btn btn-outline-secondary" data-filter="completed" onclick="filterTasks('completed', this)">
                    <?= t('status_completed') ?>
                </button>
            </div>

            <!-- Search input desktop -->
            <div class="input-group input-group-sm d-none d-md-flex" style="max-width: 260px;">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
                <input type="text" class="form-control border-start-0" id="searchTaskInput" placeholder="<?= t('tasks_search_placeholder') ?>" onkeyup="filterBySearch()">
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive desktop-table-view">
            <table class="table table-hover align-middle mb-0" id="tasksTable">
                <thead class="table-light text-secondary" style="font-size: 0.8rem; letter-spacing: 0.03em;">
                    <tr>
                        <th class="ps-3 py-3" style="width: 32%;"><?= t('col_task_title_desc') ?></th>
                        <th class="py-3" style="width: 25%;"><?= t('col_meeting_room') ?></th>
                        <th class="py-3" style="width: 15%;"><?= t('col_deadline') ?></th>
                        <th class="py-3" style="width: 15%;"><?= t('col_status') ?></th>
                        <th class="text-end pe-3 py-3" style="width: 13%;"><?= t('col_quick_actions') ?></th>
                    </tr>
                </thead>
                <tbody id="tasksTbody" style="font-size: 0.875rem;">
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                            <?= t('loading_task') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards View (Android & Mobile Browsers) -->
        <div id="taskCardsMobileWrapper">
            <!-- Mobile App-Style Search Bar -->
            <div class="px-2 pt-2 pb-3">
                <div class="input-group shadow-xs rounded-pill overflow-hidden border bg-white">
                    <span class="input-group-text bg-white border-0 text-muted ps-3 pe-2">
                        <i class="ti ti-search fs-5"></i>
                    </span>
                    <input type="text" class="form-control border-0 ps-1 shadow-none" id="mobileSearchTaskInput" placeholder="<?= t('tasks_search_placeholder', 'Cari tugas atau rapat...') ?>" style="font-size: 0.875rem;">
                    <button class="btn btn-white border-0 text-muted pe-3 d-none" type="button" id="btnMobileClearTaskSearch" onclick="clearMobileTaskSearch()">
                        <i class="ti ti-x fs-6"></i>
                    </button>
                </div>
            </div>

            <!-- Mobile Cards Container -->
            <div id="taskCardsMobile"></div>

            <!-- Load More Button -->
            <div id="taskCardsMobileLoadMore" class="d-none text-center pt-2 pb-4">
                <button type="button" class="btn btn-light border text-secondary px-4 py-2 rounded-pill shadow-xs w-100 fw-semibold" style="font-size: 0.85rem;" onclick="loadMoreMobileTasks()">
                    <i class="ti ti-chevron-down me-1"></i> <span id="taskLoadMoreText"><?= t('load_more', 'Muat Lebih Banyak') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let allTasksData = [];
    let allFilteredTasks = [];
    let currentFilter = 'all';
    let mobileTaskLimit = 20;

    document.addEventListener('DOMContentLoaded', function() {
        loadMyTasks();
    });

    function loadMyTasks() {
        fetch('<?= site_url("tasks/my-tasks") ?>')
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    allTasksData = res.data || [];

                    // Update counter widgets
                    if (res.counts) {
                        document.getElementById('counterTotal').textContent = res.counts.total || 0;
                        document.getElementById('counterPending').textContent = res.counts.pending || 0;
                        document.getElementById('counterInProgress').textContent = res.counts.in_progress || 0;
                        document.getElementById('counterCompleted').textContent = res.counts.completed || 0;
                    }

                    renderTasksTable();
                } else {
                    showErrorTable(res.message || <?= jt('task_load_failed', 'Gagal mengambil data tugas.') ?>);
                }
            })
            .catch(err => {
                console.error('Error fetching tasks:', err);
                showErrorTable(<?= jt('failed_connection', 'Terjadi gangguan saat memuat data dari server.') ?>);
            });
    }

    function filterTasks(status, btnEl) {
        currentFilter = status;
        mobileTaskLimit = 20;
        document.querySelectorAll('[data-filter]').forEach(b => b.classList.remove('active'));
        if (btnEl) btnEl.classList.add('active');
        renderTasksTable();
    }

    function filterBySearch() {
        mobileTaskLimit = 20;
        renderTasksTable();
    }

    function renderTasksTable() {
        const tbody = document.getElementById('tasksTbody');
        const desktopSearchVal = (document.getElementById('searchTaskInput')?.value || '').toLowerCase().trim();
        const mobileSearchVal = (document.getElementById('mobileSearchTaskInput')?.value || '').toLowerCase().trim();
        const searchVal = mobileSearchVal || desktopSearchVal;

        let filtered = allTasksData.filter(item => {
            if (currentFilter !== 'all' && item.status !== currentFilter) {
                return false;
            }
            if (searchVal) {
                const title = (item.title || '').toLowerCase();
                const desc = (item.description || '').toLowerCase();
                const mTitle = (item.meeting_title || '').toLowerCase();
                const rName = (item.room_name || '').toLowerCase();
                if (!title.includes(searchVal) && !desc.includes(searchVal) && !mTitle.includes(searchVal) && !rName.includes(searchVal)) {
                    return false;
                }
            }
            return true;
        });

        allFilteredTasks = filtered;

        // Render Desktop Table
        if (tbody) {
            if (filtered.length === 0) {
                tbody.innerHTML = `<tr>
                    <td colspan="5" class="text-center py-5 text-muted">
                        <i class="ti ti-checklist fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        <div class="fw-medium"><?= t('task_empty') ?></div>
                        <div class="small text-secondary"><?= t('task_table_note') ?></div>
                    </td>
                </tr>`;
            } else {
                const todayStr = '<?= date('Y-m-d') ?>';
                let html = '';
                filtered.forEach(task => {
                    // Due date calculation
                    let dueBadge = `<span class="text-muted small"><?= t('no_deadline') ?></span>`;
                    if (task.due_date) {
                        const isOverdue = (task.due_date < todayStr && task.status !== 'completed');
                        const isToday = (task.due_date === todayStr && task.status !== 'completed');

                        if (isOverdue) {
                            dueBadge = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle d-inline-flex align-items-center gap-1">
                                <i class="ti ti-alert-triangle"></i> <?= t('tasks_overdue') ?> (${formatDateIndo(task.due_date)})
                            </span>`;
                        } else if (isToday) {
                            dueBadge = `<span class="badge bg-warning-subtle text-warning border border-warning-subtle d-inline-flex align-items-center gap-1">
                                <i class="ti ti-clock"></i> <?= t('tasks_today') ?> (${formatDateIndo(task.due_date)})
                            </span>`;
                        } else {
                            dueBadge = `<span class="text-dark small d-inline-flex align-items-center gap-1">
                                <i class="ti ti-calendar text-muted"></i> ${formatDateIndo(task.due_date)}
                            </span>`;
                        }
                    }

                    // Status badge
                    let statusPill = '';
                    if (task.status === 'completed') {
                        statusPill = `<span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1">
                            <i class="ti ti-check"></i> <?= t('completed') ?>
                        </span>`;
                    } else if (task.status === 'in_progress') {
                        statusPill = `<span class="badge bg-info-subtle text-info border border-info-subtle d-inline-flex align-items-center gap-1">
                            <i class="ti ti-loader"></i> <?= t('on_progress') ?>
                        </span>`;
                    } else {
                        statusPill = `<span class="badge bg-warning-subtle text-warning border border-warning-subtle d-inline-flex align-items-center gap-1">
                            <i class="ti ti-clock"></i> <?= t('status_pending') ?>
                        </span>`;
                    }

                    // Quick actions buttons
                    const canUpdateTask = <?= can_access_action('update', 'tasks') ? 'true' : 'false' ?>;
                    let actionButtons = '<span class="text-muted small">-</span>';
                    if (canUpdateTask) {
                        if (task.status === 'pending') {
                            actionButtons = `
                                <button type="button" class="btn btn-outline-info btn-sm py-1 px-2 d-inline-flex align-items-center gap-1" title="<?= t('task_do_title') ?>" onclick="updateTaskStatus(${task.id}, 'in_progress')">
                                    <i class="ti ti-player-play"></i> <?= t('do') ?>
                                </button>
                                <button type="button" class="btn btn-outline-success btn-sm py-1 px-2 d-inline-flex align-items-center gap-1" title="<?= t('task_completed_title') ?>" onclick="updateTaskStatus(${task.id}, 'completed')">
                                    <i class="ti ti-check"></i> <?= t('completed') ?>
                                </button>
                            `;
                        } else if (task.status === 'in_progress') {
                            actionButtons = `
                                <button type="button" class="btn btn-success btn-sm py-1 px-2 d-inline-flex align-items-center gap-1" title="<?= t('task_markdone_title') ?>" onclick="updateTaskStatus(${task.id}, 'completed')">
                                    <i class="ti ti-check"></i> <?= t('tasks_btn_complete') ?>
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" title="<?= t('task_reset_title') ?>" onclick="updateTaskStatus(${task.id}, 'pending')">
                                    <?= t('tasks_btn_reset') ?>
                                </button>
                            `;
                        } else {
                            actionButtons = `
                                <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" title="<?= t('task_reopen_title') ?>" onclick="updateTaskStatus(${task.id}, 'in_progress')">
                                    <i class="ti ti-rotate"></i> <?= t('tasks_btn_reopen') ?>
                                </button>
                            `;
                        }
                    }

                    const roomColor = task.color_code || '#2563eb';
                    const descHtml = task.description ? `<div class="text-secondary small mt-1" style="font-size: 0.775rem;">${escapeHtml(task.description)}</div>` : '';

                    html += `
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold text-dark ${task.status === 'completed' ? 'text-decoration-line-through text-muted' : ''}">${escapeHtml(task.title)}</div>
                                ${descHtml}
                            </td>
                            <td>
                                <div class="fw-medium text-dark small">${escapeHtml(task.meeting_title)}</div>
                                <div class="d-flex align-items-center gap-1 mt-1">
                                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; background-color:${escapeHtml(roomColor)};"></span>
                                    <span class="text-secondary small" style="font-size:0.75rem;">${escapeHtml(task.room_name)} &bull; ${formatDateIndo(task.meeting_date)}</span>
                                </div>
                            </td>
                            <td>${dueBadge}</td>
                            <td>${statusPill}</td>
                            <td class="text-end pe-3">
                                <div class="d-flex justify-content-end gap-1">
                                    ${actionButtons}
                                </div>
                            </td>
                        </tr>
                    `;
                });
                tbody.innerHTML = html;
            }
        }

        // Render Mobile Cards
        renderMobileTaskCards();
    }

    function renderMobileTaskCards() {
        const container = document.getElementById('taskCardsMobile');
        const loadMoreBox = document.getElementById('taskCardsMobileLoadMore');
        const loadMoreText = document.getElementById('taskLoadMoreText');
        if (!container) return;

        const totalAvailable = allFilteredTasks.length;
        const items = allFilteredTasks.slice(0, mobileTaskLimit);

        if (!items || items.length === 0) {
            container.innerHTML = `
                <div class="card border-0 bg-light py-5 text-center my-3 rounded-3">
                    <div class="card-body">
                        <i class="ti ti-checklist fs-1 text-muted opacity-50 mb-2"></i>
                        <h6 class="fw-bold text-dark mb-1"><?= t('task_empty') ?></h6>
                        <p class="text-secondary small mb-0"><?= t('task_table_note') ?></p>
                    </div>
                </div>
            `;
            if (loadMoreBox) loadMoreBox.classList.add('d-none');
            return;
        }

        const todayStr = '<?= date('Y-m-d') ?>';
        let html = '';
        items.forEach(task => {
            // Due date calculation
            let dueBadge = `<span class="text-muted small"><?= t('no_deadline') ?></span>`;
            if (task.due_date) {
                const isOverdue = (task.due_date < todayStr && task.status !== 'completed');
                const isToday = (task.due_date === todayStr && task.status !== 'completed');

                if (isOverdue) {
                    dueBadge = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle d-inline-flex align-items-center gap-1">
                        <i class="ti ti-alert-triangle"></i> <?= t('tasks_overdue') ?> (${formatDateIndo(task.due_date)})
                    </span>`;
                } else if (isToday) {
                    dueBadge = `<span class="badge bg-warning-subtle text-warning border border-warning-subtle d-inline-flex align-items-center gap-1">
                        <i class="ti ti-clock"></i> <?= t('tasks_today') ?> (${formatDateIndo(task.due_date)})
                    </span>`;
                } else {
                    dueBadge = `<span class="text-dark small d-inline-flex align-items-center gap-1">
                        <i class="ti ti-calendar text-muted"></i> ${formatDateIndo(task.due_date)}
                    </span>`;
                }
            }

            // Status badge
            let statusPill = '';
            if (task.status === 'completed') {
                statusPill = `<span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1" style="font-size:0.7rem;">
                    <i class="ti ti-check"></i> <?= t('completed') ?>
                </span>`;
            } else if (task.status === 'in_progress') {
                statusPill = `<span class="badge bg-info-subtle text-info border border-info-subtle d-inline-flex align-items-center gap-1" style="font-size:0.7rem;">
                    <i class="ti ti-loader"></i> <?= t('on_progress') ?>
                </span>`;
            } else {
                statusPill = `<span class="badge bg-warning-subtle text-warning border border-warning-subtle d-inline-flex align-items-center gap-1" style="font-size:0.7rem;">
                    <i class="ti ti-clock"></i> <?= t('status_pending') ?>
                </span>`;
            }

            // Quick actions buttons
            let actionButtons = '';
            if (<?= can_access_action('update', 'tasks') ? 'true' : 'false' ?>) {
                if (task.status === 'pending') {
                    actionButtons = `
                        <button type="button" class="btn btn-outline-info btn-sm py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" style="font-size:0.775rem;" title="<?= t('task_do_title') ?>" onclick="updateTaskStatus(${task.id}, 'in_progress')">
                            <i class="ti ti-player-play"></i> <?= t('do') ?>
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sm py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" style="font-size:0.775rem;" title="<?= t('task_completed_title') ?>" onclick="updateTaskStatus(${task.id}, 'completed')">
                            <i class="ti ti-check"></i> <?= t('completed') ?>
                        </button>
                    `;
                } else if (task.status === 'in_progress') {
                    actionButtons = `
                        <button type="button" class="btn btn-success btn-sm py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" style="font-size:0.775rem;" title="<?= t('task_markdone_title') ?>" onclick="updateTaskStatus(${task.id}, 'completed')">
                            <i class="ti ti-check"></i> <?= t('tasks_btn_complete') ?>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-3 rounded-pill" style="font-size:0.775rem;" title="<?= t('task_reset_title') ?>" onclick="updateTaskStatus(${task.id}, 'pending')">
                            <?= t('tasks_btn_reset') ?>
                        </button>
                    `;
                } else {
                    actionButtons = `
                        <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-3 rounded-pill" style="font-size:0.775rem;" title="<?= t('task_reopen_title') ?>" onclick="updateTaskStatus(${task.id}, 'in_progress')">
                            <i class="ti ti-rotate"></i> <?= t('tasks_btn_reopen') ?>
                        </button>
                    `;
                }
            }

            const roomColor = task.color_code || '#2563eb';
            const descHtml = task.description ? `<div class="text-secondary small mt-1" style="font-size: 0.8rem; line-height: 1.4;">${escapeHtml(task.description)}</div>` : '';

            html += `
                <div class="card border shadow-xs mb-3 rounded-3 overflow-hidden bg-white">
                    <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                            <span style="display:inline-block; width:9px; height:9px; border-radius:50%; background-color:${escapeHtml(roomColor)}; flex-shrink:0;"></span>
                            <span class="fw-bold text-dark text-truncate" style="font-size: 0.85rem;">${escapeHtml(task.room_name)}</span>
                            <span class="text-secondary small">&bull; ${formatDateIndo(task.meeting_date)}</span>
                        </div>
                        <div class="flex-shrink-0 text-end">
                            ${statusPill}
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="text-secondary small mb-1" style="font-size: 0.775rem;">
                            <i class="ti ti-calendar-event me-1"></i>${escapeHtml(task.meeting_title)}
                        </div>
                        <h6 class="fw-bold text-dark mb-1 ${task.status === 'completed' ? 'text-decoration-line-through text-muted' : ''}" style="font-size: 0.925rem;">
                            ${escapeHtml(task.title)}
                        </h6>
                        ${descHtml}
                        <div class="d-flex align-items-center justify-content-between pt-2 border-top border-light-subtle mt-2">
                            <div>${dueBadge}</div>
                        </div>
                    </div>
                    ${actionButtons ? `
                        <div class="card-footer bg-light bg-opacity-50 border-top py-2 px-3 d-flex flex-wrap justify-content-end gap-2">
                            ${actionButtons}
                        </div>
                    ` : ''}
                </div>
            `;
        });

        container.innerHTML = html;

        if (loadMoreBox) {
            if (totalAvailable > mobileTaskLimit) {
                loadMoreBox.classList.remove('d-none');
                if (loadMoreText) {
                    loadMoreText.textContent = `${<?= jt('load_more', 'Muat Lebih Banyak') ?>} (${items.length} / ${totalAvailable})`;
                }
            } else {
                loadMoreBox.classList.add('d-none');
            }
        }
    }

    function loadMoreMobileTasks() {
        mobileTaskLimit += 20;
        renderMobileTaskCards();
    }

    function clearMobileTaskSearch() {
        const input = document.getElementById('mobileSearchTaskInput');
        if (input) {
            input.value = '';
            $('#btnMobileClearTaskSearch').addClass('d-none');
            mobileTaskLimit = 20;
            renderTasksTable();
        }
    }

    $(document).on('input', '#mobileSearchTaskInput', function() {
        const query = this.value;
        if (query.length > 0) {
            $('#btnMobileClearTaskSearch').removeClass('d-none');
        } else {
            $('#btnMobileClearTaskSearch').addClass('d-none');
        }
        mobileTaskLimit = 20;
        renderTasksTable();
    });

    function updateTaskStatus(taskId, newStatus) {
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
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message,
                        showConfirmButton: false,
                        timer: 2000
                    });
                    loadMyTasks();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: <?= jt('failed', 'Gagal') ?>,
                        text: res.message
                    });
                }
            })
            .catch(err => {
                console.error('Error updating task:', err);
                Swal.fire({
                    icon: 'error',
                    title: '<?= t('system_fail') ?>',
                    text: "<?= t('failed_connection') ?>"
                });
            });
    }

    function showErrorTable(msg) {
        document.getElementById('tasksTbody').innerHTML = `
            <tr>
                <td colspan="5" class="text-center py-4 text-danger small">
                    <i class="ti ti-alert-circle me-1"></i> ${escapeHtml(msg)}
                </td>
            </tr>
        `;
    }

    function formatDateIndo(dateStr) {
        if (!dateStr) return '-';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const isEn = <?= (session('lang') === 'en') ? 'true' : 'false' ?>;
        const months = isEn ? ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] : ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const m = parseInt(parts[1], 10) - 1;
        return parts[2] + ' ' + (months[m] || parts[1]) + ' ' + parts[0];
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }
</script>

<?= $this->endSection() ?>