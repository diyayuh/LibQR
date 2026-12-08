(() => {
    const form = document.getElementById('public-registration');
    if (!form) return;

    const studentId = form.elements.school_id;
    const names = ['first_name', 'last_name'];
    const namePattern = /^\p{L}\p{M}*(?:(?: +|['’-])?\p{L}\p{M}*)*$/u;
    const emailPattern = /^[A-Z0-9!#$%&'*+\/=?^_`{|}~-]+(?:\.[A-Z0-9!#$%&'*+\/=?^_`{|}~-]+)*@(?:[A-Z0-9](?:[A-Z0-9-]{0,61}[A-Z0-9])?\.)+[A-Z](?:[A-Z0-9-]{0,61}[A-Z0-9])$/i;
    const completeId = /^[0-9]{2}-[0-9]-[0-9]{5}$/;
    const idError = 'Enter all eight digits in the format XX-X-XXXXX.';
    const selectError = (input, label) => [...input.options].some(option => option.value && option.value === input.value)
        ? '' : 'Please select a valid ' + label + '.';
    const validators = {
        school_id: input => completeId.test(input.value) ? '' : idError,
        first_name: input => nameError(input, 'First name'),
        last_name: input => nameError(input, 'Last name'),
        email: input => input.value.length <= 150 && input.value.indexOf('@') <= 64 && emailPattern.test(input.value)
            ? '' : 'Enter a valid email address, such as name@example.com, without spaces.',
        course: input => selectError(input, 'course'),
        year_level: input => selectError(input, 'year level'),
        username: input => /^[A-Za-z0-9._-]{3,50}$/.test(input.value.trim())
            ? '' : 'Enter 3–50 letters, numbers, dots, underscores, or hyphens.',
        policy_agreement: input => input.checked ? '' : 'Agree to the Terms of Use and acknowledge the Privacy Policy to continue.'
    };
    const inputs = Object.keys(validators).map(name => form.elements[name]);
    const serverErrors = new Map();

    function nameError(input, label) {
        const value = input.value.trim();
        if (!value) return label + ' is required.';
        return [...value].length <= 100 && namePattern.test(value)
            ? '' : label + ' must use up to 100 characters: letters, spaces, hyphens, or apostrophes.';
    }

    function feedback(input) {
        return document.getElementById(input.name + '_error');
    }

    function comparisonValue(input) {
        if (input.type === 'checkbox') return input.checked;
        if (input.name === 'email') return input.value.toLowerCase();
        return input.value.trim();
    }

    function showError(input, message) {
        const output = feedback(input);
        output.textContent = message;
        output.hidden = !message;
        input.classList.toggle('is-invalid', Boolean(message));
        input.setAttribute('aria-invalid', String(Boolean(message)));
        return !message;
    }

    function validate(input) {
        const previous = serverErrors.get(input);
        const message = validators[input.name](input) ||
            (previous?.value === comparisonValue(input) ? previous.message : '');
        return showError(input, message);
    }

    function digits(value) {
        return value.replace(/[^0-9]/g, '');
    }

    function formatId(value) {
        return [value.slice(0, 2), value.slice(2, 3), value.slice(3, 8)].filter(Boolean).join('-');
    }

    function writeId(value, offset) {
        const formatted = formatId(digits(value));
        const count = digits(value.slice(0, offset)).length;
        let caret = 0;
        let seen = 0;
        while (seen < count && caret < formatted.length) {
            if (formatted[caret] !== '-') seen++;
            caret++;
        }
        if (formatted[caret] === '-' && value[offset - 1] === '-') caret++;
        if (studentId.value !== formatted) studentId.value = formatted;
        studentId.setSelectionRange(caret, caret);
    }

    studentId.addEventListener('beforeinput', event => {
        if (event.isComposing || !event.cancelable) return;
        const { value, selectionStart: start, selectionEnd: end } = studentId;
        if (start === end && event.inputType === 'deleteContentBackward' && value[start - 1] === '-') {
            event.preventDefault();
            writeId(value.slice(0, start - 2) + value.slice(start), start - 2);
            validate(studentId);
        } else if (start === end && event.inputType === 'deleteContentForward' && value[start] === '-') {
            event.preventDefault();
            writeId(value.slice(0, start) + value.slice(start + 2), start);
            validate(studentId);
        } else if (event.inputType === 'insertText' && event.data &&
            (!/^[0-9]+$/.test(event.data) || digits(value.slice(0, start) + event.data + value.slice(end)).length > 8)) {
            event.preventDefault();
            validate(studentId);
        }
    });

    studentId.addEventListener('paste', event => {
        if (!event.clipboardData) return;
        event.preventDefault();
        const pasted = event.clipboardData.getData('text').trim();
        const { value, selectionStart: start, selectionEnd: end } = studentId;
        const next = value.slice(0, start) + pasted + value.slice(end);
        if ((!/^[0-9]{1,8}$/.test(pasted) && !completeId.test(pasted)) || digits(next).length > 8) {
            showError(studentId, 'Paste a Student ID using digits or the format XX-X-XXXXX.');
            return;
        }
        writeId(next, start + pasted.length);
        validate(studentId);
    });

    studentId.addEventListener('input', event => {
        if (!event.isComposing) writeId(studentId.value, studentId.selectionStart);
    });
    studentId.addEventListener('compositionend', () => {
        writeId(studentId.value, studentId.selectionStart);
        validate(studentId);
    });

    for (const input of inputs) {
        const previousMessage = feedback(input).textContent.trim();
        if (previousMessage) serverErrors.set(input, { value: comparisonValue(input), message: previousMessage });

        input.addEventListener('input', event => {
            if (!event.isComposing) validate(input);
        });
        input.addEventListener('change', () => validate(input));
        input.addEventListener('blur', () => {
            if (names.includes(input.name)) input.value = input.value.trim();
            validate(input);
        });
    }

    form.addEventListener('submit', event => {
        for (const name of names) form.elements[name].value = form.elements[name].value.trim();
        if (/^[0-9]{8}$/.test(studentId.value)) studentId.value = formatId(studentId.value);

        const invalid = inputs.filter(input => !validate(input));
        if (invalid.length) {
            event.preventDefault();
            invalid[0].focus();
        }
    });
})();
