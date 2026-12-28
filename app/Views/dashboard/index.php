<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<style>
    /* Room Status Cards (InApp style) */
    .room-status-card {
        background: #ffffff;
        border: 1px solid #e5e5e5;
        border-radius: 0.5rem;
        padding: 1.15rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .room-status-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }

    .room-status-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.725rem;
        font-weight: 600;
        padding: 0.2rem 0.55rem;
        border-radius: 4px;
        width: fit-content;
    }

    .room-status-chip.available {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }

    .room-status-chip.occupied {
        background: #fff1f2;
        color: #9f1239;
        border: 1px solid #fecdd3;
    }

    .room-status-chip .status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
    }

    .room-status-chip.available .status-dot {
        background-color: #059669;
    }

    .room-status-chip.occupied .status-dot {
        background-color: #e11d48;
    }

    /* Calendar & Timeline */
    .room-quick-filter-strip {
        display: flex;
        align-items: center;
        gap: 6px;
        overflow-x: auto;
        white-space: nowrap;
        flex-wrap: nowrap !important;
        padding-bottom: 3px;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
    }

    .room-quick-filter-strip::-webkit-scrollbar {
        height: 4px;
    }

    .room-quick-filter-strip::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
        border-radius: 4px;
    }

    .btn-filter-room {
        border: 1px solid #e5e5e5;
        background: #ffffff;
        color: #404040;
        font-size: 0.775rem;
        font-weight: 500;
        padding: 0.25rem 0.65rem;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        transition: all 0.15s ease;
        flex-shrink: 0;
        cursor: pointer;
    }

    .btn-filter-room:hover {
        background: #f8fafc;
        color: #171717;
        border-color: #cbd5e1;
    }

    .btn-filter-room.active-filter {
        background: #E66239 !important;
        color: #ffffff !important;
        border-color: #E66239 !important;
    }

    .btn-filter-room.active-filter .room-color-dot {
        box-shadow: 0 0 0 1px #ffffff;
    }

    .room-color-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .timeline-stream-item {
        position: relative;
        padding-left: 1.25rem;
        padding-bottom: 1.25rem;
        border-left: 2px solid #e5e5e5;
    }

    .timeline-stream-item:last-child {
        padding-bottom: 0;
        border-left-color: transparent;
    }

    .timeline-stream-dot {
        position: absolute;
        left: -6px;
        top: 4px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #ffffff;
        border: 2px solid #a3a3a3;
    }

    .timeline-stream-item.is-now .timeline-stream-dot {
        border-color: #FB2C36;
        background: #FB2C36;
    }

    .timeline-stream-item.is-upcoming .timeline-stream-dot {
        border-color: #00C951;
        background: #ffffff;
    }

    .timeline-stream-item.is-past .timeline-stream-dot {
        border-color: #d4d4d4;
        background: #e5e5e5;
    }

    /* Modal Booking Styling & Participant Cards */
    #bookingModal .modal-dialog {
        max-width: 920px;
    }

    .participant-card {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.65rem 0.85rem;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.15s ease-in-out;
        user-select: none;
        height: 100%;
        margin-bottom: 0;
    }

    .participant-card:hover {
        border-color: #cbd5e1;
        background-color: #f8fafc;
    }

    .participant-card.is-selected {
        background-color: rgba(230, 98, 57, 0.05);
        border-color: #E66239;
        box-shadow: 0 0 0 1px rgba(230, 98, 57, 0.25);
    }

    .participant-card .participant-checkbox {
        width: 1.15rem;
        height: 1.15rem;
        margin: 0 !important;
        flex-shrink: 0;
        cursor: pointer;
        float: none !important;
    }

    .participant-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background-color: #f1f5f9;
        color: #475569;
        font-size: 0.775rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }

    .participant-card.is-selected .participant-avatar {
        background-color: #E66239;
        color: #ffffff;
    }

    .participant-info {
        min-width: 0;
        flex-grow: 1;
    }

    .participant-name {
        font-size: 0.85rem;
        font-weight: 600;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.25;
    }

    .participant-meta {
        font-size: 0.725rem;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }

    .participant-card.is-selected .participant-name {
        color: #E66239;
    }
</style>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1"><?= t('dash_schedule_title') ?></h1>
        <p class="text-secondary mb-0 small"><?= t('dash_schedule_desc') ?></p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm bg-white" style="width: auto; min-width: 180px;">
            <span class="input-group-text bg-white border-end-0 text-muted ps-2 pe-1">
                <i class="ti ti-map-pin"></i>
            </span>
            <select id="dashboardBranchFilter" class="form-select form-select-sm border-start-0 fw-semibold text-dark" style="box-shadow: none;" onchange="changeDashboardBranch(this.value)">
                <option value="" <?= empty($selected_branch_id) ? 'selected' : '' ?>><?= t('dash_all_branches') ?></option>
                <?php if (!empty($branches)): ?>
                    <?php foreach ($branches as $br): ?>
                        <option value="<?= $br['id'] ?>" <?= ((int)$selected_branch_id === (int)$br['id']) ? 'selected' : '' ?>>
                            <?= esc($br['name']) ?> (<?= esc($br['city']) ?>)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>
        <?php $canCreateBooking = (can_access_action('create', 'dashboard') || can_access_action('create', 'my-bookings')); ?>
        <?php if ($canCreateBooking): ?>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2 px-3" style="min-height: 38px;" onclick="openBookingModal()">
                <i class="ti ti-plus fs-5"></i>
                <span><?= t('dash_book_room') ?></span>
            </button>
        <?php endif; ?>
    </div>
</div>

