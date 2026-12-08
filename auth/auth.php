<?php
/**
 * Pengelola proses autentikasi: Register, Login, dan Logout.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $mode = ($_GET['mode'] ?? '') === 'register' ? '?mode=register' : '';
    redirect('../index.php' . $mode);
}

$action = trim((string) ($_POST['action'] ?? ''));

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Sesi keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.');
    redirect('../index.php');
}

$pdo = get_db();

switch ($action) {
    case 'register':
        handle_register($pdo);
        break;

    case 'login':
        handle_login($pdo);
        break;

    case 'logout':
        handle_logout();
        break;

    default:
        set_flash('error', 'Aksi autentikasi tidak dikenal.');
        redirect('../index.php');
}

/**
 * Memproses pendaftaran akun baru.
 */
function handle_register(PDO $pdo): void
{
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    set_old_input([
        'name'  => $name,
        'email' => $email,
    ]);

    if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
        set_flash('error', 'Semua kolom registrasi wajib diisi.');
        redirect('../index.php?mode=register');
    }

    if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100) {
        set_flash('error', 'Nama lengkap harus terdiri dari 2 hingga 100 karakter.');
        redirect('../index.php?mode=register');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 150) {
        set_flash('error', 'Format email tidak valid.');
        redirect('../index.php?mode=register');
    }

    if (strlen($password) < 6) {
        set_flash('error', 'Password minimal terdiri dari 6 karakter.');
        redirect('../index.php?mode=register');
    }

    if ($password !== $confirmPassword) {
        set_flash('error', 'Password dan konfirmasi password tidak cocok.');
        redirect('../index.php?mode=register');
    }

    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $checkStmt->execute([':email' => $email]);
    if ($checkStmt->fetchColumn()) {
        set_flash('error', 'Email sudah terdaftar. Silakan gunakan email lain atau login.');
        redirect('../index.php?mode=register');
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $insertStmt = $pdo->prepare(
        'INSERT INTO users (name, email, password) VALUES (:name, :email, :password)'
    );
    $insertStmt->execute([
        ':name'     => $name,
        ':email'    => $email,
        ':password' => $hashedPassword,
    ]);

    clear_old_input();
    set_flash('success', 'Registrasi berhasil! Silakan login menggunakan akun yang baru dibuat.');
    redirect('../index.php');
}

/**
 * Memproses login pengguna dengan password_verify dan regenerasi session ID.
 */
function handle_login(PDO $pdo): void
{
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    set_old_input(['email' => $email]);

    if ($email === '' || $password === '') {
        set_flash('error', 'Email dan password wajib diisi.');
        redirect('../index.php');
    }

    $stmt = $pdo->prepare('SELECT id, name, email, password FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        set_flash('error', 'Email atau password salah.');
        redirect('../index.php');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    clear_old_input();
    set_flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
    redirect('../dashboard.php');
}

/**
 * Menghancurkan session pengguna saat logout.
 */
function handle_logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    start_secure_session();
    set_flash('info', 'Anda telah keluar dari aplikasi Ngapain.');
    redirect('../index.php');
}
