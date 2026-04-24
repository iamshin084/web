<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

// PHPMailer use statements MUST be at the top
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ============================================
// PRODUCTION CONFIGURATION - CHANGE THESE
// ============================================
$GMAIL_USERNAME = 'bellaleus16@gmail.com';
$GMAIL_APP_PASSWORD = 'ekahdetvwpxizjns'; // NO SPACES
// ============================================

$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';
$method = $data['method'] ?? 'email';

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Email is required']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$stmt = $db->prepare("SELECT id, email, mobile_phone, name FROM users WHERE email = :email");
$stmt->execute([':email' => $email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

$user_id = $user['id'];
$otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

// Delete old OTPs
$stmt = $db->prepare("DELETE FROM otp_verifications WHERE user_id = :user_id AND purpose = 'password_change'");
$stmt->execute([':user_id' => $user_id]);

// Store new OTP
$stmt = $db->prepare("INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at) 
                      VALUES (:user_id, :otp, 'password_change', DATE_ADD(NOW(), INTERVAL 10 MINUTE))");
$stmt->execute([
    ':user_id' => $user_id,
    ':otp' => $otp
]);

$message = "";
$success = true;
$verificationId = (string)$user_id;

if ($method === 'sms') {
    // SMS will be handled by Firebase Phone Auth in Flutter
    $phone = $user['mobile_phone'];
    $message = "SMS OTP will be sent to your phone via Firebase";
    $success = true;
} else {
    // EMAIL: Send real email using PHPMailer
    // Only require the files when needed
    require_once '../../vendor/PHPMailer/src/Exception.php';
    require_once '../../vendor/PHPMailer/src/PHPMailer.php';
    require_once '../../vendor/PHPMailer/src/SMTP.php';
    
    $mail = new PHPMailer(true);
    try {
        // Gmail SMTP Configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $GMAIL_USERNAME;
        $mail->Password = $GMAIL_APP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->SMTPDebug = 0;
        
        // Email content
        $mail->setFrom($GMAIL_USERNAME, 'Learnova++');
        $mail->addAddress($email, $user['name']);
        $mail->isHTML(false);
        $mail->Subject = 'Password Change Verification - Learnova++';
        $mail->Body = "Hello {$user['name']},\n\n";
        $mail->Body .= "You requested to change your password.\n";
        $mail->Body .= "Your OTP code is: $otp\n\n";
        $mail->Body .= "This code expires in 10 minutes.\n\n";
        $mail->Body .= "If you did not request this, please contact support immediately.\n\n";
        $mail->Body .= "Regards,\nLearnova++ Team";
        
        $mail->send();
        $message = "OTP sent to your email: $email";
        $success = true;
        
    } catch (Exception $e) {
        $success = false;
        $message = "Failed to send email. Please try again.";
        // Log error for debugging
        error_log("Email failed: " . $mail->ErrorInfo);
    }
}

echo json_encode([
    'success' => $success,
    'message' => $message,
    'verification_id' => $verificationId,
    'otp' => $otp,
    'method' => $method
]);
exit;
?>