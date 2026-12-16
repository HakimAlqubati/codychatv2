<?php
if (!defined('BOOM')) { die(); }
require_once __DIR__ . '/functions.php';
if (!cnmUpgradeSchema() || !cnmEnsureSchema()) { die('تعذر تجهيز أو ترقية جداول إدارة الأخبار.'); }
$ad = array(
    'name' => 'chat_news_manager',
    'access' => 70,
    'custom1' => '1',
    'custom2' => '',
    'custom3' => '',
);
?>
