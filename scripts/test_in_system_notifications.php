<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/circulation.php';
require __DIR__ . '/../includes/loan_notifications.php';

function expectNotification(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo->exec("SET SESSION time_zone = '+08:00'");
$pdo->exec("SET timestamp = UNIX_TIMESTAMP('2026-12-06 12:00:00')");
$pdo->exec("CREATE TEMPORARY TABLE users (user_id INT PRIMARY KEY, role VARCHAR(20), is_active TINYINT) ENGINE=InnoDB");
$pdo->exec("CREATE TEMPORARY TABLE students (student_id INT PRIMARY KEY, user_id INT, school_id VARCHAR(30),
    first_name VARCHAR(50), last_name VARCHAR(50), email VARCHAR(150)) ENGINE=InnoDB");
$pdo->exec("CREATE TEMPORARY TABLE books (book_id INT PRIMARY KEY, title VARCHAR(255)) ENGINE=InnoDB");
$pdo->exec("CREATE TEMPORARY TABLE book_copies (copy_id INT PRIMARY KEY, book_id INT, status VARCHAR(20)) ENGINE=InnoDB");
$pdo->exec("CREATE TEMPORARY TABLE borrowings (borrowing_id INT AUTO_INCREMENT PRIMARY KEY, student_id INT, copy_id INT,
    processed_by INT, borrow_date DATETIME, due_date DATE, status VARCHAR(20)) ENGINE=InnoDB");
$pdo->exec("CREATE TEMPORARY TABLE returns (return_id INT AUTO_INCREMENT PRIMARY KEY, borrowing_id INT UNIQUE,
    processed_by INT, return_date DATETIME, remarks TEXT) ENGINE=InnoDB");

foreach (['001_loan_email_notifications.sql', '002_in_system_notifications.sql'] as $file) {
    $migration = file_get_contents(__DIR__ . '/../database/' . $file);
    $fixture = preg_replace('/,\s+CONSTRAINT \w+ FOREIGN KEY \(\w+\)\s+REFERENCES [^\r\n,]+/', '', $migration);
    $fixture = str_replace('CREATE TABLE IF NOT EXISTS', 'CREATE TEMPORARY TABLE', $fixture);
    expectNotification(str_starts_with($fixture, 'CREATE TEMPORARY TABLE'), 'Fixtures must use temporary tables.');
    $pdo->exec($fixture);
}

$pdo->exec("INSERT INTO users VALUES (1, 'Admin', 1), (2, 'Student', 1), (3, 'Student', 1), (4, 'Student', 0)");
$pdo->exec("INSERT INTO students VALUES (1, 2, 'S1', 'First', 'Reader', 'reader@example.invalid'),
    (2, 3, 'S2', 'Second', 'Reader', NULL), (3, 4, 'S3', 'Inactive', 'Reader', NULL)");
$pdo->exec("INSERT INTO books VALUES (1, 'Example <Book>')");
$pdo->exec("INSERT INTO book_copies VALUES (1, 1, 'Available'), (2, 1, 'Available'), (3, 1, 'Borrowed'),
    (4, 1, 'Borrowed'), (5, 1, 'Borrowed'), (6, 1, 'Borrowed')");

recordBorrowing($pdo, 1, 1, 1, '2026-12-01', '2026-12-08');
recordBorrowing($pdo, 1, 2, 2, '2026-12-01', '2026-12-05');
recordCirculationNotification($pdo, 1, 'BORROWED');
expectNotification(studentNotificationCount($pdo, 2, true) === 1, 'Borrowing should produce exactly one unread notice.');
try {
    recordBorrowing($pdo, 1, 1, 1, '2026-12-01', '2026-12-08');
    throw new RuntimeException('Unavailable copy was borrowed.');
} catch (DomainException) {
    expectNotification(studentNotificationCount($pdo, 2) === 1, 'Rejected borrowing generated a notice.');
}

$pdo->exec("INSERT INTO borrowings (student_id, copy_id, processed_by, borrow_date, due_date, status) VALUES
    (1, 3, 1, '2026-12-01', '2026-12-05', 'Borrowed'),
    (1, 4, 1, '2026-12-01', '2026-12-05', 'Cancelled'),
    (3, 5, 1, '2026-12-01', '2026-12-05', 'Borrowed'),
    (1, 6, 1, '2026-12-01', '2026-12-05', 'Borrowed')");
recordReturn($pdo, 1, 3, '');
recordCirculationNotification($pdo, 3, 'RETURNED');
$pdo->exec("INSERT INTO returns (borrowing_id, processed_by) VALUES (6, 1)");
expectNotification(studentNotificationCount($pdo, 2) === 2, 'Return should produce exactly one notice.');

$scheduled = static function (PDO $pdo): void { processScheduledNotifications($pdo); };
$failed = static fn (array $loan): array => ['FAILED', 'Simulated email failure'];
$result = runLoanNotifications($pdo, $failed, $scheduled);
expectNotification($result['failed'] === 1, 'The due-date email should fail in simulation.');
expectNotification(studentNotificationCount($pdo, 2, true) === 3, 'Failed email blocked the due-date notice.');
expectNotification(studentNotificationCount($pdo, 3, true) === 2, 'Missing email blocked the overdue notice.');
expectNotification(studentNotificationCount($pdo, 4) === 0, 'Inactive account received a scheduled notice.');
runLoanNotifications($pdo, $failed, $scheduled);
$types = $pdo->query('SELECT notification_type FROM notifications ORDER BY notification_type')->fetchAll(PDO::FETCH_COLUMN);
expectNotification($types === ['BORROWED', 'BORROWED', 'RETURNED', 'DUE_REMINDER', 'OVERDUE'],
    'Scheduled notices were duplicated or sent for inactive or returned loans.');

$ownerItems = studentNotifications($pdo, 2, 20);
$otherItems = studentNotifications($pdo, 3, 20);
$owned = (string) $ownerItems[0]['notification_id'];
$foreign = (string) $otherItems[0]['notification_id'];
expectNotification(!in_array($foreign, array_map('strval', array_column($ownerItems, 'notification_id')), true),
    'Another student\'s notice appeared in history.');
markStudentNotificationsRead($pdo, 2, $foreign);
expectNotification(studentNotificationCount($pdo, 3, true) === 2, 'Cross-student update succeeded.');
markStudentNotificationsRead($pdo, 2, $owned);
expectNotification(studentNotificationCount($pdo, 2, true) === 2 && (int) studentNotifications($pdo, 2, 1)[0]['is_read'] === 1,
    'Individual mark-as-read did not update the counter and row.');
markStudentNotificationsRead($pdo, 2);
expectNotification(studentNotificationCount($pdo, 2, true) === 0 && studentNotificationCount($pdo, 3, true) === 2,
    'Mark-all-as-read affected the wrong notifications.');
expectNotification((int) $pdo->query('SELECT COUNT(*) FROM notifications WHERE read_at IS NOT NULL')->fetchColumn() === 3,
    'Read timestamps were not recorded.');

require __DIR__ . '/../includes/csrf.php';
$_SESSION = ['role' => 'Student', 'user_id' => 3];
ob_start();
require __DIR__ . '/../includes/student_notification_bell.php';
$bell = ob_get_clean();
expectNotification(str_contains($bell, 'Notifications, 2 unread') && str_contains($bell, 'Example &lt;Book&gt;')
    && str_contains($bell, 'Mark all as read'), 'The bell did not render its count, escaped message, or actions.');
markStudentNotificationsRead($pdo, 3);
ob_start();
require __DIR__ . '/../includes/student_notification_bell.php';
$bell = ob_get_clean();
expectNotification(str_contains($bell, 'Notifications, 0 unread') && !str_contains($bell, 'student-notification-counter'),
    'The bell counter did not clear after marking notifications as read.');

echo "In-system notification tests passed. Temporary fixtures and simulated mail were used.\n";
