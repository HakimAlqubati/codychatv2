<?php
if (!defined('BOOM')) { die(); }

$ccchairSql = array();
$ccchairSql[] = "CREATE TABLE IF NOT EXISTS `boom_confession_chair_settings` (
 `id` TINYINT UNSIGNED NOT NULL,
 `enabled` TINYINT(1) NOT NULL DEFAULT 1,
 `viewer_ranks` VARCHAR(500) NOT NULL DEFAULT '[1,50,70,80,90,100]',
 `question_ranks` VARCHAR(500) NOT NULL DEFAULT '[1,50,70,80,90,100]',
 `delete_own_ranks` VARCHAR(500) NOT NULL DEFAULT '[]',
 `allow_edit_own` TINYINT(1) NOT NULL DEFAULT 1,
 `active_session_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `frame_file` VARCHAR(255) NOT NULL DEFAULT '',
 `frame_scale` SMALLINT NOT NULL DEFAULT 125,
 `frame_x` SMALLINT NOT NULL DEFAULT 0,
 `frame_y` SMALLINT NOT NULL DEFAULT 0,
 `hero_bg_file` VARCHAR(255) NOT NULL DEFAULT '',
 `hero_bg_color` CHAR(7) NOT NULL DEFAULT '#5633A6',
 `hero_overlay` TINYINT UNSIGNED NOT NULL DEFAULT 68,
 `default_duration` SMALLINT UNSIGNED NOT NULL DEFAULT 180,
 `max_duration` SMALLINT UNSIGNED NOT NULL DEFAULT 10080,
 `allow_reactions` TINYINT(1) NOT NULL DEFAULT 1,
 `allow_reports` TINYINT(1) NOT NULL DEFAULT 1,
 `allow_skip` TINYINT(1) NOT NULL DEFAULT 1,
 `cooldown_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 12,
 `announcement_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
 `announcement_text` VARCHAR(500) NOT NULL DEFAULT 'صعد {name} على كرسي الاعتراف — اذهب الآن',
 `assign_ranks` VARCHAR(500) NOT NULL DEFAULT '[]',
 `notify_question` TINYINT(1) NOT NULL DEFAULT 1,
 `notify_answer` TINYINT(1) NOT NULL DEFAULT 1,
 `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$ccchairSql[] = "CREATE TABLE IF NOT EXISTS `boom_confession_chair_sessions` (
 `session_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `user_id` INT UNSIGNED NOT NULL,
 `assigned_by` INT UNSIGNED NOT NULL DEFAULT 0,
 `started_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `ends_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `ended_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
 PRIMARY KEY (`session_id`), KEY `status_ends` (`status`,`ends_at`), KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$ccchairSql[] = "CREATE TABLE IF NOT EXISTS `boom_confession_chair_questions` (
 `question_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `session_id` BIGINT UNSIGNED NOT NULL,
 `sender_id` INT UNSIGNED NOT NULL,
 `question_text` VARCHAR(1200) NOT NULL,
 `answer_text` TEXT NOT NULL,
 `status` TINYINT UNSIGNED NOT NULL DEFAULT 0,
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `answered_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `answered_by` INT UNSIGNED NOT NULL DEFAULT 0,
 `edited_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`question_id`), KEY `session_status` (`session_id`,`status`,`created_at`), KEY `sender_time` (`sender_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$ccchairSql[] = "CREATE TABLE IF NOT EXISTS `boom_confession_chair_managers` (
 `user_id` INT UNSIGNED NOT NULL,
 `can_assign` TINYINT(1) NOT NULL DEFAULT 0,
 `can_extend` TINYINT(1) NOT NULL DEFAULT 0,
 `can_end` TINYINT(1) NOT NULL DEFAULT 0,
 `can_moderate` TINYINT(1) NOT NULL DEFAULT 0,
 `can_manage_settings` TINYINT(1) NOT NULL DEFAULT 0,
 `can_manage_managers` TINYINT(1) NOT NULL DEFAULT 0,
 `assigned_by` INT UNSIGNED NOT NULL DEFAULT 0,
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$ccchairSql[] = "CREATE TABLE IF NOT EXISTS `boom_confession_chair_logs` (
 `log_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `actor_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `action` VARCHAR(60) NOT NULL DEFAULT '',
 `target_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `details` VARCHAR(500) NOT NULL DEFAULT '',
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`log_id`), KEY `created_at` (`created_at`), KEY `actor_id` (`actor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$ccchairSql[] = "CREATE TABLE IF NOT EXISTS `boom_confession_chair_likes` (
 `like_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `question_id` BIGINT UNSIGNED NOT NULL,
 `user_id` INT UNSIGNED NOT NULL,
 `reaction` TINYINT UNSIGNED NOT NULL DEFAULT 1,
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`like_id`), UNIQUE KEY `one_reaction_per_user` (`question_id`,`user_id`), KEY `question_reactions` (`question_id`,`reaction`), KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$ccchairSql[] = "CREATE TABLE IF NOT EXISTS `boom_confession_chair_seen` (
 `user_id` INT UNSIGNED NOT NULL,
 `session_id` BIGINT UNSIGNED NOT NULL,
 `viewed_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`user_id`,`session_id`), KEY `session_id` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

if (!isset($mysqli) || !($mysqli instanceof mysqli)) { die(); }
foreach ($ccchairSql as $sql) {
    if (!$mysqli->query($sql)) { die(); }
}
$defaultText = 'صعد {name} على كرسي الاعتراف — اذهب الآن';
$stmt = $mysqli->prepare("INSERT IGNORE INTO `boom_confession_chair_settings` (`id`,`enabled`,`viewer_ranks`,`question_ranks`,`delete_own_ranks`,`allow_edit_own`,`announcement_seconds`,`announcement_text`,`updated_at`) VALUES (1,1,'[1,50,70,80,90,100]','[1,50,70,80,90,100]','[]',1,10,?,UNIX_TIMESTAMP())");
if (!$stmt) { die(); }
$stmt->bind_param('s', $defaultText);
$stmt->execute();
$stmt->close();

$ad = array(
    'name' => 'confession_chair',
    'access' => 0,
    'custom1' => '2.2.5',
    'custom2' => '', 'custom3' => '', 'custom4' => '', 'custom5' => '',
    'custom6' => '', 'custom7' => '', 'custom8' => '', 'custom9' => '', 'custom10' => ''
);
?>
