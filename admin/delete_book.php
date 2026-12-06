<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/book_creation.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
if ($method === 'POST' && !verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid security token. Refresh the page and try again.');
}
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('Invalid book record.');
}
require_once __DIR__ . '/../config/database.php';

$find = $pdo->prepare('SELECT title, isbn, cover_image FROM books WHERE book_id = ?');
$find->execute([$id]);
$book = $find->fetch(PDO::FETCH_ASSOC);
if (!$book) {
    http_response_code(404);
    exit('Book record not found.');
}

$copies = $pdo->prepare('SELECT copy_id, status FROM book_copies WHERE book_id = ?');
$history = $pdo->prepare('SELECT b.borrowing_id FROM borrowings b
    INNER JOIN book_copies bc ON bc.copy_id = b.copy_id WHERE bc.book_id = ? LIMIT 1');

$copies->execute([$id]);
$bookCopies = $copies->fetchAll(PDO::FETCH_ASSOC);
$history->execute([$id]);
$hasHistory = (bool) $history->fetchColumn();
$hasBorrowedCopies = in_array('Borrowed', array_column($bookCopies, 'status'), true);
$blocked = $hasHistory || $hasBorrowedCopies;
$error = $hasHistory ? 'This book has borrowing history. The title and its copies must be kept to preserve those records.'
    : ($hasBorrowedCopies ? 'A copy is marked Borrowed. Resolve its loan status before deleting this book.' : '');

if ($method === 'POST' && $blocked) {
    http_response_code(409);
} elseif ($method === 'POST') {
    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT cover_image FROM books WHERE book_id = ? FOR UPDATE');
        $lock->execute([$id]);
        $current = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$current) {
            $pdo->rollBack();
            http_response_code(404);
            exit('Book record not found.');
        }

        // Match the book and copy locking order used by copy creation and circulation.
        $lockedCopies = $pdo->prepare('SELECT copy_id, status FROM book_copies WHERE book_id = ? FOR UPDATE');
        $lockedCopies->execute([$id]);
        $bookCopies = $lockedCopies->fetchAll(PDO::FETCH_ASSOC);
        $history->execute([$id]);
        if ($history->fetchColumn() || in_array('Borrowed', array_column($bookCopies, 'status'), true)) {
            throw new DomainException('This book has a borrowed copy or borrowing history and cannot be deleted.');
        }

        $pdo->prepare('DELETE FROM book_copies WHERE book_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM books WHERE book_id = ?')->execute([$id]);
        $pdo->commit();

        foreach ($bookCopies as $copy) {
            $path = __DIR__ . '/../uploads/qr_codes/copy_' . (int) $copy['copy_id'] . '.png';
            if (is_file($path) && !@unlink($path)) {
                error_log('Unable to remove a deleted book copy QR image.');
            }
        }
        removeUnusedBookCover($pdo, $current['cover_image']);
        header('Location: books.php?deleted=1', true, 303);
        exit;
    } catch (DomainException | PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof DomainException || (int) ($exception->errorInfo[1] ?? 0) === 1451) {
            $error = 'This book is linked to borrowing records and cannot be deleted.';
            $blocked = true;
            http_response_code(409);
        } else {
            error_log('Delete book failed (code ' . $exception->getCode() . ').');
            $error = 'Unable to delete this book. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete Book | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>
<body class="library-theme library-shell admin-action-buttons">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container py-4">
    <section class="card mx-auto" style="max-width: 36rem">
        <div class="card-body p-3 p-md-4">
            <h1 class="h3 mb-3">Delete Book</h1>
            <p><strong><?= escape($book['title']) ?></strong>
                <?php if ($book['isbn'] !== null): ?>(ISBN <?= escape($book['isbn']) ?>)<?php endif; ?>
            </p>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
            <?php endif; ?>
            <?php if (!$blocked): ?>
                <p>This permanently deletes the title and its <?= count($bookCopies) ?>
                    <?= count($bookCopies) === 1 ? 'copy' : 'copies' ?>. QR labels for deleted copies will stop working.</p>
                <form method="post" action="delete_book.php?id=<?= $id ?>" class="d-flex flex-wrap gap-2">
                    <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
                    <button class="btn btn-danger record-edit-delete" type="submit">Delete book</button>
                    <a class="btn btn-outline-secondary" href="books.php">Cancel</a>
                </form>
            <?php else: ?>
                <a class="btn btn-outline-secondary" href="books.php">Return to Book Management</a>
            <?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>
