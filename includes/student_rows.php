<?php if (count($students) > 0): ?>

    <?php foreach ($students as $student): ?>

        <tr role="row" data-student-result>

            <td role="cell" class="text-center text-nowrap">
                <div class="student-records-value">
                    <?= htmlspecialchars($student['school_id'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            </td>

            <td role="cell">
                <div class="student-records-value">
                    <?= htmlspecialchars(
                        $student['first_name'] . ' ' . $student['last_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>
            </td>

            <td role="cell">
                <div class="student-records-value">
                    <?= htmlspecialchars($student['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </div>
            </td>

            <td role="cell">
                <div class="student-records-value">
                    <?= htmlspecialchars($student['course'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </div>
            </td>

            <td role="cell">
                <div class="student-records-value">
                    <?= htmlspecialchars($student['year_level'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </div>
            </td>

            <td role="cell">
                <div class="student-records-value">
                    <?= htmlspecialchars($student['username'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            </td>

            <td role="cell">
                <div class="student-records-value">

                    <?php if ((int) $student['is_active'] === 1): ?>

                        <span class="badge bg-success">
                            Active
                        </span>

                    <?php else: ?>

                        <span class="badge bg-danger">
                            Inactive
                        </span>

                    <?php endif; ?>

                </div>
            </td>

            <td role="cell">
                <div class="student-records-value">
                    <div class="d-flex justify-content-center gap-2 record-edit-delete">
                        <a href="edit_student.php?id=<?= (int) $student['student_id'] ?>"
                           class="btn btn-sm btn-outline-primary" data-student-dialog="Edit Student">Edit</a>
                        <a href="delete_student.php?id=<?= (int) $student['student_id'] ?>"
                           class="btn btn-sm btn-outline-danger" data-student-dialog="Delete Student">Delete</a>
                    </div>
                </div>
            </td>

        </tr>

    <?php endforeach; ?>

<?php else: ?>

    <tr role="row">
        <td role="cell" colspan="8" class="text-center text-muted py-4">
            No student records found.
        </td>
    </tr>

<?php endif; ?>
