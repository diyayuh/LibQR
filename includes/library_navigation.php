<?php
$isAdmin = $_SESSION['role'] === 'Admin';
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$sectionName = $isAdmin ? 'Library Administration' : 'Student Library';
$menu = $isAdmin ? [
    ['Dashboard', 'dashboard.php', 'layout-dashboard', []],
    ['Book Management', 'books.php', 'book', ['add_book.php', 'edit_book.php', 'delete_book.php']],
    ['Category Management', 'categories.php', 'tags', []],
    ['Book Copies', 'book_copies.php', 'library', ['generate_qr_codes.php']],
    ['Student Management', 'students.php', 'users', ['add_student.php', 'edit_student.php', 'delete_student.php']],
    ['Borrowing Records', 'borrowings.php', 'book-up', ['add_borrowing.php']],
    ['Return Management', 'returns.php', 'corner-up-left', []],
    ['Library Reports', 'reports.php', 'chart-no-axes-column', []],
    ['QR Scanner', 'scan_qr.php', 'qr-code', []],
] : [
    ['Dashboard', 'dashboard.php', 'layout-dashboard', []],
    ['Book Catalog', 'catalog.php', 'book', []],
    ['Borrowing History', 'borrowing_history.php', 'history', []],
];
?>

<div class="library-overlay" data-sidebar-overlay hidden></div>

<aside class="library-sidebar" id="librarySidebar" data-sidebar-drawer aria-label="<?= $sectionName ?>">
    <button type="button" data-sidebar-close aria-label="Close navigation" hidden>
        <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#x"></use></svg>
    </button>

    <div class="library-brand">
        <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#book-open"></use></svg>
        <span>LibRA<small>VSU QRLIBRARY</small></span>
    </div>

    <nav aria-label="Main menu">
        <?php foreach ($menu as [$label, $href, $icon, $relatedPages]): ?>
            <a href="<?= $href ?>" title="<?= $label ?>" aria-label="<?= $label ?>"
               <?= $currentPage === $href ? 'aria-current="page"' : '' ?>
               <?= in_array($currentPage, $relatedPages, true) || ($libraryNavigationParent ?? null) === $href ? 'aria-current="location"' : '' ?>>
                <i class="bi <?= $icon ?>" aria-hidden="true"></i>
                <span><?= $label ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <a href="../actions/logout.php" class="library-logout" title="Logout" aria-label="Logout">
        <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#log-out"></use></svg>
        <span>Logout</span>
    </a>
</aside>

<header class="library-topbar">
    <button class="btn library-menu-toggle" data-sidebar-toggle type="button"
            aria-label="Open navigation" aria-controls="librarySidebar" aria-expanded="false">
        <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#menu"></use></svg>
    </button>
    <div>
        <small>Visayas State University – Isabel</small>
        <strong><?= $sectionName ?></strong>
    </div>
    <span class="library-account"><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
</header>

<script src="../assets/library-navigation.js" defer></script>
