<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

$message = '';
$error = '';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Fetch books for dropdown
$bookStmt = $pdo->query(
    "SELECT book_id, title, author
     FROM books
     ORDER BY title ASC"
);
$books = $bookStmt->fetchAll(PDO::FETCH_ASSOC);

// Add physical book copies
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';

    } else {
        $bookId = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if (!$bookId || !$quantity || $quantity < 1 || $quantity > 100) {
            $error = 'Please select a valid book and enter a quantity from 1 to 100.';

        } else {
            $checkBook = $pdo->prepare(
                "SELECT book_id FROM books WHERE book_id = ?"
            );
            $checkBook->execute([$bookId]);

            if (!$checkBook->fetch()) {
                $error = 'Selected book does not exist.';

            } else {
                try {
                    $pdo->beginTransaction();

                    $prefix = 'BK-' . str_pad($bookId, 4, '0', STR_PAD_LEFT);

                    $lastStmt = $pdo->prepare(
                        "SELECT accession_number
                         FROM book_copies
                         WHERE accession_number LIKE ?
                         ORDER BY copy_id DESC
                         LIMIT 1"
                    );

                    $lastStmt->execute([$prefix . '-%']);
                    $lastAccession = $lastStmt->fetchColumn();

                    $nextNumber = 1;

                    if ($lastAccession) {
                        $parts = explode('-', $lastAccession);
                        $nextNumber = ((int) end($parts)) + 1;
                    }

                    $insert = $pdo->prepare(
                        "INSERT INTO book_copies
                         (book_id, accession_number, qr_code, status)
                         VALUES (?, ?, ?, 'Available')"
                    );

                    for ($i = 0; $i < $quantity; $i++) {

                        $accession = $prefix . '-' .
                            str_pad($nextNumber + $i, 4, '0', STR_PAD_LEFT);

                        // Generate a unique QR identifier
                        $qrCode = bin2hex(random_bytes(16));

                        $insert->execute([
                            $bookId,
                            $accession,
                            $qrCode
                        ]);
                    }

                    $pdo->commit();

                    header('Location: book_copies.php?added=' . $quantity);
                    exit;

                } catch (Throwable $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    $error = 'Unable to add copies. Please try again.';
                }
            }
        }
    }
}

// Success message
if (isset($_GET['added'])) {
    $message = (int) $_GET['added'] .
        ' book copy/copies added successfully!';
}

// Fetch all physical copies
$copyStmt = $pdo->query(
    "SELECT
        bc.copy_id,
        bc.accession_number,
        bc.qr_code,
        bc.status,
        b.title
     FROM book_copies bc
     INNER JOIN books b ON bc.book_id = b.book_id
     ORDER BY bc.copy_id DESC"
);

$copies = $copyStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Book Copies | LibQR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        .qr-image {
            width: 90px;
            height: 90px;
            object-fit: contain;
            background: white;
            padding: 5px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }

        .qr-missing {
            width: 90px;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            border: 1px dashed #adb5bd;
            border-radius: 5px;
            font-size: 12px;
            color: #6c757d;
            text-align: center;
        }
    </style>
</head>

