<?php
$load_addons = 'confession_chair';
require dirname(__DIR__, 3) . '/system/config_addons.php';
header('Content-Type: application/json; charset=utf-8');

function ccChairActionFail($message) { ccChairJson(false, $message); }
function ccChairActionBool($value) { return !empty($value) ? 1 : 0; }
function ccChairSessionRequired() {
    $session = ccChairActiveSession();
    if (empty($session)) ccChairActionFail('لا توجد جلسة كرسي اعتراف نشطة حالياً.');
    return $session;
}
function ccChairSaveTab($tab, $incoming) {
    global $data, $mysqli;
    if ((int)$data['user_rank'] !== 100) ccChairActionFail('إدارة إعدادات الإضافة متاحة لمالك الشات فقط.');
    if (!is_array($incoming)) ccChairActionFail('بيانات الإعدادات غير صالحة.');
    // Lock and reload the single settings row so parallel saves from different tabs cannot overwrite one another.
    if (!$mysqli->begin_transaction()) ccChairActionFail('تعذر بدء حفظ الإعدادات.');
    $lockSettings = $mysqli->prepare('SELECT settings_json FROM confession_chair_settings WHERE settings_id = 1 FOR UPDATE');
    if (!$lockSettings) { $mysqli->rollback(); ccChairActionFail('تعذر قراءة الإعدادات الحالية.'); }
    $lockSettings->execute(); $lockSettings->bind_result($currentJson);
    $hasSettings = $lockSettings->fetch(); $lockSettings->close();
    $settings = ccChairDefaultSettings();
    if ($hasSettings) { $currentSettings = json_decode($currentJson, true); if (is_array($currentSettings)) $settings = array_merge($settings, $currentSettings); }
    $groups = array(
        'activation' => array('enabled','show_menu','show_empty','internal_scroll','viewer_ranks','page_ranks'),
        'members' => array('add_button_enabled','add_button_ranks','create_session_ranks','end_session_ranks'),
        'duration' => array('show_days','show_hours','show_minutes','max_days'),
        'questions' => array('question_max_chars','question_counter','question_limit','question_ranks','accept_questions','question_count_mode'),
        'replies' => array('show_reply_form','reply_max_chars','max_replies_per_question','owner_reply_limit_enabled','owner_reply_limit'),
        'permissions' => array('own_question_edit','own_question_delete','own_reply_edit','own_reply_delete','admin_edit_show','admin_delete_show','admin_edit_ranks','admin_delete_ranks'),
        'notifications' => array('notifications_enabled','start_notice_enabled','start_notice_text','start_notice_height','start_notice_bg','start_notice_text_color','badge_enabled','badge_size','badge_font_size','badge_bg','badge_text_color','rate_limit_window','rate_limit_max')
    );
    if (!isset($groups[$tab])) { $mysqli->rollback(); ccChairActionFail('تبويب الإعدادات غير معروف.'); }
    foreach ($groups[$tab] as $key) {
        if (substr($key, -6) === '_ranks') {
            $settings[$key] = ccChairRanks(isset($incoming[$key]) ? $incoming[$key] : array(), in_array($key, array('add_button_ranks','create_session_ranks','end_session_ranks','admin_edit_ranks','admin_delete_ranks'), true));
        } elseif (in_array($key, array('enabled','show_menu','show_empty','internal_scroll','add_button_enabled','show_days','show_hours','show_minutes','question_counter','accept_questions','show_reply_form','owner_reply_limit_enabled','own_question_edit','own_question_delete','own_reply_edit','own_reply_delete','admin_edit_show','admin_delete_show','notifications_enabled','start_notice_enabled','badge_enabled'), true)) {
            $settings[$key] = ccChairActionBool(isset($incoming[$key]) ? $incoming[$key] : 0);
        } elseif ($key === 'question_count_mode') {
            $mode = isset($incoming[$key]) ? (string)$incoming[$key] : 'per_session';
            $settings[$key] = in_array($mode, array('per_session','all_sessions'), true) ? $mode : 'per_session';
        } elseif ($key === 'start_notice_text') {
            $noticeText = ccChairText(isset($incoming[$key]) ? $incoming[$key] : '', 160);
            if ($noticeText === false || strpos($noticeText, '{member}') === false) { $mysqli->rollback(); ccChairActionFail('يجب إدراج الوسم {member} داخل نص الإشعار ليظهر اسم العضو تلقائياً.'); }
            $settings[$key] = $noticeText;
        } elseif (in_array($key, array('start_notice_bg','start_notice_text_color','badge_bg','badge_text_color'), true)) {
            $color = isset($incoming[$key]) ? strtoupper(trim((string)$incoming[$key])) : '';
            if (!preg_match('/\A#[0-9A-F]{6}\z/', $color)) { $mysqli->rollback(); ccChairActionFail('قيمة اللون غير صالحة.'); }
            $settings[$key] = $color;
        } else {
            $num = isset($incoming[$key]) && is_numeric($incoming[$key]) ? (int)$incoming[$key] : 0;
            if ($key === 'max_days') $num = max(1, min(CC_CHAIR_MAX_DAYS, $num));
            if ($key === 'question_max_chars' || $key === 'reply_max_chars') $num = max(1, min(2000, $num));
            if ($key === 'question_limit') $num = max(0, min(500, $num));
            if ($key === 'max_replies_per_question') $num = max(0, min(100, $num));
            if ($key === 'owner_reply_limit') $num = max(1, min(10, $num));
            if ($key === 'start_notice_height') $num = max(32, min(100, $num));
            if ($key === 'badge_size') $num = max(14, min(44, $num));
            if ($key === 'badge_font_size') $num = max(8, min(24, $num));
            if ($key === 'rate_limit_window') $num = max(10, min(300, $num));
            if ($key === 'rate_limit_max') $num = max(5, min(100, $num));
            $settings[$key] = $num;
        }
    }
    if (empty($settings['show_days']) && empty($settings['show_hours']) && empty($settings['show_minutes'])) {
        // It is valid to hide all time fields, but a session must then be supplied a safe default duration.
    }
    if (!ccChairSaveSettings($settings, (int)$data['user_id'])) { $mysqli->rollback(); ccChairActionFail('تعذر حفظ إعدادات هذا التبويب.'); }
    if (!$mysqli->commit()) { $mysqli->rollback(); ccChairActionFail('تعذر اعتماد إعدادات هذا التبويب.'); }
    ccChairSettings(true);
    ccChairJson(true, 'تم حفظ إعدادات التبويب بنجاح.', array('settings' => $settings));
}

