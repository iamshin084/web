<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../config/database.php';

echo "Starting sync...<br>";

try {
    $db = (new Database())->getConnection();
    echo "Database connected successfully!<br>";
    
    // Get all students
    $query = "SELECT s.* FROM students s 
              LEFT JOIN users u ON s.student_id = u.user_id 
              WHERE u.user_id IS NULL OR u.force_password_change = 0";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($students) . " students to sync<br>";
    
    $synced = 0;
    
    foreach ($students as $student) {
        $studentId = $student['student_id'];
        $fullName = $student['first_name'] . ' ' . $student['last_name'];
        $passwordHash = password_hash($studentId, PASSWORD_DEFAULT);
        
        $insertQuery = "INSERT INTO users (
            user_id, name, username, email, mobile_phone, 
            password, account_type, force_password_change, status
        ) VALUES (
            :user_id, :name, :username, :email, :mobile_phone,
            :password, 3, 1, 'Active'
        ) ON DUPLICATE KEY UPDATE
            password = :password,
            force_password_change = 1,
            updated_at = NOW()";
        
        $insertStmt = $db->prepare($insertQuery);
        $insertStmt->execute([
            ':user_id' => $studentId,
            ':name' => $fullName,
            ':username' => strtolower($studentId),
            ':email' => $student['email'],
            ':mobile_phone' => $student['phone'],
            ':password' => $passwordHash
        ]);
        
        $synced++;
        echo "✅ Synced: $studentId (Password: $studentId)<br>";
    }
    
    echo "<br>━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━<br>";
    echo "Sync completed! Synced $synced student(s)<br>";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━<br>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>