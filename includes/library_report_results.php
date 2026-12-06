<?php if ($reportError !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($reportError) ?></div>
<?php else: ?>
    <article id="selected-library-report" data-report-ready data-record-count="<?= count($records) ?>">
        <header class="mb-3 report-heading d-none d-print-block">
            <p class="report-print-university mb-1">Visayas State University &ndash; Isabel<br>VSU QRLibrary</p>
            <h2 class="h4 mb-2"><?= e($reportTitle) ?></h2>
            <dl class="report-metadata mb-0">
                <div><dt>Reporting period</dt><dd><?= e($period) ?> (<?= e(strtolower($dateBasis)) ?>)</dd></div>
                <div><dt>Search</dt><dd><?= $search === '' ? 'All records' : e($search) ?></dd></div>
                <div><dt>Generated</dt><dd><time datetime="<?= e($generated->format(DATE_ATOM)) ?>"><?= e($generated->format('F j, Y, g:i A')) ?> PHT</time></dd></div>
            </dl>
        </header>
        <div class="report-summary mb-3">
            <?php foreach ($summary as $label => $total): ?>
                <div><strong><?= number_format($total) ?></strong> <?= e($label) ?></div>
            <?php endforeach; ?>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 report-table">
                <thead class="table-light">
                    <tr>
                        <?php foreach ($columns as $label): ?>
                            <th scope="col"><?= e($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $record): ?>
                        <tr>
                            <?php foreach ($columns as $key => $label): ?>
                                <td><?= $record[$key] === null || $record[$key] === '' ? '&mdash;' : e($record[$key]) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$records): ?>
                        <tr><td colspan="<?= count($columns) ?>">No records match this report.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
<?php endif; ?>
