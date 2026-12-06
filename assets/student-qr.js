(() => {
    const modal = document.getElementById('student-qr-modal');
    if (!modal) return;

    const image = modal.querySelector('[data-student-qr-image]');
    const status = modal.querySelector('[data-student-qr-status]');
    const actions = modal.querySelectorAll('[data-student-qr-action]');
    let opening = 0;

    modal.addEventListener('show.bs.modal', async () => {
        const current = ++opening;
        image.hidden = true;
        status.hidden = false;
        status.textContent = 'Loading Student QR…';
        actions.forEach(action => { action.hidden = true; });

        try {
            image.src = image.dataset.src;
            await image.decode();
            if (current !== opening) return;
            status.hidden = true;
            image.hidden = false;
            actions.forEach(action => { action.hidden = false; });
        } catch {
            if (current === opening) {
                status.textContent = 'Your Student QR is unavailable. Reopen this window to retry or contact the library.';
            }
        }
    });

    modal.addEventListener('hide.bs.modal', () => { opening++; });
    modal.addEventListener('hidden.bs.modal', () => { image.removeAttribute('src'); });
})();
