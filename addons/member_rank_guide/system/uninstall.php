<?php
if (!defined('BOOM')) { die(); }
// Only remove this add-on's private tables. No CodyChat member/rank tables are touched.
$mysqli->query('DROP TABLE IF EXISTS boom_rmg_audit');
$mysqli->query('DROP TABLE IF EXISTS boom_rmg_cards');
$mysqli->query('DROP TABLE IF EXISTS boom_rmg_categories');
$mysqli->query('DROP TABLE IF EXISTS boom_rmg_settings');
?>
