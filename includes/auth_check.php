<?php

require_once __DIR__ . '/session.php';

// Inactivity timeout: 30 minutes
$sessionTimeout = 1800;

// Check if user is logged in
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /vsuQrLib/auth/login.php');
        exit;
    }
}

requireLogin();

// Check session inactivity
if (
    isset($_SESSION['last_activity']) &&
    (time() - $_SESSION['last_activity']) > $sessionTimeout
) {
    // Clear session data
    $_SESSION = [];

    // Remove session cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // Destroy session
    session_destroy();

    header('Location: /vsuQrLib/auth/login.php?timeout=1');
    exit;
}

// Update last activity timestamp
$_SESSION['last_activity'] = time();

// Prevent caching of protected pages
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Revalidate access for every protected Student request.
if ($_SESSION['role'] === 'Student') {
    require_once __DIR__ . '/../config/database.php';
    $studentAccount = $pdo->prepare("SELECT student_session_version, must_change_password
        FROM users WHERE user_id = ? AND role = 'Student' AND is_active = 1");
    $studentAccount->execute([$_SESSION['user_id']]);
    $account = $studentAccount->fetch();
    if (!$account || ($_SESSION['student_session_version'] ?? 0) !== (int) $account['student_session_version']) {
        header('Location: /vsuQrLib/actions/logout.php');
        exit;
    }
    $_SESSION['student_session_version'] = (int) $account['student_session_version'];
    $_SESSION['must_change_password'] = (int) $account['must_change_password'];
}

// Require students to change their password first
if (
    $_SESSION['role'] === 'Student' &&
    !empty($_SESSION['must_change_password']) &&
    basename($_SERVER['SCRIPT_NAME']) !== 'dashboard.php' &&
    basename($_SERVER['SCRIPT_NAME']) !== 'logout.php'
) {
    header('Location: /vsuQrLib/student/dashboard.php');
    exit;
}
// Check user role
function requireRole($role) {

    requireLogin();

    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        exit('403 Forbidden: You are not authorized to access this page.');
    }
}
