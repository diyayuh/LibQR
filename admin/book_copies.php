<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/book_creation.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/book_copy_query.php';

$method = $_SERVER['REQUEST_METHOD'];
$view = $_GET['view'] ?? '';
if (!in_array($view, ['', 'rows', 'print'], true)) {
    http_response_code(404);
    exit;
}
if (!in_array($method, ['GET', 'POST'], true) || ($view === 'print' && $method !== 'POST')
    || ($view === 'rows' && $method !== 'GET')) {
    header('Allow: ' . match ($view) {'print' => 'POST', 'rows' => 'GET', default => 'GET, POST'});
    http_response_code(405);
    exit;
}
if ($method === 'POST' && !verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid security token. Refresh the page and try again.');
}
require_once __DIR__ . '/../config/database.php';

$statuses = ['Available', 'Borrowed'];
$printStatuses = ['Available', 'Borrowed'];
if ($view === 'print') {
    $printRecords = [];
    $missingRecords = 0;
    $printError = '';
    try {
        [$printRecords, $missingRecords] = bookCopyPrintRecords($pdo, $_POST, $printStatuses);
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $printError = $exception->getMessage();
    } catch (PDOException $exception) {
        http_response_code(500);
        error_log('Book QR preview failed (code ' . $exception->getCode() . ').');
        $printError = 'Unable to load these QR labels. Please try again.';
    }
    require __DIR__ . '/../includes/book_copy_print.php';
    exit;
}
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
if (!preg_match('//u', $search) || preg_match_all('/./us', $search) > 255) {
    $search = '';
}
$status = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$filters = array_filter(['search' => $search, 'status' => $status], static fn($value) => $value !== '');
$listUrl = 'book_copies.php' . ($filters ? '?' . http_build_query($filters) : '');
if ($view === 'rows') {
    $copies = findBookCopies($pdo, $search, $status);
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/../includes/book_copy_rows.php';
    exit;
}
$error = '';
$added = (int) ($_SESSION['book_copies_added'] ?? 0);
unset($_SESSION['book_copies_added']);

$books = $pdo->query('SELECT book_id, title, author FROM books ORDER BY title, author')->fetchAll(PDO::FETCH_ASSOC);
$selectedBook = filter_var($_POST['book_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$quantityInput = is_string($_POST['quantity'] ?? null) ? $_POST['quantity'] : '1';

if ($method === 'POST') {
    $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 100]]);
    if (!$quantity) {
        $error = 'Enter a whole number from 1 to 100.';
    } elseif (!$selectedBook || !in_array($selectedBook, array_map('intval', array_column($books, 'book_id')), true)) {
        $error = 'Select an existing book.';
    } else {
        $createdFiles = [];
        try {
            require_once __DIR__ . '/../includes/book_qr.php';
            $pdo->beginTransaction();
            createBookCopiesWithQr($pdo, $selectedBook, $quantity, __DIR__ . '/../uploads/qr_codes', $createdFiles);
            $pdo->commit();
            $_SESSION['book_copies_added'] = $quantity;
            header('Location: ' . $listUrl, true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($createdFiles) {
                removeUncommittedBookQrs($createdFiles);
            }
            error_log('Add book copies failed (code ' . $exception->getCode() . ').');
            $error = 'Unable to save the copies and their QR images. Please try again.';
        }
    }
}

$copies = findBookCopies($pdo, $search, $status);

function e($value): string
{
    return escape($value);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Book Copies | VSU QRLibrary</title>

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

        @media (width < 576px) {
            #copy-results .copy-checkbox-cell,
            #copy-results .mobile-table-header-control {
                padding-block: 0;
            }

            #copy-results .copy-checkbox-cell {
                grid-template-columns: minmax(0, 1fr);
            }

            #copy-results .copy-checkbox-cell > .mobile-table-label {
                display: none;
            }

            #copy-results .copy-checkbox-label {
                display: flex;
                align-items: center;
                gap: .65rem;
                min-height: var(--library-touch-height, 44px);
                width: 100%;
                cursor: pointer;
            }

            #copy-results .copy-checkbox-label .form-check-input {
                flex: 0 0 auto;
                width: 1.25rem;
                height: 1.25rem;
            }
        }
    </style>
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>

<body class="library-theme library-shell admin-action-buttons">