function ccChairGetState($payload = array()) {
    global $data, $mysqli;
    $settings = ccChairSettings();
    if (!ccChairCanPage($data, $settings)) ccChairActionFail('ليس لديك صلاحية فتح صفحة كرسي الاعتراف.');
    if (!ccChairEnsureReactionSchema()) ccChairActionFail('تعذر تجهيز جدول تفاعلات كرسي الاعتراف.');
    $activeSession = ccChairActiveSession();
    $session = $activeSession;
    $requestedSession = isset($payload['session_id']) ? (int)$payload['session_id'] : 0;
    // Notification links may point to an archived session. Keep it readable without making it active again.
    if ($requestedSession > 0 && (empty($activeSession) || (int)$activeSession['session_id'] !== $requestedSession)) {
        $historic = $mysqli->prepare("SELECT * FROM confession_chair_sessions WHERE session_id = ? AND session_status = 'ended' LIMIT 1");
        if ($historic) {
            $historic->bind_param('i', $requestedSession);
            $historic->execute();
            $result = $historic->get_result();
            $session = $result ? $result->fetch_assoc() : array();
            $historic->close();
        }
    }
    $sessionIsActive = !empty($session) && $session['session_status'] === 'active' && (int)$session['end_at'] > time();
    $rank = (int)$data['user_rank'];
    $chairUser = array();
    $questions = array();
    $stats = array('questions' => 0, 'answered' => 0, 'pending' => 0);
    $canAdd = !empty($settings['add_button_enabled']) && ccChairCanAdmin($data, $settings, 'add_button_ranks') && ccChairCanAdmin($data, $settings, 'create_session_ranks');
    $canEnd = $sessionIsActive && ccChairCanAdmin($data, $settings, 'end_session_ranks');
    $canAsk = $sessionIsActive && !empty($settings['accept_questions']) && ccChairRankAllowed($rank, $settings['question_ranks']) && $rank !== (int)$session['chair_member_id'];
    $canReply = $sessionIsActive && !empty($settings['show_reply_form']) && (int)$session['chair_member_id'] === (int)$data['user_id'];
    $canReact = $sessionIsActive;
    if (!empty($session)) {
        $chairUser = ccChairMemberView(ccChairUser((int)$session['chair_member_id']));
        $sid = (int)$session['session_id'];
        $reactionMap = ccChairReactionMap($sid, (int)$data['user_id']);
        $qRes = $mysqli->query("SELECT q.question_id, q.session_id, q.member_id, q.question_text, q.created_at, u.user_name, u.user_rank, u.user_tumb FROM confession_chair_questions q LEFT JOIN boom_users u ON u.user_id = q.member_id WHERE q.session_id = '$sid' AND q.question_status = 'active' ORDER BY q.created_at DESC, q.question_id DESC");
        if ($qRes) {
            while ($q = $qRes->fetch_assoc()) {
                $qid = (int)$q['question_id'];
                $authorRank = isset($q['user_rank']) ? (int)$q['user_rank'] : 0;
                $authorId = (int)$q['member_id'];
                $isOwner = $authorId === (int)$data['user_id'];
                $adminEdit = !empty($settings['admin_edit_show']) && ccChairCanAdmin($data, $settings, 'admin_edit_ranks');
                $adminDelete = !empty($settings['admin_delete_show']) && ccChairCanAdmin($data, $settings, 'admin_delete_ranks');
                $canEditQuestion = ($isOwner && !empty($settings['own_question_edit'])) || $adminEdit;
                $canDeleteQuestion = ($isOwner && !empty($settings['own_question_delete'])) || $adminDelete;
                $replies = array();
                $rRes = $mysqli->query("SELECT r.reply_id, r.member_id, r.reply_text, r.created_at, u.user_name, u.user_rank, u.user_tumb FROM confession_chair_replies r LEFT JOIN boom_users u ON u.user_id = r.member_id WHERE r.question_id = '$qid' AND r.reply_status = 'active' ORDER BY r.created_at ASC, r.reply_id ASC");
                if ($rRes) {
                    while ($r = $rRes->fetch_assoc()) {
                        $replyAuthorId = (int)$r['member_id'];
                        $isReplyOwner = $replyAuthorId === (int)$data['user_id'];
                        $replies[] = array(
                            'id' => (int)$r['reply_id'], 'text' => (string)$r['reply_text'],
                            'author' => $r['user_name'] ? (string)$r['user_name'] : 'عضو غير متاح',
                            'role' => isset($r['user_rank']) ? rankTitle((int)$r['user_rank']) : '',
                            'avatar' => !empty($r['user_tumb']) ? ccChairAvatar($r['user_tumb']) : '',
                            'time' => date('H:i', (int)$r['created_at']),
                            'can_edit' => ($isReplyOwner && !empty($settings['own_reply_edit'])) || $adminEdit,
                            'can_delete' => ($isReplyOwner && !empty($settings['own_reply_delete'])) || $adminDelete,
                            'can_report' => true,
                            'reactions' => isset($reactionMap['reply'][(int)$r['reply_id']]) ? $reactionMap['reply'][(int)$r['reply_id']] : ccChairEmptyReactionSummary()
                        );
                    }
                }
                $countReplies = count($replies);
                $stats['answered'] += $countReplies;
                if ($countReplies === 0) $stats['pending']++;
                $questions[] = array(
                    'id' => $qid, 'session_id' => $sid, 'text' => (string)$q['question_text'],
                    'author' => $q['user_name'] ? (string)$q['user_name'] : 'عضو غير متاح',
                    'role' => isset($q['user_rank']) ? rankTitle($authorRank) : '',
                    'avatar' => ccChairAvatar($q['user_tumb']),
                    'time' => date('H:i', (int)$q['created_at']),
                    'replies' => $replies,
                    'can_edit' => $canEditQuestion, 'can_delete' => $canDeleteQuestion, 'can_report' => true,
                    'reactions' => isset($reactionMap['question'][$qid]) ? $reactionMap['question'][$qid] : ccChairEmptyReactionSummary()
                );
            }
        }
        $stats['questions'] = count($questions);
    }
    $sessionView = array();
    if (!empty($session)) {
        $sessionView = array(
            'id' => (int)$session['session_id'],
            'member' => $chairUser,
            'start_ms' => (int)$session['start_at'] * 1000,
            'end_ms' => (int)$session['end_at'] * 1000,
            'is_active' => $sessionIsActive
        );
    }
    ccChairJson(true, 'ok', array(
        'session' => $sessionView, 'questions' => $questions, 'stats' => $stats,
        'current_user' => array('id' => (int)$data['user_id'], 'rank' => $rank),
        'permissions' => array('can_add' => $canAdd, 'can_end' => $canEnd, 'can_ask' => $canAsk, 'can_reply' => $canReply, 'can_view_reactions' => !empty($session), 'can_react' => $canReact),
        'config' => array(
            'show_empty' => !empty($settings['show_empty']), 'show_days' => !empty($settings['show_days']),
            'show_hours' => !empty($settings['show_hours']), 'show_minutes' => !empty($settings['show_minutes']),
            'question_max_chars' => (int)$settings['question_max_chars'], 'question_counter' => !empty($settings['question_counter']),
            'reply_max_chars' => (int)$settings['reply_max_chars'], 'max_replies_per_question' => (int)$settings['max_replies_per_question'],
            'max_days' => (int)$settings['max_days'], 'internal_scroll' => !empty($settings['internal_scroll']),
            'reaction_types' => ccChairReactionCatalog()
        )
    ));
}



