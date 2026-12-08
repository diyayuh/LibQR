<?php
require_once __DIR__ . '/functions.php';

$studentAccountName = trim($studentDashboardProfile['first_name'] . ' ' . $studentDashboardProfile['last_name']);
$studentAccountRole = $_SESSION['role'];
$accountHeaderRole = 'Student';
$accountHeaderOptions = 'student-account-options';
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
    <?php require __DIR__ . '/account_header_trigger.php'; ?>
    <div class="admin-account-dropdown" id="<?= escape($accountHeaderOptions) ?>">
        <div class="account-dropdown-identity">
            <strong><?= escape($studentAccountName) ?></strong><small><?= escape($studentAccountRole) ?></small>
        </div>
        <button type="button" data-account-dialog-target="student-profile" aria-haspopup="dialog">
            <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#user"></use></svg>
            <span>My Profile</span>
        </button>
        <?php require __DIR__ . '/account_about_trigger.php'; ?>
        <div class="admin-account-logout">
            <button type="button" class="admin-logout-choice" data-account-dialog-target="account-logout" aria-haspopup="dialog">
                <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#log-out"></use></svg>
                <span>Logout</span>
            </button>
        </div>
    </div>
</details>

<?php
$profileDialogId = 'student-profile';
$profileName = $studentAccountName;
$profileRole = $studentAccountRole;
$profileDetails = $studentAccountDetails;
require __DIR__ . '/account_profile_dialog.php';
require __DIR__ . '/account_about_dialog.php';
require __DIR__ . '/account_logout_dialog.php';
