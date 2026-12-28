<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title><?= t('system_title') ?><?= app_setting('company_name') ? ' - ' . html_escape(app_setting('company_name')) : '' ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-header" content="<?= esc(csrf_header()) ?>">
    <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
    <link href="<?= company_asset_url('company_icon', 'assets/images/default-icon.svg') ?>" rel="icon">
    <link rel="manifest" href="<?= base_url('assets/site.webmanifest') ?>">

    <link rel="stylesheet" crossorigin href="<?= base_url('assets/css/main.css') ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/main.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script>
        // Global Same-Origin CSRF Header Protection for fetch() and jQuery $.ajax()
        window.CSRF_HEADER = <?= json_encode(csrf_header(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        window.CSRF_TOKEN = <?= json_encode(csrf_hash(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        (function() {
            const unsafeMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];
            const loginUrl = <?= json_encode(base_url('/'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            const pingUrl = <?= json_encode(site_url('notifications/unread-count'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

            // 401 = sesi habis. POST saat sesi habis ditolak CSRF lebih dulu (403), jadi pastikan lewat ping.
            function checkSessionAlive(status) {
                if (status === 401) {
                    window.location.href = loginUrl;
                    return;
                }
                const xhr = new XMLHttpRequest();
                xhr.open('GET', pingUrl);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.onload = function() {
                    if (xhr.status === 401) window.location.href = loginUrl;
                };
                xhr.send();
            }
            if (typeof window.fetch === 'function') {
                const _origFetch = window.fetch.bind(window);
                window.fetch = function(input, init) {
                    init = init ? Object.assign({}, init) : {};
                    const method = String(init.method || (input && input.method) || 'GET').toUpperCase();
                    let sameOrigin = false;
                    try {
                        const rawUrl = typeof input === 'string' ? input : (input && input.url ? input.url : '');
                        const target = new URL(rawUrl, window.location.href);
                        sameOrigin = target.origin === window.location.origin;
                        if (sameOrigin) {
                            const headers = new Headers(init.headers || (input instanceof Request ? input.headers : undefined) || {});
                            if (unsafeMethods.includes(method) && window.CSRF_TOKEN && !headers.has(window.CSRF_HEADER)) {
                                headers.set(window.CSRF_HEADER, window.CSRF_TOKEN);
                            }
                            if (!headers.has('X-Requested-With')) {
                                headers.set('X-Requested-With', 'XMLHttpRequest');
                            }
                            init.headers = headers;
                        }
                    } catch (e) {}
                    return _origFetch(input, init).then(function(res) {
                        if (sameOrigin && (res.status === 401 || (res.status === 403 && unsafeMethods.includes(method)))) {
                            checkSessionAlive(res.status);
                        }
                        return res;
                    });
                };
            }
            if (typeof window.jQuery !== 'undefined') {
                window.jQuery(document).ajaxError(function(event, xhr, settings) {
                    const method = String((settings && settings.type) || 'GET').toUpperCase();
                    if (!settings.crossDomain && (xhr.status === 401 || (xhr.status === 403 && unsafeMethods.includes(method)))) {
                        checkSessionAlive(xhr.status);
                    }
                });
                window.jQuery.ajaxSetup({
                    beforeSend: function(xhr, settings) {
                        const method = String((settings && settings.type) || 'GET').toUpperCase();
                        if (unsafeMethods.includes(method) && !settings.crossDomain && window.CSRF_TOKEN) {
                            xhr.setRequestHeader(window.CSRF_HEADER, window.CSRF_TOKEN);
                        }
                    }
                });
            }
        })();

        // Cegah SweetAlert2 merusak tinggi/scroll Bootstrap Modal saat alert muncul & ditutup (terutama di Android)
        if (typeof Swal !== 'undefined') {
            const _origSwalFire = Swal.fire.bind(Swal);
            Swal.fire = function(opts, ...rest) {
                if (opts && typeof opts === 'object') {
                    const hasOpenModal = !!document.querySelector('.modal.show');
                    const userDidClose = opts.didClose;
                    opts = Object.assign({
                        heightAuto: false,
                        scrollbarPadding: !hasOpenModal
                    }, opts, {
                        didClose: () => {
                            if (typeof userDidClose === 'function') userDidClose();
                            const openModal = document.querySelector('.modal.show');
                            if (openModal) {
                                document.body.classList.add('modal-open');
                                document.body.style.overflow = 'hidden';
                                openModal.scrollLeft = 0;
                            }
                        }
                    });
                }
                return _origSwalFire(opts, ...rest);
            };
        }
    </script>

    <style>
        /* Jaga agar SweetAlert2 & konten lebar tidak menyebabkan modal geser/terpotong di Android */
        html.swal2-height-auto,
        body.swal2-height-auto {
            height: 100% !important;
        }

        .modal,
        .modal-content,
        .modal-body {
            max-width: 100%;
            overflow-x: hidden !important;
        }

        .modal-header {
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .modal-header > * {
            min-width: 0;
            max-width: 100%;
        }

        /* Pastikan modal-dialog-scrollable tetap bisa discroll saat .modal-content berisi <form> */
        .modal-dialog-scrollable .modal-content > form {
            display: flex;
            flex-direction: column;
            max-height: 100%;
            min-height: 0;
            overflow: hidden;
        }

        .modal-dialog-scrollable .modal-body {
            overflow-y: auto !important;
            min-height: 0;
            -webkit-overflow-scrolling: touch;
        }

        /* Custom tweaks to integrate FullCalendar and DataTables with InApp */
        html {
            height: 100%;
        }

        body {
            min-height: 100%;
            background-color: #f8fafc;
            color: #171717;
            display: flex;
            flex-direction: column;
        }

        .content {
            background-color: #f8fafc;
            min-height: 100vh;
            padding-top: 60px;
            padding-bottom: 75px !important;
            /* Safe clearance so scrolling content is never blocked by fixed bottom bar */
            margin-left: 240px;
            transition: margin-left .3s;
            box-sizing: border-box;
        }

        .content.full {
            margin-left: 60px !important;
        }

        .footer {
            position: fixed;
            bottom: 0;
            right: 0;
            left: 240px;
            z-index: 1020;
            background-color: #ffffff;
            border-top: 1px solid #e5e5e5;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.03);
            transition: left .3s ease;
        }

        .footer.full {
            left: 60px !important;
        }

        @media (max-width: 991.98px) {
            .content {
                margin-left: 0 !important;
            }

            .footer {
                left: 0 !important;
            }
        }

        .card {
            border: 1px solid #e5e5e5;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            border-radius: 0.5rem;
        }

        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid #e5e5e5;
        }

        .form-control,
        .form-select {
            border: 1px solid #e5e5e5;
            border-radius: 0.375rem;
            min-height: 40px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #E66239;
            box-shadow: 0 0 0 3px rgba(230, 98, 57, 0.15);
        }

        .btn-navy {
            background-color: #E66239;
            border-color: #E66239;
            color: #ffffff;
            font-weight: 500;
        }

        .btn-navy:hover,
        .btn-navy:focus {
            background-color: #d45229;
            border-color: #d45229;
            color: #ffffff;
        }

        .btn-outline-custom {
            border: 1px solid #e5e5e5;
            background: #ffffff;
            color: #404040;
            font-weight: 500;
        }

        .btn-outline-custom:hover {
            background: #f5f5f5;
            color: #171717;
            border-color: #d4d4d4;
        }

        /* FullCalendar in InApp */
        .fc .fc-toolbar-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #171717;
        }

        .fc .fc-button-primary {
            background-color: #ffffff;
            color: #525252;
            border: 1px solid #e5e5e5;
            font-weight: 500;
            font-size: 0.8rem;
            box-shadow: none !important;
        }

        .fc .fc-button-primary:hover,
        .fc .fc-button-primary.fc-button-active {
            background-color: rgba(230, 98, 57, 0.095) !important;
            color: #E66239 !important;
            border-color: rgba(230, 98, 57, 0.3) !important;
        }

        .fc-event {
            border-radius: 4px;
            padding: 2px 5px;
            font-size: 0.775rem;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
        }

        /* Global Page Transition Loader Overlay */
        .page-loader-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background-color: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 999999;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.2s ease, visibility 0.2s ease;
        }

        .page-loader-overlay.active {
            opacity: 1;
            visibility: visible;
            pointer-events: all;
        }

        .loader-card {
            background: #ffffff;
            border: 1px solid rgba(0, 0, 0, 0.08);
            padding: 1.25rem 1.75rem;
            border-radius: 1rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: 160px;
        }

        .loader-spinner-ring {
            width: 38px;
            height: 38px;
            border: 3.5px solid rgba(230, 98, 57, 0.18);
            border-top-color: #E66239;
            border-radius: 50%;
            animation: loaderRingSpin 0.75s linear infinite;
            margin-bottom: 0.5rem;
        }

        @keyframes loaderRingSpin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>
    <!-- Global Page Navigation Loader Overlay -->
    <div id="pageLoader" class="page-loader-overlay">
        <div class="loader-card loader-content text-center">
            <div class="mb-2">
                <img src="<?= company_asset_url('company_logo', 'assets/images/default-logo.svg') ?>" alt="<?= html_escape(app_setting('company_name', 'Logo Perusahaan')) ?>" style="max-height: 40px; object-fit: contain;">
            </div>
            <div class="loader-spinner-ring mb-2"></div>
            <div class="loader-brand fw-bold mb-1" style="color: #E66239; letter-spacing: -0.01em; font-size: 0.95rem;">
                <?= html_escape(app_setting('company_name', 'E-MEETING PORTAL')) ?>
            </div>
            <div class="loader-text text-secondary small" style="font-size: 0.75rem;">
                <?= t('loading_text', 'Memuat...') ?>
            </div>
        </div>
    </div>

    <div id="overlay" class="overlay"></div>

    <?= view('layouts/topbar') ?>
    <?= view('layouts/sidebar') ?>

    <!-- MAIN CONTENT AREA -->
    <main id="content" class="content py-10">
        <div class="container-fluid">
            <?= $this->renderSection('content') ?>
        </div>
    </main>

    <!-- SIDEBAR & UI CONTROLLER SCRIPT -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const sidebar = document.getElementById("sidebar");
            const content = document.getElementById("content");
            const topbar = document.getElementById("topbar");
            const toggleBtn = document.getElementById("toggleBtn");
            const mobileBtn = document.getElementById("mobileBtn");
            const overlay = document.getElementById("overlay");

            if (toggleBtn) {
                toggleBtn.addEventListener("click", function() {
                    sidebar && sidebar.classList.toggle("collapsed");
                    content && content.classList.toggle("full");
                    topbar && topbar.classList.toggle("full");
                });
            }

            if (mobileBtn) {
                mobileBtn.addEventListener("click", function() {
                    sidebar && sidebar.classList.add("mobile-show");
                    overlay && overlay.classList.add("show");
                });
            }

            if (overlay) {
                overlay.addEventListener("click", function() {
                    sidebar && sidebar.classList.remove("mobile-show");
                    overlay && overlay.classList.remove("show");
                });
            }

            // Aktifkan link sidebar sesuai URL saat ini & auto-tutup drawer di HP saat diklik
            const currentPath = window.location.pathname.split("/").pop() || "dashboard";
            const navLinks = document.querySelectorAll(".sidebar .nav-link");
            navLinks.forEach(function(link) {
                const href = link.getAttribute("href") || "";
                if (href.includes(currentPath)) {
                    link.classList.add("active");
                }

                link.addEventListener("click", function() {
                    if (window.innerWidth <= 991.98) {
                        sidebar && sidebar.classList.remove("mobile-show");
                        overlay && overlay.classList.remove("show");
                    }
                });
            });
        });
    </script>
    <!-- NOTIFICATIONS SYNC -->
    <script>
        window.BASE_URL = <?= json_encode(rtrim(site_url(), '/'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        window.I18N_NOTIF = <?= json_encode([
            'locale'      => (session('lang') === 'en') ? 'en-US' : 'id-ID',
            'new_unit'    => t('notif_new_unit', 'baru'),
            'just_now'    => t('just_now', 'Baru saja'),
            'minute_ago'  => t('minute_ago', 'menit lalu'),
            'hours_ago'   => t('hours_ago', 'jam lalu'),
            'yesterday'   => t('yesterday', 'Kemarin'),
            'days_ago'    => t('days_ago', 'hari lalu'),
            'invitation'  => t('invitation', 'Undangan'),
            'updated'     => t('notif_badge_updated', 'Jadwal Diubah'),
            'reminder'    => t('notif_badge_reminder', 'Pengingat'),
            'tasks'       => t('meeting_btn_tasks', 'Tugas'),
            'notes'       => t('meeting_btn_notes', 'Notulensi'),
            'cancelled'   => t('cancelled', 'Dibatalkan'),
            'loading'     => t('loading_notifications', 'Memuat notifikasi...'),
            'failed'      => t('notifications_failed', 'Gagal memuat notifikasi.'),
            'failed_conn' => t('failed_connection', 'Terjadi kesalahan koneksi.'),
            'empty'       => t('notification_notes', 'Belum ada notifikasi baru.'),
            'notes2'      => t('notification_notes_2', 'Semua undangan rapat dan tugas Anda akan muncul di sini.'),
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    </script>
    <script src="<?= base_url('assets/js/notifications.js') ?>"></script>

    <!-- GLOBAL NAVIGATION OVERLAY CONTROLLER -->
    <script>
        (function() {
            const loader = document.getElementById("pageLoader");
            let loaderTimeout = null;
            let safetyTimeout = null;

            function showLoader() {
                // Beri jeda kecil (120ms): jika respon server sekejap, loader tidak flicker
                if (loaderTimeout) clearTimeout(loaderTimeout);
                loaderTimeout = setTimeout(function() {
                    if (loader) {
                        loader.classList.add("active");
                    }
                }, 120);

                // Timeout keselamatan: hilangkan overlay jika halaman tidak berpindah dalam 8 detik
                if (safetyTimeout) clearTimeout(safetyTimeout);
                safetyTimeout = setTimeout(hideLoader, 8000);
            }

            function hideLoader() {
                if (loaderTimeout) clearTimeout(loaderTimeout);
                if (safetyTimeout) clearTimeout(safetyTimeout);
                if (loader) {
                    loader.classList.remove("active");
                }
            }

            // Expose fungsi ke window agar bisa dipanggil secara manual jika diperlukan
            window.showPageLoader = showLoader;
            window.hidePageLoader = hideLoader;

            // Sembunyikan otomatis jika halaman dipulihkan dari cache browser (BFCache / Tombol Back)
            window.addEventListener("pageshow", hideLoader);
            window.addEventListener("load", hideLoader);

            // Pasang event listener ke seluruh link navigasi internal
            document.addEventListener("click", function(e) {
                const link = e.target.closest("a");
                if (!link) return;

                // Abaikan klik dengan tombol khusus (Ctrl+klik / tab baru / klik tengah/kanan)
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                    return;
                }

                const href = link.getAttribute("href");
                if (!href) return;

                // Abaikan anchor dalam halaman, javascript:void, atau link kosong
                if (href === "#" || href.startsWith("#") || href.startsWith("javascript:")) {
                    return;
                }

                // Abaikan jika membuka tab baru atau mengunduh file
                if (link.target === "_blank" || link.hasAttribute("download")) {
                    return;
                }

                // Abaikan jika trigger Bootstrap modal/dropdown/collapse/offcanvas
                if (link.hasAttribute("data-bs-toggle") || link.hasAttribute("data-bs-dismiss")) {
                    return;
                }

                // Abaikan jika link diberi class khusus no-loader
                if (link.classList.contains("no-loader")) {
                    return;
                }

                // Pastikan masih dalam domain aplikasi yang sama
                try {
                    const targetUrl = new URL(link.href, window.location.href);
                    if (targetUrl.origin !== window.location.origin) {
                        return;
                    }
                    // Abaikan jika URL sama persis hanya beda hash (#)
                    if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) {
                        return;
                    }
                } catch (err) {
                    return;
                }

                // Tampilkan overlay loading untuk mengunci layar
                showLoader();
            });

            // Tangani submit form standar (non-AJAX)
            document.addEventListener("submit", function(e) {
                const form = e.target;
                if (!form || form.classList.contains("no-loader") || form.target === "_blank") {
                    return;
                }
                if (!e.defaultPrevented) {
                    showLoader();
                }
            });
        })();
    </script>
</body>

</html>