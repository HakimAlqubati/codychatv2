<?php
require(__DIR__ . '/../config.php');

function processBadge() {
    global $mysqli, $data, $setting;
    if ($setting['use_badge'] == 0) {
        return;
    }
    $update = [];
    
    $count_result = $mysqli->query("SELECT COUNT(post_id) as mycount FROM boom_chat WHERE user_id = '{$data['user_id']}'");
    $count_data = $count_result->fetch_assoc();
    $mycount = $count_data['mycount'];
    if ($mycount >= $setting['bachat'] && getUserBadgeCount($data['user_id'], 'badge_chat') == 0) {
        $mysqli->query("UPDATE boom_users_data SET badge_chat = badge_chat + 1 WHERE uid = '{$data['user_id']}'");
        boomNotify('badge_chat', array('target' => $data['user_id'], 'source' => 'badge', 'icon' => 'badge', 'custom' => badgeCount(getUserBadgeCount($data['user_id'], 'badge_chat'))));
        $update[] = 'chat';
    }
    
    $gift_count = 0;
    $gift_result = $mysqli->query("SELECT SUM(gift_count) as gcount FROM boom_users_gift WHERE target = '{$data['user_id']}'");
    if ($gift_result && $gift_result->num_rows > 0) {
        $gift_data = $gift_result->fetch_assoc();
        $gift_count = (int) $gift_data['gcount'];
    }
    if ($gift_count >= $setting['bagift'] && getUserBadgeCount($data['user_id'], 'badge_gift') == 0) {
        $mysqli->query("UPDATE boom_users_data SET badge_gift = badge_gift + 1 WHERE uid = '{$data['user_id']}'");
        boomNotify('badge_gift', array('target' => $data['user_id'], 'source' => 'badge', 'icon' => 'badge', 'custom' => badgeCount(getUserBadgeCount($data['user_id'], 'badge_gift'))));
        $update[] = 'gift';
    }
    
    $like_count = 0;
    $like_result = $mysqli->query("SELECT COUNT(id) as lcount FROM boom_pro_like WHERE target = '{$data['user_id']}'");
    if ($like_result && $like_result->num_rows > 0) {
        $like_data = $like_result->fetch_assoc();
        $like_count = (int) $like_data['lcount'];
    }
    if ($like_count >= $setting['balike'] && getUserBadgeCount($data['user_id'], 'badge_like') == 0) {
        $mysqli->query("UPDATE boom_users_data SET badge_like = badge_like + 1 WHERE uid = '{$data['user_id']}'");
        boomNotify('badge_like', array('target' => $data['user_id'], 'source' => 'badge', 'icon' => 'badge', 'custom' => badgeCount(getUserBadgeCount($data['user_id'], 'badge_like'))));
        $update[] = 'like';
    }
    
    $friend_count = 0;
    $friend_result = $mysqli->query("SELECT COUNT(id) as fcount FROM boom_friends WHERE target = '{$data['user_id']}' AND fstatus = 1");
    if ($friend_result && $friend_result->num_rows > 0) {
        $friend_data = $friend_result->fetch_assoc();
        $friend_count = (int) $friend_data['fcount'];
    }
    if ($friend_count >= $setting['bfriend'] && getUserBadgeCount($data['user_id'], 'badge_friend') == 0) {
        $mysqli->query("UPDATE boom_users_data SET badge_friend = badge_friend + 1 WHERE uid = '{$data['user_id']}'");
        boomNotify('badge_friend', array('target' => $data['user_id'], 'source' => 'badge', 'icon' => 'badge', 'custom' => badgeCount(getUserBadgeCount($data['user_id'], 'badge_friend'))));
        $update[] = 'friend';
    }
    
    if ($data['user_ruby'] >= $setting['baruby'] && getUserBadgeCount($data['user_id'], 'badge_ruby') == 0) {
        $mysqli->query("UPDATE boom_users_data SET badge_ruby = badge_ruby + 1 WHERE uid = '{$data['user_id']}'");
        boomNotify('badge_ruby', array('target' => $data['user_id'], 'source' => 'badge', 'icon' => 'badge', 'custom' => badgeCount(getUserBadgeCount($data['user_id'], 'badge_ruby'))));
        $update[] = 'ruby';
    }
    
    if ($data['user_gold'] >= $setting['bagold'] && getUserBadgeCount($data['user_id'], 'badge_gold') == 0) {
        $mysqli->query("UPDATE boom_users_data SET badge_gold = badge_gold + 1 WHERE uid = '{$data['user_id']}'");
        boomNotify('badge_gold', array('target' => $data['user_id'], 'source' => 'badge', 'icon' => 'badge', 'custom' => badgeCount(getUserBadgeCount($data['user_id'], 'badge_gold'))));
        $update[] = 'gold';
    }
    
    if ($data['user_beat'] >= $setting['babeat'] && getUserBadgeCount($data['user_id'], 'badge_beat') == 0) {
        $mysqli->query("UPDATE boom_users_data SET badge_beat = badge_beat + 1 WHERE uid = '{$data['user_id']}'");
        boomNotify('badge_beat', array('target' => $data['user_id'], 'source' => 'badge', 'icon' => 'badge', 'custom' => badgeCount(getUserBadgeCount($data['user_id'], 'badge_beat'))));
        $update[] = 'beat';
    }

    if (!empty($data['user_auth']) && getUserBadgeCount($data['user_id'], 'badge_auth') == 0) {
        $mysqli->query("UPDATE boom_users_data SET badge_auth = 1 WHERE uid = '{$data['user_id']}'");
        boomNotify('badge_auth', array('target' => $data['user_id'], 'source' => 'badge', 'icon' => 'badge'));
        $update[] = 'auth';
    }
    
    if (!empty($update)) {
        redisUpdateUser($data['user_id']);
        return batch(
            ['etype' => 'action', 'efunc' => 'badgePlay', 'edata' => ['badges' => $update]],
        );
    }
}

function getUserBadgeCount($uid, $column) {
    global $mysqli;
    $result = $mysqli->query("SELECT $column FROM boom_users_data WHERE uid = '$uid'");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return (int) $row[$column];
    }
    return 0;
}

echo processBadge();
die();