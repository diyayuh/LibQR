<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/circulation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('Use the QR Scanner or its manual fallback to process returns.');
}
require_once __DIR__ . '/../config/database.php';

$filters = [
    'search' => circulationText($_GET['search'] ?? '', 255),
    'status' => in_array($_GET['status'] ?? '', ['returned', 'outstanding'], true) ? $_GET['status'] : '',
    'borrow_date' => circulationDate($_GET['borrow_date'] ?? null) ?? '',
    'return_date' => circulationDate($_GET['return_date'] ?? null) ?? '',
];
$page = max(1, min(100000, circulationId($_GET['page'] ?? null)));
$urlParams = array_filter($filters, static fn($value) => $value !== '');
if ($page > 1) {
    $urlParams['page'] = $page;
}
$view = $_GET['view'] ?? '';
$records = [];
$detail = null;
$error = '';
foreach (['borrow_date', 'return_date'] as $field) {
    if (!empty($_GET[$field]) && $filters[$field] === '') {
        $error = 'Enter valid borrowing and return dates.';
    }
}
try {
    if ($view !== 'detail' && $error === '') {
        $records = circulationRecords($pdo, $filters + ['search_return_fields' => true], 51, ($page - 1) * 50);
    }
    if ($view === 'detail' || isset($_GET['id'])) {
        $id = circulationId($_GET['id']);
        $detail = $id ? (circulationRecords($pdo, ['id' => $id], 1)[0] ?? null) : null;
        if (!$detail) {
            $error = 'Return record not found.';
        }
    }
} catch (PDOException $exception) {
    error_log('Return monitoring failed (code ' . $exception->getCode() . ').');
    $error = 'Unable to load return records. Please try again.';
}
$next = count($records) > 50 && $page < 100000;
$records = array_slice($records, 0, 50);

function returnStatus(array $record): string
{
    if ($record['return_id'] !== null) {
        return 'Returned';
    }
    return $record['loan_status'] === 'Borrowed' ? 'Outstanding' : 'Return record missing';
}
if ($view === 'detail') {
    header('Content-Type: text/html; charset=UTF-8');
    if ($detail) {
        require __DIR__ . '/../includes/return_details.php';
    } else {
        http_response_code($error === 'Return record not found.' ? 404 : 500);
    }
    exit;
}
if ($view === 'rows') {
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/../includes/return_results.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Return Management | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>
<body class="library-theme library-shell admin-action-buttons">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container py-5">
    <header class="mb-4">
        <h1 class="h2">Return Management</h1>
        <p class="text-muted mb-0">Find returned and outstanding books and review individual return details.</p>
    </header>

    <section class="card shadow-sm" aria-labelledby="return-results-heading">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0" id="return-results-heading">Return Records</h2>
        </div>
        <div class="card-body">
            <form method="get" action="returns.php" id="return-filters" class="row g-3 align-items-end mb-3">
                <div class="col-12 col-md">
                    <label for="return-search" class="form-label">Search return records</label>
                    <input type="search" class="form-control" name="search" id="return-search" maxlength="255"
                           placeholder="Return ID, borrowing ID, student, book, accession, date, or status"
                           value="<?= escape($filters['search']) ?>">
                </div>
                <div class="col-12 col-sm-auto">
                    <label class="form-label" for="filter-borrow-date">Borrowing date</label>
                    <input class="form-control" id="filter-borrow-date" name="borrow_date" type="date"
                           value="<?= escape($filters['borrow_date']) ?>">
                </div>
                <div class="col-12 col-sm-auto">
                    <label class="form-label" for="filter-return-date">Return date</label>
                    <input class="form-control" id="filter-return-date" name="return_date" type="date"
                           value="<?= escape($filters['return_date']) ?>">
                </div>
                <div class="col-12 col-sm-auto">
                    <label class="form-label" for="return-status">Return status</label>
                    <select class="form-select" id="return-status" name="status">
                        <option value="">All records</option>
                        <option value="returned" <?= $filters['status'] === 'returned' ? 'selected' : '' ?>>Returned</option>
                        <option value="outstanding" <?= $filters['status'] === 'outstanding' ? 'selected' : '' ?>>Outstanding</option>
                    </select>
                </div>
            </form>
            <p id="return-filter-message" class="text-muted mb-3" role="status"><?= count($records) ?> matching records on this page</p>
            <div id="return-results" aria-busy="false">
                <?php require __DIR__ . '/../includes/return_results.php'; ?>
            </div>
        </div>
    </section>
</main>

<div class="modal fade" id="return-details" tabindex="-1" aria-labelledby="return-details-heading"
     aria-hidden="true" <?= $detail ? 'data-show-details' : '' ?>>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="return-details-heading">Return Details</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#x"></use></svg>
                </button>
            </div>
            <div class="modal-body" id="return-details-content">
                <?php if ($detail) require __DIR__ . '/../includes/return_details.php'; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="../assets/return-details.js" defer></script>
<script src="../assets/library-live-filter.js"></script>
<script>
const returnForm = document.getElementById('return-filters');
const returnResults = document.getElementById('return-results');
bindLibraryLiveFilter({
    form: returnForm,
    search: document.getElementById('return-search'),
    filters: returnForm.querySelectorAll('select, input[type="date"]'),
    rows: returnResults,
    results: returnResults,
    message: document.getElementById('return-filter-message'),
    countRows: () => returnResults.querySelectorAll('[data-return-result]').length + ' matching records on this page',
});
</script>
</body>
</html>
