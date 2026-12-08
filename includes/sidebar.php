<?php
/**
 * Navigasi sidebar aplikasi Ngapain.
 */
$navItems = [
    [
        'key'   => 'dashboard',
        'label' => 'Dashboard',
        'href'  => app_path('dashboard.php'),
        'icon'  => 'layout-dashboard',
    ],
    [
        'key'   => 'tasks',
        'label' => 'My Tasks',
        'href'  => app_path('tasks.php'),
        'icon'  => 'check-square',
    ],
    [
        'key'   => 'categories',
        'label' => 'Categories',
        'href'  => app_path('categories.php'),
        'icon'  => 'folder',
    ],
    [
        'key'   => 'profile',
        'label' => 'Profile',
        'href'  => app_path('profile.php'),
        'icon'  => 'user',
    ],
];
?>
<aside class="app-sidebar glass-panel" id="appSidebar" aria-label="Navigasi utama">
    <div class="sidebar-header">
        <a href="<?= e(app_path('dashboard.php')) ?>" class="brand-link">
            <span class="brand-logo" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 11l3 3L22 4"/>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>Ngapain</strong>
                <small>Task Workspace</small>
            </span>
        </a>
        <button type="button" class="icon-btn sidebar-close-btn" id="sidebarCloseBtn" aria-label="Tutup menu navigasi">
            <?= icon('x') ?>
        </button>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <?php $isActive = ($activeNav === $item['key']); ?>
            <a href="<?= e($item['href']) ?>" class="nav-link <?= $isActive ? 'is-active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                <?= icon($item['icon']) ?>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <form method="POST" action="<?= e(app_path('auth/auth.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="nav-link nav-logout">
                <?= icon('log-out') ?>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
