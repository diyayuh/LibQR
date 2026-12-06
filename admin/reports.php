<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/library_report_query.php';

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$reportTypes = [
    'borrowing' => 'Borrowing Report',
    'returns' => 'Return Report',
    'overdue' => 'Overdue Report',
    'inventory' => 'Inventory Report',
];
$type = $_GET['report'] ?? 'borrowing';
if (!is_string($type) || !isset($reportTypes[$type])) {
    $type = 'borrowing';
}
[$reportTitle, $dateBasis, $columns] = libraryReportDefinition($type);
$search = circulationText($_GET['search'] ?? '', 255);
$from = circulationDate($_GET['from'] ?? null);
$to = circulationDate($_GET['to'] ?? null);
$period = match (true) {
    $from !== null && $to !== null => $from . ' to ' . $to,
    $from !== null => 'From ' . $from,
    $to !== null => 'Through ' . $to,
    default => 'All dates',
};
$reportError = '';
$records = [];
$summary = [];
if ((!empty($_GET['from']) && $from === null) || (!empty($_GET['to']) && $to === null)) {
    $reportError = 'Enter valid start and end dates.';
} elseif ($from !== null && $to !== null && $from > $to) {
    $reportError = 'The end date must be on or after the start date.';
} else {
    try {
        $records = libraryReportRecords($pdo, $type, $search, $from, $to);
        $summary = libraryReportSummary($type, $records);
    } catch (PDOException $exception) {
        error_log('Library report failed (code ' . $exception->getCode() . ').');
        $reportError = 'Unable to load this report. Please try again.';
    }
}
$generated = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));

if (($_GET['view'] ?? '') === 'rows') {
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/../includes/library_report_results.php';
    exit;
}

// Total registered book titles
$totalBooks = $pdo->query("
    SELECT COUNT(*) FROM books
")->fetchColumn();

// Total physical book copies
$totalCopies = $pdo->query("
    SELECT COUNT(*) FROM book_copies
")->fetchColumn();

// Available copies
$availableCopies = $pdo->query("
    SELECT COUNT(*)
    FROM book_copies
    WHERE status = 'Available'
")->fetchColumn();

// Borrowed copies
$borrowedCopies = $pdo->query("
    SELECT COUNT(*)
    FROM book_copies
    WHERE status = 'Borrowed'
")->fetchColumn();

// Total registered students
$totalStudents = $pdo->query("
    SELECT COUNT(*) FROM students
")->fetchColumn();

// Currently borrowed records
$currentBorrowings = $pdo->query("
    SELECT COUNT(*)
    FROM borrowings b
    WHERE b.status = 'Borrowed'
    AND NOT EXISTS (
        SELECT 1
        FROM returns r
        WHERE r.borrowing_id = b.borrowing_id
    )
")->fetchColumn();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Library Reports | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <link rel="stylesheet" href="../assets/library-reports.css">
    <link rel="stylesheet" href="../assets/library-report-print.css" media="print">
    <script src="../assets/library-live-filter.js" defer></script>
    <script src="../assets/library-reports.js" defer></script>
</head>
<body class="library-theme library-shell admin-action-buttons">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container py-5" id="library-reports">
    <header class="report-screen-only d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h2">Library Reports</h1>
            <p class="text-muted mb-0">Search and print borrowing, return, overdue, and inventory reports.</p>
        </div>
        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" id="report-print"
                <?= $reportError !== '' ? 'disabled' : '' ?>>
            <svg class="library-icon" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 9V3h12v6M6 14h12v8H6zM6 12h.01"/>
            </svg>
            Print
        </button>
    </header>

    <section class="card shadow-sm mb-4 report-card" aria-label="Selected library report">
        <div class="card-header bg-white report-screen-only">
            <h2 class="h5 mb-0">Report Records</h2>
        </div>
        <div class="card-body">
            <div class="report-screen-only">
                <form method="get" action="reports.php" id="report-filters" class="row g-3 align-items-end mb-3">
                    <div class="col-12 col-md">
                        <label class="form-label" for="report-search">Search report records</label>
                        <input type="search" class="form-control" name="search" id="report-search" maxlength="255"
                               placeholder="Search the selected report" value="<?= e($search) ?>">
                    </div>
                    <div class="col-12 col-sm-auto">
                        <label class="form-label" for="report-type">Report type</label>
                        <select class="form-select" name="report" id="report-type">
                            <?php foreach ($reportTypes as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $value === $type ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-sm-auto">
                        <label class="form-label" for="report-from">Start date</label>
                        <input type="date" class="form-control" name="from" id="report-from" value="<?= e($from) ?>">
                    </div>
                    <div class="col-12 col-sm-auto">
                        <label class="form-label" for="report-to">End date</label>
                        <input type="date" class="form-control" name="to" id="report-to" value="<?= e($to) ?>">
                    </div>
                </form>
                <p class="text-muted mb-3" id="report-filter-message" role="status"><?= $reportError === '' ? count($records) . ' matching records' : '' ?></p>
            </div>
            <div id="report-results" aria-busy="false">
                <?php require __DIR__ . '/../includes/library_report_results.php'; ?>
            </div>
        </div>
    </section>

    <section class="report-screen-only" aria-label="Library overview">
        <!-- Library Statistics -->
        <h5 class="fw-bold mb-3">Library Overview</h5>

        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Total Book Titles</h6>
                        <h2 class="fw-bold"><?= e($totalBooks) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Total Book Copies</h6>
                        <h2 class="fw-bold"><?= e($totalCopies) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Registered Students</h6>
                        <h2 class="fw-bold"><?= e($totalStudents) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Available Copies</h6>
                        <h2 class="fw-bold text-success"><?= e($availableCopies) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Borrowed Copies</h6>
                        <h2 class="fw-bold text-primary"><?= e($borrowedCopies) ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Currently Borrowed Records</h6>
                        <h2 class="fw-bold"><?= e($currentBorrowings) ?></h2>
                    </div>
                </div>
            </div>

        </div>
    </section>
</main>
</body>
</html>
