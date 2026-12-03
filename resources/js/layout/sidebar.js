// Sidebar collapse/toggle behaviour and Feather icon bootstrapping.

// Initialize Feather Icons and simplify sidebar toggle behavior
document.addEventListener('DOMContentLoaded', function() {
    if (typeof feather !== 'undefined' && typeof feather.replace === 'function') {
        feather.replace();
    }

    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const content = document.getElementById('content');
    const topBar = document.querySelector('.top-bar');
    const overlay = document.querySelector('.sidebar-overlay');

    const isMobile = () => window.innerWidth < 768;

    const openMobile = () => {
        if (!sidebar) return;
        sidebar.classList.add('show');
        sidebar.classList.remove('collapsed');
        document.body.style.overflow = 'hidden';
    };

    const closeMobile = () => {
        if (!sidebar) return;
        sidebar.classList.remove('show');
        sidebar.classList.add('collapsed');
        document.body.style.overflow = '';
    };

    // Initial state for mobile
    if (sidebar && isMobile()) {
        sidebar.classList.add('collapsed');
        sidebar.classList.remove('show');
    }

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            if (isMobile()) {
                sidebar.classList.contains('show') ? closeMobile() : openMobile();
                return;
            }

            const collapsed = sidebar.classList.toggle('collapsed');
            if (collapsed) sidebar.classList.remove('show');
            else sidebar.classList.add('show');
            if (content) content.classList.toggle('content-shifted');
            if (topBar) topBar.classList.toggle('content-shifted');
        });
    }

    if (sidebarCloseBtn) sidebarCloseBtn.addEventListener('click', closeMobile);
    if (overlay) overlay.addEventListener('click', closeMobile);

    document.addEventListener('click', function(event) {
        if (!sidebar) return;
        const clickInside = sidebar.contains(event.target);
        const clickToggle = toggleBtn && toggleBtn.contains(event.target);
        const clickOverlay = overlay && overlay.contains(event.target);
        if (!clickInside && !clickToggle && !clickOverlay && isMobile() && sidebar.classList
            .contains('show')) {
            closeMobile();
        }
    });

    const reinitFeather = () => {
        if (typeof feather !== 'undefined' && typeof feather.replace === 'function') {
            feather.replace();
        }
    };
    document.querySelectorAll('.dropdown').forEach(d => d.addEventListener('shown.bs.dropdown',
        reinitFeather));
    document.querySelectorAll('.modal').forEach(m => m.addEventListener('shown.bs.modal', reinitFeather));
    document.querySelectorAll('.sidebar .collapse').forEach(s => s.addEventListener('shown.bs.collapse',
        reinitFeather));

    // Auto-open active submenu on page load
    document.querySelectorAll('.sidebar .collapse.show').forEach(menu => {
        const toggler = document.querySelector('[href="#' + menu.id + '"]');
        if (toggler) toggler.setAttribute('aria-expanded', 'true');
    });

    window.addEventListener('resize', function() {
        if (isMobile()) {
            if (topBar) topBar.classList.remove('content-shifted');
            if (content) content.classList.remove('content-shifted');
            if (sidebar && !sidebar.classList.contains('show')) sidebar.classList.add('collapsed');
        } else {
            if (sidebar && sidebar.classList.contains('collapsed')) {
                if (topBar) topBar.classList.add('content-shifted');
                if (content) content.classList.add('content-shifted');
            } else {
                if (topBar) topBar.classList.remove('content-shifted');
                if (content) content.classList.remove('content-shifted');
            }
            document.body.style.overflow = '';
        }
    });
});
