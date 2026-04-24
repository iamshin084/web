<?php
header('Content-Type: application/json');
require_once '../../config/database.php';

// Get token from Authorization header
$headers = getallheaders();
$token = null;

if (isset($headers['Authorization'])) {
    $authHeader = $headers['Authorization'];
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $token = $matches[1];
    }
}

if (!$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No token provided']);
    exit;
}

// Verify token and get user
$database = new Database();
$db = $database->getConnection();

$query = "SELECT user_id FROM user_sessions WHERE token = :token AND expires_at > NOW()";
$stmt = $db->prepare($query);
$stmt->bindParam(':token', $token);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired token']);
    exit;
}

$session = $stmt->fetch(PDO::FETCH_ASSOC);
$user_id = $session['user_id'];

// Update the force_password_change flag (FIXED column name)
$updateQuery = "UPDATE users SET force_password_change = 0 WHERE id = :user_id";
$updateStmt = $db->prepare($updateQuery);
$updateStmt->bindParam(':user_id', $user_id);

if ($updateStmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Password change flag updated']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update flag']);
}
?>