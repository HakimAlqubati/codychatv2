<?php
if (!defined('BOOM')) { die(); }

if (!function_exists('ccchair_schema_ready')) {
    function ccchair_schema_ready() {
        global $mysqli;
        static $ready = null;
        if ($ready !== null) { return $ready; }
        $ready = false;
        if (!isset($mysqli) || !($mysqli instanceof mysqli)) { return false; }

        $installedVersion = '0';
        $versionQuery = $mysqli->query("SELECT `custom1` FROM `boom_addons` WHERE `addons`='confession_chair' LIMIT 1");
        if ($versionQuery && ($versionRow = $versionQuery->fetch_assoc())) { $installedVersion = (string)$versionRow['custom1']; }
        if (version_compare($installedVersion, '2.2.5', '<')) {
            $settingsTable = $mysqli->query("SHOW TABLES LIKE 'boom_confession_chair_settings'");
            if (!$settingsTable) { return false; }
            if ($settingsTable->num_rows > 0) {
                $columns = array(
                    'frame_file' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'frame_scale' => "SMALLINT NOT NULL DEFAULT 125",
                    'frame_x' => "SMALLINT NOT NULL DEFAULT 0",
                    'frame_y' => "SMALLINT NOT NULL DEFAULT 0",
                    'allow_edit_own' => "TINYINT(1) NOT NULL DEFAULT 1",
                    'delete_own_ranks' => "VARCHAR(500) NOT NULL DEFAULT '[]'",
                    'hero_bg_file' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'hero_bg_color' => "CHAR(7) NOT NULL DEFAULT '#5633A6'",
                    'hero_overlay' => "TINYINT UNSIGNED NOT NULL DEFAULT 68",
                    'default_duration' => "SMALLINT UNSIGNED NOT NULL DEFAULT 180",
                    'max_duration' => "SMALLINT UNSIGNED NOT NULL DEFAULT 10080",
                    'allow_reactions' => "TINYINT(1) NOT NULL DEFAULT 1",
                    'allow_reports' => "TINYINT(1) NOT NULL DEFAULT 1",
                    'allow_skip' => "TINYINT(1) NOT NULL DEFAULT 1",
                    'cooldown_seconds' => "SMALLINT UNSIGNED NOT NULL DEFAULT 12",
                    'announcement_seconds' => "SMALLINT UNSIGNED NOT NULL DEFAULT 10",
                    'announcement_text' => "VARCHAR(500) NOT NULL DEFAULT 'صعد {name} على كرسي الاعتراف — اذهب الآن'",
                    'assign_ranks' => "VARCHAR(500) NOT NULL DEFAULT '[]'",
                    'notify_question' => "TINYINT(1) NOT NULL DEFAULT 1",
                    'notify_answer' => "TINYINT(1) NOT NULL DEFAULT 1"
                );
                foreach ($columns as $column => $definition) {
                    $check = $mysqli->query("SHOW COLUMNS FROM `boom_confession_chair_settings` LIKE '" . $mysqli->real_escape_string($column) . "'");
                    if (!$check) { return false; }
                    if ($check->num_rows === 0 && !$mysqli->query("ALTER TABLE `boom_confession_chair_settings` ADD COLUMN `" . $column . "` " . $definition)) { return false; }
                }
            }

            // The installer is the single source of table definitions; IF NOT EXISTS prevents duplicate tables.
            require_once __DIR__ . '/install.php';

            $questionTable = $mysqli->query("SHOW TABLES LIKE 'boom_confession_chair_questions'");
            if (!$questionTable || $questionTable->num_rows < 1) { return false; }
            $edited = $mysqli->query("SHOW COLUMNS FROM `boom_confession_chair_questions` LIKE 'edited_at'");
            if (!$edited) { return false; }
            if ($edited->num_rows === 0 && !$mysqli->query("ALTER TABLE `boom_confession_chair_questions` ADD COLUMN `edited_at` INT UNSIGNED NOT NULL DEFAULT 0")) { return false; }
            $length = $mysqli->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='boom_confession_chair_questions' AND COLUMN_NAME='question_text' LIMIT 1");
            if ($length && ($row = $length->fetch_assoc()) && (int)$row['CHARACTER_MAXIMUM_LENGTH'] < 1200) {
                if (!$mysqli->query("ALTER TABLE `boom_confession_chair_questions` MODIFY COLUMN `question_text` VARCHAR(1200) NOT NULL")) { return false; }
            }

            $stmt = $mysqli->prepare("UPDATE `boom_addons` SET `custom1`='2.2.5' WHERE `addons`='confession_chair'");
            if (!$stmt) { return false; }
            $updated = $stmt->execute();
            $stmt->close();
            if (!$updated) { return false; }
            if (function_exists('redisUpdateAddons')) { redisUpdateAddons('confession_chair'); }
        }
        $ready = true;
        return true;
    }
}

