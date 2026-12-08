<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_admin.php';
require_once __DIR__ . '/../includes/student_options.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: ../index.php');
    exit;
}

// Search and messages
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';

$success = '';

if (isset($_GET['added'])) {
    $success = 'Student registered successfully!';
} elseif (isset($_GET['deleted'])) {
    $success = 'Student deleted successfully.';
} elseif (isset($_GET['updated'])) {
    $success = 'Student information updated successfully!';
} elseif (($_GET['account'] ?? '') === 'activate') {
    $success = 'Student account activated.';
} elseif (($_GET['account'] ?? '') === 'deactivate') {
    $success = 'Student account deactivated.';
}

// Fetch registered students
$sql = "
    SELECT
        s.student_id,
        s.school_id,
        s.first_name,
        s.last_name,
        s.email,
        s.course,
        s.year_level,
        u.username,
        u.is_active,
        " . STUDENT_PENDING_SQL . " AS pending_verification
    FROM students s
    INNER JOIN users u ON s.user_id = u.user_id AND u.role = 'Student'
";

$params = [];

if ($search !== '') {
    $sql .= "
        WHERE s.school_id LIKE ?
        OR CONCAT_WS(' ', s.first_name, s.last_name) LIKE ?
        OR s.email LIKE ?
        OR u.username LIKE ?
    ";

    $params = array_fill(0, 4, "%{$search}%");
}

$sql .= " ORDER BY s.last_name ASC, s.first_name ASC, s.student_id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (($_GET['view'] ?? '') === 'rows') {
    header('Content-Type: text/html; charset=UTF-8');
    require __DIR__ . '/../includes/student_rows.php';
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Management | VSU QRLibrary</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
    <link rel="stylesheet" href="../assets/management-tables.css?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/management-tables.css'), 0, 12) ?>">
    <link rel="stylesheet" href="../assets/management-row-actions.css">
</head>

<body class="library-theme library-shell admin-action-buttons">

<?php require __DIR__ . '/../includes/library_navigation.php'; ?>

<main class="container-fluid px-3 px-lg-4 py-4">

    <!-- Page Header -->
    <header class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

        <div>
            <h1 class="h2 mb-1">Student Management</h1>

            <p class="small text-muted mb-0">
                View and manage registered library students.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="student_qr_management.php">Student QR Management</a>
            <a class="btn btn-outline-primary" href="bulk_import.php?type=students">Bulk Import</a>
            <a href="add_student.php" class="btn btn-primary" data-student-dialog="Add Student" aria-haspopup="dialog">
                + Add Student
            </a>
        </div>

    </header>

    <!-- Student Table -->
    <section class="card shadow-sm" aria-labelledby="student-list-heading">

        <div class="card-header">

            <h2 class="h5 mb-0" id="student-list-heading">Registered Students</h2>

        </div>

        <div class="card-body p-2 p-md-3">

            <!-- Success Message -->
            <?php if ($success): ?>

                <div class="alert alert-success">
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <form method="get" action="students.php" id="student-filters" class="mb-3">
                <label class="form-label" for="student-search">Search students</label>
                <input type="search" class="form-control" name="search" id="student-search"
                       placeholder="Student ID, name, email, or username"
                       value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </form>

            <p id="student-filter-message" class="text-muted mb-3" role="status">
                <?= count($students) ?> matching <?= count($students) === 1 ? 'student' : 'students' ?>
            </p>

            <!-- Students Table -->
            <div class="table-responsive management-table-scroll" id="student-results" aria-busy="false"
                 tabindex="0" role="region" aria-labelledby="student-list-heading">

                <table class="table align-middle management-table management-students-table" role="table" aria-label="Registered students" data-preserve-table-layout>

                    <thead role="rowgroup">

                        <tr role="row">
                            <th scope="col" role="columnheader" class="text-center">Student ID</th>
                            <th scope="col" role="columnheader">Full Name</th>
                            <th scope="col" role="columnheader">Email</th>
                            <th scope="col" role="columnheader">Course</th>
                            <th scope="col" role="columnheader">Year Level</th>
                            <th scope="col" role="columnheader">Username</th>
                            <th scope="col" role="columnheader">Account Status</th>
                            <th scope="col" role="columnheader" class="text-center">Actions</th>
                        </tr>

                    </thead>

                    <tbody id="student-rows" role="rowgroup">
                        <?php require __DIR__ . '/../includes/student_rows.php'; ?>
                    </tbody>

                </table>

            </div>

        </div>

    </section>

</main>

<?php
$studentActionUseFooterDismiss = true;
require __DIR__ . '/../includes/student_action_dialog.php';
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="../assets/student-registration.js?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/student-registration.js'), 0, 12) ?>" defer></script>
<script src="../assets/student-actions.js?v=<?= substr(hash_file('sha256', __DIR__ . '/../assets/student-actions.js'), 0, 12) ?>" defer></script>
<script src="../assets/management-row-actions.js" defer></script>
<script src="../assets/library-live-filter.js"></script>
<script>
const studentRows = document.getElementById('student-rows');
const studentResults = document.getElementById('student-results');

bindLibraryLiveFilter({
    form: document.getElementById('student-filters'),
    search: document.getElementById('student-search'),
    rows: studentRows,
    results: studentResults,
    message: document.getElementById('student-filter-message'),
    countRows: () => {
        const count = studentRows.querySelectorAll('[data-student-result]').length;
        return count + (count === 1 ? ' matching student' : ' matching students');
    },
});
</script>
</body>
</html>
