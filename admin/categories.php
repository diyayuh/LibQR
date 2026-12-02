<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/index.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $categoryName = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($categoryName === '') {
            $error = 'Category name is required.';
        } else {
            $check = $pdo->prepare(
                "SELECT category_id FROM categories
                 WHERE category_name = :name"
            );
            $check->execute(['name' => $categoryName]);

            if ($check->fetch()) {
                $error = 'This category already exists.';
            } else {
                $insert = $pdo->prepare(
                    "INSERT INTO categories (category_name, description)
                     VALUES (:name, :description)"
                );

                $insert->execute([
                    'name' => $categoryName,
                    'description' => $description
                ]);

                header('Location: categories.php?added=1');
                exit;
            }
        }
    }
}

if (isset($_GET['added'])) {
    $message = 'Category added successfully!';
}

$stmt = $pdo->query(
    "SELECT category_id, category_name, description
     FROM categories
     ORDER BY category_name ASC"
);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management | LibQR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Category Management</h2>
            <p class="text-muted mb-0">Manage book genres and categories.</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Add New Category</h5>
        </div>

        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars(generateCSRFToken()) ?>">

                <div class="mb-3">
                    <label class="form-label">Category Name</label>
                    <input type="text" name="category_name"
                           class="form-control" maxlength="100"
                           placeholder="e.g. Science Fiction" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control"
                              rows="3"
                              placeholder="Enter a short description (optional)"></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Add Category
                </button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">Existing Categories</h5>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Category Name</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($categories) > 0): ?>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td><?= htmlspecialchars($category['category_id']) ?></td>
                                    <td><?= htmlspecialchars($category['category_name']) ?></td>
                                    <td><?= htmlspecialchars($category['description'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted">
                                    No categories added yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

</body>
</html>