if (!function_exists('ccchair_settings')) {
    function ccchair_settings() {
        global $mysqli;
        static $cache = null;
        if ($cache !== null) { return $cache; }
        $defaults = array(
            'enabled'=>1,'viewer_ranks'=>'[1,50,70,80,90,100]','question_ranks'=>'[1,50,70,80,90,100]',
            'delete_own_ranks'=>'[]','allow_edit_own'=>1,'active_session_id'=>0,'frame_file'=>'',
            'frame_scale'=>125,'frame_x'=>0,'frame_y'=>0,'hero_bg_file'=>'','hero_bg_color'=>'#5633A6',
            'hero_overlay'=>68,'default_duration'=>180,'max_duration'=>10080,'allow_reactions'=>1,
            'allow_reports'=>1,'allow_skip'=>1,'cooldown_seconds'=>12,'announcement_seconds'=>10,
            'announcement_text'=>'صعد {name} على كرسي الاعتراف — اذهب الآن',
            'assign_ranks'=>'[]','notify_question'=>1,'notify_answer'=>1
        );
        if (!ccchair_schema_ready()) { $cache = $defaults; return $cache; }
        $q = $mysqli->query("SELECT * FROM `boom_confession_chair_settings` WHERE `id`=1 LIMIT 1");
        $cache = ($q && $q->num_rows) ? array_merge($defaults, $q->fetch_assoc()) : $defaults;
        return $cache;
    }
}

