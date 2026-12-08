<?php
/**
 * Template header dan topbar aplikasi Ngapain.
 */

if (!isset($pageTitle)) {
    $pageTitle = 'Ngapain';
}
if (!isset($activeNav)) {
    $activeNav = '';
}
$flash = get_flash();
$userName = $currentUser['name'] ?? 'Pengguna';
$userEmail = $currentUser['email'] ?? '';
$initials = user_initials($userName);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Ngapain</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%23164E3B'/%3E%3Cpath d='M9 16.5L13.5 21L23 11.5' stroke='%23DCEFE5' stroke-width='3' stroke-linecap='round' stroke-linejoin='round' fill='none'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= e(app_path('assets/css/style.css')) ?>">
</head>
<body class="app-body">
    <div class="ambient-bg" aria-hidden="true">
        <span class="ambient-orb ambient-orb-1"></span>
        <span class="ambient-orb ambient-orb-2"></span>
        <span class="ambient-orb ambient-orb-3"></span>
    </div>

    <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div class="app-main">
            <header class="topbar glass-panel">
                <div class="topbar-left">
                    <button type="button" class="icon-btn mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="appSidebar">
                        <?= icon('menu') ?>
                    </button>
                    <div>
                        <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="account-menu" id="accountMenu">
                        <button type="button" class="account-trigger" id="accountMenuBtn" aria-expanded="false" aria-haspopup="true">
                            <span class="avatar-circle"><?= e($initials) ?></span>
                            <span class="account-meta">
                                <span class="account-name"><?= e($userName) ?></span>
                                <span class="account-email"><?= e($userEmail) ?></span>
                            </span>
                        </button>
                        <div class="account-dropdown glass-card" id="accountDropdown" role="menu">
                            <div class="dropdown-header">
                                <strong><?= e($userName) ?></strong>
                                <span><?= e($userEmail) ?></span>
                            </div>
                            <a href="<?= e(app_path('profile.php')) ?>" class="dropdown-item" role="menuitem">
                                <?= icon('user') ?>
                                <span>Profil Saya</span>
                            </a>
                            <form method="POST" action="<?= e(app_path('auth/auth.php')) ?>" class="dropdown-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="logout">
                                <button type="submit" class="dropdown-item dropdown-danger" role="menuitem">
                                    <?= icon('log-out') ?>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="page-content">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="alert" data-auto-dismiss="true">
                        <div class="alert-content">
                            <?= icon($flash['type'] === 'success' ? 'check-circle-2' : ($flash['type'] === 'error' ? 'alert-circle' : 'alert-triangle')) ?>
                            <span><?= e($flash['message']) ?></span>
                        </div>
                        <button type="button" class="alert-close" aria-label="Tutup notifikasi" data-dismiss-alert>
                            <?= icon('x') ?>
                        </button>
                    </div>
                <?php endif; ?>
