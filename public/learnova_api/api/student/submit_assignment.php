<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../../config/database.php';

$user_id = isset($_POST['student_id']) ? $_POST['student_id'] : null;
$assignment_id = isset($_POST['assignment_id']) ? $_POST['assignment_id'] : null;

if (!$user_id || !$assignment_id) {
    echo json_encode(['success' => false, 'message' => 'Missing student_id or assignment_id']);
    exit;
}

try {
    // Single DB connection used throughout
    $database = new Database();
    $db = $database->getConnection();

    // Look up the actual student id by joining users -> students via email
    $stmt = $db->prepare("
        SELECT s.id FROM students s
        INNER JOIN users u ON u.email = s.email
        WHERE u.id = :user_id
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $studentRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$studentRow) {
        echo json_encode(['success' => false, 'message' => 'Student not found for user_id: ' . $user_id]);
        exit;
    }

    $student_id = $studentRow['id'];

    // Check file
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'No file uploaded']);
        exit;
    }

    // Save file
    $upload_dir = '../../uploads/assignments/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_name = time() . '_' . basename($_FILES['file']['name']);
    $file_path = $upload_dir . $file_name;

    if (!move_uploaded_file($_FILES['file']['tmp_name'], $file_path)) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
        exit;
    }

    // Check if submission already exists
    $check = $db->prepare("SELECT id FROM assignment_submissions WHERE student_id = :student_id AND assignment_id = :assignment_id");
    $check->bindParam(':student_id', $student_id);
    $check->bindParam(':assignment_id', $assignment_id);
    $check->execute();

    if ($check->rowCount() > 0) {
        $query = "UPDATE assignment_submissions 
                  SET file_path = :file_path, submitted_at = NOW(), status = 'submitted'
                  WHERE student_id = :student_id AND assignment_id = :assignment_id";
    } else {
        $query = "INSERT INTO assignment_submissions (assignment_id, student_id, file_path, submitted_at, status) 
                  VALUES (:assignment_id, :student_id, :file_path, NOW(), 'submitted')";
    }

    $stmt = $db->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->bindParam(':assignment_id', $assignment_id);
    $stmt->bindParam(':file_path', $file_path);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Assignment submitted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . implode(' ', $stmt->errorInfo())]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
}
?>