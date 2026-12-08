<?php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_options.php';

$error = '';
$success = '';

$csrfToken = generateCSRFToken();
$policyAgreement = ($_POST['policy_agreement'] ?? '') === '1';

// Available courses
$courses = STUDENT_COURSES;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page.');
    }

    $schoolId = trim($_POST['school_id'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $course = trim($_POST['course'] ?? '');
    $yearLevel = trim($_POST['year_level'] ?? '');
    $username = trim($_POST['username'] ?? '');

    if (!$policyAgreement) {
        $error = 'Agree to the Terms of Use and acknowledge the Privacy Policy to continue.';
    }

    // Validate required fields
    elseif (
        $schoolId === '' ||
        $firstName === '' ||
        $lastName === '' ||
        $email === '' ||
        $course === '' ||
        $yearLevel === '' ||
        $username === ''
    ) {
        $error = 'Please complete all required fields.';
    }

    // Validate Student ID
    elseif (!preg_match('/^[0-9]{2}-[0-9]-[0-9]{5}$/', $schoolId)) {
        $error = 'Student ID must follow the format XX-X-XXXXX.';
    }

    // Validate names
    elseif (
        !preg_match("/^[\p{L}\p{M} .'-]+$/u", $firstName) ||
        !preg_match("/^[\p{L}\p{M} .'-]+$/u", $lastName)
    ) {
        $error = 'Please enter valid first and last names.';
    }

    // Validate email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $error = 'Please enter a valid email address.';
    }

    // Validate course
    elseif (!in_array($course, $courses, true)) {
        $error = 'Please select a valid course.';
    }

    // Validate year level
    elseif (!in_array($yearLevel, STUDENT_YEARS, true)) {
        $error = 'Please select a valid year level.';
    }

    // Validate username
    elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $error = 'Username must be 3–50 characters and may contain letters, numbers, dots, underscores, and hyphens.';
    }

    else {

        require_once __DIR__ . '/../config/database.php';
        require_once __DIR__ . '/../config/mail.php';

        try {

            // Check existing Student ID, email, and username
            $check = $pdo->prepare("
                SELECT
                    (SELECT COUNT(*) FROM students WHERE school_id = ?) AS school_exists,
                    (SELECT COUNT(*) FROM students WHERE email = ?) AS email_exists,
                    (SELECT COUNT(*) FROM users WHERE username = ?) AS username_exists
            ");

            $check->execute([
                $schoolId,
                $email,
                $username
            ]);

            $existing = $check->fetch(PDO::FETCH_ASSOC);

            if ($existing['school_exists'] > 0) {
                $error = 'This Student ID is already registered.';
            } elseif ($existing['email_exists'] > 0) {
                $error = 'This email address is already registered.';
            } elseif ($existing['username_exists'] > 0) {
                $error = 'This username is already taken.';
            } else {

                $pdo->beginTransaction();

                // Generate random temporary password
                // Student creates their own password after verification
                $temporaryPassword = bin2hex(random_bytes(32));

                $passwordHash = password_hash(
                    $temporaryPassword,
                    PASSWORD_DEFAULT
                );

                // Create inactive Student account
                $insertUser = $pdo->prepare("
                    INSERT INTO users
                        (username, password, role, is_active)
                    VALUES
                        (?, ?, 'Student', 0)
                ");

                $insertUser->execute([
                    $username,
                    $passwordHash
                ]);

                $userId = (int) $pdo->lastInsertId();

                // Create Student profile
                $insertStudent = $pdo->prepare("
                    INSERT INTO students
                        (user_id, school_id, first_name, last_name,
                         email, course, year_level)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?)
                ");

                $insertStudent->execute([
                    $userId,
                    $schoolId,
                    $firstName,
                    $lastName,
                    $email,
                    $course,
                    $yearLevel
                ]);

                // Generate six-digit verification code
                $verificationCode = (string) random_int(100000, 999999);

                // Hash verification code before storing
                $codeHash = password_hash(
                    $verificationCode,
                    PASSWORD_DEFAULT
                );

                // Code expires after five minutes
                $expiresAt = date(
                    'Y-m-d H:i:s',
                    time() + 300
                );

                // Save verification record
                $insertVerification = $pdo->prepare("
                    INSERT INTO email_verifications
                        (user_id, email, code_hash, expires_at, attempts)
                    VALUES
                        (?, ?, ?, ?, 0)
                ");

                $insertVerification->execute([
                    $userId,
                    $email,
                    $codeHash,
                    $expiresAt
                ]);

                // Send verification email
                $fullName = $firstName . ' ' . $lastName;

                if (!sendVerificationCode(
                    $email,
                    $fullName,
                    $verificationCode
                )) {
                    $pdo->rollBack();
                    $error = 'Unable to send the verification email. Please try again shortly.';
                } else {
                    $pdo->commit();

                    // Store pending registration in session
                    session_regenerate_id(true);
                    $_SESSION['pending_registration_user_id'] = $userId;

                    header('Location: verify_email.php', true, 303);
                    exit;
                }
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Student registration error: ' . $e->getMessage());

            $error = 'Registration could not be completed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Registration | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <link rel="stylesheet" href="../assets/registration-policies.css">
    <script src="../assets/registration-policies.js" defer></script>
</head>

<body class="library-theme">

<div class="container min-vh-100 d-flex justify-content-center align-items-center py-5">

    <div class="card shadow-sm border-0 p-4"
         style="width: 100%; max-width: 550px;">

        <div class="text-center mb-4">
            <h1>VSU QRLibrary</h1>
            <p class="text-muted">Create your student account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= escape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <input type="hidden" name="csrf_token"
                   value="<?= escape($csrfToken) ?>">

            <!-- Student ID -->
            <div class="mb-3">
                <label class="form-label">Student ID *</label>

                <input
                    type="text"
                    name="school_id"
                    class="form-control"
                    placeholder="XX-X-XXXXX"
                    value="<?= escape($_POST['school_id'] ?? '') ?>"
                    pattern="[0-9]{2}-[0-9]-[0-9]{5}"
                    maxlength="10"
                    minlength="10"
                    title="Format: XX-X-XXXXXX"
                    required
                >

                <small class="text-muted">
                    Format: YY-D-NNNNN (e.g., XX-X-XXXXX)
                </small>
            </div>

            <!-- First Name and Last Name -->
            <div class="row">

                <div class="col-md-6 mb-3">
                    <label class="form-label">First Name *</label>

                    <input
                        type="text"
                        name="first_name"
                        class="form-control"
                        value="<?= escape($_POST['first_name'] ?? '') ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Last Name *</label>

                    <input
                        type="text"
                        name="last_name"
                        class="form-control"
                        value="<?= escape($_POST['last_name'] ?? '') ?>"
                        maxlength="100"
                        required
                    >
                </div>

            </div>

            <!-- Email -->
            <div class="mb-3">
                <label class="form-label">Email Address *</label>

                <input
                    type="email"
                    name="email"
                    class="form-control"
                    value="<?= escape($_POST['email'] ?? '') ?>"
                    maxlength="150"
                    required
                >
            </div>

            <!-- Course Dropdown -->
            <div class="mb-3">
                <label class="form-label">Course *</label>

                <select name="course" class="form-select" required>

                    <option value="">Select your course</option>

                    <?php foreach ($courses as $courseOption): ?>

                        <option
                            value="<?= escape($courseOption) ?>"
                            <?= (($_POST['course'] ?? '') === $courseOption)
                                ? 'selected'
                                : '' ?>
                        >
                            <?= escape($courseOption) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <!-- Year Level -->
            <div class="mb-3">
                <label class="form-label">Year Level *</label>

                <select name="year_level" class="form-select" required>

                    <option value="">Select Year Level</option>

                    <?php
                    $years = STUDENT_YEARS;

                    foreach ($years as $year):
                    ?>

                        <option
                            value="<?= escape($year) ?>"
                            <?= (($_POST['year_level'] ?? '') === $year)
                                ? 'selected'
                                : '' ?>
                        >
                            <?= escape($year) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <!-- Username -->
            <div class="mb-3">
                <label class="form-label">Username *</label>

                <input
                    type="text"
                    name="username"
                    class="form-control"
                    value="<?= escape($_POST['username'] ?? '') ?>"
                    minlength="3"
                    maxlength="50"
                    autocomplete="username"
                    required
                >

                <small class="text-muted">
                    3–50 characters. Letters, numbers, dots,
                    underscores, and hyphens are allowed.
                </small>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="policy_agreement" name="policy_agreement"
                       value="1" required <?= $policyAgreement ? 'checked' : '' ?>>
                <label class="form-check-label" for="policy_agreement">
                    I have read and agree to the <a href="../terms_of_use.php?from=register" target="_blank" rel="noopener"
                        data-registration-policy="registration-terms_of_use">Terms of Use</a>
                    and acknowledge the <a href="../privacy_policy.php?from=register" target="_blank" rel="noopener"
                        data-registration-policy="registration-privacy_policy">Privacy Policy</a>.
                </label>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Continue to Email Verification
            </button>

        </form>

        <hr class="my-4">

        <div class="text-center">
            <p class="text-muted mb-2">Already have an account?</p>

            <a href="login.php" class="text-decoration-none">
                Back to Login
            </a>
        </div>

    </div>

</div>

<?php foreach (['terms_of_use' => 'Terms of Use', 'privacy_policy' => 'Privacy Policy'] as $policyFile => $policyTitle): ?>
    <?php
    require __DIR__ . '/../includes/' . $policyFile . '_content.php';
    $policyDialogId = 'registration-' . $policyFile;
    $policySectionPrefix = $policyDialogId . '-section-';
    ?>
    <dialog class="registration-policy-dialog" id="<?= escape($policyDialogId) ?>"
            aria-labelledby="<?= escape($policyDialogId) ?>-title" closedby="none">
        <header class="registration-policy-header">
            <h2 class="h3 mb-0" id="<?= escape($policyDialogId) ?>-title"><?= escape($policyTitle) ?></h2>
            <button type="button" class="registration-policy-close" aria-label="Close <?= escape($policyTitle) ?>"
                    data-registration-policy-close autofocus><span aria-hidden="true">&times;</span></button>
        </header>
        <div class="registration-policy-body" tabindex="0" role="region" aria-labelledby="<?= escape($policyDialogId) ?>-title">
            <?php require __DIR__ . '/../includes/library_policy_sections.php'; ?>
        </div>
    </dialog>
<?php endforeach; ?>

</body>
</html>
