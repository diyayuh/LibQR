<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/book_creation.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

$error = '';
$dialog = ($_GET['view'] ?? '') === 'dialog';

// Get categories
$categoryStmt = $pdo->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page.');
    }

    $isbn = trim($_POST['isbn'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $publisher = trim($_POST['publisher'] ?? '');
    $year = trim($_POST['publication_year'] ?? '');
    $category = $_POST['category_id'] ?? '';
    $description = trim($_POST['description'] ?? '');

    // Validate required fields
    if (
        $isbn === '' ||
        $title === '' ||
        $author === '' ||
        $category === ''
    ) {
        $error = 'Please complete all required fields.';
    } elseif (
        $year !== '' &&
        (!ctype_digit($year) || (int)$year < 1000 ||
         (int)$year > (int)date('Y'))
    ) {
        $error = 'Please enter a valid publication year.';
    } else {

        // Verify category exists
        $checkCategory = $pdo->prepare(
            "SELECT category_id FROM categories
             WHERE category_id = ?"
        );

        $checkCategory->execute([$category]);

        if (!$checkCategory->fetch()) {
            $error = 'Invalid category selected.';
        }

        // Check duplicate ISBN
        if ($error === '') {
            $checkISBN = $pdo->prepare(
                "SELECT book_id FROM books WHERE isbn = ?"
            );

            $checkISBN->execute([$isbn]);

            if ($checkISBN->fetch()) {
                $error = 'This ISBN is already registered.';
            }
        }

        $coverPath = null;
        if ($error === '') {
            try {
                $coverPath = saveBookCover($_FILES['cover_image'] ?? []);
            } catch (DomainException $exception) {
                $error = $exception->getMessage();
            } catch (Throwable $exception) {
                error_log('Book cover upload failed (code ' . $exception->getCode() . ').');
                $error = 'Unable to save the cover image.';
            }
        }

        // Save book
        if ($error === '') {

            try {

                createBook($pdo, $isbn, $title, $author, $publisher ?: null,
                    $year !== "" ? $year : null, (int) $category, $description ?: null, $coverPath);

                header('Location: books.php?added=1', true, 303);
                exit;

            } catch (PDOException $e) {

                removeUnusedBookCover($pdo, $coverPath);

                $error = 'Unable to save the book. Please check your database structure.';
            }
        }
    }
}

$csrfToken = generateCSRFToken();

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

if ($dialog) {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Management-Dialog: 1');
    require __DIR__ . '/../includes/add_book_form.php';
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add Book | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>

<body class="library-theme library-shell admin-action-buttons">

<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

<div class="container py-4">

    <div class="mb-4">
        <a href="books.php"
           class="text-decoration-none">
            &larr; Back to Book Management
        </a>

        <h2 class="fw-bold mt-3">Add New Book</h2>

        <p class="text-muted">
            Enter the book information below.
        </p>
    </div>

    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <?php require __DIR__ . '/../includes/add_book_form.php'; ?>

        </div>

    </div>

</div>

</body>
</html>
