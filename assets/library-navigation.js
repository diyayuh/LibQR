(() => {
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const sidebar = document.getElementById(toggle.getAttribute('aria-controls'));
    const overlay = document.querySelector('[data-sidebar-overlay]');
    const closeButton = sidebar.querySelector('[data-sidebar-close]');
    const mobile = window.matchMedia('(width < 992px)');
    let drawerOpen = false;

    function render() {
        const open = mobile.matches && drawerOpen;

        document.body.classList.toggle('sidebar-open', open);
        sidebar.classList.toggle('show', open);
        overlay.hidden = !open;
        overlay.classList.toggle('show', open);
        sidebar.inert = mobile.matches && !open;
        closeButton.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    }

    function closeDrawer(restoreFocus = true) {
        drawerOpen = false;
        render();
        if (restoreFocus) toggle.focus();
    }

    toggle.addEventListener('click', () => {
        if (!mobile.matches) return;
        drawerOpen = true;
        render();
        closeButton.focus();
    });

    closeButton.addEventListener('click', () => closeDrawer());
    overlay.addEventListener('click', () => closeDrawer());
    sidebar.addEventListener('click', (event) => {
        if (drawerOpen && event.target.closest('a[href]')) closeDrawer();
    });

    document.addEventListener('keydown', (event) => {
        if (!drawerOpen) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            closeDrawer();
        }
        if (event.key === 'Tab') {
            const items = sidebar.querySelectorAll('button:not([hidden]), a[href]');
            const boundary = event.shiftKey ? items[0] : items[items.length - 1];
            if (document.activeElement === boundary || !sidebar.contains(document.activeElement)) {
                event.preventDefault();
                (event.shiftKey ? items[items.length - 1] : items[0]).focus();
            }
        }
    });

    mobile.addEventListener('change', () => closeDrawer(mobile.matches && sidebar.contains(document.activeElement)));
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) closeDrawer(false);
    });
    render();
})();

