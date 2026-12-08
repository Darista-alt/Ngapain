<?php
/**
 * Halaman Profile: menampilkan dan memperbarui profil serta password pengguna aktif.
 */

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_auth();
$userId = (int) $currentUser['id'];
$pdo = get_db();

/**
 * Memperbarui nama dan email profil pengguna aktif.
 */
function handle_update_profile(PDO $pdo, int $userId): void
{
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if ($name === '' || $email === '') {
        set_flash('error', 'Nama dan email wajib diisi.');
        redirect('profile.php');
    }

    if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100) {
        set_flash('error', 'Nama harus terdiri dari 2 hingga 100 karakter.');
        redirect('profile.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 150) {
        set_flash('error', 'Format email tidak valid.');
        redirect('profile.php');
    }

    $dupStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1');
    $dupStmt->execute([':email' => $email, ':id' => $userId]);
    if ($dupStmt->fetchColumn()) {
        set_flash('error', 'Email tersebut sudah digunakan oleh akun lain.');
        redirect('profile.php');
    }

    $stmt = $pdo->prepare('UPDATE users SET name = :name, email = :email WHERE id = :id');
    $stmt->execute([
        ':name'  => $name,
        ':email' => $email,
        ':id'    => $userId,
    ]);

    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;

    set_flash('success', 'Profil berhasil diperbarui.');
    redirect('profile.php');
}

/**
 * Mengubah password pengguna aktif setelah verifikasi password lama.
 */
function handle_change_password(PDO $pdo, int $userId): void
{
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        set_flash('error', 'Semua kolom ubah password wajib diisi.');
        redirect('profile.php');
    }

    if (strlen($newPassword) < 6) {
        set_flash('error', 'Password baru minimal terdiri dari 6 karakter.');
        redirect('profile.php');
    }

    if ($newPassword !== $confirmPassword) {
        set_flash('error', 'Password baru dan konfirmasi password tidak cocok.');
        redirect('profile.php');
    }

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    $hash = (string) $stmt->fetchColumn();

    if ($hash === '' || !password_verify($currentPassword, $hash)) {
        set_flash('error', 'Password saat ini tidak sesuai.');
        redirect('profile.php');
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $updateStmt = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
    $updateStmt->execute([
        ':password' => $newHash,
        ':id'       => $userId,
    ]);

    set_flash('success', 'Password akun berhasil diperbarui.');
    redirect('profile.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect('profile.php');
    }

    $action = trim((string) ($_POST['action'] ?? ''));
    match ($action) {
        'update_profile'  => handle_update_profile($pdo, $userId),
        'change_password' => handle_change_password($pdo, $userId),
        default           => (function (): void {
            set_flash('error', 'Aksi profil tidak valid.');
            redirect('profile.php');
        })(),
    };
}

$stats = get_task_statistics($pdo, $userId);
$categoriesCount = count(get_user_categories($pdo, $userId));
$totalTasks = $stats['total_active'] + $stats['completed'];

$pageTitle = 'Profile';
$activeNav = 'profile';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div>
        <h2 class="page-hero-title">Profil Pengguna</h2>
        <p class="page-hero-subtitle">Kelola informasi akun dan keamanan password Anda.</p>
    </div>
</section>

<section class="glass-card card-pad" style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
    <div style="display: flex; align-items: center; gap: 16px;">
        <span class="avatar-circle" style="width: 56px; height: 56px; font-size: 1.2rem;">
            <?= e(user_initials($currentUser['name'])) ?>
        </span>
        <div>
            <h3 style="margin: 0; font-size: 1.15rem;"><?= e($currentUser['name']) ?></h3>
            <p style="margin: 2px 0 0; color: var(--text-secondary); font-size: 0.9rem;"><?= e($currentUser['email']) ?></p>
            <small style="color: var(--text-secondary);">Bergabung sejak <?= e(format_datetime_id($currentUser['created_at'])) ?></small>
        </div>
    </div>

    <div class="task-meta">
        <span class="badge badge-secondary"><?= $totalTasks ?> Total Tugas</span>
        <span class="badge badge-success"><?= $stats['completed'] ?> Selesai</span>
        <span class="badge badge-neutral"><?= $categoriesCount ?> Kategori</span>
    </div>
</section>

<section class="profile-grid">
    <article class="glass-card card-pad">
        <div class="section-header">
            <h3 class="section-title">
                <?= icon('user') ?>
                <span>Informasi Akun</span>
            </h3>
        </div>

        <form method="POST" action="profile.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label class="form-label" for="profileName">Nama Lengkap <span class="form-required">*</span></label>
                <input type="text" id="profileName" name="name" class="form-control" value="<?= e($currentUser['name']) ?>" maxlength="100" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="profileEmail">Email <span class="form-required">*</span></label>
                <input type="email" id="profileEmail" name="email" class="form-control" value="<?= e($currentUser['email']) ?>" maxlength="150" required>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Profil</button>
        </form>
    </article>

    <article class="glass-card card-pad">
        <div class="section-header">
            <h3 class="section-title">
                <?= icon('lock') ?>
                <span>Ubah Password</span>
            </h3>
        </div>

        <form method="POST" action="profile.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
                <label class="form-label" for="currentPassword">Password Saat Ini <span class="form-required">*</span></label>
                <input type="password" id="currentPassword" name="current_password" class="form-control" required autocomplete="current-password">
            </div>

            <div class="form-group">
                <label class="form-label" for="newPassword">Password Baru <span class="form-required">*</span></label>
                <input type="password" id="newPassword" name="new_password" class="form-control" minlength="6" placeholder="Minimal 6 karakter" required autocomplete="new-password">
            </div>

            <div class="form-group">
                <label class="form-label" for="confirmNewPassword">Konfirmasi Password Baru <span class="form-required">*</span></label>
                <input type="password" id="confirmNewPassword" name="confirm_password" class="form-control" minlength="6" required autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary">Perbarui Password</button>
        </form>
    </article>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
