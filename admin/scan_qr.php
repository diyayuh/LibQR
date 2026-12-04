<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/circulation.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
if ($method === 'POST' && !verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Invalid security token. Refresh the page and try again.');
}
require_once __DIR__ . '/../config/database.php';

$mode = ($_GET['mode'] ?? '') === 'return' ? 'return' : 'borrow';
$manual = $mode === 'return' && ($_GET['manual'] ?? '') === '1';
$route = 'scan_qr.php?mode=' . $mode . ($manual ? '&manual=1' : '');
$search = $manual ? circulationText($_GET['search'] ?? '', 200) : '';
$csrf = generateCSRFToken();
$success = $_SESSION['circulation_success'][$mode] ?? '';
unset($_SESSION['circulation_success'][$mode]);
$error = '';
$copy = $loan = $student = $confirmation = null;
$students = $matches = [];
$selectedStudent = 0;
$borrowDate = date('Y-m-d');
$dueDate = '';

try {
    if ($method === 'POST') {
        $action = $_POST['action'] ?? 'lookup';

        if ($action === 'confirm' || $action === 'cancel') {
            $intent = $_SESSION['circulation_intent'] ?? [];
            $nonce = $_POST['nonce'] ?? null;
            if (!is_string($nonce) || empty($intent['nonce']) || !hash_equals($intent['nonce'], $nonce)
                || $intent['mode'] !== $mode || $intent['owner'] !== (int) $_SESSION['user_id']
                || $intent['expires'] < time()) {
                throw new DomainException('This confirmation has expired or was already used. Look up the copy again.');
            }
            unset($_SESSION['circulation_intent']);
            if ($action === 'cancel') {
                header('Location: ' . $route, true, 303);
                exit;
            }

            if ($mode === 'borrow') {
                recordBorrowing($pdo, (int) $_SESSION['user_id'], $intent['student'], $intent['copy'],
                    $intent['borrow_date'], $intent['due_date']);
                $_SESSION['circulation_success'][$mode] = 'Borrowing recorded. The copy is now marked Borrowed.';
            } else {
                $remarks = $_POST['remarks'] ?? '';
                if (!is_string($remarks) || !preg_match('//u', $remarks) || preg_match_all('/./us', $remarks) > 500) {
                    throw new DomainException('Enter return remarks of at most 500 characters.');
                }
                recordReturn($pdo, (int) $_SESSION['user_id'], $intent['loan'], trim($remarks));
                $_SESSION['circulation_success'][$mode] = 'Return recorded. The copy is now Available.';
            }
            header('Location: ' . $route, true, 303);
            exit;
        }

        unset($_SESSION['circulation_intent']);
        if ($action === 'lookup' && !$manual) {
            $code = circulationText($_POST['qr_code'] ?? '', 255);
            if ($code === '') {
                throw new DomainException('Enter or scan a valid book copy QR code.');
            }
            $copy = circulationCopy($pdo, $code);
            if (!$copy) {
                throw new DomainException('No book copy matches this QR code.');
            }
            $openLoans = openCopyLoans($pdo, (int) $copy['copy_id']);
            if ($mode === 'return') {
                if (!$openLoans) {
                    throw new DomainException('This book copy has no active borrowing record.');
                }
                if (count($openLoans) !== 1 || $copy['status'] !== 'Borrowed') {
                    throw new DomainException('This copy has inconsistent loan or availability records.');
                }
                $loan = circulationRecords($pdo, ['id' => (int) $openLoans[0], 'status' => 'outstanding'], 1)[0] ?? null;
                if (!$loan) {
                    throw new DomainException('This book copy no longer has an active borrowing record.');
                }
            } elseif ($copy['status'] !== 'Available' || $openLoans) {
                throw new DomainException('This copy is currently unavailable for borrowing.');
            } else {
                $students = circulationStudents($pdo);
            }
        } elseif ($action === 'review_borrow' && $mode === 'borrow') {
            $copyId = circulationId($_POST['copy_id'] ?? null);
            $copy = circulationCopy($pdo, $copyId);
            if (!$copy || $copy['status'] !== 'Available' || openCopyLoans($pdo, $copyId)) {
                throw new DomainException('This copy is currently unavailable for borrowing.');
            }
            $students = circulationStudents($pdo);
            $selectedStudent = circulationId($_POST['student_id'] ?? null);
            $borrowDate = circulationDate($_POST['borrow_date'] ?? null) ?? '';
            $dueDate = circulationDate($_POST['due_date'] ?? null) ?? '';
            [$borrowDate, $dueDate] = borrowingDates($borrowDate, $dueDate);
            $student = circulationStudent($pdo, $selectedStudent);
            if (!$student) {
                throw new DomainException('Select an active Student account.');
            }
            $confirmation = ['student' => $selectedStudent, 'copy' => $copyId,
                'borrow_date' => $borrowDate, 'due_date' => $dueDate];
        } elseif ($action === 'review_return' && $manual) {
            $loan = circulationRecords($pdo, ['id' => circulationId($_POST['borrowing_id'] ?? null) ?: -1,
                'status' => 'outstanding'], 1)[0] ?? null;
            if (!$loan) {
                throw new DomainException('This borrowing record is no longer active.');
            }
            if ($loan['copy_status'] !== 'Borrowed' || count(openCopyLoans($pdo, (int) $loan['copy_id'])) !== 1) {
                $loan = null;
                throw new DomainException('This copy has inconsistent loan or availability records.');
            }
        } else {
            throw new DomainException('Choose a valid scanner action.');
        }
        if ($loan) {
            $confirmation = ['loan' => (int) $loan['borrowing_id']];
        }
        if ($confirmation !== null) {
            $confirmation += ['nonce' => bin2hex(random_bytes(32)), 'mode' => $mode,
                'owner' => (int) $_SESSION['user_id'], 'expires' => time() + 900];
            $_SESSION['circulation_intent'] = $confirmation;
        }
    }
    if ($manual && $search !== '') {
        $matches = circulationRecords($pdo, ['status' => 'outstanding', 'search' => $search], 26);
    }
} catch (DomainException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    error_log('Circulation scanner failed (code ' . $exception->getCode() . ').');
    $error = 'Unable to complete the request. Please try again.';
}
$book = $loan ?? $copy;
$person = $loan ?? $student;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Scanner | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/library-theme.css">
    <?php if (!$manual): ?>
        <script src="https://unpkg.com/html5-qrcode" defer></script>
        <script src="../assets/circulation-camera.js" defer></script>
    <?php endif; ?>
