<?php
require(__DIR__ . '/../config_session.php');

if (isset($_POST['svu_name_color'])) {
    saveNameColor();
    die();
}

if (isset($_POST['svu_csafety'])) {
    saveChildSafety();
    die();
}

if (isset($_POST['svu_sound'])) {
    saveSound();
    die();
}

if (isset($_POST['svu_info'])) {
    saveInfo();
    die();
}

if (isset($_POST['svu_text_color'])) {
    saveTextColor();
    die();
}

if (isset($_POST['svu_location'])) {
    saveLocation();
    die();
}

if (isset($_POST['acu_del_pstyle'])) {
    deleteProfileStyle();
    die();
}

if (isset($_POST['svu_relation'])) {
    saveRelation();
    die();
}

if (isset($_POST['svu_username'])) {
    saveUsername();
    die();
}

if (isset($_POST['svu_mood'])) {
    saveMood();
    die();
}

if (isset($_POST['svu_shared'])) {
    saveShared();
    die();
}

if (isset($_POST['svu_pref'])) {
    savePreference();
    die();
}

if (isset($_POST['svu_about'])) {
    saveAbout();
    die();
}

if (isset($_POST['svu_pstyle'])) {
    saveProfileStyle();
    die();
}

if (isset($_POST['svu_theme'])) {
    saveTheme();
    die();
}

if (isset($_POST['svu_status'])) {
    saveStatus();
    die();
}

die();

function saveNameColor() {
    global $mysqli, $data;

    $color = escape($_POST['color']);
    $font = escape($_POST['font']);

    $mysqli->query("UPDATE boom_users SET user_color = '$color', user_font = '$font' WHERE user_id = '{$data['user_id']}'");
    $chatshopConflicts = [];
    if((string)($data['user_color'] ?? '') !== (string)$color){ $chatshopConflicts[] = 'feature.name-color'; }
    if((string)($data['user_font'] ?? '') !== (string)$font){ $chatshopConflicts[] = 'feature.name-font'; }
    if($chatshopConflicts && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], $chatshopConflicts); }
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('saved'));
    die();
}

function saveChildSafety() {
    global $mysqli, $data;

    $safety = escape($_POST['safety'], true);

    $mysqli->query("UPDATE boom_users SET uchild = '$safety' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('saved'));
    die();
}

function saveSound() {
    global $mysqli, $data;

    $chat = isset($_POST['chat']) ? escape($_POST['chat'], true) : 0;
    $private = isset($_POST['private']) ? escape($_POST['private'], true) : 0;
    $notification = isset($_POST['notification']) ? escape($_POST['notification'], true) : 0;
    $name = isset($_POST['name']) ? escape($_POST['name'], true) : 0;
    $call = isset($_POST['call']) ? escape($_POST['call'], true) : 0;

    $sound = soundCode('chat', $chat) . soundCode('private', $private) . soundCode('notify', $notification) . soundCode('name', $name) . soundCode('call', $call);

    if ($sound == '') {
        $sound = '0';
    }

    $mysqli->query("UPDATE boom_users SET user_sound = '$sound' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo batch();
    die();
}

function saveInfo() {
    global $mysqli, $data;

    $birth = escape($_POST['birth']);
    $gender = escape($_POST['gender'], true);
    $age = getDateAge($birth);

    $mysqli->query("UPDATE boom_users SET user_birth = '$birth', user_age = '$age', user_sex = '$gender', user_info = 1 WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('saved'));
    die();
}

function saveTextColor() {
    global $mysqli, $data;

    $color = escape($_POST['color']);
    $bold = escape($_POST['bold']);
    $font = escape($_POST['font']);

    $mysqli->query("UPDATE boom_users SET bccolor = '$color', bcbold = '$bold', bcfont = '$font' WHERE user_id = '{$data['user_id']}'");
    $chatshopConflicts = [];
    if((string)($data['bccolor'] ?? '') !== (string)$color || (string)($data['bcbold'] ?? '') !== (string)$bold){ $chatshopConflicts[] = 'feature.text-color'; }
    if((string)($data['bcfont'] ?? '') !== (string)$font){ $chatshopConflicts[] = 'feature.text-font'; }
    if($chatshopConflicts && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], $chatshopConflicts); }
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('saved'));
    die();
}

function saveLocation() {
    global $mysqli, $data;

    $language = escape($_POST['language']);
    $country = escape($_POST['country']);
    $timezone = escape($_POST['timezone']);

    $mysqli->query("UPDATE boom_users SET user_language = '$language', country = '$country', user_timezone = '$timezone' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo json_encode([['etype' => 'reload']]);
    die();
}

function deleteProfileStyle() {
    global $mysqli, $data;

    $mysqli->query("UPDATE boom_users SET user_pstyle = '' WHERE user_id = '{$data['user_id']}'");
    if(!empty($data['user_pstyle']) && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], ['feature.profile-color','feature.profile-shadow','feature.profile-icons-color']); }
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('saved'));
    die();
}

