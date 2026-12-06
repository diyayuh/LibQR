<?php

require_once __DIR__ . '/../includes/auth_check.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../includes/circulation.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/account_password.php';

$adminPasswordError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_admin_password') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        $adminPasswordError = 'Invalid request. Refresh the page and try again.';
    } else {
        $current = $_POST['current_password'] ?? null;
        $new = $_POST['new_password'] ?? null;
        $confirmation = $_POST['confirm_password'] ?? null;
        if (!is_string($current) || !is_string($new) || !is_string($confirmation) || $current === '' || $new === '') {
            $adminPasswordError = 'Complete all password fields.';
        } elseif ($new !== $confirmation) {
            $adminPasswordError = 'Passwords do not match.';
        } elseif (strlen($new) > 72 || str_contains($new, "\0")) {
            $adminPasswordError = 'Use a password of up to 72 bytes with no null characters.';
        } else {
            $adminPasswordError = libraryPasswordError($new);
        }
        if ($adminPasswordError === '') {
            try {
                $account = $pdo->prepare("SELECT password FROM users WHERE user_id = ? AND role = 'Admin' AND is_active = 1");
                $account->execute([$_SESSION['user_id']]);
                $hash = $account->fetchColumn();
                if (!$hash || !password_verify($current, $hash)) {
                    $adminPasswordError = 'The current password is incorrect.';
                } elseif (password_verify($new, $hash)) {
                    $adminPasswordError = 'Choose a password different from your current password.';
                } else {
                    $update = $pdo->prepare("UPDATE users SET password = ?
                        WHERE user_id = ? AND role = 'Admin' AND is_active = 1 AND password = ?");
                    $update->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id'], $hash]);
                    if ($update->rowCount() === 1) {
                        session_regenerate_id(true);
                        unset($_SESSION['csrf_token']);
                        $_SESSION['admin_password_updated'] = true;
                        header('Location: dashboard.php', true, 303);
                        exit;
                    }
                    $adminPasswordError = 'The account changed. Reopen Change Password and try again.';
                }
            } catch (Throwable $exception) {
                error_log('Admin password update failed (code ' . $exception->getCode() . ').');
                $adminPasswordError = 'Unable to update your password. Please try again.';
            }
        }
    }
}
$passwordUpdated = !empty($_SESSION['admin_password_updated']);
unset($_SESSION['admin_password_updated']);

