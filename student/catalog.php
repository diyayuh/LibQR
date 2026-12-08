<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['role'] !== 'Student') {
    header('Location: ../auth/login.php');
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
$catalogIconVersion = filemtime(__DIR__ . '/../assets/lucide.svg');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book Catalog | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <link rel="stylesheet" href="../assets/student-catalog.css?v=<?= filemtime(__DIR__ . '/../assets/student-catalog.css') ?>">
</head>

<body class="library-theme library-shell">

<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

<main class="container py-3 py-md-4 student-catalog">

    <header class="student-page-heading">
        <h1>Book Catalog</h1>
        <p>Explore books available in the university library.</p>
    </header>

    <form method="get" action="catalog.php" id="catalog-filters" class="card catalog-filters">
        <div>
            <label class="form-label" for="catalog-search">Search books</label>
            <div class="catalog-search-field">
                <input type="search" class="form-control" name="search" id="catalog-search" maxlength="255"
                       placeholder="Book title or author" value="<?= e($search) ?>">
                <button type="submit" class="catalog-search-button" aria-label="Search books">
                    <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg?v=<?= $catalogIconVersion ?>#search"></use></svg>
                </button>
            </div>
        </div>

        <div>
            <label class="form-label" for="catalog-category">Category</label>
            <select name="category" id="catalog-category" class="form-select">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['category_id']) ?>"
                        <?= (string) $category_id === (string) $category['category_id'] ? 'selected' : '' ?>>
                        <?= e($category['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <div class="catalog-collection-heading">
        <div>
            <h2 class="h4 mb-1">Library Collection</h2>
            <span id="catalog-filter-message" class="catalog-secondary small" role="status">
                <?= count($books) ?> matching <?= count($books) === 1 ? 'book' : 'books' ?>
            </span>
        </div>
        <div class="catalog-view-toggle" role="group" aria-label="Catalog view" hidden>
            <button type="button" data-catalog-view="tile" aria-pressed="true" aria-controls="catalog-results">
                <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg?v=<?= $catalogIconVersion ?>#layout-grid"></use></svg>
                <span>Tile <span class="visually-hidden">View</span></span>
            </button>
            <button type="button" data-catalog-view="list" aria-pressed="false" aria-controls="catalog-results">
                <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg?v=<?= $catalogIconVersion ?>#list"></use></svg>
                <span>List <span class="visually-hidden">View</span></span>
            </button>
        </div>
    </div>

    <div class="catalog-results" id="catalog-results" data-view="tile" aria-busy="false">
        <?php require __DIR__ . '/../includes/student_catalog_cards.php'; ?>
    </div>

</main>

<script src="../assets/library-live-filter.js" defer></script>
<script src="../assets/student-catalog.js?v=<?= filemtime(__DIR__ . '/../assets/student-catalog.js') ?>" defer></script>
</body>
</html>
