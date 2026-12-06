<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$error = '';
$categoryName = '';
$description = '';
$operation = 'add';
$categoryId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operation = $_POST['operation'] ?? 'add';
    $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $categoryName = is_string($_POST['category_name'] ?? null) ? trim($_POST['category_name']) : '';
    $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        $error = 'Invalid request. Refresh the page and try again.';
    } elseif (!in_array($operation, ['add', 'edit', 'delete'], true)
        || ($operation !== 'add' && !$categoryId)) {
        http_response_code(400);
        $error = 'Select a valid category action.';
    } elseif ($operation !== 'delete' && $categoryName === '') {
        $error = 'Category name is required.';
    } elseif ($operation !== 'delete' && (!preg_match('//u', $categoryName) || preg_match_all('/./us', $categoryName) > 100)) {
        $error = 'Category name must be at most 100 characters.';
    } elseif ($operation !== 'delete' && (!preg_match('//u', $description) || strlen($description) > 65535)) {
        $error = 'The description is invalid or too long.';
    } else {
        try {
            if ($operation === 'add') {
                $statement = $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)');
                $statement->execute([$categoryName, $description]);
            } else {
                $pdo->beginTransaction();
                // Lock the category so new book references cannot race with deletion.
                $category = $pdo->prepare('SELECT category_id FROM categories WHERE category_id = ? FOR UPDATE');
                $category->execute([$categoryId]);
                if (!$category->fetchColumn()) {
                    http_response_code(404);
                    $error = 'This category no longer exists.';
                } elseif ($operation === 'edit') {
                    $statement = $pdo->prepare('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?');
                    $statement->execute([$categoryName, $description, $categoryId]);
                } else {
                    $books = $pdo->prepare('SELECT book_id FROM books WHERE category_id = ? LIMIT 1 FOR UPDATE');
                    $books->execute([$categoryId]);
                    if ($books->fetchColumn()) {
                        http_response_code(409);
                        $error = 'Reassign associated books before deleting this category.';
                    } else {
                        $statement = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
                        $statement->execute([$categoryId]);
                    }
                }

                if ($error === '') {
                    $pdo->commit();
                } else {
                    $pdo->rollBack();
                }
            }

            if ($error === '') {
                $status = ['add' => 'added', 'edit' => 'updated', 'delete' => 'deleted'][$operation];
                header('Location: categories.php?' . $status . '=1', true, 303);
                exit;
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $error = 'This category already exists.';
            } else {
                error_log('Category ' . $operation . ' failed (code ' . $exception->getCode() . ').');
                $error = 'Unable to ' . $operation . ' the category. Please try again.';
            }
        }
    }
}

$categories = $pdo->query('SELECT c.category_id, c.category_name, c.description,
        EXISTS(SELECT 1 FROM books AS b WHERE b.category_id = c.category_id) AS has_books
    FROM categories AS c ORDER BY c.category_id ASC')->fetchAll(PDO::FETCH_ASSOC);
$editing = $operation === 'edit' && $categoryId
    && in_array($categoryId, array_map('intval', array_column($categories, 'category_id')), true);
$reopenEditor = $error !== '' && ($operation === 'add' || $editing);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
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
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#category-editor">
                + Add New Category
            </button>
        </div>
    </header>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success mb-3" role="status">Category added successfully.</div>
    <?php elseif (isset($_GET['updated'])): ?>
        <div class="alert alert-success mb-3" role="status">Category updated successfully.</div>
    <?php elseif (isset($_GET['deleted'])): ?>
        <div class="alert alert-success mb-3" role="status">Category deleted successfully.</div>
    <?php endif; ?>
    <?php if ($error !== '' && !$reopenEditor): ?>
        <div class="alert alert-danger mb-3" role="alert"><?= escape($error) ?></div>
    <?php endif; ?>

    <section class="card shadow-sm" aria-labelledby="category-list-heading">
        <div class="card-header">
            <h2 class="h5 mb-0" id="category-list-heading">Existing Categories</h2>
        </div>
        <div class="card-body p-2 p-md-3">
            <div class="table-responsive" tabindex="0" role="region" aria-label="Existing categories">
                <table class="table table-bordered table-hover align-middle mb-0 category-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center text-nowrap">ID</th>
                            <th scope="col">Category Name</th>
                            <th scope="col">Description</th>
                            <th scope="col" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr data-category-id="<?= (int) $category['category_id'] ?>">
                                <td class="text-center"><?= (int) $category['category_id'] ?></td>
                                <td class="text-break"><span data-category-name><?= escape($category['category_name']) ?></span></td>
                                <td class="text-break"><span data-category-description><?= escape($category['description'] ?? '') ?></span></td>
                                <td>
                                    <div class="d-flex justify-content-center gap-2 record-edit-delete">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                                data-bs-target="#category-editor" aria-label="Edit <?= escape($category['category_name']) ?>">Edit</button>
                                        <?php if ($category['has_books']): ?>
                                            <span class="d-inline-block" title="Reassign associated books before deleting">
                                                <button type="button" class="btn btn-sm btn-outline-danger" disabled>Delete</button>
                                            </span>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                                    data-bs-target="#delete-category" aria-label="Delete <?= escape($category['category_name']) ?>">Delete</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$categories): ?>
                            <tr><td colspan="4" class="text-center text-muted">No categories added yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>

<div class="modal fade" id="category-editor" tabindex="-1" aria-labelledby="category-editor-title" aria-hidden="true"
     <?= $reopenEditor ? 'data-reopen' : '' ?>>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="post" action="categories.php" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
            <input type="hidden" name="operation" value="<?= $editing ? 'edit' : 'add' ?>">
            <input type="hidden" name="category_id" value="<?= $editing ? (int) $categoryId : '' ?>">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="category-editor-title"><?= $editing ? 'Edit Category' : 'Add New Category' ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#x"></use></svg>
                </button>
            </div>
            <div class="modal-body">
                <?php if ($reopenEditor): ?>
                    <div class="alert alert-danger" data-category-error role="alert"><?= escape($error) ?></div>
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
                <button type="submit" class="btn btn-primary" id="category-save"><?= $editing ? 'Save Changes' : 'Add Category' ?></button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="delete-category" tabindex="-1" aria-labelledby="delete-category-title"
     aria-describedby="delete-category-message" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="categories.php" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
            <input type="hidden" name="category_id">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="delete-category-title">Delete Category</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#x"></use></svg>
                </button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="delete-category-message">Delete <strong id="delete-category-name"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="operation" value="delete" class="btn btn-danger">Delete Category</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/category-actions.js" defer></script>
</body>
</html>
