<ul class="nav flex-column">
    <?php if (!empty($pmenus)): ?>
        <?php foreach ($pmenus as $m): ?>
            <?php $chMenus = $cmenus[$m['id']] ?? []; ?>
            <?php if (empty($chMenus)) continue; ?>
            <li class="px-4 py-2">
                <small class="nav-text"><?= t($m['text_key']) ?></small>
            </li>
            <?php foreach ($chMenus as $cm) : ?>
                <?php
                $route    = trim($cm['routes'] ?? '', '/');
                $isActive = (!empty($route) && (url_is($route) || url_is($route . '/*')));
                $linkUrl  = (!empty($route) && $route !== '#') ? site_url($route) : 'javascript:void(0)';
                ?>
                <li>
                    <a class="nav-link <?= $isActive ? 'active' : '' ?>" href="<?= esc($linkUrl) ?>">
                        <i class="<?= esc($cm['icon']) ?>"></i>
                        <span class="nav-text"><?= t($cm['text_key']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endif; ?>
    <li>
        <a class="nav-link" href="javascript:void(0)">
            <i class="ti ti-logout"></i>
            <span class="nav-text"><?= t('nav_logout') ?></span>
        </a>
    </li>
</ul>