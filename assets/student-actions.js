(() => {
    const dialog = document.getElementById('student-action-dialog');
    if (!window.bootstrap?.Modal) return;

    const modal = bootstrap.Modal.getOrCreateInstance(dialog);
    const title = document.getElementById('student-action-title');
    const body = document.getElementById('student-action-body');
    const search = document.getElementById('student-search');
    let trigger;
    let loadRequest;
    let saving = false;

    function fragmentUrl(href) {
        const url = new URL(href, location.href);
        url.searchParams.set('view', 'dialog');
        return url;
    }

    function showError(message) {
        const alert = document.createElement('div');
        alert.className = 'alert alert-danger mb-0';
        alert.setAttribute('role', 'alert');
        alert.textContent = message;
        body.prepend(alert);
    }

    function showForm(html) {
        body.innerHTML = html;
        const registrationForm = body.querySelector('#studentForm');
        if (registrationForm && typeof bindStudentRegistrationForm === 'function') {
            bindStudentRegistrationForm(registrationForm);
        }
    }

    async function loadAction(link) {
        loadRequest?.abort();
        const request = new AbortController();
        loadRequest = request;
        trigger = link;
        title.textContent = link.dataset.studentDialog;
        body.textContent = 'Loading student record…';
        body.setAttribute('aria-busy', 'true');
        modal.show(link);

        try {
            const response = await fetch(fragmentUrl(link.href), { signal: request.signal });
            const html = await response.text();
            if (request.signal.aborted) return;
            if (response.redirected) {
                location.assign(response.url);
            } else if (response.headers.get('X-Student-Dialog') === '1') {
                showForm(html);
            } else {
                body.replaceChildren();
                showError(response.status === 404 ? 'Student record not found.' : 'Could not load this action. Close the dialog and try again.');
            }
        } catch (error) {
            if (request.signal.aborted) return;
            body.replaceChildren();
            showError('Could not load this action. Close the dialog and try again.');
        } finally {
            if (loadRequest === request) body.removeAttribute('aria-busy');
        }
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('[data-student-dialog]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        void loadAction(link);
    });

    body.addEventListener('submit', async event => {
        if (event.defaultPrevented) return;
        event.preventDefault();
        if (saving) return;

        const form = event.target;
        const data = new FormData(form);
        const submit = form.querySelector('button[type="submit"]');
        saving = true;
        submit.disabled = true;
        body.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(fragmentUrl(form.action), { method: 'POST', body: data });
            if (response.redirected) {
                const destination = new URL(response.url);
                const query = search.value.trim();
                if (destination.origin === location.origin && destination.pathname === location.pathname && query) {
                    destination.searchParams.set('search', query);
                }
                location.assign(destination);
                return;
            }
            if (response.headers.get('X-Student-Dialog') === '1') {
                showForm(await response.text());
            } else {
                showError(response.status === 403 ? 'Refresh the page and try again.' : 'Could not complete this action.');
            }
        } catch {
            showError('Could not confirm the result. Check the student list before trying again.');
        } finally {
            saving = false;
            submit.disabled = false;
            body.removeAttribute('aria-busy');
        }
    });

    dialog.addEventListener('hide.bs.modal', event => {
        if (saving) event.preventDefault();
    });
    dialog.addEventListener('hidden.bs.modal', () => {
        loadRequest?.abort();
        loadRequest = null;
        body.removeAttribute('aria-busy');
        body.replaceChildren();
        (trigger?.isConnected ? trigger : search).focus();
    });
})();
