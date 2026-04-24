<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$otp = $data['otp'] ?? '';
$newPassword = $data['new_password'] ?? '';
$userId = $data['user_id'] ?? '';

if (empty($userId) || empty($otp) || empty($newPassword)) {
    echo json_encode(['success' => false, 'message' => 'User ID, OTP, and new password required']);
    exit;
}

if (strlen($newPassword) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Verify OTP from database
$stmt = $db->prepare("SELECT id FROM otp_verifications 
                      WHERE user_id = :user_id 
                      AND otp_code = :otp 
                      AND purpose = 'password_change'
                      AND expires_at > NOW() 
                      AND is_used = 0");
$stmt->execute([
    ':user_id' => $userId,
    ':otp' => $otp
]);
$otpRecord = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$otpRecord) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP']);
    exit;
}

// Mark OTP as used
$stmt = $db->prepare("UPDATE otp_verifications SET is_used = 1 WHERE id = :id");
$stmt->execute([':id' => $otpRecord['id']]);

// Hash and update password
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
$stmt = $db->prepare("UPDATE users SET password = :password, force_password_change = 0 WHERE id = :user_id");
$stmt->execute([
    ':password' => $hashedPassword,
    ':user_id' => $userId
]);

echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
exit;
?>