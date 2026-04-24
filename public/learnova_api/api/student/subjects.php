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

$stmt = $pdo->query("SELECT 
    s.*,
    COALESCE((SELECT COUNT(*) FROM assignments a WHERE a.subject_id = s.id), 0) as total_assignments,
    COALESCE((SELECT COUNT(*) FROM assignments a WHERE a.subject_id = s.id AND a.status = 'completed'), 0) as completed_assignments
    FROM subjects s");

$subjects = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'data' => ['subjects' => $subjects]
]);
?>