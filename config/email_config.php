<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendWorkflowEmail($toEmail, $toName, $subject, $body)
{
    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;

        // YOUR COMPANY EMAIL
        $mail->Username   = 'simphen20@gmail.com';

        // Gmail App Password
        $mail->Password   = 'soyo saua oqzk fvof';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom(
            'simphen20@gmail.com',
            'UR-HG Workflow System'
        );

        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log($mail->ErrorInfo);
        return false;
    }
}
?>