<?php
if (!defined('BOOM') || empty($data['user_id'])) { return; }
require_once BOOM_PATH . '/addons/chat_news_manager/system/functions.php';
if (!cnmIsEnabled() || !cnmEnsureSchema()) { return; }
?>
<link rel="stylesheet" href="addons/chat_news_manager/files/chat_news_manager.css?v=1.0.1" />
<script data-cfasync="false" src="addons/chat_news_manager/files/chat_news_manager.js?v=1.0.1"></script>