$totalBooks = (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$inventory = array_fill_keys(['Available', 'Borrowed'], 0);
$totalCopies = 0;
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM book_copies GROUP BY status') as $stock) {
    $totalCopies += (int) $stock['total'];
    if (array_key_exists($stock['status'], $inventory)) {
        $inventory[$stock['status']] = (int) $stock['total'];
    }
}
$overdue = CIRCULATION_OVERDUE_SQL;
$totalOverdue = (int) $pdo->query("SELECT COUNT(*) FROM borrowings b
    LEFT JOIN returns r ON r.borrowing_id = b.borrowing_id WHERE $overdue")->fetchColumn();
$recentBorrowings = circulationRecords($pdo, ['order' => 'borrow_date'], 5);

$cards = [
    ['Book Titles', $totalBooks, 'book-open', 'green', 'books.php'],
    ['Total Copies', $totalCopies, 'library', 'teal', 'book_copies.php'],
    ['Available Copies', $inventory['Available'], 'book', 'green', 'book_copies.php?status=Available'],
    ['Borrowed Copies', $inventory['Borrowed'], 'book-up', 'gold', 'borrowings.php'],
    ['Registered Students', $totalStudents, 'users', 'teal', 'students.php'],
    ['Overdue Books', $totalOverdue, 'circle-alert', 'red', 'borrowings.php?status=overdue'],
];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">


    <style>
        :root {
            --deep-green: #123b32;
            --forest-green: #1c5948;
            --teal: #278b7c;
            --gold: #d5ad53;
            --light-bg: #f2f6f3;
            --text-dark: #20372f;
            --text-muted: #536a60;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont,
                "SF Pro Display", "SF Pro Text",
                "Helvetica Neue", Arial, sans-serif;


            color: var(--text-dark);
        }

        /* MAIN CONTENT */

        .main-content {
            padding: 30px 38px;
            min-height: 100vh;

        }

        .main-content > .library-topbar {
            margin-bottom: 34px;
        }

        /* PAGE HEADING */

        .page-heading {
            margin-bottom: 28px;
        }

        .page-heading h1 {
            font-size: clamp(25px, 3vw, 32px);
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 7px;
            color: var(--deep-green);
        }

        .page-heading p {
            color: var(--text-muted);
            font-size: 14px;
            margin: 0;
        }

        .heading-accent {
            display: inline-block;
            width: 38px;
            height: 4px;
            border-radius: 10px;
            background: linear-gradient(90deg, var(--forest-green), var(--gold));
            margin-bottom: 13px;
        }

        /* STATISTICS */

        .stat-card.dashboard-tile {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-content: center;
            column-gap: 8px;
            height: 100%;
            position: relative;
            overflow: hidden;
            padding: 8px 12px;
            border-radius: 15px;
            background: rgba(255,255,255,.83);
            border: 1px solid rgba(255,255,255,.95);
            box-shadow: 0 9px 30px rgba(31,73,57,.055);
        }

        .stat-card::after {
            content: "";
            position: absolute;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            right: -40px;
            top: -40px;
            background: var(--card-tint);
            opacity: .5;
        }

        .stat-card .stat-icon {
            grid-column: 2;
            grid-row: 1 / span 2;
            align-self: center;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--card-tint);
            color: var(--card-color);
            font-size: 16px;
            position: relative;
            z-index: 1;
        }

        .stat-card .stat-value {
            grid-column: 1;
            grid-row: 1;
            font-size: 2rem;
            font-weight: 800;
            font-variant-numeric: lining-nums tabular-nums;
            letter-spacing: -.025em;
            color: var(--card-color);
            line-height: 1.05;
            position: relative;
            z-index: 1;
        }

        .stat-title {
            grid-column: 1;
            grid-row: 2;
            font-size: .8rem;
            font-weight: 700;
            color: var(--text-dark);
            line-height: 1.25;
            position: relative;
            z-index: 1;
        }

        .green {
            --card-color: #24704f;
            --card-tint: #e1f1e7;
        }

        .teal {
            --card-color: #17675f;
            --card-tint: #dff2ef;
        }

        .gold {
            --card-color: #775917;
            --card-tint: #f8efd9;
        }

        .red {
            --card-color: #a13f37;
            --card-tint: #f9e7e5;
        }

        /* WELCOME PANEL */

        .welcome-panel {
            position: relative;
            overflow: hidden;
            margin-bottom: 28px;
            padding: 32px;
            border-radius: 23px;
            color: white;

            background: linear-gradient(
                115deg,
                #174b3e,
                #237b68 75%,
                #2b8e7d
            );

            box-shadow: 0 12px 30px rgba(23,75,62,.15);
        }

        .welcome-panel::after {
            content: "";
            position: absolute;
            width: 230px;
            height: 230px;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,.12);
            right: -55px;
            top: -105px;

            box-shadow:
                0 0 0 25px rgba(255,255,255,.035),
                0 0 0 50px rgba(255,255,255,.025);
        }

        .welcome-content {
            position: relative;
            z-index: 1;
            max-width: 650px;
        }

        .welcome-panel h2 {
            font-size: 23px;
            font-weight: 750;
            margin-bottom: 10px;
        }

        .welcome-panel p {
            color: rgba(255,255,255,.76);
            font-size: 13px;
            line-height: 1.8;
            margin: 0;
        }

        .page-footer {
            text-align: center;
            color: #98a79f;
            font-size: 11px;
            margin-top: 35px;
            padding-bottom: 12px;
        }

        @media (width < 992px) {
            .main-content {
                padding: 22px;
            }
        }

        @media (max-width: 576px) {

            .stat-card.dashboard-tile {
                grid-template-columns: minmax(0, 1fr);
                padding: 8px 10px;
            }

            .stat-card .stat-icon {
                display: none;
            }

            .stat-card .stat-value {
                font-size: 1.875rem;
            }

            .main-content {
                padding: 15px;
            }

            .main-content > .library-topbar {
                margin-bottom: 25px;
            }

            .page-heading h1 {
                font-size: 25px;
            }

            .welcome-panel {
                padding: 24px;
            }

            .welcome-panel h2 {
                font-size: 20px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                transition-duration: .01ms !important;
            }
        }
    </style>
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>

<body class="library-theme library-shell admin-action-buttons">

<?php
$librarySidebarOnly = true;
require __DIR__ . '/../includes/library_navigation.php';
?>

