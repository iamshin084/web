<?php

declare(strict_types=1);

/**
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['dean_id'])) {
    return redirect()->route('login');
}

$admin_id = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : (int) $_SESSION['dean_id'];
$admin_query = $conn->prepare("SELECT name, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)");
if (!$admin_query) {
    return redirect()->route('dashboard');
}
$admin_query->bind_param('i', $admin_id);
$admin_query->execute();
$admin_data = $admin_query->get_result()->fetch_assoc();
$admin_query->close();

$is_dean = ($admin_data['account_type'] ?? 1) == 3;
$dean_school_id = $is_dean ? (int) ($admin_data['school_id'] ?? 0) : 0;

$success = '';
$error = '';

// Get all schools (grade buckets)
$schools = [];
$schools_query = $conn->query("SELECT id, name FROM schools ORDER BY id");
if ($schools_query) {
    while ($row = $schools_query->fetch_assoc()) {
        $schools[] = $row;
    }
}

// Determine effective school ID
$effective_school_id = 0;
if ($is_dean && $dean_school_id > 0) {
    $effective_school_id = $dean_school_id;
} elseif (!empty($schools)) {
    $effective_school_id = (int) ($schools[0]['id'] ?? 0);
}

// Handle POST requests
if ($request->isMethod('post')) {
    $action = (string) $request->input('form_action', '');
    
    // Add Program
    if ($action === 'add_program') {
        $program_name = trim((string) $request->input('program_name', ''));
        $school_id = $effective_school_id;
        
        if ($program_name === '') {
            $error = 'Program name is required';
        } else {
            $check = $conn->prepare("SELECT id FROM programs WHERE program_name = ? AND school_id = ?");
            $check->bind_param('si', $program_name, $school_id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'Program already exists';
            } else {
                $insert = $conn->prepare("INSERT INTO programs (program_name, school_id) VALUES (?, ?)");
                $insert->bind_param('si', $program_name, $school_id);
                if ($insert->execute()) {
                    $success = 'Program added successfully';
                } else {
                    $error = 'Error adding program: ' . $conn->error;
                }
                $insert->close();
            }
            $check->close();
        }
    }
    
    // Add Section
    if ($action === 'add_section') {
        $program_id = (int) $request->input('program_id', 0);
        $section_name = trim((string) $request->input('section_name', ''));
        $grade_level = (string) $request->input('grade_level', '11');
        $room_number = trim((string) $request->input('room_number', ''));
        $max_students = (int) $request->input('max_students', 45);
        
        // Get program info
        $program_info = null;
        $prog_stmt = $conn->prepare("SELECT program_name, school_id FROM programs WHERE id = ?");
        $prog_stmt->bind_param('i', $program_id);
        $prog_stmt->execute();
        $program_info = $prog_stmt->get_result()->fetch_assoc();
        $prog_stmt->close();
        
        if (!$program_info) {
            $error = 'Invalid program selected';
        } elseif ($section_name === '') {
            $error = 'Section name is required';
        } else {
            // Determine track type from program name
            $track_type = (stripos($program_info['program_name'], 'techpro') !== false) ? 'TechPro' : 'Academic';
            $school_id = (int) $program_info['school_id'];
            
            $check = $conn->prepare("SELECT id FROM sections WHERE section_name = ? AND grade_level = ? AND track_type = ? AND school_id = ?");
            $check->bind_param('sssi', $section_name, $grade_level, $track_type, $school_id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'Section already exists';
            } else {
                $insert = $conn->prepare("
                    INSERT INTO sections (section_name, track_type, grade_level, school_id, room_number, max_students, status) 
                    VALUES (?, ?, ?, ?, ?, ?, 'Active')
                ");
                $insert->bind_param('sssiis', $section_name, $track_type, $grade_level, $school_id, $room_number, $max_students);
                if ($insert->execute()) {
                    $success = 'Section added successfully';
                } else {
                    $error = 'Error adding section: ' . $conn->error;
                }
                $insert->close();
            }
            $check->close();
        }
    }
    
    // Delete Section
    if ($action === 'delete_section') {
        $section_id = (int) $request->input('section_id', 0);
        $delete = $conn->prepare("DELETE FROM sections WHERE id = ?");
        $delete->bind_param('i', $section_id);
        if ($delete->execute()) {
            $success = 'Section deleted successfully';
        } else {
            $error = 'Error deleting section: ' . $conn->error;
        }
        $delete->close();
    }
}

// Get programs
$programs = [];
$programs_query = $conn->query("SELECT id, program_name, school_id FROM programs ORDER BY program_name");
if ($programs_query) {
    while ($row = $programs_query->fetch_assoc()) {
        $programs[] = $row;
    }
}

// Get sections with student counts - FIXED QUERY without GROUP BY issues
$sections = [];
$sections_query = $conn->query("
    SELECT 
        s.id,
        s.section_name,
        s.track_type,
        s.grade_level,
        s.school_id,
        s.room_number,
        s.max_students,
        s.status,
        s.created_at,
        (SELECT COUNT(*) FROM students st WHERE st.section_id = s.id) as current_students
    FROM sections s
    WHERE s.status = 'Active'
    ORDER BY s.track_type, s.grade_level, s.section_name
");

if ($sections_query) {
    while ($row = $sections_query->fetch_assoc()) {
        // Find matching program_id based on track_type
        $track = $row['track_type'] ?? '';
        $program_id = 0;
        
        if ($track === 'Academic') {
            $prog_find = $conn->query("SELECT id FROM programs WHERE program_name LIKE '%Academic%' LIMIT 1");
            if ($prog_find && $prog = $prog_find->fetch_assoc()) {
                $program_id = $prog['id'];
            }
            $prog_find?->close();
        } elseif ($track === 'TechPro') {
            $prog_find = $conn->query("SELECT id FROM programs WHERE program_name LIKE '%TechPro%' LIMIT 1");
            if ($prog_find && $prog = $prog_find->fetch_assoc()) {
                $program_id = $prog['id'];
            }
            $prog_find?->close();
        }
        
        $row['program_id'] = $program_id;
        $sections[] = $row;
    }
}

// Stats
$total_programs = count($programs);
$total_sections = count($sections);
$academic_sections = 0;
$techpro_sections = 0;

foreach ($sections as $sec) {
    $track = $sec['track_type'] ?? '';
    if ($track === 'Academic') {
        $academic_sections++;
    } elseif ($track === 'TechPro') {
        $techpro_sections++;
    }
}

return [
    'success' => $success,
    'error' => $error,
    'is_dean' => $is_dean,
    'programs' => $programs,
    'sections' => $sections,
    'total_programs' => $total_programs,
    'total_sections' => $total_sections,
    'academic_sections' => $academic_sections,
    'techpro_sections' => $techpro_sections,
    'user_name' => $admin_data['name'] ?? 'Admin',
    'user_role' => $is_dean ? 'Dean' : 'Administrator',
];