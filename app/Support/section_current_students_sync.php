<?php

declare(strict_types=1);

/**
 * Keep sections.current_students aligned with COUNT(students WHERE section_id = …).
 * The Manage Students UI already shows live counts in-memory; this updates the stored column
 * so tools like phpMyAdmin stay consistent.
 */
function learnova_sync_section_current_students(mysqli $conn, int $sectionId): void
{
    if ($sectionId <= 0) {
        return;
    }

    $cntStmt = $conn->prepare('SELECT COUNT(*) AS c FROM students WHERE section_id = ?');
    if (!$cntStmt) {
        return;
    }

    $cntStmt->bind_param('i', $sectionId);
    $cntStmt->execute();
    $row = $cntStmt->get_result()->fetch_assoc();
    $cntStmt->close();
    $c = (int) ($row['c'] ?? 0);

    $upd = $conn->prepare('UPDATE sections SET current_students = ? WHERE id = ?');
    if ($upd) {
        $upd->bind_param('ii', $c, $sectionId);
        $upd->execute();
        $upd->close();
    }
}

/**
 * @param list<int> $sectionIds
 */
function learnova_sync_section_current_students_many(mysqli $conn, array $sectionIds): void
{
    $seen = [];
    foreach ($sectionIds as $id) {
        $id = (int) $id;
        if ($id <= 0 || isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        learnova_sync_section_current_students($conn, $id);
    }
}
