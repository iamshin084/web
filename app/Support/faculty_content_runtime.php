<?php

use Illuminate\Http\Request;

require_once __DIR__.'/submission_paths.php';

if (!function_exists('learnova_faculty_content_upload_file')) {
    /**
     * @param  array<string, mixed>  $file  $_FILES entry
     * @return array{path: string, type: string}|null
     */
    function learnova_faculty_content_upload_file(array $file, string $subdir = 'content'): ?array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $dir = public_path('uploads/'.$subdir);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $name = time().'_'.basename((string) $file['name']);
        $full = $dir.DIRECTORY_SEPARATOR.$name;
        if (!move_uploaded_file((string) $file['tmp_name'], $full)) {
            return null;
        }
        $rel = 'uploads/'.$subdir.'/'.$name;
        $type = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return ['path' => $rel, 'type' => $type];
    }
}

/**
 * @return array<string, mixed>|\Illuminate\Http\RedirectResponse
 */
function learnova_faculty_content_run(Request $request, \mysqli $conn): array|\Illuminate\Http\RedirectResponse
{
    require_once app_path('Support/shs_schema_fixed.php');
    require_once app_path('Support/faculty_schedule_bootstrap.php');
    require_once app_path('Support/class_enrollment_helpers.php');
    ensure_shs_schema($conn);

    if (!isset($_SESSION['faculty_id'])) {
        abort(401);
    }

    $faculty_id = (int) $_SESSION['faculty_id'];

// Fetch faculty user info
$user_query = $conn->prepare("SELECT id, user_id, name, email, department, profile_picture, school_id, program_id FROM users WHERE user_id = ? AND account_type = 2");
$user_query->bind_param("i", $faculty_id);
$user_query->execute();
$user_result = $user_query->get_result();

if ($user_result->num_rows === 1) {
    $user_data = $user_result->fetch_assoc();
    $user_name = $user_data['name'];
    $user_department = $user_data['department'] ?? 'Faculty';
    $user_db_id = $user_data['id'];
    $profile_picture = $user_data['profile_picture'] ?? null;
    $school_id = $user_data['school_id'];
    $program_id = $user_data['program_id'];
} else {
    abort(403);
}
$user_query->close();

// Get profile picture
if (!$profile_picture) {
    $picture_query = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
    $picture_query->bind_param("i", $faculty_id);
    $picture_query->execute();
    $picture_result = $picture_query->get_result();
    if ($picture_result->num_rows === 1) {
        $picture_data = $picture_result->fetch_assoc();
        $profile_picture = $picture_data['profile_picture'];
    }
    $picture_query->close();
}

// Get current academic year
$academic_year_id = null;
$academic_year_name = 'Current Academic Year';
$ay_query = $conn->query("SELECT id, academic_year FROM academic_years WHERE status = 'Active' ORDER BY start_date DESC LIMIT 1");
if ($ay_query && $ay_query->num_rows > 0) {
    $current_academic_year = $ay_query->fetch_assoc();
    $academic_year_id = $current_academic_year['id'];
    $academic_year_name = $current_academic_year['academic_year'];
}
$ay_query->close();

// Get programs for folder creation dropdown
$programs_query = $conn->prepare("SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name ASC");
$programs_query->bind_param("i", $school_id);
$programs_query->execute();
$programs_result = $programs_query->get_result();
$programs_list = $programs_result->fetch_all(MYSQLI_ASSOC);
$programs_query->close();

// Get faculty's classes (same source as manage-class: assignments + faculty_schedules)
$faculty_classes = [];
learnova_ensure_default_faculty_schedules($conn, (int)$faculty_id, $academic_year_id);
$fsJoin = $conn->prepare("
    SELECT fs.schedule_id,
           fa.subject AS course_code,
           fa.subject AS course_name,
           fa.section,
           fs.day_of_week,
           fs.start_time,
           fs.end_time,
           fs.room
    FROM faculty_schedules fs
    INNER JOIN faculty_assignments fa ON fs.assignment_id = fa.assignment_id
    WHERE fs.faculty_id = ? AND fs.status = 'active' AND fa.status = 'active'
    ORDER BY FIELD(fs.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), fs.start_time
");
if ($fsJoin) {
    $fsJoin->bind_param('i', $faculty_id);
    $fsJoin->execute();
    $faculty_classes = $fsJoin->get_result()->fetch_all(MYSQLI_ASSOC);
    $fsJoin->close();
}

if (empty($faculty_classes)) {
    $classes_query = $conn->prepare("
        SELECT s.id as schedule_id, s.course_code, s.course_name, s.section, s.day_of_week,
               s.start_time, s.end_time, s.room
        FROM schedules s
        WHERE s.faculty_id = ? AND (s.academic_year_id = ? OR s.academic_year_id IS NULL)
        ORDER BY FIELD(s.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), s.start_time
    ");
    if ($classes_query) {
        $classes_query->bind_param('ii', $user_db_id, $academic_year_id);
        $classes_query->execute();
        $faculty_classes = $classes_query->get_result()->fetch_all(MYSQLI_ASSOC);
        $classes_query->close();
    }
}

$faculty_classes = array_values(array_filter($faculty_classes, function ($row) {
    return isset($row['schedule_id']) && (int)$row['schedule_id'] > 0;
}));

// Get selected class and tab
$selected_class_id = (int) $request->query('class_id', 0);
$valid_fc_ids = array_map('intval', array_column($faculty_classes, 'schedule_id'));
if ($selected_class_id <= 0 || !in_array($selected_class_id, $valid_fc_ids, true)) {
    $selected_class_id = count($faculty_classes) > 0 ? (int)$faculty_classes[0]['schedule_id'] : 0;
}
// Prefer POST 'tab' field, fallback to query string, fallback to deriving from action
$active_tab = (string) ($request->input('tab') ?: $request->query('tab', 'lessons'));

// Derive tab from action when tab not explicitly provided
if ($request->isMethod('post') && !$request->has('tab')) {
    $postAction = $request->input('action', '');
    if ($postAction === 'add_assignment')   $active_tab = 'assignments';
    elseif ($postAction === 'add_task')     $active_tab = 'tasks';
    elseif ($postAction === 'add_quiz')     $active_tab = 'quizzes';
    elseif ($postAction === 'add_lesson')   $active_tab = 'lessons';
    elseif ($postAction === 'grade_submission') $active_tab = 'submissions';
    elseif ($postAction === 'delete_item') {
        $deletedType = $request->input('item_type', '');
        if ($deletedType === 'assignment')  $active_tab = 'assignments';
        elseif ($deletedType === 'task')    $active_tab = 'tasks';
        elseif ($deletedType === 'quiz')    $active_tab = 'quizzes';
        else                                $active_tab = 'lessons';
    }
    elseif ($request->has('add_to_test_bank') || $request->has('update_test_bank') || $request->has('delete_test_bank')) $active_tab = 'testbank';
    elseif ($request->has('auto_generate_quiz')) $active_tab = 'quizzes';
}
$selected_class = null;
foreach ($faculty_classes as $class) {
    if ($class['schedule_id'] == $selected_class_id) {
        $selected_class = $class;
        break;
    }
}

// Handle folder creation
if ($request->isMethod('post') && $request->has('create_folder')) {
    $folder_name = trim($request->input('folder_name') ?? '');
    $folder_program_id = (int)($request->input('program_id') ?? 0);

    if (!empty($folder_name) && $folder_program_id > 0) {
        $program_check = $conn->prepare("SELECT id, program_name FROM programs WHERE id = ? AND school_id = ?");
        $program_check->bind_param("ii", $folder_program_id, $school_id);
        $program_check->execute();
        $program_data = $program_check->get_result()->fetch_assoc();

        if ($program_data) {
            $insert_folder = $conn->prepare("INSERT INTO folders (program_id, user_type, user_id, folder_name) VALUES (?, 'faculty', ?, ?)");
            $insert_folder->bind_param("iis", $folder_program_id, $faculty_id, $folder_name);
            if ($insert_folder->execute()) {
                $folder_success = "Folder '" . htmlspecialchars($folder_name) . "' created successfully in " . htmlspecialchars($program_data['program_name']) . "!";
            } else {
                $folder_error = "Error creating folder: " . $conn->error;
            }
        } else {
            $folder_error = "Invalid program selected.";
        }
    } else {
        $folder_error = "Please enter a folder name and select a program.";
    }
}

// Handle repository upload
if ($request->isMethod('post') && $request->has('save_to_repository')) {
    $title = trim($request->input('repo_title') ?? '');
    $description = trim($request->input('repo_description') ?? '');
    $content_type = $request->input('repo_content_type') ?? 'lesson';
    $program_id_repo = (int)($request->input('repo_program_id') ?? 0);
    $tags = trim($request->input('repo_tags') ?? '');
    $is_public = $request->has('is_public') ? 1 : 0;
    
    $file_path = $file_type = null;
    if (isset($_FILES['repo_file']) && $_FILES['repo_file']['error'] === UPLOAD_ERR_OK) {
        $upload = learnova_faculty_content_upload_file($_FILES['repo_file'], 'repository');
        if ($upload) { $file_path = $upload['path']; $file_type = $upload['type']; }
    }
    
    $insert = $conn->prepare("INSERT INTO repository (program_id, faculty_id, title, description, file_path, file_type, content_type, tags, is_public) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $insert->bind_param("iissssssi", $program_id_repo, $user_db_id, $title, $description, $file_path, $file_type, $content_type, $tags, $is_public);
    if ($insert->execute()) {
        $repo_success = "Content saved to repository successfully!";
    } else {
        $repo_error = "Error saving to repository: " . $conn->error;
    }
}

// Handle test bank addition with LOTS/HOTS
if ($request->isMethod('post') && $request->has('add_to_test_bank')) {
    $program_id_tb = (int)($request->input('tb_program_id') ?? 0);
    $subject = trim($request->input('tb_subject') ?? '');
    $topic = trim($request->input('tb_topic') ?? '');
    $difficulty = $request->input('tb_difficulty') ?? 'medium';
    $cognitive_level = $request->input('tb_cognitive_level') ?? 'LOTS';
    $skill_category = trim($request->input('tb_skill_category') ?? '');
    $question_type = $request->input('tb_question_type') ?? 'multiple_choice';
    $question_text = trim($request->input('tb_question_text') ?? '');
    $correct_answer = trim($request->input('tb_correct_answer') ?? '');
    $explanation = trim($request->input('tb_explanation') ?? '');
    $points = (int)($request->input('tb_points') ?? 1);
    
    $options = null;
    if ($question_type === 'multiple_choice' && $request->has('tb_options')) {
        $options_arr = array_filter(array_map('trim', explode("\n", $request->input('tb_options'))));
        $options = json_encode($options_arr);
    }
    
    $insert = $conn->prepare("INSERT INTO test_bank (faculty_id, program_id, subject, topic, difficulty, cognitive_level, skill_category, question_type, question_text, options, correct_answer, explanation, points) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $insert->bind_param("iissssssssssi", $user_db_id, $program_id_tb, $subject, $topic, $difficulty, $cognitive_level, $skill_category, $question_type, $question_text, $options, $correct_answer, $explanation, $points);
    if ($insert->execute()) {
        $tb_success = "Question added to test bank successfully!";
    } else {
        $tb_error = "Error adding to test bank: " . $conn->error;
    }
}

// Handle test bank update
if ($request->isMethod('post') && $request->has('update_test_bank')) {
    $tb_id = (int)($request->input('tb_id') ?? 0);
    $program_id_tb = (int)($request->input('tb_program_id') ?? 0);
    $subject = trim($request->input('tb_subject') ?? '');
    $topic = trim($request->input('tb_topic') ?? '');
    $difficulty = $request->input('tb_difficulty') ?? 'medium';
    $cognitive_level = $request->input('tb_cognitive_level') ?? 'LOTS';
    $skill_category = trim($request->input('tb_skill_category') ?? '');
    $question_type = $request->input('tb_question_type') ?? 'multiple_choice';
    $question_text = trim($request->input('tb_question_text') ?? '');
    $correct_answer = trim($request->input('tb_correct_answer') ?? '');
    $explanation = trim($request->input('tb_explanation') ?? '');
    $points = (int)($request->input('tb_points') ?? 1);
    
    $options = null;
    if ($question_type === 'multiple_choice' && $request->has('tb_options')) {
        $options_arr = array_filter(array_map('trim', explode("\n", $request->input('tb_options'))));
        $options = json_encode($options_arr);
    }
    
    $update = $conn->prepare("UPDATE test_bank SET program_id = ?, subject = ?, topic = ?, difficulty = ?, cognitive_level = ?, skill_category = ?, question_type = ?, question_text = ?, options = ?, correct_answer = ?, explanation = ?, points = ? WHERE id = ? AND faculty_id = ?");
    $update->bind_param("isssssssssssii", $program_id_tb, $subject, $topic, $difficulty, $cognitive_level, $skill_category, $question_type, $question_text, $options, $correct_answer, $explanation, $points, $tb_id, $user_db_id);
    if ($update->execute()) {
        $tb_success = "Question updated successfully!";
    } else {
        $tb_error = "Error updating question: " . $conn->error;
    }
}

// Handle test bank delete
if ($request->isMethod('post') && $request->has('delete_test_bank')) {
    $tb_id = (int)($request->input('tb_id') ?? 0);
    $delete = $conn->prepare("DELETE FROM test_bank WHERE id = ? AND faculty_id = ?");
    $delete->bind_param("ii", $tb_id, $user_db_id);
    if ($delete->execute()) {
        $tb_success = "Question deleted successfully!";
    } else {
        $tb_error = "Error deleting question: " . $conn->error;
    }
}

// Handle auto-generate quiz from test bank
if ($request->isMethod('post') && $request->has('auto_generate_quiz')) {
    $program_filter = (int)($request->input('auto_program_id') ?? 0);
    $difficulty_filter = $request->input('auto_difficulty') ?? '';
    $cognitive_filter = $request->input('auto_cognitive_level') ?? '';
    $num_questions = (int)($request->input('num_questions') ?? 5);
    $quiz_title = trim($request->input('auto_quiz_title') ?? 'Auto-generated Quiz');
    $schedule_id = (int)($request->input('schedule_id') ?? 0);
    $due_date = $request->input('auto_due_date') ?? '';
    $time_limit = (int)($request->input('auto_time_limit') ?? 30);
    
    // Build query to get random questions from test bank
    $sql = "SELECT * FROM test_bank WHERE faculty_id = ?";
    $params = [$user_db_id];
    $types = "i";
    
    if ($program_filter > 0) {
        $sql .= " AND program_id = ?";
        $params[] = $program_filter;
        $types .= "i";
    }
    if ($difficulty_filter && $difficulty_filter != '') {
        $sql .= " AND difficulty = ?";
        $params[] = $difficulty_filter;
        $types .= "s";
    }
    if ($cognitive_filter && $cognitive_filter != '') {
        $sql .= " AND cognitive_level = ?";
        $params[] = $cognitive_filter;
        $types .= "s";
    }
    
    $sql .= " ORDER BY RAND() LIMIT ?";
    $params[] = $num_questions;
    $types .= "i";
    
    $random_query = $conn->prepare($sql);
    $random_query->bind_param($types, ...$params);
    $random_query->execute();
    $random_result = $random_query->get_result();
    
    $questions = [];
    $total_points = 0;
    $lots_count = 0;
    $hots_count = 0;
    
    while ($row = $random_result->fetch_assoc()) {
        $questions[] = [
            'text' => $row['question_text'],
            'type' => $row['question_type'],
            'points' => $row['points'],
            'options' => json_decode($row['options'], true) ?: [],
            'correct_answer' => $row['correct_answer'],
            'explanation' => $row['explanation'],
            'cognitive_level' => $row['cognitive_level']
        ];
        $total_points += $row['points'];
        if ($row['cognitive_level'] == 'HOTS') {
            $hots_count++;
        } else {
            $lots_count++;
        }
    }
    
    if (count($questions) > 0 && $schedule_id > 0) {
        $qctx = learnova_quiz_denormalized_for_schedule($conn, $schedule_id, $user_db_id);
        $t_teacher_id = (int) ($qctx['teacher_id'] ?? 0) > 0 ? (int) $qctx['teacher_id'] : (int) $user_db_id;
        $t_sub_id = $qctx['subject_id'];
        $t_sec_id = $qctx['section_id'];
        $t_ay_id = $qctx['academic_year_id'];
        $auto_quiz_desc = 'Auto-generated quiz from test bank';
        $cognitive_analysis = json_encode(['lots' => $lots_count, 'hots' => $hots_count, 'total' => count($questions)]);
        $qjson = json_encode($questions);
        $insert_quiz = $conn->prepare("INSERT INTO quizzes (schedule_id, title, description, due_date, time_limit, max_score, questions, cognitive_analysis, teacher_id, subject_id, section_id, academic_year_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert_quiz->bind_param('isssiissiiii', $schedule_id, $quiz_title, $auto_quiz_desc, $due_date, $time_limit, $total_points, $qjson, $cognitive_analysis, $t_teacher_id, $t_sub_id, $t_sec_id, $t_ay_id);
        if ($insert_quiz->execute()) {
            $content_success = "Quiz '" . htmlspecialchars($quiz_title) . "' generated successfully with " . count($questions) . " questions ($lots_count LOTS, $hots_count HOTS)!";
        } else {
            $content_error = "Error generating quiz: " . $conn->error;
        }
    } else {
        $content_error = "No questions found matching your criteria or no class selected.";
    }
}

// Handle AI-generated lesson â†’ queue for Validate AI Content (matches ai_generated_content schema: faculty_id, source_text, generated_content JSON)
if ($request->isMethod('post') && $request->has('publish_ai_lesson')) {
    $schedule_id_ai = (int)($request->input('schedule_id') ?? 0);
    $title = trim($request->input('lesson_title') ?? '');
    $content = trim($request->input('lesson_content') ?? '');
    $skill_gaps = trim($request->input('skill_gaps') ?? '');
    $cognitive_focus = $request->input('cognitive_focus') ?? 'BOTH';
    if (!in_array($cognitive_focus, ['LOTS', 'HOTS', 'BOTH'], true)) {
        $cognitive_focus = 'BOTH';
    }

    if ($schedule_id_ai <= 0 || !in_array($schedule_id_ai, $valid_fc_ids, true)) {
        $content_error = 'Invalid class selected for AI lesson.';
    } elseif ($title === '' || $content === '') {
        $content_error = 'Lesson title and content are required.';
    } else {
        $source_text = "Lesson draft: {$title}\nSkill gaps: {$skill_gaps}\nCognitive focus: {$cognitive_focus}";
        $payload = json_encode([
            'reviewer' => $content,
            'title' => $title,
            'content' => $content,
            'skill_gaps' => $skill_gaps,
            'cognitive_focus' => $cognitive_focus,
            'kind' => 'lesson_draft',
        ], JSON_UNESCAPED_UNICODE);
        $insert_ai = $conn->prepare("
            INSERT INTO ai_generated_content (id, faculty_id, schedule_id, content_type, source_text, generated_content, status)
            SELECT COALESCE(MAX(id), 0) + 1, ?, ?, 'reviewer', ?, ?, 'pending'
            FROM ai_generated_content
        ");
        if ($insert_ai) {
            $insert_ai->bind_param("iiss", $user_db_id, $schedule_id_ai, $source_text, $payload);
            if ($insert_ai->execute()) {
                $content_success = 'AI lesson draft submitted. An administrator will review it under Admin → Lesson approvals.';
            } else {
                $content_error = 'Error submitting lesson: ' . $conn->error;
            }
            $insert_ai->close();
        } else {
            $content_error = 'Could not queue lesson: ' . $conn->error;
        }
    }
}

// Handle content POST requests
if ($request->isMethod('post') && $request->has('action'))  {
    $action = $request->input('action') ?? '';
    $schedule_id = (int)($request->input('schedule_id') ?? 0);

    if ($action === 'add_lesson') {
        $title = trim($request->input('title') ?? '');
        $description = trim($request->input('description') ?? '');
        $content = trim($request->input('content') ?? '');
        $use_repository = (int) $request->has('use_repository');
        $repo_id = $request->has('repo_id') ? (int) $request->input('repo_id') : 0;

        $file_path = '';
        $file_type = '';

        if ($schedule_id <= 0 || !in_array($schedule_id, $valid_fc_ids, true)) {
            $content_error = 'Invalid class â€” cannot add lesson.';
        } elseif ($title === '') {
            $content_error = 'Lesson title is required.';
        } else {
            if ($use_repository && $repo_id > 0) {
                $repo_query = $conn->prepare("SELECT file_path, file_type FROM repository WHERE id = ? AND faculty_id = ?");
                $repo_query->bind_param("ii", $repo_id, $user_db_id);
                $repo_query->execute();
                $repo_data = $repo_query->get_result()->fetch_assoc();
                $repo_query->close();
                if ($repo_data) {
                    $file_path = (string)($repo_data['file_path'] ?? '');
                    $file_type = (string)($repo_data['file_type'] ?? '');
                }
            } elseif (isset($_FILES['lesson_file']) && $_FILES['lesson_file']['error'] === UPLOAD_ERR_OK) {
                $upload = learnova_faculty_content_upload_file($_FILES['lesson_file'], 'content');
                if ($upload) {
                    $file_path = $upload['path'];
                    $file_type = $upload['type'];
                }
            }

            $q = $conn->prepare("
                INSERT INTO lessons (id, schedule_id, title, description, content, file_path, file_type, approval_status)
                SELECT COALESCE(MAX(id), 0) + 1, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), 'pending'
                FROM lessons
            ");
            if ($q) {
                $q->bind_param('isssss', $schedule_id, $title, $description, $content, $file_path, $file_type);
                if ($q->execute()) {
                    $content_success = 'Lesson submitted. It will appear to students after an administrator approves it.';
                } else {
                    $content_error = 'Could not add lesson: ' . htmlspecialchars($conn->error);
                }
                $q->close();
            } else {
                $content_error = 'Could not add lesson: ' . htmlspecialchars($conn->error);
            }
        }
    }
    elseif ($action === 'add_assignment') {
        $title = trim($request->input('title') ?? '');
        $description = trim($request->input('description') ?? '');
        $instructions = trim($request->input('instructions') ?? '');
        $due_date = $request->input('due_date') ?? '';
        $max_score = (int)($request->input('max_score') ?? 100);
        $use_repository = (int) $request->has('use_repository');
        $repo_id = $request->has('repo_id') ? (int) $request->input('repo_id') : 0;

        $submission_mode = trim((string) ($request->input('submission_mode') ?? 'either'));
        $modeWhitelist = ['file_only', 'text_only', 'either', 'both'];
        if (! in_array($submission_mode, $modeWhitelist, true)) {
            $submission_mode = 'either';
        }

        $rawExt = $request->input('allowed_ext', []);
        if (! is_array($rawExt)) {
            $rawExt = [];
        }
        foreach (array_filter(array_map('trim', explode(',', (string) ($request->input('allowed_extensions_custom', ''))))) as $p) {
            $rawExt[] = $p;
        }
        $normalizedExt = [];
        foreach ($rawExt as $e) {
            $e = strtolower(ltrim(trim((string) $e), '.'));
            if ($e !== '' && strlen($e) <= 12 && preg_match('/^[a-z0-9]+$/', $e)) {
                $normalizedExt[] = $e;
            }
        }
        $normalizedExt = array_values(array_unique($normalizedExt));
        $allowed_csv = $normalizedExt === [] ? '' : implode(',', $normalizedExt);
        if ($submission_mode === 'text_only') {
            $allowed_csv = '';
        } elseif (in_array($submission_mode, ['file_only', 'either', 'both'], true) && $allowed_csv === '') {
            $allowed_csv = 'pdf,doc,docx,ppt,pptx,xls,xlsx,png,jpg,jpeg';
        }

        $file_path = $file_type = null;

        if ($use_repository && $repo_id > 0) {
            $repo_query = $conn->prepare('SELECT file_path, file_type FROM repository WHERE id = ? AND faculty_id = ?');
            $repo_query->bind_param('ii', $repo_id, $user_db_id);
            $repo_query->execute();
            $repo_data = $repo_query->get_result()->fetch_assoc();
            if ($repo_data) {
                $file_path = $repo_data['file_path'];
                $file_type = $repo_data['file_type'];
            }
        } elseif (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] === UPLOAD_ERR_OK) {
            $upload = learnova_faculty_content_upload_file($_FILES['assignment_file'], 'content');
            if ($upload) {
                $file_path = $upload['path'];
                $file_type = $upload['type'];
            }
        }

        $actx = learnova_quiz_denormalized_for_schedule($conn, $schedule_id, $user_db_id);
        $a_teacher_id = (int) ($actx['teacher_id'] ?? 0) > 0 ? (int) $actx['teacher_id'] : (int) $user_db_id;
        $a_sub_id = $actx['subject_id'];
        $a_sec_id = $actx['section_id'];
        $a_ay_id = $actx['academic_year_id'];

        $q = $conn->prepare('INSERT INTO assignments (schedule_id, title, description, instructions, due_date, max_score, file_path, file_type, submission_mode, allowed_file_extensions, teacher_id, subject_id, section_id, academic_year_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if ($q) {
            $fp = (string) ($file_path ?? '');
            $ft = (string) ($file_type ?? '');
            $q->bind_param(
                'issssissssiiii',
                $schedule_id,
                $title,
                $description,
                $instructions,
                $due_date,
                $max_score,
                $fp,
                $ft,
                $submission_mode,
                $allowed_csv,
                $a_teacher_id,
                $a_sub_id,
                $a_sec_id,
                $a_ay_id
            );
            $q->execute();
            $q->close();
        }
        $content_success = 'Assignment added successfully!';
    }
    elseif ($action === 'add_task') {
        $title = trim($request->input('title') ?? '');
        $description = trim($request->input('description') ?? '');
        $instructions = trim($request->input('instructions') ?? '');
        $due_date = $request->input('due_date') ?? '';
        $max_score = (int)($request->input('max_score') ?? 100);
        
        $file_path = $file_type = null;
        if (isset($_FILES['task_file']) && $_FILES['task_file']['error'] === UPLOAD_ERR_OK) {
            $upload = learnova_faculty_content_upload_file($_FILES['task_file'], 'content');
            if ($upload) { $file_path = $upload['path']; $file_type = $upload['type']; }
        }
        
        $q = $conn->prepare("INSERT INTO tasks (schedule_id, title, description, instructions, due_date, max_score, file_path, file_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $q->bind_param("issssiss", $schedule_id, $title, $description, $instructions, $due_date, $max_score, $file_path, $file_type);
        $q->execute(); $q->close();
        $content_success = "Task added successfully!";
    }
    elseif ($action === 'add_quiz') {
        $title = trim($request->input('title') ?? '');
        $description = trim($request->input('description') ?? '');
        $due_date = $request->input('due_date') ?? '';
        $time_limit = (int)($request->input('time_limit') ?? 0);
        $max_score = (int)($request->input('max_score') ?? 100);
        $use_test_bank = $request->has('use_test_bank') ? 1 : 0;
        $selected_questions = $request->input('selected_questions', []);
        
        $questions = [];
        $lots_count = 0;
        $hots_count = 0;
        
        if ($use_test_bank && !empty($selected_questions)) {
            $placeholders = implode(',', array_fill(0, count($selected_questions), '?'));
            $tb_query = $conn->prepare("SELECT * FROM test_bank WHERE id IN ($placeholders) AND faculty_id = ?");
            $params = array_merge($selected_questions, [$user_db_id]);
            $types = str_repeat('i', count($selected_questions)) . 'i';
            $tb_query->bind_param($types, ...$params);
            $tb_query->execute();
            $tb_result = $tb_query->get_result();
            while ($row = $tb_result->fetch_assoc()) {
                $questions[] = [
                    'text' => $row['question_text'],
                    'type' => $row['question_type'],
                    'points' => $row['points'],
                    'options' => json_decode($row['options'], true) ?: [],
                    'correct_answer' => $row['correct_answer'],
                    'explanation' => $row['explanation'],
                    'cognitive_level' => $row['cognitive_level']
                ];
                if ($row['cognitive_level'] == 'HOTS') {
                    $hots_count++;
                } else {
                    $lots_count++;
                }
            }
        } else {
            $qtexts = $request->input('question_text') ?? [];
            $qtypes = $request->input('question_type') ?? [];
            $qpoints = $request->input('question_points') ?? [];
            $qoptions = $request->input('question_options') ?? [];
            $qanswers = $request->input('correct_answer') ?? [];
            $qcognitive = $request->input('cognitive_level') ?? [];
            
            for ($i = 0; $i < count($qtexts); $i++) {
                if (!empty($qtexts[$i])) {
                    $cognitive = isset($qcognitive[$i]) ? $qcognitive[$i] : 'LOTS';
                    $questions[] = [
                        'text' => $qtexts[$i],
                        'type' => $qtypes[$i],
                        'points' => (int)($qpoints[$i] ?? 1),
                        'options' => isset($qoptions[$i]) ? array_filter(array_map('trim', explode("\n", $qoptions[$i]))) : [],
                        'correct_answer' => $qanswers[$i] ?? '',
                        'explanation' => '',
                        'cognitive_level' => $cognitive
                    ];
                    if ($cognitive == 'HOTS') {
                        $hots_count++;
                    } else {
                        $lots_count++;
                    }
                }
            }
        }
        
        $qctx = learnova_quiz_denormalized_for_schedule($conn, $schedule_id, $user_db_id);
        $t_teacher_id = (int) ($qctx['teacher_id'] ?? 0) > 0 ? (int) $qctx['teacher_id'] : (int) $user_db_id;
        $t_sub_id = $qctx['subject_id'];
        $t_sec_id = $qctx['section_id'];
        $t_ay_id = $qctx['academic_year_id'];
        $cognitive_analysis = json_encode(['lots' => $lots_count, 'hots' => $hots_count, 'total' => count($questions)]);
        $qjson = json_encode($questions);
        $q = $conn->prepare("INSERT INTO quizzes (schedule_id, title, description, due_date, time_limit, max_score, questions, cognitive_analysis, teacher_id, subject_id, section_id, academic_year_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $q->bind_param('isssiissiiii', $schedule_id, $title, $description, $due_date, $time_limit, $max_score, $qjson, $cognitive_analysis, $t_teacher_id, $t_sub_id, $t_sec_id, $t_ay_id);
        $q->execute(); $q->close();
        $content_success = "Quiz added successfully! ($lots_count LOTS, $hots_count HOTS questions)";
    }
    elseif ($action === 'grade_submission') {
        $submission_id = (int)($request->input('submission_id') ?? 0);
        $submission_type = $request->input('submission_type') ?? '';
        $grade = (float)($request->input('grade') ?? 0);
        $feedback = trim($request->input('feedback') ?? '');
        
        $table = '';
        if ($submission_type === 'assignment') $table = 'assignment_submissions';
        elseif ($submission_type === 'quiz') $table = 'quiz_attempts';
        elseif ($submission_type === 'task') $table = 'task_submissions';
        
        if ($table) {
            $update = $conn->prepare("UPDATE $table SET grade = ?, feedback = ?, graded_at = NOW() WHERE id = ?");
            $update->bind_param("dsi", $grade, $feedback, $submission_id);
            $update->execute();
            
            // Update student proficiency based on quiz results
            if ($submission_type === 'quiz') {
                $get_quiz = $conn->prepare("
                    SELECT qa.student_id, q.questions, qa.answers, qa.score, q.max_score
                    FROM quiz_attempts qa
                    JOIN quizzes q ON qa.quiz_id = q.id
                    WHERE qa.id = ?
                ");
                $get_quiz->bind_param("i", $submission_id);
                $get_quiz->execute();
                $quiz_data = $get_quiz->get_result()->fetch_assoc();
                
                if ($quiz_data) {
                    $questions = json_decode($quiz_data['questions'], true);
                    $answers = json_decode($quiz_data['answers'], true);
                    $percentage = ($quiz_data['score'] / $quiz_data['max_score']) * 100;
                    
                    // Update proficiency for LOTS and HOTS separately
                    $lots_correct = 0;
                    $lots_total = 0;
                    $hots_correct = 0;
                    $hots_total = 0;
                    
                    foreach ($questions as $idx => $q) {
                        $is_correct = ($answers[$idx] ?? '') == $q['correct_answer'];
                        if (isset($q['cognitive_level']) && $q['cognitive_level'] == 'HOTS') {
                            $hots_total++;
                            if ($is_correct) $hots_correct++;
                        } else {
                            $lots_total++;
                            if ($is_correct) $lots_correct++;
                        }
                    }
                    
                    // Update LOTS proficiency
                    if ($lots_total > 0) {
                        $lots_score = ($lots_correct / $lots_total) * 100;
                        $upsert_lots = $conn->prepare("
                            INSERT INTO student_proficiency (student_id, subject, cognitive_level, proficiency_score, total_attempts, correct_attempts, last_assessment_date) 
                            VALUES (?, ?, 'LOTS', ?, 1, ?, NOW())
                            ON DUPLICATE KEY UPDATE 
                            proficiency_score = (proficiency_score * total_attempts + ?) / (total_attempts + 1),
                            total_attempts = total_attempts + 1,
                            correct_attempts = correct_attempts + ?,
                            last_assessment_date = NOW()
                        ");
                        $upsert_lots->bind_param("isiiii", $quiz_data['student_id'], $selected_class['course_name'], $lots_score, $lots_correct, $lots_score, $lots_correct);
                        $upsert_lots->execute();
                    }
                    
                    // Update HOTS proficiency
                    if ($hots_total > 0) {
                        $hots_score = ($hots_correct / $hots_total) * 100;
                        $upsert_hots = $conn->prepare("
                            INSERT INTO student_proficiency (student_id, subject, cognitive_level, proficiency_score, total_attempts, correct_attempts, last_assessment_date) 
                            VALUES (?, ?, 'HOTS', ?, 1, ?, NOW())
                            ON DUPLICATE KEY UPDATE 
                            proficiency_score = (proficiency_score * total_attempts + ?) / (total_attempts + 1),
                            total_attempts = total_attempts + 1,
                            correct_attempts = correct_attempts + ?,
                            last_assessment_date = NOW()
                        ");
                        $upsert_hots->bind_param("isiiii", $quiz_data['student_id'], $selected_class['course_name'], $hots_score, $hots_correct, $hots_score, $hots_correct);
                        $upsert_hots->execute();
                    }
                }
            }
            
            $grading_success = "Submission graded and proficiency updated!";
        }
    }
    elseif ($action === 'delete_item') {
        $item_type = $request->input('item_type') ?? '';
        $item_id = (int)($request->input('item_id') ?? 0);
        $table = ['lesson' => 'lessons', 'assignment' => 'assignments', 'quiz' => 'quizzes', 'task' => 'tasks'][$item_type] ?? '';
        if ($table) {
            $q = $conn->prepare("DELETE FROM $table WHERE id = ? AND schedule_id = ?");
            $q->bind_param("ii", $item_id, $schedule_id);
            $q->execute(); $q->close();
            $content_success = "Item deleted successfully!";
        }
    }
    
    // Redirect to avoid form resubmission (PRG pattern)
    return redirect()->route('faculty.content', ['class_id' => $schedule_id, 'tab' => $active_tab]);
}

// Fetch content for selected class
$lessons = $assignments = $quizzes = $tasks = [];
if ($selected_class_id) {
    $lq = $conn->prepare("SELECT * FROM lessons WHERE schedule_id = ? ORDER BY created_at DESC");
    $lq->bind_param("i", $selected_class_id); $lq->execute();
    $lessons = $lq->get_result()->fetch_all(MYSQLI_ASSOC); $lq->close();

    $aq = $conn->prepare("SELECT * FROM assignments WHERE schedule_id = ? ORDER BY due_date ASC");
    $aq->bind_param("i", $selected_class_id); $aq->execute();
    $assignments = $aq->get_result()->fetch_all(MYSQLI_ASSOC); $aq->close();
    
    $tq = $conn->prepare("SELECT * FROM tasks WHERE schedule_id = ? ORDER BY due_date ASC");
    $tq->bind_param("i", $selected_class_id); $tq->execute();
    $tasks = $tq->get_result()->fetch_all(MYSQLI_ASSOC); $tq->close();

    $qq = $conn->prepare("SELECT * FROM quizzes WHERE schedule_id = ? ORDER BY due_date ASC");
    $qq->bind_param("i", $selected_class_id); $qq->execute();
    $quizzes = $qq->get_result()->fetch_all(MYSQLI_ASSOC); $qq->close();
    
    // Add cognitive analysis to each quiz
    foreach ($quizzes as &$quiz) {
        $cognitive_data = json_decode($quiz['cognitive_analysis'], true);
        if ($cognitive_data) {
            $quiz['lots_count'] = $cognitive_data['lots'] ?? 0;
            $quiz['hots_count'] = $cognitive_data['hots'] ?? 0;
        } else {
            // Calculate from questions if not stored
            $questions = json_decode($quiz['questions'], true);
            $lots = 0;
            $hots = 0;
            foreach ($questions as $q) {
                if (isset($q['cognitive_level']) && $q['cognitive_level'] == 'HOTS') {
                    $hots++;
                } else {
                    $lots++;
                }
            }
            $quiz['lots_count'] = $lots;
            $quiz['hots_count'] = $hots;
        }
    }
}

// Fetch submissions for selected class
$assignment_submissions = $quiz_attempts = $task_submissions = [];
$class_students = [];

if ($selected_class_id) {
    // Students enrolled in this schedule (class_enrollments.student_id -> students.id)
    $student_query = $conn->prepare("
        SELECT DISTINCT st.id,
            TRIM(CONCAT_WS(' ', st.first_name, NULLIF(st.middle_name, ''), st.last_name)) AS name,
            st.email,
            st.last_name,
            st.first_name
        FROM class_enrollments e
        JOIN students st ON e.student_id = st.id
        WHERE e.schedule_id = ? AND e.status = 'active'
        ORDER BY st.last_name, st.first_name
    ");
    if ($student_query) {
        $student_query->bind_param("i", $selected_class_id);
        $student_query->execute();
        $class_students = $student_query->get_result()->fetch_all(MYSQLI_ASSOC);
        $student_query->close();
    }

    // Get assignment submissions (student_id references students.id)
    $as_query = $conn->prepare("
        SELECT s.*,
            TRIM(CONCAT_WS(' ', st.first_name, NULLIF(st.middle_name, ''), st.last_name)) AS student_name,
            a.title AS assignment_title
        FROM assignment_submissions s
        JOIN students st ON s.student_id = st.id
        JOIN assignments a ON s.assignment_id = a.id
        WHERE a.schedule_id = ?
        ORDER BY s.submitted_at DESC
    ");
    if ($as_query) {
        $as_query->bind_param("i", $selected_class_id);
        $as_query->execute();
        $assignment_submissions = $as_query->get_result()->fetch_all(MYSQLI_ASSOC);
        $as_query->close();
        foreach ($assignment_submissions as &$asRow) {
            $asRow['file_public_url'] = learnova_submissions_public_file_url($asRow['file_path'] ?? null);
        }
        unset($asRow);
    }

    $qa_query = $conn->prepare("
        SELECT qa.*,
            TRIM(CONCAT_WS(' ', st.first_name, NULLIF(st.middle_name, ''), st.last_name)) AS student_name,
            q.title AS quiz_title, q.cognitive_analysis
        FROM quiz_attempts qa
        JOIN students st ON qa.student_id = st.id
        JOIN quizzes q ON qa.quiz_id = q.id
        WHERE q.schedule_id = ?
        ORDER BY qa.submitted_at DESC
    ");
    if ($qa_query) {
        $qa_query->bind_param("i", $selected_class_id);
        $qa_query->execute();
        $quiz_attempts = $qa_query->get_result()->fetch_all(MYSQLI_ASSOC);
        $qa_query->close();
    }

    $ts_query = $conn->prepare("
        SELECT s.*,
            TRIM(CONCAT_WS(' ', st.first_name, NULLIF(st.middle_name, ''), st.last_name)) AS student_name,
            t.title AS task_title
        FROM task_submissions s
        JOIN students st ON s.student_id = st.id
        JOIN tasks t ON s.task_id = t.id
        WHERE t.schedule_id = ?
        ORDER BY s.submitted_at DESC
    ");
    if ($ts_query) {
        $ts_query->bind_param("i", $selected_class_id);
        $ts_query->execute();
        $task_submissions = $ts_query->get_result()->fetch_all(MYSQLI_ASSOC);
        $ts_query->close();
        foreach ($task_submissions as &$tsRow) {
            $tsRow['file_public_url'] = learnova_submissions_public_file_url($tsRow['file_path'] ?? null);
        }
        unset($tsRow);
    }
}

// Fetch repository items
$repository_items = [];
$repo_query = $conn->prepare("SELECT * FROM repository WHERE faculty_id = ? ORDER BY created_at DESC");
$repo_query->bind_param("i", $user_db_id);
$repo_query->execute();
$repository_items = $repo_query->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch test bank items with cognitive levels
$test_bank_items = [];
$tb_query = $conn->prepare("SELECT * FROM test_bank WHERE faculty_id = ? ORDER BY created_at DESC");
$tb_query->bind_param("i", $user_db_id);
$tb_query->execute();
$test_bank_items = $tb_query->get_result()->fetch_all(MYSQLI_ASSOC);

// Get pending AI content for validation count
$pending_ai_count = 0;
$pending_query = $conn->prepare("SELECT COUNT(*) as count FROM ai_generated_content WHERE status = 'pending'");
$pending_query->execute();
$pending_result = $pending_query->get_result();
if ($pending_result) {
    $pending_ai_count = $pending_result->fetch_assoc()['count'];
}

// Flash messages
$folder_success = $folder_success ?? null;
$folder_error = $folder_error ?? null;
$content_success = $content_success ?? null;
$content_error = $content_error ?? null;
$repo_success = $repo_success ?? null;
$repo_error = $repo_error ?? null;
$tb_success = $tb_success ?? null;
$tb_error = $tb_error ?? null;
$grading_success = $grading_success ?? null;

    return [
        'user_name'             => $user_name ?? 'Faculty',
        'user_department'       => $user_department ?? 'Faculty',
        'profile_picture'       => $profile_picture ?? null,
        'school_name'           => $school_name ?? '',
        'academic_year_name'    => $academic_year_name ?? 'Current Academic Year',
        'programs_list'         => $programs_list ?? [],
        'faculty_classes'       => $faculty_classes ?? [],
        'selected_class'        => $selected_class ?? null,
        'selected_class_id'     => $selected_class_id ?? 0,
        'active_tab'            => $active_tab ?? 'lessons',
        'lessons'               => $lessons ?? [],
        'assignments'           => $assignments ?? [],
        'tasks'                 => $tasks ?? [],
        'quizzes'               => $quizzes ?? [],
        'assignment_submissions' => $assignment_submissions ?? [],
        'task_submissions'      => $task_submissions ?? [],
        'quiz_attempts'         => $quiz_attempts ?? [],
        'test_bank_items'       => $test_bank_items ?? [],
        'pending_ai_count'      => $pending_ai_count ?? 0,
        'folder_success'        => $folder_success,
        'folder_error'          => $folder_error,
        'content_success'       => $content_success,
        'content_error'         => $content_error,
        'repo_success'          => $repo_success,
        'repo_error'            => $repo_error,
        'tb_success'            => $tb_success,
        'tb_error'              => $tb_error,
        'grading_success'       => $grading_success,
    ];
}
