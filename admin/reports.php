<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Total registered book titles
$totalBooks = $pdo->query("
    SELECT COUNT(*) FROM books
")->fetchColumn();

// Total physical book copies
$totalCopies = $pdo->query("
    SELECT COUNT(*) FROM book_copies
")->fetchColumn();

// Available copies
$availableCopies = $pdo->query("
    SELECT COUNT(*)
    FROM book_copies
    WHERE status = 'Available'
")->fetchColumn();

// Borrowed copies
$borrowedCopies = $pdo->query("
    SELECT COUNT(*)
    FROM book_copies
    WHERE status = 'Borrowed'
")->fetchColumn();

// Total registered students
$totalStudents = $pdo->query("
    SELECT COUNT(*) FROM students
")->fetchColumn();

// Currently borrowed records
$currentBorrowings = $pdo->query("
    SELECT COUNT(*)
    FROM borrowings b
    WHERE b.status = 'Borrowed'
    AND NOT EXISTS (
        SELECT 1
        FROM returns r
        WHERE r.borrowing_id = b.borrowing_id
    )
")->fetchColumn();

// Total overdue records
$totalOverdue = $pdo->query("
    SELECT COUNT(*)
    FROM borrowings b
    WHERE b.status = 'Borrowed'
    AND b.due_date < CURDATE()
    AND NOT EXISTS (
        SELECT 1
        FROM returns r
        WHERE r.borrowing_id = b.borrowing_id
    )
")->fetchColumn();

// Get overdue book records
$stmt = $pdo->query("
    SELECT
        b.borrowing_id,
        b.borrow_date,
        b.due_date,
        s.school_id,
        s.first_name,
        s.last_name,
        bk.title,
        bk.author,
        bc.accession_number,
        DATEDIFF(CURDATE(), b.due_date) AS days_overdue
    FROM borrowings b
    INNER JOIN students s
        ON b.student_id = s.student_id
    INNER JOIN book_copies bc
        ON b.copy_id = bc.copy_id
    INNER JOIN books bk
        ON bc.book_id = bk.book_id
    WHERE b.status = 'Borrowed'
    AND b.due_date < CURDATE()
    AND NOT EXISTS (
        SELECT 1
        FROM returns r
        WHERE r.borrowing_id = b.borrowing_id
    )
    ORDER BY b.due_date ASC
");

$overdueRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent borrowing records
$stmt = $pdo->query("
    SELECT
        b.borrowing_id,
        b.borrow_date,
        b.due_date,
        b.status,
        s.school_id,
        s.first_name,
        s.last_name,
        bk.title
    FROM borrowings b
    INNER JOIN students s
        ON b.student_id = s.student_id
    INNER JOIN book_copies bc
        ON b.copy_id = bc.copy_id
    INNER JOIN books bk
        ON bc.book_id = bk.book_id
    ORDER BY b.borrowing_id DESC
    LIMIT 10
");

$recentBorrowings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Library Reports | LibQR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-4">
    <a class="navbar-brand fw-bold" href="dashboard.php">
        LibQR Admin
    </a>

    <div>
        <span class="text-white me-3">
            <?= e($_SESSION['username']) ?>
        </span>

        <a href="/vsuQrLib/logout.php" class="btn btn-light btn-sm">
            Logout
        </a>
    </div>
</nav>

<div class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold">Library Reports</h2>
        <p class="text-muted">
            Overview of library resources, borrowing activities, and overdue books.
        </p>
    </div>

    <!-- Library Statistics -->
    <h5 class="fw-bold mb-3">Library Overview</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Total Book Titles</h6>
                    <h2 class="fw-bold"><?= e($totalBooks) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Total Book Copies</h6>
                    <h2 class="fw-bold"><?= e($totalCopies) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Registered Students</h6>
                    <h2 class="fw-bold"><?= e($totalStudents) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Available Copies</h6>
                    <h2 class="fw-bold text-success"><?= e($availableCopies) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Borrowed Copies</h6>
                    <h2 class="fw-bold text-primary"><?= e($borrowedCopies) ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-muted">Currently Borrowed Records</h6>
                    <h2 class="fw-bold"><?= e($currentBorrowings) ?></h2>
                </div>
            </div>
        </div>

    </div>

    <!-- Overdue Monitoring -->
    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Overdue Books</h5>
                    <p class="text-muted small mb-0">
                        Books that have passed their due date and have not been returned.
                    </p>
                </div>

                <span class="badge bg-danger">
                    <?= e($totalOverdue) ?> Overdue
                </span>
            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Student</th>
                            <th>School ID</th>
                            <th>Book Title</th>
                            <th>Accession Number</th>
                            <th>Due Date</th>
                            <th>Days Overdue</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($overdueRecords): ?>

                        <?php foreach ($overdueRecords as $record): ?>

                            <tr>
                                <td>
                                    <?= e($record['first_name'] . ' ' . $record['last_name']) ?>
                                </td>

                                <td><?= e($record['school_id']) ?></td>

                                <td><?= e($record['title']) ?></td>

                                <td><?= e($record['accession_number']) ?></td>

                                <td><?= e($record['due_date']) ?></td>

                                <td>
                                    <span class="badge bg-danger">
                                        <?= e($record['days_overdue']) ?> day(s)
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No overdue books at the moment.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

    <!-- Recent Borrowing Records -->
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <h5 class="fw-bold mb-3">Recent Borrowing Records</h5>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Student</th>
                            <th>School ID</th>
                            <th>Book Title</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($recentBorrowings): ?>

                        <?php foreach ($recentBorrowings as $record): ?>

                            <?php
                            $status = $record['status'];

                            if ($status === 'Borrowed' && $record['due_date'] < date('Y-m-d')) {
                                $displayStatus = 'Overdue';
                                $badgeClass = 'bg-danger';
                            } elseif ($status === 'Returned') {
                                $displayStatus = 'Returned';
                                $badgeClass = 'bg-success';
                            } else {
                                $displayStatus = $status;
                                $badgeClass = 'bg-primary';
                            }
                            ?>

                            <tr>
                                <td>
                                    <?= e($record['first_name'] . ' ' . $record['last_name']) ?>
                                </td>

                                <td><?= e($record['school_id']) ?></td>

                                <td><?= e($record['title']) ?></td>

                                <td><?= e($record['borrow_date']) ?></td>

                                <td><?= e($record['due_date']) ?></td>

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
                                No borrowing records available.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary mt-3">
        Back to Dashboard
    </a>

</div>

</body>
</html>