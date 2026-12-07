<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Asia/Manila');

$options = array_slice($argv, 1);
if ($options === ['--help']) {
    echo "Usage: php scripts/send_loan_notifications.php [--dry-run | --review]\n";
    exit(0);
}
if ($options !== [] && $options !== ['--dry-run'] && $options !== ['--review']) {
    fwrite(STDERR, "Invalid arguments. Use --help for usage.\n");
    exit(2);
}

$mode = $options[0] ?? 'send';
$log = static function (string $message, bool $error = false): void {
    fwrite($error ? STDERR : STDOUT, date(DATE_ATOM) . ' ' . $message . PHP_EOL);
};

try {
    $throwOnDatabaseConnectionFailure = true;
    require __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/loan_notifications.php';

    $pdo->exec("SET SESSION time_zone = '+08:00'");
    $databaseTimezone = $pdo->query('SELECT @@session.time_zone')->fetchColumn();
    $log(sprintf('Loan notifications %s (PHP %s, MySQL %s).', $mode, date_default_timezone_get(), $databaseTimezone));

    if ($mode === '--review') {
        $attempts = loanNotificationReviewQueue($pdo);
        foreach ($attempts as $attempt) {
            $log(sprintf('Attempt %s | Loan %s | %s | %s | %s PHT',
                $attempt['notification_id'], $attempt['borrowing_id'], $attempt['notification_type'],
                $attempt['status'], $attempt['attempted_at']));
        }
        $log(sprintf('Attempts awaiting review: %d.', count($attempts)));
        exit(0);
    }

    $send = null;
    $beforeProcessing = null;
    $notificationError = false;
    if ($mode === 'send') {
        require_once __DIR__ . '/../includes/notifications.php';
        $beforeProcessing = static function (PDO $pdo) use ($log, &$notificationError): void {
            try {
                $log(sprintf('In-system notifications created: %d.', processScheduledNotifications($pdo)));
            } catch (PDOException $exception) {
                $notificationError = true;
                $log('Could not create in-system notifications. Check the notification migration and database.', true);
            }
            require_once __DIR__ . '/../includes/loan_notification_mail.php';
        };
        $send = static fn (array $loan): array => sendLoanNotification($loan);
    }

    $counts = runLoanNotifications($pdo, $send, $beforeProcessing);
    if ($counts['busy']) {
        $log('Skipped because another worker holds the database lock.');
        exit($notificationError ? 1 : 0);
    }

    $log(sprintf('Eligible: %d | Sent: %d | Failed: %d | Unconfirmed: %d | Invalid email: %d | Loan changed: %d',
        $counts['eligible'], $counts['sent'], $counts['failed'], $counts['unconfirmed'],
        $counts['skipped_email'], $counts['skipped_changed']));
    exit($notificationError ? 1 : ($counts['failed'] > 0 || $counts['unconfirmed'] > 0 ? 3 : 0));
} catch (Throwable $exception) {
    $log('Loan notification worker aborted (' . get_class($exception) . '). Check the database, migration, and mail configuration.', true);
    exit(1);
}

