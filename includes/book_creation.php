<?php

function createBook(PDO $pdo, string $isbn, string $title, string $author, ?string $publisher,
    ?string $year, int $category, ?string $description, ?string $coverPath = null): int
{
    $stmt = $pdo->prepare("INSERT INTO books
        (isbn, title, author, publisher, publication_year, category_id, description, cover_image)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$isbn, $title, $author, $publisher, $year, $category, $description, $coverPath]);
    return (int) $pdo->lastInsertId();
}

function createBookCopies(PDO $pdo, int $bookId, int $quantity): array
{
    $lock = $pdo->prepare("SELECT book_id FROM books WHERE book_id = ? FOR UPDATE");
    $lock->execute([$bookId]);
    if (!$lock->fetchColumn()) {
        throw new RuntimeException("Book no longer exists.");
    }

    $prefix = 'BK-' . str_pad($bookId, 4, '0', STR_PAD_LEFT);

    $lastStmt = $pdo->prepare(
        "SELECT accession_number
         FROM book_copies
         WHERE accession_number LIKE ?
         ORDER BY copy_id DESC
         LIMIT 1"
    );

    $lastStmt->execute([$prefix . '-%']);
    $lastAccession = $lastStmt->fetchColumn();

    $nextNumber = 1;

    if ($lastAccession) {
        $parts = explode('-', $lastAccession);
        $nextNumber = ((int) end($parts)) + 1;
    }

    $insert = $pdo->prepare(
        "INSERT INTO book_copies
         (book_id, accession_number, qr_code, status)
         VALUES (?, ?, ?, 'Available')"
    );

    $copies = [];
    for ($i = 0; $i < $quantity; $i++) {

        $accession = $prefix . '-' .
            str_pad($nextNumber + $i, 4, '0', STR_PAD_LEFT);

        // Generate a unique QR identifier
        $qrCode = bin2hex(random_bytes(16));

        $insert->execute([
            $bookId,
            $accession,
            $qrCode
        ]);
        $copies[(int) $pdo->lastInsertId()] = $qrCode;
    }

    return $copies;
}

function saveBookCover(array $file): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $temporary = $file['tmp_name'] ?? '';
    if ($error !== UPLOAD_ERR_OK || !is_string($temporary) || !is_uploaded_file($temporary)) {
        throw new DomainException('Image upload failed.');
    }
    $size = filesize($temporary);
    if ($size === false || $size > 2 * 1024 * 1024) {
        throw new DomainException('Image must not exceed 2 MB.');
    }
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporary);
    $details = @getimagesize($temporary);
    if (!isset($extensions[$mime]) || !$details || $details['mime'] !== $mime) {
        throw new DomainException('Upload a genuine JPG, PNG, or WEBP image.');
    }
    $directory = __DIR__ . '/../uploads/book_covers';
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the cover image folder.');
    }
    $path = 'uploads/book_covers/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!@move_uploaded_file($temporary, __DIR__ . '/../' . $path)) {
        throw new RuntimeException('Unable to save the cover image.');
    }
    return $path;
}

function removeUnusedBookCover(PDO $pdo, ?string $path): void
{
    if ($path === null || !preg_match('~^uploads/book_covers/[a-f0-9]{32}\.(?:jpg|png|webp)$~D', $path)) {
        return;
    }
    try {
        $check = $pdo->prepare('SELECT 1 FROM books WHERE cover_image = ? LIMIT 1');
        $check->execute([$path]);
        $file = __DIR__ . '/../' . $path;
        if (!$check->fetchColumn() && is_file($file) && !@unlink($file)) {
            error_log('Unable to remove an unused book cover image.');
        }
    } catch (PDOException $exception) {
        error_log('Unable to check the book cover reference (code ' . $exception->getCode() . ').');
    }
}
