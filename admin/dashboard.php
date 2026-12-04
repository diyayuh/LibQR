<?php

require_once __DIR__ . '/../includes/auth_check.php';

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

$totalBorrowed = $pdo->query(
    "SELECT COUNT(*)
     FROM borrowings b
     WHERE b.status = 'Borrowed'
     AND NOT EXISTS (
         SELECT 1 FROM returns r
         WHERE r.borrowing_id = b.borrowing_id
     )"
)->fetchColumn();

$totalOverdue = $pdo->query(
    "SELECT COUNT(*)
     FROM borrowings b
     WHERE b.status = 'Borrowed'
     AND b.due_date < CURDATE()
     AND NOT EXISTS (
         SELECT 1 FROM returns r
         WHERE r.borrowing_id = b.borrowing_id
     )"
)->fetchColumn();

$username = htmlspecialchars(
    $_SESSION['username'] ?? 'Administrator',
    ENT_QUOTES,
    'UTF-8'
);

$cards = [
    [
        'title' => 'Book Titles',
        'value' => $totalBooks,
        'icon' => 'book-open',
        'color' => 'green',
        'description' => 'Registered book titles'
    ],
    [
        'title' => 'Students',
        'value' => $totalStudents,
        'icon' => 'users',
        'color' => 'teal',
        'description' => 'Registered students'
    ],
    [
        'title' => 'Borrowed Books',
        'value' => $totalBorrowed,
        'icon' => 'book-up',
        'color' => 'gold',
        'description' => 'Currently borrowed'
    ],
    [
        'title' => 'Overdue Books',
        'value' => $totalOverdue,
        'icon' => 'circle-alert',
        'color' => 'red',
        'description' => 'Past their due date'
    ]
];

