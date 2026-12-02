<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';

// Admin-only access
if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = '';
$fieldErrors = [];

$schoolId = trim($_POST['school_id'] ?? '');
$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$course = trim($_POST['course'] ?? '');
$yearLevel = trim($_POST['year_level'] ?? '');

$years = [
    '1st Year',
    '2nd Year',
    '3rd Year',
    '4th Year',
    '5th Year'
];

// Default password for Admin-created student accounts
$defaultPassword = 'A1b2C3d4';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF validation
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {

        // Required field validation
        $requiredFields = [
            'school_id' => $schoolId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'course' => $course,
            'year_level' => $yearLevel
        ];

        foreach ($requiredFields as $field => $value) {
            if (trim((string) $value) === '') {
                $fieldErrors[$field] = 'This field is required.';
            }
        }

        // Student ID validation
        if ($schoolId !== '' && !preg_match('/^[A-Za-z0-9-]+$/', $schoolId)) {
            $fieldErrors['school_id'] = 'Student ID may only contain letters, numbers, and hyphens.';
        }

        // Name validation
        $namePattern = "/^[\\p{L}\\p{M}]+(?:[ .\\-'’][\\p{L}\\p{M}]+)*$/u";

        if ($firstName !== '' && !preg_match($namePattern, $firstName)) {
            $fieldErrors['first_name'] = 'First name must contain letters only. Spaces, hyphens, and apostrophes are allowed.';
        }

        if ($lastName !== '' && !preg_match($namePattern, $lastName)) {
            $fieldErrors['last_name'] = 'Last name must contain letters only. Spaces, hyphens, and apostrophes are allowed.';
        }

        // Email validation
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['email'] = 'Please enter a valid email address.';
        }

        // Course validation
        if ($course !== '' && strlen($course) > 150) {
            $fieldErrors['course'] = 'Course or program must not exceed 150 characters.';
        }

        // Year level validation
        if ($yearLevel !== '' && !in_array($yearLevel, $years, true)) {
            $fieldErrors['year_level'] = 'Please select a valid year level.';
        }

        // Database registration
        if (empty($fieldErrors)) {

            try {
                $pdo->beginTransaction();

                // Check duplicate Student ID
                $checkSchoolId = $pdo->prepare(
                    "SELECT student_id FROM students WHERE school_id = ?"
                );

                $checkSchoolId->execute([$schoolId]);

                if ($checkSchoolId->fetch()) {
                    $fieldErrors['school_id'] = 'Student ID already exists.';
                }

                // Check duplicate email
                $checkEmail = $pdo->prepare(
                    "SELECT student_id FROM students WHERE email = ?"
                );

                $checkEmail->execute([$email]);

                if ($checkEmail->fetch()) {
                    $fieldErrors['email'] = 'Email address is already registered.';
                }

                if (!empty($fieldErrors)) {
                    $pdo->rollBack();

                } else {

                    // Generate username from first name
                    $usernameBase = strtolower($firstName);

                    // Convert accented characters where possible
                    if (function_exists('iconv')) {
                        $converted = iconv(
                            'UTF-8',
                            'ASCII//TRANSLIT//IGNORE',
                            $usernameBase
                        );

                        if ($converted !== false) {
                            $usernameBase = strtolower($converted);
                        }
                    }

                    // Keep only letters and numbers
                    $usernameBase = preg_replace(
                        '/[^a-z0-9]/',
                        '',
                        $usernameBase
                    );

                    // Fallback if the name cannot produce a username
                    if ($usernameBase === '') {
                        $usernameBase = 'student';
                    }

                    // Limit base length to fit users.username VARCHAR(50)
                    $usernameBase = substr($usernameBase, 0, 40);

                    // Find an available username
                    $username = $usernameBase;
                    $counter = 2;

                    $checkUsername = $pdo->prepare(
                        "SELECT user_id FROM users WHERE username = ? LIMIT 1"
                    );

                    while (true) {
                        $checkUsername->execute([$username]);

                        if (!$checkUsername->fetch()) {
                            break;
                        }

                        $username = $usernameBase . $counter;
                        $counter++;
                    }

                    // Hash the default password
                    $hashedPassword = password_hash(
                        $defaultPassword,
                        PASSWORD_DEFAULT
                    );

                    // Create student login account
                    $userStmt = $pdo->prepare(
                        "INSERT INTO users
                        (username, password, role, is_active, must_change_password)
                        VALUES (?, ?, 'Student', 1, 1)"
                    );

                    $userStmt->execute([
                        $username,
                        $hashedPassword
                    ]);

                    $userId = $pdo->lastInsertId();

                    // Create student profile
                    $studentStmt = $pdo->prepare(
                        "INSERT INTO students
                        (user_id, school_id, first_name, last_name, email, course, year_level)
                        VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );

                    $studentStmt->execute([
                        $userId,
                        $schoolId,
                        $firstName,
                        $lastName,
                        $email,
                        $course,
                        $yearLevel
                    ]);

                    $pdo->commit();

                    header('Location: students.php?added=1');
                    exit;
                }

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('Add student error: ' . $e->getMessage());

                $error = 'Unable to register student. Please check the information and try again.';

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('Add student error: ' . $e->getMessage());

                $error = 'Unable to register student. Please try again.';
            }
        }
    }
}

// Helper for displaying field errors
function fieldError($field, $fieldErrors) {
    if (isset($fieldErrors[$field])) {
        return '<div class="invalid-feedback d-block">' .
            e($fieldErrors[$field]) .
            '</div>';
    }

    return '';
}

function fieldClass($field, $fieldErrors) {
    return isset($fieldErrors[$field]) ? ' is-invalid' : '';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Student | LibQR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        .required {
            color: #dc3545;
            font-weight: bold;
        }

        .form-label {
            font-weight: 500;
        }
    </style>
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Add Student</h2>
            <p class="text-muted mb-0">
                Register a student and automatically create their library login account.
            </p>
        </div>

        <a href="students.php" class="btn btn-outline-secondary">
            Back to Students
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">

        <div class="card-header bg-white">
            <h5 class="mb-0">Student Information</h5>
        </div>

        <div class="card-body">

            <p class="text-muted small mb-4">
                Fields marked with <span class="required">*</span> are required.
            </p>

            <form method="POST" id="studentForm" novalidate>

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e(generateCSRFToken()) ?>">

                <h6 class="text-primary mb-3">Personal Information</h6>

                <div class="row">

                    <!-- Student ID -->
                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Student ID <span class="required">*</span>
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
                            Email Address <span class="required">*</span>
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
                            First Name <span class="required">*</span>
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
                            Last Name <span class="required">*</span>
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
                            Course / Program <span class="required">*</span>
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
                            Year Level <span class="required">*</span>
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

                <a href="students.php" class="btn btn-outline-secondary">
                    Cancel
                </a>

            </form>

        </div>
    </div>

</div>

<script>
// Client-side validation
document.getElementById('studentForm').addEventListener('submit', function(event) {

    const form = this;
    const errors = {};

    const values = {
        school_id: form.school_id.value.trim(),
        first_name: form.first_name.value.trim(),
        last_name: form.last_name.value.trim(),
        email: form.email.value.trim(),
        course: form.course.value.trim(),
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

        const input = form.querySelector('[name="' + field + '"]');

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
document.querySelectorAll('#studentForm input, #studentForm select').forEach(function(input) {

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
</script>

</body>
</html>