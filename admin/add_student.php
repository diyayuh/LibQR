<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/student_accounts.php';
require_once __DIR__ . '/../includes/student_options.php';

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
$courseChoice = is_string($_POST['course'] ?? null) ? trim($_POST['course']) : '';
$course = $courseChoice === '__other__'
    ? (is_string($_POST['custom_course'] ?? null) ? trim($_POST['custom_course']) : '')
    : $courseChoice;
$course = studentCourseName($course);
$customCourseSelected = $courseChoice === '__other__' || ($course !== '' && !in_array($course, STUDENT_COURSES, true));
$yearLevel = trim($_POST['year_level'] ?? '');

$years = STUDENT_YEARS;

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

                    createStudentAccount($pdo, $schoolId, $firstName, $lastName, $email, $course, $yearLevel);

                    $pdo->commit();

                    header('Location: students.php?added=1', true, 303);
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
$dialog = ($_GET['view'] ?? '') === 'dialog';
if ($dialog) {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Student-Dialog: 1');
    require __DIR__ . '/../includes/add_student_form.php';
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Student | VSU QRLibrary</title>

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
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>

<body class="library-theme library-shell admin-action-buttons">

<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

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

    <div class="card shadow-sm">

        <div class="card-header bg-white">
            <h5 class="mb-0">Student Information</h5>
        </div>

        <div class="card-body">

            <?php require __DIR__ . '/../includes/add_student_form.php'; ?>

        </div>
    </div>

</div>

<script src="../assets/student-registration.js?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/student-registration.js'), 0, 12) ?>" defer></script>

</body>
</html>
