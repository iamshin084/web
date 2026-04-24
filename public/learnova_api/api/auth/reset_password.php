<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';
$new_password = $data['new_password'] ?? '';

if (empty($email) || empty($new_password)) {
    echo json_encode(['success' => false, 'message' => 'Email and new password required']);
    exit;
}

if (strlen($new_password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Hash the new password
$hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);

// Update password in users table
$stmt = $db->prepare("UPDATE users SET password = :password WHERE email = :email AND account_type = 3");
$result = $stmt->execute([
    ':password' => $hashedPassword,
    ':email' => $email
]);

if ($stmt->rowCount() > 0) {
    echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'User not found']);
}
?>