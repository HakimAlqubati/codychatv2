<?php
if(!defined('BOOM')){ die(); }
$ad = array(
    'name' => 'royal_throne',
    'access' => 1,
    'custom1' => '',
    'custom2' => '',
    'sql' => "
CREATE TABLE IF NOT EXISTS `boom_rt_settings` (
 `setting_key` varchar(80) NOT NULL,
 `setting_value` longtext NOT NULL,
 `updated_by` int NOT NULL DEFAULT 0,
 `updated_at` int NOT NULL DEFAULT 0,
 PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_events` (
 `event_id` bigint unsigned NOT NULL AUTO_INCREMENT,
 `event_type` varchar(40) NOT NULL DEFAULT 'royal_competition',
 `theme_id` varchar(50) NOT NULL,
 `status` enum('scheduled','running','finishing','finished','cancelled') NOT NULL DEFAULT 'scheduled',
 `starts_at` int NOT NULL,
 `ends_at` int NOT NULL,
 `started_by` int NOT NULL DEFAULT 0,
 `started_at` int NOT NULL DEFAULT 0,
 `finished_at` int NOT NULL DEFAULT 0,
 `created_at` int NOT NULL,
 `result_state` varchar(20) NOT NULL DEFAULT 'pending',
 PRIMARY KEY (`event_id`),
 KEY `status_ends` (`status`,`ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_roles` (
 `role_key` varchar(24) NOT NULL,
 `user_id` int NOT NULL DEFAULT 0,
 `starts_at` int NOT NULL DEFAULT 0,
 `ends_at` int NOT NULL DEFAULT 0,
 `assigned_by` int NOT NULL DEFAULT 0,
 `event_id` bigint unsigned NOT NULL DEFAULT 0,
 `is_active` tinyint NOT NULL DEFAULT 0,
 `updated_at` int NOT NULL DEFAULT 0,
 PRIMARY KEY (`role_key`),
 KEY `role_user` (`user_id`,`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_treasury` (
 `id` tinyint unsigned NOT NULL,
 `gold_balance` bigint unsigned NOT NULL DEFAULT 0,
 `ruby_balance` bigint unsigned NOT NULL DEFAULT 0,
 `level_balance` bigint unsigned NOT NULL DEFAULT 0,
 `gold_reserved` bigint unsigned NOT NULL DEFAULT 0,
 `ruby_reserved` bigint unsigned NOT NULL DEFAULT 0,
 `level_reserved` bigint unsigned NOT NULL DEFAULT 0,
 `gold_rate_hour` decimal(18,6) NOT NULL DEFAULT 0,
 `ruby_rate_hour` decimal(18,6) NOT NULL DEFAULT 0,
 `level_rate_hour` decimal(18,6) NOT NULL DEFAULT 0,
 `gold_carry` decimal(18,6) NOT NULL DEFAULT 0,
 `ruby_carry` decimal(18,6) NOT NULL DEFAULT 0,
 `level_carry` decimal(18,6) NOT NULL DEFAULT 0,
 `last_regen_at` int NOT NULL DEFAULT 0,
 `updated_at` int NOT NULL DEFAULT 0,
 PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_ledger` (
 `ledger_id` bigint unsigned NOT NULL AUTO_INCREMENT,
 `request_key` varchar(80) NOT NULL,
 `actor_id` int NOT NULL DEFAULT 0,
 `actor_role` varchar(24) NOT NULL DEFAULT 'owner',
 `target_id` int NOT NULL DEFAULT 0,
 `resource` enum('gold','ruby','level') NOT NULL,
 `amount` bigint unsigned NOT NULL,
 `balance_before` bigint unsigned NOT NULL DEFAULT 0,
 `balance_after` bigint unsigned NOT NULL DEFAULT 0,
 `operation` varchar(24) NOT NULL DEFAULT 'send',
 `status` enum('success','failed','reversed') NOT NULL DEFAULT 'success',
 `reason` varchar(255) NOT NULL DEFAULT '',
 `created_at` int NOT NULL,
 PRIMARY KEY (`ledger_id`),
 UNIQUE KEY `request_key` (`request_key`),
 KEY `target_created` (`target_id`,`created_at`),
 KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_point_log` (
 `point_id` bigint unsigned NOT NULL AUTO_INCREMENT,
 `event_id` bigint unsigned NOT NULL,
 `member_id` int NOT NULL,
 `source_key` varchar(24) NOT NULL,
 `source_id` varchar(80) NOT NULL,
 `points` int unsigned NOT NULL DEFAULT 1,
 `created_at` int NOT NULL,
 PRIMARY KEY (`point_id`),
 UNIQUE KEY `source_once` (`event_id`,`source_key`,`source_id`),
 KEY `event_member` (`event_id`,`member_id`),
 KEY `event_points` (`event_id`,`points`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_sync` (
 `id` tinyint unsigned NOT NULL,
 `chat_cursor` bigint unsigned NOT NULL DEFAULT 0,
 `profile_like_cursor` bigint unsigned NOT NULL DEFAULT 0,
 `news_reply_cursor` bigint unsigned NOT NULL DEFAULT 0,
 `news_reaction_cursor` bigint unsigned NOT NULL DEFAULT 0,
 `updated_at` int NOT NULL DEFAULT 0,
 PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_reward_config` (
 `rank_no` tinyint unsigned NOT NULL,
 `resource` enum('gold','ruby','level') NOT NULL DEFAULT 'gold',
 `amount` bigint unsigned NOT NULL DEFAULT 0,
 `enabled` tinyint NOT NULL DEFAULT 0,
 `updated_at` int NOT NULL DEFAULT 0,
 PRIMARY KEY (`rank_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_payouts` (
 `payout_id` bigint unsigned NOT NULL AUTO_INCREMENT,
 `event_id` bigint unsigned NOT NULL,
 `rank_no` tinyint unsigned NOT NULL,
 `member_id` int NOT NULL,
 `resource` enum('gold','ruby','level') NOT NULL,
 `amount` bigint unsigned NOT NULL,
 `status` enum('held','paid','failed','cancelled') NOT NULL DEFAULT 'held',
 `request_key` varchar(100) NOT NULL,
 `error_text` varchar(255) NOT NULL DEFAULT '',
 `created_at` int NOT NULL,
 `paid_at` int NOT NULL DEFAULT 0,
 PRIMARY KEY (`payout_id`),
 UNIQUE KEY `event_rank` (`event_id`,`rank_no`),
 UNIQUE KEY `payout_request` (`request_key`),
 KEY `status_event` (`status`,`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_results` (
 `result_id` bigint unsigned NOT NULL AUTO_INCREMENT,
 `event_id` bigint unsigned NOT NULL,
 `rank_no` smallint unsigned NOT NULL,
 `member_id` int NOT NULL,
 `points` bigint unsigned NOT NULL DEFAULT 0,
 `created_at` int NOT NULL,
 PRIMARY KEY (`result_id`),
 UNIQUE KEY `event_rank` (`event_id`,`rank_no`),
 UNIQUE KEY `event_member` (`event_id`,`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_audit` (
 `audit_id` bigint unsigned NOT NULL AUTO_INCREMENT,
 `actor_id` int NOT NULL DEFAULT 0,
 `action_key` varchar(40) NOT NULL,
 `target_id` int NOT NULL DEFAULT 0,
 `details_json` longtext NOT NULL,
 `created_at` int NOT NULL,
 PRIMARY KEY (`audit_id`),
 KEY `action_created` (`action_key`,`created_at`),
 KEY `actor_created` (`actor_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_room_seen` (
 `user_id` int NOT NULL,
 `last_room_id` int NOT NULL DEFAULT 0,
 `last_move` int NOT NULL DEFAULT 0,
 `last_announced_room` int NOT NULL DEFAULT 0,
 `last_announced_at` int NOT NULL DEFAULT 0,
 `move_count` int NOT NULL DEFAULT 0,
 PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `boom_rt_assets` (
 `asset_id` bigint unsigned NOT NULL AUTO_INCREMENT,
 `asset_key` varchar(40) NOT NULL,
 `file_name` varchar(180) NOT NULL,
 `mime_type` varchar(60) NOT NULL,
 `file_size` int unsigned NOT NULL DEFAULT 0,
 `uploaded_by` int NOT NULL,
 `created_at` int NOT NULL,
 PRIMARY KEY (`asset_id`),
 UNIQUE KEY `asset_key` (`asset_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT IGNORE INTO `boom_rt_treasury` (`id`,`last_regen_at`,`updated_at`) VALUES (1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());
INSERT IGNORE INTO `boom_rt_sync` (`id`,`chat_cursor`,`profile_like_cursor`,`news_reply_cursor`,`news_reaction_cursor`,`updated_at`) SELECT 1, IFNULL((SELECT MAX(post_id) FROM boom_chat),0), IFNULL((SELECT MAX(id) FROM boom_pro_like),0), IFNULL((SELECT MAX(reply_id) FROM boom_news_reply),0), IFNULL((SELECT MAX(id) FROM boom_news_like),0), UNIX_TIMESTAMP();
INSERT IGNORE INTO `boom_rt_reward_config` (`rank_no`,`resource`,`amount`,`enabled`,`updated_at`) VALUES
 (4,'gold',0,0,UNIX_TIMESTAMP()),(5,'gold',0,0,UNIX_TIMESTAMP()),(6,'gold',0,0,UNIX_TIMESTAMP()),(7,'gold',0,0,UNIX_TIMESTAMP()),
 (8,'gold',0,0,UNIX_TIMESTAMP()),(9,'gold',0,0,UNIX_TIMESTAMP()),(10,'gold',0,0,UNIX_TIMESTAMP()),(11,'gold',0,0,UNIX_TIMESTAMP()),
 (12,'gold',0,0,UNIX_TIMESTAMP()),(13,'gold',0,0,UNIX_TIMESTAMP()),(14,'gold',0,0,UNIX_TIMESTAMP()),(15,'gold',0,0,UNIX_TIMESTAMP());
INSERT IGNORE INTO `boom_rt_roles` (`role_key`) VALUES ('king'),('minister'),('prince');
INSERT IGNORE INTO `boom_rt_settings` (`setting_key`,`setting_value`,`updated_at`) VALUES
 ('enabled','1',UNIX_TIMESTAMP()),
 ('theme_id','white-kingdom',UNIX_TIMESTAMP()),
 ('room_mode','each',UNIX_TIMESTAMP()),
 ('room_interval','3600',UNIX_TIMESTAMP()),
 ('room_every_n','3',UNIX_TIMESTAMP()),
 ('room_effect','1',UNIX_TIMESTAMP()),
 ('msg_king','دخل %role% %user% إلى الغرفة',UNIX_TIMESTAMP()),
 ('msg_minister','دخل %role% %user% إلى الغرفة',UNIX_TIMESTAMP()),
 ('msg_prince','دخل %role% %user% إلى الغرفة',UNIX_TIMESTAMP()),
 ('event_type','royal_competition',UNIX_TIMESTAMP()),
 ('source_transfer_gold','0',UNIX_TIMESTAMP()),
 ('source_transfer_ruby','0',UNIX_TIMESTAMP());
"
);
