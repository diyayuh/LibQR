<?php

require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/loan_notifications.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$csrf = $_POST['csrf_token'] ?? null;
if (!is_string($csrf) || !verifyCSRFToken($csrf)) {
    http_response_code(403);
    exit('Invalid request. Return to the dashboard and try again.');
}

$action = $_POST['action'] ?? '';
if (!in_array($action, ['review', 'send', 'cancel'], true)) {
    http_response_code(400);
    exit('Invalid notification action.');
}

require_once __DIR__ . '/../config/database.php';

function returnToLoanNotificationDashboard(bool $openReview = false): never
{
    $location = 'dashboard.php' . ($openReview ? '?loan_email_review=1' : '') . '#loan-notification-heading';
    header('Location: ' . $location, true, 303);
    exit;
}

$sending = false;
try {
    $account = $pdo->prepare("SELECT 1 FROM users WHERE user_id = ? AND role = 'Admin' AND is_active = 1");
    $account->execute([$_SESSION['user_id']]);
    if (!$account->fetchColumn()) {
        http_response_code(403);
        exit('An active Admin account is required.');
    }

    if ($action === 'review') {
        unset($_SESSION['loan_email_review']);
        $pdo->exec("SET SESSION time_zone = '+08:00'");
        $batch = [];
        foreach (loanNotificationCandidates($pdo) as $loan) {
            if (loanNotificationHasEmail($loan)) {
                $batch[] = $loan;
                if (count($batch) === LOAN_NOTIFICATION_MANUAL_BATCH_SIZE) {
                    break;
                }
            }
        }
        if (!$batch) {
            $_SESSION['loan_email_notice'] = 'There are no eligible emails ready to send.';
            returnToLoanNotificationDashboard();
        }

        $_SESSION['loan_email_review'] = [
            'token' => bin2hex(random_bytes(32)),
            'expires_at' => time() + LOAN_NOTIFICATION_REVIEW_TTL,
            'batch' => $batch,
        ];
        returnToLoanNotificationDashboard(true);
    }

    $review = $_SESSION['loan_email_review'] ?? null;
    $token = $_POST['review_token'] ?? null;
    if (!$review || !is_string($token) || !hash_equals($review['token'], $token)) {
        $_SESSION['loan_email_notice'] = 'This review is no longer available. Open a new review to send emails.';
        returnToLoanNotificationDashboard();
    }

    // Consume once. Another Admin session or the CLI worker still shares the database lock.
    unset($_SESSION['loan_email_review']);
    if ($action === 'cancel') {
        returnToLoanNotificationDashboard();
    }
    if ($review['expires_at'] <= time()) {
        $_SESSION['loan_email_notice'] = 'This review expired. Open a new review to send emails.';
        returnToLoanNotificationDashboard();
    }

    $sending = true;
    $pdo->exec("SET SESSION time_zone = '+08:00'");
    require_once __DIR__ . '/../includes/loan_notification_mail.php';
    $results = runLoanNotifications($pdo, 'sendLoanNotification', reviewedBatch: $review['batch']);
    $_SESSION['loan_email_notice'] = $results['busy']
        ? 'Another notification batch is running. Review again after it finishes.'
        : sprintf(
            'Batch results: %d sent, %d failed, %d uncertain, %d skipped, %d deferred. Review again to process remaining eligible emails.',
            $results['sent'], $results['failed'], $results['unconfirmed'],
            $results['skipped_changed'] + $results['skipped_email'], $results['deferred']
        );
} catch (Throwable $exception) {
    error_log('Manual loan notification request failed (' . get_class($exception) . ').');
    $_SESSION['loan_email_notice'] = $sending
        ? 'The batch could not finish. Check the notification history before opening another review.'
        : 'Unable to load eligible emails at this time.';
}

returnToLoanNotificationDashboard();
