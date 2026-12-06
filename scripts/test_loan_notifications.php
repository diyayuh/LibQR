<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/loan_notifications.php';
require_once __DIR__ . '/../includes/loan_notification_mail.php';

function requireNotificationResult(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// Temporary tables shadow the real tables on this connection only.
$fixtures = [
    'students (student_id INT PRIMARY KEY, email VARCHAR(150), first_name VARCHAR(100), last_name VARCHAR(100))',
    'books (book_id INT PRIMARY KEY, title VARCHAR(255))',
    'book_copies (copy_id INT PRIMARY KEY, book_id INT, status VARCHAR(20))',
    'borrowings (borrowing_id INT PRIMARY KEY, student_id INT, copy_id INT, borrow_date DATETIME, due_date DATE, status VARCHAR(20))',
    'returns (return_id INT PRIMARY KEY, borrowing_id INT)',
];
foreach ($fixtures as $fixture) {
    $pdo->exec('CREATE TEMPORARY TABLE ' . $fixture . ' ENGINE=InnoDB');
}
$migration = file_get_contents(__DIR__ . '/../database/001_loan_email_notifications.sql');
$fixtureMigration = preg_replace('/,\s+CONSTRAINT fk_loan_email_notification_borrowing FOREIGN KEY \(borrowing_id\)\s+REFERENCES [^\r\n]+/', '', $migration, -1, $removed);
requireNotificationResult($removed === 1, 'The temporary notification fixture cannot include foreign keys.');
$fixtureMigration = str_replace('CREATE TABLE IF NOT EXISTS', 'CREATE TEMPORARY TABLE', $fixtureMigration);
requireNotificationResult(str_starts_with($fixtureMigration, 'CREATE TEMPORARY TABLE'), 'Notification fixture must be temporary.');
$pdo->exec($fixtureMigration);
$pdo->exec("SET SESSION time_zone = '+08:00'");
$pdo->exec("SET timestamp = UNIX_TIMESTAMP('2026-12-06 12:00:00')");

$pdo->exec("INSERT INTO students VALUES
    (1, 'reader@example.invalid', 'Test', 'Reader'), (2, 'invalid-email', 'No', 'Email')");
$pdo->exec("INSERT INTO books VALUES (1, 'First test title'), (2, 'Second test title')");
$pdo->exec("INSERT INTO book_copies VALUES (1, 1, 'Borrowed'), (2, 2, 'Borrowed'), (3, 1, 'Available')");
$pdo->exec("INSERT INTO borrowings VALUES
    (1, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (2, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Borrowed'),
    (3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 8 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (4, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (5, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (6, 1, 1, CURDATE(), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Borrowed'),
    (7, 1, 1, CURDATE(), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Borrowed'),
    (8, 1, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (9, 2, 1, CURDATE(), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Borrowed'),
    (10, 1, 3, CURDATE(), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Borrowed'),
    (11, 1, 1, CURDATE(), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Borrowed'),
    (12, 1, 1, CURDATE(), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Borrowed'),
    (13, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (14, 1, 1, CURDATE(), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Returned')");
$pdo->exec('INSERT INTO returns VALUES (1, 4)');
$pdo->exec("INSERT INTO loan_email_notifications
    (borrowing_id, notification_type, recipient_email, student_name, book_title, status)
    VALUES (5, 'DUE_REMINDER', 'reader@example.invalid', 'Test Reader', 'First test title', 'SENT'),
           (6, 'OVERDUE', 'reader@example.invalid', 'Test Reader', 'First test title', 'SENT'),
           (12, 'OVERDUE', 'reader@example.invalid', 'Test Reader', 'First test title', 'SENDING')");

$dryRun = runLoanNotifications($pdo);
requireNotificationResult($dryRun['eligible'] === 6 && $dryRun['skipped_email'] === 1, 'Dry-run eligibility did not match the fixtures.');
requireNotificationResult((int) $pdo->query('SELECT COUNT(*) FROM loan_email_notifications')->fetchColumn() === 3, 'Dry run wrote notification records.');

$seen = [];
$firstRun = runLoanNotifications($pdo, static function (array $loan) use (&$seen, $pdo): array {
    $id = (int) $loan['borrowing_id'];
    $seen[$id] = $loan['notification_type'];
    [$subject, $body] = loanNotificationMessage($loan);
    requireNotificationResult(str_contains($subject, 'VSU QRLibrary') && str_contains($body, 'Test Reader')
        && str_contains($body, $loan['book_title']) && str_contains($body, $loan['due_date']), 'Mail body omitted loan details.');
    if ($id === 1) {
        requireNotificationResult(str_contains($body, 'Date borrowed:') && str_contains($body, 'on or before'), 'Reminder text is incomplete.');
        $pdo->exec('INSERT INTO returns VALUES (2, 13)');
    } elseif ($id === 3) {
        requireNotificationResult(str_contains($body, 'Days overdue: 2') && str_contains($body, 'as soon as possible'), 'Overdue text is incomplete.');
    }
    return match ($id) {
        7 => ['FAILED', 'Simulated SMTP failure before delivery.'],
        11 => ['UNCONFIRMED', 'Simulated lost SMTP acknowledgement.'],
        default => ['SENT', null],
    };
});
requireNotificationResult($seen === [1 => 'DUE_REMINDER', 8 => 'DUE_REMINDER', 3 => 'OVERDUE', 7 => 'OVERDUE', 11 => 'OVERDUE'],
    'The wrong loans were sent to the mailer.');
requireNotificationResult($firstRun['sent'] === 3 && $firstRun['failed'] === 1 && $firstRun['unconfirmed'] === 1
    && $firstRun['skipped_changed'] === 1 && $firstRun['skipped_email'] === 1, 'First-run counters are incorrect.');

$mustNotSend = static function (): array {
    throw new RuntimeException('An ineligible or duplicate loan was sent.');
};
runLoanNotifications($pdo, $mustNotSend);
$pdo->exec("UPDATE loan_email_notifications SET attempted_at = DATE_SUB(NOW(), INTERVAL 61 MINUTE) WHERE status = 'FAILED'");
$retry = runLoanNotifications($pdo, static function (array $loan): array {
    requireNotificationResult((int) $loan['borrowing_id'] === 7, 'Only the confirmed failure should retry.');
    return ['SENT', null];
});
requireNotificationResult($retry['sent'] === 1, 'Failed delivery did not retry successfully.');
runLoanNotifications($pdo, $mustNotSend);

$history = $pdo->query('SELECT status FROM loan_email_notifications WHERE borrowing_id = 7 ORDER BY notification_id')->fetchAll(PDO::FETCH_COLUMN);
requireNotificationResult($history === ['FAILED', 'SENT'], 'The retry did not retain attempt history.');
$overdueAgain = (int) $pdo->query("SELECT COUNT(*) FROM loan_email_notifications WHERE borrowing_id = 3 AND status = 'SENT'")->fetchColumn();
requireNotificationResult($overdueAgain === 1, 'Repeated runs duplicated an overdue notification.');

$otherConnection = (static function (): PDO {
    require __DIR__ . '/../config/database.php';
    return $pdo;
})();
$otherConnection->query("SELECT GET_LOCK(CONCAT('libra-loans:', SHA1(DATABASE())), 0)")->fetchColumn();
try {
    requireNotificationResult(runLoanNotifications($pdo, $mustNotSend)['busy'], 'Overlapping workers were not blocked.');
} finally {
    $otherConnection->query("SELECT RELEASE_LOCK(CONCAT('libra-loans:', SHA1(DATABASE())))")->fetchColumn();
}

$pdo->exec("INSERT INTO borrowings VALUES
    (21, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (22, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (23, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (24, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed'),
    (25, 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Borrowed')");
$firstReminderRun = runLoanNotifications($pdo, static fn (array $loan): array =>
    match ((int) $loan['borrowing_id']) {
        24 => ['UNCONFIRMED', null],
        25 => ['SENT', null],
        default => ['FAILED', 'Simulated failure on the original reminder date.'],
    });
requireNotificationResult($firstReminderRun['failed'] === 3 && $firstReminderRun['unconfirmed'] === 1
    && $firstReminderRun['sent'] === 1, 'Original reminder attempts were not recorded.');
runLoanNotifications($pdo, $mustNotSend);

$pdo->exec("SET timestamp = UNIX_TIMESTAMP('2026-12-07 12:00:00')");
$pdo->exec('INSERT INTO returns VALUES (3, 22)');
$pdo->exec("UPDATE borrowings SET status = 'Cancelled' WHERE borrowing_id = 23");
$pdo->exec("INSERT INTO loan_email_notifications
    (borrowing_id, notification_type, recipient_email, student_name, book_title, status)
    VALUES (21, 'DUE_REMINDER', 'reader@example.invalid', 'Test Reader', 'First test title', 'FAILED'),
           (25, 'OVERDUE', 'reader@example.invalid', 'Test Reader', 'First test title', 'SENDING')");
runLoanNotifications($pdo, $mustNotSend);
$pdo->exec("SET timestamp = UNIX_TIMESTAMP('2026-12-07 12:59:59')");
$reviewIds = array_map('intval', array_column(loanNotificationReviewQueue($pdo), 'borrowing_id'));
sort($reviewIds);
requireNotificationResult($reviewIds === [11, 12, 24],
    'Review must include stale and unconfirmed attempts while excluding a recent reservation.');
runLoanNotifications($pdo, $mustNotSend);

$pdo->exec("SET timestamp = UNIX_TIMESTAMP('2026-12-07 13:00:00')");
$reviewIds = array_map('intval', array_column(loanNotificationReviewQueue($pdo), 'borrowing_id'));
sort($reviewIds);
requireNotificationResult($reviewIds === [11, 12, 24, 25], 'One-hour-old reservation did not appear in review.');
$nextDay = runLoanNotifications($pdo, static function (array $loan): array {
    [, $body] = loanNotificationMessage($loan);
    requireNotificationResult((int) $loan['borrowing_id'] === 21 && $loan['notification_type'] === 'DUE_REMINDER'
        && str_contains($body, 'Your book is due tomorrow.'), 'Next-day reminder must retry only the eligible failure.');
    return ['SENT', null];
});
requireNotificationResult($nextDay['sent'] === 1, 'Failed reminder did not retry the day before the due date.');
runLoanNotifications($pdo, $mustNotSend);
$pdo->exec("SET timestamp = UNIX_TIMESTAMP('2026-12-08 12:00:00')");
$pdo->exec("UPDATE borrowings SET status = 'Returned' WHERE borrowing_id = 2");
runLoanNotifications($pdo, $mustNotSend);

echo "Loan notifications passed: exact-date reminder, tomorrow exclusion, overdue notice, returned and inactive exclusions, "
    . "independent loans, invalid email, next-day reminder retry, retry cooldown, in-flight return, "
    . "uncertain delivery review, repeated runs, and overlapping workers.\n";
echo "Temporary tables and a simulated mailer were used. No real emails or records were changed.\n";