<?php
$unclosedCreatorMeetings = $unclosed_creator_meetings ?? [];
$unclosedCount           = count($unclosedCreatorMeetings);
?>
<?php if ($unclosedCount > 0): ?>
    <div id="unclosedMeetingsBanner" class="card border-warning-subtle bg-warning-subtle bg-opacity-25 shadow-xs mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-2">
                <div class="d-flex align-items-start gap-2">
                    <div class="rounded-circle bg-warning text-dark d-inline-flex align-items-center justify-content-center flex-shrink-0 mt-0.5" style="width: 30px; height: 30px;">
                        <i class="ti ti-bell-ringing fs-6"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark small" id="unclosedBannerTitle">
                            <?= html_escape(str_replace('__COUNT__', (string) $unclosedCount, t('reminder_unclosed_title', 'Anda memiliki __COUNT__ rapat selesai yang belum ditutup'))) ?>
                        </div>
                        <div class="text-secondary" style="font-size: 0.75rem;">
                            <?= t('reminder_unclosed_desc', 'Lengkapi notulensi atau tandai selesai agar status rapat tercatat rapi.') ?>
                        </div>
                    </div>
                </div>
                <?php if ($unclosedCount > 3): ?>
                    <a href="<?= site_url('my-bookings') ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3 py-1 align-self-start align-self-md-center text-nowrap" style="font-size: 0.75rem;">
                        <?= t('reminder_view_all_my_meetings', 'Lihat Semua di Rapat Saya') ?>
                    </a>
                <?php endif; ?>
            </div>

            <div class="d-flex flex-column gap-2" id="unclosedMeetingsList">
                <?php foreach (array_slice($unclosedCreatorMeetings, 0, 3) as $um): ?>
                    <div class="bg-white border rounded-3 px-3 py-2 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2" data-unclosed-id="<?= (int) $um['id'] ?>">
                        <div style="min-width: 0;">
                            <div class="fw-semibold text-dark small text-truncate"><?= html_escape($um['title']) ?></div>
                            <div class="text-muted" style="font-size: 0.74rem;">
                                <i class="ti ti-calendar me-1"></i><?= html_escape($um['meeting_date']) ?>
                                &bull; <?= html_escape(substr((string) $um['start_time'], 0, 5)) ?> - <?= html_escape(substr((string) $um['end_time'], 0, 5)) ?> WIB
                                <?php if (!empty($um['room_name'])): ?>
                                    &bull; <?= html_escape($um['room_name']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <button type="button" class="btn btn-sm btn-warning text-dark fw-semibold py-1 px-2.5 d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;" onclick="openNotulensiFromReminder(<?= (int) $um['id'] ?>)">
                                <i class="ti ti-notes"></i>
                                <span><?= t('fill_minutes', 'Isi Notulensi') ?></span>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2.5 d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;" onclick="quickCloseUnclosedMeeting(<?= (int) $um['id'] ?>, this)">
                                <i class="ti ti-check"></i>
                                <span><?= t('reminder_btn_quick_close', 'Tutup Cepat') ?></span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card p-3 border rounded-2 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="icon-shape icon-md bg-primary bg-opacity-10 text-primary rounded-2">
                    <i class="ti ti-calendar-event fs-4"></i>
                </div>
                <div>
                    <div class="text-secondary small fw-medium"><?= t('dash_stat_today_meetings') ?></div>
                    <h3 class="fw-bold mb-0 fs-4 text-dark" id="counterTodayMeetings"><?= (int)$count_today_meetings ?></h3>
                    <small class="text-muted" style="font-size:0.75rem;"><?= t('dash_stat_scheduled_agendas') ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card p-3 border rounded-2 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="icon-shape icon-md bg-success bg-opacity-10 text-success rounded-2">
                    <i class="ti ti-circle-check fs-4"></i>
                </div>
                <div>
                    <div class="text-secondary small fw-medium"><?= t('dash_stat_available_rooms') ?></div>
                    <h3 class="fw-bold mb-0 fs-4 text-success" id="counterAvailableRooms"><?= (int)$available_rooms_count ?></h3>
                    <small class="text-muted" style="font-size:0.75rem;" id="counterTotalActiveRooms">/ <?= (int)$total_active_rooms ?> <?= t('dash_room_unit') ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card p-3 border rounded-2 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="icon-shape icon-md bg-danger bg-opacity-10 text-danger rounded-2">
                    <i class="ti ti-clock-pause fs-4"></i>
                </div>
                <div>
                    <div class="text-secondary small fw-medium"><?= t('dash_stat_occupied_rooms') ?></div>
                    <h3 class="fw-bold mb-0 fs-4 text-danger" id="counterOccupiedRooms"><?= (int)$occupied_rooms_count ?></h3>
                    <small class="text-muted" style="font-size:0.75rem;"><?= t('dash_stat_sessions_ongoing') ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card p-3 border rounded-2 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="icon-shape icon-md bg-info bg-opacity-10 text-info rounded-2">
                    <i class="ti ti-user-check fs-4"></i>
                </div>
                <div>
                    <div class="text-secondary small fw-medium"><?= t('dash_stat_your_schedule') ?></div>
                    <h3 class="fw-bold mb-0 fs-4 text-dark"><?= (int)$count_my_today_meetings ?></h3>
                    <small class="text-muted" style="font-size:0.75rem;"><?= t('dash_stat_host_invitee') ?></small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 fw-bold text-dark mb-0"><?= t('dash_realtime_title') ?></h2>
            <div class="text-secondary small" style="font-size:0.75rem;"><?= t('dash_realtime_desc') ?></div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-success-subtle text-success border border-success-subtle small d-inline-flex align-items-center gap-1 px-2 py-1" id="liveSyncBadge">
                <span class="spinner-grow spinner-grow-sm text-success" style="width: 6px; height: 6px;" role="status"></span>
                <span><?= t('dash_live_sync_active') ?></span>
            </span>
            <span class="badge bg-light text-dark border font-monospace small d-inline-flex align-items-center gap-1 px-2 py-1">
                <i class="ti ti-clock text-secondary"></i>
                <span id="liveClock"><?= date('H:i:s') ?> WIB</span>
            </span>
        </div>
    </div>
    <div class="card-body p-3">
        <div class="row g-3" id="roomStatusGrid">
            <?php foreach ($rooms_status as $rs): ?>
                <?php
                $r = $rs['room'];
                $is_occ = $rs['is_occupied'];
                $cur = $rs['current_meeting'];
                $nxt = $rs['next_meeting'];
                ?>
                <div class="col-md-6 col-lg-4 col-xl-3">
                    <div class="room-status-card">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <h3 class="h6 fw-bold text-dark mb-0"><?= html_escape($r['name']) ?></h3>
                                        <?php if (!empty($r['branch_name'])): ?>
                                            <span class="badge bg-light text-secondary border" style="font-size:0.65rem;"><?= html_escape($r['branch_name']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-secondary small mt-1" style="font-size:0.75rem;">
                                        <i class="ti ti-users me-1"></i><?= (int)$r['capacity'] ?> <?= t('dash_people_unit') ?> &bull; <?= html_escape($r['floor']) ?>
                                    </div>
                                </div>
                                <span class="room-color-dot" style="background-color: <?= html_escape($r['color_code']) ?>; width: 10px; height: 10px; border: 1px solid rgba(0,0,0,0.1);" title="<?= t('dash_room_color') ?>"></span>
                            </div>

                            <div class="my-3">
                                <?php if ($is_occ): ?>
                                    <div class="room-status-chip occupied mb-2">
                                        <span class="status-dot"></span>
                                        <span><?= t('dash_stat_occupied_rooms') ?></span>
                                    </div>
                                    <div class="fw-semibold text-dark text-truncate small" title="<?= html_escape($cur['title']) ?>"><?= html_escape($cur['title']) ?></div>
                                    <div class="text-secondary small mt-1" style="font-size:0.75rem;">
                                        <?= t('dash_ends_at') ?> <strong><?= substr($cur['end_time'], 0, 5) ?> WIB</strong> &bull; Host: <?= html_escape($cur['host_name']) ?>
                                    </div>
                                <?php else: ?>
                                    <div class="room-status-chip available mb-2">
                                        <span class="status-dot"></span>
                                        <span><?= t('dash_available_now') ?></span>
                                    </div>
                                    <?php if ($nxt): ?>
                                        <div class="text-dark small" style="font-size:0.775rem;">
                                            <?= t('dash_vacant_until') ?> <strong><?= substr($nxt['start_time'], 0, 5) ?> WIB</strong>
                                        </div>
                                        <div class="text-secondary text-truncate small mt-1" style="font-size:0.725rem;">
                                            Agenda: <?= html_escape($nxt['title']) ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-secondary small" style="font-size:0.775rem;">
                                            <?= t('dash_available_all_day') ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="pt-2 border-top">
                            <?php if (!$is_occ): ?>
                                <?php if (!empty($canCreateBooking)): ?>
                                    <button type="button" class="btn btn-outline-primary btn-sm w-100 fw-medium d-inline-flex align-items-center justify-content-center gap-1" onclick="quickBookRoom(<?= $r['id'] ?>)">
                                        <i class="ti ti-plus"></i> <?= t('dash_btn_book_now') ?>
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted small d-block text-center"><?= t('dash_available_now') ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php
                                $can_finish = !empty($cur['can_finish']);
                                ?>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-light btn-sm flex-grow-1 text-secondary border" onclick="showMeetingDetailById(<?= $cur['id'] ?>)">
                                        <?= t('dash_btn_session_details') ?>
                                    </button>
                                    <?php if ($can_finish): ?>
                                        <button type="button" class="btn btn-outline-danger btn-sm px-2 d-inline-flex align-items-center gap-1" title="<?= t('dash_btn_finish') ?>" data-title="<?= html_escape($cur['title']) ?>" onclick="finishMeetingEarly(<?= (int) $cur['id'] ?>, this.dataset.title)">
                                            <i class="ti ti-player-stop"></i> <?= t('dash_btn_finish') ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Kolom Kiri: Kalender Utama (8 Kolom) -->
    <div class="col-lg-8 col-xl-8">
        <div class="card mb-3 border">
            <div class="card-body p-3">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-2 pb-2 border-bottom">
                    <!-- Dropdown Filter Ruangan -->
                    <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width: 460px;">
                        <span class="small fw-semibold text-secondary d-flex align-items-center gap-1 text-nowrap" style="font-size: 0.8rem;">
                            <i class="ti ti-door fs-5 text-primary"></i> <?= t('dash_filter_room') ?>
                        </span>
                        <div class="input-group input-group-sm">
                            <select id="roomFilterSelect" class="form-select form-select-sm" onchange="filterByRoom(this.value)">
                                <option value=""><?= t('dash_all_rooms') ?> (<?= count($rooms) ?> <?= t('dash_room_unit') ?>)</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?= $room['id'] ?>">
                                        <?= html_escape($room['name']) ?> (<?= html_escape($room['floor']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-outline-secondary d-none" type="button" id="btnResetRoomFilter" onclick="filterByRoom('')" title="<?= t('meetings_filter_reset') ?>">
                                <i class="ti ti-x"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Legenda Kalender Rapi -->
                    <div class="d-flex align-items-center gap-3 text-secondary bg-light border rounded px-3 py-1 flex-shrink-0" style="font-size: 0.775rem;">
                        <span class="d-inline-flex align-items-center gap-2">
                            <span style="width: 10px; height: 10px; background-color: #E66239; border-radius: 2px; display: inline-block;"></span>
                            <span class="fw-semibold text-dark"><?= t('dash_legend_scheduled') ?></span>
                        </span>
                        <span class="text-muted opacity-50">&bull;</span>
                        <span class="d-inline-flex align-items-center gap-2">
                            <span style="width: 10px; height: 10px; background-color: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 2px; display: inline-block;"></span>
                            <span class="text-secondary"><?= t('dash_legend_available') ?></span>
                        </span>
                    </div>
                </div>

                <!-- Akses Cepat Tombol Ruangan (1 Baris Horizontal Scroll, Tidak Menumpuk) -->
                <div class="room-quick-filter-strip">
                    <button type="button" class="btn-filter-room active-filter" data-room-id="" onclick="filterByRoom('')">
                        <?= t('dt_all') ?>
                    </button>
                    <?php foreach ($rooms as $room): ?>
                        <button type="button" class="btn-filter-room" data-room-id="<?= $room['id'] ?>" onclick="filterByRoom('<?= $room['id'] ?>')">
                            <span class="room-color-dot" style="background-color: <?= html_escape($room['color_code']) ?>;"></span>
                            <span><?= html_escape($room['name']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-3 p-md-4 position-relative">
                <div id="calendarLoading" class="position-absolute top-50 start-50 translate-middle text-center bg-white p-3 rounded border shadow-sm" style="display:none; z-index:10;">
                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                    <div class="small fw-semibold text-dark"><?= t('dash_loading_schedule') ?></div>
                </div>

                <div id="calendar"></div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Timeline Agenda Hari Ini (4 Kolom) -->
    <div class="col-lg-4 col-xl-4">
        <div class="card h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold text-dark mb-0"><?= t('dash_today_agenda') ?></h2>
                    <div class="text-secondary small" style="font-size:0.75rem;"><?= date('l, d F Y') ?></div>
                </div>
                <span class="badge bg-light text-secondary border small" id="todayMeetingCountBadge"><?= count($today_meetings) ?> <?= t('dash_session_unit') ?></span>
            </div>
            <div class="card-body p-3" id="todayTimelineContainer" style="max-height: 640px; overflow-y: auto;">
                <?php if (empty($today_meetings)): ?>
                    <div class="py-5 text-center">
                        <div class="text-muted mb-2 fs-2"><i class="ti ti-calendar-off"></i></div>
                        <div class="fw-semibold text-dark small mb-1"><?= t('dash_no_meetings_today') ?></div>
                        <p class="text-secondary small mb-3" style="font-size:0.75rem;"><?= t('dash_all_rooms_free') ?></p>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="openBookingModal()">
                            <i class="ti ti-plus me-1"></i> <?= t('dash_create_meeting') ?>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column">
                        <?php foreach ($today_meetings as $tm): ?>
                            <?php
                            $is_past = (date('H:i:s') > $tm['end_time'] || $tm['status'] === 'completed');
                            $is_now  = (date('H:i:s') >= $tm['start_time'] && date('H:i:s') <= $tm['end_time'] && $tm['status'] === 'confirmed');
                            $stream_state = $is_now ? 'is-now' : ($is_past ? 'is-past' : 'is-upcoming');
                            ?>
                            <div class="timeline-stream-item <?= $stream_state ?>">
                                <span class="timeline-stream-dot"></span>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark small font-monospace" style="font-size: 0.775rem;">
                                        <?= substr($tm['start_time'], 0, 5) ?> - <?= substr($tm['end_time'], 0, 5) ?> WIB
                                    </span>
                                    <?php if ($is_now): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle text-uppercase" style="font-size:0.65rem;"><?= t('meeting_status_ongoing', 'BERLANGSUNG') ?></span>
                                    <?php elseif ($is_past): ?>
                                        <span class="badge bg-light text-secondary border text-uppercase" style="font-size:0.65rem;"><?= t('completed', 'SELESAI') ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle text-uppercase" style="font-size:0.65rem;"><?= t('meetings_filter_upcoming', 'MENDATANG') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="fw-semibold text-dark small mb-1"><?= html_escape($tm['title']) ?></div>
                                <div class="d-flex justify-content-between align-items-center text-secondary small" style="font-size:0.725rem;">
                                    <span>
                                        <i class="ti ti-door text-secondary me-1"></i><?= html_escape($tm['room_name']) ?>
                                        <?php if (!empty($tm['branch_name'])): ?>
                                            <span class="badge bg-light text-secondary border ms-1" style="font-size:0.625rem;"><?= html_escape($tm['branch_name']) ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <span><i class="ti ti-user text-secondary me-1"></i><?= html_escape($tm['host_name']) ?></span>
                                </div>
                                <div class="mt-2 d-flex justify-content-end align-items-center gap-2">
                                    <?php if ($tm['can_check_in']): ?>
                                        <button type="button" class="btn btn-success btn-sm py-0 px-2 text-nowrap me-auto" style="font-size:0.75rem;" onclick="checkInMeeting(<?= (int) $tm['id'] ?>)">
                                            <i class="ti ti-door-enter me-1"></i><?= html_escape(t('checkin_btn', 'Check-in')) ?><?= $tm['check_in_until'] ? ' (' . html_escape(t('checkin_before', 'sebelum')) . ' ' . $tm['check_in_until'] . ')' : '' ?>
                                        </button>
                                    <?php elseif (!empty($tm['checked_in_at']) && !$is_past): ?>
                                        <span class="text-success small me-auto" style="font-size:0.725rem;"><i class="ti ti-check me-1"></i><?= html_escape(t('checkin_done', 'Sudah check-in')) ?> <?= substr($tm['checked_in_at'], 11, 5) ?></span>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-primary text-decoration-none" style="font-size:0.75rem;" onclick="showMeetingDetailById(<?= $tm['id'] ?>)">
                                        <?= t('dash_details_participants', 'Rincian & Peserta') ?> &rarr;
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bookingModal" tabindex="-1" aria-labelledby="bookingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="bookingForm" onsubmit="submitBooking(event)">
                <?= csrf_field() ?>
                <input type="hidden" id="bookEditId" name="booking_id" value="">
                <input type="hidden" id="bookRemoveAttachment" name="remove_attachment" value="0">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="bookingModalLabel"><?= t('booking_form_title') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <?php if (!empty($unclosed_creator_meetings)): ?>
                        <div id="bookingUnclosedNudge" class="alert alert-warning border-warning-subtle py-2 px-3 small mb-3 d-flex align-items-start gap-2" role="status">
                            <i class="ti ti-alert-circle fs-5 text-warning flex-shrink-0 mt-0.5"></i>
                            <div class="flex-grow-1">
                                <span id="bookingUnclosedNudgeText"><?= html_escape(str_replace('__COUNT__', (string) count($unclosed_creator_meetings), t('reminder_booking_nudge', 'Pengingat: Anda masih memiliki __COUNT__ rapat sebelumnya yang belum ditutup. Anda tetap dapat membuat jadwal baru.'))) ?></span>
                                <a href="<?= site_url('my-bookings') ?>" class="fw-semibold text-dark text-decoration-underline ms-1"><?= t('nav_my_bookings', 'Rapat Saya') ?></a>
                            </div>
                        </div>
                    <?php endif; ?>
                    <!-- Live Conflict Alert Box (C-4) -->
                    <div id="conflictAlert" class="alert d-none mb-3" role="alert"></div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="bookRoomId" class="form-label small fw-semibold"><?= t('room_select') ?> <span class="text-danger">*</span></label>
                            <select class="form-select" id="bookRoomId" name="room_id" required onchange="onRoomChanged(); checkConflictLive();">
                                <option value="" disabled selected>-- <?= t('room_select') ?> --</option>
                                <?php
                                $rooms_for_modal = !empty($all_rooms) ? $all_rooms : $rooms;
                                $rooms_by_branch = array();
                                foreach ($rooms_for_modal as $rm) {
                                    $b_name = !empty($rm['branch_name']) ? ($rm['branch_name'] . (!empty($rm['branch_city']) ? ' (' . $rm['branch_city'] . ')' : '')) : 'Pusat / Lainnya';
                                    $rooms_by_branch[$b_name][] = $rm;
                                }
                                ?>
                                <?php foreach ($rooms_by_branch as $bGroup => $bRooms): ?>
                                    <optgroup label="<?= html_escape($bGroup) ?>">
                                        <?php foreach ($bRooms as $room): ?>
                                            <option value="<?= $room['id'] ?>"
                                                data-branch-id="<?= $room['branch_id'] ?? '' ?>"
                                                data-branch-name="<?= html_escape($room['branch_name'] ?? '') ?>"
                                                data-capacity="<?= (int)$room['capacity'] ?>"
                                                data-floor="<?= html_escape($room['floor']) ?>"
                                                data-facilities='<?= json_encode($room['facilities'] ?? array()) ?>'>
                                                <?= html_escape($room['name']) ?> (<?= html_escape($room['floor']) ?> - <?= t('capacity') ?>: <?= (int)$room['capacity'] ?> <?= t('dash_people_unit') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <div id="roomMetaBadge" class="mt-2 small text-muted"></div>
                        </div>

                        <div class="col-md-6">
                            <label for="bookDate" class="form-label small fw-semibold"><?= t('meeting_date') ?> <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="bookDate" name="meeting_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required onchange="onBookDateChanged(); checkConflictLive();">
                        </div>

                        <div class="col-md-6">
                            <label for="bookStartTime" class="form-label small fw-semibold"><?= t('start_time') ?> <span class="text-danger">*</span></label>
                            <select class="form-select" id="bookStartTime" name="start_time" required onchange="onStartTimeChanged(); checkConflictLive();">
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="bookEndTime" class="form-label small fw-semibold"><?= t('end_time') ?> <span class="text-danger">*</span></label>
                            <select class="form-select" id="bookEndTime" name="end_time" required onchange="checkConflictLive();">
                            </select>
                        </div>

                        <?php if ($check_in_minutes > 0): ?>
                            <div class="col-12 mt-2">
                                <small class="text-muted"><i class="ti ti-door-enter me-1"></i><?= html_escape(str_replace('___', (string) $check_in_minutes, t('checkin_form_hint', 'Ruangan dilepas otomatis jika belum ada yang check-in ___ menit setelah rapat mulai.'))) ?></small>
                            </div>
                        <?php endif; ?>

                        <div class="col-12" id="recurrenceFieldsWrapper">
                            <div class="row g-3 p-2.5 mx-0 bg-light border rounded-3">
                                <div class="col-md-6 mt-0 py-1">
                                    <label for="bookRecurrenceType" class="form-label small fw-semibold mb-1">
                                        <i class="ti ti-repeat me-1 text-primary"></i><?= t('recurring_label', 'Pengulangan Rapat') ?>
                                    </label>
                                    <select class="form-select form-select-sm" id="bookRecurrenceType" name="recurrence_type" onchange="onRecurrenceTypeChanged();">
                                        <option value="none"><?= t('recurring_opt_none', 'Tidak Berulang (Satu Sesi)') ?></option>
                                        <option value="daily"><?= t('recurring_opt_daily', 'Setiap Hari') ?></option>
                                        <option value="weekdays"><?= t('recurring_opt_weekdays', 'Hari Kerja (Senin - Jumat)') ?></option>
                                        <option value="weekly"><?= t('recurring_opt_weekly', 'Mingguan (Hari yang Sama)') ?></option>
                                        <option value="monthly"><?= t('recurring_opt_monthly', 'Bulanan (Tanggal yang Sama)') ?></option>
                                    </select>
                                </div>
                                <div class="col-md-6 mt-0 py-1 d-none" id="recurrenceUntilCol">
                                    <?php
                                    $cfgSingleMaxDays    = max(1, (int) app_setting('booking_max_advance_days', '30'));
                                    $cfgRecurringMaxDays = max($cfgSingleMaxDays, (int) app_setting('booking_max_recurring_days', '90'));
                                    $recHintTpl          = t('recurring_max_hint_dyn', 'Maks. __SESSIONS__ sesi dalam __DAYS__ hari ke depan.');
                                    $recHintText         = str_replace(['__SESSIONS__', '__DAYS__'], [(string) \App\Services\BookingService::MAX_RECURRING_OCCURRENCES, (string) $cfgRecurringMaxDays], $recHintTpl);
                                    ?>
                                    <label for="bookRecurrenceUntil" class="form-label small fw-semibold mb-1">
                                        <?= t('recurring_until_label', 'Ulangi Sampai Tanggal') ?> <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" class="form-control form-control-sm" id="bookRecurrenceUntil" name="recurrence_until" onchange="checkConflictLive();">
                                    <small class="text-muted d-block mt-1" style="font-size: 0.7rem;"><?= html_escape($recHintText) ?></small>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="bookTitle" class="form-label small fw-semibold"><?= t('form_meeting_title') ?> <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="bookTitle" name="title" maxlength="150" required>
                        </div>

                        <div class="col-12">
                            <label for="bookAgenda" class="form-label small fw-semibold"><?= t('form_agenda') ?></label>
                            <textarea class="form-control" id="bookAgenda" name="agenda" rows="3"></textarea>
                        </div>

                        <div class="col-md-6">
                            <label for="bookThingsToBring" class="form-label small fw-semibold d-flex justify-content-between align-items-center">
                                <span><i class="ti ti-briefcase me-1 text-primary"></i><?= t('required_equipment') ?></span>
                                <span class="badge bg-light text-secondary border fw-normal" style="font-size:0.68rem;"><?= t('optional') ?></span>
                            </label>
                            <input type="text" class="form-control" id="bookThingsToBring" name="things_to_bring">
                            <small class="text-muted" style="font-size: 0.7rem;"><?= t('form_book_note') ?></small>
                        </div>

                        <div class="col-md-6">
                            <label for="bookAttachment" class="form-label small fw-semibold d-flex justify-content-between align-items-center">
                                <span><i class="ti ti-paperclip me-1 text-primary"></i><?= t('attch_material') ?></span>
                                <span class="badge bg-light text-secondary border fw-normal" style="font-size:0.68rem;"><?= t('optional') ?></span>
                            </label>
                            <input type="file" class="form-control" id="bookAttachment" name="attachment_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.png,.jpg,.jpeg">
                            <small class="text-muted" style="font-size: 0.7rem;"><?= t('attch_note') ?></small>
                            <div id="existingAttachmentBox" class="mt-2 p-2 bg-light border rounded d-none">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <div class="small text-truncate" style="min-width: 0;">
                                        <i class="ti ti-file-check text-primary me-1"></i>
                                        <span class="text-secondary"><?= t('booking_current_attachment', 'Lampiran saat ini:') ?></span>
                                        <a href="#" target="_blank" id="existingAttachmentLink" class="fw-semibold text-decoration-none ms-1"></a>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 flex-shrink-0" id="btnToggleRemoveAttachment" onclick="toggleRemoveExistingAttachment()" style="font-size: 0.72rem;">
                                        <?= t('booking_remove_attachment', 'Hapus lampiran') ?>
                                    </button>
                                </div>
                                <div id="existingAttachmentSubhint" class="text-muted mt-1" style="font-size: 0.68rem;">
                                    <?= t('booking_replace_attachment_hint', 'Pilih file baru di atas jika ingin mengganti lampiran ini.') ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                                <label class="form-label small fw-semibold mb-0"><?= t('meetings_role_participant') ?></label>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:0.75rem;">
                                        <i class="ti ti-users me-1"></i><span id="selectedCountBadge">0</span> <?= t('selected') ?>
                                    </span>
                                    <button type="button" class="btn btn-link text-danger p-0 small text-decoration-none d-none" id="btnClearSelectedParticipants" onclick="clearSelectedParticipants()" style="font-size: 0.75rem;">
                                        <i class="ti ti-trash me-1"></i><?= t('delete_all') ?>
                                    </button>
                                </div>
                            </div>

                            <!-- Area Tagging Peserta Terpilih -->
                            <div id="selectedParticipantsContainer" class="p-2 mb-2 bg-white border rounded d-flex flex-wrap gap-1 align-items-center" style="min-height: 40px; max-height: 100px; overflow-y: auto;">
                                <span class="text-muted small fst-italic" id="noSelectedNotice" style="font-size:0.8rem;"><?= t('no_participant') ?></span>
                            </div>

                            <!-- Toolbar Pencarian & Filter Divisi -->
                            <div class="row g-2 mb-2">
                                <div class="col-md-7">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-secondary border-end-0"><i class="ti ti-search"></i></span>
                                        <input type="text" class="form-control border-start-0" id="searchParticipantInput" placeholder="<?= t('dt_search_participant') ?>" oninput="filterParticipantsList()">
                                        <button class="btn btn-outline-secondary d-none" type="button" id="btnClearParticipantSearch" onclick="clearParticipantSearch()"><i class="ti ti-x"></i></button>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <select class="form-select form-select-sm" id="filterParticipantDept" onchange="filterParticipantsList()">
                                        <option value="">-- <?= t('filter_all_departments') ?> --</option>
                                        <?php if (!empty($departments)): ?>
                                            <?php foreach ($departments as $dept): ?>
                                                <option value="<?= $dept['id'] ?>"><?= html_escape($dept['name']) ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Daftar Calon Peserta -->
                            <div class="card p-2 bg-light border" style="max-height: 220px; overflow-y: auto;">
                                <?php if (!empty($users)): ?>
                                    <div class="row g-2" id="participantsCheckboxList">
                                        <?php foreach ($users as $u): ?>
                                            <?php
                                            $u_dept_id = (int)($u['department_id'] ?? 0);
                                            $u_dept_name = !empty($u['department_name']) ? $u['department_name'] : (!empty($u['department']) ? $u['department'] : 'Internal');
                                            $u_pos_name  = !empty($u['position_name']) ? $u['position_name'] : 'Staff';
                                            $u_meta      = $u_pos_name . ' &bull; ' . $u_dept_name;
                                            $initial     = strtoupper(substr(trim($u['full_name']), 0, 1));
                                            $search_corpus = strtolower($u['full_name'] . ' ' . $u['username'] . ' ' . $u['email'] . ' ' . $u_dept_name . ' ' . $u_pos_name);
                                            ?>
                                            <div class="col-md-6 participant-item"
                                                data-user-id="<?= $u['id'] ?>"
                                                data-name="<?= html_escape($u['full_name']) ?>"
                                                data-meta="<?= html_escape($u_pos_name . ' - ' . $u_dept_name) ?>"
                                                data-dept-id="<?= $u_dept_id ?>"
                                                data-search="<?= html_escape($search_corpus) ?>">
                                                <label class="participant-card" for="user_<?= $u['id'] ?>">
                                                    <input class="form-check-input participant-checkbox"
                                                        type="checkbox"
                                                        name="participants[]"
                                                        value="<?= $u['id'] ?>"
                                                        id="user_<?= $u['id'] ?>"
                                                        onchange="onParticipantToggled(this)">
                                                    <div class="participant-avatar overflow-hidden">
                                                        <?php if (!empty($u['avatar']) && file_exists(FCPATH . 'uploads/avatars/' . $u['avatar'])): ?>
                                                            <img src="<?= base_url('uploads/avatars/' . $u['avatar']) ?>" alt="Avatar" class="w-100 h-100 object-fit-cover rounded-circle">
                                                        <?php else: ?>
                                                            <?= $initial ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="participant-info">
                                                        <div class="participant-name" title="<?= html_escape($u['full_name']) ?>"><?= html_escape($u['full_name']) ?></div>
                                                        <div class="participant-meta" title="<?= html_escape($u_pos_name . ' - ' . $u_dept_name) ?>"><?= $u_meta ?></div>
                                                    </div>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div id="noParticipantMatch" class="text-muted small text-center py-4 d-none">
                                        <i class="ti ti-user-x fs-3 d-block mb-1 text-secondary"></i>
                                        <?= t('no_employee_match') ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-muted small py-2 text-center"><?= t('no_employee_remain') ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal"><?= t('btn_cancel') ?></button>
                    <button type="submit" class="btn btn-navy" id="btnSubmitBooking"><?= t('btn_confirm') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Rapat & Action Items -->
<div class="modal fade" id="meetingDetailModal" tabindex="-1" aria-labelledby="meetingDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-bottom py-3 align-items-start">
                <div class="flex-grow-1" style="min-width: 0;">
                    <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="detailRoomBadge">-</span>
                        <span class="badge bg-light text-slate-700 border d-none" id="detailBranchBadge">-</span>
                        <span class="badge" id="detailStatusBadge">-</span>
                        <span class="badge bg-info-subtle text-info border border-info-subtle d-none" id="detailRecurringBadge"></span>
                    </div>
                    <h5 class="modal-title fw-bold text-break" id="detailTitle">-</h5>
                </div>
                <div class="ms-auto d-flex align-items-center gap-2">
                    <button type="button" id="detailEditBookingBtn" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 d-none align-items-center gap-1 shadow-2xs" style="font-size:0.775rem;" onclick="openEditBookingFromDetail()">
                        <i class="ti ti-calendar-time"></i> <span><?= t('booking_btn_edit', 'Ubah Jadwal') ?></span>
                    </button>
                    <?php if (can_access_action('print', 'my-bookings') || can_access_action('print', 'all-meetings')): ?>
                        <a href="#" id="detailPrintSlipBtn" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1 shadow-2xs" style="font-size:0.775rem;">
                            <i class="ti ti-printer"></i> <span><?= t('print_door_pass') ?></span>
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Modal Nav Tabs -->
            <div class="px-4 pt-2 border-bottom bg-light">
                <ul class="nav nav-tabs card-header-tabs" id="meetingDetailTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active small fw-semibold" id="tab-info-tab" data-bs-toggle="tab" data-bs-target="#tab-info" type="button" role="tab">
                            <i class="ti ti-info-circle me-1"></i><?= t('meeting_info_tab') ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link small fw-semibold d-inline-flex align-items-center gap-1" id="tab-notulensi-tab" data-bs-toggle="tab" data-bs-target="#tab-notulensi" type="button" role="tab">
                            <i class="ti ti-notes me-1"></i><?= t('meeting_minutes') ?>
                            <span class="badge bg-success rounded-pill ms-1 d-none" id="detailNotulensiBadge" style="font-size:0.65rem;"><?= t('found') ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link small fw-semibold d-inline-flex align-items-center gap-1" id="tab-tasks-tab" data-bs-toggle="tab" data-bs-target="#tab-tasks" type="button" role="tab">
                            <i class="ti ti-list-check me-1"></i><?= t('tasks_modal_list_title') ?>
                            <span class="badge bg-primary rounded-pill ms-1" id="detailTaskCountBadge">0</span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="modal-body p-4">
                <div class="tab-content" id="meetingDetailTabContent">
                    <!-- Tab 1: Informasi Rapat -->
                    <div class="tab-pane fade show active" id="tab-info" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="text-muted small"><?= t('meeting_date') ?></div>
                                <div class="fw-semibold text-slate-800" id="detailDate">-</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted small"><?= t('event_time') ?></div>
                                <div class="fw-semibold text-slate-800" id="detailTime">-</div>
                            </div>
                            <div class="col-12">
                                <div class="text-muted small"><?= t('meetings_role_host') ?></div>
                                <div class="fw-semibold text-slate-800"><span id="detailHost">-</span> (<span id="detailDept" class="text-muted">-</span>)</div>
                            </div>
                            <div class="col-12">
                                <div class="text-muted small"><?= t('meeting_notes_agenda') ?></div>
                                <div class="p-2 bg-light rounded border text-slate-800 small" id="detailAgenda">-</div>
                            </div>

                            <!-- Things to Bring (Persiapan Peserta) -->
                            <div class="col-12 d-none" id="detailThingsToBringWrapper">
                                <div class="text-muted small d-flex align-items-center gap-1.5 mb-1">
                                    <i class="ti ti-briefcase text-primary"></i>
                                    <span class="fw-semibold text-dark"><?= t('meetings_prep') ?></span>
                                </div>
                                <div class="p-2.5 bg-warning-subtle text-dark rounded border border-warning-subtle small d-flex align-items-start gap-2" id="detailThingsToBring">
                                </div>
                            </div>

                            <!-- Attachment / Pre-read Document -->
                            <div class="col-12 d-none" id="detailAttachmentWrapper">
                                <div class="text-muted small d-flex align-items-center gap-1.5 mb-1">
                                    <i class="ti ti-paperclip text-primary"></i>
                                    <span class="fw-semibold text-dark"><?= t('attch_material') ?></span>
                                </div>
                                <div id="detailAttachmentContent"></div>
                            </div>
                            <div class="col-12">
                                <div class="text-muted small mb-1"><?= t('meetings_role_participant') ?> (<span id="detailParticipantCount">0</span> <?= t('dash_people_unit') ?>)</div>
                                <div class="d-flex flex-wrap gap-1" id="detailParticipantsList">
                                    <!-- Populated dynamically via JS -->
                                </div>
                            </div>

                            <!-- Notulensi Status Notice in Tab 1 -->
                            <div class="col-12" id="detailNotulensiBanner"></div>

                            <div class="col-12 pt-2 border-top">
                                <div class="d-flex justify-content-between align-items-center text-muted small">
                                    <span><?= t('booking_code') ?>:</span>
                                    <span class="font-monospace fw-semibold text-slate-800" id="detailBookingCode">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Notulensi Rapat -->
                    <div class="tab-pane fade" id="tab-notulensi" role="tabpanel">
                        <div id="modalNotulensiContainer">
                            <!-- Populated dynamically via JS -->
                        </div>
                    </div>

                    <!-- Tab 3: Action Items / Tasks -->
                    <div class="tab-pane fade" id="tab-tasks" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="fw-bold mb-0"><?= t('tasks_modal_list_title') ?></h6>
                                <div class="text-secondary small" style="font-size:0.75rem;"><?= t('tasks_modal_list_desc') ?></div>
                            </div>
                            <?php if (can_access_action('create', 'tasks')): ?>
                                <button type="button" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" id="btnToggleAddTask" onclick="toggleAddTaskCollapse()">
                                    <i class="ti ti-plus"></i> <?= t('task_add') ?>
                                </button>
                            <?php endif; ?>
                        </div>

                        <!-- Collapse Add Task Form -->
                        <div class="collapse mb-3" id="collapseAddTask">
                            <div class="card card-body bg-light border p-3">
                                <h6 class="fw-semibold small mb-2 text-dark"><?= t('form_tasking') ?></h6>
                                <form id="formAddModalTask" onsubmit="submitAddModalTask(event)">
                                    <input type="hidden" id="modalTaskBookingId" name="booking_id" value="">
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label for="modalTaskAssignee" class="form-label small fw-medium mb-1"><?= t('select_pic') ?> <span class="text-danger">*</span></label>
                                            <select class="form-select form-select-sm" id="modalTaskAssignee" name="assigned_to" required>
                                                <!-- Dynamic assignees -->
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="modalTaskDueDate" class="form-label small fw-medium mb-1"><?= t('tasks_modal_due_date_label') ?></label>
                                            <input type="date" class="form-control form-control-sm" id="modalTaskDueDate" name="due_date">
                                        </div>
                                        <div class="col-12">
                                            <label for="modalTaskTitle" class="form-label small fw-medium mb-1"><?= t('tasks_modal_task_title') ?> <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control form-control-sm" id="modalTaskTitle" name="title" required maxlength="255">
                                        </div>
                                        <div class="col-12">
                                            <label for="modalTaskDesc" class="form-label small fw-medium mb-1"><?= t('tasks_modal_desc_label') ?> (<?= t('optional') ?>)</label>
                                            <textarea class="form-control form-control-sm" id="modalTaskDesc" name="description" rows="2"></textarea>
                                        </div>
                                        <div class="col-12 text-end pt-1">
                                            <button type="button" class="btn btn-sm btn-light border me-1" onclick="toggleAddTaskCollapse()"><?= t('btn_cancel') ?></button>
                                            <button type="submit" class="btn btn-sm btn-primary" id="btnSubmitModalTask"><?= t('save_task') ?></button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Tasks List -->
                        <div id="modalTasksListContainer">
                            <!-- Populated dynamically via JS -->
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <button type="button" class="btn btn-primary btn-sm d-none align-items-center gap-1" id="btnFinishMeetingModal" onclick="switchToNotulensiTab()">
                    <i class="ti ti-notes"></i> <?= t('save_notulen') ?>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm ms-auto" data-bs-dismiss="modal"><?= t('btn_close') ?></button>
            </div>
        </div>
    </div>
</div>

<script>
    let calendar;
    let selectedRoomId = '';

    document.addEventListener('DOMContentLoaded', function() {
        initTimeDropdowns();
        initLiveClock();
        startLivePolling();

        const calendarEl = document.getElementById('calendar');
        calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: window.innerWidth < 768 ? 'timeGridDay' : 'timeGridWeek',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            locale: 'id',
            slotMinTime: '06:00:00',
            slotMaxTime: '23:00:00',
            allDaySlot: false,
            slotDuration: '00:30:00',
            selectable: true,
            selectMirror: true,
            selectLongPressDelay: 250,
            nowIndicator: true,
            height: 'auto',
            loading: function(isLoading) {
                document.getElementById('calendarLoading').style.display = isLoading ? 'block' : 'none';
            },
            events: function(fetchInfo, successCallback, failureCallback) {
                let currentBranchId = '<?= !empty($selected_branch_id) ? (int)$selected_branch_id : "" ?>';
                let url = '<?= site_url("dashboard/events") ?>?start=' + fetchInfo.startStr + '&end=' + fetchInfo.endStr;
                if (selectedRoomId) {
                    url += '&room_id=' + selectedRoomId;
                }
                if (currentBranchId) {
                    url += '&branch_id=' + currentBranchId;
                }
                fetch(url)
                    .then(response => response.json())
                    .then(data => successCallback(data))
                    .catch(error => {
                        console.error('Error fetching calendar events:', error);
                        failureCallback(error);
                    });
            },
            dateClick: function(info) {
                handleCalendarDateSelect(info, 'click');
            },
            select: function(info) {
                handleCalendarDateSelect(info, 'select');
            },
            eventClick: function(info) {
                showMeetingDetail(info.event);
            }
        });

        let lastCalendarActionTime = 0;

        function handleCalendarDateSelect(info, source) {
            const nowTime = Date.now();
            if (nowTime - lastCalendarActionTime < 400) {
                return;
            }
            lastCalendarActionTime = nowTime;

            let dateStr = '';
            let startTimeStr = '';
            let endTimeStr = '';
            let isAllDay = info.allDay;

            if (source === 'select') {
                dateStr = info.startStr.substr(0, 10);
                if (info.startStr.length > 10) {
                    startTimeStr = info.startStr.substr(11, 5);
                    endTimeStr = info.endStr.substr(11, 5);
                }
            } else {
                dateStr = info.dateStr.substr(0, 10);
                if (!info.allDay && info.dateStr.length > 10) {
                    startTimeStr = info.dateStr.substr(11, 5);
                    const endDate = new Date(info.date.getTime() + 30 * 60 * 1000);
                    const endH = String(endDate.getHours()).padStart(2, '0');
                    const endM = String(endDate.getMinutes()).padStart(2, '0');
                    endTimeStr = `${endH}:${endM}`;
                }
            }

            const now = new Date();
            if (isAllDay || !startTimeStr) {
                const selectedDateEnd = new Date(dateStr + 'T23:59:59');
                if (selectedDateEnd < now) {
                    Swal.fire({
                        icon: 'warning',
                        title: '<?= t('invalid_time') ?>',
                        text: '<?= t('alert_book_past_date') ?>',
                        confirmButtonColor: '#1e3a8a'
                    });
                    if (calendar) calendar.unselect();
                    return;
                }
                if (calendar) calendar.unselect();
                openBookingModal(dateStr);
            } else {
                const selectedDateTime = new Date(dateStr + 'T' + startTimeStr);
                if (selectedDateTime.getTime() + (5 * 60 * 1000) < now.getTime()) {
                    Swal.fire({
                        icon: 'warning',
                        title: '<?= t('invalid_time') ?>',
                        text: '<?= t('alert_book_past_date') ?>',
                        confirmButtonColor: '#1e3a8a'
                    });
                    if (calendar) calendar.unselect();
                    return;
                }
                if (calendar) calendar.unselect();
                openBookingModal(dateStr, startTimeStr, endTimeStr);
            }
        }

        calendar.render();

        window.addEventListener('resize', function() {
            if (window.innerWidth < 768 && calendar.view.type !== 'timeGridDay') {
                calendar.changeView('timeGridDay');
            } else if (window.innerWidth >= 768 && calendar.view.type === 'timeGridDay') {
                calendar.changeView('timeGridWeek');
            }
        });
    });

    function initTimeDropdowns() {
        const startSelect = document.getElementById('bookStartTime');
        const endSelect = document.getElementById('bookEndTime');
        startSelect.innerHTML = '';
        endSelect.innerHTML = '';

        for (let h = 0; h < 24; h++) {
            for (let m = 0; m < 60; m += 15) {
                const hh = String(h).padStart(2, '0');
                const mm = String(m).padStart(2, '0');
                const timeVal = `${hh}:${mm}`;

                const optStart = new Option(timeVal, timeVal);
                const optEnd = new Option(timeVal, timeVal);

                startSelect.add(optStart);
                endSelect.add(optEnd);
            }
        }
    }

    function initLiveClock() {
        function updateClock() {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            const clockEl = document.getElementById('liveClock');
            if (clockEl) {
                clockEl.textContent = `<?= t('as_time') ?>: ${hh}:${mm}:${ss} WIB`;
            }
        }
        updateClock();
        setInterval(updateClock, 1000);
    }

    const minAdvanceMinutes = <?= max(0, (int) app_setting('booking_min_advance_minutes', '15')) ?>;

    function getNextUpcomingSlot() {
        const now = new Date();
        let minutes = now.getMinutes();
        let hours = now.getHours();
        let remainder = 15 - (minutes % 15);
        if (remainder === 15) remainder = 0;
        // Jeda minimal mengikuti Pengaturan Sistem, dibulatkan ke kelipatan 15 menit
        minutes += remainder + Math.ceil(minAdvanceMinutes / 15) * 15;
        if (minutes >= 60) {
            hours += Math.floor(minutes / 60);
            minutes = minutes % 60;
        }
        if (hours >= 24) {
            hours = 23;
            minutes = 45;
        }
        const startStr = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`;
        let endH = hours + 1;
        let endM = minutes;
        if (endH >= 24) {
            endH = 23;
            endM = 59;
        }
        const endStr = `${String(endH).padStart(2, '0')}:${String(endM).padStart(2, '0')}`;
        return {
            start: startStr,
            end: endStr
        };
    }

    function onStartTimeChanged() {
        const startVal = document.getElementById('bookStartTime').value;
        const [h, m] = startVal.split(':').map(Number);
        let endH = h + 1;
        let endM = m;
        if (endH >= 24) {
            endH = 23;
            endM = 45;
        }
        const autoEnd = `${String(endH).padStart(2, '0')}:${String(endM).padStart(2, '0')}`;
        document.getElementById('bookEndTime').value = autoEnd;
    }

    function filterByRoom(roomId) {
        selectedRoomId = roomId;

        // Sinkronisasi dropdown select
        const select = document.getElementById('roomFilterSelect');
        if (select && select.value !== roomId) {
            select.value = roomId;
        }

        // Tampilkan/sembunyikan tombol reset filter
        const resetBtn = document.getElementById('btnResetRoomFilter');
        if (resetBtn) {
            if (roomId) {
                resetBtn.classList.remove('d-none');
            } else {
                resetBtn.classList.add('d-none');
            }
        }

        // Sinkronisasi tombol pill active state
        document.querySelectorAll('.btn-filter-room[data-room-id]').forEach(btn => {
            const isMatch = (btn.getAttribute('data-room-id') === roomId);
            btn.classList.toggle('active-filter', isMatch);
            if (isMatch && roomId) {
                btn.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest',
                    inline: 'nearest'
                });
            }
        });

        calendar.refetchEvents();
    }

    let editingOriginalSlot = null;

    function cleanupTempSelectOptions() {
        document.querySelectorAll('#bookRoomId option[data-temp-option="1"], #bookStartTime option[data-temp-option="1"], #bookEndTime option[data-temp-option="1"]').forEach(opt => opt.remove());
    }

    function ensureSelectOption(selectEl, val, label) {
        if (!selectEl || !val) return;
        const exists = Array.from(selectEl.options).some(opt => String(opt.value) === String(val));
        if (!exists) {
            const opt = new Option(label || val, val);
            opt.setAttribute('data-temp-option', '1');
            selectEl.add(opt);
        }
    }

    const recurrenceRuleLabels = {
        daily: <?= jt('recurring_badge_daily', 'Rutin Harian') ?>,
        weekdays: <?= jt('recurring_badge_weekdays', 'Rutin Hari Kerja') ?>,
        weekly: <?= jt('recurring_badge_weekly', 'Rutin Mingguan') ?>,
        monthly: <?= jt('recurring_badge_monthly', 'Rutin Bulanan') ?>
    };

    function addDaysToIsoDate(isoDate, days) {
        const dt = new Date(isoDate + 'T00:00:00');
        if (isNaN(dt.getTime())) return isoDate;
        dt.setDate(dt.getDate() + days);
        const yyyy = dt.getFullYear();
        const mm = String(dt.getMonth() + 1).padStart(2, '0');
        const dd = String(dt.getDate()).padStart(2, '0');
        return `${yyyy}-${mm}-${dd}`;
    }

    const singleMaxAdvanceDays = <?= max(1, (int) app_setting('booking_max_advance_days', '30')) ?>;
    const recurringMaxAdvanceDays = <?= max(max(1, (int) app_setting('booking_max_advance_days', '30')), (int) app_setting('booking_max_recurring_days', '90')) ?>;

    function onBookDateChanged() {
        const bookDateEl = document.getElementById('bookDate');
        const editId = document.getElementById('bookEditId').value;
        const recType = document.getElementById('bookRecurrenceType').value;
        const untilInput = document.getElementById('bookRecurrenceUntil');
        const todayIso = '<?= date('Y-m-d') ?>';
        if (!bookDateEl || !untilInput) return;

        if (!editId) {
            const maxStartOffset = recType === 'none'
                ? singleMaxAdvanceDays
                : Math.max(0, recurringMaxAdvanceDays - 1);
            const maxStartIso = addDaysToIsoDate(todayIso, maxStartOffset);
            bookDateEl.max = maxStartIso;
            if (bookDateEl.value && bookDateEl.value > maxStartIso) {
                bookDateEl.value = maxStartIso;
            }
        }

        const startDate = bookDateEl.value;
        if (!startDate) return;

        const maxUntil = addDaysToIsoDate(todayIso, recurringMaxAdvanceDays);
        const rawMinUntil = addDaysToIsoDate(startDate, 1);
        const minUntil = rawMinUntil > maxUntil ? maxUntil : rawMinUntil;
        untilInput.min = minUntil;
        untilInput.max = maxUntil;

        if (recType !== 'none' && (!untilInput.value || untilInput.value <= startDate || untilInput.value > maxUntil)) {
            const offsetDays = recType === 'monthly' ? 62 : (recType === 'weekly' ? 21 : 4);
            const candidate = addDaysToIsoDate(startDate, offsetDays);
            untilInput.value = candidate > maxUntil ? maxUntil : candidate;
        }
    }

    function onRecurrenceTypeChanged() {
        const recType = document.getElementById('bookRecurrenceType').value;
        const untilCol = document.getElementById('recurrenceUntilCol');
        const untilInput = document.getElementById('bookRecurrenceUntil');
        if (!untilCol || !untilInput) return;

        if (recType === 'none') {
            untilCol.classList.add('d-none');
            untilInput.required = false;
            untilInput.value = '';
            onBookDateChanged();
        } else {
            untilCol.classList.remove('d-none');
            untilInput.required = true;
            onBookDateChanged();
        }
        checkConflictLive();
    }

    function resetBookingModalMode() {
        cleanupTempSelectOptions();
        editingOriginalSlot = null;
        document.getElementById('bookEditId').value = '';
        document.getElementById('bookRemoveAttachment').value = '0';
        document.getElementById('bookingModalLabel').textContent = <?= jt('booking_form_title') ?>;
        const btnSubmit = document.getElementById('btnSubmitBooking');
        btnSubmit.disabled = false;
        btnSubmit.textContent = <?= jt('btn_confirm') ?>;
        const attachBox = document.getElementById('existingAttachmentBox');
        if (attachBox) attachBox.classList.add('d-none');

        const recWrapper = document.getElementById('recurrenceFieldsWrapper');
        const recType = document.getElementById('bookRecurrenceType');
        const untilCol = document.getElementById('recurrenceUntilCol');
        const untilInput = document.getElementById('bookRecurrenceUntil');
        const unclosedNudge = document.getElementById('bookingUnclosedNudge');
        if (recWrapper) recWrapper.classList.remove('d-none');
        if (unclosedNudge && remainingUnclosedCount > 0) unclosedNudge.classList.remove('d-none');
        if (recType) recType.value = 'none';
        if (untilCol) untilCol.classList.add('d-none');
        if (untilInput) {
            untilInput.required = false;
            untilInput.value = '';
        }
    }

    function toggleRemoveExistingAttachment() {
        const hiddenInput = document.getElementById('bookRemoveAttachment');
        const toggleBtn = document.getElementById('btnToggleRemoveAttachment');
        const subhint = document.getElementById('existingAttachmentSubhint');
        const linkEl = document.getElementById('existingAttachmentLink');
        const isRemoving = hiddenInput.value !== '1';

        hiddenInput.value = isRemoving ? '1' : '0';
        if (isRemoving) {
            toggleBtn.className = 'btn btn-sm btn-outline-secondary py-0 px-2 flex-shrink-0';
            toggleBtn.textContent = <?= jt('booking_undo_remove_attachment', 'Batal hapus') ?>;
            subhint.className = 'text-danger mt-1 fw-medium';
            subhint.textContent = <?= jt('booking_attachment_marked_removed', 'Lampiran lama akan dihapus saat perubahan disimpan.') ?>;
            if (linkEl) linkEl.classList.add('text-decoration-line-through', 'text-muted');
        } else {
            toggleBtn.className = 'btn btn-sm btn-outline-danger py-0 px-2 flex-shrink-0';
            toggleBtn.textContent = <?= jt('booking_remove_attachment', 'Hapus lampiran') ?>;
            subhint.className = 'text-muted mt-1';
            subhint.textContent = <?= jt('booking_replace_attachment_hint', 'Pilih file baru di atas jika ingin mengganti lampiran ini.') ?>;
            if (linkEl) linkEl.classList.remove('text-decoration-line-through', 'text-muted');
        }
    }

    function openBookingModal(date = null, start = null, end = null) {
        document.getElementById('bookingForm').reset();
        resetBookingModalMode();
        document.getElementById('conflictAlert').className = 'alert d-none';
        document.getElementById('roomMetaBadge').innerHTML = '';

        // Reset participant UI controls & selection
        resetParticipantModalUI();

        const todayStr = '<?= date('Y-m-d') ?>';
        const targetDate = date || todayStr;
        document.getElementById('bookDate').value = targetDate;
        onBookDateChanged();

        const defaultSlot = getNextUpcomingSlot();
        document.getElementById('bookStartTime').value = start || defaultSlot.start;
        document.getElementById('bookEndTime').value = end || defaultSlot.end;

        if (selectedRoomId) document.getElementById('bookRoomId').value = selectedRoomId;

        onRoomChanged();
        checkConflictLive();

        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('bookingModal'));
        modal.show();
    }

    function openEditBookingFromDetail() {
        if (!currentDetailBooking || !currentDetailBooking.can_edit) return;
        const bookingToEdit = currentDetailBooking;
        const detailEl = document.getElementById('meetingDetailModal');
        const detailInstance = bootstrap.Modal.getInstance(detailEl);
        if (detailInstance && detailEl.classList.contains('show')) {
            detailEl.addEventListener('hidden.bs.modal', function onDetailHidden() {
                detailEl.removeEventListener('hidden.bs.modal', onDetailHidden);
                openEditBookingModal(bookingToEdit);
            });
            detailInstance.hide();
        } else {
            openEditBookingModal(bookingToEdit);
        }
    }

    function openEditBookingById(id) {
        fetch('<?= site_url("dashboard/detail/") ?>' + encodeURIComponent(id))
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    if (!res.data.can_edit) {
                        Swal.fire({
                            icon: 'warning',
                            title: <?= jt('booking_failed') ?>,
                            text: <?= jt('booking_edit_locked_state', 'Rapat yang sudah selesai atau dibatalkan tidak dapat diubah jadwalnya.') ?>,
                            confirmButtonColor: '#1e3a8a'
                        });
                        return;
                    }
                    openEditBookingModal(res.data);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: <?= jt('not_found') ?>,
                        text: res.message || <?= jt('meeting_not_found') ?>,
                        confirmButtonColor: '#1e3a8a'
                    });
                }
            })
            .catch(err => console.error('Error loading booking for edit:', err));
    }

    function openEditBookingModal(b) {
        document.getElementById('bookingForm').reset();
        resetBookingModalMode();
        document.getElementById('conflictAlert').className = 'alert d-none';
        document.getElementById('roomMetaBadge').innerHTML = '';
        resetParticipantModalUI();

        const startShort = (b.start_time || '').substring(0, 5);
        const endShort = (b.end_time || '').substring(0, 5);

        document.getElementById('bookEditId').value = b.id;
        editingOriginalSlot = {
            date: b.meeting_date,
            start: startShort
        };

        document.getElementById('bookingModalLabel').textContent = <?= jt('booking_edit_modal_title', 'Ubah / Reschedule Jadwal Rapat') ?>;
        document.getElementById('btnSubmitBooking').textContent = <?= jt('btn_save_changes', 'Simpan Perubahan') ?>;

        const recWrapper = document.getElementById('recurrenceFieldsWrapper');
        if (recWrapper) recWrapper.classList.add('d-none');
        const unclosedNudge = document.getElementById('bookingUnclosedNudge');
        if (unclosedNudge) unclosedNudge.classList.add('d-none');

        const roomSelect = document.getElementById('bookRoomId');
        ensureSelectOption(roomSelect, b.room_id, b.room_name || ('Room #' + b.room_id));
        if (!roomSelect.querySelector(`option[value="${b.room_id}"][data-capacity]`)) {
            const tempRoomOpt = roomSelect.querySelector(`option[value="${b.room_id}"]`);
            if (tempRoomOpt) {
                tempRoomOpt.setAttribute('data-capacity', b.capacity || '-');
                tempRoomOpt.setAttribute('data-floor', b.room_floor || '-');
                tempRoomOpt.setAttribute('data-facilities', '[]');
            }
        }
        roomSelect.value = String(b.room_id);

        const bookDateEl = document.getElementById('bookDate');
        bookDateEl.removeAttribute('max');
        bookDateEl.value = b.meeting_date;

        const startSelect = document.getElementById('bookStartTime');
        const endSelect = document.getElementById('bookEndTime');
        ensureSelectOption(startSelect, startShort, startShort);
        ensureSelectOption(endSelect, endShort, endShort);
        startSelect.value = startShort;
        endSelect.value = endShort;

        document.getElementById('bookTitle').value = b.title || '';
        document.getElementById('bookAgenda').value = b.agenda || '';
        document.getElementById('bookThingsToBring').value = b.things_to_bring || '';

        const attachBox = document.getElementById('existingAttachmentBox');
        const attachLink = document.getElementById('existingAttachmentLink');
        const toggleBtn = document.getElementById('btnToggleRemoveAttachment');
        const subhint = document.getElementById('existingAttachmentSubhint');
        if (b.attachment_file && attachBox && attachLink) {
            attachLink.href = '<?= site_url("my-bookings/attachment/") ?>' + parseInt(b.id, 10);
            attachLink.textContent = b.attachment_name || b.attachment_file;
            attachLink.classList.remove('text-decoration-line-through', 'text-muted');
            toggleBtn.className = 'btn btn-sm btn-outline-danger py-0 px-2 flex-shrink-0';
            toggleBtn.textContent = <?= jt('booking_remove_attachment', 'Hapus lampiran') ?>;
            subhint.className = 'text-muted mt-1';
            subhint.textContent = <?= jt('booking_replace_attachment_hint', 'Pilih file baru di atas jika ingin mengganti lampiran ini.') ?>;
            attachBox.classList.remove('d-none');
        }

        const participants = Array.isArray(b.participants) ? b.participants : [];
        participants.forEach(p => {
            const cb = document.querySelector(`.participant-checkbox[value="${p.user_id}"]`);
            if (cb) {
                cb.checked = true;
                onParticipantToggled(cb);
            } else {
                addUnlistedParticipantChip(p);
            }
        });

        onRoomChanged();
        checkConflictLive();

        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('bookingModal'));
        modal.show();
    }

    // =========================================================================
    // Dynamic Participant Selection & Live Search
    // =========================================================================
    function onParticipantToggled(checkbox) {
        const item = checkbox.closest('.participant-item');
        if (!item) return;

        const card = item.querySelector('.participant-card');
        if (card) {
            card.classList.toggle('is-selected', checkbox.checked);
        }

        const userId = item.getAttribute('data-user-id');
        const name = item.getAttribute('data-name');
        const meta = item.getAttribute('data-meta');

        const container = document.getElementById('selectedParticipantsContainer');
        const existingChip = container.querySelector(`.selected-chip[data-id="${userId}"]`);

        if (checkbox.checked) {
            if (!existingChip) {
                const chip = document.createElement('span');
                chip.className = 'badge bg-primary text-white d-inline-flex align-items-center gap-1 py-1 px-2 selected-chip';
                chip.setAttribute('data-id', userId);
                chip.style.fontSize = '0.75rem';
                chip.style.fontWeight = '500';
                chip.innerHTML = `
                    <span>${escapeHtml(name)}</span>
                    <small class="text-white opacity-75" style="font-size:0.65rem;">(${escapeHtml(meta)})</small>
                    <button type="button" class="btn-close btn-close-white p-0 ms-1" style="font-size: 0.5rem;" title="<?= t('delete_participant') ?>" onclick="removeParticipantChip(${userId})"></button>
                `;
                container.appendChild(chip);
            }
        } else {
            if (existingChip) {
                existingChip.remove();
            }
        }

        updateSelectedParticipantState();
    }

    // Peserta nonaktif tidak ada di daftar pilihan: tetap ikut tersimpan kecuali chip-nya dihapus
    function addUnlistedParticipantChip(p) {
        const userId = parseInt(p.user_id, 10);
        const chip = document.createElement('span');
        chip.className = 'badge bg-secondary text-white d-inline-flex align-items-center gap-1 py-1 px-2 selected-chip';
        chip.setAttribute('data-id', userId);
        chip.style.fontSize = '0.75rem';
        chip.innerHTML = `
            <input type="hidden" name="participants[]" value="${userId}">
            <span>${escapeHtml(p.full_name || ('#' + userId))}</span>
            <small class="opacity-75" style="font-size:0.65rem;">(${escapeHtml(<?= jt('inactive', 'Nonaktif') ?>)})</small>
            <button type="button" class="btn-close btn-close-white p-0 ms-1" style="font-size: 0.5rem;" title="${escapeHtml(<?= jt('delete_participant') ?>)}" onclick="removeParticipantChip(${userId})"></button>
        `;
        document.getElementById('selectedParticipantsContainer').appendChild(chip);
        updateSelectedParticipantState();
    }

    function removeParticipantChip(userId) {
        const checkbox = document.querySelector(`.participant-checkbox[value="${userId}"]`);
        if (checkbox) {
            checkbox.checked = false;
            const card = checkbox.closest('.participant-card');
            if (card) card.classList.remove('is-selected');
        }
        const chip = document.querySelector(`.selected-chip[data-id="${userId}"]`);
        if (chip) {
            chip.remove();
        }
        updateSelectedParticipantState();
    }

    function clearSelectedParticipants() {
        document.querySelectorAll('.participant-checkbox:checked').forEach(cb => {
            cb.checked = false;
        });
        document.querySelectorAll('.participant-card.is-selected').forEach(card => {
            card.classList.remove('is-selected');
        });
        document.querySelectorAll('.selected-chip').forEach(chip => chip.remove());
        updateSelectedParticipantState();
    }

    function updateSelectedParticipantState() {
        const selectedCount = document.querySelectorAll('.selected-chip').length;
        document.getElementById('selectedCountBadge').textContent = selectedCount;

        const notice = document.getElementById('noSelectedNotice');
        const clearBtn = document.getElementById('btnClearSelectedParticipants');

        if (selectedCount > 0) {
            if (notice) notice.classList.add('d-none');
            if (clearBtn) clearBtn.classList.remove('d-none');
        } else {
            if (notice) notice.classList.remove('d-none');
            if (clearBtn) clearBtn.classList.add('d-none');
        }
    }

    function filterParticipantsList() {
        const queryInput = document.getElementById('searchParticipantInput');
        const clearSearchBtn = document.getElementById('btnClearParticipantSearch');
        const rawQuery = queryInput ? queryInput.value.toLowerCase().trim() : '';
        const deptSelect = document.getElementById('filterParticipantDept');
        const selectedDeptId = deptSelect ? deptSelect.value : '';

        if (clearSearchBtn) {
            if (rawQuery.length > 0) {
                clearSearchBtn.classList.remove('d-none');
            } else {
                clearSearchBtn.classList.add('d-none');
            }
        }

        let visibleCount = 0;
        const items = document.querySelectorAll('.participant-item');

        items.forEach(item => {
            const searchCorpus = (item.getAttribute('data-search') || '').toLowerCase();
            const itemDeptId = item.getAttribute('data-dept-id') || '';

            const matchQuery = (rawQuery === '' || searchCorpus.includes(rawQuery));
            const matchDept = (selectedDeptId === '' || itemDeptId === selectedDeptId);

            if (matchQuery && matchDept) {
                item.classList.remove('d-none');
                visibleCount++;
            } else {
                item.classList.add('d-none');
            }
        });

        const noMatchEl = document.getElementById('noParticipantMatch');
        if (noMatchEl) {
            if (visibleCount === 0 && items.length > 0) {
                noMatchEl.classList.remove('d-none');
            } else {
                noMatchEl.classList.add('d-none');
            }
        }
    }

    function clearParticipantSearch() {
        const queryInput = document.getElementById('searchParticipantInput');
        if (queryInput) {
            queryInput.value = '';
            queryInput.focus();
        }
        filterParticipantsList();
    }

    function resetParticipantModalUI() {
        clearSelectedParticipants();
        const searchInput = document.getElementById('searchParticipantInput');
        if (searchInput) searchInput.value = '';
        const deptSelect = document.getElementById('filterParticipantDept');
        if (deptSelect) deptSelect.value = '';
        filterParticipantsList();
    }

    function quickBookRoom(roomId) {
        openBookingModal();
        document.getElementById('bookRoomId').value = roomId;
        onRoomChanged();
        checkConflictLive();
    }

    function onRoomChanged() {
        const select = document.getElementById('bookRoomId');
        const opt = select.options[select.selectedIndex];
        const badge = document.getElementById('roomMetaBadge');
        if (!opt || !opt.value) {
            badge.innerHTML = '';
            return;
        }

        const capacity = opt.getAttribute('data-capacity');
        const floor = opt.getAttribute('data-floor');
        const facilities = JSON.parse(opt.getAttribute('data-facilities') || '[]');

        let facText = facilities.map(f => f.facility_name).join(', ') || 'Standar';
        badge.innerHTML = `<strong><?= t('capacity') ?>:</strong> ${escapeHtml(capacity)} orang &bull; <strong><?= ucfirst(t('col_floor')) ?>:</strong> ${escapeHtml(floor)}<br><strong><?= t('facility') ?>:</strong> ${escapeHtml(facText)}`;
    }

    function isInvalidBookingStartForCurrentMode(date, start, end) {
        const now = new Date();
        const selectedStart = new Date(`${date}T${start}:00`);
        const selectedEnd = new Date(`${date}T${end}:00`);
        const editId = document.getElementById('bookEditId').value;

        if (editId && editingOriginalSlot && editingOriginalSlot.date === date && editingOriginalSlot.start === start) {
            return selectedEnd <= now;
        }
        return selectedStart < now;
    }

    let conflictCheckSeq = 0;

    function checkConflictLive() {
        const seq = ++conflictCheckSeq; // hanya respons dari cek terakhir yang dipakai
        const roomId = document.getElementById('bookRoomId').value;
        const date = document.getElementById('bookDate').value;
        const start = document.getElementById('bookStartTime').value;
        const end = document.getElementById('bookEndTime').value;
        const editId = document.getElementById('bookEditId').value;
        const alertBox = document.getElementById('conflictAlert');
        const btnSubmit = document.getElementById('btnSubmitBooking');

        if (!roomId || !date || !start || !end) return;

        if (isInvalidBookingStartForCurrentMode(date, start, end)) {
            alertBox.className = 'alert alert-danger py-2 small mb-3';
            alertBox.innerHTML = '<strong><?= t('invalid_time') ?>!</strong> <?= t('alert_book_past_time') ?>';
            btnSubmit.disabled = true;
            return;
        }

        const csrfName = '<?= csrf_token() ?>';
        const csrfHash = '<?= csrf_hash() ?>';

        const formData = new FormData();
        formData.append(csrfName, csrfHash);
        formData.append('room_id', roomId);
        formData.append('meeting_date', date);
        formData.append('start_time', start);
        formData.append('end_time', end);
        if (editId) {
            formData.append('exclude_id', editId);
        } else {
            const recTypeEl = document.getElementById('bookRecurrenceType');
            const recUntilEl = document.getElementById('bookRecurrenceUntil');
            if (recTypeEl && recTypeEl.value && recTypeEl.value !== 'none') {
                formData.append('recurrence_type', recTypeEl.value);
                formData.append('recurrence_until', recUntilEl ? recUntilEl.value : '');
            }
        }

        fetch('<?= site_url("dashboard/check_slot") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (seq !== conflictCheckSeq) return;
                if (data.has_conflict) {
                    alertBox.className = 'alert alert-danger py-2 small mb-3';
                    alertBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i><strong><?= t('conflict_schedule') ?>:</strong> ' + escapeHtml(data.message);
                    btnSubmit.disabled = true;
                } else {
                    alertBox.className = 'alert alert-success py-2 small mb-3';
                    alertBox.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i><strong><?= t('available_room') ?>:</strong> ' + escapeHtml(data.message);
                    btnSubmit.disabled = false;
                }
            })
            .catch(err => console.error('Error checking conflict:', err));
    }

    function submitBooking(event) {
        event.preventDefault();
        const form = document.getElementById('bookingForm');
        const date = document.getElementById('bookDate').value;
        const start = document.getElementById('bookStartTime').value;
        const end = document.getElementById('bookEndTime').value;
        const editId = document.getElementById('bookEditId').value;
        const isEditMode = Boolean(editId);

        if (isInvalidBookingStartForCurrentMode(date, start, end)) {
            Swal.fire({
                icon: 'warning',
                title: <?= jt('invalid_time') ?>,
                text: <?= jt('alert_book_past_time') ?>,
                confirmButtonColor: '#1e3a8a'
            });
            return;
        }

        const formData = new FormData(form);
        const btnSubmit = document.getElementById('btnSubmitBooking');
        const defaultSubmitText = isEditMode ? <?= jt('btn_save_changes', 'Simpan Perubahan') ?> : <?= jt('btn_confirm') ?>;
        const targetUrl = isEditMode ? '<?= site_url("dashboard/update-booking") ?>' : '<?= site_url("dashboard/book") ?>';

        btnSubmit.disabled = true;
        btnSubmit.textContent = <?= jt('saving') ?>;

        fetch(targetUrl, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json().then(data => ({
                status: res.status,
                body: data
            })))
            .then(res => {
                btnSubmit.disabled = false;
                btnSubmit.textContent = defaultSubmitText;

                if ((res.status === 200 || res.status === 201) && res.body.success) {
                    bootstrap.Modal.getInstance(document.getElementById('bookingModal')).hide();
                    calendar.refetchEvents();
                    Swal.fire({
                        icon: 'success',
                        title: <?= jt('booking_success') ?> + '!',
                        text: res.body.message,
                        confirmButtonColor: '#1e3a8a'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    const alertBox = document.getElementById('conflictAlert');
                    alertBox.className = 'alert alert-danger py-2 small mb-3';
                    alertBox.innerHTML = '<strong><?= t('failed') ?>:</strong> ' + escapeHtml(res.body.message);
                    Swal.fire({
                        icon: 'error',
                        title: <?= jt('booking_failed') ?>,
                        text: res.body.message,
                        confirmButtonColor: '#1e3a8a'
                    });
                }
            })
            .catch(err => {
                btnSubmit.disabled = false;
                btnSubmit.textContent = defaultSubmitText;
                console.error('Error submitting booking:', err);
                Swal.fire({
                    icon: 'error',
                    title: <?= jt('system_fail') ?>,
                    text: <?= jt('failed_connection') ?>,
                    confirmButtonColor: '#1e3a8a'
                });
            });
    }

    function changeDashboardBranch(branchId) {
        let url = '<?= site_url("dashboard") ?>?branch_id=' + encodeURIComponent(branchId || 'all');
        window.location.href = url;
    }

    const currentUserId = <?= (int) ($current_user['id'] ?? 0) ?>;
    const canCreateBooking = <?= (can_access_action('create', 'dashboard') || can_access_action('create', 'my-bookings')) ? 'true' : 'false' ?>;
    const canManageAllMeetings = <?= can_access_action('update', 'all-meetings') ? 'true' : 'false' ?>;
    const canUpdateOwnMeetings = <?= (can_access_action('update', 'my-bookings') || can_access_action('update', 'dashboard')) ? 'true' : 'false' ?>;
    const canUpdateTasks = <?= can_access_action('update', 'tasks') ? 'true' : 'false' ?>;
    const canDeleteTasks = <?= can_access_action('delete', 'tasks') ? 'true' : 'false' ?>;
    const canDeleteAllMeetings = <?= can_access_action('delete', 'all-meetings') ? 'true' : 'false' ?>;
    let currentDetailBooking = null;

    function showMeetingDetail(event) {
        showMeetingDetailById(event.id);
    }

    function showMeetingDetailById(id) {
        // Reset to first tab
        const firstTab = new bootstrap.Tab(document.getElementById('tab-info-tab'));
        firstTab.show();

        // Close collapse if open
        const collapseEl = document.getElementById('collapseAddTask');
        if (collapseEl && collapseEl.classList.contains('show')) {
            new bootstrap.Collapse(collapseEl, {
                toggle: false
            }).hide();
        }

        fetch('<?= site_url("dashboard/detail/") ?>' + id)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    const b = res.data;
                    currentDetailBooking = b;

                    document.getElementById('detailTitle').textContent = b.title;
                    document.getElementById('detailRoomBadge').textContent = b.room_name;

                    const branchBadge = document.getElementById('detailBranchBadge');
                    if (b.branch_name) {
                        branchBadge.innerHTML = '<i class="ti ti-map-pin me-1 text-slate-500"></i>' + escapeHtml(b.branch_name) + (b.branch_city ? ' (' + escapeHtml(b.branch_city) + ')' : '');
                        branchBadge.classList.remove('d-none');
                    } else {
                        branchBadge.classList.add('d-none');
                    }

                    document.getElementById('detailDate').textContent = b.meeting_date;
                    document.getElementById('detailTime').textContent = b.start_time.substring(0, 5) + ' - ' + b.end_time.substring(0, 5) + ' WIB';
                    const hostMeta = b.host_position ? (b.host_position + ' - ' + b.host_department) : b.host_department;
                    document.getElementById('detailHost').textContent = b.host_name;
                    document.getElementById('detailDept').textContent = hostMeta;
                    document.getElementById('detailAgenda').textContent = b.agenda || '- <?= t('meeting_no_agenda') ?> -';
                    document.getElementById('detailBookingCode').textContent = b.booking_code;

                    // Things to Bring (Persiapan Peserta)
                    const thingsWrapper = document.getElementById('detailThingsToBringWrapper');
                    const thingsEl = document.getElementById('detailThingsToBring');
                    if (thingsWrapper && thingsEl) {
                        if (b.things_to_bring && b.things_to_bring.trim().length > 0) {
                            thingsEl.innerHTML = '<i class="ti ti-check text-warning fs-6 mt-0.5 flex-shrink-0"></i><div>' + escapeHtml(b.things_to_bring) + '</div>';
                            thingsWrapper.classList.remove('d-none');
                        } else {
                            thingsWrapper.classList.add('d-none');
                        }
                    }

                    // Attachment Document
                    const attachWrapper = document.getElementById('detailAttachmentWrapper');
                    const attachContent = document.getElementById('detailAttachmentContent');
                    if (attachWrapper && attachContent) {
                        if (b.attachment_file) {
                            const fileUrl = '<?= site_url("my-bookings/attachment/") ?>' + parseInt(b.id, 10);
                            const fileName = escapeHtml(b.attachment_name || b.attachment_file);
                            attachContent.innerHTML = `
                                <a href="${fileUrl}" target="_blank" download class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-2 text-decoration-none">
                                    <i class="ti ti-download fs-5"></i>
                                    <span class="text-truncate" style="max-width: 320px;">${fileName}</span>
                                </a>
                            `;
                            attachWrapper.classList.remove('d-none');
                        } else {
                            attachWrapper.classList.add('d-none');
                        }
                    }

                    // Participants
                    const participants = b.participants || [];
                    document.getElementById('detailParticipantCount').textContent = participants.length;
                    const listEl = document.getElementById('detailParticipantsList');
                    listEl.innerHTML = '';
                    if (participants.length > 0) {
                        participants.forEach(p => {
                            const pMeta = p.position_name ? (p.position_name + ' - ' + (p.department_name || p.department)) : (p.department_name || p.department);
                            listEl.innerHTML += `<span class="badge bg-light text-dark border me-1 mb-1" style="font-size:0.75rem;">${escapeHtml(p.full_name)} (${escapeHtml(pMeta)})</span>`;
                        });
                    } else {
                        listEl.innerHTML = '<span class="text-muted small"><?= t('no_more_participant') ?></span>';
                    }

                    // Render Tasks tab
                    document.getElementById('modalTaskBookingId').value = b.id;
                    populateModalAssignees(b);
                    renderModalTasks(b.tasks || []);

                    // 3. Notulensi & Status Calculation
                    const todayStr = '<?= date('Y-m-d') ?>';
                    const hasNotulensi = !!(b.notulensi && b.notulensi.trim().length > 0);
                    const isPastTime = (b.meeting_date < todayStr || (b.meeting_date === todayStr && currentServerTime >= b.end_time));
                    const isOngoing = (b.meeting_date === todayStr && b.status === 'confirmed' && currentServerTime >= b.start_time && currentServerTime < b.end_time);
                    const isPendingMinutes = (b.status === 'confirmed' && isPastTime && !hasNotulensi);
                    const isCompleted = (b.status === 'completed' || (b.status === 'confirmed' && hasNotulensi));
                    const canSubmitNotulensi = (((currentUserId === parseInt(b.user_id) && canUpdateOwnMeetings) || canManageAllMeetings) && b.status !== 'cancelled');

                    // Status Badge in Modal Header
                    const statusBadge = document.getElementById('detailStatusBadge');
                    if (statusBadge) {
                        if (b.status === 'cancelled') {
                            statusBadge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle ms-1';
                            statusBadge.textContent = '<?= t('status_cancelled') ?>';
                        } else if (isCompleted) {
                            statusBadge.className = 'badge bg-success-subtle text-success border border-success-subtle ms-1';
                            statusBadge.textContent = '<?= t('status_completed') ?>';
                        } else if (isPendingMinutes) {
                            statusBadge.className = 'badge bg-warning-subtle text-warning border border-warning-subtle ms-1';
                            statusBadge.textContent = '<?= t('meetings_filter_pending_minutes') ?>';
                        } else if (isOngoing) {
                            statusBadge.className = 'badge bg-danger-subtle text-danger border border-danger-subtle ms-1';
                            statusBadge.textContent = '<?= t('in_progress') ?>';
                        } else {
                            statusBadge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle ms-1';
                            statusBadge.textContent = '<?= t('meetings_filter_upcoming') ?>';
                        }
                    }

                    // Recurring Series Badge in Modal Header
                    const recurringBadge = document.getElementById('detailRecurringBadge');
                    if (recurringBadge) {
                        if (b.recurrence_group_id) {
                            const ruleLabel = recurrenceRuleLabels[b.recurrence_rule] || <?= jt('recurring_badge_default', 'Rapat Rutin') ?>;
                            recurringBadge.innerHTML = '<i class="ti ti-repeat me-1"></i>' + escapeHtml(ruleLabel);
                            recurringBadge.classList.remove('d-none');
                        } else {
                            recurringBadge.classList.add('d-none');
                        }
                    }

                    // Tab Notulensi Badge
                    const notulensiTabBadge = document.getElementById('detailNotulensiBadge');
                    if (notulensiTabBadge) {
                        if (hasNotulensi) {
                            notulensiTabBadge.className = 'badge bg-success rounded-pill ms-1';
                            notulensiTabBadge.textContent = '<?= t('found') ?>';
                            notulensiTabBadge.classList.remove('d-none');
                        } else if (isPendingMinutes) {
                            notulensiTabBadge.className = 'badge bg-warning text-dark rounded-pill ms-1';
                            notulensiTabBadge.textContent = '<?= t('must_filled') ?>';
                            notulensiTabBadge.classList.remove('d-none');
                        } else {
                            notulensiTabBadge.classList.add('d-none');
                        }
                    }

                    // Banner in Tab 1 (Informasi Rapat)
                    const bannerEl = document.getElementById('detailNotulensiBanner');
                    if (bannerEl) {
                        if (hasNotulensi) {
                            bannerEl.innerHTML = `
                                <div class="alert alert-success d-flex align-items-center justify-content-between p-3 mb-0 border" role="alert">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="ti ti-circle-check fs-4 text-success flex-shrink-0"></i>
                                        <div>
                                            <div class="fw-semibold text-success-emphasis small"><?= t('minutes_available') ?></div>
                                            <div class="text-secondary small" style="font-size:0.75rem;"><?= t('submittedby') ?>: <strong>${escapeHtml(b.notulis_name || b.host_name)}</strong> ${b.notulensi_submitted_at ? `&bull; ${escapeHtml(b.notulensi_submitted_at.substring(0, 16))}` : ''}</div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-success py-1 px-2 d-inline-flex align-items-center gap-1" style="font-size:0.75rem;" onclick="switchToNotulensiTab()">
                                        <i class="ti ti-notes"></i> <?= t('read_notulen') ?>
                                    </button>
                                </div>
                            `;
                        } else if (isPendingMinutes) {
                            bannerEl.innerHTML = `
                                <div class="alert alert-warning d-flex align-items-center justify-content-between p-3 mb-0 border" role="alert">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="ti ti-alert-triangle fs-4 text-warning flex-shrink-0"></i>
                                        <div>
                                            <div class="fw-semibold text-warning-emphasis small"><?= t('minutes_waiting') ?></div>
                                            <div class="text-secondary small" style="font-size:0.75rem;"><?= t('minutes_waiting_note') ?></div>
                                        </div>
                                    </div>
                                    ${canSubmitNotulensi ? `
                                        <button type="button" class="btn btn-sm btn-warning text-dark fw-semibold py-1 px-2 d-inline-flex align-items-center gap-1" style="font-size:0.75rem;" onclick="switchToNotulensiTab()">
                                            <i class="ti ti-edit"></i> <?= t('fill_minutes') ?>
                                        </button>
                                    ` : ''}
                                </div>
                            `;
                        } else if (isOngoing) {
                            bannerEl.innerHTML = `
                                <div class="alert alert-info d-flex align-items-center justify-content-between p-3 mb-0 border" role="alert">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="ti ti-clock-play fs-4 text-info flex-shrink-0"></i>
                                        <div>
                                            <div class="fw-semibold text-info-emphasis small"><?= t('meeting_in_progress') ?></div>
                                            <div class="text-secondary small" style="font-size:0.75rem;"><?= t('meeting_in_progress_note') ?></div>
                                        </div>
                                    </div>
                                    ${canSubmitNotulensi ? `
                                        <button type="button" class="btn btn-sm btn-outline-info py-1 px-2 d-inline-flex align-items-center gap-1" style="font-size:0.75rem;" onclick="switchToNotulensiTab()">
                                            <i class="ti ti-notes"></i> <?= t('fill_minutes') ?>
                                        </button>
                                    ` : ''}
                                </div>
                            `;
                        } else {
                            bannerEl.innerHTML = '';
                        }
                    }

                    // Render Notulensi in Tab 2
                    renderModalNotulensi(b, canSubmitNotulensi, isOngoing);

                    // Pengguna di luar rapat hanya melihat info jadwal
                    if (b.can_view_private === false) {
                        const privateNote = `<div class="alert alert-light border small mb-0"><i class="ti ti-lock me-1"></i>${escapeHtml(<?= jt('meeting_private_note', 'Peserta, tugas, lampiran, dan notulensi hanya dapat dilihat oleh peserta rapat.') ?>)}</div>`;
                        document.getElementById('modalNotulensiContainer').innerHTML = privateNote;
                        document.getElementById('modalTasksListContainer').innerHTML = privateNote;
                        document.getElementById('detailParticipantsList').innerHTML = '<span class="text-muted small">-</span>';
                        if (bannerEl) bannerEl.innerHTML = privateNote;
                        if (notulensiTabBadge) notulensiTabBadge.classList.add('d-none');
                    }

                    // Update link tombol cetak slip pintu & tombol edit jadwal
                    const printSlipBtn = document.getElementById('detailPrintSlipBtn');
                    if (printSlipBtn) {
                        printSlipBtn.href = '<?= site_url("my-bookings/print/") ?>' + b.id + '?auto=1';
                        printSlipBtn.classList.toggle('d-none', b.can_view_private === false);
                    }
                    const editBookingBtn = document.getElementById('detailEditBookingBtn');
                    if (editBookingBtn) {
                        if (b.can_edit) {
                            editBookingBtn.classList.remove('d-none');
                            editBookingBtn.classList.add('d-inline-flex');
                        } else {
                            editBookingBtn.classList.add('d-none');
                            editBookingBtn.classList.remove('d-inline-flex');
                        }
                    }

                    // Footer button for Notulensi
                    const btnFinishModal = document.getElementById('btnFinishMeetingModal');
                    if (btnFinishModal) {
                        if (canSubmitNotulensi) {
                            btnFinishModal.classList.remove('d-none');
                            btnFinishModal.classList.add('d-inline-flex');
                            if (hasNotulensi) {
                                btnFinishModal.className = 'btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1';
                                btnFinishModal.innerHTML = '<i class="ti ti-edit"></i> <?= t('edit_notulen') ?>';
                            } else {
                                btnFinishModal.className = 'btn btn-primary btn-sm d-inline-flex align-items-center gap-1';
                                btnFinishModal.innerHTML = '<i class="ti ti-notes"></i> <?= t('tasks_btn_complete') ?>';
                            }
                        } else {
                            btnFinishModal.classList.add('d-none');
                            btnFinishModal.classList.remove('d-inline-flex');
                        }
                    }

                    const modalEl = document.getElementById('meetingDetailModal');
                    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                    if (!modalEl.classList.contains('show')) {
                        modal.show();
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('not_found') ?>',
                        text: res.message,
                        confirmButtonColor: '#1e3a8a'
                    });
                }
            })
            .catch(err => {
                console.error('Error fetching detail:', err);
            });
    }

    let remainingUnclosedCount = <?= (int) count($unclosed_creator_meetings ?? []) ?>;

    function openNotulensiFromReminder(bookingId) {
        const modalEl = document.getElementById('meetingDetailModal');
        if (modalEl) {
            const onShown = function() {
                modalEl.removeEventListener('shown.bs.modal', onShown);
                switchToNotulensiTab();
            };
            modalEl.addEventListener('shown.bs.modal', onShown);
        }
        showMeetingDetailById(bookingId);
    }

    function quickCloseUnclosedMeeting(bookingId, btnEl) {
        Swal.fire({
            icon: 'question',
            title: <?= jt('reminder_quick_close_confirm_title', 'Tandai Rapat Selesai?') ?>,
            text: <?= jt('reminder_quick_close_confirm_text', 'Rapat akan ditutup tanpa mengisi notulensi. Anda tetap dapat menambahkan notulensi di lain waktu.') ?>,
            showCancelButton: true,
            confirmButtonColor: '#1e3a8a',
            cancelButtonColor: '#64748b',
            confirmButtonText: <?= jt('reminder_btn_quick_close', 'Tutup Cepat') ?>,
            cancelButtonText: <?= jt('btn_cancel', 'Batal') ?>,
            reverseButtons: true
        }).then(result => {
            if (!result.isConfirmed) return;
            if (btnEl) btnEl.disabled = true;

            const fd = new FormData();
            fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
            fd.append('booking_id', bookingId);

            fetch('<?= site_url("dashboard/finish-early") ?>', {
                    method: 'POST',
                    body: fd
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        const row = document.querySelector(`[data-unclosed-id="${bookingId}"]`);
                        if (row) row.remove();
                        remainingUnclosedCount = Math.max(0, remainingUnclosedCount - 1);
                        if (remainingUnclosedCount === 0) {
                            const banner = document.getElementById('unclosedMeetingsBanner');
                            if (banner) banner.remove();
                            const nudge = document.getElementById('bookingUnclosedNudge');
                            if (nudge) nudge.classList.add('d-none');
                        } else {
                            const titleEl = document.getElementById('unclosedBannerTitle');
                            if (titleEl) titleEl.textContent = (<?= jt('reminder_unclosed_title', 'Anda memiliki __COUNT__ rapat selesai yang belum ditutup') ?>).replace('__COUNT__', String(remainingUnclosedCount));
                            const nudgeText = document.getElementById('bookingUnclosedNudgeText');
                            if (nudgeText) nudgeText.textContent = (<?= jt('reminder_booking_nudge', 'Pengingat: Anda masih memiliki __COUNT__ rapat sebelumnya yang belum ditutup. Anda tetap dapat membuat jadwal baru.') ?>).replace('__COUNT__', String(remainingUnclosedCount));
                        }
                        if (typeof calendar !== 'undefined' && calendar) {
                            calendar.refetchEvents();
                        }
                    } else {
                        if (btnEl) btnEl.disabled = false;
                        Swal.fire({
                            icon: 'error',
                            title: <?= jt('failed', 'Gagal') ?>,
                            text: data.message || <?= jt('failed_connection') ?>,
                            confirmButtonColor: '#1e3a8a'
                        });
                    }
                })
                .catch(() => {
                    if (btnEl) btnEl.disabled = false;
                    Swal.fire({
                        icon: 'error',
                        title: <?= jt('system_fail') ?>,
                        text: <?= jt('failed_connection') ?>,
                        confirmButtonColor: '#1e3a8a'
                    });
                });
        });
    }

    function switchToNotulensiTab() {
        const tabBtn = document.getElementById('tab-notulensi-tab');
        if (tabBtn) {
            const bsTab = bootstrap.Tab.getOrCreateInstance(tabBtn);
            bsTab.show();
        }
    }

    function toggleEditNotulensiForm() {
        const formEl = document.getElementById('formNotulensiWrapper');
        const viewEl = document.getElementById('viewNotulensiWrapper');
        if (formEl) {
            formEl.classList.toggle('d-none');
        }
        if (viewEl && formEl && !formEl.classList.contains('d-none')) {
            const textarea = document.getElementById('modalNotulensiText');
            if (textarea) textarea.focus();
        }
    }

    function renderModalNotulensi(b, canSubmit, isOngoing) {
        const container = document.getElementById('modalNotulensiContainer');
        if (!container) return;

        const hasNotulensi = !!(b.notulensi && b.notulensi.trim().length > 0);

        if (hasNotulensi) {
            container.innerHTML = `
                <div id="viewNotulensiWrapper">
                    <div class="card border bg-light mb-3">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="ti ti-circle-check me-1"></i><?= t('official_notulen') ?>
                                    </span>
                                    <span class="text-secondary small" style="font-size:0.75rem;">
                                        <?= t('meeting_host_by') ?> <strong>${escapeHtml(b.notulis_name || b.host_name)}</strong>
                                        ${b.notulensi_submitted_at ? `&bull; ${escapeHtml(b.notulensi_submitted_at.substring(0, 16))}` : ''}
                                    </span>
                                </div>
                                ${canSubmit ? `
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="toggleEditNotulensiForm()">
                                        <i class="ti ti-edit me-1"></i><?= t('edit_notulen') ?>
                                    </button>
                                ` : ''}
                            </div>
                            <div class="p-3 bg-white rounded border text-dark" style="white-space: pre-wrap; font-size: 0.875rem; line-height: 1.6;">${escapeHtml(b.notulensi)}</div>
                        </div>
                    </div>
                </div>

                ${canSubmit ? `
                    <div id="formNotulensiWrapper" class="d-none">
                        <div class="card border-primary-subtle bg-light mb-3">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-dark mb-0 small"><?= t('edit_notulen') ?></h6>
                                    <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size:0.75rem;" onclick="toggleEditNotulensiForm()"><?= t('btn_cancel') ?></button>
                                </div>
                                <form id="formNotulensi" onsubmit="submitNotulensiForm(event)">
                                    <input type="hidden" name="booking_id" value="${b.id}">
                                    <div class="mb-3">
                                        <textarea class="form-control" id="modalNotulensiText" name="notulensi" rows="6" required style="font-size:0.875rem;">${escapeHtml(b.notulensi)}</textarea>
                                    </div>
                                    <div class="text-end">
                                        <button type="button" class="btn btn-sm btn-light border me-1" onclick="toggleEditNotulensiForm()"><?= t('btn_cancel') ?></button>
                                        <button type="submit" class="btn btn-sm btn-primary" id="btnSaveNotulensi">
                                            <i class="ti ti-device-floppy me-1"></i><?= t('btn_save_changes') ?>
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
                container.innerHTML = `
                    <div class="card border-primary-subtle bg-light">
                        <div class="card-body p-3">
                            <div class="alert alert-info border mb-3 p-2 small">
                                <i class="ti ti-info-circle me-1"></i>
                                <?= t('note_minutes') ?>${isOngoing ? ' <?= t('add_note_minutes') ?>' : ''}.
                            </div>
                            <form id="formNotulensi" onsubmit="submitNotulensiForm(event)">
                                <input type="hidden" name="booking_id" value="${b.id}">
                                <div class="mb-3">
                                    <label for="modalNotulensiText" class="form-label small fw-semibold text-dark">
                                        <?= t('summary_notulen') ?> <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control" id="modalNotulensiText" name="notulensi" rows="7" required></textarea>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-secondary small" style="font-size:0.75rem;">
                                        <i class="ti ti-shield-check me-1"></i><?= t('sop_notulen') ?>
                                    </span>
                                    <button type="submit" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" id="btnSaveNotulensi">
                                        <i class="ti ti-check"></i> <?= t('save_notulen') ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                `;
            } else {
                let rawNote = '<?= t('note_notulen') ?>';
                let useNote = rawNote.replaceAll('________', escapeHtml(b.host_name));

                container.innerHTML = `
                    <div class="text-center py-5 text-muted bg-light rounded border">
                        <i class="ti ti-notes-off fs-1 d-block mb-2 text-secondary opacity-50"></i>
                        <div class="fw-semibold text-dark small mb-1">${escapeHtml(<?= jt('notulen_empty_title', 'Notulensi Belum Diisi') ?>)}</div>
                        <div class="small text-secondary px-3" style="font-size:0.785rem;">
                            ${useNote}     
                        </div>
                    </div>
                `;
            }
        }
    }

    function submitNotulensiForm(event) {
        event.preventDefault();
        const form = event.target;
        const btn = form.querySelector('#btnSaveNotulensi');
        const formData = new FormData(form);
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="ti ti-loader me-1"></i><?= t('saving') ?>';
        }

        fetch('<?= site_url("dashboard/submit-notulensi") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="ti ti-check me-1"></i><?= t('save_notulen_btn') ?>';
                }

                if (res.status === 'success') {
                    const modalEl = document.getElementById('meetingDetailModal');
                    if (modalEl) {
                        const modalInstance = bootstrap.Modal.getInstance(modalEl);
                        if (modalInstance) {
                            modalInstance.hide();
                        }
                    }

                    Swal.fire({
                        icon: 'success',
                        title: '<?= t('success_save_notulen') ?>',
                        text: res.message,
                        confirmButtonColor: '#1e3a8a'
                    });

                    // Refresh realtime dashboard & refetch calendar
                    fetchRealtimeDashboard();
                    if (calendar) {
                        calendar.refetchEvents();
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
                    btn.innerHTML = `<i class="ti ti-check me-1"></i>${escapeHtml(<?= jt('save_notulen_btn', 'Simpan Notulensi') ?>)}`;
                }
                console.error('Error submitting notulensi:', err);
                Swal.fire({
                    icon: 'error',
                    title: '<?= t('system_fail') ?>',
                    text: "<?= t('failed_connection') ?>"
                });
            });
    }

    function populateModalAssignees(b) {
        const select = document.getElementById('modalTaskAssignee');
        select.innerHTML = '<option value="" disabled selected>-- <?= t('select_pic') ?> --</option>';

        // Host
        const hostMeta = b.host_position ? (b.host_position + ' - ' + b.host_department) : b.host_department;
        select.innerHTML += `<option value="${b.user_id}">${escapeHtml(b.host_name)} (Host - ${escapeHtml(hostMeta)})</option>`;

        // Participants
        if (b.participants && Array.isArray(b.participants)) {
            b.participants.forEach(p => {
                if (parseInt(p.user_id) !== parseInt(b.user_id)) {
                    const pMeta = p.position_name ? (p.position_name + ' - ' + (p.department_name || p.department)) : (p.department_name || p.department);
                    select.innerHTML += `<option value="${p.user_id}">${escapeHtml(p.full_name)} (${escapeHtml(pMeta)})</option>`;
                }
            });
        }
    }

    function renderModalTasks(tasks) {
        document.getElementById('detailTaskCountBadge').textContent = tasks.length;
        const container = document.getElementById('modalTasksListContainer');

        if (!tasks || tasks.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-muted bg-light rounded border">
                    <i class="ti ti-checklist fs-2 d-block mb-1 text-secondary opacity-50"></i>
                    <div class="small fw-medium"><?= t('no_task_in') ?></div>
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
                statusPill = '<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.7rem;"><i class="ti ti-check me-1"></i><?= t('status_completed') ?></span>';
            } else if (isInProgress) {
                statusPill = '<span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size:0.7rem;"><i class="ti ti-loader me-1"></i><?= t('status_in_progress') ?></span>';
            } else {
                statusPill = '<span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.7rem;"><i class="ti ti-clock me-1"></i><?= t('status_pending') ?></span>';
            }

            const canManage = canUpdateTasks && (currentUserId === parseInt(t.assigned_to) || currentUserId === parseInt(t.created_by) || (currentDetailBooking && currentUserId === parseInt(currentDetailBooking.user_id)) || canManageAllMeetings);
            const canDelete = canDeleteTasks && (currentUserId === parseInt(t.created_by) || (currentDetailBooking && currentUserId === parseInt(currentDetailBooking.user_id)) || canDeleteAllMeetings || canManageAllMeetings);

            let actionBtns = '';
            if (canManage) {
                if (t.status === 'pending') {
                    actionBtns = `
                        <button type="button" class="btn btn-outline-info btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="updateModalTaskStatus(${t.id}, 'in_progress')"><?= t('tasks_btn_start') ?></button>
                        <button type="button" class="btn btn-outline-success btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="updateModalTaskStatus(${t.id}, 'completed')"><?= t('tasks_btn_complete') ?></button>
                    `;
                } else if (t.status === 'in_progress') {
                    actionBtns = `
                        <button type="button" class="btn btn-success btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="updateModalTaskStatus(${t.id}, 'completed')"><?= t('tasks_btn_complete') ?></button>
                    `;
                } else {
                    actionBtns = `
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:0.75rem;" onclick="updateModalTaskStatus(${t.id}, 'in_progress')"><?= t('tasks_btn_reopen') ?></button>
                    `;
                }
            }

            if (canDelete) {
                actionBtns += `
                    <button type="button" class="btn btn-light btn-sm text-danger py-0 px-1 ms-1" title="${escapeHtml(<?= jt('delete_task_conf', 'Hapus Task?') ?>)}" onclick="deleteModalTask(${t.id})">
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
                                ${t.due_date ? `<span>&bull; <i class="ti ti-calendar me-1"></i><?= t('deadline') ?>: <strong>${escapeHtml(t.due_date)}</strong></span>` : ''}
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

    function toggleAddTaskCollapse() {
        const el = document.getElementById('collapseAddTask');
        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(el);
        bsCollapse.toggle();
    }

    function submitAddModalTask(event) {
        event.preventDefault();
        const form = document.getElementById('formAddModalTask');
        const btn = document.getElementById('btnSubmitModalTask');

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
                    toggleAddTaskCollapse();

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message,
                        showConfirmButton: false,
                        timer: 2000
                    });

                    // Reload booking details to refresh tasks
                    if (currentDetailBooking && currentDetailBooking.id) {
                        refreshModalTasksOnly(currentDetailBooking.id);
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('task_add_failed') ?>',
                        text: res.message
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
                    text: "<?= t('failed_connection') ?>"
                });
            });
    }

    function updateModalTaskStatus(taskId, newStatus) {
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
                    if (currentDetailBooking && currentDetailBooking.id) {
                        refreshModalTasksOnly(currentDetailBooking.id);
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?= t('failed') ?>',
                        text: res.message
                    });
                }
            })
            .catch(err => console.error('Error updating status:', err));
    }

    function deleteModalTask(taskId) {
        Swal.fire({
            title: '<?= t('delete_task_conf') ?>',
            text: '<?= t('delete_task_alert') ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<?= t('delete') ?>',
            cancelButtonText: '<?= t('btn_cancel') ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

                fetch('<?= site_url("tasks/delete/") ?>' + taskId, {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') {
                            if (currentDetailBooking && currentDetailBooking.id) {
                                refreshModalTasksOnly(currentDetailBooking.id);
                            }
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: '<?= t('task_fail') ?>',
                                text: res.message
                            });
                        }
                    })
                    .catch(err => console.error('Error deleting task:', err));
            }
        });
    }

    function refreshModalTasksOnly(bookingId) {
        fetch('<?= site_url("tasks/by-booking/") ?>' + bookingId)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    if (currentDetailBooking) {
                        currentDetailBooking.tasks = res.tasks || [];
                    }
                    renderModalTasks(res.tasks || []);
                }
            })
            .catch(err => console.error('Error refreshing tasks:', err));
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    // ========================================================
    // Finish Meeting Early & Live Auto-Polling Handlers
    // ========================================================
    let currentServerTime = '<?= date('H:i:s') ?>';
    let livePollInterval = null;

    function finishMeetingEarlyFromModal() {
        if (currentDetailBooking && currentDetailBooking.id) {
            finishMeetingEarly(currentDetailBooking.id, currentDetailBooking.title);
        }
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
                fetchRealtimeDashboard();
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
            cancelButtonText: '<?= t('btn_cancel') ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
                formData.append('booking_id', bookingId);

                fetch('<?= site_url("dashboard/finish-early") ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'success') {
                            const modalEl = document.getElementById('meetingDetailModal');
                            if (modalEl) {
                                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                                if (modalInstance) modalInstance.hide();
                            }

                            Swal.fire({
                                icon: 'success',
                                title: '<?= t('meeting_done') ?>',
                                text: res.message,
                                confirmButtonColor: '#1e3a8a'
                            });

                            // Trigger immediate live refresh
                            fetchRealtimeDashboard();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: '<?= t('meeting_close_failed') ?>',
                                text: res.message
                            });
                        }
                    })
                    .catch(err => {
                        console.error('Error finishing booking:', err);
                        Swal.fire({
                            icon: 'error',
                            title: '<?= t('system_fail') ?>',
                            text: '<?= t('network_error') ?>'
                        });
                    });
            }
        });
    }

    function fetchRealtimeDashboard() {
        let currentBranchId = '<?= !empty($selected_branch_id) ? (int)$selected_branch_id : "" ?>';
        let url = '<?= site_url("dashboard/realtime-status") ?>';
        if (currentBranchId) {
            url += '?branch_id=' + encodeURIComponent(currentBranchId);
        }

        fetch(url)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    renderRealtimeDashboard(res.data);
                    if (calendar) {
                        calendar.refetchEvents();
                    }
                }
            })
            .catch(err => console.error('Error in live sync:', err));
    }

    function renderRealtimeDashboard(data) {
        if (!data) return;
        currentServerTime = data.server_time || currentServerTime;

        // 1. Update live clock
        const clockEl = document.getElementById('liveClock');
        if (clockEl && data.server_time) {
            clockEl.textContent = data.server_time + ' WIB';
        }

        // 2. Update counters
        const cToday = document.getElementById('counterTodayMeetings');
        if (cToday) cToday.textContent = data.count_today_meetings;

        const cAvail = document.getElementById('counterAvailableRooms');
        if (cAvail) cAvail.textContent = data.available_rooms_count;

        const cTotal = document.getElementById('counterTotalActiveRooms');
        if (cTotal) cTotal.textContent = '/ ' + data.total_active_rooms + ' ' + <?= jt('dash_room_unit', 'ruangan') ?>;

        const cOcc = document.getElementById('counterOccupiedRooms');
        if (cOcc) cOcc.textContent = data.occupied_rooms_count;

        // 3. Render Room Status Grid
        const grid = document.getElementById('roomStatusGrid');
        if (grid && Array.isArray(data.rooms_status)) {
            let gridHtml = '';
            data.rooms_status.forEach(rs => {
                const r = rs.room;
                const isOcc = rs.is_occupied;
                const cur = rs.current_meeting;
                const nxt = rs.next_meeting;

                let statusBody = '';
                let actionBtn = '';

                if (isOcc && cur) {
                    const canFinish = cur.can_finish;
                    statusBody = `
                        <div class="room-status-chip occupied mb-2">
                            <span class="status-dot"></span>
                            <span><?= t('dash_stat_occupied_rooms') ?></span>
                        </div>
                        <div class="fw-semibold text-dark text-truncate small" title="${escapeHtml(cur.title)}">${escapeHtml(cur.title)}</div>
                        <div class="text-secondary small mt-1" style="font-size:0.75rem;">
                            <?= t('dash_ends_at') ?> <strong>${escapeHtml((cur.end_time || '').substring(0, 5))} WIB</strong> &bull; Host: ${escapeHtml(cur.host_name)}
                        </div>
                    `;

                    if (canFinish) {
                        actionBtn = `
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-light btn-sm flex-grow-1 text-secondary border" onclick="showMeetingDetailById(${cur.id})">
                                    ${escapeHtml(<?= jt('dash_btn_session_details', 'Rincian Sesi') ?>)}
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm px-2 d-inline-flex align-items-center gap-1" title="${escapeHtml(<?= jt('dash_btn_finish', 'Selesai') ?>)}" data-title="${escapeHtml(cur.title)}" onclick="finishMeetingEarly(${parseInt(cur.id, 10)}, this.dataset.title)">
                                    <i class="ti ti-player-stop"></i> ${escapeHtml(<?= jt('dash_btn_finish', 'Selesai') ?>)}
                                </button>
                            </div>
                        `;
                    } else {
                        actionBtn = `
                            <button type="button" class="btn btn-light btn-sm w-100 text-secondary border" onclick="showMeetingDetailById(${cur.id})">
                                ${escapeHtml(<?= jt('dash_btn_session_details', 'Rincian Sesi') ?>)}
                            </button>
                        `;
                    }
                } else {
                    let nextInfo = '';
                    if (nxt) {
                        nextInfo = `
                            <div class="text-dark small" style="font-size:0.775rem;">
                                ${escapeHtml(<?= jt('dash_vacant_until', 'Kosong hingga:') ?>)} <strong>${escapeHtml((nxt.start_time || '').substring(0, 5))} WIB</strong>
                            </div>
                            <div class="text-secondary text-truncate small mt-1" style="font-size:0.725rem;">
                                ${escapeHtml(<?= jt('dash_agenda_prefix', 'Agenda:') ?>)} ${escapeHtml(nxt.title)}
                            </div>
                        `;
                    } else {
                        nextInfo = `
                            <div class="text-secondary small" style="font-size:0.775rem;">
                                ${escapeHtml(<?= jt('dash_available_all_day', 'Bebas digunakan sepanjang hari ini.') ?>)}
                            </div>
                        `;
                    }

                    statusBody = `
                        <div class="room-status-chip available mb-2">
                            <span class="status-dot"></span>
                            <span>${escapeHtml(<?= jt('dash_available_now', 'Tersedia Sekarang') ?>)}</span>
                        </div>
                        ${nextInfo}
                    `;

                    actionBtn = canCreateBooking ? `
                        <button type="button" class="btn btn-outline-primary btn-sm w-100 fw-medium d-inline-flex align-items-center justify-content-center gap-1" onclick="quickBookRoom(${r.id})">
                            <i class="ti ti-plus"></i> ${escapeHtml(<?= jt('dash_btn_book_now', 'Pakai Sekarang') ?>)}
                        </button>
                    ` : `<span class="text-muted small d-block text-center">${escapeHtml(<?= jt('dash_available_now', 'Tersedia Sekarang') ?>)}</span>`;
                }

                const branchBadge = r.branch_name ? `<span class="badge bg-light text-secondary border" style="font-size:0.65rem;">${escapeHtml(r.branch_name)}</span>` : '';

                gridHtml += `
                    <div class="col-md-6 col-lg-4 col-xl-3">
                        <div class="room-status-card">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <h3 class="h6 fw-bold text-dark mb-0">${escapeHtml(r.name)}</h3>
                                            ${branchBadge}
                                        </div>
                                        <div class="text-secondary small mt-1" style="font-size:0.75rem;">
                                            <i class="ti ti-users me-1"></i>${parseInt(r.capacity)} ${escapeHtml(<?= jt('dash_people_unit', 'orang') ?>)} &bull; ${escapeHtml(r.floor)}
                                        </div>
                                    </div>
                                    <span class="room-color-dot" style="background-color: ${escapeHtml(r.color_code || '#2563eb')}; width: 10px; height: 10px; border: 1px solid rgba(0,0,0,0.1);" title="${escapeHtml(<?= jt('dash_room_color', 'Warna Identifikasi Ruangan') ?>)}"></span>
                                </div>

                                <div class="my-3">
                                    ${statusBody}
                                </div>
                            </div>

                            <div class="pt-2 border-top">
                                ${actionBtn}
                            </div>
                        </div>
                    </div>
                `;
            });
            grid.innerHTML = gridHtml;
        }

        // 4. Update Section 3 Right Column Timeline
        const timelineContainer = document.getElementById('todayTimelineContainer');
        const badgeCount = document.getElementById('todayMeetingCountBadge');
        if (timelineContainer && Array.isArray(data.today_meetings)) {
            if (badgeCount) badgeCount.textContent = data.today_meetings.length + ' ' + <?= jt('dash_session_unit', 'Sesi') ?>;

            if (data.today_meetings.length === 0) {
                timelineContainer.innerHTML = `
                    <div class="py-5 text-center">
                        <div class="text-muted mb-2 fs-2"><i class="ti ti-calendar-off"></i></div>
                        <div class="fw-semibold text-dark small mb-1">${escapeHtml(<?= jt('dash_no_meetings_today', 'Tidak Ada Jadwal Rapat Hari Ini') ?>)}</div>
                        <p class="text-secondary small mb-3" style="font-size:0.75rem;">${escapeHtml(<?= jt('dash_all_rooms_free', 'Seluruh ruangan bebas digunakan untuk hari ini.') ?>)}</p>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="openBookingModal()">
                            <i class="ti ti-plus me-1"></i> ${escapeHtml(<?= jt('dash_create_meeting', 'Buat Rapat Baru') ?>)}
                        </button>
                    </div>
                `;
            } else {
                let tHtml = '<div class="d-flex flex-column">';
                data.today_meetings.forEach(tm => {
                    const isPast = (currentServerTime > tm.end_time || tm.status === 'completed');
                    const isNow = (currentServerTime >= tm.start_time && currentServerTime <= tm.end_time && tm.status === 'confirmed');
                    const streamState = isNow ? 'is-now' : (isPast ? 'is-past' : 'is-upcoming');

                    let badgeState = '';
                    if (isNow) {
                        badgeState = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle text-uppercase" style="font-size:0.65rem;">${escapeHtml(<?= jt('meeting_status_ongoing', 'BERLANGSUNG') ?>)}</span>`;
                    } else if (isPast) {
                        badgeState = `<span class="badge bg-light text-secondary border text-uppercase" style="font-size:0.65rem;">${escapeHtml(<?= jt('completed', 'SELESAI') ?>)}</span>`;
                    } else {
                        badgeState = `<span class="badge bg-success-subtle text-success border border-success-subtle text-uppercase" style="font-size:0.65rem;">${escapeHtml(<?= jt('meetings_filter_upcoming', 'MENDATANG') ?>)}</span>`;
                    }

                    const branchSpan = tm.branch_name ? `<span class="badge bg-light text-secondary border ms-1" style="font-size:0.625rem;">${escapeHtml(tm.branch_name)}</span>` : '';

                    let checkInHtml = '';
                    if (tm.can_check_in) {
                        const until = tm.check_in_until ? ` (${escapeHtml(<?= jt('checkin_before', 'sebelum') ?>)} ${escapeHtml(tm.check_in_until)})` : '';
                        checkInHtml = `<button type="button" class="btn btn-success btn-sm py-0 px-2 text-nowrap me-auto" style="font-size:0.75rem;" onclick="checkInMeeting(${parseInt(tm.id, 10)})"><i class="ti ti-door-enter me-1"></i>${escapeHtml(<?= jt('checkin_btn', 'Check-in') ?>)}${until}</button>`;
                    } else if (tm.checked_in_at && !isPast) {
                        checkInHtml = `<span class="text-success small me-auto" style="font-size:0.725rem;"><i class="ti ti-check me-1"></i>${escapeHtml(<?= jt('checkin_done', 'Sudah check-in') ?>)} ${escapeHtml(tm.checked_in_at.substring(11, 16))}</span>`;
                    }

                    tHtml += `
                        <div class="timeline-stream-item ${streamState}">
                            <span class="timeline-stream-dot"></span>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark small font-monospace" style="font-size: 0.775rem;">
                                    ${escapeHtml((tm.start_time || '').substring(0, 5))} - ${escapeHtml((tm.end_time || '').substring(0, 5))} WIB
                                </span>
                                ${badgeState}
                            </div>
                            <div class="fw-semibold text-dark small mb-1">${escapeHtml(tm.title)}</div>
                            <div class="d-flex justify-content-between align-items-center text-secondary small" style="font-size:0.725rem;">
                                <span>
                                    <i class="ti ti-door text-secondary me-1"></i>${escapeHtml(tm.room_name)}
                                    ${branchSpan}
                                </span>
                                <span><i class="ti ti-user text-secondary me-1"></i>${escapeHtml(tm.host_name)}</span>
                            </div>
                            <div class="mt-2 d-flex justify-content-end align-items-center gap-2">
                                ${checkInHtml}
                                <button type="button" class="btn btn-link btn-sm p-0 text-primary text-decoration-none" style="font-size:0.75rem;" onclick="showMeetingDetailById(${tm.id})">
                                    ${escapeHtml(<?= jt('dash_details_participants', 'Rincian & Peserta') ?>)} &rarr;
                                </button>
                            </div>
                        </div>
                    `;
                });
                tHtml += '</div>';
                timelineContainer.innerHTML = tHtml;
            }
        }
    }

    function startLivePolling() {
        if (livePollInterval) clearInterval(livePollInterval);
        // Live poll every 15 seconds
        livePollInterval = setInterval(function() {
            if (document.visibilityState === 'visible') {
                fetchRealtimeDashboard();
            }
        }, 15000);

        // Immediate refresh when tab becomes visible again
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible') {
                fetchRealtimeDashboard();
            }
        });

        // Deep-link auto-dispatching: ?booking_id=X or ?edit_booking=X
        const urlParams = new URLSearchParams(window.location.search);
        const deepEditBookingId = urlParams.get('edit_booking');
        const deepBookingId = urlParams.get('booking_id');
        if (deepEditBookingId || deepBookingId) {
            setTimeout(function() {
                if (deepEditBookingId && typeof openEditBookingById === 'function') {
                    openEditBookingById(deepEditBookingId);
                } else if (deepBookingId && typeof showMeetingDetailById === 'function') {
                    showMeetingDetailById(deepBookingId);
                }
                // Clean URL query without page reload
                const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.replaceState({
                    path: cleanUrl
                }, '', cleanUrl);
            }, 350);
        }
    }

    // Safety cleanup: Ensure no orphaned modal backdrops block the UI
    document.addEventListener('hidden.bs.modal', function() {
        if (!document.querySelector('.modal.show')) {
            document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
        }
    });
</script>
<?= $this->endSection() ?>