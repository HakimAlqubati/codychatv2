<?php
/**
 * Rank Control engine for CodyChat.
 * Loaded from function_sranking.php before the database connection is opened;
 * all database access is lazy and guarded until $mysqli is ready.
 */

if (!function_exists('rankControlDbReady')) {
    function rankControlDbReady() {
        global $mysqli;
        return isset($mysqli) && ($mysqli instanceof mysqli) && !$mysqli->connect_errno;
    }
}

if (!function_exists('rankControlIsActive')) {
    function rankControlIsActive() {
        static $active = null;
        if (!rankControlDbReady()) {
            return false;
        }
        if ($active !== null) {
            return $active;
        }
        global $mysqli;
        $result = $mysqli->query("SELECT 1 FROM boom_addons WHERE addons = 'rank_control_blk' LIMIT 1");
        $active = ($result && $result->num_rows > 0);
        if ($result) {
            $result->free();
        }
        return $active;
    }
}

if (!function_exists('rankControlCache')) {
    function rankControlCache($refresh = false) {
        static $cache = null;
        if (!$refresh && is_array($cache)) {
            return $cache;
        }
        $cache = array('settings' => array(), 'ranks' => array(), 'permissions' => array());
        if (!rankControlDbReady() || !rankControlIsActive()) {
            return $cache;
        }
        global $mysqli;

        $settings = $mysqli->query("SELECT primary_owner_id FROM rank_control_settings WHERE id = 1 LIMIT 1");
        if ($settings && ($row = $settings->fetch_assoc())) {
            $cache['settings'] = $row;
        }
        if ($settings) {
            $settings->free();
        }

        $ranks = $mysqli->query("SELECT rank_value, rank_name, rank_icon, rank_group FROM rank_control_ranks");
        if ($ranks) {
            while ($row = $ranks->fetch_assoc()) {
                $value = (int)$row['rank_value'];
                $cache['ranks'][$value] = array(
                    'rank_value' => $value,
                    'rank_name' => (string)$row['rank_name'],
                    'rank_icon' => basename((string)$row['rank_icon']),
                    'rank_group' => (string)$row['rank_group'],
                );
            }
            $ranks->free();
        }

        $permissions = $mysqli->query("SELECT rank_value, can_promote FROM rank_control_permissions");
        if ($permissions) {
            while ($row = $permissions->fetch_assoc()) {
                $cache['permissions'][(int)$row['rank_value']] = (int)$row['can_promote'];
            }
            $permissions->free();
        }
        return $cache;
    }
}

if (!function_exists('rankControlCustomRanks')) {
    function rankControlCustomRanks() {
        $cache = rankControlCache();
        $custom = array();
        foreach ($cache['ranks'] as $value => $meta) {
            $value = (int)$value;
            if ($value >= 2 && $value <= 99 && !in_array($value, rankControlReservedNumbers(), true)) {
                $custom[$value] = $meta;
            }
        }
        return $custom;
    }
}

if (!function_exists('rankControlReservedNumbers')) {
    function rankControlReservedNumbers() {
        // Core CodyChat rank IDs and system-only values must never be allocated as new ranks.
        return array(0, 1, 50, 69, 70, 80, 90, 100, 999);
    }
}

if (!function_exists('rankControlGetCustomRank')) {
    function rankControlGetCustomRank($rank) {
        $rank = (int)$rank;
        if (!rankControlIsActive()) {
            return null;
        }
        $cache = rankControlCache();
        return isset($cache['ranks'][$rank]) ? $cache['ranks'][$rank] : null;
    }
}

if (!function_exists('rankControlRankIconUrl')) {
    function rankControlRankIconUrl($rank) {
        $meta = rankControlGetCustomRank((int)$rank);
        if (empty($meta['rank_icon'])) {
            return '';
        }
        $icon = basename((string)$meta['rank_icon']);
        if (!preg_match('/\A[a-zA-Z0-9_.-]+\z/', $icon) || $icon[0] === '.' || !preg_match('/\.(png|jpg|jpeg|gif|webp)\z/i', $icon)) {
            return '';
        }
        $path = BOOM_PATH . '/addons/rank_control_blk/files/rank_icons/' . $icon;
        if (!is_file($path) || is_link($path)) {
            return '';
        }
        return 'addons/rank_control_blk/files/rank_icons/' . rawurlencode($icon);
    }
}

