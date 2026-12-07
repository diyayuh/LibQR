<form action="notifications.php" method="post" class="m-0">
    <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
    <input type="hidden" name="return_to" value="<?= escape($notificationReturn) ?>">
    <input type="hidden" name="page" value="<?= $notificationPage ?>">
    <?php if ($notificationReadId !== null): ?>
        <input type="hidden" name="notification_id" value="<?= escape($notificationReadId) ?>">
    <?php endif; ?>
    <button class="btn btn-sm btn-outline-primary" type="submit" name="action"
            value="<?= $notificationReadId === null ? 'all' : 'one' ?>">
        <?= $notificationReadId === null ? 'Mark all as read' : 'Mark as read' ?>
    </button>
</form>
