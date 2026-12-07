<?php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/student_qr.php';

// Make sure the student has just registered.
if (empty($_SESSION['pending_registration_user_id'])) {
    header('Location: register.php');
    exit;
}

$userId = (int) $_SESSION['pending_registration_user_id'];

$error = '';

// Generate a page-specific CSRF token.
if (empty($_SESSION['verify_email_csrf'])) {
    $_SESSION['verify_email_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['verify_email_csrf'], $submittedToken)
    ) {
        $error = 'Invalid request. Please refresh the page.';

    } else {

        $code = trim($_POST['code'] ?? '');

        if (!preg_match('/^[0-9]{6}$/', $code)) {
            $error = 'Please enter a valid 6-digit verification code.';

        } else {

            try {

                $stmt = $pdo->prepare("
                    SELECT
                        u.user_id,
                        u.username,
                        u.role,
                        u.is_active,
                        ev.code_hash,
                        ev.expires_at,
                        ev.attempts
                    FROM users u
                    INNER JOIN email_verifications ev
                        ON u.user_id = ev.user_id
                    WHERE u.user_id = ?
                    AND u.role = 'Student'
                    AND u.is_active = 0
                    LIMIT 1
                ");

                $stmt->execute([$userId]);
                $verification = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$verification) {

                    $error = 'Verification record not found. Please register again.';

                } elseif ((int) $verification['attempts'] >= 5) {

                    $error = 'You have reached the maximum number of attempts. Please register again.';

                } elseif (strtotime($verification['expires_at']) <= time()) {

                    $error = 'Your verification code has expired. Please register again.';

                } elseif (!password_verify($code, $verification['code_hash'])) {

                    $update = $pdo->prepare("
                        UPDATE email_verifications
                        SET attempts = attempts + 1
                        WHERE user_id = ?
                        AND attempts < 5
                    ");

                    $update->execute([$userId]);

                    $error = 'Incorrect verification code. Please try again.';

                } else {

                    $pdo->beginTransaction();
                    $activate = $pdo->prepare("UPDATE users SET is_active = 1, must_change_password = 1
                        WHERE user_id = ? AND role = 'Student' AND is_active = 0");
                    $activate->execute([$userId]);
                    if ($activate->rowCount() !== 1) {
                        throw new RuntimeException('Pending account is no longer available.');
                    }
                    $version = $pdo->prepare("SELECT student_session_version FROM users WHERE user_id = ?");
                    $version->execute([$userId]);
                    $sessionVersion = (int) $version->fetchColumn();
                    // Consume the verification record and assign the QR atomically.
                    $delete = $pdo->prepare("
                        DELETE FROM email_verifications
                        WHERE user_id = ?
                        AND code_hash = ?
                        AND attempts < 5
                    ");

                    $delete->execute([$userId, $verification['code_hash']]);
                    if ($delete->rowCount() !== 1) {
                        throw new RuntimeException('Verification record is no longer available.');
                    }
                    assignStudentQr($pdo, $userId);
                    $pdo->commit();

                    // Prevent session fixation.
                    session_regenerate_id(true);

                    // Create a restricted Student session.
                    $_SESSION['user_id'] = $verification['user_id'];
                    $_SESSION['username'] = $verification['username'];
                    $_SESSION['role'] = 'Student';

                    // Student must create a personal password.
                    $_SESSION['must_change_password'] = 1;
                    $_SESSION['student_session_version'] = $sessionVersion;

                    $_SESSION['last_activity'] = time();

                    // Clear registration verification session data.
                    unset($_SESSION['pending_registration_user_id']);
                    unset($_SESSION['verify_email_csrf']);
                    unset($_SESSION['verified_registration_user_id']);

                    // Redirect to Student Dashboard.
                    header('Location: ../student/dashboard.php', true, 303);
                    exit;
                }

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Email verification failed (code ' . $e->getCode() . ').');

                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verify Email | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>

<body class="library-theme">

<div class="container min-vh-100 d-flex align-items-center justify-content-center">

    <div class="card shadow-sm border-0"
         style="max-width: 450px; width: 100%;">

        <div class="card-body p-4 p-md-5">

            <div class="text-center mb-4">

                <h1>Verify Your Email</h1>

                <p class="text-muted mb-0">
                    Enter the 6-digit verification code sent to your email address.
                </p>

            </div>

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['verify_email_csrf'], ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="mb-3">

                    <label for="code" class="form-label fw-semibold">
                        Verification Code
                    </label>

                    <input
                        type="text"
                        class="form-control form-control-lg text-center"
                        id="code"
                        name="code"
                        placeholder="000000"
                        maxlength="6"
                        minlength="6"
                        pattern="[0-9]{6}"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        required
                        autofocus
                    >

                    <small class="text-muted">
                        Your code expires after 5 minutes.
                    </small>

                </div>

                <button type="submit"
                        class="btn btn-primary btn-lg w-100">
                    Verify Email
                </button>

            </form>

        </div>
    </div>

</div>

</body>
</html>
