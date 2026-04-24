<?php

/**
 * Publish an approved AI row as a lesson row (admin or legacy faculty flow).
 *
 * @param  array<string,mixed>|null  $row  Full ai_generated_content row, or null to load by id
 */
function learnova_publish_ai_lesson_to_lessons(mysqli $conn, int $content_id, string $body_override = '', ?array $row = null): bool
{
    if ($row === null) {
        $gq = $conn->prepare('SELECT * FROM ai_generated_content WHERE id = ?');
        if (! $gq) {
            return false;
        }
        $gq->bind_param('i', $content_id);
        $gq->execute();
        $row = $gq->get_result()->fetch_assoc();
        $gq->close();
    }

    if (! $row) {
        return false;
    }

    $gc = json_decode($row['generated_content'] ?? '', true);
    if (! is_array($gc) || ($gc['kind'] ?? '') !== 'lesson_draft') {
        return false;
    }

    $schedule_id = (int) ($row['schedule_id'] ?? 0);
    if ($schedule_id <= 0) {
        return false;
    }

    $lesson_title = '[AI-Generated] '.($gc['title'] ?? ($row['reviewer_title'] ?? 'AI Content'));
    $base_body = $gc['content'] ?? $gc['reviewer'] ?? '';
    $lesson_content = $body_override !== '' ? $body_override : $base_body;
    $description = $gc['skill_gaps'] ?? 'AI-generated content focusing on identified skill gaps.';

    $ch = $conn->query("SHOW COLUMNS FROM lessons LIKE 'approval_status'");
    $hasApproval = $ch && $ch->num_rows > 0;

    if ($hasApproval) {
        $ins = $conn->prepare('INSERT INTO lessons (id, schedule_id, title, description, content, created_at, approval_status) SELECT COALESCE(MAX(id), 0) + 1, ?, ?, ?, ?, NOW(), ? FROM lessons');
        if (! $ins) {
            return false;
        }
        $approved = 'approved';
        $ins->bind_param('issss', $schedule_id, $lesson_title, $description, $lesson_content, $approved);
        $ok = $ins->execute();
        $ins->close();

        return $ok;
    }

    $ins = $conn->prepare('INSERT INTO lessons (id, schedule_id, title, description, content, created_at) SELECT COALESCE(MAX(id), 0) + 1, ?, ?, ?, ?, NOW() FROM lessons');
    if (! $ins) {
        return false;
    }
    $ins->bind_param('isss', $schedule_id, $lesson_title, $description, $lesson_content);
    $ok = $ins->execute();
    $ins->close();

    return $ok;
}

function learnova_lessons_published_where(string $alias = ''): string
{
    $p = $alias === '' ? '' : $alias.'.';

    return "({$p}approval_status IS NULL OR {$p}approval_status = 'approved')";
}
