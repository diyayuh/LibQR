<?php

use PHPMailer\PHPMailer\PHPMailer;

function configureLibraryMailer(PHPMailer $mail): void
{
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;

    $localCaBundle = __DIR__ . '/../config/smtp-ca.local.pem';
    if (is_readable($localCaBundle)) {
        $mail->SMTPOptions = ['ssl' => [
            'cafile' => $localCaBundle,
            'verify_peer' => true,
            'verify_peer_name' => true,
        ]];
    }

    $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
}
