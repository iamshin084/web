<?php

declare(strict_types=1);

/**
 * Admin: approve/reject manual lessons and AI-generated lesson drafts.
 *
 * @var mysqli $conn
 */

require_once app_path('Support/shs_schema.php');
ensure_shs_schema($conn);

require_once app_path('Support/lesson_approval_helpers.php');

if (! isset($_SESSION['admin_id'])) {
    return redirect()->route('login');
}

// ── POST ─────────────────────────────────────────────────────────────────────
if ($request->isMethod('POST')) {
    $action = (string) $request->input('queue', '');
    $feedback = trim((string) $request->input('admin_feedback', ''));

    if ($action === 'approve_lesson') {
        $lessonId = (int) $request->input('lesson_id', 0);
        if ($lessonId <= 0) {
            session()->flash('mla_error', 'Invalid lesson.');
        } else {
            $st = $conn->prepare("UPDATE lessons SET approval_status = 'approved' WHERE id = ? AND approval_status = 'pending'");
            if ($st) {
                $st->bind_param('i', $lessonId);
                $st->execute();
                $st->close();
                session()->flash('mla_success', 'Lesson approved and published to the class.');
            }
        }
    } elseif ($action === 'reject_lesson') {
        $lessonId = (int) $request->input('lesson_id', 0);
        if ($lessonId <= 0) {
            session()->flash('mla_error', 'Invalid lesson.');
        } else {
            $st = $conn->prepare("UPDATE lessons SET approval_status = 'rejected' WHERE id = ? AND approval_status = 'pending'");
            if ($st) {
                $st->bind_param('i', $lessonId);
                $st->execute();
                $st->close();
                session()->flash('mla_success', 'Lesson submission rejected.');
            }
        }
    } elseif ($action === 'approve_ai') {
        $contentId = (int) $request->input('content_id', 0);
        $modified = trim((string) $request->input('modified_content', ''));
        if ($contentId <= 0) {
            session()->flash('mla_error', 'Invalid AI content.');
        } else {
            $sel = $conn->prepare('SELECT * FROM ai_generated_content WHERE id = ? AND status = \'pending\' LIMIT 1');
            if ($sel) {
                $sel->bind_param('i', $contentId);
                $sel->execute();
                $aiRow = $sel->get_result()->fetch_assoc();
                $sel->close();
            } else {
                $aiRow = null;
            }
            if (! $aiRow) {
                session()->flash('mla_error', 'Item not found or already processed.');
            } else {
                $gc = json_decode($aiRow['generated_content'] ?? '', true);
                $isLessonDraft = is_array($gc) && (($gc['kind'] ?? '') === 'lesson_draft');

                $fb = $feedback;
                $upd = $conn->prepare("UPDATE ai_generated_content SET status = 'approved', faculty_feedback = ?, reviewed_at = NOW() WHERE id = ? AND status = 'pending'");
                if ($upd) {
                    $upd->bind_param('si', $fb, $contentId);
                    if ($upd->execute() && $upd->affected_rows > 0) {
                        $upd->close();
                        if ($isLessonDraft) {
                            learnova_publish_ai_lesson_to_lessons($conn, $contentId, $modified, $aiRow);
                        }
                        session()->flash('mla_success', $isLessonDraft ? 'AI lesson approved and published.' : 'AI content approved.');
                    } else {
                        $upd->close();
                        session()->flash('mla_error', 'Could not approve that item.');
                    }
                }
            }
        }
    } elseif ($action === 'reject_ai') {
        $contentId = (int) $request->input('content_id', 0);
        if ($contentId <= 0) {
            session()->flash('mla_error', 'Invalid AI content.');
        } else {
            $fb = $feedback;
            $upd = $conn->prepare("UPDATE ai_generated_content SET status = 'rejected', faculty_feedback = ?, reviewed_at = NOW() WHERE id = ? AND status = 'pending'");
            if ($upd) {
                $upd->bind_param('si', $fb, $contentId);
                $upd->execute();
                $upd->close();
                session()->flash('mla_success', 'AI content rejected.');
            }
        }
    } else {
        session()->flash('mla_error', 'Unknown action.');
    }

    return redirect()->route('admin.manage-lesson-approvals');
}

// ── GET: pending lists ──────────────────────────────────────────────────────

$pendingLessons = [];
$lq = $conn->query("
    SELECT l.*, u.name AS faculty_name, fa.subject AS course_code, fa.section AS section_label
    FROM lessons l
    INNER JOIN faculty_schedules fs ON fs.schedule_id = l.schedule_id
    INNER JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id AND fa.status = 'active'
    INNER JOIN users u ON u.user_id = fs.faculty_id
    WHERE l.approval_status = 'pending'
    ORDER BY l.created_at DESC
");
if ($lq) {
    $pendingLessons = $lq->fetch_all(MYSQLI_ASSOC);
}

$pendingAi = [];
$aq = $conn->query("
    SELECT agc.*, u.name AS faculty_name, fa.subject AS course_code, fa.section AS section_label
    FROM ai_generated_content agc
    INNER JOIN faculty_schedules fs ON fs.schedule_id = agc.schedule_id
    INNER JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id AND fa.status = 'active'
    INNER JOIN users u ON u.user_id = fs.faculty_id
    WHERE agc.status = 'pending'
    ORDER BY agc.created_at DESC
");
if ($aq) {
    $pendingAi = $aq->fetch_all(MYSQLI_ASSOC);
}

$success_msg = session()->pull('mla_success', '');
$error_msg = session()->pull('mla_error', '');

return compact('pendingLessons', 'pendingAi', 'success_msg', 'error_msg');
