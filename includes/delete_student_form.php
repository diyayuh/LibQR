<p><strong><?= escape($student['first_name'] . ' ' . $student['last_name']) ?></strong>
    (<?= escape($student['school_id']) ?>)</p>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>
<?php if (!$blocked): ?>
    <p>This permanently deletes the student profile<?= $student['user_id'] !== null ? ' and its login account' : '' ?>.</p>
    <form method="post" action="delete_student.php?id=<?= $id ?>" class="d-flex flex-wrap gap-2">
        <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
        <button class="btn btn-danger record-edit-delete" type="submit">Delete student</button>
        <a class="btn btn-outline-secondary" href="students.php"<?php if ($dialog): ?> data-bs-dismiss="modal"<?php endif; ?>>Cancel</a>
    </form>
<?php else: ?>
    <a class="btn btn-outline-secondary" href="students.php"<?php if ($dialog): ?> data-bs-dismiss="modal"<?php endif; ?>>Return to Student Management</a>
<?php endif; ?>
