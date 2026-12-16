<?php
/* CLI worker. Configure cron every minute; this process handles scheduled and active contests. */
if(PHP_SAPI !== 'cli'){ http_response_code(404); exit; }
$root=dirname(__DIR__,3);
require_once $root.'/system/config.php';
if(($chat_install??0)!==1 || !isset($mysqli) || !($mysqli instanceof mysqli)){fwrite(STDERR,"CodyChat config unavailable.\n");exit(1);}
require_once __DIR__.'/addons_function.php';
cb_ensure_schema();
$load_addons='challenge_bot';
$addons=addonsDetails('challenge_bot');
if(empty($addons)){fwrite(STDERR,"Challenge Bot addon is not installed.\n");exit(1);}
$data=userDetails((int)$addons['bot_id']); // use the add-on bot profile while logging automated chat posts
$lock=$mysqli->query("SELECT GET_LOCK('challenge_bot_worker',0) AS got");$got=$lock?$lock->fetch_assoc():[];
if((int)($got['got']??0)!==1){exit(0);}
$window=59;foreach($argv as $arg){if(substr($arg,0,13)==='--run-window=')$window=max(1,min(59,(int)substr($arg,13)));}
$end=microtime(true)+$window;
do{
    try{cb_worker_tick();}
    catch(Throwable $e){error_log('[CHALLENGE BOT] '.$e->getMessage());}
    $active=cb_active_contest();
    if(!$active){$sleep=10;}
    elseif($active['status']==='scheduled' && empty($active['prestart_sent'])){
        $untilNotice=(int)$active['starts_at']-time()-30;
        $sleep=max(1,min(30,$untilNotice>0?$untilNotice:1));
    }
    else{$sleep=1;}
    usleep($sleep*1000000);
}while(microtime(true)<$end);
$mysqli->query("SELECT RELEASE_LOCK('challenge_bot_worker')");
?>
