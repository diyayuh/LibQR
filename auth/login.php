<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

$error = isset($_GET['error']);
$csrfToken = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">


    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <link rel="stylesheet" href="../assets/login.css?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/login.css'), 0, 12) ?>">
</head>

<body class="library-theme login-page">

<div class="login-wrapper">

    <div class="card login-card">

        <!-- SYSTEM LOGO -->

        <div class="logo-container">
            <img
                src="/vsuQrLib/assets/images/libra-logo.png"
                alt="LibRA Logo"
                class="system-logo"
            >
        </div>

        <!-- SYSTEM NAME AND TAGLINE -->

        <div class="text-center">

            <h1 class="system-title">
                VSU QRLibrary
            </h1>

            <p class="system-tagline">
                Your Digital Library, One Scan Away.
            </p>

        </div>

        <!-- LOGIN ERROR -->

        <?php if ($error): ?>
            <div class="alert alert-danger">
                Invalid username or password, or your account is inactive.
            </div>
        <?php endif; ?>

        <!-- LOGIN FORM -->

        <form action="authenticate.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape($csrfToken) ?>"
            >

            <!-- USERNAME -->

            <div class="mb-3">

                <label class="form-label">
                    Username <span class="required-star">*</span>
                </label>

                <div class="input-wrapper">

                    <svg class="library-icon input-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#user"></use></svg>

                    <input
                        type="text"
                        name="username"
                        class="form-control"
                        placeholder="Enter your username"
                        required
                        autocomplete="username"
                    >

                </div>

            </div>

            <!-- PASSWORD -->

            <div class="mb-4">

                <label class="form-label">
                    Password <span class="required-star">*</span>
                </label>

                <div class="input-wrapper">

                    <svg class="library-icon input-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#lock"></use></svg>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Enter your password"
                        required
                        autocomplete="current-password"
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        id="passwordToggle"
                        onclick="togglePassword()"
                        aria-label="Show password"
                        aria-pressed="false"
                    >
                        <svg class="library-icon" aria-hidden="true" focusable="false" id="passwordIcon"><use href="../assets/lucide.svg#eye"></use></svg>
                    </button>

                </div>

            </div>

            <button type="submit" class="btn login-btn w-100">
                Sign In
            </button>

        </form>

        <hr class="divider">

        <!-- STUDENT REGISTRATION -->

        <div class="text-center">

            <p class="register-text">
                Don't have a student account yet?
            </p>

            <a href="register.php" class="btn register-btn w-100">
                Create Student Account
            </a>

        </div>

        <!-- UNIVERSITY FOOTER -->

        <div class="login-footer">
            Visayas State University Isabel
            <nav class="d-flex flex-wrap justify-content-center gap-3 mt-2" aria-label="Library policies">
                <?php require __DIR__ . '/../includes/library_policy_links.php'; ?>
            </nav>
        </div>

    </div>

</div>

<script>
function togglePassword() {
    const password = document.getElementById('password');
    const toggle = document.getElementById('passwordToggle');
    const icon = document.getElementById('passwordIcon');

    const isHidden = password.type === 'password';

    password.type = isH
    idden ? 'text' : 'password';

    const iconName = isHidden ? "eye-off" : "eye";
    icon.querySelector("use").setAttribute("href", "../assets/lucide.svg#" + iconName);

    toggle.setAttribute(
        'aria-label',
        isHidden ? 'Hide password' : 'Show password'
    );

    toggle.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
}
</script>

</body>
</html>
