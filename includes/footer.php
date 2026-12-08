<?php
/**
 * Template footer dan navigasi mobile aplikasi Ngapain.
 */
$mobileNavItems = [
    ['key' => 'dashboard',  'label' => 'Dashboard',  'href' => app_path('dashboard.php'),  'icon' => 'layout-dashboard'],
    ['key' => 'tasks',      'label' => 'Tasks',      'href' => app_path('tasks.php'),      'icon' => 'check-square'],
    ['key' => 'categories', 'label' => 'Kategori',   'href' => app_path('categories.php'), 'icon' => 'folder'],
    ['key' => 'profile',    'label' => 'Profil',     'href' => app_path('profile.php'),    'icon' => 'user'],
];
?>
            </main>

            <footer class="app-footer">
                <span>Ngapain &copy; <?= date('Y') ?> &middot; Manajemen Tugas Pribadi</span>
            </footer>
        </div>
    </div>

    <nav class="mobile-bottom-nav glass-panel" aria-label="Navigasi cepat mobile">
        <?php foreach ($mobileNavItems as $item): ?>
            <?php $isActive = ($activeNav === $item['key']); ?>
            <a href="<?= e($item['href']) ?>" class="mobile-nav-item <?= $isActive ? 'is-active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                <?= icon($item['icon']) ?>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <script src="<?= e(app_path('assets/js/script.js')) ?>"></script>
</body>
</html>
