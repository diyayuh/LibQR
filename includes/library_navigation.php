<?php
$isAdmin = $_SESSION['role'] === 'Admin';
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$sectionName = $isAdmin ? 'Library Administration' : 'Student Library';
$menuSections = $isAdmin ? [
    '' => [
        ['Dashboard', 'dashboard.php', 'layout-dashboard', []],
    ],
    'Library' => [
        ['Book Management', 'books.php', 'book', ['add_book.php', 'edit_book.php', 'delete_book.php']],
        ['Category Management', 'categories.php', 'tags', []],
        ['Book Copies', 'book_copies.php', 'library', ['generate_qr_codes.php']],
    ],
    'People' => [
        ['Student Management', 'students.php', 'users', ['add_student.php', 'edit_student.php', 'delete_student.php', 'student_account.php']],
        ['Student QR Management', 'student_qr_management.php', 'qr-code', []],
    ],
    'Circulation' => [
        ['Borrowing Records', 'borrowings.php', 'book-up', ['add_borrowing.php']],
        ['Return Management', 'returns.php', 'corner-up-left', []],
        ['QR Scanner', 'scan_qr.php', 'qr-code', []],
    ],
    'Insights' => [
        ['Library Reports', 'reports.php', 'chart-no-axes-column', []],
    ],
] : [
    '' => [
        ['Dashboard', 'dashboard.php', 'layout-dashboard', []],
        ['Book Catalog', 'catalog.php', 'book', []],
        ['Borrowing History', 'borrowing_history.php', 'history', []],
    ],
];
?>

<div class="library-overlay" data-sidebar-overlay hidden></div>

<aside class="library-sidebar<?= $isAdmin ? ' library-admin-sidebar' : '' ?>" id="librarySidebar"
       data-sidebar-drawer aria-label="<?= $sectionName ?>">
    <div class="library-brand" aria-label="LibRA, VSU QRLibrary">
        <span class="library-brand-logo-panel">
            <img class="library-brand-logo" src="../assets/images/libra-logo.png" width="1408" height="768" alt="LibRA">
        </span>
        <small>VSU QRLibrary</small>
    </div>

    <nav aria-label="Main menu">
        <?php foreach ($menuSections as $heading => $items): ?>
            <div class="library-menu-section" <?= $heading !== '' ? 'role="group" aria-label="' . $heading . '"' : '' ?>>
                <?php if ($heading !== ''): ?>
                    <span class="library-menu-heading" aria-hidden="true"><?= $heading ?></span>
                <?php endif; ?>
                <?php foreach ($items as [$label, $href, $icon, $relatedPages]): ?>
                    <?php
                    $active = $currentPage === $href ? 'page' :
                        ((in_array($currentPage, $relatedPages, true) || ($libraryNavigationParent ?? null) === $href) ? 'location' : '');
                    ?>
                    <a href="<?= $href ?>" title="<?= $label ?>" aria-label="<?= $label ?>"
                       <?= $active !== '' ? 'aria-current="' . $active . '"' : '' ?>>
                        <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#<?= $icon ?>"></use></svg>
                        <span><?= $label ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <?php if ($isAdmin): ?>
        <div class="library-sidebar-secondary">
            <nav aria-label="Library policies">
                <a href="../privacy_policy.php">
                    <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#shield-check"></use></svg>
                    <span>Privacy Policy</span>
                </a>
                <a href="../terms_of_use.php">
                    <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#file-text"></use></svg>
                    <span>Terms of Use</span>
                </a>
            </nav>
        </div>
    <?php endif; ?>

    <?php if (!$isAdmin && !empty($librarySidebarOnly)): ?>
    <a href="../actions/logout.php" class="library-logout" title="Logout" aria-label="Logout">
        <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#log-out"></use></svg>
        <span>Logout</span>
    </a>
    <?php endif; ?>
</aside>

<?php if (empty($librarySidebarOnly)): ?>
    <?php require __DIR__ . '/library_topbar.php'; ?>
<?php endif; ?>

<script src="../assets/library-navigation.js?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/library-navigation.js'), 0, 12) ?>" defer></script>
