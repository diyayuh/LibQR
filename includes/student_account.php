<?php
require_once __DIR__ . '/functions.php';

$studentAccountName = trim($studentDashboardProfile['first_name'] . ' ' . $studentDashboardProfile['last_name']);
$studentAccountRole = $_SESSION['role'];
$studentAccountDetails = [
    'Full Name' => $studentAccountName,
    'Student ID' => $studentDashboardProfile['school_id'],
    'Course' => $studentDashboardProfile['course'],
    'Year Level' => $studentDashboardProfile['year_level'],
    'Username' => $_SESSION['username'] ?? null,
    'Role' => $studentAccountRole,
];
?>
<details class="admin-account-menu" data-student-account>
    <summary class="admin-account-toggle" aria-label="Student profile for <?= escape($studentAccountName) ?>"
             aria-controls="student-account-options">
        <span class="admin-account-icon" aria-hidden="true">
            <svg class="library-icon"><use href="../assets/lucide.svg#user"></use></svg>
        </span>
        <span class="admin-account-identity">
            <strong><?= escape($studentAccountName) ?></strong>
            <small><?= escape($studentAccountRole) ?></small>
        </span>
        <svg class="library-icon admin-account-chevron" aria-hidden="true"><use href="../assets/lucide.svg#chevron-down"></use></svg>
    </summary>
    <div class="admin-account-dropdown" id="student-account-options">
        <div class="admin-account-mobile-identity">
            <strong><?= escape($studentAccountName) ?></strong><small><?= escape($studentAccountRole) ?></small>
        </div>
        <button type="button" data-account-dialog-target="student-profile" aria-haspopup="dialog">
            <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#user"></use></svg>
            <span>My Profile</span>
        </button>
        <div class="admin-account-logout">
            <a class="admin-logout-choice" href="../actions/logout.php">
                <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#log-out"></use></svg>
                <span>Logout</span>
            </a>
        </div>
    </div>
</details>

<?php
$profileDialogId = 'student-profile';
$profileName = $studentAccountName;
$profileRole = $studentAccountRole;
$profileDetails = $studentAccountDetails;
require __DIR__ . '/account_profile_dialog.php';
