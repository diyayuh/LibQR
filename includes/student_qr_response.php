<?php
if ($view === 'dialog') {
    header('X-Student-Dialog: 1');
}
try {
    $identity = studentQrIdentity($pdo, $userId);
    if (!$identity) {
        http_response_code(404);
        exit('Your Student QR is unavailable. Contact the library.');
    }
    $payload = studentQrPayload($identity, $userId);
    if ($view === 'image' || $view === 'download') {
        $png = buildLibraryQr($payload, 1024, 128)->getString();
        header('Content-Type: image/png');
        header('X-Content-Type-Options: nosniff');
        if ($view === 'download') {
            header('Content-Disposition: attachment; filename="VSU_QRLibrary_Student_QR.png"');
        }
        echo $png;
        exit;
    }
} catch (Throwable $error) {
    error_log('Student QR display failed (code ' . $error->getCode() . ').');
    http_response_code(503);
    exit('Your Student QR is unavailable. Please try again later.');
}
if ($view === 'dialog'):
?>
    <section class="text-center">
        <p class="fw-semibold mb-0"><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></p>
        <p class="text-body-secondary mb-2">Student ID <?= escape($student['school_id']) ?></p>
        <img class="img-fluid rounded d-block mx-auto mb-3" src="<?= escape($qrImageUrl) ?>"
             width="280" height="280" alt="Student Identification QR code">
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a class="btn btn-outline-primary" href="<?= escape($qrImageUrl . '&view=download') ?>">Download QR</a>
            <a class="btn btn-outline-primary" href="<?= escape($qrImageUrl . '&view=print') ?>"
               target="_blank" rel="noopener">Print QR</a>
        </div>
    </section>
<?php return; endif; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Student QR | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <style>
        .student-qr-print { max-width: 30rem; margin: 1.5rem auto; text-align: center; }
        .student-qr-print img { width: 60mm; max-width: 100%; height: auto; }
        @media print {
            body.library-theme { color: #000; background: #fff; }
            body.library-theme::before, .student-qr-print button { display: none; }
            .student-qr-print { margin: 0 auto; break-inside: avoid; }
        }
    </style>
</head>
<body class="library-theme">
    <main class="container student-qr-print">
        <h1 class="h4">VSU QRLibrary</h1>
        <p class="fw-semibold mb-0"><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></p>
        <p class="mb-0">Student ID <?= escape($student['school_id']) ?></p>
        <img class="d-block mx-auto my-3" src="<?= escape($qrImageUrl) ?>" width="280" height="280"
             alt="Your Student Identification QR code">
        <button type="button" class="btn btn-primary" onclick="window.print()">Print QR</button>
    </main>
</body>
</html>
