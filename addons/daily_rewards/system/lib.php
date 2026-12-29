<?php
if(!defined('BOOM')){ die(); }

function drDefaultConfig(){
    return array(
        'general' => array(
            'enabled' => 1,
            'allow_guests' => 0,
            'min_rank' => 1,
        ),
        'rewards' => array(
            'days' => array(
                array('gold' => 5000, 'ruby' => 0, 'levels' => 5),
                array('gold' => 9500, 'ruby' => 0, 'levels' => 0),
                array('gold' => 5000, 'ruby' => 0, 'levels' => 5),
                array('gold' => 10000, 'ruby' => 0, 'levels' => 0),
                array('gold' => 6000, 'ruby' => 0, 'levels' => 6),
                array('gold' => 8000, 'ruby' => 0, 'levels' => 7),
                array('gold' => 12000, 'ruby' => 0, 'levels' => 10),
            ),
            'weekly' => array('gold' => 15000, 'ruby' => 2000, 'levels' => 15),
        ),
        'tasks' => array(
            array('key' => 'presence_minutes', 'title' => 'التواجد في الشات', 'description' => 'اقضِ 50 دقيقة متواجداً في الشات', 'target' => 50, 'enabled' => 1, 'unit' => 'دقيقة', 'icon' => 'fa-regular fa-clock', 'tone' => 'indigo', 'action' => 0),
            array('key' => 'gold_sent', 'title' => 'إرسال الذهب', 'description' => 'أرسل 1,000 من الذهب إلى أي عضو', 'target' => 1000, 'enabled' => 1, 'unit' => 'ذهب', 'icon' => 'fa-solid fa-coins', 'tone' => 'amber', 'action' => 0),
            array('key' => 'gift_sent', 'title' => 'إرسال هدية', 'description' => 'أرسل 1 هدية إلى أي عضو في الشات', 'target' => 1, 'enabled' => 1, 'unit' => 'هدية', 'icon' => 'fa-solid fa-gift', 'tone' => 'rose', 'action' => 0),
            array('key' => 'news_comment', 'title' => 'التعليق على الأخبار', 'description' => 'اكتب 1 تعليق على الأخبار', 'target' => 1, 'enabled' => 1, 'unit' => 'تعليق', 'icon' => 'fa-regular fa-comment-dots', 'tone' => 'cyan', 'action' => 1),
            array('key' => 'news_like', 'title' => 'التفاعل مع الأخبار', 'description' => 'تفاعل مع 1 خبر', 'target' => 1, 'enabled' => 1, 'unit' => 'تفاعل', 'icon' => 'fa-regular fa-thumbs-up', 'tone' => 'emerald', 'action' => 1),
        ),
        'menu' => array(
            'enabled' => 1,
            'title' => 'المكافآت اليومية',
            'icon' => 'gift',
            'position' => 'after_leaderboard',
            'reminder_enabled' => 1,
        ),
    );
}

function drGetConfig(){
    global $mysqli;
    $defaults = drDefaultConfig();
    $res = $mysqli->query("SELECT config_json FROM boom_dr_settings WHERE id = 1 LIMIT 1");
    if($res && $res->num_rows > 0){
        $row = $res->fetch_assoc();
        $saved = json_decode($row['config_json'], true);
        if(is_array($saved)){
            $defaults = array_replace_recursive($defaults, $saved);
        }
    }
    // Migrate the old virtual "categories" placement to a standalone native entry directly below CodyChat's category/leaderboard item.
    $validMenuPositions = array('after_rooms', 'after_wall', 'after_news', 'after_games', 'after_apps', 'after_tools', 'after_store', 'after_leaderboard', 'bottom');
    if(!isset($defaults['menu']['position']) || !in_array($defaults['menu']['position'], $validMenuPositions, true)){
        $defaults['menu']['position'] = 'after_leaderboard';
    }
    return $defaults;
}

function drSaveConfig($config){
    global $mysqli;
    $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if($json === false){ return false; }
    $json = escape($json);
    $ok = $mysqli->query("INSERT INTO boom_dr_settings (id, config_json) VALUES (1, '$json') ON DUPLICATE KEY UPDATE config_json = VALUES(config_json)");
    return (bool)$ok;
}

