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

$stmt = $pdo->prepare("
    SELECT
        b.borrowing_id,
        b.borrow_date,
        b.due_date,
        b.status,
        bk.title,
        bk.author,
        bk.cover_image,
        bc.accession_number,
        r.return_date
    FROM borrowings b
    INNER JOIN students s ON b.student_id = s.student_id
    INNER JOIN book_copies bc ON b.copy_id = bc.copy_id
    INNER JOIN books bk ON bc.book_id = bk.book_id
    LEFT JOIN returns r ON b.borrowing_id = r.borrowing_id
    WHERE s.user_id = ?
    ORDER BY b.borrowing_id DESC
");

$stmt->execute([$_SESSION['user_id']]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Borrowing History | LibQR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .book-cover {
            width: 55px;
            height: 70px;
            object-fit: contain;
            background: #f8f9fa;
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
        <h2 class="fw-bold">My Borrowing History</h2>
        <p class="text-muted">View your current and previous borrowed books.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Book</th>
                            <th>Accession Number</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($history): ?>

                        <?php foreach ($history as $record): ?>

                            <?php
                            $status = $record['status'];

                            if (
                                $status === 'Borrowed' &&
                                $record['due_date'] < date('Y-m-d')
                            ) {
                                $displayStatus = 'Overdue';
                                $badgeClass = 'bg-danger';
                            } elseif ($status === 'Returned' || $record['return_date']) {
                                $displayStatus = 'Returned';
                                $badgeClass = 'bg-success';
                            } else {
                                $displayStatus = $status;
                                $badgeClass = 'bg-primary';
                            }
                            ?>

                            <tr>

                                <td>
                                    <div class="d-flex align-items-center gap-2">

                                        <?php
                                        $cover = $record['cover_image'] ?? '';
                                        $coverFile = __DIR__ . '/../uploads/book_covers/' . basename($cover);
                                        ?>

                                        <?php if ($cover && is_file($coverFile)): ?>
                                            <img
                                                src="../uploads/book_covers/<?= e(basename($cover)) ?>"
                                                class="book-cover"
                                                alt="Book cover"
                                            >
                                        <?php else: ?>
                                            <div class="book-cover d-flex align-items-center justify-content-center">
                                                <small class="text-muted">N/A</small>
                                            </div>
                                        <?php endif; ?>

                                        <div>
                                            <strong><?= e($record['title']) ?></strong>
                                            <br>
                                            <small class="text-muted">
                                                <?= e($record['author']) ?>
                                            </small>
                                        </div>

                                    </div>
                                </td>

                                <td><?= e($record['accession_number']) ?></td>

                                <td><?= e($record['borrow_date']) ?></td>

                                <td><?= e($record['due_date']) ?></td>

                                <td>
                                    <?= $record['return_date']
                                        ? e($record['return_date'])
                                        : '<span class="text-muted">Not returned</span>' ?>
                                </td>

                                <td>
                                    <span class="badge <?= e($badgeClass) ?>">
                                        <?= e($displayStatus) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                You have no borrowing records yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <p class="text-muted small mb-0">
                Total borrowing records: <?= count($history) ?>
            </p>

        </div>
    </div>

</div>

</body>
</html>