(() => {
    const results = document.getElementById('catalog-results');
    const viewToggle = document.querySelector('.catalog-view-toggle');
    const viewButtons = viewToggle.querySelectorAll('[data-catalog-view]');
    const preferenceKey = 'vsu-qrlibrary.student-catalog.view';

    function setView(view) {
        results.dataset.view = view;
        for (const button of viewButtons) {
            button.setAttribute('aria-pressed', String(button.dataset.catalogView === view));
        }
    }

    try {
        setView(localStorage.getItem(preferenceKey) === 'list' ? 'list' : 'tile');
    } catch {
        // The default tile view also works when browser storage is unavailable.
    }

    for (const button of viewButtons) {
        button.addEventListener('click', () => {
            const view = button.dataset.catalogView;
            setView(view);
            try {
                localStorage.setItem(preferenceKey, view);
            } catch {
                // Keep the selected layout for the current page.
            }
        });
    }
    viewToggle.hidden = false;

    bindLibraryLiveFilter({
        form: document.getElementById('catalog-filters'),
        search: document.getElementById('catalog-search'),
        filter: document.getElementById('catalog-category'),
        rows: results,
        results,
        message: document.getElementById('catalog-filter-message'),
        countRows: () => {
            const count = results.querySelectorAll('[data-catalog-result]').length;
            return count + (count === 1 ? ' matching book' : ' matching books');
        },
    });
})();