function drUserAllowed($config = null){
    global $data, $mysqli;
    if($config === null){ $config = drGetConfig(); }
    if(empty($config['general']['enabled'])){ return false; }
    if(empty($data) || !is_array($data)){ return false; }
    if(function_exists('isGuest') && isGuest($data)){ return false; }
    if(empty($data['user_id']) || (int)$data['user_id'] < 1){ return false; }

    // Always read this addon's own native access rank. The global $addons value
    // may refer to a different addon while CodyChat iterates through loadAddonsJs().
    $accessResult = $mysqli->query("SELECT addons_access FROM boom_addons WHERE addons = 'daily_rewards' LIMIT 1");
    if(!$accessResult || $accessResult->num_rows < 1){ return false; }
    $addonAccess = (int)$accessResult->fetch_assoc()['addons_access'];
    if(function_exists('boomAllow') && !boomAllow($addonAccess)){ return false; }

    $minRank = isset($config['general']['min_rank']) ? (int)$config['general']['min_rank'] : 1;
    if(!isset($data['user_rank']) || (int)$data['user_rank'] < $minRank){ return false; }
    return true;
}

function drToday(){
    return date('Y-m-d');
}

function drWeekStart($date = null){
    if($date === null){ $date = drToday(); }
    $stamp = strtotime($date);
    $dow = (int)date('w', $stamp);
    return date('Y-m-d', strtotime('-' . $dow . ' days', $stamp));
}

function drIncrementProgress($uid, $date, $metric, $amount){
    global $mysqli;
    $uid = (int)$uid;
    $amount = (int)$amount;
    if($uid < 1 || $amount < 1){ return false; }
    $metric = escape($metric);
    $date = escape($date);
    $now = time();
    return $mysqli->query("INSERT INTO boom_dr_progress (uid, day_date, metric, amount, last_update) VALUES ('$uid', '$date', '$metric', '$amount', '$now') ON DUPLICATE KEY UPDATE amount = amount + VALUES(amount), last_update = VALUES(last_update)");
}

function drRewardTrack($metric, $amount = 1, $reference = 0){
    global $data;
    if(empty($data) || empty($data['user_id'])){ return false; }
    $config = drGetConfig();
    if(!drUserAllowed($config)){ return false; }
    $allowed = array('gold_sent', 'gift_sent', 'news_comment', 'news_like');
    if(!in_array($metric, $allowed, true)){ return false; }
    return drIncrementProgress((int)$data['user_id'], drToday(), $metric, (int)$amount);
}

function drTaskProgress($uid, $date){
    global $mysqli;
    $out = array();
    $uid = (int)$uid;
    $date = escape($date);
    $res = $mysqli->query("SELECT metric, amount FROM boom_dr_progress WHERE uid = '$uid' AND day_date = '$date'");
    if($res){
        while($row = $res->fetch_assoc()){
            $out[$row['metric']] = (int)$row['amount'];
        }
    }
    return $out;
}

function drNativeRewards($reward){
    $gold = isset($reward['gold']) ? max(0, (int)$reward['gold']) : 0;
    $ruby = isset($reward['ruby']) ? max(0, (int)$reward['ruby']) : 0;
    $levels = isset($reward['levels']) ? max(0, (int)$reward['levels']) : 0;
    if(!useWallet()){
        $gold = 0;
        $ruby = 0;
    }
    if(!useLevel()){
        $levels = 0;
    }
    return array('gold' => $gold, 'ruby' => $ruby, 'levels' => $levels);
}

