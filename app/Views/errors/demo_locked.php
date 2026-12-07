<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($feature_title ?? 'Enterprise Feature') ?> - Portfolio Demo Edition</title>
    <link rel="stylesheet" crossorigin href="<?= base_url('assets/css/main.css') ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <style>
        body {
            min-height: 100vh;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .lock-icon-wrap {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: rgba(230, 98, 57, 0.1);
            border: 1.5px solid rgba(230, 98, 57, 0.25);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #E66239;
            font-size: 2.5rem;
        }
    </style>
</head>
<body>
    <div class="card border-0 shadow-sm rounded-4 text-center p-4 p-md-5 bg-white" style="max-width: 500px; width: 100%;">
        <div class="mb-3">
            <div class="lock-icon-wrap">
                <i class="ti ti-lock-star"></i>
            </div>
        </div>
        <div class="mb-2">
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1 text-uppercase fw-bold" style="font-size: 0.75rem; letter-spacing: 0.08em;">
                Portfolio Demo Edition
            </span>
        </div>
        <h1 class="h4 fw-bold text-dark mb-2 mt-1">
            <?= esc($feature_title ?? t('demo_lock_default_title', 'Fitur Enterprise Terkunci')) ?>
        </h1>
        <p class="text-secondary small mb-4" style="line-height: 1.65;">
            <?= esc($feature_desc ?? t('demo_lock_default_desc', 'Modul ini merupakan fitur tambahan (Full / Enterprise Edition) yang tidak disertakan pada repositori portofolio publik.')) ?>
        </p>
        <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
            <a href="<?= site_url('dashboard') ?>" class="btn btn-primary px-4">
                <i class="ti ti-layout-dashboard me-1"></i> <?= t('btn_to_dashboard', 'Ke Dashboard') ?>
            </a>
            <button type="button" class="btn btn-outline-secondary px-4" onclick="window.history.length > 1 ? window.history.back() : window.close()">
                <?= t('btn_back', 'Kembali') ?>
            </button>
        </div>
    </div>
</body>
</html>
