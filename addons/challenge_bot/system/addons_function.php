<?php
function cb_json($data, $code=200){
    if(!headers_sent()){ http_response_code($code); header('Content-Type: application/json; charset=utf-8'); }
    echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit;
}
function cb_escape($v){ global $mysqli; return $mysqli->real_escape_string((string)$v); }
function cb_ensure_schema(){
    global $mysqli; static $done=false; if($done || !isset($mysqli) || !($mysqli instanceof mysqli)) return; $done=true;
    $changes=[
      'cb_settings'=>[
        'bot_display_name'=>"ALTER TABLE cb_settings ADD COLUMN bot_display_name VARCHAR(100) NOT NULL DEFAULT 'بوت المسابقة الآلي' AFTER owner_id",
        'bot_enabled'=>"ALTER TABLE cb_settings ADD COLUMN bot_enabled TINYINT NOT NULL DEFAULT 1 AFTER bot_display_name"
      ],
      'cb_competitions'=>[
        'prestart_sent'=>"ALTER TABLE cb_competitions ADD COLUMN prestart_sent TINYINT NOT NULL DEFAULT 0 AFTER starts_at"
      ]
    ];
    foreach($changes as $table=>$cols){
      foreach($cols as $column=>$sql){
        $safeTable=preg_replace('/[^a-z0-9_]/i','',$table); $safeColumn=preg_replace('/[^a-z0-9_]/i','',$column);
        $check=$mysqli->query("SHOW COLUMNS FROM `$safeTable` LIKE '$safeColumn'");
        if($check && $check->num_rows===0 && !$mysqli->query($sql)) error_log('[CHALLENGE BOT] Schema migration failed for '.$safeTable.'.'.$safeColumn.': '.$mysqli->error);
      }
    }
}
function cb_settings(){ global $mysqli; $r=$mysqli->query("SELECT * FROM cb_settings WHERE id=1"); return $r ? ($r->fetch_assoc() ?: []) : []; }
function cb_display_name(){ $s=cb_settings(); $name=trim((string)($s['bot_display_name']??'')); return $name!==''?$name:'بوت المسابقة الآلي'; }
function cb_is_owner(){ global $data; $s=cb_settings(); return !empty($s['owner_id']) && (int)$s['owner_id']===(int)$data['user_id'] && canManageAddons(); }
function cb_is_delegate(){ global $mysqli,$data; if((int)($data['user_rank']??0)!==100) return false; $uid=(int)$data['user_id']; $r=$mysqli->query("SELECT id FROM cb_delegates WHERE user_id='$uid' LIMIT 1"); return $r && $r->num_rows>0; }
function cb_can_operate(){ return cb_is_owner() || cb_is_delegate(); }
function cb_require_owner(){ if(!cb_is_owner()) cb_json(['ok'=>false,'message'=>'غير مصرح لك بإدارة صلاحيات الإضافة'],403); }
function cb_require_operator(){ if(!cb_can_operate()) cb_json(['ok'=>false,'message'=>'غير مصرح لك باستخدام إدارة البوت'],403); }
function cb_log($contest,$action,$details='',$actor=0){ global $mysqli,$data; $contest=(int)$contest; $actor=$actor ?: (int)($data['user_id']??0); $a=cb_escape($action); $d=cb_escape($details); $now=time(); $mysqli->query("INSERT INTO cb_logs (contest_id,actor_user_id,action_name,details,created_at) VALUES ('$contest','$actor','$a','$d','$now')"); }
function cb_site_timezone(){ global $setting; try{return new DateTimeZone($setting['timezone'] ?: 'UTC');}catch(Throwable $e){return new DateTimeZone('UTC');} }
function cb_parse_site_datetime($v){
    if(!$v) return 0; $tz=cb_site_timezone();
    $dt=DateTime::createFromFormat('Y-m-d\\TH:i', $v, $tz);
    if(!$dt){ $dt=DateTime::createFromFormat('Y-m-d H:i', str_replace('T',' ',$v), $tz); }
    return $dt ? $dt->getTimestamp() : 0;
}
function cb_room_options(){ global $mysqli; $out=[]; $q=$mysqli->query("SELECT room_id,room_name,pinned FROM boom_rooms ORDER BY pinned DESC,room_name ASC"); if($q){while($r=$q->fetch_assoc())$out[]=$r;} return $out; }
function cb_default_room_id(){
    global $mysqli;
    $q=$mysqli->query("SELECT room_id FROM boom_rooms WHERE pinned=1 ORDER BY room_id ASC LIMIT 1");
    if($q && $q->num_rows){$r=$q->fetch_assoc();return (int)$r['room_id'];}
    $q=$mysqli->query("SELECT room_id FROM boom_rooms ORDER BY room_id ASC LIMIT 1");
    if($q && $q->num_rows){$r=$q->fetch_assoc();return (int)$r['room_id'];}
    return 0;
}
function cb_resolve_room_id($roomId){
    global $mysqli; $roomId=(int)$roomId;
    if($roomId<=0) return cb_default_room_id();
    $q=$mysqli->query("SELECT room_id FROM boom_rooms WHERE room_id='$roomId' LIMIT 1");
    return ($q && $q->num_rows)?$roomId:cb_default_room_id();
}
function cb_update_bot_profile_name($name){
    global $mysqli; $name=trim((string)$name); if($name==='')return false; $escaped=cb_escape($name);
    $addon=addonsDetails('challenge_bot'); $botId=(int)($addon['bot_id']??0); if($botId<=0)return false;
    $a=$mysqli->query("UPDATE boom_addons SET bot_name='$escaped' WHERE addons='challenge_bot'");
    $u=$mysqli->query("UPDATE boom_users SET user_name='$escaped' WHERE user_id='$botId' AND user_bot>0");
    if(function_exists('redisUpdateUser')){ @redisUpdateUser($botId); }
    return (bool)$a && (bool)$u;
}
function cb_contest($id){ global $mysqli; $id=(int)$id; $q=$mysqli->query("SELECT * FROM cb_competitions WHERE id='$id' LIMIT 1"); return $q?($q->fetch_assoc()?:[]):[]; }
function cb_active_contest(){ global $mysqli; $q=$mysqli->query("SELECT * FROM cb_competitions WHERE status IN ('scheduled','running','transition','paused') ORDER BY id DESC LIMIT 1"); return $q?($q->fetch_assoc()?:[]):[]; }
function cb_bot_id(){ $addon=addonsDetails('challenge_bot'); return (int)($addon['bot_id']??0); }
function cb_post($room,$message){
    global $mysqli;
    $bot=cb_bot_id(); $room=cb_resolve_room_id((int)$room);
    if(!$bot || $room<=0) return false;
    $before=0;
    $q=$mysqli->query("SELECT COALESCE(MAX(post_id),0) AS last_id FROM boom_chat WHERE user_id='$bot' AND post_roomid='$room'");
    if($q){$r=$q->fetch_assoc();$before=(int)($r['last_id']??0);}
    $content=$mysqli->real_escape_string((string)$message);
    botPostChat($bot,$room,$content);
    $q=$mysqli->query("SELECT post_id FROM boom_chat WHERE user_id='$bot' AND post_roomid='$room' AND post_id>'$before' ORDER BY post_id DESC LIMIT 1");
    if($q && $q->num_rows){$r=$q->fetch_assoc();return (int)$r['post_id'];}
    return false;
}
function cb_post_general($message){ return cb_post(cb_default_room_id(),$message); }
/**
 * Normalize Arabic answers for CHALLENGE BOT.
 * Formatting and common orthographic variants are normalized, but word boundaries remain.
 */
