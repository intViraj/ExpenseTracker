/**
 * assets/js/script.js
 * ------------------------------------------------------------------
 * Client-side helpers for the Personal Expense Tracker
 * ------------------------------------------------------------------
 */

document.addEventListener('DOMContentLoaded', function () {

    // ================================================================
    // 1. Sidebar Toggle (mobile)
    // ================================================================
    const sidebar        = document.getElementById('sidebar');
    const sidebarToggle  = document.getElementById('sidebarToggle');

    // Create overlay element dynamically
    const overlay = document.createElement('div');
    overlay.id = 'sidebarOverlay';
    document.body.appendChild(overlay);

    function openSidebar() {
        sidebar && sidebar.classList.add('show');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden'; // prevent background scroll
    }

    function closeSidebar() {
        sidebar && sidebar.classList.remove('show');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            if (sidebar && sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    overlay.addEventListener('click', closeSidebar);

    // Close sidebar when a nav link is clicked on mobile
    if (sidebar) {
        sidebar.querySelectorAll('.nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) closeSidebar();
            });
        });
    }

    // ================================================================
    // 2. Password Visibility Toggle
    // ================================================================
    document.querySelectorAll('.toggle-pw').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            const input    = document.getElementById(targetId);
            if (!input) return;

            if (input.type === 'password') {
                input.type = 'text';
                btn.querySelector('i').className = 'bi bi-eye-slash';
            } else {
                input.type = 'password';
                btn.querySelector('i').className = 'bi bi-eye';
            }
        });
    });

    // ================================================================
    // 3. Delete Confirmation
    // ================================================================
    document.querySelectorAll('.confirm-delete').forEach(function (link) {
        link.addEventListener('click', function (e) {
            if (!confirm('Are you sure you want to delete this transaction? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // ================================================================
    // 4. Auto-dismiss Flash Alerts after 4 seconds
    // ================================================================
    document.querySelectorAll('.alert.alert-success, .alert.alert-danger').forEach(function (alert) {
        // Only auto-dismiss success messages (keep errors visible)
        if (alert.classList.contains('alert-success')) {
            setTimeout(function () {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                bsAlert && bsAlert.close();
            }, 4000);
        }
    });

    // ================================================================
    // 5. Amount field: prevent negative values
    // ================================================================
    document.querySelectorAll('input[type="number"][name="amount"]').forEach(function (input) {
        input.addEventListener('input', function () {
            if (parseFloat(this.value) < 0) this.value = '';
        });
    });

    // ================================================================
    // 6. Form validation feedback (Bootstrap style)
    // ================================================================
    document.querySelectorAll('form[novalidate]').forEach(function (form) {
        // Skip forms that have their own submit handler (addTransactionForm handled inline)
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // ================================================================
    // 7. Active sidebar link highlight (extra safety for direct loads)
    // ================================================================
    const path = window.location.pathname;
    document.querySelectorAll('#sidebar .nav-link').forEach(function (link) {
        if (link.getAttribute('href') && path.endsWith(link.getAttribute('href').replace(/^.*\//, ''))) {
            link.classList.add('active');
        }
    });

});
