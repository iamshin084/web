<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

// Get token from header
$headers = getallheaders();
$token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');

if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'No token provided']);
    exit;
}

// Get user from token (simplified - you should validate properly)
$data = json_decode(file_get_contents('php://input'), true);
$method = $data['method'] ?? '';

if (!in_array($method, ['sms', 'email'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid method. Choose sms or email']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get user email and phone from users table
$stmt = $db->prepare("SELECT email, mobile_phone FROM users WHERE id = (SELECT user_id FROM user_sessions WHERE token = :token)");
$stmt->execute([':token' => $token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Generate 6-digit OTP
$otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

// Store OTP in database
$stmt = $db->prepare("INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at) 
                      VALUES ((SELECT id FROM users WHERE email = :email), :otp, 'verification', DATE_ADD(NOW(), INTERVAL 10 MINUTE))");
$stmt->execute([':email' => $user['email'], ':otp' => $otp]);

// Send OTP based on chosen method
if ($method === 'sms') {
    $phone = $user['mobile_phone'];
    // Send SMS using Firebase or any SMS service
    // For now, we'll just log it
    error_log("SMS OTP sent to $phone: $otp");
    $message = "OTP sent to your mobile number: $phone";
} else {
    $email = $user['email'];
    // Send email
    $subject = "Your OTP Code - Learnova++";
    $body = "Your OTP code is: $otp\n\nThis code expires in 10 minutes.\n\nIf you didn't request this, please ignore.";
    mail($email, $subject, $body);
    $message = "OTP sent to your email: $email";
}

echo json_encode([
    'success' => true,
    'message' => $message,
    'otp' => $otp // For testing only - remove in production
]);
?>