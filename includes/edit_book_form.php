<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form method="post" action="edit_book.php?id=<?= $id ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
    <div class="row g-3">
        <?php foreach ($fields as $key => [$label, $limit]): ?>
            <div class="col-12 col-md-6">
                <label class="form-label" for="<?= $key ?>"><?= $label ?></label>
                <input class="form-control" id="<?= $key ?>" name="<?= $key ?>"
                       maxlength="<?= $limit ?>" value="<?= escape($values[$key]) ?>"
                       <?= $key === 'title' || $key === 'author' || ($key === 'isbn' && $book['isbn'] !== null) ? 'required' : '' ?>>
            </div>
        <?php endforeach; ?>
        <div class="col-md-6">
            <label class="form-label" for="category_id">Category</label>
            <select class="form-select" id="category_id" name="category_id" <?= $book['category_id'] !== null ? 'required' : '' ?>>
                <option value=""><?= $book['category_id'] === null ? 'Uncategorized' : 'Select a category' ?></option>
                <?php foreach ($categories as $categoryOption): ?>
                    <option value="<?= (int) $categoryOption['category_id'] ?>"
                            <?= $values['category_id'] === (string) $categoryOption['category_id'] ? 'selected' : '' ?>>
                        <?= escape($categoryOption['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="publication_year">Publication year</label>
            <input class="form-control" id="publication_year" name="publication_year"
                   inputmode="numeric" maxlength="4" value="<?= escape($values['publication_year']) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4"><?= escape($values['description']) ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label" for="cover_image">Replace cover image (optional)</label>
            <input class="form-control" id="cover_image" name="cover_image" type="file"
                   accept="image/jpeg,image/png,image/webp" aria-describedby="cover-help">
            <div id="cover-help" class="form-text">JPG, PNG, or WEBP, up to 2 MB. Leave blank to keep the current cover.</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-4">
        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="btn btn-outline-secondary" href="books.php"<?= $dialog ? ' data-bs-dismiss="modal"' : '' ?>>Cancel</a>
    </div>
</form>
