<?php

declare(strict_types=1);

require_once __DIR__ . '/rooms_table_schema.php';

/**
 * SHS Philippines academic structure — ensures tables/columns exist.
 * Call ensure_shs_schema($conn) after db connection.
 */
function ensure_shs_schema(mysqli $conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS shs_clusters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        program_id INT NOT NULL,
        cluster_name VARCHAR(120) NOT NULL,
        cluster_code VARCHAR(40) DEFAULT NULL,
        grade_level ENUM('11','12','both') NOT NULL DEFAULT 'both',
        academic_year_id INT DEFAULT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_school_program (school_id, program_id),
        INDEX idx_program_grade (program_id, grade_level)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $secTbl = $conn->query("SHOW TABLES LIKE 'sections'");
    if ($secTbl && $secTbl->num_rows > 0) {
        $chk = $conn->query("SHOW COLUMNS FROM sections LIKE 'cluster_id'");
        if ($chk && $chk->num_rows === 0) {
            $conn->query("ALTER TABLE sections ADD COLUMN cluster_id INT DEFAULT NULL AFTER grade_level");
        }

        // Same as faculty_assignments: dump SQL can create id without AUTO_INCREMENT → inserts get id 0 → duplicate PK.
        $secPk = $conn->query("SHOW COLUMNS FROM sections WHERE Field = 'id'");
        if ($secPk && $secPk->num_rows > 0) {
            $secRow = $secPk->fetch_assoc();
            $extra = isset($secRow['Extra']) ? strtolower((string)$secRow['Extra']) : '';
            if (strpos($extra, 'auto_increment') === false) {
                $conn->query('DELETE FROM sections WHERE id <= 0');
                $conn->query('ALTER TABLE sections MODIFY id INT(11) NOT NULL AUTO_INCREMENT');
                $maxS = $conn->query('SELECT COALESCE(MAX(id), 0) AS m FROM sections');
                $nextS = 1;
                if ($maxS) {
                    $mr = $maxS->fetch_assoc();
                    $nextS = (int)($mr['m'] ?? 0) + 1;
                    if ($nextS < 1) {
                        $nextS = 1;
                    }
                }
                $conn->query('ALTER TABLE sections AUTO_INCREMENT = ' . (int)$nextS);
            }
        }
    }

    $faTbl = $conn->query("SHOW TABLES LIKE 'faculty_assignments'");
    if ($faTbl && $faTbl->num_rows > 0) {
        $cols = [
            'grading_period'   => 'VARCHAR(40) DEFAULT NULL',
            'academic_year_id' => 'INT DEFAULT NULL',
            'cluster_id'       => 'INT DEFAULT NULL',
            'section_id'       => 'INT DEFAULT NULL',
            'subject_id'       => 'INT DEFAULT NULL',
        ];
        foreach ($cols as $col => $def) {
            $c = $conn->query("SHOW COLUMNS FROM faculty_assignments LIKE '$col'");
            if ($c && $c->num_rows === 0) {
                $conn->query("ALTER TABLE faculty_assignments ADD COLUMN $col $def");
            }
        }

        $idxFaAy = $conn->query("SHOW INDEX FROM faculty_assignments WHERE Key_name = 'idx_fa_academic_year_id'");
        if ($idxFaAy && $idxFaAy->num_rows === 0) {
            $hasFaAyCol = $conn->query("SHOW COLUMNS FROM faculty_assignments LIKE 'academic_year_id'");
            if ($hasFaAyCol && $hasFaAyCol->num_rows > 0) {
                @$conn->query('ALTER TABLE faculty_assignments ADD INDEX idx_fa_academic_year_id (academic_year_id)');
            }
        }

        $sc = $conn->query("SHOW COLUMNS FROM faculty_assignments LIKE 'section'");
        if ($sc && $sc->num_rows > 0) {
            $row = $sc->fetch_assoc();
            if (isset($row['Type']) && stripos($row['Type'], 'varchar(10)') !== false) {
                $conn->query("ALTER TABLE faculty_assignments MODIFY COLUMN section VARCHAR(100) DEFAULT NULL");
            }
        }

        // learnova__.sql creates assignment_id without AUTO_INCREMENT until a later ALTER; missing
        // AUTO_INCREMENT makes new rows use 0 → second insert fails with duplicate primary key '0'.
        $pkCol = $conn->query("SHOW COLUMNS FROM faculty_assignments WHERE Field = 'assignment_id'");
        if ($pkCol && $pkCol->num_rows > 0) {
            $pkRow = $pkCol->fetch_assoc();
            $extra = isset($pkRow['Extra']) ? strtolower((string)$pkRow['Extra']) : '';
            if (strpos($extra, 'auto_increment') === false) {
                $conn->query('DELETE FROM faculty_assignments WHERE assignment_id <= 0');
                $conn->query('ALTER TABLE faculty_assignments MODIFY assignment_id INT(11) NOT NULL AUTO_INCREMENT');
                $maxQ = $conn->query('SELECT COALESCE(MAX(assignment_id), 0) AS m FROM faculty_assignments');
                $next = 1;
                if ($maxQ) {
                    $mr = $maxQ->fetch_assoc();
                    $next = (int)($mr['m'] ?? 0) + 1;
                    if ($next < 1) {
                        $next = 1;
                    }
                }
                $conn->query('ALTER TABLE faculty_assignments AUTO_INCREMENT = ' . (int)$next);
            }
        }
    }

    $fst = $conn->query("SHOW TABLES LIKE 'faculty_schedules'");
    if ($fst && $fst->num_rows > 0) {
        $pkFs = $conn->query("SHOW COLUMNS FROM faculty_schedules WHERE Field = 'schedule_id'");
        if ($pkFs && $pkFs->num_rows > 0) {
            $fr = $pkFs->fetch_assoc();
            $exFs = isset($fr['Extra']) ? strtolower((string)$fr['Extra']) : '';
            if (strpos($exFs, 'auto_increment') === false) {
                $conn->query('DELETE FROM faculty_schedules WHERE schedule_id <= 0');
                $conn->query('ALTER TABLE faculty_schedules MODIFY schedule_id INT(11) NOT NULL AUTO_INCREMENT');
                $maxFs = $conn->query('SELECT COALESCE(MAX(schedule_id), 0) AS m FROM faculty_schedules');
                $nextFs = 1;
                if ($maxFs) {
                    $mrf = $maxFs->fetch_assoc();
                    $nextFs = (int)($mrf['m'] ?? 0) + 1;
                    if ($nextFs < 1) {
                        $nextFs = 1;
                    }
                }
                $conn->query('ALTER TABLE faculty_schedules AUTO_INCREMENT = ' . (int)$nextFs);
            }
        }
    }

    // faculty-content.php: assignments/quizzes filtered by schedule_id (legacy dump has teacher/section only).
    $asgTbl = $conn->query("SHOW TABLES LIKE 'assignments'");
    if ($asgTbl && $asgTbl->num_rows > 0) {
        $asgCols = [
            'schedule_id'  => 'INT(11) DEFAULT NULL',
            'instructions' => 'TEXT DEFAULT NULL',
            'file_path'    => 'VARCHAR(500) DEFAULT NULL',
            'file_type'    => 'VARCHAR(50) DEFAULT NULL',
            'submission_mode' => "VARCHAR(32) DEFAULT 'either'",
            'allowed_file_extensions' => 'VARCHAR(500) DEFAULT NULL',
        ];
        foreach ($asgCols as $col => $def) {
            $ch = $conn->query("SHOW COLUMNS FROM assignments LIKE '" . $conn->real_escape_string($col) . "'");
            if (!$ch || $ch->num_rows === 0) {
                $conn->query("ALTER TABLE assignments ADD COLUMN `$col` $def");
            }
        }
        $asgScopeCols = [
            'teacher_id' => 'INT(11) DEFAULT NULL',
            'subject_id' => 'INT(11) DEFAULT NULL',
            'section_id' => 'INT(11) DEFAULT NULL',
            'academic_year_id' => 'INT(11) DEFAULT NULL',
        ];
        foreach ($asgScopeCols as $col => $def) {
            $c = $conn->query("SHOW COLUMNS FROM assignments LIKE '" . $conn->real_escape_string($col) . "'");
            if (!$c || $c->num_rows === 0) {
                @$conn->query("ALTER TABLE assignments ADD COLUMN `{$col}` {$def}");
            }
        }
        foreach (['teacher_id', 'subject_id', 'section_id', 'academic_year_id'] as $col) {
            $c = $conn->query("SHOW COLUMNS FROM assignments LIKE '" . $conn->real_escape_string($col) . "'");
            if ($c && $c->num_rows > 0) {
                @$conn->query("ALTER TABLE assignments MODIFY `{$col}` INT(11) DEFAULT NULL");
            }
        }
    }

    $qzTbl = $conn->query("SHOW TABLES LIKE 'quizzes'");
    if ($qzTbl && $qzTbl->num_rows > 0) {
        $chq = $conn->query("SHOW COLUMNS FROM quizzes LIKE 'schedule_id'");
        if (!$chq || $chq->num_rows === 0) {
            $conn->query('ALTER TABLE quizzes ADD COLUMN schedule_id INT(11) DEFAULT NULL');
        }
        $quizExtraCols = [
            'teacher_id' => 'INT(11) DEFAULT NULL',
            'subject_id' => 'INT(11) DEFAULT NULL',
            'section_id' => 'INT(11) DEFAULT NULL',
            'academic_year_id' => 'INT(11) DEFAULT NULL',
        ];
        foreach ($quizExtraCols as $col => $def) {
            $c = $conn->query("SHOW COLUMNS FROM quizzes LIKE '" . $conn->real_escape_string($col) . "'");
            if (!$c || $c->num_rows === 0) {
                @$conn->query("ALTER TABLE quizzes ADD COLUMN `{$col}` {$def}");
            }
        }
        foreach (['teacher_id', 'subject_id', 'section_id', 'academic_year_id'] as $col) {
            $c = $conn->query("SHOW COLUMNS FROM quizzes LIKE '" . $conn->real_escape_string($col) . "'");
            if ($c && $c->num_rows > 0) {
                @$conn->query("ALTER TABLE quizzes MODIFY `{$col}` INT(11) DEFAULT NULL");
            }
        }
    }

    $lessTbl = $conn->query("SHOW TABLES LIKE 'lessons'");
    if ($lessTbl && $lessTbl->num_rows > 0) {
        $chLess = $conn->query("SHOW COLUMNS FROM lessons LIKE 'approval_status'");
        if (! $chLess || $chLess->num_rows === 0) {
            $conn->query("ALTER TABLE lessons ADD COLUMN approval_status VARCHAR(20) DEFAULT NULL COMMENT 'pending|approved|rejected'");
            $conn->query("UPDATE lessons SET approval_status = 'approved' WHERE approval_status IS NULL");
        }
    }

    learnova_ensure_rooms_table_shape($conn);
}

