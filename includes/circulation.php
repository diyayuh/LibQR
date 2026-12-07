<?php

require_once __DIR__ . '/notifications.php';

const CIRCULATION_OVERDUE_SQL = "b.status = 'Borrowed' AND b.due_date < CURDATE() AND r.return_id IS NULL";
const CIRCULATION_DISPLAY_STATUS_SQL = "CASE WHEN r.return_id IS NOT NULL THEN 'Returned' WHEN "
    . CIRCULATION_OVERDUE_SQL . " THEN 'Overdue' ELSE b.status END";
const CIRCULATION_RETURN_STATUS_SQL = "CASE WHEN r.return_id IS NOT NULL THEN 'Returned'
    WHEN b.status = 'Borrowed' THEN 'Outstanding' ELSE 'Return record missing' END";

function circulationSearch(array $fields, string $text, array &$params): string
{
    $pattern = '%' . strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    array_push($params, ...array_fill(0, count($fields), $pattern));
    return '(' . implode(' OR ', array_map(static fn($field) => "$field LIKE ? ESCAPE '!'", $fields)) . ')';
}

function circulationDate(mixed $value): ?string
{
    if (!is_string($value) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value && (int) substr($value, 0, 4) >= 1000 ? $value : null;
}

function circulationId(mixed $value): int
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
}

function borrowingDates(mixed $borrow, mixed $due): array
{
    $borrow = circulationDate($borrow);
    $due = circulationDate($due);
    if (!$borrow || !$due) {
        throw new DomainException('Enter valid borrowing and due dates.');
    }
    if ($due < $borrow) {
        throw new DomainException('Due date cannot be earlier than borrowing date.');
    }
    return [$borrow, $due];
}

