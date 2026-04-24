<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

$headers = getallheaders();
$token = null;

if (isset($headers['Authorization'])) {
    $authHeader = $headers['Authorization'];
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $token = $matches[1];
    }
}

if (!$token) {
    echo json_encode(['success' => false, 'message' => 'No token provided']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$database = new Database();
$db = $database->getConnection();

// Get user from token
$stmt = $db->prepare("SELECT user_id FROM user_sessions WHERE token = :token AND expires_at > NOW()");
$stmt->execute([':token' => $token]);
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired token']);
    exit;
}

$user_id = $session['user_id'];

// Update profile
$updateQuery = "UPDATE users SET 
                name = :name, 
                username = :username, 
                mobile_phone = :phone 
                WHERE id = :user_id";
$stmt = $db->prepare($updateQuery);
$result = $stmt->execute([
    ':name' => $data['name'],
    ':username' => $data['username'],
    ':phone' => $data['mobile_phone'],
    ':user_id' => $user_id
]);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
}
?>