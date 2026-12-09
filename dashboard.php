<?php
/**
 * Halaman Dashboard utama Ngapain.
 * Urutan konten: Greeting -> Statistik Tugas -> Deadline Reminder -> Active Tasks Preview -> Tombol Add New Task.
 */

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_auth();
$userId = (int) $currentUser['id'];
$pdo = get_db();

$sort = ($_GET['sort'] ?? 'newest') === 'nearest_deadline' ? 'nearest_deadline' : 'newest';

$stats = get_task_statistics($pdo, $userId);
$activeTasks = get_user_tasks($pdo, $userId, [
    'status_group' => 'active',
    'sort'         => $sort,
]);
$categories = get_user_categories($pdo, $userId);

// Hitung Deadline Reminder hanya untuk tugas aktif yang memiliki deadline
$reminders = [];
foreach ($activeTasks as $task) {
    $reminder = get_deadline_reminder($task['deadline'] ?? null, $task['status']);
    if ($reminder !== null) {
        $reminders[] = [
            'task'     => $task,
            'reminder' => $reminder,
        ];
    }
}

usort($reminders, static function (array $a, array $b): int {
    return $a['reminder']['days'] <=> $b['reminder']['days'];
});

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<!-- 1. Greeting dengan nama pengguna -->
<section class="page-hero">
    <div>
        <h2 class="page-hero-title">Halo, <?= e($currentUser['name']) ?>!</h2>
        <p class="page-hero-subtitle"><?= e(today_label_id()) ?> &middot; Pantau progres tugas dan deadline Anda hari ini.</p>
    </div>
</section>

<!-- 2. Statistik tugas -->
<section class="stats-grid" aria-label="Statistik tugas">
    <article class="glass-card stat-card">
        <div class="stat-card-top">
            <span class="stat-label">Total Active Tasks</span>
            <span class="stat-icon">
                <img src="gambar/buku%20active%20task.png" alt="Total Active Tasks" class="stat-icon-img" width="36" height="36">
            </span>
        </div>
        <div class="stat-value"><?= $stats['total_active'] ?></div>
    </article>

    <article class="glass-card stat-card">
        <div class="stat-card-top">
            <span class="stat-label">Pending Tasks</span>
            <span class="stat-icon is-warning">
                <img src="gambar/jam%20pasir%20pending%20task.jpg" alt="Pending Tasks" class="stat-icon-img" width="36" height="36">
            </span>
        </div>
        <div class="stat-value"><?= $stats['pending'] ?></div>
    </article>

    <article class="glass-card stat-card">
        <div class="stat-card-top">
            <span class="stat-label">In Progress Tasks</span>
            <span class="stat-icon is-info">
                <img src="gambar/work%20in%20progress.png" alt="In Progress Tasks" class="stat-icon-img" width="36" height="36">
            </span>
        </div>
        <div class="stat-value"><?= $stats['in_progress'] ?></div>
    </article>

    <article class="glass-card stat-card">
        <div class="stat-card-top">
            <span class="stat-label">Completed Tasks</span>
            <span class="stat-icon is-success">
                <img src="gambar/centang%20completed%20task.png" alt="Completed Tasks" class="stat-icon-img" width="36" height="36">
            </span>
        </div>
        <div class="stat-value"><?= $stats['completed'] ?></div>
    </article>

    <article class="glass-card stat-card">
        <div class="stat-card-top">
            <span class="stat-label">Overdue Tasks</span>
            <span class="stat-icon is-danger">
                <img src="gambar/warning%20pverdue%20task.png" alt="Overdue Tasks" class="stat-icon-img" width="36" height="36">
            </span>
        </div>
        <div class="stat-value"><?= $stats['overdue'] ?></div>
    </article>
</section>

<!-- 3. Deadline Reminder -->
<section class="glass-card card-pad" aria-label="Deadline Reminder">
    <div class="section-header">
        <h3 class="section-title">
            <?= icon('bell') ?>
            <span>Deadline Reminder</span>
            <span class="section-count"><?= count($reminders) ?></span>
        </h3>
    </div>

    <?php if (empty($reminders)): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon('calendar') ?></span>
            <h3>Belum ada pengingat deadline</h3>
            <p>Tugas aktif yang memiliki tanggal deadline akan otomatis ditampilkan di sini.</p>
        </div>
    <?php else: ?>
        <div class="reminder-list">
            <?php foreach ($reminders as $item): ?>
                <?php
                $task = $item['task'];
                $rem = $item['reminder'];
                ?>
                <article class="reminder-item is-<?= e($rem['level']) ?>">
                    <div class="reminder-top">
                        <h4 class="reminder-title"><?= e($task['title']) ?></h4>
                        <span class="badge badge-<?= e($rem['level']) ?>"><?= e($rem['badge']) ?></span>
                    </div>
                    <p class="reminder-msg is-<?= e($rem['level']) ?>"><?= e($rem['message']) ?></p>
                    <div class="reminder-date">
                        <?= icon('calendar') ?>
                        <span>Deadline: <?= e(format_date_id($task['deadline'])) ?></span>
                        <?php if (!empty($task['category_name'])): ?>
                            <span>&middot; <?= e($task['category_name']) ?></span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- 4. Active Tasks Preview -->
