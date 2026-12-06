<?php

require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Student');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_qr.php';
require_once __DIR__ . '/../includes/library_qr.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

$view = $_GET['view'] ?? 'image';
if (!in_array($view, ['image', 'download', 'print'], true)) {
    http_response_code(404);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$query = $pdo->prepare("SELECT s.first_name, s.last_name, s.school_id
    FROM students s JOIN users u ON u.user_id = s.user_id
    WHERE u.user_id = ? AND u.role = 'Student' AND u.is_active = 1 AND u.must_change_password = 0");
$query->execute([$userId]);
$student = $query->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    http_response_code(403);
    exit('Student QR is available after account activation and password setup.');
}

try {
    $identity = studentQrIdentity($pdo, $userId);
    if (!$identity) {
        http_response_code(404);
        exit('Your Student QR is unavailable. Contact the library.');
    }
    $payload = studentQrPayload($identity, $userId);
    if ($view !== 'print') {
        $png = buildLibraryQr($payload, 1024, 128)->getString();
        header('Content-Type: image/png');
        header('X-Content-Type-Options: nosniff');
        if ($view === 'download') {
            header('Content-Disposition: attachment; filename="VSU_QRLibrary_Student_QR.png"');
        }
        echo $png;
        exit;
    }
} catch (Throwable $error) {
    error_log('Student QR display failed (code ' . $error->getCode() . ').');
    http_response_code(503);
    exit('Your Student QR is unavailable. Please try again later.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Student QR | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <style>
        .student-qr-print { max-width: 30rem; margin: 1.5rem auto; text-align: center; }
        .student-qr-print img { width: 60mm; max-width: 100%; height: auto; }
        @media print {
            body.library-theme { color: #000; background: #fff; }
            body.library-theme::before, .student-qr-print button { display: none; }
            .student-qr-print { margin: 0 auto; break-inside: avoid; }
        }
    </style>
</head>
<body class="library-theme">
    <main class="container student-qr-print">
        <h1 class="h4">VSU QRLibrary</h1>
        <p class="fw-semibold mb-0"><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></p>
        <p class="mb-0">Student ID <?= escape($student['school_id']) ?></p>
        <img class="d-block mx-auto my-3" src="student_qr.php" width="280" height="280"
             alt="Your Student Identification QR code">
        <button type="button" class="btn btn-primary" onclick="window.print()">Print QR</button>
    </main>
</body>
</html>
