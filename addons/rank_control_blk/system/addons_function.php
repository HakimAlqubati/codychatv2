<?php
/**
 * Rank Control BLK compatibility engine for CodyChat 11.
 * Loaded from system/function_sranking.php when the add-on is present.
 * All database access is deferred until a request has an active connection.
 */
if (!function_exists('rankControlTablesReady')) {
    function rankControlTablesReady() {
        global $mysqli;
        static $ready = null;
        if ($ready !== null) return $ready;
        if (!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
        $required = array('rank_control_settings','rank_control_ranks','rank_control_permissions','rank_control_owners','rank_control_audit');
        foreach ($required as $table) {
            $stmt = $mysqli->prepare('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
            if (!$stmt) { $ready = false; return false; }
            $stmt->bind_param('s', $table);
            $stmt->execute();
            $stmt->store_result();
            $found = $stmt->num_rows > 0;
            $stmt->close();
            if (!$found) { $ready = false; return false; }
        }
        $ready = true;
        return true;
    }
}

if (!function_exists('rankControlCache')) {
    function rankControlCache($refresh = false) {
        global $mysqli;
        static $cache = null;
        if ($refresh) $cache = null;
        if ($cache !== null) return $cache;
        $cache = array('settings'=>array(), 'ranks'=>array(), 'permissions'=>array(), 'owners'=>array());
        if (!rankControlTablesReady() || !isset($mysqli) || !($mysqli instanceof mysqli)) return $cache;
        $q = @$mysqli->query("SELECT * FROM rank_control_settings WHERE id = 1 LIMIT 1");
        if ($q && $q->num_rows) $cache['settings'] = $q->fetch_assoc();
        $q = @$mysqli->query("SELECT * FROM rank_control_ranks ORDER BY rank_value ASC");
        if ($q) while ($r = $q->fetch_assoc()) $cache['ranks'][(int)$r['rank_value']] = $r;
        $q = @$mysqli->query("SELECT * FROM rank_control_permissions");
        if ($q) while ($r = $q->fetch_assoc()) $cache['permissions'][(int)$r['rank_value']] = $r;
        $q = @$mysqli->query("SELECT * FROM rank_control_owners");
        if ($q) while ($r = $q->fetch_assoc()) $cache['owners'][(int)$r['user_id']] = $r;
        return $cache;
    }
}

if (!function_exists('rankControlIsActive')) {
    function rankControlIsActive() {
        global $mysqli;
        static $active = null;
        if ($active !== null) return $active;
        if (!rankControlTablesReady() || !isset($mysqli) || !($mysqli instanceof mysqli)) return false;
        $q = @$mysqli->query("SELECT addons_id FROM boom_addons WHERE addons = 'rank_control_blk' LIMIT 1");
        $active = ($q && $q->num_rows > 0);
        return $active;
    }
}

if (!function_exists('rankControlReservedNumbers')) {
    function rankControlReservedNumbers() {
        return array(1, 50, 69, 70, 80, 90, 100);
    }
}

if (!function_exists('rankControlGetCustomRank')) {
    function rankControlGetCustomRank($rank) {
        $cache = rankControlCache();
        $rank = (int)$rank;
        return isset($cache['ranks'][$rank]) ? $cache['ranks'][$rank] : null;
    }
}

if (!function_exists('rankControlCustomRanks')) {
    function rankControlCustomRanks() {
        $cache = rankControlCache();
        return isset($cache['ranks']) && is_array($cache['ranks']) ? $cache['ranks'] : array();
    }
}

if (!function_exists('rankControlCanPromoteFlag')) {
    function rankControlCanPromoteFlag($rank) {
        $cache = rankControlCache();
        $rank = (int)$rank;
        return !empty($cache['permissions'][$rank]['can_promote']);
    }
}

if (!function_exists('rankControlIsPrimaryOwner')) {
    function rankControlIsPrimaryOwner() {
        global $data;
        if (empty($data['user_id']) || (int)($data['user_rank'] ?? 0) !== 100) return false;
        $cache = rankControlCache();
        return !empty($cache['settings']['primary_owner_id']) && (int)$cache['settings']['primary_owner_id'] === (int)$data['user_id'];
    }
}

if (!function_exists('rankControlWriteAudit')) {
    function rankControlWriteAudit($action, $target, $old, $new, $details = '') {
        global $mysqli, $data;
        if (!rankControlTablesReady() || !isset($mysqli) || !($mysqli instanceof mysqli)) return false;
        $actor = (int)($data['user_id'] ?? 0);
        $target = (int)$target;
        $oldValue = ($old === null) ? null : (int)$old;
        $newValue = ($new === null) ? null : (int)$new;
        $action = substr(trim((string)$action), 0, 40);
        $details = substr(trim(strip_tags((string)$details)), 0, 500);
        $now = time();
        $stmt = $mysqli->prepare("INSERT INTO rank_control_audit (actor_id,target_id,action_type,old_rank,new_rank,details,created_at) VALUES (?,?,?,?,?,?,?)");
        if (!$stmt) return false;
        $stmt->bind_param('iisiisi', $actor, $target, $action, $oldValue, $newValue, $details, $now);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('rankControlLookupUser')) {
    function rankControlLookupUser($type, $value) {
        global $mysqli;
        $out = array('status'=>'not_found','users'=>array());
        if (!isset($mysqli) || !($mysqli instanceof mysqli)) return $out;
        $type = (string)$type;
        $value = trim((string)$value);
        if ($value === '' || !in_array($type, array('id','email','ip'), true)) return $out;
        if ($type === 'id') {
            if (!ctype_digit($value) || (int)$value < 1) return $out;
            $stmt = $mysqli->prepare("SELECT user_id,user_name,user_rank,user_bot,user_email,user_ip FROM boom_users WHERE user_id = ? AND user_delete = 0 LIMIT 2");
            if (!$stmt) return $out;
            $id = (int)$value;
            $stmt->bind_param('i', $id);
        } elseif ($type === 'email') {
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) return $out;
            $stmt = $mysqli->prepare("SELECT user_id,user_name,user_rank,user_bot,user_email,user_ip FROM boom_users WHERE user_email = ? AND user_delete = 0 LIMIT 2");
            if (!$stmt) return $out;
            $stmt->bind_param('s', $value);
        } else {
            if (!filter_var($value, FILTER_VALIDATE_IP)) return $out;
            $stmt = $mysqli->prepare("SELECT user_id,user_name,user_rank,user_bot,user_email,user_ip FROM boom_users WHERE user_ip = ? AND user_delete = 0 LIMIT 2");
            if (!$stmt) return $out;
            $stmt->bind_param('s', $value);
        }
        if (!$stmt->execute()) { $stmt->close(); return $out; }
        $res = $stmt->get_result();
        if ($res) while ($row = $res->fetch_assoc()) $out['users'][] = $row;
        $stmt->close();
        if (count($out['users']) > 1) $out['status'] = 'multiple';
        elseif (count($out['users']) === 1) $out['status'] = 'ok';
        return $out;
    }
}

if (!function_exists('rankControlCanPromoteUser')) {
    function rankControlCanPromoteUser($actor, $target) {
        global $data;
        if (!rankControlIsActive()) return false;
        if (empty($actor) || empty($target)) return false;
        $actorId = (int)($actor['user_id'] ?? 0);
        $actorRank = (int)($actor['user_rank'] ?? 0);
        $targetId = (int)($target['user_id'] ?? 0);
        $targetRank = (int)($target['user_rank'] ?? 0);
        if ($actorId < 1 || $targetId < 1 || $actorId === $targetId) return false;
        if ($actorRank < 2 || $actorRank >= 100 || $targetRank < 1 || $targetRank >= 100) return false;
        if (!empty($target['user_bot']) || $targetRank === 69) return false;
        if (function_exists('isPaidVip') && isPaidVip($target)) return false;
        if ($targetRank >= $actorRank) return false;
        // Revalidate both ranks against the database; don't trust a stale session/cache value.
        global $mysqli;
        if (!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
        $stmt = $mysqli->prepare('SELECT user_rank,user_bot,user_delete FROM boom_users WHERE user_id = ? LIMIT 1');
        if (!$stmt) return false;
        $stmt->bind_param('i', $actorId);
        $stmt->execute();
        $stmt->bind_result($liveActorRank, $liveActorBot, $liveActorDeleted);
        $actorFound = $stmt->fetch();
        $stmt->close();
        if (!$actorFound || (int)$liveActorBot !== 0 || (int)$liveActorDeleted !== 0 || (int)$liveActorRank !== $actorRank) return false;
        $stmt = $mysqli->prepare('SELECT user_rank,user_bot,user_delete FROM boom_users WHERE user_id = ? LIMIT 1');
        if (!$stmt) return false;
        $stmt->bind_param('i', $targetId);
        $stmt->execute();
        $stmt->bind_result($liveTargetRank, $liveTargetBot, $liveTargetDeleted);
        $targetFound = $stmt->fetch();
        $stmt->close();
        if (!$targetFound || (int)$liveTargetBot !== 0 || (int)$liveTargetDeleted !== 0 || (int)$liveTargetRank !== $targetRank) return false;
        return rankControlCanPromoteFlag($actorRank);
    }
}

if (!function_exists('rankControlCanAssignRank')) {
    function rankControlCanAssignRank($actor, $target, $newRank) {
        $newRank = (int)$newRank;
        if ($newRank <= 0 || $newRank >= 100 || $newRank === 69) return false;
        if (!function_exists('validRank') || !validRank($newRank)) return false;
        if (!rankControlCanPromoteUser($actor, $target)) return false;
        return $newRank < (int)$actor['user_rank'];
    }
}

if (!function_exists('rankControlRankIconUrl')) {
    function rankControlRankIconUrl($rank) {
        if (!defined('BOOM_PATH')) return '';
        $meta = rankControlGetCustomRank((int)$rank);
        if (empty($meta['rank_icon'])) return '';
        $icon = basename((string)$meta['rank_icon']);
        if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $icon)) return '';
        $custom = BOOM_PATH . '/addons/rank_control_blk/files/rank_icons/' . $icon;
        if (is_file($custom) && !is_link($custom)) return 'addons/rank_control_blk/files/rank_icons/' . $icon;
        $native = BOOM_PATH . '/default_images/rank/' . $icon;
        if (is_file($native) && !is_link($native)) return 'default_images/rank/' . $icon;
        return '';
    }
}
?>
