<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

$db = (new Database())->getConnection();

try {
    // Insert into students
    $stmt = $db->prepare("INSERT INTO students (
        student_id, first_name, last_name, email, phone, 
        track_type, grade_level, section_id
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->execute([
        $data['student_id'],
        $data['first_name'],
        $data['last_name'],
        $data['email'],
        $data['phone'],
        $data['track_type'],
        $data['grade_level'],
        $data['section_id']
    ]);
    
    // Auto-generate password hash
    $passwordHash = password_hash($data['student_id'], PASSWORD_DEFAULT);
    $fullName = $data['first_name'] . ' ' . $data['last_name'];
    
    // Insert into users with auto-generated hash
    $stmt = $db->prepare("INSERT INTO users (
        user_id, name, username, email, mobile_phone,
        password, account_type, force_password_change, status
    ) VALUES (?, ?, ?, ?, ?, ?, 3, 1, 'Active')");
    
    $stmt->execute([
        $data['student_id'],
        $fullName,
        strtolower($data['student_id']),
        $data['email'],
        $data['phone'],
        $passwordHash  // ← Auto-generated!
    ]);
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>