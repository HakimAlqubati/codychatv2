<?php
if (!defined('BOOM')) { die(); }
$ad = array();
$ad['name'] = 'Stories_Diaries';
$ad['version'] = '1.1.3';
$ad['access'] = 0;
$schemaFile = __DIR__ . '/database/schema.sql';
$ad['sql'] = is_file($schemaFile) && is_readable($schemaFile) ? file_get_contents($schemaFile) : '';
?>
