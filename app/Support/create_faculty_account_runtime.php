<?php

declare(strict_types=1);

/**
 * Create Account — Unified Admin Runtime
 * 
 * Handles both student and faculty account creation with modern UI support
 * Includes bulk import for both students and faculty
 */

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

if (!auth()->check()) {
    return redirect()->guest(route('login'));
}

// ===================================================================
// Helper Functions
// ===================================================================

if (!function_exists('cfa_generate_username_from_name')) {
    function cfa_generate_username_from_name(string $first_name, string $middle_name, string $last_name): string
    {
        $first_name = strtolower(trim($first_name));
        $middle_name = strtolower(trim($middle_name));
        $last_name = strtolower(trim($last_name));

        if ($middle_name !== '') {
            $middle_initial = substr($middle_name, 0, 1);
            $username = $first_name . $middle_initial . $last_name;
        } else {
            $username = $first_name . $last_name;
        }

        return preg_replace('/[^a-z0-9]/', '', $username) ?? '';
    }
}

$ca_normalizeGradeBucket = static function (string $grade): string {
    $g = trim($grade);
    if ($g === '11' || $g === '12') return $g;
    if (preg_match('/\b12\b/', $g)) return '12';
    if (preg_match('/\b11\b/', $g)) return '11';
    return $g;
};

$ca_normalizeTrackBucket = static function (string $track): string {
    $t = trim($track);
    if ($t === '') return $t;
    if (stripos($t, 'Academic') !== false) return 'Academic';
    if (preg_match('/tech\s*pro/i', $t)) return 'TechPro';
    return $t;
};

$ca_resolveSectionId = static function (mysqli $conn, string $trackType, string $gradeLevel) use ($ca_normalizeGradeBucket, $ca_normalizeTrackBucket): int {
    $track = $ca_normalizeTrackBucket($trackType);
    $grade = $ca_normalizeGradeBucket($gradeLevel);

    $grades = [$grade];
    if ($grade === '11') $grades = array_merge($grades, ['Grade 11', 'SHS Grade 11', 'G11', 'Gr. 11']);
    if ($grade === '12') $grades = array_merge($grades, ['Grade 12', 'SHS Grade 12', 'G12', 'Gr. 12']);

    $tracks = [$track];
    if ($track === 'Academic') $tracks = array_merge($tracks, ['Academic Track']);
    if ($track === 'TechPro')  $tracks = array_merge($tracks, ['TechPro Track', 'Tech Pro']);

    $grades = array_values(array_unique($grades));
    $tracks = array_values(array_unique($tracks));

    foreach ($tracks as $tt) {
        foreach ($grades as $gg) {
            $stmt = $conn->prepare(
                'SELECT id FROM sections
                 WHERE track_type = ? AND grade_level = ?
                 ORDER BY section_name ASC, id ASC
                 LIMIT 1'
            );
            if (!$stmt) continue;
            $stmt->bind_param('ss', $tt, $gg);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!empty($row['id'])) return (int) $row['id'];
        }
    }

    return 0;
};

$ca_validateEmail = static function (?string $email): bool {
    $email = (string) $email;
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $allowed_domains = ['gmail.com', 'yahoo.com', 'outlook.com', 'yahoo.com.ph', 'outlook.ph'];
    $domain = (string) substr((string) strrchr($email, '@'), 1);
    return in_array(strtolower($domain), $allowed_domains, true);
};

$ca_validatePhone = static function (?string $phone): bool {
    $phone = (string) $phone;
    if ($phone === '') return true;
    $clean = preg_replace('/[^0-9]/', '', $phone);
    return (bool) (preg_match('/^09\d{9}$/', (string) $clean) && strlen((string) $clean) === 11);
};

// ===================================================================
// Admin Profile Load
// ===================================================================

$admin_id = (int) ($laravelUser->user_id ?: $laravelUser->id);

$user_query = $conn->prepare('SELECT name, email, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)');
if ($user_query === false) {
    abort(500, 'Database error loading admin profile.');
}
$user_query->bind_param('i', $admin_id);
$user_query->execute();
$user_result = $user_query->get_result();

if (!$user_result || $user_result->num_rows !== 1) {
    $user_query->close();
    return redirect()->guest(route('login'));
}

$user_data = $user_result->fetch_assoc();
$user_query->close();

if (!isset($_SESSION['account_type'])) {
    $_SESSION['account_type'] = (int) $user_data['account_type'];
}
if (!isset($_SESSION['school_id']) && isset($user_data['school_id'])) {
    $_SESSION['school_id'] = (int) $user_data['school_id'];
}
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = $admin_id;
}

// Ensure mobile_phone column exists
$colCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'mobile_phone'");
if ($colCheck && $colCheck->num_rows === 0) {
    $conn->query('ALTER TABLE users ADD COLUMN mobile_phone VARCHAR(20) DEFAULT NULL AFTER email');
}

// Section sync helper
$syncHelperPath = app_path('Support/section_current_students_sync.php');
if (file_exists($syncHelperPath)) {
    require_once $syncHelperPath;
}

$success_message = '';
$error_message = '';
$active_kind = 'student';

