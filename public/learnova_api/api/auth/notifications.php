<?php
/**
 * notifications.php
 * Handles GET  /notifications         → list notifications for the logged-in student
 * Handles PUT  /notifications/{id}    → mark one notification as read
 * Handles PUT  /notifications/read-all → mark all as read
 *
 * Requires:  Authorization: Bearer <token>  header on every request.
 *
 * Notification types surfaced:
 *   new_assignment   – teacher posts a new assignment for the student's section
 *   assignment_due   – assignment due within the next 24 hours (not yet submitted)
 *   submission_confirmed – student's own submission was recorded
 *   profile_update   – profile fields were changed
 *   password_change  – password was changed
 *   security_alert   – generic security event
 *   system           – system-wide notices
 *
 * The notifications table already stores manual / security entries.
 * Assignment-related notifications are auto-generated on-the-fly by
 * querying the assignments / submissions tables and inserting them if
 * they don't already exist, so the student always has up-to-date entries.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── DB config ──────────────────────────────────────────────────────────────
$host   = 'localhost';
$dbName = 'learnova++';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// ── Auth: resolve token → user ─────────────────────────────────────────────
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$token = '';
if (preg_match('/Bearer\s+(.+)/i', $authHeader, $m)) {
    $token = trim($m[1]);
}

if (empty($token)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$stmt = $pdo->prepare(
    "SELECT user_id FROM user_sessions WHERE token = ? AND expires_at > NOW() LIMIT 1"
);
$stmt->execute([$token]);
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired session']);
    exit;
}

$userId = (int) $session['user_id'];

// ── Route ──────────────────────────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// PUT /notifications/read-all
if ($method === 'PUT' && str_ends_with($uri, '/read-all')) {
    markAllRead($pdo, $userId);
    exit;
}

// PUT /notifications/{id}
if ($method === 'PUT' && preg_match('/\/notifications\/(\d+)$/', $uri, $m2)) {
    markOneRead($pdo, $userId, (int) $m2[1]);
    exit;
}

// GET /notifications
if ($method === 'GET') {
    generateAssignmentNotifications($pdo, $userId);
    listNotifications($pdo, $userId);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);


// ── Helpers ────────────────────────────────────────────────────────────────

/**
 * Auto-generate assignment-related notifications so the student always
 * sees them even if the teacher never manually sent a push.
 */
