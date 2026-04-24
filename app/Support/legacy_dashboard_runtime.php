<?php
/**
 * Ensure academic_years.status reflects current date ranges.
 * - Sets status = 'Active' when current date is within start_date..end_date
 * - Sets status = 'Archived' when end_date is in the past
 * This is a lightweight fallback implementation in case the project's
 * central helper is not loaded on this page.
 */
function updateAcademicYearStatuses($conn) {
  // Archive academic years that ended before today
  $archive_stmt = $conn->prepare("UPDATE academic_years SET status = 'Archived' WHERE end_date IS NOT NULL AND end_date < CURDATE() AND status != 'Archived'");
  if ($archive_stmt) { 
      $archive_stmt->execute(); 
      $archive_stmt->close(); 
  } else {
      error_log("Failed to prepare archive statement: " . $conn->error);
  }

  // Activate academic years in-range that are not yet Active — never resurrect a row manually Archived.
  $activate_stmt = $conn->prepare("UPDATE academic_years SET status = 'Active' WHERE (start_date IS NULL OR start_date <= CURDATE()) AND (end_date IS NULL OR end_date >= CURDATE()) AND status NOT IN ('Active', 'Archived')");
  if ($activate_stmt) { 
      $activate_stmt->execute(); 
      $activate_stmt->close(); 
  } else {
      error_log("Failed to prepare activate statement: " . $conn->error);
  }
}

// Authentication is already handled by Laravel middleware.
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = (int) ($laravelUser->user_id ?: ($laravelUser->legacy_user_id ?: $laravelUser->id));
}

// Get current admin info
if (isset($_SESSION['admin_id'])) {
    $admin_id = $_SESSION['admin_id'];
    
    // First, check if the users table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'users'");
    if ($table_check->num_rows == 0) {
        die('<h3>Database Error</h3><p>The "users" table does not exist in your database. Please run the database setup script first.</p>');
    }
    
    // Allow Admin (1) or Dean (3) to be recognized for header/profile
    $user_sql = "SELECT name, email, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)";
    $user_query = $conn->prepare($user_sql);
    
    // Check if prepare failed
    if ($user_query === false) {
        die('<h3>SQL Error</h3><p>Failed to prepare statement: ' . $conn->error . '</p><p>SQL: ' . htmlspecialchars($user_sql) . '</p>');
    }
    
    $user_query->bind_param("i", $admin_id);
    
    if (!$user_query->execute()) {
        die('<h3>Query Execution Error</h3><p>Failed to execute query: ' . $user_query->error . '</p>');
    }
    
    $user_result = $user_query->get_result();
    
    if ($user_result->num_rows === 1) {
        $user_data = $user_result->fetch_assoc();
        $user_name = $user_data['name'];
        $user_role = ($user_data['account_type'] == 3) ? 'Dean' : 'Administrator';
        // Ensure session scoping variables exist for downstream queries
        if (!isset($_SESSION['account_type'])) $_SESSION['account_type'] = (int)$user_data['account_type'];
        if (!isset($_SESSION['school_id']) && isset($user_data['school_id'])) $_SESSION['school_id'] = (int)$user_data['school_id'];
    } else {
        // Fallback to Laravel user profile to avoid auth loops on legacy id mismatch.
        $user_data = [
            'name' => $laravelUser->name,
            'email' => $laravelUser->email,
            'profile_picture' => $laravelUser->profile_picture ?? null,
            'account_type' => (int) ($laravelUser->account_type ?: 1),
            'school_id' => $laravelUser->school_id ?? null,
        ];
        $user_name = $user_data['name'];
        $user_role = ($user_data['account_type'] == 3) ? 'Dean' : 'Administrator';
        $_SESSION['account_type'] = (int) $user_data['account_type'];
        if (!empty($user_data['school_id'])) {
            $_SESSION['school_id'] = (int) $user_data['school_id'];
        }
        error_log("Legacy user lookup fallback used for dashboard user ID: " . $admin_id);
    }
} else {
    $user_data = [
        'name' => $laravelUser->name,
        'email' => $laravelUser->email,
        'profile_picture' => $laravelUser->profile_picture ?? null,
        'account_type' => (int) ($laravelUser->account_type ?: 1),
        'school_id' => $laravelUser->school_id ?? null,
    ];
    $user_name = $user_data['name'];
    $user_role = ($user_data['account_type'] == 3) ? 'Dean' : 'Administrator';
}

// Convenience copies of session-scoped auth values used for scoping/decorators
$session_account_type = isset($_SESSION['account_type']) ? (int)$_SESSION['account_type'] : 1;
$session_school_id = isset($_SESSION['school_id']) ? (int)$_SESSION['school_id'] : null;
// Program filter for analytics (for Dean view)
$program_id = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;

// Fetch programs for the Dean's school (used to populate the select)
$school_programs = [];
if ($session_account_type === 3 && $session_school_id) {
  $ps = $conn->prepare("SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name ASC");
  if ($ps) {
    $ps->bind_param('i', $session_school_id);
    $ps->execute();
    $prs = $ps->get_result();
    while ($pr = $prs->fetch_assoc()) {
      $school_programs[] = $pr;
    }
    $ps->close();
  } else {
      error_log("Failed to prepare programs query: " . $conn->error);
  }
}
// Resolve session school name for display (used to force school label for Deans)
$session_school_name = null;
if ($session_school_id) {
  $ssq = $conn->prepare("SELECT name FROM schools WHERE id = ? LIMIT 1");
  if ($ssq) {
    $ssq->bind_param('i', $session_school_id);
    $ssq->execute();
    $ssr = $ssq->get_result();
    if ($ssr && $ssr->num_rows > 0) {
      $session_school_name = $ssr->fetch_assoc()['name'];
    }
    $ssq->close();
  } else {
      error_log("Failed to prepare school name query: " . $conn->error);
  }
}

  // Handle Add Program POST from dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_program') {
  // Only allow admins
  if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = (int) ($laravelUser->user_id ?: ($laravelUser->legacy_user_id ?: $laravelUser->id));
  }

  // If the logged-in admin is a Dean, ensure they can only add programs to their assigned school
  $session_account_type = isset($_SESSION['account_type']) ? (int)$_SESSION['account_type'] : 1;

  $new_program_name = isset($_POST['program_name']) ? trim($_POST['program_name']) : '';
  $new_school_id = isset($_POST['school_id']) ? (int)$_POST['school_id'] : 0;

  if ($new_program_name === '' || $new_school_id <= 0) {
    $_SESSION['flash_error'] = 'Please provide a program name and select a school.';
  } else {
    if ($session_account_type === 3 && isset($_SESSION['school_id']) && (int)$_SESSION['school_id'] !== $new_school_id) {
      $_SESSION['flash_error'] = 'Deans can only add programs to their assigned school.';
      // Redirect back
      $redirect = '/dashboard';
      header('Location: ' . $redirect);
      exit();
    }
    $insert_prog = $conn->prepare("INSERT INTO programs (school_id, program_name) VALUES (?, ?)");
    if ($insert_prog === false) {
        die('<h3>SQL Error</h3><p>Failed to prepare insert program statement: ' . $conn->error . '</p>');
    }
    $insert_prog->bind_param('is', $new_school_id, $new_program_name);
    if ($insert_prog->execute()) {
      $_SESSION['flash_success'] = 'Program added successfully.';
    } else {
      $_SESSION['flash_error'] = 'Error adding program: ' . $conn->error;
    }
    $insert_prog->close();
  }

  // Redirect back to avoid form resubmission
  $redirect = '/dashboard';
  if (isset($_GET['ay_id'])) $redirect .= '?ay_id=' . (int)$_GET['ay_id'];
  header('Location: ' . $redirect);
  exit();
}

