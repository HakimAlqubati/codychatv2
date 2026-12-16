<?php
if (!defined('BOOM')) {
    die();
}

/*
 * Combined Room_wall (diaries + stories) installer.
 * Existing legacy tables are reused; only story interactions/views are new.
 * No CodyChat wallet, levels, reactions or friend tables are created here.
 */
$ad = array(
    'name' => 'Room_wall',
    'access' => 1,
    'custom1' => 100,
    'custom2' => 100,
    'custom3' => 100,
    'custom4' => 100,
    'custom5' => 100,
    'custom6' => 1,
    'custom7' => 100,
    'custom8' => '',
    'custom9' => '',
    'custom10' => ''
);

$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_gen` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `news_poster` int(11) NOT NULL DEFAULT '0',
    `news_message` varchar(3000) NOT NULL DEFAULT '',
    `news_file` varchar(1000) NOT NULL DEFAULT '',
    `news_file_type` varchar(20) NOT NULL DEFAULT '',
    `news_date` int(11) NOT NULL DEFAULT '1',
    `static` int(11) NOT NULL DEFAULT '0',
    `news_privacy` tinyint(1) NOT NULL DEFAULT '0',
    `news_edited` int(11) NOT NULL DEFAULT '0',
    `news_show_replies` tinyint(1) NOT NULL DEFAULT '1',
    `news_show_likes` tinyint(1) NOT NULL DEFAULT '1',
    `news_expires_at` int(11) NOT NULL DEFAULT '0',
    `news_room_id` int(11) NOT NULL DEFAULT '0',
    `news_room_name` varchar(100) NOT NULL DEFAULT '',
    PRIMARY KEY (`id`), KEY `news_date` (`news_date`), KEY `news_poster` (`news_poster`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_gen_like` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `uid` int(11) NOT NULL DEFAULT '0',
    `liked_uid` int(11) NOT NULL DEFAULT '0',
    `like_type` tinyint(1) NOT NULL DEFAULT '1',
    `like_post` int(11) NOT NULL DEFAULT '1',
    `like_date` int(11) NOT NULL DEFAULT '0',
    PRIMARY KEY (`id`), KEY `uid` (`uid`), KEY `liked_uid` (`liked_uid`), KEY `like_date` (`like_date`), KEY `like_post` (`like_post`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_gen_reply` (
    `reply_id` int(11) NOT NULL AUTO_INCREMENT,
    `parent_id` int(11) NOT NULL DEFAULT '0',
    `reply_user` int(11) NOT NULL DEFAULT '0',
    `reply_date` int(11) NOT NULL DEFAULT '0',
    `reply_content` varchar(1000) NOT NULL DEFAULT '',
    `reply_uid` int(11) NOT NULL DEFAULT '0',
    PRIMARY KEY (`reply_id`), KEY `parent_id` (`parent_id`), KEY `reply_user` (`reply_user`), KEY `reply_date` (`reply_date`), KEY `reply_uid` (`reply_uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_gen_reply_like` (
    `like_id` bigint(20) NOT NULL AUTO_INCREMENT,
    `reply_id` int(11) NOT NULL DEFAULT '0',
    `user_id` int(11) NOT NULL DEFAULT '0',
    `reaction_type` tinyint(1) NOT NULL DEFAULT '1',
    `created_at` int(11) NOT NULL DEFAULT '0',
    PRIMARY KEY (`like_id`), UNIQUE KEY `reply_user_reaction` (`reply_id`,`user_id`),
    KEY `user_id` (`user_id`), KEY `reply_id` (`reply_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$mysqli->query("CREATE TABLE IF NOT EXISTS `stories` (
    `story_id` int(11) NOT NULL AUTO_INCREMENT,
    `story_source` varchar(255) NOT NULL DEFAULT '',
    `story_description` varchar(1500) NOT NULL DEFAULT '',
    `story_type` varchar(20) NOT NULL DEFAULT 'text',
    `story_time` int(11) NOT NULL DEFAULT '0',
    `story_seen` varchar(255) NOT NULL DEFAULT '[]',
    `user_id` int(11) NOT NULL DEFAULT '0',
    `story_privacy` tinyint(1) NOT NULL DEFAULT '0',
    `story_expires_at` int(11) NOT NULL DEFAULT '0',
    `story_pinned` tinyint(1) NOT NULL DEFAULT '0',
    `story_edited` int(11) NOT NULL DEFAULT '0',
    `story_show_replies` tinyint(1) NOT NULL DEFAULT '1',
    `story_show_reactions` tinyint(1) NOT NULL DEFAULT '1',
    `story_room_id` int(11) NOT NULL DEFAULT '0',
    `story_room_name` varchar(100) NOT NULL DEFAULT '',
    PRIMARY KEY (`story_id`), KEY `user_id` (`user_id`), KEY `story_time` (`story_time`), KEY `story_expires_at` (`story_expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_wall_story_view` (
    `view_id` bigint(20) NOT NULL AUTO_INCREMENT,
    `story_id` int(11) NOT NULL DEFAULT '0',
    `viewer_id` int(11) NOT NULL DEFAULT '0',
    `viewed_at` int(11) NOT NULL DEFAULT '0',
    PRIMARY KEY (`view_id`), UNIQUE KEY `story_viewer` (`story_id`,`viewer_id`), KEY `viewer_id` (`viewer_id`), KEY `viewed_at` (`viewed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_wall_story_reaction` (
    `reaction_id` bigint(20) NOT NULL AUTO_INCREMENT,
    `story_id` int(11) NOT NULL DEFAULT '0',
    `user_id` int(11) NOT NULL DEFAULT '0',
    `reaction_type` tinyint(1) NOT NULL DEFAULT '1',
    `created_at` int(11) NOT NULL DEFAULT '0',
    PRIMARY KEY (`reaction_id`), UNIQUE KEY `story_user_reaction` (`story_id`,`user_id`), KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_wall_story_reply` (
    `reply_id` bigint(20) NOT NULL AUTO_INCREMENT,
    `story_id` int(11) NOT NULL DEFAULT '0',
    `user_id` int(11) NOT NULL DEFAULT '0',
    `reply_text` varchar(1500) NOT NULL DEFAULT '',
    `created_at` int(11) NOT NULL DEFAULT '0',
    PRIMARY KEY (`reply_id`), KEY `story_id` (`story_id`), KEY `user_id` (`user_id`), KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

/* Idempotent legacy-column additions. */
$ensureColumn = function ($table, $column, $definition) use ($mysqli) {
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    $check = $mysqli->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'");
    if ($check && $check->num_rows === 0) {
        $mysqli->query("ALTER TABLE `{$safeTable}` ADD COLUMN `{$safeColumn}` {$definition}");
    }
};
$ensureColumn('boom_users', 'user_gen', "INT(11) NOT NULL DEFAULT '0'");
$ensureColumn('boom_gen', 'news_privacy', "TINYINT(1) NOT NULL DEFAULT '0'");
$ensureColumn('boom_gen', 'news_edited', "INT(11) NOT NULL DEFAULT '0'");
$ensureColumn('boom_gen', 'news_show_replies', "TINYINT(1) NOT NULL DEFAULT '1'");
$ensureColumn('boom_gen', 'news_show_likes', "TINYINT(1) NOT NULL DEFAULT '1'");
$ensureColumn('boom_gen', 'news_expires_at', "INT(11) NOT NULL DEFAULT '0'");
$ensureColumn('boom_gen', 'news_room_id', "INT(11) NOT NULL DEFAULT '0'");
$ensureColumn('boom_gen', 'news_room_name', "VARCHAR(100) NOT NULL DEFAULT ''");
$ensureColumn('boom_gen_reply', 'reply_parent_id', "INT(11) NOT NULL DEFAULT '0'");
$ensureColumn('boom_gen_reply', 'reply_to_user', "INT(11) NOT NULL DEFAULT '0'");
$ensureColumn('boom_report', 'report_source', "VARCHAR(30) NOT NULL DEFAULT ''");
$ensureColumn('boom_report', 'report_source_id', "BIGINT(20) NOT NULL DEFAULT '0'");
$replyIndex = $mysqli->query("SHOW INDEX FROM boom_gen_reply WHERE Key_name='reply_parent_id'");
if ($replyIndex && $replyIndex->num_rows === 0) { $mysqli->query("ALTER TABLE boom_gen_reply ADD KEY reply_parent_id (reply_parent_id)"); }
$reportIndex = $mysqli->query("SHOW INDEX FROM boom_report WHERE Key_name='report_source_lookup'");
if ($reportIndex && $reportIndex->num_rows === 0) { $mysqli->query("ALTER TABLE boom_report ADD KEY report_source_lookup (report_type,report_source,report_source_id)"); }
$ensureColumn('stories', 'story_privacy', "TINYINT(1) NOT NULL DEFAULT '0'");
$ensureColumn('stories', 'story_expires_at', "INT(11) NOT NULL DEFAULT '0'");
$ensureColumn('stories', 'story_pinned', "TINYINT(1) NOT NULL DEFAULT '0'");
$ensureColumn('stories', 'story_edited', "INT(11) NOT NULL DEFAULT '0'");
$ensureColumn('stories', 'story_show_replies', "TINYINT(1) NOT NULL DEFAULT '1'");
$ensureColumn('stories', 'story_show_reactions', "TINYINT(1) NOT NULL DEFAULT '1'");
$ensureColumn('stories', 'story_room_id', "INT(11) NOT NULL DEFAULT '0'");
$ensureColumn('stories', 'story_room_name', "VARCHAR(100) NOT NULL DEFAULT ''");
?>