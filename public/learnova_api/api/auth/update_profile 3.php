<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../config/database.php';

// ── Token extraction ──────────────────────────────────────────────────────
$token = null;

if (function_exists('getallheaders')) {
    $headers = array_change_key_case(getallheaders(), CASE_LOWER);
    if (isset($headers['authorization'])) {
        if (preg_match('/Bearer\s(\S+)/', $headers['authorization'], $m)) {
            $token = $m[1];
        }
    }
}
if (!$token && isset($_SERVER['HTTP_AUTHORIZATION'])) {
    if (preg_match('/Bearer\s(\S+)/', $_SERVER['HTTP_AUTHORIZATION'], $m)) {
        $token = $m[1];
    }
}
if (!$token && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
    if (preg_match('/Bearer\s(\S+)/', $_SERVER['REDIRECT_HTTP_AUTHORIZATION'], $m)) {
        $token = $m[1];
    }
}

if (!$token) {
    echo json_encode(['success' => false, 'message' => 'No token provided']);
    exit;
}

// ── Parse request body ────────────────────────────────────────────────────
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['mobile_phone']) || !isset($data['parent_name'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate mobile_phone
if (!ctype_digit($data['mobile_phone'])) {
    echo json_encode(['success' => false, 'message' => 'Mobile number must contain digits only']);
    exit;
}
if (strlen($data['mobile_phone']) < 10) {
    echo json_encode(['success' => false, 'message' => 'Mobile number must be at least 10 digits']);
    exit;
}

$mobile_phone = $data['mobile_phone'];
$parent_name  = trim($data['parent_name']);    // matches DB column name
$remove_photo = !empty($data['remove_photo']);

// ── Profile picture handling ──────────────────────────────────────────────
// Column name is `profile_picture` in both users and students tables
$profile_picture_path = null;   // new path to store, or null = no change
$deleted_old_path     = null;   // old path to delete after commit

$upload_dir = __DIR__ . '/../../uploads/profile_photos/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

if (!empty($data['profile_picture'])) {
    // Client sends base64-encoded image + MIME type
    $mime = $data['profile_picture_mime'] ?? 'image/jpeg';
    $ext  = ($mime === 'image/png') ? 'png' : 'jpg';
    $raw  = base64_decode($data['profile_picture'], true);

    if ($raw === false || strlen($raw) < 100) {
        echo json_encode(['success' => false, 'message' => 'Invalid image data']);
        exit;
    }

    // Validate it's actually an image via GD
    $tmpFile = tempnam(sys_get_temp_dir(), 'prof_');
    file_put_contents($tmpFile, $raw);
    $imgInfo = @getimagesize($tmpFile);
    unlink($tmpFile);

    if (!$imgInfo || !in_array($imgInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP])) {
        echo json_encode(['success' => false, 'message' => 'Uploaded file is not a valid image']);
        exit;
    }

    // Enforce max size: 3 MB
    if (strlen($raw) > 3 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Image must be under 3 MB']);
        exit;
    }

    $filename             = uniqid('photo_', true) . '.' . $ext;
    $profile_picture_path = 'uploads/profile_photos/' . $filename;

    if (file_put_contents($upload_dir . $filename, $raw) === false) {
        echo json_encode(['success' => false, 'message' => 'Failed to save image']);
        exit;
    }
}

// ── DB connection ──────────────────────────────────────────────────────────
$database = new Database();
$db       = $database->getConnection();

// ── Resolve user from token ───────────────────────────────────────────────
$stmt = $db->prepare(
    "SELECT user_id FROM user_sessions
     WHERE token = :token AND expires_at > NOW() AND is_active = 1
     LIMIT 1"
);
$stmt->execute([':token' => $token]);
$session = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    // Clean up newly saved file if token invalid
    if ($profile_picture_path) {
        @unlink($upload_dir . basename($profile_picture_path));
    }
    echo json_encode(['success' => false, 'message' => 'Invalid or expired token']);
    exit;
}

$user_id = $session['user_id'];

// ── Fetch user details ─────────────────────────────────────────────────────
$stmt = $db->prepare(
    "SELECT user_id AS uid_str, account_type, profile_picture
     FROM users WHERE id = :id LIMIT 1"
);
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    if ($profile_picture_path) {
        @unlink($upload_dir . basename($profile_picture_path));
    }
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

$uid_str      = $user['uid_str'];
$account_type = (int)$user['account_type'];
$old_photo    = $user['profile_picture'];    // existing path, may be null

// Determine what to write into profile_picture column
if ($profile_picture_path !== null) {
    // New picture uploaded — schedule old for deletion
    $photo_to_save    = $profile_picture_path;
    $deleted_old_path = $old_photo;
} elseif ($remove_photo) {
    // Explicit removal
    $photo_to_save    = null;
    $deleted_old_path = $old_photo;
} else {
    // No change — keep existing
    $photo_to_save = $old_photo;
}

// ── Begin transaction ──────────────────────────────────────────────────────
$db->beginTransaction();

try {
    // 1. Update users table — profile_picture + parent_name + mobile_phone
    $stmt = $db->prepare(
        "UPDATE users
         SET mobile_phone   = :mobile_phone,
             parent_name    = :parent_name,
             profile_picture = :profile_picture,
             updated_at     = NOW()
         WHERE id = :user_id"
    );
    $stmt->execute([
        ':mobile_phone'    => $mobile_phone,
        ':parent_name'     => $parent_name,
        ':profile_picture' => $photo_to_save,
        ':user_id'         => $user_id,
    ]);

    // 2. Students-specific update — parent_name + phone + profile_picture
    if ($account_type === 3) {
        $stmt = $db->prepare(
            "UPDATE students
             SET parent_name     = :parent_name,
                 phone           = :phone,
                 profile_picture = :profile_picture,
                 updated_at      = NOW()
             WHERE student_id = :student_id"
        );
        $stmt->execute([
            ':parent_name'     => $parent_name,
            ':phone'           => $mobile_phone,
            ':profile_picture' => $photo_to_save,
            ':student_id'      => $uid_str,
        ]);
    }

    $db->commit();

    // Delete old picture from disk AFTER successful commit
    if ($deleted_old_path && $deleted_old_path !== $photo_to_save) {
        $old_full = __DIR__ . '/../../' . ltrim($deleted_old_path, '/');
        if (file_exists($old_full)) {
            @unlink($old_full);
        }
    }

    // Build public URL for the picture
    $base_url  = rtrim(
        (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
        . '://' . $_SERVER['HTTP_HOST'],
        '/'
    );
    $photo_url = $photo_to_save
        ? $base_url . '/' . ltrim($photo_to_save, '/')
        : null;

    echo json_encode([
        'success'         => true,
        'message'         => 'Profile updated successfully',
        'profile_picture' => $photo_url,   // returned to Flutter as profile_picture
    ]);

} catch (Exception $e) {
    $db->rollBack();

    // Remove newly saved file if DB write failed
    if ($profile_picture_path) {
        @unlink($upload_dir . basename($profile_picture_path));
    }

    echo json_encode([
        'success' => false,
        'message' => 'Failed to update profile: ' . $e->getMessage(),
    ]);
}
?>