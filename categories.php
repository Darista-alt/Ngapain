<?php
/**
 * Halaman Categories: mengelola kategori tugas milik pengguna aktif beserta penanganan relasi saat penghapusan.
 */

require_once __DIR__ . '/includes/auth.php';

$currentUser = require_auth();
$userId = (int) $currentUser['id'];
$pdo = get_db();

/**
 * Memproses pembuatan kategori baru.
 */
function handle_create_category(PDO $pdo, int $userId): void
{
    $name = trim((string) ($_POST['category_name'] ?? ''));

    if ($name === '') {
        set_flash('error', 'Nama kategori wajib diisi.');
        redirect('categories.php');
    }
    if (mb_strlen($name, 'UTF-8') > 100) {
        set_flash('error', 'Nama kategori maksimal 100 karakter.');
        redirect('categories.php');
    }

    $dupStmt = $pdo->prepare('SELECT 1 FROM categories WHERE user_id = :user_id AND LOWER(category_name) = LOWER(:name) LIMIT 1');
    $dupStmt->execute([':user_id' => $userId, ':name' => $name]);
    if ($dupStmt->fetchColumn()) {
        set_flash('error', 'Kategori dengan nama tersebut sudah ada.');
        redirect('categories.php');
    }

    $stmt = $pdo->prepare('INSERT INTO categories (user_id, category_name) VALUES (:user_id, :name)');
    $stmt->execute([
        ':user_id' => $userId,
        ':name'    => $name,
    ]);

    set_flash('success', 'Kategori "' . $name . '" berhasil ditambahkan.');
    redirect('categories.php');
}

/**
 * Memproses pembaruan nama kategori.
 */
