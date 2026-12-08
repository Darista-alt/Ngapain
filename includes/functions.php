<?php
/**
 * Fungsi helper umum, validasi, CSRF, flash message, tanggal, ikon, dan query data.
 */

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'functions.php') {
    http_response_code(403);
    exit('Akses langsung tidak diizinkan.');
}

date_default_timezone_set('Asia/Jakarta');

/**
 * Memulai PHP session dengan konfigurasi cookie yang aman.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Escaping HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Menghasilkan path relatif yang konsisten baik dari root maupun subfolder auth/.
 */
function app_path(string $target = ''): string
{
    $scriptDir = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $prefix = ($scriptDir === 'auth') ? '../' : '';
    return $prefix . ltrim($target, '/');
}

/**
 * Melakukan redirect HTTP dan menghentikan eksekusi skrip.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Mengambil atau membuat CSRF token pada session aktif.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan input hidden CSRF token untuk form HTML.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memvalidasi CSRF token yang dikirim melalui POST.
 */
function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Menyimpan pesan flash sementara ke dalam session.
 */
function set_flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil lalu menghapus pesan flash dari session.
 */
function get_flash(): ?array
{
    start_secure_session();
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Menyimpan input form sementara jika terjadi error validasi.
 */
function set_old_input(array $data): void
{
    start_secure_session();
    $_SESSION['old_input'] = $data;
}

/**
 * Mengambil dan menghapus input form sebelumnya.
 */
function get_old_input(string $key, string $default = ''): string
{
    start_secure_session();
    $value = $_SESSION['old_input'][$key] ?? $default;
    return is_string($value) ? $value : $default;
}

/**
 * Menghapus seluruh old input dari session setelah halaman dirender.
 */
function clear_old_input(): void
{
    start_secure_session();
    unset($_SESSION['old_input']);
}

/**
 * Mengambil tanggal hari ini pada zona waktu Asia/Jakarta.
 */
function jakarta_today(): DateTimeImmutable
{
    return new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
}

/**
 * Memformat tanggal YYYY-MM-DD menjadi format Indonesia yang ringkas.
 */
function format_date_id(?string $date): string
{
    if (empty($date)) {
        return '-';
    }

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date, new DateTimeZone('Asia/Jakarta'));
    if (!$dt) {
        return e($date);
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $monthNum = (int) $dt->format('n');
    return $dt->format('d') . ' ' . ($months[$monthNum] ?? $dt->format('M')) . ' ' . $dt->format('Y');
}

/**
 * Memformat timestamp database menjadi tanggal & waktu Jakarta.
 */
function format_datetime_id(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }

    try {
        $dt = new DateTimeImmutable($datetime, new DateTimeZone('Asia/Jakarta'));
        return format_date_id($dt->format('Y-m-d')) . ', ' . $dt->format('H:i') . ' WIB';
    } catch (Exception $e) {
        return e($datetime);
    }
}

/**
 * Mengembalikan tanggal hari ini dalam format Indonesia lengkap untuk sapaan dashboard.
 */
function today_label_id(): string
{
    $today = jakarta_today();
    $days = [
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu',
    ];
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    $dayName = $days[$today->format('l')] ?? $today->format('l');
    $monthName = $months[(int) $today->format('n')] ?? $today->format('F');

    return sprintf('%s, %s %s %s', $dayName, $today->format('d'), $monthName, $today->format('Y'));
}

/**
 * Menghitung status dan pesan Deadline Reminder sesuai aturan PRD.
 * Mengembalikan null jika tugas sudah Completed atau tidak memiliki deadline.
 */
