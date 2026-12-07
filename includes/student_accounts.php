<?php
require_once __DIR__ . '/student_qr.php';

const STUDENT_DEFAULT_PASSWORD = 'A1b2C3d4';

function createStudentAccount(PDO $pdo, string $schoolId, string $firstName, string $lastName,
    ?string $email, string $course, string $yearLevel, ?string $storedFirstName = null): string
{
    // Generate username from first name
    $usernameBase = strtolower($firstName);

    // Convert accented characters where possible
    if (function_exists('iconv')) {
        $converted = iconv(
            'UTF-8',
            'ASCII//TRANSLIT//IGNORE',
            $usernameBase
        );

        if ($converted !== false) {
            $usernameBase = strtolower($converted);
        }
    }

    // Keep only letters and numbers
    $usernameBase = preg_replace(
        '/[^a-z0-9]/',
        '',
        $usernameBase
    );

    // Fallback if the name cannot produce a username
    if ($usernameBase === '') {
        $usernameBase = 'student';
    }

    // Limit base length to fit users.username VARCHAR(50)
    $usernameBase = substr($usernameBase, 0, 40);

    // Find an available username
    $username = $usernameBase;
    $counter = 2;

    $checkUsername = $pdo->prepare(
        "SELECT user_id FROM users WHERE username = ? LIMIT 1"
    );

    while (true) {
        $checkUsername->execute([$username]);

        if (!$checkUsername->fetch()) {
            break;
        }

        $username = $usernameBase . $counter;
        $counter++;
    }

    // Hash the default password
    $hashedPassword = password_hash(
        STUDENT_DEFAULT_PASSWORD,
        PASSWORD_DEFAULT
    );

    // Create student login account
    $userStmt = $pdo->prepare(
        "INSERT INTO users
        (username, password, role, is_active, must_change_password)
        VALUES (?, ?, 'Student', 1, 1)"
    );

    $userStmt->execute([
        $username,
        $hashedPassword
    ]);

    $userId = $pdo->lastInsertId();

    // Create student profile
    $studentStmt = $pdo->prepare(
        "INSERT INTO students
        (user_id, school_id, first_name, last_name, email, course, year_level)
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    $studentStmt->execute([
        $userId,
        $schoolId,
        $storedFirstName ?? $firstName,
        $lastName,
        $email,
        $course,
        $yearLevel
    ]);

    assignStudentQr($pdo, (int) $userId);
    return $username;
}
