<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        b.borrowing_id,
        b.borrow_date,
        b.due_date,
        b.status,
        s.school_id,
        s.first_name,
        s.last_name,
        bk.title,
        bc.accession_number,
        u.username AS processed_by_name
    FROM borrowings b
    INNER JOIN students s ON b.student_id = s.student_id
    INNER JOIN book_copies bc ON b.copy_id = bc.copy_id
    INNER JOIN books bk ON bc.book_id = bk.book_id
    LEFT JOIN users u ON b.processed_by = u.user_id
";

$params = [];

if ($search !== '') {
    $sql .= "
        WHERE
            s.school_id LIKE ?
            OR s.first_name LIKE ?
            OR s.last_name LIKE ?
            OR bk.title LIKE ?
            OR bc.accession_number LIKE ?
            OR b.status LIKE ?
    ";

    $keyword = "%{$search}%";
    $params = array_fill(0, 6, $keyword);
}

$sql .= " ORDER BY b.borrowing_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$borrowings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Borrowing Management | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/library-theme.css">
</head>

<body class="library-theme library-shell">

<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

<div class="container-fluid py-4 px-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1">Borrowing Management</h2>
            <p class="text-muted mb-0">Manage student book borrowing records.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="scan_qr.php?mode=borrow" class="btn btn-primary">Borrow with QR</a>
            <a href="add_borrowing.php" class="btn btn-outline-primary">Record borrowing manually</a>
        </div>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            Borrowing record successfully created!
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#x"></use></svg></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form method="GET" class="row g-2 mb-4">
                <div class="col-md-5">
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search student, book, accession number, or status..."
                        value="<?= e($search) ?>"
                    >
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="borrowings.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>School ID</th>
                            <th>Book Title</th>
                            <th>Accession Number</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Processed By</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($borrowings): ?>
                        <?php foreach ($borrowings as $record): ?>
                            <tr>
                                <td><?= e($record['borrowing_id']) ?></td>

                                <td>
                                    <?= e($record['first_name'] . ' ' . $record['last_name']) ?>
                                </td>

                                <td><?= e($record['school_id']) ?></td>

                                <td><?= e($record['title']) ?></td>

                                <td><?= e($record['accession_number']) ?></td>

                                <td><?= e($record['borrow_date']) ?></td>

                                <td><?= e($record['due_date']) ?></td>

                                <td>
                                    <?php if ($record['status'] === 'Borrowed'): ?>
                                        <span class="badge bg-primary">Borrowed</span>
                                    <?php elseif ($record['status'] === 'Returned'): ?>
                                        <span class="badge bg-success">Returned</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            <?= e($record['status']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td><?= e($record['processed_by_name'] ?? 'N/A') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                No borrowing records found.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <p class="text-muted small mb-0">
                Total records: <?= count($borrowings) ?>
            </p>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>