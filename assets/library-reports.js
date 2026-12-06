(() => {
    const form = document.getElementById('report-filters');
    const search = document.getElementById('report-search');
    const results = document.getElementById('report-results');
    const printButton = document.getElementById('report-print');

    function selectedReport() {
        return results.querySelector('[data-report-ready]');
    }

    bindLibraryLiveFilter({
        form,
        search,
        filters: form.querySelectorAll('select, input[type="date"]'),
        rows: results,
        results,
        message: document.getElementById('report-filter-message'),
        countRows: () => {
            const report = selectedReport();
            return report ? report.dataset.recordCount + ' matching records' : '';
        },
        onUpdate: loading => {
            if (loading) printButton.disabled = true;
        },
    });

    results.addEventListener('library:results-updated', () => {
        printButton.disabled = !selectedReport();
    });
    printButton.addEventListener('click', () => {
        if (selectedReport() && !printButton.disabled) window.print();
    });
})();
