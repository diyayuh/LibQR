<?php $notificationInDropdown = $notificationReturn === 'dashboard'; ?>
<?php if (!$notificationItems): ?>
    <p class="m-0 p-3 text-body-secondary">You have no notifications yet.</p>
<?php else: ?>
    <ul class="student-notification-list">
        <?php foreach ($notificationItems as $item): ?>
            <?php
            $unread = !(bool) $item['is_read'];
            $time = notificationDisplayTime($item['created_at']);
            ?>
            <li class="student-notification-item<?= $unread ? ' is-unread' : '' ?>">
                <div class="student-notification-heading<?= $notificationInDropdown ? ' student-notification-item-heading' : '' ?>">
                    <?php if ($notificationInDropdown): ?>
                        <?php [$notificationIcon, $notificationTone] = match ($item['title']) {
                            'Book Borrowed Successfully' => ['book-up', 'success'],
                            'Book Returned Successfully' => ['book-down', 'success'],
                            'Upcoming Book Due Date' => ['history', 'reminder'],
                            'Overdue Book' => ['circle-alert', 'overdue'],
                            default => ['bell', 'general'],
                        }; ?>
                        <svg class="library-icon student-notification-icon student-notification-icon-<?= $notificationTone ?>" aria-hidden="true">
                            <use href="../assets/lucide.svg#<?= $notificationIcon ?>"></use>
                        </svg>
                    <?php endif; ?>
                    <h3><?= escape($item['title']) ?></h3>
                    <?php if ($notificationInDropdown): ?>
                        <?php if ($unread): ?>
                            <span class="student-notification-unread-dot" aria-hidden="true"></span>
                            <span class="visually-hidden">Unread</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="student-notification-state"><?= $unread ? 'Unread' : 'Read' ?></span>
                    <?php endif; ?>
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
