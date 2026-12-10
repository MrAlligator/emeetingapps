<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title><?= t('system_title') ?><?= app_setting('company_name') ? ' - ' . html_escape(app_setting('company_name')) : '' ?></title>
    <link href="<?= company_asset_url('company_icon', 'assets/images/default-icon.svg') ?>" rel="icon">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="manifest" href="<?= base_url('assets/site.webmanifest') ?>">
    <script type="module" crossorigin src="<?= base_url('assets/js/main.js') ?>"></script>
    <link rel="stylesheet" crossorigin href="<?= base_url('assets/css/main.css') ?>">
</head>

<?php
$active_lang = session('lang') ?? 'id';
$isEn = ($active_lang === 'en');
?>

<body>
    <div class="position-absolute top-0 end-0 p-3">
        <div class="dropdown me-1">
            <button class="btn btn-sm btn-light border d-inline-flex align-items-center gap-2 px-2.5 py-1.5 rounded-3" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="<?= t('lang_select', 'Pilih Bahasa') ?>">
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
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2 py-1" style="min-width: 185px;">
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
        </div>
    </div>

    <div class="container d-flex align-items-center justify-content-center min-vh-100">
        <div class="card " style="max-width:420px; width:100%;">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <div class="mb-3">
                        <img src="<?= company_asset_url('company_logo', 'assets/images/default-logo.svg') ?>" alt="<?= html_escape(app_setting('company_name', 'Logo Perusahaan')) ?>" class="img-fluid" style="max-height: 54px; object-fit: contain;">
                    </div>
                    <h1 class="h5 fw-bold text-dark mb-1">E-MEETING PORTAL</h1>
                    <?php if ($companyName = app_setting('company_name')): ?>
                        <div class="small fw-semibold text-primary mb-1"><?= html_escape($companyName) ?></div>
                    <?php endif; ?>
                    <p class="text-secondary small mb-0"><?= t('login_subtitle') ?></p>
                </div>

                <?php if (session()->getFlashdata('error')) : ?>
                    <div class="alert alert-danger alert-dismissible fade show small d-flex align-items-center mb-3" role="alert">
                        <i class="ti ti-shield-lock fs-5 me-2"></i>
                        <div><?= esc(session()->getFlashdata('error')) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="<?= base_url('login/process') ?>" method="POST" class="needs-validation mt-3" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="identity" class="form-label"><?= t('login_identity_label') ?></label>
                        <input id="identity" name="identity" type="text" class="form-control" placeholder="<?= t('login_identity_placeholder') ?>" value="<?= old('identity') ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label d-flex justify-content-between">
                            <span><?= t('login_password_label') ?></span>
                            <!-- <a href="#" class="small link-primary">Forgot Password?</a> -->
                        </label>
                        <input id="password" name="password" type="password" class="form-control" placeholder="<?= t('login_password_placeholder') ?>" required minlength="8">
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check">
                            <input id="remember" name="remember" class="form-check-input" type="checkbox">
                            <label class="form-check-label small" for="remember"><?= t('rememberme') ?></label>
                        </div>
                    </div>
                    <button class="btn btn-primary w-100" type="submit"><?= t('login_btn_submit') ?></button>
                </form>

                <!-- <div class="text-center mt-3 small text-muted">
                    Don't have an account? <a href="signup.html" class="link-primary">Sign up</a>
                </div> -->
            </div>
        </div>
    </div>



    <!-- Bootstrap JS -->


</body>

</html>