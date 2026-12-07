<?php
$load_addons = 'AA_photo_frame';
require_once('../../../system/config_addons.php');

function aaFrameRespond($value){
    echo $value;
    exit;
}
function aaFrameValidateSelected($frame){
    $frame = aaFrameSafeName($frame);
    if($frame === '' || !is_file(aaFrameDirectory() . $frame)) return '';
    return $frame;
}
function aaFrameSetUser($userId, $frame){
    global $mysqli;
    $userId = (int)$userId;
    $frame = aaFrameValidateSelected($frame);
    if($userId < 1 || $frame === '') return false;
    $stmt = $mysqli->prepare("SELECT frame_id FROM photo_frames WHERE user_id = ? LIMIT 1");
    if(!$stmt) return false;
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $exists = ($res && $res->num_rows > 0);
    $stmt->close();
    if($exists){
        $stmt = $mysqli->prepare("UPDATE photo_frames SET frame_name = ? WHERE user_id = ?");
        if(!$stmt) return false;
        $stmt->bind_param('si', $frame, $userId);
    }
    else{
        $stmt = $mysqli->prepare("INSERT INTO photo_frames (user_id, frame_name) VALUES (?, ?)");
        if(!$stmt) return false;
        $stmt->bind_param('is', $userId, $frame);
    }
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}
function aaFrameDeleteUser($userId){
    global $mysqli;
    $userId = (int)$userId;
    if($userId < 1) return false;
    $stmt = $mysqli->prepare("DELETE FROM photo_frames WHERE user_id = ?");
    if(!$stmt) return false;
    $stmt->bind_param('i', $userId);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

if(isset($_POST['save_settings'])){
    if(!aaFrameAdminAllowed()) aaFrameRespond('0');
    $rank = (int)$_POST['set_addon_access'];
    $staff = (int)$_POST['set_addon_access_staff'];
    $valid = rankList();
    if(!in_array($rank, $valid, true) || !in_array($staff, $valid, true)) aaFrameRespond('0');
    $stmt = $mysqli->prepare("UPDATE boom_addons SET addons_access = ?, custom1 = ? WHERE addons = 'AA_photo_frame'");
    if(!$stmt) aaFrameRespond('0');
    $stmt->bind_param('ii', $rank, $staff);
    $ok = $stmt->execute();
    $stmt->close();
    aaFrameRespond($ok ? '1' : '0');
}

if(isset($_POST['save_frame_rule'])){
    if(!aaFrameAdminAllowed()) aaFrameRespond('0');
    $frame = aaFrameValidateSelected($_POST['frame_name'] ?? '');
    if($frame === '') aaFrameRespond('0');
    $allowedRanks = aaFrameRanks();
    $allowedPlaces = array('list', 'chat', 'social', 'comments', 'friends', 'leaderboard', 'private', 'profile', 'header');
    $rawMap = json_decode((string)($_POST['rank_places'] ?? ''), true);
    if(!is_array($rawMap)) $rawMap = array();
    $rankPlaces = array();
    $ranks = array();
    $allPlaces = array();
    foreach($rawMap as $rawRank => $rawPlaces){
        $rank = (int)$rawRank;
        if(!in_array($rank, $allowedRanks, true) || !is_array($rawPlaces)) continue;
        $places = array();
        foreach($rawPlaces as $value){
            $value = (string)$value;
            if(in_array($value, $allowedPlaces, true) && !in_array($value, $places, true)){
                $places[] = $value;
                if(!in_array($value, $allPlaces, true)) $allPlaces[] = $value;
            }
        }
        if(count($places)){
            $rankPlaces[(string)$rank] = $places;
            $ranks[] = $rank;
        }
    }
    $size = max(105, min(220, (int)($_POST['frame_size'] ?? 140)));

    // A rank can have only one active frame in each display location.
    $otherRules = aaFrameGetRules();
    foreach($otherRules as $other){
        if($other['frame_name'] === $frame) continue;
        foreach($rankPlaces as $rankValue => $places){
            $otherPlaces = isset($other['rank_places'][(string)$rankValue]) ? $other['rank_places'][(string)$rankValue] : array();
            foreach($places as $placeValue){
                if(in_array($placeValue, $otherPlaces, true)) aaFrameRespond('2');
            }
        }
    }

    $ranksJson = json_encode(array_values($ranks));
    $placesJson = json_encode(array_values($allPlaces));
    $rankPlacesJson = json_encode($rankPlaces);
    $stmt = $mysqli->prepare("INSERT INTO photo_frame_rules (frame_name, frame_ranks, frame_places, frame_rank_places, frame_size) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE frame_ranks = VALUES(frame_ranks), frame_places = VALUES(frame_places), frame_rank_places = VALUES(frame_rank_places), frame_size = VALUES(frame_size)");
    if(!$stmt) aaFrameRespond('0');
    $stmt->bind_param('ssssi', $frame, $ranksJson, $placesJson, $rankPlacesJson, $size);
    $ok = $stmt->execute();
    $stmt->close();
    aaFrameRespond($ok ? '1' : '0');
}

if(isset($_POST['save_level_settings'])){
    if(!aaFrameAdminAllowed()) aaFrameRespond('0');
    $enabled = !empty($_POST['level_enabled']) ? 1 : 0;
    $x = max(-24, min(24, (int)($_POST['level_x'] ?? 0)));
    $y = max(-24, min(24, (int)($_POST['level_y'] ?? 0)));
    $scale = max(55, min(180, (int)($_POST['level_scale'] ?? 100)));
    $font = max(7, min(18, (int)($_POST['level_font'] ?? 10)));
    $stmt = $mysqli->prepare("INSERT INTO photo_frame_settings (id, level_enabled, level_x, level_y, level_scale, level_font) VALUES (1, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE level_enabled = VALUES(level_enabled), level_x = VALUES(level_x), level_y = VALUES(level_y), level_scale = VALUES(level_scale), level_font = VALUES(level_font)");
    if(!$stmt) aaFrameRespond('0');
    $stmt->bind_param('iiiii', $enabled, $x, $y, $scale, $font);
    $ok = $stmt->execute();
    $stmt->close();
    aaFrameRespond($ok ? '1' : '0');
}

if(isset($_POST['set_photo_frame'])){
    if(!boomAllow($addons['addons_access'])) aaFrameRespond('0');
    $ok = aaFrameSetUser($data['user_id'], $_POST['set_photo_frame']);
    aaFrameRespond($ok ? '1' : '0');
}
if(isset($_POST['del_frame_target'])){
    if(!boomAllow($addons['addons_access'])) aaFrameRespond('0');
    $ok = aaFrameDeleteUser($data['user_id']);
    aaFrameRespond($ok ? '1' : '0');
}
if(isset($_POST['set_photo_frame_staff']) && isset($_POST['frame_target_staff'])){
    if(!boomAllow($addons['addons_access']) || !aaFrameStaffAllowed()) aaFrameRespond('0');
    $target = (int)$_POST['frame_target_staff'];
    if($target < 1 || empty(userDetails($target))) aaFrameRespond('0');
    $ok = aaFrameSetUser($target, $_POST['set_photo_frame_staff']);
    aaFrameRespond($ok ? '1' : '0');
}
if(isset($_POST['del_frame_target_staff'])){
    if(!boomAllow($addons['addons_access']) || !aaFrameStaffAllowed()) aaFrameRespond('0');
    $target = (int)$_POST['del_frame_target_staff'];
    if($target < 1 || empty(userDetails($target))) aaFrameRespond('0');
    $ok = aaFrameDeleteUser($target);
    aaFrameRespond($ok ? '1' : '0');
}

aaFrameRespond('0');
?>
