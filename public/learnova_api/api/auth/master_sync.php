<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

$response = [];

try {
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        $response = ['success' => false, 'message' => 'Database connection failed'];
        echo json_encode($response);
        exit;
    }

    // Get all students
    $stmt = $db->prepare("SELECT * FROM students");
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $synced = 0;
    $updated = 0;

    foreach ($students as $student) {
        $studentId = $student['student_id'];
        $fullName = $student['first_name'] . ' ' . $student['last_name'];
        $username = strtolower($studentId);
        $email = $student['email'];
        $phone = $student['phone'];
        
        // Hash the student ID as password
        $passwordHash = password_hash($studentId, PASSWORD_DEFAULT);
        
        // Check if user exists
        $checkStmt = $db->prepare("SELECT id FROM users WHERE user_id = :user_id OR email = :email");
        $checkStmt->execute([
            ':user_id' => $studentId,
            ':email' => $email
        ]);
        $existingUser = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existingUser) {
            // Update existing user
            $updateStmt = $db->prepare("UPDATE users SET 
                name = :name,
                username = :username,
                email = :email,
                mobile_phone = :phone,
                password = :password,
                force_password_change = 1,
                updated_at = NOW()
                WHERE id = :id");
            
            $updateStmt->execute([
                ':name' => $fullName,
                ':username' => $username,
                ':email' => $email,
                ':phone' => $phone,
                ':password' => $passwordHash,
                ':id' => $existingUser['id']
            ]);
            $updated++;
        } else {
            // Insert new user
            $insertStmt = $db->prepare("INSERT INTO users (
                user_id, name, username, email, mobile_phone, 
                password, account_type, force_password_change, status, created_at
            ) VALUES (
                :user_id, :name, :username, :email, :mobile_phone,
                :password, 3, 1, 'Active', NOW()
            )");
            
            $insertStmt->execute([
                ':user_id' => $studentId,
                ':name' => $fullName,
                ':username' => $username,
                ':email' => $email,
                ':mobile_phone' => $phone,
                ':password' => $passwordHash
            ]);
            $synced++;
        }
    }

    $response = [
        'success' => true,
        'message' => 'Sync completed',
        'new_users' => $synced,
        'updated_users' => $updated,
        'total_students' => count($students)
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