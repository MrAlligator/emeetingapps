<aside id="sidebar" class="sidebar">
    <div class="logo-area">
        <a href="<?= base_url('/') ?>" class="d-inline-flex align-items-center">
            <img src="<?= company_asset_url('company_icon', 'assets/images/default-icon.svg') ?>" alt="<?= html_escape(app_setting('company_name', 'E-Meeting')) ?>" width="24" height="24" style="object-fit: contain;">
            <span class="logo-text ms-2">
                <img src="<?= company_asset_url('app_logo', 'assets/images/default-logo.svg') ?>" alt="<?= html_escape(app_setting('company_name', 'E-Meeting')) ?>" style="max-height: 30px; max-width: 150px; object-fit: contain;">
            </span>
        </a>
    </div>

    <?= view_cell('App\Cells\SidebarCell::render') ?>
</aside>