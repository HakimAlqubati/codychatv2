<?php
if(!defined('BOOM')){ die(); }
$mysqli->query("ALTER TABLE `boom_rooms` DROP `adnoyer_time`");
$mysqli->query("DROP TABLE IF EXISTS `boom_adnoyer_reward_claims`");
$mysqli->query("DROP TABLE IF EXISTS `boom_adnoyer_reward_links`");
$mysqli->query("DROP TABLE IF EXISTS `boom_adnoyer_rewards`");
$mysqli->query("DROP TABLE IF EXISTS `boom_adnoyer`");
?>