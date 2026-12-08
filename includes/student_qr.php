<?php

require_once __DIR__ . '/../config/deployment_settings.php';

const STUDENT_QR_PREFIX = 'VSU-STUDENT:';

function studentQrKey(): string
{
    $settings = deploymentSettings();
    if ($settings === null && PHP_OS_FAMILY === 'Windows') {
        // The XAMPP installation directory is outside htdocs.
        $localFile = dirname(__DIR__, 3) . '/vsu-qrlibrary-student-qr.php';
        if (is_file($localFile)) {
            $settings = require $localFile;
        }
    }

    $key = is_array($settings) ? ($settings['student_qr_key'] ?? null) : null;
    if (!is_string($key) || !preg_match('/\A[0-9a-fA-F]{64}\z/', $key)) {
        throw new RuntimeException('Student QR encryption key is unavailable.');
    }
    return hex2bin($key);
}

function studentQrIdentity(PDO $pdo, int $userId): ?array
{
    $query = $pdo->prepare('SELECT token_hash, token_ciphertext, token_nonce, token_tag
        FROM student_qr_identities WHERE user_id = ?');
    $query->execute([$userId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function assignStudentQr(PDO $pdo, int $userId): bool
{
    if (studentQrIdentity($pdo, $userId)) {
        return false;
    }

    $token = random_bytes(32);
    $nonce = random_bytes(12);
    $ciphertext = openssl_encrypt($token, 'aes-256-gcm', studentQrKey(), OPENSSL_RAW_DATA,
        $nonce, $tag, (string) $userId);
    if ($ciphertext === false) {
        throw new RuntimeException('Student QR encryption failed.');
    }

    $insert = $pdo->prepare('INSERT INTO student_qr_identities
        (user_id, token_hash, token_ciphertext, token_nonce, token_tag) VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE user_id = user_id');
    $insert->execute([$userId, hash('sha256', $token, true), $ciphertext, $nonce, $tag]);
    if ($insert->rowCount() === 1) {
        return true;
    }

    // A concurrent assignment is valid. A hash collision with another account is not.
    $query = $pdo->prepare('SELECT 1 FROM student_qr_identities WHERE user_id = ? FOR UPDATE');
    $query->execute([$userId]);
    if (!$query->fetchColumn()) {
        throw new RuntimeException('Student QR could not be assigned uniquely.');
    }
    return false;
}

function studentQrPayload(array $identity, int $userId): string
{
    $token = openssl_decrypt($identity['token_ciphertext'], 'aes-256-gcm', studentQrKey(),
        OPENSSL_RAW_DATA, $identity['token_nonce'], $identity['token_tag'], (string) $userId);
    if ($token === false || !hash_equals($identity['token_hash'], hash('sha256', $token, true))) {
        throw new RuntimeException('Student QR could not be decrypted.');
    }
    return STUDENT_QR_PREFIX . bin2hex($token);
}

function identifyStudentQr(PDO $pdo, mixed $payload): array
{
    if (!is_string($payload) || strlen($payload) > 255
        || !preg_match('/\A' . STUDENT_QR_PREFIX . '([0-9a-f]{64})\z/', trim($payload), $matches)) {
        throw new DomainException('Scan or enter a valid Student QR code.');
    }

    $query = $pdo->prepare("SELECT u.user_id, s.student_id, u.is_active, u.must_change_password
        FROM student_qr_identities q
        JOIN users u ON u.user_id = q.user_id AND u.role = 'Student'
        JOIN students s ON s.user_id = u.user_id
        WHERE q.token_hash = ?");
    $query->execute([hash('sha256', hex2bin($matches[1]), true)]);
    $student = $query->fetch(PDO::FETCH_ASSOC);
    if (!$student) {
        throw new DomainException('No student account matches this QR code.');
    }
    if ((int) $student['is_active'] !== 1 || (int) $student['must_change_password'] !== 0) {
        throw new DomainException('This student account is unavailable. Confirm that its password setup is complete.');
    }
    return $student;
}