function drGetState(){
    global $mysqli, $data;
    $config = drGetConfig();
    if(!drUserAllowed($config)){ return false; }

    $uid = (int)$data['user_id'];
    $today = drToday();
    $weekStart = drWeekStart($today);
    $dayIndex = (int)date('w');
    $dayNames = array('الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت');
    $progress = drTaskProgress($uid, $today);
    $activeTasks = array();
    $allDone = true;
    foreach($config['tasks'] as $task){
        if(empty($task['enabled'])){ continue; }
        $target = max(1, (int)$task['target']);
        $current = isset($progress[$task['key']]) ? (int)$progress[$task['key']] : 0;
        $done = $current >= $target;
        if(!$done){ $allDone = false; }
        $activeTasks[] = array(
            'key' => $task['key'],
            'title' => $task['title'],
            'description' => $task['description'],
            'target' => $target,
            'current' => $current,
            'done' => $done,
            'unit' => $task['unit'],
            'icon' => $task['icon'],
            'tone' => $task['tone'],
            'action' => !empty($task['action']) ? 1 : 0,
        );
    }

    $days = array();
    $completedDays = 0;
    $missedDays = 0;
    for($i = 0; $i < 7; $i++){
        $date = date('Y-m-d', strtotime($weekStart . ' +' . $i . ' days'));
        $isClaimed = false;
        $safeDate = escape($date);
        $row = $mysqli->query("SELECT daily_claimed FROM boom_dr_days WHERE uid = '$uid' AND day_date = '$safeDate' LIMIT 1");
        if($row && $row->num_rows > 0){
            $dayRow = $row->fetch_assoc();
            $isClaimed = ((int)$dayRow['daily_claimed'] === 1);
        }
        if($isClaimed){ $completedDays++; }
        if(!$isClaimed && $date < $today){ $missedDays++; }
        if($isClaimed){
            $status = 'completed';
        }
        elseif($date < $today){
            $status = 'missed';
        }
        elseif($date > $today){
            $status = 'locked';
        }
        else{
            $status = ($allDone && count($activeTasks) > 0) ? 'ready' : 'today';
        }
        $configuredReward = isset($config['rewards']['days'][$i]) ? $config['rewards']['days'][$i] : array();
        $reward = drNativeRewards($configuredReward);
        $days[] = array(
            'index' => $i,
            'name' => $dayNames[$i],
            'date' => date('d/m', strtotime($date)),
            'iso_date' => $date,
            'status' => $status,
            'gold' => $reward['gold'],
            'ruby' => $reward['ruby'],
            'levels' => $reward['levels'],
        );
    }

    $weeklyClaimed = false;
    $weeklyRes = $mysqli->query("SELECT claimed FROM boom_dr_week_claims WHERE uid = '$uid' AND week_start = '" . escape($weekStart) . "' LIMIT 1");
    if($weeklyRes && $weeklyRes->num_rows > 0){
        $weeklyClaimed = ((int)$weeklyRes->fetch_assoc()['claimed'] === 1);
    }
    $todayClaimed = ($days[$dayIndex]['status'] === 'completed');
    $weeklyReward = drNativeRewards($config['rewards']['weekly']);

    return array(
        'date' => $today,
        'week_start' => $weekStart,
        'day_index' => $dayIndex,
        'days' => $days,
        'tasks' => $activeTasks,
        'completed_days' => $completedDays,
        'daily_claimed' => $todayClaimed,
        'daily_ready' => (count($activeTasks) > 0 && $allDone && !$todayClaimed),
        'weekly_claimed' => $weeklyClaimed,
        'weekly_unlocked' => ($completedDays === 7 && $missedDays === 0),
        'weekly_missed_days' => $missedDays,
        'weekly_reward' => $weeklyReward,
        'daily_seconds' => max(0, strtotime('tomorrow') - time()),
        'weekly_seconds' => max(0, strtotime($weekStart . ' +7 days') - time()),
        'wallet_active' => useWallet() ? 1 : 0,
        'level_active' => useLevel() ? 1 : 0,
        'tasks_total' => count($activeTasks),
        'tasks_done' => count(array_filter($activeTasks, function($task){ return !empty($task['done']); })),
    );
}

