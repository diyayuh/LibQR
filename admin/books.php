<?php

require_once __DIR__ . '/../includes/auth_check.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/student/dashboard.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

// Search functionality
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$categoryFilter = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$notice = match (true) {
    isset($_GET['added']) => 'Book added successfully.',
    isset($_GET['updated']) => 'Book updated successfully.',
    isset($_GET['deleted']) => 'Book deleted successfully.',
    default => '',
};

// Get categories for dropdown
$categoryStmt = $pdo->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Build book query
$sql = "
    SELECT
        b.book_id,
        b.isbn,
        b.title,
        b.author,
        b.publisher,
        b.publication_year,
        c.category_name,
        COUNT(DISTINCT bc.copy_id) AS total_copies,
        COUNT(DISTINCT CASE
            WHEN bc.status = 'Available'
            THEN bc.copy_id
        END) AS available_copies

    FROM books b

    LEFT JOIN categories c
        ON b.category_id = c.category_id

    LEFT JOIN book_copies bc
        ON b.book_id = bc.book_id

    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            b.title LIKE :title_search
            OR b.author LIKE :author_search
            OR b.isbn LIKE :isbn_search
        )
    ";

    $params += ['title_search' => "%$search%", 'author_search' => "%$search%", 'isbn_search' => "%$search%"];
}

if ($categoryFilter !== '') {
    $sql .= " AND b.category_id = :category_id";
    $params['category_id'] = $categoryFilter;
}

$sql .= "
    GROUP BY b.book_id
    ORDER BY b.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

if (($_GET['view'] ?? '') === 'rows') {
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/../includes/book_rows.php';
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Book Management | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <link rel="stylesheet" href="../assets/management-row-actions.css">
</head>

<body class="library-theme library-shell admin-action-buttons">

<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

<div class="container-fluid">

    <div class="row">

        <!-- Main Content -->
        <main class="col-12 p-4">

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap gap-3 mb-4">

                <div>
                    <h2 class="fw-bold mb-1">
                        Book Management
                    </h2>

                    <p class="text-muted mb-0">
                        Manage library books and book copies.
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-primary" href="bulk_import.php?type=books">Bulk Import</a>
                    <a href="add_book.php"
                       class="btn btn-primary" data-student-dialog="Add New Book" aria-haspopup="dialog">
                        + Add New Book
                    </a>
                </div>

            </div>

            <!-- Search and Filter -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body">

                    <form method="get" action="books.php" id="book-filters" class="row g-3 align-items-end mb-3">
                <div class="col-12 col-md">
                    <label class="form-label" for="book-search">Search books</label>
                    <input type="search" class="form-control" id="book-search" name="search" maxlength="255"
                           placeholder="Book title, author, or ISBN" value="<?= e($search) ?>">
                </div>
                <div class="col-12 col-sm-auto">
                    <label class="form-label" for="book-category">Category</label>
                    <select class="form-select" id="book-category" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['category_id'] ?>"
                                    <?= $categoryFilter === (string) $category['category_id'] ? 'selected' : '' ?>>
                                <?= e($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
            <p id="book-filter-message" class="text-muted mb-3" role="status">
                <?= count($books) ?> matching <?= count($books) === 1 ? 'book' : 'books' ?>
            </p>


                </div>

            </div>

            <!-- Book Table -->
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">
                        Registered Books
                    </h5>

                </div>

                <div class="card-body">
                    <?php if ($notice !== ''): ?>
                        <div class="alert alert-success" role="status"><?= e($notice) ?></div>
                    <?php endif; ?>

                    <div class="table-responsive" id="book-results" tabindex="0" role="region" aria-label="Registered books" aria-busy="false">

                        <table class="table table-hover align-middle book-records-table">

                            <thead class="table-light text-center">

                                <tr>
                                    <th>ISBN</th>
                                    <th>Book Title</th>
                                    <th>Author</th>
                                    <th>Category</th>
                                    <th>Total Copies</th>
                                    <th>Available</th>
                                    <th>Actions</th>
                                </tr>

                            </thead>

                            <tbody id="book-rows">
                                <?php require __DIR__ . '/../includes/book_rows.php'; ?>
                            </tbody>

                        </table>

                    </div>


                </div>

            </div>

        </main>

    </div>

</div>

<?php
$studentActionUseFooterDismiss = true;
require __DIR__ . '/../includes/student_action_dialog.php';
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="../assets/management-row-actions.js" defer></script>
<script src="../assets/student-actions.js?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/student-actions.js'), 0, 12) ?>" defer></script>
<script src="../assets/library-live-filter.js"></script>
<script>
const bookRows = document.getElementById("book-rows");
bindLibraryLiveFilter({
    form: document.getElementById("book-filters"),
    search: document.getElementById("book-search"),
    filter: document.getElementById("book-category"),
    rows: bookRows,
    results: document.getElementById("book-results"),
    message: document.getElementById("book-filter-message"),
    countRows: () => {
        const count = bookRows.querySelectorAll("[data-book-result]").length;
        return count + (count === 1 ? " matching book" : " matching books");
    },
});
</script>
</body>
</html>
