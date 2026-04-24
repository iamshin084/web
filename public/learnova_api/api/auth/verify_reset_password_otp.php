<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

$identifier = trim($data['identifier'] ?? $data['email'] ?? '');
$otp = trim($data['otp'] ?? '');
$new_password = $data['new_password'] ?? '';
$verifyOnly = isset($data['verify_only']) && $data['verify_only'] === true;

if (empty($identifier) || empty($otp)) {
    echo json_encode(['success' => false, 'message' => 'Identifier and OTP are required']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection error']);
    exit;
}

// Find user
$isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;

if ($isEmail) {
    $stmt = $db->prepare("SELECT id, user_id, name, email FROM users WHERE email = :identifier AND account_type = 3");
    $stmt->execute([':identifier' => $identifier]);
} else {
    $normalizedPhone = preg_replace('/[\s\-]/', '', $identifier);
    $stmt = $db->prepare("SELECT id, user_id, name, email FROM users WHERE REPLACE(REPLACE(mobile_phone, ' ', ''), '-', '') = :identifier AND account_type = 3");
    $stmt->execute([':identifier' => $normalizedPhone]);
}

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Verify OTP - Using 'password_change' purpose
$stmt = $db->prepare("SELECT id FROM otp_verifications 
                      WHERE user_id = :user_id 
                        AND otp_code = :otp 
                        AND purpose = 'password_change'
                        AND is_used = 0
                        AND expires_at > NOW()");
$stmt->execute([
    ':user_id' => $user['id'], 
    ':otp' => $otp
]);
$otpRecord = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$otpRecord) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired verification code']);
    exit;
}

if ($verifyOnly) {
    echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
    exit;
}

// Reset password
if (empty($new_password) || strlen($new_password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
    exit;
}

$hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);

// Update password AND reset force_password_change flag to 0
$stmt = $db->prepare("UPDATE users SET password = :password, force_password_change = 0 WHERE id = :user_id");
$result = $stmt->execute([
    ':password' => $hashedPassword, 
    ':user_id' => $user['id']
]);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Failed to update password']);
    exit;
}

// Mark OTP as used
$stmt = $db->prepare("UPDATE otp_verifications SET is_used = 1 WHERE id = :id");
$stmt->execute([':id' => $otpRecord['id']]);

echo json_encode([
    'success' => true,
    'message' => 'Password reset successfully. You can now log in with your new password.'
]);
?>