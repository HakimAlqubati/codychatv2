<?php
if(!defined('BOOM')){ die(); }
$ad = array(
    'name' => 'adnoyer',
    'bot_name'=> 'Adnoyer',
    'bot_type'=> 2,
    'custom1'=> 0,
    'custom2'=> 300,
    'custom3'=> 99,
    'custom4'=> 3,
    'custom5'=> 1,
    'custom6'=> 0,
);
require_once __DIR__ . '/addons_function.php';
if(!adnoyerEnsureSchema()) die('Adnoyer: unable to create reward tables.');
$column = $mysqli->query("SHOW COLUMNS FROM `boom_rooms` LIKE 'adnoyer_time'");
if($column && $column->num_rows === 0){
    $mysqli->query("ALTER TABLE `boom_rooms` ADD `adnoyer_time` int(11) NOT NULL DEFAULT '0'");
}
$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_adnoyer` (
    `adnoyer_id` int(10) NOT NULL AUTO_INCREMENT,
    `adnoyer_title` varchar(200) NOT NULL DEFAULT '',
    `adnoyer_content` TEXT NOT NULL,
    `adnoyer_type` varchar(30) NOT NULL DEFAULT 'adnoyer_log',
    `adnoyer_date` int(11) NOT NULL DEFAULT '0',
    PRIMARY KEY (`adnoyer_id`)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci AUTO_INCREMENT=1");
adnoyerEnsureSchema();
?>