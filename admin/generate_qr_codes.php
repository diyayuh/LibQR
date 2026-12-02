
<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;

// Admin-only access
if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // Verify CSRF token
        verifyCSRFToken($_POST['csrf_token'] ?? '');

        // QR Code storage directory
        $qrDirectory = __DIR__ . '/../uploads/qr_codes/';

        if (!is_dir($qrDirectory)) {
            throw new RuntimeException('QR Code folder does not exist.');
        }

        if (!is_writable($qrDirectory)) {
            throw new RuntimeException('QR Code folder is not writable.');
        }

        // Get all book copies with existing QR code values
        $stmt = $pdo->query(
            "SELECT copy_id, qr_code
             FROM book_copies
             WHERE qr_code IS NOT NULL
             AND qr_code <> ''
             ORDER BY copy_id ASC"
        );

        $copies = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $generated = 0;
        $skipped = 0;

        foreach ($copies as $copy) {

            $copyId = (int) $copy['copy_id'];
            $qrValue = $copy['qr_code'];

            // Unique image filename for each physical book copy
            $fileName = 'copy_' . $copyId . '.png';
            $filePath = $qrDirectory . $fileName;

            // Skip QR images that already exist
            if (file_exists($filePath)) {
                $skipped++;
                continue;
            }

            // Generate QR Code image
            $result = Builder::create()
                ->writer(new PngWriter())
                ->data($qrValue)
                ->encoding(new Encoding('UTF-8'))
                ->errorCorrectionLevel(ErrorCorrectionLevel::High)
                ->size(300)
                ->margin(10)
                ->build();

            // Save QR Code image
            $result->saveToFile($filePath);

            $generated++;
        }

        $message = "$generated QR Code(s) generated successfully. "
                 . "$skipped existing QR Code(s) skipped.";

    } catch (Throwable $e) {

        $error = $e->getMessage();

    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Generate QR Codes | LibQR</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="card shadow-sm mx-auto" style="max-width: 650px;">

        <div class="card-body p-4">

            <h3 class="mb-3">
                Generate Book Copy QR Codes
            </h3>

            <p class="text-muted">
                Generate QR code images for all registered physical
                book copies that have an existing QR code value.
            </p>

            <?php if ($message): ?>

                <div class="alert alert-success">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(generateCSRFToken(), ENT_QUOTES, 'UTF-8') ?>"
                >

                <button type="submit" class="btn btn-primary">
                    Generate QR Codes
                </button>

                <a href="book_copies.php" class="btn btn-outline-secondary">
                    Back to Book Copies
                </a>

            </form>

        </div>

    </div>

</div>

</body>
</html>
