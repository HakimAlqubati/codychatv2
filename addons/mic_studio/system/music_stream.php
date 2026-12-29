<?php
require(__DIR__ . '/../../../system/config_session.php');
if(!defined('BOOM_ADDONS')) define('BOOM_ADDONS','mic_studio');
require(__DIR__ . '/functions.php');
if(empty($data) || empty($mysqli)){ http_response_code(403); exit; }
if(function_exists('session_write_close')) session_write_close();
$musicId=isset($_POST['id'])?(int)$_POST['id']:0;
$roomId=(int)$data['user_roomid'];
if($musicId<1 || $roomId<1){http_response_code(404);exit;}
$global=micx_global();$rc=micx_room_config($roomId,$global);
if(!$rc['enabled'] || empty($global['service_enabled'])){http_response_code(403);exit;}
$session=micx_ensure_session($roomId);
$stmt=$mysqli->prepare("SELECT * FROM boom_micstudio_music WHERE id=? AND room_id=? AND session_uuid=? AND status IN ('uploaded','playing','stopped') LIMIT 1");
$stmt->bind_param('iis',$musicId,$roomId,$session);$stmt->execute();$r=$stmt->get_result();$song=$r?$r->fetch_assoc():null;$stmt->close();
if(!$song || (!micx_can('can_upload_music') && !micx_can('can_play_music') && !micx_can('can_control_music'))){http_response_code(403);exit;}
$storage=basename($song['storage_name']);
if(!preg_match('/^[a-f0-9]{48}$/',$storage)){http_response_code(404);exit;}
$path=__DIR__.'/../storage/room_'.$roomId.'/'.$storage.'.audio';
if(!is_file($path)){http_response_code(404);exit;}
$size=filesize($path);$start=0;$end=$size-1;
header('Content-Type: '.$song['mime_type']);header('Content-Disposition: inline; filename="'.rawurlencode($song['file_name']).'"');header('Accept-Ranges: bytes');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');
if(isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/',$_SERVER['HTTP_RANGE'],$m)){
    if($m[1]!=='' ) $start=(int)$m[1]; if($m[2]!=='' ) $end=(int)$m[2];
    if($start>$end || $start>=$size){http_response_code(416);header('Content-Range: bytes */'.$size);exit;}
    $end=min($end,$size-1);http_response_code(206);header("Content-Range: bytes $start-$end/$size");
}
$length=$end-$start+1;header('Content-Length: '.$length);
$fp=fopen($path,'rb');if(!$fp){http_response_code(404);exit;}fseek($fp,$start);$chunk=8192;$sent=0;while(!feof($fp) && $sent<$length){$read=min($chunk,$length-$sent);$buf=fread($fp,$read);if($buf===false || $buf==='')break;echo $buf;$sent+=strlen($buf);if(connection_aborted())break;}fclose($fp);exit;
?>
