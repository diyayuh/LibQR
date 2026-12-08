<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_admin.php';
require_once __DIR__ . '/../includes/circulation.php';

$search = circulationText($_GET['search'] ?? '', 200);
$sql = "SELECT s.student_id, s.school_id, s.first_name, s.last_name, u.is_active,
    " . STUDENT_PENDING_SQL . " AS pending_verification, q.user_id IS NOT NULL AS has_qr
    FROM students s JOIN users u ON u.user_id = s.user_id AND u.role = 'Student'
    LEFT JOIN student_qr_identities q ON q.user_id = u.user_id";
$params = [];
if ($search !== '') {
    $sql .= ' WHERE ' . circulationSearch(['s.school_id', "CONCAT_WS(' ', s.first_name, s.last_name)",
        "CONCAT_WS(' ', s.last_name, s.first_name)"], $search, $params);
}
$stmt = $pdo->prepare($sql . ' ORDER BY s.last_name, s.first_name, s.student_id');
$stmt->execute($params);
$students = $stmt->fetchAll();

if (($_GET['view'] ?? '') === 'rows') {
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/../includes/student_qr_rows.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student QR Management | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <link rel="stylesheet" href="../assets/management-tables.css?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/management-tables.css'), 0, 12) ?>">
    <link rel="stylesheet" href="../assets/management-row-actions.css">
</head>
<body class="library-theme library-shell admin-action-buttons">
<?php require __DIR__ . '/../includes/library_navigation.php'; ?>
<main class="container-fluid px-3 px-lg-4 py-4">
    <header class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h2 mb-0">Student QR Management</h1>
        <a class="btn btn-outline-primary management-toolbar-button" href="students.php">Student Management</a>
    </header>
    <section class="card shadow-sm" aria-label="Student QR identities">
        <div class="card-body p-2 p-md-3">
            <form method="get" action="student_qr_management.php" id="student-filters" class="mb-3">
                <label class="form-label" for="student-search">Search students</label>
                <input type="search" class="form-control" name="search" id="student-search"
                       placeholder="Student ID or name" maxlength="200" value="<?= escape($search) ?>">
            </form>
            <p id="student-filter-message" class="text-muted mb-3" role="status">
                <?= count($students) ?> matching <?= count($students) === 1 ? 'student' : 'students' ?>
            </p>
            <div class="table-responsive management-table-scroll" id="student-results" aria-busy="false"
                 tabindex="0" role="region" aria-label="Student QR search results">
                <table class="table align-middle management-table management-student-qr-table" data-preserve-table-layout>
                    <thead>
                        <tr>
                            <th scope="col">Student ID</th>
                            <th scope="col">Student name</th>
                            <th scope="col">Account status</th>
                            <th scope="col">QR status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="student-rows">
                        <?php require __DIR__ . '/../includes/student_qr_rows.php'; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/student_action_dialog.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="../assets/student-actions.js" defer></script>
<script src="../assets/management-row-actions.js" defer></script>
<script src="../assets/library-live-filter.js"></script>
<script>
const studentRows = document.getElementById('student-rows');
bindLibraryLiveFilter({
    form: document.getElementById('student-filters'),
    search: document.getElementById('student-search'),
    rows: studentRows,
    results: document.getElementById('student-results'),
    message: document.getElementById('student-filter-message'),
    countRows: () => {
        const count = studentRows.querySelectorAll('[data-student-result]').length;
        return count + (count === 1 ? ' matching student' : ' matching students');
    },
});
</script>
</body>
</html>
