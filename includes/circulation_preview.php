<?php
$bookDetails = [
    'Author' => $book['author'],
    'Accession number' => $book['accession_number'],
    'Copy ID' => $book['copy_id'],
    'Category' => $book['category_name'] ?? null,
];
$status = $loan ? ($loan['display_status'] === 'Borrowed' ? 'Current' : $loan['display_status']) : $book['status'];
$statusLabel = $loan ? 'Loan status' : 'Availability status';
$personDetails = [];
if ($person) {
    $personDetails = [
        $loan ? 'Current borrower' : 'Student' => $person['first_name'] . ' ' . $person['last_name'],
        'Student ID' => $person['school_id'],
        'Borrowed date' => $loan['borrow_date'] ?? $borrowDate,
        'Due date' => $loan['due_date'] ?? $dueDate,
    ];
}
?>
<dialog class="circulation-preview" id="circulation-preview" aria-labelledby="circulation-preview-heading" open>
    <div class="modal-content">
        <header class="circulation-preview-header">
            <h2 class="modal-title fs-5" id="circulation-preview-heading"><?= $mode === 'return' ? 'Return Book' : 'Borrow Book' ?></h2>
            <form method="dialog">
                <button type="submit" class="circulation-preview-close" aria-label="Close transaction preview">
                    <svg class="library-icon" aria-hidden="true"><use href="../assets/lucide.svg#x"></use></svg>
                </button>
            </form>
        </header>
        <div class="circulation-preview-body">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
            <?php endif; ?>
            <section class="circulation-preview-summary" aria-label="Book details">
                <div class="circulation-preview-book">
                    <h3><?= escape($book['title']) ?></h3>
                    <span class="circulation-preview-status<?= $status === 'Overdue' ? ' is-overdue' : '' ?>">
                        <span class="visually-hidden"><?= escape($statusLabel) ?>: </span><?= escape($status) ?>
                    </span>
                </div>
                <dl class="circulation-preview-details">
                    <?php foreach ($bookDetails as $label => $value): ?>
                        <div>
                            <dt><?= escape($label) ?></dt>
                            <dd><?= $value === null || $value === '' ? '&mdash;' : escape($value) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>
            <?php if ($personDetails): ?>
                <section class="circulation-preview-summary" aria-labelledby="circulation-person-heading">
                    <h3 id="circulation-person-heading">Loan details</h3>
                    <dl class="circulation-preview-details">
                        <?php foreach ($personDetails as $label => $value): ?>
                            <div>
                                <dt><?= escape($label) ?></dt>
                                <dd><?= $value === null || $value === '' ? '&mdash;' : escape($value) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </section>
            <?php endif; ?>
            <?php if ($confirmation): ?>
                <form method="post" action="<?= escape($route) ?>">
                    <input type="hidden" name="csrf_token" value="<?= escape($csrf) ?>">
                    <input type="hidden" name="nonce" value="<?= escape($confirmation['nonce']) ?>">
                    <?php if ($mode === 'return'): ?>
                        <label class="form-label" for="remarks">Return remarks (optional)</label>
                        <textarea class="form-control" id="remarks" name="remarks" maxlength="500" rows="2"></textarea>
                    <?php endif; ?>
                    <div class="circulation-preview-actions">
                        <button class="btn btn-outline-secondary" type="submit" name="action" value="cancel" formnovalidate>Cancel</button>
                        <button class="btn btn-primary" type="submit" name="action" value="confirm"><?= $mode === 'return' ? 'Confirm Return' : 'Confirm Borrowing' ?></button>
                    </div>
                </form>
            <?php elseif ($mode === 'borrow' && ($students || $qrSelection)): ?>
                <form method="post" action="<?= escape($route) ?>">
                    <input type="hidden" name="csrf_token" value="<?= escape($csrf) ?>">
                    <input type="hidden" name="action" value="review_borrow">
                    <input type="hidden" name="copy_id" value="<?= (int) $copy['copy_id'] ?>">
                    <div class="circulation-preview-fields">
                        <?php if (!$qrSelection): ?>
                        <div class="circulation-preview-student">
                            <label class="form-label" for="circulation-student">Student</label>
                            <select class="form-select" id="circulation-student" name="student_id" required>
                                <option value="">Select by student ID or name</option>
                                <?php foreach ($students as $entry): ?>
                                    <option value="<?= (int) $entry['student_id'] ?>" <?= $selectedStudent === (int) $entry['student_id'] ? 'selected' : '' ?>>
                                        <?= escape($entry['school_id'] . ' · ' . $entry['last_name'] . ', ' . $entry['first_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div>
                            <label class="form-label" for="borrow-date">Borrowing date</label>
                            <input class="form-control" type="date" id="borrow-date" name="borrow_date" value="<?= escape($borrowDate) ?>" required>
                        </div>
                        <div>
                            <label class="form-label" for="due-date">Due date</label>
                            <input class="form-control" type="date" id="due-date" name="due_date" value="<?= escape($dueDate) ?>" required>
                        </div>
                    </div>
                    <div class="circulation-preview-actions">
                        <a class="btn btn-outline-secondary" href="<?= escape($route) ?>">Cancel</a>
                        <button class="btn btn-primary" type="submit">Review Borrowing</button>
                    </div>
                </form>
            <?php elseif ($mode === 'borrow' && $error === ''): ?>
                <p class="mb-0">No active Student accounts are available.</p>
                <div class="circulation-preview-actions">
                    <a class="btn btn-outline-secondary" href="<?= escape($route) ?>">Cancel</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</dialog>
