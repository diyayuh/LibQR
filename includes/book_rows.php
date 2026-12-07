<?php require_once __DIR__ . '/management_row_actions.php'; ?>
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
                                                <?php
                                                $bookId = (int) $book['book_id'];
                                                renderManagementRowActions("book-actions-$bookId", $book['title'], [
                                                    ['label' => 'Edit Book', 'icon' => 'edit', 'href' => "edit_book.php?id=$bookId"],
                                                    ['label' => 'Delete Book', 'icon' => 'delete', 'href' => "delete_book.php?id=$bookId"],
                                                ]);
                                                ?>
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