function saveRelation() {
    global $mysqli, $data;

    $relation = escape($_POST['relation']);

    $mysqli->query("UPDATE boom_users SET user_relation = '$relation' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('saved'));
    die();
}

function saveUsername() {
    global $mysqli, $data;

    if (!setPost('name')) {
        die();
    }
    $name = escape($_POST['name']);
    if (!validName($name)) {
        echo boomError('error');
        die();
    }
    $old_name = $data['user_name'];
    if ($old_name == $name) {
        echo batch(
            batchHideModal(),
            batchSuccess('saved')
        );
        die();
    }
    changeNameLog($data, $name);
    $mysqli->query("UPDATE boom_users SET user_name = '$name' WHERE user_id = '{$data['user_id']}'");
    if(function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], ['feature.change-username']); }
    boomConsole('rename_user', [
        'target' => $data['user_id'],
        'custom' => $old_name
    ]);
    redisUpdateUser($data['user_id']);
    echo batch(
        batchHideModal(),
        batchSuccess('saved'),
        batchActionArgs('updateUserlistName', [$data['user_id'], $name])
    );
    die();
}

function saveMood() {
    global $mysqli, $data;

    $mood = escape($_POST['mood']);

    $mysqli->query("UPDATE boom_users SET user_mood = '$mood' WHERE user_id = '{$data['user_id']}'");
    if((string)($data['user_mood'] ?? '') !== (string)$mood && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], ['feature.status-text']); }
    redisUpdateUser($data['user_id']);

    echo batch(
        batchSuccess('saved'),
        batchActionArgs('updateUserlistMood', [$data['user_id'], $mood])
    );
    die();
}

function saveShared() {
    global $mysqli, $data;

    $ashare = isset($_POST['ashare']) ? escape($_POST['ashare'], true) : 0;
    $sshare = isset($_POST['sshare']) ? escape($_POST['sshare'], true) : 0;
    $lshare = isset($_POST['lshare']) ? escape($_POST['lshare'], true) : 0;
    $fshare = isset($_POST['fshare']) ? escape($_POST['fshare'], true) : 0;
    $gshare = isset($_POST['gshare']) ? escape($_POST['gshare'], true) : 0;

    $mysqli->query("UPDATE boom_users SET ashare = '$ashare', sshare = '$sshare', lshare = '$lshare', fshare = '$fshare', gshare = '$gshare' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo batch();
    die();
}

function savePreference() {
    global $mysqli, $data;

    $pcall = isset($_POST['pcall']) ? escape($_POST['pcall'], true) : 0;
    $ppriv = isset($_POST['ppriv']) ? escape($_POST['ppriv'], true) : 0;
    $pbubble = isset($_POST['pbubble']) ? escape($_POST['pbubble'], true) : 0;
    $pmusic = isset($_POST['pmusic']) ? escape($_POST['pmusic'], true) : 0;
    $pfriend = isset($_POST['pfriend']) ? escape($_POST['pfriend'], true) : 0;
    $plogin = isset($_POST['plogin']) ? escape($_POST['plogin'], true) : 0;

    $mysqli->query("UPDATE boom_users SET user_call = '$pcall', user_private = '$ppriv', user_bubble = '$pbubble', pmusic = '$pmusic', ufriend = '$pfriend', ulogin = '$plogin' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('saved'));
    die();
}

function saveAbout() {
    global $mysqli, $data;

    $about = escape($_POST['about']);

    $mysqli->query("UPDATE boom_users_data SET user_about = '$about' WHERE uid = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('saved'));
    die();
}

function saveProfileStyle() {
    global $mysqli, $data;

    $pstyle = escape($_POST['id'], true);

    $mysqli->query("UPDATE boom_users SET user_pstyle = '$pstyle' WHERE user_id = '{$data['user_id']}'");
    if((string)($data['user_pstyle'] ?? '') !== (string)$pstyle && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], ['feature.profile-color','feature.profile-shadow','feature.profile-icons-color']); }
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('saved'));
    die();
}

function saveTheme() {
    global $mysqli, $data;

    $theme = escape($_POST['theme']);

    $mysqli->query("UPDATE boom_users SET user_theme = '$theme' WHERE user_id = '{$data['user_id']}'");
    if((string)($data['user_theme'] ?? '') !== (string)$theme && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], ['feature.theme']); }
    redisUpdateUser($data['user_id']);

    echo batch(
        batchSuccess('saved'),
        batchAttr('actual_theme', 'href', 'css/themes/' . $theme . '/' . $theme . '.css' . boomFileVersion())
    );
    die();
}

function saveStatus() {
    global $mysqli, $data;

    $status = escape($_POST['status'], true);

    if (!validStatus($status)) {
        $status = 1;
    }

    $mysqli->query("UPDATE boom_users SET user_status = '$status' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo batch(
        batchHide('status_menu'),
        batchSuccess('saved'),
        batchAttr('status_icon', 'src', 'default_images/status/' . statusIcon($status)),
        batchClassAttr('status_icon', 'src', 'default_images/status/' . statusIcon($status)),
        batchActionArgs('updateUserlistStatus', [$data['user_id'], $status])
    );
    die();
}
