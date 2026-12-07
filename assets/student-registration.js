function bindStudentRegistrationForm(form) {
    if (!form) return;

    const course = form.elements.course;
    const customCourse = form.elements.custom_course;
    const customCourseGroup = form.querySelector('[data-custom-course]');

    if (customCourseGroup) {
        course.addEventListener('change', () => {
            customCourseGroup.hidden = course.value !== '__other__';
            if (!customCourseGroup.hidden) customCourse.focus();
        });
    }

    // Client-side validation
    form.addEventListener('submit', function(event) {

        const form = this;
        const errors = {};

        const values = {
            school_id: form.school_id.value.trim(),
            first_name: form.first_name.value.trim(),
            last_name: form.last_name.value.trim(),
            email: form.email.value.trim(),
            course: course.value === '__other__' ? customCourse.value.trim() : course.value.trim(),
            year_level: form.year_level.value
        };

        const namePattern = /^[\p{L}\p{M}]+(?:[ .'\-’][\p{L}\p{M}]+)*$/u;
        const schoolIdPattern = /^[A-Za-z0-9-]+$/;

        Object.keys(values).forEach(function(field) {
            if (values[field] === '') {
                errors[field] = 'This field is required.';
            }
        });

        if (values.school_id && !schoolIdPattern.test(values.school_id)) {
            errors.school_id = 'Student ID may only contain letters, numbers, and hyphens.';
        }

        if (values.first_name && !namePattern.test(values.first_name)) {
            errors.first_name = 'First name must contain letters only. Spaces, hyphens, and apostrophes are allowed.';
        }

        if (values.last_name && !namePattern.test(values.last_name)) {
            errors.last_name = 'Last name must contain letters only. Spaces, hyphens, and apostrophes are allowed.';
        }

        if (values.email && !form.email.validity.valid) {
            errors.email = 'Please enter a valid email address.';
        }

        if (values.course.length > 150) {
            errors.course = 'Course or program must not exceed 150 characters.';
        }

        if (values.year_level && ![
            '1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'
        ].includes(values.year_level)) {
            errors.year_level = 'Please select a valid year level.';
        }

        // Clear previous client-side messages
        form.querySelectorAll('.client-error').forEach(function(element) {
            element.remove();
        });

        form.querySelectorAll('.is-invalid').forEach(function(element) {
            element.classList.remove('is-invalid');
        });

        // Display errors under their corresponding fields
        Object.keys(errors).forEach(function(field) {

            const input = field === 'course' && course.value === '__other__'
                ? customCourse : form.elements.namedItem(field);

            if (!input) return;

            input.classList.add('is-invalid');

            const message = document.createElement('div');
            message.className = 'invalid-feedback d-block client-error';
            message.textContent = errors[field];

            input.parentElement.appendChild(message);
        });

        if (Object.keys(errors).length > 0) {
            event.preventDefault();

            const firstInvalid = form.querySelector('.is-invalid');

            if (firstInvalid) {
                firstInvalid.focus();
            }
        }
    });

    // Clear client-side error when user edits a field
    form.querySelectorAll('input, select').forEach(function(input) {

        input.addEventListener('input', clearError);
        input.addEventListener('change', clearError);

        function clearError() {
            input.classList.remove('is-invalid');

            const message = input.parentElement.querySelector('.client-error');

            if (message) {
                message.remove();
            }
        }
    });
}

bindStudentRegistrationForm(document.getElementById('studentForm'));