function get_deadline_reminder(?string $deadline, string $status): ?array
{
    if ($status === 'Completed' || empty($deadline)) {
        return null;
    }

    $tz = new DateTimeZone('Asia/Jakarta');
    $today = jakarta_today();
    $due = DateTimeImmutable::createFromFormat('Y-m-d', $deadline, $tz);

    if (!$due) {
        return null;
    }

    $due = $due->setTime(0, 0, 0);
    $diff = (int) $today->diff($due)->format('%r%a');

    if ($diff < 0) {
        return [
            'level'   => 'danger',
            'badge'   => 'Terlewat ' . abs($diff) . ' hari',
            'message' => 'Tugas sudah melewati deadline',
            'days'    => $diff,
        ];
    }

    if ($diff === 0) {
        return [
            'level'   => 'danger',
            'badge'   => 'Hari ini',
            'message' => 'Tugas harus diselesaikan hari ini',
            'days'    => 0,
        ];
    }

    if ($diff === 1) {
        return [
            'level'   => 'warning',
            'badge'   => 'Besok',
            'message' => 'Tugas jatuh tempo besok',
            'days'    => 1,
        ];
    }

    if ($diff <= 3) {
        return [
            'level'   => 'warning',
            'badge'   => $diff . ' hari lagi',
            'message' => 'Tugas akan segera jatuh tempo',
            'days'    => $diff,
        ];
    }

    return [
        'level'   => 'info',
        'badge'   => $diff . ' hari lagi',
        'message' => 'Belum mendekati deadline',
        'days'    => $diff,
    ];
}

/**
 * Validasi nilai priority.
 */
function is_valid_priority(string $priority): bool
{
    return in_array($priority, ['Low', 'Medium', 'High'], true);
}

/**
 * Validasi nilai status.
 */
function is_valid_status(string $status): bool
{
    return in_array($status, ['Pending', 'In Progress', 'Completed'], true);
}

/**
 * Validasi tanggal format YYYY-MM-DD. Mengembalikan null jika kosong, false jika tidak valid.
 */
function parse_optional_date(?string $input): string|null|false
{
    $trimmed = trim((string) $input);
    if ($trimmed === '') {
        return null;
    }

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $trimmed, new DateTimeZone('Asia/Jakarta'));
    if (!$dt || $dt->format('Y-m-d') !== $trimmed) {
        return false;
    }

    return $trimmed;
}

/**
 * Kelas CSS badge untuk prioritas tugas.
 */
function priority_badge_class(string $priority): string
{
    return match ($priority) {
        'High'   => 'badge-danger',
        'Medium' => 'badge-warning',
        default  => 'badge-neutral',
    };
}

/**
 * Kelas CSS badge untuk status tugas.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Completed'   => 'badge-success',
        'In Progress' => 'badge-info',
        default       => 'badge-secondary',
    };
}

/**
 * Mengambil inisial nama pengguna untuk avatar.
 */
function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (!$parts || $parts[0] === '') {
        return 'U';
    }
    $first = mb_substr($parts[0], 0, 1, 'UTF-8');
    $second = count($parts) > 1 ? mb_substr($parts[1], 0, 1, 'UTF-8') : '';
    return mb_strtoupper($first . $second, 'UTF-8');
}

/**
 * Memastikan kategori dimiliki oleh pengguna aktif.
 */
function user_owns_category(PDO $pdo, int $userId, int $categoryId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE id = :id AND user_id = :user_id LIMIT 1');
    $stmt->execute([
        ':id'      => $categoryId,
        ':user_id' => $userId,
    ]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Mengambil seluruh kategori milik pengguna beserta jumlah tugasnya.
 */
function get_user_categories(PDO $pdo, int $userId): array
{
    $sql = "
        SELECT
            c.id,
            c.user_id,
            c.category_name,
            c.created_at,
            COUNT(t.id) AS total_tasks,
            COALESCE(SUM(CASE WHEN t.status != 'Completed' THEN 1 ELSE 0 END), 0) AS active_tasks
        FROM categories c
        LEFT JOIN tasks t ON t.category_id = c.id AND t.user_id = c.user_id
        WHERE c.user_id = :user_id
        GROUP BY c.id, c.user_id, c.category_name, c.created_at
        ORDER BY c.category_name ASC, c.id ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $userId]);
    return $stmt->fetchAll();
}

/**
 * Menghitung statistik tugas pengguna pada Dashboard.
 */
