(() => {
    const editor = document.getElementById('category-editor');
    const editorForm = editor.querySelector('form');
    const deleteModal = document.getElementById('delete-category');

    editor.addEventListener('show.bs.modal', event => {
        if (!event.relatedTarget) return;

        const row = event.relatedTarget.closest('[data-category-id]');
        editorForm.elements.operation.value = row ? 'edit' : 'add';
        editorForm.elements.category_id.value = row?.dataset.categoryId ?? '';
        editorForm.elements.category_name.value = row?.querySelector('[data-category-name]').textContent ?? '';
        editorForm.elements.description.value = row?.querySelector('[data-category-description]').textContent ?? '';
        document.getElementById('category-editor-title').textContent = row ? 'Edit Category' : 'Add New Category';
        document.getElementById('category-save').textContent = row ? 'Save Changes' : 'Add Category';

        const error = editor.querySelector('[data-category-error]');
        if (error) error.hidden = true;
    });

    deleteModal.addEventListener('show.bs.modal', event => {
        const row = event.relatedTarget?.closest('[data-category-id]');
        if (!row) {
            event.preventDefault();
            return;
        }

        deleteModal.querySelector('[name="category_id"]').value = row.dataset.categoryId;
        document.getElementById('delete-category-name').textContent = row.querySelector('[data-category-name]').textContent;
    });

    if (editor.hasAttribute('data-reopen')) {
        window.bootstrap?.Modal.getOrCreateInstance(editor).show();
    }
})();
