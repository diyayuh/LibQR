<?php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_options.php';
require_once __DIR__ . '/../includes/student_registration_validation.php';

$error = '';
$fieldErrors = [];
$values = array_fill_keys(['school_id', 'first_name', 'last_name', 'email', 'course', 'year_level', 'username'], '');
$csrfToken = generateCSRFToken();
$policyAgreement = ($_POST['policy_agreement'] ?? '') === '1';
$courses = STUDENT_COURSES;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !verifyCSRFToken($submittedToken)) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page.');
    }

    foreach (array_keys($values) as $field) {
        $submitted = $_POST[$field] ?? '';
        $values[$field] = is_string($submitted) ? $submitted : '';
    }

    $schoolId = $values['school_id'] = registrationSchoolId($values['school_id']);
    $firstName = $values['first_name'] = registrationTrimName($values['first_name']);
    $lastName = $values['last_name'] = registrationTrimName($values['last_name']);
    $email = $values['email'] = strtolower($values['email']);
    $course = $values['course'] = trim($values['course']);
    $yearLevel = $values['year_level'] = trim($values['year_level']);
    $username = $values['username'] = trim($values['username']);
    $fieldErrors = registrationFieldErrors($values, $policyAgreement);

    if (!$fieldErrors) {
        require_once __DIR__ . '/../config/database.php';

        try {
            $fieldErrors = registrationDuplicateErrors($pdo, $schoolId, $email, $username);
            if (!$fieldErrors) {
                require_once __DIR__ . '/../config/mail.php';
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

            if ($e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                try {
                    $fieldErrors = registrationDuplicateErrors($pdo, $schoolId, $email, $username);
                } catch (PDOException $lookupError) {
                    error_log('Student registration duplicate lookup failed: ' . $lookupError->getCode());
                }
            }
            if (!$fieldErrors) {
                error_log('Student registration failed: ' . $e->getCode());
                $error = 'Registration could not be completed. Please try again.';
            }
        }
    }
}

$fieldClass = static fn (string $field): string => isset($fieldErrors[$field]) ? ' is-invalid' : '';
$fieldInvalid = static fn (string $field): string => isset($fieldErrors[$field]) ? 'true' : 'false';
$renderFeedback = static function (string $field) use ($fieldErrors): void {
    ?>
    <p class="registration-feedback" id="<?= escape($field) ?>_error" aria-live="polite"
       <?= isset($fieldErrors[$field]) ? '' : 'hidden' ?>><?= escape($fieldErrors[$field] ?? '') ?></p>
    <?php
};
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Registration | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <link rel="stylesheet" href="../assets/registration-policies.css?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/registration-policies.css'), 0, 12) ?>">
    <script src="../assets/registration-policies.js" defer></script>
    <script src="../assets/public-registration.js?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/public-registration.js'), 0, 12) ?>" defer></script>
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

        <form method="POST" action="register.php" id="public-registration" novalidate>

            <input type="hidden" name="csrf_token"
                   value="<?= escape($csrfToken) ?>">

            <div class="mb-3">
                <label class="form-label" for="school_id">Student ID *</label>
                <input type="text" id="school_id" name="school_id" inputmode="numeric"
                       class="form-control<?= $fieldClass('school_id') ?>" placeholder="XX-X-XXXXX"
                       value="<?= escape($values['school_id']) ?>" pattern="[0-9]{2}-[0-9]-[0-9]{5}"
                       aria-invalid="<?= $fieldInvalid('school_id') ?>"
                       aria-describedby="school_id_error school_id_hint" required>
                <?php $renderFeedback('school_id'); ?>
                <small id="school_id_hint" class="text-muted">Enter eight digits. Example: 24-1-12345.</small>
            </div>

            <div class="row">
                <?php foreach (['first_name' => ['First Name', 'given-name'], 'last_name' => ['Last Name', 'family-name']] as $field => [$label, $autocomplete]): ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="<?= $field ?>"><?= $label ?> *</label>
                        <input type="text" id="<?= $field ?>" name="<?= $field ?>" autocomplete="<?= $autocomplete ?>"
                               class="form-control<?= $fieldClass($field) ?>" value="<?= escape($values[$field]) ?>"
                               aria-invalid="<?= $fieldInvalid($field) ?>" aria-describedby="<?= $field ?>_error" required>
                        <?php $renderFeedback($field); ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email Address *</label>
                <input type="text" id="email" name="email" inputmode="email" autocomplete="email" autocapitalize="none"
                       class="form-control<?= $fieldClass('email') ?>" value="<?= escape($values['email']) ?>"
                       aria-invalid="<?= $fieldInvalid('email') ?>" aria-describedby="email_error" required>
                <?php $renderFeedback('email'); ?>
            </div>

            <?php foreach (['course' => ['Course', $courses], 'year_level' => ['Year Level', STUDENT_YEARS]] as $field => [$label, $options]): ?>
                <div class="mb-3">
                    <label class="form-label" for="<?= $field ?>"><?= $label ?> *</label>
                    <select id="<?= $field ?>" name="<?= $field ?>" class="form-select<?= $fieldClass($field) ?>"
                            aria-invalid="<?= $fieldInvalid($field) ?>" aria-describedby="<?= $field ?>_error" required>
                        <option value="">Select <?= $label ?></option>
                        <?php foreach ($options as $option): ?>
                            <option value="<?= escape($option) ?>" <?= $values[$field] === $option ? 'selected' : '' ?>>
                                <?= escape($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php $renderFeedback($field); ?>
                </div>
            <?php endforeach; ?>

            <div class="mb-3">
                <label class="form-label" for="username">Username *</label>
                <input type="text" id="username" name="username" autocomplete="username"
                       class="form-control<?= $fieldClass('username') ?>" value="<?= escape($values['username']) ?>"
                       aria-invalid="<?= $fieldInvalid('username') ?>" aria-describedby="username_error username_hint"
                       minlength="3" maxlength="50" required>
                <?php $renderFeedback('username'); ?>
                <small id="username_hint" class="text-muted">
                    3–50 characters. Letters, numbers, dots, underscores, and hyphens are allowed.
                </small>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input<?= $fieldClass('policy_agreement') ?>" type="checkbox"
                       id="policy_agreement" name="policy_agreement" value="1"
                       aria-invalid="<?= $fieldInvalid('policy_agreement') ?>" aria-describedby="policy_agreement_error"
                       required <?= $policyAgreement ? 'checked' : '' ?>>
                <label class="form-check-label" for="policy_agreement">
                    I have read and agree to the <a href="../terms_of_use.php?from=register" target="_blank" rel="noopener"
                        data-registration-policy="registration-terms_of_use">Terms of Use</a>
                    and acknowledge the <a href="../privacy_policy.php?from=register" target="_blank" rel="noopener"
                        data-registration-policy="registration-privacy_policy">Privacy Policy</a>.
                </label>
                <?php $renderFeedback('policy_agreement'); ?>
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
