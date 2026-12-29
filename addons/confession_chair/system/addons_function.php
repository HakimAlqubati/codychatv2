<?php
if (!defined('BOOM_ADDONS') || BOOM_ADDONS !== 'confession_chair') { die(); }

require_once __DIR__ . '/settings_defaults.php';


if (!function_exists('ccChairReactionCatalog')) {
    function ccChairReactionCatalog() {
        global $setting;
        $base = isset($setting['domain']) ? rtrim((string)$setting['domain'], '/') . '/' : '/';
        return array(
            array('id' => 1, 'label' => 'إعجاب', 'asset' => $base . 'default_images/reaction/like.svg'),
            array('id' => 2, 'label' => 'عدم إعجاب', 'asset' => $base . 'default_images/reaction/dislike.svg'),
            array('id' => 3, 'label' => 'حب', 'asset' => $base . 'default_images/reaction/love.svg'),
            array('id' => 4, 'label' => 'مضحك', 'asset' => $base . 'default_images/reaction/funny.svg')
        );
    }
}

if (!function_exists('ccChairEnsureReactionSchema')) {
    function ccChairEnsureReactionSchema() {
        global $mysqli;
        static $ready = false;
        if ($ready) return true;
        $sql = "CREATE TABLE IF NOT EXISTS confession_chair_reactions (
            reaction_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            session_id BIGINT UNSIGNED NOT NULL,
            target_type VARCHAR(10) NOT NULL,
            target_id BIGINT UNSIGNED NOT NULL,
            member_id INT UNSIGNED NOT NULL,
            reaction_type TINYINT UNSIGNED NOT NULL,
            created_at INT UNSIGNED NOT NULL,
            updated_at INT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE KEY uq_confession_reaction_member (target_type, target_id, member_id),
            KEY idx_confession_reaction_session (session_id, target_type, target_id),
            KEY idx_confession_reaction_member (member_id, session_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $ready = (bool)$mysqli->query($sql);
        return $ready;
    }
}

if (!function_exists('ccChairReactionTypeAllowed')) {
    function ccChairReactionTypeAllowed($type) {
        $type = (int)$type;
        foreach (ccChairReactionCatalog() as $reaction) {
            if ((int)$reaction['id'] === $type) return true;
        }
        return false;
    }
}

if (!function_exists('ccChairEmptyReactionSummary')) {
    function ccChairEmptyReactionSummary() {
        $counts = array();
        foreach (ccChairReactionCatalog() as $reaction) $counts[(int)$reaction['id']] = 0;
        return array('counts' => $counts, 'mine' => 0);
    }
}

if (!function_exists('ccChairReactionMap')) {
    function ccChairReactionMap($sessionId, $memberId) {
        global $mysqli;
        $map = array('question' => array(), 'reply' => array());
        if (!ccChairEnsureReactionSchema()) return $map;
        $sessionId = (int)$sessionId;
        $memberId = (int)$memberId;
        $stmt = $mysqli->prepare('SELECT target_type, target_id, reaction_type, COUNT(*) AS total_count, SUM(member_id = ?) AS mine_count FROM confession_chair_reactions WHERE session_id = ? GROUP BY target_type, target_id, reaction_type');
        if (!$stmt) return $map;
        $stmt->bind_param('ii', $memberId, $sessionId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $kind = $row['target_type'] === 'reply' ? 'reply' : 'question';
                $targetId = (int)$row['target_id'];
                $reactionType = (int)$row['reaction_type'];
                if (!isset($map[$kind][$targetId])) $map[$kind][$targetId] = ccChairEmptyReactionSummary();
                if (ccChairReactionTypeAllowed($reactionType)) {
                    $map[$kind][$targetId]['counts'][$reactionType] = (int)$row['total_count'];
                    if ((int)$row['mine_count'] > 0) $map[$kind][$targetId]['mine'] = $reactionType;
                }
            }
        }
        $stmt->close();
        return $map;
    }
}

if (!function_exists('ccChairSettings')) {
    function ccChairSettings($force = false) {
        global $mysqli;
        static $cache = null;
        if ($cache !== null && !$force) return $cache;
        $cache = ccChairDefaultSettings();
        $res = $mysqli->query("SELECT settings_json FROM confession_chair_settings WHERE settings_id = 1 LIMIT 1");
        if ($res && $res->num_rows) {
            $row = $res->fetch_assoc();
            $stored = json_decode($row['settings_json'], true);
            if (is_array($stored)) $cache = array_merge($cache, $stored);
        }
        return $cache;
    }
}

