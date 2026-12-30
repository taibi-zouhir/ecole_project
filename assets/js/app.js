/* assets/js/app.js */

document.addEventListener('DOMContentLoaded', function () {
    // Sidebar Mobile Toggle
    const sidebarToggleBtn = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('sidebar');

    if (sidebarToggleBtn && sidebar) {
        sidebarToggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }

    // Sidebar Active Link Click
    const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
    sidebarLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
            // Visually activate the clicked link immediately
            document.querySelectorAll('.sidebar-menu li').forEach(function (li) {
                li.classList.remove('active');
            });
            if (this.parentElement) {
                this.parentElement.classList.add('active');
            }
            // Close sidebar on mobile
            if (sidebar && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        });
    });

    // Auto-dismiss alerts after 5 seconds
    const autoAlerts = document.querySelectorAll('.alert-dismissible.auto-dismiss');
    autoAlerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Delete confirmation prompt hook
    const confirmDeleteBtns = document.querySelectorAll('.btn-confirm-delete');
    confirmDeleteBtns.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            const message = btn.getAttribute('data-confirm-msg') || 'Êtes-vous sûr de vouloir supprimer cet élément ?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
});
