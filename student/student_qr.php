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

$qrImageUrl = 'student_qr.php';
require __DIR__ . '/../includes/student_qr_response.php';
