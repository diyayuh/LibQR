<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_admin.php';
require_once __DIR__ . '/../includes/student_qr.php';
require_once __DIR__ . '/../includes/library_qr.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$view = $_GET['view'] ?? 'image';
if (!$id || !in_array($view, ['image', 'download', 'print', 'dialog'], true)) {
    http_response_code(404);
    exit;
}
$student = adminStudentAccount($pdo, $id);
if (!$student) {
    http_response_code(404);
    exit('Student account not found.');
}
$userId = (int) $student['user_id'];
$qrImageUrl = 'student_qr.php?id=' . $id;
require __DIR__ . '/../includes/student_qr_response.php';
