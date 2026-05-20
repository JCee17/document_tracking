<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'PHPMailer.php';
require_once 'SMTP.php';
require_once 'Exception.php';
require_once __DIR__ . '/../../email_config.php'; // Load email configuration

function sendApprovalEmail($to, $userName, $username) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = SMTP_PORT;

        // Recipients
        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($to, $userName);

        // Content
        $mail->isHTML(false);
        $mail->Subject = 'Account Approved - Ready to Login';
        $mail->Body = "
Dear $userName,

Your account has been approved and is now ready for login.

You can now access the Document Tracking System at: " . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost') . "/login.php

Username: $username

If you have any questions, please contact your administrator.

Best regards,
Document Tracking System Administrator
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}
?>
