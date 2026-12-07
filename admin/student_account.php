<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_admin.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
if ($method === 'POST' && !verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid request. Refresh the page and try again.');
}
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$action = $_GET['action'] ?? '';
$labels = ['reset' => 'Reset Password', 'activate' => 'Activate Account', 'deactivate' => 'Deactivate Account'];
if (!$id || !is_string($action) || !isset($labels[$action])) {
    http_response_code(400);
    exit('Invalid student account action.');
}
$student = adminStudentAccount($pdo, $id);
if (!$student) {
    http_response_code(404);
    exit('Student account not found.');
}
$title = $labels[$action];
$url = 'student_account.php?id=' . $id . '&action=' . $action;
$dialog = ($_GET['view'] ?? '') === 'dialog';
$status = studentAccountStatus($student);
$canSubmit = $action === 'reset' || ($action === 'activate' && $status === 'Inactive')
    || ($action === 'deactivate' && $status === 'Active');
$error = '';
$defaultPassword = null;
if ($method === 'POST') {
    try {
        $version = $_POST['version'] ?? null;
        if (!$canSubmit || !is_string($version)) {
            throw new DomainException('This action is no longer available for the student.');
        }
        $defaultPassword = administerStudentAccount($pdo, (int) $_SESSION['user_id'], $id, $action, $version);
        if ($defaultPassword === null) {
            header('Location: students.php?account=' . $action, true, 303);
            exit;
        }
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
        $canSubmit = false;
        http_response_code(409);
    } catch (Throwable $exception) {
        error_log('Student account update failed (code ' . $exception->getCode() . ').');
        $error = 'Unable to update the student account. Please try again.';
        http_response_code(500);
    }
}
header('Cache-Control: no-store, private');
if ($dialog) {
    header('X-Student-Dialog: 1');
} else {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?> | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>
<body class="library-theme library-shell admin-action-buttons">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container py-4">
    <section class="card mx-auto" style="max-width: 36rem">
        <div class="card-body">
            <h1 class="h4"><?= escape($title) ?></h1>
<?php } ?>
<p><strong><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></strong>
    (<?= escape($student['school_id']) ?>)</p>
<?php if ($defaultPassword !== null): ?>
    <p>Password reset. Share the default password securely with the student.</p>
    <label for="student-temporary-password" class="form-label">Default password</label>
    <div class="input-group mb-2">
        <input class="form-control font-monospace" id="student-temporary-password" type="text"
               value="<?= escape($defaultPassword) ?>" readonly autocomplete="off">
        <button class="btn btn-outline-primary" type="button" data-copy-student-password>Copy Password</button>
    </div>
    <p class="small mb-0" role="status" data-copy-student-status></p>
<?php else: ?>
    <?php if ($error !== ''): ?><p class="alert alert-danger" role="alert"><?= escape($error) ?></p><?php endif; ?>
    <?php if ($canSubmit): ?>
        <p><?= match ($action) {
            'reset' => 'This restores the same default password used by Add Student and signs the student out. They must change it the next time they sign in.',
            'deactivate' => 'This student will be signed out and blocked from signing in or borrowing books. Books already borrowed can still be returned.',
            'activate' => 'This student will be able to sign in again using their existing credentials.',
        } ?></p>
        <form method="post" action="<?= escape($url) ?>">
            <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
            <input type="hidden" name="version" value="<?= (int) $student['student_session_version'] ?>">
            <?php if ($dialog): ?>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <?php endif; ?>
            <button type="submit" class="btn <?= $action === 'deactivate' ? 'btn-danger' : 'btn-primary' ?>">
                <?= escape($title) ?>
            </button>
        </form>
    <?php elseif ($error === ''): ?>
        <p>This action is unavailable while the account status is <?= escape($status) ?>.</p>
    <?php endif; ?>
<?php endif; ?>
<?php if (!$dialog): ?>
            <a class="btn btn-link px-0 mt-2" href="students.php">Back to Student Management</a>
        </div>
    </section>
</main>
<script src="../assets/student-actions.js" defer></script>
</body>
</html>
<?php endif; ?>
