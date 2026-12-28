<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<style>
    .inbox-nav-tabs .nav-link {
        border: none;
        border-bottom: 2px solid transparent;
        color: #64748b;
        border-radius: 0;
        transition: all 0.15s ease-in-out;
    }

    .inbox-nav-tabs .nav-link:hover {
        color: #E66239;
        border-bottom-color: rgba(230, 98, 57, 0.3);
    }

    .inbox-nav-tabs .nav-link.active {
        color: #E66239 !important;
        font-weight: 600 !important;
        background: transparent !important;
        border-bottom: 2px solid #E66239 !important;
    }

    .inbox-nav-tabs::-webkit-scrollbar {
        display: none;
    }

    .notif-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        border-radius: 14px !important;
        border: 1px solid #edf2f7 !important;
        background-color: #ffffff;
    }

    .notif-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px -4px rgba(0, 0, 0, 0.08) !important;
    }

    .notif-card-unread {
        background-color: #fffaf8 !important;
    }
</style>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="fs-4 fw-bold text-dark mb-1 d-flex align-items-center gap-2">
            <i class="ti ti-inbox text-primary"></i> <?= t('nav_inbox') ?>
        </h1>
        <p class="text-secondary mb-0 small"><?= t('nav_inbox_note') ?></p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php if ($unreadCount > 0): ?>
            <button type="button" id="inboxMarkAllReadBtn" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1.5 rounded-3">
                <i class="ti ti-checks"></i>
                <span><?= t('mark_all_read') ?></span>
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- NOTIFICATION FEED CONTAINER -->
<div class="row">
    <div class="col-lg-10 col-xl-9 mx-auto">
        <!-- MODERN TAB NAVIGATION (LIKE PROFILE) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom p-0">
                <ul class="nav nav-tabs card-header-tabs inbox-nav-tabs m-0 border-0 px-3 pt-1 flex-nowrap overflow-x-auto" style="scrollbar-width: none; -ms-overflow-style: none;">
                    <li class="nav-item">
                        <a href="<?= site_url('inbox') ?>" class="nav-link <?= ($currentFilter === 'all') ? 'active' : '' ?> py-3 px-3 d-flex align-items-center gap-2 text-nowrap" style="font-size: 0.875rem;">
                            <i class="ti ti-mail fs-5"></i>
                            <span><?= t('all') ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('inbox?filter=unread') ?>" class="nav-link <?= ($currentFilter === 'unread') ? 'active' : '' ?> py-3 px-3 d-flex align-items-center gap-2 text-nowrap" style="font-size: 0.875rem;">
                            <i class="ti ti-mail-spark fs-5"></i>
                            <span><?= t('nav_unread') ?></span>
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge bg-danger rounded-pill px-2" style="font-size: 0.65rem;"><?= $unreadCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('inbox?filter=meeting_invite') ?>" class="nav-link <?= ($currentFilter === 'meeting_invite') ? 'active' : '' ?> py-3 px-3 d-flex align-items-center gap-2 text-nowrap" style="font-size: 0.875rem;">
                            <i class="ti ti-calendar-event fs-5"></i>
                            <span><?= t('meeting_invite') ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('inbox?filter=task_assigned') ?>" class="nav-link <?= ($currentFilter === 'task_assigned') ? 'active' : '' ?> py-3 px-3 d-flex align-items-center gap-2 text-nowrap" style="font-size: 0.875rem;">
                            <i class="ti ti-checkbox fs-5"></i>
                            <span><?= t('nav_my_tasks') ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('inbox?filter=notulensi_published') ?>" class="nav-link <?= ($currentFilter === 'notulensi_published') ? 'active' : '' ?> py-3 px-3 d-flex align-items-center gap-2 text-nowrap" style="font-size: 0.875rem;">
                            <i class="ti ti-file-text fs-5"></i>
                            <span><?= t('meeting_btn_notes') ?></span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="card border-0 shadow-sm py-5 text-center">
                <div class="card-body">
                    <div class="avatar avatar-lg bg-light text-secondary rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                        <i class="ti ti-mail-opened fs-1 opacity-50"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-1"><?= t('title_note_inbox') ?></h5>
                    <p class="text-secondary small mb-0"><?= t('detail_note_inbox') ?></p>
                </div>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3" id="inboxCardContainer">
                <?php foreach ($notifications as $n): ?>
                    <?php
                    $isUnread = !(bool)$n['is_read'];
                    $type = $n['type'];
                    $meta = is_array($n['metadata']) ? $n['metadata'] : [];

                    // Color & icon configuration per notification type
                    $borderAccent = '#E66239';
                    $badgeText = 'Info';
                    $badgeClass = 'bg-light text-secondary border';
                    $iconClass = 'ti-bell';
                    $iconBg = 'bg-light text-secondary';

                    if ($type === 'meeting_invite') {
                        $borderAccent = '#E66239';
                        $badgeText = t('meeting_invite');
                        $badgeClass = 'bg-primary-subtle text-primary border border-primary-subtle';
                        $iconClass = 'ti-calendar-event';
                        $iconBg = 'bg-primary-subtle text-primary';
                    } elseif ($type === 'meeting_updated') {
                        $borderAccent = '#0284c7';
                        $badgeText = t('notif_badge_updated', 'Jadwal Diubah');
                        $badgeClass = 'bg-info-subtle text-info border border-info-subtle';
                        $iconClass = 'ti-calendar-time';
                        $iconBg = 'bg-info-subtle text-info';
                    } elseif ($type === 'meeting_reminder') {
                        $borderAccent = '#d97706';
                        $badgeText = t('notif_badge_reminder', 'Pengingat');
                        $badgeClass = 'bg-warning-subtle text-warning border border-warning-subtle';
                        $iconClass = 'ti-bell-ringing';
                        $iconBg = 'bg-warning-subtle text-warning';
                    } elseif ($type === 'task_assigned') {
                        $borderAccent = '#f59e0b';
                        $badgeText = t('new_task');
                        $badgeClass = 'bg-warning-subtle text-warning border border-warning-subtle';
                        $iconClass = 'ti-checkbox';
                        $iconBg = 'bg-warning-subtle text-warning';
                    } elseif ($type === 'notulensi_published') {
                        $borderAccent = '#10b981';
                        $badgeText = t('minutes_release');
                        $badgeClass = 'bg-success-subtle text-success border border-success-subtle';
                        $iconClass = 'ti-file-text';
                        $iconBg = 'bg-success-subtle text-success';
                    } elseif ($type === 'meeting_cancelled') {
                        $borderAccent = '#ef4444';
                        $badgeText = t('meeting_status_cancelled');
                        $badgeClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                        $iconClass = 'ti-calendar-cancel';
                        $iconBg = 'bg-danger-subtle text-danger';
                    }
                    ?>

                    <div class="card shadow-sm notif-card <?= $isUnread ? 'notif-card-unread' : '' ?> overflow-hidden"
                        id="notif-card-<?= $n['id'] ?>"
                        style="<?= $isUnread ? 'border-left: 4px solid ' . $borderAccent . ' !important;' : 'border-left: 4px solid transparent !important;' ?>">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex align-items-start gap-3">
                                <!-- Avatar Icon -->
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 <?= $iconBg ?> shadow-xs mt-1" style="width: 44px; height: 44px; font-size: 1.25rem;">
                                    <i class="ti <?= $iconClass ?>"></i>
                                </div>

                                <!-- Content Area -->
                                <div class="flex-grow-1 min-w-0">
                                    <!-- Top Info Row -->
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="badge <?= $badgeClass ?> rounded-pill px-2.5 py-1" style="font-size: 0.72rem; font-weight: 600;">
                                                <?= $badgeText ?>
                                            </span>
                                            <?php if ($isUnread): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5 d-inline-flex align-items-center gap-1" style="font-size: 0.68rem;" id="unread-tag-<?= $n['id'] ?>">
                                                    <span class="badge rounded-circle bg-danger p-0 d-inline-block" style="width: 6px; height: 6px;"></span> <?= t('new') ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 ms-auto">
                                            <span class="text-muted small d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                                <i class="ti ti-clock opacity-75"></i> <?= date('d M Y, H:i', strtotime($n['created_at'])) ?>
                                            </span>
                                            <button type="button" class="btn btn-sm btn-light btn-icon text-muted p-0 rounded-circle btn-delete-notif d-inline-flex align-items-center justify-content-center"
                                                data-id="<?= (int) $n['id'] ?>" title="<?= t('btn_delete') ?>" style="width: 28px; height: 28px;">
                                                <i class="ti ti-trash fs-6"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Title -->
                                    <h5 class="fs-6 fw-bold <?= $isUnread ? 'text-dark' : 'text-secondary' ?> mb-1.5" style="line-height: 1.4;">
                                        <?= html_escape($n['title']) ?>
                                    </h5>

                                    <!-- Message Body -->
                                    <p class="text-secondary small mb-3" style="line-height: 1.5; font-size: 0.85rem;">
                                        <?= nl2br(html_escape($n['message'])) ?>
                                    </p>

                                    <!-- Clean Metadata Chips (Replaces the big empty gray bar) -->
                                    <?php if (!empty($meta)): ?>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                            <?php if (!empty($meta['room_name'])): ?>
                                                <span class="badge bg-light text-secondary border px-2.5 py-1.5 fw-normal d-inline-flex align-items-center gap-1.5" style="font-size: 0.75rem;">
                                                    <i class="ti ti-building text-primary"></i> <?= html_escape($meta['room_name']) ?>
                                                </span>
                                            <?php endif; ?>

                                            <?php if (!empty($meta['meeting_date']) && !empty($meta['start_time'])): ?>
                                                <span class="badge bg-light text-secondary border px-2.5 py-1.5 fw-normal d-inline-flex align-items-center gap-1.5" style="font-size: 0.75rem;">
                                                    <i class="ti ti-calendar text-primary"></i> <?= date('d M Y', strtotime($meta['meeting_date'])) ?> (<?= html_escape($meta['start_time']) ?><?= !empty($meta['end_time']) ? ' - ' . html_escape($meta['end_time']) : '' ?>)
                                                </span>
                                            <?php endif; ?>

                                            <?php if (!empty($meta['due_date'])): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1.5 fw-medium d-inline-flex align-items-center gap-1.5" style="font-size: 0.75rem;">
                                                    <i class="ti ti-alert-circle"></i> <?= t('tasks_modal_due_date_label') ?>: <?= date('d M Y', strtotime($meta['due_date'])) ?>
                                                </span>
                                            <?php endif; ?>

                                            <?php if (!empty($meta['reason'])): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1.5 fw-normal d-inline-flex align-items-center gap-1.5" style="font-size: 0.75rem;">
                                                    <i class="ti ti-info-circle"></i> <?= t('reason') ?>: <?= html_escape($meta['reason']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Action Buttons -->
                                    <div class="d-flex flex-wrap align-items-center gap-2 pt-2 border-top border-light">
                                        <?php if ($type === 'task_assigned'): ?>
                                            <?php
                                            $taskId = $meta['task_id'] ?? $n['reference_id'];
                                            $bookingId = $meta['booking_id'] ?? null;
                                            ?>
                                            <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 rounded-pill px-3 py-1.5 shadow-xs btn-finish-task"
                                                data-task-id="<?= (int) $taskId ?>" data-notif-id="<?= (int) $n['id'] ?>" style="font-size: 0.8125rem;">
                                                <i class="ti ti-check"></i>
                                                <span><?= t('task_completed_title') ?></span>
                                            </button>
                                            <?php if ($bookingId): ?>
                                                <a href="<?= site_url('dashboard?booking_id=' . (int) $bookingId) ?>" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1.5 rounded-pill px-3 py-1.5" style="font-size: 0.8125rem;">
                                                    <i class="ti ti-calendar"></i>
                                                    <span><?= t('see_meeting') ?></span>
                                                </a>
                                            <?php endif; ?>

                                        <?php elseif ($type === 'meeting_invite' || $type === 'meeting_updated' || $type === 'meeting_reminder' || $type === 'notulensi_published'): ?>
                                            <a href="<?= site_url('dashboard?booking_id=' . (int) $n['reference_id']) ?>"
                                                class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 rounded-pill px-3 py-1.5 shadow-xs btn-open-meeting"
                                                data-id="<?= (int) $n['id'] ?>" style="font-size: 0.8125rem;">
                                                <i class="ti <?= ($type === 'meeting_updated') ? 'ti-calendar-time' : (($type === 'meeting_reminder') ? 'ti-bell-ringing' : 'ti-calendar-event') ?>"></i>
                                                <span><?= ($type === 'notulensi_published') ? t('read_notulen') : (($type === 'meeting_reminder') ? t('reminder_open_meeting', 'Buka & Tutup Rapat') : t('see_meeting_schedule')) ?></span>
                                            </a>

                                        <?php elseif ($type === 'meeting_cancelled'): ?>
                                            <a href="<?= site_url('dashboard') ?>" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1.5 rounded-pill px-3 py-1.5" style="font-size: 0.8125rem;">
                                                <i class="ti ti-calendar"></i>
                                                <span><?= t('open_calendar') ?></span>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($isUnread): ?>
                                            <button type="button" class="btn btn-sm btn-light text-secondary border btn-mark-read ms-auto rounded-pill px-3 py-1.5" data-id="<?= (int) $n['id'] ?>" style="font-size: 0.8125rem;">
                                                <i class="ti ti-eye"></i> <?= t('mark_as_read') ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- CLIENT JAVASCRIPT FOR INBOX -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const BASE_URL = window.BASE_URL || window.location.origin;
        const escapeInboxHtml = s => String(s || '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[c]));

        // Toast helper using standard Bootstrap / Sweetalert if available
        function showNotificationFeedback(msg, isSuccess = true) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: isSuccess ? 'success' : 'error',
                    title: msg,
                    showConfirmButton: false,
                    timer: 2500
                });
            } else {
                alert(msg);
            }
        }

        // 1. Tombol 'Tandai Selesai' pada Kartu Tugas
        document.querySelectorAll('.btn-finish-task').forEach(btn => {
            btn.addEventListener('click', function() {
                const taskId = this.getAttribute('data-task-id');
                const notifId = this.getAttribute('data-notif-id');
                const buttonEl = this;

                if (!taskId) return;

                buttonEl.disabled = true;
                buttonEl.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> ${escapeInboxHtml(<?= jt('saving', 'Menyimpan...') ?>)}`;

                // Kirim request ke update-status task
                const formData = new FormData();
                formData.append('task_id', taskId);
                formData.append('status', 'completed');

                fetch(`${BASE_URL}/tasks/update-status`, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            [window.CSRF_HEADER || 'X-CSRF-TOKEN']: window.CSRF_TOKEN || <?= json_encode(csrf_hash()) ?>
                        },
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            // Update tampilan tombol menjadi Selesai
                            buttonEl.className = 'btn btn-sm btn-success disabled rounded-3 d-inline-flex align-items-center gap-1.5';
                            buttonEl.innerHTML = `<i class="ti ti-check"></i> <span>${escapeInboxHtml(<?= jt('inbox_task_done', 'Tugas Selesai') ?>)}</span>`;

                            // Tandai notifikasi sebagai dibaca
                            if (notifId) {
                                fetch(`${BASE_URL}/notifications/mark-read/${notifId}`, {
                                    method: 'POST',
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest',
                            [window.CSRF_HEADER || 'X-CSRF-TOKEN']: window.CSRF_TOKEN || <?= json_encode(csrf_hash()) ?>
                                    }
                                });
                                const unreadTag = document.getElementById(`unread-tag-${notifId}`);
                                if (unreadTag) unreadTag.remove();
                                const card = document.getElementById(`notif-card-${notifId}`);
                                if (card) {
                                    card.classList.remove('notif-card-unread');
                                    card.style.setProperty('border-left', '4px solid transparent', 'important');
                                }
                            }

                            // Sinkronkan badge notifikasi
                            if (window.EMeetingNotif && window.EMeetingNotif.fetchUnreadCount) {
                                window.EMeetingNotif.fetchUnreadCount();
                            }

                            showNotificationFeedback(<?= jt('inbox_task_completed_msg', 'Tugas berhasil diselesaikan!') ?>);
                        } else {
                            buttonEl.disabled = false;
                            buttonEl.innerHTML = `<i class="ti ti-check"></i> <span>${escapeInboxHtml(<?= jt('task_completed_title', 'Tandai Selesai') ?>)}</span>`;
                            showNotificationFeedback(data.message || <?= jt('status_fail', 'Gagal memperbarui status tugas.') ?>, false);
                        }
                    })
                    .catch(err => {
                        buttonEl.disabled = false;
                        buttonEl.innerHTML = `<i class="ti ti-check"></i> <span>${escapeInboxHtml(<?= jt('task_completed_title', 'Tandai Selesai') ?>)}</span>`;
                        showNotificationFeedback(<?= jt('network_error', 'Terjadi kesalahan jaringan.') ?>, false);
                    });
            });
        });

        // 2. Tandai Dibaca Individual
        document.querySelectorAll('.btn-mark-read, .btn-open-meeting').forEach(btn => {
            btn.addEventListener('click', function() {
                const notifId = this.getAttribute('data-id');
                if (!notifId) return;

                fetch(`${BASE_URL}/notifications/mark-read/${notifId}`, {
                        method: 'POST',
                        keepalive: true,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            [window.CSRF_HEADER || 'X-CSRF-TOKEN']: window.CSRF_TOKEN || <?= json_encode(csrf_hash()) ?>
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            const unreadTag = document.getElementById(`unread-tag-${notifId}`);
                            if (unreadTag) unreadTag.remove();
                            const card = document.getElementById(`notif-card-${notifId}`);
                            if (card) {
                                card.classList.remove('notif-card-unread');
                                card.style.setProperty('border-left', '4px solid transparent', 'important');
                            }
                            if (btn.classList.contains('btn-mark-read')) btn.remove();

                            if (window.EMeetingNotif && window.EMeetingNotif.fetchUnreadCount) {
                                window.EMeetingNotif.fetchUnreadCount();
                            }
                        }
                    });
            });
        });

        // 3. Tombol 'Tandai Semua Dibaca'
        const markAllBtn = document.getElementById('inboxMarkAllReadBtn');
        if (markAllBtn) {
            markAllBtn.addEventListener('click', function() {
                markAllBtn.disabled = true;
                fetch(`${BASE_URL}/notifications/mark-all-read`, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            [window.CSRF_HEADER || 'X-CSRF-TOKEN']: window.CSRF_TOKEN || <?= json_encode(csrf_hash()) ?>
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showNotificationFeedback(<?= jt('inbox_all_marked_read', 'Semua notifikasi ditandai telah dibaca.') ?>);
                            setTimeout(() => window.location.reload(), 600);
                        }
                    });
            });
        }

        // 4. Hapus Notifikasi Individual
        document.querySelectorAll('.btn-delete-notif').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const notifId = this.getAttribute('data-id');
                if (!notifId) return;

                if (!confirm(<?= jt('inbox_delete_confirm', 'Hapus notifikasi ini dari kotak masuk?') ?>)) {
                    return;
                }

                const card = document.getElementById(`notif-card-${notifId}`);

                fetch(`${BASE_URL}/notifications/delete/${notifId}`, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            [window.CSRF_HEADER || 'X-CSRF-TOKEN']: window.CSRF_TOKEN || <?= json_encode(csrf_hash()) ?>
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            if (card) {
                                card.style.opacity = '0';
                                card.style.transform = 'scale(0.95)';
                                setTimeout(() => card.remove(), 250);
                            }
                            if (window.EMeetingNotif && window.EMeetingNotif.fetchUnreadCount) {
                                window.EMeetingNotif.fetchUnreadCount();
                            }
                        }
                    });
            });
        });
    });
</script>
<?= $this->endSection() ?>