function ccChairGetReactionMembers($payload) {
    global $mysqli;
    $kind = isset($payload['kind']) && $payload['kind'] === 'reply' ? 'reply' : 'question';
    $targetId = isset($payload['id']) ? (int)$payload['id'] : 0;
    $sessionId = isset($payload['session_id']) ? (int)$payload['session_id'] : 0;
    if ($sessionId < 1) {
        $activeSession = ccChairActiveSession();
        $sessionId = !empty($activeSession) ? (int)$activeSession['session_id'] : 0;
    }
    if ($sessionId < 1) ccChairActionFail('الجلسة المطلوبة غير موجودة.');
    if (!ccChairEnsureReactionSchema()) ccChairActionFail('تعذر تجهيز قائمة التفاعلات.');
    if ($targetId < 1) ccChairActionFail('المحتوى المطلوب غير صالح.');
    $sessionCheck = $mysqli->prepare("SELECT session_id FROM confession_chair_sessions WHERE session_id = ? AND (session_status = 'active' OR session_status = 'ended') LIMIT 1");
    if (!$sessionCheck) ccChairActionFail('تعذر التحقق من الجلسة.');
    $sessionCheck->bind_param('i', $sessionId);
    $sessionCheck->execute();
    $sessionCheck->store_result();
    $sessionExists = $sessionCheck->num_rows > 0;
    $sessionCheck->close();
    if (!$sessionExists) ccChairActionFail('الجلسة المطلوبة غير موجودة.');
    if ($kind === 'question') {
        $check = $mysqli->prepare("SELECT question_id FROM confession_chair_questions WHERE question_id = ? AND session_id = ? AND question_status = 'active' LIMIT 1");
    } else {
        $check = $mysqli->prepare("SELECT reply_id FROM confession_chair_replies WHERE reply_id = ? AND session_id = ? AND reply_status = 'active' LIMIT 1");
    }
    if (!$check) ccChairActionFail('تعذر التحقق من المحتوى.');
    $check->bind_param('ii', $targetId, $sessionId);
    $check->execute();
    $check->store_result();
    $exists = $check->num_rows > 0;
    $check->close();
    if (!$exists) ccChairActionFail('المحتوى غير موجود في الجلسة المطلوبة.');

    $stmt = $mysqli->prepare('SELECT r.reaction_type, u.user_id, u.user_name, u.user_rank, u.user_tumb, u.user_color FROM confession_chair_reactions r INNER JOIN boom_users u ON u.user_id = r.member_id WHERE r.session_id = ? AND r.target_type = ? AND r.target_id = ? ORDER BY r.created_at DESC, r.reaction_id DESC');
    if (!$stmt) ccChairActionFail('تعذر قراءة قائمة المتفاعلين.');
    $stmt->bind_param('isi', $sessionId, $kind, $targetId);
    $stmt->execute();
    $result = $stmt->get_result();
    $members = array();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $type = (int)$row['reaction_type'];
            if (!ccChairReactionTypeAllowed($type)) continue;
            if (!isset($members[$type])) $members[$type] = array();
            $members[$type][] = array(
                'id' => (int)$row['user_id'],
                'name' => (string)$row['user_name'],
                'role' => rankTitle((int)$row['user_rank']),
                'color' => isset($row['user_color']) ? (string)$row['user_color'] : '',
                'avatar' => ccChairAvatar($row['user_tumb'])
            );
        }
    }
    $stmt->close();
    $activeNow = ccChairActiveSession();
    $canReact = !empty($activeNow) && (int)$activeNow['session_id'] === $sessionId && (int)$activeNow['end_at'] > time();
    ccChairJson(true, 'تم تحميل قائمة التفاعلات.', array('members' => $members, 'can_react' => $canReact));
}

