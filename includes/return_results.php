<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= escape($error) ?></div><?php endif; ?>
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
                <tr data-return-result>
                    <td class="text-break"><?= escape($record['school_id']) ?></td>
                    <td class="text-break"><?= escape($record['first_name'] . ' ' . $record['last_name']) ?></td>
                    <td class="text-break"><?= escape($record['title']) ?></td>
                    <td class="text-break"><?= escape($record['accession_number']) ?></td>
                    <td><?= escape($record['borrow_date'] ? substr($record['borrow_date'], 0, 10) : '—') ?></td>
                    <td><?= escape($record['due_date']) ?></td>
                    <td><?= escape($record['return_date'] ? substr($record['return_date'], 0, 10) : '—') ?></td>
                    <td><span class="badge <?= $status === 'Returned' ? 'text-bg-success' : 'text-bg-warning' ?>"><?= escape($status) ?></span></td>
                    <td>
                        <a class="category-icon" data-return-details aria-haspopup="dialog" title="View return details" aria-label="View return details for <?= escape($record['title']) ?>"
                           href="returns.php?<?= escape(http_build_query($urlParams + ['id' => $record['borrowing_id']])) ?>#return-details">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><use href="../assets/lucide.svg#eye"></use></svg>
                        </a>
                    </td>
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
