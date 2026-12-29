<?php
if(!defined('BOOM')){ die(); }
$ad = array(
    'name' => 'poll',
    'access' => 0,
    'custom1' => '70',       // Minimum rank allowed to create/manage polls.
    'custom2' => '3',        // Sidebar placement: room, wall, news, bottom.
    'custom3' => '45',       // Default duration in seconds; 0 = manual close.
    'custom4' => '8',        // Maximum options per poll.
    'custom5' => '10',       // Maximum simultaneous active polls.
    'custom6' => '1',        // Show voter identities to all signed-in users.
    'custom7' => '1',        // Allow a voter to change/withdraw their vote.
    'custom8' => '1',        // Show closed polls in the public window.
    'custom9' => 'التصويت', // Sidebar label.
    'custom10' => '1',       // Add-on enabled.
    'sql' => "
        CREATE TABLE IF NOT EXISTS `boom_polls` (
            `poll_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `poll_question` VARCHAR(240) NOT NULL,
            `poll_creator` INT NOT NULL DEFAULT 0,
            `poll_created` INT NOT NULL DEFAULT 0,
            `poll_duration` INT NOT NULL DEFAULT 45,
            `poll_started` INT NOT NULL DEFAULT 0,
            `poll_ends` INT NOT NULL DEFAULT 0,
            `poll_status` TINYINT NOT NULL DEFAULT 1,
            `poll_closed` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`poll_id`),
            KEY `poll_status_created` (`poll_status`, `poll_created`),
            KEY `poll_creator` (`poll_creator`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS `boom_poll_options` (
            `option_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `poll_id` INT UNSIGNED NOT NULL,
            `option_text` VARCHAR(160) NOT NULL,
            `option_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (`option_id`),
            UNIQUE KEY `poll_option_order` (`poll_id`, `option_order`),
            KEY `poll_id` (`poll_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS `boom_poll_votes` (
            `vote_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `poll_id` INT UNSIGNED NOT NULL,
            `option_id` INT UNSIGNED NOT NULL,
            `user_id` INT NOT NULL,
            `vote_date` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`vote_id`),
            UNIQUE KEY `poll_user_vote` (`poll_id`, `user_id`),
            KEY `option_id` (`option_id`),
            KEY `poll_id` (`poll_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    "
);
?>
