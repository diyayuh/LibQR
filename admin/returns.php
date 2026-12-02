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

$message = '';
$messageType = 'success';

// Process book return
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die('Invalid security token. Please refresh the page and try again.');
    }

    $borrowingId = filter_input(INPUT_POST, 'borrowing_id', FILTER_VALIDATE_INT);
    $remarks = trim($_POST['remarks'] ?? '');

    if (!$borrowingId) {
        $message = 'Invalid borrowing record.';
        $messageType = 'danger';
    } elseif (strlen($remarks) > 500) {
        $message = 'Remarks must not exceed 500 characters.';
        $messageType = 'danger';
    } else {
        try {
            $pdo->beginTransaction();

            // Lock the borrowing record to prevent duplicate processing
            $stmt = $pdo->prepare("
                SELECT borrowing_id, copy_id, status
                FROM borrowings
                WHERE borrowing_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$borrowingId]);
            $borrowing = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$borrowing || $borrowing['status'] !== 'Borrowed') {
                throw new Exception('This borrowing record is not available for return.');
            }

            // Check whether a return record already exists
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM returns
                WHERE borrowing_id = ?
            ");
            $stmt->execute([$borrowingId]);

            if ($stmt->fetchColumn() > 0) {
                throw new Exception('This book has already been returned.');
            }

            // Record the return
            $stmt = $pdo->prepare("
                INSERT INTO returns (
                    borrowing_id,
                    processed_by,
                    return_date,
                    remarks
                )
                VALUES (?, ?, NOW(), ?)
            ");

            $stmt->execute([
                $borrowingId,
                $_SESSION['user_id'],
                $remarks
            ]);

            // Update borrowing status
            $stmt = $pdo->prepare("
                UPDATE borrowings
                SET status = 'Returned'
                WHERE borrowing_id = ?
            ");
            $stmt->execute([$borrowingId]);

            // Make the physical book copy available again
            $stmt = $pdo->prepare("
                UPDATE book_copies
                SET status = 'Available'
                WHERE copy_id = ?
            ");
            $stmt->execute([$borrowing['copy_id']]);

            $pdo->commit();

            header('Location: returns.php?returned=1');
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e->getMessage();
            $messageType = 'danger';

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = 'An unexpected error occurred while processing the return.';
            $messageType = 'danger';
        }
    }
}

if (isset($_GET['returned'])) {
    $message = 'Book return processed successfully. The book is now available.';
    $messageType = 'success';
}

// Get all currently borrowed books that have not been returned
$stmt = $pdo->query("
    SELECT
        b.borrowing_id,
        b.borrow_date,
        b.due_date,
        s.school_id,
        s.first_name,
        s.last_name,
        bk.title,
        bk.author,
        bc.accession_number
    FROM borrowings b
    INNER JOIN students s
        ON b.student_id = s.student_id
    INNER JOIN book_copies bc
        ON b.copy_id = bc.copy_id
    INNER JOIN books bk
        ON bc.book_id = bk.book_id
    WHERE b.status = 'Borrowed'
    AND NOT EXISTS (
        SELECT 1
        FROM returns r
        WHERE r.borrowing_id = b.borrowing_id
    )
    ORDER BY b.due_date ASC, b.borrowing_id DESC
");

$borrowings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Return Management | LibQR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-4">
    <a class="navbar-brand fw-bold" href="dashboard.php">LibQR Admin</a>

    <div>
        <span class="text-white me-3">
            <?= e($_SESSION['username']) ?>
        </span>

        <a href="/vsuQrLib/logout.php" class="btn btn-light btn-sm">
            Logout
        </a>
    </div>
</nav>

<div class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold">Return Management</h2>
        <p class="text-muted">
            Manage currently borrowed books and process their returns.
        </p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= e($messageType) ?> alert-dismissible fade show">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Currently Borrowed Books</h5>

                <span class="badge bg-primary">
                    <?= count($borrowings) ?> Record(s)
                </span>
            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Student</th>
                            <th>School ID</th>
                            <th>Book Title</th>
                            <th>Accession Number</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($borrowings): ?>

                        <?php foreach ($borrowings as $record): ?>

                            <?php
                            $isOverdue = $record['due_date'] < date('Y-m-d');
                            ?>

                            <tr>
                                <td>
                                    <?= e($record['first_name'] . ' ' . $record['last_name']) ?>
                                </td>

                                <td><?= e($record['school_id']) ?></td>

                                <td>
                                    <strong><?= e($record['title']) ?></strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= e($record['author']) ?>
                                    </small>
                                </td>

                                <td><?= e($record['accession_number']) ?></td>

                                <td><?= e($record['borrow_date']) ?></td>

                                <td><?= e($record['due_date']) ?></td>

                                <td>
                                    <?php if ($isOverdue): ?>
                                        <span class="badge bg-danger">Overdue</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Borrowed</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="btn btn-success btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#returnModal"
                                        data-id="<?= (int) $record['borrowing_id'] ?>"
                                        data-title="<?= e($record['title']) ?>"
                                        data-student="<?= e($record['first_name'] . ' ' . $record['last_name']) ?>"
                                    >
                                        Process Return
                                    </button>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No currently borrowed books.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </div>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary mt-3">
        Back to Dashboard
    </a>

</div>

<!-- Return Confirmation Modal -->
<div class="modal fade" id="returnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">

        <div class="modal-content">

            <form method="POST" action="returns.php">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Process Book Return</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <p class="mb-1">
                        <strong>Student:</strong>
                        <span id="modalStudent"></span>
                    </p>

                    <p>
                        <strong>Book:</strong>
                        <span id="modalTitle"></span>
                    </p>

                    <input type="hidden" name="borrowing_id" id="modalBorrowingId">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(generateCSRFToken()) ?>"
                    >

                    <label for="remarks" class="form-label">
                        Remarks (Optional)
                    </label>

                    <textarea
                        name="remarks"
                        id="remarks"
                        class="form-control"
                        rows="3"
                        maxlength="500"
                        placeholder="Enter return remarks, if any..."
                    ></textarea>

                    <div class="alert alert-warning mt-3 mb-0">
                        Are you sure you want to process this book return?
                        The book copy will become available again.
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-success">
                        Confirm Return
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const returnModal = document.getElementById('returnModal');

returnModal.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;

    document.getElementById('modalBorrowingId').value =
        button.getAttribute('data-id');

    document.getElementById('modalTitle').textContent =
        button.getAttribute('data-title');

    document.getElementById('modalStudent').textContent =
        button.getAttribute('data-student');
});
</script>

</body>
</html>