function ccChairToggleReaction($payload) {
    global $mysqli, $data;
    $kind = isset($payload['kind']) && $payload['kind'] === 'reply' ? 'reply' : 'question';
    $targetId = isset($payload['id']) ? (int)$payload['id'] : 0;
    $reactionType = isset($payload['reaction_type']) ? (int)$payload['reaction_type'] : 0;
    if ($targetId < 1 || !ccChairReactionTypeAllowed($reactionType)) ccChairActionFail('نوع التفاعل أو المحتوى غير صالح.');
    if (!ccChairEnsureReactionSchema()) ccChairActionFail('تعذر تجهيز حفظ التفاعلات.');
    $session = ccChairActiveSession();
    if (empty($session) || $session['session_status'] !== 'active' || (int)$session['end_at'] <= time()) ccChairActionFail('انتهت الجلسة ولا يمكن إضافة تفاعلات جديدة.');
    $sessionId = (int)$session['session_id'];
    $memberId = (int)$data['user_id'];
    $now = time();
    if (!$mysqli->begin_transaction()) ccChairActionFail('تعذر بدء حفظ التفاعل.');
    if ($kind === 'question') {
        $lock = $mysqli->prepare("SELECT question_id FROM confession_chair_questions WHERE question_id = ? AND session_id = ? AND question_status = 'active' FOR UPDATE");
    } else {
        $lock = $mysqli->prepare("SELECT reply_id FROM confession_chair_replies WHERE reply_id = ? AND session_id = ? AND reply_status = 'active' FOR UPDATE");
    }
    if (!$lock) { $mysqli->rollback(); ccChairActionFail('تعذر التحقق من السؤال أو الرد.'); }
    $lock->bind_param('ii', $targetId, $sessionId);
    $lock->execute();
    $lock->store_result();
    $exists = $lock->num_rows > 0;
    $lock->close();
    if (!$exists) { $mysqli->rollback(); ccChairActionFail('المحتوى غير موجود في الجلسة الحالية.'); }

    $current = $mysqli->prepare('SELECT reaction_id, reaction_type FROM confession_chair_reactions WHERE target_type = ? AND target_id = ? AND member_id = ? LIMIT 1 FOR UPDATE');
    if (!$current) { $mysqli->rollback(); ccChairActionFail('تعذر قراءة التفاعل الحالي.'); }
    $current->bind_param('sii', $kind, $targetId, $memberId);
    $current->execute();
    $current->bind_result($reactionId, $currentType);
    $hasCurrent = $current->fetch();
    $current->close();
    if ($hasCurrent && (int)$currentType === $reactionType) {
        $save = $mysqli->prepare('DELETE FROM confession_chair_reactions WHERE reaction_id = ? AND member_id = ?');
        if (!$save) { $mysqli->rollback(); ccChairActionFail('تعذر إزالة التفاعل.'); }
        $reactionId = (int)$reactionId;
        $save->bind_param('ii', $reactionId, $memberId);
    } else if ($hasCurrent) {
        $save = $mysqli->prepare('UPDATE confession_chair_reactions SET reaction_type = ?, updated_at = ? WHERE reaction_id = ? AND member_id = ?');
        if (!$save) { $mysqli->rollback(); ccChairActionFail('تعذر تحديث التفاعل.'); }
        $reactionTypeValue = $reactionType;
        $reactionId = (int)$reactionId;
        $save->bind_param('iiii', $reactionTypeValue, $now, $reactionId, $memberId);
    } else {
        $save = $mysqli->prepare('INSERT INTO confession_chair_reactions (session_id, target_type, target_id, member_id, reaction_type, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        if (!$save) { $mysqli->rollback(); ccChairActionFail('تعذر حفظ التفاعل.'); }
        $save->bind_param('isiiii', $sessionId, $kind, $targetId, $memberId, $reactionType, $now);
    }
    $ok = $save->execute();
    $save->close();
    if (!$ok || !$mysqli->commit()) { $mysqli->rollback(); ccChairActionFail('لم يتم تأكيد حفظ التفاعل.'); }
    ccChairJson(true, 'تم تحديث التفاعل.', array('kind' => $kind, 'id' => $targetId));
}

function ccChairSearchMember($query) {
    global $mysqli;
    $query = trim((string)$query);
    $queryLength = function_exists('mb_strlen') ? mb_strlen($query, 'UTF-8') : strlen($query);
    if ($query === '' || $queryLength > 100) ccChairActionFail('اكتب اسم العضو أو معرفه للبحث.');
    // Treat LIKE wildcards as literal search characters, not user-controlled patterns.
    $escapedLike = str_replace(array('=', '%', '_'), array('==', '=%', '=_'), $query);
    $like = '%' . $escapedLike . '%';
    $id = ctype_digit($query) ? (int)$query : 0;
    $stmt = $mysqli->prepare("SELECT user_id, user_name, user_rank, user_tumb FROM boom_users WHERE (user_name LIKE ? ESCAPE '=' OR user_id = ?) AND user_bot = 0 ORDER BY user_name ASC LIMIT 12");
    if (!$stmt) ccChairActionFail('تعذر تنفيذ البحث عن العضو.');
    $stmt->bind_param('si', $like, $id);
    $stmt->execute(); $res = $stmt->get_result(); $list = array();
    if ($res) while ($u = $res->fetch_assoc()) $list[] = ccChairMemberView($u);
    $stmt->close();
    ccChairJson(true, 'تم البحث.', array('members' => $list));
}

function ccChairCreateSession($payload) {
    global $mysqli, $data;
    ccChairExpireSession();
    $settings = ccChairSettings();
    if (empty($settings['add_button_enabled']) || !ccChairCanAdmin($data, $settings, 'add_button_ranks') || !ccChairCanAdmin($data, $settings, 'create_session_ranks')) ccChairActionFail('ليس لديك صلاحية إنشاء جلسة.');
    $memberId = isset($payload['member_id']) ? (int)$payload['member_id'] : 0;
    $member = ccChairUser($memberId);
    if (empty($member) || (int)$member['user_bot'] === 1) ccChairActionFail('العضو المحدد غير موجود في قاعدة بيانات الشات.');
    $requestKey = isset($payload['request_key']) ? trim((string)$payload['request_key']) : '';
    if (!preg_match('/\A[a-f0-9-]{16,36}\z/i', $requestKey)) ccChairActionFail('تعذر التحقق من طلب إنشاء الجلسة.');
    $check = $mysqli->prepare('SELECT session_id FROM confession_chair_sessions WHERE create_request_key = ? LIMIT 1');
    if ($check) { $check->bind_param('s', $requestKey); $check->execute(); $check->bind_result($existingId); if ($check->fetch()) { $check->close(); ccChairJson(true, 'تم إنشاء الجلسة مسبقاً.', array('session_id' => (int)$existingId)); } $check->close(); }
    $days = !empty($settings['show_days']) ? (isset($payload['days']) && is_numeric($payload['days']) ? (int)$payload['days'] : 0) : 0;
    $hours = !empty($settings['show_hours']) ? (isset($payload['hours']) && is_numeric($payload['hours']) ? (int)$payload['hours'] : 0) : 0;
    $minutes = !empty($settings['show_minutes']) ? (isset($payload['minutes']) && is_numeric($payload['minutes']) ? (int)$payload['minutes'] : 0) : 0;
    if ($days < 0 || $days > (int)$settings['max_days'] || $hours < 0 || $hours > 23 || $minutes < 0 || $minutes > 59) ccChairActionFail('قيم مدة الجلسة خارج الحدود المسموحة.');
    $seconds = (($days * 24 + $hours) * 60 + $minutes) * 60;
    if ($seconds === 0) $seconds = CC_CHAIR_DEFAULT_DURATION_SECONDS;
    $maxDuration = (CC_CHAIR_MAX_DAYS * 86400) + (23 * 3600) + (59 * 60);
    if ($seconds < 60 || $seconds > $maxDuration) ccChairActionFail('يجب تحديد مدة جلسة صحيحة لا تقل عن دقيقة ولا تتجاوز 30 يوماً.');
    $now = time(); $end = $now + $seconds;
    $snapshot = json_encode(array('days'=>$days,'hours'=>$hours,'minutes'=>$minutes,'show_days'=>(int)$settings['show_days'],'show_hours'=>(int)$settings['show_hours'],'show_minutes'=>(int)$settings['show_minutes']), JSON_UNESCAPED_UNICODE);
    $mysqli->begin_transaction();
    $active = $mysqli->query("SELECT session_id FROM confession_chair_sessions WHERE session_status = 'active' AND session_active_lock = 1 FOR UPDATE");
    if ($active && $active->num_rows > 0) { $mysqli->rollback(); ccChairActionFail('توجد جلسة نشطة بالفعل. أنهِ الجلسة الحالية أولاً.'); }
    $stmt = $mysqli->prepare("INSERT INTO confession_chair_sessions (chair_member_id, created_by, start_at, end_at, session_status, session_active_lock, duration_seconds, create_request_key, session_config, created_at) VALUES (?, ?, ?, ?, 'active', 1, ?, ?, ?, ?)");
    if (!$stmt) { $mysqli->rollback(); ccChairActionFail('تعذر تجهيز إنشاء الجلسة.'); }
    $creator = (int)$data['user_id'];
    $stmt->bind_param('iiiiissi', $memberId, $creator, $now, $end, $seconds, $requestKey, $snapshot, $now);
    $ok = $stmt->execute(); $newId = (int)$stmt->insert_id; $err = $stmt->errno; $stmt->close();
    if (!$ok) { $mysqli->rollback(); ccChairActionFail($err === 1062 ? 'توجد جلسة نشطة بالفعل.' : 'فشل حفظ الجلسة.'); }
    $mysqli->commit();
    ccChairJson(true, 'تم وضع العضو على كرسي الاعتراف.', array('session_id' => $newId));
}

function ccChairEndSession($sessionId) {
    global $mysqli, $data;
    $settings = ccChairSettings();
    if (!ccChairCanAdmin($data, $settings, 'end_session_ranks')) ccChairActionFail('ليس لديك صلاحية إنهاء الجلسة.');
    $now = time(); $sessionId = (int)$sessionId;
    $stmt = $mysqli->prepare("UPDATE confession_chair_sessions SET session_status = 'ended', session_active_lock = NULL, ended_at = ? WHERE session_id = ? AND session_status = 'active'");
    if (!$stmt) ccChairActionFail('تعذر إنهاء الجلسة.');
    $stmt->bind_param('ii', $now, $sessionId); $stmt->execute(); $changed = $stmt->affected_rows; $stmt->close();
    if (!$changed) ccChairActionFail('الجلسة غير نشطة أو انتهت مسبقاً.');
    ccChairJson(true, 'تم إنهاء الجلسة مع الاحتفاظ بتاريخها وأسئلتها وردودها.');
}

function ccChairQuestionCount($sessionId, $userId, $mode) {
    global $mysqli;
    if ($mode === 'all_sessions') $sql = "SELECT COUNT(*) AS total FROM confession_chair_questions WHERE member_id = ? AND question_status <> 'deleted'";
    else $sql = "SELECT COUNT(*) AS total FROM confession_chair_questions WHERE session_id = ? AND member_id = ? AND question_status <> 'deleted'";
    $stmt = $mysqli->prepare($sql); if (!$stmt) return 0;
    if ($mode === 'all_sessions') $stmt->bind_param('i', $userId); else $stmt->bind_param('ii', $sessionId, $userId);
    $stmt->execute(); $stmt->bind_result($total); $stmt->fetch(); $stmt->close(); return (int)$total;
}

function ccChairSubmitQuestion($payload) {
    global $mysqli, $data;
    $settings = ccChairSettings(); $session = ccChairSessionRequired();
    if (empty($settings['accept_questions']) || !ccChairRankAllowed((int)$data['user_rank'], $settings['question_ranks'])) ccChairActionFail('إرسال الأسئلة غير متاح لرتبتك حالياً.');
    if ((int)$session['chair_member_id'] === (int)$data['user_id']) ccChairActionFail('صاحب الكرسي لا يرسل سؤالاً لنفسه.');
    $text = ccChairText(isset($payload['text']) ? $payload['text'] : '', (int)$settings['question_max_chars']);
    if ($text === false) ccChairActionFail('السؤال فارغ أو تجاوز الحد الأقصى للأحرف.');
    $requestKey = isset($payload['request_key']) ? trim((string)$payload['request_key']) : '';
    if (!preg_match('/\A[a-f0-9-]{16,36}\z/i', $requestKey)) ccChairActionFail('تعذر التحقق من طلب السؤال.');
    $chk = $mysqli->prepare('SELECT question_id FROM confession_chair_questions WHERE request_key = ? LIMIT 1');
    if ($chk) { $chk->bind_param('s', $requestKey); $chk->execute(); $chk->bind_result($foundId); if ($chk->fetch()) { $chk->close(); ccChairJson(true, 'تم إرسال السؤال مسبقاً.', array('question_id'=>(int)$foundId)); } $chk->close(); }
    $limit = (int)$settings['question_limit'];
    $now = time(); $sid = (int)$session['session_id']; $uid = (int)$data['user_id'];
    // Serialize submissions by member so parallel requests cannot bypass the configured question limit.
    $mysqli->begin_transaction();
    $lock = $mysqli->prepare('SELECT user_id FROM boom_users WHERE user_id = ? FOR UPDATE');
    if (!$lock) { $mysqli->rollback(); ccChairActionFail('تعذر التحقق من العضو.'); }
    $lock->bind_param('i', $uid); $lock->execute(); $lock->store_result(); $memberExists = $lock->num_rows > 0; $lock->close();
    if (!$memberExists) { $mysqli->rollback(); ccChairActionFail('تعذر التحقق من حسابك.'); }
    if ($limit > 0 && ccChairQuestionCount($sid, $uid, $settings['question_count_mode']) >= $limit) { $mysqli->rollback(); ccChairActionFail('وصلت إلى الحد المسموح للأسئلة.'); }
    $stmt = $mysqli->prepare("INSERT INTO confession_chair_questions (session_id, member_id, question_text, question_status, request_key, created_at) VALUES (?, ?, ?, 'active', ?, ?)");
    if (!$stmt) { $mysqli->rollback(); ccChairActionFail('تعذر تجهيز حفظ السؤال.'); }
    $stmt->bind_param('iissi', $sid, $uid, $text, $requestKey, $now); $ok = $stmt->execute(); $qid = (int)$stmt->insert_id; $stmt->close();
    if (!$ok) { $mysqli->rollback(); ccChairActionFail('تعذر حفظ السؤال.'); }
    $notifyOk = true;
    if (!empty($settings['notifications_enabled'])) $notifyOk = ccChairNotify((int)$session['chair_member_id'], $uid, 'وصلك سؤال جديد في كرسي الاعتراف.', $sid, $qid, 'question');
    if (!$notifyOk) { $mysqli->rollback(); ccChairActionFail('لم يؤكد نظام الإشعارات الأصلي استقبال الإشعار؛ لم يتم اعتماد السؤال.'); }
    if (!$mysqli->commit()) ccChairActionFail('تعذر اعتماد السؤال في قاعدة البيانات.');
    if (!empty($settings['notifications_enabled']) && function_exists('updateNotify')) updateNotify((int)$session['chair_member_id']);
    ccChairJson(true, 'تم إرسال السؤال.');
}

function ccChairSubmitReply($payload) {
    global $mysqli, $data;
    $settings = ccChairSettings(); $session = ccChairSessionRequired();
    if (empty($settings['show_reply_form']) || (int)$session['chair_member_id'] !== (int)$data['user_id']) ccChairActionFail('حقل الرد متاح لصاحب الكرسي فقط.');
    $qid = isset($payload['question_id']) ? (int)$payload['question_id'] : 0;
    $q = $mysqli->query("SELECT question_id, session_id, member_id FROM confession_chair_questions WHERE question_id = '$qid' AND session_id = '" . (int)$session['session_id'] . "' AND question_status = 'active' LIMIT 1");
    if (!$qid || !$q || !$q->num_rows) ccChairActionFail('السؤال غير موجود في الجلسة الحالية.');
    $question = $q->fetch_assoc();
    $text = ccChairText(isset($payload['text']) ? $payload['text'] : '', (int)$settings['reply_max_chars']);
    if ($text === false) ccChairActionFail('الرد فارغ أو تجاوز الحد الأقصى للأحرف.');
    $requestKey = isset($payload['request_key']) ? trim((string)$payload['request_key']) : '';
    if (!preg_match('/\A[a-f0-9-]{16,36}\z/i', $requestKey)) ccChairActionFail('تعذر التحقق من طلب الرد.');
    $chk = $mysqli->prepare('SELECT reply_id FROM confession_chair_replies WHERE request_key = ? LIMIT 1');
    if ($chk) { $chk->bind_param('s', $requestKey); $chk->execute(); $chk->bind_result($foundId); if ($chk->fetch()) { $chk->close(); ccChairJson(true, 'تم إرسال الرد مسبقاً.', array('reply_id'=>(int)$foundId)); } $chk->close(); }
    $now = time(); $sid = (int)$session['session_id']; $uid = (int)$data['user_id'];
    // Lock the target question while counting/inserting replies to enforce both caps under concurrency.
    $mysqli->begin_transaction();
    $lock = $mysqli->prepare("SELECT question_id, member_id FROM confession_chair_questions WHERE question_id = ? AND session_id = ? AND question_status = 'active' FOR UPDATE");
    if (!$lock) { $mysqli->rollback(); ccChairActionFail('تعذر التحقق من السؤال.'); }
    $lock->bind_param('ii', $qid, $sid); $lock->execute(); $lock->bind_result($lockedQuestionId, $lockedOwnerId);
    if (!$lock->fetch()) { $lock->close(); $mysqli->rollback(); ccChairActionFail('السؤال لم يعد متاحاً للرد.'); }
    $lock->close();
    $countRes = $mysqli->query("SELECT COUNT(*) AS total FROM confession_chair_replies WHERE question_id = '$qid' AND reply_status <> 'deleted'");
    $countRow = $countRes ? $countRes->fetch_assoc() : array('total'=>0); $replyCount = (int)$countRow['total'];
    if ((int)$settings['max_replies_per_question'] > 0 && $replyCount >= (int)$settings['max_replies_per_question']) { $mysqli->rollback(); ccChairActionFail('وصل السؤال إلى الحد الإجمالي للردود.'); }
    if (!empty($settings['owner_reply_limit_enabled'])) {
        $limitRes = $mysqli->query("SELECT COUNT(*) AS total FROM confession_chair_replies WHERE question_id = '$qid' AND member_id = '$uid' AND reply_status <> 'deleted'");
        $limitRow = $limitRes ? $limitRes->fetch_assoc() : array('total'=>0);
        if ((int)$limitRow['total'] >= (int)$settings['owner_reply_limit']) { $mysqli->rollback(); ccChairActionFail('وصلت إلى الحد المحدد لعدد ردودك على هذا السؤال.'); }
    }
    $stmt = $mysqli->prepare("INSERT INTO confession_chair_replies (question_id, session_id, member_id, reply_text, reply_status, request_key, created_at) VALUES (?, ?, ?, ?, 'active', ?, ?)");
    if (!$stmt) { $mysqli->rollback(); ccChairActionFail('تعذر تجهيز حفظ الرد.'); }
    $stmt->bind_param('iiissi', $qid, $sid, $uid, $text, $requestKey, $now); $ok = $stmt->execute(); $stmt->close();
    if (!$ok) { $mysqli->rollback(); ccChairActionFail('تعذر حفظ الرد.'); }
    $notifyOk = true;
    if (!empty($settings['notifications_enabled'])) $notifyOk = ccChairNotify((int)$lockedOwnerId, $uid, 'تمت الإجابة عن سؤالك في كرسي الاعتراف.', $sid, $qid, 'reply');
    if (!$notifyOk) { $mysqli->rollback(); ccChairActionFail('لم يؤكد نظام الإشعارات الأصلي استقبال الإشعار؛ لم يتم اعتماد الرد.'); }
    if (!$mysqli->commit()) ccChairActionFail('تعذر اعتماد الرد في قاعدة البيانات.');
    if (!empty($settings['notifications_enabled']) && function_exists('updateNotify')) updateNotify((int)$lockedOwnerId);
    ccChairJson(true, 'تم إرسال الرد.');
}

function ccChairEditDelete($payload, $action) {
    global $mysqli, $data;
    $kind = isset($payload['kind']) && $payload['kind'] === 'reply' ? 'reply' : 'question';
    $id = isset($payload['id']) ? (int)$payload['id'] : 0;
    $settings = ccChairSettings();
    $adminEdit = !empty($settings['admin_edit_show']) && ccChairCanAdmin($data, $settings, 'admin_edit_ranks');
    $adminDelete = !empty($settings['admin_delete_show']) && ccChairCanAdmin($data, $settings, 'admin_delete_ranks');
    if ($kind === 'question') {
        $stmt = $mysqli->prepare('SELECT member_id, session_id FROM confession_chair_questions WHERE question_id = ? AND question_status = \'active\' LIMIT 1');
    } else {
        $stmt = $mysqli->prepare('SELECT member_id, session_id FROM confession_chair_replies WHERE reply_id = ? AND reply_status = \'active\' LIMIT 1');
    }
    if (!$stmt || !$id) ccChairActionFail('المحتوى المطلوب غير موجود.');
    $stmt->bind_param('i', $id); $stmt->execute(); $stmt->bind_result($ownerId, $sessionId);
    if (!$stmt->fetch()) { $stmt->close(); ccChairActionFail('المحتوى المطلوب غير موجود.'); }
    $stmt->close(); $ownerId = (int)$ownerId;
    $ownEditKey = $kind === 'question' ? 'own_question_edit' : 'own_reply_edit';
    $ownDeleteKey = $kind === 'question' ? 'own_question_delete' : 'own_reply_delete';
    $isOwner = $ownerId === (int)$data['user_id'];
    if ($action === 'edit') {
        if (!(($isOwner && !empty($settings[$ownEditKey])) || $adminEdit)) ccChairActionFail('ليس لديك صلاحية تعديل هذا المحتوى.');
        $max = $kind === 'question' ? (int)$settings['question_max_chars'] : (int)$settings['reply_max_chars'];
        $text = ccChairText(isset($payload['text']) ? $payload['text'] : '', $max);
        if ($text === false) ccChairActionFail('النص فارغ أو تجاوز الحد الأقصى للأحرف.');
        $now = time();
        if ($kind === 'question') $upd = $mysqli->prepare("UPDATE confession_chair_questions SET question_text = ?, updated_at = ? WHERE question_id = ? AND question_status = 'active'");
        else $upd = $mysqli->prepare("UPDATE confession_chair_replies SET reply_text = ?, updated_at = ? WHERE reply_id = ? AND reply_status = 'active'");
        if (!$upd) ccChairActionFail('تعذر تعديل المحتوى.');
        $upd->bind_param('sii', $text, $now, $id); $ok = $upd->execute(); $upd->close();
        ccChairJson($ok, $ok ? 'تم تعديل المحتوى.' : 'تعذر تعديل المحتوى.');
    }
    if (!(($isOwner && !empty($settings[$ownDeleteKey])) || $adminDelete)) ccChairActionFail('ليس لديك صلاحية حذف هذا المحتوى.');
    $now = time();
    if ($kind === 'question') {
        $del = $mysqli->prepare("UPDATE confession_chair_questions SET question_status = 'deleted', updated_at = ? WHERE question_id = ? AND question_status = 'active'");
        $rep = $mysqli->prepare("UPDATE confession_chair_replies SET reply_status = 'deleted', updated_at = ? WHERE question_id = ? AND reply_status = 'active'");
    } else {
        $del = $mysqli->prepare("UPDATE confession_chair_replies SET reply_status = 'deleted', updated_at = ? WHERE reply_id = ? AND reply_status = 'active'");
        $rep = false;
    }
    if (!$del) ccChairActionFail('تعذر حذف المحتوى.');
    $del->bind_param('ii', $now, $id); $ok = $del->execute(); $del->close();
    if ($rep) { $rep->bind_param('ii', $now, $id); $rep->execute(); $rep->close(); }
    ccChairJson($ok, $ok ? 'تم حذف المحتوى من العرض مع الاحتفاظ بسجله.' : 'تعذر حذف المحتوى.');
}

function ccChairSendReport($payload) {
    global $mysqli, $data;
    $kind = isset($payload['kind']) && $payload['kind'] === 'reply' ? 'reply' : 'question';
    $id = isset($payload['id']) ? (int)$payload['id'] : 0;
    $reasonCode = isset($payload['reason']) && is_numeric($payload['reason']) ? (int)$payload['reason'] : 0;
    if (!validReport($reasonCode)) ccChairActionFail('اختر سبب البلاغ من قائمة نظام الشات الأصلي.');
    $reason = (string)$reasonCode;
    $type = 6; $reporter = (int)$data['user_id']; $post = $id; $room = $kind === 'question' ? 1 : 2; $now = time();
    // Lock the content row so a double click cannot create duplicate native reports.
    $mysqli->begin_transaction();
    if ($kind === 'question') $lock = $mysqli->prepare("SELECT member_id FROM confession_chair_questions WHERE question_id = ? AND question_status = 'active' FOR UPDATE");
    else $lock = $mysqli->prepare("SELECT member_id FROM confession_chair_replies WHERE reply_id = ? AND reply_status = 'active' FOR UPDATE");
    if (!$lock) { $mysqli->rollback(); ccChairActionFail('تعذر التحقق من المحتوى المبلّغ عنه.'); }
    $lock->bind_param('i', $post); $lock->execute(); $lock->bind_result($target);
    if (!$lock->fetch()) { $lock->close(); $mysqli->rollback(); ccChairActionFail('المحتوى غير موجود أو لم يعد متاحاً.'); }
    $lock->close(); $target = (int)$target;
    if ($target === $reporter) { $mysqli->rollback(); ccChairActionFail('لا يمكنك الإبلاغ عن محتواك الشخصي.'); }
    $dupe = $mysqli->prepare('SELECT report_id FROM boom_report WHERE report_type = ? AND report_post = ? AND report_room = ? AND report_user = ? LIMIT 1');
    if ($dupe) {
        $dupe->bind_param('iiii', $type, $post, $room, $reporter); $dupe->execute(); $dupe->store_result(); $exists = $dupe->num_rows > 0; $dupe->close();
        if ($exists) { $mysqli->commit(); ccChairJson(true, 'سبق إرسال بلاغ عن هذا المحتوى.'); }
    }
    $stmt = $mysqli->prepare('INSERT INTO boom_report (report_type, report_user, report_target, report_post, report_reason, report_date, report_room) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) { $mysqli->rollback(); ccChairActionFail('تعذر ربط البلاغ بنظام الشات الأصلي.'); }
    $stmt->bind_param('iiiisii', $type, $reporter, $target, $post, $reason, $now, $room); $ok = $stmt->execute(); $stmt->close();
    if (!$ok || !$mysqli->commit()) { $mysqli->rollback(); ccChairActionFail('لم يؤكد نظام البلاغات الأصلي استقبال البلاغ.'); }
    if (function_exists('updateStaffNotify')) updateStaffNotify();
    ccChairJson(true, 'تم إرسال البلاغ إلى نظام البلاغات الأصلي.');
}


if (!setPost('action')) ccChairActionFail('طلب غير مكتمل.');
$action = trim((string)$_POST['action']);
$settings = ccChairSettings();
if ($action !== 'save_settings' && $action !== 'notice_state' && !ccChairCanPage($data, $settings)) ccChairActionFail('ليس لديك صلاحية استخدام كرسي الاعتراف.');
$ccCanViewNotice = !empty($settings['enabled']) && (ccChairCanPage($data, $settings) || (!empty($settings['show_menu']) && ccChairRankAllowed((int)$data['user_rank'], $settings['viewer_ranks'])));
if ($action === 'notice_state' && !$ccCanViewNotice) ccChairActionFail('ليس لديك صلاحية مشاهدة إشعار كرسي الاعتراف.');
if (!ccChairRateLimit($settings, $action)) ccChairActionFail('طلبات كثيرة خلال وقت قصير. حاول مرة أخرى بعد قليل.');
$payload = array();
if (isset($_POST['payload'])) {
    $decoded = json_decode((string)$_POST['payload'], true);
    if (is_array($decoded)) $payload = $decoded;
}

switch ($action) {
    case 'state': ccChairGetState($payload); break;
    case 'notice_state': ccChairNoticeState($data, $settings); break;
    case 'search_member':
        $user = $data; $cfg = ccChairSettings();
        if (empty($cfg['add_button_enabled']) || !ccChairCanAdmin($user, $cfg, 'add_button_ranks') || !ccChairCanAdmin($user, $cfg, 'create_session_ranks')) ccChairActionFail('ليس لديك صلاحية البحث عن أعضاء لإضافتهم.');
        ccChairSearchMember(isset($payload['query']) ? $payload['query'] : ''); break;
    case 'create_session': ccChairCreateSession($payload); break;
    case 'end_session': ccChairEndSession(isset($payload['session_id']) ? $payload['session_id'] : 0); break;
    case 'submit_question': ccChairSubmitQuestion($payload); break;
    case 'submit_reply': ccChairSubmitReply($payload); break;
    case 'reaction_members': ccChairGetReactionMembers($payload); break;
    case 'toggle_reaction': ccChairToggleReaction($payload); break;
    case 'edit_question': ccChairEditDelete($payload, 'edit'); break;
    case 'delete_question': ccChairEditDelete($payload, 'delete'); break;
    case 'edit_reply': ccChairEditDelete($payload, 'edit'); break;
    case 'delete_reply': ccChairEditDelete($payload, 'delete'); break;
    case 'report': ccChairSendReport($payload); break;
    case 'save_settings': ccChairSaveTab(isset($payload['tab']) ? $payload['tab'] : '', isset($payload['settings']) ? $payload['settings'] : array()); break;
    default: ccChairActionFail('العملية المطلوبة غير مدعومة.');
}
?>
