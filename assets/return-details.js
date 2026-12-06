(() => {
    if (!window.bootstrap?.Modal) return;

    const dialog = document.getElementById('return-details');
    const body = document.getElementById('return-details-content');
    const results = document.getElementById('return-results');
    const modal = bootstrap.Modal.getOrCreateInstance(dialog);
    let trigger;
    let request;

    function showError(message) {
        const alert = document.createElement('p');
        alert.className = 'alert alert-danger mb-0';
        alert.setAttribute('role', 'alert');
        alert.textContent = message;
        body.replaceChildren(alert);
    }

    results.addEventListener('click', async event => {
        const link = event.target.closest('[data-return-details]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        trigger = link;
        request?.abort();
        const controller = new AbortController();
        request = controller;
        const url = new URL(link.href);
        url.searchParams.set('view', 'detail');
        url.hash = '';
        body.textContent = 'Loading return details…';
        body.setAttribute('aria-busy', 'true');
        modal.show(link);

        try {
            const response = await fetch(url, { signal: controller.signal });
            if (controller.signal.aborted) return;
            if (response.redirected) {
                location.assign(response.url);
            } else if (response.ok) {
                const html = await response.text();
                if (!controller.signal.aborted) body.innerHTML = html;
            } else {
                showError(response.status === 404 ? 'Return record not found.' : 'Could not load return details.');
            }
        } catch {
            if (!controller.signal.aborted) showError('Could not load return details. Close the dialog and try again.');
        } finally {
            if (request === controller) body.removeAttribute('aria-busy');
        }
    });

    dialog.addEventListener('hide.bs.modal', () => request?.abort());
    dialog.addEventListener('hidden.bs.modal', () => {
        body.replaceChildren();
        body.removeAttribute('aria-busy');
        if (dialog.hasAttribute('data-show-details')) {
            const url = new URL(location.href);
            url.searchParams.delete('id');
            if (url.hash === '#return-details') url.hash = '';
            history.replaceState(null, '', url);
            dialog.removeAttribute('data-show-details');
        }
        (trigger?.isConnected ? trigger : document.getElementById('return-search')).focus();
    });

    if (dialog.hasAttribute('data-show-details')) modal.show();
})();
