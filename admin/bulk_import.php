<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/bulk_import.php';

$type = $_GET['type'] ?? '';
if (!is_string($type) || !isset(IMPORT_COLUMNS[$type])) {
    http_response_code(404);
    exit('Import module not found.');
}
$columns = IMPORT_COLUMNS[$type];
$route = 'bulk_import.php?type=' . $type;
$label = $type === 'books' ? 'Books' : 'Students';

if (isset($_GET['template']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $type . '-import-template.csv"');
    header('X-Content-Type-Options: nosniff');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, $columns, ',', '"', '', "\r\n");
    fclose($output);
    exit;
}

$error = '';
$sessionKey = 'bulk_import_' . $type;
$state = $_SESSION[$sessionKey] ?? [];
if (($state['expires'] ?? 0) < time() || ($state['owner'] ?? null) !== (string) $_SESSION['user_id']) {
    unset($_SESSION[$sessionKey]);
    $state = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token. Refresh the page and try again.');
    }

    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'preview') {
            unset($_SESSION[$sessionKey]);
            $state = [];
            $rows = readImportUpload($_FILES['csv'] ?? [], $columns);
            require_once __DIR__ . '/../config/database.php';
            $state = [
                'owner' => (string) $_SESSION['user_id'],
                'rows' => previewImport($pdo, $type, $rows),
                'nonce' => bin2hex(random_bytes(32)),
                'expires' => time() + 1200,
                'complete' => false,
            ];
        } elseif ($action === 'import') {
            $nonce = $_POST['nonce'] ?? null;
            if (empty($state['nonce']) || !is_string($nonce) || !hash_equals($state['nonce'], $nonce)) {
                throw new InvalidArgumentException('This preview expired or was already imported. Upload the CSV again.');
            }
            unset($_SESSION[$sessionKey]);
            unset($state['nonce']);
            require_once __DIR__ . '/../config/database.php';
            set_time_limit(120);
            $state['rows'] = processImport($pdo, $type, $state['rows'], __DIR__ . '/../uploads/qr_codes');
            $state['complete'] = true;
            $state['expires'] = time() + 1200;
        } else {
            throw new InvalidArgumentException('Select a CSV file to preview.');
        }
        $_SESSION[$sessionKey] = $state;
        header('Location: ' . $route, true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Bulk import request failed (' . get_class($exception) . ', code ' . $exception->getCode() . ').');
        $error = 'The import request could not be completed. Upload the CSV again to preview the remaining records.';
        $state = [];
    }
}

$rows = $state['rows'] ?? [];
$complete = $state['complete'] ?? false;
$counts = ['ready' => 0, 'imported' => 0, 'failed' => 0, 'skipped' => 0];
foreach ($rows as $row) {
    $counts[$row['status']]++;
}
$statusLabels = [
    'ready' => ['Valid', 'text-bg-success'],
    'imported' => ['Imported', 'text-bg-success'],
    'failed' => [$complete ? 'Failed' : 'Invalid', 'text-bg-danger'],
    'skipped' => [$complete ? 'Skipped duplicate' : 'Duplicate', 'text-bg-warning'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulk Import <?= escape($label) ?> | VSU QRLibrary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php require __DIR__ . '/../includes/library_styles.php'; ?>
</head>
<body class="library-theme library-shell admin-action-buttons">
<?php
$libraryNavigationParent = $type . '.php';
require __DIR__ . '/../includes/library_navigation.php';
?>

<main class="container-fluid px-3 px-lg-4 py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="h2 mb-0">Bulk Import <?= escape($label) ?></h1>
        <a href="<?= escape($route . '&template=1') ?>" class="btn btn-outline-primary">Download CSV template</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
    <?php endif; ?>

    <section class="card mb-4" aria-labelledby="upload-heading">
        <div class="card-body">
            <h2 class="h5" id="upload-heading">Upload a CSV</h2>
            <p class="text-muted">Use the template headers and save as CSV UTF-8. In Excel, format ISBN or Student ID as text before entering values to preserve leading zeros. Limits are 1 MB and 500 rows<?= $type === 'books' ? ', with up to 1,000 total copies' : '' ?>.</p>
            <?php if ($type === 'books'): ?>
                <p class="text-muted">Use an existing category name. Enter 1–100 copies per title. Publisher, publication year, and description are optional.</p>
            <?php else: ?>
                <p class="text-muted">Email and middle name are optional. Middle names are saved with first names. Students must change their default password at first login.</p>
                <details class="mb-3">
                    <summary>Accepted course and year values</summary>
                    <ul class="mt-2 mb-2">
                        <?php foreach (STUDENT_COURSES as $course): ?>
                            <li><?= escape($course) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="mb-0"><?= escape(implode(', ', STUDENT_YEARS)) ?></p>
                </details>
            <?php endif; ?>
            <form method="post" action="<?= escape($route) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
                <input type="hidden" name="action" value="preview">
                <label for="csv-file" class="form-label">CSV file</label>
                <div class="d-flex flex-wrap flex-sm-nowrap gap-2">
                    <input class="form-control" id="csv-file" name="csv" type="file" accept=".csv,text/csv" required>
                    <button class="btn btn-primary text-nowrap" type="submit">Preview CSV</button>
                </div>
            </form>
        </div>
    </section>

    <?php if ($rows): ?>
        <section class="card" aria-labelledby="results-heading">
            <div class="card-body">
                <h2 class="h5" id="results-heading"><?= $complete ? 'Import summary' : 'Import preview' ?></h2>
                <p class="mb-3">
                    <strong><?= count($rows) ?></strong> total rows detected ·
                    <strong><?= $complete ? $counts['imported'] : $counts['ready'] ?></strong> <?= $complete ? 'successfully imported' : 'valid' ?> ·
                    <strong><?= $counts['failed'] ?></strong> <?= $complete ? 'failed' : 'invalid' ?> ·
                    <strong><?= $counts['skipped'] ?></strong> <?= $complete ? 'skipped duplicates' : 'duplicates' ?>
                </p>
                <?php if (!$complete && $counts['ready'] > 0): ?>
                    <form method="post" action="<?= escape($route) ?>" class="mb-3">
                        <input type="hidden" name="csrf_token" value="<?= escape(generateCSRFToken()) ?>">
                        <input type="hidden" name="action" value="import">
                        <input type="hidden" name="nonce" value="<?= escape($state['nonce']) ?>">
                        <p class="text-muted mb-2">Confirm to import only the valid rows shown below.</p>
                        <button class="btn btn-primary" type="submit">Confirm import (<?= $counts['ready'] ?>)</button>
                    </form>
                <?php endif; ?>
                <div class="table-responsive" tabindex="0" role="region" aria-label="CSV records">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">CSV line</th>
                                <th scope="col">Status</th>
                                <th scope="col">Details</th>
                                <?php foreach ($columns as $column): ?>
                                    <th scope="col"><?= escape($column) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <?php [$text, $color] = $statusLabels[$row['status']]; ?>
                                <tr>
                                    <th scope="row"><?= (int) $row['line'] ?></th>
                                    <td><span class="badge <?= $color ?>"><?= escape($text) ?></span></td>
                                    <td><div class="text-break" style="min-width: 12rem"><?= escape($row['reason']) ?></div></td>
                                    <?php foreach ($columns as $index => $column): ?>
                                        <td><div class="text-break" style="min-width: 6rem; max-width: 24rem"><?= escape($row['values'][$index] ?? '') ?></div></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>
</body>
</html>