$menu = [
    ['Dashboard', 'dashboard.php', 'layout-dashboard'],
    ['Book Management', 'books.php', 'book'],
    ['Category Management', 'categories.php', 'tags'],
    ['Book Copies', 'book_copies.php', 'library'],
    ['Student Management', 'students.php', 'users'],
    ['Borrowing Records', 'borrowings.php', 'book-up'],
    ['Return Management', 'returns.php', 'corner-up-left'],
    ['Library Reports', 'reports.php', 'chart-no-axes-column'],
    ['QR Scanner', 'scan_qr.php', 'qr-code']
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
            --sidebar-width: 265px;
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

        /* SIDEBAR */

        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            padding: 28px 18px;

            background: linear-gradient(
                165deg,
                #123b32,
                #174b3e 65%,
                #102f29
            );

            color: white;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            overflow-y: auto;

            box-shadow: 8px 0 30px rgba(18,59,50,.10);

            transition: transform .3s ease;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 52px;
            padding: 5px 10px 28px;
            border-bottom: 1px solid rgba(255,255,255,.13);
            white-space: nowrap;
        }

        .brand-icon {
            width: 45px;
            height: 45px;
            min-width: 45px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--deep-green);
            background: linear-gradient(135deg, #f3d88f, #d5ad53);
            font-size: 23px;
        }

        .brand-name {
            font-size: 19px;
            font-weight: 750;
            letter-spacing: -.5px;
            margin: 0;
        }

        .brand-subtitle {
            font-size: 10px;
            color: rgba(255,255,255,.62);
            letter-spacing: 1.5px;
            margin-top: 2px;
        }

        .menu-label {
            color: rgba(255,255,255,.45);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;
            padding: 26px 13px 12px;
            white-space: nowrap;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 13px;
            min-height: 44px;
            padding: 12px 14px;

            color: rgba(255,255,255,.72);
            text-decoration: none;
            border-radius: 12px;

            font-size: 13px;
            font-weight: 550;
            white-space: nowrap;

            transition: .2s ease;
        }

        .sidebar-link .library-icon {
            font-size: 17px;
            width: 21px;
            min-width: 21px;
            text-align: center;
        }

        .sidebar-link:hover {
            color: white;
            background: rgba(255,255,255,.10);
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,.13);
        }

        .logout-link {
            color: #ffb6ad;
        }

        .logout-link:hover {
            color: #fff;
            background: rgba(255,100,100,.12);
        }

        /* MAIN CONTENT */

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px 38px;
            min-height: 100vh;

        }

        /* TOPBAR */

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 15px 21px;

            background: rgba(255,255,255,.73);
            border: 1px solid rgba(255,255,255,.85);
            border-radius: 18px;

            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);

            box-shadow: 0 8px 25px rgba(30,70,55,.045);
            margin-bottom: 34px;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .topbar-label {
            font-size: 12px;
            color: var(--text-muted);
        }

        .topbar-title {
            font-size: 15px;
            font-weight: 700;
            margin: 2px 0 0;
        }

        .menu-toggle {
            width: 40px;
            height: 40px;
            border: 0;
            border-radius: 12px;
            background: rgba(28,89,72,.09);
            color: var(--deep-green);
            font-size: 21px;

            display: flex;
            align-items: center;
            justify-content: center;

            transition: .2s ease;
        }

        .menu-toggle:hover {
            background: var(--deep-green);
            color: white;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .profile-icon {
            width: 40px;
            height: 40px;
            border-radius: 14px;
            background: linear-gradient(135deg, #d9ebdf, #c3dfd3);
            color: var(--deep-green);
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 19px;
        }

        .profile-name {
            font-size: 13px;
            font-weight: 700;
            margin: 0;
        }

        .profile-role {
            color: var(--text-muted);
            font-size: 11px;
            margin: 0;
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

        .stat-card {
            height: 100%;
            position: relative;
            overflow: hidden;
            padding: 23px;
            border-radius: 21px;
            background: rgba(255,255,255,.83);
            border: 1px solid rgba(255,255,255,.95);
            box-shadow: 0 9px 30px rgba(31,73,57,.055);
            transition: .25s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(31,73,57,.10);
        }

        .stat-card::after {
            content: "";
            position: absolute;
            width: 110px;
            height: 110px;
            border-radius: 50%;
            right: -40px;
            top: -40px;
            background: var(--card-tint);
            opacity: .5;
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .stat-icon {
            width: 47px;
            height: 47px;
            border-radius: 15px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--card-tint);
            color: var(--card-color);
            font-size: 21px;
        }

        .stat-value {
            font-size: 35px;
            font-weight: 800;
            letter-spacing: -1.5px;
            color: var(--card-color);
            margin: 20px 0 3px;
            position: relative;
            z-index: 1;
        }

        .stat-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .stat-description {
            font-size: 11px;
            color: var(--text-muted);
            margin: 0;
        }

        .green {
            --card-color: #24704f;
            --card-tint: #e1f1e7;
        }

        .teal {
            --card-color: #258b80;
            --card-tint: #dff2ef;
        }

        .gold {
            --card-color: #b18a32;
            --card-tint: #f8efd9;
        }

        .red {
            --card-color: #c45e55;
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

        .welcome-tag {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 12px;
            border-radius: 30px;
            color: #f6dfaa;
            background: rgba(255,255,255,.10);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 15px;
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

        /* MOBILE OVERLAY */

        .sidebar-overlay {
            display: none;
        }

        @media (width < 992px) {

            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 22px;
            }

            .sidebar-overlay.show {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 999;
                background: rgba(10,30,25,.40);
                backdrop-filter: blur(2px);
            }
        }

        @media (max-width: 576px) {

            .main-content {
                padding: 15px;
            }

            .topbar {
                padding: 12px;
                margin-bottom: 25px;
            }

            .topbar-title {
                font-size: 13px;
            }

            .profile-name {
                font-size: 11px;
            }

            .page-heading h1 {
                font-size: 25px;
            }

            .stat-card {
                padding: 19px;
            }

            .stat-value {
                font-size: 30px;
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
    <link rel="stylesheet" href="../assets/library-theme.css">
</head>

<body class="library-theme">

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" data-sidebar-overlay hidden></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar" data-sidebar-drawer aria-label="Library Administration">
    <button type="button" data-sidebar-close aria-label="Close navigation" hidden>
        <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#x"></use></svg>
    </button>


    <div class="brand">

        <div class="brand-icon">
            <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#book-open"></use></svg>
        </div>

        <div>
            <h5 class="brand-name">LibRA</h5>
            <div class="brand-subtitle">VSU QRLIBRARY</div>
        </div>

    </div>

    <div class="menu-label">MAIN MENU</div>

    <nav class="sidebar-menu">

        <?php foreach ($menu as $item): ?>

            <a href="<?= htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8') ?>"
               class="sidebar-link"
               <?= $item[0] === 'Dashboard' ? 'aria-current="page"' : '' ?>
               title="<?= htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8') ?>"
               aria-label="<?= htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8') ?>">

                <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#<?= htmlspecialchars($item[2], ENT_QUOTES, 'UTF-8') ?>"></use></svg>

                <span>
                    <?= htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8') ?>
                </span>

            </a>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-bottom">

        <a href="/vsuQrLib/actions/logout.php"
           class="sidebar-link logout-link"
           title="Logout"
           aria-label="Logout">

            <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#log-out"></use></svg>
            <span>Logout</span>

        </a>

    </div>

</aside>

<!-- Main Content -->
<main class="main-content" id="mainContent">

    <!-- Topbar -->
    <header class="topbar">

        <div class="topbar-left">

            <button
                class="menu-toggle"
                data-sidebar-toggle
                type="button"
                aria-label="Open navigation"
                aria-controls="sidebar"
                aria-expanded="false">

                <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#menu"></use></svg>

            </button>

            <div>
                <div class="topbar-label">
                    Visayas State University Isabel
                </div>

                <div class="topbar-title">
                    Library Administration
                </div>
            </div>

        </div>

        <div class="admin-profile">

            <div class="profile-icon">
                <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#user"></use></svg>
            </div>

            <div>
                <p class="profile-name"><?= $username ?></p>
                <p class="profile-role">Administrator</p>
            </div>

        </div>

    </header>

    <!-- Welcome Panel -->
    <section class="welcome-panel">

        <div class="welcome-content">

            <div class="welcome-tag">
                <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#sparkles"></use></svg>
                YOUR DIGITAL LIBRARY
            </div>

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
    <section class="page-heading">

        <span class="heading-accent"></span>

        <h1>Admin Dashboard</h1>

        <p>
            Here's an overview of your library's current activity.
        </p>

    </section>

    <!-- Statistics -->
    <section>

        <div class="row g-3">

            <?php foreach ($cards as $card): ?>

                <div class="col-12 col-sm-6 col-xl-3">

                    <div class="stat-card <?= $card['color'] ?>">

                        <div class="stat-top">

                            <div class="stat-icon">
                                <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#<?= $card['icon'] ?>"></use></svg>
                            </div>

                        </div>

                        <h2 class="stat-value">
                            <?= number_format((int)$card['value']) ?>
                        </h2>

                        <div class="stat-title">
                            <?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?>
                        </div>

                        <p class="stat-description">
                            <?= htmlspecialchars($card['description'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </section>

    <footer class="page-footer">
        © <?= date('Y') ?> Visayas State University Isabel
        <br>
        VSU QRLibrary | LibRA
    </footer>

</main>

<script src="../assets/library-navigation.js" defer></script>

</body>
</html>