function cb_normalize_answer($text){
    $text=html_entity_decode(strip_tags((string)$text),ENT_QUOTES|ENT_HTML5,'UTF-8');
    $text=str_replace("\xD9\x80",'', $text); // Arabic tatweel
    $text=preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u','',$text); // tashkeel
    $text=strtr($text,[
        'أ'=>'ا','إ'=>'ا','آ'=>'ا','ٱ'=>'ا',
        'ؤ'=>'و','ئ'=>'ي','ء'=>'','ى'=>'ي','ة'=>'ه',
        'ک'=>'ك','ی'=>'ي',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9'
    ]);
    if(function_exists('mb_strtolower')) $text=mb_strtolower($text,'UTF-8');
    else $text=strtolower($text);
    $text=preg_replace('/[^\p{L}\p{N}]+/u',' ',$text);
    $text=preg_replace('/\s+/u',' ',trim($text));
    return trim($text);
}

function cb_answer_word_length($word){
    if($word==='') return 0;
    $count=preg_match_all('/./u',$word,$unused);
    return $count===false?0:$count;
}

function cb_answer_tokens($text){
    $normalized=cb_normalize_answer($text);
    if($normalized==='') return [];
    $parts=preg_split('/\s+/u',$normalized,-1,PREG_SPLIT_NO_EMPTY);
    $tokens=[];
    foreach($parts as $word){
        // A single letter is not an answer. A complete numeric token is valid.
        $isNumber=(bool)preg_match('/^\p{N}+$/u',$word);
        if(!$isNumber && cb_answer_word_length($word)<2) continue;
        $tokens[$word]=true;
    }
    return array_keys($tokens);
}

/**
 * Accept the full saved answer or any complete word contained in it (including its first word).
 * This deliberately does not use a stop-word blacklist: the owner's rule is any whole word
 * from the answer. Substrings and isolated single letters never qualify.
 */