if (!function_exists('ccChairSaveSettings')) {
    function ccChairSaveSettings($settings, $actor) {
        global $mysqli;
        $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) return false;
        $now = time();
        $stmt = $mysqli->prepare('INSERT INTO confession_chair_settings (settings_id, settings_json, updated_by, updated_at) VALUES (1, ?, ?, ?) ON DUPLICATE KEY UPDATE settings_json = VALUES(settings_json), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)');
        if (!$stmt) return false;
        $actor = (int)$actor;
        $stmt->bind_param('sii', $json, $actor, $now);
        $ok = $stmt->execute();
        $stmt->close();
        if ($ok) ccChairSettings(true);
        return $ok;
    }
}

if (!function_exists('ccChairRanks')) {
    function ccChairRanks($value, $adminOnly = false) {
        $valid = array();
        foreach (rankList() as $rank) {
            $rank = (int)$rank;
            if ($rank < 0 || $rank > 100) continue;
            if ($adminOnly && $rank < 70) continue;
            $valid[] = $rank;
        }
        if (!is_array($value)) $value = array();
        $selected = array();
        foreach ($value as $rank) {
            if (!is_numeric($rank)) continue;
            $rank = (int)$rank;
            if (in_array($rank, $valid, true) && !in_array($rank, $selected, true)) $selected[] = $rank;
        }
        sort($selected, SORT_NUMERIC);
        return $selected;
    }
}

if (!function_exists('ccChairRankAllowed')) {
    function ccChairRankAllowed($rank, $list, $adminOnly = false) {
        $rank = (int)$rank;
        if ($adminOnly && $rank < 70) return false;
        return is_array($list) && in_array($rank, array_map('intval', $list), true);
    }
}

if (!function_exists('ccChairCanPage')) {
    function ccChairCanPage($user, $settings) {
        return !empty($settings['enabled']) && ccChairRankAllowed((int)$user['user_rank'], $settings['page_ranks']);
    }
}

if (!function_exists('ccChairCanAdmin')) {
    function ccChairCanAdmin($user, $settings, $key) {
        return (int)$user['user_rank'] >= 70 && ccChairRankAllowed((int)$user['user_rank'], isset($settings[$key]) ? $settings[$key] : array(), true);
    }
}