function get_task_statistics(PDO $pdo, int $userId): array
{
    $today = jakarta_today()->format('Y-m-d');

    $sql = "
        SELECT
            COALESCE(SUM(CASE WHEN status IN ('Pending', 'In Progress') THEN 1 ELSE 0 END), 0) AS total_active,
            COALESCE(SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending,
            COALESCE(SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END), 0) AS in_progress,
            COALESCE(SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END), 0) AS completed,
            COALESCE(SUM(CASE WHEN status != 'Completed' AND deadline IS NOT NULL AND deadline < :today THEN 1 ELSE 0 END), 0) AS overdue
        FROM tasks
        WHERE user_id = :user_id
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':user_id' => $userId,
        ':today'   => $today,
    ]);

    $row = $stmt->fetch();

    return [
        'total_active' => (int) ($row['total_active'] ?? 0),
        'pending'      => (int) ($row['pending'] ?? 0),
        'in_progress'  => (int) ($row['in_progress'] ?? 0),
        'completed'    => (int) ($row['completed'] ?? 0),
        'overdue'      => (int) ($row['overdue'] ?? 0),
    ];
}

/**
 * Mengambil daftar tugas milik pengguna dengan dukungan filter status, search LIKE, dan SQL sorting.
 */
function get_user_tasks(PDO $pdo, int $userId, array $options = []): array
{
    $statusGroup = $options['status_group'] ?? 'all'; // 'active' | 'completed' | 'all'
    $search = trim((string) ($options['search'] ?? ''));
    $sort = ($options['sort'] ?? 'newest') === 'nearest_deadline' ? 'nearest_deadline' : 'newest';
    $limit = isset($options['limit']) ? max(1, (int) $options['limit']) : null;

    $where = ['t.user_id = :user_id'];
    $params = [':user_id' => $userId];

    if ($statusGroup === 'active') {
        $where[] = "t.status IN ('Pending', 'In Progress')";
    } elseif ($statusGroup === 'completed') {
        $where[] = "t.status = 'Completed'";
    }

    if ($search !== '') {
        $where[] = 'LOWER(t.title) LIKE LOWER(:search)';
        $params[':search'] = '%' . $search . '%';
    }

    $orderBy = $sort === 'nearest_deadline'
        ? 'CASE WHEN t.deadline IS NULL THEN 1 ELSE 0 END ASC, t.deadline ASC, t.created_at DESC, t.id DESC'
        : 't.created_at DESC, t.id DESC';

    $sql = '
        SELECT
            t.id,
            t.user_id,
            t.category_id,
            t.title,
            t.description,
            t.priority,
            t.status,
            t.deadline,
            t.created_at,
            t.updated_at,
            c.category_name
        FROM tasks t
        LEFT JOIN categories c ON t.category_id = c.id AND c.user_id = t.user_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY ' . $orderBy;

    if ($limit !== null) {
        $sql .= ' LIMIT ' . $limit;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Merender ikon SVG bergaya Lucide secara lokal tanpa dependency jaringan eksternal.
 */
function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'layout-dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'check-square'     => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'folder'           => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
        'user'             => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'log-out'          => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        'plus'             => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'search'           => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'calendar'         => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
        'clock'            => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'alert-triangle'   => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'alert-circle'     => '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
        'check-circle-2'   => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'edit-2'           => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
        'trash-2'          => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/>',
        'eye'              => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'menu'             => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
        'x'                => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'arrow-up-down'    => '<path d="m21 16-4 4-4-4"/><path d="M17 20V4"/><path d="m3 8 4-4 4 4"/><path d="M7 4v16"/>',
        'lock'             => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'mail'             => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'inbox'            => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'bell'             => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'chevron-right'    => '<path d="m9 18 6-6-6-6"/>',
        'layers'           => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
    ];

    $svgInner = $paths[$name] ?? '<circle cx="12" cy="12" r="9"/>';

    return '<svg class="' . e($class) . '" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $svgInner . '</svg>';
}
