<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/circulation.php';
require_once __DIR__ . '/../includes/student_qr.php';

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

$mode = match ($_GET['mode'] ?? '') {
    'student' => 'student',
    'return' => 'return',
    default => 'borrow',
};
$manual = $mode === 'return' && ($_GET['manual'] ?? '') === '1';
$route = 'scan_qr.php?mode=' . $mode . ($manual ? '&manual=1' : '');
$selectionId = $mode === 'borrow' ? ($_GET['selection'] ?? '') : '';
$qrSelection = null;
$loanSummary = null;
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
    if ($selectionId !== '') {
        $selection = $_SESSION['circulation_student'] ?? [];
        if (!is_string($selectionId) || !isset($selection['nonce'])
            || !hash_equals($selection['nonce'], $selectionId)
            || $selection['owner'] !== (int) $_SESSION['user_id'] || $selection['expires'] <= time()) {
            throw new DomainException('Student identification has expired or was replaced. Scan the Student QR again.');
        }
        $student = circulationStudent($pdo, $selection['student'], false, $selection['user']);
        if (!$student) {
            unset($_SESSION['circulation_student']);
            throw new DomainException('This student account is unavailable. Scan another Student QR.');
        }
        $qrSelection = $selection;
        $route .= '&selection=' . $selectionId;
        $query = $pdo->prepare("SELECT COUNT(*) AS outstanding, COUNT(CASE WHEN " . CIRCULATION_OVERDUE_SQL . "
            THEN 1 END) AS overdue FROM borrowings b LEFT JOIN returns r ON r.borrowing_id = b.borrowing_id
            WHERE b.student_id = ? AND b.status = 'Borrowed' AND r.return_id IS NULL");
        $query->execute([$selection['student']]);
        $loanSummary = $query->fetch(PDO::FETCH_ASSOC);
    }

    if ($method === 'POST') {
        $action = $_POST['action'] ?? 'lookup';

        if ($mode === 'student') {
            unset($_SESSION['circulation_student'], $_SESSION['circulation_intent']);
            if ($action !== 'lookup') {
                throw new DomainException('Choose a valid scanner action.');
            }
            $identified = identifyStudentQr($pdo, $_POST['qr_code'] ?? null);
            $nonce = bin2hex(random_bytes(16));
            $_SESSION['circulation_student'] = [
                'nonce' => $nonce, 'student' => (int) $identified['student_id'],
                'user' => (int) $identified['user_id'], 'owner' => (int) $_SESSION['user_id'],
                'expires' => time() + 900,
            ];
            header('Location: scan_qr.php?mode=borrow&selection=' . $nonce, true, 303);
            exit;
        }

        if ($action === 'confirm' || $action === 'cancel') {
            $intent = $_SESSION['circulation_intent'] ?? [];
            $nonce = $_POST['nonce'] ?? null;
            if (!is_string($nonce) || empty($intent['nonce']) || !hash_equals($intent['nonce'], $nonce)
                || $intent['mode'] !== $mode || $intent['owner'] !== (int) $_SESSION['user_id']
                || $intent['expires'] < time() || ($intent['selection'] ?? '') !== $selectionId) {
                throw new DomainException('This confirmation has expired or was already used. Look up the copy again.');
            }
            unset($_SESSION['circulation_intent']);
            if ($action === 'cancel') {
                if ($qrSelection) {
                    unset($_SESSION['circulation_student']['copy']);
                }
                header('Location: ' . $route, true, 303);
                exit;
            }

            if ($mode === 'borrow') {
                recordBorrowing($pdo, (int) $_SESSION['user_id'], $intent['student'], $intent['copy'],
                    $intent['borrow_date'], $intent['due_date'], $qrSelection['user'] ?? null);
                if ($qrSelection) {
                    unset($_SESSION['circulation_student']);
                    $route = 'scan_qr.php?mode=borrow';
                }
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
            if ($qrSelection) {
                unset($_SESSION['circulation_student']['copy']);
            }
            $code = circulationText($_POST['qr_code'] ?? '', 255);
            if ($code === '') {
                throw new DomainException('Enter or scan a valid book copy QR code.');
            }
            if (str_starts_with($code, STUDENT_QR_PREFIX)) {
                throw new DomainException('This is a Student QR code. Use Student Identification or scan a book copy here.');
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
            } elseif ($qrSelection) {
                $_SESSION['circulation_student']['copy'] = (int) $copy['copy_id'];
            } else {
                $students = circulationStudents($pdo);
            }
        } elseif ($action === 'review_borrow' && $mode === 'borrow') {
            $copyId = circulationId($_POST['copy_id'] ?? null);
            if ($qrSelection && ($qrSelection['copy'] ?? null) !== $copyId) {
                throw new DomainException('Scan the book copy again to review this borrowing.');
            }
            $copy = circulationCopy($pdo, $copyId);
            if (!$copy || $copy['status'] !== 'Available' || openCopyLoans($pdo, $copyId)) {
                throw new DomainException('This copy is currently unavailable for borrowing.');
            }
            if (!$qrSelection) {
                $students = circulationStudents($pdo);
                $selectedStudent = circulationId($_POST['student_id'] ?? null);
                $student = circulationStudent($pdo, $selectedStudent);
            } else {
                $selectedStudent = $qrSelection['student'];
            }
            $borrowDate = circulationDate($_POST['borrow_date'] ?? null) ?? '';
            $dueDate = circulationDate($_POST['due_date'] ?? null) ?? '';
            [$borrowDate, $dueDate] = borrowingDates($borrowDate, $dueDate);
            if (!$student) {
                throw new DomainException('Select an active Student account.');
            }
            $confirmation = ['student' => $selectedStudent, 'copy' => $copyId,
                'borrow_date' => $borrowDate, 'due_date' => $dueDate, 'selection' => $selectionId];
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
$showPreview = $book && ($confirmation || ($mode === 'borrow' && ($error === '' || $students
    || ($qrSelection && ($qrSelection['copy'] ?? null) === (int) $book['copy_id']))));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Scanner | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <link rel="stylesheet" href="../assets/circulation-scanner.css?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/circulation-scanner.css'), 0, 12) ?>">
    <?php if ($showPreview): ?>
        <script src="../assets/circulation-preview.js" defer></script>
    <?php endif; ?>
    <?php if (!$manual): ?>
        <script src="https://unpkg.com/html5-qrcode" defer></script>
        <script src="../assets/circulation-camera.js" defer></script>
    <?php endif; ?>
</head>
<body class="library-theme library-shell admin-action-buttons">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container circulation-layout py-4">
    <header class="text-center mb-4">
        <h1 class="h2 mb-2">QR Scanner</h1>
        <p class="small text-muted mb-3">Identify a student or scan a book copy for borrowing and returns.</p>
        <nav class="circulation-modes flex-wrap justify-content-center" aria-label="Scanner mode">
            <a href="scan_qr.php?mode=student" <?= $mode === 'student' ? 'aria-current="page"' : '' ?>>Student Identification</a>
            <a href="scan_qr.php?mode=borrow" <?= $mode === 'borrow' ? 'aria-current="page"' : '' ?>>Borrow Book</a>
            <a href="scan_qr.php?mode=return" <?= $mode === 'return' ? 'aria-current="page"' : '' ?>>Return Book</a>
        </nav>
    </header>

    <?php if ($success !== ''): ?><div class="alert alert-success" role="status"><?= escape($success) ?></div><?php endif; ?>
    <?php if ($error !== '' && !$showPreview): ?><div class="alert alert-danger" role="alert"><?= escape($error) ?></div><?php endif; ?>

    <?php if ($qrSelection && $loanSummary): ?>
        <section class="card mb-4" aria-labelledby="identified-student">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h2 class="h5" id="identified-student">Identified student</h2>
                    <p class="mb-1"><strong><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></strong>
                        <span class="text-body-secondary">(<?= escape($student['school_id']) ?>)</span></p>
                    <p class="small text-body-secondary mb-0">
                        Outstanding loans: <?= (int) $loanSummary['outstanding'] ?> · Overdue: <?= (int) $loanSummary['overdue'] ?>
                    </p>
                </div>
                <a class="btn btn-outline-secondary btn-sm" href="scan_qr.php?mode=student">Scan Another Student</a>
            </div>
        </section>
    <?php endif; ?>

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
                            <button class="category-icon" type="submit" title="Review return" aria-label="Review return for <?= escape($match['title']) ?>">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><use href="../assets/lucide.svg#eye"></use></svg>
                            </button>
                        </form>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    <?php elseif ($selectionId === '' || $qrSelection): ?>
        <section class="card mb-4">
            <div class="card-body">
                <h2 class="h5 text-center mb-3"><?= $mode === 'student' ? 'Scan a Student QR' : 'Scan a Book Copy' ?></h2>
                <div id="circulation-reader" class="circulation-reader mb-3" hidden></div>
                <p id="circulation-camera-status" class="circulation-camera-status text-muted text-center small" role="status"></p>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <button class="btn btn-outline-primary" type="button" id="circulation-start">Start Camera</button>
                    <button class="btn btn-outline-secondary" type="button" id="circulation-stop" disabled>Stop Camera</button>
                </div>
                <hr class="my-3">
                <form id="circulation-lookup" method="post" action="<?= escape($route) ?>"
                      data-scan-target="<?= $mode === 'student' ? 'student' : 'copy' ?>">
                    <input type="hidden" name="csrf_token" value="<?= escape($csrf) ?>">
                    <input type="hidden" name="action" value="lookup">
                    <label class="form-label" for="circulation-code"><?= $mode === 'student'
                        ? 'Or enter the Student QR code' : "Or enter the copy's QR code" ?></label>
                    <div class="d-flex flex-wrap flex-sm-nowrap gap-2">
                        <input class="form-control" id="circulation-code" name="qr_code" maxlength="255" autocomplete="off" required>
                        <button class="btn btn-primary text-nowrap" type="submit"><?= $mode === 'student'
                            ? 'Identify Student' : 'Look Up Copy' ?></button>
                    </div>
                </form>
                <?php if ($mode === 'return'): ?>
                    <a href="scan_qr.php?mode=return&amp;manual=1" class="btn btn-link px-0 mt-2">Find active borrowing manually</a>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <a class="btn btn-primary" href="scan_qr.php?mode=student">Scan Student QR</a>
    <?php endif; ?>

</main>
<?php if ($showPreview) require __DIR__ . '/../includes/circulation_preview.php'; ?>
</body>
</html>
