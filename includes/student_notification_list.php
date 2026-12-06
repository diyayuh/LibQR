<?php if (!$notificationItems): ?>
    <p class="m-0 p-3 text-body-secondary">You have no notifications yet.</p>
<?php else: ?>
    <ul class="student-notification-list">
        <?php foreach ($notificationItems as $item): ?>
            <?php $unread = !(bool) $item['is_read']; $time = notificationDisplayTime($item['created_at']); ?>
            <li class="student-notification-item<?= $unread ? ' is-unread' : '' ?>">
                <div class="student-notification-heading">
                    <h3><?= escape($item['title']) ?></h3>
                    <span class="student-notification-state"><?= $unread ? 'Unread' : 'Read' ?></span>
                </div>
                <p><?= escape($item['message']) ?></p>
                <div class="student-notification-heading">
                    <time datetime="<?= escape($time->format(DATE_ATOM)) ?>"><?= escape($time->format('M j, Y · g:i A')) ?> PHT</time>
                    <?php if ($unread): ?>
                        <?php $notificationReadId = (string) $item['notification_id']; require __DIR__ . '/student_notification_action.php'; ?>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
