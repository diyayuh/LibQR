<?php if ($student['username'] !== null): ?>
    <p class="text-muted">Username <strong><?= escape($student['username']) ?></strong></p>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= escape($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form method="post" action="edit_student.php?id=<?= $id ?>">
    <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
    <div class="row g-3">
        <?php foreach ($fields as $key => [$label, $inputType, $limit]): ?>
            <div class="col-12 col-md-6">
                <label class="form-label" for="<?= $key ?>"><?= $label ?></label>
                <input class="form-control" id="<?= $key ?>" name="<?= $key ?>"
                       type="<?= $inputType ?>" maxlength="<?= $limit ?>"
                       value="<?= escape($values[$key]) ?>"
                       <?= in_array($key, ['school_id', 'first_name', 'last_name'], true) ? 'required' : '' ?>>
            </div>
        <?php endforeach; ?>
        <?php foreach ($choices as $key => [$label, $placeholder, $options]): ?>
            <?php
            $current = (string) $student[$key];
            $legacy = $current !== '' && !in_array($current, $options, true);
            $selected = in_array($values[$key], $options, true) ? $values[$key] : $current;
            ?>
            <div class="col-12 col-md-6">
                <label class="form-label" for="<?= $key ?>"><?= $label ?></label>
                <select class="form-select" name="<?= $key ?>" id="<?= $key ?>">
                    <?php if ($current === ''): ?>
                        <option value=""><?= $placeholder ?></option>
                    <?php elseif ($legacy): ?>
                        <option value="<?= escape($current) ?>" <?= $selected === $current ? 'selected' : '' ?>>
                            <?= escape($current) ?> (current value)
                        </option>
                    <?php endif; ?>
                    <?php foreach ($options as $option): ?>
                        <option value="<?= escape($option) ?>" <?= $selected === $option ? 'selected' : '' ?>>
                            <?= escape($option) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-4">
        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="btn btn-outline-secondary" href="students.php"<?php if ($dialog): ?> data-bs-dismiss="modal"<?php endif; ?>>Cancel</a>
    </div>
</form>
