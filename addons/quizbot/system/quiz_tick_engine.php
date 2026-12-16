<?php
if (!function_exists('quizbot_runtime_schema')) {
    function quizbot_runtime_schema(){
        global $mysqli;
        static $ready=false;
        if($ready) return true;
        $sql="CREATE TABLE IF NOT EXISTS `boom_quizbot_runtime` (
          `state_id` TINYINT UNSIGNED NOT NULL,
          `room_id` INT UNSIGNED NOT NULL DEFAULT 0,
          `active` TINYINT(1) NOT NULL DEFAULT 0,
          `mode` TINYINT UNSIGNED NOT NULL DEFAULT 1,
          `started_at` INT UNSIGNED NOT NULL DEFAULT 0,
          `hint_sent` TINYINT(1) NOT NULL DEFAULT 0,
          `last_post_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
          `next_question_at` INT UNSIGNED NOT NULL DEFAULT 0,
          `question` TEXT NOT NULL,
          `answer` TEXT NOT NULL,
          PRIMARY KEY (`state_id`), KEY `room_active` (`room_id`,`active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        if(!$mysqli->query($sql)) return false;
        if(!$mysqli->query("INSERT IGNORE INTO boom_quizbot_runtime (state_id,question,answer) VALUES (1,'','')")) return false;
        $ready=true;
        return true;
    }

    function quizbot_normalize_answer($text){
        $text=html_entity_decode(strip_tags((string)$text),ENT_QUOTES,'UTF-8');
        $text=preg_replace('/\\s+/u',' ',trim($text));
        $text=function_exists('mb_strtolower')?mb_strtolower($text,'UTF-8'):strtolower($text);
        $text=preg_replace('/[\\p{P}\\p{S}]+/u',' ',$text);
        return trim(preg_replace('/\\s+/u',' ',$text));
    }

    function quizbot_read_random_question($quiz){
        $chosen=basename((string)quizFile());
        $isScramble=($chosen===basename((string)$quiz['custom5']));
        $folder=$isScramble?'scramble':'quiz';
        if($chosen==='' || !preg_match('/^[A-Za-z0-9._-]+\\.txt$/',$chosen)) return false;
        $path=__DIR__.'/'.$folder.'/'.$chosen;
        if(!is_file($path) || !is_readable($path)) return false;
        $lines=file($path,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
        if(!is_array($lines)) return false;
        $valid=array();
        foreach($lines as $line){
            $line=trim((string)$line);
            $line=preg_replace('/^\\xEF\\xBB\\xBF/','',$line);
            if($line==='') continue;
            if(!$isScramble){
                // Question-bank rows may contain multiple accepted answers:
                // question * answer * alternative * alternative.
                $parts=array_map('trim',explode('*',$line));
                if(count($parts)<2 || $parts[0]==='') continue;
                $answers=array_values(array_filter(array_slice($parts,1),function($answer){ return $answer!==''; }));
                if(!$answers) continue;
                $valid[]=array('question'=>$parts[0],'answer'=>$answers[0],'answers'=>$answers);
            } else {
                $word=trim($line);
                $valid[]=array('question'=>$word,'answer'=>$word,'answers'=>array($word));
            }
        }
        if(!$valid) return false;
        $item=$valid[array_rand($valid)];
        $question=$isScramble?shuffleIt($item['question']):$item['question'];
        return array('mode'=>$isScramble?2:1,'question'=>$question,'answer'=>$item['answer'],'answers'=>$item['answers']);
    }

    function quizbot_tick($fromCron=false){
        global $mysqli,$data,$lang,$quiz,$winner,$pass;
        if(!quizbot_runtime_schema()) return array('ok'=>false,'message'=>'تعذر تجهيز جدول حالة المسابقة');
        $quiz=quizbot_ensure_defaults();
        if(empty($quiz) || (int)$quiz['custom2']!==1) return array('ok'=>true,'message'=>'المسابقة متوقفة');
        $roomId=(int)$quiz['custom1'];
        $botId=(int)$quiz['bot_id'];
        if($roomId<1 || $botId<1) return array('ok'=>false,'message'=>'حدد غرفة المسابقة وحساب البوت');
        if(!$fromCron && isset($data['user_roomid']) && (int)$data['user_roomid']!==$roomId) return array('ok'=>true,'message'=>'ليس روم المسابقة');
        $roomCheck=$mysqli->query("SELECT room_id FROM boom_rooms WHERE room_id={$roomId} LIMIT 1");
        if(!$roomCheck || !$roomCheck->num_rows) return array('ok'=>false,'message'=>'غرفة المسابقة المحددة غير موجودة');

        $lockName='quizbot_tick_'.substr(sha1((defined('BOOM_DNAME')?BOOM_DNAME:'codychat')),0,24);
        $lockEsc=$mysqli->real_escape_string($lockName);
        $lock=$mysqli->query("SELECT GET_LOCK('{$lockEsc}',0) AS acquired");
        $lockRow=$lock?$lock->fetch_assoc():array('acquired'=>0);
        if((int)($lockRow['acquired']??0)!==1) return array('ok'=>true,'message'=>'مهمة المسابقة تعمل بالفعل');

        try {
            $now=time();
            $stateQuery=$mysqli->query("SELECT * FROM boom_quizbot_runtime WHERE state_id=1 LIMIT 1 FOR UPDATE");
            if(!$stateQuery || !$stateQuery->num_rows) return array('ok'=>false,'message'=>'تعذر قراءة حالة المسابقة');
            $state=$stateQuery->fetch_assoc();
            if((int)$state['room_id']!==$roomId && (int)$state['active']===1){
                $mysqli->query("UPDATE boom_quizbot_runtime SET active=0,room_id={$roomId},next_question_at=0 WHERE state_id=1");
                $state['active']=0; $state['room_id']=$roomId; $state['next_question_at']=0;
            }

            if((int)$state['active']!==1){
                if((int)$state['next_question_at']>$now) return array('ok'=>true,'message'=>'الفاصل بين الجولات');
                if(!playerOn($roomId)) return array('ok'=>true,'message'=>'بانتظار عضو نشط في غرفة المسابقة');
                $item=quizbot_read_random_question($quiz);
                if(!$item) return array('ok'=>false,'message'=>'ملف الأسئلة المحدد فارغ أو غير صالح');
                $maxQ=$mysqli->query("SELECT COALESCE(MAX(post_id),0) AS max_id FROM boom_chat WHERE post_roomid={$roomId}");
                $maxRow=$maxQ?$maxQ->fetch_assoc():array('max_id'=>0);
                $lastId=(int)$maxRow['max_id'];
                $qEsc=$mysqli->real_escape_string($item['question']);
                $acceptedJson=json_encode($item['answers'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                $upd=$mysqli->prepare("UPDATE boom_addons SET custom6=?,custom7=? WHERE addons='quizbot'");
                if(!$upd) return array('ok'=>false,'message'=>'تعذر حفظ السؤال الحالي');
                $upd->bind_param('ss',$item['question'],$item['answer']);
                $saved=$upd->execute(); $upd->close();
                if(!$saved) return array('ok'=>false,'message'=>'تعذر حفظ السؤال الحالي');
                if(function_exists('redisUpdateAddons')) redisUpdateAddons('quizbot');
                $quiz['custom6']=$item['question']; $quiz['custom7']=$item['answer'];
                $mode=(int)$item['mode']; $started=$now;
                $stmt=$mysqli->prepare("UPDATE boom_quizbot_runtime SET room_id=?,active=1,mode=?,started_at=?,hint_sent=0,last_post_id=?,next_question_at=0,question=?,answer=? WHERE state_id=1");
                if(!$stmt) return array('ok'=>false,'message'=>'تعذر بدء الجولة');
                $stmt->bind_param('iiiiss',$roomId,$mode,$started,$lastId,$item['question'],$acceptedJson);
                $ok=$stmt->execute(); $stmt->close();
                if(!$ok) return array('ok'=>false,'message'=>'تعذر حفظ حالة الجولة');
                if($mode===2) postScramble(); else postQuestion();
                // Move the answer cursor beyond the published question. Messages
                // sent before the question appeared cannot win the new round.
                $posted=$mysqli->query("SELECT COALESCE(MAX(post_id),{$lastId}) AS max_id FROM boom_chat WHERE post_roomid={$roomId} AND user_id={$botId} AND post_id>{$lastId}");
                if($posted && $posted->num_rows){
                    $postedRow=$posted->fetch_assoc();
                    $cursor=(int)$postedRow['max_id'];
                    $mysqli->query("UPDATE boom_quizbot_runtime SET last_post_id={$cursor} WHERE state_id=1");
                }
                return array('ok'=>true,'message'=>'تم نشر سؤال جديد');
            }

            $started=(int)$state['started_at'];
            $lastId=(int)$state['last_post_id'];
            $answerData=json_decode((string)$state['answer'],true);
            if(!is_array($answerData) || !$answerData){ $answerData=array_map('trim',explode('*',(string)$state['answer'])); }
            $answerData=array_values(array_filter(array_map('strval',$answerData),function($value){ return trim($value)!==''; }));
            if(!$answerData){ $answerData=array((string)$state['answer']); }
            $displayAnswer=(string)($answerData[0]??'');
            $safeRoom=(int)$roomId;
            $posts=$mysqli->query("SELECT post_id,user_id,post_message FROM boom_chat WHERE post_roomid={$safeRoom} AND post_id>{$lastId} AND user_id<>{$botId} AND post_message IS NOT NULL ORDER BY post_id ASC LIMIT 200");
            $maxSeen=$lastId;
            if($posts){
                while($candidate=$posts->fetch_assoc()){
                    $postId=(int)$candidate['post_id'];
                    if($postId>$maxSeen) $maxSeen=$postId;
                    $candidateAnswer=quizbot_normalize_answer($candidate['post_message']);
                    $isCorrect=false;
                    foreach($answerData as $acceptedAnswer){
                        if($candidateAnswer===quizbot_normalize_answer($acceptedAnswer)){ $isCorrect=true; break; }
                    }
                    if($isCorrect){
                        $winner=userDetails((int)$candidate['user_id']);
                        if(!empty($winner)){
                            $pass=max(0,min(10,(int)floor(($now-$started)/5.25)));
                            $quiz['custom7']=$displayAnswer;
                            postWinner();
                            $next=$now+8;
                            $mysqli->query("UPDATE boom_quizbot_runtime SET active=0,hint_sent=0,last_post_id={$postId},next_question_at={$next} WHERE state_id=1");
                            return array('ok'=>true,'message'=>'تم تحديد الفائز');
                        }
                    }
                }
            }
            if($maxSeen>$lastId){ $mysqli->query("UPDATE boom_quizbot_runtime SET last_post_id={$maxSeen} WHERE state_id=1"); }

            $elapsed=$now-$started;
            if($elapsed>=60){
                $quiz['custom7']=$displayAnswer;
                postFail();
                $next=$now+8;
                $mysqli->query("UPDATE boom_quizbot_runtime SET active=0,hint_sent=0,next_question_at={$next} WHERE state_id=1");
                return array('ok'=>true,'message'=>'انتهى وقت السؤال');
            }
            if($elapsed>=30 && !(int)$state['hint_sent']){
                $quiz['custom7']=$displayAnswer;
                postHint();
                $mysqli->query("UPDATE boom_quizbot_runtime SET hint_sent=1 WHERE state_id=1");
                return array('ok'=>true,'message'=>'تم نشر التلميح');
            }
            return array('ok'=>true,'message'=>'الجولة نشطة');
        } finally {
            $mysqli->query("SELECT RELEASE_LOCK('{$lockEsc}')");
        }
    }
}
?>