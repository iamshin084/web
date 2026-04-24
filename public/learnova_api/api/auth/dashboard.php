<?php
require_once '../../config/database.php';

$headers = getallheaders();
$token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');

if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// In production, validate token properly
$stmt = $pdo->query("SELECT 
    (SELECT COUNT(*) FROM subjects) as active_courses,
    (SELECT COUNT(*) FROM assignments WHERE status = 'pending') as pending_tasks,
    (SELECT COUNT(*) FROM assignments WHERE status = 'completed') as completed_tasks,
    (SELECT COUNT(*) + 1 FROM students WHERE gpa > (SELECT gpa FROM students LIMIT 1)) as rank");

$data = $stmt->fetch();

echo json_encode([
    'success' => true,
    'data' => [
        'active_courses' => $data['active_courses'],
        'pending_tasks' => $data['pending_tasks'],
        'completed_tasks' => $data['completed_tasks'],
        'rank' => $data['rank']
    ]
]);
?>