function handle_update_category(PDO $pdo, int $userId): void
{
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $name = trim((string) ($_POST['category_name'] ?? ''));

    if ($categoryId <= 0 || !user_owns_category($pdo, $userId, $categoryId)) {
        set_flash('error', 'Kategori tidak ditemukan atau Anda tidak memiliki akses.');
        redirect('categories.php');
    }

    if ($name === '') {
        set_flash('error', 'Nama kategori wajib diisi.');
        redirect('categories.php');
    }
    if (mb_strlen($name, 'UTF-8') > 100) {
        set_flash('error', 'Nama kategori maksimal 100 karakter.');
        redirect('categories.php');
    }

    $dupStmt = $pdo->prepare('
        SELECT 1 FROM categories
        WHERE user_id = :user_id AND LOWER(category_name) = LOWER(:name) AND id != :id
        LIMIT 1
    ');
    $dupStmt->execute([
        ':user_id' => $userId,
        ':name'    => $name,
        ':id'      => $categoryId,
    ]);
    if ($dupStmt->fetchColumn()) {
        set_flash('error', 'Kategori lain dengan nama tersebut sudah ada.');
        redirect('categories.php');
    }

    $stmt = $pdo->prepare('UPDATE categories SET category_name = :name WHERE id = :id AND user_id = :user_id');
    $stmt->execute([
        ':name'    => $name,
        ':id'      => $categoryId,
        ':user_id' => $userId,
    ]);

    set_flash('success', 'Kategori berhasil diperbarui.');
    redirect('categories.php');
}

/**
 * Memproses penghapusan kategori secara aman tanpa menghapus tugas pengguna.
 */
function handle_delete_category(PDO $pdo, int $userId): void
{
    $categoryId = (int) ($_POST['category_id'] ?? 0);

    if ($categoryId <= 0 || !user_owns_category($pdo, $userId, $categoryId)) {
        set_flash('error', 'Kategori tidak ditemukan atau Anda tidak memiliki akses.');
        redirect('categories.php');
    }

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE category_id = :id AND user_id = :user_id');
    $countStmt->execute([':id' => $categoryId, ':user_id' => $userId]);
    $taskCount = (int) $countStmt->fetchColumn();

    $strategy = trim((string) ($_POST['delete_strategy'] ?? ''));
    $targetCategoryId = (int) ($_POST['target_category_id'] ?? 0);

    if ($taskCount > 0) {
        if (!in_array($strategy, ['unassign', 'move'], true)) {
            set_flash('error', 'Kategori ini masih digunakan oleh tugas. Pilih cara penanganan tugas terlebih dahulu.');
            redirect('categories.php');
        }

        if ($strategy === 'move') {
            if ($targetCategoryId <= 0 || $targetCategoryId === $categoryId || !user_owns_category($pdo, $userId, $targetCategoryId)) {
                set_flash('error', 'Kategori tujuan pemindahan tugas tidak valid.');
                redirect('categories.php');
            }
        }
    }

    try {
        $pdo->beginTransaction();

        if ($taskCount > 0) {
            if ($strategy === 'move') {
                $moveStmt = $pdo->prepare('
                    UPDATE tasks
                    SET category_id = :target_id
                    WHERE category_id = :old_id AND user_id = :user_id
                ');
                $moveStmt->execute([
                    ':target_id' => $targetCategoryId,
                    ':old_id'    => $categoryId,
                    ':user_id'   => $userId,
                ]);
            } else {
                $unassignStmt = $pdo->prepare('
                    UPDATE tasks
                    SET category_id = NULL
                    WHERE category_id = :old_id AND user_id = :user_id
                ');
                $unassignStmt->execute([
                    ':old_id'  => $categoryId,
                    ':user_id' => $userId,
                ]);
            }
        }

        $delStmt = $pdo->prepare('DELETE FROM categories WHERE id = :id AND user_id = :user_id');
        $delStmt->execute([
            ':id'      => $categoryId,
            ':user_id' => $userId,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Delete category failed: ' . $e->getMessage());
        set_flash('error', 'Gagal menghapus kategori. Silakan coba lagi.');
        redirect('categories.php');
    }

    set_flash('success', 'Kategori berhasil dihapus.');
    redirect('categories.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect('categories.php');
    }

    $action = trim((string) ($_POST['action'] ?? ''));
    match ($action) {
        'create_category' => handle_create_category($pdo, $userId),
        'update_category' => handle_update_category($pdo, $userId),
        'delete_category' => handle_delete_category($pdo, $userId),
        default           => (function (): void {
            set_flash('error', 'Aksi kategori tidak valid.');
            redirect('categories.php');
        })(),
    };
}

$categories = get_user_categories($pdo, $userId);

$pageTitle = 'Categories';
$activeNav = 'categories';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div>
        <h2 class="page-hero-title">Kategori Tugas</h2>
        <p class="page-hero-subtitle">Kelompokkan tugas pribadi Anda agar lebih rapi dan mudah dipantau.</p>
    </div>
    <button type="button" class="btn btn-primary" data-open-modal="addCategoryModal">
        <?= icon('plus') ?>
        <span>Add Category</span>
    </button>
</section>

<?php if (empty($categories)): ?>
    <section class="glass-card card-pad">
        <div class="empty-state">
            <span class="empty-icon"><?= icon('folder') ?></span>
            <h3>Belum ada kategori</h3>
            <p>Buat kategori seperti Kuliah, Pekerjaan, Pribadi, atau Proyek untuk mengelompokkan tugas Anda.</p>
        </div>
    </section>
<?php else: ?>
    <section class="categories-grid" aria-label="Daftar kategori">
        <?php foreach ($categories as $cat): ?>
            <article class="glass-card category-card">
                <div>
                    <div class="category-card-top">
                        <span class="category-icon-wrap"><?= icon('folder') ?></span>
                        <span class="badge badge-secondary"><?= (int) $cat['total_tasks'] ?> tugas</span>
                    </div>
                    <h3 class="category-name"><?= e($cat['category_name']) ?></h3>
                    <p class="category-stats">
                        <?= (int) $cat['active_tasks'] ?> tugas aktif &middot; Dibuat <?= e(format_date_id(substr((string) $cat['created_at'], 0, 10))) ?>
                    </p>
                </div>

                <div class="category-actions">
                    <button
                        type="button"
                        class="btn btn-ghost btn-sm"
                        style="flex: 1;"
                        data-category-edit
                        data-id="<?= (int) $cat['id'] ?>"
                        data-name="<?= e($cat['category_name']) ?>"
                    >
                        <?= icon('edit-2') ?>
                        <span>Edit</span>
                    </button>
                    <button
                        type="button"
                        class="btn btn-ghost btn-sm icon-btn-danger"
                        style="flex: 1; color: var(--danger-text);"
                        data-category-delete
                        data-id="<?= (int) $cat['id'] ?>"
                        data-name="<?= e($cat['category_name']) ?>"
                        data-task-count="<?= (int) $cat['total_tasks'] ?>"
                    >
                        <?= icon('trash-2') ?>
                        <span>Delete</span>
                    </button>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<!-- Modal Add Category -->
<div class="modal-overlay" id="addCategoryModal" role="dialog" aria-modal="true" aria-labelledby="addCategoryLabel">
    <div class="modal-dialog modal-sm">
        <div class="modal-header">
            <h3 class="modal-title" id="addCategoryLabel">Tambah Kategori</h3>
            <button type="button" class="icon-btn" data-close-modal aria-label="Tutup modal">
                <?= icon('x') ?>
            </button>
        </div>

        <form method="POST" action="categories.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_category">

            <div class="form-group">
                <label class="form-label" for="addCategoryName">Nama Kategori <span class="form-required">*</span></label>
                <input type="text" id="addCategoryName" name="category_name" class="form-control" maxlength="100" placeholder="Contoh: Kuliah, Pekerjaan, Pribadi" required>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Category -->
<div class="modal-overlay" id="editCategoryModal" role="dialog" aria-modal="true" aria-labelledby="editCategoryLabel">
    <div class="modal-dialog modal-sm">
        <div class="modal-header">
            <h3 class="modal-title" id="editCategoryLabel">Edit Kategori</h3>
            <button type="button" class="icon-btn" data-close-modal aria-label="Tutup modal">
                <?= icon('x') ?>
            </button>
        </div>

        <form method="POST" action="categories.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_category">
            <input type="hidden" name="category_id" id="editCategoryId" value="">

            <div class="form-group">
                <label class="form-label" for="editCategoryName">Nama Kategori <span class="form-required">*</span></label>
                <input type="text" id="editCategoryName" name="category_name" class="form-control" maxlength="100" required>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Delete Category dengan Penanganan Relasi -->
<div class="modal-overlay" id="deleteCategoryModal" role="dialog" aria-modal="true" aria-labelledby="deleteCategoryLabel">
    <div class="modal-dialog modal-sm">
        <div class="modal-header">
            <h3 class="modal-title" id="deleteCategoryLabel">Hapus Kategori</h3>
            <button type="button" class="icon-btn" data-close-modal aria-label="Tutup modal">
                <?= icon('x') ?>
            </button>
        </div>

        <form method="POST" action="categories.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_category">
            <input type="hidden" name="category_id" id="deleteCategoryId" value="">

            <p id="categorySimpleConfirm" style="margin-top: 0;">
                Apakah Anda yakin ingin menghapus kategori <strong id="deleteCategoryName">ini</strong>?
            </p>

            <div id="categoryRelationSection" style="display: none;">
                <div class="strategy-box">
                    Kategori ini masih digunakan oleh <strong id="categoryRelationCount">0</strong> tugas. Pilih perlakuan untuk tugas tersebut sebelum menghapus kategori (tugas Anda tidak akan ikut terhapus):
                </div>

                <label class="radio-option">
                    <input type="radio" id="strategyUnassignRadio" name="delete_strategy" value="unassign" checked>
                    <span>
                        <strong>Kosongkan kategori tugas</strong><br>
                        <small class="form-hint">Tugas tetap tersimpan dengan label "Tanpa Kategori".</small>
                    </span>
                </label>

                <label class="radio-option">
                    <input type="radio" id="strategyMoveRadio" name="delete_strategy" value="move">
                    <span style="flex: 1;">
                        <strong>Pindahkan ke kategori lain</strong><br>
                        <small class="form-hint">Pindahkan seluruh tugas ke kategori lain milik Anda.</small>
                    </span>
                </label>

                <div class="form-group" style="margin-top: 8px;">
                    <label class="form-label" for="deleteTargetCategory">Kategori Tujuan</label>
                    <select id="deleteTargetCategory" name="target_category_id" class="form-control" disabled>
                        <option value="">-- Pilih kategori tujuan --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>"><?= e($cat['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus Kategori</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
