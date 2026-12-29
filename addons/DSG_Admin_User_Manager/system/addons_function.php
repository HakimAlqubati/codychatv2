<?php
/**
 * DSG Admin User Manager - shared CodyChat permission and data helpers.
 * Member-management access and self-account stat permissions are stored per
 * administrative rank. Existing chat-menu visibility remains controlled by
 * the add-on's native addons_access value.
 */

function dsgEnsureSchema(){
    global $mysqli;
    $queries = array(
        // This table is an auditable bonus ledger only; it never impersonates a
        // hunter or writes synthetic rows into CodyChat's boom_pro_like table.
        "CREATE TABLE IF NOT EXISTS boom_dsg_admin_likes (user_id INT UNSIGNED NOT NULL, bonus_likes BIGINT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS boom_dsg_user_manager_permissions (rank_value SMALLINT UNSIGNED NOT NULL, member_level TINYINT(1) NOT NULL DEFAULT 0, member_gold TINYINT(1) NOT NULL DEFAULT 0, member_ruby TINYINT(1) NOT NULL DEFAULT 0, member_likes TINYINT(1) NOT NULL DEFAULT 1, self_level TINYINT(1) NOT NULL DEFAULT 0, self_gold TINYINT(1) NOT NULL DEFAULT 0, self_ruby TINYINT(1) NOT NULL DEFAULT 0, self_likes TINYINT(1) NOT NULL DEFAULT 0, notify_member TINYINT(1) NOT NULL DEFAULT 1, updated_by INT UNSIGNED NOT NULL DEFAULT 0, updated_at INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (rank_value)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS boom_dsg_user_manager_limits (stat_key VARCHAR(20) NOT NULL, is_unlimited TINYINT(1) NOT NULL DEFAULT 1, max_value BIGINT UNSIGNED NOT NULL DEFAULT 0, updated_by INT UNSIGNED NOT NULL DEFAULT 0, updated_at INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (stat_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    foreach($queries as $sql){
        if(!$mysqli->query($sql)){
            error_log('DSG Admin User Manager schema error: ' . $mysqli->error);
            return false;
        }
    }

    // Preserve support for installations that still have the legacy single
    // manage_members permission column; split it only when the newer columns
    // are first introduced.
    $legacyColumn = $mysqli->query("SHOW COLUMNS FROM boom_dsg_user_manager_permissions LIKE 'manage_members'");
    if(!$legacyColumn){
        error_log('DSG Admin User Manager migration check failed: ' . $mysqli->error);
        return false;
    }
    $hasLegacyManage = ($legacyColumn->num_rows > 0);
    $memberColumns = array(
        'member_level' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER rank_value',
        'member_gold'  => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER member_level',
        'member_ruby'  => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER member_gold',
    );
    foreach($memberColumns as $column => $definition){
        $columnCheck = $mysqli->query("SHOW COLUMNS FROM boom_dsg_user_manager_permissions LIKE '{$column}'");
        if(!$columnCheck){
            error_log('DSG Admin User Manager migration check failed: ' . $mysqli->error);
            return false;
        }
        if($columnCheck->num_rows === 0){
            if(!$mysqli->query("ALTER TABLE boom_dsg_user_manager_permissions ADD {$column} {$definition}")){
                error_log('DSG Admin User Manager migration error: ' . $mysqli->error);
                return false;
            }
            if($hasLegacyManage && !$mysqli->query("UPDATE boom_dsg_user_manager_permissions SET {$column} = IF(manage_members = 1,1,0)")){
                error_log('DSG Admin User Manager permission migration failed: ' . $mysqli->error);
                return false;
            }
        }
    }

    // Restore the optional bonus-like permission columns for upgraded versions.
    // Existing permission rows receive member_likes=1 by default (matching the
    // previous member-stat defaults); self_likes stays off except rank 100.
    $likePermissionColumns = array(
        'member_likes' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER member_ruby',
        'self_likes' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER self_ruby',
    );
    $selfLikesWasAdded = false;
    foreach($likePermissionColumns as $column => $definition){
        $columnCheck = $mysqli->query("SHOW COLUMNS FROM boom_dsg_user_manager_permissions LIKE '{$column}'");
        if(!$columnCheck){
            error_log('DSG Admin User Manager likes permission migration check failed: ' . $mysqli->error);
            return false;
        }
        if($columnCheck->num_rows === 0){
            if(!$mysqli->query("ALTER TABLE boom_dsg_user_manager_permissions ADD {$column} {$definition}")){
                error_log('DSG Admin User Manager likes permission migration failed: ' . $mysqli->error);
                return false;
            }
            if($column === 'self_likes') $selfLikesWasAdded = true;
        }
    }
    // Rank 100 retains the add-on's established self-management default only
    // when this column was just reintroduced by the compatibility migration.
    $selfLikesCheck = $mysqli->query("SHOW COLUMNS FROM boom_dsg_user_manager_permissions LIKE 'self_likes'");
    if($selfLikesWasAdded && $selfLikesCheck && $selfLikesCheck->num_rows > 0){
        $mysqli->query('UPDATE boom_dsg_user_manager_permissions SET self_likes = 1 WHERE rank_value = 100');
    }

    $notifyColumn = $mysqli->query("SHOW COLUMNS FROM boom_dsg_user_manager_permissions LIKE 'notify_member'");
    if(!$notifyColumn){
        error_log('DSG Admin User Manager migration check failed: ' . $mysqli->error);
        return false;
    }
    if($notifyColumn->num_rows === 0 && !$mysqli->query('ALTER TABLE boom_dsg_user_manager_permissions ADD notify_member TINYINT(1) NOT NULL DEFAULT 1 AFTER self_ruby')){
        error_log('DSG Admin User Manager migration error: ' . $mysqli->error);
        return false;
    }

    return dsgEnsureRankPermissionDefaults() && dsgEnsureLimitDefaults();
}