// Handle academic year selection
$selected_ay_id = isset($_GET['ay_id']) ? (int) $_GET['ay_id'] : null;
$selected_ay_name = null;

// If an academic year ID is selected, get its name so we can find all matching academic years across schools
if ($selected_ay_id) {
    $ay_name_query = $conn->prepare("SELECT academic_year FROM academic_years WHERE id = ?");
    if ($ay_name_query === false) {
        error_log("Failed to prepare academic year name query: " . $conn->error);
    } else {
        $ay_name_query->bind_param("i", $selected_ay_id);
        $ay_name_query->execute();
        $ay_name_result = $ay_name_query->get_result();
        if ($ay_name_result && $ay_name_result->num_rows > 0) {
            $selected_ay_name = $ay_name_result->fetch_assoc()['academic_year'];
        }
        $ay_name_query->close();
    }
    
    // Get schools with this academic year
    if ($selected_ay_name) {
        // If user is a Dean, limit the schools query to their assigned school to avoid leaking other schools
        if ($session_account_type === 3 && $session_school_id) {
            $schools_query = $conn->prepare(
                "SELECT DISTINCT s.id as school_id, s.name as school_name, ay.id as ay_id
                FROM schools s
                JOIN academic_years ay ON s.id = ay.school_id
                JOIN programs p ON s.id = p.school_id
                WHERE ay.academic_year = ? AND s.id = ?
                ORDER BY s.name"
            );
            if ($schools_query === false) {
                error_log("Failed to prepare schools query (Dean): " . $conn->error);
            } else {
                $schools_query->bind_param("si", $selected_ay_name, $session_school_id);
                $schools_query->execute();
                $schools_result = $schools_query->get_result();
            }
        } else {
            $schools_query = $conn->prepare(
                "SELECT DISTINCT s.id as school_id, s.name as school_name, ay.id as ay_id
                FROM schools s
                JOIN academic_years ay ON s.id = ay.school_id
                JOIN programs p ON s.id = p.school_id
                WHERE ay.academic_year = ?
                ORDER BY s.name"
            );
            if ($schools_query === false) {
                error_log("Failed to prepare schools query (Admin): " . $conn->error);
            } else {
                $schools_query->bind_param("s", $selected_ay_name);
                $schools_query->execute();
                $schools_result = $schools_query->get_result();
            }
        }
    }
}
// Update academic year statuses
updateAcademicYearStatuses($conn);

