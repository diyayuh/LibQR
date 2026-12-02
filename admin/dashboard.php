
<?php

require_once __DIR__ . '/../includes/auth_check.php';

// Admin-only access
if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

// Dashboard statistics
$totalBooks = $pdo->query(
    "SELECT COUNT(*) FROM books"
)->fetchColumn();

$totalStudents = $pdo->query(
    "SELECT COUNT(*) FROM students"
)->fetchColumn();

// Count active borrowings that have not been returned
$totalBorrowed = $pdo->query(
    "SELECT COUNT(*)
     FROM borrowings b
     WHERE b.status = 'Borrowed'
     AND NOT EXISTS (
         SELECT 1
         FROM returns r
         WHERE r.borrowing_id = b.borrowing_id
     )"
)->fetchColumn();

// Count overdue borrowings that have not been returned
$totalOverdue = $pdo->query(
    "SELECT COUNT(*)
     FROM borrowings b
     WHERE b.status = 'Borrowed'
     AND b.due_date < CURDATE()
     AND NOT EXISTS (
         SELECT 1
         FROM returns r
         WHERE r.borrowing_id = b.borrowing_id
     )"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-dark bg-primary px-4">
    <span class="navbar-brand fw-bold">
        VSU QRLibrary
    </span>

    <span class="text-white">
        Welcome, <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>
    </span>
</nav>

<div class="container-fluid">
    <div class="row">

        <!-- Sidebar -->
        <aside class="col-md-2 bg-white min-vh-100 p-3 shadow-sm">

            <h6 class="text-muted mb-3">ADMIN MENU</h6>

            <ul class="nav flex-column gap-2">

                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link active">
                        Dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a href="books.php" class="nav-link">
                        Book Management
                    </a>
                </li>

                <li class="nav-item">
                    <a href="categories.php" class="nav-link">
                        Category Management
                    </a>
                </li>

                <li class="nav-item">
                    <a href="book_copies.php" class="nav-link">
                        Book Copies
                    </a>
                </li>

                <li class="nav-item">
                    <a href="students.php" class="nav-link">
                        Student Management
                    </a>
                </li>

                <li class="nav-item">
                    <a href="borrowings.php" class="nav-link">
                        Borrowing Records
                    </a>
                </li>

                <li class="nav-item">
                    <a href="returns.php" class="nav-link">
                        Return Management
                    </a>
                </li>

                <li class="nav-item">
                    <a href="reports.php" class="nav-link">
                        Library Reports
                    </a>
                </li>

                <li class="nav-item mt-3">
                    <a href="/vsuQrLib/actions/logout.php" class="nav-link text-danger">
                        Logout
                    </a>
                </li>

            </ul>

        </aside>

        <!-- Main Content -->
        <main class="col-md-10 p-4">

            <h2 class="fw-bold mb-1">
                Admin Dashboard
            </h2>

            <p class="text-muted">
                Library Management Overview
            </p>

            <!-- Statistics -->
            <div class="row g-3 mt-3">

                <?php
                $cards = [
                    [
                        'Book Titles',
                        $totalBooks,
                        'primary'
                    ],
                    [
                        'Students',
                        $totalStudents,
                        'success'
                    ],
                    [
                        'Borrowed Books',
                        $totalBorrowed,
                        'warning'
                    ],
                    [
                        'Overdue Books',
                        $totalOverdue,
                        'danger'
                    ]
                ];

                foreach ($cards as $card):
                ?>

                <div class="col-md-3">

                    <div class="card border-0 shadow-sm">
                        <div class="card-body">

                            <p class="text-muted mb-2">
                                <?= htmlspecialchars($card[0], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <h2 class="fw-bold text-<?= $card[2] ?>">
                                <?= number_format((int)$card[1]) ?>
                            </h2>

                        </div>
                    </div>

                </div>

                <?php endforeach; ?>

            </div>

            <!-- Welcome Section -->
            <div class="card border-0 shadow-sm mt-4">

                <div class="card-body">

                    <h5 class="fw-bold">
                        Welcome to VSU QRLibrary!
                    </h5>

                    <p class="text-muted mb-0">
                        Manage books, categories, physical book copies,
                        student accounts, borrowing transactions,
                        returns, overdue books, and library reports
                        through your Admin account.
                    </p>

                </div>

            </div>

        </main>

    </div>
</div>

</body>
</html>