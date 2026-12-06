<dialog class="admin-account-dialog admin-profile-dialog" id="<?= escape($profileDialogId) ?>"
        aria-labelledby="<?= escape($profileDialogId) ?>-heading" closedby="none">
    <form method="dialog" class="admin-account-dialog-content">
        <header class="admin-dialog-header">
            <h2 class="h5 mb-0" id="<?= escape($profileDialogId) ?>-heading">My Profile</h2>
            <button type="submit" class="admin-dialog-close" data-account-dialog-close aria-label="Close My Profile">
                <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#x"></use></svg>
            </button>
        </header>
        <div class="admin-profile-overview">
            <span class="admin-account-icon admin-profile-avatar" aria-hidden="true">
                <svg class="library-icon"><use href="../assets/lucide.svg#user"></use></svg>
            </span>
            <div>
                <strong class="admin-profile-name"><?= escape($profileName) ?></strong>
                <span class="admin-profile-role"><?= escape($profileRole) ?></span>
            </div>
        </div>
        <dl class="admin-profile-details">
            <?php foreach ($profileDetails as $label => $value): ?>
                <div>
                    <dt><?= escape($label) ?></dt>
                    <dd><?= $value === null || $value === '' ? '&mdash;' : escape($value) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </form>
</dialog>
