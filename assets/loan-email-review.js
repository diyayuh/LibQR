(() => {
    const forms = [...document.querySelectorAll('[data-loan-email-form]')];
    const dialog = document.getElementById('loan-email-review');
    const labels = { review: 'Loading review…', send: 'Sending emails…', cancel: 'Closing review…' };
    let processing = false;

    forms.forEach(form => {
        form.addEventListener('submit', event => {
            const button = event.submitter;
            if (processing || !button) {
                event.preventDefault();
                return;
            }
            processing = true;

            // Disabled buttons do not submit their name and value.
            const action = document.createElement('input');
            action.type = 'hidden';
            action.name = button.name;
            action.value = button.value;
            action.dataset.loanEmailSubmitAction = '';
            form.append(action);
            forms.flatMap(item => [...item.elements]).forEach(control => {
                if (control instanceof HTMLButtonElement && !control.disabled) {
                    control.dataset.loanEmailLocked = '';
                    control.disabled = true;
                }
            });
            button.setAttribute('aria-busy', 'true');
            const label = button.querySelector('span');
            if (label) {
                label.dataset.loanEmailOriginalLabel = label.textContent;
                label.textContent = labels[button.value];
            }
        });
    });

    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        processing = false;
        document.querySelectorAll('[data-loan-email-submit-action]').forEach(input => input.remove());
        document.querySelectorAll('[data-loan-email-locked]').forEach(button => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            delete button.dataset.loanEmailLocked;
        });
        document.querySelectorAll('[data-loan-email-original-label]').forEach(label => {
            label.textContent = label.dataset.loanEmailOriginalLabel;
            delete label.dataset.loanEmailOriginalLabel;
        });
    });

    if (dialog && typeof dialog.showModal === 'function') {
        dialog.removeAttribute('open');
        dialog.showModal();
        dialog.addEventListener('cancel', event => {
            event.preventDefault();
            if (!processing) {
                const cancel = dialog.querySelector('.loan-email-cancel');
                cancel.form.requestSubmit(cancel);
            }
        });
    }
})();
