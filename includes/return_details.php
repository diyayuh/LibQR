<dl class="row text-break mb-0">
    <dt class="col-sm-4">Return ID</dt>
    <dd class="col-sm-8"><?= $detail['return_id'] === null ? '&mdash;' : (int) $detail['return_id'] ?></dd>
    <dt class="col-sm-4">Borrowing ID</dt>
    <dd class="col-sm-8"><?= (int) $detail['borrowing_id'] ?></dd>
    <dt class="col-sm-4">Student</dt>
    <dd class="col-sm-8"><?= escape($detail['first_name'] . ' ' . $detail['last_name']) ?> (<?= escape($detail['school_id']) ?>)</dd>
    <dt class="col-sm-4">Book</dt>
    <dd class="col-sm-8"><?= escape($detail['title']) ?> · <?= escape($detail['author']) ?></dd>
    <dt class="col-sm-4">ISBN</dt><dd class="col-sm-8"><?= escape($detail['isbn'] ?? '—') ?></dd>
    <dt class="col-sm-4">Copy</dt>
    <dd class="col-sm-8"><?= escape($detail['accession_number']) ?> (ID <?= (int) $detail['copy_id'] ?>)</dd>
    <dt class="col-sm-4">Borrowing date</dt><dd class="col-sm-8"><?= escape($detail['borrow_date'] ?? '—') ?></dd>
    <dt class="col-sm-4">Due date</dt><dd class="col-sm-8"><?= escape($detail['due_date']) ?></dd>
    <dt class="col-sm-4">Return date</dt><dd class="col-sm-8"><?= escape($detail['return_date'] ?? '—') ?></dd>
    <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= escape(returnStatus($detail)) ?></dd>
    <dt class="col-sm-4">Processed by</dt><dd class="col-sm-8"><?= escape($detail['returned_by'] ?? '—') ?></dd>
    <dt class="col-sm-4">Remarks</dt><dd class="col-sm-8"><?= escape($detail['remarks'] ?: '—') ?></dd>
</dl>
