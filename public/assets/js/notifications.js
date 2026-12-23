/**
 * E-Meeting In-App Notification & Real-Time Sync Script
 */
(function () {
    'use strict';

    const BASE_URL = window.BASE_URL || window.location.origin;

    // Translation dictionary fallback
    const i18n = window.I18N_NOTIF || {
        just_now: 'Baru saja',
        minute_ago: 'menit lalu',
        hours_ago: 'jam lalu',
        yesterday: 'Kemarin',
        days_ago: 'hari lalu',
        invitation: 'Undangan',
        updated: 'Jadwal Diubah',
        reminder: 'Pengingat',
        tasks: 'Tugas',
        notes: 'Notulensi',
        cancelled: 'Dibatalkan',
        loading: 'Memuat notifikasi...',
        failed: 'Gagal memuat notifikasi.',
        failed_conn: 'Terjadi kesalahan koneksi.',
        empty: 'Belum ada notifikasi baru.',
        notes2: 'Semua undangan rapat dan tugas Anda akan muncul di sini.',
    };

    // Elements
    const bellBadge = document.getElementById('topbarNotifBadge');
    const profileBadge = document.getElementById('profileInboxBadge');
    const notifList = document.getElementById('topbarNotifList');
    const markAllBtn = document.getElementById('topbarMarkAllRead');

    // Helper: format relative time
    function timeAgo(dateString) {
        if (!dateString) return '';
        const now = new Date();
        const past = new Date(dateString.replace(' ', 'T'));
        const diffInSeconds = Math.floor((now - past) / 1000);

        if (diffInSeconds < 60) return i18n.just_now;
        const diffInMinutes = Math.floor(diffInSeconds / 60);
        if (diffInMinutes < 60) return `${diffInMinutes} ${i18n.minute_ago}`;
        const diffInHours = Math.floor(diffInMinutes / 60);
        if (diffInHours < 24) return `${diffInHours} ${i18n.hours_ago}`;
        const diffInDays = Math.floor(diffInHours / 24);
        if (diffInDays === 1) return i18n.yesterday;
        if (diffInDays < 7) return `${diffInDays} ${i18n.days_ago}`;
        return past.toLocaleDateString(i18n.locale || 'id-ID', { day: 'numeric', month: 'short' });
    }

    // Helper: get icon & badge style per type
    function getTypeConfig(type) {
        switch (type) {
            case 'meeting_invite':
                return {
                    icon: 'ti-calendar-event',
                    iconBg: 'bg-primary-subtle text-primary',
                    badgeText: i18n.invitation,
                    badgeClass: 'bg-primary-subtle text-primary border border-primary-subtle'
                };
            case 'meeting_updated':
                return {
                    icon: 'ti-calendar-time',
                    iconBg: 'bg-info-subtle text-info',
                    badgeText: i18n.updated || 'Jadwal Diubah',
                    badgeClass: 'bg-info-subtle text-info border border-info-subtle'
                };
            case 'meeting_reminder':
                return {
                    icon: 'ti-bell-ringing',
                    iconBg: 'bg-warning-subtle text-warning',
                    badgeText: i18n.reminder || 'Pengingat',
                    badgeClass: 'bg-warning-subtle text-warning border border-warning-subtle'
                };
            case 'task_assigned':
                return {
                    icon: 'ti-checkbox',
                    iconBg: 'bg-warning-subtle text-warning',
                    badgeText: i18n.tasks,
                    badgeClass: 'bg-warning-subtle text-warning border border-warning-subtle'
                };
            case 'notulensi_published':
                return {
                    icon: 'ti-file-text',
                    iconBg: 'bg-success-subtle text-success',
                    badgeText: i18n.notes,
                    badgeClass: 'bg-success-subtle text-success border border-success-subtle'
                };
            case 'meeting_cancelled':
                return {
                    icon: 'ti-calendar-cancel',
                    iconBg: 'bg-danger-subtle text-danger',
                    badgeText: i18n.cancelled,
                    badgeClass: 'bg-danger-subtle text-danger border border-danger-subtle'
                };
            default:
                return {
                    icon: 'ti-bell',
                    iconBg: 'bg-light text-secondary',
                    badgeText: 'Info',
                    badgeClass: 'bg-light text-secondary border'
                };
        }
    }

    // Update badges
    function updateBadges(count) {
        const num = parseInt(count, 10) || 0;

        if (bellBadge) {
            if (num > 0) {
                bellBadge.textContent = num > 99 ? '99+' : num;
                bellBadge.classList.remove('d-none');
            } else {
                bellBadge.textContent = '0';
                bellBadge.classList.add('d-none');
            }
        }

        if (profileBadge) {
            if (num > 0) {
                profileBadge.textContent = num > 99 ? '99+' : num;
                profileBadge.classList.remove('d-none');
            } else {
                profileBadge.textContent = '0';
                profileBadge.classList.add('d-none');
            }
        }

        const headerUnreadTag = document.getElementById('topbarHeaderUnreadTag');
        if (headerUnreadTag) {
            if (num > 0) {
                headerUnreadTag.textContent = `${num > 99 ? '99+' : num} ${i18n.new_unit || 'baru'}`;
                headerUnreadTag.classList.remove('d-none');
            } else {
                headerUnreadTag.classList.add('d-none');
            }
        }
    }

    // Fetch Unread Count
    function fetchUnreadCount() {
        fetch(`${BASE_URL}/notifications/unread-count`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    updateBadges(data.count);
                }
            })
            .catch(err => console.debug('Notif count sync error:', err));
    }

    // Fetch Latest Notifications
    function fetchLatestNotifications() {
        if (!notifList) return;

        notifList.innerHTML = `
            <li class="p-3 text-center text-muted small">
                <span class="spinner-border spinner-border-sm me-1 text-primary"></span> ${i18n.loading}
            </li>
        `;

        fetch(`${BASE_URL}/notifications/latest`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    updateBadges(data.unread_count);
                    renderLatestList(data.items || []);
                } else {
                    notifList.innerHTML = `<li class="p-3 text-center text-muted small">${i18n.failed}</li>`;
                }
            })
            .catch(err => {
                notifList.innerHTML = `<li class="p-3 text-center text-muted small">${i18n.failed_conn}</li>`;
            });
    }

    // Render list in dropdown
    function renderLatestList(items) {
        if (!notifList) return;

        if (items.length === 0) {
            notifList.innerHTML = `
                <li class="py-5 px-3 text-center text-muted">
                    <div class="avatar avatar-md bg-light text-secondary rounded-circle mx-auto d-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px;">
                        <i class="ti ti-bell-off fs-3 opacity-50"></i>
                    </div>
                    <p class="mb-1 small fw-semibold text-dark">${i18n.empty}</p>
                    <small class="text-secondary" style="font-size: 0.725rem;">${i18n.notes2}</small>
                </li>
            `;
            return;
        }

        let html = '';
        items.forEach(item => {
            const cfg = getTypeConfig(item.type);
            const isUnread = !item.is_read;
            const rawUrl = String(item.action_url || '').trim();
            const safeActionUrl = (rawUrl && !/^\s*(?:javascript|data|vbscript)\s*:/i.test(rawUrl)) ? `${BASE_URL}${rawUrl}` : 'javascript:void(0)';
            const targetUrl = escapeHtml(safeActionUrl);

            let metaBadge = '';
            if (item.metadata) {
                let meta = item.metadata;
                if (typeof meta === 'string') {
                    try { meta = JSON.parse(meta); } catch (e) { meta = {}; }
                }
                if (meta && (meta.room_name || meta.start_time)) {
                    metaBadge = `
                        <div class="d-flex align-items-center flex-wrap gap-2 mt-2 text-secondary" style="font-size: 0.725rem;">
                            ${meta.room_name ? `<span class="badge bg-light text-secondary border px-2 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.68rem; font-weight: normal;"><i class="ti ti-map-pin text-primary"></i> ${escapeHtml(meta.room_name)}</span>` : ''}
                            ${meta.start_time ? `<span class="text-muted small"><i class="ti ti-clock me-1"></i> ${escapeHtml(meta.start_time)}</span>` : ''}
                        </div>
                    `;
                } else if (meta && meta.due_date) {
                    metaBadge = `
                        <div class="mt-2">
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.68rem;">
                                <i class="ti ti-alert-circle"></i> Tenggat: ${escapeHtml(meta.due_date)}
                            </span>
                        </div>
                    `;
                }
            }

            html += `
                <li class="notif-item-link ${isUnread ? 'notif-item-unread' : ''}">
                    <a href="${targetUrl}" class="dropdown-item p-3 d-flex gap-3 align-items-start notif-item" data-id="${parseInt(item.id, 10)}" style="white-space: normal;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 ${cfg.iconBg} shadow-xs" style="width: 36px; height: 36px; font-size: 1.1rem; margin-top: 1px;">
                            <i class="ti ${cfg.icon}"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                <span class="badge ${cfg.badgeClass} rounded-pill" style="font-size: 0.65rem; padding: 2.5px 8px; font-weight: 600;">
                                    ${cfg.badgeText}
                                </span>
                                <span class="text-muted d-flex align-items-center gap-1" style="font-size: 0.7rem;">
                                    <i class="ti ti-clock" style="font-size: 0.65rem;"></i>
                                    ${timeAgo(item.created_at)}
                                </span>
                            </div>
                            <h6 class="mb-1 ${isUnread ? 'fw-bold text-dark' : 'fw-medium text-secondary'}" style="font-size: 0.85rem; line-height: 1.35;">
                                ${escapeHtml(item.title)}
                            </h6>
                            <p class="mb-0 text-muted" style="font-size: 0.775rem; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                ${escapeHtml(item.message || '')}
                            </p>
                            ${metaBadge}
                        </div>
                        ${isUnread ? '<div class="ms-1 pt-1 flex-shrink-0"><span class="badge rounded-circle bg-primary p-1 d-block" style="width: 7px; height: 7px;"></span></div>' : ''}
                    </a>
                </li>
            `;
        });

        notifList.innerHTML = html;

        // Attach click handlers to mark read
        notifList.querySelectorAll('.notif-item').forEach(el => {
            el.addEventListener('click', function (e) {
                const notifId = this.getAttribute('data-id');
                if (notifId) {
                    markNotificationRead(notifId);
                }
            });
        });
    }

    function csrfHeaders() {
        const hdrs = { 'X-Requested-With': 'XMLHttpRequest' };
        if (window.CSRF_TOKEN) {
            hdrs[window.CSRF_HEADER || 'X-CSRF-TOKEN'] = window.CSRF_TOKEN;
        }
        return hdrs;
    }

    // Mark single notification read
    function markNotificationRead(id) {
        fetch(`${BASE_URL}/notifications/mark-read/${id}`, {
            method: 'POST',
            keepalive: true,
            headers: csrfHeaders()
        })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    updateBadges(data.unread_count);
                }
            })
            .catch(err => console.debug('Mark read error:', err));
    }

    // Mark all as read
    function markAllNotificationsRead() {
        fetch(`${BASE_URL}/notifications/mark-all-read`, {
            method: 'POST',
            headers: csrfHeaders()
        })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    updateBadges(0);
                    fetchLatestNotifications();
                }
            })
            .catch(err => console.debug('Mark all read error:', err));
    }

    // Basic HTML escaping
    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // Init on DOM Ready
    document.addEventListener('DOMContentLoaded', function () {
        // Initial count fetch
        fetchUnreadCount();

        // Load list when bell dropdown is shown
        const bellDropdown = document.getElementById('dropdownNotif');
        if (bellDropdown) {
            bellDropdown.addEventListener('show.bs.dropdown', function () {
                fetchLatestNotifications();
            });
        }

        // Mark all read button
        if (markAllBtn) {
            markAllBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                markAllNotificationsRead();
            });
        }

        // Polling unread count every 60 seconds
        setInterval(fetchUnreadCount, 60000);

        // Fetch unread count when window gains focus
        window.addEventListener('focus', fetchUnreadCount);
    });

    // Expose helpers globally if needed
    window.EMeetingNotif = {
        fetchUnreadCount: fetchUnreadCount,
        updateBadges: updateBadges,
        markNotificationRead: markNotificationRead
    };
})();
