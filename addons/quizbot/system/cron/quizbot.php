<?php
if(PHP_SAPI!=='cli' && PHP_SAPI!=='phpdbg'){ http_response_code(403); exit; }
$load_addons = 'quizbot';
require_once __DIR__ . '/../../../../system/config_cron.php';
require_once __DIR__ . '/../quiz_tick_engine.php';
quizbot_tick(true);
?>