function dsgAdminTableExists($tableName){
    global $mysqli;
    $allowed = array('boom_dsg_admin_likes', 'boom_dsg_user_manager_permissions', 'boom_dsg_user_manager_limits');
    if(!in_array($tableName, $allowed, true)) return false;
    $stmt = $mysqli->prepare('SELECT COUNT(*) AS found FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    if(!$stmt) return false;
    $stmt->bind_param('s', $tableName);
    if(!$stmt->execute()){ $stmt->close(); return false; }
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row && (int)$row['found'] > 0;
}

function dsgPermissionSchemaReady(){
    global $mysqli;
    if(!dsgAdminTableExists('boom_dsg_user_manager_permissions')) return false;
    foreach(array('member_level','member_gold','member_ruby','member_likes','self_level','self_gold','self_ruby','self_likes','notify_member') as $column){
        $result = $mysqli->query("SHOW COLUMNS FROM boom_dsg_user_manager_permissions LIKE '{$column}'");
        if(!$result || $result->num_rows < 1) return false;
    }
    return true;
}

function dsgIsAdministrativeRank($rank){
    $rank = (int)$rank;
    if($rank < 70 || $rank > 100 || $rank === 69) return false;
    return function_exists('isStaffRank') ? (bool)isStaffRank($rank) : true;
}

function dsgAdministrativeRanks(){
    $ranks = array();
    if(!function_exists('rankList')) return $ranks;
    foreach(rankList() as $rank){
        $rank = (int)$rank;
        if(dsgIsAdministrativeRank($rank)) $ranks[$rank] = $rank;
    }
    ksort($ranks, SORT_NUMERIC);
    return array_values($ranks);
}

function dsgEnsureRankPermissionDefaults(){
    global $mysqli;
    if(!dsgAdminTableExists('boom_dsg_user_manager_permissions')) return false;
    $stmt = $mysqli->prepare('INSERT IGNORE INTO boom_dsg_user_manager_permissions (rank_value,member_level,member_gold,member_ruby,member_likes,self_level,self_gold,self_ruby,self_likes,notify_member,updated_by,updated_at) VALUES (?,1,1,1,1,?,?,?, ?,1,0,?)');
    if(!$stmt) return false;
    $now = time();
    foreach(dsgAdministrativeRanks() as $rank){
        // Keep the prior behavior for the remaining member fields: all are
        // enabled by default. Self-edit remains owner-only until explicitly set.
        $selfDefault = ((int)$rank === 100) ? 1 : 0;
        $stmt->bind_param('iiiiii', $rank, $selfDefault, $selfDefault, $selfDefault, $selfDefault, $now);
        if(!$stmt->execute()){ $stmt->close(); return false; }
    }
    $stmt->close();
    return true;
}

function dsgGetRankPermission($rank){
    global $mysqli;
    $rank = (int)$rank;
    $defaults = array(
        'rank_value'=>$rank,
        'member_level'=>0,
        'member_gold'=>0,
        'member_ruby'=>0,
        'member_likes'=>0,
        'self_level'=>0,
        'self_gold'=>0,
        'self_ruby'=>0,
        'self_likes'=>0,
        'notify_member'=>1,
    );
    if(!dsgIsAdministrativeRank($rank)) return $defaults;
    if(!dsgAdminTableExists('boom_dsg_user_manager_permissions')) return $defaults;
    // A newly created administrative rank receives the compatibility defaults
    // once; the saved row will not be overwritten by later reads.
    $selfDefault = ($rank === 100) ? 1 : 0;
    $seed = $mysqli->prepare('INSERT IGNORE INTO boom_dsg_user_manager_permissions (rank_value,member_level,member_gold,member_ruby,member_likes,self_level,self_gold,self_ruby,self_likes,notify_member,updated_by,updated_at) VALUES (?,1,1,1,1,?,?,?, ?,1,0,?)');
    if($seed){
        $now = time();
        $seed->bind_param('iiiiii', $rank, $selfDefault, $selfDefault, $selfDefault, $selfDefault, $now);
        $seed->execute();
        $seed->close();
    }
    $stmt = $mysqli->prepare('SELECT rank_value,member_level,member_gold,member_ruby,member_likes,self_level,self_gold,self_ruby,self_likes,notify_member FROM boom_dsg_user_manager_permissions WHERE rank_value = ? LIMIT 1');
    if(!$stmt) return $defaults;
    $stmt->bind_param('i', $rank);
    if(!$stmt->execute()){ $stmt->close(); return $defaults; }
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ? $row : $defaults;
}

function dsgCurrentAdministrativeRank(){
    global $mysqli, $data;
    static $current = null;
    if($current !== null) return $current;
    $current = array('user_id'=>0, 'rank'=>0, 'valid'=>false);
    $actorId = (int)($data['user_id'] ?? 0);
    if($actorId <= 0) return $current;
    $stmt = $mysqli->prepare('SELECT user_rank,user_bot,user_delete FROM boom_users WHERE user_id = ? LIMIT 1');
    if(!$stmt) return $current;
    $stmt->bind_param('i', $actorId);
    if(!$stmt->execute()){ $stmt->close(); return $current; }
    $stmt->bind_result($liveRank, $liveBot, $liveDelete);
    $found = $stmt->fetch();
    $stmt->close();
    if(!$found || (int)$liveBot !== 0 || (int)$liveDelete !== 0) return $current;
    $current = array('user_id'=>$actorId, 'rank'=>(int)$liveRank, 'valid'=>true);
    return $current;
}

function dsgCanAccessManager(){
    global $addons;
    $requiredRank = isset($addons['addons_access']) ? (int)$addons['addons_access'] : 70;
    $actor = dsgCurrentAdministrativeRank();
    return !empty($actor['valid']) && (int)$actor['rank'] >= $requiredRank;
}

function dsgCanManageAddonSettings(){
    global $setting;
    $requiredRank = isset($setting['can_maddons']) ? (int)$setting['can_maddons'] : 100;
    $actor = dsgCurrentAdministrativeRank();
    return !empty($actor['valid']) && (int)$actor['rank'] >= $requiredRank;
}

/**
 * Member-stat permissions and self-stat permissions are separate and granular.
 * A user can only edit their own fields through self_*; a different user must
 * have a strictly lower rank and the corresponding member_* permission.
 */
function dsgCanEditManagedUser($user, $stat = null){
    if(empty($user) || !isset($user['user_id']) || (int)$user['user_id'] <= 0) return false;
    if(!empty($user['user_delete']) || (int)($user['user_rank'] ?? 0) <= 0 || (int)($user['user_rank'] ?? 0) === 69 || !empty($user['user_bot'])) return false;
    global $addons;
    $actor = dsgCurrentAdministrativeRank();
    $actorId = (int)($actor['user_id'] ?? 0);
    $actorRank = (int)($actor['rank'] ?? 0);
    $requiredRank = isset($addons['addons_access']) ? (int)$addons['addons_access'] : 70;
    $targetId = (int)$user['user_id'];
    $targetRank = (int)$user['user_rank'];
    if(empty($actor['valid']) || $actorId <= 0 || $actorRank < $requiredRank || !dsgIsAdministrativeRank($actorRank)) return false;

    $permissions = dsgGetRankPermission($actorRank);
    if($targetId === $actorId){
        $selfKeys = array('level'=>'self_level', 'gold'=>'self_gold', 'ruby'=>'self_ruby', 'likes'=>'self_likes');
        if($stat !== null){
            return isset($selfKeys[$stat]) && !empty($permissions[$selfKeys[$stat]]);
        }
        foreach($selfKeys as $key){
            if(!empty($permissions[$key])) return true;
        }
        return false;
    }

    // Never allow management of an equal/higher-ranked account.
    if($targetRank >= $actorRank) return false;
    $memberKeys = array('level'=>'member_level', 'gold'=>'member_gold', 'ruby'=>'member_ruby', 'likes'=>'member_likes');
    if($stat !== null){
        return isset($memberKeys[$stat]) && !empty($permissions[$memberKeys[$stat]]);
    }
    foreach($memberKeys as $key){
        if(!empty($permissions[$key])) return true;
    }
    return false;
}

function dsgAllowedStatsForUser($user){
    $allowed = array();
    foreach(array('level','gold','ruby','likes') as $stat){
        if(dsgCanEditManagedUser($user, $stat)) $allowed[] = $stat;
    }
    return $allowed;
}

/** Read the separately-accounted administrative bonus likes for a user. */
function dsgGetAdminLikes($userId){
    global $mysqli;
    if(!dsgAdminTableExists('boom_dsg_admin_likes')) return '0';
    $stmt = $mysqli->prepare('SELECT bonus_likes FROM boom_dsg_admin_likes WHERE user_id = ? LIMIT 1');
    if(!$stmt) return '0';
    $userId = (int)$userId;
    $stmt->bind_param('i', $userId);
    if(!$stmt->execute()){ $stmt->close(); return '0'; }
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ? (string)$row['bonus_likes'] : '0';
}

/** Read natural likes from CodyChat's native profile-like table. */
function dsgGetNativeLikes($userId){
    global $mysqli, $setting;
    if(!isset($setting['use_like']) || (int)$setting['use_like'] !== 1) return '0';
    $stmt = $mysqli->prepare('SELECT COUNT(id) AS total FROM boom_pro_like WHERE target = ?');
    if(!$stmt) return '0';
    $userId = (int)$userId;
    $stmt->bind_param('i', $userId);
    if(!$stmt->execute()){ $stmt->close(); return '0'; }
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ? (string)$row['total'] : '0';
}

function dsgEnsureLimitDefaults(){
    global $mysqli;
    if(!dsgAdminTableExists('boom_dsg_user_manager_limits')) return false;
    $stmt = $mysqli->prepare('INSERT IGNORE INTO boom_dsg_user_manager_limits (stat_key,is_unlimited,max_value,updated_by,updated_at) VALUES (?,1,0,0,?)');
    if(!$stmt) return false;
    $now = time();
    foreach(array('level','gold','ruby') as $stat){
        $stmt->bind_param('si', $stat, $now);
        if(!$stmt->execute()){ $stmt->close(); return false; }
    }
    $stmt->close();
    // Bonus likes are accounted separately and have no configurable cap.
    $mysqli->query("DELETE FROM boom_dsg_user_manager_limits WHERE stat_key = 'likes'");
    return true;
}

function dsgGetStatLimits(){
    global $mysqli;
    $limits = array();
    foreach(array('level','gold','ruby') as $stat){
        $limits[$stat] = array('is_unlimited'=>1, 'max_value'=>0);
    }
    if(!dsgAdminTableExists('boom_dsg_user_manager_limits')) return $limits;
    $result = $mysqli->query('SELECT stat_key,is_unlimited,max_value FROM boom_dsg_user_manager_limits');
    if($result){
        while($row = $result->fetch_assoc()){
            $key = (string)$row['stat_key'];
            if(isset($limits[$key])){
                $limits[$key] = array('is_unlimited'=>(int)$row['is_unlimited'], 'max_value'=>(string)$row['max_value']);
            }
        }
    }
    return $limits;
}

/**
 * Write an administrative action to CodyChat's native Control Panel console.
 * Uses the same boom_console stream consumed by system/pages/admin/setting_console.php.
 * Rank 100 is filtered by the callers; no add-on audit stream is written.
 */
function dsgWriteSystemConsoleLog($message, $targetId = 0){
    global $data;
    if(!function_exists('boomConsole') || !function_exists('escape')) return false;
    // Hard guard in the logger itself: the primary owner (rank 100) is never
    // recorded, whether the target is another member or the owner's own account.
    $actor = dsgCurrentAdministrativeRank();
    $actorId = (int)($actor['user_id'] ?? 0);
    $actorRank = (int)($actor['rank'] ?? 0);
    if(empty($actor['valid']) || $actorId <= 0 || $actorRank < 70 || $actorRank >= 100) return false;
    $message = trim(strip_tags((string)$message));
    if($message === '') return false;
    $consoleData = array(
        'hunter' => $actorId,
        'target' => max(0, (int)$targetId),
        'room' => 0,
        'text' => escape($message),
    );
    boomConsole('custom', $consoleData);
    return true;
}

function dsgSaveAddonAccess($rank){
    global $mysqli;
    $rank = (int)$rank;
    if($rank < 1 || $rank > 100) return false;
    $stmt = $mysqli->prepare("UPDATE boom_addons SET addons_access = ? WHERE addons = 'DSG_Admin_User_Manager'");
    if(!$stmt) return false;
    $stmt->bind_param('i', $rank);
    $ok = $stmt->execute();
    $stmt->close();
    if($ok && function_exists('redisUpdateAddons')) redisUpdateAddons('DSG_Admin_User_Manager');
    return $ok;
}
?>
