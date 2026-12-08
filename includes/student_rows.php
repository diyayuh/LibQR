<?php require_once __DIR__ . '/management_row_actions.php'; ?>
<?php if (count($students) > 0): ?>

    <?php foreach ($students as $student): ?>
        <?php
        $studentId = (int) $student['student_id'];
        $status = studentAccountStatus($student);
        $actionsId = 'student-actions-' . $studentId;
        $studentName = $student['first_name'] . ' ' . $student['last_name'];
        $courseName = studentCourseName((string) ($student['course'] ?? ''));
        $courseLabel = STUDENT_COURSE_ABBREVIATIONS[$courseName] ?? $courseName;
        ?>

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
                    <?php if ($courseLabel !== $courseName): ?>
                        <span title="<?= escape($courseName) ?>"><?= escape($courseLabel) ?></span>
                    <?php else: ?>
                        <?= escape($courseLabel) ?>
                    <?php endif; ?>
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

                    <span class="badge management-status management-status--<?= ['Active' => 'positive', 'Inactive' => 'neutral', 'Pending Verification' => 'warning'][$status] ?>">
                        <?= escape($status) ?>
                    </span>

                </div>
            </td>

            <td role="cell" class="text-center">
                <div class="student-records-value">
                    <?php renderManagementRowActions($actionsId, $studentName, [
                        ['label' => 'Edit Student', 'icon' => 'edit', 'href' => "edit_student.php?id=$studentId"],
                        ['label' => 'Reset Password', 'icon' => 'lock', 'href' => "student_account.php?id=$studentId&action=reset"],
                        ['label' => 'Delete Student', 'icon' => 'delete', 'href' => "delete_student.php?id=$studentId"],
                    ]); ?>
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
