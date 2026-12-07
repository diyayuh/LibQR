<?php foreach ($students as $student): ?>
    <?php $qrUrl = 'student_qr.php?id=' . (int) $student['student_id']; ?>
    <tr data-student-result>
        <td class="text-nowrap"><?= escape($student['school_id']) ?></td>
        <td><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></td>
        <td><?= escape(studentAccountStatus($student)) ?></td>
        <td><?= $student['has_qr'] ? 'Assigned' : 'Unassigned' ?></td>
        <td>
            <?php if ($student['has_qr']): ?>
                <div class="d-flex flex-wrap gap-2 record-edit-delete">
                    <a class="btn btn-sm btn-outline-primary" href="<?= escape($qrUrl . '&view=print') ?>"
                       data-student-dialog="VSU QRLibrary">View QR</a>
                </div>
            <?php else: ?>
                <span class="text-body-secondary">QR unavailable</span>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
<?php if (!$students): ?>
    <tr><td colspan="5" class="text-center text-body-secondary py-4">No matching students.</td></tr>
<?php endif; ?>
