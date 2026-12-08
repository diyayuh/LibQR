<?php if ($books): ?>
    <?php foreach ($books as $book): ?>
        <?php
        $cover = basename($book['cover_image'] ?? '');
        $availableCopies = (int) $book['available_copies'];
        $totalCopies = (int) $book['total_copies'];
        $description = trim($book['description'] ?? '');
        ?>
        <article class="card catalog-book" data-catalog-result>
            <?php if ($cover !== '' && is_file(__DIR__ . '/../uploads/book_covers/' . $cover)): ?>
                <img src="../uploads/book_covers/<?= e(rawurlencode($cover)) ?>" class="catalog-cover" alt="" loading="lazy">
            <?php else: ?>
                <div class="catalog-cover catalog-cover-placeholder">No cover available</div>
            <?php endif; ?>

            <div class="catalog-book-body">
                <h3 class="catalog-book-title"><?= e($book['title']) ?></h3>
                <p class="catalog-secondary mb-1">By <?= e($book['author']) ?></p>
                <p class="catalog-secondary mb-2"><?= e($book['category_name'] ?? 'Uncategorized') ?></p>

                <div class="catalog-availability">
                    <?php if ($availableCopies > 0): ?>
                        <span class="badge catalog-available">Available</span>
                    <?php else: ?>
                        <span class="badge catalog-unavailable">Unavailable</span>
                    <?php endif; ?>
                    <span class="catalog-secondary"><?= $availableCopies ?> of <?= $totalCopies ?> copies</span>
                </div>

                <details class="catalog-book-details">
                    <summary>Book details</summary>
                    <p class="catalog-secondary mb-1">Publisher: <?= e($book['publisher'] ?? 'N/A') ?></p>
                    <p class="catalog-secondary mb-1">Year: <?= e($book['publication_year'] ?? 'N/A') ?></p>
                    <?php if ($description !== ''): ?>
                        <p class="catalog-secondary mb-0"><?= e($description) ?></p>
                    <?php endif; ?>
                </details>
            </div>
        </article>
    <?php endforeach; ?>
<?php else: ?>
    <div class="card catalog-empty p-4 text-center">
        <h3 class="h5">No books found</h3>
        <p class="catalog-secondary mb-0">Try another search term or category.</p>
    </div>
<?php endif; ?>
