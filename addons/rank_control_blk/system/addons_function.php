<?php
/**
 * Rank Control BLK compatibility layer for CodyChat 11.
 * Rank metadata remains readable after the add-on is uninstalled; promotion
 * permissions are active only while the add-on itself is installed.
 */
if(!function_exists('rankControlTablesReady')){
    function rankControlTablesReady(){
        global $mysqli;
        static $ready = null;
        if($ready !== null) return $ready;
        if(!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
        $required = array('rank_control_settings','rank_control_ranks','rank_control_permissions','rank_control_owners','rank_control_audit');
        foreach($required as $table){
            $stmt = $mysqli->prepare('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
            if(!$stmt){ $ready = false; return false; }
            $stmt->bind_param('s', $table);
            $stmt->execute();
            $stmt->store_result();
            $found = $stmt->num_rows > 0;
            $stmt->close();
            if(!$found){ $ready = false; return false; }
        }
        $ready = true;
        return true;
    }
}

if(!function_exists('rankControlCache')){
    function rankControlCache($refresh = false){
        global $mysqli;
        static $cache = null;
        if($refresh) $cache = null;
        if($cache !== null) return $cache;
        $empty = array('settings'=>array(), 'ranks'=>array(), 'permissions'=>array(), 'owners'=>array());
        if(!isset($mysqli) || !($mysqli instanceof mysqli) || !rankControlTablesReady()) return $empty;
        $cache = $empty;
        $query = @$mysqli->query('SELECT * FROM rank_control_settings WHERE id = 1 LIMIT 1');
        if($query && $query->num_rows) $cache['settings'] = $query->fetch_assoc();
        $query = @$mysqli->query('SELECT * FROM rank_control_ranks ORDER BY rank_value ASC');
        if($query){
            while($row = $query->fetch_assoc()) $cache['ranks'][(int)$row['rank_value']] = $row;
        }
        $query = @$mysqli->query('SELECT * FROM rank_control_permissions');
        if($query){
            while($row = $query->fetch_assoc()) $cache['permissions'][(int)$row['rank_value']] = $row;
        }
        $query = @$mysqli->query('SELECT * FROM rank_control_owners');
        if($query){
            while($row = $query->fetch_assoc()) $cache['owners'][(int)$row['user_id']] = $row;
        }
        return $cache;
    }
}

if(!function_exists('rankControlIsActive')){
    function rankControlIsActive(){
        global $mysqli;
        static $active = null;
        if($active !== null) return $active;
        if(!rankControlTablesReady() || !isset($mysqli) || !($mysqli instanceof mysqli)) return false;
        $query = @$mysqli->query("SELECT addons_id FROM boom_addons WHERE addons = 'rank_control_blk' LIMIT 1");
        $active = ($query && $query->num_rows > 0);
        return $active;
    }
}

if(!function_exists('rankControlReservedNumbers')){
    function rankControlReservedNumbers(){
        // Numbers belonging to CodyChat's built-in ranks plus owner 100.
        return array(1, 50, 69, 70, 80, 90, 100);
    }
}

if(!function_exists('rankControlGetCustomRank')){
    function rankControlGetCustomRank($rank){
        $cache = rankControlCache();
        $rank = (int)$rank;
        return isset($cache['ranks'][$rank]) ? $cache['ranks'][$rank] : null;
    }
}

if(!function_exists('rankControlCustomRanks')){
    function rankControlCustomRanks(){
        $cache = rankControlCache();
        return isset($cache['ranks']) && is_array($cache['ranks']) ? $cache['ranks'] : array();
    }
}

if(!function_exists('rankControlCanPromoteFlag')){
    function rankControlCanPromoteFlag($rank){
        $cache = rankControlCache();
        $rank = (int)$rank;
        return !empty($cache['permissions'][$rank]['can_promote']);
    }
}

if(!function_exists('rankControlRankChangePermissionEnabled')){
    function rankControlRankChangePermissionEnabled($rank){
        $rank = (int)$rank;
        return ($rank >= 2 && $rank < 100 && rankControlIsActive() && rankControlCanPromoteFlag($rank));
    }
}

if(!function_exists('rankControlIsPrimaryOwner')){
    function rankControlIsPrimaryOwner(){
        global $data;
        if(empty($data['user_id']) || (int)($data['user_rank'] ?? 0) !== 100) return false;
        $cache = rankControlCache();
        return !empty($cache['settings']['primary_owner_id']) && (int)$cache['settings']['primary_owner_id'] === (int)$data['user_id'];
    }
}

if(!function_exists('rankControlIsDelegatedOwner')){
    /**
     * True only for an account that is currently rank 100 and has an active
     * delegation record. The persisted primary owner is never considered a delegate.
     */
    function rankControlIsDelegatedOwner($user = null){
        global $data;
        if($user === null) $user = $data;
        if(!is_array($user) || empty($user['user_id']) || (int)($user['user_rank'] ?? 0) !== 100 || !rankControlIsActive()) return false;
        $userId = (int)$user['user_id'];
        $cache = rankControlCache();
        $primaryId = (int)($cache['settings']['primary_owner_id'] ?? 0);
        return ($primaryId > 0 && $userId !== $primaryId && isset($cache['owners'][$userId]));
    }
}

if(!function_exists('rankControlHidePrimaryOwnerRank')){
    /** Hide the primary owner's rank indicator only when viewed by a delegated owner. */
    function rankControlHidePrimaryOwnerRank($target){
        global $data;
        if(!rankControlIsDelegatedOwner($data) || !is_array($target)) return false;
        $targetId = (int)($target['user_id'] ?? 0);
        $targetRank = (int)($target['user_rank'] ?? 0);
        $primaryId = (int)(rankControlCache()['settings']['primary_owner_id'] ?? 0);
        return ($primaryId > 0 && $targetId === $primaryId && $targetRank === 100);
    }
}

if(!function_exists('rankControlCanManageAddon')){
    /**
     * Only the persisted primary owner can manage this add-on. During the very first
     * installation only, allow a native rank-100 account to bootstrap ownership;
     * after the settings table exists, the saved primary_owner_id is authoritative.
     */
    function rankControlCanManageAddon(){
        global $data, $mysqli;
        if(rankControlIsPrimaryOwner()) return true;
        if(empty($data['user_id']) || (int)($data['user_rank'] ?? 0) !== 100) return false;
        if(!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
        $tableName = 'rank_control_settings';
        $stmt = $mysqli->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        if(!$stmt) return false;
        $stmt->bind_param('s', $tableName);
        if(!$stmt->execute()){ $stmt->close(); return false; }
        $stmt->bind_result($tableCount);
        $read = $stmt->fetch();
        $stmt->close();
        return ($read && (int)$tableCount === 0);
    }
}

if(!function_exists('rankControlSetRank')){
    /**
     * Change only the account rank while preserving every other account field.
     * $expectedRank makes the update atomic and prevents overwriting a concurrent change.
     */
    function rankControlSetRank($userId, $expectedRank, $newRank, $refreshCache = true){
        global $mysqli;
        if(!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
        $userId = (int)$userId;
        $expectedRank = (int)$expectedRank;
        $newRank = (int)$newRank;
        if($userId < 1 || $expectedRank === $newRank) return false;
        $stmt = $mysqli->prepare('UPDATE boom_users SET user_rank = ?, user_action = user_action + 1 WHERE user_id = ? AND user_rank = ? LIMIT 1');
        if(!$stmt) return false;
        $stmt->bind_param('iii', $newRank, $userId, $expectedRank);
        $ok = $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();
        if(!$ok || $changed !== 1) return false;
        if($refreshCache && function_exists('redisUpdateUser')) redisUpdateUser($userId);
        return true;
    }
}

if(!function_exists('rankControlWriteAudit')){
    function rankControlWriteAudit($action, $target, $old, $new, $details = ''){
        global $mysqli, $data;
        if(!rankControlTablesReady() || !isset($mysqli) || !($mysqli instanceof mysqli)) return false;
        $actor = (int)($data['user_id'] ?? 0);
        $target = (int)$target;
        $oldValue = ($old === null) ? null : (int)$old;
        $newValue = ($new === null) ? null : (int)$new;
        $action = substr(trim((string)$action), 0, 40);
        $details = substr(trim(strip_tags((string)$details)), 0, 500);
        $now = time();
        $stmt = $mysqli->prepare('INSERT INTO rank_control_audit (actor_id,target_id,action_type,old_rank,new_rank,details,created_at) VALUES (?,?,?,?,?,?,?)');
        if(!$stmt) return false;
        $stmt->bind_param('iisiisi', $actor, $target, $action, $oldValue, $newValue, $details, $now);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if(!function_exists('rankControlLookupUser')){
    function rankControlLookupUser($type, $value){
        global $mysqli;
        $out = array('status'=>'not_found', 'users'=>array());
        if(!isset($mysqli) || !($mysqli instanceof mysqli)) return $out;
        $type = (string)$type;
        $value = trim((string)$value);
        if($value === '' || !in_array($type, array('id','email','ip','username'), true)) return $out;
        if($type === 'id'){
            if(!ctype_digit($value) || (int)$value < 1) return $out;
            $sql = 'SELECT user_id,user_name,user_rank,user_bot,user_email,user_ip FROM boom_users WHERE user_id = ? AND user_delete = 0 LIMIT 2';
            $param = (int)$value;
            $bindType = 'i';
        } elseif($type === 'email'){
            if(!filter_var($value, FILTER_VALIDATE_EMAIL)) return $out;
            $sql = 'SELECT user_id,user_name,user_rank,user_bot,user_email,user_ip FROM boom_users WHERE user_email = ? AND user_delete = 0 LIMIT 2';
            $param = $value;
            $bindType = 's';
        } elseif($type === 'ip') {
            if(!filter_var($value, FILTER_VALIDATE_IP)) return $out;
            $sql = 'SELECT user_id,user_name,user_rank,user_bot,user_email,user_ip FROM boom_users WHERE user_ip = ? AND user_delete = 0 LIMIT 2';
            $param = $value;
            $bindType = 's';
        } else {
            if(strlen($value) > 80) return $out;
            $sql = 'SELECT user_id,user_name,user_rank,user_bot,user_email,user_ip FROM boom_users WHERE user_name = ? AND user_delete = 0 LIMIT 2';
            $param = $value;
            $bindType = 's';
        }
        $stmt = $mysqli->prepare($sql);
        if(!$stmt) return $out;
        $stmt->bind_param($bindType, $param);
        if(!$stmt->execute()){ $stmt->close(); return $out; }
        $result = $stmt->get_result();
        if($result){
            while($row = $result->fetch_assoc()) $out['users'][] = $row;
        }
        $stmt->close();
        if(count($out['users']) > 1) $out['status'] = 'multiple';
        elseif(count($out['users']) === 1) $out['status'] = 'ok';
        return $out;
    }
}

if(!function_exists('rankControlCanPromoteUser')){
    function rankControlCanPromoteUser($actor, $target){
        global $mysqli;
        if(!rankControlIsActive() || empty($actor) || empty($target)) return false;
        $actorId = (int)($actor['user_id'] ?? 0);
        $actorRank = (int)($actor['user_rank'] ?? 0);
        $targetId = (int)($target['user_id'] ?? 0);
        $targetRank = (int)($target['user_rank'] ?? 0);
        if($actorId < 1 || $targetId < 1 || $actorId === $targetId) return false;
        if($actorRank < 2 || $actorRank >= 100 || $targetRank < 1 || $targetRank >= 100) return false;
        if($targetRank >= $actorRank || !empty($target['user_bot']) || $targetRank === 69) return false;
        if(function_exists('isPaidVip') && isPaidVip($target)) return false;
        if(!isset($mysqli) || !($mysqli instanceof mysqli)) return false;

        // Check both users in one query so live database values are authoritative.
        $stmt = $mysqli->prepare('SELECT user_id,user_rank,user_bot,user_delete FROM boom_users WHERE user_id = ? OR user_id = ?');
        if(!$stmt) return false;
        $stmt->bind_param('ii', $actorId, $targetId);
        if(!$stmt->execute()){ $stmt->close(); return false; }
        $result = $stmt->get_result();
        $live = array();
        if($result){
            while($row = $result->fetch_assoc()) $live[(int)$row['user_id']] = $row;
        }
        $stmt->close();
        if(!isset($live[$actorId], $live[$targetId])) return false;
        $liveActor = $live[$actorId];
        $liveTarget = $live[$targetId];
        if((int)$liveActor['user_rank'] !== $actorRank || (int)$liveActor['user_bot'] !== 0 || (int)$liveActor['user_delete'] !== 0) return false;
        if((int)$liveTarget['user_rank'] !== $targetRank || (int)$liveTarget['user_bot'] !== 0 || (int)$liveTarget['user_delete'] !== 0) return false;
        return rankControlCanPromoteFlag($actorRank);
    }
}

if(!function_exists('rankControlCanAssignRank')){
    function rankControlCanAssignRank($actor, $target, $newRank){
        $newRank = (int)$newRank;
        if($newRank <= 0 || $newRank >= 100 || $newRank === 69) return false;
        if(!function_exists('validRank') || !validRank($newRank)) return false;
        if(!rankControlCanPromoteUser($actor, $target)) return false;
        $actorRank = (int)($actor['user_rank'] ?? 0);
        $targetRank = (int)($target['user_rank'] ?? 0);
        // A permitted rank can promote or demote any lower-ranked target, but
        // never assign a rank equal to or higher than the actor's own rank.
        return ($newRank !== $targetRank && $newRank < $actorRank);
    }
}

if(!function_exists('rankControlRankIconUrl')){
    function rankControlRankIconUrl($rank){
        if(!defined('BOOM_PATH')) return '';
        $meta = rankControlGetCustomRank((int)$rank);
        if(empty($meta['rank_icon'])) return '';
        $icon = basename((string)$meta['rank_icon']);
        if(!preg_match('/\A[a-zA-Z0-9_.-]{1,100}\z/D', $icon)) return '';
        $custom = BOOM_PATH . '/addons/rank_control_blk/files/rank_icons/' . $icon;
        if(is_file($custom) && !is_link($custom)) return 'addons/rank_control_blk/files/rank_icons/' . $icon;
        $native = BOOM_PATH . '/default_images/rank/' . $icon;
        if(is_file($native) && !is_link($native)) return 'default_images/rank/' . $icon;
        return '';
    }
}
?>