<body class="bg-light">

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>Book Copies Management</h2>
            <p class="text-muted mb-0">
                Manage physical book copies and their unique QR codes.
            </p>
        </div>

        <a href="dashboard.php" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>


    <!-- ADD PHYSICAL BOOK COPIES -->

    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Add Physical Book Copies</h5>
        </div>

        <div class="card-body">

            <?php if (count($books) > 0): ?>

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(generateCSRFToken()) ?>">

                    <div class="mb-3">

                        <label class="form-label">Select Book</label>

                        <select name="book_id" class="form-select" required>

                            <option value="">Choose a book</option>

                            <?php foreach ($books as $book): ?>

                                <option value="<?= (int) $book['book_id'] ?>">
                                    <?= e($book['title']) ?>
                                    — <?= e($book['author']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">Number of Copies</label>

                        <input type="number"
                               name="quantity"
                               class="form-control"
                               min="1"
                               max="100"
                               value="1"
                               required>

                        <small class="text-muted">
                            You can add up to 100 copies at a time.
                        </small>

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Add Copies
                    </button>

                </form>

            <?php else: ?>

                <div class="alert alert-warning mb-0">
                    No books found. Add a book first before registering physical copies.
                </div>

            <?php endif; ?>

        </div>
    </div>


    <!-- REGISTERED BOOK COPIES -->

    <div class="card shadow-sm">

        <div class="card-header bg-white">
            <h5 class="mb-0">Registered Book Copies</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>Copy ID</th>
                            <th>Book Title</th>
                            <th>Accession Number</th>
                            <th>QR Code</th>
                            <th>QR Identifier</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($copies) > 0): ?>

                            <?php foreach ($copies as $copy): ?>

                                <?php
                                    $qrFile = 'copy_' . (int) $copy['copy_id'] . '.png';

                                    $qrPath = __DIR__ . '/../uploads/qr_codes/' . $qrFile;

                                    $qrImage = '../uploads/qr_codes/' . $qrFile;

                                    $qrExists = file_exists($qrPath);
                                ?>

                                <tr>

                                    <td>
                                        <?= (int) $copy['copy_id'] ?>
                                    </td>

                                    <td>
                                        <?= e($copy['title']) ?>
                                    </td>

                                    <td>
                                        <?= e($copy['accession_number']) ?>
                                    </td>

                                    <td>

                                        <?php if ($qrExists): ?>

                                            <img src="<?= e($qrImage) ?>"
                                                 class="qr-image"
                                                 alt="QR Code">

                                        <?php else: ?>

                                            <div class="qr-missing">
                                                QR not generated
                                            </div>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <small>
                                            <?= e($copy['qr_code']) ?>
                                        </small>
                                    </td>

                                    <td>

                                        <?php if ($copy['status'] === 'Available'): ?>

                                            <span class="badge bg-success">
                                                Available
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-warning text-dark">
                                                <?= e($copy['status']) ?>
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($qrExists): ?>

                                            <button type="button"
                                                    class="btn btn-sm btn-primary"
                                                    onclick='printQR(
                                                        <?= json_encode($qrImage) ?>,
                                                        <?= json_encode($copy['title']) ?>,
                                                        <?= json_encode($copy['accession_number']) ?>
                                                    )'>

                                                Print QR

                                            </button>

                                        <?php else: ?>

                                            <span class="text-muted small">
                                                Not available
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7"
                                    class="text-center text-muted">

                                    No physical copies registered yet.

                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>


<script>
function printQR(image, title, accession) {

    const printWindow = window.open('', '_blank', 'width=500,height=600');

    if (!printWindow) {
        alert('Please allow pop-ups to print QR codes.');
        return;
    }

    const safeTitle = String(title)
        .replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);

    const safeAccession = String(accession)
        .replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);

    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>LibQR - QR Label</title>

            <style>
                body {
                    font-family: Arial, sans-serif;
                    text-align: center;
                    padding: 30px;
                }

                .label {
                    width: 280px;
                    margin: auto;
                    padding: 20px;
                    border: 1px solid #ccc;
                }

                img {
                    width: 180px;
                    height: 180px;
                    object-fit: contain;
                }

                h3 {
                    font-size: 16px;
                    margin: 10px 0;
                }

                p {
                    font-size: 13px;
                    margin: 5px 0;
                }

                @media print {
                    body {
                        padding: 0;
                    }

                    .label {
                        border: 1px solid #000;
                    }
                }
            </style>
        </head>

        <body>

            <div class="label">

                <h3>LibQR Library</h3>

                <img src="${image}" alt="Book QR Code">

                <h3>${safeTitle}</h3>

                <p><strong>Accession Number:</strong></p>

                <p>${safeAccession}</p>

            </div>

            <script>
                window.onload = function() {
                    window.print();
                };
            <\/script>

        </body>
        </html>
    `);

    printWindow.document.close();
}
</script>

</body>
</html>
