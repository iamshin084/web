<?php
require_once '../../config/database.php';

function getBearerToken() {
    $headers = getallheaders();
    if (isset($headers['Authorization'])) {
        return str_replace('Bearer ', '', $headers['Authorization']);
    }
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        return str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']);
    }
    if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return str_replace('Bearer ', '', $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }
    return null;
}

$token = getBearerToken();

if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$student_id = $_GET['student_id'] ?? '';

if (empty($student_id)) {
    echo json_encode(['success' => false, 'message' => 'Student ID required']);
    exit;
}

$stmt = $pdo->prepare("SELECT 
    (SELECT COUNT(*) FROM subjects) as active_courses,
    (SELECT COUNT(*) FROM assignments WHERE status = 'pending') as pending_tasks,
    (SELECT COUNT(*) FROM assignments WHERE status = 'completed') as completed_tasks,
    (SELECT COUNT(*) FROM students) as total_students");
$stmt->execute();
$data = $stmt->fetch();

echo json_encode([
    'success' => true,
    'data' => [
        'active_courses'  => $data['active_courses'],
        'pending_tasks'   => $data['pending_tasks'],
        'completed_tasks' => $data['completed_tasks'],
        'total_students'  => $data['total_students']
    ]
]);
?>