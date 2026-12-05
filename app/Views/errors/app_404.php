<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<style>
    .error-404-wrapper {
        min-height: calc(100vh - 180px);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .error-illustration {
        width: 110px;
        height: 110px;
        background: linear-gradient(135deg, rgba(230, 98, 57, 0.12) 0%, rgba(230, 98, 57, 0.04) 100%);
        border: 1.5px solid rgba(230, 98, 57, 0.25);
    }

    .error-code-badge {
        font-size: 0.85rem;
        letter-spacing: 0.12em;
        font-weight: 700;
    }

    .url-chip {
        max-width: 100%;
        display: inline-block;
        word-break: break-all;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 0.775rem;
    }

    /* Penyesuaian khusus tampilan mobile */
    @media (max-width: 575.98px) {
        .error-404-wrapper {
            min-height: calc(100vh - 200px);
            padding-top: 1rem;
            padding-bottom: 2rem;
        }

        .error-card {
            border-radius: 1.25rem !important;
            padding: 1.75rem 1.25rem !important;
        }

        .error-illustration {
            width: 86px;
            height: 86px;
        }

        .error-illustration i {
            font-size: 2.5rem !important;
        }

        .error-actions {
            flex-direction: column-reverse !important;
            width: 100%;
        }

        .error-actions .btn {
            width: 100% !important;
            padding-top: 0.7rem !important;
            padding-bottom: 0.7rem !important;
        }
    }
</style>

<div class="error-404-wrapper">
    <div class="container-fluid px-3">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-5">
                <div class="card error-card border-0 shadow-sm rounded-4 text-center p-4 p-md-5 bg-white">
                    <!-- Icon / Ilustrasi 404 -->
                    <div class="mb-3 d-flex justify-content-center">
                        <div class="error-illustration rounded-circle d-flex align-items-center justify-content-center shadow-2xs">
                            <i class="ti ti-compass-off text-primary" style="font-size: 3.25rem; color: #E66239 !important;"></i>
                        </div>
                    </div>

                    <div class="mb-2">
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill error-code-badge text-uppercase">
                            <i class="ti ti-alert-triangle me-1"></i>Error 404
                        </span>
                    </div>

                    <h1 class="h3 fw-bold text-dark mb-2 mt-1">
                        <?= t('page_not_found') ?>
                    </h1>
                    <p class="text-secondary small mb-3 px-md-3" style="line-height: 1.6;">
                        <?= t('error_404_note') ?>
                    </p>

                    <div class="mb-4">
                        <div class="url-chip rounded-pill px-3 py-1.5 text-muted shadow-2xs">
                            <i class="ti ti-link text-secondary me-1"></i><?= esc(current_url()) ?>
                        </div>
                    </div>

                    <div class="d-flex error-actions justify-content-center gap-2">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4 py-2.5 d-inline-flex align-items-center justify-content-center gap-1.5" onclick="window.history.length > 1 ? window.history.back() : window.location.href='<?= base_url('dashboard') ?>'">
                            <i class="ti ti-arrow-left"></i>
                            <span><?= t('btn_back') ?></span>
                        </button>
                        <a href="<?= base_url('dashboard') ?>" class="btn btn-primary rounded-pill px-4 py-2.5 d-inline-flex align-items-center justify-content-center gap-1.5 shadow-2xs">
                            <i class="ti ti-smart-home"></i>
                            <span><?= t('menu_dash') ?></span>
                        </a>
                    </div>

                    <div class="mt-4 pt-3 border-top border-light-subtle">
                        <small class="text-muted d-block mb-2" style="font-size: 0.75rem;"><?= t('shortcut_menu') ?>:</small>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a href="<?= base_url('dashboard') ?>" class="badge bg-light text-secondary border text-decoration-none px-2.5 py-1 rounded-pill">
                                <i class="ti ti-calendar-event me-1"></i><?= t('menu_dash') ?>
                            </a>
                            <a href="<?= base_url('my-bookings') ?>" class="badge bg-light text-secondary border text-decoration-none px-2.5 py-1 rounded-pill">
                                <i class="ti ti-bookmark me-1"></i><?= t('nav_my_bookings') ?>
                            </a>
                            <a href="<?= base_url('tasks') ?>" class="badge bg-light text-secondary border text-decoration-none px-2.5 py-1 rounded-pill">
                                <i class="ti ti-list-check me-1"></i><?= t('nav_my_tasks') ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>