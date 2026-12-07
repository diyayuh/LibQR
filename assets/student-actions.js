(() => {
    document.addEventListener('click', async event => {
        if (!event.target.closest('[data-copy-student-password]')) return;
        const password = document.getElementById('student-temporary-password');
        const status = document.querySelector('[data-copy-student-status]');
        try {
            await navigator.clipboard.writeText(password.value);
            status.textContent = 'Password copied.';
        } catch {
            password.focus();
            password.select();
            status.textContent = 'Copy the selected password using your keyboard.';
        }
    });

    const dialog = document.getElementById('student-action-dialog');
    if (!dialog || !window.bootstrap?.Modal) return;

    const modal = bootstrap.Modal.getOrCreateInstance(dialog);
    const title = document.getElementById('student-action-title');
    const body = document.getElementById('student-action-body');
    const fallback = dialog.querySelector('[data-student-dialog-fallback]');
    const search = document.getElementById('student-search') ?? document.getElementById('book-search');
    let trigger;
    let loadRequest;
    let saving = false;

    function updateDismissControls() {
        if (!fallback) return;
        fallback.classList.toggle('d-none', Boolean(body.querySelector('[data-bs-dismiss="modal"]')));
    }

    function fragmentUrl(href) {
        const url = new URL(href, location.href);
        url.searchParams.set('view', 'dialog');
        return url;
    }

    function isDialogFragment(response) {
        return response.headers.get('X-Student-Dialog') === '1'
            || response.headers.get('X-Management-Dialog') === '1';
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
        updateDismissControls();
        const registrationForm = body.querySelector('#studentForm');
        if (registrationForm && typeof bindStudentRegistrationForm === 'function') {
            bindStudentRegistrationForm(registrationForm);
        }
    }

    async function loadAction(link) {
        loadRequest?.abort();
        const request = new AbortController();
        loadRequest = request;
        const rowMenu = link.closest('.management-row-actions');
        trigger = rowMenu?.previousElementSibling ?? link;
        for (const openMenu of document.querySelectorAll('.management-row-actions:popover-open')) {
            openMenu.hidePopover();
        }
        title.textContent = link.dataset.studentDialog;
        body.textContent = 'Loading student record…';
        body.setAttribute('aria-busy', 'true');
        updateDismissControls();
        modal.show(trigger);

        try {
            const response = await fetch(fragmentUrl(link.href), { signal: request.signal });
            const html = await response.text();
            if (request.signal.aborted) return;
            if (response.redirected) {
                location.assign(response.url);
            } else if (isDialogFragment(response)) {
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
                if (destination.origin === location.origin && destination.pathname === location.pathname) {
                    for (const [name, value] of new URLSearchParams(location.search)) {
                        if (!destination.searchParams.has(name) && name !== 'view') {
                            destination.searchParams.set(name, value);
                        }
                    }
                }
                location.assign(destination);
                return;
            }
            if (isDialogFragment(response)) {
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
        (trigger?.isConnected ? trigger : search)?.focus();
    });
})();
