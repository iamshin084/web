<?php
require_once '../../config/database.php';

$stmt = $pdo->query("SELECT 
    s.*,
    (SELECT COUNT(*) FROM assignments a WHERE a.subject_id = s.id) as total_assignments,
    (SELECT COUNT(*) FROM assignments a WHERE a.subject_id = s.id AND a.status = 'completed') as completed_assignments
    FROM subjects s");

$subjects = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'data' => ['subjects' => $subjects]
]);
?>