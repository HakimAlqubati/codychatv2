<?php
// Royal Throne scheduler. Run from the operating system cron, never from HTTP.
if(PHP_SAPI !== 'cli'){
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__, 3);
$system = $root . '/system';
if(!is_file($system . '/config_cron.php')){
    fwrite(STDERR, "CodyChat system/config_cron.php was not found.\n");
    exit(1);
}
chdir($system);
$load_addons = 'royal_throne';
require $system . '/config_cron.php';
if(empty($mysqli) || !($mysqli instanceof mysqli) || $mysqli->connect_errno){
    fwrite(STDERR, "Could not connect to the CodyChat database.\n");
    exit(1);
}
$data = array(
    'user_id' => (int)($setting['system_id'] ?? 0),
    'user_roomid' => 0,
);
require_once __DIR__ . '/royal_lib.php';
try{
    royal_tick();
}catch(Throwable $e){
    error_log('[royal_throne cron] ' . $e->getMessage());
    exit(1);
}
exit(0);
