<?php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Verify CSRF token
$token = $_POST['csrf_token'] ?? '';

if (!verifyCSRFToken($token)) {
    http_response_code(403);
    exit('Invalid request. Please return to the login page and try again.');
}

// Get submitted credentials
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header('Location: login.php?error=1');
    exit;
}

// Find user using a prepared statement
$stmt = $pdo->prepare(
    "SELECT user_id, username, password, role, is_active,
            must_change_password, student_session_version
     FROM users
     WHERE username = :username
     LIMIT 1"
);

$stmt->execute(['username' => $username]);

$user = $stmt->fetch();

// Verify account and password
if (
    $user &&
    (int) $user['is_active'] === 1 &&
    password_verify($password, $user['password'])
) {
    // Prevent session fixation
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['must_change_password'] = (int) $user['must_change_password'];
    $_SESSION['student_session_version'] = (int) $user['student_session_version'];
    $_SESSION['last_activity'] = time();

    unset($_SESSION['csrf_token']);

    // Redirect according to user role
    if ($user['role'] === 'Admin') {
        header('Location: /vsuQrLib/admin/dashboard.php');
        exit;
    }

    if ($user['role'] === 'Student') {
        header('Location: /vsuQrLib/student/dashboard.php');
        exit;
    }
}

// Generic error message
header('Location: login.php?error=1');
exit;
