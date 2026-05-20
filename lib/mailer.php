<?php
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_mail_gmail(array $to, string $subject, string $html, string $text = '') {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        // IMPORTANT: use App Password, not real Gmail password
        $mail->Username = 'roaejhay85@gmail.com';
        $mail->Password = 'drmg aviz gimf iwmz';

        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('yourgmail@gmail.com', 'PNP Document System');

        foreach ($to as $email => $name) {
            $mail->addAddress($email, $name);
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text ?: strip_tags($html);

        return $mail->send();
    } catch (Exception $e) {
        error_log("Mailer error: " . $e->getMessage());
        return false;
    }
}
