<?php

const LOAN_NOTIFICATION_TYPE_SQL = "CASE WHEN b.due_date > CURDATE()
    THEN 'DUE_REMINDER' ELSE 'OVERDUE' END";
const LOAN_NOTIFICATION_MANUAL_BATCH_SIZE = 2;
const LOAN_NOTIFICATION_REVIEW_TTL = 600;

function loanNotificationCandidates(PDO $pdo, ?int $borrowingId = null, bool $afterReservation = false): array
{
    $type = LOAN_NOTIFICATION_TYPE_SQL;
    $sql = "SELECT b.borrowing_id, b.borrow_date, b.due_date,
            DATEDIFF(CURDATE(), b.due_date) AS days_overdue,
            $type AS notification_type,
            CONCAT_WS(' ', s.first_name, s.last_name) AS student_name,
            TRIM(s.email) AS recipient_email, bk.title AS book_title
        FROM borrowings b
        INNER JOIN students s ON s.student_id = b.student_id
        INNER JOIN book_copies bc ON bc.copy_id = b.copy_id
        INNER JOIN books bk ON bk.book_id = bc.book_id
        LEFT JOIN returns r ON r.borrowing_id = b.borrowing_id
        WHERE b.status = 'Borrowed' AND bc.status = 'Borrowed' AND r.return_id IS NULL
            AND (
                b.due_date = DATE_ADD(CURDATE(), INTERVAL 2 DAY)
                OR b.due_date < CURDATE()
                OR (b.due_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND EXISTS (
                    SELECT 1 FROM loan_email_notifications original_attempt
                    WHERE original_attempt.borrowing_id = b.borrowing_id
                        AND original_attempt.notification_type = 'DUE_REMINDER'
                        AND original_attempt.status = 'FAILED'
                        AND original_attempt.attempted_at >= DATE_SUB(b.due_date, INTERVAL 2 DAY)
                        AND original_attempt.attempted_at < DATE_SUB(b.due_date, INTERVAL 1 DAY)
                ))
            )";

    $params = [];
    if ($borrowingId !== null) {
        $sql .= ' AND b.borrowing_id = ?';
        $params[] = $borrowingId;
    }
    if (!$afterReservation) {
        $sql .= " AND NOT EXISTS (
                SELECT 1 FROM loan_email_notifications n
                WHERE n.borrowing_id = b.borrowing_id AND n.notification_type = $type
                    AND (n.delivery_guard = 1 OR
                        (n.status = 'FAILED' AND n.attempted_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)))
            )";
    }
    // Process reminders first, starting with those closest to their due date.
    $sql .= ' ORDER BY (b.due_date > CURDATE()) DESC, b.due_date, b.borrowing_id';
    $query = $pdo->prepare($sql);
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function loanNotificationReviewQueue(PDO $pdo): array
{
    return $pdo->query("SELECT notification_id, borrowing_id, notification_type, attempted_at, status
        FROM loan_email_notifications
        WHERE status = 'UNCONFIRMED'
            OR (status = 'SENDING' AND attempted_at <= DATE_SUB(NOW(), INTERVAL 1 HOUR))
        ORDER BY attempted_at, notification_id")->fetchAll(PDO::FETCH_ASSOC);
}

function loanNotificationHasEmail(array $loan): bool
{
    return $loan['recipient_email'] !== null && filter_var($loan['recipient_email'], FILTER_VALIDATE_EMAIL) !== false;
}

function runLoanNotifications(
    PDO $pdo,
    ?callable $send = null,
    ?callable $beforeProcessing = null,
    ?array $reviewedBatch = null
): array
{
    $counts = ['eligible' => 0, 'sent' => 0, 'failed' => 0, 'unconfirmed' => 0,
        'skipped_email' => 0, 'skipped_changed' => 0, 'deferred' => 0, 'busy' => false];
    $lockName = $pdo->query("SELECT CONCAT('libra-loans:', SHA1(DATABASE()))")->fetchColumn();
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 0)');
    $lock->execute([$lockName]);
    $acquired = $lock->fetchColumn();
    if ($acquired === null || $acquired === false) {
        throw new RuntimeException('Unable to acquire the loan notification lock.');
    }
    if ((int) $acquired !== 1) {
        $counts['busy'] = true;
        return $counts;
    }

    try {
        if ($beforeProcessing !== null) {
            $beforeProcessing($pdo);
        }
        $loans = $reviewedBatch === null ? loanNotificationCandidates($pdo)
            : array_slice($reviewedBatch, 0, LOAN_NOTIFICATION_MANUAL_BATCH_SIZE);
        $deadline = hrtime(true) + 8_000_000_000;
        foreach ($loans as $loan) {
            if ($reviewedBatch !== null) {
                if ($counts['eligible'] > 0 && hrtime(true) >= $deadline) {
                    $counts['deferred']++;
                    continue;
                }

                // Check eligibility, the retry window, and the exact details the Admin reviewed.
                $current = loanNotificationCandidates($pdo, (int) $loan['borrowing_id'])[0] ?? null;
                if ($current !== $loan) {
                    $counts['skipped_changed']++;
                    continue;
                }
            }
            if (!loanNotificationHasEmail($loan)) {
                $counts['skipped_email']++;
                continue;
            }
            $counts['eligible']++;
            if ($send !== null) {
                $result = attemptLoanNotification($pdo, $loan, $send, $reviewedBatch !== null);
                $counts[$result]++;
            }
        }
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }

    return $counts;
}

function attemptLoanNotification(PDO $pdo, array $loan, callable $send, bool $requireReviewedDetails = false): string
{
    // Commit the reservation before SMTP so an interrupted attempt is never retried blindly.
    $reserve = $pdo->prepare("INSERT INTO loan_email_notifications
        (borrowing_id, notification_type, recipient_email, student_name, book_title, status)
        VALUES (?, ?, ?, ?, ?, 'SENDING')");
    $reserve->execute([$loan['borrowing_id'], $loan['notification_type'], $loan['recipient_email'],
        $loan['student_name'], $loan['book_title']]);
    $notificationId = $pdo->lastInsertId();

    $pdo->beginTransaction();
    try {
        // Keep the loan stable while delivering. The return workflow locks this same loan.
        $lock = $pdo->prepare('SELECT borrowing_id FROM borrowings WHERE borrowing_id = ? FOR UPDATE');
        $lock->execute([$loan['borrowing_id']]);
        $lock->fetchColumn();
        $current = loanNotificationCandidates($pdo, (int) $loan['borrowing_id'], true)[0] ?? null;
        if (!$current || $current['notification_type'] !== $loan['notification_type'] || !loanNotificationHasEmail($current)
            || ($requireReviewedDetails && $current !== $loan)) {
            $pdo->prepare("DELETE FROM loan_email_notifications WHERE notification_id = ? AND status = 'SENDING'")
                ->execute([$notificationId]);
            $pdo->commit();
            return 'skipped_changed';
        }

        [$status, $error] = $send($current);
        $update = $pdo->prepare("UPDATE loan_email_notifications
            SET status = ?, error_message = ?, recipient_email = ?, student_name = ?,
                book_title = ?, sent_at = IF(? = 'SENT', NOW(), NULL)
            WHERE notification_id = ?");
        $update->execute([$status, $error, $current['recipient_email'], $current['student_name'],
            $current['book_title'], $status, $notificationId]);
        $pdo->commit();
        return strtolower($status);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // A reservation remains in SENDING for review if the final outcome was not persisted.
        throw $exception;
    }
}
