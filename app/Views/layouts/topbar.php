<style>
    .dropdown-menu-notif {
        width: 380px;
        max-width: 92vw;
        border-radius: 14px !important;
        border: 1px solid rgba(0, 0, 0, 0.08) !important;
        box-shadow: 0 12px 35px -4px rgba(0, 0, 0, 0.15), 0 4px 12px -2px rgba(0, 0, 0, 0.06) !important;
        overflow: hidden;
    }

    .notif-item-link {
        transition: background-color 0.15s ease-in-out;
        border-bottom: 1px solid #f1f5f9;
    }

    .notif-item-link:hover {
        background-color: #f8fafc !important;
    }

    .notif-item-unread {
        background-color: rgba(230, 98, 57, 0.035) !important;
    }

    @media (max-width: 575.98px) {
        .dropdown-menu-notif {
            position: fixed !important;
            inset: auto !important;
            top: 54px !important;
            left: 8px !important;
            right: 8px !important;
            width: auto !important;
            max-width: none !important;
            transform: none !important;
            margin: 0 !important;
            border-radius: 14px !important;
            box-shadow: 0 12px 35px -4px rgba(0, 0, 0, 0.25) !important;
            z-index: 1060 !important;
        }
    }
</style>
<!-- TOPBAR -->
<nav id="topbar" class="navbar bg-white border-bottom fixed-top topbar px-3">
    <button id="toggleBtn" class="d-none d-lg-inline-flex btn btn-light btn-icon btn-sm ">
        <i class="ti ti-layout-sidebar-left-expand"></i>
    </button>

    <!-- MOBILE -->
    <button id="mobileBtn" class="btn btn-light btn-icon btn-sm d-lg-none me-2">
        <i class="ti ti-layout-sidebar-left-expand"></i>
    </button>
    <div class="ms-auto">
        <!-- Navbar nav -->
        <ul class="list-unstyled d-flex align-items-center mb-0 gap-1">
            <!-- Pages link -->

            <!-- Bell Notification Icon -->
            <li class="dropdown me-1 position-relative">
                <a class="position-relative btn-icon btn-sm btn-light btn rounded-circle d-inline-flex align-items-center justify-content-center"
                    id="dropdownNotif" data-bs-toggle="dropdown" aria-expanded="false" href="#" role="button" title="<?= esc(t('notifications')) ?>" style="width: 34px; height: 34px;">
                    <i class="ti ti-bell text-secondary fs-5"></i>
                    <span id="topbarNotifBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" style="font-size: 0.65rem; padding: 0.25em 0.45em; margin-top: 6px; margin-left: -8px;">
                        0
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-notif shadow border-0 mt-2 p-0" aria-labelledby="dropdownNotif">
                    <!-- Dropdown Header -->
                    <div class="d-flex align-items-center justify-content-between px-3 py-2.5 border-bottom bg-white" style="min-height: 50px;">
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar avatar-xs rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;">
                                <i class="ti ti-bell fs-6"></i>
                            </div>
                            <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.925rem;"><?= t('notifications') ?></h6>
                            <span id="topbarHeaderUnreadTag" class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 d-none" style="font-size: 0.65rem;">
                                0 <?= t('notif_new_unit', 'baru') ?>
                            </span>
                        </div>
                        <a href="javascript:void(0)" id="topbarMarkAllRead" class="small text-decoration-none text-muted d-inline-flex align-items-center gap-1 flex-shrink-0 ms-2" style="font-size: 0.75rem;">
                            <i class="ti ti-checks text-primary"></i> <?= t('mark_all_read', 'Tandai semua dibaca') ?>
                        </a>
                    </div>

                    <!-- Dropdown List -->
                    <ul class="list-unstyled p-0 m-0" id="topbarNotifList" style="max-height: 360px; overflow-y: auto;">
                        <li class="p-4 text-center text-muted small">
                            <span class="spinner-border spinner-border-sm me-2 text-primary"></span> <?= t('loading_text', 'Memuat...') ?>
                        </li>
                    </ul>

                    <!-- Dropdown Footer -->
                    <div class="p-3 border-top bg-light bg-opacity-50 text-center">
                        <a href="<?= site_url('inbox') ?>" class="btn btn-sm btn-light border text-primary fw-semibold w-100 py-1.5 d-flex align-items-center justify-content-center gap-2 rounded-3 shadow-xs" style="font-size: 0.825rem;">
                            <span><?= t('open_inbox', 'Buka Kotak Masuk Lengkap') ?></span>
                            <i class="ti ti-arrow-right fs-6"></i>
                        </a>
                    </div>
                </div>
            </li>

            <?php $active_lang = session('lang') ?? 'id'; ?>
            <li class="dropdown me-1">
                <button class="btn btn-sm btn-light border d-inline-flex align-items-center gap-2 px-2.5 py-1.5 rounded-3" type="button" id="dropdownLang" data-bs-toggle="dropdown" aria-expanded="false" title="<?= t('lang_select', 'Pilih Bahasa') ?>">
                    <?php if ($active_lang === 'en'): ?>
                        <svg class="rounded-1 border shadow-xs flex-shrink-0" width="18" height="13" viewBox="0 0 640 480" style="vertical-align: middle;">
                            <path fill="#012169" d="M0 0h640v480H0z" />
                            <path fill="#FFF" d="m75 0 244 181L562 0h78v62L400 241l240 178v61h-80L320 301 81 480H0v-60l239-179L0 64V0h75z" />
                            <path fill="#C8102E" d="m424 288 216 159v33h-44L378 317l46-29zM640 0v10L443 156l-42-30L598 0h42zM0 480v-11L197 323l42 30L43 480H0zm0-480 219 163-42 31L0 42V0z" />
                            <path fill="#FFF" d="M240 0v480h160V0H240zM0 160v160h640V160H0z" />
                            <path fill="#C8102E" d="M0 192v96h640v-96H0zM272 0v480h96V0h-96z" />
                        </svg>
                        <span class="small fw-semibold text-dark">EN</span>
                    <?php else: ?>
                        <svg class="rounded-1 border shadow-xs flex-shrink-0" width="18" height="13" viewBox="0 0 640 480" style="vertical-align: middle;">
                            <path fill="#e70011" d="M0 0h640v240H0z" />
                            <path fill="#ffffff" d="M0 240h640v240H0z" />
                        </svg>
                        <span class="small fw-semibold text-dark">ID</span>
                    <?php endif; ?>
                    <i class="ti ti-chevron-down text-muted" style="font-size: 0.75rem;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2 py-1" aria-labelledby="dropdownLang" style="min-width: 185px;">
                    <li>
                        <h6 class="dropdown-header small text-uppercase text-secondary" style="font-size: 0.65rem; letter-spacing: 0.05em;"><?= t('lang_select', 'Pilih Bahasa') ?></h6>
                    </li>
                    <li>
                        <a class="dropdown-item py-1.5 small d-flex align-items-center justify-content-between <?= $active_lang === 'id' ? 'active fw-semibold' : '' ?>" href="<?= site_url('system/lang/id') ?>">
                            <span class="d-flex align-items-center gap-2">
                                <svg class="rounded-1 border shadow-xs flex-shrink-0" width="18" height="13" viewBox="0 0 640 480">
                                    <path fill="#e70011" d="M0 0h640v240H0z" />
                                    <path fill="#ffffff" d="M0 240h640v240H0z" />
                                </svg>
                                <span>Bahasa Indonesia</span>
                            </span>
                            <?php if ($active_lang === 'id'): ?>
                                <i class="ti ti-check text-primary"></i>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-1.5 small d-flex align-items-center justify-content-between <?= $active_lang === 'en' ? 'active fw-semibold' : '' ?>" href="<?= site_url('system/lang/en') ?>">
                            <span class="d-flex align-items-center gap-2">
                                <svg class="rounded-1 border shadow-xs flex-shrink-0" width="18" height="13" viewBox="0 0 640 480">
                                    <path fill="#012169" d="M0 0h640v480H0z" />
                                    <path fill="#FFF" d="m75 0 244 181L562 0h78v62L400 241l240 178v61h-80L320 301 81 480H0v-60l239-179L0 64V0h75z" />
                                    <path fill="#C8102E" d="m424 288 216 159v33h-44L378 317l46-29zM640 0v10L443 156l-42-30L598 0h42zM0 480v-11L197 323l42 30L43 480H0zm0-480 219 163-42 31L0 42V0z" />
                                    <path fill="#FFF" d="M240 0v480h160V0H240zM0 160v160h640V160H0z" />
                                    <path fill="#C8102E" d="M0 192v96h640v-96H0zM272 0v480h96V0h-96z" />
                                </svg>
                                <span>English</span>
                            </span>
                            <?php if ($active_lang === 'en'): ?>
                                <i class="ti ti-check text-primary"></i>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
            </li>

            <!-- Dropdown -->
            <li class="ms-3 dropdown">
                <a href="#" role="button" id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false" class="d-inline-flex align-items-center">
                    <div class="avatar avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold overflow-hidden" style="width: 32px; height: 32px; font-size: 0.85rem;">
                        <?php $topAvatar = basename((string) session('avatar')); ?>
                        <?php if ($topAvatar !== '' && is_file(FCPATH . 'uploads/avatars/' . $topAvatar)): ?>
                            <img src="<?= base_url('uploads/avatars/' . rawurlencode($topAvatar)) ?>" alt="" class="avatar avatar-sm rounded-circle" />
                        <?php else: ?>
                            <?= esc(strtoupper(substr((string) (session('full_name') ?? 'U'), 0, 1))) ?>
                        <?php endif; ?>
                    </div>
                </a>
                <div class="dropdown-menu dropdown-menu-end p-0 shadow-sm border" aria-labelledby="dropdownUser" style="min-width: 200px;">
                    <div>
                        <div class="d-flex gap-3 align-items-center border-dashed px-3 py-3">
                            <div class="avatar avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold overflow-hidden" style="width: 32px; height: 32px; font-size: 0.85rem;">
                                <?php if ($topAvatar !== '' && is_file(FCPATH . 'uploads/avatars/' . $topAvatar)): ?>
                                    <img src="<?= base_url('uploads/avatars/' . rawurlencode($topAvatar)) ?>" alt="" class="avatar avatar-sm rounded-circle" />
                                <?php else: ?>
                                    <?= esc(strtoupper(substr((string) (session('full_name') ?? 'U'), 0, 1))) ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h4 class="mb-0 small"><?= esc(session('full_name')) ?></h4>
                                <span class="badge bg-success-subtle text-success border border-success-subtle small d-inline-flex align-items-center gap-1 px-2 py-1" id="liveSyncBadge">
                                    <?= esc(session('email')) ?>
                                </span>
                            </div>
                        </div>
                        <div class="p-2 d-flex flex-column gap-1 small">
                            <a href="<?= base_url('profile') ?>" class="dropdown-item py-1.5 px-3 rounded-2 d-flex align-items-center gap-2">
                                <i class="ti ti-user-circle text-secondary fs-5"></i>
                                <span><?= t('nav_my_profile') ?></span>
                            </a>
                            <a href="<?= site_url('inbox') ?>" class="dropdown-item py-1.5 px-3 rounded-2 d-flex align-items-center justify-content-between">
                                <span class="d-flex align-items-center gap-2">
                                    <i class="ti ti-mail text-secondary fs-5"></i>
                                    <span><?= t('nav_inbox', 'Kotak Masuk') ?></span>
                                </span>
                                <span class="badge bg-danger rounded-pill px-2 d-none" id="profileInboxBadge" style="font-size: 0.7rem;">0</span>
                            </a>
                            <a href="javascript:void(0)" class="dropdown-item py-1.5 px-3 rounded-2 d-flex align-items-center justify-content-between text-muted">
                                <span class="d-flex align-items-center gap-2">
                                    <i class="ti ti-message text-secondary fs-5"></i>
                                    <span><?= t('nav_discuss') ?></span>
                                </span>
                                <span class="badge bg-light text-secondary border" style="font-size: 0.65rem;"><?= t('soon') ?></span>
                            </a>
                            <hr class="dropdown-divider my-1">
                            <a href="<?= site_url('logout') ?>" class="dropdown-item py-1.5 px-3 rounded-2 d-flex align-items-center gap-2 text-danger">
                                <i class="ti ti-logout fs-5"></i>
                                <span><?= t('nav_logout') ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</nav>