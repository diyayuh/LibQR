<dialog class="admin-account-dialog admin-logout-dialog" id="account-logout"
        aria-labelledby="account-logout-heading" aria-describedby="account-logout-message">
    <div class="admin-account-dialog-content">
        <span class="admin-logout-icon" aria-hidden="true">
            <svg class="library-icon"><use href="../assets/lucide.svg#log-out"></use></svg>
        </span>
        <h2 class="h5 mb-2" id="account-logout-heading">Log out of LibRA?</h2>
        <p id="account-logout-message">Are you sure you want to end your current session?</p>
        <form method="dialog" class="d-flex flex-wrap justify-content-center gap-2">
            <button class="btn btn-outline-secondary" type="submit" autofocus>Cancel</button>
            <a class="btn btn-danger admin-logout-confirm" href="../actions/logout.php">Confirm Logout</a>
        </form>
    </div>
</dialog>
