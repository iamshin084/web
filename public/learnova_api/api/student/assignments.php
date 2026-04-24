<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../../config/database.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get the numeric student.id by matching users.id -> email -> students.email
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : null;

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Missing user_id']);
    exit;
}

$studentStmt = $db->prepare("
    SELECT s.id FROM students s
    INNER JOIN users u ON u.email = s.email
    WHERE u.id = :user_id
");
$studentStmt->bindParam(':user_id', $user_id);
$studentStmt->execute();
$studentRow = $studentStmt->fetch(PDO::FETCH_ASSOC);

if (!$studentRow) {
    echo json_encode(['success' => false, 'message' => 'Student not found']);
    exit;
}

$student_id = $studentRow['id'];

$query = "SELECT 
    a.*,
    s.subject_name as subject_name,
    sub.status as submission_status,
    sub.score,
    sub.submitted_at,
    sub.file_path as submitted_file
    FROM assignments a
    LEFT JOIN subjects s ON a.subject_id = s.id
    LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = :student_id
    WHERE a.status = 'Pending'
    ORDER BY a.due_date ASC";

$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();

$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success' => true,
    'data' => ['assignments' => $assignments]
]);
?>