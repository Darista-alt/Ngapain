<?php
/**
 * Konfigurasi koneksi database PDO untuk aplikasi Ngapain.
 */

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'database.php') {
    http_response_code(403);
    exit('Akses langsung tidak diizinkan.');
}

date_default_timezone_set('Asia/Jakarta');

define('NGAPAIN_DB_HOST', getenv('NGAPAIN_DB_HOST') ?: '127.0.0.1');
define('NGAPAIN_DB_PORT', getenv('NGAPAIN_DB_PORT') ?: '3306');
define('NGAPAIN_DB_NAME', getenv('NGAPAIN_DB_NAME') ?: 'ngapain_db');
define('NGAPAIN_DB_USER', getenv('NGAPAIN_DB_USER') ?: 'root');
define('NGAPAIN_DB_PASS', getenv('NGAPAIN_DB_PASS') !== false ? getenv('NGAPAIN_DB_PASS') : '');
define('NGAPAIN_DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan instance koneksi PDO tunggal.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        NGAPAIN_DB_HOST,
        NGAPAIN_DB_PORT,
        NGAPAIN_DB_NAME,
        NGAPAIN_DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, NGAPAIN_DB_USER, NGAPAIN_DB_PASS, $options);
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        http_response_code(500);
        exit('Terjadi gangguan koneksi database. Pastikan layanan MySQL berjalan dan database ngapain_db sudah dibuat.');
    }

    return $pdo;
}
