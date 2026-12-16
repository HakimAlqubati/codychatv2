<?php
/**
 * AA Photo Frame helpers for CodyChat.
 * All frame names are validated against files stored in files/frame.
 */
function aaFrameEnsureSchema(){
    static $done = false;
    if($done) return;
    global $mysqli;
    if(!isset($mysqli) || !($mysqli instanceof mysqli)) return;
    $mysqli->query("CREATE TABLE IF NOT EXISTS `photo_frames` (
        `frame_id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `frame_name` varchar(100) NOT NULL,
        PRIMARY KEY (`frame_id`),
        UNIQUE KEY `photo_frames_user_id` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // One user can own only one selected frame. Retain the newest legacy row
    // before enforcing the unique key so old installations are upgraded safely.
    $uniqueUserIndex = $mysqli->query("SHOW INDEX FROM `photo_frames` WHERE `Column_name` = 'user_id' AND `Non_unique` = 0");
    if ($uniqueUserIndex && !$uniqueUserIndex->num_rows) {
        $mysqli->query("DELETE older FROM `photo_frames` older INNER JOIN `photo_frames` newer ON older.user_id = newer.user_id AND older.frame_id < newer.frame_id");
        $oldUserIndex = $mysqli->query("SHOW INDEX FROM `photo_frames` WHERE `Key_name` = 'photo_frames_user_id'");
        if ($oldUserIndex && $oldUserIndex->num_rows) {
            $mysqli->query("ALTER TABLE `photo_frames` DROP INDEX `photo_frames_user_id`");
        }
        $mysqli->query("ALTER TABLE `photo_frames` ADD UNIQUE KEY `photo_frames_user_id` (`user_id`)");
    }
    if ($uniqueUserIndex) $uniqueUserIndex->free();
    $mysqli->query("CREATE TABLE IF NOT EXISTS `photo_frame_rules` (
        `frame_name` varchar(190) NOT NULL,
        `frame_ranks` text NOT NULL,
        `frame_places` text NOT NULL,
        `frame_rank_places` mediumtext NULL,
        `frame_size` smallint(5) unsigned NOT NULL DEFAULT 140,
        `frame_place_sizes` mediumtext NULL,
        PRIMARY KEY (`frame_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $mysqli->query("CREATE TABLE IF NOT EXISTS `photo_frame_settings` (
        `id` tinyint(3) unsigned NOT NULL,
        `level_enabled` tinyint(1) NOT NULL DEFAULT 1,
        `level_x` smallint NOT NULL DEFAULT 0,
        `level_y` smallint NOT NULL DEFAULT 0,
        `level_scale` smallint(5) unsigned NOT NULL DEFAULT 100,
        `level_font` tinyint(3) unsigned NOT NULL DEFAULT 10,
        `level_radius` smallint(5) unsigned NOT NULL DEFAULT 20,
        `level_height` smallint(5) unsigned NOT NULL DEFAULT 17,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // Upgrade existing installations without deleting their current frame rules.
    $columnCheck = $mysqli->query("SHOW COLUMNS FROM `photo_frame_rules` LIKE 'frame_rank_places'");
    if(!$columnCheck || !$columnCheck->num_rows){
        $mysqli->query("ALTER TABLE `photo_frame_rules` ADD COLUMN `frame_rank_places` MEDIUMTEXT NULL AFTER `frame_places`");
    }
    if($columnCheck) $columnCheck->free();
    $columnCheck = $mysqli->query("SHOW COLUMNS FROM `photo_frame_rules` LIKE 'frame_place_sizes'");
    if(!$columnCheck || !$columnCheck->num_rows){
        $mysqli->query("ALTER TABLE `photo_frame_rules` ADD COLUMN `frame_place_sizes` MEDIUMTEXT NULL AFTER `frame_size`");
    }
    if($columnCheck) $columnCheck->free();
    foreach(array('level_radius' => "SMALLINT(5) UNSIGNED NOT NULL DEFAULT 20 AFTER `level_font`", 'level_height' => "SMALLINT(5) UNSIGNED NOT NULL DEFAULT 17 AFTER `level_radius`") as $column => $definition){
        $columnCheck = $mysqli->query("SHOW COLUMNS FROM `photo_frame_settings` LIKE '" . $mysqli->real_escape_string($column) . "'");
        if(!$columnCheck || !$columnCheck->num_rows){
            $mysqli->query("ALTER TABLE `photo_frame_settings` ADD COLUMN `" . $column . "` " . $definition);
        }
        if($columnCheck) $columnCheck->free();
    }
    $mysqli->query("INSERT IGNORE INTO photo_frame_settings (id, level_enabled, level_x, level_y, level_scale, level_font, level_radius, level_height) VALUES (1, 1, 0, 0, 100, 10, 20, 17)");
    $done = true;
}
function aaFrameSafeName($name){
    $name = basename((string)$name);
    if($name === '' || strlen($name) > 100 || !preg_match('/^[A-Za-z0-9_-]+\.(?:png|jpe?g|gif|webp)$/i', $name)){
        return '';
    }
    return $name;
}
function aaFrameDirectory(){
    return dirname(__DIR__) . '/files/frame/';
}
function aaFrameList(){
    $out = array();
    $files = glob(aaFrameDirectory() . '*');
    if($files){
        foreach($files as $path){
            if(!is_file($path) || is_link($path)) continue;
            $name = aaFrameSafeName(basename($path));
            if($name !== '') $out[] = $name;
        }
    }
    natcasesort($out);
    return array_values($out);
}
function aaFrameNormalizeRule($r){
    $legacyRanks = json_decode($r['frame_ranks'] ?? '[]', true);
    $legacyPlaces = json_decode($r['frame_places'] ?? '[]', true);
    if(!is_array($legacyRanks)) $legacyRanks = array();
    if(!is_array($legacyPlaces)) $legacyPlaces = array();
    $rankPlaces = json_decode($r['frame_rank_places'] ?? '', true);
    if(!is_array($rankPlaces)){
        // Existing V2 rule: its place list applied to every selected rank.
        $rankPlaces = array();
        foreach($legacyRanks as $rank) $rankPlaces[(string)(int)$rank] = $legacyPlaces;
    }
    $normalized = array();
    $allPlaces = array();
    foreach($rankPlaces as $rank => $places){
        $rank = (int)$rank;
        if($rank < 1 || $rank > 100 || !is_array($places)) continue;
        $validPlaces = array();
        foreach($places as $place){
            $place = (string)$place;
            if(in_array($place, array('list','chat','social','daily','stories','comments','friends','categories','leaderboard','private','profile','header'), true) && !in_array($place, $validPlaces, true)){
                $validPlaces[] = $place;
                if(!in_array($place, $allPlaces, true)) $allPlaces[] = $place;
            }
        }
        if(count($validPlaces)) $normalized[(string)$rank] = $validPlaces;
    }
    $r['rank_places'] = $normalized;
    $r['ranks'] = array_map('intval', array_keys($normalized));
    $r['places'] = $allPlaces;
    $r['frame_size'] = max(105, min(220, (int)($r['frame_size'] ?? 140)));
    $savedSizes = json_decode($r['frame_place_sizes'] ?? '', true);
    if(!is_array($savedSizes)) $savedSizes = array();
    $placeSizes = array();
    foreach(array('list', 'chat', 'private', 'profile', 'daily_stories', 'categories') as $placeKey){
        $placeSizes[$placeKey] = max(105, min(220, (int)($savedSizes[$placeKey] ?? $r['frame_size'])));
    }
    $r['place_sizes'] = $placeSizes;
    unset($r['frame_ranks'], $r['frame_places'], $r['frame_rank_places'], $r['frame_place_sizes']);
    return $r;
}
function aaFrameGetRules(){
    aaFrameEnsureSchema();
    global $mysqli;
    $out = array();
    $q = $mysqli->query("SELECT frame_name, frame_ranks, frame_places, frame_rank_places, frame_size, frame_place_sizes FROM photo_frame_rules");
    if($q){
        while($r = $q->fetch_assoc()) $out[] = aaFrameNormalizeRule($r);
        $q->free();
    }
    return $out;
}
function aaFrameGetLevelSettings(){
    aaFrameEnsureSchema();
    global $mysqli;
    $default = array('level_enabled'=>1, 'level_x'=>0, 'level_y'=>0, 'level_scale'=>100, 'level_font'=>10, 'level_radius'=>20, 'level_height'=>17);
    $q = $mysqli->query("SELECT level_enabled, level_x, level_y, level_scale, level_font, level_radius, level_height FROM photo_frame_settings WHERE id = 1 LIMIT 1");
    if($q && $q->num_rows){
        $r = $q->fetch_assoc();
        $default['level_enabled'] = (int)$r['level_enabled'];
        $default['level_x'] = max(-24, min(24, (int)$r['level_x']));
        $default['level_y'] = max(-24, min(24, (int)$r['level_y']));
        $default['level_scale'] = max(55, min(180, (int)$r['level_scale']));
        $default['level_font'] = max(7, min(18, (int)$r['level_font']));
        $default['level_radius'] = max(0, min(24, (int)$r['level_radius']));
        $default['level_height'] = max(12, min(30, (int)$r['level_height']));
        $q->free();
    }
    return $default;
}
function aaFrameRuleFor($frame){
    aaFrameEnsureSchema();
    $frame = aaFrameSafeName($frame);
    $default = array('ranks'=>array(), 'places'=>array(), 'rank_places'=>array(), 'frame_size'=>140, 'place_sizes'=>array('list'=>140, 'chat'=>140, 'private'=>140, 'profile'=>140, 'daily_stories'=>140, 'categories'=>140));
    if($frame === '') return $default;
    foreach(aaFrameGetRules() as $rule){
        if($rule['frame_name'] === $frame) return $rule;
    }
    return $default;
}
function aaFrameAdminAllowed(){
    return function_exists('canManageAddons') && canManageAddons();
}
function aaFrameStaffAllowed(){
    global $addons;
    $required = isset($addons['custom1']) ? (int)$addons['custom1'] : 0;
    return $required >= 70 && $required <= 100 && boomAllow($required);
}
function aaFrameRanks(){
    // Use CodyChat's own registered rank list so newly-added system ranks
    // appear here automatically with their localized rankTitle() label.
    // Photo-frame assignment is limited to real member ranks from 1 to 100;
    // guest (0), bot rank, and the special nobody rank (999) are excluded.
    $valid = array();
    if(!function_exists('rankList')) return $valid;
    foreach(rankList() as $rank){
        $rank = (int)$rank;
        if($rank < 1 || $rank > 100) continue;
        if(function_exists('botRank') && $rank === (int)botRank()) continue;
        if(!function_exists('rankTitle')) continue;
        $title = trim(strip_tags((string)rankTitle($rank)));
        if($title === '') continue;
        $valid[$rank] = $rank;
    }
    ksort($valid, SORT_NUMERIC);
    return array_values($valid);
}
aaFrameEnsureSchema();
?>
