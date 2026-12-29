<?php
if(!defined('BOOM')){ die(); }
global $mysqli;
$mysqli->query("DROP TABLE IF EXISTS `boom_poll_votes`, `boom_poll_options`, `boom_polls`");
?>
