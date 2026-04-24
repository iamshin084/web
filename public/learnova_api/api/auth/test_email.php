<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'vendor/PHPMailer/src/Exception.php';
require_once 'vendor/PHPMailer/src/PHPMailer.php';
require_once 'vendor/PHPMailer/src/SMTP.php';

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'YOUR_GMAIL@gmail.com';
    $mail->Password = 'YOUR_APP_PASSWORD';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    
    $mail->setFrom('YOUR_GMAIL@gmail.com', 'Learnova++');
    $mail->addAddress('YOUR_GMAIL@gmail.com', 'Test');
    $mail->Subject = 'Test Email';
    $mail->Body = 'This is a test email from Learnova++!';
    
    $mail->send();
    echo "Email sent successfully!";
} catch (Exception $e) {
    echo "Email failed: {$mail->ErrorInfo}";
}
?>