function generateAssignmentNotifications(PDO $pdo, int $userId): void
{
    // Resolve the student's section via students table
    // users.user_id stores the string student_id (e.g. "IMNHS0002")
    $stmt = $pdo->prepare(
        "SELECT s.id AS student_pk, s.section_id
           FROM students s
           JOIN users u ON u.user_id = s.student_id
          WHERE u.id = ?
          LIMIT 1"
    );
    $stmt->execute([$userId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) return;   // not a student account

    $studentPk = (int) $student['student_pk'];
    $sectionId = (int) $student['section_id'];

    // 1. New assignment notifications ──────────────────────────────────────
    // Find assignments for this section that don't have a notification yet
    $newAssignments = $pdo->prepare(
        "SELECT a.id, a.title, a.created_at
           FROM assignments a
          WHERE a.section_id = ?
            AND a.status != 'Closed'
            AND NOT EXISTS (
                SELECT 1 FROM notifications n
                 WHERE n.user_id = ?
                   AND n.type = 'new_assignment'
                   AND n.message LIKE CONCAT('%assignment_id:', a.id, '%')
            )
          ORDER BY a.created_at DESC"
    );
    $newAssignments->execute([$sectionId, $userId]);

    $insertNotif = $pdo->prepare(
        "INSERT INTO notifications (user_id, type, title, message, is_read, created_at)
              VALUES (?, ?, ?, ?, 0, ?)"
    );

    foreach ($newAssignments->fetchAll(PDO::FETCH_ASSOC) as $a) {
        $insertNotif->execute([
            $userId,
            'new_assignment',
            '📚 New Assignment Posted',
            "A new assignment has been posted: \"{$a['title']}\". Check it out now! assignment_id:{$a['id']}",
            $a['created_at'],
        ]);
    }

    // 2. Also check tasks table (tasks are linked via schedule → student's section)
    $newTasks = $pdo->prepare(
        "SELECT t.id, t.title, t.created_at
           FROM tasks t
           JOIN schedules sch ON sch.id = t.schedule_id
           JOIN class_enrollments ce ON ce.schedule_id = sch.id AND ce.student_id = ?
          WHERE NOT EXISTS (
                SELECT 1 FROM notifications n
                 WHERE n.user_id = ?
                   AND n.type = 'new_assignment'
                   AND n.message LIKE CONCAT('%task_id:', t.id, '%')
            )
          ORDER BY t.created_at DESC"
    );
    $newTasks->execute([$studentPk, $userId]);

    foreach ($newTasks->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $insertNotif->execute([
            $userId,
            'new_assignment',
            '📝 New Task Posted',
            "A new task has been posted: \"{$t['title']}\". Check it out now! task_id:{$t['id']}",
            $t['created_at'],
        ]);
    }

    // 3. Due soon (within 24 hours, not yet submitted) ─────────────────────
    $dueSoon = $pdo->prepare(
        "SELECT a.id, a.title, a.due_date
           FROM assignments a
          WHERE a.section_id = ?
            AND a.due_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 24 HOUR)
            AND NOT EXISTS (
                SELECT 1 FROM submissions s
                 WHERE s.assignment_id = a.id AND s.student_id = ?
            )
            AND NOT EXISTS (
                SELECT 1 FROM assignment_submissions s2
                 WHERE s2.assignment_id = a.id AND s2.student_id = ?
            )
            AND NOT EXISTS (
                SELECT 1 FROM notifications n
                 WHERE n.user_id = ?
                   AND n.type = 'assignment_due'
                   AND n.message LIKE CONCAT('%assignment_id:', a.id, '%')
                   AND n.created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            )"
    );
    $dueSoon->execute([$sectionId, $studentPk, $studentPk, $userId]);

    foreach ($dueSoon->fetchAll(PDO::FETCH_ASSOC) as $a) {
        $dueFormatted = date('M d, Y h:i A', strtotime($a['due_date']));
        $insertNotif->execute([
            $userId,
            'assignment_due',
            '⏰ Assignment Due Soon',
            "Your assignment \"{$a['title']}\" is due on {$dueFormatted}. Don't forget to submit! assignment_id:{$a['id']}",
            date('Y-m-d H:i:s'),
        ]);
    }

    // 4. Submission confirmed ───────────────────────────────────────────────
    // For each new submission (assignments table) without a notification
    $newSubs = $pdo->prepare(
        "SELECT s.id AS sub_id, a.title, s.submitted_at
           FROM submissions s
           JOIN assignments a ON a.id = s.assignment_id
          WHERE s.student_id = ?
            AND NOT EXISTS (
                SELECT 1 FROM notifications n
                 WHERE n.user_id = ?
                   AND n.type = 'submission_confirmed'
                   AND n.message LIKE CONCAT('%submission_id:', s.id, '%')
            )"
    );
    $newSubs->execute([$studentPk, $userId]);

    foreach ($newSubs->fetchAll(PDO::FETCH_ASSOC) as $sub) {
        $insertNotif->execute([
            $userId,
            'submission_confirmed',
            '✅ Submission Received',
            "Your submission for \"{$sub['title']}\" has been received successfully. submission_id:{$sub['sub_id']}",
            $sub['submitted_at'],
        ]);
    }

    // Same for assignment_submissions table
    $newSubs2 = $pdo->prepare(
        "SELECT s.id AS sub_id, a.title, s.submitted_at
           FROM assignment_submissions s
           JOIN assignments a ON a.id = s.assignment_id
          WHERE s.student_id = ?
            AND NOT EXISTS (
                SELECT 1 FROM notifications n
                 WHERE n.user_id = ?
                   AND n.type = 'submission_confirmed'
                   AND n.message LIKE CONCAT('%asub_id:', s.id, '%')
            )"
    );
    $newSubs2->execute([$studentPk, $userId]);

    foreach ($newSubs2->fetchAll(PDO::FETCH_ASSOC) as $sub) {
        $insertNotif->execute([
            $userId,
            'submission_confirmed',
            '✅ Submission Received',
            "Your submission for \"{$sub['title']}\" has been received successfully. asub_id:{$sub['sub_id']}",
            $sub['submitted_at'],
        ]);
    }

    // Same for task_submissions
    $newTaskSubs = $pdo->prepare(
        "SELECT ts.id AS sub_id, t.title, ts.submitted_at
           FROM task_submissions ts
           JOIN tasks t ON t.id = ts.task_id
          WHERE ts.student_id = ?
            AND NOT EXISTS (
                SELECT 1 FROM notifications n
                 WHERE n.user_id = ?
                   AND n.type = 'submission_confirmed'
                   AND n.message LIKE CONCAT('%tasksub_id:', ts.id, '%')
            )"
    );
    $newTaskSubs->execute([$userId, $userId]);

    foreach ($newTaskSubs->fetchAll(PDO::FETCH_ASSOC) as $sub) {
        $insertNotif->execute([
            $userId,
            'submission_confirmed',
            '✅ Task Submission Received',
            "Your submission for task \"{$sub['title']}\" has been received. tasksub_id:{$sub['sub_id']}",
            $sub['submitted_at'],
        ]);
    }
}

/** Return paginated, sorted notifications */
function listNotifications(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare(
        "SELECT id, type, title, message, is_read, created_at
           FROM notifications
          WHERE user_id = ?
          ORDER BY is_read ASC, created_at DESC
          LIMIT 100"
    );
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cast int columns
    foreach ($rows as &$r) {
        $r['id']      = (int) $r['id'];
        $r['is_read'] = (int) $r['is_read'];
    }

    $unread = array_sum(array_column($rows, 'is_read') === false
        ? []
        : array_map(fn($r) => $r['is_read'] === 0 ? 1 : 0, $rows));

    echo json_encode([
        'success' => true,
        'data'    => [
            'notifications'  => $rows,
            'unread_count'   => $unread,
        ],
    ]);
}

/** Mark a single notification as read (must belong to the caller) */
function markOneRead(PDO $pdo, int $userId, int $notifId): void
{
    $stmt = $pdo->prepare(
        "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$notifId, $userId]);

    echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
}

/** Mark all notifications as read for the caller */
function markAllRead(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare(
        "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0"
    );
    $stmt->execute([$userId]);

    echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
}