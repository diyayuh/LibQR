<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/library_mailer.php';

class LoanNotificationSMTP extends SMTP
{
    public bool $mayHaveBeenAccepted = false;

    protected function sendCommand($command, $commandstring, $expect)
    {
        if ($command !== 'DATA END') {
            return parent::sendCommand($command, $commandstring, $expect);
        }

        // A lost reply to the final DATA command can hide a delivery the relay already accepted.
        $this->mayHaveBeenAccepted = true;
        $accepted = parent::sendCommand($command, $commandstring, $expect);
        if (!$accepted && preg_match('/^[45][0-9]{2}[ -]/', $this->getLastReply())) {
            $this->mayHaveBeenAccepted = false;
        }
        return $accepted;
    }
}

function loanNotificationMessage(array $loan): array
{
    $intro = 'Hello ' . $loan['student_name'] . ",\n\n";
    $book = 'Book: ' . $loan['book_title'] . "\n";
    $dueDate = 'Due date: ' . $loan['due_date'] . "\n";

    if ($loan['notification_type'] === 'DUE_REMINDER') {
        return [
            'VSU QRLibrary – Upcoming Book Return Reminder',
            $intro . ((int) $loan['days_overdue'] === -1
                ? "Your book is due tomorrow.\n\n" : "Your book is due in two days.\n\n") . $book
                . 'Date borrowed: ' . substr((string) $loan['borrow_date'], 0, 10) . "\n"
                . $dueDate . "\nPlease return the book on or before the due date.\n\nVSU QRLibrary",
        ];
    }

    return [
        'VSU QRLibrary – Overdue Book Notification',
        $intro . "Your book is overdue.\n\n" . $book . $dueDate
            . 'Days overdue: ' . (int) $loan['days_overdue']
            . "\n\nPlease return the book as soon as possible.\n\nVSU QRLibrary",
    ];
}

function sendLoanNotification(array $loan): array
{
    $smtp = new LoanNotificationSMTP();
    $smtp->Timelimit = 10;
    $mail = new PHPMailer(true);
    $mail->setSMTPInstance($smtp);
    $mail->Timeout = 10;
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    try {
        configureLibraryMailer($mail);
        $mail->addAddress($loan['recipient_email']);
        [$mail->Subject, $mail->Body] = loanNotificationMessage($loan);
        if ($mail->send()) {
            return ['SENT', null];
        }
    } catch (Throwable) {
        // Store a classification instead of a provider transcript or credentials.
    } finally {
        $mail->smtpClose();
    }

    return $smtp->mayHaveBeenAccepted
        ? ['UNCONFIRMED', 'SMTP acceptance could not be confirmed. Check the provider before retrying.']
        : ['FAILED', 'SMTP failed before accepting this message.'];
}
