document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
        const message = element.dataset.confirm;

        if (!confirm(message)) {
            event.preventDefault();
        }
    });
});


/* Mobile sidebar drawer */
(() => {
    const body = document.body;
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');
    const sidebar = document.getElementById('mainSidebar');

    if (!toggle || !sidebar) {
        return;
    }

    const openSidebar = () => {
        body.classList.add('sidebar-open');
        toggle.setAttribute('aria-expanded', 'true');
    };

    const closeSidebar = () => {
        body.classList.remove('sidebar-open');
        toggle.setAttribute('aria-expanded', 'false');
    };

    toggle.addEventListener('click', () => {
        if (body.classList.contains('sidebar-open')) {
            closeSidebar();
            return;
        }

        openSidebar();
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeSidebar);
    });

    sidebar.querySelectorAll('nav a').forEach((link) => {
        link.addEventListener('click', closeSidebar);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) {
            closeSidebar();
        }
    });
})();
