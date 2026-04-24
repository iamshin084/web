<?php

declare(strict_types=1);

/**
 * Legacy `rooms` dumps only had room_number + building + capacity — add school_id, room_code, etc.
 * Safe to call multiple times.
 */
function learnova_ensure_rooms_table_shape(mysqli $conn): void
{
    $roomsTbl = $conn->query("SHOW TABLES LIKE 'rooms'");
    if (! $roomsTbl || $roomsTbl->num_rows === 0) {
        $conn->query("CREATE TABLE IF NOT EXISTS rooms (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            room_code VARCHAR(50) NOT NULL,
            building VARCHAR(120) DEFAULT NULL,
            description VARCHAR(255) DEFAULT NULL,
            capacity INT DEFAULT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_school_room_code (school_id, room_code),
            INDEX idx_rooms_school (school_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        return;
    }

    $roomFields = [];
    $rc = $conn->query('SHOW COLUMNS FROM rooms');
    if ($rc) {
        while ($col = $rc->fetch_assoc()) {
            $roomFields[(string) ($col['Field'] ?? '')] = true;
        }
    }

    if (! isset($roomFields['school_id'])) {
        $defaultSchool = 1;
        $s1 = $conn->query('SELECT id FROM schools ORDER BY id ASC LIMIT 1');
        if ($s1 && $s1->num_rows > 0) {
            $defaultSchool = (int) ($s1->fetch_assoc()['id'] ?? 1);
        }
        $conn->query('ALTER TABLE rooms ADD COLUMN school_id INT NOT NULL DEFAULT ' . (int) $defaultSchool);
    }

    $roomFields = [];
    $rc2 = $conn->query('SHOW COLUMNS FROM rooms');
    if ($rc2) {
        while ($col = $rc2->fetch_assoc()) {
            $roomFields[(string) ($col['Field'] ?? '')] = true;
        }
    }

    if (! isset($roomFields['room_code'])) {
        if (isset($roomFields['room_number'])) {
            $conn->query('ALTER TABLE rooms ADD COLUMN room_code VARCHAR(50) NULL');
            $conn->query("UPDATE rooms SET room_code = NULLIF(TRIM(room_number), '')");
            $conn->query("UPDATE rooms SET room_code = CONCAT('ROOM-', id) WHERE room_code IS NULL OR TRIM(COALESCE(room_code, '')) = ''");
            $conn->query('ALTER TABLE rooms MODIFY COLUMN room_code VARCHAR(50) NOT NULL');
        } else {
            $conn->query("ALTER TABLE rooms ADD COLUMN room_code VARCHAR(50) NOT NULL DEFAULT 'UNK'");
        }
    }

    $roomFields = [];
    $rc3 = $conn->query('SHOW COLUMNS FROM rooms');
    if ($rc3) {
        while ($col = $rc3->fetch_assoc()) {
            $roomFields[(string) ($col['Field'] ?? '')] = true;
        }
    }

    if (! isset($roomFields['description'])) {
        $conn->query('ALTER TABLE rooms ADD COLUMN description VARCHAR(255) DEFAULT NULL');
    }
    if (! isset($roomFields['status'])) {
        $conn->query("ALTER TABLE rooms ADD COLUMN status ENUM('active','inactive') NOT NULL DEFAULT 'active'");
    }
    if (! isset($roomFields['updated_at'])) {
        $conn->query('ALTER TABLE rooms ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP');
    }

    $hasUq = false;
    $hasSchoolIdx = false;
    $idxRes = $conn->query('SHOW INDEX FROM rooms');
    if ($idxRes) {
        while ($ir = $idxRes->fetch_assoc()) {
            $kn = (string) ($ir['Key_name'] ?? '');
            if ($kn === 'uq_school_room_code') {
                $hasUq = true;
            }
            if ($kn === 'idx_rooms_school') {
                $hasSchoolIdx = true;
            }
        }
    }
    if (! $hasUq) {
        @$conn->query('ALTER TABLE rooms ADD UNIQUE KEY uq_school_room_code (school_id, room_code)');
    }
    if (! $hasSchoolIdx) {
        @$conn->query('ALTER TABLE rooms ADD INDEX idx_rooms_school (school_id)');
    }

    // Legacy tables: room_number may be NOT NULL with no default while newer code only sets room_code.
    $rnDetail = $conn->query("SHOW COLUMNS FROM rooms WHERE Field = 'room_number'");
    if ($rnDetail && $rnDetail->num_rows > 0) {
        $rnr = $rnDetail->fetch_assoc();
        $nullOk = (($rnr['Null'] ?? '') === 'YES');
        $hasDefault = array_key_exists('Default', $rnr) && $rnr['Default'] !== null && $rnr['Default'] !== '';
        if (! $nullOk && ! $hasDefault) {
            @$conn->query('ALTER TABLE rooms MODIFY COLUMN room_number VARCHAR(50) NULL');
        }
    }
}
