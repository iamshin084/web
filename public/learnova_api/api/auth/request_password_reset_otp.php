<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$GMAIL_USERNAME = 'bellaleus16@gmail.com';
$GMAIL_APP_PASSWORD = 'ekahdetvwpxizjns';

$data = json_decode(file_get_contents('php://input'), true);

$identifier = trim($data['identifier'] ?? $data['email'] ?? '');

if (empty($identifier)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your email address']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Find user by email
$stmt = $db->prepare("SELECT id, user_id, name, email FROM users WHERE email = :identifier AND account_type = 3");
$stmt->execute([':identifier' => $identifier]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => "No account found with this email address"]);
    exit;
}

$user_id = $user['id'];

// Delete old OTPs for password reset (using 'password_change' since enum doesn't have 'password_reset')
$stmt = $db->prepare("DELETE FROM otp_verifications WHERE user_id = :user_id AND purpose = 'password_change'");
$stmt->execute([':user_id' => $user_id]);

// Generate OTP
$otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

// Store OTP with purpose 'password_change' (reusing existing enum value)
$stmt = $db->prepare("INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at, is_used) 
                      VALUES (:user_id, :otp, 'password_change', DATE_ADD(NOW(), INTERVAL 10 MINUTE), 0)");
$stmt->execute([
    ':user_id' => $user_id,
    ':otp' => $otp
]);

// Send email
require_once '../../vendor/PHPMailer/src/Exception.php';
require_once '../../vendor/PHPMailer/src/PHPMailer.php';
require_once '../../vendor/PHPMailer/src/SMTP.php';

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $GMAIL_USERNAME;
    $mail->Password = $GMAIL_APP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    
    $mail->setFrom($GMAIL_USERNAME, 'Learnova++');
    $mail->addAddress($user['email'], $user['name']);
    $mail->isHTML(false);
    $mail->Subject = 'Password Reset Code - Learnova++';
    $mail->Body = "Hello {$user['name']},\n\n";
    $mail->Body .= "Your password reset verification code is: $otp\n\n";
    $mail->Body .= "This code will expire in 10 minutes.\n\n";
    $mail->Body .= "If you did not request this, please ignore this email.\n\n";
    $mail->Body .= "Regards,\nLearnova++ Team";
    
    $mail->send();
    
    $emailParts = explode('@', $user['email']);
    $maskedDestination = substr($emailParts[0], 0, 1) . '***@' . $emailParts[1];
    
    echo json_encode([
        'success' => true,
        'message' => "Verification code sent to $maskedDestination",
        'masked_destination' => $maskedDestination,
        'user_id' => $user['user_id'],
        'method' => 'email'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send email. Please try again.'
    ]);
}
exit;
?>