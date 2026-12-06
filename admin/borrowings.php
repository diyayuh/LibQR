<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/circulation.php';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/auth/login.php');
    exit;
}

$search = circulationText($_GET['search'] ?? '', 255);
$requestedStatus = $_GET['status'] ?? '';
$statusFilter = in_array($requestedStatus, ['active', 'overdue'], true) ? $requestedStatus : '';
$overdue = CIRCULATION_OVERDUE_SQL;
$statusSql = CIRCULATION_DISPLAY_STATUS_SQL;

$sql = "
    SELECT
        b.borrowing_id,
        b.borrow_date,
        b.due_date,
        $statusSql AS status,
        s.school_id,
        s.first_name,
        s.last_name,
        bk.title,
        bc.accession_number,
        u.username AS processed_by_name
    FROM borrowings b
    INNER JOIN students s ON b.student_id = s.student_id
    INNER JOIN book_copies bc ON b.copy_id = bc.copy_id
    INNER JOIN books bk ON bc.book_id = bk.book_id
    LEFT JOIN returns r ON r.borrowing_id = b.borrowing_id
    LEFT JOIN users u ON b.processed_by = u.user_id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= ' AND ' . circulationSearch([
        'CAST(b.borrowing_id AS CHAR)', 's.school_id', "CONCAT_WS(' ', s.first_name, s.last_name)",
        "CONCAT_WS(' ', s.last_name, s.first_name)", 'bk.title', 'bc.accession_number',
        'CAST(b.borrow_date AS CHAR)', 'CAST(b.due_date AS CHAR)', $statusSql,
    ], $search, $params);
}

if ($statusFilter === 'overdue') {
    $sql .= " AND ($overdue)";
} elseif ($statusFilter === 'active') {
    $sql .= " AND b.status = 'Borrowed' AND r.return_id IS NULL";
}

$sql .= " ORDER BY b.borrowing_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$borrowings = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (($_GET['view'] ?? '') === 'rows') {
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/../includes/borrowing_rows.php';
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Borrowing Records | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>

<body class="library-theme library-shell admin-action-buttons">

<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

<div class="container py-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h2">Borrowing Records</h1>
            <p class="text-muted mb-0">View student loans and track due dates and borrowing status.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="scan_qr.php?mode=borrow" class="btn btn-outline-primarybtn-primary">Borrow with QR</a>
            <a href="add_borrowing.php" class="btn btn-primary">Record borrowing manually</a>
        </div>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            Borrowing record successfully created!
            <button type="button" class="category-icon position-absolute top-0 end-0 m-2" data-bs-dismiss="alert" title="Close" aria-label="Close">
                <svg class="library-icon" aria-hidden="true" focusable="false"><use href="../assets/lucide.svg#x"></use></svg>
            </button>
        </div>
    <?php endif; ?>

    <section class="card shadow-sm" aria-labelledby="borrowing-list-heading">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0" id="borrowing-list-heading">Recorded Borrowings</h2>
        </div>
        <div class="card-body">

            <form method="get" action="borrowings.php" id="borrowing-filters" class="row g-3 align-items-end mb-3">
                <div class="col-12 col-md">
                    <label class="form-label" for="borrowing-search">Search borrowing records</label>
                    <input type="search" class="form-control" name="search" id="borrowing-search" maxlength="255"
                           placeholder="Borrowing ID, student, book, accession, date, or status" value="<?= e($search) ?>">
                </div>
                <div class="col-12 col-sm-auto">
                    <label class="form-label" for="borrowing-status-filter">Status</label>
                    <select name="status" id="borrowing-status-filter" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                    </select>
                </div>
            </form>

            <p id="borrowing-filter-message" class="text-muted mb-3" role="status"><?= count($borrowings) ?> matching records</p>

            <div class="table-responsive" id="borrowing-results" tabindex="0" role="region"
                 aria-label="Borrowing records" aria-busy="false">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>School ID</th>
                            <th>Book Title</th>
                            <th>Accession Number</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Processed By</th>
                        </tr>
                    </thead>

                    <tbody id="borrowing-rows">
                        <?php require __DIR__ . '/../includes/borrowing_rows.php'; ?>
                    </tbody>
                </table>
            </div>


        </div>
    </section>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/library-live-filter.js"></script>
<script>
const borrowingRows = document.getElementById('borrowing-rows');
bindLibraryLiveFilter({
    form: document.getElementById('borrowing-filters'),
    search: document.getElementById('borrowing-search'),
    filter: document.getElementById('borrowing-status-filter'),
    rows: borrowingRows,
    results: document.getElementById('borrowing-results'),
    message: document.getElementById('borrowing-filter-message'),
    countRows: () => borrowingRows.querySelectorAll('[data-borrowing-result]').length + ' matching records',
});
</script>
</body>
</html>
