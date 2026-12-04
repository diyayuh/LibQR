<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$error = '';
$categoryName = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryName = is_string($_POST['category_name'] ?? null) ? trim($_POST['category_name']) : '';
    $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        $error = 'Invalid request. Refresh the page and try again.';
    } elseif ($categoryName === '') {
        $error = 'Category name is required.';
    } elseif (!preg_match('//u', $categoryName) || preg_match_all('/./us', $categoryName) > 100) {
        $error = 'Category name must be at most 100 characters.';
    } elseif (!preg_match('//u', $description) || strlen($description) > 65535) {
        $error = 'The description is invalid or too long.';
    } else {
        try {
            $insert = $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)');
            $insert->execute([$categoryName, $description]);
            header('Location: categories.php?added=1', true, 303);
            exit;
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $error = 'This category already exists.';
            } else {
                error_log('Add category failed (code ' . $exception->getCode() . ').');
                $error = 'Unable to add the category. Please try again.';
            }
        }
    }
}

$categories = $pdo->query('SELECT category_id, category_name, description
    FROM categories ORDER BY category_id ASC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/library-theme.css">
</head>
<body class="library-theme library-shell">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

<main class="container py-4">
    <header class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h2 mb-1">Category Management</h1>
            <p class="small text-muted mb-0">Manage book genres and categories.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-category">
                + Add New Category
            </button>
        </div>
    </header>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success mb-3" role="status">Category added successfully.</div>
    <?php endif; ?>

    <section class="card shadow-sm" aria-labelledby="category-list-heading">
        <div class="card-header">
            <h2 class="h5 mb-0" id="category-list-heading">Existing Categories</h2>
        </div>
        <div class="card-body p-2 p-md-3">
            <div class="table-responsive" tabindex="0" role="region" aria-label="Existing categories">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Category Name</th>
                            <th scope="col">Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?= (int) $category['category_id'] ?></td>
                                <td class="text-break"><?= escape($category['category_name']) ?></td>
                                <td class="text-break"><?= escape($category['description'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$categories): ?>
                            <tr><td colspan="3" class="text-center text-muted">No categories added yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>

<div class="modal fade" id="add-category" tabindex="-1" aria-labelledby="add-category-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="post" action="categories.php" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="add-category-title">Add New Category</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#x"></use></svg>
                </button>
            </div>
            <div class="modal-body">
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label" for="category-name">Category Name</label>
                    <input type="text" name="category_name" id="category-name" class="form-control" maxlength="100"
                           value="<?= escape($categoryName) ?>" required>
                </div>
                <label class="form-label" for="category-description">Description (optional)</label>
                <textarea name="description" id="category-description" class="form-control"
                          rows="3"><?= escape($description) ?></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Category</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($error !== ''): ?>
    <script>
        if (window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('add-category')).show();
        }
    </script>
<?php endif; ?>
</body>
</html>
