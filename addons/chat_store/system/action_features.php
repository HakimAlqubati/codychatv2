<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
require_once __DIR__ . '/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
if ((csStoreGetMeta('store_lifecycle','installed') !== 'installed' || csStoreGetMeta('store_enabled','1') !== '1') && (!function_exists('canManageAddons') || !canManageAddons())) { http_response_code(403); exit('0'); }

//=== Fancy Name System
if(isset($_POST['my_username_color'])){
	$name = escape($_POST['my_username_color']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET user_color = '$name' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}
if(isset($_POST['set_fancy_name'])){
	$name = escape($_POST['set_fancy_name']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET fancy_name = '$name' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}
if(isset($_POST['delete_fancy_system'])){
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET fancy_name = '' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}

// Profile Song System
if(isset($_POST['delete_profile_song'])){
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET pro_song = '' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}

// Name Wings System
if(isset($_POST['set_wing1'], $_POST['set_wing2'])){
	$wing1 = escape($_POST['set_wing1']);
	$wing2 = escape($_POST['set_wing2']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET name_wing1 = '$wing1', name_wing2 = '$wing2', name_smile = '0' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}
if(isset($_POST['delete_name_wings'])){
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET name_wing1 = '', name_wing2 = '' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}

// Profile Colors System
if(isset($_POST['my_newpro_color'])){
	$pro_color = escape($_POST['my_newpro_color']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET pro_color = '$pro_color', pro_background = '' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}
if(isset($_POST['my_newpro_shadow'])){
	$pro_shadow = escape($_POST['my_newpro_shadow']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET pro_shadow = '$pro_shadow' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}
if(isset($_POST['pro_main_color'], $_POST['pro_sub_color'], $_POST['pro_menu_color'])){
	$pro_main_color = escape($_POST['pro_main_color']);
	$pro_sub_color = escape($_POST['pro_sub_color']);
	$pro_menu_color = escape($_POST['pro_menu_color']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET pro_text_main = '$pro_main_color', pro_text_sub = '$pro_sub_color', pro_text_menu = '$pro_menu_color' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}
if(isset($_POST['delete_profile_colors'])){
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET pro_shadow = '', pro_color = '', pro_text_main = '', pro_text_sub = '', pro_text_menu = '', pro_background = '' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}

// Name Smile System
if(isset($_POST['set_name_smile'])){
	$smile = escape($_POST['set_name_smile']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET name_smile = '$smile', name_wing1 = '', name_wing2 = '' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}
if(isset($_POST['delete_name_smile'])){
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET name_smile = '0' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}

// Profile Social Media System
if(isset($_POST['set_pro_fb'], $_POST['set_pro_insta'], $_POST['set_pro_tw'], $_POST['set_pro_wp'], $_POST['set_pro_phone'])){
	$fb = escape($_POST['set_pro_fb']);
	$insta = escape($_POST['set_pro_insta']);
	$tw = escape($_POST['set_pro_tw']);
	$wp = escape($_POST['set_pro_wp']);
	$phone = escape($_POST['set_pro_phone']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET pro_fb = '$fb', pro_insta = '$insta', pro_tw = '$tw', pro_wp = '$wp', pro_phone = '$phone' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}

// Profile Photo Shadow System
if(isset($_POST['my_newpic_color'])){
	$pic = escape($_POST['my_newpic_color']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET pic_shadow = '$pic' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}
if(isset($_POST['delete_pic_shadow'])){
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET pic_shadow = '' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}

// The native store schema helper creates boom_users.photo_frame once, when absent.
// photo frame
if (isset($_POST['set_photo_frame'])) {
    if ((int)$data['user_prim'] < 1) { http_response_code(403); exit('0'); }
    $frame = basename((string)$_POST['set_photo_frame']);
    if (!preg_match('/\A[a-zA-Z0-9_-]{1,80}\.(?:png|webp)\z/i', $frame)) { exit('0'); }
    $framePath = __DIR__ . '/../files/frame/' . $frame;
    if (!is_file($framePath) || is_link($framePath)) { exit('0'); }
    $frameInfo = @getimagesize($framePath);
    if (!$frameInfo || !in_array($frameInfo['mime'], array('image/png', 'image/webp'), true)) { exit('0'); }
    $stmt = $mysqli->prepare("UPDATE boom_users SET photo_frame = ?, pic_shadow = '' WHERE user_id = ? LIMIT 1");
    if (!$stmt) { exit('0'); }
    $userId = (int)$data['user_id'];
    $stmt->bind_param('si', $frame, $userId);
    $ok = $stmt->execute();
    $stmt->close();
    echo $ok ? 1 : 0;
    die();
}
if(isset($_POST['delete_photo_frame'])){
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET photo_frame = '' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}

// name flare
if(isset($_POST['set_name_flare'])){
    $flare = escape($_POST['set_name_flare']);
	if($data['user_prim'] == 0){
        die();
    }
	$mysqli->query("UPDATE boom_users SET user_color = '$flare', fancy_color = '', fancy_glow = '' WHERE user_id = '{$data['user_id']}'");
	echo 1;
	die();
}

?>