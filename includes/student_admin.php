<?php

require_once __DIR__ . '/student_accounts.php';

const STUDENT_PENDING_SQL = 'EXISTS (SELECT 1 FROM email_verifications ev WHERE ev.user_id = u.user_id)';

function studentAccountStatus(array $student): string
{
    if ((int) $student['is_active'] === 1) {
        return 'Active';
    }
    return !empty($student['pending_verification']) ? 'Pending Verification' : 'Inactive';
}

function adminStudentAccount(PDO $pdo, int $id, bool $lock = false): ?array
{
    $stmt = $pdo->prepare("SELECT s.student_id, s.school_id, s.first_name, s.last_name,
        u.user_id, u.is_active, u.student_session_version, " . STUDENT_PENDING_SQL . " AS pending_verification
        FROM students s JOIN users u ON u.user_id = s.user_id AND u.role = 'Student'
        WHERE s.student_id = ?" . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function administerStudentAccount(PDO $pdo, int $adminId, int $studentId, string $action, string $version): ?string
{
    $pdo->beginTransaction();
    try {
        $student = adminStudentAccount($pdo, $studentId, true);
        if (!$student || (string) $student['student_session_version'] !== $version) {
            throw new DomainException('The student account changed. Reopen this action and try again.');
        }
        $status = studentAccountStatus($student);
        $password = null;
        if ($action === 'reset') {
            $password = STUDENT_DEFAULT_PASSWORD;
            $stmt = $pdo->prepare("UPDATE users SET password = ?, must_change_password = 1,
                student_session_version = student_session_version + 1 WHERE user_id = ? AND role = 'Student'");
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $student['user_id']]);
            $activity = 'Reset password for student';
        } elseif (($action === 'activate' && $status === 'Inactive')
            || ($action === 'deactivate' && $status === 'Active')) {
            $stmt = $pdo->prepare("UPDATE users SET is_active = ?,
                student_session_version = student_session_version + 1 WHERE user_id = ? AND role = 'Student'");
            $stmt->execute([$action === 'activate' ? 1 : 0, $student['user_id']]);
            $activity = $action === 'activate' ? 'Activated student' : 'Deactivated student';
        } else {
            throw new DomainException('This account status does not allow the requested action.');
        }
        $pdo->prepare('INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)')
            ->execute([$adminId, $activity . ' ID ' . $student['school_id']]);
        $pdo->commit();
        return $password;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}
