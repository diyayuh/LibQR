(() => {
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const sidebar = toggle && document.getElementById(toggle.getAttribute('aria-controls'));
    if (!sidebar) return;

    const overlay = document.querySelector('[data-sidebar-overlay]');
    const closeButton = sidebar.querySelector('[data-sidebar-close]');
    const mobile = window.matchMedia('(width < 992px)');
    let drawerOpen = false;

    function render() {
        const open = mobile.matches && drawerOpen;
        const label = open ? 'Close navigation' : 'Open navigation';

        document.body.classList.toggle('sidebar-open', open);
        sidebar.classList.toggle('show', open);
        overlay.hidden = !open;
        overlay.classList.toggle('show', open);
        sidebar.inert = mobile.matches && !open;
        closeButton.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', label);
        toggle.title = label;
    }

    function closeDrawer(restoreFocus = true) {
        drawerOpen = false;
        render();
        if (restoreFocus) toggle.focus();
    }

    toggle.addEventListener('click', () => {
        if (!mobile.matches) return;
        if (drawerOpen) {
            closeDrawer();
            return;
        }
        drawerOpen = true;
        render();
        closeButton.focus();
    });

    closeButton.addEventListener('click', () => closeDrawer());
    overlay.addEventListener('click', () => closeDrawer());
    sidebar.addEventListener('click', (event) => {
        if (drawerOpen && event.target.closest('a[href]')) closeDrawer();
    });
    sidebar.querySelector('[data-sidebar-logout]')?.addEventListener('click', () => {
        if (drawerOpen) closeDrawer();
        document.getElementById('admin-logout').showModal();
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

(() => {
    const notificationMenu = document.querySelector('[data-student-notification-menu]');
    if (notificationMenu) {
        const expandButton = notificationMenu.querySelector('[data-expand-notifications]');
        if (expandButton) {
            const preview = notificationMenu.querySelector('[data-notification-preview]');
            const history = notificationMenu.querySelector('[data-notification-history]');
            const status = notificationMenu.querySelector('[data-notification-status]');

            async function loadNotificationPage(page, focusHistory = false) {
                expandButton.setAttribute('aria-disabled', 'true');
                history.setAttribute('aria-busy', 'true');
                status.textContent = 'Loading notifications…';
                try {
                    const response = await fetch(`notifications.php?view=inline&page=${encodeURIComponent(page)}`, {
                        redirect: 'error'
                    });
                    if (!response.ok) throw new Error('Unable to load notifications');
                    history.innerHTML = await response.text();
                    preview.hidden = true;
                    history.hidden = false;
                    expandButton.setAttribute('aria-expanded', 'true');
                    expandButton.textContent = 'Show recent notifications';
                    status.textContent = '';
                    if (focusHistory && notificationMenu.open) history.focus();
                } catch {
                    status.textContent = 'Could not load notifications. Please try again.';
                } finally {
                    expandButton.removeAttribute('aria-disabled');
                    history.removeAttribute('aria-busy');
                }
            }

            expandButton.addEventListener('click', () => {
                if (history.hasAttribute('aria-busy')) return;
                if (history.hidden) {
                    loadNotificationPage(1, true);
                } else {
                    history.hidden = true;
                    preview.hidden = false;
                    expandButton.setAttribute('aria-expanded', 'false');
                    expandButton.textContent = 'View all notifications';
                    status.textContent = '';
                }
            });

            history.addEventListener('click', event => {
                const link = event.target.closest('.student-notification-pagination a');
                if (!link) return;
                event.preventDefault();
                if (!history.hasAttribute('aria-busy')) {
                    loadNotificationPage(new URL(link.href).searchParams.get('page') ?? 1, true);
                }
            });
        }

        document.addEventListener('pointerdown', event => {
            if (!notificationMenu.contains(event.target)) notificationMenu.open = false;
        });
        notificationMenu.addEventListener('keydown', event => {
            if (event.key === 'Escape' && notificationMenu.open) {
                event.preventDefault();
                notificationMenu.open = false;
                notificationMenu.querySelector('summary').focus();
            }
        });
    }

    const menu = document.querySelector('[data-admin-account], [data-student-account]');
    if (!menu) return;

    const summary = menu.querySelector('summary');
    const dropdown = menu.querySelector('.admin-account-dropdown');
    const supportsPopover = typeof dropdown.showPopover === 'function';
    if (supportsPopover) {
        dropdown.setAttribute('popover', 'manual');

        // Use the top layer so the header cannot clip the menu.
        function positionDropdown() {
            if (!menu.open || !dropdown.matches(':popover-open')) return;

            const trigger = summary.getBoundingClientRect();
            const { clientWidth, clientHeight } = document.documentElement;
            const gap = 6;
            const gutter = 8;
            if (trigger.bottom <= 0 || trigger.top >= clientHeight) {
                menu.open = false;
                return;
            }

            const below = Math.min(clientHeight - gutter, Math.max(gutter, trigger.bottom + gap));
            const above = Math.max(gutter, Math.min(clientHeight - gutter, trigger.top - gap));
            const roomBelow = clientHeight - gutter - below;
            const roomAbove = above - gutter;
            const placeAbove = dropdown.scrollHeight + 2 > roomBelow && roomAbove > roomBelow;
            dropdown.style.maxHeight = `${placeAbove ? roomAbove : roomBelow}px`;

            const { width, height } = dropdown.getBoundingClientRect();
            dropdown.style.left = `${Math.max(gutter, Math.min(trigger.right - width, clientWidth - width - gutter))}px`;
            dropdown.style.top = `${placeAbove ? above - height : below}px`;
        }

        function syncDropdown() {
            if (menu.open) {
                if (!dropdown.matches(':popover-open')) dropdown.showPopover();
                positionDropdown();
            } else if (dropdown.matches(':popover-open')) {
                dropdown.hidePopover();
            }
        }

        menu.addEventListener('toggle', syncDropdown);
        window.addEventListener('resize', positionDropdown);
        window.addEventListener('scroll', positionDropdown, { passive: true });
        syncDropdown();
    }

    function closeMenu(restoreFocus = false) {
        menu.open = false;
        if (supportsPopover && dropdown.matches(':popover-open')) dropdown.hidePopover();
        if (restoreFocus) summary.focus();
    }

    document.addEventListener('pointerdown', event => {
        if (!menu.contains(event.target)) closeMenu();
    });
    menu.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.open) {
            event.preventDefault();
            closeMenu(true);
        }
    });

    for (const button of menu.querySelectorAll('[data-account-dialog-target]')) {
        const dialog = document.getElementById(button.dataset.accountDialogTarget);
        const closeButtonOnly = dialog.getAttribute('closedby') === 'none';
        button.addEventListener('click', () => {
            closeMenu();
            if (closeButtonOnly) summary.focus();
            dialog.showModal();
        });
        dialog.addEventListener('close', () => summary.focus());
        if (closeButtonOnly) dialog.addEventListener('cancel', event => event.preventDefault());
        dialog.addEventListener('click', event => {
            if (event.target.closest('[data-account-dialog-close]')) {
                event.preventDefault();
                dialog.close();
                summary.focus();
            } else if (!closeButtonOnly && event.target === dialog) {
                dialog.close();
            }
        });
    }
    document.querySelector('[data-open-account-dialog]')?.showModal();
})();

function enhanceLibraryTables(root) {
    for (const table of root.querySelectorAll('.table-responsive table:not(.student-records-table, .library-table-stacked)')) {
        const headers = Array.from(table.tHead?.rows[0]?.cells ?? []);
        if (!headers.length || table.tHead.rows.length !== 1 || headers.some(cell => cell.colSpan !== 1)) continue;

        table.classList.add('library-table-stacked');
        table.setAttribute('role', 'table');
        table.tHead.setAttribute('role', 'rowgroup');
        table.tHead.rows[0].setAttribute('role', 'row');
        const labels = headers.map(header => {
            header.setAttribute('role', 'columnheader');
            if (header.querySelector('input, button, select, a')) {
                header.classList.add('mobile-table-header-control');
                table.classList.add('mobile-table-has-controls');
                return 'Select copy';
            }
            return header.textContent.trim();
        });

        for (const body of table.tBodies) {
            body.setAttribute('role', 'rowgroup');
            const decorate = () => {
                for (const row of body.rows) {
                    if (row.dataset.mobileTableReady) continue;
                    row.dataset.mobileTableReady = 'true';
                    row.setAttribute('role', 'row');
                    for (let index = 0; index < row.cells.length; index++) {
                        const cell = row.cells[index];
                        cell.setAttribute('role', 'cell');
                        if (row.cells.length !== labels.length || cell.colSpan !== 1) continue;
                        const label = document.createElement('span');
                        label.className = 'mobile-table-label';
                        label.setAttribute('aria-hidden', 'true');
                        label.textContent = labels[index];
                        const value = document.createElement('div');
                        value.className = 'mobile-table-value';
                        value.append(...cell.childNodes);
                        cell.append(label, value);
                    }
                }
            };
            decorate();
            new MutationObserver(decorate).observe(body, { childList: true });
        }
    }
}

enhanceLibraryTables(document);
document.addEventListener('library:results-updated', event => enhanceLibraryTables(event.target));
