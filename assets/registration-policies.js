for (const link of document.querySelectorAll('[data-registration-policy]')) {
    const dialog = document.getElementById(link.dataset.registrationPolicy);
    if (!dialog || typeof dialog.showModal !== 'function') continue;

    const closeButton = dialog.querySelector('[data-registration-policy-close]');
    dialog.addEventListener('cancel', event => event.preventDefault());

    link.setAttribute('aria-haspopup', 'dialog');
    link.addEventListener('click', event => {
        event.preventDefault();
        if (dialog.open) return;

        dialog.showModal();
        document.documentElement.classList.add('registration-policy-open');
    });

    closeButton.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('registration-policy-open');
        link.focus({ preventScroll: true });
    });
}
