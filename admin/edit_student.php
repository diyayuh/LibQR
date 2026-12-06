<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_options.php';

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

$find = $pdo->prepare('SELECT s.school_id, s.first_name, s.last_name, s.email, s.course, s.year_level,
    s.user_id, u.username
    FROM students s LEFT JOIN users u ON u.user_id = s.user_id
    WHERE s.student_id = ?');
$find->execute([$id]);
$student = $find->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    http_response_code(404);
    exit('Student record not found.');
}

$fields = [
    'school_id' => ['Student ID', 'text', 50],
    'first_name' => ['First name', 'text', 100],
    'last_name' => ['Last name', 'text', 100],
    'email' => ['Email', 'email', 150],
];
$choices = [
    'course' => ['Course / Program', 'Select a program', STUDENT_COURSES],
    'year_level' => ['Year Level', 'Select a year level', STUDENT_YEARS],
];
$values = array_intersect_key($student, $fields + $choices);
$errors = [];
if ($method === 'POST') {
    foreach ($values as $key => &$value) {
        $input = $_POST[$key] ?? null;
        if (!is_string($input)) {
            $errors[] = 'Submit all fields from the edit form.';
            break;
        }
        $value = isset($choices[$key]) ? $input : trim($input);
    }
    unset($value);

    foreach ($fields as $key => [$label, , $limit]) {
        if ($values[$key] === (string) $student[$key]) {
            continue;
        }
        $length = preg_match_all('/./us', (string) $values[$key]);
        if ($length === false || $length > $limit) {
            $errors[] = "$label must contain at most $limit characters.";
        }
    }
    if ($values['school_id'] !== $student['school_id'] && !preg_match('/^[A-Za-z0-9-]+$/D', $values['school_id'])) {
        $errors[] = 'Student ID may contain only letters, numbers, and hyphens.';
    }
    foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $key => $label) {
        if ($values[$key] !== $student[$key] && !preg_match("~^[\p{L}\p{M}]+(?:[ .\x{2019}'-][\p{L}\p{M}]+)*$~uD", $values[$key])) {
            $errors[] = "$label must contain letters. Spaces, periods, hyphens, and apostrophes are allowed.";
        }
    }
    if ($values['email'] !== '' && $values['email'] !== $student['email'] && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address or leave Email blank.';
    }
    foreach ($choices as $key => [$label, , $options]) {
        if ($values[$key] !== (string) $student[$key] && !in_array($values[$key], $options, true)) {
            $errors[] = "Select an accepted value for $label.";
        }
    }

    if (!$errors) {
        try {
            // Hold duplicate lookups and updates in one transaction. Email has no unique index.
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT school_id, email, user_id FROM students WHERE student_id = ? FOR UPDATE');
            $lock->execute([$id]);
            $current = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
                $errors[] = 'This student record no longer exists.';
            } else {
                if ($values['school_id'] !== $current['school_id']) {
                    $check = $pdo->prepare('SELECT student_id FROM students WHERE school_id = ? AND student_id <> ?');
                    $check->execute([$values['school_id'], $id]);
                    if ($check->fetchColumn()) {
                        $errors[] = 'Student ID already exists.';
                    }
                }
                if ($values['email'] !== (string) $current['email']) {
                    if ($values['email'] !== '') {
                        $check = $pdo->prepare('SELECT student_id FROM students WHERE email = ? AND student_id <> ?');
                        $check->execute([$values['email'], $id]);
                        if ($check->fetchColumn()) {
                            $errors[] = 'Email address is already registered.';
                        }
                    }
                    $check = $pdo->prepare('SELECT verification_id FROM email_verifications
                        WHERE user_id = ? AND expires_at > NOW() AND attempts < 5');
                    $check->execute([$current['user_id']]);
                    if ($check->fetchColumn()) {
                        $errors[] = 'Wait for the current verification code to expire before changing this email address.';
                    }
                }
            }
            if ($errors) {
                $pdo->rollBack();
            } else {
                $update = $pdo->prepare('UPDATE students
                    SET school_id = ?, first_name = ?, last_name = ?, email = ?, course = ?, year_level = ?
                    WHERE student_id = ?');
                $update->execute([
                    $values['school_id'], $values['first_name'], $values['last_name'],
                    $values['email'] === '' ? null : $values['email'],
                    $values['course'] === '' ? null : $values['course'],
                    $values['year_level'] === '' ? null : $values['year_level'], $id,
                ]);
                $pdo->commit();
                header('Location: students.php?updated=1', true, 303);
                exit;
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'Student ID already exists.';
            } else {
                error_log('Edit student failed (code ' . $exception->getCode() . ').');
                $errors[] = 'Unable to save the student profile. Please try again.';
            }
        }
    }
}
$dialog = ($_GET['view'] ?? '') === 'dialog';
if ($dialog) {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Student-Dialog: 1');
    require __DIR__ . '/../includes/edit_student_form.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Student | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>
<body class="library-theme library-shell admin-action-buttons">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container py-4">
    <section class="card mx-auto" style="max-width: 48rem">
        <div class="card-body p-3 p-md-4">
            <h1 class="h3 mb-3">Edit Student</h1>
            <?php require __DIR__ . '/../includes/edit_student_form.php'; ?>
        </div>
    </section>
</main>
</body>
</html>
