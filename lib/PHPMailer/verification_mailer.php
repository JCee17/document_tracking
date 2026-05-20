<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'PHPMailer.php';
require_once 'SMTP.php';
require_once 'Exception.php';
require_once __DIR__ . '/../../email_config.php';

function sendVerificationEmail($to, $userName, $verificationCode) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = SMTP_PORT;
        $mail->SMTPDebug = 0;

        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($to, $userName);

        $mail->isHTML(true);
        $mail->Subject = 'Email Verification - Document Tracking System';
        $mail->Body = "
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #007bff; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background-color: #f9f9f9; }
        .verification-code { background-color: #e9ecef; padding: 15px; font-size: 24px; font-weight: bold; text-align: center; margin: 20px 0; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>Document Tracking System</h1>
            <p>Email Verification Required</p>
        </div>
        <div class='content'>
            <h2>Hello $userName,</h2>
            <p>Thank you for registering with the Document Tracking System. To complete your registration, please verify your email address by entering the verification code below:</p>
            <div class='verification-code'>$verificationCode</div>
            <p>If you did not request this registration, please ignore this email.</p>
            <p>Best regards,<br>Document Tracking System Team</p>
        </div>
        <div class='footer'>
            <p>This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        echo "Email sending failed: " . $mail->ErrorInfo . "<br>";
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}

function sendApprovalEmail($toEmail, $toName) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPDebug  = 0;

        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = 'Account Approved - PNP Region 4A Document Tracking System';
        $mail->Body = "
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #1d4ed8; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { padding: 30px; background-color: #f9f9f9; }
        .badge { background-color: #dcfce7; color: #16a34a; padding: 10px 20px; font-size: 18px; font-weight: bold; text-align: center; margin: 20px 0; border-radius: 8px; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🛡️ PNP Region 4A</h1>
            <p>Document Tracking System</p>
        </div>
        <div class='content'>
            <h2>Hello $toName,</h2>
            <p>Great news! Your account has been reviewed and <strong>approved</strong> by the administrator.</p>
            <div class='badge'>✅ Account Approved</div>
            <p>You can now log in to the PNP Region 4A Document Tracking System using your registered credentials.</p>
            <p>If you have any concerns, please contact your system administrator.</p>
            <p>Best regards,<br><strong>PNP Region 4A Admin Team</strong></p>
        </div>
        <div class='footer'>
            <p>This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Approval Email Error: ' . $mail->ErrorInfo);
        return false;
    }
}

function sendDocumentStatusEmail($toEmail, $toName, $docTitle, $refNo, $status) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPDebug  = 0;

        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $isApproved = $status === 'Approved';
        $color      = $isApproved ? '#16a34a' : '#dc2626';
        $bgColor    = $isApproved ? '#dcfce7' : '#fee2e2';
        $icon       = $isApproved ? '✅' : '❌';
        $label      = $isApproved ? 'Approved' : 'Rejected';

        $mail->isHTML(true);
        $mail->Subject = "Document $label - $refNo | PNP Region 4A";
        $mail->Body = "
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #1d4ed8; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { padding: 30px; background-color: #f9f9f9; }
        .badge { background-color: $bgColor; color: $color; padding: 10px 20px; font-size: 18px; font-weight: bold; text-align: center; margin: 20px 0; border-radius: 8px; }
        .doc-info { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin: 15px 0; }
        .doc-info p { margin: 5px 0; font-size: 14px; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🛡️ PNP Region 4A</h1>
            <p>Document Tracking System</p>
        </div>
        <div class='content'>
            <h2>Hello $toName,</h2>
            <p>Your document has been reviewed by the approving officer.</p>
            <div class='badge'>$icon Document $label</div>
            <div class='doc-info'>
                <p><strong>Reference No:</strong> $refNo</p>
                <p><strong>Title:</strong> $docTitle</p>
                <p><strong>Status:</strong> $label</p>
            </div>
            <p style='margin-top:20px;'>If you have any concerns, please contact your system administrator.</p>
            <p>Best regards,<br><strong>PNP Region 4A Admin Team</strong></p>
        </div>
        <div class='footer'>
            <p>This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Document Status Email Error: ' . $mail->ErrorInfo);
        return false;
    }
}

function sendReleasedEmail($toEmail, $toName, $docTitle, $refNo) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPDebug  = 0;

        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = "Document Released - $refNo | PNP Region 4A";
        $mail->Body = "
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #1d4ed8; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { padding: 30px; background-color: #f9f9f9; }
        .badge { background-color: #dbeafe; color: #1d4ed8; padding: 10px 20px; font-size: 18px; font-weight: bold; text-align: center; margin: 20px 0; border-radius: 8px; }
        .doc-info { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 15px; margin: 15px 0; }
        .doc-info p { margin: 5px 0; font-size: 14px; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🛡️ PNP Region 4A</h1>
            <p>Document Tracking System</p>
        </div>
        <div class='content'>
            <h2>Hello $toName,</h2>
            <p>Your document has been <strong>released</strong> and is ready for pick-up.</p>
            <div class='badge'>📦 Document Released</div>
            <div class='doc-info'>
                <p><strong>Reference No:</strong> $refNo</p>
                <p><strong>Title:</strong> $docTitle</p>
                <p><strong>Status:</strong> Released</p>
            </div>
            <p>Please proceed to the office to pick up your document.</p>
            <p>If you have any concerns, please contact your system administrator.</p>
            <p>Best regards,<br><strong>PNP Region 4A Admin Team</strong></p>
        </div>
        <div class='footer'>
            <p>This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Released Email Error: ' . $mail->ErrorInfo);
        return false;
    }
}