/**
 * Ngapain UI Interaction Script
 * Hanya menangani interaksi UI: drawer sidebar, dropdown akun, modal, konfirmasi hapus, dan alert.
 */
(function () {
    'use strict';

    // 1. Mobile Sidebar Drawer
    const sidebar = document.getElementById('appSidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

    function setSidebarOpen(isOpen) {
        if (!sidebar || !sidebarBackdrop) return;
        sidebar.classList.toggle('is-open', isOpen);
        sidebarBackdrop.classList.toggle('is-open', isOpen);
        if (mobileMenuBtn) {
            mobileMenuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    }

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', () => setSidebarOpen(true));
    }
    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', () => setSidebarOpen(false));
    }
    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', () => setSidebarOpen(false));
    }

    // 2. Account Dropdown Menu
    const accountMenuBtn = document.getElementById('accountMenuBtn');
    const accountDropdown = document.getElementById('accountDropdown');

    if (accountMenuBtn && accountDropdown) {
        accountMenuBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            const isOpen = accountDropdown.classList.toggle('is-open');
            accountMenuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', (event) => {
            if (!accountDropdown.contains(event.target) && !accountMenuBtn.contains(event.target)) {
                accountDropdown.classList.remove('is-open');
                accountMenuBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // 3. Auto-dismiss & manual dismiss alerts
    document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertBox = btn.closest('.alert');
            if (alertBox) alertBox.remove();
        });
    });

    document.querySelectorAll('.alert[data-auto-dismiss="true"]').forEach((alertBox) => {
        window.setTimeout(() => {
            alertBox.style.transition = 'opacity 0.25s ease';
            alertBox.style.opacity = '0';
            window.setTimeout(() => alertBox.remove(), 260);
        }, 5000);
    });

    // 4. Generic Modal Open / Close Helpers
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput) {
            window.setTimeout(() => firstInput.focus(), 40);
        }
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.remove('is-open');
        if (!document.querySelector('.modal-overlay.is-open')) {
            document.body.style.overflow = '';
        }
    }

    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            openModal(trigger.getAttribute('data-open-modal'));
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            closeModal(trigger.closest('.modal-overlay'));
        });
    });

    document.querySelectorAll('.modal-overlay').forEach((overlay) => {
        overlay.addEventListener('click', (event) => {
            if (event.target === overlay) {
                closeModal(overlay);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setSidebarOpen(false);
            document.querySelectorAll('.modal-overlay.is-open').forEach(closeModal);
        }
    });

    // 5. Populate Edit / Detail / Delete Task Modals
    document.querySelectorAll('[data-task-view]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById('viewTaskModal');
            if (!modal) return;

            document.getElementById('viewTaskTitle').textContent = btn.dataset.title || '-';
            document.getElementById('viewTaskCategory').textContent = btn.dataset.category || 'Tanpa Kategori';
            document.getElementById('viewTaskPriority').textContent = btn.dataset.priority || '-';
            document.getElementById('viewTaskStatus').textContent = btn.dataset.status || '-';
            document.getElementById('viewTaskDeadline').textContent = btn.dataset.deadlineLabel || 'Tidak ada deadline';
            document.getElementById('viewTaskDescription').textContent = btn.dataset.description || 'Tidak ada deskripsi tambahan.';
            document.getElementById('viewTaskCreated').textContent = btn.dataset.created || '-';
            document.getElementById('viewTaskUpdated').textContent = btn.dataset.updated || '-';

            openModal('viewTaskModal');
        });
    });

    document.querySelectorAll('[data-task-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById('editTaskModal');
            if (!modal) return;

            document.getElementById('editTaskId').value = btn.dataset.id || '';
            document.getElementById('editTaskTitle').value = btn.dataset.title || '';
            document.getElementById('editTaskDescription').value = btn.dataset.description || '';
            document.getElementById('editTaskCategory').value = btn.dataset.categoryId || '';
            document.getElementById('editTaskPriority').value = btn.dataset.priority || 'Medium';
            document.getElementById('editTaskStatus').value = btn.dataset.status || 'Pending';
            document.getElementById('editTaskDeadline').value = btn.dataset.deadline || '';

            openModal('editTaskModal');
        });
    });

    document.querySelectorAll('[data-task-delete]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById('deleteTaskModal');
            if (!modal) return;

            document.getElementById('deleteTaskId').value = btn.dataset.id || '';
            document.getElementById('deleteTaskTitle').textContent = btn.dataset.title || 'tugas ini';

            openModal('deleteTaskModal');
        });
    });

    // 6. Populate Edit / Delete Category Modals
    document.querySelectorAll('[data-category-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById('editCategoryModal');
            if (!modal) return;

            document.getElementById('editCategoryId').value = btn.dataset.id || '';
            document.getElementById('editCategoryName').value = btn.dataset.name || '';

            openModal('editCategoryModal');
        });
    });

    document.querySelectorAll('[data-category-delete]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById('deleteCategoryModal');
            if (!modal) return;

            const catId = btn.dataset.id || '';
            const catName = btn.dataset.name || '';
            const taskCount = parseInt(btn.dataset.taskCount || '0', 10);

            document.getElementById('deleteCategoryId').value = catId;
            document.getElementById('deleteCategoryName').textContent = catName;

            const relationSection = document.getElementById('categoryRelationSection');
            const simpleConfirmText = document.getElementById('categorySimpleConfirm');
            const relationCountText = document.getElementById('categoryRelationCount');
            const targetSelect = document.getElementById('deleteTargetCategory');
            const moveRadio = document.getElementById('strategyMoveRadio');
            const unassignRadio = document.getElementById('strategyUnassignRadio');

            if (taskCount > 0 && relationSection) {
                relationSection.style.display = 'block';
                if (simpleConfirmText) simpleConfirmText.style.display = 'none';
                if (relationCountText) relationCountText.textContent = String(taskCount);

                if (unassignRadio) unassignRadio.checked = true;

                // Disable moving into the category being deleted
                if (targetSelect) {
                    let availableOther = 0;
                    Array.from(targetSelect.options).forEach((opt) => {
                        const isSame = opt.value === catId;
                        opt.disabled = isSame;
                        opt.hidden = isSame;
                        if (!isSame && opt.value !== '') {
                            availableOther += 1;
                        }
                    });
                    targetSelect.value = '';
                    targetSelect.disabled = true;
                    if (moveRadio) {
                        moveRadio.disabled = availableOther === 0;
                    }
                }
            } else {
                if (relationSection) relationSection.style.display = 'none';
                if (simpleConfirmText) simpleConfirmText.style.display = 'block';
            }

            openModal('deleteCategoryModal');
        });
    });

    // Enable/disable target category dropdown when radio changes
    const strategyRadios = document.querySelectorAll('input[name="delete_strategy"]');
    const deleteTargetCategory = document.getElementById('deleteTargetCategory');
    if (strategyRadios.length && deleteTargetCategory) {
        strategyRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                const isMove = radio.value === 'move' && radio.checked;
                deleteTargetCategory.disabled = !isMove;
                deleteTargetCategory.required = isMove;
            });
        });
    }
})();
