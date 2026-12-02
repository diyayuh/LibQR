<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

$copy = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $qrCode = trim($_POST['qr_code'] ?? '');

    if ($qrCode === '' || strlen($qrCode) > 255) {
        $error = 'Invalid QR code. Please scan again.';
    } else {

        $stmt = $pdo->prepare(
            "SELECT
                bc.copy_id,
                bc.accession_number,
                bc.qr_code,
                bc.status,
                b.title,
                b.author,
                b.publisher,
                b.publication_year,
                c.category_name
             FROM book_copies bc
             INNER JOIN books b ON bc.book_id = b.book_id
             LEFT JOIN categories c ON b.category_id = c.category_id
             WHERE bc.qr_code = ?
             LIMIT 1"
        );

        $stmt->execute([$qrCode]);
        $copy = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$copy) {
            $error = 'No matching book copy found in the library database.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>QR Scanner | LibQR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <script src="https://unpkg.com/html5-qrcode"></script>

    <style>
        #reader {
            width: 100%;
            max-width: 500px;
            margin: auto;
        }

        .scanner-card {
            max-width: 650px;
            margin: auto;
        }
    </style>
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>QR Code Scanner</h2>
            <p class="text-muted mb-0">
                Scan a physical book's QR code to view its information.
            </p>
        </div>

        <a href="dashboard.php" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>

    </div>


    <div class="card shadow-sm scanner-card mb-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Scan Book QR Code</h5>
        </div>

        <div class="card-body">

            <div id="reader"></div>

            <div class="text-center mt-3">

                <button type="button"
                        id="startButton"
                        class="btn btn-primary">
                    Start Camera
                </button>

                <button type="button"
                        id="stopButton"
                        class="btn btn-danger"
                        disabled>
                    Stop Camera
                </button>

            </div>

            <p class="text-muted text-center small mt-3 mb-0">
                Allow camera access when prompted. Position the QR code
                inside the scanning frame.
            </p>

            <div id="scannerMessage" class="mt-3 text-center"></div>

        </div>
    </div>


    <!-- MANUAL QR INPUT -->

    <div class="card shadow-sm scanner-card mb-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Manual QR Identifier Entry</h5>
        </div>

        <div class="card-body">

            <form method="POST" id="qrForm">

                <div class="mb-3">

                    <label class="form-label">
                        QR Identifier
                    </label>

                    <input type="text"
                           name="qr_code"
                           id="qrInput"
                           class="form-control"
                           placeholder="Enter or scan QR identifier"
                           maxlength="255"
                           required>

                </div>

                <button type="submit" class="btn btn-success">
                    Search Book Copy
                </button>

            </form>

        </div>
    </div>


    <!-- ERROR MESSAGE -->

    <?php if ($error): ?>

        <div class="alert alert-danger scanner-card">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>


    <!-- SCANNED BOOK INFORMATION -->

    <?php if ($copy): ?>

        <div class="card shadow-sm scanner-card">

            <div class="card-header bg-white">
                <h5 class="mb-0">Book Copy Information</h5>
            </div>

            <div class="card-body">

                <h4 class="mb-3">
                    <?= htmlspecialchars($copy['title'], ENT_QUOTES, 'UTF-8') ?>
                </h4>

                <table class="table table-bordered">

                    <tr>
                        <th>Copy ID</th>
                        <td><?= (int) $copy['copy_id'] ?></td>
                    </tr>

                    <tr>
                        <th>Accession Number</th>
                        <td>
                            <?= htmlspecialchars($copy['accession_number'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Author</th>
                        <td>
                            <?= htmlspecialchars($copy['author'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Publisher</th>
                        <td>
                            <?= htmlspecialchars($copy['publisher'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Publication Year</th>
                        <td>
                            <?= htmlspecialchars((string) ($copy['publication_year'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        </td>
                    </tr>

                    <tr>
                        <th>Category</th>
                        <td>
                            <?= htmlspecialchars($copy['category_name'] ?? 'Uncategorized', ENT_QUOTES, 'UTF-8') ?>
                        </td>
                    </tr>

                    <tr>
                        <th>QR Identifier</th>
                        <td>
                            <small>
                                <?= htmlspecialchars($copy['qr_code'], ENT_QUOTES, 'UTF-8') ?>
                            </small>
                        </td>
                    </tr>

                    <tr>
                        <th>Availability</th>
                        <td>

                            <?php if ($copy['status'] === 'Available'): ?>

                                <span class="badge bg-success">
                                    Available
                                </span>

                            <?php else: ?>

                                <span class="badge bg-warning text-dark">
                                    <?= htmlspecialchars($copy['status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>

                            <?php endif; ?>

                        </td>
                    </tr>

                </table>

                <a href="scan_qr.php" class="btn btn-outline-primary">
                    Scan Another Book
                </a>

            </div>
        </div>

    <?php endif; ?>

</div>


<script>
let html5QrCode = null;
let isScanning = false;

const startButton = document.getElementById('startButton');
const stopButton = document.getElementById('stopButton');
const scannerMessage = document.getElementById('scannerMessage');
const qrInput = document.getElementById('qrInput');

function showMessage(message, type = 'info') {
    scannerMessage.innerHTML = '';

    const alert = document.createElement('div');
    alert.className = 'alert alert-' + type + ' mb-0';
    alert.textContent = message;

    scannerMessage.appendChild(alert);
}

async function stopScanner() {
    if (html5QrCode && isScanning) {
        try {
            await html5QrCode.stop();
            isScanning = false;
        } catch (error) {
            console.error(error);
        }
    }

    startButton.disabled = false;
    stopButton.disabled = true;
}

async function startScanner() {

    if (isScanning) {
        return;
    }

    if (!window.Html5Qrcode) {
        showMessage(
            'QR scanning library could not be loaded. Check your internet connection.',
            'danger'
        );
        return;
    }

    startButton.disabled = true;
    showMessage('Starting camera...', 'info');

    try {

        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode('reader');
        }

        await html5QrCode.start(
            { facingMode: 'environment' },
            {
                fps: 10,
                qrbox: {
                    width: 250,
                    height: 250
                }
            },

            async function(decodedText) {

                qrInput.value = decodedText;

                showMessage('QR code detected! Searching for book...', 'success');

                await stopScanner();

                document.getElementById('qrForm').submit();

            },

            function() {
                // Ignore unsuccessful frame scans.
            }

        );

        isScanning = true;
        startButton.disabled = true;
        stopButton.disabled = false;

        showMessage('Camera is active. Point it at a book QR code.', 'success');

    } catch (error) {

        console.error(error);

        startButton.disabled = false;
        stopButton.disabled = true;

        showMessage(
            'Unable to access the camera. Check browser permissions and camera availability.',
            'danger'
        );
    }
}

startButton.addEventListener('click', startScanner);

stopButton.addEventListener('click', async function() {

    await stopScanner();

    showMessage('Camera stopped.', 'secondary');

});
</script>

</body>
</html>
