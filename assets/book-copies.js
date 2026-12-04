(() => {
    const filters = document.getElementById('copy-filters');
    const search = document.getElementById('copy-search');
    const status = document.getElementById('copy-status');
    const tableRows = document.getElementById('copy-rows');
    const tableRegion = document.getElementById('copy-results');
    const all = document.getElementById('select-filtered-copies');
    const selectedTotal = document.getElementById('copy-selected-count');
    const updated = document.getElementById('copy-filter-message');
    const printForm = document.getElementById('print-copy-form');
    const previewButton = document.getElementById('preview-copy-labels');
    const book = document.getElementById('print-book-id');
    const printStatus = document.getElementById('print-copy-status');
    const selectedIds = document.getElementById('selected-copy-ids');
    const addModal = document.getElementById('add-physical-copies');
    const addForm = addModal.querySelector('form');
    const selected = new Set();
    let updating = false;

    function visibleCheckboxes() {
        return Array.from(tableRows.querySelectorAll('.copy-selection'));
    }

    function syncPrintForm() {
        const scope = printForm.elements.scope.value;
        book.parentElement.hidden = scope !== 'book';
        book.disabled = scope !== 'book';
        printStatus.parentElement.hidden = scope !== 'status';
        printStatus.disabled = scope !== 'status';
        previewButton.disabled = (scope === 'selected' && !selected.size)
            || (scope === 'book' && !book.value)
            || (scope === 'status' && !printStatus.value);
    }

    function syncSelection() {
        const boxes = visibleCheckboxes();
        let visibleCount = 0;
        for (const box of boxes) {
            box.checked = selected.has(box.value);
            if (box.checked) visibleCount++;
        }
        all.disabled = updating || boxes.length === 0;
        all.checked = boxes.length > 0 && visibleCount === boxes.length;
        all.indeterminate = visibleCount > 0 && visibleCount < boxes.length;
        selectedTotal.textContent = selected.size + ' selected · ' + visibleCount + ' in these results';
        syncPrintForm();
    }

    tableRows.addEventListener('change', event => {
        const box = event.target;
        if (!box.matches('.copy-selection')) return;
        if (box.checked) selected.add(box.value);
        else selected.delete(box.value);
        syncSelection();
    });

    all.addEventListener('change', () => {
        for (const box of visibleCheckboxes()) {
            if (all.checked) selected.add(box.value);
            else selected.delete(box.value);
        }
        syncSelection();
    });

    printForm.addEventListener('change', syncPrintForm);
    printForm.addEventListener('submit', event => {
        syncPrintForm();
        if (previewButton.disabled) {
            event.preventDefault();
            return;
        }
        selectedIds.value = JSON.stringify(Array.from(selected));
    });

    const filterUrl = bindLibraryLiveFilter({
        form: filters, search, filter: status, rows: tableRows, results: tableRegion, message: updated,
        countRows: () => {
            const count = visibleCheckboxes().length;
            return count + (count === 1 ? " matching copy" : " matching copies");
        },
        onUpdate: loading => {
            updating = loading;
            syncSelection();
        },
    });
    addForm.addEventListener('submit', () => {
        addForm.action = filterUrl().href;
    });

    syncSelection();
    if (addModal.dataset.openOnLoad === 'true' && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(addModal).show();
    }
})();

