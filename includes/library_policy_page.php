<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

[$returnPath, $returnLabel] = match ($_SESSION['role'] ?? '') {
    'Admin' => ['admin/dashboard.php', 'Back to Admin Dashboard'],
    'Student' => ['student/dashboard.php', 'Back to Student Dashboard'],
    default => $fromRegistration
        ? ['auth/register.php', 'Back to Registration']
        : ['auth/login.php', 'Back to Login'],
};
$libraryAssetPath = 'assets/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($policyTitle) ?> | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/library_styles.php'; ?>
</head>
<body class="library-theme">
<div class="container py-3 py-md-4 library-policy">
    <header class="library-topbar flex-wrap">
        <div class="library-topbar-title">
            <small>Visayas State University Isabel</small>
            <strong>VSU QRLibrary</strong>
        </div>
        <a class="btn btn-outline-primary btn-sm" href="<?= escape($returnPath) ?>"><?= escape($returnLabel) ?></a>
    </header>

    <main class="py-4 py-md-5" aria-labelledby="policy-title">
        <h1 class="fw-bold mb-4" id="policy-title"><?= escape($policyTitle) ?></h1>
        <div class="row g-4">
            <div class="col-lg-4">
                <nav class="card library-policy-toc p-3 p-md-4" aria-labelledby="policy-contents">
                    <h2 class="h5" id="policy-contents">On this page</h2>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($policySections as $id => [$heading]): ?>
                            <li><a href="#<?= escape($id) ?>"><?= escape($heading) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            </div>
            <article class="col-lg-8">
                <div class="card p-3 p-sm-4">
                    <?php foreach ($policySections as $id => [$heading, $paragraphs]): ?>
                        <section class="library-policy-section" id="<?= escape($id) ?>" tabindex="-1">
                            <h2 class="h4"><?= escape($heading) ?></h2>
                            <?php foreach ($paragraphs as $paragraph): ?>
                                <p><?= escape($paragraph) ?></p>
                            <?php endforeach; ?>
                            <?php foreach ($policyReferences[$id] ?? [] as $label => $href): ?>
                                <p><a href="<?= escape($href) ?>"><?= escape($label) ?></a></p>
                            <?php endforeach; ?>
                        </section>
                    <?php endforeach; ?>
                </div>
            </article>
        </div>
    </main>

    <footer class="library-policy-footer small text-body-secondary">
        <span>&copy; <?= date('Y') ?> Visayas State University Isabel</span>
        <a href="<?= escape($relatedPolicyPath) ?>"><?= escape($relatedPolicyTitle) ?></a>
    </footer>
</div>
</body>
</html>