<!-- Main Content -->
<main class="main-content" id="mainContent">

    <?php require __DIR__ . '/../includes/library_topbar.php'; ?>

    <?php if ($passwordUpdated): ?>
        <div class="alert alert-success" role="status">Password changed successfully.</div>
    <?php endif; ?>

    <!-- Welcome Panel -->
    <section class="welcome-panel">

        <div class="welcome-content">


            <h2>Welcome to LibRA!</h2>

            <p>
                Your Digital Library, One Scan Away.
                Manage books, categories, physical book copies,
                student accounts, borrowing transactions,
                returns, overdue books, and library reports
                through your administrative dashboard.
            </p>

        </div>

    </section>

    <!-- Heading -->
    <section class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="heading-accent"></span>
            <h1>Admin Dashboard</h1>
            <p>Here's an overview of your library's current activity.</p>
        </div>
        <nav class="card shadow-sm" aria-labelledby="quick-actions-heading">
            <div class="card-header">
                <h2 class="small fw-semibold mb-0" id="quick-actions-heading">Quick Actions</h2>
            </div>
            <div class="card-body d-flex flex-wrap gap-2 p-2">
                <a class="btn btn-primary" href="scan_qr.php?mode=borrow">
                    <svg class="library-icon me-1" aria-hidden="true"><use href="../assets/lucide.svg#book-up"></use></svg>Borrow
                </a>
                <a class="btn btn-outline-primary" href="add_book.php">
                    <svg class="library-icon me-1" aria-hidden="true"><use href="../assets/lucide.svg#book"></use></svg>Add Book
                </a>
                <a class="btn btn-outline-primary" href="add_student.php">
                    <svg class="library-icon me-1" aria-hidden="true"><use href="../assets/lucide.svg#users"></use></svg>Add Student
                </a>
            </div>
        </nav>
    </section>

    <section class="dashboard-stat-grid" aria-label="Library statistics">
        <?php foreach ($cards as [$title, $value, $icon, $color, $href]): ?>
            <a class="stat-card dashboard-tile <?= $color ?>" href="<?= escape($href) ?>">
                <div class="stat-value"><?= number_format($value) ?></div>
                <div class="stat-title"><?= escape($title) ?></div>
                <span class="stat-icon" aria-hidden="true">
                    <svg class="library-icon"><use href="../assets/lucide.svg#<?= $icon ?>"></use></svg>
                </span>
            </a>
        <?php endforeach; ?>
    </section>

    <div class="row g-3 mt-2">
        <div class="col-12 col-xl-8">
            <section class="card h-100" aria-labelledby="recent-borrowings-heading">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h5 mb-0" id="recent-borrowings-heading">Recent Borrowing Activity</h2>
                    <a href="borrowings.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive" tabindex="0" role="region" aria-label="Recent borrowing activity">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Student Name</th><th scope="col">Book Title</th>
                                    <th scope="col">Borrowing Date</th><th scope="col">Due Date</th><th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentBorrowings as $record): ?>
                                    <?php $transaction = $record['display_status'] ?? 'Unknown'; ?>
                                    <tr>
                                        <td><?= escape($record['first_name'] . ' ' . $record['last_name']) ?></td>
                                        <td><?= escape($record['title']) ?></td>
                                        <td><?= escape($record['borrow_date'] ? substr($record['borrow_date'], 0, 10) : '?') ?></td>
                                        <td><?= escape($record['due_date']) ?></td>
                                        <td><span class="badge <?= match ($transaction) {
                                            'Overdue' => 'text-bg-danger',
                                            'Returned' => 'text-bg-success',
                                            'Borrowed' => 'text-bg-primary',
                                            default => 'text-bg-secondary',
                                        } ?>"><?= escape($transaction) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$recentBorrowings): ?>
                                    <tr><td colspan="5" class="text-muted py-3">No borrowing records yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="inventory-summary-heading">
                <div class="card-header"><h2 class="h5 mb-0" id="inventory-summary-heading">Inventory Summary</h2></div>
                <dl class="card-body inventory-summary mb-0">
                    <?php foreach ($inventory as $status => $count): ?>
                        <div><dt><?= escape($status) ?></dt><dd><?= number_format($count) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>
        </div>
    </div>

    <?php require __DIR__ . '/../includes/loan_notification_dashboard.php'; ?>

    <footer class="page-footer">
        © <?= date('Y') ?> Visayas State University Isabel
        <br>
        VSU QRLibrary | LibRA
    </footer>

</main>

</body>
</html>
