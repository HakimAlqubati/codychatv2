<?php
if(!defined('BOOM')){
    die();
}
$mysqli->query("DROP TABLE IF EXISTS `photo_frames`");
$mysqli->query("DROP TABLE IF EXISTS `photo_frame_rules`");
$mysqli->query("DROP TABLE IF EXISTS `photo_frame_settings`");
?>
