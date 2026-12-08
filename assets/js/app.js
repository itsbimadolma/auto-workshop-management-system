/* Auto Workshop Management System — app.js */
'use strict';

// ─── Dark Mode ─────────────────────────────────────────
const THEME_KEY = 'aw_theme';

function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem(THEME_KEY, theme);
    const icon = document.getElementById('themeIcon');
    if (icon) icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
}

function toggleTheme() {
    const current = localStorage.getItem(THEME_KEY) || 'light';
    applyTheme(current === 'dark' ? 'light' : 'dark');
}

// Apply saved theme immediately
(function () {
    const saved = localStorage.getItem(THEME_KEY) || 'light';
    applyTheme(saved);
})();

// ─── Sidebar Mobile Toggle ──────────────────────────────
function toggleSidebar() {
    document.querySelector('.sidebar')?.classList.toggle('active');
}

// Close sidebar on outside click (mobile)
document.addEventListener('click', function (e) {
    const sidebar = document.querySelector('.sidebar');
    const toggle  = document.getElementById('sidebarToggle');
    if (sidebar && toggle && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove('active');
    }
});

// ─── Notification Dropdown ─────────────────────────────
function toggleNotifications(e) {
    e.stopPropagation();
    const dropdown = document.getElementById('notifDropdown');
    if (!dropdown) return;
    closeAllDropdowns(dropdown);
    dropdown.classList.toggle('d-none');
}

function closeAllDropdowns(except = null) {
    document.querySelectorAll('.dropdown-panel').forEach(d => {
        if (d !== except) d.classList.add('d-none');
    });
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('.notif-wrapper') && !e.target.closest('#userDropdown')) {
        closeAllDropdowns();
    }
});

// Mark all notifications as read
function markAllRead() {
    // Determine path based on current location
    const path = window.location.pathname.includes('/admin/') || window.location.pathname.includes('/customer/') 
        ? '../includes/mark_notifications_read.php' 
        : 'includes/mark_notifications_read.php';

    fetch(path, { method: 'POST' })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('notifBadge')?.remove();
                document.querySelectorAll('.notif-item').forEach(n => {
                    n.style.background = 'transparent';
                    n.querySelector('.notif-dot')?.remove();
                });
                document.querySelector('.bell-unread')?.classList.remove('bell-unread');
            }
        })
        .catch(() => {});
}

// ─── User Dropdown ──────────────────────────────────────
function toggleUserMenu(e) {
    e.stopPropagation();
    const menu = document.getElementById('userDropdown');
    if (!menu) return;
    closeAllDropdowns(menu);
    menu.classList.toggle('d-none');
}

// ─── Form Validation ───────────────────────────────────
function initFormValidation() {
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', function (e) {
            let valid = true;
            form.querySelectorAll('[required]').forEach(field => {
                clearFieldError(field);
                if (!field.value.trim()) {
                    showFieldError(field, 'This field is required.');
                    valid = false;
                }
            });
            // Password confirm check
            const pwd = form.querySelector('[name="password"]');
            const cpwd = form.querySelector('[name="confirm_password"]');
            if (pwd && cpwd && pwd.value && cpwd.value && pwd.value !== cpwd.value) {
                showFieldError(cpwd, 'Passwords do not match.');
                valid = false;
            }
            // Email format
            form.querySelectorAll('[type="email"]').forEach(ef => {
                if (ef.value && !/.+@.+\..+/.test(ef.value)) {
                    showFieldError(ef, 'Enter a valid email address.');
                    valid = false;
                }
            });
            if (!valid) e.preventDefault();
        });
    });
}

function showFieldError(field, msg) {
    field.style.borderColor = 'var(--error)';
    let err = field.nextElementSibling;
    if (!err || !err.classList.contains('field-error')) {
        err = document.createElement('p');
        err.className = 'field-error';
        err.style.cssText = 'color:var(--error);font-size:.75rem;margin-top:.25rem;';
        field.insertAdjacentElement('afterend', err);
    }
    err.textContent = msg;
}

function clearFieldError(field) {
    field.style.borderColor = '';
    const next = field.nextElementSibling;
    if (next?.classList.contains('field-error')) next.remove();
}

// ─── Live Table Search ─────────────────────────────────
function initTableSearch() {
    document.querySelectorAll('[data-search-table]').forEach(input => {
        const tableId = input.dataset.searchTable;
        const table   = document.getElementById(tableId);
        if (!table) return;
        input.addEventListener('input', function () {
            const q = this.value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    });
}

// ─── Auto-dismiss Alerts ───────────────────────────────
function initAlertAutoDismiss() {
    document.querySelectorAll('.alert-auto').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });
}

// ─── Confirm Dialogs ───────────────────────────────────
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-confirm]');
    if (btn && !confirm(btn.dataset.confirm)) e.preventDefault();
});

// ─── Status Badge Colors ───────────────────────────────
function getStatusBadgeClass(status) {
    const map = {
        'Pending': 'badge-pending',
        'Under Inspection': 'badge-inspection',
        'In Progress': 'badge-progress',
        'Waiting for Parts': 'badge-pending',
        'Completed': 'badge-completed',
        'Delivered': 'badge-completed'
    };
    return map[status] || 'badge-pending';
}

// ─── Invoice Live Total Calculator ────────────────────
function initInvoiceCalculator() {
    const labor = document.getElementById('labor_charges');
    const parts = document.getElementById('parts_cost');
    const taxPc = document.getElementById('tax_percentage');
    const totEl = document.getElementById('live_total');
    if (!labor || !parts || !totEl) return;

    function recalc() {
        const l = parseFloat(labor.value) || 0;
        const p = parseFloat(parts.value) || 0;
        const t = parseFloat(taxPc?.value) || 0;
        const sub = l + p;
        const tax = sub * (t / 100);
        totEl.textContent = 'Rs. ' + (sub + tax).toFixed(2);
    }
    [labor, parts, taxPc].forEach(el => el?.addEventListener('input', recalc));
    recalc();
}

// ─── Profile Photo Preview ─────────────────────────────
function initPhotoPreview() {
    const fileInput = document.getElementById('profile_photo');
    const preview   = document.getElementById('photoPreview');
    if (!fileInput || !preview) return;
    fileInput.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = e => {
                preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
}

// ─── Init ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    initFormValidation();
    initTableSearch();
    initAlertAutoDismiss();
    initInvoiceCalculator();
    initPhotoPreview();
});