<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2>Book Copies Management</h2>
            <p class="text-muted mb-0">
                Manage physical book copies and their unique QR codes.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#print-copy-options">
                Print QR Codes
            </button>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-physical-copies">
                + Add Physical Copies
            </button>
        </div>
    </div>

    <?php if ($added > 0): ?>
        <div class="alert alert-success" role="status">
            <?= $added ?> physical <?= $added === 1 ? 'copy' : 'copies' ?> added successfully.
        </div>
    <?php endif; ?>

    <!-- REGISTERED BOOK COPIES -->

    <div class="card shadow-sm">

        <div class="card-header bg-white">
            <h5 class="mb-0">Registered Book Copies</h5>
        </div>

        <div class="card-body">

            <form method="get" action="book_copies.php" id="copy-filters" class="row g-3 align-items-end mb-3">
                <div class="col-12 col-md">
                    <label class="form-label" for="copy-search">Search book copies</label>
                    <input type="search" class="form-control" name="search" id="copy-search" maxlength="255"
                           placeholder="Book title, copy ID, accession, ISBN, or QR identifier" value="<?= e($search) ?>">
                </div>
                <div class="col-12 col-sm-auto">
                    <label class="form-label" for="copy-status">Status</label>
                    <select class="form-select" name="status" id="copy-status">
                        <option value="">All</option>
                        <?php foreach ($statuses as $option): ?>
                            <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <span id="copy-selected-count" class="text-muted" role="status">0 selected</span>
                <span id="copy-filter-message" class="text-muted" role="status"><?= count($copies) ?> matching <?= count($copies) === 1 ? 'copy' : 'copies' ?></span>
            </div>

            <div class="table-responsive" tabindex="0" role="region" aria-label="Registered book copies" id="copy-results" aria-busy="false">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th scope="col">
                                <label class="copy-checkbox-label d-flex flex-sm-column align-items-center gap-sm-1 small text-sm-center">
                                    <input type="checkbox" class="form-check-input mt-0" id="select-filtered-copies">
                                    <span>Select all matches</span>
                                </label>
                            </th>
                            <th scope="col">Copy ID</th>
                            <th scope="col">Book Title</th>
                            <th scope="col">Accession Number</th>
                            <th scope="col">QR Code</th>
                            <th scope="col">QR Identifier</th>
                            <th scope="col">Status</th>

                        </tr>

                    </thead>

                    <tbody id="copy-rows">
                        <?php require __DIR__ . '/../includes/book_copy_rows.php'; ?>
                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>


<div class="modal fade" id="add-physical-copies" data-open-on-load="<?= $error !== '' || ($_GET['add'] ?? '') === '1' ? 'true' : 'false' ?>" tabindex="-1" aria-labelledby="add-physical-copies-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="post" action="<?= e($listUrl) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="add-physical-copies-title">Add Physical Book Copies</h2>
            </div>
            <div class="modal-body">
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>
                <?php if (!$books): ?>
                    <div class="alert alert-warning">Add a book before registering physical copies.</div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label" for="copy-book">Select Book</label>
                    <select class="form-select" name="book_id" id="copy-book" required <?= !$books ? 'disabled' : '' ?>>
                        <option value="">Choose a book</option>
                        <?php foreach ($books as $book): ?>
                            <option value="<?= (int) $book['book_id'] ?>" <?= $selectedBook === (int) $book['book_id'] ? 'selected' : '' ?>>
                                <?= e($book['title'] . ' ? ' . $book['author']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="copy-quantity">Number of Copies</label>
                    <input class="form-control" type="number" name="quantity" id="copy-quantity" min="1" max="100"
                           step="1" value="<?= e($quantityInput) ?>" required aria-describedby="copy-quantity-help"
                           <?= !$books ? 'disabled' : '' ?>>
                    <div class="form-text" id="copy-quantity-help">Add 1?100 copies at a time.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" <?= !$books ? 'disabled' : '' ?>>Add Copies</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="print-copy-options" tabindex="-1" aria-labelledby="print-copy-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="print-copy-form" method="post" action="book_copies.php?view=print"
              target="_blank" rel="noopener">
            <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
            <input type="hidden" name="selected_ids" id="selected-copy-ids" value="[]">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="print-copy-title">Print QR Codes</h2>
            </div>
            <div class="modal-body">
                <fieldset>
                    <legend class="fs-6">Choose which copies to print</legend>
                    <label class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="scope" value="selected" checked>
                        <span class="form-check-label">Print Selected Copies</span>
                    </label>
                    <label class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="scope" value="all">
                        <span class="form-check-label">Print All Registered Copies</span>
                    </label>
                    <label class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="scope" value="book">
                        <span class="form-check-label">Print Copies by Book Title</span>
                    </label>
                    <label class="form-check">
                        <input class="form-check-input" type="radio" name="scope" value="status">
                        <span class="form-check-label">Print Copies by Status</span>
                    </label>
                </fieldset>
                <div class="mt-3" hidden>
                    <label class="form-label" for="print-book-id">Book title</label>
                    <select class="form-select" id="print-book-id" name="print_book_id" required disabled>
                        <option value="">Choose a title</option>
                        <?php foreach ($books as $book): ?>
                            <option value="<?= (int) $book['book_id'] ?>">
                                <?= e($book['title'] . ' ? ' . $book['author'] . ' (ID ' . $book['book_id'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mt-3" hidden>
                    <label class="form-label" for="print-copy-status">Copy status</label>
                    <select class="form-select" id="print-copy-status" name="print_status" required disabled>
                        <option value="">Choose a status</option>
                        <?php foreach ($printStatuses as $option): ?>
                            <option value="<?= e($option) ?>"><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p class="form-text mt-3 mb-0">All Registered Copies includes copies outside the current search and filters.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="preview-copy-labels" disabled>Preview labels</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/library-live-filter.js"></script>
<script src="../assets/book-copies.js"></script>
</body>
</html>
