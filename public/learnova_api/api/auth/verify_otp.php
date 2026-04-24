<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

$headers = getallheaders();
$token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');

if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'No token provided']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$otp = $data['otp'] ?? '';

if (empty($otp)) {
    echo json_encode(['success' => false, 'message' => 'OTP is required']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Verify OTP
$stmt = $db->prepare("SELECT id FROM otp_verifications 
                      WHERE user_id = (SELECT user_id FROM user_sessions WHERE token = :token)
                      AND otp_code = :otp 
                      AND expires_at > NOW() 
                      AND is_used = 0");
$stmt->execute([':token' => $token, ':otp' => $otp]);
$otpRecord = $stmt->fetch(PDO::FETCH_ASSOC);

if ($otpRecord) {
    // Mark OTP as used
    $stmt = $db->prepare("UPDATE otp_verifications SET is_used = 1 WHERE id = :id");
    $stmt->execute([':id' => $otpRecord['id']]);
    
    echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP']);
}
?>