</head>
<body class="library-theme library-shell">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container py-4">
    <h1 class="h2 mb-3">QR Scanner</h1>
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Transaction mode">
        <a href="scan_qr.php?mode=borrow" class="btn <?= $mode === 'borrow' ? 'btn-primary' : 'btn-outline-primary' ?>"
           <?= $mode === 'borrow' ? 'aria-current="page"' : '' ?>>Borrow Book</a>
        <a href="scan_qr.php?mode=return" class="btn <?= $mode === 'return' ? 'btn-primary' : 'btn-outline-primary' ?>"
           <?= $mode === 'return' ? 'aria-current="page"' : '' ?>>Return Book</a>
    </nav>

    <?php if ($success !== ''): ?><div class="alert alert-success" role="status"><?= escape($success) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= escape($error) ?></div><?php endif; ?>

    <?php if ($manual): ?>
        <section class="card mb-4">
            <div class="card-body">
                <h2 class="h5">Find an active borrowing</h2>
                <form method="get" action="scan_qr.php">
                    <input name="mode" type="hidden" value="return">
                    <input name="manual" type="hidden" value="1">
                    <label class="form-label" for="manual-search">Student ID, student name, title, ISBN, or copy identifier</label>
                    <div class="d-flex flex-wrap flex-sm-nowrap gap-2">
                        <input class="form-control" id="manual-search" name="search" value="<?= escape($search) ?>" maxlength="200" required>
                        <button class="btn btn-primary" type="submit">Search</button>
                    </div>
                </form>
                <a class="btn btn-link px-0 mt-2" href="scan_qr.php?mode=return">Use QR scanner</a>
                <?php if ($search !== ''): ?>
                    <?php if (!$matches): ?><p class="mb-0">No active borrowings match your search.</p><?php endif; ?>
                    <?php if (count($matches) > 25): ?><p>Showing 25 matches. Refine your search if needed.</p><?php endif; ?>
                    <?php foreach (array_slice($matches, 0, 25) as $match): ?>
                        <form method="post" action="<?= escape($route . '&search=' . rawurlencode($search)) ?>"
                              class="d-flex flex-wrap justify-content-between align-items-center border-top py-2 gap-2">
                            <input type="hidden" name="csrf_token" value="<?= escape($csrf) ?>">
                            <input type="hidden" name="action" value="review_return">
                            <input type="hidden" name="borrowing_id" value="<?= (int) $match['borrowing_id'] ?>">
                            <div class="text-break">
                                <strong><?= escape($match['title']) ?></strong> · <?= escape($match['accession_number']) ?><br>
                                <?= escape($match['first_name'] . ' ' . $match['last_name']) ?> (<?= escape($match['school_id']) ?>)
                            </div>
                            <button class="btn btn-outline-primary" type="submit">Review return</button>
                        </form>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="card mb-4">
            <div class="card-body">
                <h2 class="h5">Scan a book copy</h2>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button class="btn btn-outline-primary" type="button" id="circulation-start">Start camera</button>
                    <button class="btn btn-outline-secondary" type="button" id="circulation-stop" disabled>Stop camera</button>
                </div>
                <div id="circulation-reader" class="mb-2" style="max-width: 28rem" hidden></div>
                <p id="circulation-camera-status" class="text-muted" role="status"></p>
                <form id="circulation-lookup" method="post" action="<?= escape($route) ?>">
                    <input type="hidden" name="csrf_token" value="<?= escape($csrf) ?>">
                    <input type="hidden" name="action" value="lookup">
                    <label class="form-label" for="circulation-code">Or enter the copy's QR code</label>
                    <div class="d-flex flex-wrap flex-sm-nowrap gap-2">
                        <input class="form-control" id="circulation-code" name="qr_code" maxlength="255" autocomplete="off" required>
                        <button class="btn btn-primary text-nowrap" type="submit">Look up copy</button>
                    </div>
                </form>
                <?php if ($mode === 'return'): ?>
                    <a href="scan_qr.php?mode=return&amp;manual=1" class="btn btn-link px-0 mt-2">Find active borrowing manually</a>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($book): ?>
        <section class="card mb-4" aria-labelledby="circulation-preview">
            <div class="card-body">
                <h2 class="h5" id="circulation-preview"><?= $confirmation ? 'Review transaction' : 'Book copy details' ?></h2>
                <dl class="row text-break">
                    <dt class="col-sm-4">Book</dt>
                    <dd class="col-sm-8"><?= escape($book['title']) ?> · <?= escape($book['author']) ?></dd>
                    <dt class="col-sm-4">ISBN</dt>
                    <dd class="col-sm-8"><?= escape($book['isbn'] ?? '—') ?></dd>
                    <dt class="col-sm-4">Copy</dt>
                    <dd class="col-sm-8"><?= escape($book['accession_number']) ?> (ID <?= (int) $book['copy_id'] ?>)</dd>
                    <dt class="col-sm-4">Copy status</dt>
                    <dd class="col-sm-8"><?= escape($book['copy_status'] ?? $book['status'] ?? 'Unknown') ?></dd>
                    <?php if (!$loan): ?>
                        <dt class="col-sm-4">Category</dt><dd class="col-sm-8"><?= escape($book['category_name'] ?? '—') ?></dd>
                        <dt class="col-sm-4">Publisher and year</dt>
                        <dd class="col-sm-8"><?= escape($book['publisher'] ?? '—') ?> · <?= escape($book['publication_year'] ?? '—') ?></dd>
                    <?php endif; ?>
                    <?php if ($person): ?>
                        <dt class="col-sm-4">Student</dt>
                        <dd class="col-sm-8"><?= escape($person['first_name'] . ' ' . $person['last_name']) ?> (<?= escape($person['school_id']) ?>)</dd>
                        <dt class="col-sm-4">Borrowing date</dt><dd class="col-sm-8"><?= escape($loan['borrow_date'] ?? $borrowDate) ?></dd>
                        <dt class="col-sm-4">Due date</dt><dd class="col-sm-8"><?= escape($loan['due_date'] ?? $dueDate) ?></dd>
                    <?php endif; ?>
                </dl>

                <?php if ($confirmation): ?>
                    <form method="post" action="<?= escape($route) ?>">
                        <input type="hidden" name="csrf_token" value="<?= escape($csrf) ?>">
                        <input type="hidden" name="nonce" value="<?= escape($confirmation['nonce']) ?>">
                        <?php if ($mode === 'return'): ?>
                            <label class="form-label" for="remarks">Return remarks (optional)</label>
                            <textarea class="form-control mb-3" id="remarks" name="remarks" maxlength="500" rows="2"></textarea>
                        <?php endif; ?>
                        <button class="btn btn-primary" type="submit" name="action" value="confirm">Confirm <?= $mode === 'return' ? 'return' : 'borrowing' ?></button>
                        <button class="btn btn-outline-secondary" type="submit" name="action" value="cancel" formnovalidate>Cancel</button>
                    </form>
                <?php elseif ($mode === 'borrow' && $students): ?>
                    <form method="post" action="<?= escape($route) ?>">
                        <input type="hidden" name="csrf_token" value="<?= escape($csrf) ?>">
                        <input type="hidden" name="action" value="review_borrow">
                        <input type="hidden" name="copy_id" value="<?= (int) $copy['copy_id'] ?>">
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-lg-6">
                                <label class="form-label" for="circulation-student">Student</label>
                                <select class="form-select" id="circulation-student" name="student_id" required>
                                    <option value="">Select by student ID or name</option>
                                    <?php foreach ($students as $entry): ?>
                                        <option value="<?= (int) $entry['student_id'] ?>" <?= $selectedStudent === (int) $entry['student_id'] ? 'selected' : '' ?>>
                                            <?= escape($entry['school_id'] . ' · ' . $entry['last_name'] . ', ' . $entry['first_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label class="form-label" for="borrow-date">Borrowing date</label>
                                <input class="form-control" type="date" id="borrow-date" name="borrow_date" value="<?= escape($borrowDate) ?>" required>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label class="form-label" for="due-date">Due date</label>
                                <input class="form-control" type="date" id="due-date" name="due_date" value="<?= escape($dueDate) ?>" required>
                            </div>
                        </div>
                        <button class="btn btn-primary" type="submit">Review borrowing</button>
                    </form>
                <?php elseif ($mode === 'borrow' && $error === ''): ?>
                    <p class="mb-0">No active Student accounts are available.</p>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
