-- Online class meeting / recording links per schedule (faculty_schedules.schedule_id).
-- Run in MySQL/phpMyAdmin if you use the legacy mysqli bootstrap instead of artisan migrate.

CREATE TABLE IF NOT EXISTS `online_class_records` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `schedule_id` INT NOT NULL COMMENT 'faculty_schedules.schedule_id / class schedule',
    `faculty_user_id` INT NOT NULL COMMENT 'users.user_id of creator',
    `title` VARCHAR(255) DEFAULT NULL,
    `link_url` VARCHAR(2048) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ocr_schedule` (`schedule_id`),
    KEY `idx_ocr_faculty` (`faculty_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
