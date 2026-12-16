<?php
if (!defined('BOOM')) { die(); }

// Add the score field only once so a retry cannot fail with duplicate-column SQL.
$quizScoreColumn = $mysqli->query("SHOW COLUMNS FROM `boom_users` LIKE 'quiz_score'");
if (!$quizScoreColumn) {
    die('Quizbot: unable to inspect boom_users schema.');
}
if ($quizScoreColumn->num_rows === 0) {
    if (!$mysqli->query("ALTER TABLE `boom_users` ADD `quiz_score` int(11) NOT NULL DEFAULT '0'")) {
        die('Quizbot: unable to add quiz_score field.');
    }
}

// A small state row lets the chat page advance rounds without a blocking 60-second Cron request.
$quizRuntimeSql = "CREATE TABLE IF NOT EXISTS `boom_quizbot_runtime` (
  `state_id` TINYINT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `active` TINYINT(1) NOT NULL DEFAULT 0,
  `mode` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `started_at` INT UNSIGNED NOT NULL DEFAULT 0,
  `hint_sent` TINYINT(1) NOT NULL DEFAULT 0,
  `last_post_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `next_question_at` INT UNSIGNED NOT NULL DEFAULT 0,
  `question` TEXT NOT NULL,
  `answer` TEXT NOT NULL,
  PRIMARY KEY (`state_id`),
  KEY `room_active` (`room_id`,`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
if (!$mysqli->query($quizRuntimeSql)) {
    die('Quizbot: unable to create runtime state table.');
}
$firstQuizRoom = 0;
$firstQuizRoomQuery = $mysqli->query("SELECT room_id FROM boom_rooms WHERE room_id > 0 ORDER BY pinned DESC, room_id ASC LIMIT 1");
if ($firstQuizRoomQuery && $firstQuizRoomQuery->num_rows) {
    $firstQuizRoom = (int)$firstQuizRoomQuery->fetch_assoc()['room_id'];
}
$mysqli->query("INSERT IGNORE INTO boom_quizbot_runtime (state_id,question,answer) VALUES (1,'','')");

$ad = array(
    'name' => 'quizbot',
    'bot_name' => 'Quizbot',
    'bot_type' => 2,
    'custom1' => $firstQuizRoom,
    'custom2' => 1,
    'custom3' => 1,
    'custom4' => 'English1.txt',
    'custom5' => 'Scramble_english.txt',
    'custom8' => 'autostart_v2'
);
?>
