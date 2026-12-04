<?php
require_once __DIR__ . '/book_creation.php';
require_once __DIR__ . '/student_accounts.php';
require_once __DIR__ . '/student_options.php';

const IMPORT_COLUMNS = [
    'books' => ['ISBN', 'Title', 'Author', 'Category', 'Publisher', 'Publication Year', 'Description', 'Total Copies'],
    'students' => ['Student ID', 'First Name', 'Middle Name', 'Last Name', 'Email', 'Course', 'Year Level'],
];
const IMPORT_MAX_BYTES = 1048576;

function parseImportCsv(string $csv, array $columns): array
{
    $csv = str_starts_with($csv, "\xEF\xBB\xBF") ? substr($csv, 3) : $csv;
    if (strlen($csv) > IMPORT_MAX_BYTES || !preg_match('//u', $csv)
        || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $csv)) {
        throw new InvalidArgumentException('Upload a UTF-8 CSV file of at most 1 MB.');
    }
    $rows = [];
    $offset = 0;
    $line = 1;
    $header = false;
    while ($offset < strlen($csv)) {
        $rowLine = $line;
        $values = [];
        do {
            // Quoted fields may contain commas, line breaks and escaped double quotes.
            if (preg_match('/\G(?:"((?:[^"]++|"")*)"|([^",\r\n]*))(,|\r\n|\n|\r|\z)/',
                $csv, $match, PREG_UNMATCHED_AS_NULL, $offset) !== 1) {
                throw new InvalidArgumentException("Malformed CSV at line $line. Check the quotation marks.");
            }
            $values[] = trim($match[1] === null ? $match[2] : str_replace('""', '"', $match[1]));
            $offset += strlen($match[0]);
            $line += preg_match_all('/\r\n|\r|\n/', $match[0]);
        } while ($match[3] === ',');
        if ($values === ['']) {
            continue;
        }
        if (!$header) {
            if (array_map('strtolower', $values) !== array_map('strtolower', $columns)) {
                throw new InvalidArgumentException('The column headers do not match the template for this module.');
            }
            $header = true;
            continue;
        }
        if (count($rows) >= 500) {
            throw new InvalidArgumentException('The file may contain at most 500 data rows.');
        }
        $rows[] = ['line' => $rowLine, 'values' => $values];
    }
    if (!$rows) {
        throw new InvalidArgumentException('The CSV contains no data rows.');
    }
    return $rows;
}

function readImportUpload(array $file, array $columns): array
{
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Choose a CSV file of at most 1 MB and try again.');
    }
    $path = $file['tmp_name'];
    if (!is_uploaded_file($path) || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
        throw new InvalidArgumentException('Choose a valid .csv upload.');
    }
    if (filesize($path) > IMPORT_MAX_BYTES) {
        throw new InvalidArgumentException('The file must be at most 1 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'], true)) {
        throw new InvalidArgumentException('The uploaded file must contain plain CSV text.');
    }
    $csv = file_get_contents($path);
    if ($csv === false) {
        throw new InvalidArgumentException('Unable to read the uploaded CSV.');
    }
    return parseImportCsv($csv, $columns);
}

function importLookup(PDO $pdo, string $sql, string $value): mixed
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$value]);
    return $stmt->fetchColumn();
}

