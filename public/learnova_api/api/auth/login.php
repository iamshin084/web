<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../config/database.php';

// Get raw POST data
$rawData = file_get_contents('php://input');
$data = json_decode($rawData, true);

// Debug logging
error_log("Raw input: " . $rawData);
error_log("Decoded data: " . print_r($data, true));

$email = isset($data['email']) ? trim($data['email']) : '';
$password = isset($data['password']) ? $data['password'] : '';

if (empty($email) || empty($password)) {
    echo json_encode([
        'success' => false, 
        'message' => 'Email and Password required',
        'debug' => ['received_email' => $email, 'received_password' => !empty($password)]
    ]);
    exit;
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Query from USERS table
$stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
$stmt->execute([':email' => $email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
    exit;
}

// Verify password
$passwordMatch = false;

// Check if password is hashed (starts with $2y$)
if (strpos($user['password'], '$2y$') === 0) {
    $passwordMatch = password_verify($password, $user['password']);
} else {
    // For plain text passwords (temporary)
    $passwordMatch = ($password === $user['password']);
}

if ($passwordMatch) {
    // Generate token
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    // Save token to user_sessions table
    $stmt = $db->prepare("INSERT INTO user_sessions (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)");
    $stmt->execute([
        ':user_id' => $user['id'],
        ':token' => $token,
        ':expires_at' => $expires_at
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'token' => $token,
        'force_password_change' => (bool)$user['force_password_change'],
        'user' => [
            'id' => $user['id'],
            'user_id' => $user['user_id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'],
            'mobile_phone' => $user['mobile_phone'] ?? '',
            'account_type' => $user['account_type'],
            'force_password_change' => (bool)$user['force_password_change']
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
}
?>