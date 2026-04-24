<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

$response = [];

try {
    $database = new Database();
    $db = $database->getConnection();

    // Get users with pending_hash or empty password
    $stmt = $db->prepare("SELECT u.id, u.user_id, s.student_id 
                           FROM users u 
                           JOIN students s ON u.user_id = s.student_id 
                           WHERE u.password = 'pending_hash' OR u.password = ''");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $count = 0;
    foreach ($users as $user) {
        $studentId = $user['student_id'];
        $hashedPassword = password_hash($studentId, PASSWORD_DEFAULT);
        
        $updateStmt = $db->prepare("UPDATE users SET password = :password WHERE id = :id");
        $updateStmt->execute([
            ':password' => $hashedPassword,
            ':id' => $user['id']
        ]);
        $count++;
    }

    $response = [
        'success' => true,
        'message' => "Hashed passwords for $count users",
        'users_updated' => $count
    ];

} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ];
}

echo json_encode($response);
exit;
?>