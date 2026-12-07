<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Student');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';

$user = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST', 'HEAD'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
$notificationPage = max(1, filter_var(
    $method === 'POST' ? ($_POST['page'] ?? 1) : ($_GET['page'] ?? 1),
    FILTER_VALIDATE_INT
) ?: 1);
$notificationError = false;
$inlineHistory = $method === 'GET' && ($_GET['view'] ?? '') === 'inline';

try {
    if ($method === 'POST') {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Invalid request. Please refresh the page and try again.');
        }
        $action = $_POST['action'] ?? null;
        $id = $_POST['notification_id'] ?? null;
        if ($action === 'all') {
            markStudentNotificationsRead($pdo, $user);
        } elseif ($action === 'one' && is_string($id) && preg_match('/^[1-9][0-9]{0,19}$/D', $id)
            && (strlen($id) < 20 || strcmp($id, '18446744073709551615') <= 0)) {
            markStudentNotificationsRead($pdo, $user, $id);
        } else {
            http_response_code(400);
            exit('Invalid notification action.');
        }
        $location = ($_POST['return_to'] ?? '') === 'dashboard'
            ? 'dashboard.php?notifications=open' : 'notifications.php?page=' . $notificationPage;
        header('Location: ' . $location, true, 303);
        exit;
    }

    $perPage = 20;
    $lastPage = max(1, (int) ceil(studentNotificationCount($pdo, $user) / $perPage));
    $notificationPage = min($notificationPage, $lastPage);
    $notificationUnread = $inlineHistory ? 0 : studentNotificationCount($pdo, $user, true);
    $notificationItems = studentNotifications($pdo, $user, $perPage, ($notificationPage - 1) * $perPage);
    $notificationReturn = $inlineHistory ? 'dashboard' : 'history';
} catch (PDOException $exception) {
    http_response_code(503);
    $notificationError = true;
}

if ($inlineHistory) {
    if (!$notificationError) {
        require __DIR__ . '/../includes/student_notification_list.php';
        require __DIR__ . '/../includes/student_notification_pagination.php';
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notifications | VSU QRLibrary</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>
<body class="library-theme library-shell">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container py-4 student-notification-history">
    <header class="student-page-heading student-notification-heading">
        <h1 class="mb-0">Notifications</h1>
        <a class="btn btn-sm btn-outline-secondary" href="dashboard.php">Back to dashboard</a>
    </header>
    <?php if (!$notificationError && $notificationUnread > 0): ?>
        <div class="d-flex justify-content-end mb-2">
            <?php $notificationReadId = null; require __DIR__ . '/../includes/student_notification_action.php'; ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <?php if ($notificationError): ?>
            <p class="m-0 p-3">Notifications are temporarily unavailable. Please try again later.</p>
        <?php else: ?>
            <?php require __DIR__ . '/../includes/student_notification_list.php'; ?>
        <?php endif; ?>
    </div>
    <?php if (!$notificationError) { require __DIR__ . '/../includes/student_notification_pagination.php'; } ?>
</main>
</body>
</html>
