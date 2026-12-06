<?php

function recordCirculationNotification(PDO $pdo, int $loan, string $type): void
{
    [$title, $event] = match ($type) {
        'BORROWED' => ['Book Borrowed Successfully', 'borrowing'],
        'RETURNED' => ['Book Returned Successfully', 'return'],
    };
    try {
        $statement = $pdo->prepare("INSERT INTO notifications
            (user_id, borrowing_id, notification_type, title, message, created_at)
            SELECT u.user_id, b.borrowing_id, ?, ?,
                CONCAT('Your ', ?, ' transaction for ', bk.title, ' has been processed successfully.'), UTC_TIMESTAMP()
            FROM borrowings b
            JOIN students s ON s.student_id = b.student_id
            JOIN users u ON u.user_id = s.user_id AND u.role = 'Student'
            JOIN book_copies bc ON bc.copy_id = b.copy_id
            JOIN books bk ON bk.book_id = bc.book_id
            WHERE b.borrowing_id = ?
            ON DUPLICATE KEY UPDATE notification_id = notifications.notification_id");
        $statement->execute([$type, $title, $event, $loan]);
    } catch (PDOException $exception) {
        // Circulation is already committed. Report the notification error without failing the transaction.
        error_log(sprintf('Could not record %s notification for loan %d (SQLSTATE %s).',
            $type, $loan, $exception->getCode()));
    }
}

function processScheduledNotifications(PDO $pdo): int
{
    // The worker applies the Philippine session timezone before selecting due dates.
    $statement = $pdo->prepare("INSERT INTO notifications
        (user_id, borrowing_id, notification_type, title, message, created_at)
        SELECT u.user_id, b.borrowing_id,
            IF(b.due_date < CURDATE(), 'OVERDUE', 'DUE_REMINDER'),
            IF(b.due_date < CURDATE(), 'Overdue Book', 'Upcoming Book Due Date'),
            CONCAT('Your borrowed book ', bk.title, IF(b.due_date < CURDATE(),
                ' is overdue. Please return it as soon as possible.',
                ' is due in 2 days. Please return it on or before the due date.')),
            UTC_TIMESTAMP()
        FROM borrowings b
        JOIN students s ON s.student_id = b.student_id
        JOIN users u ON u.user_id = s.user_id AND u.role = 'Student' AND u.is_active = 1
        JOIN book_copies bc ON bc.copy_id = b.copy_id
        JOIN books bk ON bk.book_id = bc.book_id
        LEFT JOIN returns r ON r.borrowing_id = b.borrowing_id
        WHERE b.status = 'Borrowed' AND bc.status = 'Borrowed' AND r.return_id IS NULL
            AND (b.due_date = DATE_ADD(CURDATE(), INTERVAL 2 DAY) OR b.due_date < CURDATE())
        ON DUPLICATE KEY UPDATE notification_id = notifications.notification_id");
    $statement->execute();
    return $statement->rowCount();
}

function studentNotificationCount(PDO $pdo, int $user, bool $unreadOnly = false): int
{
    $statement = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ?'
        . ($unreadOnly ? ' AND is_read = 0' : ''));
    $statement->execute([$user]);
    return (int) $statement->fetchColumn();
}

function studentNotifications(PDO $pdo, int $user, int $limit, int $offset = 0): array
{
    $statement = $pdo->prepare('SELECT notification_id, title, message, is_read, created_at
        FROM notifications WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC LIMIT ? OFFSET ?');
    $statement->bindValue(1, $user, PDO::PARAM_INT);
    $statement->bindValue(2, $limit, PDO::PARAM_INT);
    $statement->bindValue(3, $offset, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function markStudentNotificationsRead(PDO $pdo, int $user, ?string $id = null): void
{
    $statement = $pdo->prepare('UPDATE notifications SET is_read = 1, read_at = UTC_TIMESTAMP()
        WHERE user_id = ? AND is_read = 0' . ($id === null ? '' : ' AND notification_id = CAST(? AS UNSIGNED)'));
    $statement->execute($id === null ? [$user] : [$user, $id]);
}

function notificationDisplayTime(string $createdAt): DateTimeImmutable
{
    return (new DateTimeImmutable($createdAt, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Manila'));
}
