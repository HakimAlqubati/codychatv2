<?php
if(!defined('BOOM')){ die(); }
global $data, $mysqli;
if(empty($data['user_id']) || (int)($data['user_rank'] ?? 0) !== 100){
    if(function_exists('addonInstallError')) addonInstallError();
    return;
}

$tables = array(
    "CREATE TABLE IF NOT EXISTS rank_control_settings (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        primary_owner_id INT UNSIGNED NOT NULL,
        created_at INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS rank_control_ranks (
        rank_value TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        rank_name VARCHAR(80) NOT NULL,
        rank_icon VARCHAR(100) NOT NULL DEFAULT 'user.svg',
        rank_group VARCHAR(24) NOT NULL DEFAULT 'member',
        created_by INT UNSIGNED NOT NULL DEFAULT 0,
        created_at INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS rank_control_permissions (
        rank_value TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        can_promote TINYINT(1) NOT NULL DEFAULT 0,
        updated_by INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS rank_control_owners (
        user_id INT UNSIGNED NOT NULL PRIMARY KEY,
        previous_rank SMALLINT NOT NULL DEFAULT 1,
        granted_by INT UNSIGNED NOT NULL DEFAULT 0,
        granted_at INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS rank_control_audit (
        audit_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        actor_id INT UNSIGNED NOT NULL DEFAULT 0,
        target_id INT UNSIGNED NOT NULL DEFAULT 0,
        action_type VARCHAR(40) NOT NULL,
        old_rank SMALLINT NULL,
        new_rank SMALLINT NULL,
        details VARCHAR(500) NOT NULL DEFAULT '',
        created_at INT UNSIGNED NOT NULL DEFAULT 0,
        KEY idx_rank_control_created (created_at),
        KEY idx_rank_control_target (target_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
foreach($tables as $sql){
    if(!$mysqli->query($sql)){
        if(function_exists('addonInstallError')) addonInstallError();
        return;
    }
}

// Safely upgrade older installations without creating duplicate tables.
$groupColumn = $mysqli->query("SHOW COLUMNS FROM rank_control_ranks LIKE 'rank_group'");
if($groupColumn && $groupColumn->num_rows < 1){
    if(!$mysqli->query("ALTER TABLE rank_control_ranks ADD rank_group VARCHAR(24) NOT NULL DEFAULT 'member' AFTER rank_icon")){
        if(function_exists('addonInstallError')) addonInstallError();
        return;
    }
}

$primaryOwner = (int)$data['user_id'];
$now = time();
$settingsQuery = $mysqli->query('SELECT primary_owner_id FROM rank_control_settings WHERE id = 1 LIMIT 1');
if($settingsQuery && $settingsQuery->num_rows > 0){
    $settingsRow = $settingsQuery->fetch_assoc();
    $storedPrimary = (int)$settingsRow['primary_owner_id'];
    if($storedPrimary > 0 && $storedPrimary !== $primaryOwner){
        if(function_exists('addonInstallError')) addonInstallError();
        return;
    }
    if($storedPrimary < 1){
        $update = $mysqli->prepare('UPDATE rank_control_settings SET primary_owner_id = ?, created_at = ? WHERE id = 1 LIMIT 1');
        if(!$update){ if(function_exists('addonInstallError')) addonInstallError(); return; }
        $update->bind_param('ii', $primaryOwner, $now);
        $updated = $update->execute();
        $update->close();
        if(!$updated){ if(function_exists('addonInstallError')) addonInstallError(); return; }
    }
} else {
    $insert = $mysqli->prepare('INSERT INTO rank_control_settings (id, primary_owner_id, created_at) VALUES (1, ?, ?)');
    if(!$insert){ if(function_exists('addonInstallError')) addonInstallError(); return; }
    $insert->bind_param('ii', $primaryOwner, $now);
    $inserted = $insert->execute();
    $insert->close();
    if(!$inserted){ if(function_exists('addonInstallError')) addonInstallError(); return; }
}

$verify = $mysqli->query('SELECT primary_owner_id FROM rank_control_settings WHERE id = 1 LIMIT 1');
if(!$verify || $verify->num_rows < 1 || (int)$verify->fetch_assoc()['primary_owner_id'] !== $primaryOwner){
    if(function_exists('addonInstallError')) addonInstallError();
    return;
}

$ad = array(
    'name' => 'rank_control_blk',
    'access' => 100,
    'custom1' => '1.2.0',
    'custom2' => '',
    'custom3' => '',
);
?>