if (!function_exists('ccChairEnsureNoticeSchema')) {
    function ccChairEnsureNoticeSchema() {
        global $mysqli;
        static $ready = false;
        if ($ready) return true;
        $ready = (bool)$mysqli->query("CREATE TABLE IF NOT EXISTS confession_chair_notice_reads (
            user_id INT UNSIGNED NOT NULL PRIMARY KEY,
            last_seen_session_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            updated_at INT UNSIGNED NOT NULL DEFAULT 0,
            KEY idx_confession_notice_seen (last_seen_session_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        return $ready;
    }
}

if (!function_exists('ccChairNoticeLastSeen')) {
    function ccChairNoticeLastSeen($userId) {
        global $mysqli;
        if (!ccChairEnsureNoticeSchema()) return 0;
        $userId = (int)$userId;
        $stmt = $mysqli->prepare('SELECT last_seen_session_id FROM confession_chair_notice_reads WHERE user_id = ? LIMIT 1');
        if (!$stmt) return 0;
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->bind_result($lastSeen);
        $found = $stmt->fetch();
        $stmt->close();
        if ($found) return (int)$lastSeen;
        $latest = 0;
        $latestResult = $mysqli->query('SELECT MAX(session_id) AS latest_id FROM confession_chair_sessions');
        if ($latestResult && ($latestRow = $latestResult->fetch_assoc())) $latest = (int)$latestRow['latest_id'];
        // A first-time visitor sees only the newest chair session, avoiding an old-history backlog.
        // This also keeps the badge visible when the member was offline during the 10-second banner.
        $initialSeen = max(0, $latest - 1);
        $insert = $mysqli->prepare('INSERT IGNORE INTO confession_chair_notice_reads (user_id, last_seen_session_id, updated_at) VALUES (?, ?, ?)');
        if ($insert) {
            $now = time();
            $insert->bind_param('iii', $userId, $initialSeen, $now);
            $insert->execute();
            $insert->close();
        }
        return $initialSeen;
    }
}

if (!function_exists('ccChairMarkNoticesSeen')) {
    function ccChairMarkNoticesSeen($userId) {
        global $mysqli;
        if (!ccChairEnsureNoticeSchema()) return false;
        $userId = (int)$userId;
        if ($userId < 1) return false;
        $latest = 0;
        $result = $mysqli->query('SELECT MAX(session_id) AS latest_id FROM confession_chair_sessions');
        if ($result && ($row = $result->fetch_assoc())) $latest = (int)$row['latest_id'];
        $now = time();
        $stmt = $mysqli->prepare('INSERT INTO confession_chair_notice_reads (user_id, last_seen_session_id, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_seen_session_id = GREATEST(last_seen_session_id, VALUES(last_seen_session_id)), updated_at = VALUES(updated_at)');
        if (!$stmt) return false;
        $stmt->bind_param('iii', $userId, $latest, $now);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('ccChairNoticeState')) {
    function ccChairNoticeState($user, $settings) {
        global $mysqli;
        $userId = (int)$user['user_id'];
        $lastSeen = ccChairNoticeLastSeen($userId);
        $unread = 0;
        $stmt = $mysqli->prepare('SELECT COUNT(*) FROM confession_chair_sessions WHERE session_id > ?');
        if ($stmt) {
            $stmt->bind_param('i', $lastSeen);
            $stmt->execute();
            $stmt->bind_result($unread);
            $stmt->fetch();
            $stmt->close();
        }
        $active = ccChairActiveSession();
        $member = !empty($active) ? ccChairUser((int)$active['chair_member_id']) : array();
        $startAt = !empty($active) ? (int)$active['start_at'] : 0;
        $elapsed = $startAt > 0 ? max(0, time() - $startAt) : CC_CHAIR_START_NOTICE_SECONDS;
        $isUnreadActive = !empty($active) && (int)$active['session_id'] > $lastSeen;
        $canOpen = ccChairCanPage($user, $settings);
        $showBanner = $canOpen && !empty($settings['start_notice_enabled']) && $isUnreadActive && $elapsed < CC_CHAIR_START_NOTICE_SECONDS;
        ccChairJson(true, '', array(
            'unread_count' => (int)$unread,
            'show_banner' => $showBanner,
            'session_id' => !empty($active) ? (int)$active['session_id'] : 0,
            'member_name' => !empty($member['user_name']) ? (string)$member['user_name'] : 'عضو',
            'elapsed_seconds' => $elapsed,
            'remaining_seconds' => max(0, CC_CHAIR_START_NOTICE_SECONDS - $elapsed),
            'can_open' => $canOpen,
            'start_notice_text' => isset($settings['start_notice_text']) ? (string)$settings['start_notice_text'] : 'بدأ كرسي الاعتراف مع {member}',
            'start_notice_height' => max(32, min(100, (int)$settings['start_notice_height'])),
            'start_notice_bg' => isset($settings['start_notice_bg']) ? (string)$settings['start_notice_bg'] : '#D8A52B',
            'start_notice_text_color' => isset($settings['start_notice_text_color']) ? (string)$settings['start_notice_text_color'] : '#201600',
            'badge_enabled' => !empty($settings['badge_enabled']),
            'badge_size' => max(14, min(44, (int)$settings['badge_size'])),
            'badge_font_size' => max(8, min(24, (int)$settings['badge_font_size'])),
            'badge_bg' => isset($settings['badge_bg']) ? (string)$settings['badge_bg'] : '#D8A52B',
            'badge_text_color' => isset($settings['badge_text_color']) ? (string)$settings['badge_text_color'] : '#17120A'
        ));
    }
}

if (!function_exists('ccChairJson')) {
    function ccChairJson($ok, $message, $extra = array()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge(array('ok' => (bool)$ok, 'message' => (string)$message), $extra), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}

if (!function_exists('ccChairText')) {
    function ccChairText($value, $max) {
        $value = str_replace(array("\r\n", "\r"), "\n", (string)$value);
        $value = strip_tags($value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        $value = trim($value);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($value === '' || $length > (int)$max) return false;
        return $value;
    }
}

if (!function_exists('ccChairExpireSession')) {
    function ccChairExpireSession() {
        global $mysqli;
        $now = time();
        $stmt = $mysqli->prepare("UPDATE confession_chair_sessions SET session_status = 'ended', session_active_lock = NULL, ended_at = ? WHERE session_status = 'active' AND end_at <= ?");
        if ($stmt) {
            $stmt->bind_param('ii', $now, $now);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('ccChairActiveSession')) {
    function ccChairActiveSession() {
        global $mysqli;
        ccChairExpireSession();
        $res = $mysqli->query("SELECT * FROM confession_chair_sessions WHERE session_status = 'active' AND session_active_lock = 1 LIMIT 1");
        if ($res && $res->num_rows) return $res->fetch_assoc();
        return array();
    }
}

if (!function_exists('ccChairUser')) {
    function ccChairUser($id) {
        global $mysqli;
        $id = (int)$id;
        if ($id < 1) return array();
        $stmt = $mysqli->prepare('SELECT user_id, user_name, user_rank, user_tumb, user_bot FROM boom_users WHERE user_id = ? LIMIT 1');
        if (!$stmt) return array();
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : array();
        $stmt->close();
        return $user ? $user : array();
    }
}


if (!function_exists('ccChairAvatar')) {
    function ccChairAvatar($thumbnail) {
        global $setting;
        $base = isset($setting['domain']) ? rtrim((string)$setting['domain'], '/') . '/' : '/';
        $thumb = basename((string)$thumbnail);
        if ($thumb === '') $thumb = 'default_avatar.png';
        $folder = stripos($thumb, 'default') !== false ? 'default_images/avatar/' : 'avatar/';
        return $base . $folder . rawurlencode($thumb);
    }
}

if (!function_exists('ccChairMemberView')) {
    function ccChairMemberView($user) {
        if (empty($user)) return array();
        return array(
            'id' => (int)$user['user_id'],
            'name' => (string)$user['user_name'],
            'rank' => (int)$user['user_rank'],
            'role' => rankTitle((int)$user['user_rank']),
            'avatar' => ccChairAvatar($user['user_tumb'])
        );
    }
}

if (!function_exists('ccChairNotify')) {
    function ccChairNotify($target, $actor, $message, $sessionId, $questionId, $kind) {
        global $mysqli, $data, $setting;
        $target = (int)$target;
        if ($target < 1 || $target === (int)$actor) return false;
        $now = time();
        $source = 'confession_chair';
        $type = 'custom';
        $icon = 'post';
        $class = 'cc_chair_notification';
        $meta = 'data-session="' . (int)$sessionId . '" data-question="' . (int)$questionId . '" data-kind="' . (($kind === 'reply') ? 'reply' : 'question') . '"';
        $notifier = (int)$actor;
        $stmt = $mysqli->prepare('INSERT INTO boom_notification (notifier, notified, notify_type, notify_date, notify_source, notify_id, notify_rank, notify_delay, notify_reason, notify_custom, notify_custom2, notify_icon, notify_class, notify_data) VALUES (?, ?, ?, ?, ?, ?, 0, 0, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) return false;
        $ref = (int)$questionId;
        $empty = '';
        $stmt->bind_param('iisisissssss', $notifier, $target, $type, $now, $source, $ref, $empty, $message, $empty, $icon, $class, $meta);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('ccChairRateLimit')) {
    function ccChairRateLimit($settings, $action) {
        if (in_array($action, array('state', 'notice_state', 'save_settings'), true)) return true;
        $window = max(10, min(300, (int)$settings['rate_limit_window']));
        $limit = max(5, min(100, (int)$settings['rate_limit_max']));
        global $data;
        $rateUserId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
        $key = 'cc_chair_rate_' . $rateUserId;
        $now = time();
        $items = isset($_SESSION[$key]) && is_array($_SESSION[$key]) ? $_SESSION[$key] : array();
        $items = array_values(array_filter($items, function($stamp) use ($now, $window) { return (int)$stamp > $now - $window; }));
        if (count($items) >= $limit) {
            $_SESSION[$key] = $items;
            return false;
        }
        $items[] = $now;
        $_SESSION[$key] = $items;
        return true;
    }
}

if (!function_exists('ccChairIsOwnerContent')) {
    function ccChairIsOwnerContent($kind, $id, $userId) {
        global $mysqli;
        $id = (int)$id; $userId = (int)$userId;
        if ($kind === 'question') {
            $stmt = $mysqli->prepare("SELECT question_id FROM confession_chair_questions WHERE question_id = ? AND member_id = ? AND question_status = 'active' LIMIT 1");
        } else {
            $stmt = $mysqli->prepare("SELECT reply_id FROM confession_chair_replies WHERE reply_id = ? AND member_id = ? AND reply_status = 'active' LIMIT 1");
        }
        if (!$stmt) return false;
        $stmt->bind_param('ii', $id, $userId);
        $stmt->execute(); $stmt->store_result(); $ok = $stmt->num_rows > 0; $stmt->close();
        return $ok;
    }
}

if (!function_exists('ccChairReportInfo')) {
    function ccChairReportInfo($kind, $contentId) {
        global $mysqli;
        $contentId = (int)$contentId;
        if ($kind === 'question') {
            $stmt = $mysqli->prepare("SELECT question_id AS content_id, session_id, member_id AS owner_id, question_text AS content_text FROM confession_chair_questions WHERE question_id = ? AND question_status = 'active' LIMIT 1");
        } else if ($kind === 'reply') {
            $stmt = $mysqli->prepare("SELECT reply_id AS content_id, session_id, member_id AS owner_id, reply_text AS content_text FROM confession_chair_replies WHERE reply_id = ? AND reply_status = 'active' LIMIT 1");
        } else return array();
        if (!$stmt) return array();
        $stmt->bind_param('i', $contentId); $stmt->execute(); $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : array(); $stmt->close();
        return $row ? $row : array();
    }
}
?>
