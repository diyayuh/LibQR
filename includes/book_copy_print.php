<?php
$missingImages = [];
$labels = [];
foreach ($printRecords as $copy) {
    $image = bookCopyQrImage((int) $copy['copy_id']);
    if ($image === null) {
        $missingImages[] = $copy;
    } else {
        $labels[] = ['record' => $copy, 'image' => $image];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Label Preview | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/library-theme.css">
    <link rel="stylesheet" href="../assets/book-copy-labels.css">
</head>
<body class="library-theme admin-action-buttons">
<main class="container py-4">
    <header class="copy-print-controls mb-4">
        <h1 class="h2">QR Label Preview</h1>
        <p><?= count($labels) ?> printable <?= count($labels) === 1 ? 'label' : 'labels' ?>
            out of <?= count($printRecords) + $missingRecords ?> requested.</p>
        <?php if ($printError !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= escape($printError) ?></div>
        <?php elseif (!$printRecords && !$missingRecords): ?>
            <div class="alert alert-info">No book copies match this printing option.</div>
        <?php endif; ?>
        <?php if ($missingRecords): ?>
            <p class="alert alert-warning"><?= $missingRecords ?> selected <?= $missingRecords === 1 ? 'copy no longer exists' : 'copies no longer exist' ?>.</p>
        <?php endif; ?>
        <?php if ($missingImages): ?>
            <details class="alert alert-warning">
                <summary><?= count($missingImages) ?> <?= count($missingImages) === 1 ? 'copy has' : 'copies have' ?> no stored QR image and will be skipped.</summary>
                <ul class="mt-2 mb-0">
                    <?php foreach ($missingImages as $copy): ?>
                        <li>Copy <?= (int) $copy['copy_id'] ?> · <?= escape($copy['accession_number']) ?> · <?= escape($copy['title']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endif; ?>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($labels): ?>
                <button class="btn btn-primary" type="button" id="print-copy-labels">Print labels</button>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="book_copies.php" id="cancel-copy-print">Cancel</a>
        </div>
        <p class="mt-2 text-danger" role="status" id="copy-print-status"></p>
    </header>

    <div class="copy-label-grid" aria-label="QR labels">
        <?php foreach ($labels as ['record' => $copy, 'image' => $image]): ?>
            <article class="copy-print-label">
                <img src="<?= escape($image) ?>" width="128" height="128" decoding="async"
                     alt="QR code for copy <?= (int) $copy['copy_id'] ?>">
                <div class="copy-label-text">
                    <p class="copy-label-brand">LibRA · VSU QRLibrary</p>
                    <h2><?= escape($copy['title']) ?></h2>
                    <p>Copy ID <?= (int) $copy['copy_id'] ?></p>
                    <p>Accession <?= escape($copy['accession_number']) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</main>
<script>
const printLabels = document.getElementById('print-copy-labels');
printLabels?.addEventListener('click', async () => {
    printLabels.disabled = true;
    const message = document.getElementById('copy-print-status');
    message.textContent = '';
    try {
        await Promise.all(Array.from(document.querySelectorAll('.copy-print-label img'), image => image.decode()));
        window.print();
    } catch {
        message.textContent = 'A QR image could not be loaded. Reopen the preview before printing.';
    } finally {
        printLabels.disabled = false;
    }
});
document.getElementById('cancel-copy-print').addEventListener('click', event => {
    if (window.history.length === 1) {
        event.preventDefault();
        const destination = event.currentTarget.href;
        window.close();
        setTimeout(() => window.location.assign(destination), 100);
    }
});
</script>
</body>
</html>
