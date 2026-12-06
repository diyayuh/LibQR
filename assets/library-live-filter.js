function bindLibraryLiveFilter({ form, search, filter, filters = filter ? [filter] : [], rows, results, message, countRows, onUpdate = () => {} }) {
    let timer;
    let request;

    function filterUrl() {
        const url = new URL(form.action);
        const text = search.value.trim();
        if (text) url.searchParams.set(search.name, text);
        for (const control of filters) {
            if (control.value) url.searchParams.set(control.name, control.value);
        }
        return url;
    }

    function updateLoading(loading) {
        results.setAttribute('aria-busy', String(loading));
        onUpdate(loading);
    }

    async function loadRows() {
        const controller = new AbortController();
        request = controller;
        const url = filterUrl();
        const endpoint = new URL(url);
        endpoint.searchParams.set('view', 'rows');

        try {
            const response = await fetch(endpoint, { signal: controller.signal, credentials: 'same-origin' });
            if (request !== controller) return;
            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error('Could not load results.');
            const html = await response.text();
            if (request !== controller) return;

            rows.innerHTML = html;
            message.textContent = countRows();
            window.history.replaceState(null, '', url);
            rows.dispatchEvent(new CustomEvent('library:results-updated', { bubbles: true }));
        } catch (error) {
            if (error.name === 'AbortError' || request !== controller) return;
            message.textContent = 'Could not update the results. Change a filter to try again.';
        } finally {
            if (request === controller) {
                request = null;
                updateLoading(false);
            }
        }
    }

    function refresh(delay = 0) {
        clearTimeout(timer);
        request?.abort();
        request = null;
        message.textContent = 'Updating results…';
        updateLoading(true);
        if (delay) timer = setTimeout(loadRows, delay);
        else void loadRows();
    }

    search.addEventListener('input', () => refresh(250));
    for (const control of filters) {
        control.addEventListener('change', () => refresh());
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        refresh();
    });
    return filterUrl;
}