function drClaimReward($type){
    global $mysqli, $data;
    $config = drGetConfig();
    if(!drUserAllowed($config)){ return array('ok' => 0, 'message' => 'المكافآت غير متاحة لهذا الحساب.'); }
    $uid = (int)$data['user_id'];
    $today = drToday();
    $weekStart = drWeekStart($today);
    $dayIndex = (int)date('w');
    $now = time();

    if($type !== 'daily' && $type !== 'weekly'){
        return array('ok' => 0, 'message' => 'طلب غير صالح.');
    }
    $rawReward = ($type === 'daily')
        ? (isset($config['rewards']['days'][$dayIndex]) ? $config['rewards']['days'][$dayIndex] : array())
        : $config['rewards']['weekly'];
    $reward = drNativeRewards($rawReward);

    // Serialize claims per member so two simultaneous requests cannot pay twice.
    $mysqli->begin_transaction();
    $userLock = $mysqli->query("SELECT user_id, user_gold, user_ruby, user_level FROM boom_users WHERE user_id = '$uid' FOR UPDATE");
    if(!$userLock || $userLock->num_rows < 1){
        $mysqli->rollback();
        return array('ok' => 0, 'message' => 'تعذر التحقق من حسابك.');
    }

    // Keep balances inside CodyChat's native signed INT columns.
    $lockedUser = $userLock->fetch_assoc();
    $intMax = 2147483647;
    $reward['gold'] = min((int)$reward['gold'], max(0, $intMax - (int)$lockedUser['user_gold']));
    $reward['ruby'] = min((int)$reward['ruby'], max(0, $intMax - (int)$lockedUser['user_ruby']));
    $reward['levels'] = min((int)$reward['levels'], max(0, $intMax - (int)$lockedUser['user_level']));

    // Re-check all eligibility after obtaining the member lock.
    $state = drGetState();
    if(!$state){
        $mysqli->rollback();
        return array('ok' => 0, 'message' => 'المكافآت غير متاحة لهذا الحساب.');
    }

    if($type === 'daily'){
        if(empty($state['daily_ready'])){
            $mysqli->rollback();
            return array('ok' => 0, 'message' => 'أكمل جميع مهام اليوم أولاً، أو أنك استلمت جائزتك بالفعل.');
        }
        $safeWeek = escape($weekStart);
        $safeToday = escape($today);
        $mysqli->query("INSERT IGNORE INTO boom_dr_days (uid, week_start, day_date, day_index, daily_claimed, claim_time) VALUES ('$uid', '$safeWeek', '$safeToday', '$dayIndex', 0, 0)");
        $update = $mysqli->query("UPDATE boom_dr_days SET daily_claimed = 1, claim_time = '$now' WHERE uid = '$uid' AND day_date = '$safeToday' AND daily_claimed = 0");
        if(!$update || $mysqli->affected_rows !== 1){
            $mysqli->rollback();
            return array('ok' => 0, 'message' => 'تم استلام جائزة اليوم مسبقاً.');
        }
    }
    else{
        if(!empty($state['weekly_missed_days'])){
            $mysqli->rollback();
            return array('ok' => 0, 'message' => 'فاتك يوم واحد على الأقل؛ لا تستحق الجائزة الكبرى لهذا الأسبوع.');
        }
        if(empty($state['weekly_unlocked']) || !empty($state['weekly_claimed'])){
            $mysqli->rollback();
            return array('ok' => 0, 'message' => 'أكمل مهام كل يوم واستلم مكافأته في الأيام السبعة أولاً.');
        }
        $safeWeek = escape($weekStart);
        $check = $mysqli->query("SELECT day_date FROM boom_dr_days WHERE uid = '$uid' AND week_start = '$safeWeek' AND daily_claimed = 1 FOR UPDATE");
        $completed = $check ? (int)$check->num_rows : 0;
        if($completed !== 7){
            $mysqli->rollback();
            return array('ok' => 0, 'message' => 'لم يتم تسجيل استلام مكافآت الأيام السبعة كاملة لهذا الأسبوع.');
        }
        $mysqli->query("INSERT IGNORE INTO boom_dr_week_claims (uid, week_start, claimed, claim_time) VALUES ('$uid', '$safeWeek', 0, 0)");
        $update = $mysqli->query("UPDATE boom_dr_week_claims SET claimed = 1, claim_time = '$now' WHERE uid = '$uid' AND week_start = '$safeWeek' AND claimed = 0");
        if(!$update || $mysqli->affected_rows !== 1){
            $mysqli->rollback();
            return array('ok' => 0, 'message' => 'تم استلام الجائزة الكبرى مسبقاً.');
        }
    }

    $gold = (int)$reward['gold'];
    $ruby = (int)$reward['ruby'];
    $levels = (int)$reward['levels'];
    $userUpdate = $mysqli->query("UPDATE boom_users SET user_gold = user_gold + '$gold', user_ruby = user_ruby + '$ruby', user_level = user_level + '$levels' WHERE user_id = '$uid'");
    if(!$userUpdate){
        $mysqli->rollback();
        return array('ok' => 0, 'message' => 'تعذر إضافة المكافأة إلى حسابك.');
    }
    $claimType = ($type === 'daily') ? 'daily' : 'weekly';
    $safeType = escape($claimType);
    $safeDate = ($type === 'daily') ? "'" . escape($today) . "'" : 'NULL';
    $log = $mysqli->query("INSERT INTO boom_dr_claim_log (uid, week_start, day_date, claim_type, gold_amount, ruby_amount, level_amount, created_at) VALUES ('$uid', '" . escape($weekStart) . "', $safeDate, '$safeType', '$gold', '$ruby', '$levels', '$now')");
    if(!$log){
        $mysqli->rollback();
        return array('ok' => 0, 'message' => 'تعذر حفظ سجل المطالبة. لم يتم اعتماد المكافأة.');
    }
    if(!$mysqli->commit()){
        $mysqli->rollback();
        return array('ok' => 0, 'message' => 'تعذر اعتماد عملية المكافأة.');
    }

    if(function_exists('redisUpdateUser')){ redisUpdateUser($uid); }
    if($levels > 0 && function_exists('boomNotify')){
        if(function_exists('clearNotifyAction')){ clearNotifyAction($uid, 'level'); }
        $newUser = userDetails($uid);
        $newLevel = isset($newUser['user_level']) ? (int)$newUser['user_level'] : 0;
        boomNotify('level', array('target' => $uid, 'source' => 'level', 'icon' => 'level', 'custom' => $newLevel));
    }
    return array('ok' => 1, 'message' => ($type === 'daily') ? 'تم استلام جائزة اليوم بنجاح!' : 'تهانينا! تم استلام الجائزة الكبرى الأسبوعية.', 'reward' => $reward);
}

