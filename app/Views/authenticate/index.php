<?php
$active_lang    = session('lang') ?? 'id';
$isEn           = ($active_lang === 'en');
$companyName    = app_setting('company_name');
$companyLogo    = company_asset_url('company_logo', 'assets/images/default-logo.svg');
$companyIcon    = company_asset_url('company_icon', 'assets/images/default-icon.svg');
$roomStatuses   = $room_statuses ?? [];
$totalRooms     = (int) ($total_active_rooms ?? count($roomStatuses));
$availableRooms = (int) ($available_room_count ?? 0);
?>
<!DOCTYPE html>
<html lang="<?= $isEn ? 'en' : 'id' ?>">

<head>
    <meta charset="UTF-8" />
    <title><?= t('system_title') ?><?= $companyName ? ' - ' . html_escape($companyName) : '' ?></title>
    <link href="<?= $companyIcon ?>" rel="icon">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="<?= base_url('assets/site.webmanifest') ?>">
    <script type="module" crossorigin src="<?= base_url('assets/js/main.js') ?>"></script>
    <link rel="stylesheet" crossorigin href="<?= base_url('assets/css/main.css') ?>">
    <style>
        :root {
            --auth-brand: #E66239;
            --auth-slate: #0F172A;
            --auth-slate-soft: #1E293B;
            --auth-surface: #F8FAFC;
            --auth-border: #E2E8F0;
        }

        html,
        body {
            min-height: 100%;
            overflow-x: hidden;
        }

        body.auth-page {
            background-color: var(--auth-surface);
            color: var(--auth-slate);
            min-height: 100dvh;
            margin: 0;
        }

        .auth-shell {
            min-height: 100dvh;
        }

        /* Left Brand & Context Panel (Desktop / Windows lg+) */
        .auth-brand-panel {
            background: linear-gradient(160deg, var(--auth-slate) 0%, var(--auth-slate-soft) 100%);
            color: #F8FAFC;
            position: relative;
            padding: 3rem 3.5rem;
        }

        .auth-brand-accent {
            width: 44px;
            height: 4px;
            border-radius: 2px;
            background-color: var(--auth-brand);
        }

        .auth-brand-inner {
            width: 100%;
            max-width: 680px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Right Form Panel (All viewports including Android) */
        .auth-form-panel {
            background-color: var(--auth-surface);
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
        }

        .auth-topbar {
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .auth-card-wrap {
            flex: 1 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1rem 2rem;
            gap: 1rem;
        }

        .auth-room-list {
            max-height: 360px;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
        }

        .auth-room-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 0.75rem;
            padding: 0.75rem 0.9rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            height: 100%;
        }

        .auth-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.725rem;
            font-weight: 600;
            padding: 0.25rem 0.6rem;
            border-radius: 999px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .auth-status-pill.is-free {
            background: rgba(16, 185, 129, 0.16);
            color: #6EE7B7;
            border: 1px solid rgba(16, 185, 129, 0.32);
        }

        .auth-status-pill.is-busy {
            background: rgba(239, 68, 68, 0.16);
            color: #FCA5A5;
            border: 1px solid rgba(239, 68, 68, 0.32);
        }

        .auth-status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }

        .auth-kiosk-btn {
            min-height: 44px;
            border-radius: 0.6rem;
            font-weight: 600;
            font-size: 0.85rem;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .auth-kiosk-btn:hover,
        .auth-kiosk-btn:focus-visible {
            background: rgba(230, 98, 57, 0.22);
            border-color: rgba(230, 98, 57, 0.65);
            color: #FFFFFF;
        }

        .auth-mobile-kiosk-card {
            width: 100%;
            max-width: 420px;
            background: #FFFFFF;
            border: 1px solid var(--auth-border);
            border-radius: 0.9rem;
            padding: 0.9rem 1rem;
        }

        .auth-card {
            width: 100%;
            max-width: 420px;
            background: #FFFFFF;
            border: 1px solid var(--auth-border);
            border-radius: 1rem;
            box-shadow: 0 10px 30px -12px rgba(15, 23, 42, 0.08);
        }

        .auth-card-body {
            padding: 2.25rem 2rem;
        }

        .auth-lang-btn {
            min-height: 40px;
            padding: 0.4rem 0.75rem;
            border-radius: 0.6rem;
            background: #FFFFFF;
            border: 1px solid var(--auth-border);
            color: var(--auth-slate);
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .auth-lang-btn:hover,
        .auth-lang-btn:focus-visible {
            background: #F1F5F9;
            border-color: #CBD5E1;
        }

        /* Touch-friendly & accessible form controls (16px prevents Android/iOS input auto-zoom) */
        .auth-input {
            min-height: 46px;
            font-size: 1rem;
            border-color: #CBD5E1;
            border-radius: 0.6rem;
            color: var(--auth-slate);
        }

        .auth-input:focus {
            border-color: var(--auth-brand);
            box-shadow: 0 0 0 0.2rem rgba(230, 98, 57, 0.16);
        }

        .auth-pwd-group .auth-input {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
            border-right: 0;
        }

        .auth-pwd-toggle {
            min-width: 46px;
            min-height: 46px;
            border: 1px solid #CBD5E1;
            border-left: 0;
            border-top-right-radius: 0.6rem;
            border-bottom-right-radius: 0.6rem;
            background: #FFFFFF;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .auth-pwd-toggle:hover {
            color: var(--auth-slate);
            background: #F8FAFC;
        }

        .auth-pwd-toggle:focus-visible {
            outline: 2px solid var(--auth-brand);
            outline-offset: -2px;
        }

        .auth-submit-btn {
            min-height: 48px;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: 0.6rem;
            background-color: var(--auth-slate);
            border-color: var(--auth-slate);
            color: #FFFFFF;
            transition: background-color 0.15s ease, transform 0.15s ease;
        }

        .auth-submit-btn:hover,
        .auth-submit-btn:focus-visible {
            background-color: var(--auth-slate-soft);
            border-color: var(--auth-slate-soft);
            color: #FFFFFF;
        }

        .auth-submit-btn:focus-visible {
            box-shadow: 0 0 0 0.22rem rgba(230, 98, 57, 0.35);
        }

        .auth-submit-btn:disabled {
            background-color: #475569;
            border-color: #475569;
            opacity: 0.85;
        }

        .form-check-input:checked {
            background-color: var(--auth-brand);
            border-color: var(--auth-brand);
        }

        .form-check-input:focus {
            border-color: var(--auth-brand);
            box-shadow: 0 0 0 0.2rem rgba(230, 98, 57, 0.2);
        }

        @media (max-width: 575.98px) {
            .auth-topbar {
                padding: 0.85rem 1rem 0.25rem;
            }

            .auth-card-wrap {
                align-items: flex-start;
                padding: 0.75rem 1rem 1.5rem;
            }

            .auth-card-body {
                padding: 1.75rem 1.35rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                transition: none !important;
                animation: none !important;
            }
        }
    </style>
</head>

<body class="auth-page">
    <div class="container-fluid p-0 auth-shell">
        <div class="row g-0 min-vh-100">
            <!-- Left Panel: Enterprise Brand & Portal Context (Desktop only) -->
            <div class="col-lg-6 col-xl-7 d-none d-lg-flex flex-column justify-content-between auth-brand-panel">
                <div class="auth-brand-inner d-flex align-items-center gap-3">
                    <div class="bg-white rounded-3 p-2 d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px;">
                        <img src="<?= $companyIcon ?>" alt="<?= html_escape($companyName ?: 'E-Meeting') ?>" style="max-width: 28px; max-height: 28px; object-fit: contain;">
                    </div>
                    <div>
                        <div class="fw-bold text-white tracking-tight" style="font-size: 1rem;">E-MEETING PORTAL</div>
                        <?php if ($companyName): ?>
                            <div class="text-white-50 small"><?= html_escape($companyName) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="auth-brand-inner my-auto py-3">
                    <div class="auth-brand-accent mb-3"></div>
                    <h2 class="fw-bold text-white mb-2" style="font-size: 1.85rem; line-height: 1.25; letter-spacing: -0.02em;">
                        <?= t('login_hero_title', 'Satu Portal untuk Seluruh Ruang Rapat') ?>
                    </h2>
                    <p class="mb-4" style="color: #CBD5E1; font-size: 0.95rem; line-height: 1.6; max-width: 580px;">
                        <?= t('login_hero_desc', 'Atur reservasi ruang rapat lintas cabang, catat notulensi, dan pantau tindak lanjut tim dalam satu tempat.') ?>
                    </p>

                    <!-- Live Room Status Panel -->
                    <div class="p-3 p-xl-4 rounded-4 border" style="background: rgba(15, 23, 42, 0.55); border-color: rgba(255, 255, 255, 0.1) !important;">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <div class="fw-semibold text-white small d-flex align-items-center gap-2">
                                    <i class="ti ti-door text-warning" aria-hidden="true"></i>
                                    <span><?= t('login_room_status_title', 'Status Ruang Rapat Saat Ini') ?></span>
                                </div>
                                <div class="small mt-0.5" style="color: #94A3B8; font-size: 0.75rem;">
                                    <?= str_replace(['__AVAIL__', '__TOTAL__'], [(string) $availableRooms, (string) $totalRooms], t('login_room_status_summary', '__AVAIL__ dari __TOTAL__ ruangan tersedia')) ?>
                                </div>
                            </div>
                            <a href="<?= site_url('display') ?>" target="_blank" class="btn btn-sm auth-kiosk-btn d-inline-flex align-items-center gap-2 px-3">
                                <i class="ti ti-device-tv fs-5" aria-hidden="true"></i>
                                <span><?= t('login_btn_kiosk', 'Menu Kiosk') ?></span>
                            </a>
                        </div>

                        <?php if (!empty($roomStatuses)): ?>
                            <div class="auth-room-list pe-1">
                                <div class="row g-2">
                                    <?php foreach ($roomStatuses as $rm): ?>
                                        <div class="col-12 col-xl-6">
                                            <div class="auth-room-item">
                                                <div style="min-width: 0;">
                                                    <div class="fw-semibold text-white small text-truncate" title="<?= html_escape($rm['name']) ?>">
                                                        <?= html_escape($rm['name']) ?>
                                                    </div>
                                                    <div class="text-truncate" style="color: #94A3B8; font-size: 0.725rem;">
                                                        <?= html_escape($rm['branch_name'] ? ($rm['branch_name'] . ' • ') : '') ?><?= html_escape($rm['floor']) ?> &bull; <?= (int) $rm['capacity'] ?> <?= t('dash_people_unit', 'org') ?>
                                                    </div>
                                                </div>
                                                <?php if ($rm['is_occupied']): ?>
                                                    <span class="auth-status-pill is-busy">
                                                        <span class="auth-status-dot" aria-hidden="true"></span>
                                                        <span><?= t('login_room_in_use', 'Terpakai') ?> <?= t('login_room_until', 's/d') ?> <?= html_escape($rm['occupied_until']) ?></span>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="auth-status-pill is-free">
                                                        <span class="auth-status-dot" aria-hidden="true"></span>
                                                        <span><?= t('status_available', 'Tersedia') ?><?= !empty($rm['next_start']) ? ' (' . t('login_room_until', 's/d') . ' ' . html_escape($rm['next_start']) . ')' : '' ?></span>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="small py-2 text-center" style="color: #94A3B8;">
                                <?= t('no_room_data', 'Belum ada data ruang rapat aktif.') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="auth-brand-inner d-flex align-items-center justify-content-between small pt-3 border-top" style="border-color: rgba(255, 255, 255, 0.1) !important; color: #94A3B8;">
                    <span><?= t('footer_tagline', 'Sistem Penjadwalan Ruang Rapat') ?></span>
                    <span><?= t('login_internal_only', 'Khusus Penggunaan Internal.') ?></span>
                </div>
            </div>

            <!-- Right Panel: Language Bar + Login Card -->
            <div class="col-12 col-lg-6 col-xl-5 auth-form-panel">
                <header class="auth-topbar">
                    <div class="d-flex align-items-center gap-2 d-lg-none">
                        <img src="<?= $companyIcon ?>" alt="<?= html_escape($companyName ?: 'E-Meeting') ?>" width="28" height="28" class="rounded-2" style="object-fit: contain;">
                        <span class="fw-bold small text-dark">E-MEETING</span>
                    </div>
                    <div class="ms-auto dropdown">
                        <button class="btn btn-sm auth-lang-btn d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= t('lang_select', 'Pilih Bahasa') ?>" title="<?= t('lang_select', 'Pilih Bahasa') ?>">
                            <?php if ($isEn): ?>
                                <svg class="rounded-1 border flex-shrink-0" width="18" height="13" viewBox="0 0 640 480" aria-hidden="true">
                                    <path fill="#012169" d="M0 0h640v480H0z" />
                                    <path fill="#FFF" d="m75 0 244 181L562 0h78v62L400 241l240 178v61h-80L320 301 81 480H0v-60l239-179L0 64V0h75z" />
                                    <path fill="#C8102E" d="m424 288 216 159v33h-44L378 317l46-29zM640 0v10L443 156l-42-30L598 0h42zM0 480v-11L197 323l42 30L43 480H0zm0-480 219 163-42 31L0 42V0z" />
                                    <path fill="#FFF" d="M240 0v480h160V0H240zM0 160v160h640V160H0z" />
                                    <path fill="#C8102E" d="M0 192v96h640v-96H0zM272 0v480h96V0h-96z" />
                                </svg>
                                <span class="small fw-semibold">EN</span>
                            <?php else: ?>
                                <svg class="rounded-1 border flex-shrink-0" width="18" height="13" viewBox="0 0 640 480" aria-hidden="true">
                                    <path fill="#e70011" d="M0 0h640v240H0z" />
                                    <path fill="#ffffff" d="M0 240h640v240H0z" />
                                </svg>
                                <span class="small fw-semibold">ID</span>
                            <?php endif; ?>
                            <i class="ti ti-chevron-down text-muted" style="font-size: 0.75rem;" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2 py-1" style="min-width: 190px;">
                            <li>
                                <h6 class="dropdown-header small text-uppercase text-secondary" style="font-size: 0.65rem; letter-spacing: 0.05em;"><?= t('lang_select', 'Pilih Bahasa') ?></h6>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 small d-flex align-items-center justify-content-between <?= !$isEn ? 'active fw-semibold' : '' ?>" href="<?= site_url('system/lang/id') ?>">
                                    <span class="d-flex align-items-center gap-2">
                                        <svg class="rounded-1 border flex-shrink-0" width="18" height="13" viewBox="0 0 640 480" aria-hidden="true">
                                            <path fill="#e70011" d="M0 0h640v240H0z" />
                                            <path fill="#ffffff" d="M0 240h640v240H0z" />
                                        </svg>
                                        <span>Bahasa Indonesia</span>
                                    </span>
                                    <?php if (!$isEn): ?>
                                        <i class="ti ti-check text-primary" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 small d-flex align-items-center justify-content-between <?= $isEn ? 'active fw-semibold' : '' ?>" href="<?= site_url('system/lang/en') ?>">
                                    <span class="d-flex align-items-center gap-2">
                                        <svg class="rounded-1 border flex-shrink-0" width="18" height="13" viewBox="0 0 640 480" aria-hidden="true">
                                            <path fill="#012169" d="M0 0h640v480H0z" />
                                            <path fill="#FFF" d="m75 0 244 181L562 0h78v62L400 241l240 178v61h-80L320 301 81 480H0v-60l239-179L0 64V0h75z" />
                                            <path fill="#C8102E" d="m424 288 216 159v33h-44L378 317l46-29zM640 0v10L443 156l-42-30L598 0h42zM0 480v-11L197 323l42 30L43 480H0zm0-480 219 163-42 31L0 42V0z" />
                                            <path fill="#FFF" d="M240 0v480h160V0H240zM0 160v160h640V160H0z" />
                                            <path fill="#C8102E" d="M0 192v96h640v-96H0zM272 0v480h96V0h-96z" />
                                        </svg>
                                        <span>English</span>
                                    </span>
                                    <?php if ($isEn): ?>
                                        <i class="ti ti-check text-primary" aria-hidden="true"></i>
                                    <?php endif; ?>
                                </a>
                            </li>
                        </ul>
                    </div>
                </header>

                <main class="auth-card-wrap">
                    <div class="auth-card">
                        <div class="auth-card-body">
                            <div class="text-center mb-4">
                                <div class="mb-3">
                                    <img src="<?= $companyLogo ?>" alt="<?= html_escape($companyName ?: 'Logo Perusahaan') ?>" class="img-fluid" style="max-height: 48px; object-fit: contain;">
                                </div>
                                <h1 class="h5 fw-bold text-dark mb-1">E-MEETING PORTAL</h1>
                                <?php if ($companyName): ?>
                                    <div class="small fw-semibold mb-1" style="color: #C2410C;"><?= html_escape($companyName) ?></div>
                                <?php endif; ?>
                                <p class="text-secondary small mb-0"><?= t('login_subtitle') ?></p>
                            </div>

                            <?php if (session()->getFlashdata('error')) : ?>
                                <div class="alert alert-danger alert-dismissible fade show small d-flex align-items-start gap-2 mb-3" role="alert">
                                    <i class="ti ti-shield-lock fs-5 flex-shrink-0 mt-0.5" aria-hidden="true"></i>
                                    <div class="flex-grow-1"><?= esc(session()->getFlashdata('error')) ?></div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= t('btn_close', 'Tutup') ?>"></button>
                                </div>
                            <?php endif; ?>

                            <form id="loginForm" action="<?= base_url('login/process') ?>" method="POST" class="needs-validation mt-3" novalidate>
                                <?= csrf_field() ?>

                                <div class="mb-3">
                                    <label for="identity" class="form-label small fw-semibold text-dark"><?= t('login_identity_label') ?></label>
                                    <input id="identity"
                                        name="identity"
                                        type="text"
                                        class="form-control auth-input"
                                        placeholder="<?= t('login_identity_placeholder') ?>"
                                        value="<?= esc((string) old('identity'), 'attr') ?>"
                                        autocomplete="username"
                                        autocapitalize="none"
                                        spellcheck="false"
                                        required
                                        autofocus>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label small fw-semibold text-dark"><?= t('login_password_label') ?></label>
                                    <div class="input-group auth-pwd-group">
                                        <input id="password"
                                            name="password"
                                            type="password"
                                            class="form-control auth-input"
                                            placeholder="<?= t('login_password_placeholder') ?>"
                                            autocomplete="current-password"
                                            required
                                            minlength="8">
                                        <button type="button"
                                            id="btnTogglePassword"
                                            class="auth-pwd-toggle"
                                            aria-label="<?= t('login_show_pwd', 'Lihat') ?>"
                                            aria-pressed="false"
                                            title="<?= t('login_show_pwd', 'Lihat') ?>">
                                            <i id="iconTogglePassword" class="ti ti-eye fs-5" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <div class="form-check">
                                        <input id="remember" name="remember" class="form-check-input" type="checkbox" style="width: 1.1rem; height: 1.1rem;">
                                        <label class="form-check-label small text-secondary ms-1" for="remember" style="padding-top: 1px;"><?= t('rememberme') ?></label>
                                    </div>
                                </div>

                                <button id="btnLoginSubmit" class="btn auth-submit-btn w-100 d-inline-flex align-items-center justify-content-center gap-2" type="submit">
                                    <span id="loginBtnSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                    <span id="loginBtnLabel"><?= t('login_btn_submit') ?></span>
                                </button>
                            </form>

                            <div class="text-center mt-4 pt-3 border-top border-light-subtle d-lg-none">
                                <span class="text-muted" style="font-size: 0.75rem;"><?= t('login_internal_only', 'Khusus Penggunaan Internal.') ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Mobile / Android: Room Status Toggle & Kiosk Menu Button -->
                    <section class="auth-mobile-kiosk-card d-lg-none" aria-label="<?= t('login_room_status_title', 'Status Ruang Rapat Saat Ini') ?>">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <button type="button"
                                class="btn btn-sm btn-light border d-inline-flex align-items-center gap-2 flex-grow-1 justify-content-between px-3"
                                style="min-height: 44px; border-radius: 0.6rem;"
                                data-bs-toggle="collapse"
                                data-bs-target="#mobileRoomStatusList"
                                aria-expanded="false"
                                aria-controls="mobileRoomStatusList">
                                <span class="d-inline-flex align-items-center gap-2 small fw-semibold text-dark text-truncate">
                                    <i class="ti ti-door text-primary" aria-hidden="true"></i>
                                    <span><?= $availableRooms ?>/<?= $totalRooms ?> <?= t('status_available', 'Tersedia') ?></span>
                                </span>
                                <i class="ti ti-chevron-down text-muted" aria-hidden="true"></i>
                            </button>
                            <a href="<?= site_url('display') ?>"
                                class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1.5 px-3 flex-shrink-0"
                                style="min-height: 44px; border-radius: 0.6rem; font-weight: 600;">
                                <i class="ti ti-device-tv fs-5" aria-hidden="true"></i>
                                <span><?= t('login_btn_kiosk', 'Kiosk') ?></span>
                            </a>
                        </div>

                        <div class="collapse mt-2 pt-2 border-top" id="mobileRoomStatusList">
                            <?php if (!empty($roomStatuses)): ?>
                                <div class="d-flex flex-column gap-2" style="max-height: 220px; overflow-y: auto;">
                                    <?php foreach ($roomStatuses as $rm): ?>
                                        <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 bg-light border">
                                            <div style="min-width: 0;">
                                                <div class="fw-semibold text-dark small text-truncate"><?= html_escape($rm['name']) ?></div>
                                                <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                                                    <?= html_escape($rm['branch_name'] ? ($rm['branch_name'] . ' • ') : '') ?><?= html_escape($rm['floor']) ?> &bull; <?= (int) $rm['capacity'] ?> <?= t('dash_people_unit', 'org') ?>
                                                </div>
                                            </div>
                                            <?php if ($rm['is_occupied']): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle flex-shrink-0" style="font-size: 0.7rem;">
                                                    <?= t('login_room_in_use', 'Terpakai') ?> <?= t('login_room_until', 's/d') ?> <?= html_escape($rm['occupied_until']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0" style="font-size: 0.7rem;">
                                                    <?= t('status_available', 'Tersedia') ?><?= !empty($rm['next_start']) ? ' (' . t('login_room_until', 's/d') . ' ' . html_escape($rm['next_start']) . ')' : '' ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-muted small text-center py-2"><?= t('no_room_data', 'Belum ada data ruang rapat aktif.') ?></div>
                            <?php endif; ?>
                        </div>
                    </section>
                </main>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const pwdInput = document.getElementById('password');
            const toggleBtn = document.getElementById('btnTogglePassword');
            const toggleIcon = document.getElementById('iconTogglePassword');
            const showLabel = <?= jt('login_show_pwd', 'Lihat') ?>;
            const hideLabel = <?= jt('login_hide_pwd', 'Sembunyikan') ?>;

            if (pwdInput && toggleBtn && toggleIcon) {
                toggleBtn.addEventListener('click', function() {
                    const isHidden = (pwdInput.type === 'password');
                    pwdInput.type = isHidden ? 'text' : 'password';
                    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    toggleBtn.setAttribute('aria-label', isHidden ? hideLabel : showLabel);
                    toggleBtn.setAttribute('title', isHidden ? hideLabel : showLabel);
                    toggleIcon.className = isHidden ? 'ti ti-eye-off fs-5' : 'ti ti-eye fs-5';
                });
            }

            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('btnLoginSubmit');
            const btnSpinner = document.getElementById('loginBtnSpinner');
            const btnLabel = document.getElementById('loginBtnLabel');
            const defaultSubmitText = <?= jt('login_btn_submit') ?>;
            const signingInText = <?= jt('login_signing_in', 'Memproses masuk...') ?>;

            if (loginForm && submitBtn) {
                loginForm.addEventListener('submit', function(e) {
                    if (!loginForm.checkValidity()) {
                        e.preventDefault();
                        e.stopPropagation();
                        loginForm.classList.add('was-validated');
                        return;
                    }
                    submitBtn.disabled = true;
                    if (btnSpinner) btnSpinner.classList.remove('d-none');
                    if (btnLabel) btnLabel.textContent = signingInText;
                });

                window.addEventListener('pageshow', function(e) {
                    if (e.persisted) {
                        submitBtn.disabled = false;
                        if (btnSpinner) btnSpinner.classList.add('d-none');
                        if (btnLabel) btnLabel.textContent = defaultSubmitText;
                    }
                });
            }
        })();
    </script>
</body>

</html>