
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


    <style>
        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;

            font-family: -apple-system, BlinkMacSystemFont,
                "SF Pro Display", "SF Pro Text",
                "Helvetica Neue", Arial, sans-serif;

        }

        /* CENTERED LAYOUT */

        .login-wrapper {
            min-height: 100vh;
            width: 100%;

            display: flex;
            justify-content: center;
            align-items: center;

            padding: 35px 20px;
        }

        /* GLASS LOGIN CARD */

        .login-card {
            width: 100%;
            max-width: 430px;

            padding: 40px 38px;

            background: linear-gradient(
                145deg,
                rgba(255, 255, 255, 0.24),
                rgba(20, 120, 90, 0.20),
                rgba(218, 174, 65, 0.16)
            );

            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);

            border: 1px solid rgba(255, 255, 255, 0.38);
            border-radius: 28px;

            box-shadow:
                0 25px 70px rgba(0, 0, 0, 0.30),
                inset 0 1px 1px rgba(255, 255, 255, 0.35);

            animation: fadeIn 0.8s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(25px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* LOGO AREA */

        .logo-container {
            text-align: center;
            margin: 0 auto 20px;

            width: 190px;
            height: 115px;

            display: flex;
            justify-content: center;
            align-items: center;

            background: linear-gradient(
                135deg,
                rgba(255, 255, 255, 0.95),
                rgba(183, 235, 220, 0.90),
                rgba(255, 220, 130, 0.85)
            );

            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 22px;

            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.16);
        }

        .system-logo {
            width: 165px;
            height: 100px;
            object-fit: contain;
        }

        /* SYSTEM TITLE AND TAGLINE */

        .system-title {
            color: #ffffff;
            font-size: 29px;
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 8px;

            text-shadow:
                0 2px 8px rgba(0, 0, 0, 0.35),
                0 0 18px rgba(255, 255, 255, 0.15);
        }

        .system-tagline {
            color: rgba(255, 255, 255, 0.90);
            font-size: 13px;
            font-weight: 400;
            letter-spacing: 0.3px;
            margin-bottom: 30px;

            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.20);
        }

        /* INPUT LABELS */

        .form-label {
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;

            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.20);
        }

        .required-star {
            color: #ffd45c;
            font-weight: 800;
            font-size: 15px;
            margin-left: 2px;
        }

        /* INPUT WRAPPER AND ICONS */

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);

            color: rgba(255, 255, 255, 0.82);
            font-size: 16px;

            z-index: 2;
            pointer-events: none;
        }

        /* CLEAN GLASS INPUT FIELDS */

        .form-control {
            width: 100%;
            height: 53px;

            padding: 12px 44px;

            color: #ffffff !important;
            font-size: 14px;
            font-weight: 500;

            background: rgba(255, 255, 255, 0.16) !important;

            border: 1px solid rgba(255, 255, 255, 0.38);
            border-radius: 14px;

            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);

            box-shadow:
                inset 0 1px 3px rgba(255, 255, 255, 0.08);

            transition: all 0.25s ease;
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.68);
            font-weight: 400;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.23) !important;

            border-color: #f2d477;

            box-shadow:
                0 0 0 3px rgba(242, 212, 119, 0.17);

            outline: none;
        }

        /* PASSWORD SHOW/HIDE BUTTON */

        .password-toggle {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);

            border: none;
            background: transparent;

            color: rgba(255, 255, 255, 0.85);

            cursor: pointer;
            z-index: 3;

            padding: 6px;
            font-size: 17px;

            transition: color 0.2s ease;
        }

        .password-toggle:hover {
            color: #ffd45c;
        }

        .password-toggle:focus-visible {
            outline: 2px solid #ffd45c;
            border-radius: 6px;
        }

        /* LOGIN BUTTON */

        .login-btn {
            height: 52px;

            border: none;
            border-radius: 13px;

            color: #ffffff;
            font-size: 14px;
            font-weight: 700;

            background: linear-gradient(
                110deg,
                #087b60,
                #26a6a3,
                #e7b940
            );

            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.20);

            transition: all 0.3s ease;
        }

        .login-btn:hover {
            color: #ffffff;
            transform: translateY(-2px);

            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28);

            filter: brightness(1.08);
        }

        .login-btn:active {
            transform: scale(0.98);
        }

        /* REGISTRATION */

        .divider {
            border-color: rgba(255, 255, 255, 0.30);
            margin: 27px 0 22px;
        }

        .register-text {
            color: rgba(255, 255, 255, 0.88);
            font-size: 13px;
            margin-bottom: 12px;
        }

        .register-btn {
            height: 48px;

            display: flex;
            justify-content: center;
            align-items: center;

            border-radius: 13px;
            border: 1px solid rgba(255, 255, 255, 0.65);

            color: #ffffff;
            font-size: 13px;
            font-weight: 600;

            background: rgba(255, 255, 255, 0.10);

            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);

            transition: all 0.3s ease;
        }

        .register-btn:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.24);
            border-color: #e8c34e;
            transform: translateY(-2px);
        }

        /* FOOTER */

        .login-footer {
            margin-top: 25px;
            text-align: center;

            color: rgba(255, 255, 255, 0.88);

            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.5px;

            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.20);
        }

        /* ERROR MESSAGE */

        .alert {
            border-radius: 12px;
            font-size: 13px;
        }

        /* RESPONSIVE DESIGN */

        @media (max-width: 576px) {
            .login-wrapper {
                padding: 22px 18px;
            }

            .login-card {
                padding: 32px 24px;
                border-radius: 23px;
            }

            .system-title {
                font-size: 24px;
            }

            .system-logo {
                width: 140px;
                height: 95px;
            }

            body {
                background-attachment: scroll;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .login-card {
                animation: none;
            }

            .login-btn,
            .register-btn,
            .form-control {
                transition: none;
            }
        }
    </style>
    <link rel="stylesheet" href="../assets/library-theme.css">
</head>

<body class="library-theme">

<div class="login-wrapper">

    <div class="login-card">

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

    password.type = isHidden ? 'text' : 'password';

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
