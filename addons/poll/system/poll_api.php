<?php
$load_addons = 'poll';
require(__DIR__ . '/../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
if(empty($addons) || (int)$addons['custom10'] !== 1 || !boomAllow(0)){
    echo boomCode(0, array('message' => 'الإضافة غير متاحة.'));
    die();
}
session_write_close();

function pollReply($code, $message = '', $extra = array()){
    $data = array_merge(array('message' => $message), $extra);
    echo boomCode($code, $data);
    die();
}
function pollValue($key, $default = 0){
    global $addons;
    $value = isset($addons[$key]) ? $addons[$key] : $default;
    return is_numeric($value) ? (int)$value : (int)$default;
}
function pollCreateRank(){
    // Every CodyChat staff rank (70+) can create, end and reopen polls.
    return 70;
}
function pollCanViewVoters(){
    return pollValue('custom6', 1) === 1 || pollCanManage();
}
function pollTextLength($value){
    if(function_exists('mb_strlen')){ return mb_strlen($value, 'UTF-8'); }
    if(preg_match_all('/./us', (string)$value, $matches)){ return count($matches[0]); }
    return strlen((string)$value);
}
function pollTextLower($value){
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}
function pollBindDynamic($statement, $types, &$params){
    $arguments = array();
    $arguments[] = &$types;
    foreach($params as $key => &$value){ $arguments[] = &$value; }
    unset($value);
    return call_user_func_array(array($statement, 'bind_param'), $arguments);
}
function pollCanManage(){
    global $data;
    // CodyChat staff ranks are 70, 80, 90 and 100; rank 999 is the system 'nobody' rank.
    return isset($data['user_rank']) && (int)$data['user_rank'] >= pollCreateRank() && (int)$data['user_rank'] <= 100;
}
function pollExpireOld(){
    global $mysqli;
    $now = time();
    $stmt = $mysqli->prepare("UPDATE boom_polls SET poll_status = 0, poll_closed = ? WHERE poll_status = 1 AND poll_ends > 0 AND poll_ends <= ?");
    if($stmt){ $stmt->bind_param('ii', $now, $now); $stmt->execute(); $stmt->close(); }
}
function pollLoadList(){
    global $mysqli, $data;
    pollExpireOld();
    $showClosed = pollValue('custom8', 1) === 1;
    $where = $showClosed ? '' : 'WHERE p.poll_status = 1';
    $sql = "SELECT p.*, u.user_name AS creator_name
            FROM boom_polls p LEFT JOIN boom_users u ON u.user_id = p.poll_creator
            $where ORDER BY p.poll_status DESC, p.poll_created DESC LIMIT 30";
    $result = $mysqli->query($sql);
    if(!$result){ pollReply(0, 'تعذر تحميل التصويتات.'); }
    $pollRows = array();
    $pollIds = array();
    while($row = $result->fetch_assoc()){
        $pollRows[] = $row;
        $pollIds[] = (int)$row['poll_id'];
    }
    $result->free();
    if(empty($pollRows)){
        pollReply(1, '', array(
            'polls' => array(),
            'can_manage' => pollCanManage(),
            'can_view_voters' => pollCanViewVoters(),
            'max_options' => max(2, min(12, pollValue('custom4', 8))),
            'default_duration' => in_array(pollValue('custom3', 45), array(0,45,120,300), true) ? pollValue('custom3',45) : 45,
            'allow_change' => pollValue('custom7', 1) === 1
        ));
    }

    // IDs are cast to integers above before being interpolated into this IN() list.
    $idList = implode(',', $pollIds);
    $optionsByPoll = array();
    $canViewVoters = pollCanViewVoters();
    $previewSelect = $canViewVoters ? "GROUP_CONCAT(u.user_tumb ORDER BY v.vote_date DESC SEPARATOR ',')" : 'NULL';
    $optionSql = "SELECT o.poll_id, o.option_id, o.option_text, o.option_order,
                         COUNT(v.vote_id) AS vote_count,
                         $previewSelect AS preview_tumbs
                  FROM boom_poll_options o
                  LEFT JOIN boom_poll_votes v ON v.option_id = o.option_id
                  LEFT JOIN boom_users u ON u.user_id = v.user_id
                  WHERE o.poll_id IN ($idList)
                  GROUP BY o.poll_id, o.option_id, o.option_text, o.option_order
                  ORDER BY o.poll_id ASC, o.option_order ASC, o.option_id ASC";
    $optionResult = $mysqli->query($optionSql);
    if(!$optionResult){ pollReply(0, 'تعذر تحميل خيارات التصويت.'); }
    while($option = $optionResult->fetch_assoc()){
        $pollId = (int)$option['poll_id'];
        $count = (int)$option['vote_count'];
        $preview = array();
        if($canViewVoters && !empty($option['preview_tumbs'])){
            $thumbs = explode(',', $option['preview_tumbs']);
            foreach(array_slice($thumbs, 0, 5) as $thumb){
                if($thumb !== ''){ $preview[] = array('name' => '', 'avatar' => myAvatar($thumb)); }
            }
        }
        if(!isset($optionsByPoll[$pollId])){ $optionsByPoll[$pollId] = array(); }
        $optionsByPoll[$pollId][] = array(
            'id' => (int)$option['option_id'],
            'label' => $option['option_text'],
            'count' => $count,
            'preview' => $preview,
            'preview_hidden' => !$canViewVoters
        );
    }
    $optionResult->free();

    $myVotes = array();
    $uid = (int)$data['user_id'];
    $voteStmt = $mysqli->prepare("SELECT poll_id, option_id FROM boom_poll_votes WHERE user_id = ? AND poll_id IN ($idList)");
    if(!$voteStmt){ pollReply(0, 'تعذر تجهيز قراءة تصويتك السابق.'); }
    $voteStmt->bind_param('i', $uid);
    if(!$voteStmt->execute()){
        $voteStmt->close();
        pollReply(0, 'تعذر قراءة تصويتك السابق.');
    }
    $voteStmt->bind_result($votedPollId, $votedOptionId);
    while($voteStmt->fetch()){ $myVotes[(int)$votedPollId] = (int)$votedOptionId; }
    $voteStmt->close();

    $polls = array();
    $now = time();
    foreach($pollRows as $poll){
        $pollId = (int)$poll['poll_id'];
        $options = isset($optionsByPoll[$pollId]) ? $optionsByPoll[$pollId] : array();
        $totalVotes = 0;
        $topVotes = 0;
        foreach($options as $option){
            $totalVotes += (int)$option['count'];
            $topVotes = max($topVotes, (int)$option['count']);
        }
        foreach($options as &$option){
            $option['percent'] = $totalVotes > 0 ? (int)round(($option['count'] / $totalVotes) * 100) : 0;
            $option['winner'] = $topVotes > 0 && (int)$option['count'] === $topVotes;
        }
        unset($option);
        $isOpen = (int)$poll['poll_status'] === 1;
        $remaining = $isOpen && (int)$poll['poll_ends'] > 0 ? max(0, (int)$poll['poll_ends'] - $now) : ($isOpen ? -1 : 0);
        $polls[] = array(
            'id' => $pollId,
            'question' => $poll['poll_question'],
            'created_by' => $poll['creator_name'] ? $poll['creator_name'] : 'عضو محذوف',
            'created_at' => (int)$poll['poll_created'],
            'duration' => (int)$poll['poll_duration'],
            'is_open' => $isOpen,
            'remaining' => $remaining,
            'total' => $totalVotes,
            'my_vote' => isset($myVotes[$pollId]) ? $myVotes[$pollId] : 0,
            'options' => $options
        );
    }
    pollReply(1, '', array(
        'polls' => $polls,
        'can_manage' => pollCanManage(),
        'can_view_voters' => $canViewVoters,
        'max_options' => max(2, min(12, pollValue('custom4', 8))),
        'default_duration' => in_array(pollValue('custom3', 45), array(0,45,120,300), true) ? pollValue('custom3',45) : 45,
        'allow_change' => pollValue('custom7', 1) === 1
    ));
}
function pollCreate(){
    global $mysqli, $data;
    if(!pollCanManage()){ pollReply(0, 'لا تملك صلاحية إنشاء التصويت.'); }
    $question = isset($_POST['question']) && is_string($_POST['question']) ? trim($_POST['question']) : '';
    $duration = isset($_POST['duration']) ? (int)$_POST['duration'] : pollValue('custom3',45);
    $allowedDurations = array(0,45,120,300);
    if(pollTextLength($question) < 3 || pollTextLength($question) > 240){ pollReply(0, 'يجب أن يكون السؤال بين 3 و240 حرفاً.'); }
    if(!in_array($duration, $allowedDurations, true)){ pollReply(0, 'مدة التصويت غير صحيحة.'); }
    $optionsJson = isset($_POST['options']) && is_string($_POST['options']) ? $_POST['options'] : '';
    if($optionsJson === '' || strlen($optionsJson) > 20000){ pollReply(0, 'خيارات التصويت غير صحيحة.'); }
    $rawOptions = json_decode($optionsJson, true);
    if(!is_array($rawOptions)){ pollReply(0, 'خيارات التصويت غير صحيحة.'); }
    $maxOptions = max(2, min(12, pollValue('custom4',8)));
    $options = array();
    foreach($rawOptions as $raw){
        if(!is_string($raw) && !is_numeric($raw)){ pollReply(0, 'أحد خيارات التصويت غير صالح.'); }
        $text = trim((string)$raw);
        if($text === ''){ continue; }
        if(pollTextLength($text) > 160){ pollReply(0, 'لا يمكن أن يتجاوز الخيار 160 حرفاً.'); }
        $key = pollTextLower($text);
        if(!in_array($key, array_map(function($v){ return pollTextLower($v); }, $options), true)){ $options[] = $text; }
    }
    if(count($options) < 2){ pollReply(0, 'أضف خيارين على الأقل.'); }
    if(count($options) > $maxOptions){ pollReply(0, 'تجاوزت الحد الأقصى لعدد الخيارات.'); }
    pollExpireOld();
    $maxActive = pollValue('custom5', 10);
    if($maxActive > 0){
        $activeResult = $mysqli->query("SELECT COUNT(*) AS active_count FROM boom_polls WHERE poll_status = 1");
        if(!$activeResult){ pollReply(0, 'تعذر التحقق من عدد التصويتات النشطة.'); }
        $activeRow = $activeResult->fetch_assoc();
        $activeResult->free();
        if((int)$activeRow['active_count'] >= $maxActive){ pollReply(0, 'تم الوصول إلى الحد الأقصى للتصويتات النشطة.'); }
    }
    $now = time();
    $ends = $duration > 0 ? $now + $duration : 0;
    $creator = (int)$data['user_id'];
    $mysqli->begin_transaction();
    $stmt = $mysqli->prepare("INSERT INTO boom_polls (poll_question, poll_creator, poll_created, poll_duration, poll_started, poll_ends, poll_status, poll_closed) VALUES (?, ?, ?, ?, ?, ?, 1, 0)");
    if(!$stmt){ $mysqli->rollback(); pollReply(0, 'تعذر إنشاء التصويت.'); }
    $stmt->bind_param('siiiii', $question, $creator, $now, $duration, $now, $ends);
    if(!$stmt->execute()){ $stmt->close(); $mysqli->rollback(); pollReply(0, 'تعذر حفظ التصويت.'); }
    $pollId = (int)$stmt->insert_id;
    $stmt->close();
    $optionStmt = $mysqli->prepare("INSERT INTO boom_poll_options (poll_id, option_text, option_order) VALUES (?, ?, ?)");
    if(!$optionStmt){ $mysqli->rollback(); pollReply(0, 'تعذر حفظ الخيارات.'); }
    foreach($options as $index => $label){
        $order = $index + 1;
        $optionStmt->bind_param('isi', $pollId, $label, $order);
        if(!$optionStmt->execute()){
            $optionStmt->close();
            $mysqli->rollback();
            pollReply(0, 'تعذر حفظ جميع الخيارات.');
        }
    }
    $optionStmt->close();
    if(!$mysqli->commit()){ $mysqli->rollback(); pollReply(0, 'تعذر اعتماد التصويت.'); }
    pollReply(1, 'تم إنشاء التصويت بنجاح.', array('poll_id' => $pollId));
}
function pollVote(){
    global $mysqli, $data;
    $pollId = isset($_POST['poll_id']) ? (int)$_POST['poll_id'] : 0;
    $optionId = isset($_POST['option_id']) ? (int)$_POST['option_id'] : 0;
    $uid = (int)$data['user_id'];
    if($pollId < 1 || $optionId < 1){ pollReply(0, 'اختيار التصويت غير صالح.'); }
    $mysqli->begin_transaction();
    $pollStmt = $mysqli->prepare("SELECT poll_status, poll_ends FROM boom_polls WHERE poll_id = ? FOR UPDATE");
    if(!$pollStmt){ $mysqli->rollback(); pollReply(0, 'تعذر تنفيذ التصويت.'); }
    $pollStmt->bind_param('i', $pollId);
    if(!$pollStmt->execute()){
        $pollStmt->close(); $mysqli->rollback(); pollReply(0, 'تعذر التحقق من حالة التصويت.');
    }
    $pollStmt->bind_result($status, $ends);
    $exists = $pollStmt->fetch();
    $pollStmt->close();
    if(!$exists || (int)$status !== 1 || ((int)$ends > 0 && (int)$ends <= time())){
        $mysqli->rollback();
        if($exists && (int)$status === 1 && (int)$ends > 0 && (int)$ends <= time()){
            $closedAt = time();
            $expireStmt = $mysqli->prepare("UPDATE boom_polls SET poll_status = 0, poll_closed = ? WHERE poll_id = ? AND poll_status = 1 AND poll_ends > 0 AND poll_ends <= ?");
            if($expireStmt){ $expireStmt->bind_param('iii', $closedAt, $pollId, $closedAt); $expireStmt->execute(); $expireStmt->close(); }
        }
        pollReply(0, 'انتهى التصويت.');
    }
    $optStmt = $mysqli->prepare("SELECT option_id FROM boom_poll_options WHERE option_id = ? AND poll_id = ? LIMIT 1");
    if(!$optStmt){ $mysqli->rollback(); pollReply(0, 'تعذر التحقق من الخيار.'); }
    $optStmt->bind_param('ii', $optionId, $pollId);
    if(!$optStmt->execute()){
        $optStmt->close(); $mysqli->rollback(); pollReply(0, 'تعذر التحقق من الخيار.');
    }
    $optStmt->store_result();
    $validOption = $optStmt->num_rows > 0;
    $optStmt->close();
    if(!$validOption){ $mysqli->rollback(); pollReply(0, 'الخيار المحدد غير تابع لهذا التصويت.'); }
    $oldStmt = $mysqli->prepare("SELECT option_id FROM boom_poll_votes WHERE poll_id = ? AND user_id = ? FOR UPDATE");
    if(!$oldStmt){ $mysqli->rollback(); pollReply(0, 'تعذر التحقق من تصويتك السابق.'); }
    $oldStmt->bind_param('ii', $pollId, $uid);
    if(!$oldStmt->execute()){
        $oldStmt->close(); $mysqli->rollback(); pollReply(0, 'تعذر التحقق من تصويتك السابق.');
    }
    $oldStmt->bind_result($oldOption);
    $hasOld = $oldStmt->fetch();
    $oldStmt->close();
    $allowChange = pollValue('custom7', 1) === 1;
    if($hasOld && !$allowChange && (int)$oldOption !== $optionId){
        $mysqli->rollback();
        pollReply(0, 'تغيير التصويت غير متاح.');
    }
    if($hasOld && (int)$oldOption === $optionId && $allowChange){
        $del = $mysqli->prepare("DELETE FROM boom_poll_votes WHERE poll_id = ? AND user_id = ?");
        if(!$del){ $mysqli->rollback(); pollReply(0, 'تعذر تعديل صوتك.'); }
        $del->bind_param('ii', $pollId, $uid);
        $ok = $del->execute();
        $del->close();
        $message = 'تم إلغاء صوتك.';
    }
    else if($hasOld){
        $update = $mysqli->prepare("UPDATE boom_poll_votes SET option_id = ?, vote_date = ? WHERE poll_id = ? AND user_id = ?");
        if(!$update){ $mysqli->rollback(); pollReply(0, 'تعذر تعديل صوتك.'); }
        $now = time();
        $update->bind_param('iiii', $optionId, $now, $pollId, $uid);
        $ok = $update->execute();
        $update->close();
        $message = 'تم تحديث تصويتك.';
    }
    else {
        $insert = $mysqli->prepare("INSERT INTO boom_poll_votes (poll_id, option_id, user_id, vote_date) VALUES (?, ?, ?, ?)");
        if(!$insert){ $mysqli->rollback(); pollReply(0, 'تعذر تسجيل صوتك.'); }
        $now = time();
        $insert->bind_param('iiii', $pollId, $optionId, $uid, $now);
        $ok = $insert->execute();
        $insert->close();
        $message = 'تم تسجيل صوتك.';
    }
    if(empty($ok)){ $mysqli->rollback(); pollReply(0, 'تعذر تسجيل التصويت.'); }
    if(!$mysqli->commit()){
        $mysqli->rollback();
        pollReply(0, 'تعذر اعتماد التصويت.');
    }
    pollReply(1, $message);
}
function pollSetState($state){
    global $mysqli;
    if(!pollCanManage()){ pollReply(0, 'هذه العملية متاحة للرتب الإدارية فقط.'); }
    $pollId = isset($_POST['poll_id']) ? (int)$_POST['poll_id'] : 0;
    if($pollId < 1){ pollReply(0, 'التصويت غير صالح.'); }
    $stmt = $mysqli->prepare("SELECT poll_duration FROM boom_polls WHERE poll_id = ? LIMIT 1");
    if(!$stmt){ pollReply(0, 'تعذر تحميل التصويت.'); }
    $stmt->bind_param('i', $pollId);
    $stmt->execute();
    $stmt->bind_result($duration);
    $found = $stmt->fetch();
    $stmt->close();
    if(!$found){ pollReply(0, 'التصويت غير موجود.'); }
    $now = time();
    if($state === 'reopen'){
        pollExpireOld();
        $maxActive = max(1, pollValue('custom5', 10));
        $activeStmt = $mysqli->prepare("SELECT COUNT(*) FROM boom_polls WHERE poll_status = 1 AND poll_id <> ?");
        if(!$activeStmt){ pollReply(0, 'تعذر التحقق من حد التصويتات النشطة.'); }
        $activeStmt->bind_param('i', $pollId);
        if(!$activeStmt->execute()){
            $activeStmt->close(); pollReply(0, 'تعذر التحقق من حد التصويتات النشطة.');
        }
        $activeStmt->bind_result($activeCount); $activeStmt->fetch(); $activeStmt->close();
        if((int)$activeCount >= $maxActive){ pollReply(0, 'وصلت التصويتات النشطة إلى الحد الذي حدده المدير.'); }
    }
    if($state === 'end'){
        $update = $mysqli->prepare("UPDATE boom_polls SET poll_status = 0, poll_closed = ?, poll_ends = 0 WHERE poll_id = ?");
        if(!$update){ pollReply(0, 'تعذر تجهيز تحديث حالة التصويت.'); }
        $update->bind_param('ii', $now, $pollId);
        $message = 'تم إنهاء التصويت.';
    }
    else {
        $newEnd = (int)$duration > 0 ? $now + (int)$duration : 0;
        $update = $mysqli->prepare("UPDATE boom_polls SET poll_status = 1, poll_started = ?, poll_ends = ?, poll_closed = 0 WHERE poll_id = ?");
        if(!$update){ pollReply(0, 'تعذر تجهيز تحديث حالة التصويت.'); }
        $update->bind_param('iii', $now, $newEnd, $pollId);
        $message = 'تمت إعادة فتح التصويت.';
    }
    $ok = $update->execute();
    $update->close();
    pollReply($ok ? 1 : 0, $ok ? $message : 'تعذر تحديث حالة التصويت.');
}
function pollLoadVoters(){
    global $mysqli;
    if(pollValue('custom6', 1) !== 1 && !pollCanManage()){ pollReply(0, 'عرض أسماء المصوتين غير متاح.'); }
    $optionId = isset($_POST['option_id']) ? (int)$_POST['option_id'] : 0;
    $page = isset($_POST['page']) ? min(100000, max(0, (int)$_POST['page'])) : 0;
    $role = isset($_POST['role']) && is_string($_POST['role']) ? $_POST['role'] : 'all';
    if(!in_array($role, array('all','featured','member'), true)){ $role = 'all'; }
    $search = isset($_POST['search']) && is_string($_POST['search']) ? trim($_POST['search']) : '';
    if(function_exists('mb_substr')){ $search = mb_substr($search, 0, 80, 'UTF-8'); } else { $search = substr($search, 0, 240); }
    if($optionId < 1){ pollReply(0, 'الخيار غير صالح.'); }
    $validStmt = $mysqli->prepare("SELECT option_id FROM boom_poll_options WHERE option_id = ? LIMIT 1");
    if(!$validStmt){ pollReply(0, 'تعذر التحقق من الخيار.'); }
    $validStmt->bind_param('i', $optionId);
    if(!$validStmt->execute()){
        $validStmt->close(); pollReply(0, 'تعذر التحقق من الخيار.');
    }
    $validStmt->store_result();
    $validOption = $validStmt->num_rows > 0; $validStmt->close();
    if(!$validOption){ pollReply(0, 'الخيار غير موجود.'); }
    $conditions = array('v.option_id = ?');
    $types = 'i';
    $params = array($optionId);
    if($role === 'featured'){
        $conditions[] = 'u.user_rank IN (50,70,80,90,100)';
    }
    else if($role === 'member'){
        $conditions[] = 'u.user_rank = 1';
    }
    if($search !== ''){
        $conditions[] = 'u.user_name LIKE ?';
        $types .= 's';
        $params[] = '%' . $search . '%';
    }
    $where = implode(' AND ', $conditions);
    $countSql = "SELECT COUNT(*) FROM boom_poll_votes v INNER JOIN boom_users u ON u.user_id = v.user_id WHERE $where";
    $countStmt = $mysqli->prepare($countSql);
    if(!$countStmt){ pollReply(0, 'تعذر تجهيز إحصاء المصوتين.'); }
    if(!pollBindDynamic($countStmt, $types, $params)){ $countStmt->close(); pollReply(0, 'تعذر تجهيز قائمة المصوتين.'); }
    if(!$countStmt->execute()){
        $countStmt->close();
        pollReply(0, 'تعذر إحصاء المصوتين.');
    }
    $countStmt->bind_result($total);
    $countStmt->fetch();
    $countStmt->close();
    $offset = $page * 40;
    $sql = "SELECT u.user_name, u.user_tumb, u.user_rank, v.vote_date FROM boom_poll_votes v INNER JOIN boom_users u ON u.user_id = v.user_id WHERE $where ORDER BY v.vote_date DESC LIMIT 40 OFFSET " . (int)$offset;
    $stmt = $mysqli->prepare($sql);
    if(!$stmt){ pollReply(0, 'تعذر تجهيز قائمة المصوتين.'); }
    if(!pollBindDynamic($stmt, $types, $params)){ $stmt->close(); pollReply(0, 'تعذر تجهيز قائمة المصوتين.'); }
    if(!$stmt->execute()){
        $stmt->close();
        pollReply(0, 'تعذر تحميل المصوتين.');
    }
    $stmt->bind_result($voterName, $voterTumb, $voterRank, $voterDate);
    $voters = array();
    while($stmt->fetch()){
        $rank = (int)$voterRank;
        $voters[] = array(
            'name' => $voterName,
            'avatar' => myAvatar($voterTumb),
            'rank' => rankTitle($rank),
            'featured' => in_array($rank, array(50,70,80,90,100), true),
            'time' => date('d/m H:i', (int)$voterDate)
        );
    }
    $stmt->close();
    pollReply(1, '', array('voters' => $voters, 'total' => (int)$total, 'has_more' => ($offset + count($voters)) < (int)$total));
}

$action = isset($_POST['action']) ? (string)$_POST['action'] : '';
switch($action){
    case 'list': pollLoadList(); break;
    case 'create': pollCreate(); break;
    case 'vote': pollVote(); break;
    case 'end': pollSetState('end'); break;
    case 'reopen': pollSetState('reopen'); break;
    case 'voters': pollLoadVoters(); break;
    default: pollReply(0, 'طلب غير معروف.');
}
?>
