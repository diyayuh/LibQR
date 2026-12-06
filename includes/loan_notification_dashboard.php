<?php
if (($_SESSION['role'] ?? null) !== 'Admin' || !isset($pdo)) {
    return;
}

$notificationSummary = [];
$notificationHistory = [];
$notificationNotice = '';
try {
    $notificationSummary = $pdo->query("SELECT
        COUNT(CASE WHEN status = 'SENT' THEN 1 END) AS sent,
        COUNT(CASE WHEN status = 'SENT' AND notification_type = 'DUE_REMINDER' THEN 1 END) AS reminders,
        COUNT(CASE WHEN status = 'SENT' AND notification_type = 'OVERDUE' THEN 1 END) AS overdue,
        COUNT(CASE WHEN status = 'FAILED' THEN 1 END) AS failures,
        COUNT(CASE WHEN status IN ('SENDING', 'UNCONFIRMED') THEN 1 END) AS pending
        FROM loan_email_notifications")->fetch();
    $notificationHistory = $pdo->query('SELECT student_name, recipient_email, book_title, notification_type,
        COALESCE(sent_at, attempted_at) AS notification_at, status
        FROM loan_email_notifications ORDER BY notification_id DESC LIMIT 10')->fetchAll();
} catch (PDOException $exception) {
    $notificationNotice = $exception->getCode() === '42S02'
        ? 'Apply the email notification migration to enable the notification history.'
        : 'Email notification history is temporarily unavailable.';
}
?>
<section class="card mt-3" aria-labelledby="loan-notification-heading">
    <div class="card-header">
        <h2 class="h5 mb-0" id="loan-notification-heading">Email Notifications</h2>
    </div>
    <div class="card-body">
        <?php if ($notificationNotice !== ''): ?>
            <p class="text-muted mb-0"><?= escape($notificationNotice) ?></p>
        <?php else: ?>
            <dl class="row row-cols-2 row-cols-lg-4 g-2 mb-3">
                <?php foreach (['sent' => 'Total sent', 'reminders' => 'Due-date reminders sent',
                    'overdue' => 'Overdue notifications sent', 'failures' => 'Failed email attempts'] as $key => $label): ?>
                    <div class="col">
                        <dt class="small text-muted"><?= escape($label) ?></dt>
                        <dd class="h5 mb-0"><?= number_format((int) $notificationSummary[$key]) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
            <?php if ($notificationSummary['pending'] > 0): ?>
                <p class="small text-muted"><?= number_format((int) $notificationSummary['pending']) ?> in progress or awaiting delivery review.</p>
            <?php endif; ?>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Recent email notification history">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Student</th><th scope="col">Recipient email</th><th scope="col">Book title</th>
                            <th scope="col">Notification type</th><th scope="col">Date and time (PHT)</th><th scope="col">Sending status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notificationHistory as $notification): ?>
                            <?php [$statusLabel, $statusClass] = match ($notification['status']) {
                                'SENT' => ['Sent', 'text-bg-success'],
                                'FAILED' => ['Failed', 'text-bg-danger'],
                                'SENDING' => ['Pending', 'text-bg-warning'],
                                default => ['Unconfirmed', 'text-bg-warning'],
                            }; ?>
                            <tr>
                                <td><?= escape($notification['student_name']) ?></td>
                                <td><?= escape($notification['recipient_email']) ?></td>
                                <td><?= escape($notification['book_title']) ?></td>
                                <td><?= $notification['notification_type'] === 'DUE_REMINDER' ? 'Due-date reminder' : 'Overdue notice' ?></td>
                                <td><?= escape($notification['notification_at']) ?></td>
                                <td><span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$notificationHistory): ?>
                            <tr><td colspan="6" class="text-muted">No notification attempts yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
