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
            margin-bottom: 7px;
        }

        .page-heading p {
            color: var(--bs-secondary-color);
            font-size: 14px;
            margin: 0;
        }

        .dashboard-quick-panel {
            width: min(100%, 21rem);
            padding: .875rem;
        }

        .dashboard-quick-panel .quick-panel-title {
            margin: 0 0 .45rem;
            padding-inline: .35rem;
            font-size: var(--library-card-title-size);
        }

        .quick-panel-shortcuts {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .25rem;
        }

        .dashboard-quick-panel .btn.quick-panel-shortcut {
            flex-direction: column;
            min-width: 0;
            min-height: 3.75rem;
            gap: .35rem;
            padding: .45rem .25rem;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .quick-panel-shortcut .library-icon {
            width: 1.25rem;
            height: 1.25rem;
        }

        /* STATISTICS */

        .stat-card.dashboard-tile {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-content: center;
            column-gap: 8px;
            height: 100%;
        }

        .stat-card .stat-icon {
            grid-column: 2;
            grid-row: 1 / span 2;
            align-self: center;
            width: 28px;
            height: 28px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: var(--card-color);
            font-size: 16px;
        }

        .stat-card .stat-value {
            grid-column: 1;
            grid-row: 2;
            font-variant-numeric: lining-nums tabular-nums;
            letter-spacing: -.025em;
            line-height: 1.05;
        }

        .stat-title {
            grid-column: 1;
            grid-row: 1;
            font-size: .8rem;
            line-height: 1.25;
        }

        .green {
            --card-color: #24704f;
        }

        .teal {
            --card-color: #17675f;
        }

        .gold {
            --card-color: #775917;
        }

        .red {
            --card-color: #a13f37;
        }

        .page-footer {
            text-align: center;
            color: var(--text-muted);
            font-size: var(--library-support-size);
            margin-top: 35px;
            padding-bottom: 12px;
        }

        @media (width < 992px) {
            .main-content {
                padding: 22px;
            }
        }

        @media (992px <= width < 1200px) {
            .main-content {
                padding: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .dashboard-quick-panel {
                width: 100%;
            }

            .stat-card.dashboard-tile {
                grid-template-columns: minmax(0, 1fr);
            }

            .stat-card .stat-icon {
                display: none;
            }

            .main-content {
                padding: 15px;
            }

            .main-content > .library-topbar {
                margin-bottom: 25px;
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

    <header class="page-heading library-dashboard-intro">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Review circulation and inventory, or start a library task.</p>
        </div>
        <nav class="card dashboard-quick-panel" aria-labelledby="quick-panel-heading">
            <h2 class="quick-panel-title" id="quick-panel-heading">Quick Panel</h2>
            <div class="quick-panel-shortcuts">
                <a class="btn quick-panel-shortcut" href="scan_qr.php?mode=borrow">
                    <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#book-up"></use></svg>
                    <span>Borrow</span>
                </a>
                <a class="btn quick-panel-shortcut" href="add_book.php">
                    <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#book"></use></svg>
                    <span>Add Book</span>
                </a>
                <a class="btn quick-panel-shortcut" href="add_student.php">
                    <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#users"></use></svg>
                    <span>Add Student</span>
                </a>
            </div>
        </nav>
    </header>

    <section class="dashboard-overview" aria-labelledby="dashboard-overview-title">
        <h2 id="dashboard-overview-title">Library overview</h2>
        <div class="dashboard-stat-grid">
            <?php foreach ($cards as [$title, $value, $icon, $color, $href]): ?>
                <a class="stat-card dashboard-tile <?= $color ?>" href="<?= escape($href) ?>">
                    <div class="stat-title"><?= escape($title) ?></div>
                    <div class="stat-value"><?= number_format($value) ?></div>
                    <span class="stat-icon" aria-hidden="true">
                        <svg class="library-icon"><use href="../assets/lucide.svg#<?= $icon ?>"></use></svg>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="row g-3 mt-2 library-dashboard-details">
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
