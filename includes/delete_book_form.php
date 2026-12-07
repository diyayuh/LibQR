<p><strong><?= escape($book['title']) ?></strong>
    <?php if ($book['isbn'] !== null): ?>(ISBN <?= escape($book['isbn']) ?>)<?php endif; ?>
</p>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>
<?php if (!$blocked): ?>
    <p>This permanently deletes the title and its <?= count($bookCopies) ?>
        <?= count($bookCopies) === 1 ? 'copy' : 'copies' ?>. QR labels for deleted copies will stop working.</p>
    <form method="post" action="delete_book.php?id=<?= $id ?>" class="d-flex flex-wrap gap-2">
        <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
        <button class="btn btn-danger record-edit-delete" type="submit">Delete book</button>
        <a class="btn btn-outline-secondary" href="books.php"<?= $dialog ? ' data-bs-dismiss="modal"' : '' ?>>Cancel</a>
    </form>
<?php else: ?>
    <a class="btn btn-outline-secondary" href="books.php"<?= $dialog ? ' data-bs-dismiss="modal"' : '' ?>>Return to Book Management</a>
<?php endif; ?>
