<?php
/**
 * Halaman utama autentikasi (Login & Register) Ngapain.
 */

require_once __DIR__ . '/includes/auth.php';

redirect_if_authenticated();

$mode = ($_GET['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$flash = get_flash();
$oldName = get_old_input('name');
$oldEmail = get_old_input('email');
clear_old_input();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $mode === 'register' ? 'Daftar Akun' : 'Login' ?> — Ngapain</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%23164E3B'/%3E%3Cpath d='M9 16.5L13.5 21L23 11.5' stroke='%23DCEFE5' stroke-width='3' stroke-linecap='round' stroke-linejoin='round' fill='none'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-body">
    <div class="ambient-bg" aria-hidden="true">
        <span class="ambient-orb ambient-orb-1"></span>
        <span class="ambient-orb ambient-orb-2"></span>
        <span class="ambient-orb ambient-orb-3"></span>
    </div>

    <main class="auth-page">
        <section class="auth-card glass-card">
            <div class="auth-brand">
                <span class="brand-logo" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                </span>
                <div class="brand-text">
                    <strong>Ngapain</strong>
                    <small>Sistem Informasi Manajemen Tugas</small>
                </div>
            </div>

            <div class="auth-tabs" role="tablist" aria-label="Pilih mode autentikasi">
                <a href="index.php" class="auth-tab <?= $mode === 'login' ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $mode === 'login' ? 'true' : 'false' ?>">
                    Login
                </a>
                <a href="index.php?mode=register" class="auth-tab <?= $mode === 'register' ? 'is-active' : '' ?>" role="tab" aria-selected="<?= $mode === 'register' ? 'true' : 'false' ?>">
                    Daftar Akun
                </a>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert" style="margin-bottom: 16px;">
                    <div class="alert-content">
                        <?= icon($flash['type'] === 'success' ? 'check-circle-2' : ($flash['type'] === 'error' ? 'alert-circle' : 'alert-triangle')) ?>
                        <span><?= e($flash['message']) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($mode === 'register'): ?>
                <h1 class="auth-heading">Buat Akun Baru</h1>
                <p class="auth-subheading">Atur tugas, kategori, dan deadline pribadi Anda secara terstruktur.</p>

                <form method="POST" action="auth/auth.php" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="register">

                    <div class="form-group">
                        <label class="form-label" for="registerName">Nama Lengkap <span class="form-required">*</span></label>
                        <input type="text" id="registerName" name="name" class="form-control" value="<?= e($oldName) ?>" placeholder="Contoh: Budi Santoso" maxlength="100" required autocomplete="name">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="registerEmail">Email <span class="form-required">*</span></label>
                        <input type="email" id="registerEmail" name="email" class="form-control" value="<?= e($oldEmail) ?>" placeholder="nama@email.com" maxlength="150" required autocomplete="email">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="registerPassword">Password <span class="form-required">*</span></label>
                        <input type="password" id="registerPassword" name="password" class="form-control" placeholder="Minimal 6 karakter" minlength="6" required autocomplete="new-password">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="registerConfirmPassword">Konfirmasi Password <span class="form-required">*</span></label>
                        <input type="password" id="registerConfirmPassword" name="confirm_password" class="form-control" placeholder="Ulangi password" minlength="6" required autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
                </form>
            <?php else: ?>
                <h1 class="auth-heading">Masuk ke Ngapain</h1>
                <p class="auth-subheading">Silakan masuk untuk memantau daftar tugas dan deadline Anda.</p>

                <form method="POST" action="auth/auth.php" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="login">

                    <div class="form-group">
                        <label class="form-label" for="loginEmail">Email <span class="form-required">*</span></label>
                        <input type="email" id="loginEmail" name="email" class="form-control" value="<?= e($oldEmail) ?>" placeholder="nama@email.com" maxlength="150" required autocomplete="email">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="loginPassword">Password <span class="form-required">*</span></label>
                        <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Masukkan password" required autocomplete="current-password">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
                </form>
            <?php endif; ?>
        </section>
    </main>

    <script src="assets/js/script.js"></script>
</body>
</html>
