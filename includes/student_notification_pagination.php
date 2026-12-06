<?php if ($lastPage > 1): ?>
    <nav class="student-notification-pagination" aria-label="Notification pages">
        <?php if ($notificationPage > 1): ?><a href="?page=<?= $notificationPage - 1 ?>">Previous</a><?php endif; ?>
        <span>Page <?= $notificationPage ?> of <?= $lastPage ?></span>
        <?php if ($notificationPage < $lastPage): ?><a href="?page=<?= $notificationPage + 1 ?>">Next</a><?php endif; ?>
    </nav>
<?php endif; ?>
