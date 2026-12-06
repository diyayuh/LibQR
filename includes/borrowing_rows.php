<?php if ($borrowings): ?>
    <?php foreach ($borrowings as $record): ?>
        <tr data-borrowing-result>
            <td><?= e($record['borrowing_id']) ?></td>

            <td>
                <?= e($record['first_name'] . ' ' . $record['last_name']) ?>
            </td>

            <td><?= e($record['school_id']) ?></td>

            <td><?= e($record['title']) ?></td>

            <td><?= e($record['accession_number']) ?></td>

            <td><?= e($record['borrow_date']) ?></td>

            <td><?= e($record['due_date']) ?></td>

            <td>
                <?php if ($record['status'] === 'Borrowed'): ?>
                    <span class="badge bg-primary">Borrowed</span>
                <?php elseif ($record['status'] === 'Overdue'): ?>
                    <span class="badge bg-danger">Overdue</span>
                <?php elseif ($record['status'] === 'Returned'): ?>
                    <span class="badge bg-success">Returned</span>
                <?php else: ?>
                    <span class="badge bg-secondary">
                        <?= e($record['status']) ?>
                    </span>
                <?php endif; ?>
            </td>

            <td><?= e($record['processed_by_name'] ?? 'N/A') ?></td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr>
        <td colspan="9" class="text-center text-muted py-4">
            No borrowing records found.
        </td>
    </tr>
<?php endif; ?>
