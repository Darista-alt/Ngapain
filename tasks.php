<?php
/**
 * Halaman My Tasks: menampilkan seluruh tugas (Active & Completed), Search, Sorting, dan proses CRUD Tasks.
 */

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_auth();
$userId = (int) $currentUser['id'];
$pdo = get_db();

/**
 * Membangun URL tujuan setelah aksi POST selesai.
 */
function tasks_redirect_url(): string
{
    if (($_POST['redirect_to'] ?? '') === 'dashboard') {
        return 'dashboard.php';
    }

    $params = [];
    $search = trim((string) ($_POST['return_search'] ?? ''));
    $sort = ($_POST['return_sort'] ?? '') === 'nearest_deadline' ? 'nearest_deadline' : 'newest';

    if ($search !== '') {
        $params['search'] = $search;
    }
    if ($sort !== 'newest') {
        $params['sort'] = $sort;
    }

    return 'tasks.php' . (!empty($params) ? '?' . http_build_query($params) : '');
}

/**
 * Validasi dan sanitasi payload tugas untuk Create dan Update.
 */
function validate_task_payload(PDO $pdo, int $userId, array $input): array
{
    $title = trim((string) ($input['title'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $rawCategoryId = trim((string) ($input['category_id'] ?? ''));
    $priority = trim((string) ($input['priority'] ?? ''));
    $status = trim((string) ($input['status'] ?? 'Pending'));
    $deadline = parse_optional_date($input['deadline'] ?? null);

    if ($title === '') {
        return ['error' => 'Judul tugas wajib diisi.'];
    }
    if (mb_strlen($title, 'UTF-8') > 200) {
        return ['error' => 'Judul tugas maksimal 200 karakter.'];
    }
    if (!is_valid_priority($priority)) {
        return ['error' => 'Prioritas tugas tidak valid.'];
    }
    if (!is_valid_status($status)) {
        return ['error' => 'Status tugas tidak valid.'];
    }
    if ($deadline === false) {
        return ['error' => 'Format tanggal deadline tidak valid.'];
    }

    $categoryId = null;
    if ($rawCategoryId !== '') {
        if (!ctype_digit($rawCategoryId) || !user_owns_category($pdo, $userId, (int) $rawCategoryId)) {
            return ['error' => 'Kategori yang dipilih tidak valid atau bukan milik Anda.'];
        }
        $categoryId = (int) $rawCategoryId;
    }

    return [
        'data' => [
            ':user_id'     => $userId,
            ':category_id' => $categoryId,
            ':title'       => $title,
            ':description' => $description !== '' ? $description : null,
            ':priority'    => $priority,
            ':status'      => $status,
            ':deadline'    => $deadline,
        ],
    ];
}

/**
 * Memproses pembuatan tugas baru.
 */
function handle_create_task(PDO $pdo, int $userId): void
{
    $validated = validate_task_payload($pdo, $userId, $_POST);
    if (isset($validated['error'])) {
        set_flash('error', $validated['error']);
        redirect(tasks_redirect_url());
    }

    $stmt = $pdo->prepare('
        INSERT INTO tasks (user_id, category_id, title, description, priority, status, deadline)
        VALUES (:user_id, :category_id, :title, :description, :priority, :status, :deadline)
    ');
    $stmt->execute($validated['data']);

    set_flash('success', 'Tugas baru berhasil ditambahkan.');
    redirect(tasks_redirect_url());
}

/**
 * Memproses pembaruan tugas milik pengguna aktif.
 */
function handle_update_task(PDO $pdo, int $userId): void
{
    $taskId = (int) ($_POST['task_id'] ?? 0);
    if ($taskId <= 0) {
        set_flash('error', 'ID tugas tidak valid.');
        redirect(tasks_redirect_url());
    }

    $checkStmt = $pdo->prepare('SELECT id FROM tasks WHERE id = :id AND user_id = :user_id LIMIT 1');
    $checkStmt->execute([':id' => $taskId, ':user_id' => $userId]);
    if (!$checkStmt->fetchColumn()) {
        set_flash('error', 'Tugas tidak ditemukan atau Anda tidak memiliki akses.');
        redirect(tasks_redirect_url());
    }

    $validated = validate_task_payload($pdo, $userId, $_POST);
    if (isset($validated['error'])) {
        set_flash('error', $validated['error']);
        redirect(tasks_redirect_url());
    }

    $params = $validated['data'];
    $params[':id'] = $taskId;

    $stmt = $pdo->prepare('
        UPDATE tasks
        SET category_id = :category_id,
            title       = :title,
            description = :description,
            priority    = :priority,
            status      = :status,
            deadline    = :deadline
        WHERE id = :id AND user_id = :user_id
    ');
    $stmt->execute($params);

    set_flash('success', 'Perubahan tugas berhasil disimpan.');
    redirect(tasks_redirect_url());
}

/**
 * Memproses penghapusan tugas milik pengguna aktif.
 */
function handle_delete_task(PDO $pdo, int $userId): void
{
    $taskId = (int) ($_POST['task_id'] ?? 0);
    if ($taskId <= 0) {
        set_flash('error', 'ID tugas tidak valid.');
        redirect(tasks_redirect_url());
    }

    $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = :id AND user_id = :user_id');
    $stmt->execute([':id' => $taskId, ':user_id' => $userId]);

    if ($stmt->rowCount() === 0) {
        set_flash('error', 'Tugas tidak ditemukan atau sudah dihapus.');
    } else {
        set_flash('success', 'Tugas berhasil dihapus.');
    }

    redirect(tasks_redirect_url());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect('tasks.php');
    }

    $action = trim((string) ($_POST['action'] ?? ''));
    match ($action) {
        'create_task' => handle_create_task($pdo, $userId),
        'update_task' => handle_update_task($pdo, $userId),
        'delete_task' => handle_delete_task($pdo, $userId),
        default       => (function (): void {
            set_flash('error', 'Aksi tugas tidak valid.');
            redirect('tasks.php');
        })(),
    };
}

$search = trim((string) ($_GET['search'] ?? ''));
$sort = ($_GET['sort'] ?? 'newest') === 'nearest_deadline' ? 'nearest_deadline' : 'newest';

$activeTasks = get_user_tasks($pdo, $userId, [
    'status_group' => 'active',
    'search'       => $search,
    'sort'         => $sort,
]);

$completedTasks = get_user_tasks($pdo, $userId, [
    'status_group' => 'completed',
    'search'       => $search,
    'sort'         => $sort,
]);

$categories = get_user_categories($pdo, $userId);

$pageTitle = 'My Tasks';
$activeNav = 'tasks';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div>
        <h2 class="page-hero-title">Daftar Tugas Saya</h2>
        <p class="page-hero-subtitle">Kelola tugas aktif, pantau deadline, dan pisahkan tugas yang sudah selesai.</p>
    </div>
    <button type="button" class="btn btn-primary" data-open-modal="addTaskModal">
        <?= icon('plus') ?>
        <span>Add Task</span>
    </button>
</section>

<!-- Search & Sorting Toolbar -->
<section class="glass-card card-pad">
    <form method="GET" action="tasks.php" class="toolbar">
        <div class="toolbar-form">
            <div class="search-box">
                <?= icon('search') ?>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    value="<?= e($search) ?>"
                    placeholder="Cari tugas berdasarkan judul..."
                    aria-label="Cari tugas berdasarkan judul"
                >
            </div>

            <div class="sort-group">
                <label for="tasksSort" class="form-label" style="margin: 0;">Urutkan:</label>
                <select id="tasksSort" name="sort" class="form-control" style="min-width: 175px;" onchange="this.form.submit()">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                    <option value="nearest_deadline" <?= $sort === 'nearest_deadline' ? 'selected' : '' ?>>Nearest Deadline</option>
                </select>
            </div>

            <button type="submit" class="btn btn-secondary">Cari</button>

            <?php if ($search !== '' || $sort !== 'newest'): ?>
                <a href="tasks.php" class="btn btn-ghost">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- A. Active Tasks -->
<section class="glass-card card-pad" aria-label="Active Tasks">
    <div class="section-header">
        <h3 class="section-title">
            <?= icon('clock') ?>
            <span>Active Tasks</span>
            <span class="section-count"><?= count($activeTasks) ?></span>
        </h3>
    </div>

    <?php if (empty($activeTasks)): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon('inbox') ?></span>
            <h3><?= $search !== '' ? 'Tidak ada tugas aktif yang cocok' : 'Belum ada tugas aktif' ?></h3>
            <p>
                <?= $search !== ''
                    ? 'Coba kata kunci pencarian lain atau reset filter Anda.'
                    : 'Klik tombol "Add Task" untuk membuat tugas baru.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="task-list">
            <?php foreach ($activeTasks as $task): ?>
                <?php $reminder = get_deadline_reminder($task['deadline'] ?? null, $task['status']); ?>
                <article class="task-card">
                    <div class="task-main">
                        <div class="task-title-row">
                            <h4 class="task-title"><?= e($task['title']) ?></h4>
                        </div>

                        <?php if (!empty($task['description'])): ?>
                            <p class="task-desc-snippet"><?= e($task['description']) ?></p>
                        <?php endif; ?>

                        <div class="task-meta">
                            <span class="meta-chip">
                                <?= icon('folder') ?>
                                <?= e($task['category_name'] ?? 'Tanpa Kategori') ?>
                            </span>
                            <span class="badge <?= e(priority_badge_class($task['priority'])) ?>">
                                <?= e($task['priority']) ?>
                            </span>
                            <span class="badge <?= e(status_badge_class($task['status'])) ?>">
                                <?= e($task['status']) ?>
                            </span>
                            <span class="meta-chip">
                                <?= icon('calendar') ?>
                                <?= !empty($task['deadline']) ? e(format_date_id($task['deadline'])) : 'Tanpa Deadline' ?>
                            </span>
                            <?php if ($reminder !== null && $reminder['level'] !== 'info'): ?>
                                <span class="badge badge-<?= e($reminder['level']) ?>">
                                    <?= e($reminder['badge']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="task-actions">
                        <button
                            type="button"
                            class="icon-btn"
                            title="Lihat detail"
                            aria-label="Lihat detail <?= e($task['title']) ?>"
                            data-task-view
                            data-title="<?= e($task['title']) ?>"
                            data-description="<?= e($task['description'] ?? '') ?>"
                            data-category="<?= e($task['category_name'] ?? 'Tanpa Kategori') ?>"
                            data-priority="<?= e($task['priority']) ?>"
                            data-status="<?= e($task['status']) ?>"
                            data-deadline-label="<?= !empty($task['deadline']) ? e(format_date_id($task['deadline'])) : 'Tidak ada deadline' ?>"
                            data-created="<?= e(format_datetime_id($task['created_at'])) ?>"
                            data-updated="<?= e(format_datetime_id($task['updated_at'])) ?>"
                        >
                            <?= icon('eye') ?>
                        </button>
                        <button
                            type="button"
                            class="icon-btn"
                            title="Edit tugas"
                            aria-label="Edit <?= e($task['title']) ?>"
                            data-task-edit
                            data-id="<?= (int) $task['id'] ?>"
                            data-title="<?= e($task['title']) ?>"
                            data-description="<?= e($task['description'] ?? '') ?>"
                            data-category-id="<?= e((string) ($task['category_id'] ?? '')) ?>"
                            data-priority="<?= e($task['priority']) ?>"
                            data-status="<?= e($task['status']) ?>"
                            data-deadline="<?= e((string) ($task['deadline'] ?? '')) ?>"
                        >
                            <?= icon('edit-2') ?>
                        </button>
                        <button
                            type="button"
                            class="icon-btn icon-btn-danger"
                            title="Hapus tugas"
                            aria-label="Hapus <?= e($task['title']) ?>"
                            data-task-delete
                            data-id="<?= (int) $task['id'] ?>"
                            data-title="<?= e($task['title']) ?>"
                        >
                            <?= icon('trash-2') ?>
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- B. Completed Tasks -->
<section class="glass-card card-pad" aria-label="Completed Tasks">
    <div class="section-header">
        <h3 class="section-title">
            <?= icon('check-circle-2') ?>
            <span>Completed Tasks</span>
            <span class="section-count"><?= count($completedTasks) ?></span>
        </h3>
    </div>

    <?php if (empty($completedTasks)): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon('check-circle-2') ?></span>
            <h3><?= $search !== '' ? 'Tidak ada tugas selesai yang cocok' : 'Belum ada tugas yang selesai' ?></h3>
            <p>
                <?= $search !== ''
                    ? 'Tidak ditemukan tugas selesai dengan judul tersebut.'
                    : 'Tugas dengan status Completed akan tampil terpisah di bagian ini.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="task-list">
            <?php foreach ($completedTasks as $task): ?>
                <article class="task-card is-completed">
                    <div class="task-main">
                        <div class="task-title-row">
                            <h4 class="task-title"><?= e($task['title']) ?></h4>
                        </div>

                        <?php if (!empty($task['description'])): ?>
                            <p class="task-desc-snippet"><?= e($task['description']) ?></p>
                        <?php endif; ?>

                        <div class="task-meta">
                            <span class="meta-chip">
                                <?= icon('folder') ?>
                                <?= e($task['category_name'] ?? 'Tanpa Kategori') ?>
                            </span>
                            <span class="badge <?= e(priority_badge_class($task['priority'])) ?>">
                                <?= e($task['priority']) ?>
                            </span>
                            <span class="badge <?= e(status_badge_class($task['status'])) ?>">
                                <?= e($task['status']) ?>
                            </span>
                            <span class="meta-chip">
                                <?= icon('calendar') ?>
                                <?= !empty($task['deadline']) ? e(format_date_id($task['deadline'])) : 'Tanpa Deadline' ?>
                            </span>
                        </div>
                    </div>

                    <div class="task-actions">
                        <button
                            type="button"
                            class="icon-btn"
                            title="Lihat detail"
                            aria-label="Lihat detail <?= e($task['title']) ?>"
                            data-task-view
                            data-title="<?= e($task['title']) ?>"
                            data-description="<?= e($task['description'] ?? '') ?>"
                            data-category="<?= e($task['category_name'] ?? 'Tanpa Kategori') ?>"
                            data-priority="<?= e($task['priority']) ?>"
                            data-status="<?= e($task['status']) ?>"
                            data-deadline-label="<?= !empty($task['deadline']) ? e(format_date_id($task['deadline'])) : 'Tidak ada deadline' ?>"
                            data-created="<?= e(format_datetime_id($task['created_at'])) ?>"
                            data-updated="<?= e(format_datetime_id($task['updated_at'])) ?>"
                        >
                            <?= icon('eye') ?>
                        </button>
                        <button
                            type="button"
                            class="icon-btn"
                            title="Edit tugas"
                            aria-label="Edit <?= e($task['title']) ?>"
                            data-task-edit
                            data-id="<?= (int) $task['id'] ?>"
                            data-title="<?= e($task['title']) ?>"
                            data-description="<?= e($task['description'] ?? '') ?>"
                            data-category-id="<?= e((string) ($task['category_id'] ?? '')) ?>"
                            data-priority="<?= e($task['priority']) ?>"
                            data-status="<?= e($task['status']) ?>"
                            data-deadline="<?= e((string) ($task['deadline'] ?? '')) ?>"
                        >
                            <?= icon('edit-2') ?>
                        </button>
                        <button
                            type="button"
                            class="icon-btn icon-btn-danger"
                            title="Hapus tugas"
                            aria-label="Hapus <?= e($task['title']) ?>"
                            data-task-delete
                            data-id="<?= (int) $task['id'] ?>"
                            data-title="<?= e($task['title']) ?>"
                        >
                            <?= icon('trash-2') ?>
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Modal Add Task -->
<div class="modal-overlay" id="addTaskModal" role="dialog" aria-modal="true" aria-labelledby="addTaskTitleLabel">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title" id="addTaskTitleLabel">Tambah Tugas Baru</h3>
            <button type="button" class="icon-btn" data-close-modal aria-label="Tutup modal">
                <?= icon('x') ?>
            </button>
        </div>

        <form method="POST" action="tasks.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_task">
            <input type="hidden" name="return_search" value="<?= e($search) ?>">
            <input type="hidden" name="return_sort" value="<?= e($sort) ?>">

            <div class="form-group">
                <label class="form-label" for="addTaskTitle">Judul Tugas <span class="form-required">*</span></label>
                <input type="text" id="addTaskTitle" name="title" class="form-control" maxlength="200" placeholder="Contoh: Kerjakan tugas akhir bab 4" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="addTaskDescription">Deskripsi</label>
                <textarea id="addTaskDescription" name="description" class="form-control" placeholder="Rincian tugas (opsional)"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="addTaskCategory">Kategori</label>
                    <select id="addTaskCategory" name="category_id" class="form-control">
                        <option value="">Tanpa Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>"><?= e($cat['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="addTaskPriority">Prioritas <span class="form-required">*</span></label>
                    <select id="addTaskPriority" name="priority" class="form-control" required>
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="addTaskStatus">Status</label>
                    <select id="addTaskStatus" name="status" class="form-control">
                        <option value="Pending" selected>Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="addTaskDeadline">Deadline</label>
                    <input type="date" id="addTaskDeadline" name="deadline" class="form-control">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Tugas</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Task -->
<div class="modal-overlay" id="editTaskModal" role="dialog" aria-modal="true" aria-labelledby="editTaskTitleLabel">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title" id="editTaskTitleLabel">Edit Tugas</h3>
            <button type="button" class="icon-btn" data-close-modal aria-label="Tutup modal">
                <?= icon('x') ?>
            </button>
        </div>

        <form method="POST" action="tasks.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_task">
            <input type="hidden" name="task_id" id="editTaskId" value="">
            <input type="hidden" name="return_search" value="<?= e($search) ?>">
            <input type="hidden" name="return_sort" value="<?= e($sort) ?>">

            <div class="form-group">
                <label class="form-label" for="editTaskTitle">Judul Tugas <span class="form-required">*</span></label>
                <input type="text" id="editTaskTitle" name="title" class="form-control" maxlength="200" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="editTaskDescription">Deskripsi</label>
                <textarea id="editTaskDescription" name="description" class="form-control"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="editTaskCategory">Kategori</label>
                    <select id="editTaskCategory" name="category_id" class="form-control">
                        <option value="">Tanpa Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>"><?= e($cat['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="editTaskPriority">Prioritas <span class="form-required">*</span></label>
                    <select id="editTaskPriority" name="priority" class="form-control" required>
                        <option value="Low">Low</option>
                        <option value="Medium">Medium</option>
                        <option value="High">High</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="editTaskStatus">Status <span class="form-required">*</span></label>
                    <select id="editTaskStatus" name="status" class="form-control" required>
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="editTaskDeadline">Deadline</label>
                    <input type="date" id="editTaskDeadline" name="deadline" class="form-control">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Read / Detail Task -->
<div class="modal-overlay" id="viewTaskModal" role="dialog" aria-modal="true" aria-labelledby="viewTaskModalLabel">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title" id="viewTaskModalLabel">Detail Tugas</h3>
            <button type="button" class="icon-btn" data-close-modal aria-label="Tutup modal">
                <?= icon('x') ?>
            </button>
        </div>

        <div class="detail-grid">
            <div class="detail-row">
                <span class="detail-label">Judul Tugas</span>
                <span class="detail-value" id="viewTaskTitle" style="font-weight: 700;">-</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Deskripsi</span>
                <span class="detail-value" id="viewTaskDescription">-</span>
            </div>
            <div class="form-row">
                <div class="detail-row">
                    <span class="detail-label">Kategori</span>
                    <span class="detail-value" id="viewTaskCategory">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Prioritas</span>
                    <span class="detail-value" id="viewTaskPriority">-</span>
                </div>
            </div>
            <div class="form-row">
                <div class="detail-row">
                    <span class="detail-label">Status</span>
                    <span class="detail-value" id="viewTaskStatus">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Deadline</span>
                    <span class="detail-value" id="viewTaskDeadline">-</span>
                </div>
            </div>
            <div class="form-row">
                <div class="detail-row">
                    <span class="detail-label">Dibuat pada</span>
                    <span class="detail-value" id="viewTaskCreated">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Terakhir diperbarui</span>
                    <span class="detail-value" id="viewTaskUpdated">-</span>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-close-modal>Tutup</button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Delete Task -->
<div class="modal-overlay" id="deleteTaskModal" role="dialog" aria-modal="true" aria-labelledby="deleteTaskModalLabel">
    <div class="modal-dialog modal-sm">
        <div class="modal-header">
            <h3 class="modal-title" id="deleteTaskModalLabel">Hapus Tugas</h3>
            <button type="button" class="icon-btn" data-close-modal aria-label="Tutup modal">
                <?= icon('x') ?>
            </button>
        </div>

        <p style="margin-top: 0;">
            Apakah Anda yakin ingin menghapus tugas <strong id="deleteTaskTitle">ini</strong>? Tindakan ini tidak dapat dibatalkan.
        </p>

        <form method="POST" action="tasks.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_task">
            <input type="hidden" name="task_id" id="deleteTaskId" value="">
            <input type="hidden" name="return_search" value="<?= e($search) ?>">
            <input type="hidden" name="return_sort" value="<?= e($sort) ?>">

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus Tugas</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
