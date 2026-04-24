<?php

declare(strict_types=1);

/**
 * Ensure storage for online class meeting / recording links per schedule.
 */
function learnova_ensure_online_class_records_table(mysqli $conn): void
{
    $conn->query(
        "CREATE TABLE IF NOT EXISTS online_class_records (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            schedule_id INT NOT NULL,
            faculty_user_id INT NOT NULL COMMENT 'users.user_id of creator',
            title VARCHAR(255) DEFAULT NULL,
            link_url VARCHAR(2048) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_ocr_schedule (schedule_id),
            KEY idx_ocr_faculty (faculty_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}
