<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/student_qr.php';

try {
    studentQrKey();
    $throwOnDatabaseConnectionFailure = true;
    require __DIR__ . '/../config/database.php';
    $find = $pdo->prepare("SELECT u.user_id
        FROM users u JOIN students s ON s.user_id = u.user_id
        LEFT JOIN student_qr_identities q ON q.user_id = u.user_id
        WHERE u.role = 'Student' AND q.user_id IS NULL AND u.user_id > ?
          AND NOT EXISTS (SELECT 1 FROM email_verifications ev WHERE ev.user_id = u.user_id)
        ORDER BY u.user_id LIMIT 200");
    $lastUserId = $assigned = 0;
    do {
        $find->execute([$lastUserId]);
        $accounts = $find->fetchAll(PDO::FETCH_COLUMN);
        foreach ($accounts as $userId) {
            $lastUserId = (int) $userId;
            if (assignStudentQr($pdo, $lastUserId)) {
                $assigned++;
            }
        }
    } while ($accounts);
    fwrite(STDOUT, "Assigned {$assigned} Student QR identities.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Student QR backfill stopped. Check the encryption key, database and migration, then rerun.\n");
    exit(1);
}