if (!function_exists('ccchair_rank_allowed')) {
    function ccchair_rank_allowed($json, $rank) {
        $list = json_decode((string)$json, true);
        if (!is_array($list)) { return false; }
        foreach ($list as $allowed) { if ((int)$allowed === (int)$rank) { return true; } }
        return false;
    }
}
if (!function_exists('ccchair_is_root')) {
    function ccchair_is_root() {
        return (function_exists('canManageAddons') && canManageAddons()) || (function_exists('boomAllow') && boomAllow(100));
    }
}
if (!function_exists('ccchair_manager_row')) {
    function ccchair_manager_row($userId) {
        global $mysqli;
        static $cache = array();
        $userId = (int)$userId;
        if (array_key_exists($userId, $cache)) { return $cache[$userId]; }
        $stmt = $mysqli->prepare("SELECT * FROM `boom_confession_chair_managers` WHERE `user_id`=? LIMIT 1");
        if (!$stmt) { return array(); }
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        $cache[$userId] = $row ?: array();
        return $cache[$userId];
    }
}
if (!function_exists('ccchair_can_manage')) {
    function ccchair_can_manage($capability = '') {
        global $data;
        if (ccchair_is_root()) { return true; }
        if (empty($data['user_id'])) { return false; }
        if ($capability === 'assign') {
            $settings = ccchair_settings();
            if (ccchair_rank_allowed($settings['assign_ranks'] ?? '[]', (int)($data['user_rank'] ?? -1))) { return true; }
        }
        $manager = ccchair_manager_row((int)$data['user_id']);
        if (!$manager) { return false; }
        return $capability === '' ? true : !empty($manager['can_' . $capability]);
    }
}
if (!function_exists('ccchair_can_review_reports')) {
    function ccchair_can_review_reports() {
        return ccchair_is_root() || ccchair_can_manage('moderate') || (function_exists('canManageReport') && canManageReport());
    }
}
if (!function_exists('ccchair_user')) {
    function ccchair_user($userId) {
        global $mysqli;
        $stmt = $mysqli->prepare("SELECT `user_id`,`user_name`,`user_email`,`user_tumb`,`user_rank`,`user_bot`,`user_delete` FROM `boom_users` WHERE `user_id`=? AND `user_delete`=0 LIMIT 1");
        if (!$stmt) { return array(); }
        $userId = (int)$userId;
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return $row ?: array();
    }
}
if (!function_exists('ccchair_avatar')) {
    function ccchair_avatar($tumb) {
        return function_exists('myAvatar') ? myAvatar((string)$tumb) : 'default_images/avatar/default_avatar.png';
    }
}
if (!function_exists('ccchair_safe_asset')) {
    function ccchair_safe_asset($path, $folder) {
        $path = (string)$path;
        $prefix = 'addons/confession_chair/files/' . $folder . '/';
        if (strpos($path, $prefix) !== 0) { return ''; }
        $name = basename($path);
        if (!preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g|webp)\z/i', $name)) { return ''; }
        $full = BOOM_PATH . '/' . $prefix . $name;
        return is_file($full) && !is_link($full) ? $prefix . $name : '';
    }
}
if (!function_exists('ccchair_active_session')) {
    function ccchair_active_session($closeExpired = true) {
        global $mysqli;
        $settings = ccchair_settings();
        $sessionId = (int)$settings['active_session_id'];
        if ($sessionId < 1) { return array(); }
        $stmt = $mysqli->prepare("SELECT * FROM `boom_confession_chair_sessions` WHERE `session_id`=? AND `status`=1 LIMIT 1");
        if (!$stmt) { return array(); }
        $stmt->bind_param('i', $sessionId);
        $stmt->execute();
        $res = $stmt->get_result();
        $session = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        if (!$session) {
            $mysqli->query("UPDATE `boom_confession_chair_settings` SET `active_session_id`=0 WHERE `id`=1");
            return array();
        }
        if ($closeExpired && (int)$session['ends_at'] <= time()) {
            $sid = (int)$session['session_id'];
            $now = time();
            $end = $mysqli->prepare("UPDATE `boom_confession_chair_sessions` SET `status`=3,`ended_at`=? WHERE `session_id`=? AND `status`=1");
            if ($end) { $end->bind_param('ii', $now, $sid); $end->execute(); $end->close(); }
            $mysqli->query("UPDATE `boom_confession_chair_settings` SET `active_session_id`=0 WHERE `id`=1 AND `active_session_id`=" . $sid);
            return array();
        }
        return $session;
    }
}
if (!function_exists('ccchair_can_view_page')) {
    function ccchair_can_view_page($session = null, $settings = null) {
        global $data;
        if ($settings === null) { $settings = ccchair_settings(); }
        if ($session === null) { $session = ccchair_active_session(true); }
        $uid = (int)($data['user_id'] ?? 0);
        $rank = (int)($data['user_rank'] ?? -1);
        $isChair = $session && (int)$session['user_id'] === $uid;
        return (!empty($settings['enabled']) && (ccchair_rank_allowed($settings['viewer_ranks'], $rank) || $isChair)) || ccchair_can_manage('') || ccchair_can_manage('assign') || ccchair_can_review_reports();
    }
}
if (!function_exists('ccchair_unseen')) {
    function ccchair_unseen($sessionId, $userId) {
        global $mysqli;
        $sessionId = (int)$sessionId; $userId = (int)$userId;
        if ($sessionId < 1 || $userId < 1) { return false; }
        $stmt = $mysqli->prepare("SELECT 1 FROM `boom_confession_chair_seen` WHERE `user_id`=? AND `session_id`=? LIMIT 1");
        if (!$stmt) { return false; }
        $stmt->bind_param('ii', $userId, $sessionId);
        $stmt->execute(); $stmt->store_result();
        $unseen = $stmt->num_rows === 0;
        $stmt->close();
        return $unseen;
    }
}
if (!function_exists('ccchair_can_delete_own')) {
    function ccchair_can_delete_own() {
        global $data;
        $settings = ccchair_settings();
        return ccchair_rank_allowed($settings['delete_own_ranks'], (int)($data['user_rank'] ?? 0));
    }
}
if (!function_exists('ccchair_log')) {
    function ccchair_log($action, $targetId = 0, $details = '') {
        global $mysqli, $data;
        $actor = (int)($data['user_id'] ?? 0); $targetId = (int)$targetId;
        $action = substr((string)$action, 0, 60); $details = substr((string)$details, 0, 500); $now = time();
        $stmt = $mysqli->prepare("INSERT INTO `boom_confession_chair_logs` (`actor_id`,`action`,`target_id`,`details`,`created_at`) VALUES (?,?,?,?,?)");
        if ($stmt) { $stmt->bind_param('isisi', $actor, $action, $targetId, $details, $now); $stmt->execute(); $stmt->close(); }
    }
}
if (!function_exists('ccchair_notify')) {
    function ccchair_notify($notifierId, $recipientId, $questionId, $text, $icon) {
        $notifierId = (int)$notifierId;
        $recipientId = (int)$recipientId;
        $questionId = (int)$questionId;
        if ($recipientId < 1 || $notifierId < 1 || $recipientId === $notifierId || $questionId < 1 || !function_exists('boomNotify')) { return false; }
        global $mysqli;
        $safeText = htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeText = $mysqli->real_escape_string($safeText);
        boomNotify('custom', array(
            'hunter'=>$notifierId,
            'target'=>$recipientId,
            'source'=>'confession_chair',
            'sourceid'=>$questionId,
            'custom'=>$safeText,
            'icon'=>($icon === 'reply' ? 'reply' : 'post'),
            'class'=>'ccchair-native-notification',
            'data'=>(string)$questionId
        ));
        return true;
    }
}
if (!function_exists('ccchair_question_row')) {
    function ccchair_question_row($questionId, $userId, $settings) {
        global $mysqli;
        $stmt = $mysqli->prepare("SELECT q.*,s.user_id AS chair_id,cu.user_name AS chair_name,cu.user_tumb AS chair_tumb,cu.user_rank AS chair_rank,u.user_name AS sender_name,u.user_tumb AS sender_tumb,u.user_rank AS sender_rank FROM `boom_confession_chair_questions` q INNER JOIN `boom_confession_chair_sessions` s ON s.session_id=q.session_id LEFT JOIN `boom_users` cu ON cu.user_id=s.user_id LEFT JOIN `boom_users` u ON u.user_id=q.sender_id WHERE q.question_id=? LIMIT 1");
        if (!$stmt) { return array(); }
        $questionId = (int)$questionId;
        $stmt->bind_param('i', $questionId);
        $stmt->execute(); $res = $stmt->get_result(); $q = $res ? $res->fetch_assoc() : array(); $stmt->close();
        if (!$q) { return array(); }
        $rank = (int)($GLOBALS['data']['user_rank'] ?? -1);
        $isRecipient = ((int)$q['sender_id'] === (int)$userId) || ((int)$q['chair_id'] === (int)$userId);
        if (!$isRecipient && !ccchair_can_manage('') && !ccchair_rank_allowed($settings['viewer_ranks'], $rank)) { return array(); }
        $q['sender_name'] = $q['sender_name'] ?: 'عضو';
        $q['sender_avatar'] = ccchair_avatar($q['sender_tumb'] ?: 'default_avatar.png');
        $q['sender_rank_title'] = function_exists('rankTitle') ? rankTitle((int)$q['sender_rank']) : (string)$q['sender_rank'];
        $q['chair_name'] = $q['chair_name'] ?: 'صاحب الكرسي';
        $q['chair_avatar'] = ccchair_avatar($q['chair_tumb'] ?: 'default_avatar.png');
        $q['can_edit'] = ((int)$q['sender_id'] === (int)$userId) && ((int)$q['status'] === 0) && !empty($settings['allow_edit_own']);
        $q['can_delete'] = (((int)$q['sender_id'] === (int)$userId) && ccchair_can_delete_own()) || ccchair_can_manage('moderate') || ccchair_is_root();
        $q['likes'] = array(1=>0,2=>0,3=>0,4=>0); $q['my_reaction'] = 0;
        $q['created_label'] = date('Y-m-d H:i', (int)$q['created_at']);
        $q['answered_label'] = !empty($q['answered_at']) ? date('Y-m-d H:i', (int)$q['answered_at']) : '';
        return $q;
    }
}
if (!function_exists('ccchair_get_state')) {
    function ccchair_get_state($targetQuestionId = 0) {
        global $mysqli, $data;
        if (!ccchair_schema_ready()) { return false; }
        $settings = ccchair_settings();
        $uid = (int)($data['user_id'] ?? 0); $rank = (int)($data['user_rank'] ?? -1);
        $session = ccchair_active_session(true);
        $isChair = $session && (int)$session['user_id'] === $uid;
        $canManage = ccchair_can_manage('');
        $targetQuestion = array();
        if ((int)$targetQuestionId > 0) { $targetQuestion = ccchair_question_row((int)$targetQuestionId, $uid, $settings); }
        $fullPageAccess = ccchair_can_view_page($session, $settings);
        $targetOnly = !$fullPageAccess && !empty($targetQuestion);
        $canView = $fullPageAccess || $targetOnly;
        if (!$canView) { return false; }

        $chair = ($session && !$targetOnly) ? ccchair_user((int)$session['user_id']) : array();
        $questions = array(); $answered = 0; $pending = 0;
        if ($session && !$targetOnly) {
            $sid = (int)$session['session_id'];
            $count = $mysqli->query("SELECT SUM(status=1) AS answered,SUM(status=0) AS pending FROM `boom_confession_chair_questions` WHERE `session_id`={$sid}");
            if ($count && ($counts = $count->fetch_assoc())) { $answered = (int)$counts['answered']; $pending = (int)$counts['pending']; }
            $stmt = $mysqli->prepare("SELECT q.*,s.user_id AS chair_id,cu.user_name AS chair_name,cu.user_tumb AS chair_tumb,cu.user_rank AS chair_rank,u.user_name AS sender_name,u.user_tumb AS sender_tumb,u.user_rank AS sender_rank FROM (SELECT * FROM `boom_confession_chair_questions` WHERE `session_id`=? ORDER BY `created_at` DESC,`question_id` DESC LIMIT 120) q INNER JOIN `boom_confession_chair_sessions` s ON s.session_id=q.session_id LEFT JOIN `boom_users` cu ON cu.user_id=s.user_id LEFT JOIN `boom_users` u ON u.user_id=q.sender_id ORDER BY q.created_at ASC,q.question_id ASC");
            if ($stmt) {
                $stmt->bind_param('i', $sid); $stmt->execute(); $res = $stmt->get_result();
                if ($res) {
                    while ($row = $res->fetch_assoc()) {
                        $row['sender_name'] = $row['sender_name'] ?: 'عضو';
                        $row['sender_avatar'] = ccchair_avatar($row['sender_tumb'] ?: 'default_avatar.png');
                        $row['sender_rank_title'] = function_exists('rankTitle') ? rankTitle((int)$row['sender_rank']) : (string)$row['sender_rank'];
                        $row['chair_name'] = $row['chair_name'] ?: 'صاحب الكرسي';
                        $row['chair_avatar'] = ccchair_avatar($row['chair_tumb'] ?: 'default_avatar.png');
                        $row['can_edit'] = ((int)$row['sender_id'] === $uid) && ((int)$row['status'] === 0) && !empty($settings['allow_edit_own']);
                        $row['can_delete'] = (((int)$row['sender_id'] === $uid) && ccchair_can_delete_own()) || ccchair_can_manage('moderate') || ccchair_is_root();
                        $row['likes'] = array(1=>0,2=>0,3=>0,4=>0); $row['my_reaction'] = 0;
                        $row['created_label'] = date('Y-m-d H:i', (int)$row['created_at']);
                        $row['answered_label'] = !empty($row['answered_at']) ? date('Y-m-d H:i', (int)$row['answered_at']) : '';
                        $questions[] = $row;
                    }
                }
                $stmt->close();
            }
        }
        $targetExists = false;
        if ($targetQuestion) {
            $targetQuestion['is_archived'] = !$session || (int)$targetQuestion['session_id'] !== (int)$session['session_id'];
            if (!empty($targetQuestion['is_archived'])) {
                $targetQuestion['can_edit'] = false;
                $targetQuestion['can_delete'] = ccchair_can_manage('moderate') || ccchair_is_root();
            }
            foreach ($questions as $existing) { if ((int)$existing['question_id'] === (int)$targetQuestion['question_id']) { $targetExists = true; break; } }
            if ($targetOnly) {
                $targetQuestion['is_notification_target'] = 1;
                $targetQuestion['can_edit'] = false;
                $targetQuestion['can_delete'] = false;
                $targetQuestion['likes'] = array(1=>0,2=>0,3=>0,4=>0);
                $targetQuestion['my_reaction'] = 0;
                $questions = array($targetQuestion);
                $targetExists = true;
            }
            elseif (!$targetExists) { $targetQuestion['is_notification_target'] = 1; array_unshift($questions, $targetQuestion); }
            else {
                foreach ($questions as &$existing) { if ((int)$existing['question_id'] === (int)$targetQuestion['question_id']) { $existing['is_notification_target'] = 1; $existing['is_archived'] = !$session || (int)$existing['session_id'] !== (int)$session['session_id']; if (!empty($existing['is_archived'])) { $existing['can_edit'] = false; $existing['can_delete'] = ccchair_can_manage('moderate') || ccchair_is_root(); } } }
                unset($existing);
            }
        }
        if ($questions) {
            $ids = array(); foreach ($questions as $question) { $ids[] = (int)$question['question_id']; }
            $in = implode(',', array_unique($ids)); $me = $uid;
            $likes = $mysqli->query("SELECT `question_id`,`reaction`,COUNT(*) AS total,SUM(`user_id`={$me}) AS mine FROM `boom_confession_chair_likes` WHERE `question_id` IN ({$in}) GROUP BY `question_id`,`reaction`");
            if ($likes) {
                while ($like = $likes->fetch_assoc()) {
                    foreach ($questions as &$question) {
                        if ((int)$question['question_id'] === (int)$like['question_id']) {
                            $kind = (int)$like['reaction'];
                            if (isset($question['likes'][$kind])) { $question['likes'][$kind] = (int)$like['total']; }
                            if ((int)$like['mine'] > 0) { $question['my_reaction'] = $kind; }
                            break;
                        }
                    }
                    unset($question);
                }
            }
        }

        $state = array(
            'enabled'=>(int)$settings['enabled'],'server_now'=>time(),'session'=>($targetOnly ? null : ($session ?: null)),'chair'=>$chair,
            'chair_avatar'=>$chair ? ccchair_avatar($chair['user_tumb']) : '',
            'chair_rank_title'=>$chair && function_exists('rankTitle') ? rankTitle((int)$chair['user_rank']) : '',
            'answered'=>$answered,'pending'=>$pending,'questions'=>$questions,
            'is_chair'=>(bool)$isChair,'can_view'=>true,'target_question_id'=>(int)$targetQuestionId,'target_only'=>(bool)$targetOnly,
            'can_ask'=>!$targetOnly && !empty($settings['enabled']) && !$isChair && ccchair_rank_allowed($settings['question_ranks'], $rank),
            'can_answer'=>!$targetOnly && !empty($settings['enabled']) && (bool)$isChair,
            'can_manage'=>$canManage,'can_assign'=>ccchair_can_manage('assign'),'can_extend'=>ccchair_can_manage('extend'),
            'can_end'=>ccchair_can_manage('end'),'can_moderate'=>ccchair_can_manage('moderate'),
            'can_manage_settings'=>ccchair_can_manage('manage_settings'),'can_manage_managers'=>ccchair_can_manage('manage_managers'),
            'can_view_audit'=>ccchair_is_root() || ccchair_can_manage('manage_settings'),
            'can_review_reports'=>ccchair_can_review_reports(),
            'can_report'=>!$targetOnly && !empty($settings['enabled']) && !empty($settings['allow_reports']),
            'allow_reactions'=>!$targetOnly && !empty($settings['enabled']) && !empty($settings['allow_reactions']),
            'allow_skip'=>!$targetOnly && !empty($settings['enabled']) && !empty($settings['allow_skip']),
            'can_skip'=>!$targetOnly && !empty($settings['enabled']) && !empty($settings['allow_skip']) && ($isChair || ccchair_can_manage('moderate')),
            'frame_file'=>ccchair_safe_asset($settings['frame_file'],'frames'),
            'frame_scale'=>max(70,min(190,(int)$settings['frame_scale'])),'frame_x'=>max(-40,min(40,(int)$settings['frame_x'])),'frame_y'=>max(-40,min(40,(int)$settings['frame_y'])) ,
            'hero_bg_file'=>ccchair_safe_asset($settings['hero_bg_file'],'backgrounds'),
            'hero_bg_color'=>preg_match('/\A#[0-9a-fA-F]{6}\z/',(string)$settings['hero_bg_color']) ? $settings['hero_bg_color'] : '#5633A6',
            'hero_overlay'=>max(0,min(100,(int)$settings['hero_overlay'])),'allow_edit_own'=>(int)$settings['allow_edit_own'],
            'viewer_ranks'=>json_decode($settings['viewer_ranks'],true) ?: array(),
            'question_ranks'=>json_decode($settings['question_ranks'],true) ?: array(),
            'delete_own_ranks'=>json_decode($settings['delete_own_ranks'],true) ?: array(),
            'default_duration'=>max(5,(int)$settings['default_duration']),'max_duration'=>max(5,min(10080,(int)$settings['max_duration'])),
            'cooldown_seconds'=>max(0,min(3600,(int)$settings['cooldown_seconds'])),
            'announcement_seconds'=>max(2,min(120,(int)$settings['announcement_seconds'])),
            'announcement_text'=>(string)$settings['announcement_text'],
            'notify_question'=>(int)$settings['notify_question'],'notify_answer'=>(int)$settings['notify_answer'],
            'assign_ranks'=>json_decode((string)$settings['assign_ranks'],true) ?: array(),
            'is_root'=>ccchair_is_root(),
            'unseen'=>(!$targetOnly && $session && ccchair_unseen((int)$session['session_id'],$uid))
        );
        if ($canManage && ccchair_can_manage('manage_managers')) {
            $state['managers'] = array();
            $m = $mysqli->query("SELECT m.*,u.user_name FROM `boom_confession_chair_managers` m LEFT JOIN `boom_users` u ON u.user_id=m.user_id ORDER BY m.created_at DESC LIMIT 100");
            if ($m) { while ($row=$m->fetch_assoc()) { $row['display_name']=$row['user_name'] ?: ('#'.$row['user_id']); $state['managers'][]=$row; } }
        }
        if ($canManage && function_exists('rankList')) {
            $state['rank_options'] = array();
            foreach (rankList() as $r) {
                $r=(int)$r; if ($r===69 || $r===999) { continue; }
                $state['rank_options'][]=array('rank'=>$r,'title'=>function_exists('rankTitle')?rankTitle($r):(string)$r);
            }
        }
        if (ccchair_is_root() && function_exists('rankList')) {
            $state['assign_rank_options'] = array();
            foreach (rankList() as $r) {
                $r = (int)$r;
                if ($r < 70 || $r > 100 || $r === 69 || $r === 999) { continue; }
                $state['assign_rank_options'][] = array('rank'=>$r,'title'=>function_exists('rankTitle') ? rankTitle($r) : (string)$r);
            }
        }
        if ($state['can_view_audit']) {
            $state['history']=array();
            $h=$mysqli->query("SELECT s.*,u.user_name AS chair_name,a.user_name AS admin_name FROM `boom_confession_chair_sessions` s LEFT JOIN `boom_users` u ON u.user_id=s.user_id LEFT JOIN `boom_users` a ON a.user_id=s.assigned_by ORDER BY s.started_at DESC LIMIT 40");
            if ($h) { while ($row=$h->fetch_assoc()) { $row['chair_name']=$row['chair_name']?:('#'.$row['user_id']); $row['admin_name']=$row['admin_name']?:('#'.$row['assigned_by']); $row['started_label']=date('Y-m-d H:i',(int)$row['started_at']); $row['status_label']=(int)$row['status']===1?'نشطة':((int)$row['status']===3?'انتهت تلقائياً':'منتهية'); $state['history'][]=$row; } }
            $state['logs']=array();
            $l=$mysqli->query("SELECT l.*,u.user_name AS actor_name FROM `boom_confession_chair_logs` l LEFT JOIN `boom_users` u ON u.user_id=l.actor_id ORDER BY l.created_at DESC LIMIT 80");
            if ($l) { while ($row=$l->fetch_assoc()) { $row['actor_name']=$row['actor_name']?:('#'.$row['actor_id']); $row['created_label']=date('Y-m-d H:i',(int)$row['created_at']); $state['logs'][]=$row; } }
        }
        if (ccchair_can_review_reports()) {
            $state['reports']=array();
            $rq=$mysqli->query("SELECT r.report_id,r.report_user,r.report_target,r.report_post,r.report_reason,r.report_date,u.user_name AS reporter_name,q.question_text FROM `boom_report` r INNER JOIN `boom_confession_chair_questions` q ON q.question_id=r.report_post INNER JOIN `boom_confession_chair_sessions` rs ON rs.session_id=q.session_id AND rs.user_id=r.report_target LEFT JOIN `boom_users` u ON u.user_id=r.report_user WHERE r.report_type=6 ORDER BY r.report_date DESC LIMIT 50");
            if ($rq) { while ($row=$rq->fetch_assoc()) { $row['reporter_name']=$row['reporter_name']?:('#'.$row['report_user']); $row['report_date_label']=date('Y-m-d H:i',(int)$row['report_date']); $row['reason_label']=function_exists('renderReport')?renderReport((int)$row['report_reason']):(string)$row['report_reason']; $state['reports'][]=$row; } }
        }
        return $state;
    }
}
if (!function_exists('ccchair_announcement_state')) {
    function ccchair_announcement_state() {
        global $data;
        $settings=ccchair_settings();
        $session=ccchair_active_session(true);
        if (!$session || empty($settings['enabled'])) { return array('active'=>false,'unseen'=>false); }
        if (!ccchair_can_view_page($session,$settings)) { return array('active'=>false,'unseen'=>false); }
        $chair=ccchair_user((int)$session['user_id']);
        $text=trim((string)$settings['announcement_text']);
        if ($text==='') { $text='صعد {name} على كرسي الاعتراف — اذهب الآن'; }
        $rank=(int)($data['user_rank']??0);
        $action=ccchair_rank_allowed($settings['question_ranks'],$rank)?'ادخل الآن واطرح سؤالك':'ادخل الآن وشاهد الجلسة';
        $text=str_replace(array('{name}','{action}'),array((string)($chair['user_name']??'عضو'),$action),$text);
        return array('active'=>true,'unseen'=>ccchair_unseen((int)$session['session_id'],(int)$data['user_id']),'session_id'=>(int)$session['session_id'],'name'=>(string)($chair['user_name']??'عضو'),'message'=>$text,'duration_seconds'=>max(2,min(120,(int)$settings['announcement_seconds'])));
    }
}
?>
