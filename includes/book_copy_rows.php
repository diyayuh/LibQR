<?php if (!$copies): ?>
    <tr><td colspan="7" class="text-center text-muted py-4">
        <?= $filters ? 'No book copies match your search and filters.' : 'No physical copies registered yet.' ?>
    </td></tr>
<?php endif; ?>
<?php foreach ($copies as $copy): ?>
    <?php
    $copyId = (int) $copy['copy_id'];
    $qrImage = bookCopyQrImage($copyId);
    ?>
    <tr>
        <td class="copy-checkbox-cell text-center">
            <label class="copy-checkbox-label">
                <input type="checkbox" class="form-check-input copy-selection m-0" value="<?= $copyId ?>"
                       aria-label="Select copy <?= $copyId ?>">
                <span class="d-sm-none fw-semibold">Select copy</span>
            </label>
        </td>
        <td><?= $copyId ?></td>
        <td class="text-break"><?= escape($copy['title']) ?></td>
        <td class="text-break"><?= escape($copy['accession_number']) ?></td>
        <td>
            <?php if ($qrImage !== null): ?>
                <img src="<?= escape($qrImage) ?>" class="qr-image" alt="QR code for copy <?= $copyId ?>" loading="lazy">
            <?php else: ?>
                <div class="qr-missing">QR not generated</div>
            <?php endif; ?>
        </td>
        <td class="text-break"><small><?= escape($copy['qr_code']) ?></small></td>
        <td>
            <span class="badge <?= $copy['status'] === 'Available' ? 'bg-success' : 'bg-warning text-dark' ?>">
                <?= escape($copy['status'] ?? 'Unknown') ?>
            </span>
        </td>
    </tr>
<?php endforeach; ?>
