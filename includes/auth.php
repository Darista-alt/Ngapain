<?php
/**
 * Middleware autentikasi dan pembatasan akses halaman internal.
 */

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'auth.php' && basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'includes') {
    http_response_code(403);
    exit('Akses langsung tidak diizinkan.');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

start_secure_session();

/**
 * Mengecek apakah pengguna saat ini sudah login.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && is_numeric($_SESSION['user_id']);
}

/**
 * Mengembalikan ID pengguna aktif dari session.
 */
function current_user_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['user_id'] : null;
}

/**
 * Mengambil data pengguna aktif dari database berdasarkan session user_id.
 */
function current_user(): ?array
{
    static $cachedUser = null;
    static $cachedId = null;

    $userId = current_user_id();
    if ($userId === null) {
        return null;
    }

    if ($cachedUser !== null && $cachedId === $userId) {
        return $cachedUser;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, name, email, created_at FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        return null;
    }

    $cachedId = $userId;
    $cachedUser = $user;
    return $cachedUser;
}

/**
 * Memaksa pengguna login sebelum mengakses halaman internal.
 */
function require_auth(): array
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect(app_path('index.php'));
    }

    $user = current_user();
    if (!$user) {
        $_SESSION = [];
        session_destroy();
        start_secure_session();
        set_flash('warning', 'Sesi akun Anda tidak ditemukan. Silakan login kembali.');
        redirect(app_path('index.php'));
    }

    return $user;
}

/**
 * Mengarahkan pengguna yang sudah login langsung ke Dashboard.
 */
function redirect_if_authenticated(): void
{
    if (is_logged_in() && current_user() !== null) {
        redirect(app_path('dashboard.php'));
    }
}