<section class="glass-card card-pad" aria-label="Active Tasks Preview">
    <div class="section-header">
        <h3 class="section-title">
            <?= icon('check-square') ?>
            <span>Active Tasks Preview</span>
            <span class="section-count"><?= count($activeTasks) ?></span>
        </h3>

        <form method="GET" action="dashboard.php" class="sort-group">
            <label for="dashboardSort" class="form-label" style="margin: 0;">Urutkan:</label>
            <select id="dashboardSort" name="sort" class="form-control" style="width: auto; min-width: 175px;" onchange="this.form.submit()">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                <option value="nearest_deadline" <?= $sort === 'nearest_deadline' ? 'selected' : '' ?>>Nearest Deadline</option>
            </select>
        </form>
    </div>

    <?php if (empty($activeTasks)): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= icon('inbox') ?></span>
            <h3>Semua tugas aktif sudah selesai</h3>
            <p>Tambahkan tugas baru untuk mulai merencanakan aktivitas berikutnya.</p>
        </div>
    <?php else: ?>
        <div class="task-list">
            <?php foreach (array_slice($activeTasks, 0, 8) as $task): ?>
                <article class="task-card">
                    <div class="task-main">
                        <div class="task-title-row">
                            <h4 class="task-title"><?= e($task['title']) ?></h4>
                        </div>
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
                        <a href="tasks.php" class="btn btn-ghost btn-sm">Kelola</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if (count($activeTasks) > 8): ?>
            <div style="margin-top: 14px; text-align: right;">
                <a href="tasks.php?sort=<?= e($sort) ?>" class="btn btn-ghost btn-sm">
                    <span>Lihat seluruh <?= count($activeTasks) ?> tugas aktif</span>
                    <?= icon('chevron-right') ?>
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- 5. Tombol Add New Task -->
    <div style="margin-top: 18px; display: flex; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
        <a href="tasks.php" class="btn btn-secondary">Buka My Tasks</a>
        <button type="button" class="btn btn-primary" data-open-modal="addTaskModal">
            <?= icon('plus') ?>
            <span>Add New Task</span>
        </button>
    </div>
</section>

<!-- Modal Add New Task -->
<div class="modal-overlay" id="addTaskModal" role="dialog" aria-modal="true" aria-labelledby="addTaskModalTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title" id="addTaskModalTitle">Add New Task</h3>
            <button type="button" class="icon-btn" data-close-modal aria-label="Tutup modal">
                <?= icon('x') ?>
            </button>
        </div>

        <form method="POST" action="tasks.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_task">
            <input type="hidden" name="redirect_to" value="dashboard">

            <div class="form-group">
                <label class="form-label" for="dashTaskTitle">Judul Tugas <span class="form-required">*</span></label>
                <input type="text" id="dashTaskTitle" name="title" class="form-control" maxlength="200" placeholder="Contoh: Selesaikan laporan praktikum" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="dashTaskDescription">Deskripsi</label>
                <textarea id="dashTaskDescription" name="description" class="form-control" placeholder="Catatan tambahan (opsional)"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="dashTaskCategory">Kategori</label>
                    <select id="dashTaskCategory" name="category_id" class="form-control">
                        <option value="">Tanpa Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>"><?= e($cat['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="dashTaskPriority">Prioritas <span class="form-required">*</span></label>
                    <select id="dashTaskPriority" name="priority" class="form-control" required>
                        <option value="Low">Low</option>
                        <option value="Medium" selected>Medium</option>
                        <option value="High">High</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="dashTaskStatus">Status</label>
                    <select id="dashTaskStatus" name="status" class="form-control">
                        <option value="Pending" selected>Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="dashTaskDeadline">Deadline</label>
                    <input type="date" id="dashTaskDeadline" name="deadline" class="form-control">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Tugas</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
