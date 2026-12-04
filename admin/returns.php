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
    'search' => circulationText($_GET['search'] ?? '', 200),
    'status' => in_array($_GET['status'] ?? '', ['returned', 'outstanding'], true) ? $_GET['status'] : '',
    'borrow_date' => circulationDate($_GET['borrow_date'] ?? null) ?? '',
    'return_date' => circulationDate($_GET['return_date'] ?? null) ?? '',
];
$page = max(1, min(100000, circulationId($_GET['page'] ?? null)));
$urlParams = array_filter($filters, static fn($value) => $value !== '');
if ($page > 1) {
    $urlParams['page'] = $page;
}
$returnListUrl = 'returns.php' . ($urlParams ? '?' . http_build_query($urlParams) : '');
$records = [];
$detail = null;
$error = '';
foreach (['borrow_date', 'return_date'] as $field) {
    if (!empty($_GET[$field]) && $filters[$field] === '') {
        $error = 'Enter valid borrowing and return dates.';
    }
}
try {
    if ($error === '') {
        $records = circulationRecords($pdo, $filters, 51, ($page - 1) * 50);
    }
    if (isset($_GET['id'])) {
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Return Management | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/library-theme.css">
</head>
<body class="library-theme library-shell">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container-fluid px-3 px-lg-4 py-4">
    <h1 class="h2 mb-3">Return Management</h1>

    <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= escape($error) ?></div><?php endif; ?>

    <section class="card mb-4" aria-labelledby="return-search-heading">
        <div class="card-body">
            <h2 class="h5" id="return-search-heading">Search return records</h2>
            <form method="get" action="returns.php">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="return-search" class="form-label">Student ID, name, title, ISBN, copy ID, or QR code</label>
                        <input id="return-search" name="search" type="search" class="form-control" maxlength="200"
                               value="<?= escape($filters['search']) ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="filter-borrow-date">Borrowing date</label>
                        <input class="form-control" id="filter-borrow-date" name="borrow_date" type="date"
                               value="<?= escape($filters['borrow_date']) ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="filter-return-date">Return date</label>
                        <input class="form-control" id="filter-return-date" name="return_date" type="date"
                               value="<?= escape($filters['return_date']) ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="return-status">Return status</label>
                        <select class="form-select" id="return-status" name="status">
                            <option value="">All records</option>
                            <option value="returned" <?= $filters['status'] === 'returned' ? 'selected' : '' ?>>Returned</option>
                            <option value="outstanding" <?= $filters['status'] === 'outstanding' ? 'selected' : '' ?>>Outstanding</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-primary" type="submit">Search</button>
                    <a href="returns.php" class="btn btn-outline-secondary">Clear filters</a>
                </div>
            </form>
        </div>
    </section>

    <?php if ($detail): ?>
        <section class="card mb-4" id="return-details" aria-labelledby="return-details-heading">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <h2 class="h5" id="return-details-heading">Return details</h2>
                    <a href="<?= escape($returnListUrl) ?>" class="btn btn-sm btn-outline-secondary">Close details</a>
                </div>
                <dl class="row text-break mb-0">
                    <dt class="col-sm-4">Student</dt>
                    <dd class="col-sm-8"><?= escape($detail['first_name'] . ' ' . $detail['last_name']) ?> (<?= escape($detail['school_id']) ?>)</dd>
                    <dt class="col-sm-4">Book</dt>
                    <dd class="col-sm-8"><?= escape($detail['title']) ?> · <?= escape($detail['author']) ?></dd>
                    <dt class="col-sm-4">ISBN</dt><dd class="col-sm-8"><?= escape($detail['isbn'] ?? '—') ?></dd>
                    <dt class="col-sm-4">Copy</dt>
                    <dd class="col-sm-8"><?= escape($detail['accession_number']) ?> (ID <?= (int) $detail['copy_id'] ?>)</dd>
                    <dt class="col-sm-4">Borrowing date</dt><dd class="col-sm-8"><?= escape($detail['borrow_date'] ?? '—') ?></dd>
                    <dt class="col-sm-4">Due date</dt><dd class="col-sm-8"><?= escape($detail['due_date']) ?></dd>
                    <dt class="col-sm-4">Return date</dt><dd class="col-sm-8"><?= escape($detail['return_date'] ?? '—') ?></dd>
                    <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= escape(returnStatus($detail)) ?></dd>
                    <dt class="col-sm-4">Processed by</dt><dd class="col-sm-8"><?= escape($detail['returned_by'] ?? '—') ?></dd>
                    <dt class="col-sm-4">Remarks</dt><dd class="col-sm-8"><?= escape($detail['remarks'] ?: '—') ?></dd>
                </dl>
            </div>
        </section>
    <?php endif; ?>

    <section class="card" aria-labelledby="return-results-heading">
        <div class="card-body">
            <h2 class="h5" id="return-results-heading">Return records</h2>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Return records">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Student ID</th><th scope="col">Student</th><th scope="col">Book title</th>
                            <th scope="col">Copy</th><th scope="col">Borrowing date</th><th scope="col">Due date</th>
                            <th scope="col">Return date</th><th scope="col">Status</th><th scope="col">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $record): ?>
                            <?php $status = returnStatus($record); ?>
                            <tr>
                                <td class="text-break"><?= escape($record['school_id']) ?></td>
                                <td class="text-break"><?= escape($record['first_name'] . ' ' . $record['last_name']) ?></td>
                                <td class="text-break"><?= escape($record['title']) ?></td>
                                <td class="text-break"><?= escape($record['accession_number']) ?></td>
                                <td><?= escape($record['borrow_date'] ? substr($record['borrow_date'], 0, 10) : '—') ?></td>
                                <td><?= escape($record['due_date']) ?></td>
                                <td><?= escape($record['return_date'] ? substr($record['return_date'], 0, 10) : '—') ?></td>
                                <td><span class="badge <?= $status === 'Returned' ? 'text-bg-success' : 'text-bg-warning' ?>"><?= escape($status) ?></span></td>
                                <td><a class="btn btn-sm btn-outline-primary text-nowrap"
                                       href="returns.php?<?= escape(http_build_query($urlParams + ['id' => $record['borrowing_id']])) ?>#return-details">View Details</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$records): ?>
                            <tr><td colspan="9" class="text-center text-muted py-3">No return records to display.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($page > 1 || $next): ?>
                <nav class="d-flex flex-wrap gap-2 align-items-center mt-3" aria-label="Return records pages">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-outline-secondary btn-sm"
                           href="returns.php?<?= escape(http_build_query(array_replace($urlParams, ['page' => $page - 1]))) ?>">Previous</a>
                    <?php endif; ?>
                    <span>Page <?= $page ?></span>
                    <?php if ($next): ?>
                        <a class="btn btn-outline-secondary btn-sm"
                           href="returns.php?<?= escape(http_build_query(array_replace($urlParams, ['page' => $page + 1]))) ?>">Next</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>
