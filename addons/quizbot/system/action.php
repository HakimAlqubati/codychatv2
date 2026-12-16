<?php
$load_addons = 'quizbot';
require('../../../system/config_addons.php');
require_once __DIR__ . '/quiz_tick_engine.php';
if(!boomAllow($cody['can_manage_addons'])){
	die();
}
if(isset($_POST['save'])){
    $room=(int)($_POST['room']??0);
    $status=(int)($_POST['status']??0);
    $type=(int)($_POST['type']??1);
    $quizFile=basename((string)($_POST['quiz_file']??''));
    $scrambleFile=basename((string)($_POST['scramble_file']??''));

    $roomCheck=$mysqli->query("SELECT room_id FROM boom_rooms WHERE room_id={$room} AND room_id>0 LIMIT 1");
    $validQuiz=is_file(__DIR__.'/quiz/'.$quizFile) && preg_match('/^[A-Za-z0-9._-]+\.txt$/',$quizFile);
    $validScramble=is_file(__DIR__.'/scramble/'.$scrambleFile) && preg_match('/^[A-Za-z0-9._-]+\.txt$/',$scrambleFile);
    if(!$roomCheck || !$roomCheck->num_rows || !in_array($status,array(0,1),true) || !in_array($type,array(1,2,3),true) || !$validQuiz || !$validScramble){
        echo 0;
        die();
    }
    $stmt=$mysqli->prepare("UPDATE boom_addons SET custom1=?,custom2=?,custom3=?,custom4=?,custom5=?,custom6='',custom7='' WHERE addons='quizbot'");
    if(!$stmt){ echo 0; die(); }
    $stmt->bind_param('iiiss',$room,$status,$type,$quizFile,$scrambleFile);
    $ok=$stmt->execute();
    $stmt->close();
    if($ok){
        if(function_exists('redisUpdateAddons')){ redisUpdateAddons('quizbot'); }
        if(quizbot_runtime_schema()){
            $reset=$mysqli->prepare("UPDATE boom_quizbot_runtime SET room_id=?,active=0,started_at=0,hint_sent=0,last_post_id=0,next_question_at=0,question='',answer='' WHERE state_id=1");
            if($reset){ $reset->bind_param('i',$room); $reset->execute(); $reset->close(); }
        }
    }
    echo $ok ? 5 : 0;
    die();
}
if(isset($_POST['reset_score']) && boomAllow($cody['can_manage_addons'])){
	$mysqli->query("UPDATE boom_users SET quiz_score = '0' WHERE user_id > 0");
	echo 1;
	die();
}
?>