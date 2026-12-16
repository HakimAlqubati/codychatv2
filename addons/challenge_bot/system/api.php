<?php
$load_addons='challenge_bot';
require(dirname(__DIR__,3).'/system/config_addons.php');
require_once __DIR__.'/addons_function.php';
$input=cb_json_input();
$action=trim((string)($input['action']??''));
// Public polling endpoints stay lean; schema migrations run only for management actions.
if(!in_array($action,['public_state','public_leaderboard'],true)){ cb_ensure_schema(); }
function cb_out($ok,$message='',$extra=[]){ cb_json(array_merge(['ok'=>$ok,'message'=>$message],$extra)); }
if($action==='public_state') cb_json(['ok'=>true,'state'=>cb_public_state()]);
if($action==='public_leaderboard'){
    $publicContest=cb_active_contest();
    if(!$publicContest){$q=$mysqli->query("SELECT * FROM cb_competitions WHERE status='completed' ORDER BY completed_at DESC,id DESC LIMIT 1");$publicContest=$q?($q->fetch_assoc()?:[]):[];}
    if(!$publicContest) cb_json(['ok'=>true,'available'=>false,'message'=>'لا توجد مسابقة أو نتائج متاحة حالياً.','leaderboard'=>[]]);
    $cid=(int)$publicContest['id'];
    $publicRows=cb_leaderboard($cid);
    if($publicContest['contest_type']==='individual'){foreach($publicRows as &$pr){unset($pr['user_id'],$pr['first_win_at']);}unset($pr);}else{foreach($publicRows as &$pr){unset($pr['team_id']);foreach($pr['members'] as &$pm){unset($pm['user_id'],$pm['user_tumb']);}unset($pm);}unset($pr);}
    cb_json(['ok'=>true,'available'=>true,'contest'=>['id'=>$cid,'title'=>$publicContest['title'],'contest_type'=>$publicContest['contest_type'],'status'=>$publicContest['status'],'starts_at'=>(int)$publicContest['starts_at'],'timezone'=>$setting['timezone']??'UTC'],'leaderboard'=>$publicRows]);
}
cb_require_operator();
$contestId=(int)($input['contest_id']??0);
$contest=$contestId?cb_contest($contestId):[];
$editable=!$contest || in_array($contest['status'],['draft','scheduled','cancelled'],true);
switch($action){
case 'save_global_settings':
    $display=trim((string)($input['bot_display_name']??'بوت المسابقة الآلي'));
    if($display==='') cb_out(false,'اكتب اسماً للبوت.');
    if(mb_strlen($display,'UTF-8')>100) cb_out(false,'اسم البوت طويل جداً؛ الحد الأقصى 100 حرف.');
    $enabled=isset($input['bot_enabled'])?(int)!!$input['bot_enabled']:1;
    $current=cb_settings();
    if($enabled===0 && (int)($current['bot_enabled']??1)===1){
        $active=cb_active_contest();
        if($active) cb_out(false,'أنه المسابقة النشطة أو ألغِ موعدها قبل تعطيل البوت، حتى لا يتوقف مؤقت أو سؤال في منتصف التنفيذ.');
    }
    $name=cb_escape($display); $now=time();
    if(!$mysqli->query("UPDATE cb_settings SET bot_display_name='$name',bot_enabled='$enabled',updated_at='$now' WHERE id=1")) cb_out(false,'تعذر حفظ إعدادات البوت.');
    if(!cb_update_bot_profile_name($display)) cb_out(false,'حُفظت الإعدادات، لكن تعذر تحديث اسم حساب البوت المستقل. راجع تثبيت الإضافة.');
    cb_log(0,'global_settings_saved','تحديث اسم البوت وحالة التشغيل');
    cb_out(true,'تم حفظ اسم البوت وحالة التشغيل بنجاح.',['bot_display_name'=>$display,'bot_enabled'=>$enabled]);
case 'dashboard':
    $payload=cb_dashboard_payload();
    if($contestId && $contest){
      $payload['selected']=$contest;$dt=$contest['starts_at']?((new DateTime('@'.(int)$contest['starts_at']))->setTimezone(cb_site_timezone())->format('Y-m-d\TH:i')):'';$payload['selected']['starts_at_local']=$dt;
      $q=$mysqli->query("SELECT * FROM cb_questions WHERE contest_id='$contestId' ORDER BY sort_order,id");$payload['questions']=[];if($q){while($r=$q->fetch_assoc())$payload['questions'][]=$r;}
      $payload['rewards']=['individual'=>cb_get_rewards($contestId,'individual'),'team_win'=>cb_get_rewards($contestId,'team_win'),'team_loss'=>cb_get_rewards($contestId,'team_loss')];$payload['teams']=[1=>['id'=>0,'name'=>'الفريق الأول','members'=>[]],2=>['id'=>0,'name'=>'الفريق الثاني','members'=>[]]];$tq=$mysqli->query("SELECT * FROM cb_teams WHERE contest_id='$contestId' ORDER BY team_no");if($tq){while($tr=$tq->fetch_assoc()){$tn=(int)$tr['team_no'];$payload['teams'][$tn]['id']=(int)$tr['id'];$payload['teams'][$tn]['name']=$tr['team_name'];$tid=(int)$tr['id'];$tm=$mysqli->query("SELECT tm.user_id,tm.slot_no,u.user_name FROM cb_team_members tm JOIN boom_users u ON u.user_id=tm.user_id WHERE tm.team_id='$tid' ORDER BY tm.slot_no");if($tm){while($mr=$tm->fetch_assoc())$payload['teams'][$tn]['members'][]=$mr;}}}
      $payload['leaderboard']=cb_leaderboard($contestId);
      $logs=[];$l=$mysqli->query("SELECT * FROM cb_logs WHERE contest_id='$contestId' ORDER BY id DESC LIMIT 100");if($l){while($r=$l->fetch_assoc())$logs[]=$r;}$payload['logs']=$logs;
      $pays=[];$p=$mysqli->query("SELECT p.*,u.user_name FROM cb_payouts p LEFT JOIN boom_users u ON u.user_id=p.user_id WHERE p.contest_id='$contestId' ORDER BY p.id DESC LIMIT 100");if($p){while($r=$p->fetch_assoc())$pays[]=$r;}$payload['payouts']=$pays;
    }
    cb_json($payload);
case 'search_users':
    $term=cb_escape(trim((string)($input['term']??'')));if(mb_strlen($term,'UTF-8')<2)cb_out(true,'',['users'=>[]]);
    $q=$mysqli->query("SELECT user_id,user_name,user_tumb,user_rank FROM boom_users WHERE user_bot=0 AND user_delete=0 AND user_name LIKE '%$term%' ORDER BY user_name ASC LIMIT 20");$users=[];if($q){while($r=$q->fetch_assoc())$users[]=$r;}cb_json(['ok'=>true,'users'=>$users]);
case 'create_competition':
    $title=cb_escape(trim((string)($input['title']??'مسابقة جديدة')));if($title==='')$title='مسابقة جديدة';
    $type=($input['contest_type']??'individual')==='team'?'team':'individual';
    $room=(int)($input['room_id']??0);$announce=(int)($input['announce_room_id']??0);
    if($room>0 && cb_resolve_room_id($room)!==$room)cb_out(false,'غرفة الأسئلة المحددة غير موجودة.');
    if($announce>0 && cb_resolve_room_id($announce)!==$announce)cb_out(false,'غرفة الإعلانات المحددة غير موجودة.');
    if(cb_default_room_id()<=0)cb_out(false,'لا توجد غرفة في الشات لاستخدامها افتراضياً.');
    $answer=max(5,min(3600,(int)($input['answer_seconds']??30)));$transition=max(0,min(300,(int)($input['transition_seconds']??3)));$reminder=max(0,min(max(0,$answer-1),min(600,(int)($input['reminder_seconds']??10))));$points=max(1,min(100000,(int)($input['points_per_question']??10)));$winners=max(1,min(100,(int)($input['winner_count']??10)));
    $now=time();$uid=(int)$data['user_id'];
    if(!$mysqli->query("INSERT INTO cb_competitions (title,contest_type,room_id,announce_room_id,status,answer_seconds,transition_seconds,reminder_seconds,points_per_question,winner_count,created_by,created_at,updated_at) VALUES ('$title','$type','$room','$announce','draft','$answer','$transition','$reminder','$points','$winners','$uid','$now','$now')"))cb_out(false,'تعذر إنشاء المسابقة.');
    $id=(int)$mysqli->insert_id;cb_log($id,'created','إنشاء مسابقة جديدة');cb_out(true,'تم إنشاء المسابقة وحفظها.',['contest_id'=>$id]);
case 'save_competition':
    if(!$contest||!$editable)cb_out(false,'لا يمكن تعديل إعدادات مسابقة بدأت بالفعل.');
    $title=cb_escape(trim((string)($input['title']??$contest['title'])));if($title==='')cb_out(false,'اكتب اسم المسابقة.');
    $room=(int)($input['room_id']??$contest['room_id']);$announce=(int)($input['announce_room_id']??$contest['announce_room_id']);
    if($room>0 && cb_resolve_room_id($room)!==$room)cb_out(false,'غرفة الأسئلة المحددة غير موجودة.');
    if($announce>0 && cb_resolve_room_id($announce)!==$announce)cb_out(false,'غرفة الإعلانات المحددة غير موجودة.');
    $answer=max(5,min(3600,(int)($input['answer_seconds']??$contest['answer_seconds'])));$transition=max(0,min(300,(int)($input['transition_seconds']??$contest['transition_seconds'])));$reminder=max(0,min(max(0,$answer-1),min(600,(int)($input['reminder_seconds']??$contest['reminder_seconds']))));$points=max(1,min(100000,(int)($input['points_per_question']??$contest['points_per_question'])));$winners=max(1,min(100,(int)($input['winner_count']??$contest['winner_count'])));$now=time();$startMode=($input['start_mode']??'now');$startAt=(int)$contest['starts_at'];$status=$contest['status'];
    if($startMode==='scheduled'){$newStart=cb_parse_site_datetime((string)($input['starts_at']??''));if(!$newStart||$newStart<$now+30)cb_out(false,'موعد البداية يجب أن يكون بعد 30 ثانية على الأقل وفق توقيت الشات.');$startAt=$newStart;if($status!=='scheduled')$status='draft';}
    else{$startAt=0;if($status==='scheduled')$status='draft';}
    $mysqli->query("UPDATE cb_competitions SET title='$title',room_id='$room',announce_room_id='$announce',answer_seconds='$answer',transition_seconds='$transition',reminder_seconds='$reminder',points_per_question='$points',winner_count='$winners',starts_at='$startAt',prestart_sent=0,status='$status',updated_at='$now' WHERE id='$contestId'");
    cb_log($contestId,'settings_saved','تم حفظ إعدادات المسابقة');cb_out(true,'تم حفظ إعدادات المسابقة بنجاح.');
case 'save_question':
    if(!$contest||!$editable)cb_out(false,'الأسئلة لا تعدل بعد بدء المسابقة.');$text=cb_escape(trim((string)($input['question_text']??'')));$answer=cb_escape(trim((string)($input['answer_text']??'')));$hint=cb_escape(trim((string)($input['hint_text']??'')));$hintAfter=max(0,min(max(0,(int)$contest['answer_seconds']-1),min(3500,(int)($input['hint_after_seconds']??0))));$order=max(1,(int)($input['sort_order']??1));$qid=(int)($input['question_id']??0);if($text===''||$answer==='')cb_out(false,'السؤال والإجابة إلزاميان.');if($hint==='')$hintAfter=0;$now=time();
    if($qid){$mysqli->query("UPDATE cb_questions SET question_text='$text',answer_text='$answer',hint_text='$hint',hint_after_seconds='$hintAfter',sort_order='$order' WHERE id='$qid' AND contest_id='$contestId' AND status='pending'");}else{$mysqli->query("INSERT INTO cb_questions (contest_id,sort_order,question_text,answer_text,hint_text,hint_after_seconds) VALUES ('$contestId','$order','$text','$answer','$hint','$hintAfter')");$qid=(int)$mysqli->insert_id;}cb_log($contestId,'question_saved','حفظ السؤال رقم '.$order);cb_out(true,'تم حفظ السؤال بنجاح.',['question_id'=>$qid]);
case 'delete_question':
    if(!$contest||!$editable)cb_out(false,'لا يمكن حذف سؤال بعد بدء المسابقة.');$qid=(int)($input['question_id']??0);$mysqli->query("DELETE FROM cb_questions WHERE id='$qid' AND contest_id='$contestId' AND status='pending'");cb_log($contestId,'question_deleted','حذف سؤال '.$qid);cb_out(true,'تم حذف السؤال.');
case 'reorder_questions':
    if(!$contest||!$editable)cb_out(false,'لا يمكن تغيير الترتيب بعد بدء المسابقة.');$ids=$input['question_ids']??[];if(!is_array($ids))cb_out(false,'بيانات الترتيب غير صحيحة.');$order=1;foreach($ids as $id){$id=(int)$id;$mysqli->query("UPDATE cb_questions SET sort_order='$order' WHERE id='$id' AND contest_id='$contestId' AND status='pending'");$order++;}cb_out(true,'تم حفظ ترتيب الأسئلة.');
case 'save_teams':
    if(!$contest||!$editable||$contest['contest_type']!=='team')cb_out(false,'إعداد الفرق متاح لمسابقات الفرق قبل التشغيل فقط.');$teams=$input['teams']??[];if(!is_array($teams)||count($teams)!==2)cb_out(false,'يلزم إعداد فريقين.');$resolved=[];$all=[];
    foreach([1,2] as $n){$t=$teams[$n-1]??[];$name=cb_escape(trim((string)($t['name']??'الفريق '.$n)));if($name==='')cb_out(false,'اكتب اسم الفريقين.');$members=$t['members']??[];if(!is_array($members))$members=[];$members=array_slice(array_values(array_filter(array_map('intval',$members))),0,10);if(count($members)<1)cb_out(false,'اختر عضواً واحداً على الأقل لكل فريق.');foreach($members as $uid){if(isset($all[$uid]))cb_out(false,'لا يمكن تسجيل العضو نفسه في الفريقين.');$all[$uid]=1;$u=$mysqli->query("SELECT user_id,user_name FROM boom_users WHERE user_id='$uid' AND user_bot=0 AND user_delete=0 LIMIT 1");if(!$u||!$u->num_rows)cb_out(false,'أحد أعضاء الفريق غير موجود.');$resolved[$n][$uid]=$u->fetch_assoc();}$resolved[$n]['name']=$name;}
    $mysqli->begin_transaction();$ok=$mysqli->query("DELETE FROM cb_team_members WHERE contest_id='$contestId'") && $mysqli->query("DELETE FROM cb_teams WHERE contest_id='$contestId'");
    foreach([1,2] as $n){if(!$ok)break;$name=$resolved[$n]['name'];$ok=$mysqli->query("INSERT INTO cb_teams (contest_id,team_no,team_name) VALUES ('$contestId','$n','$name')");if(!$ok)break;$tid=(int)$mysqli->insert_id;$slot=1;foreach($resolved[$n] as $uid=>$member){if(!is_int($uid))continue;$uname=cb_escape($member['user_name']);$uid=(int)$uid;if(!$mysqli->query("INSERT INTO cb_team_members (team_id,contest_id,user_id,slot_no,user_name) VALUES ('$tid','$contestId','$uid','$slot','$uname')")){$ok=false;break;}$slot++;}}
    if(!$ok){$mysqli->rollback();cb_out(false,'تعذر حفظ الفريقين. لم يتم تغيير البيانات السابقة.');}$mysqli->commit();cb_log($contestId,'teams_saved','تم حفظ الفريقين وأعضائهما');cb_out(true,'تم حفظ الفريقين بنجاح.');
case 'save_rewards':
    if(!$contest||!$editable)cb_out(false,'لا يمكن تعديل المكافآت بعد بدء المسابقة.');$scope=($input['scope']??'individual');$rows=$input['rows']??[];if(!is_array($rows))cb_out(false,'بيانات المكافآت غير صحيحة.');if($scope==='individual'&&$contest['contest_type']!=='individual')cb_out(false,'هذه ليست مسابقة فردية.');if(in_array($scope,['team_win','team_loss'],true)&&$contest['contest_type']!=='team')cb_out(false,'هذه ليست مسابقة فرق.');if(!in_array($scope,['individual','team_win','team_loss'],true))cb_out(false,'نوع المكافأة غير صحيح.');if($scope==='individual'){foreach($rows as $row){$rank=(int)($row['rank_no']??0);if($rank<1||$rank>20)cb_out(false,'المراكز المدعومة للمكافآت من 1 إلى 20.');}}else{$rows=[array_merge(['rank_no'=>0],$rows[0]??[])];}foreach($rows as $rw){if(((int)($rw['gold_amount']??0)>0 || (int)($rw['ruby_amount']??0)>0) && !useWallet())cb_out(false,'ميزة المحفظة غير مفعلة في CodyChat. فعّل المحفظة أولاً لاستخدام الذهب أو الياقوت.');if((int)($rw['level_amount']??0)>0 && !useLevel())cb_out(false,'نظام المستويات غير مفعل في CodyChat. فعّله أولاً لاستخدام مكافأة المستوى.');}if(!cb_save_rewards($contestId,$scope,$rows))cb_out(false,'تعذر حفظ المكافآت في قاعدة البيانات.');cb_log($contestId,'rewards_saved','حفظ مكافآت '.$scope);cb_out(true,'تم حفظ إعدادات المكافآت بنجاح.');
case 'start_contest':
    if(!$contest||!in_array($contest['status'],['draft','scheduled'],true))cb_out(false,'المسابقة ليست جاهزة للتشغيل.');
    $global=cb_settings();if((int)($global['bot_enabled']??1)!==1)cb_out(false,'البوت معطّل حالياً. فعّله من إعدادات البوت أولاً.');
    if(cb_default_room_id()<=0)cb_out(false,'لا توجد غرفة صالحة لنشر المسابقة.');
    $count=$mysqli->query("SELECT COUNT(*) AS c FROM cb_questions WHERE contest_id='$contestId'");$cr=$count?$count->fetch_assoc():['c'=>0];if((int)$cr['c']<1)cb_out(false,'أضف سؤالاً واحداً على الأقل قبل التشغيل.');
    if($contest['contest_type']==='team'){$t=$mysqli->query("SELECT COUNT(*) AS c FROM cb_teams WHERE contest_id='$contestId'");$tr=$t?$t->fetch_assoc():['c'=>0];if((int)$tr['c']!==2)cb_out(false,'احفظ الفريقين قبل التشغيل.');}
    $now=time();$busy=cb_active_contest();if($busy && (int)$busy['id']!==$contestId)cb_out(false,'توجد مسابقة أخرى مجدولة أو قيد التشغيل. أنهها أولاً.');
    if(($input['start_mode']??'now')==='scheduled'){$start=cb_parse_site_datetime((string)($input['starts_at']??''));if(!$start||$start<$now+30)cb_out(false,'حدد موعداً لا يقل عن 30 ثانية من الآن لإرسال رسالة الاستعداد.');$mysqli->query("UPDATE cb_competitions SET status='scheduled',starts_at='$start',prestart_sent=0,updated_at='$now' WHERE id='$contestId'");cb_log($contestId,'scheduled','تمت جدولة المسابقة');cb_out(true,'تم حفظ موعد البداية. سيظهر العد التنازلي، ويعلن البوت في العام قبلها بـ30 ثانية.');}
    $start=$now+30;$mysqli->query("UPDATE cb_competitions SET status='scheduled',starts_at='$start',prestart_sent=0,updated_at='$now' WHERE id='$contestId'");cb_log($contestId,'immediate_start_queued','تم طلب التشغيل المباشر مع مهلة استعداد 30 ثانية');cb_out(true,'تم تفعيل العد التنازلي. سيعلن البوت في العام أن المسابقة ستبدأ بعد 30 ثانية.');
case 'pause_contest':
    if(!$contest||$contest['status']!=='running')cb_out(false,'لا توجد مسابقة نشطة لإيقافها مؤقتاً.');$remaining=max(0,(int)$contest['question_deadline']-time());$now=time();$mysqli->query("UPDATE cb_competitions SET status='paused',paused_remaining='$remaining',updated_at='$now' WHERE id='$contestId'");cb_log($contestId,'paused','إيقاف مؤقت');cb_out(true,'تم إيقاف المسابقة مؤقتاً.');
case 'resume_contest':
    if(!$contest||$contest['status']!=='paused')cb_out(false,'المسابقة ليست متوقفة مؤقتاً.');$now=time();$deadline=$now+(int)$contest['paused_remaining'];$mysqli->query("UPDATE cb_competitions SET status='running',question_deadline='$deadline',paused_remaining=0,updated_at='$now' WHERE id='$contestId'");cb_log($contestId,'resumed','استئناف المسابقة');cb_out(true,'تم استئناف المسابقة.');
case 'stop_contest':
    if(!$contest||in_array($contest['status'],['completed','cancelled'],true))cb_out(false,'المسابقة منتهية بالفعل.');$now=time();$mysqli->query("UPDATE cb_competitions SET status='cancelled',updated_at='$now' WHERE id='$contestId'");cb_log($contestId,'cancelled','إيقاف وإلغاء المسابقة');cb_out(true,'تم إيقاف المسابقة.');
case 'leaderboard': if(!$contest)cb_out(false,'المسابقة غير موجودة.');cb_json(['ok'=>true,'leaderboard'=>cb_leaderboard($contestId)]);
case 'add_delegate':
    cb_require_owner();$type=($input['lookup_type']??'username');if(!in_array($type,['username','email','ip'],true))cb_out(false,'نوع التعريف غير صحيح.');$matches=cb_delegate_resolve($type,(string)($input['lookup_value']??''));if(count($matches)===0)cb_out(false,'لم يتم العثور على حساب.');if(count($matches)>1)cb_out(false,'بيانات IP تطابق أكثر من حساب. استخدم اسم الحساب أو البريد لتحديد الشخص بدقة.');$u=$matches[0];if((int)$u['user_rank']!==100)cb_out(false,'لا يمكن تفويض الحساب؛ يجب أن تكون رتبته 100 بالضبط.');$uid=(int)$u['user_id'];$now=time();$mysqli->query("INSERT IGNORE INTO cb_delegates (user_id,added_by,added_at) VALUES ('$uid','".(int)$data['user_id']."','$now')");cb_log(0,'delegate_added','إضافة مفوض '.$u['user_name']);cb_out(true,'تم حفظ المفوض بنجاح.');
case 'remove_delegate':
    cb_require_owner();$id=(int)($input['delegate_id']??0);$q=$mysqli->query("SELECT user_id FROM cb_delegates WHERE id='$id'");if($q&&$q->num_rows){$r=$q->fetch_assoc();$mysqli->query("DELETE FROM cb_delegates WHERE id='$id'");cb_log(0,'delegate_removed','إزالة المفوض رقم '.$r['user_id']);}cb_out(true,'تم حذف التفويض.');
case 'delete_individual_leaderboard':
    if(!$contest||$contest['contest_type']!=='individual')cb_out(false,'ليست مسابقة فردية.');if(!in_array($contest['status'],['completed','cancelled'],true)||($contest['status']==='completed' && !(int)$contest['payout_done']))cb_out(false,'يمكن حذف التصنيف بعد انتهاء المسابقة واكتمال معالجة المكافآت فقط.');$mysqli->query("DELETE FROM cb_scores WHERE contest_id='$contestId' AND team_id=0");cb_log($contestId,'individual_leaderboard_deleted','حذف ترتيب الفردي');cb_out(true,'تم حذف ترتيب المتصدرين الفردي.');
case 'delete_team_leaderboard':
    if(!$contest||$contest['contest_type']!=='team')cb_out(false,'ليست مسابقة فرق.');if(!in_array($contest['status'],['completed','cancelled'],true)||($contest['status']==='completed' && !(int)$contest['payout_done']))cb_out(false,'يمكن حذف التصنيف بعد انتهاء المسابقة واكتمال معالجة المكافآت فقط.');$mysqli->query("DELETE FROM cb_scores WHERE contest_id='$contestId' AND team_id>0");cb_log($contestId,'team_leaderboard_deleted','حذف ترتيب الفرق');cb_out(true,'تم حذف ترتيب الفرق.');
case 'delete_answer_logs': if(!$contest)cb_out(false,'المسابقة غير موجودة.');$mysqli->query("DELETE FROM cb_answers WHERE contest_id='$contestId'");cb_log($contestId,'answer_logs_deleted','حذف سجلات الإجابات');cb_out(true,'تم حذف سجلات الإجابات.');
case 'delete_reward_logs': if(!$contest)cb_out(false,'المسابقة غير موجودة.');if($contest['status']!=='cancelled' && !(int)$contest['payout_done'])cb_out(false,'لم تكتمل معالجة المكافآت بعد؛ لا تحذف السجل حتى تكتمل المعالجة.');$mysqli->query("DELETE FROM cb_payouts WHERE contest_id='$contestId'");cb_log($contestId,'reward_logs_deleted','حذف سجلات صرف المكافآت دون عكس الإيداعات');cb_out(true,'تم حذف سجلات المكافآت. لم يتم سحب أي رصيد سبق إيداعه.');
case 'delete_reward_settings': if(!$contest||(!in_array($contest['status'],['draft','scheduled','cancelled'],true) && !($contest['status']==='completed' && (int)$contest['payout_done']===1)))cb_out(false,'لا يمكن حذف إعدادات المكافآت إلا قبل التشغيل أو بعد اكتمال الصرف.');$mysqli->query("DELETE FROM cb_rewards WHERE contest_id='$contestId'");cb_log($contestId,'reward_settings_deleted','حذف إعدادات المكافآت');cb_out(true,'تم حذف إعدادات المكافآت.');
case 'delete_activity_logs': if(!$contest)cb_out(false,'المسابقة غير موجودة.');$mysqli->query("DELETE FROM cb_logs WHERE contest_id='$contestId'");cb_out(true,'تم حذف سجل النشاط.');
case 'delete_contest_data':
    if(!$contest||in_array($contest['status'],['running','transition','scheduled','paused'],true))cb_out(false,'أوقف المسابقة أو أنهها قبل حذف بياناتها.');if($contest['status']==='completed' && !(int)$contest['payout_done'])cb_out(false,'انتظر اكتمال معالجة المكافآت قبل حذف بيانات المسابقة.');$mysqli->query("DELETE FROM cb_answers WHERE contest_id='$contestId'");$mysqli->query("DELETE FROM cb_scores WHERE contest_id='$contestId'");$mysqli->query("DELETE FROM cb_payouts WHERE contest_id='$contestId'");$mysqli->query("DELETE FROM cb_rewards WHERE contest_id='$contestId'");$mysqli->query("DELETE FROM cb_logs WHERE contest_id='$contestId'");$mysqli->query("DELETE FROM cb_questions WHERE contest_id='$contestId'");$mysqli->query("DELETE FROM cb_team_members WHERE contest_id='$contestId'");$mysqli->query("DELETE FROM cb_teams WHERE contest_id='$contestId'");$mysqli->query("DELETE FROM cb_competitions WHERE id='$contestId'");cb_out(true,'تم حذف بيانات المسابقة المحددة بالكامل. لم يتم عكس أي جوائز أودعت سابقاً.');
default: cb_json(['ok'=>false,'message'=>'طلب غير معروف.'],400);
}
?>
