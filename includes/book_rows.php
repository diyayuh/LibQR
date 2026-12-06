<?php if (count($books) > 0): ?>

                                    <?php foreach ($books as $book): ?>

                                        <tr data-book-result>

                                            <td>
                                                <?= e($book['isbn']) ?>
                                            </td>

                                            <td class="fw-semibold">
                                                <?= e($book['title']) ?>
                                            </td>

                                            <td>
                                                <?= e($book['author']) ?>
                                            </td>

                                            <td>
                                                <?= e($book['category_name'] ?? 'Uncategorized') ?>
                                            </td>

                                            <td>
                                                <?= (int)$book['total_copies'] ?>
                                            </td>

                                            <td>
                                                <span class="badge bg-success">
                                                    <?= (int)$book['available_copies'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap flex-sm-nowrap gap-2 record-edit-delete">
                                                    <a class="btn btn-sm btn-outline-primary" href="edit_book.php?id=<?= (int) $book['book_id'] ?>">Edit</a>
                                                    <a class="btn btn-sm btn-outline-danger" href="delete_book.php?id=<?= (int) $book['book_id'] ?>">Delete</a>
                                                </div>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="7"
                                            class="text-center text-muted py-5">

                                            No books found.

                                        </td>
                                    </tr>

                                <?php endif; ?>
