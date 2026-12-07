<?php if ($books): ?>

    <?php foreach ($books as $book): ?>

        <div class="col-sm-6 col-md-4 col-lg-3" data-catalog-result>

            <div class="card h-100">

                <?php
                $cover = $book['cover_image'] ?? '';
                $coverPath = '../uploads/book_covers/' . basename($cover);
                ?>

                <?php if ($cover && is_file(__DIR__ . '/../uploads/book_covers/' . basename($cover))): ?>
                    <img
                        src="<?= e($coverPath) ?>"
                        class="library-book-cover"
                        alt="<?= e($book['title']) ?>"
                    >
                <?php else: ?>
                    <div class="library-book-cover d-flex align-items-center justify-content-center">
                        <span class="text-muted">No Cover Available</span>
                    </div>
                <?php endif; ?>

                <div class="card-body d-flex flex-column">

                    <h3 class="card-title"><?= e($book['title']) ?></h3>

                    <p class="text-muted small mb-2">
                        By <?= e($book['author']) ?>
                    </p>

                    <p class="small mb-1">
                        <strong>Category:</strong>
                        <?= e($book['category_name'] ?? 'Uncategorized') ?>
                    </p>

                    <p class="small mb-2">
                        <strong>Publisher:</strong>
                        <?= e($book['publisher'] ?? 'N/A') ?>
                    </p>

                    <p class="small mb-3">
                        <strong>Year:</strong>
                        <?= e($book['publication_year'] ?? 'N/A') ?>
                    </p>

                    <div class="mt-auto">

                        <p class="small mb-2">
                            Available Copies:
                            <strong><?= (int)$book['available_copies'] ?></strong>
                            / <?= (int)$book['total_copies'] ?>
                        </p>

                        <?php if ((int)$book['available_copies'] > 0): ?>
                            <span class="badge bg-success">Available</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Unavailable</span>
                        <?php endif; ?>

                    </div>

                </div>
            </div>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <h3 class="card-title">No books found</h3>
                <p class="text-muted mb-0">
                    Try another search term or category.
                </p>
            </div>
        </div>
    </div>

<?php endif; ?>
