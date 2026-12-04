<?php

function findBookCopies(PDO $pdo, string $search = '', string $status = '', ?int $bookId = null, array $ids = []): array
{
    $sql = 'SELECT bc.copy_id, bc.accession_number, bc.qr_code, bc.status, b.title
        FROM book_copies bc INNER JOIN books b ON b.book_id = bc.book_id
        WHERE 1 = 1';
    $params = [];
    if ($search !== '') {
        $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $sql .= " AND (b.title LIKE ? ESCAPE '!' OR CAST(bc.copy_id AS CHAR) LIKE ? ESCAPE '!'
            OR bc.accession_number LIKE ? ESCAPE '!' OR b.isbn LIKE ? ESCAPE '!' OR bc.qr_code LIKE ? ESCAPE '!')";
        $params = array_fill(0, 5, $pattern);
    }
    if ($status !== '') {
        $sql .= ' AND bc.status = ?';
        $params[] = $status;
    }
    if ($bookId !== null) {
        $sql .= ' AND b.book_id = ?';
        $params[] = $bookId;
    }
    if ($ids) {
        $sql .= ' AND bc.copy_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        array_push($params, ...$ids);
    }
    $statement = $pdo->prepare($sql . ' ORDER BY bc.copy_id ASC');
    $statement->execute($params);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function bookCopyQrImage(int $id): ?string
{
    $file = 'uploads/qr_codes/copy_' . $id . '.png';
    return is_file(__DIR__ . '/../' . $file) ? '../' . $file : null;
}

function bookCopyPrintRecords(PDO $pdo, array $post, array $statuses): array
{
    $scope = $post['scope'] ?? '';
    if ($scope === 'all') {
        return [findBookCopies($pdo), 0];
    }

    if ($scope === 'book') {
        $bookId = filter_var($post['print_book_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$bookId) {
            throw new InvalidArgumentException('Choose a book title to print.');
        }
        return [findBookCopies($pdo, bookId: $bookId), 0];
    }

    if ($scope === 'status') {
        $status = $post['print_status'] ?? '';
        if (!in_array($status, $statuses, true)) {
            throw new InvalidArgumentException('Choose a valid copy status to print.');
        }
        return [findBookCopies($pdo, status: $status), 0];
    }

    if ($scope === 'single') {
        $ids = [$post['copy_id'] ?? null];
    } elseif ($scope === 'selected' && is_string($post['selected_ids'] ?? null)) {
        $ids = json_decode($post['selected_ids'], true, 4);
        if (!is_array($ids) || !array_is_list($ids) || !$ids) {
            throw new InvalidArgumentException('Select at least one copy to print.');
        }
    } else {
        throw new InvalidArgumentException('Choose a QR printing option.');
    }

    $unique = [];
    foreach ($ids as $id) {
        $value = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$value) {
            throw new InvalidArgumentException('One or more copy IDs are invalid.');
        }
        $unique[$value] = $value;
    }
    sort($unique, SORT_NUMERIC);
    $records = [];
    foreach (array_chunk($unique, 1000) as $chunk) {
        array_push($records, ...findBookCopies($pdo, ids: $chunk));
    }
    return [$records, count($unique) - count($records)];
}
