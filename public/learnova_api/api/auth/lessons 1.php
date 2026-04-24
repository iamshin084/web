<?php
// learnova_api/api/auth/lessons.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ── DB Config ─────────────────────────────────────────────────────────────────
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'learnova++');
define('DB_USER', 'root');
define('DB_PASS', '');   // change if your MySQL has a password

// ── PDO Connection ────────────────────────────────────────────────────────────
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB connection failed: ' . $e->getMessage()]);
    exit();
}

// ── Token Auth ────────────────────────────────────────────────────────────────
function getAuthenticatedUser(PDO $pdo, string $token): ?array {
    $stmt = $pdo->prepare("
        SELECT u.id, u.user_id, u.name, u.account_type
        FROM user_sessions us
        JOIN users u ON us.user_id = u.id
        WHERE us.token = ?
          AND us.is_active = 1
          AND us.expires_at > NOW()
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    return $row ?: null;
}

$token = null;
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (preg_match('/Bearer\s+(.+)/i', $authHeader, $m)) {
    $token = trim($m[1]);
} elseif (!empty($_GET['token'])) {
    $token = trim($_GET['token']);
}

if (!$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No token provided']);
    exit();
}

$user = getAuthenticatedUser($pdo, $token);
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired token']);
    exit();
}

// ── GET: Fetch ALL lessons ────────────────────────────────────────────────────
// No enrollment filter — all students see all lessons.
// schedules.faculty_id is a VARCHAR (e.g. "200001") matching users.user_id.

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $stmt = $pdo->query("
        SELECT
            l.id,
            l.title,
            l.description,
            l.content,
            l.file_path,
            l.file_type,
            l.created_at,
            l.updated_at,
            s.course_code  AS subject_code,
            s.course_name  AS subject_name,
            u.name         AS professor
        FROM lessons l
        JOIN schedules s ON l.schedule_id = s.id
        JOIN users u     ON u.user_id = s.faculty_id
        ORDER BY l.created_at DESC
    ");
    $lessons = $stmt->fetchAll();

    $scheme  = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $baseUrl = $scheme . '://' . $host . '/learnova_api/';

    foreach ($lessons as &$lesson) {
        $lesson['file_url']       = !empty($lesson['file_path'])
            ? $baseUrl . ltrim($lesson['file_path'], '/')
            : null;
        $lesson['date_formatted'] = date('m/d/Y', strtotime($lesson['created_at']));
    }
    unset($lesson);

    echo json_encode(['success' => true, 'data' => $lessons]);
    exit();
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);