<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = '';

$selectedStudent = $_POST['student_id'] ?? '';
$selectedCopy = $_POST['copy_id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        verifyCSRFToken($_POST['csrf_token'] ?? '');

        $student_id = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
        $copy_id = filter_input(INPUT_POST, 'copy_id', FILTER_VALIDATE_INT);
        $borrow_date = $_POST['borrow_date'] ?? '';
        $due_date = $_POST['due_date'] ?? '';

        if (!$student_id || !$copy_id || !$borrow_date || !$due_date) {
            throw new Exception('Please complete all required fields.');
        }

        $borrowDateObject = DateTime::createFromFormat('!Y-m-d', $borrow_date);
        $dueDateObject = DateTime::createFromFormat('!Y-m-d', $due_date);

        if (
            !$borrowDateObject ||
            $borrowDateObject->format('Y-m-d') !== $borrow_date ||
            !$dueDateObject ||
            $dueDateObject->format('Y-m-d') !== $due_date
        ) {
            throw new Exception('Please enter valid borrowing and due dates.');
        }

        if ($due_date < $borrow_date) {
            throw new Exception('Due date cannot be earlier than borrowing date.');
        }

        $pdo->beginTransaction();

        // Verify student account is active.
        $studentStmt = $pdo->prepare("
            SELECT s.student_id
            FROM students s
            INNER JOIN users u ON s.user_id = u.user_id
            WHERE s.student_id = ?
              AND u.role = 'Student'
              AND u.is_active = 1
            FOR UPDATE
        ");

        $studentStmt->execute([$student_id]);

        if (!$studentStmt->fetch()) {
            throw new Exception('Selected student is not active or does not exist.');
        }

        // Lock and verify the selected book copy.
        $copyStmt = $pdo->prepare("
            SELECT copy_id
            FROM book_copies
            WHERE copy_id = ?
              AND status = 'Available'
            FOR UPDATE
        ");

        $copyStmt->execute([$copy_id]);

        if (!$copyStmt->fetch()) {
            throw new Exception('This book copy is no longer available.');
        }

        // Create borrowing record.
        $insertStmt = $pdo->prepare("
            INSERT INTO borrowings
                (student_id, copy_id, processed_by, borrow_date, due_date, status)
            VALUES (?, ?, ?, ?, ?, 'Borrowed')
        ");

        $insertStmt->execute([
            $student_id,
            $copy_id,
            $_SESSION['user_id'],
            $borrow_date,
            $due_date
        ]);

        // Update physical copy status.
        $updateStmt = $pdo->prepare("
            UPDATE book_copies
            SET status = 'Borrowed'
            WHERE copy_id = ?
        ");

        $updateStmt->execute([$copy_id]);

        $pdo->commit();

        header('Location: borrowings.php?added=1');
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}

// Get active students.
$studentStmt = $pdo->query("
    SELECT s.student_id, s.school_id, s.first_name, s.last_name
    FROM students s
    INNER JOIN users u ON s.user_id = u.user_id
    WHERE u.role = 'Student'
      AND u.is_active = 1
    ORDER BY s.last_name, s.first_name
");

$students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);

// Get available book copies, including QR identifiers.
$copyStmt = $pdo->query("
    SELECT
        bc.copy_id,
        bc.accession_number,
        bc.qr_code,
        bk.title,
        bk.author
    FROM book_copies bc
    INNER JOIN books bk ON bc.book_id = bk.book_id
    WHERE bc.status = 'Available'
    ORDER BY bk.title, bc.accession_number
");

$copies = $copyStmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare available copies for JavaScript lookup.
$copyLookup = [];

foreach ($copies as $copy) {
    $copyLookup[] = [
        'copy_id' => (int) $copy['copy_id'],
        'qr_code' => $copy['qr_code'],
        'title' => $copy['title'],
        'author' => $copy['author'],
        'accession_number' => $copy['accession_number']
    ];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Record Borrowing | LibQR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <script src="https://unpkg.com/html5-qrcode"></script>

    <style>
        #qrReader {
            width: 100%;
            max-width: 450px;
            margin: auto;
        }

        .scanner-container {
            display: none;
        }
    </style>
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-4">

    <a class="navbar-brand fw-bold" href="dashboard.php">
        LibQR Admin
    </a>

    <div>
        <span class="text-white me-3">
            <?= e($_SESSION['username']) ?>
        </span>

        <a href="/vsuQrLib/logout.php"
           class="btn btn-light btn-sm">
            Logout
        </a>
    </div>

</nav>

<div class="container py-5">

    <div class="mb-4">

        <a href="borrowings.php" class="text-decoration-none">
            &larr; Back to Borrowing Management
        </a>

        <h2 class="fw-bold mt-3">
            Record New Borrowing
        </h2>

        <p class="text-muted">
            Assign an available book copy to a registered student.
        </p>

    </div>


    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <form method="POST" id="borrowingForm">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e(generateCSRFToken()) ?>"
                >


                <!-- STUDENT SELECTION -->

                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Select Student
                    </label>

                    <select name="student_id"
                            class="form-select"
                            required>

                        <option value="">
                            -- Choose Student --
                        </option>

                        <?php foreach ($students as $student): ?>

                            <option
                                value="<?= (int) $student['student_id'] ?>"
                                <?= (string) $selectedStudent === (string) $student['student_id'] ? 'selected' : '' ?>
                            >

                                <?= e($student['school_id']) ?> -
                                <?= e($student['first_name'] . ' ' . $student['last_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php if (!$students): ?>

                        <small class="text-danger">
                            No active student accounts found.
                        </small>

                    <?php endif; ?>

                </div>


                <!-- BOOK COPY SELECTION -->

                <div class="mb-3">

                    <label class="form-label fw-semibold">
                        Select Book Copy
                    </label>

                    <select name="copy_id"
                            id="copySelect"
                            class="form-select"
                            required>

                        <option value="">
                            -- Choose Available Book --
                        </option>

                        <?php foreach ($copies as $copy): ?>

                            <option
                                value="<?= (int) $copy['copy_id'] ?>"
                                <?= (string) $selectedCopy === (string) $copy['copy_id'] ? 'selected' : '' ?>
                            >

                                <?= e($copy['title']) ?> -
                                <?= e($copy['accession_number']) ?>
                                (<?= e($copy['author']) ?>)

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php if (!$copies): ?>

                        <small class="text-danger">
                            No available book copies found.
                        </small>

                    <?php endif; ?>

                </div>


                <!-- QR SCANNER BUTTON -->

                <div class="mb-4">

                    <button type="button"
                            class="btn btn-outline-primary"
                            id="showScannerButton">

                        Scan Book QR Code

                    </button>

                    <div class="scanner-container mt-3"
                         id="scannerContainer">

                        <div class="card bg-light">

                            <div class="card-body">

                                <h6 class="fw-semibold text-center">
                                    Scan Physical Book QR Code
                                </h6>

                                <div id="qrReader"></div>

                                <div class="text-center mt-3">

                                    <button type="button"
                                            id="startScannerButton"
                                            class="btn btn-primary btn-sm">

                                        Start Camera

                                    </button>

                                    <button type="button"
                                            id="stopScannerButton"
                                            class="btn btn-danger btn-sm"
                                            disabled>

                                        Stop Camera

                                    </button>

                                    <button type="button"
                                            id="closeScannerButton"
                                            class="btn btn-secondary btn-sm">

                                        Close Scanner

                                    </button>

                                </div>

                                <div id="scannerMessage"
                                     class="text-center mt-3 small">

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- SCANNED BOOK DETAILS -->

                <div id="scannedBookDetails"
                     class="alert alert-success d-none">

                    <strong>Book identified successfully!</strong>

                    <div id="scannedBookText" class="mt-2"></div>

                </div>


                <!-- BORROWING DATES -->

                <div class="row">

                    <div class="col-md-6 mb-3">

                        <label class="form-label fw-semibold">
                            Borrow Date
                        </label>

                        <input
                            type="date"
                            name="borrow_date"
                            class="form-control"
                            value="<?= e($_POST['borrow_date'] ?? date('Y-m-d')) ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6 mb-3">

                        <label class="form-label fw-semibold">
                            Due Date
                        </label>

                        <input
                            type="date"
                            name="due_date"
                            class="form-control"
                            value="<?= e($_POST['due_date'] ?? '') ?>"
                            required
                        >

                    </div>

                </div>


                <!-- FORM ACTIONS -->

                <div class="d-flex gap-2 mt-3">

                    <button
                        type="submit"
                        class="btn btn-primary"
                        <?= (!$students || !$copies) ? 'disabled' : '' ?>
                    >

                        Save Borrowing

                    </button>

                    <a href="borrowings.php"
                       class="btn btn-outline-secondary">

                        Cancel

                    </a>

                </div>

            </form>

        </div>

    </div>

</div>


<script>
const availableCopies = <?= json_encode(
    $copyLookup,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

let qrScanner = null;
let scannerRunning = false;

const scannerContainer = document.getElementById('scannerContainer');
const scannerMessage = document.getElementById('scannerMessage');
const copySelect = document.getElementById('copySelect');

const showScannerButton = document.getElementById('showScannerButton');
const startScannerButton = document.getElementById('startScannerButton');
const stopScannerButton = document.getElementById('stopScannerButton');
const closeScannerButton = document.getElementById('closeScannerButton');

const scannedBookDetails = document.getElementById('scannedBookDetails');
const scannedBookText = document.getElementById('scannedBookText');

function showScannerMessage(message, type = 'info') {

    scannerMessage.innerHTML = '';

    const alert = document.createElement('div');
    alert.className = 'alert alert-' + type + ' mb-0';
    alert.textContent = message;

    scannerMessage.appendChild(alert);
}


// Show scanner panel.
showScannerButton.addEventListener('click', function() {

    scannerContainer.style.display = 'block';

});


// Stop camera.
async function stopCamera() {

    if (qrScanner && scannerRunning) {

        try {
            await qrScanner.stop();
            scannerRunning = false;

        } catch (error) {
            console.error(error);
        }
    }

    startScannerButton.disabled = false;
    stopScannerButton.disabled = true;
}


// Start camera.
async function startCamera() {

    if (scannerRunning) {
        return;
    }

    if (!window.Html5Qrcode) {

        showScannerMessage(
            'QR scanning library could not be loaded. Check your internet connection.',
            'danger'
        );

        return;
    }

    startScannerButton.disabled = true;

    showScannerMessage('Starting camera...', 'info');

    try {

        if (!qrScanner) {
            qrScanner = new Html5Qrcode('qrReader');
        }

        await qrScanner.start(
            { facingMode: 'environment' },

            {
                fps: 10,
                qrbox: {
                    width: 250,
                    height: 250
                }
            },

            async function(decodedText) {

                await stopCamera();

                // Find scanned QR identifier in available copies.
                const matchedCopy = availableCopies.find(
                    copy => copy.qr_code === decodedText
                );

                if (!matchedCopy) {

                    showScannerMessage(
                        'Book copy not found or it is no longer available. Please scan an available copy.',
                        'danger'
                    );

                    return;
                }

                // Automatically select the matching physical copy.
                copySelect.value = matchedCopy.copy_id;

                // Display identified book information.
                scannedBookDetails.classList.remove('d-none');

                scannedBookText.textContent =
                    matchedCopy.title +
                    ' | ' +
                    matchedCopy.accession_number +
                    ' | ' +
                    matchedCopy.author;

                showScannerMessage(
                    'Book successfully identified and selected.',
                    'success'
                );

            },

            function() {
                // Ignore unsuccessful frame scans.
            }

        );

        scannerRunning = true;

        startScannerButton.disabled = true;
        stopScannerButton.disabled = false;

        showScannerMessage(
            'Camera active. Point it at the book QR code.',
            'success'
        );

    } catch (error) {

        console.error(error);

        startScannerButton.disabled = false;
        stopScannerButton.disabled = true;

        showScannerMessage(
            'Unable to access camera. Check browser permissions.',
            'danger'
        );
    }
}


// Start scanner button.
startScannerButton.addEventListener('click', startCamera);


// Stop scanner button.
stopScannerButton.addEventListener('click', async function() {

    await stopCamera();

    showScannerMessage('Camera stopped.', 'secondary');

});


// Close scanner panel.
closeScannerButton.addEventListener('click', async function() {

    await stopCamera();

    scannerContainer.style.display = 'none';

});


// Stop camera if the page is closed or refreshed.
window.addEventListener('pagehide', function() {

    if (qrScanner && scannerRunning) {
        qrScanner.stop().catch(console.error);
    }

});
</script>

</body>
</html>
