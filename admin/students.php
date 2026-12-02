<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SESSION['role'] !== 'Admin') {
    header('Location: /vsuQrLib/index.php');
    exit;
}

// Search and messages
$search = trim($_GET['search'] ?? '');

$success = '';

if (isset($_GET['added'])) {
    $success = 'Student registered successfully!';
} elseif (isset($_GET['updated'])) {
    $success = 'Student information updated successfully!';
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
        u.is_active
    FROM students s
    INNER JOIN users u ON s.user_id = u.user_id
";

$params = [];

if ($search !== '') {
    $sql .= "
        WHERE s.school_id LIKE :search
        OR s.first_name LIKE :search
        OR s.last_name LIKE :search
        OR s.email LIKE :search
        OR u.username LIKE :search
    ";

    $params['search'] = "%{$search}%";
}

$sql .= " ORDER BY s.last_name ASC, s.first_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Management | LibQR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>Student Management</h2>

            <p class="text-muted mb-0">
                View and manage registered library students.
            </p>
        </div>

        <a href="dashboard.php" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>

    </div>

    <!-- Student Table -->
    <div class="card shadow-sm">

        <div class="card-header bg-white">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                <h5 class="mb-0">Registered Students</h5>

                <a href="add_student.php" class="btn btn-primary">
                    + Add Student
                </a>

            </div>

        </div>

        <div class="card-body">

            <!-- Success Message -->
            <?php if ($success): ?>

                <div class="alert alert-success">
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <!-- Search Form -->
            <form method="GET" class="mb-3">

                <div class="input-group">

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search by student ID, name, email, or username"
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <button type="submit" class="btn btn-primary">
                        Search
                    </button>

                    <a href="students.php" class="btn btn-outline-secondary">
                        Reset
                    </a>

                </div>

            </form>

            <!-- Students Table -->
            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Username</th>
                            <th>Account Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($students) > 0): ?>

                            <?php foreach ($students as $student): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($student['school_id'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $student['first_name'] . ' ' . $student['last_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['course'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['year_level'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['username'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>

                                        <?php if ((int) $student['is_active'] === 1): ?>

                                            <span class="badge bg-success">
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">
                                                Inactive
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <a
                                            href="edit_student.php?id=<?= (int) $student['student_id'] ?>"
                                            class="btn btn-sm btn-warning"
                                        >
                                            Edit
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    No student records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- Total Students -->
            <p class="text-muted mb-0">
                Total registered students: <?= count($students) ?>
            </p>

        </div>

    </div>

</div>

</body>
</html>