// ===================================================================
// POST Request Handling
// ===================================================================

if ($request->isMethod('post')) {
    $account_kind = (string) $request->input('account_kind', 'faculty');
    if (!in_array($account_kind, ['student', 'faculty'], true)) {
        $account_kind = 'faculty';
    }
    $active_kind = $account_kind;
    
    $action = (string) $request->input('action', '');

    // ===============================================================
    // FACULTY / DEAN Account Creation (Single)
    // ===============================================================
    if ($account_kind === 'faculty' && $action === '') {
        $first_name = trim((string) $request->input('first_name', ''));
        $middle_name = trim((string) $request->input('middle_name', ''));
        $last_name = trim((string) $request->input('last_name', ''));
        $name = trim($first_name . ' ' . ($middle_name ? $middle_name . ' ' : '') . $last_name);

        $employee_id = (string) $request->input('employee_id', '');
        $mobile_phone = trim((string) $request->input('mobile_phone', ''));
        $account_type = (int) $request->input('account_type', 2);
        $email = trim((string) $request->input('email', ''));

        // Validation
        $errors = [];
        
        if ($mobile_phone !== '' && !$ca_validatePhone($mobile_phone)) {
            $errors[] = 'Mobile phone must be exactly 11 digits (numbers only) and start with 09.';
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        }

        $session_account_type = isset($_SESSION['account_type']) ? (int) $_SESSION['account_type'] : 1;
        if ($session_account_type === 3) {
            $account_type = 2; // Dean can only create Faculty
        }

        $username = cfa_generate_username_from_name($first_name, $middle_name, $last_name);

        if (empty($errors)) {
            // Generate unique user ID
            $allocBand = static function (mysqli $conn, int $bandMin, int $bandMax) {
                $stmt = $conn->prepare(
                    'SELECT MAX(CAST(user_id AS UNSIGNED)) AS max_id FROM users
                     WHERE user_id REGEXP ? AND CAST(user_id AS UNSIGNED) BETWEEN ? AND ?'
                );
                if ($stmt === false) return $bandMin;
                $digits = '^[0-9]+$';
                $stmt->bind_param('sii', $digits, $bandMin, $bandMax);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                $max = isset($row['max_id']) ? (int) $row['max_id'] : 0;
                return $max >= $bandMin ? $max + 1 : $bandMin;
            };

            if ($account_type === 2) {
                $id_query = $conn->query("SELECT MAX(CAST(user_id AS UNSIGNED)) as max_id FROM users WHERE account_type = 2 AND user_id REGEXP '^[0-9]+$'");
                $max_id = $id_query ? (int) ($id_query->fetch_assoc()['max_id'] ?? 0) : 0;
                $new_user_id = $max_id > 0 ? $max_id + 1 : 200001;
            } elseif ($account_type === 3) {
                $id_query = $conn->query("SELECT MAX(CAST(user_id AS UNSIGNED)) as max_id FROM users WHERE account_type = 3 AND user_id REGEXP '^[0-9]+$'");
                $max_id = $id_query ? (int) ($id_query->fetch_assoc()['max_id'] ?? 0) : 0;
                $new_user_id = $max_id > 0 ? $max_id + 1 : 300001;
            } else {
                $id_query = $conn->query("SELECT MAX(CAST(user_id AS UNSIGNED)) as max_id FROM users WHERE user_id REGEXP '^[0-9]+$'");
                $max_id = $id_query ? (int) ($id_query->fetch_assoc()['max_id'] ?? 0) : 0;
                $new_user_id = $max_id > 0 ? $max_id + 1 : 200001;
            }

            // Check for existing username or email
            $check_query = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
            if ($check_query === false) {
                $error_message = 'Database error checking username/email.';
            } else {
                $check_query->bind_param('ss', $username, $email);
                $check_query->execute();
                $check_result = $check_query->get_result();

                if ($check_result && $check_result->num_rows > 0) {
                    $error_message = 'Username or email already exists.';
                } else {
                    $default_password_plain = $employee_id;
                    $default_password_hashed = password_hash($default_password_plain, PASSWORD_DEFAULT);

                    // Ensure required columns exist
                    $chkEmpCol = $conn->query("SHOW COLUMNS FROM users LIKE 'employee_id'");
                    if ($chkEmpCol && $chkEmpCol->num_rows === 0) {
                        $conn->query('ALTER TABLE users ADD COLUMN employee_id VARCHAR(50) DEFAULT NULL');
                    }
                    $chkFpcCol = $conn->query("SHOW COLUMNS FROM users LIKE 'force_password_change'");
                    if ($chkFpcCol && $chkFpcCol->num_rows === 0) {
                        $conn->query('ALTER TABLE users ADD COLUMN force_password_change TINYINT(1) NOT NULL DEFAULT 0');
                    }

                    $stmt = $conn->prepare('INSERT INTO users (user_id, name, username, email, mobile_phone, password, account_type, employee_id, force_password_change, school_id, program_id, department) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NULL, NULL, NULL)');
                    
                    if ($stmt === false) {
                        $error_message = 'Database error preparing insert: ' . $conn->error;
                    } else {
                        $executed = false;
                        for ($dupTry = 0; $dupTry < 10; $dupTry++) {
                            if ($dupTry > 0) {
                                if ($account_type === 2) {
                                    $new_user_id = $allocBand($conn, 200001, 299999);
                                } elseif ($account_type === 3) {
                                    $new_user_id = $allocBand($conn, 300001, 399999);
                                } else {
                                    $id_query = $conn->query("SELECT MAX(CAST(user_id AS UNSIGNED)) as max_id FROM users WHERE user_id REGEXP '^[0-9]+$'");
                                    $max_id = $id_query ? (int) ($id_query->fetch_assoc()['max_id'] ?? 0) : 0;
                                    $new_user_id = $max_id > 0 ? $max_id + 1 : 200001;
                                }
                            }

                            $new_user_id_str = (string) $new_user_id;
                            $stmt->bind_param('ssssssis', $new_user_id_str, $name, $username, $email, $mobile_phone, $default_password_hashed, $account_type, $employee_id);

                            if ($stmt->execute()) {
                                $executed = true;
                                break;
                            }

                            if ($conn->errno !== 1062) {
                                $error_message = 'Error creating faculty account: ' . $conn->error;
                                break;
                            }
                        }

                        if (!$executed && $error_message === '') {
                            $error_message = 'Could not allocate a unique user id. Please try again.';
                        }

                        if ($executed) {
                            $roleLabel = $account_type === 3 ? 'Dean' : 'Faculty';
                            $success_message = "{$roleLabel} account created successfully.";

                            // Send welcome email
                            $subject = $account_type === 3 ? 'Your LEARNOVA++ Dean Account' : 'Your LEARNOVA++ Faculty Account';
                            $mailBody = buildFacultyEmailBody($name, $new_user_id, $username, $email, $mobile_phone, $default_password_plain, $roleLabel);
                            
                            try {
                                Mail::html($mailBody, function ($message) use ($email, $name, $subject): void {
                                    $message->to($email, $name)->subject($subject);
                                });
                                
                                $stmt->close();
                                $check_query->close();
                                
                                return redirect()
                                    ->route('admin.page', ['page' => 'manage-faculty'])
                                    ->with('success', $success_message . ' Login details have been sent to ' . $email)
                                    ->with('created', (string) $new_user_id);
                            } catch (\Throwable $e) {
                                Log::warning('Create faculty account: mail failed', ['error' => $e->getMessage()]);
                                $error_message = 'Faculty account created but email could not be sent.';
                            }
                        }
                        $stmt->close();
                    }
                }
                $check_query->close();
            }
        } else {
            $error_message = implode('<br>', $errors);
        }
    }

    // ===============================================================
    // FACULTY BULK IMPORT
    // ===============================================================
    if ($account_kind === 'faculty' && $action === 'bulk_import_faculty') {
        if (isset($_FILES['import_file']) && (int) $_FILES['import_file']['error'] === 0) {
            $file = $_FILES['import_file']['tmp_name'];
            $filename = (string) $_FILES['import_file']['name'];
            $extension = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
            
            if ($extension !== 'csv') {
                $error_message = 'Please upload a CSV file.';
            } elseif (($handle = fopen($file, 'r')) !== false) {
                $success_count = 0;
                $error_count = 0;
                $error_log = [];
                
                // Read header
                $firstLine = fgetcsv($handle);
                $isHeaderRow = false;
                if ($firstLine !== false && isset($firstLine[0])) {
                    $firstCell = trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $firstLine[0]));
                    $isHeaderRow = (bool) preg_match('/^employee\s*id$/i', $firstCell);
                }
                
                // Map columns
                $colIndex = null;
                if ($isHeaderRow && $firstLine !== false) {
                    $hmap = [];
                    foreach ($firstLine as $i => $h) {
                        $hmap[strtolower(trim(preg_replace('/\s+/', ' ', (string) $h)))] = (int) $i;
                    }
                    $colIndex = [
                        'employee_id' => $hmap['employee id'] ?? $hmap['employee_id'] ?? null,
                        'first_name' => $hmap['first name'] ?? $hmap['firstname'] ?? null,
                        'middle_name' => $hmap['middle name'] ?? $hmap['middlename'] ?? null,
                        'last_name' => $hmap['last name'] ?? $hmap['lastname'] ?? null,
                        'email' => $hmap['email'] ?? $hmap['e-mail'] ?? null,
                        'mobile_phone' => $hmap['mobile phone'] ?? $hmap['mobile_phone'] ?? $hmap['phone'] ?? null,
                        'account_type' => $hmap['account type'] ?? $hmap['account_type'] ?? null,
                    ];
                }
                
                $row = $isHeaderRow ? fgetcsv($handle) : $firstLine;
                while ($row !== false) {
                    if ($colIndex !== null) {
                        $employee_id = trim((string) ($row[$colIndex['employee_id']] ?? ''));
                        $first_name = trim((string) ($row[$colIndex['first_name']] ?? ''));
                        $middle_name = trim((string) ($row[$colIndex['middle_name']] ?? ''));
                        $last_name = trim((string) ($row[$colIndex['last_name']] ?? ''));
                        $email = trim((string) ($row[$colIndex['email']] ?? ''));
                        $mobile_phone = trim((string) preg_replace('/[^0-9]/', '', (string) ($row[$colIndex['mobile_phone']] ?? '')));
                        $account_type_raw = strtolower(trim((string) ($row[$colIndex['account_type']] ?? 'faculty')));
                        $account_type = ($account_type_raw === 'dean') ? 3 : 2;
                    } else {
                        // Fallback positional
                        if (count($row) < 5) {
                            $error_count++;
                            $error_log[] = 'Invalid row format';
                            $row = fgetcsv($handle);
                            continue;
                        }
                        $employee_id = trim((string) ($row[0] ?? ''));
                        $first_name = trim((string) ($row[1] ?? ''));
                        $middle_name = trim((string) ($row[2] ?? ''));
                        $last_name = trim((string) ($row[3] ?? ''));
                        $email = trim((string) ($row[4] ?? ''));
                        $mobile_phone = isset($row[5]) ? trim((string) preg_replace('/[^0-9]/', '', (string) $row[5])) : '';
                        $account_type_raw = isset($row[6]) ? strtolower(trim((string) $row[6])) : 'faculty';
                        $account_type = ($account_type_raw === 'dean') ? 3 : 2;
                    }
                    
                    $name = trim($first_name . ' ' . ($middle_name ? $middle_name . ' ' : '') . $last_name);
                    $username = cfa_generate_username_from_name($first_name, $middle_name, $last_name);
                    
                    // Validate
                    $errors = [];
                    if ($employee_id === '') $errors[] = 'Employee ID required';
                    if ($first_name === '') $errors[] = 'First name required';
                    if ($last_name === '') $errors[] = 'Last name required';
                    if ($email === '') $errors[] = 'Email required';
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email';
                    if ($mobile_phone !== '' && !preg_match('/^09\d{9}$/', $mobile_phone)) $errors[] = 'Invalid phone number';
                    
                    // Check duplicates
                    if (empty($errors)) {
                        $check = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ? OR employee_id = ?');
                        $check->bind_param('sss', $username, $email, $employee_id);
                        $check->execute();
                        if ($check->get_result()->num_rows > 0) {
                            $errors[] = 'Duplicate: username, email, or employee ID exists';
                        }
                        $check->close();
                    }
                    
                    if (empty($errors)) {
                        // Generate user ID
                        $id_query = $conn->query("SELECT MAX(CAST(user_id AS UNSIGNED)) as max_id FROM users WHERE account_type = 2 AND user_id REGEXP '^[0-9]+$'");
                        $max_id = $id_query ? (int) ($id_query->fetch_assoc()['max_id'] ?? 0) : 0;
                        $new_user_id = $max_id > 0 ? $max_id + 1 : 200001;
                        
                        $default_password = password_hash($employee_id, PASSWORD_DEFAULT);
                        
                        // Ensure required columns exist
                        $chkEmpCol = $conn->query("SHOW COLUMNS FROM users LIKE 'employee_id'");
                        if ($chkEmpCol && $chkEmpCol->num_rows === 0) {
                            $conn->query('ALTER TABLE users ADD COLUMN employee_id VARCHAR(50) DEFAULT NULL');
                        }
                        $chkFpcCol = $conn->query("SHOW COLUMNS FROM users LIKE 'force_password_change'");
                        if ($chkFpcCol && $chkFpcCol->num_rows === 0) {
                            $conn->query('ALTER TABLE users ADD COLUMN force_password_change TINYINT(1) NOT NULL DEFAULT 0');
                        }
                        
                        $insert = $conn->prepare("
                            INSERT INTO users (user_id, name, username, email, mobile_phone, password, account_type, employee_id, force_password_change, school_id)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
                        ");
                        $school_id = $_SESSION['school_id'] ?? null;
                        $new_user_id_str = (string) $new_user_id;
                        $insert->bind_param('sssssssis', $new_user_id_str, $name, $username, $email, $mobile_phone, $default_password, $account_type, $employee_id, $school_id);
                        
                        if ($insert->execute()) {
                            $success_count++;
                        } else {
                            $error_count++;
                            $error_log[] = "Error inserting $employee_id: " . $conn->error;
                        }
                        $insert->close();
                    } else {
                        $error_count++;
                        $error_log[] = implode(', ', $errors) . " for $employee_id";
                    }
                    
                    $row = fgetcsv($handle);
                }
                fclose($handle);
                
                $success_message = "Faculty import completed. Success: $success_count, Failed: $error_count";
                if (!empty($error_log) && $error_count > 0) {
                    $error_message = "Import completed with errors. Success: $success_count, Failed: $error_count<br><small>" . implode('<br>', array_slice($error_log, 0, 10)) . "</small>";
                }
            }
        } else {
            $error_message = 'Please select a file to import.';
        }
    }

    // ===============================================================
    // STUDENT Account Creation (Single)
    // ===============================================================
    if ($account_kind === 'student' && $action === 'add_student') {
        $student_id   = trim((string) $request->input('student_id', ''));
        $first_name   = trim((string) $request->input('first_name', ''));
        $last_name    = trim((string) $request->input('last_name', ''));
        $email        = trim((string) $request->input('email', ''));
        $phone        = trim((string) preg_replace('/[^0-9]/', '', (string) $request->input('phone', '')));
        $track_type   = (string) $request->input('track_type', '');
        $grade_level  = (string) $request->input('grade_level', '');
        $parent_name  = trim((string) $request->input('parent_name', ''));
        $parent_phone = trim((string) preg_replace('/[^0-9]/', '', (string) $request->input('parent_phone', '')));
        $section_pick = (int) $request->input('section_id', 0);

        $errors = [];
        
        // Required field validation
        if ($student_id === '') $errors[] = 'Student ID is required.';
        if ($first_name === '') $errors[] = 'First name is required.';
        if ($last_name === '')  $errors[] = 'Last name is required.';
        if ($email === '') {
            $errors[] = 'Email address is required.';
        } elseif (!$ca_validateEmail($email)) {
            $errors[] = 'Invalid email format. Allowed domains: @gmail.com, @yahoo.com, @outlook.com.';
        }
        
        // Phone validation
        if ($phone !== '' && !$ca_validatePhone($phone)) {
            $errors[] = 'Phone number must start with 09 and have exactly 11 digits.';
        }
        if ($parent_phone !== '' && !$ca_validatePhone($parent_phone)) {
            $errors[] = 'Parent phone number must start with 09 and have exactly 11 digits.';
        }
        
        // Track and grade validation
        if ($track_type === '') $errors[] = 'Track/Program is required.';
        if ($grade_level === '') $errors[] = 'Grade level is required.';

        // Duplicate checks
        if (empty($errors)) {
            $check_stmt = $conn->prepare('SELECT id FROM students WHERE student_id = ?');
            if ($check_stmt) {
                $check_stmt->bind_param('s', $student_id);
                $check_stmt->execute();
                if ($check_stmt->get_result()->num_rows > 0) {
                    $errors[] = 'Student ID already exists.';
                }
                $check_stmt->close();
            }
            
            $email_check = $conn->prepare('SELECT id FROM students WHERE email = ?');
            if ($email_check) {
                $email_check->bind_param('s', $email);
                $email_check->execute();
                if ($email_check->get_result()->num_rows > 0) {
                    $errors[] = 'Email address already exists.';
                }
                $email_check->close();
            }
        }

        // Resolve section
        $section_id = 0;
        if (empty($errors)) {
            if ($section_pick > 0) {
                $secPick = $conn->prepare('SELECT id, track_type, grade_level FROM sections WHERE id = ? LIMIT 1');
                if ($secPick) {
                    $secPick->bind_param('i', $section_pick);
                    $secPick->execute();
                    $secRow = $secPick->get_result()->fetch_assoc();
                    $secPick->close();
                    
                    if (!$secRow) {
                        $errors[] = 'Invalid section selected.';
                    } else {
                        $wantT = $ca_normalizeTrackBucket($track_type);
                        $wantG = $ca_normalizeGradeBucket($grade_level);
                        $haveT = $ca_normalizeTrackBucket((string) ($secRow['track_type'] ?? ''));
                        $haveG = $ca_normalizeGradeBucket((string) ($secRow['grade_level'] ?? ''));
                        
                        if ($wantT !== $haveT || $wantG !== $haveG) {
                            $errors[] = 'Selected section does not match the chosen track and grade level.';
                        } else {
                            $section_id = (int) $secRow['id'];
                        }
                    }
                } else {
                    $errors[] = 'Unable to validate section.';
                }
            } else {
                $section_id = $ca_resolveSectionId($conn, $track_type, $grade_level);
                if ($section_id <= 0) {
                    $errors[] = "No section found for {$track_type} Grade {$grade_level}. Please create a section first.";
                }
            }
        }

        // Insert student
        if (empty($errors)) {
            $default_password = password_hash($student_id, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare('
                INSERT INTO students (student_id, first_name, last_name, email, phone, track_type, grade_level, section_id, parent_name, parent_phone, password, enrollment_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            
            if ($insert_stmt) {
                $enrollment_status = 'Enrolled';
                $types = str_repeat('s', 7) . 'i' . str_repeat('s', 4);
                $insert_stmt->bind_param(
                    $types,
                    $student_id, $first_name, $last_name, $email, $phone,
                    $track_type, $grade_level, $section_id,
                    $parent_name, $parent_phone, $default_password, $enrollment_status
                );
                
                if ($insert_stmt->execute()) {
                    if (function_exists('learnova_sync_section_current_students')) {
                        learnova_sync_section_current_students($conn, $section_id);
                    }
                    $success_message = 'Student account created successfully! Initial password is their Student ID: <strong>' . htmlspecialchars($student_id) . '</strong>';
                } else {
                    $error_message = 'Error adding student: ' . $conn->error;
                }
                $insert_stmt->close();
            } else {
                $error_message = 'Error preparing insert statement: ' . $conn->error;
            }
        } else {
            $error_message = implode('<br>', $errors);
        }
    }

    // ===============================================================
    // STUDENT BULK IMPORT
    // ===============================================================
    if ($account_kind === 'student' && $action === 'bulk_import_students') {
        if (isset($_FILES['import_file']) && (int) $_FILES['import_file']['error'] === 0) {
            $file = $_FILES['import_file']['tmp_name'];
            $filename = (string) $_FILES['import_file']['name'];
            $extension = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
            
            if ($extension !== 'csv') {
                $error_message = 'Please upload a CSV file.';
            } elseif (($handle = fopen($file, 'r')) !== false) {
                $success_count = 0;
                $error_count = 0;
                $error_log = [];

                $normHeader = static function (string $h): string {
                    return strtolower(trim(preg_replace('/\s+/', ' ', $h)));
                };

                $firstLine = fgetcsv($handle);
                $isHeaderRow = false;
                if ($firstLine !== false && isset($firstLine[0])) {
                    $firstCell = trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $firstLine[0]));
                    $isHeaderRow = (bool) preg_match('/^student\s*id$/i', $firstCell);
                }

                $colIndex = null;
                if ($isHeaderRow && $firstLine !== false) {
                    $hmap = [];
                    foreach ($firstLine as $i => $h) {
                        $hmap[$normHeader((string) $h)] = (int) $i;
                    }
                    $find = static function (array $aliases) use ($hmap, $normHeader): ?int {
                        foreach ($aliases as $a) {
                            $k = $normHeader($a);
                            if (isset($hmap[$k])) {
                                return $hmap[$k];
                            }
                        }
                        return null;
                    };
                    $colIndex = [
                        'student_id' => $find(['student id', 'student_id', 'studentid']),
                        'first_name' => $find(['first name', 'firstname', 'given name']),
                        'last_name' => $find(['last name', 'lastname', 'surname', 'family name']),
                        'email' => $find(['email', 'e-mail', 'email address']),
                        'phone' => $find(['phone', 'mobile', 'contact number']),
                        'track' => $find(['track', 'track type', 'strand']),
                        'grade' => $find(['grade', 'grade level', 'year level']),
                        'section' => $find(['section', 'section name', 'class section']),
                        'parent_name' => $find(['parent name', 'parent', 'guardian name', 'guardian']),
                        'parent_phone' => $find(['parent phone', 'parent contact', 'guardian phone']),
                    ];
                    if ($colIndex['student_id'] === null || $colIndex['email'] === null || $colIndex['track'] === null || $colIndex['grade'] === null) {
                        $error_message = 'CSV header row must include columns: Student ID, Email, Track, Grade (and optionally Section).';
                    }
                }

                $parseRow = static function (array $data, ?array $colIndex) use ($ca_validatePhone, $ca_validateEmail): array {
                    if ($colIndex !== null) {
                        $g = static function (array $data, ?int $i): string {
                            if ($i === null || !isset($data[$i])) return '';
                            return trim((string) $data[$i]);
                        };
                        $phone = $g($data, $colIndex['phone']);
                        $parent_phone = $g($data, $colIndex['parent_phone']);
                        return [
                            'student_id' => $g($data, $colIndex['student_id']),
                            'first_name' => $g($data, $colIndex['first_name']),
                            'last_name' => $g($data, $colIndex['last_name']),
                            'email' => $g($data, $colIndex['email']),
                            'phone' => trim((string) preg_replace('/[^0-9]/', '', $phone)),
                            'track_type' => $g($data, $colIndex['track']),
                            'grade_level' => $g($data, $colIndex['grade']),
                            'section_name' => $g($data, $colIndex['section'] ?? null),
                            'parent_name' => $g($data, $colIndex['parent_name']),
                            'parent_phone' => trim((string) preg_replace('/[^0-9]/', '', $parent_phone)),
                        ];
                    }
                    // Legacy fallback
                    if (count($data) < 8) return [];
                    return [
                        'student_id' => trim((string) $data[0]),
                        'first_name' => trim((string) $data[1]),
                        'last_name' => trim((string) $data[2]),
                        'email' => trim((string) $data[3]),
                        'phone' => trim((string) preg_replace('/[^0-9]/', '', (string) $data[4])),
                        'track_type' => trim((string) $data[5]),
                        'grade_level' => trim((string) $data[6]),
                        'section_name' => '',
                        'parent_name' => trim((string) $data[7]),
                        'parent_phone' => isset($data[8]) ? trim((string) preg_replace('/[^0-9]/', '', (string) $data[8])) : '',
                    ];
                };

                if ($error_message === '') {
                    $row = $isHeaderRow ? fgetcsv($handle) : $firstLine;
                    while ($row !== false) {
                        $data = $parseRow($row, $isHeaderRow ? $colIndex : null);
                        if ($data === []) {
                            $error_count++;
                            $error_log[] = 'Invalid row format for student data';
                            $row = fgetcsv($handle);
                            continue;
                        }

                        $student_id = $data['student_id'];
                        $first_name = $data['first_name'];
                        $last_name = $data['last_name'];
                        $email = $data['email'];
                        $phone = $data['phone'];
                        $track_type = $data['track_type'];
                        $grade_level = $data['grade_level'];
                        $section_name = $data['section_name'] ?? '';
                        $parent_name = $data['parent_name'];
                        $parent_phone = $data['parent_phone'];

                        // Validate
                        $errors = [];
                        if ($student_id === '') $errors[] = 'Student ID required';
                        if ($first_name === '') $errors[] = 'First name required';
                        if ($last_name === '') $errors[] = 'Last name required';
                        if ($email === '') $errors[] = 'Email required';
                        elseif (!$ca_validateEmail($email)) $errors[] = 'Invalid email format';
                        if ($phone !== '' && !$ca_validatePhone($phone)) $errors[] = 'Invalid phone number';
                        if ($parent_phone !== '' && !$ca_validatePhone($parent_phone)) $errors[] = 'Invalid parent phone';
                        if ($track_type === '') $errors[] = 'Track required';
                        if ($grade_level === '') $errors[] = 'Grade required';

                        // Check duplicates
                        if (empty($errors)) {
                            $check_stmt = $conn->prepare('SELECT id FROM students WHERE student_id = ? OR email = ?');
                            if ($check_stmt) {
                                $check_stmt->bind_param('ss', $student_id, $email);
                                $check_stmt->execute();
                                if ($check_stmt->get_result()->num_rows > 0) {
                                    $errors[] = 'Student ID or email already exists';
                                }
                                $check_stmt->close();
                            }
                        }

                        // Resolve section
                        $section_id = 0;
                        if (empty($errors)) {
                            if ($section_name !== '') {
                                $secFind = $conn->prepare('SELECT id, track_type, grade_level FROM sections WHERE section_name = ?');
                                if ($secFind) {
                                    $secFind->bind_param('s', $section_name);
                                    $secFind->execute();
                                    $secRow = $secFind->get_result()->fetch_assoc();
                                    $secFind->close();
                                    if ($secRow) {
                                        $wantT = $ca_normalizeTrackBucket($track_type);
                                        $wantG = $ca_normalizeGradeBucket($grade_level);
                                        $haveT = $ca_normalizeTrackBucket((string) ($secRow['track_type'] ?? ''));
                                        $haveG = $ca_normalizeGradeBucket((string) ($secRow['grade_level'] ?? ''));
                                        if ($wantT === $haveT && $wantG === $haveG) {
                                            $section_id = (int) $secRow['id'];
                                        } else {
                                            $errors[] = "Section '$section_name' does not match track/grade";
                                        }
                                    } else {
                                        $errors[] = "Section '$section_name' not found";
                                    }
                                }
                            } else {
                                $section_id = $ca_resolveSectionId($conn, $track_type, $grade_level);
                                if ($section_id <= 0) {
                                    $errors[] = "No section found for $track_type Grade $grade_level";
                                }
                            }
                        }

                        if (empty($errors)) {
                            $default_password = password_hash($student_id, PASSWORD_DEFAULT);
                            $insert_stmt = $conn->prepare('
                                INSERT INTO students (student_id, first_name, last_name, email, phone, track_type, grade_level, section_id, parent_name, parent_phone, password, enrollment_status)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ');
                            if ($insert_stmt) {
                                $enrollment_status = 'Enrolled';
                                $types = str_repeat('s', 7) . 'i' . str_repeat('s', 4);
                                $insert_stmt->bind_param(
                                    $types,
                                    $student_id, $first_name, $last_name, $email, $phone,
                                    $track_type, $grade_level, $section_id,
                                    $parent_name, $parent_phone, $default_password, $enrollment_status
                                );
                                if ($insert_stmt->execute()) {
                                    $success_count++;
                                    if (function_exists('learnova_sync_section_current_students')) {
                                        learnova_sync_section_current_students($conn, $section_id);
                                    }
                                } else {
                                    $error_count++;
                                    $error_log[] = "Error inserting $student_id: " . $conn->error;
                                }
                                $insert_stmt->close();
                            } else {
                                $error_count++;
                                $error_log[] = "Database error for $student_id";
                            }
                        } else {
                            $error_count++;
                            $error_log[] = implode(', ', $errors) . " for $student_id";
                        }

                        $row = fgetcsv($handle);
                    }
                }
                fclose($handle);

                if ($error_message === '') {
                    $log_stmt = $conn->prepare('
                        INSERT INTO student_import_logs (filename, total_rows, successful_imports, failed_imports, error_log, imported_by)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ');
                    if ($log_stmt) {
                        $total_rows = $success_count + $error_count;
                        $error_log_text = implode("\n", $error_log);
                        $log_stmt->bind_param('siiisi', $filename, $total_rows, $success_count, $error_count, $error_log_text, $admin_id);
                        $log_stmt->execute();
                    }
                    $success_message = "Student import completed. Success: $success_count, Failed: $error_count";
                    if (!empty($error_log) && $error_count > 0) {
                        $error_message = "Import completed with errors. Success: $success_count, Failed: $error_count<br><small>" . implode('<br>', array_slice($error_log, 0, 10)) . "</small>";
                    }
                }
            }
        } else {
            $error_message = 'Please select a file to import.';
        }
    }
}

// ===================================================================
// GET Data Loading
// ===================================================================

// Load section options
$section_options = [];
$secOptQuery = $conn->query('SELECT id, section_name, track_type, grade_level FROM sections ORDER BY track_type, grade_level, section_name');
if ($secOptQuery) {
    while ($so = $secOptQuery->fetch_assoc()) {
        $section_options[] = [
            'id'           => (int) ($so['id'] ?? 0),
            'section_name' => (string) ($so['section_name'] ?? ''),
            'track_norm'   => $ca_normalizeTrackBucket((string) ($so['track_type'] ?? '')),
            'grade_norm'   => $ca_normalizeGradeBucket((string) ($so['grade_level'] ?? '')),
        ];
    }
}

// Load subjects for preview
$subjects_by_program_grade_track = [];
$hasSubjects = $conn->query("SHOW TABLES LIKE 'subjects'");
if ($hasSubjects && $hasSubjects->num_rows > 0) {
    // Introspect columns
    $cols = [];
    if ($colRes = $conn->query('SHOW COLUMNS FROM subjects')) {
        while ($cr = $colRes->fetch_assoc()) {
            $cols[strtolower((string) ($cr['Field'] ?? ''))] = true;
        }
    }
    
    $codeCol = isset($cols['subject_code']) ? 'subject_code'
              : (isset($cols['code']) ? 'code' : null);
    $nameCol = isset($cols['subject_name']) ? 'subject_name'
              : (isset($cols['name']) ? 'name'
              : (isset($cols['title']) ? 'title' : null));
    $hasTrack = isset($cols['track_type']);
    $hasGrade = isset($cols['grade_level']);

    if ($hasTrack && $hasGrade && ($codeCol !== null || $nameCol !== null)) {
        $codeExpr = $codeCol !== null ? "`{$codeCol}`" : "''";
        $nameExpr = $nameCol !== null ? "`{$nameCol}`" : "''";
        $sql = "SELECT DISTINCT {$codeExpr} AS subject_code,
                                {$nameExpr} AS subject_name,
                                track_type,
                                grade_level
                FROM subjects
                ORDER BY subject_code ASC, subject_name ASC";
                
        if ($subjQuery = $conn->query($sql)) {
            while ($sr = $subjQuery->fetch_assoc()) {
                $tt = $ca_normalizeTrackBucket((string) ($sr['track_type'] ?? ''));
                $gl = $ca_normalizeGradeBucket((string) ($sr['grade_level'] ?? ''));
                if ($tt === '' || ($gl !== '11' && $gl !== '12')) continue;
                
                $key = $tt . '|' . $gl;
                if (!isset($subjects_by_program_grade_track[$key])) {
                    $subjects_by_program_grade_track[$key] = [];
                }
                $subjects_by_program_grade_track[$key][] = [
                    'subject_code' => (string) ($sr['subject_code'] ?? ''),
                    'subject_name' => (string) ($sr['subject_name'] ?? ''),
                ];
            }
        }
    }
}

$user_name = $user_data['name'];
$user_role = ((int) $user_data['account_type'] === 3) ? 'Dean' : 'Administrator';

/**
 * Build faculty welcome email body
 */
function buildFacultyEmailBody($name, $userId, $username, $email, $mobilePhone, $password, $role): string
{
    return "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
        <h2 style='color: #2d6a4f;'>Welcome to LEARNOVA++</h2>
        <p>Dear <strong>" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
        <p>Your account has been created successfully as <strong>{$role}</strong>.</p>
        
        <div style='background-color: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0;'>
            <h3 style='color: #2d6a4f; margin-top: 0;'>Login Details:</h3>
            <ul style='list-style: none; padding: 0;'>
                <li><strong>ID:</strong> " . htmlspecialchars((string) $userId, ENT_QUOTES, 'UTF-8') . "</li>
                <li><strong>Username:</strong> " . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . "</li>
                <li><strong>Email:</strong> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "</li>
                <li><strong>Mobile Phone:</strong> " . htmlspecialchars($mobilePhone, ENT_QUOTES, 'UTF-8') . "</li>
                <li><strong>Password (initial):</strong> " . htmlspecialchars($password, ENT_QUOTES, 'UTF-8') . " <em>(your Employee ID)</em></li>
            </ul>
        </div>
        
        <div style='background-color: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>
            <p style='color: #856404; margin: 0;'>
                <strong>Important:</strong> Your initial password is your <strong>Employee ID</strong>. 
                You will be required to change it upon your first login.
            </p>
        </div>
        
        <div style='margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6;'>
            <p>Best regards,<br><strong>LEARNOVA++ Team</strong></p>
        </div>
    </div>";
}

return [
    'user_data'                       => $user_data,
    'user_name'                       => $user_name,
    'user_role'                       => $user_role,
    'success_message'                 => $success_message,
    'error_message'                   => $error_message,
    'active_kind'                     => $active_kind,
    'section_options'                 => $section_options,
    'subjects_by_program_grade_track' => $subjects_by_program_grade_track,
];