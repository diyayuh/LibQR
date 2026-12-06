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

$fields = [
    'isbn' => ['ISBN', 30],
    'title' => ['Book title', 255],
    'author' => ['Author', 255],
    'publisher' => ['Publisher', 150],
];
$load = $pdo->prepare('SELECT isbn, title, author, category_id, publisher, publication_year, description, cover_image
    FROM books WHERE book_id = ?');
$load->execute([$id]);
$book = $load->fetch(PDO::FETCH_ASSOC);
if (!$book) {
    http_response_code(404);
    exit('Book record not found.');
}

$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')
    ->fetchAll(PDO::FETCH_ASSOC);
$values = array_map(static fn($value) => (string) $value, $book);
unset($values['cover_image']);
$errors = [];

if ($method === 'POST') {
    foreach ($values as $key => &$value) {
        $input = $_POST[$key] ?? null;
        if (!is_string($input)) {
            $errors[] = 'Submit all fields from the edit form.';
            break;
        }
        $value = trim($input);
    }
    unset($value);

    foreach ($fields as $key => [$label, $limit]) {
        $length = preg_match_all('/./us', $values[$key]);
        if ($length === false || $length > $limit) {
            $errors[] = "$label must contain at most $limit characters.";
        }
    }
    if ($values['title'] === '' || $values['author'] === '' || ($values['isbn'] === '' && $book['isbn'] !== null)) {
        $errors[] = 'Enter the required title, author, and ISBN.';
    }
    $year = $values['publication_year'];
    if ($year !== '' && $year !== (string) $book['publication_year']
        && (!preg_match('/^[0-9]{4}$/D', $year) || (int) $year < 1901 || (int) $year > (int) date('Y'))) {
        $errors[] = 'Enter a publication year from 1901 to the current year, or leave it blank.';
    }
    if (!preg_match('//u', $values['description']) || strlen($values['description']) > 65535) {
        $errors[] = 'Enter a valid description of at most 65,535 bytes.';
    }
    $category = $values['category_id'] === '' ? null : filter_var($values['category_id'], FILTER_VALIDATE_INT);
    if (($category === null && $book['category_id'] !== null)
        || ($category !== null && !in_array((string) $category, array_map('strval', array_column($categories, 'category_id')), true))) {
        $errors[] = 'Select an existing category.';
    }

    if (!$errors) {
        $newCover = null;
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT book_id, cover_image FROM books WHERE book_id = ? FOR UPDATE');
            $lock->execute([$id]);
            $current = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$current) {
                throw new DomainException('This book record no longer exists.');
            }
            if ($values['isbn'] !== '') {
                $duplicate = $pdo->prepare('SELECT 1 FROM books WHERE isbn = ? AND book_id <> ? LIMIT 1');
                $duplicate->execute([$values['isbn'], $id]);
                if ($duplicate->fetchColumn()) {
                    throw new DomainException('This ISBN is already registered to another book.');
                }
            }
            $newCover = saveBookCover($_FILES['cover_image'] ?? []);
            $update = $pdo->prepare('UPDATE books
                SET isbn = ?, title = ?, author = ?, category_id = ?, publisher = ?,
                    publication_year = ?, description = ?, cover_image = ?
                WHERE book_id = ?');
            $update->execute([
                $values['isbn'] === '' ? null : $values['isbn'], $values['title'], $values['author'],
                $category, $values['publisher'] === '' ? null : $values['publisher'], $year === '' ? null : $year,
                $values['description'] === '' ? null : $values['description'], $newCover ?? $current['cover_image'], $id,
            ]);
            $pdo->commit();
            if ($newCover !== null) {
                removeUnusedBookCover($pdo, $current['cover_image']);
            }
            header('Location: books.php?updated=1', true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($newCover !== null) {
                removeUnusedBookCover($pdo, $newCover);
            }
            if ($exception instanceof DomainException) {
                $errors[] = $exception->getMessage();
            } elseif ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'This ISBN is already registered to another book.';
            } else {
                error_log('Edit book failed (code ' . $exception->getCode() . ').');
                $errors[] = 'Unable to update the book. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Book | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>
<body class="library-theme library-shell admin-action-buttons">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container py-4">
    <section class="card mx-auto" style="max-width: 48rem">
        <div class="card-body p-3 p-md-4">
            <h1 class="h3 mb-3">Edit Book</h1>
            <?php if ($errors): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <form method="post" action="edit_book.php?id=<?= $id ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
                <div class="row g-3">
                    <?php foreach ($fields as $key => [$label, $limit]): ?>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="<?= $key ?>"><?= $label ?></label>
                            <input class="form-control" id="<?= $key ?>" name="<?= $key ?>"
                                   maxlength="<?= $limit ?>" value="<?= escape($values[$key]) ?>"
                                   <?= $key === 'title' || $key === 'author' || ($key === 'isbn' && $book['isbn'] !== null) ? 'required' : '' ?>>
                        </div>
                    <?php endforeach; ?>
                    <div class="col-md-6">
                        <label class="form-label" for="category_id">Category</label>
                        <select class="form-select" id="category_id" name="category_id" <?= $book['category_id'] !== null ? 'required' : '' ?>>
                            <option value=""><?= $book['category_id'] === null ? 'Uncategorized' : 'Select a category' ?></option>
                            <?php foreach ($categories as $categoryOption): ?>
                                <option value="<?= (int) $categoryOption['category_id'] ?>"
                                        <?= $values['category_id'] === (string) $categoryOption['category_id'] ? 'selected' : '' ?>>
                                    <?= escape($categoryOption['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="publication_year">Publication year</label>
                        <input class="form-control" id="publication_year" name="publication_year"
                               inputmode="numeric" maxlength="4" value="<?= escape($values['publication_year']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?= escape($values['description']) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="cover_image">Replace cover image (optional)</label>
                        <input class="form-control" id="cover_image" name="cover_image" type="file"
                               accept="image/jpeg,image/png,image/webp" aria-describedby="cover-help">
                        <div id="cover-help" class="form-text">JPG, PNG, or WEBP, up to 2 MB. Leave blank to keep the current cover.</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button class="btn btn-primary" type="submit">Save changes</button>
                    <a class="btn btn-outline-secondary" href="books.php">Cancel</a>
                </div>
            </form>
        </div>
    </section>
</main>
</body>
</html>
