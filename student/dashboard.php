
<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/csrf.php';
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
    if ($newPassword === '' || $confirmPassword === '') {
        $passwordError = 'Please complete both password fields.';
    } elseif ($newPassword !== $confirmPassword) {
        $passwordError = 'Passwords do not match.';
    } elseif (strlen($newPassword) < 8) {
        $passwordError = 'Password must contain at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $newPassword)) {
        $passwordError = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $newPassword)) {
        $passwordError = 'Password must contain at least one lowercase letter.';
    } elseif (!preg_match('/[0-9]/', $newPassword)) {
        $passwordError = 'Password must contain at least one number.';
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $newPassword)) {
        $passwordError = 'Password must contain at least one special character.';
    } else {

        // Hash the new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("
                UPDATE users
                SET password = ?,
                    must_change_password = 0,
                    is_active = 1
                WHERE user_id = ?
                  AND role = 'Student'
            ");

            $stmt->execute([
                $hashedPassword,
                $_SESSION['user_id']
            ]);

            if ($stmt->rowCount() > 0) {

                // Update session restriction
                $_SESSION['must_change_password'] = 0;

                // Regenerate session ID after password change
                session_regenerate_id(true);

                // Regenerate CSRF token
                unset($_SESSION['csrf_token']);

                header('Location: dashboard.php?password_changed=1');
                exit;

            } else {
                $passwordError = 'Unable to update your password. Please try again.';
            }

        } catch (PDOException $e) {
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

    <title>Student Dashboard | LibQR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-4">
    <a class="navbar-brand fw-bold" href="dashboard.php">LibQR</a>

    <div class="text-white">
        <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>

        <a href="/vsuQrLib/actions/logout.php"
           class="text-white text-decoration-none ms-3">
            Logout
        </a>
    </div>
</nav>

<div class="container py-5">

    <h2 class="fw-bold">
        Welcome, <?= htmlspecialchars($student['first_name'], ENT_QUOTES, 'UTF-8') ?>!
    </h2>

    <p class="text-muted">Welcome to your LibQR Student Dashboard.</p>

    <?php if ($passwordSuccess): ?>
        <div class="alert alert-success">
            Your password has been changed successfully!
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="fw-bold">Student Information</h5>

            <p class="mb-1">
                <strong>Name:</strong>
                <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p class="mb-1">
                <strong>School ID:</strong>
                <?= htmlspecialchars($student['school_id'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p class="mb-1">
                <strong>Course:</strong>
                <?= htmlspecialchars($student['course'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p class="mb-0">
                <strong>Year Level:</strong>
                <?= htmlspecialchars($student['year_level'], ENT_QUOTES, 'UTF-8') ?>
            </p>

        </div>
    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Currently Borrowed</h6>
                    <h2 class="fw-bold"><?= $borrowedCount ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Overdue Books</h6>
                    <h2 class="fw-bold text-danger"><?= $overdueCount ?></h2>
                </div>
            </div>
        </div>

    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <h5 class="fw-bold mb-3">My Library</h5>

            <div class="d-flex flex-wrap gap-2">

                <a href="catalog.php" class="btn btn-primary">
                    Book Catalog
                </a>

                <a href="borrowing_history.php"
                   class="btn btn-outline-primary">
                    My Borrowing History
                </a>

            </div>

        </div>
    </div>

</div>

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