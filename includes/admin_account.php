<?php
if (($_SESSION['role'] ?? '') !== 'Admin') {
    return;
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
$accountUsername = (string) ($_SESSION['username'] ?? 'Administrator');
$accountHeaderRole = 'Admin';
$accountHeaderOptions = 'admin-account-options';
?>
<details class="admin-account-menu" data-admin-account>
    <?php require __DIR__ . '/account_header_trigger.php'; ?>
    <div class="admin-account-dropdown" id="<?= escape($accountHeaderOptions) ?>">
        <div class="account-dropdown-identity">
            <strong><?= escape($accountUsername) ?></strong><small>Administrator</small>
        </div>
        <button type="button" data-account-dialog-target="admin-profile" aria-haspopup="dialog">
            <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#user"></use></svg>
            <span>My Profile</span>
        </button>
        <button type="button" data-account-dialog-target="admin-password" aria-haspopup="dialog">
            <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#lock"></use></svg>
            <span>Change Password</span>
        </button>
        <?php require __DIR__ . '/account_about_trigger.php'; ?>
        <div class="admin-account-logout">
            <button type="button" class="admin-logout-choice" data-account-dialog-target="admin-logout" aria-haspopup="dialog">
                <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#log-out"></use></svg>
                <span>Logout</span>
            </button>
        </div>
    </div>
</details>

<?php
$profileDialogId = 'admin-profile';
$profileName = $accountUsername;
$profileRole = 'Administrator';
$profileDetails = ['Username' => $profileName, 'Account Role' => $profileRole];
require __DIR__ . '/account_profile_dialog.php';
?>

<dialog class="admin-account-dialog" id="admin-password" aria-labelledby="admin-password-heading"
        <?= !empty($adminPasswordError) ? 'data-open-account-dialog' : '' ?>>
    <div class="admin-account-dialog-content">
        <h2 class="h5" id="admin-password-heading">Change Password</h2>
        <?php if (!empty($adminPasswordError)): ?>
            <div class="alert alert-danger" role="alert"><?= escape($adminPasswordError) ?></div>
        <?php endif; ?>
        <form method="post" action="dashboard.php">
            <input type="hidden" name="action" value="change_admin_password">
            <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
            <div class="mb-3">
                <label class="form-label" for="admin-current-password">Current password</label>
                <input class="form-control" id="admin-current-password" name="current_password"
                       type="password" autocomplete="current-password" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="admin-new-password">New password</label>
                <input class="form-control" id="admin-new-password" name="new_password"
                       type="password" autocomplete="new-password" minlength="8" maxlength="72"
                       aria-describedby="admin-password-rules" required>
                <div class="form-text" id="admin-password-rules">Use at least 8 characters with uppercase and lowercase letters, a number, and a special character.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="admin-confirm-password">Confirm new password</label>
                <input class="form-control" id="admin-confirm-password" name="confirm_password"
                       type="password" autocomplete="new-password" maxlength="72" required>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit">Change Password</button>
                <button class="btn btn-outline-secondary" type="submit" formmethod="dialog" formnovalidate>Cancel</button>
            </div>
        </form>
    </div>
</dialog>

<?php require __DIR__ . '/account_about_dialog.php'; ?>

<dialog class="admin-account-dialog admin-logout-dialog" id="admin-logout"
        aria-labelledby="admin-logout-heading" aria-describedby="admin-logout-message">
    <div class="admin-account-dialog-content">
        <span class="admin-logout-icon" aria-hidden="true">
            <svg class="library-icon"><use href="../assets/lucide.svg#log-out"></use></svg>
        </span>
        <h2 class="h5 mb-2" id="admin-logout-heading">Log out of LibRA?</h2>
        <p id="admin-logout-message">Are you sure you want to end your current session?</p>
        <form method="dialog" class="d-flex flex-wrap justify-content-center gap-2">
            <button class="btn btn-outline-secondary" type="submit" autofocus>Cancel</button>
            <a class="btn btn-danger admin-logout-confirm" href="../actions/logout.php">Confirm Logout</a>
        </form>
    </div>
</dialog>

