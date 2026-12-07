<?php
if (!$isAdmin && !isset($studentDashboardProfile)) {
    $profileQuery = $pdo->prepare('SELECT first_name, last_name, school_id, course, year_level FROM students WHERE user_id = ?');
    $profileQuery->execute([$_SESSION['user_id']]);
    $studentDashboardProfile = $profileQuery->fetch(PDO::FETCH_ASSOC) ?: [
        'first_name' => $_SESSION['username'] ?? 'Student',
        'last_name' => '',
        'school_id' => null,
        'course' => null,
        'year_level' => null,
    ];
}
?>
<header class="library-topbar">
    <div class="library-topbar-left">
        <button class="library-menu-toggle" data-sidebar-toggle type="button"
                aria-label="Open navigation" aria-controls="librarySidebar" aria-expanded="false">
            <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#menu"></use></svg>
        </button>
        <img class="library-brand-logo library-topbar-logo" src="../assets/images/libra-logo.png"
             width="1408" height="768" alt="LibRA">
        <div class="library-topbar-title">
            <small>Visayas State University Isabel</small>
            <strong><?= $sectionName ?></strong>
        </div>
    </div>
    <div class="library-header-actions">
        <?php if (!$isAdmin && empty($_SESSION['must_change_password'])): ?>
            <?php require __DIR__ . '/student_notification_bell.php'; ?>
        <?php endif; ?>
        <?php require __DIR__ . ($isAdmin ? '/admin_account.php' : '/student_account.php'); ?>
    </div>
</header>
