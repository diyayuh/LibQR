<?php
require_once __DIR__ . '/circulation.php';

function libraryReportDefinition(string $type): array
{
    $studentColumns = [
        'school_id' => 'Student ID', 'student_name' => 'Student', 'title' => 'Book title',
        'accession_number' => 'Accession number',
    ];

    return match ($type) {
        'returns' => ['Return Report', 'Return date', $studentColumns + ['return_date' => 'Return date']],
        'overdue' => ['Overdue Report', 'Due date', $studentColumns + ['due_date' => 'Due date', 'days_overdue' => 'Days overdue']],
        'inventory' => ['Inventory Report', 'Book registration date', [
            'title' => 'Book title', 'isbn' => 'ISBN', 'category_name' => 'Category',
            'accession_number' => 'Accession number', 'status' => 'Copy status',
        ]],
        default => ['Borrowing Report', 'Borrowing date', $studentColumns + [
            'borrow_date' => 'Borrowing date', 'due_date' => 'Due date', 'status' => 'Status',
        ]],
    };
}

function libraryReportRecords(PDO $pdo, string $type, string $search, ?string $from, ?string $to): array
{
    $conditions = [];
    $params = [];
    if ($type === 'inventory') {
        $sql = 'SELECT bk.book_id, bc.copy_id, bk.title, bk.isbn, c.category_name, bc.accession_number, bc.status
            FROM books bk LEFT JOIN book_copies bc ON bc.book_id = bk.book_id
            LEFT JOIN categories c ON c.category_id = bk.category_id';
        $fields = ['bk.title', 'bk.isbn', 'c.category_name', 'bc.accession_number'];
        $date = 'bk.created_at';
        $order = 'bk.title ASC, bk.book_id ASC, bc.copy_id ASC';
    } else {
        $status = CIRCULATION_DISPLAY_STATUS_SQL;
        $sql = "SELECT b.borrowing_id, s.school_id, CONCAT_WS(' ', s.first_name, s.last_name) AS student_name,
                bk.title, bc.accession_number, b.borrow_date, b.due_date, r.return_date,
                DATEDIFF(CURDATE(), b.due_date) AS days_overdue, $status AS status
            FROM borrowings b INNER JOIN students s ON s.student_id = b.student_id
            INNER JOIN book_copies bc ON bc.copy_id = b.copy_id
            INNER JOIN books bk ON bk.book_id = bc.book_id
            LEFT JOIN returns r ON r.borrowing_id = b.borrowing_id";
        $fields = ['s.school_id', "CONCAT_WS(' ', s.first_name, s.last_name)",
            "CONCAT_WS(' ', s.last_name, s.first_name)", 'bk.title', 'bc.accession_number'];
        $date = match ($type) {
            'returns' => 'r.return_date',
            'overdue' => 'b.due_date',
            default => 'b.borrow_date',
        };
        $order = match ($type) {
            'returns' => 'r.return_date DESC, r.return_id DESC',
            'overdue' => 'b.due_date ASC, b.borrowing_id ASC',
            default => 'b.borrowing_id DESC',
        };
        if ($type === 'returns') {
            $conditions[] = 'r.return_id IS NOT NULL';
        } elseif ($type === 'overdue') {
            $conditions[] = '(' . CIRCULATION_OVERDUE_SQL . ')';
            $fields[] = 'CAST(b.due_date AS CHAR)';
        }
    }

    if ($search !== '') {
        $conditions[] = circulationSearch($fields, $search, $params);
    }
    if ($from !== null) {
        $conditions[] = "$date >= ?";
        $params[] = $from;
    }
    if ($to !== null) {
        $conditions[] = "$date < DATE_ADD(?, INTERVAL 1 DAY)";
        $params[] = $to;
    }
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $statement = $pdo->prepare($sql . " ORDER BY $order");
    $statement->execute($params);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function libraryReportSummary(string $type, array $records): array
{
    if ($type === 'inventory') {
        return [
            'Matching titles' => count(array_unique(array_column($records, 'book_id'))),
            'Matching copies' => count(array_filter(array_column($records, 'copy_id'), static fn($id) => $id !== null)),
        ];
    }

    if ($type === 'borrowing') {
        $statuses = array_count_values(array_column($records, 'status'));
        return [
            'Matching borrowings' => count($records),
            'Active borrowings' => ($statuses['Borrowed'] ?? 0) + ($statuses['Overdue'] ?? 0),
            'Overdue borrowings' => $statuses['Overdue'] ?? 0,
        ];
    }

    return [
        $type === 'returns' ? 'Matching returns' : 'Overdue borrowings' => count($records),
        'Students represented' => count(array_unique(array_column($records, 'school_id'))),
    ];
}
