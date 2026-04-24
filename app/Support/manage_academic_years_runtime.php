<?php

declare(strict_types=1);

/**
 * Manage Academic Years — procedural runtime (mysqli).
 * Expects $conn from LegacyDashboardBootstrap (same DB as .env) and $request.
 *
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

if (! auth()->check()) {
    return redirect()->guest(route('login'));
}

$laravelUser = auth()->user();
$admin_id = (int) ($laravelUser->user_id ?: $laravelUser->id);

// Get admin info (allow Admin or Dean)
$admin_query = $conn->prepare("SELECT name, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)");
$admin_query->bind_param("i", $admin_id);
$admin_query->execute();
$admin_result = $admin_query->get_result();
$admin_data = $admin_result->fetch_assoc();
if (! $admin_data) {
    return redirect()->guest(route('login'));
}
$session_account_type = (int) ($laravelUser->account_type ?? ($admin_data['account_type'] ?? 1));
$user_role = (isset($admin_data['account_type']) && (int) $admin_data['account_type'] === 3) ? 'Dean' : 'Administrator';

// Check if columns exist
$semester_column_exists = false;
$enrollment_column_exists = false;

$check_semester = $conn->query("SHOW COLUMNS FROM academic_years LIKE 'semester'");
if ($check_semester && $check_semester->num_rows > 0) {
    $semester_column_exists = true;
}

$check_enrollment = $conn->query("SHOW COLUMNS FROM academic_years LIKE 'enrollment_status'");
if ($check_enrollment && $check_enrollment->num_rows > 0) {
    $enrollment_column_exists = true;
}

// Auto-archive semesters that have ended
if (! function_exists('autoArchiveSemesters')) {
    function autoArchiveSemesters($conn) {
    $today = date('Y-m-d');
    
    $archive_sql = "UPDATE academic_years 
                    SET status = 'Archived' 
                    WHERE status = 'Active' 
                    AND end_date < ? 
                    AND end_date IS NOT NULL";
    $archive_stmt = $conn->prepare($archive_sql);
    if ($archive_stmt) {
        $archive_stmt->bind_param("s", $today);
        $archive_stmt->execute();
        $archive_stmt->close();
    }
}
}

// Run auto-archive on page load
autoArchiveSemesters($conn);

$success_message = (string) (session()->pull('success') ?? '');
$error_message = (string) (session()->pull('error') ?? '');

if (! function_exists('may_academic_years_redirect')) {
    function may_academic_years_redirect(Request $request): RedirectResponse
    {
        $success = $_SESSION['success_message'] ?? null;
        $error = $_SESSION['error_message'] ?? null;
        unset($_SESSION['success_message'], $_SESSION['error_message']);
        $to = redirect()->route('admin.manage-academic-years', $request->query->all());
        if ($success !== null && $success !== '') {
            return $to->with('success', $success);
        }
        if ($error !== null && $error !== '') {
            return $to->with('error', $error);
        }

        return $to;
    }
}

if (! function_exists('validate_academic_year_dates')) {
    function validate_academic_year_dates(?string $start_date, ?string $end_date): ?string
    {
        if ($start_date === null || $start_date === '' || $end_date === null || $end_date === '') {
            return 'Please fill in all required fields (Academic Year, Grade Level, Start Date, End Date).';
        }

        $today = date('Y-m-d');
        if ($start_date < $today) {
            return 'Start date cannot be earlier than today.';
        }

        if ($end_date < $start_date) {
            return 'End date cannot be earlier than the start date.';
        }

        $minimum_end_date = date('Y-m-d', strtotime($start_date . ' +80 days'));
        if ($end_date < $minimum_end_date) {
            return 'End date must be at least 80 days after the start date.';
        }

        return null;
    }
}

if ($request->isMethod('post')) {
    $postAction = $request->input('action');
    if ($postAction !== null && $postAction !== '') {
        switch ((string) $postAction) {
            case 'create':
                $academic_year = isset($_POST['academic_year']) ? trim($_POST['academic_year']) : '';
                $semester = isset($_POST['semester']) ? $_POST['semester'] : '1st Semester';
                $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : null;
                $end_date = isset($_POST['end_date']) ? $_POST['end_date'] : null;
                $grade_selection = isset($_POST['grade_selection']) ? $_POST['grade_selection'] : '';
                $enrollment_status = (isset($_POST['enrollment_open']) && $_POST['enrollment_open'] == 'on') ? 'Open' : 'Closed';
                $auto_archive = isset($_POST['auto_archive']);

                if (! empty($academic_year) && ! empty($grade_selection) && ! empty($start_date) && ! empty($end_date)) {
                    $date_validation_error = validate_academic_year_dates($start_date, $end_date);
                    if ($date_validation_error !== null) {
                        $_SESSION['error_message'] = $date_validation_error;

                        return may_academic_years_redirect($request);
                    }

                    if ($grade_selection === 'all') {
                        $grade_level = 'all';

                        $check_duplicate_sql = "SELECT id FROM academic_years WHERE academic_year = ? AND grade_level = ?";
                        if ($semester_column_exists) {
                            $check_duplicate_sql .= " AND semester = ?";
                        }

                        $check_stmt = $conn->prepare($check_duplicate_sql);
                        if ($semester_column_exists) {
                            $check_stmt->bind_param("sss", $academic_year, $grade_level, $semester);
                        } else {
                            $check_stmt->bind_param("ss", $academic_year, $grade_level);
                        }
                        $check_stmt->execute();
                        $check_result = $check_stmt->get_result();

                        if ($check_result->num_rows > 0) {
                            return redirect()->route('admin.manage-academic-years', $request->query->all())
                                ->with('error', "An academic year with the same Semester ($semester) already exists for All Grades.");
                        }
                        $check_stmt->close();

                        if ($auto_archive) {
                            $archive_stmt = $conn->prepare("UPDATE academic_years SET status = 'Archived' WHERE grade_level = 'all' AND status = 'Active'");
                            if ($archive_stmt) {
                                $archive_stmt->execute();
                                $archive_stmt->close();
                            }
                        }

                        $school_query = $conn->query("SELECT id FROM schools LIMIT 1");
                        $school_row = $school_query->fetch_assoc();
                        $school_id = $school_row ? $school_row['id'] : 1;

                        if ($enrollment_column_exists && $semester_column_exists) {
                            $insert_stmt = $conn->prepare("INSERT INTO academic_years (academic_year, grade_level, semester, start_date, end_date, school_id, status, enrollment_status) VALUES (?, ?, ?, ?, ?, ?, 'Active', ?)");
                            if ($insert_stmt) {
                                $insert_stmt->bind_param("sssssis", $academic_year, $grade_level, $semester, $start_date, $end_date, $school_id, $enrollment_status);
                                if ($insert_stmt->execute()) {
                                    $_SESSION['success_message'] = "Academic year created successfully for All Grades with $semester.";
                                } else {
                                    $_SESSION['error_message'] = "Error creating academic year: " . $insert_stmt->error;
                                }
                                $insert_stmt->close();
                            }
                        } elseif ($semester_column_exists) {
                            $insert_stmt = $conn->prepare("INSERT INTO academic_years (academic_year, grade_level, semester, start_date, end_date, school_id, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')");
                            if ($insert_stmt) {
                                $insert_stmt->bind_param("sssssi", $academic_year, $grade_level, $semester, $start_date, $end_date, $school_id);
                                if ($insert_stmt->execute()) {
                                    $_SESSION['success_message'] = "Academic year created successfully for All Grades with $semester.";
                                } else {
                                    $_SESSION['error_message'] = "Error creating academic year: " . $insert_stmt->error;
                                }
                                $insert_stmt->close();
                            }
                        } else {
                            $insert_stmt = $conn->prepare("INSERT INTO academic_years (academic_year, grade_level, start_date, end_date, school_id, status) VALUES (?, ?, ?, ?, ?, 'Active')");
                            if ($insert_stmt) {
                                $insert_stmt->bind_param("ssssi", $academic_year, $grade_level, $start_date, $end_date, $school_id);
                                if ($insert_stmt->execute()) {
                                    $_SESSION['success_message'] = "Academic year created successfully for All Grades.";
                                } else {
                                    $_SESSION['error_message'] = "Error creating academic year: " . $insert_stmt->error;
                                }
                                $insert_stmt->close();
                            }
                        }
                    } else {
                        $grade_level = $grade_selection;

                        $check_duplicate_sql = "SELECT id FROM academic_years WHERE academic_year = ? AND grade_level = ?";
                        if ($semester_column_exists) {
                            $check_duplicate_sql .= " AND semester = ?";
                        }

                        $check_stmt = $conn->prepare($check_duplicate_sql);
                        if ($semester_column_exists) {
                            $check_stmt->bind_param("sss", $academic_year, $grade_level, $semester);
                        } else {
                            $check_stmt->bind_param("ss", $academic_year, $grade_level);
                        }
                        $check_stmt->execute();
                        $check_result = $check_stmt->get_result();

                        if ($check_result->num_rows > 0) {
                            return redirect()->route('admin.manage-academic-years', $request->query->all())
                                ->with('error', "An academic year with the same Semester ($semester) already exists for Grade $grade_level.");
                        }
                        $check_stmt->close();

                        $school_id = 0;
                        $school_query = $conn->prepare("SELECT id FROM schools WHERE name LIKE ?");
                        $grade_name = "%Grade $grade_level%";
                        $school_query->bind_param("s", $grade_name);
                        $school_query->execute();
                        $school_result = $school_query->get_result();
                        if ($school_row = $school_result->fetch_assoc()) {
                            $school_id = $school_row['id'];
                        } else {
                            $default_school = $conn->query("SELECT id FROM schools LIMIT 1");
                            $default_row = $default_school->fetch_assoc();
                            $school_id = $default_row ? $default_row['id'] : 1;
                        }
                        $school_query->close();

                        if ($auto_archive) {
                            $archive_stmt = $conn->prepare("UPDATE academic_years SET status = 'Archived' WHERE grade_level = ? AND status = 'Active'");
                            if ($archive_stmt) {
                                $archive_stmt->bind_param("s", $grade_level);
                                $archive_stmt->execute();
                                $archive_stmt->close();
                            }
                        }

                        if ($enrollment_column_exists && $semester_column_exists) {
                            $insert_stmt = $conn->prepare("INSERT INTO academic_years (academic_year, grade_level, semester, start_date, end_date, school_id, status, enrollment_status) VALUES (?, ?, ?, ?, ?, ?, 'Active', ?)");
                            if ($insert_stmt) {
                                $insert_stmt->bind_param("sssssis", $academic_year, $grade_level, $semester, $start_date, $end_date, $school_id, $enrollment_status);
                                if ($insert_stmt->execute()) {
                                    $_SESSION['success_message'] = "Academic year created successfully for Grade $grade_level with $semester.";
                                } else {
                                    $_SESSION['error_message'] = "Error creating academic year: " . $insert_stmt->error;
                                }
                                $insert_stmt->close();
                            }
                        } elseif ($semester_column_exists) {
                            $insert_stmt = $conn->prepare("INSERT INTO academic_years (academic_year, grade_level, semester, start_date, end_date, school_id, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')");
                            if ($insert_stmt) {
                                $insert_stmt->bind_param("sssssi", $academic_year, $grade_level, $semester, $start_date, $end_date, $school_id);
                                if ($insert_stmt->execute()) {
                                    $_SESSION['success_message'] = "Academic year created successfully for Grade $grade_level with $semester.";
                                } else {
                                    $_SESSION['error_message'] = "Error creating academic year: " . $insert_stmt->error;
                                }
                                $insert_stmt->close();
                            }
                        } else {
                            $insert_stmt = $conn->prepare("INSERT INTO academic_years (academic_year, grade_level, start_date, end_date, school_id, status) VALUES (?, ?, ?, ?, ?, 'Active')");
                            if ($insert_stmt) {
                                $insert_stmt->bind_param("ssssi", $academic_year, $grade_level, $start_date, $end_date, $school_id);
                                if ($insert_stmt->execute()) {
                                    $_SESSION['success_message'] = "Academic year created successfully for Grade $grade_level.";
                                } else {
                                    $_SESSION['error_message'] = "Error creating academic year: " . $insert_stmt->error;
                                }
                                $insert_stmt->close();
                            }
                        }
                    }
                } else {
                    $_SESSION['error_message'] = "Please fill in all required fields (Academic Year, Grade Level, Start Date, End Date).";
                }

                return may_academic_years_redirect($request);
                break;
                
            case 'update':
                $ay_id = isset($_POST['ay_id']) ? $_POST['ay_id'] : null;
                $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : null;
                $end_date = isset($_POST['end_date']) ? $_POST['end_date'] : null;
                $status = isset($_POST['status']) ? $_POST['status'] : 'Active';
                $enrollment_status = (isset($_POST['enrollment_open']) && $_POST['enrollment_open'] == 'on') ? 'Open' : 'Closed';

                if (! empty($ay_id)) {
                    $date_validation_error = validate_academic_year_dates($start_date, $end_date);
                    if ($date_validation_error !== null) {
                        $_SESSION['error_message'] = $date_validation_error;

                        return may_academic_years_redirect($request);
                    }

                    if ($enrollment_column_exists) {
                        $update_stmt = $conn->prepare("UPDATE academic_years SET start_date = ?, end_date = ?, status = ?, enrollment_status = ? WHERE id = ?");
                        if ($update_stmt) {
                            $update_stmt->bind_param("ssssi", $start_date, $end_date, $status, $enrollment_status, $ay_id);
                            if ($update_stmt->execute()) {
                                $_SESSION['success_message'] = "Academic year updated successfully.";
                            } else {
                                $_SESSION['error_message'] = "Error updating academic year: " . $update_stmt->error;
                            }
                            $update_stmt->close();
                        }
                    } else {
                        $update_stmt = $conn->prepare("UPDATE academic_years SET start_date = ?, end_date = ?, status = ? WHERE id = ?");
                        if ($update_stmt) {
                            $update_stmt->bind_param("sssi", $start_date, $end_date, $status, $ay_id);
                            if ($update_stmt->execute()) {
                                $_SESSION['success_message'] = "Academic year updated successfully.";
                            } else {
                                $_SESSION['error_message'] = "Error updating academic year: " . $update_stmt->error;
                            }
                            $update_stmt->close();
                        }
                    }
                } else {
                    $_SESSION['error_message'] = "Invalid academic year ID.";
                }

                return may_academic_years_redirect($request);
                break;

            case 'archive':
                $ay_id = $request->input('ay_id');
                if ($ay_id !== null && $ay_id !== '') {
                    $ay_id_int = (int) $ay_id;
                    $archive_stmt = $conn->prepare("UPDATE academic_years SET status = 'Archived' WHERE id = ?");
                    if ($archive_stmt) {
                        $archive_stmt->bind_param('i', $ay_id_int);
                        if ($archive_stmt->execute()) {
                            if ($archive_stmt->affected_rows > 0) {
                                $_SESSION['success_message'] = 'Academic year archived successfully.';
                            } else {
                                $_SESSION['error_message'] = 'Could not archive: no row updated (invalid id, or already archived).';
                            }
                        } else {
                            $_SESSION['error_message'] = 'Error archiving academic year: '.$archive_stmt->error;
                        }
                        $archive_stmt->close();
                    } else {
                        $_SESSION['error_message'] = 'Database error: '.$conn->error;
                    }
                } else {
                    $_SESSION['error_message'] = 'Invalid academic year ID.';
                }

                return may_academic_years_redirect($request);

            case 'retrieve':
                $ay_id = $request->input('ay_id');
                if ($ay_id !== null && $ay_id !== '') {
                    $ay_id_int = (int) $ay_id;
                    $retrieve_stmt = $conn->prepare("UPDATE academic_years SET status = 'Active' WHERE id = ?");
                    if ($retrieve_stmt) {
                        $retrieve_stmt->bind_param('i', $ay_id_int);
                        if ($retrieve_stmt->execute()) {
                            if ($retrieve_stmt->affected_rows > 0) {
                                $_SESSION['success_message'] = 'Academic year retrieved successfully.';
                            } else {
                                $_SESSION['error_message'] = 'Could not retrieve: no row updated (invalid id, or already active).';
                            }
                        } else {
                            $_SESSION['error_message'] = 'Error retrieving academic year: '.$retrieve_stmt->error;
                        }
                        $retrieve_stmt->close();
                    } else {
                        $_SESSION['error_message'] = 'Database error: '.$conn->error;
                    }
                } else {
                    $_SESSION['error_message'] = 'Invalid academic year ID.';
                }

                return may_academic_years_redirect($request);
        }
    }
}

// Build the SELECT clause based on existing columns
$select_clause = "ay.id, ay.academic_year, ay.start_date, ay.end_date, ay.status, ay.created_at";
if ($semester_column_exists) {
    $select_clause .= ", ay.semester";
}
if ($enrollment_column_exists) {
    $select_clause .= ", ay.enrollment_status";
}
$select_clause .= ", CASE 
    WHEN ay.grade_level = 'all' THEN 'All Grades' 
    ELSE CONCAT('Grade ', ay.grade_level) 
END as grade_level_display, ay.grade_level, COUNT(f.id) as file_count";

$active_ay = null;

// Get all academic years
$ay_sql = "SELECT $select_clause 
           FROM academic_years ay 
           LEFT JOIN files f ON ay.id = f.ay_id 
           GROUP BY ay.id 
           ORDER BY 
               CASE 
                   WHEN ay.grade_level = 'all' THEN 0 
                   ELSE CAST(ay.grade_level AS UNSIGNED) 
               END ASC,
               ay.start_date DESC";

$ay_query = $conn->prepare($ay_sql);
if ($ay_query) {
    $ay_query->execute();
    $academic_years_result = $ay_query->get_result();
} else {
    $academic_years_result = null;
    $error_message = "Database error: " . $conn->error;
}

// Get active academic year for display
$active_ay_sql = "SELECT $select_clause 
                  FROM academic_years ay 
                  LEFT JOIN files f ON ay.id = f.ay_id 
                  WHERE ay.status = 'Active' 
                  GROUP BY ay.id 
                  ORDER BY ay.start_date DESC 
                  LIMIT 1";
$active_ay_query = $conn->prepare($active_ay_sql);
if ($active_ay_query) {
    $active_ay_query->execute();
    $active_ay_result = $active_ay_query->get_result();
    $active_ay = $active_ay_result->fetch_assoc();
    $active_ay_query->close();
} else {
    $active_ay = null;
}

// Define semester options
$semesters = [
    '1st Semester' => '1st Semester',
    '2nd Semester' => '2nd Semester',
    '3rd Semester' => '3rd Semester',
    'Summer Class' => 'Summer Class',
];

$academic_years = [];
if (! empty($academic_years_result)) {
    while ($row = $academic_years_result->fetch_assoc()) {
        $academic_years[] = $row;
    }
}

return [
    'admin_data' => $admin_data,
    'session_account_type' => $session_account_type,
    'user_role' => $user_role,
    'success_message' => $success_message,
    'error_message' => $error_message,
    'semester_column_exists' => $semester_column_exists,
    'enrollment_column_exists' => $enrollment_column_exists,
    'academic_years' => $academic_years,
    'active_ay' => $active_ay ?? null,
    'semesters' => $semesters,
];
