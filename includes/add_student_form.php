<?php if ($error): ?>
    <div class="alert alert-danger" role="alert">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<p class="text-muted small mb-4">
    Fields marked with <span class="text-danger fw-bold">*</span> are required.
</p>

<form method="post" action="add_student.php" id="studentForm" novalidate>

    <input type="hidden"
           name="csrf_token"
           value="<?= e(generateCSRFToken()) ?>">

    <h6 class="text-primary mb-3">Personal Information</h6>

    <div class="row">

        <!-- Student ID -->
        <div class="col-md-6 mb-3">

            <label class="form-label">
                Student ID <span class="text-danger fw-bold">*</span>
            </label>

            <input type="text"
                   name="school_id"
                   class="form-control<?= fieldClass('school_id', $fieldErrors) ?>"
                   placeholder="e.g. XX-X-XXXXX"
                   maxlength="50"
                   value="<?= e($schoolId) ?>"
                   required>

            <?= fieldError('school_id', $fieldErrors) ?>

        </div>

        <!-- Email -->
        <div class="col-md-6 mb-3">

            <label class="form-label">
                Email Address <span class="text-danger fw-bold">*</span>
            </label>

            <input type="email"
                   name="email"
                   class="form-control<?= fieldClass('email', $fieldErrors) ?>"
                   placeholder="example@email.com"
                   value="<?= e($email) ?>"
                   required>

            <?= fieldError('email', $fieldErrors) ?>

        </div>

        <!-- First Name -->
        <div class="col-md-6 mb-3">

            <label class="form-label">
                First Name <span class="text-danger fw-bold">*</span>
            </label>

            <input type="text"
                   name="first_name"
                   class="form-control<?= fieldClass('first_name', $fieldErrors) ?>"
                   placeholder="Enter first name"
                   maxlength="100"
                   value="<?= e($firstName) ?>"
                   required>

            <?= fieldError('first_name', $fieldErrors) ?>

        </div>

        <!-- Last Name -->
        <div class="col-md-6 mb-3">

            <label class="form-label">
                Last Name <span class="text-danger fw-bold">*</span>
            </label>

            <input type="text"
                   name="last_name"
                   class="form-control<?= fieldClass('last_name', $fieldErrors) ?>"
                   placeholder="Enter last name"
                   maxlength="100"
                   value="<?= e($lastName) ?>"
                   required>

            <?= fieldError('last_name', $fieldErrors) ?>

        </div>

        <!-- Course -->
        <div class="col-md-6 mb-3">

            <label class="form-label">
                Course / Program <span class="text-danger fw-bold">*</span>
            </label>

            <input type="text"
                   name="course"
                   class="form-control<?= fieldClass('course', $fieldErrors) ?>"
                   placeholder="e.g. BS Information Technology"
                   maxlength="150"
                   value="<?= e($course) ?>"
                   required>

            <?= fieldError('course', $fieldErrors) ?>

        </div>

        <!-- Year Level -->
        <div class="col-md-6 mb-3">

            <label class="form-label">
                Year Level <span class="text-danger fw-bold">*</span>
            </label>

            <select name="year_level"
                    class="form-select<?= fieldClass('year_level', $fieldErrors) ?>"
                    required>

                <option value="">Select Year Level</option>

                <?php foreach ($years as $year): ?>
                    <option value="<?= e($year) ?>"
                        <?= $yearLevel === $year ? 'selected' : '' ?>>
                        <?= e($year) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <?= fieldError('year_level', $fieldErrors) ?>

        </div>

    </div>

    <hr>

    <h6 class="text-primary mb-3">Login Credentials</h6>

    <div class="alert alert-info mb-4">
        <strong>Automatic Account Creation</strong>

        <p class="mb-2 mt-2">
            The system will automatically generate the student's username
            using their first name.
        </p>

        <p class="mb-2">
            <strong>Default password:</strong>
            <code>A1b2C3d4</code>
        </p>

        <small>
            The student must change this default password upon their first login
            before accessing the system.
        </small>
    </div>

    <button type="submit" class="btn btn-primary">
        Register Student
    </button>

    <a href="students.php" class="btn btn-outline-secondary"<?= $dialog ? ' data-bs-dismiss="modal"' : '' ?>>
        Cancel
    </a>

</form>