function drHeartbeat(){
    global $mysqli, $data;
    $config = drGetConfig();
    if(!drUserAllowed($config) || (function_exists('isGuest') && isGuest($data))){ return false; }
    $uid = (int)$data['user_id'];
    $today = drToday();
    $now = time();
    $lastAction = isset($data['last_action']) ? (int)$data['last_action'] : 0;
    if($lastAction > 0 && ($now - $lastAction) > 120){
        $mysqli->query("INSERT INTO boom_dr_heartbeat (uid, day_date, last_ping) VALUES ('$uid', '" . escape($today) . "', '$now') ON DUPLICATE KEY UPDATE day_date = VALUES(day_date), last_ping = VALUES(last_ping)");
        return false;
    }
    $mysqli->begin_transaction();
    $safeToday = escape($today);
    $mysqli->query("INSERT IGNORE INTO boom_dr_heartbeat (uid, day_date, last_ping) VALUES ('$uid', '$safeToday', '$now')");
    $res = $mysqli->query("SELECT day_date, last_ping FROM boom_dr_heartbeat WHERE uid = '$uid' FOR UPDATE");
    $delta = 0;
    if($res && $res->num_rows > 0){
        $row = $res->fetch_assoc();
        if($row['day_date'] === $today){
            $elapsed = $now - (int)$row['last_ping'];
            if($elapsed >= 50 && $elapsed <= 95){ $delta = 1; }
        }
        $mysqli->query("UPDATE boom_dr_heartbeat SET day_date = '$safeToday', last_ping = '$now' WHERE uid = '$uid'");
    }
    if($delta > 0){
        drIncrementProgress($uid, $today, 'presence_minutes', $delta);
    }
    $mysqli->commit();
    return ($delta > 0);
}

function drFormatNumber($value){
    return number_format((int)$value, 0, '.', ',');
}
?>
