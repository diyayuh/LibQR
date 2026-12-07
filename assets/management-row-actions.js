(() => {
    function positionRowActions(menu) {
        const button = menu.previousElementSibling;
        const anchor = button.getBoundingClientRect();
        const viewport = document.documentElement;
        const edge = 8;
        const gap = 6;
        const bounds = button.closest('.table-responsive').getBoundingClientRect();
        if (anchor.bottom <= Math.max(0, bounds.top) || anchor.top >= Math.min(viewport.clientHeight, bounds.bottom)
            || anchor.right <= Math.max(0, bounds.left) || anchor.left >= Math.min(viewport.clientWidth, bounds.right)) {
            menu.hidePopover();
            return;
        }

        const below = viewport.clientHeight - anchor.bottom - gap - edge;
        const above = anchor.top - gap - edge;
        const openAbove = below < menu.scrollHeight && above > below;
        menu.style.maxHeight = Math.max(0, openAbove ? above : below) + 'px';
        menu.style.left = Math.max(edge, Math.min(anchor.right - menu.offsetWidth,
            viewport.clientWidth - menu.offsetWidth - edge)) + 'px';
        menu.style.top = (openAbove ? anchor.top - gap - menu.offsetHeight : anchor.bottom + gap) + 'px';
    }

    document.addEventListener('beforetoggle', event => {
        const menu = event.target;
        if (event.newState === 'open' && menu.matches('.management-row-actions')) {
            requestAnimationFrame(() => {
                if (menu.matches(':popover-open')) positionRowActions(menu);
            });
        }
    }, true);

    function repositionRowActions(event) {
        const menu = document.querySelector('.management-row-actions:popover-open');
        if (menu && event.target !== menu) positionRowActions(menu);
    }
    window.addEventListener('resize', repositionRowActions);
    window.addEventListener('scroll', repositionRowActions, true);

    document.addEventListener('show.bs.modal', event => {
        const menu = event.relatedTarget?.closest('.management-row-actions');
        if (!menu || event.defaultPrevented) return;
        const trigger = menu.previousElementSibling;
        for (const openMenu of document.querySelectorAll('.management-row-actions:popover-open')) {
            openMenu.hidePopover();
        }
        event.target.addEventListener('hidden.bs.modal', () => trigger.focus(), { once: true });
    });
})();
