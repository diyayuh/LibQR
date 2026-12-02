<?php

require_once __DIR__ . '/../includes/auth_check.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/student/dashboard.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

// Search functionality
$search = trim($_GET['search'] ?? '');
$categoryFilter = $_GET['category'] ?? '';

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
            b.title LIKE :search
            OR b.author LIKE :search
            OR b.isbn LIKE :search
        )
    ";

    $params['search'] = "%$search%";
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
</head>

<body class="bg-light">

<!-- Navigation -->
<nav class="navbar navbar-dark bg-primary px-4">

    <a href="dashboard.php"
       class="navbar-brand fw-bold text-white text-decoration-none">
        VSU QRLibrary
    </a>

    <span class="text-white">
        Admin: <?= e($_SESSION['username']) ?>
    </span>

</nav>

<div class="container-fluid">

    <div class="row">

        <!-- Sidebar -->
        <aside class="col-md-2 bg-white min-vh-100 shadow-sm p-3">

            <h6 class="text-muted mb-3">
                ADMIN MENU
            </h6>

            <ul class="nav flex-column gap-2">

                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a href="books.php"
                       class="nav-link active fw-bold">
                        Book Management
                    </a>
                </li>

                <li class="nav-item">
                    <a href="students.php" class="nav-link">
                        Student Management
                    </a>
                </li>

                <li class="nav-item">
                    <a href="borrowing.php" class="nav-link">
                        Borrowing Records
                    </a>
                </li>

                <li class="nav-item">
                    <a href="returns.php" class="nav-link">
                        Returns
                    </a>
                </li>

                <li class="nav-item">
                    <a href="overdue.php" class="nav-link">
                        Overdue Books
                    </a>
                </li>

                <li class="nav-item">
                    <a href="reports.php" class="nav-link">
                        Library Reports
                    </a>
                </li>

                <li class="nav-item mt-3">
                    <a href="../logout.php"
                       class="nav-link text-danger">
                        Logout
                    </a>
                </li>

            </ul>

        </aside>

        <!-- Main Content -->
        <main class="col-md-10 p-4">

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

                <a href="add_book.php"
                   class="btn btn-primary">
                    + Add New Book
                </a>

            </div>

            <!-- Search and Filter -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body">

                    <form method="GET"
                          class="row g-3">

                        <div class="col-md-6">

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search title, author, or ISBN..."
                                value="<?= e($search) ?>"
                            >

                        </div>

                        <div class="col-md-4">

                            <select name="category_id"
                                    class="form-select">

                                <option value="">
                                    All Categories
                                </option>

                                <?php foreach ($categories as $category): ?>

                                    <option
                                        value="<?= e($category['category_id']) ?>"
                                        <?= (string)$categoryFilter ===
                                            (string)$category['category_id']
                                            ? 'selected' : '' ?>>

                                        <?= e($category['category_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-2">

                            <button type="submit"
                                    class="btn btn-primary w-100">
                                Search
                            </button>

                        </div>

                    </form>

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

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-light">

                                <tr>
                                    <th>ISBN</th>
                                    <th>Book Title</th>
                                    <th>Author</th>
                                    <th>Category</th>
                                    <th>Total Copies</th>
                                    <th>Available</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (count($books) > 0): ?>

                                    <?php foreach ($books as $book): ?>

                                        <tr>

                                            <td>
                                                <?= e($book['isbn']) ?>
                                            </td>

                                            <td class="fw-semibold">
                                                <?= e($book['title']) ?>
                                            </td>

                                            <td>
                                                <?= e($book['author']) ?>
                                            </td>

                                            <td>
                                                <?= e($book['category_name'] ?? 'Uncategorized') ?>
                                            </td>

                                            <td>
                                                <?= (int)$book['total_copies'] ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-success">
                                                    <?= (int)$book['available_copies'] ?>
                                                </span>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6"
                                            class="text-center text-muted py-5">

                                            No books found.

                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="text-muted small">
                        Total book titles found:
                        <?= count($books) ?>
                    </div>

                </div>

            </div>

        </main>

    </div>

</div>

</body>
</html>