function circulationStudent(PDO $pdo, int $id, bool $lock = false, ?int $qrUserId = null): ?array
{
    $query = $pdo->prepare("SELECT s.student_id, s.school_id, s.first_name, s.last_name
        FROM students s INNER JOIN users u ON u.user_id = s.user_id
        WHERE s.student_id = ? AND u.role = 'Student' AND u.is_active = 1"
        . ($qrUserId !== null ? ' AND u.user_id = ? AND u.must_change_password = 0' : '')
        . ($lock ? ' FOR UPDATE' : ''));
    $query->execute($qrUserId === null ? [$id] : [$id, $qrUserId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function circulationStudents(PDO $pdo): array
{
    return $pdo->query("SELECT s.student_id, s.school_id, s.first_name, s.last_name
        FROM students s INNER JOIN users u ON u.user_id = s.user_id
        WHERE u.role = 'Student' AND u.is_active = 1
        ORDER BY s.last_name, s.first_name")->fetchAll(PDO::FETCH_ASSOC);
}

function circulationCopy(PDO $pdo, int|string $identifier): ?array
{
    $field = is_int($identifier) ? 'bc.copy_id' : 'bc.qr_code';
    $query = $pdo->prepare("SELECT bc.copy_id, bc.accession_number, bc.status,
            bk.title, bk.author, bk.isbn, bk.publisher, bk.publication_year, c.category_name
        FROM book_copies bc INNER JOIN books bk ON bk.book_id = bc.book_id
        LEFT JOIN categories c ON c.category_id = bk.category_id
        WHERE $field = ?");
    $query->execute([$identifier]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function openCopyLoans(PDO $pdo, int $copyId, bool $lock = false): array
{
    $query = $pdo->prepare("SELECT b.borrowing_id
        FROM borrowings b
        WHERE b.copy_id = ? AND b.status = 'Borrowed'
        AND NOT EXISTS (SELECT 1 FROM returns r WHERE r.borrowing_id = b.borrowing_id)
        LIMIT 2" . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$copyId]);
    return $query->fetchAll(PDO::FETCH_COLUMN);
}

function circulationRecords(PDO $pdo, array $filters, int $limit = 51, int $offset = 0): array
{
    $displayStatus = CIRCULATION_DISPLAY_STATUS_SQL;
    $sql = "SELECT b.borrowing_id, b.borrow_date, b.due_date, b.status AS loan_status,
            $displayStatus AS display_status,
            s.school_id, s.first_name, s.last_name,
            bk.title, bk.author, bk.isbn, c.category_name, bc.copy_id, bc.accession_number, bc.status AS copy_status,
            r.return_id, r.return_date, r.remarks, u.username AS returned_by
        FROM borrowings b INNER JOIN students s ON s.student_id = b.student_id
        INNER JOIN book_copies bc ON bc.copy_id = b.copy_id
        INNER JOIN books bk ON bk.book_id = bc.book_id
        LEFT JOIN categories c ON c.category_id = bk.category_id
        LEFT JOIN returns r ON r.borrowing_id = b.borrowing_id
        LEFT JOIN users u ON u.user_id = r.processed_by";
    $where = [];
    $params = [];
    if (!empty($filters['id'])) {
        $where[] = 'b.borrowing_id = ?';
        $params[] = $filters['id'];
    }
    if (($filters['search'] ?? '') !== '') {
        $fields = ['s.school_id', "CONCAT_WS(' ', s.first_name, s.last_name)", "CONCAT_WS(' ', s.last_name, s.first_name)",
            'bk.title', 'bk.isbn', 'bc.accession_number', 'bc.qr_code', 'CAST(bc.copy_id AS CHAR)'];
        if (!empty($filters['search_return_fields'])) {
            array_push($fields, 'CAST(r.return_id AS CHAR)', 'CAST(b.borrowing_id AS CHAR)',
                'CAST(r.return_date AS CHAR)', CIRCULATION_RETURN_STATUS_SQL);
        }
        $where[] = circulationSearch($fields, $filters['search'], $params);
    }
    if (($filters['status'] ?? '') === 'returned') {
        $where[] = 'r.return_id IS NOT NULL';
    } elseif (($filters['status'] ?? '') === 'outstanding') {
        $where[] = "b.status = 'Borrowed' AND r.return_id IS NULL";
    }
    foreach (['borrow_date' => 'b.borrow_date', 'return_date' => 'r.return_date'] as $key => $field) {
        if (!empty($filters[$key])) {
            $where[] = "($field >= ? AND $field < DATE_ADD(?, INTERVAL 1 DAY))";
            $params[] = $filters[$key];
            $params[] = $filters[$key];
        }
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $orderDate = ($filters['order'] ?? '') === 'borrow_date' ? 'b.borrow_date' : 'COALESCE(r.return_date, b.borrow_date)';
    $sql .= " ORDER BY $orderDate DESC, b.borrowing_id DESC LIMIT $limit OFFSET $offset";
    $query = $pdo->prepare($sql);
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function lockCirculationCopy(PDO $pdo, int $copyId): ?string
{
    $query = $pdo->prepare('SELECT status FROM book_copies WHERE copy_id = ? FOR UPDATE');
    $query->execute([$copyId]);
    $status = $query->fetchColumn();
    return is_string($status) ? $status : null;
}

function recordBorrowing(PDO $pdo, int $admin, int $student, int $copy, mixed $borrowDate, mixed $dueDate,
    ?int $qrUserId = null): void
{
    [$borrowDate, $dueDate] = borrowingDates($borrowDate, $dueDate);
    $pdo->beginTransaction();
    try {
        if (lockCirculationCopy($pdo, $copy) !== 'Available' || openCopyLoans($pdo, $copy, true)) {
            throw new DomainException('This book copy is no longer available.');
        }
        if (!circulationStudent($pdo, $student, true, $qrUserId)) {
            throw new DomainException('Selected student is not active or does not exist.');
        }
        $pdo->prepare("INSERT INTO borrowings (student_id, copy_id, processed_by, borrow_date, due_date, status)
            VALUES (?, ?, ?, ?, ?, 'Borrowed')")->execute([$student, $copy, $admin, $borrowDate, $dueDate]);
        $loan = (int) $pdo->lastInsertId();
        $pdo->prepare("UPDATE book_copies SET status = 'Borrowed' WHERE copy_id = ?")->execute([$copy]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
    recordCirculationNotification($pdo, $loan, 'BORROWED');
}

function recordReturn(PDO $pdo, int $admin, int $loan, string $remarks): void
{
    if (!preg_match('//u', $remarks) || preg_match_all('/./us', $remarks) > 500) {
        throw new DomainException('Remarks must not exceed 500 characters.');
    }
    // Loan-to-copy links are immutable. Lock the copy first, just as borrowing does.
    $query = $pdo->prepare('SELECT copy_id FROM borrowings WHERE borrowing_id = ?');
    $query->execute([$loan]);
    $copy = (int) $query->fetchColumn();
    if (!$copy) {
        throw new DomainException('Borrowing record not found.');
    }

    $pdo->beginTransaction();
    try {
        $status = lockCirculationCopy($pdo, $copy);
        $openLoans = array_map('intval', openCopyLoans($pdo, $copy, true));
        if (!in_array($loan, $openLoans, true)) {
            throw new DomainException('This borrowing is no longer active or has already been returned.');
        }
        if ($status !== 'Borrowed' || count($openLoans) !== 1) {
            throw new DomainException('This copy has inconsistent borrowing or availability records. The return was not processed.');
        }
        $pdo->prepare('INSERT INTO returns (borrowing_id, processed_by, return_date, remarks) VALUES (?, ?, NOW(), ?)')
            ->execute([$loan, $admin, $remarks]);
        $pdo->prepare("UPDATE borrowings SET status = 'Returned' WHERE borrowing_id = ?")->execute([$loan]);
        $pdo->prepare("UPDATE book_copies SET status = 'Available' WHERE copy_id = ?")->execute([$copy]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
    recordCirculationNotification($pdo, $loan, 'RETURNED');
}

function circulationText(mixed $value, int $limit): string
{
    if (!is_string($value) || !preg_match('//u', $value)) {
        return '';
    }
    $value = trim($value);
    return strlen($value) <= $limit ? $value : '';
}
