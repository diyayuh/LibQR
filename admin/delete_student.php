<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
if ($method === 'POST' && !verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid security token. Refresh the page and try again.');
}
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('Invalid student record.');
}
require_once __DIR__ . '/../config/database.php';

$find = $pdo->prepare('SELECT s.school_id, s.first_name, s.last_name, s.user_id, u.username, u.role,
    EXISTS (SELECT 1 FROM borrowings b WHERE b.student_id = s.student_id) AS has_history
    FROM students s LEFT JOIN users u ON u.user_id = s.user_id
    WHERE s.student_id = ?');
$find->execute([$id]);
$student = $find->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    http_response_code(404);
    exit('Student record not found.');
}

$error = '';
$blocked = !empty($student['has_history']) || ($student['user_id'] !== null && $student['role'] !== 'Student');
if ($blocked) {
    $error = !empty($student['has_history'])
        ? 'This student has borrowing history. The profile and login account must be kept to preserve those records.'
        : 'The linked account is not a Student account. The profile cannot be deleted.';
    if ($method === 'POST') {
        http_response_code(409);
    }
} elseif ($method === 'POST') {
    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT user_id FROM students WHERE student_id = ? FOR UPDATE');
        $lock->execute([$id]);
        $current = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$current) {
            $pdo->rollBack();
            http_response_code(404);
            exit('Student record not found.');
        }

        $history = $pdo->prepare('SELECT borrowing_id FROM borrowings WHERE student_id = ? LIMIT 1 FOR UPDATE');
        $history->execute([$id]);
        if ($history->fetchColumn()) {
            throw new DomainException('This student has borrowing history and cannot be deleted.');
        }
        if ($current['user_id'] !== null) {
            $account = $pdo->prepare('SELECT role FROM users WHERE user_id = ? FOR UPDATE');
            $account->execute([$current['user_id']]);
            if ($account->fetchColumn() !== 'Student') {
                throw new DomainException('The linked account is not a Student account. The profile cannot be deleted.');
            }
        }

        $pdo->prepare('DELETE FROM students WHERE student_id = ?')->execute([$id]);
        if ($current['user_id'] !== null) {
            $pdo->prepare("DELETE FROM users WHERE user_id = ? AND role = 'Student'")->execute([$current['user_id']]);
        }
        $pdo->commit();
        header('Location: students.php?deleted=1', true, 303);
        exit;
    } catch (DomainException | PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof DomainException) {
            $error = $exception->getMessage();
            $blocked = true;
            http_response_code(409);
        } elseif ((int) ($exception->errorInfo[1] ?? 0) === 1451) {
            $error = 'This student or account is linked to library records and cannot be deleted.';
            $blocked = true;
            http_response_code(409);
        } else {
            error_log('Delete student failed (code ' . $exception->getCode() . ').');
            $error = 'Unable to delete this student. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete Student | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/library-theme.css">
</head>
<body class="library-theme library-shell">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container py-4">
    <section class="card mx-auto" style="max-width: 36rem">
        <div class="card-body p-3 p-md-4">
            <h1 class="h3 mb-3">Delete Student</h1>
            <p><strong><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></strong>
                (<?= escape($student['school_id']) ?>)</p>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
            <?php endif; ?>
            <?php if (!$blocked): ?>
                <p>This permanently deletes the student profile<?= $student['user_id'] !== null ? ' and its login account' : '' ?>.</p>
                <form method="post" action="delete_student.php?id=<?= $id ?>" class="d-flex flex-wrap gap-2">
                    <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
                    <button class="btn btn-danger" type="submit">Delete student</button>
                    <a class="btn btn-outline-secondary" href="students.php">Cancel</a>
                </form>
            <?php else: ?>
                <a class="btn btn-outline-secondary" href="students.php">Return to Student Management</a>
            <?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>