if (!function_exists('rankControlCanPromoteFlag')) {
    function rankControlCanPromoteFlag($rank) {
        $rank = (int)$rank;
        if (!rankControlIsActive()) {
            return false;
        }
        $cache = rankControlCache();
        return !empty($cache['permissions'][$rank]);
    }
}

if (!function_exists('rankControlNextRankValue')) {
    function rankControlNextRankValue($currentRank) {
        $currentRank = (int)$currentRank;
        if (!function_exists('rankList')) {
            return 0;
        }
        $values = array_map('intval', rankList());
        sort($values, SORT_NUMERIC);
        foreach ($values as $value) {
            if ($value > $currentRank && $value > 0 && $value < 100 && $value !== 69) {
                return $value;
            }
        }
        return 0;
    }
}

if (!function_exists('rankControlCanPromoteUser')) {
    function rankControlCanPromoteUser($actor, $target) {
        if (!rankControlIsActive() || !is_array($actor) || !is_array($target)) {
            return false;
        }
        $actorId = (int)($actor['user_id'] ?? 0);
        $targetId = (int)($target['user_id'] ?? 0);
        $actorRank = (int)($actor['user_rank'] ?? 0);
        $targetRank = (int)($target['user_rank'] ?? 0);
        if ($actorId < 1 || $targetId < 1 || $actorId === $targetId || $actorRank <= $targetRank) {
            return false;
        }
        if ((int)($actor['user_bot'] ?? 0) > 0 || (int)($target['user_bot'] ?? 0) > 0 || $targetRank <= 0 || $targetRank >= 100 || $targetRank === 69 || $actorRank === 69) {
            return false;
        }
        if (!rankControlCanPromoteFlag($actorRank)) {
            return false;
        }
        $next = rankControlNextRankValue($targetRank);
        return ($next > 0 && $next <= $actorRank);
    }
}

if (!function_exists('rankControlCanAssignRank')) {
    function rankControlCanAssignRank($actor, $target, $newRank) {
        $newRank = (int)$newRank;
        if ($newRank <= 0 || $newRank >= 100 || $newRank === 69 || !rankControlCanPromoteUser($actor, $target)) {
            return false;
        }
        $current = (int)($target['user_rank'] ?? 0);
        $actorRank = (int)($actor['user_rank'] ?? 0);
        $next = rankControlNextRankValue($current);
        return ($newRank === $next && $newRank <= $actorRank);
    }
}

if (!function_exists('rankControlIsPrimaryOwner')) {
    function rankControlIsPrimaryOwner() {
        global $data;
        if (empty($data) || (int)($data['user_rank'] ?? 0) !== 100 || !rankControlIsActive()) {
            return false;
        }
        $cache = rankControlCache();
        $primaryId = (int)($cache['settings']['primary_owner_id'] ?? 0);
        return ($primaryId > 0 && $primaryId === (int)($data['user_id'] ?? 0));
    }
}

if (!function_exists('rankControlWriteAudit')) {
    function rankControlWriteAudit($action, $target, $oldRank, $newRank, $details = '') {
        global $mysqli, $data;
        if (!rankControlDbReady() || !rankControlIsActive()) {
            return false;
        }
        $actor = (int)($data['user_id'] ?? 0);
        $target = max(0, (int)$target);
        $old = is_null($oldRank) ? null : (int)$oldRank;
        $new = is_null($newRank) ? null : (int)$newRank;
        $action = substr(preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$action), 0, 40);
        $details = substr((string)$details, 0, 500);
        $now = time();
        $stmt = $mysqli->prepare("INSERT INTO rank_control_audit (actor_id, target_id, action_type, old_rank, new_rank, details, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('iisiisi', $actor, $target, $action, $old, $new, $details, $now);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
?>
