<?php
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

if (($_SESSION['role'] ?? null) !== 'Student' || !isset($pdo, $_SESSION['user_id'])) {
    return;
}

$notificationUnavailable = false;
try {
    $notificationUnread = studentNotificationCount($pdo, (int) $_SESSION['user_id'], true);
    $notificationItems = studentNotifications($pdo, (int) $_SESSION['user_id'], 5);
} catch (PDOException $exception) {
    $notificationUnavailable = true;
}
$notificationPage = 1;
$notificationReturn = 'dashboard';
?>
<details class="student-notification-menu" data-student-notification-menu
         <?= ($_GET['notifications'] ?? '') === 'open' ? 'open' : '' ?>>
    <summary class="student-notification-trigger"
             aria-label="<?= $notificationUnavailable ? 'Notifications' : 'Notifications, ' . $notificationUnread . ' unread' ?>"
             aria-controls="student-notification-panel" title="Notifications">
        <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#bell"></use></svg>
        <?php if (!$notificationUnavailable && $notificationUnread > 0): ?>
            <span class="student-notification-counter" aria-hidden="true"><?= $notificationUnread > 99 ? '99+' : $notificationUnread ?></span>
        <?php endif; ?>
    </summary>
    <section class="student-notification-panel" id="student-notification-panel" aria-labelledby="student-notification-title" tabindex="0">
        <div class="student-notification-heading">
            <h2 id="student-notification-title">Notifications</h2>
            <?php if (!$notificationUnavailable && $notificationUnread > 0): ?>
                <?php $notificationReadId = null; require __DIR__ . '/student_notification_action.php'; ?>
            <?php endif; ?>
        </div>
        <?php if ($notificationUnavailable): ?>
            <p class="m-0 p-3">Notifications are temporarily unavailable.</p>
        <?php else: ?>
            <div data-notification-preview>
                <?php require __DIR__ . '/student_notification_list.php'; ?>
            </div>
            <div id="student-notification-history-inline" data-notification-history hidden tabindex="-1"></div>
            <p class="m-0 px-3 text-body-secondary" data-notification-status role="status"></p>
            <?php if ($notificationItems): ?>
                <button type="button" class="btn btn-sm w-100" data-expand-notifications
                        aria-expanded="false" aria-controls="student-notification-history-inline">
                    View all notifications
                </button>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</details>
