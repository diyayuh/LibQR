<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/account_password.php';
require_once __DIR__ . '/../includes/student_qr.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

$passwordError = '';
$passwordSuccess = false;

// Handle mandatory password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['change_password'])) {

    if (empty($_SESSION['must_change_password'])) {
        header('Location: dashboard.php');
        exit;
    }

    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($token)) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page and try again.');
    }

    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate password fields
    if (!is_string($newPassword) || !is_string($confirmPassword) || $newPassword === '' || $confirmPassword === '') {
        $passwordError = 'Please complete both password fields.';
    } elseif ($newPassword !== $confirmPassword) {
        $passwordError = 'Passwords do not match.';
    } else {
        $passwordError = libraryPasswordError($newPassword);
    }

    if ($passwordError === '') {

        // Hash the new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("
                UPDATE users
                SET password = ?,
                    must_change_password = 0,
                    student_session_version = student_session_version + 1
                WHERE user_id = ?
                  AND role = 'Student'
                  AND is_active = 1
                  AND must_change_password = 1
                  AND student_session_version = ?
            ");

            $stmt->execute([
                $hashedPassword,
                $_SESSION['user_id'],
                $_SESSION['student_session_version']
            ]);

            if ($stmt->rowCount() > 0) {
                assignStudentQr($pdo, (int) $_SESSION['user_id']);
                $pdo->commit();

                // Update session restriction
                $_SESSION['must_change_password'] = 0;
                $_SESSION['student_session_version']++;

                // Regenerate session ID after password change
                session_regenerate_id(true);

                // Regenerate CSRF token
                unset($_SESSION['csrf_token']);

                header('Location: dashboard.php?password_changed=1');
                exit;

            } else {
                $pdo->rollBack();
                $passwordError = 'Unable to update your password. Please try again.';
            }

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $passwordError = 'A database error occurred. Please try again.';
        }
    }
}

// Show success message after password change
if (isset($_GET['password_changed']) &&
    $_GET['password_changed'] === '1') {
    $passwordSuccess = true;
}

// Get student information
$stmt = $pdo->prepare("
    SELECT first_name, last_name, school_id, course, year_level
    FROM students
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die('Student profile not found. Please contact the administrator.');
}

// Get currently borrowed books
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM borrowings b
    WHERE b.student_id = (
        SELECT student_id FROM students WHERE user_id = ?
    )
    AND b.status = 'Borrowed'
    AND NOT EXISTS (
        SELECT 1 FROM returns r
        WHERE r.borrowing_id = b.borrowing_id
    )
");
$stmt->execute([$_SESSION['user_id']]);
$borrowedCount = $stmt->fetchColumn();

// Get overdue books
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM borrowings b
    WHERE b.student_id = (
        SELECT student_id FROM students WHERE user_id = ?
    )
    AND b.status = 'Borrowed'
    AND b.due_date < CURDATE()
    AND NOT EXISTS (
        SELECT 1 FROM returns r
        WHERE r.borrowing_id = b.borrowing_id
    )
");
$stmt->execute([$_SESSION['user_id']]);
$overdueCount = $stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Student Dashboard | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>

<body class="library-theme library-shell">

<?php
$studentDashboardProfile = $student;
require __DIR__ . '/../includes/library_navigation.php';
?>

<main class="container py-4 student-dashboard">

    <header class="student-page-heading">
        <h1>Welcome, <?= htmlspecialchars($student['first_name'], ENT_QUOTES, 'UTF-8') ?>!</h1>
        <p>View your borrowed books and access your Student QR.</p>
    </header>

    <?php if ($passwordSuccess): ?>
        <div class="alert alert-success">
            Your password has been changed successfully!
        </div>
    <?php endif; ?>

    <section class="dashboard-overview" aria-labelledby="student-loan-summary">
        <h2 id="student-loan-summary">Your Borrowing Details</h2>
        <dl class="student-loan-summary">
            <div>
                <dt>Currently borrowed</dt>
                <dd><?= $borrowedCount ?></dd>
            </div>
            <div>
                <dt>Overdue books</dt>
                <dd<?= $overdueCount > 0 ? ' class="student-loan-overdue"' : '' ?>><?= $overdueCount ?></dd>
            </div>
        </dl>
    </section>

    <div class="student-dashboard-resources">
        <nav class="card dashboard-resource-list p-3" aria-labelledby="my-library-heading">
            <h2 id="my-library-heading">My Library</h2>
            <a href="catalog.php">
                <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#book-open"></use></svg>
                <span>Book Catalog</span>
                <svg class="library-icon dashboard-resource-arrow" aria-hidden="true"><use href="../assets/lucide.svg#chevron-down"></use></svg>
            </a>
            <a href="borrowing_history.php">
                <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#history"></use></svg>
                <span>My Borrowing History</span>
                <svg class="library-icon dashboard-resource-arrow" aria-hidden="true"><use href="../assets/lucide.svg#chevron-down"></use></svg>
            </a>
        </nav>
        <?php if (empty($_SESSION['must_change_password'])): ?>
            <?php require __DIR__ . '/../includes/student_qr_card.php'; ?>
        <?php endif; ?>
    </div>

</main>

<footer class="container pb-4">
    <div class="library-policy-footer small text-body-secondary">
        <span>&copy; <?= date('Y') ?> Visayas State University Isabel</span>
        <nav class="d-flex flex-wrap gap-3" aria-label="Library policies">
            <?php require __DIR__ . '/../includes/library_policy_links.php'; ?>
        </nav>
    </div>
</footer>

<!-- Mandatory Password Change Modal -->
<?php if (!empty($_SESSION['must_change_password'])): ?>

<div class="modal fade"
     id="changePasswordModal"
     tabindex="-1"
     data-bs-backdrop="static"
     data-bs-keyboard="false"
     aria-labelledby="changePasswordTitle"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="changePasswordTitle">
                    Set Your Password
                </h5>
            </div>

            <div class="modal-body p-4">

                <p class="text-muted">
                    Before accessing your library account, please create
                    your personal password.
                </p>

                <?php if ($passwordError !== ''): ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="dashboard.php">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars(generateCSRFToken(), ENT_QUOTES, 'UTF-8') ?>">

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            New Password
                        </label>

                        <input type="password"
                               name="new_password"
                               id="new_password"
                               class="form-control"
                               minlength="8"
                               autocomplete="new-password"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Confirm New Password
                        </label>

                        <input type="password"
                               name="confirm_password"
                               class="form-control"
                               minlength="8"
                               autocomplete="new-password"
                               required>

                    </div>

                    <div class="small text-muted mb-3">
                        Your password must have:

                        <ul class="mb-0">
                            <li>At least 8 characters</li>
                            <li>One uppercase letter</li>
                            <li>One lowercase letter</li>
                            <li>One number</li>
                            <li>One special character</li>
                        </ul>
                    </div>

                    <button type="submit"
                            name="change_password"
                            value="1"
                            class="btn btn-primary w-100">
                        Save New Password
                    </button>

                </form>

            </div>

        </div>

    </div>

</div>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (empty($_SESSION['must_change_password'])): ?>
    <script src="../assets/student-qr.js" defer></script>
<?php endif; ?>

<?php if (!empty($_SESSION['must_change_password'])): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalElement = document.getElementById('changePasswordModal');

        const passwordModal = new bootstrap.Modal(modalElement, {
            backdrop: 'static',
            keyboard: false
        });

        passwordModal.show();
    });
</script>
<?php endif; ?>

</body>
</html>
