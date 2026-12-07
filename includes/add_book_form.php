<?php if ($error): ?>
    <div class="alert alert-danger" role="alert">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<form method="POST" action="add_book.php"
      enctype="multipart/form-data">

    <input type="hidden"
           name="csrf_token"
           value="<?= e($csrfToken) ?>">

    <div class="row g-3">

        <div class="col-md-6">
            <label class="form-label">
                Book Title *
            </label>

            <input type="text"
                   name="title"
                   class="form-control"
                   maxlength="255"
                   value="<?= e($_POST['title'] ?? '') ?>"
                   required>
        </div>

        <div class="col-md-6">
            <label class="form-label">
                ISBN *
            </label>

            <input type="text"
                   name="isbn"
                   class="form-control"
                   maxlength="20"
                   value="<?= e($_POST['isbn'] ?? '') ?>"
                   required>
        </div>

        <div class="col-md-6">
            <label class="form-label">
                Author *
            </label>

            <input type="text"
                   name="author"
                   class="form-control"
                   value="<?= e($_POST['author'] ?? '') ?>"
                   required>
        </div>

        <div class="col-md-6">
            <label class="form-label">
                Publisher
            </label>

            <input type="text"
                   name="publisher"
                   class="form-control"
                   value="<?= e($_POST['publisher'] ?? '') ?>">
        </div>

        <div class="col-md-6">
            <label class="form-label">
                Publication Year
            </label>

            <input type="number"
                   name="publication_year"
                   class="form-control"
                   min="1000"
                   max="<?= date('Y') ?>"
                   value="<?= e($_POST['publication_year'] ?? '') ?>">
        </div>

        <div class="col-md-6">
            <label class="form-label">
                Category *
            </label>

            <select name="category_id"
                    class="form-select"
                    required>

                <option value="">
                    Select Category
                </option>

                <?php foreach ($categories as $cat): ?>

                    <option
                        value="<?= e($cat['category_id']) ?>"
                        <?= (string)($_POST['category_id'] ?? '') ===
                            (string)$cat['category_id']
                            ? 'selected' : '' ?>>

                        <?= e($cat['category_name']) ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <div class="col-12">
            <label class="form-label">
                Book Description
            </label>

            <textarea name="description"
                      class="form-control"
                      rows="4"><?= e($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="col-12">
            <label class="form-label">
                Book Cover Image
            </label>

            <input type="file"
                   name="cover_image"
                   class="form-control"
                   accept=".jpg,.jpeg,.png,.webp">

            <small class="text-muted">
                JPG, PNG, or WEBP. Maximum size: 2MB.
            </small>
        </div>

    </div>

    <hr class="my-4">

    <div class="d-flex gap-2">

        <button type="submit"
                class="btn btn-primary px-4">
            Save Book
        </button>

        <a href="books.php"
           class="btn btn-outline-secondary"<?= $dialog ? ' data-bs-dismiss="modal"' : '' ?>>
            Cancel
        </a>

    </div>

</form>
