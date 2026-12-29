<?php
// Disable Mic Studio and close its own LiveKit rooms when reachable.
// Keep Mic Studio tables and uploaded media so a later reinstall can reuse them.
// No CodyChat core table or native Admin Console log is changed here.
if(!defined('BOOM')){ die(); }
global $mysqli,$data;
if(!defined('BOOM_ADDONS')) define('BOOM_ADDONS','mic_studio');
require_once __DIR__.'/functions.php';
$cfg=micx_global();
$active=$mysqli->query("SELECT session_uuid FROM boom_micstudio_sessions WHERE active=1");
if($active){
    while($row=$active->fetch_assoc()){
        $session=(string)$row['session_uuid'];
        if(micx_service()['ready']){
            micx_livekit_delete_room(micx_room_voice_name($session));
            micx_livekit_delete_room(micx_room_music_name($session));
        }
    }
    $active->free();
}
$cfg['global_enabled']=false;
$cfg['service_enabled']=false;
micx_save_global($cfg,(int)($data['user_id'] ?? 0));
$now=time();
if($mysqli->begin_transaction()){
    $stop=$mysqli->query("UPDATE boom_micstudio_music SET status='stopped' WHERE status='playing'");
    $members=$mysqli->query("DELETE FROM boom_micstudio_members");
    $pauses=$mysqli->query("DELETE FROM boom_micstudio_mic_pauses");
    $close=$mysqli->prepare("UPDATE boom_micstudio_sessions SET active=0,updated_at=? WHERE active=1");
    $sessionsOk=false;if($close){$close->bind_param('i',$now);$sessionsOk=$close->execute();$close->close();}
    if($stop && $members && $pauses && $sessionsOk){$mysqli->commit();}else{$mysqli->rollback();}
}
?>