// Get all academic years for the dropdown
$all_ay_query = $conn->query("
    SELECT id, academic_year, start_date, end_date, status, created_at, school_id
    FROM academic_years 
    ORDER BY start_date DESC
");
if ($all_ay_query === false) {
    error_log("Failed to query all academic years: " . $conn->error);
    $all_academic_years = null;
} else {
    $all_academic_years = $all_ay_query;
}

// Get current active academic year (most recent active one across all schools)
$current_ay_query = $conn->query("
    SELECT ay.id, ay.academic_year, ay.start_date, ay.end_date, ay.status, ay.created_at
    FROM academic_years ay 
    WHERE ay.status = 'Active'
    AND (ay.start_date IS NULL OR ay.start_date <= CURDATE()) 
    AND (ay.end_date IS NULL OR ay.end_date >= CURDATE())
    ORDER BY ay.start_date DESC 
    LIMIT 1
");
$current_ay = null;
if ($current_ay_query && $current_ay_query->num_rows > 0) {
    $current_ay = $current_ay_query->fetch_assoc();
}

// If no academic year is selected, use the current active one
if (!$selected_ay_id && $current_ay) {
    $selected_ay_id = $current_ay['id'];
    $selected_ay_name = $current_ay['academic_year'];
}

// Get the selected academic year info
$selected_academic_year = $current_ay; // Default to current
if ($selected_ay_id) {
    $selected_ay_query = $conn->prepare("
        SELECT ay.id, ay.academic_year, ay.start_date, ay.end_date, ay.status, ay.created_at
        FROM academic_years ay 
        WHERE ay.id = ?
        LIMIT 1
    ");
    if ($selected_ay_query === false) {
        error_log("Failed to prepare selected academic year query: " . $conn->error);
    } else {
        $selected_ay_query->bind_param("i", $selected_ay_id);
        $selected_ay_query->execute();
        $selected_ay_result = $selected_ay_query->get_result();
        if ($selected_ay_result->num_rows > 0) {
            $selected_academic_year = $selected_ay_result->fetch_assoc();
        }
        $selected_ay_query->close();
    }
}

// Get recent academic years for the dropdown (with file counts)
$recent_ay_query = $conn->query("
    SELECT ay.id, ay.academic_year, ay.start_date, ay.end_date, ay.status, ay.created_at,
           COUNT(DISTINCT f.id) as file_count
    FROM academic_years ay
    LEFT JOIN files f ON ay.id = f.ay_id
    WHERE ay.status IN ('Archived', 'Active')
    GROUP BY ay.id, ay.academic_year, ay.start_date, ay.end_date, ay.status, ay.created_at
    ORDER BY ay.start_date DESC 
    LIMIT 10
");
if ($recent_ay_query === false) {
    error_log("Failed to query recent academic years: " . $conn->error);
    $recent_ay_result = null;
} else {
    $recent_ay_result = $recent_ay_query;
}

// Newest row (by id) — used only to recover selection when nothing matched; do NOT use as "Current" badge.
$latest_ay_row = null;
$latest_ay_query = $conn->query("
    SELECT ay.*, s.name as school_name 
    FROM academic_years ay 
    JOIN schools s ON ay.school_id = s.id 
    ORDER BY ay.id DESC 
    LIMIT 1
");
if ($latest_ay_query && $latest_ay_query->num_rows > 0) {
    $latest_ay_row = $latest_ay_query->fetch_assoc();
}

// New academic years may be Active but with a future start_date, so they fail the "in calendar
// range" query above while still appearing as the newest row here. Without this, the dropdown
// shows a year but the button stays on "No Academic Year Selected" and programs never load.
if ($selected_academic_year === null && $latest_ay_row !== null) {
    $selected_ay_id = (int) $latest_ay_row['id'];
    $selected_ay_name = $latest_ay_row['academic_year'];
    $selected_academic_year = $latest_ay_row;
}

// Get all academic years with their schools, ordered by ID (newest first)
$academic_years = $conn->query("
    SELECT ay.*, s.name as school_name, s.id as school_id
    FROM academic_years ay 
    JOIN schools s ON ay.school_id = s.id 
    ORDER BY ay.id DESC
");
$academic_year_exists = $academic_years && $academic_years->num_rows > 0;

// Get all schools and programs organized by the selected academic year
$organized = [];
$academic_year_exists = false;

if ($selected_ay_name) {
    // Get all schools that have the selected academic year
    $schools_query = $conn->prepare("
        SELECT DISTINCT s.id as school_id, s.name as school_name, ay.id as ay_id
        FROM schools s
        JOIN academic_years ay ON s.id = ay.school_id
        JOIN programs p ON s.id = p.school_id
        WHERE ay.academic_year = ?
        ORDER BY s.name
    ");
    if ($schools_query === false) {
        error_log("Failed to prepare schools query for organization: " . $conn->error);
    } else {
        $schools_query->bind_param("s", $selected_ay_name);
        $schools_query->execute();
        $schools_result = $schools_query->get_result();
        
        if ($schools_result && $schools_result->num_rows > 0) {
            $academic_year_exists = true;
            
            while ($school = $schools_result->fetch_assoc()) {
                $school_id = $school['school_id'];
                $school_name = $school['school_name'];
                $school_ay_id = $school['ay_id'];
                // If user is a Dean, only include their assigned school
                if ($session_account_type === 3 && $session_school_id && (int)$session_school_id !== (int)$school_id) {
                    continue;
                }
                
                // Get programs for this school with file counts for the selected academic year
                $programs_query = $conn->prepare("
                    SELECT p.id AS program_id, p.program_name,
                           COUNT(f.id) as total_files,
                           COUNT(CASE WHEN f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_files
                    FROM programs p
                    LEFT JOIN files f ON p.id = f.program_id AND f.ay_id = ? AND ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived'))
                    WHERE p.school_id = ?
                    GROUP BY p.id, p.program_name
                    ORDER BY p.program_name
                ");
                if ($programs_query === false) {
                    error_log("Failed to prepare programs query for school $school_id: " . $conn->error);
                    continue;
                }
                $programs_query->bind_param("ii", $school_ay_id, $school_id);
                $programs_query->execute();
                $programs_result = $programs_query->get_result();
                
                $programs = [];
                if ($programs_result && $programs_result->num_rows > 0) {
                    while ($program = $programs_result->fetch_assoc()) {
                        $programs[] = [
                            'program_id' => $program['program_id'],
                            'program_name' => $program['program_name'],
                            'total_files' => $program['total_files'],
                            'recent_files' => $program['recent_files']
                        ];
                    }
                }
                
                // Add all schools with programs, even if they have 0 files (to show empty state for new academic years)
                if (!empty($programs)) {
                    // Create a unique key using academic year and school ID
                    $unique_key = $school_ay_id . '_' . $school_id;
                    
                    $organized[$unique_key] = [
                        'academic_year' => $selected_ay_name,
                        'academic_year_id' => $school_ay_id,
                        'school_id' => $school_id,
                        'school_name' => $school_name,
                        'programs' => $programs
                    ];
                }
            }
        }
        $schools_query->close();
    }

    // Ensure SHS (Senior High School, id = 4) is included even if query above didn't return it
    $shs_id = 4;
    $shs_key_found = false;
    foreach ($organized as $k => $v) {
        if ($v['school_id'] == $shs_id) { $shs_key_found = true; break; }
    }

    if (!$shs_key_found) {
        // Include SHS (Senior High School, id = 4) unless the logged-in Dean is assigned to a different school
        if (!($session_account_type === 3 && $session_school_id && (int)$session_school_id !== (int)$shs_id)) {
            $shs_check = $conn->prepare("SELECT id, name FROM schools WHERE id = ?");
            if ($shs_check === false) {
                error_log("Failed to prepare SHS check query: " . $conn->error);
            } else {
                $shs_check->bind_param("i", $shs_id);
                $shs_check->execute();
                $shs_res = $shs_check->get_result();

                if ($shs_res && $shs_res->num_rows > 0) {
                    $shs = $shs_res->fetch_assoc();

                    // Find academic_year id for SHS and selected_ay_name if exists
                    $school_ay_id = 0;
                    if ($selected_ay_name) {
                        $ay_for_shs = $conn->prepare("SELECT id FROM academic_years WHERE school_id = ? AND academic_year = ? LIMIT 1");
                        if ($ay_for_shs) {
                            $ay_for_shs->bind_param("is", $shs_id, $selected_ay_name);
                            $ay_for_shs->execute();
                            $ay_row = $ay_for_shs->get_result()->fetch_assoc();
                            if ($ay_row) $school_ay_id = $ay_row['id'];
                            $ay_for_shs->close();
                        }
                    }

                    // Get programs for SHS
                    $programs_query = $conn->prepare(
                        "SELECT p.id AS program_id, p.program_name,
                            COUNT(f.id) as total_files,
                            COUNT(CASE WHEN f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_files
                        FROM programs p
                        LEFT JOIN files f ON p.id = f.program_id AND f.ay_id = ? AND ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived'))
                        WHERE p.school_id = ?
                        GROUP BY p.id, p.program_name
                        ORDER BY p.program_name"
                    );
                    if ($programs_query) {
                        $programs_query->bind_param("ii", $school_ay_id, $shs_id);
                        $programs_query->execute();
                        $programs_result = $programs_query->get_result();

                        $programs = [];
                        if ($programs_result && $programs_result->num_rows > 0) {
                            while ($program = $programs_result->fetch_assoc()) {
                                $programs[] = [
                                    'program_id' => $program['program_id'],
                                    'program_name' => $program['program_name'],
                                    'total_files' => $program['total_files'],
                                    'recent_files' => $program['recent_files']
                                ];
                            }
                        }

                        if (!empty($programs)) {
                            $unique_key = ($school_ay_id ? $school_ay_id : 'ay') . '_' . $shs_id;
                            $organized[$unique_key] = [
                                'academic_year' => $selected_ay_name ?: '',
                                'academic_year_id' => $school_ay_id,
                                'school_id' => $shs_id,
                                'school_name' => $shs['name'],
                                'programs' => $programs
                            ];
                        }
                        $programs_query->close();
                    }
                }
                $shs_check->close();
            }
        }
    }
}

// Get recent files from database using the view (excluding archived)
$recent_files_sql = "SELECT id, file_name, uploaded_at, uploader_name FROM files_with_uploader WHERE (status IS NULL OR LOWER(status) != 'archived')";
if ($session_account_type === 3 && $session_school_id) {
    // Limit recent files to those whose program belongs to the Dean's school
    $recent_files_sql .= " AND program_id IN (SELECT id FROM programs WHERE school_id = ? )";
    $stmt_rf = $conn->prepare($recent_files_sql . " ORDER BY uploaded_at DESC LIMIT 5");
    if ($stmt_rf === false) {
        error_log("Failed to prepare recent files query (Dean): " . $conn->error);
        $recent_files = false;
    } else {
        $stmt_rf->bind_param('i', $session_school_id);
        $stmt_rf->execute();
        $recent_files = $stmt_rf->get_result();
    }
} else {
    $recent_files = $conn->query($recent_files_sql . " ORDER BY uploaded_at DESC LIMIT 5");
    if ($recent_files === false) {
        error_log("Failed to query recent files (Admin): " . $conn->error);
    }
}

// Same ?ay_id= scope as summary cards (used for charts: logins/uploads by program).
$overall_stats_scope_ay_id = (isset($_GET['ay_id']) && (int) $_GET['ay_id'] > 0) ? (int) $_GET['ay_id'] : 0;
$ay_bounds_for_logins = ['start' => null, 'end' => null];
if ($overall_stats_scope_ay_id > 0) {
    $bounds_stmt = $conn->prepare('SELECT start_date, end_date FROM academic_years WHERE id = ? LIMIT 1');
    if ($bounds_stmt) {
        $bounds_stmt->bind_param('i', $overall_stats_scope_ay_id);
        $bounds_stmt->execute();
        $br = $bounds_stmt->get_result()->fetch_assoc();
        $bounds_stmt->close();
        if ($br) {
            $ay_bounds_for_logins['start'] = $br['start_date'] ?? null;
            $ay_bounds_for_logins['end'] = $br['end_date'] ?? null;
        }
    }
}
$ay_login_date_sql = '';
$ayS = $ay_bounds_for_logins['start'] ?? null;
$ayE = $ay_bounds_for_logins['end'] ?? null;
if ($overall_stats_scope_ay_id > 0 && $ayS && $ayE) {
    $ay_login_date_sql = ' AND DATE(fl.login_time) >= ? AND DATE(fl.login_time) <= ?';
}

// ANALYTICS QUERIES
// Get faculty login counts per department/program
$session_account_type = isset($_SESSION['account_type']) ? (int)$_SESSION['account_type'] : 1;
$session_school_id = isset($_SESSION['school_id']) ? (int)$_SESSION['school_id'] : null;

// Login analytics: scope to the Dean's school when appropriate
if ($session_account_type === 3 && $session_school_id) {
    // For Dean: optionally filter by program and order by login count
    $where_extra = '';
    if ($program_id > 0) {
        $where_extra = ' AND (p.id = ? OR u.program_id = ?)';
    }

    $order_clause = 'ORDER BY login_count DESC';

    $login_sql = "SELECT COALESCE(p.program_name, u.department) AS label, COALESCE(s.name, '') AS school_name, COUNT(fl.id) as login_count, COUNT(DISTINCT fl.faculty_id) as unique_faculty_count
        FROM faculty_logins fl
        JOIN users u ON fl.faculty_id = u.user_id
        LEFT JOIN programs p ON u.program_id = p.id
        LEFT JOIN schools s ON COALESCE(p.school_id, u.school_id) = s.id
        WHERE fl.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND s.id = ?
        " . $ay_login_date_sql . $where_extra . "
        GROUP BY label, s.name
        " . $order_clause;
    $stmt = $conn->prepare($login_sql);
    if ($stmt) {
        if ($ay_login_date_sql !== '' && $program_id > 0) {
            $stmt->bind_param('issii', $session_school_id, $ayS, $ayE, $program_id, $program_id);
        } elseif ($ay_login_date_sql !== '') {
            $stmt->bind_param('iss', $session_school_id, $ayS, $ayE);
        } elseif ($program_id > 0) {
            $stmt->bind_param('iii', $session_school_id, $program_id, $program_id);
        } else {
            $stmt->bind_param('i', $session_school_id);
        }
        $stmt->execute();
        $login_analytics_query = $stmt->get_result();
        $stmt->close();
    } else {
        error_log("Failed to prepare login analytics query (Dean): " . $conn->error);
        $login_analytics_query = false;
    }
} else {
    // Site-wide analytics for Admins: group by department and program (optional A.Y. date bounds for logins)
    if ($ay_login_date_sql !== '') {
        $la_stmt = $conn->prepare(
            "SELECT u.department, p.program_name, s.name as school_name, COUNT(fl.id) as login_count, COUNT(DISTINCT fl.faculty_id) as unique_faculty_count
            FROM faculty_logins fl
            JOIN users u ON fl.faculty_id = u.user_id
            LEFT JOIN programs p ON u.program_id = p.id
            LEFT JOIN schools s ON p.school_id = s.id
            WHERE fl.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            " . $ay_login_date_sql . "
            GROUP BY u.department, p.program_name, s.name
            ORDER BY login_count DESC"
        );
        if ($la_stmt) {
            $la_stmt->bind_param('ss', $ayS, $ayE);
            $la_stmt->execute();
            $login_analytics_query = $la_stmt->get_result();
            $la_stmt->close();
        } else {
            error_log('Failed to prepare login analytics (Admin, scoped): ' . $conn->error);
            $login_analytics_query = false;
        }
    } else {
        $login_analytics_query = $conn->query("SELECT u.department, p.program_name, s.name as school_name, COUNT(fl.id) as login_count, COUNT(DISTINCT fl.faculty_id) as unique_faculty_count
            FROM faculty_logins fl
            JOIN users u ON fl.faculty_id = u.user_id
            LEFT JOIN programs p ON u.program_id = p.id
            LEFT JOIN schools s ON p.school_id = s.id
            WHERE fl.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY u.department, p.program_name, s.name
            ORDER BY login_count DESC");
        if ($login_analytics_query === false) {
            error_log("Failed to query login analytics (Admin): " . $conn->error);
        }
    }
}

$login_analytics = [];
if ($login_analytics_query && $login_analytics_query->num_rows > 0) {
    while ($row = $login_analytics_query->fetch_assoc()) {
        // Normalize to a common shape used by the UI: 'label' and 'school_name'
        if (!isset($row['label'])) {
            $row['label'] = !empty($row['program_name']) ? $row['program_name'] : (!empty($row['department']) ? $row['department'] : '');
        }
        if (!isset($row['school_name'])) {
            $row['school_name'] = isset($row['school_name']) ? $row['school_name'] : '';
        }
        $row['login_count'] = isset($row['login_count']) ? (int)$row['login_count'] : 0;
        $row['unique_faculty_count'] = isset($row['unique_faculty_count']) ? (int)$row['unique_faculty_count'] : 0;
        $login_analytics[] = $row;
    }
}

// Build top faculty by login counts (used for the table showing Faculty Name / Program / Logins)
$top_faculty_logins = [];
if ($session_account_type === 3 && $session_school_id) {
    $tf_prog = '';
    if ($program_id > 0) {
        $tf_prog = ' AND (p.id = ? OR u.program_id = ?)';
    }
    $sql_tf = "SELECT u.user_id, u.name AS faculty_name, COALESCE(p.program_name, '') AS program_name, COUNT(fl.id) AS login_count
        FROM faculty_logins fl
        JOIN users u ON fl.faculty_id = u.user_id
        LEFT JOIN programs p ON u.program_id = p.id
        LEFT JOIN schools s ON COALESCE(p.school_id, u.school_id) = s.id
        WHERE fl.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND s.id = ?
        " . $ay_login_date_sql . $tf_prog . '
        GROUP BY u.user_id, u.name, p.program_name
        ORDER BY login_count DESC
        LIMIT 50';
    $stmt_tf = $conn->prepare($sql_tf);
    if ($stmt_tf) {
        if ($ay_login_date_sql !== '' && $program_id > 0) {
            $stmt_tf->bind_param('issii', $session_school_id, $ayS, $ayE, $program_id, $program_id);
        } elseif ($ay_login_date_sql !== '') {
            $stmt_tf->bind_param('iss', $session_school_id, $ayS, $ayE);
        } elseif ($program_id > 0) {
            $stmt_tf->bind_param('iii', $session_school_id, $program_id, $program_id);
        } else {
            $stmt_tf->bind_param('i', $session_school_id);
        }
        $stmt_tf->execute();
        $res_tf = $stmt_tf->get_result();
        while ($r = $res_tf->fetch_assoc()) {
            $top_faculty_logins[] = $r;
        }
        $stmt_tf->close();
    } else {
        error_log("Failed to prepare top faculty logins query (Dean): " . $conn->error);
    }
} else {
    if ($ay_login_date_sql !== '') {
        $sql_tf = "SELECT u.user_id, u.name AS faculty_name, COALESCE(p.program_name, '') AS program_name, COUNT(fl.id) AS login_count
            FROM faculty_logins fl
            JOIN users u ON fl.faculty_id = u.user_id
            LEFT JOIN programs p ON u.program_id = p.id
            LEFT JOIN schools s ON COALESCE(p.school_id, u.school_id) = s.id
            WHERE fl.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            " . $ay_login_date_sql . '
            GROUP BY u.user_id, u.name, p.program_name
            ORDER BY login_count DESC
            LIMIT 50';
        $stmt_tf = $conn->prepare($sql_tf);
        if ($stmt_tf) {
            $stmt_tf->bind_param('ss', $ayS, $ayE);
            $stmt_tf->execute();
            $res_tf = $stmt_tf->get_result();
            while ($r = $res_tf->fetch_assoc()) {
                $top_faculty_logins[] = $r;
            }
            $stmt_tf->close();
        } else {
            error_log("Failed to prepare top faculty logins query (Admin, scoped): " . $conn->error);
        }
    } else {
        $sql_tf = "SELECT u.user_id, u.name AS faculty_name, COALESCE(p.program_name, '') AS program_name, COUNT(fl.id) AS login_count
            FROM faculty_logins fl
            JOIN users u ON fl.faculty_id = u.user_id
            LEFT JOIN programs p ON u.program_id = p.id
            LEFT JOIN schools s ON COALESCE(p.school_id, u.school_id) = s.id
            WHERE fl.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY u.user_id, u.name, p.program_name
            ORDER BY login_count DESC
            LIMIT 50";
        $stmt_tf = $conn->prepare($sql_tf);
        if ($stmt_tf) {
            $stmt_tf->execute();
            $res_tf = $stmt_tf->get_result();
            while ($r = $res_tf->fetch_assoc()) {
                $top_faculty_logins[] = $r;
            }
            $stmt_tf->close();
        } else {
            error_log("Failed to prepare top faculty logins query (Admin): " . $conn->error);
        }
    }
}

// (No per-faculty top list here; keep original department/program analytics in $login_analytics)

// Get faculty upload counts per department/program
// Upload analytics: scope to the Dean's school when appropriate; optional f.ay_id when ?ay_id=
if ($session_account_type === 3 && $session_school_id) {
    $upload_ay_sql = ($overall_stats_scope_ay_id > 0) ? ' AND f.ay_id = ?' : '';
    $upload_sql = "SELECT COALESCE(p.program_name, u.department) AS label, COALESCE(s.name, '') AS school_name, COUNT(f.id) as upload_count, COUNT(DISTINCT f.user_id) as unique_uploaders_count
        FROM files f
        JOIN users u ON f.user_id = u.user_id AND f.user_type = 'faculty'
        LEFT JOIN programs p ON u.program_id = p.id
        LEFT JOIN schools s ON COALESCE(p.school_id, u.school_id) = s.id
        WHERE f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        AND (f.status IS NULL OR f.status != 'Archived') AND s.id = ?
        " . $upload_ay_sql . '
        GROUP BY label, s.name
        ORDER BY upload_count DESC';
    $stmt2 = $conn->prepare($upload_sql);
    if ($stmt2) {
        if ($overall_stats_scope_ay_id > 0) {
            $stmt2->bind_param('ii', $session_school_id, $overall_stats_scope_ay_id);
        } else {
            $stmt2->bind_param('i', $session_school_id);
        }
        $stmt2->execute();
        $upload_analytics_query = $stmt2->get_result();
        $stmt2->close();
    } else {
        error_log("Failed to prepare upload analytics query (Dean): " . $conn->error);
        $upload_analytics_query = false;
    }
} else {
    if ($overall_stats_scope_ay_id > 0) {
        $ua_stmt = $conn->prepare(
            "SELECT u.department, p.program_name, s.name as school_name, COUNT(f.id) as upload_count, COUNT(DISTINCT f.user_id) as unique_uploaders_count
            FROM files f
            JOIN users u ON f.user_id = u.user_id
            LEFT JOIN programs p ON u.program_id = p.id
            LEFT JOIN schools s ON p.school_id = s.id
            WHERE f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND (f.status IS NULL OR f.status != 'Archived')
            AND f.ay_id = ?
            GROUP BY u.department, p.program_name, s.name
            ORDER BY upload_count DESC"
        );
        if ($ua_stmt) {
            $ua_stmt->bind_param('i', $overall_stats_scope_ay_id);
            $ua_stmt->execute();
            $upload_analytics_query = $ua_stmt->get_result();
            $ua_stmt->close();
        } else {
            error_log("Failed to prepare upload analytics (Admin, scoped): " . $conn->error);
            $upload_analytics_query = false;
        }
    } else {
        $upload_analytics_query = $conn->query("SELECT u.department, p.program_name, s.name as school_name, COUNT(f.id) as upload_count, COUNT(DISTINCT f.user_id) as unique_uploaders_count
            FROM files f
            JOIN users u ON f.user_id = u.user_id
            LEFT JOIN programs p ON u.program_id = p.id
            LEFT JOIN schools s ON p.school_id = s.id
            WHERE f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND (f.status IS NULL OR f.status != 'Archived')
            GROUP BY u.department, p.program_name, s.name
            ORDER BY upload_count DESC");
        if ($upload_analytics_query === false) {
            error_log("Failed to query upload analytics (Admin): " . $conn->error);
        }
    }
}

$upload_analytics = [];
if ($upload_analytics_query && $upload_analytics_query->num_rows > 0) {
    while ($row = $upload_analytics_query->fetch_assoc()) {
        // Normalize to 'label' and 'school_name' for UI
        if (!isset($row['label'])) {
            $row['label'] = !empty($row['program_name']) ? $row['program_name'] : (!empty($row['department']) ? $row['department'] : '');
        }
        if (!isset($row['school_name'])) {
            $row['school_name'] = isset($row['school_name']) ? $row['school_name'] : '';
        }
        $row['upload_count'] = isset($row['upload_count']) ? (int)$row['upload_count'] : 0;
        $row['unique_uploaders_count'] = isset($row['unique_uploaders_count']) ? (int)$row['unique_uploaders_count'] : 0;
        $upload_analytics[] = $row;
    }
}

// Get overall statistics, scoped to Dean's school if appropriate.
// When a selected academic year is in effect ($selected_ay_id), metrics are limited to that year
// (files/uploads by f.ay_id; faculty = distinct uploaders with files in that year; logins = last 30 days
// intersecting the AY calendar range — faculty_logins has no ay_id column).
$overall_stats = [
    'total_faculty' => 0,
    'total_files' => 0,
    // Rolling window: rows with login_time / uploaded_at >= NOW() - 30 days (see SQL using DATE_SUB(NOW(), INTERVAL 30 DAY)).
    'total_logins_30d' => 0,
    'total_uploads_30d' => 0,
];
// $overall_stats_scope_ay_id / $ay_bounds_for_logins are set above with chart analytics.

$file_where_active = '(f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != \'archived\')';
$file_where_active_nocount = '(is_archived = 0 OR is_archived IS NULL) AND (status IS NULL OR LOWER(status) != \'archived\')';
$faculty_uploader_sql = '(LOWER(COALESCE(f.user_type, \'\')) = \'faculty\' OR f.user_type = 2 OR f.user_type = \'2\')';

if ($overall_stats_scope_ay_id > 0) {
    $scopeAy = $overall_stats_scope_ay_id;
    $startD = $ay_bounds_for_logins['start'];
    $endD = $ay_bounds_for_logins['end'];

    if ($session_account_type === 3 && $session_school_id) {
        $qfiles = $conn->prepare("SELECT COUNT(*) AS cnt FROM files f JOIN programs p ON f.program_id = p.id WHERE f.ay_id = ? AND {$file_where_active} AND p.school_id = ?");
        if ($qfiles) {
            $qfiles->bind_param('ii', $scopeAy, $session_school_id);
            $qfiles->execute();
            $overall_stats['total_files'] = (int) $qfiles->get_result()->fetch_assoc()['cnt'];
            $qfiles->close();
        }

        $qf = $conn->prepare("SELECT COUNT(DISTINCT f.user_id) AS cnt FROM files f JOIN programs p ON f.program_id = p.id WHERE f.ay_id = ? AND {$faculty_uploader_sql} AND {$file_where_active} AND p.school_id = ?");
        if ($qf) {
            $qf->bind_param('ii', $scopeAy, $session_school_id);
            $qf->execute();
            $overall_stats['total_faculty'] = (int) $qf->get_result()->fetch_assoc()['cnt'];
            $qf->close();
        }

        $quploads = $conn->prepare("SELECT COUNT(*) AS cnt FROM files f JOIN programs p ON f.program_id = p.id WHERE f.ay_id = ? AND f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND {$file_where_active} AND p.school_id = ?");
        if ($quploads) {
            $quploads->bind_param('ii', $scopeAy, $session_school_id);
            $quploads->execute();
            $overall_stats['total_uploads_30d'] = (int) $quploads->get_result()->fetch_assoc()['cnt'];
            $quploads->close();
        }

        if ($startD && $endD) {
            $qlog = $conn->prepare('SELECT COUNT(*) AS cnt FROM faculty_logins fl JOIN users u ON fl.faculty_id = u.user_id JOIN programs p ON u.program_id = p.id WHERE fl.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND DATE(fl.login_time) >= ? AND DATE(fl.login_time) <= ? AND p.school_id = ?');
            if ($qlog) {
                $qlog->bind_param('ssi', $startD, $endD, $session_school_id);
                $qlog->execute();
                $overall_stats['total_logins_30d'] = (int) $qlog->get_result()->fetch_assoc()['cnt'];
                $qlog->close();
            }
        }
    } else {
        $overall_stats_query = $conn->prepare("SELECT (SELECT COUNT(DISTINCT user_id) FROM files f WHERE f.ay_id = ? AND {$faculty_uploader_sql} AND {$file_where_active}) AS total_faculty, (SELECT COUNT(*) FROM files f WHERE f.ay_id = ? AND {$file_where_active}) AS total_files, (SELECT COUNT(*) FROM files f WHERE f.ay_id = ? AND f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND {$file_where_active}) AS total_uploads_30d");
        if ($overall_stats_query) {
            $overall_stats_query->bind_param('iii', $scopeAy, $scopeAy, $scopeAy);
            $overall_stats_query->execute();
            $row = $overall_stats_query->get_result()->fetch_assoc();
            $overall_stats_query->close();
            if ($row) {
                $overall_stats['total_faculty'] = (int) ($row['total_faculty'] ?? 0);
                $overall_stats['total_files'] = (int) ($row['total_files'] ?? 0);
                $overall_stats['total_uploads_30d'] = (int) ($row['total_uploads_30d'] ?? 0);
            }
        }

        if ($startD && $endD) {
            $qlog = $conn->prepare('SELECT COUNT(*) AS cnt FROM faculty_logins WHERE login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND DATE(login_time) >= ? AND DATE(login_time) <= ?');
            if ($qlog) {
                $qlog->bind_param('ss', $startD, $endD);
                $qlog->execute();
                $overall_stats['total_logins_30d'] = (int) $qlog->get_result()->fetch_assoc()['cnt'];
                $qlog->close();
            }
        }
    }
} elseif ($session_account_type === 3 && $session_school_id) {
    // faculty count scoped by school
    $qf = $conn->prepare('SELECT COUNT(*) AS cnt FROM users WHERE account_type = 2 AND school_id = ?');
    if ($qf) {
        $qf->bind_param('i', $session_school_id);
        $qf->execute();
        $overall_stats['total_faculty'] = (int) $qf->get_result()->fetch_assoc()['cnt'];
        $qf->close();
    }

    // total files scoped by school (join via programs)
    $qfiles = $conn->prepare("SELECT COUNT(*) AS cnt FROM files f JOIN programs p ON f.program_id = p.id WHERE {$file_where_active} AND p.school_id = ?");
    if ($qfiles) {
        $qfiles->bind_param('i', $session_school_id);
        $qfiles->execute();
        $overall_stats['total_files'] = (int) $qfiles->get_result()->fetch_assoc()['cnt'];
        $qfiles->close();
    }

    // 30-day logins scoped by school (join users->programs->school)
    $qlog = $conn->prepare('SELECT COUNT(*) AS cnt FROM faculty_logins fl JOIN users u ON fl.faculty_id = u.user_id JOIN programs p ON u.program_id = p.id WHERE fl.login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND p.school_id = ?');
    if ($qlog) {
        $qlog->bind_param('i', $session_school_id);
        $qlog->execute();
        $overall_stats['total_logins_30d'] = (int) $qlog->get_result()->fetch_assoc()['cnt'];
        $qlog->close();
    }

    // 30-day uploads scoped by school
    $quploads = $conn->prepare("SELECT COUNT(*) AS cnt FROM files f JOIN programs p ON f.program_id = p.id WHERE f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND {$file_where_active} AND p.school_id = ?");
    if ($quploads) {
        $quploads->bind_param('i', $session_school_id);
        $quploads->execute();
        $overall_stats['total_uploads_30d'] = (int) $quploads->get_result()->fetch_assoc()['cnt'];
        $quploads->close();
    }
} else {
    $overall_stats_query = $conn->query("SELECT (SELECT COUNT(*) FROM users WHERE account_type = 2) as total_faculty, (SELECT COUNT(*) FROM files WHERE {$file_where_active_nocount}) as total_files, (SELECT COUNT(*) FROM faculty_logins WHERE login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as total_logins_30d, (SELECT COUNT(*) FROM files WHERE uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND {$file_where_active_nocount}) as total_uploads_30d");
    if ($overall_stats_query) {
        $overall_stats = $overall_stats_query->fetch_assoc();
    }
}

// ============================================================
// NEW: KPI Metrics Queries
// ============================================================

// 1. Total Students Enrolled (for selected academic year or current)
$total_students = 0;
if ($selected_ay_id > 0) {
    $students_query = $conn->prepare("
        SELECT COUNT(DISTINCT ce.student_id) as total
        FROM class_enrollments ce
        WHERE ce.academic_year_id = ? AND ce.status = 'active'
    ");
    if ($students_query) {
        $students_query->bind_param('i', $selected_ay_id);
        $students_query->execute();
        $students_result = $students_query->get_result();
        if ($students_result && $students_result->num_rows > 0) {
            $total_students = (int) $students_result->fetch_assoc()['total'];
        }
        $students_query->close();
    }
} else {
    $students_query = $conn->query("
        SELECT COUNT(DISTINCT ce.student_id) as total
        FROM class_enrollments ce
        WHERE ce.status = 'active'
    ");
    if ($students_query && $students_query->num_rows > 0) {
        $total_students = (int) $students_query->fetch_assoc()['total'];
    }
}

// 2. Total Faculty (already have from $overall_stats, but let's ensure accuracy)
$total_faculty = (int) ($overall_stats['total_faculty'] ?? 0);
if ($total_faculty == 0) {
    $faculty_query = $conn->query("SELECT COUNT(*) as total FROM users WHERE account_type = 2 AND status = 'Active'");
    if ($faculty_query && $faculty_query->num_rows > 0) {
        $total_faculty = (int) $faculty_query->fetch_assoc()['total'];
    }
}

// 3. Gross Enrollment Rate (GER) = Total Students / Total Capacity * 100
$total_capacity = 0;
$capacity_query = $conn->query("SELECT SUM(max_students) as total_capacity FROM sections WHERE status = 'Active'");
if ($capacity_query && $capacity_query->num_rows > 0) {
    $total_capacity = (int) $capacity_query->fetch_assoc()['total_capacity'];
}
$gross_enrollment_rate = $total_capacity > 0 ? round(($total_students / $total_capacity) * 100, 1) : 0;

// 4. Cohort Survival Rate (estimated based on grade level progression)
$grade11_count = 0;
$grade12_count = 0;
$cohort_query = $conn->query("
    SELECT 
        SUM(CASE WHEN sec.grade_level = '11' THEN 1 ELSE 0 END) as grade11,
        SUM(CASE WHEN sec.grade_level = '12' THEN 1 ELSE 0 END) as grade12
    FROM class_enrollments ce
    JOIN sections sec ON ce.section_id = sec.id
    WHERE ce.status = 'active'
");
if ($cohort_query && $cohort_query->num_rows > 0) {
    $cohort_row = $cohort_query->fetch_assoc();
    $grade11_count = (int) ($cohort_row['grade11'] ?? 0);
    $grade12_count = (int) ($cohort_row['grade12'] ?? 0);
}
$cohort_survival_rate = $grade11_count > 0 ? round(($grade12_count / $grade11_count) * 100, 1) : 0;

// 5. NAT Results (placeholder - adjust based on your actual NAT table)
$nat_results = [
    'average' => 85.5,
    'trend' => '+2.3',
    'subjects' => [
        ['name' => 'Mathematics', 'score' => 82],
        ['name' => 'English', 'score' => 88],
        ['name' => 'Science', 'score' => 85],
        ['name' => 'Filipino', 'score' => 84],
        ['name' => 'Social Studies', 'score' => 87],
    ]
];

// 6. Completion Rate (students who completed vs enrolled)
$completion_rate = 0;
$completed_query = $conn->query("
    SELECT 
        COUNT(CASE WHEN ce.status = 'completed' THEN 1 END) as completed,
        COUNT(*) as total
    FROM class_enrollments ce
");
if ($completed_query && $completed_query->num_rows > 0) {
    $comp_row = $completed_query->fetch_assoc();
    $completed_count = (int) ($comp_row['completed'] ?? 0);
    $total_enrolled_stats = (int) ($comp_row['total'] ?? 1);
    $completion_rate = $total_enrolled_stats > 0 ? round(($completed_count / $total_enrolled_stats) * 100, 1) : 0;
}

// ============================================================
// NEW: Academic & TechPro Statistics
// ============================================================
$academic_stats = [
    'academic' => [
        'students' => 0,
        'faculty' => 0,
        'programs' => 0,
        'files' => 0
    ],
    'techpro' => [
        'students' => 0,
        'faculty' => 0,
        'programs' => 0,
        'files' => 0
    ]
];

// Get Academic vs TechPro stats
$track_stats_query = $conn->query("
    SELECT 
        sec.track_type,
        COUNT(DISTINCT ce.student_id) as students,
        COUNT(DISTINCT fa.faculty_id) as faculty,
        COUNT(DISTINCT p.id) as programs,
        COUNT(DISTINCT f.id) as files
    FROM sections sec
    LEFT JOIN class_enrollments ce ON sec.id = ce.section_id AND ce.status = 'active'
    LEFT JOIN faculty_assignments fa ON sec.id = fa.section_id AND fa.status = 'active'
    LEFT JOIN programs p ON sec.school_id = p.school_id
    LEFT JOIN files f ON p.id = f.program_id AND (f.status IS NULL OR f.status != 'Archived')
    WHERE sec.track_type IN ('Academic', 'TechPro')
    GROUP BY sec.track_type
");
if ($track_stats_query && $track_stats_query->num_rows > 0) {
    while ($row = $track_stats_query->fetch_assoc()) {
        $track = strtolower($row['track_type']);
        if (isset($academic_stats[$track])) {
            $academic_stats[$track]['students'] = (int) ($row['students'] ?? 0);
            $academic_stats[$track]['faculty'] = (int) ($row['faculty'] ?? 0);
            $academic_stats[$track]['programs'] = (int) ($row['programs'] ?? 0);
            $academic_stats[$track]['files'] = (int) ($row['files'] ?? 0);
        }
    }
}

// ============================================================
// NEW: Top 5 Performing Faculty (based on uploads and activity)
// ============================================================
$top_faculty = [];
$top_faculty_query = $conn->query("
    SELECT 
        u.name as faculty_name,
        u.user_id,
        u.profile_picture,
        COUNT(DISTINCT f.id) as total_uploads,
        COUNT(DISTINCT l.id) as total_lessons,
        COUNT(DISTINCT q.id) as total_quizzes,
        (COUNT(DISTINCT f.id) + COUNT(DISTINCT l.id) + COUNT(DISTINCT q.id)) as total_activity
    FROM users u
    LEFT JOIN files f ON u.user_id = f.user_id AND f.user_type = 'faculty' AND (f.status IS NULL OR f.status != 'Archived')
    LEFT JOIN lessons l ON l.schedule_id IN (SELECT schedule_id FROM faculty_schedules WHERE faculty_id = u.user_id)
    LEFT JOIN quizzes q ON u.id = q.teacher_id
    WHERE u.account_type = 2 AND u.status = 'Active'
    GROUP BY u.id, u.name, u.user_id, u.profile_picture
    ORDER BY total_activity DESC
    LIMIT 5
");
if ($top_faculty_query && $top_faculty_query->num_rows > 0) {
    while ($row = $top_faculty_query->fetch_assoc()) {
        $top_faculty[] = $row;
    }
}

// ============================================================
// NEW: Top 5 Student Leaderboard (based on grades/quiz scores)
// ============================================================
$top_students = [];
$top_students_query = $conn->query("
    SELECT 
        s.first_name,
        s.last_name,
        s.student_id,
        s.profile_picture,
        sec.section_name,
        sec.grade_level,
        COALESCE(ROUND(AVG(qa.score), 1), 0) as avg_quiz_score,
        COUNT(qa.id) as quizzes_taken
    FROM students s
    LEFT JOIN class_enrollments ce ON s.id = ce.student_id AND ce.status = 'active'
    LEFT JOIN sections sec ON ce.section_id = sec.id
    LEFT JOIN quiz_attempts qa ON s.id = qa.student_id
    WHERE s.enrollment_status = 'Enrolled'
    GROUP BY s.id, s.first_name, s.last_name, s.student_id, s.profile_picture, sec.section_name, sec.grade_level
    HAVING quizzes_taken > 0
    ORDER BY avg_quiz_score DESC
    LIMIT 5
");
if ($top_students_query && $top_students_query->num_rows > 0) {
    while ($row = $top_students_query->fetch_assoc()) {
        $top_students[] = $row;
    }
}

// If no quiz data, try assignment submissions
if (empty($top_students)) {
    $top_students_query = $conn->query("
        SELECT 
            s.first_name,
            s.last_name,
            s.student_id,
            s.profile_picture,
            sec.section_name,
            sec.grade_level,
            COALESCE(ROUND(AVG(assub.score), 1), 0) as avg_quiz_score,
            COUNT(assub.id) as quizzes_taken
        FROM students s
        LEFT JOIN class_enrollments ce ON s.id = ce.student_id AND ce.status = 'active'
        LEFT JOIN sections sec ON ce.section_id = sec.id
        LEFT JOIN assignment_submissions assub ON s.id = assub.student_id
        WHERE s.enrollment_status = 'Enrolled'
        GROUP BY s.id, s.first_name, s.last_name, s.student_id, s.profile_picture, sec.section_name, sec.grade_level
        HAVING quizzes_taken > 0
        ORDER BY avg_quiz_score DESC
        LIMIT 5
    ");
    if ($top_students_query && $top_students_query->num_rows > 0) {
        while ($row = $top_students_query->fetch_assoc()) {
            $top_students[] = $row;
        }
    }
}

// ============================================================
// NEW: Recent Activity Logs (logins, uploads, lessons, quizzes)
// ============================================================
$recent_activities = [];

// Get recent logins
$login_activities = $conn->query("
    SELECT 
        'login' as activity_type,
        u.name as user_name,
        'Logged in' as action,
        fl.login_time as created_at,
        'bi-box-arrow-in-right' as icon
    FROM faculty_logins fl
    JOIN users u ON fl.faculty_id = u.user_id
    ORDER BY fl.login_time DESC
    LIMIT 10
");
if ($login_activities && $login_activities->num_rows > 0) {
    while ($row = $login_activities->fetch_assoc()) {
        $recent_activities[] = $row;
    }
}

// Get recent lesson uploads
$lesson_activities = $conn->query("
    SELECT 
        'lesson_upload' as activity_type,
        u.name as user_name,
        CONCAT('Uploaded lesson: ', l.title) as action,
        l.created_at as created_at,
        'bi-cloud-upload' as icon
    FROM lessons l
    JOIN faculty_schedules fs ON l.schedule_id = fs.schedule_id
    JOIN users u ON fs.faculty_id = u.user_id
    ORDER BY l.created_at DESC
    LIMIT 10
");
if ($lesson_activities && $lesson_activities->num_rows > 0) {
    while ($row = $lesson_activities->fetch_assoc()) {
        $recent_activities[] = $row;
    }
}

// Get recent file uploads
$file_activities = $conn->query("
    SELECT 
        'file_upload' as activity_type,
        u.name as user_name,
        CONCAT('Uploaded file: ', f.file_name) as action,
        f.uploaded_at as created_at,
        'bi-file-earmark-plus' as icon
    FROM files f
    JOIN users u ON f.user_id = u.user_id
    WHERE f.user_type = 'faculty'
    ORDER BY f.uploaded_at DESC
    LIMIT 10
");
if ($file_activities && $file_activities->num_rows > 0) {
    while ($row = $file_activities->fetch_assoc()) {
        $recent_activities[] = $row;
    }
}

// Get recent quiz creations
$quiz_activities = $conn->query("
    SELECT 
        'quiz_created' as activity_type,
        u.name as user_name,
        CONCAT('Created quiz: ', q.title) as action,
        q.created_at as created_at,
        'bi-puzzle' as icon
    FROM quizzes q
    JOIN users u ON q.teacher_id = u.id
    ORDER BY q.created_at DESC
    LIMIT 10
");
if ($quiz_activities && $quiz_activities->num_rows > 0) {
    while ($row = $quiz_activities->fetch_assoc()) {
        $recent_activities[] = $row;
    }
}

// Sort all activities by created_at descending
usort($recent_activities, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

// Limit to 20 most recent
$recent_activities = array_slice($recent_activities, 0, 20);

// ============================================================
// NEW: Pending Approvals Count (lessons pending approval)
// ============================================================
$pending_approvals = 0;
$pending_query = $conn->query("
    SELECT COUNT(*) as pending
    FROM lessons
    WHERE approval_status = 'pending' OR approval_status IS NULL
");
if ($pending_query && $pending_query->num_rows > 0) {
    $pending_approvals = (int) $pending_query->fetch_assoc()['pending'];
}

// ============================================================
// NEW: Dashboard Statistics for KPI Cards
// ============================================================
$dashboard_kpis = [
    'total_students' => $total_students,
    'total_faculty' => $total_faculty,
    'gross_enrollment_rate' => $gross_enrollment_rate,
    'cohort_survival_rate' => $cohort_survival_rate,
    'completion_rate' => $completion_rate,
    'nat_average' => $nat_results['average'],
    'nat_trend' => $nat_results['trend'],
    'pending_approvals' => $pending_approvals,
];

// If requested via AJAX, return JSON for analytics only
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    echo json_encode([
        'login_analytics' => $login_analytics,
        'top_faculty_logins' => $top_faculty_logins,
        'upload_analytics' => $upload_analytics
    ]);
    exit;
}

// Merge all variables for the view
$__vars = get_defined_vars();

// Add new variables to the return array
return array_merge($__vars, [
    'academic_stats' => $academic_stats,
    'dashboard_kpis' => $dashboard_kpis,
    'top_faculty' => $top_faculty,
    'top_students' => $top_students,
    'recent_activities' => $recent_activities,
    'pending_approvals' => $pending_approvals,
    'nat_results' => $nat_results,
]);