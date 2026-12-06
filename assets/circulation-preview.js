(() => {
    const preview = document.getElementById('circulation-preview');
    if (!preview?.showModal) return;

    preview.removeAttribute('open');
    preview.showModal();
    preview.addEventListener('close', () => {
        document.querySelector('#circulation-code, #manual-search')?.focus();
    });
})();