function validateImportRow(PDO $pdo, string $type, array $row): array
{
    $columns = IMPORT_COLUMNS[$type];
    $row['status'] = 'failed';
    $row['reason'] = '';
    if (count($row['values']) !== count($columns)) {
        $row['reason'] = 'Expected ' . count($columns) . ' columns but found ' . count($row['values']) . '.';
        return $row;
    }
    $data = array_combine($columns, $row['values']);
    $errors = [];
    if ($type === 'books') {
        $required = ['ISBN', 'Title', 'Author', 'Category', 'Total Copies'];
        $limits = ['ISBN' => 30, 'Title' => 255, 'Author' => 255, 'Category' => 100, 'Publisher' => 150];
        $year = $data['Publication Year'];
        $quantity = $data['Total Copies'];
        if ($year !== '' && (!preg_match('/^[0-9]{4}$/D', $year) || (int) $year < 1901 || (int) $year > (int) date('Y'))) {
            $errors[] = 'Publication Year must be between 1901 and the current year.';
        }
        if ($quantity !== '' && (!ctype_digit($quantity) || (int) $quantity < 1 || (int) $quantity > 100)) {
            $errors[] = 'Total Copies must be a whole number from 1 to 100.';
        }
        if (strlen($data['Description']) > 65535) {
            $errors[] = 'Description exceeds the database text limit.';
        }
    } else {
        $required = ['Student ID', 'First Name', 'Last Name', 'Course', 'Year Level'];
        $limits = ['Student ID' => 50, 'First Name' => 100, 'Middle Name' => 100, 'Last Name' => 100, 'Email' => 150];
        if ($data['Student ID'] !== '' && !preg_match('/^[A-Za-z0-9-]+$/D', $data['Student ID'])) {
            $errors[] = 'Student ID may contain only letters, numbers, and hyphens.';
        }
        foreach (['First Name', 'Middle Name', 'Last Name'] as $field) {
            if ($data[$field] !== '' && !preg_match("~^[\p{L}\p{M}]+(?:[ .\x{2019}'-][\p{L}\p{M}]+)*$~uD", $data[$field])) {
                $errors[] = "$field may contain only letters separated by spaces, periods, hyphens, or apostrophes.";
            }
        }
        if (preg_match_all('/./us', trim($data['First Name'] . ' ' . $data['Middle Name'])) > 100) {
            $errors[] = 'First and middle names together must fit within 100 characters.';
        }
        if ($data['Email'] !== '' && !filter_var($data['Email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address or leave Email blank.';
        }
        if ($data['Course'] !== '' && !in_array($data['Course'], STUDENT_COURSES, true)) {
            $errors[] = 'Course must exactly match a listed registration course.';
        }
        if ($data['Year Level'] !== '' && !in_array($data['Year Level'], STUDENT_YEARS, true)) {
            $errors[] = 'Year Level must be 1st Year through 5th Year.';
        }
    }
    foreach ($required as $field) {
        if ($data[$field] === '') {
            $errors[] = "$field is required.";
        }
    }
    foreach ($limits as $field => $limit) {
        if (preg_match_all('/./us', $data[$field]) > $limit) {
            $errors[] = "$field must be at most $limit characters.";
        }
    }
    if ($errors) {
        $row['reason'] = implode(' ', $errors);
        return $row;
    }
    if ($type === 'books') {
        $category = importLookup($pdo, 'SELECT category_id FROM categories WHERE category_name = ?', $data['Category']);
        if ($category === false) {
            $row['reason'] = 'Category does not exist. Use an existing category name.';
            return $row;
        }
        $row['category_id'] = (int) $category;
        $duplicate = importLookup($pdo, 'SELECT book_id FROM books WHERE isbn = ?', $data['ISBN'])
            ? 'ISBN already exists.' : '';
    } else {
        $duplicate = importLookup($pdo, 'SELECT student_id FROM students WHERE school_id = ?', $data['Student ID'])
            ? 'Student ID already exists.' : '';
        if ($data['Email'] !== '' && importLookup($pdo, 'SELECT student_id FROM students WHERE email = ?', $data['Email'])) {
            $duplicate = trim($duplicate . ' Email address already exists.');
        }
    }
    $row['status'] = $duplicate === '' ? 'ready' : 'skipped';
    $row['reason'] = $duplicate;
    return $row;
}

function previewImport(PDO $pdo, string $type, array $rows): array
{
    $seen = [];
    $copies = 0;
    $keys = $type === 'books' ? ['ISBN' => 0] : ['Student ID' => 0, 'Email' => 4];
    foreach ($rows as &$row) {
        $row = validateImportRow($pdo, $type, $row);
        if ($row['status'] !== 'ready') {
            continue;
        }
        foreach ($keys as $field => $index) {
            $key = strtolower($row['values'][$index]);
            if ($key !== '' && isset($seen[$field][$key])) {
                $row['status'] = 'skipped';
                $row['reason'] = "$field duplicates line " . $seen[$field][$key] . ' in this file.';
                break;
            }
        }
        if ($row['status'] === 'ready') {
            foreach ($keys as $field => $index) {
                $seen[$field][strtolower($row['values'][$index])] = $row['line'];
            }
            $copies += $type === 'books' ? (int) $row['values'][7] : 0;
        }
    }
    if ($copies > 1000) {
        throw new InvalidArgumentException('One import may create at most 1,000 book copies. Split the file into smaller batches.');
    }
    return $rows;
}

function processImport(PDO $pdo, string $type, array $rows, string $qrDirectory): array
{
    foreach ($rows as &$row) {
        if ($row['status'] !== 'ready') {
            continue;
        }
        $createdFiles = [];
        try {
            // Email has no unique index, so protect the lookup while importing this account.
            if ($type === 'students') {
                $pdo->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            }
            $pdo->beginTransaction();
            $row = validateImportRow($pdo, $type, $row);
            if ($row['status'] !== 'ready') {
                $pdo->rollBack();
                continue;
            }
            if ($type === 'books') {
                [$isbn, $title, $author, , $publisher, $year, $description, $quantity] = $row['values'];
                $id = createBook($pdo, $isbn, $title, $author, $publisher === '' ? null : $publisher,
                    $year === '' ? null : $year, $row['category_id'], $description === '' ? null : $description);
                require_once __DIR__ . '/book_qr.php';
                createBookCopiesWithQr($pdo, $id, (int) $quantity, $qrDirectory, $createdFiles);
                $row['reason'] = "$quantity copies and QR images created.";
            } else {
                [$id, $first, $middle, $last, $email, $course, $year] = $row['values'];
                $username = createStudentAccount($pdo, $id, $first, $last, $email === '' ? null : $email,
                    $course, $year, trim($first . ' ' . $middle));
                $row['reason'] = 'Username: ' . $username;
            }
            $pdo->commit();
            $row['status'] = 'imported';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($createdFiles) {
                removeUncommittedBookQrs($createdFiles);
            }
            $row['status'] = 'failed';
            $row['reason'] = $type === 'books'
                ? 'Unable to save the title, copies, or QR images. No records from this row were saved.'
                : 'Unable to save the student and login account. No records from this row were saved.';
            if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                try {
                    $checked = validateImportRow($pdo, $type, $row);
                    if ($checked['status'] === 'skipped') {
                        $row = $checked;
                    }
                } catch (PDOException $lookupError) {
                    // Keep the original failure result if the duplicate cannot be confirmed.
                }
            }
            error_log('Bulk import write failed (' . get_class($exception) . ', code ' . $exception->getCode() . ').');
        }
    }
    return $rows;
}

