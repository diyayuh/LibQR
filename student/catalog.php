<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');
$category_id = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: '';

$sql = "
    SELECT
        b.book_id,
        b.title,
        b.author,
        b.publisher,
        b.publication_year,
        b.description,
        b.cover_image,
        c.category_name,
        COUNT(bc.copy_id) AS total_copies,
        SUM(CASE WHEN bc.status = 'Available' THEN 1 ELSE 0 END) AS available_copies
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.category_id
    LEFT JOIN book_copies bc ON b.book_id = bc.book_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (b.title LIKE ? OR b.author LIKE ?)";
    $keyword = "%{$search}%";
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($category_id !== '') {
    $sql .= " AND b.category_id = ?";
    $params[] = $category_id;
}

$sql .= "
    GROUP BY
        b.book_id, b.title, b.author, b.publisher,
        b.publication_year, b.description, b.cover_image,
        c.category_name
    ORDER BY b.title ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categories = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book Catalog | LibQR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .book-cover {
            height: 220px;
            width: 100%;
            object-fit: contain;
            background: #f8f9fa;
            padding: 10px;
        }

        .book-card {
            transition: transform .2s;
        }

        .book-card:hover {
            transform: translateY(-4px);
        }
    </style>
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-4">
    <a class="navbar-brand fw-bold" href="dashboard.php">LibQR</a>

    <div>
        <span class="text-white me-3">
            <?= e($_SESSION['username']) ?>
        </span>
        <a href="/vsuQrLib/logout.php" class="btn btn-light btn-sm">Logout</a>
    </div>
</nav>

<div class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold">Book Catalog</h2>
        <p class="text-muted">Explore books available in the university library.</p>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form method="GET" class="row g-3">

                <div class="col-md-6">
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search by book title or author..."
                        value="<?= e($search) ?>"
                    >
                </div>

                <div class="col-md-4">
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= e($category['category_id']) ?>"
                                <?= (string)$category_id === (string)$category['category_id'] ? 'selected' : '' ?>
                            >
                                <?= e($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary">Search</button>
                </div>

            </form>

        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Library Collection</h5>
        <span class="text-muted small"><?= count($books) ?> book titles found</span>
    </div>

    <div class="row g-4">

        <?php if ($books): ?>

            <?php foreach ($books as $book): ?>

                <div class="col-sm-6 col-md-4 col-lg-3">

                    <div class="card book-card border-0 shadow-sm h-100">

                        <?php
                        $cover = $book['cover_image'] ?? '';
                        $coverPath = '../uploads/book_covers/' . basename($cover);
                        ?>

                        <?php if ($cover && is_file(__DIR__ . '/../uploads/book_covers/' . basename($cover))): ?>
                            <img
                                src="<?= e($coverPath) ?>"
                                class="book-cover"
                                alt="<?= e($book['title']) ?>"
                            >
                        <?php else: ?>
                            <div class="book-cover d-flex align-items-center justify-content-center">
                                <span class="text-muted">No Cover Available</span>
                            </div>
                        <?php endif; ?>

                        <div class="card-body d-flex flex-column">

                            <h6 class="fw-bold"><?= e($book['title']) ?></h6>

                            <p class="text-muted small mb-2">
                                By <?= e($book['author']) ?>
                            </p>

                            <p class="small mb-1">
                                <strong>Category:</strong>
                                <?= e($book['category_name'] ?? 'Uncategorized') ?>
                            </p>

                            <p class="small mb-2">
                                <strong>Publisher:</strong>
                                <?= e($book['publisher'] ?? 'N/A') ?>
                            </p>

                            <p class="small mb-3">
                                <strong>Year:</strong>
                                <?= e($book['publication_year'] ?? 'N/A') ?>
                            </p>

                            <div class="mt-auto">

                                <p class="small mb-2">
                                    Available Copies:
                                    <strong><?= (int)$book['available_copies'] ?></strong>
                                    / <?= (int)$book['total_copies'] ?>
                                </p>

                                <?php if ((int)$book['available_copies'] > 0): ?>
                                    <span class="badge bg-success">Available</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Unavailable</span>
                                <?php endif; ?>

                            </div>

                        </div>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <h5>No books found</h5>
                        <p class="text-muted mb-0">
                            Try another search term or category.
                        </p>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>