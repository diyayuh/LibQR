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

$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$category_id = filter_var($_GET['category'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]) ?: '';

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
    $sql .= " AND (b.title LIKE ? ESCAPE '!' OR b.author LIKE ? ESCAPE '!')";
    $keyword = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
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

if (($_GET['view'] ?? '') === 'rows') {
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/../includes/student_catalog_cards.php';
    exit;
}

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
    <title>Book Catalog | VSU QRLibrary</title>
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
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>

<body class="library-theme library-shell">

<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

<div class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold">Book Catalog</h2>
        <p class="text-muted">Explore books available in the university library.</p>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form method="get" action="catalog.php" id="catalog-filters" class="row g-3 align-items-end">

                <div class="col-12 col-md">
                    <label class="form-label" for="catalog-search">Search books</label>
                    <input type="search" class="form-control" name="search" id="catalog-search" maxlength="255"
                           placeholder="Book title or author" value="<?= e($search) ?>">
                </div>

                <div class="col-12 col-sm-auto">
                    <label class="form-label" for="catalog-category">Category</label>
                    <select name="category" id="catalog-category" class="form-select">
                        <option value="">All categories</option>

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

            </form>

        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Library Collection</h5>
        <span id="catalog-filter-message" class="text-muted small" role="status">
            <?= count($books) ?> matching <?= count($books) === 1 ? 'book' : 'books' ?>
        </span>
    </div>

    <div class="row g-4" id="catalog-results" aria-busy="false">
        <?php require __DIR__ . '/../includes/student_catalog_cards.php'; ?>
    </div>

</div>

<script src="../assets/library-live-filter.js"></script>
<script>
const catalogResults = document.getElementById('catalog-results');
bindLibraryLiveFilter({
    form: document.getElementById('catalog-filters'),
    search: document.getElementById('catalog-search'),
    filter: document.getElementById('catalog-category'),
    rows: catalogResults,
    results: catalogResults,
    message: document.getElementById('catalog-filter-message'),
    countRows: () => {
        const count = catalogResults.querySelectorAll('[data-catalog-result]').length;
        return count + (count === 1 ? ' matching book' : ' matching books');
    },
});
</script>
</body>
</html>
