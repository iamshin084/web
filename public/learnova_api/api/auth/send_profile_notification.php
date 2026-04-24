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
    echo json_encode(['success' => false]);
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get user info
$stmt = $db->prepare("SELECT u.*, u.email, u.mobile_phone 
                      FROM users u 
                      JOIN user_sessions s ON u.id = s.user_id 
                      WHERE s.token = :token");
$stmt->execute([':token' => $token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    // Send email notification
    $subject = "Profile Updated - Learnova++";
    $body = "Hello {$user['name']},\n\n";
    $body .= "Your profile information has been successfully updated.\n\n";
    $body .= "If you did not make this change, please contact support immediately.\n\n";
    $body .= "Regards,\nLearnova++ Team";
    
    mail($user['email'], $subject, $body);
    
    // TODO: Send SMS notification
    // Send SMS to $user['mobile_phone']
    
    // Store notification in database
    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, title, message) 
                          VALUES (:user_id, 'profile_update', 'Profile Updated', 
                          'Your profile information has been updated successfully.')");
    $stmt->execute([':user_id' => $user['id']]);
}

echo json_encode(['success' => true]);
?>