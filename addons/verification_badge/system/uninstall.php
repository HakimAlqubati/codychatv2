<?php
if(!defined('BOOM')){ die(); }
$mysqli->query('DROP TABLE IF EXISTS boom_verification_types');
$mysqli->query('DROP TABLE IF EXISTS boom_verification_users');
$mysqli->query('DROP TABLE IF EXISTS boom_verification_permissions');
$mysqli->query('DROP TABLE IF EXISTS boom_verification_settings');
$mysqli->query('DROP TABLE IF EXISTS boom_verification_audit');
?>
