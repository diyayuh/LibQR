<?php require_once __DIR__ . '/management_row_actions.php'; ?>
<?php foreach ($students as $student): ?>
    <?php
    $qrUrl = 'student_qr.php?id=' . (int) $student['student_id'];
    $accountStatus = studentAccountStatus($student);
    $accountTone = ['Active' => 'positive', 'Inactive' => 'neutral', 'Pending Verification' => 'warning'][$accountStatus];
    ?>
    <tr data-student-result>
        <td class="text-nowrap"><?= escape($student['school_id']) ?></td>
        <td><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></td>
        <td><span class="badge management-status management-status--<?= $accountTone ?>"><?= escape($accountStatus) ?></span></td>
        <td>
            <span class="badge management-status management-status--<?= $student['has_qr'] ? 'positive' : 'neutral' ?>">
                <?= $student['has_qr'] ? 'Assigned' : 'Unassigned' ?>
            </span>
        </td>
        <td>
            <?php if ($student['has_qr']): ?>
                <?php renderManagementRowActions('student-qr-actions-' . (int) $student['student_id'],
                    $student['first_name'] . ' ' . $student['last_name'], [
                        ['label' => 'View QR', 'icon' => 'qr-code', 'href' => $qrUrl . '&view=print',
                            'dialogTitle' => 'VSU QRLibrary'],
                    ]); ?>
            <?php else: ?>
                <span class="text-body-secondary">QR unavailable</span>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
<?php if (!$students): ?>
    <tr><td colspan="5" class="text-center text-body-secondary py-4">No matching students.</td></tr>
<?php endif; ?>