function cb_answer_matches($memberMessage,$savedAnswer){
    $member=cb_normalize_answer($memberMessage);
    $answer=cb_normalize_answer($savedAnswer);
    if($member==='' || $answer==='') return false;
    $answerTokens=cb_answer_tokens($answer);
    if(empty($answerTokens)) return false;
    if($member===$answer) return true;
    $allowed=array_fill_keys($answerTokens,true);
    $memberTokens=preg_split('/\s+/u',$member,-1,PREG_SPLIT_NO_EMPTY);
    foreach($memberTokens as $word){
        $isNumber=(bool)preg_match('/^\p{N}+$/u',$word);
        if(!$isNumber && cb_answer_word_length($word)<2) continue;
        if(isset($allowed[$word])) return true;
    }
    return false;
}

function cb_utf8_substr($text,$start,$length){
    $text=(string)$text;
    if(function_exists('mb_substr')) return mb_substr($text,$start,$length,'UTF-8');
    if(preg_match_all('/./us',$text,$matches)===false) return substr($text,$start,$length);
    return implode('',array_slice($matches[0],$start,$length));
}

function cb_json_input(){ if(isset($_POST['payload'])){ $v=json_decode((string)$_POST['payload'],true); if(is_array($v)){ $v['token']=$_POST['token']??''; return $v; } } $raw=file_get_contents('php://input'); $v=json_decode($raw,true); return is_array($v)?$v:$_POST; }
function cb_user_ip(){ return $_SERVER['REMOTE_ADDR']??''; }
function cb_delegate_resolve($type,$value){
    global $mysqli;
    $value=trim($value); if($value==='') return [];
    $v=cb_escape($value);
    if($type==='email') $sql="SELECT user_id,user_name,user_email,user_ip,user_rank FROM boom_users WHERE user_email='$v' OR user_smail='$v' LIMIT 3";
    elseif($type==='ip') $sql="SELECT user_id,user_name,user_email,user_ip,user_rank FROM boom_users WHERE user_ip='$v' LIMIT 3";
    else $sql="SELECT user_id,user_name,user_email,user_ip,user_rank FROM boom_users WHERE user_name='$v' LIMIT 3";
    $q=$mysqli->query($sql); $rows=[]; if($q){while($r=$q->fetch_assoc())$rows[]=$r;} return $rows;
}
function cb_get_rewards($contestId,$scope){ global $mysqli; $id=(int)$contestId; $s=cb_escape($scope); $out=[]; $q=$mysqli->query("SELECT rank_no,gold_amount,ruby_amount,level_amount FROM cb_rewards WHERE contest_id='$id' AND reward_scope='$s' ORDER BY rank_no ASC"); if($q){while($r=$q->fetch_assoc())$out[]=$r;} return $out; }
function cb_dashboard_payload(){
    global $mysqli,$data,$setting;
    $active=cb_active_contest(); $s=cb_settings(); $rooms=cb_room_options();
    $history=[]; $q=$mysqli->query("SELECT id,title,contest_type,status,starts_at,completed_at,created_at FROM cb_competitions ORDER BY id DESC LIMIT 30"); if($q){while($r=$q->fetch_assoc())$history[]=$r;}
    $delegates=[]; if(cb_is_owner()){ $q=$mysqli->query("SELECT d.id,d.user_id,d.added_at,u.user_name,u.user_email,u.user_ip,u.user_rank FROM cb_delegates d LEFT JOIN boom_users u ON u.user_id=d.user_id ORDER BY d.id DESC"); if($q){while($r=$q->fetch_assoc())$delegates[]=$r;} }
    $questions=[];$teams=[1=>['id'=>0,'name'=>'الفريق الأول','members'=>[]],2=>['id'=>0,'name'=>'الفريق الثاني','members'=>[]]];$rewards=['individual'=>[],'team_win'=>[],'team_loss'=>[]];
    if($active){
      $cid=(int)$active['id']; $q=$mysqli->query("SELECT * FROM cb_questions WHERE contest_id='$cid' ORDER BY sort_order,id"); if($q){while($r=$q->fetch_assoc())$questions[]=$r;}
      $q=$mysqli->query("SELECT * FROM cb_teams WHERE contest_id='$cid' ORDER BY team_no"); if($q){while($r=$q->fetch_assoc()){ $teams[(int)$r['team_no']]['id']=(int)$r['id'];$teams[(int)$r['team_no']]['name']=$r['team_name'];}}
      foreach($teams as &$team){ if($team['id']){$tid=(int)$team['id'];$m=$mysqli->query("SELECT tm.user_id,tm.slot_no,u.user_name FROM cb_team_members tm LEFT JOIN boom_users u ON u.user_id=tm.user_id WHERE tm.team_id='$tid' ORDER BY tm.slot_no");if($m){while($x=$m->fetch_assoc())$team['members'][]=$x;}}} unset($team);
      $rewards=['individual'=>cb_get_rewards($cid,'individual'),'team_win'=>cb_get_rewards($cid,'team_win'),'team_loss'=>cb_get_rewards($cid,'team_loss')];
    }
    return ['ok'=>true,'timezone'=>$setting['timezone']??'UTC','can_operate'=>cb_can_operate(),'is_owner'=>cb_is_owner(),'rooms'=>$rooms,'settings'=>$s,'bot_enabled'=>(int)($s['bot_enabled']??1),'bot_display_name'=>$s['bot_display_name']??'بوت المسابقة الآلي','active'=>$active,'questions'=>$questions,'teams'=>$teams,'rewards'=>$rewards,'delegates'=>$delegates,'history'=>$history];
}
function cb_public_state(){
    global $mysqli,$setting;
    $settings=cb_settings();
    if((int)($settings['bot_enabled']??1)!==1) return ['active'=>false,'bot_enabled'=>false,'server_now'=>time(),'timezone'=>$setting['timezone']??'UTC'];
    $c=cb_active_contest(); if(!$c) return ['active'=>false,'bot_enabled'=>true,'server_now'=>time(),'timezone'=>$setting['timezone']??'UTC'];
    $q=[]; if((int)$c['current_question_id']>0){$qid=(int)$c['current_question_id'];$r=$mysqli->query("SELECT sort_order FROM cb_questions WHERE id='$qid'");if($r)$q=$r->fetch_assoc()?:[];}
    $tz=cb_site_timezone(); $startLabel='';
    if((int)$c['starts_at']>0){$dt=(new DateTime('@'.(int)$c['starts_at']))->setTimezone($tz);$period=$dt->format('A')==='PM'?'مساءً':'صباحاً';$startLabel=$dt->format('Y-m-d h:i').' '.$period;}
    return ['active'=>true,'bot_enabled'=>true,'display_name'=>cb_display_name(),'id'=>(int)$c['id'],'title'=>$c['title'],'contest_type'=>$c['contest_type'],'status'=>$c['status'],'starts_at'=>(int)$c['starts_at'],'starts_at_label'=>$startLabel,'deadline'=>(int)$c['question_deadline'],'next_action_at'=>(int)$c['next_action_at'],'server_now'=>time(),'timezone'=>$setting['timezone']??'UTC','question_order'=>(int)($q['sort_order']??0),'transition_seconds'=>(int)$c['transition_seconds']];
}
function cb_save_rewards($contestId,$scope,$rows){
    global $mysqli; $contestId=(int)$contestId; $scope=cb_escape($scope); if(!in_array($scope,['individual','team_win','team_loss'],true)) return false;
    $mysqli->begin_transaction();
    if(!$mysqli->query("DELETE FROM cb_rewards WHERE contest_id='$contestId' AND reward_scope='$scope'")){$mysqli->rollback();return false;}
    if(is_array($rows)){
      foreach($rows as $row){
        $rank=(int)($row['rank_no']??0); if($scope==='individual' && ($rank<1||$rank>20)) continue; if($scope!=='individual') $rank=0;
        $gold=max(0,(int)($row['gold_amount']??0));$ruby=max(0,(int)($row['ruby_amount']??0));$level=max(0,(int)($row['level_amount']??0));
        if($gold+$ruby+$level===0) continue;
        if(!$mysqli->query("INSERT INTO cb_rewards (contest_id,reward_scope,rank_no,gold_amount,ruby_amount,level_amount) VALUES ('$contestId','$scope','$rank','$gold','$ruby','$level')")){$mysqli->rollback();return false;}
      }
    }
    return $mysqli->commit();
}
function cb_leaderboard($contestId){
    global $mysqli; $id=(int)$contestId; $out=[];
    $c=cb_contest($id); if(!$c)return $out;
    if($c['contest_type']==='individual'){
      $q=$mysqli->query("SELECT s.user_id,u.user_name,u.user_tumb,s.points,s.correct_count,s.first_win_at FROM cb_scores s JOIN boom_users u ON u.user_id=s.user_id WHERE s.contest_id='$id' ORDER BY s.points DESC,s.first_win_at ASC,s.user_id ASC LIMIT 100");
      if($q){$rank=0;while($r=$q->fetch_assoc()){$r['rank']=++$rank;$out[]=$r;}}
    }else{
      $q=$mysqli->query("SELECT t.id AS team_id,t.team_no,t.team_name,COALESCE(SUM(s.points),0) AS points,COUNT(DISTINCT s.user_id) AS contributors FROM cb_teams t LEFT JOIN cb_scores s ON s.team_id=t.id AND s.contest_id=t.contest_id WHERE t.contest_id='$id' GROUP BY t.id ORDER BY points DESC,t.team_no ASC");
      if($q){while($r=$q->fetch_assoc()){
        $r['members']=[];$tid=(int)$r['team_id'];$m=$mysqli->query("SELECT u.user_id,u.user_name,u.user_tumb,COALESCE(s.points,0) AS points,COALESCE(s.correct_count,0) AS correct_count FROM cb_team_members tm JOIN boom_users u ON u.user_id=tm.user_id LEFT JOIN cb_scores s ON s.user_id=tm.user_id AND s.contest_id='$id' WHERE tm.team_id='$tid' ORDER BY points DESC,tm.slot_no ASC");if($m){while($x=$m->fetch_assoc())$r['members'][]=$x;}$out[]=$r;
      }}
    }
    return $out;
}
function cb_start_question($contest){
    global $mysqli; $cid=(int)$contest['id'];
    $q=$mysqli->query("SELECT * FROM cb_questions WHERE contest_id='$cid' AND status='pending' ORDER BY sort_order,id LIMIT 1");
    if(!$q || $q->num_rows===0){ cb_finish_contest($contest); return; }
    $question=$q->fetch_assoc();$now=time();$qid=(int)$question['id'];$deadline=$now+(int)$contest['answer_seconds'];
    $mysqli->query("UPDATE cb_questions SET status='open',started_at='$now' WHERE id='$qid' AND status='pending'");
    $mysqli->query("UPDATE cb_competitions SET status='running',current_question_id='$qid',question_started_at='$now',question_deadline='$deadline',next_action_at='0',reminder_sent=0,updated_at='$now' WHERE id='$cid'");
    $postId=cb_post((int)$contest['room_id'],'🏆 '.$contest['title'].' | السؤال '.(int)$question['sort_order'].': '.$question['question_text']);
    if($postId){$mysqli->query("UPDATE cb_competitions SET last_seen_post_id='$postId' WHERE id='$cid'");}
    cb_log($cid,'question_started','تم نشر السؤال رقم '.(int)$question['sort_order']);
}
function cb_close_question($contest,$question,$status,$winnerUser=0,$winnerTeam=0){
    global $mysqli; $cid=(int)$contest['id'];$qid=(int)$question['id'];$now=time();$transition=max(0,(int)$contest['transition_seconds']);
    $mysqli->query("UPDATE cb_questions SET status='$status',closed_at='$now',winner_user_id='".(int)$winnerUser."',winner_team_id='".(int)$winnerTeam."' WHERE id='$qid' AND status IN ('open','won')");
    $mysqli->query("UPDATE cb_competitions SET status='transition',next_action_at='".($now+$transition)."',question_deadline='0',updated_at='$now' WHERE id='$cid'");
}
function cb_finish_contest($contest){
    global $mysqli; $cid=(int)$contest['id'];$now=time();
    $mysqli->query("UPDATE cb_competitions SET status='completed',completed_at='$now',question_deadline=0,next_action_at=0,updated_at='$now' WHERE id='$cid' AND status NOT IN ('completed','cancelled')");
    $fresh=cb_contest($cid); if($fresh && (int)$fresh['payout_done']===0){ cb_pay_contest($fresh); }
    $fresh=cb_contest($cid); if($fresh && (int)$fresh['payout_done']===1 && (int)$fresh['final_announcement']===0){ cb_announce_results($fresh); }
}
function cb_apply_reward_to_user($contestId,$userId,$target,$type,$amount){
    global $mysqli,$setting;
    $contestId=(int)$contestId;$userId=(int)$userId;$amount=(int)$amount;$target=cb_escape($target);
    if($amount<=0||$userId<=0)return true;
    $type=cb_escape($type); if(!in_array($type,['gold','ruby','level'],true))return false;
    if(($type==='gold' || $type==='ruby') && !useWallet())return false;
    if($type==='level' && !useLevel())return false;
    $now=time();
    $mysqli->begin_transaction();
    $mysqli->query("INSERT IGNORE INTO cb_payouts (contest_id,user_id,target_type,reward_type,amount,status,created_at) VALUES ('$contestId','$userId','$target','$type','$amount','pending','$now')");
    $check=$mysqli->query("SELECT id,status FROM cb_payouts WHERE contest_id='$contestId' AND user_id='$userId' AND target_type='$target' AND reward_type='$type' LIMIT 1 FOR UPDATE");
    if(!$check||$check->num_rows===0){$mysqli->rollback();return false;}
    $p=$check->fetch_assoc(); if($p['status']==='paid'){$mysqli->commit();return true;}
    if($type==='gold')$ok=$mysqli->query("UPDATE boom_users SET user_gold=user_gold+'$amount' WHERE user_id='$userId'");
    elseif($type==='ruby')$ok=$mysqli->query("UPDATE boom_users SET user_ruby=user_ruby+'$amount' WHERE user_id='$userId'");
    else $ok=$mysqli->query("UPDATE boom_users SET user_level=user_level+'$amount' WHERE user_id='$userId'");
    if($ok && $mysqli->affected_rows>0){$pid=(int)$p['id'];$mysqli->query("UPDATE cb_payouts SET status='paid',paid_at='$now',error_text='' WHERE id='$pid'");$mysqli->commit();if(function_exists('redisUpdateUser'))redisUpdateUser($userId);if($type==='level'){$lv=$mysqli->query("SELECT user_level FROM boom_users WHERE user_id='$userId' LIMIT 1");$lr=$lv?$lv->fetch_assoc():[];$newLevel=(int)($lr['user_level']??0);if(function_exists('clearNotifyAction'))clearNotifyAction($userId,'level');if(function_exists('boomNotify'))boomNotify('level',['target'=>$userId,'source'=>'level','icon'=>'level','custom'=>$newLevel]);}return true;}
    $err=cb_escape($mysqli->error);$mysqli->rollback();
    $mysqli->query("UPDATE cb_payouts SET status='failed',error_text='$err' WHERE contest_id='$contestId' AND user_id='$userId' AND target_type='$target' AND reward_type='$type' AND status<>'paid'");return false;
}
function cb_split_and_pay_team($contestId,$teamId,$scope){
    global $mysqli; $rewards=cb_get_rewards($contestId,$scope);$tid=(int)$teamId;$cid=(int)$contestId;
    $members=[];$q=$mysqli->query("SELECT user_id FROM cb_team_members WHERE contest_id='$cid' AND team_id='$tid' ORDER BY slot_no");if($q){while($r=$q->fetch_assoc())$members[]=(int)$r['user_id'];}
    if(!$members)return true;
    $allOk=true;
    foreach($rewards as $rw){foreach(['gold'=>'gold_amount','ruby'=>'ruby_amount','level'=>'level_amount'] as $type=>$field){$total=(int)$rw[$field];if($total<=0)continue;$base=intdiv($total,count($members));$rem=$total%count($members);foreach($members as $i=>$uid){$amt=$base+($i<$rem?1:0);if($amt>0 && !cb_apply_reward_to_user($cid,$uid,$scope==='team_win'?'team_win':'team_loss',$type,$amt))$allOk=false;}}}
    return $allOk;
}
function cb_pay_contest($contest){
    global $mysqli; $cid=(int)$contest['id'];
    if((int)$contest['payout_done']===1)return true;
    $allOk=true;
    if($contest['contest_type']==='individual'){
      $rows=cb_get_rewards($cid,'individual');$lb=cb_leaderboard($cid);$max=min(100,max(1,(int)$contest['winner_count']));
      foreach($lb as $p){$rank=(int)$p['rank'];if($rank>$max||$rank>20)continue;foreach($rows as $rw){if((int)$rw['rank_no']===$rank){foreach(['gold'=>'gold_amount','ruby'=>'ruby_amount','level'=>'level_amount'] as $type=>$f){$amt=(int)$rw[$f];if($amt>0 && !cb_apply_reward_to_user($cid,(int)$p['user_id'],'rank_'.$rank,$type,$amt))$allOk=false;}}}}
    }else{
      $lb=cb_leaderboard($cid);$teams=[];foreach($lb as $t)$teams[(int)$t['team_no']]=$t;
      if(count($teams)>=2){$a=$teams[1];$b=$teams[2];$winNo=(int)$a['points']===(int)$b['points']?0:((int)$a['points']>(int)$b['points']?1:2);if($winNo>0){$win=(int)$teams[$winNo]['team_id'];$loss=(int)$teams[$winNo===1?2:1]['team_id'];if(!cb_split_and_pay_team($cid,$win,'team_win'))$allOk=false;if(!cb_split_and_pay_team($cid,$loss,'team_loss'))$allOk=false;}}
    }
    if($allOk){$mysqli->query("UPDATE cb_competitions SET payout_done=1 WHERE id='$cid'");cb_log($cid,'payout_completed','تمت معالجة المكافآت');}
    return $allOk;
}
function cb_announce_results($contest){
    global $mysqli; $cid=(int)$contest['id'];$lb=cb_leaderboard($cid);$lines=['🏆 انتهت مسابقة '.$contest['title']];
    if($contest['contest_type']==='individual'){
      $lines[]='أفضل المتسابقين (التصنيف الكامل لأفضل 100 داخل الشات):';foreach(array_slice($lb,0,20) as $p)$lines[]=(int)$p['rank'].') '.$p['user_name'].' — '.(int)$p['points'].' نقطة';
    }else{
      if(count($lb)>=2){$a=$lb[0];$b=$lb[1];$cmp=(int)$a['points']<=>(int)$b['points'];if($cmp===0){$lines[]='انتهت المواجهة بالتعادل بين '.$a['team_name'].' و'.$b['team_name'];}else{$win=$cmp>0?$a:$b;$loss=$cmp>0?$b:$a;$lines[]='الفريق الفائز: '.$win['team_name'].' — '.(int)$win['points'].' نقطة';$lines[]='الفريق الخاسر: '.$loss['team_name'].' — '.(int)$loss['points'].' نقطة';}foreach($lb as $t){$names=[];foreach($t['members'] as $m)$names[]=$m['user_name'];$lines[]=$t['team_name'].': '.implode('، ',$names);}}
    }
    $posted=cb_post_general(implode("\n",$lines));
    if($posted){$mysqli->query("UPDATE cb_competitions SET final_announcement=1 WHERE id='$cid'");cb_log($cid,'contest_announced','تم إعلان النتائج في الدردشة العامة');}
}
function cb_process_answers($contest,$question){
    global $mysqli; $cid=(int)$contest['id'];$qid=(int)$question['id'];$room=cb_resolve_room_id((int)$contest['room_id']);$last=(int)$contest['last_seen_post_id'];
    $q=$mysqli->query("SELECT c.post_id,c.user_id,c.post_message,c.post_date,u.user_name,u.user_bot FROM boom_chat c JOIN boom_users u ON u.user_id=c.user_id WHERE c.post_roomid='$room' AND c.post_id>'$last' AND c.type='public__message' AND u.user_delete=0 ORDER BY c.post_id ASC LIMIT 150");
    if(!$q)return false;
    $teamMode=$contest['contest_type']==='team';
    while($post=$q->fetch_assoc()){
      $postId=(int)$post['post_id'];$uid=(int)$post['user_id'];
      if((int)$post['post_date']>(int)$contest['question_deadline'] || (int)$post['user_bot']>0){
        $mysqli->query("UPDATE cb_competitions SET last_seen_post_id='$postId' WHERE id='$cid'");
        continue;
      }
      if($teamMode){
        $m=$mysqli->query("SELECT team_id FROM cb_team_members WHERE contest_id='$cid' AND user_id='$uid' LIMIT 1");
        if(!$m||$m->num_rows===0){$mysqli->query("UPDATE cb_competitions SET last_seen_post_id='$postId' WHERE id='$cid'");continue;}
        $teamId=(int)$m->fetch_assoc()['team_id'];
      }else{$teamId=0;}

      $raw=trim((string)$post['post_message']);
      $correct=cb_answer_matches($raw,$question['answer_text'])?1:0;
      $escaped=cb_escape(cb_utf8_substr($raw,0,1000));
      $now=(int)$post['post_date'];

      if(!$correct){
        // Keep entrants visible in the ranking even if they have not won a question yet.
        $entrantOk=$mysqli->query("INSERT IGNORE INTO cb_scores (contest_id,user_id,team_id,points,correct_count,first_win_at) VALUES ('$cid','$uid','$teamId',0,0,0)");
        $answerLogOk=$entrantOk && $mysqli->query("INSERT INTO cb_answers (contest_id,question_id,user_id,team_id,answer_text,is_correct,created_at) VALUES ('$cid','$qid','$uid','$teamId','$escaped',0,'$now')");
        if(!$answerLogOk) return false; // Retry without moving the post cursor when persistence fails.
        $mysqli->query("UPDATE cb_competitions SET last_seen_post_id='$postId' WHERE id='$cid'");
        continue;
      }

      // Claim the question atomically. Only the first open -> won update receives points.
      $mysqli->begin_transaction();
      $ok=$mysqli->query("INSERT IGNORE INTO cb_scores (contest_id,user_id,team_id,points,correct_count,first_win_at) VALUES ('$cid','$uid','$teamId',0,0,0)");
      $ok=$ok && $mysqli->query("INSERT INTO cb_answers (contest_id,question_id,user_id,team_id,answer_text,is_correct,created_at) VALUES ('$cid','$qid','$uid','$teamId','$escaped',1,'$now')");
      $claim=$ok ? $mysqli->query("UPDATE cb_questions SET status='won',winner_user_id='$uid',winner_team_id='$teamId',closed_at='$now' WHERE id='$qid' AND status='open'") : false;
      if(!$ok || !$claim){
        $mysqli->rollback();
        return false; // Keep the cursor unchanged so the worker can safely retry.
      }
      if($mysqli->affected_rows!==1){
        // Another request already won; record the matching attempt but never award it.
        $mysqli->query("UPDATE cb_competitions SET last_seen_post_id='$postId' WHERE id='$cid'");
        $mysqli->commit();
        continue;
      }

      $points=(int)$contest['points_per_question'];
      $scoreOk=$mysqli->query("INSERT INTO cb_scores (contest_id,user_id,team_id,points,correct_count,first_win_at) VALUES ('$cid','$uid','$teamId','$points',1,'$now') ON DUPLICATE KEY UPDATE team_id=VALUES(team_id),points=points+VALUES(points),correct_count=correct_count+1,first_win_at=IF(first_win_at=0,VALUES(first_win_at),first_win_at)");
      $transition=max(0,(int)$contest['transition_seconds']);
      $nextAction=$now+$transition;
      $stateOk=$scoreOk && $mysqli->query("UPDATE cb_competitions SET status='transition',next_action_at='$nextAction',question_deadline=0,last_seen_post_id='$postId',updated_at='$now' WHERE id='$cid' AND current_question_id='$qid' AND status='running'");
      if(!$scoreOk || !$stateOk || $mysqli->affected_rows!==1){
        $mysqli->rollback();
        return false;
      }
      if(!$mysqli->commit()) return false;
      cb_post($room,'✅ إجابة صحيحة! '.$post['user_name'].' — +'.$points.' نقطة'.($teamMode?' لفريقه.':''));
      cb_log($cid,'correct_answer',$post['user_name'].' أجاب إجابة صحيحة');
      return false;
    }
    return $q->num_rows>=150;
}
function cb_worker_tick(){
    global $mysqli;
    $settings=cb_settings(); if((int)($settings['bot_enabled']??1)!==1)return;
    $now=time();$q=$mysqli->query("SELECT * FROM cb_competitions WHERE status IN ('scheduled','running','transition') OR (status='completed' AND (payout_done=0 OR final_announcement=0)) ORDER BY id ASC LIMIT 50");if(!$q)return;
    while($c=$q->fetch_assoc()){
      $cid=(int)$c['id'];
      if($c['status']==='completed'){ if((int)$c['payout_done']===0 && (int)$c['updated_at'] <= ($now-10)){$mysqli->query("UPDATE cb_competitions SET updated_at='$now' WHERE id='$cid'");cb_pay_contest($c);}$freshDone=cb_contest($cid);if($freshDone && (int)$freshDone['payout_done']===1 && (int)$freshDone['final_announcement']===0)cb_announce_results($freshDone);continue; }
      if($c['status']==='scheduled'){
        $startAt=(int)$c['starts_at']; $prestartSent=(int)($c['prestart_sent']??0);
        if(!$prestartSent && $startAt>0 && $startAt-$now<=30){
          if($startAt<=$now){$startAt=$now+30;$mysqli->query("UPDATE cb_competitions SET starts_at='$startAt' WHERE id='$cid'");}
          $display=cb_display_name();
          $posted=cb_post_general('📢 المسابقة ستبدأ بعد 30 ثانية، هل أنتم مستعدون؟ — '.$c['title']);
          if($posted){$mysqli->query("UPDATE cb_competitions SET prestart_sent=1,updated_at='$now' WHERE id='$cid' AND prestart_sent=0");cb_log($cid,'prestart_announcement','تم إعلان بدء المسابقة بعد 30 ثانية');}
          continue;
        }
        if($startAt<=$now && $prestartSent){cb_post_general('🏁 انطلقت الآن مسابقة '.$c['title'].'!');cb_log($cid,'contest_started','بدأت المسابقة حسب الموعد');cb_start_question($c);}
        continue;
      }
      if($c['status']==='transition'){
        if((int)$c['next_action_at']<=$now){$fresh=cb_contest($cid);cb_start_question($fresh);}continue;
      }
      $qid=(int)$c['current_question_id'];$qr=$mysqli->query("SELECT * FROM cb_questions WHERE id='$qid' LIMIT 1");if(!$qr||$qr->num_rows===0)continue;$question=$qr->fetch_assoc();
      $backlog=cb_process_answers($c,$question);if($backlog)continue;$fresh=cb_contest($cid);$freshQ=$mysqli->query("SELECT * FROM cb_questions WHERE id='$qid' LIMIT 1");$questionNow=$freshQ?$freshQ->fetch_assoc():[];
      if(($questionNow['status']??'')!=='open')continue;
      $hintAt=(int)$question['started_at']+(int)$question['hint_after_seconds'];
      if($question['hint_text']!=='' && (int)$question['hint_after_seconds']>0 && $hintAt<=$now && $now < (int)$c['question_deadline'] && empty($question['hint_sent_at'])){
        if(cb_post((int)$c['room_id'],'💡 التلميح: '.$question['hint_text'])){$mysqli->query("UPDATE cb_questions SET hint_sent_at='$now' WHERE id='$qid' AND hint_sent_at=0");}
      }
      $deadline=(int)$c['question_deadline'];$rem=(int)$c['reminder_seconds'];
      if($rem>0 && $deadline>0 && $now < $deadline && $now >= ($deadline-$rem) && empty($c['reminder_sent'])){
        $remaining=max(1,$deadline-$now);
        if(cb_post_general('💭 فكّروا يا أعضاء! بقي '.$remaining.' ثانية على انتهاء السؤال.')){$mysqli->query("UPDATE cb_competitions SET reminder_sent=1 WHERE id='$cid' AND reminder_sent=0");}
      }
      if($deadline>0 && $deadline<=$now){
        cb_post((int)$c['room_id'],'⏰ انتهى وقت السؤال. الإجابة الصحيحة: '.$question['answer_text']);
        $fresh=cb_contest($cid);cb_close_question($fresh,$question,'timeout');cb_log($cid,'question_timeout','انتهى وقت السؤال دون إجابة صحيحة');
      }
    }
}
?>
