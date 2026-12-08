<?php
if (($_SESSION['role'] ?? null) !== 'Admin' || !isset($pdo)) {
    return;
}

require_once __DIR__ . '/loan_notifications.php';

$notificationSummary = [];
$notificationHistory = [];
$notificationNotice = '';
$readyNotifications = ['DUE_REMINDER' => 0, 'OVERDUE' => 0];
$manualNotificationNotice = $_SESSION['loan_email_notice'] ?? '';
unset($_SESSION['loan_email_notice']);
$notificationReview = $_SESSION['loan_email_review'] ?? null;
if ($notificationReview && $notificationReview['expires_at'] <= time()) {
    unset($_SESSION['loan_email_review']);
    $notificationReview = null;
}
$showNotificationReview = $notificationReview && ($_GET['loan_email_review'] ?? '') === '1';
$notificationCsrf = generateCSRFToken();

try {
    $pdo->exec("SET SESSION time_zone = '+08:00'");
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
    foreach (loanNotificationCandidates($pdo) as $loan) {
        if (loanNotificationHasEmail($loan)) {
            $readyNotifications[$loan['notification_type']]++;
        }
    }
} catch (PDOException $exception) {
    $notificationNotice = (string) $exception->getCode() === '42S02'
        ? 'Apply the email notification migration to enable the notification history.'
        : 'Email notification history is temporarily unavailable.';
}
?>
<section class="card mt-3 loan-email-section" aria-labelledby="loan-notification-heading">
    <div class="card-header">
        <h2 class="h5 mb-0" id="loan-notification-heading">Email Notifications</h2>
    </div>
    <div class="card-body">
        <?php if ($manualNotificationNotice !== ''): ?>
            <p class="loan-email-result small mb-3" role="status"><?= escape($manualNotificationNotice) ?></p>
        <?php endif; ?>
        <?php if ($notificationNotice !== ''): ?>
            <p class="text-muted mb-0"><?= escape($notificationNotice) ?></p>
        <?php else: ?>
            <div class="loan-email-controls mb-3">
                <div>
                    <p class="small text-muted mb-2">An Admin must review and send emails manually.</p>
                    <dl class="loan-email-stats loan-email-stats-ready mb-0">
                        <div>
                            <dt class="small text-muted">Pending due-date reminders</dt>
                            <dd class="h5 mb-0"><?= number_format($readyNotifications['DUE_REMINDER']) ?></dd>
                        </div>
                        <div>
                            <dt class="small text-muted">Pending overdue notifications</dt>
                            <dd class="h5 mb-0"><?= number_format($readyNotifications['OVERDUE']) ?></dd>
                        </div>
                    </dl>
                </div>
                <form method="post" action="loan_email_notifications.php" class="m-0" data-loan-email-form>
                    <input type="hidden" name="csrf_token" value="<?= escape($notificationCsrf) ?>">
                    <button type="submit" name="action" value="review" class="btn btn-sm loan-email-action"
                            <?= array_sum($readyNotifications) === 0 ? 'disabled' : '' ?>>
                        <svg class="library-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13"/></svg>
                        <span>Review &amp; Send Notifications</span>
                    </button>
                </form>
            </div>
            <dl class="loan-email-stats loan-email-stats-history mb-3">
                <?php foreach (['sent' => 'Total sent', 'reminders' => 'Due-date reminders sent',
                    'overdue' => 'Overdue notifications sent', 'failures' => 'Failed email attempts'] as $key => $label): ?>
                    <div>
                        <dt class="small text-muted"><?= escape($label) ?></dt>
                        <dd class="h5 mb-0"><?= number_format((int) $notificationSummary[$key]) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
            <?php if ($notificationSummary['pending'] > 0): ?>
                <p class="small text-muted"><?= number_format((int) $notificationSummary['pending']) ?> in progress or awaiting delivery review.</p>
            <?php endif; ?>
            <div class="loan-email-table-scroll" tabindex="0" role="region" aria-label="Recent email notification history">
                <table class="table table-sm align-middle mb-0 loan-email-history-table">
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

<?php if ($showNotificationReview && $notificationNotice === ''): ?>
    <dialog open class="admin-account-dialog loan-email-review-dialog" id="loan-email-review"
            aria-labelledby="loan-email-review-title">
        <div class="loan-email-review-layout">
            <header class="loan-email-review-header">
                <h2 class="h5 mb-0" id="loan-email-review-title">
                    <svg class="library-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 6 10 7L22 6"/></svg>
                    <span>Review &amp; Send Notifications</span>
                </h2>
            </header>
            <div class="loan-email-review-body">
            <p class="small mb-2">
                Confirm to send up to <?= LOAN_NOTIFICATION_MANUAL_BATCH_SIZE ?> emails from this review.
                Changed or ineligible loans are skipped.
            </p>
            <div class="loan-email-table-scroll" tabindex="0" role="region" aria-label="Emails ready for confirmation">
                <table class="table table-sm align-middle mb-0 loan-email-review-table">
                    <thead><tr>
                        <th scope="col">Student</th><th scope="col">Book</th><th scope="col">Due date</th>
                        <th scope="col">Recipient email</th><th scope="col">Notification</th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($notificationReview['batch'] as $loan): ?>
                            <tr>
                                <td><?= escape($loan['student_name']) ?></td>
                                <td><?= escape($loan['book_title']) ?></td>
                                <td class="text-nowrap"><?= escape($loan['due_date']) ?></td>
                                <td><?= escape($loan['recipient_email']) ?></td>
                                <td>
                                    <?php $isReminder = $loan['notification_type'] === 'DUE_REMINDER'; ?>
                                    <span class="badge loan-email-type <?= $isReminder ? 'loan-email-type-reminder' : 'loan-email-type-overdue' ?>">
                                        <?= $isReminder ? 'Due-date reminder' : 'Overdue notice' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            </div>
            <form method="post" action="loan_email_notifications.php" id="loan-email-confirmation"
                  class="loan-email-review-actions" data-loan-email-form>
                <input type="hidden" name="csrf_token" value="<?= escape($notificationCsrf) ?>">
                <input type="hidden" name="review_token" value="<?= escape($notificationReview['token']) ?>">
                <button type="submit" name="action" value="cancel" class="btn loan-email-cancel" autofocus>Cancel</button>
                <button type="submit" name="action" value="send" class="btn loan-email-action">
                    <svg class="library-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13"/></svg>
                    <span>Confirm &amp; Send</span>
                </button>
            </form>
        </div>
    </dialog>
<?php endif; ?>
<script src="../assets/loan-email-review.js?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/loan-email-review.js'), 0, 12) ?>" defer></script>
