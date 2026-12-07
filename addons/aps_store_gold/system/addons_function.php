<?php
// Remote URL-to-PHP file loading was removed: it allowed unauthenticated server-side file creation.
if (is_file(BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php')) {
    require_once BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php';
}
define('COUNTGOLD', 10000);
function shadowProfile($sel, $type, $min = 1){
	$show_c = '';
	switch($type){
		case 1:
			$c = 'choice';
			break;
		case 2:
			$c = 'user_choice';
			break;
		case 3:
			$c = 'name_choice ps_choice';
			break;
		default:
			return false;
	}
	for ($n = $min; $n <= 32; $n++) {
		$val = 'psshadow' . $n;
		$back = 'backpsshadow' . $n;
		$add_sel = '';
		if($val == $sel){
			$add_sel = '<i class="fa fa-check bccheck"></i>';
		}
		$show_c .= '<div data="' . $val . '" class="ps_switch ' . $c . ' ' . $back . '">' . $add_sel . '</div>';
	}
	return $show_c;
}
function frameProfile($sel){
    $html = '';
    $frames = function_exists('aaFrameFiles') ? aaFrameFiles() : array();
    foreach ($frames as $frame) {
        $url = function_exists('aaFrameImageUrl') ? aaFrameImageUrl($frame) : '';
        if ($url === '') continue;
        $selected = ($frame === $sel) ? '<i class="bccheck fa fa-check"></i>' : '';
        $html .= '<div data="' . htmlspecialchars($frame, ENT_QUOTES, 'UTF-8') . '" class="name_choice ps_choice_frame frame_div">'
            . '<img class="frame_switch" src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" alt="">' . $selected . '</div>';
    }
    return $html;
}

function gradChoiceProfile($sel, $type, $min = 1){
	$show_c = '';
	switch($type){
		case 1:
			$c = 'choice';
			break;
		case 2:
			$c = 'user_choice';
			break;
		case 3:
			$c = 'name_choice';
			break;
		default:
			return false;
	}
	for ($n = $min; $n <= 80; $n++) {
		$val = 'bgrad' . $n;
		$back = 'backgrad' . $n;
		$add_sel = '';
		if($back == $sel){
			$add_sel = '<i class="fa fa-check bccheck"></i>';
		}
		$show_c .= '<div data="' . $back . '" class="color_switch ' . $c . ' ' . $back . '">' . $add_sel . '</div>';
	}
	return $show_c;
}
function colorChoiceProfile($sel, $type, $min = 1){
	$show_c = '';
	switch($type){
		case 1:
			$c = 'choice';
			break;
		case 2:
			$c = 'user_choice';
			break;
		case 3:
			$c = 'name_choice';
			break;
		default:
			return false;
	}
	for ($n = $min; $n <= 112; $n++) {
		$val = 'bcolor' . $n;
		$back = 'bcback' . $n;
		$add_sel = '';
		if($back == $sel){
			$add_sel = '<i class="fa fa-check bccheck"></i>';
		}
		$show_c .= '<div data="' . $back . '" class="color_switch ' . $c . ' ' . $back . '">' . $add_sel . '</div>';
	}
	return $show_c;
}
function productStore($admin = 0){
	global $mysqli, $data, $lang;
	$store_list = '';
	$get = $mysqli->query("SELECT * FROM boom_store ORDER BY store_gold ,store_type  ASC");
	if($get->num_rows > 0){
		while($product = $get->fetch_assoc()){
			if($admin != 1 && changeItemStoreUser($product['id'])){
				$store_list .= boomTemplate('../addons/aps_store_gold/system/element/item_sotre', $product);
			}else if($admin == 1){
				$store_list .= boomTemplate('../addons/aps_store_gold/system/element/item_sotre_manage', $product);
			}
		}
	}else{
		$store_list .= emptyZone($lang['no_data']);
	}
	return $store_list;
}
function manageVipItem($r){
    global $mysqli;
    $menu = '';
    $get = $mysqli->query("SELECT id, store_name FROM boom_store ORDER BY id ASC");
    if ($get) {
        while ($item = $get->fetch_assoc()) {
            $menu .= '<option value="' . (int)$item['id'] . '" ' . selCurrent($r, $item['id']) . '>' . htmlspecialchars((string)$item['store_name'], ENT_QUOTES, 'UTF-8') . '</option>';
        }
    }
    return $menu;
}

function userSearchStore($user){
    return boomTemplate('../addons/aps_store_gold/system/element/user_data', $user);
}
function listLastMembersStore($type){
    global $mysqli, $lang;
    $list_members = '';
    $column = storeType((int)$type);
    if ($column === '') return emptyZone($lang['empty'] ?? 'لا توجد نتائج');
    $getmembers = $mysqli->query("SELECT * FROM boom_users WHERE `{$column}` != '' AND user_bot = 0 ORDER BY user_join DESC LIMIT 50");
    if ($getmembers && $getmembers->num_rows > 0){
        while($members = $getmembers->fetch_assoc()){
            $members['data_store'] = (int)$type;
            $list_members .= boomTemplate('../addons/aps_store_gold/system/element/data_search', $members);
        }
    } else {
        $list_members .= emptyZone($lang['empty'] ?? 'لا توجد نتائج');
    }
    return $list_members;
}
function storeType($s){
	global $lang;
	switch($s){
		case 1:
			return 'user_music';
		case 2:
			return 'user_shadow';
		case 3:
			return 'user_profile';
		case 4:
			return 'user_photo';
		case 5:
			return 'user_frame';
		case 6:
			return 'user_icon';
		case 7:
			return 'user_badge';
		default:
			return '';
	}
}
function userAllowMusic($user){
    $music = basename((string)($user['user_music'] ?? ''));
    if ($music === '' || !preg_match('/\A[a-zA-Z0-9_.-]{1,120}\.(?:mp3|m4a|ogg|wav)\z/i', $music)) return false;
    $filename = BOOM_PATH . '/upload/upload/' . $music;
    return is_file($filename) && !is_link($filename);
}
function userAllowBadge($user){
    $name = htmlspecialchars((string)($user['user_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $badge = basename((string)($user['user_badge'] ?? ''));
    if ($badge === '' || !preg_match('/\A[a-zA-Z0-9_.-]{1,120}\.(?:png|jpe?g|gif|webp)\z/i', $badge)) return $name;
    $filename = BOOM_PATH . '/upload/upload/' . $badge;
    if (!is_file($filename) || is_link($filename)) return $name;
    return '<div class="bcell_mid bold center_item"><img class="brad50 rmargin3" style="width:30px" src="upload/upload/' . rawurlencode($badge) . '" alt=""><span>' . $name . '</span></div>';
}
function userAllowBack($user){
	if(empty($user['user_photo'])){
		return false;
	}
	return userPhotoProfile($user);
}
function userAllowShadow($user){
    $value = (string)($user['user_shadow'] ?? '');
    return preg_match('/\A[a-zA-Z0-9_-]{1,80}\z/', $value) ? $value : false;
}
function userAllowIcon($user){
    $value = (string)($user['user_icon'] ?? '');
    return preg_match('/\A[a-zA-Z0-9_-]{1,80}\z/', $value) ? $value : '';
}
function userAllowColor($user){
    $value = (string)($user['user_profile'] ?? '');
    if ($value === '') return false;
    return preg_match('/\A[a-zA-Z0-9_-]{1,80}\z/', $value) ? $value . ' white' : false;
}
function userAllowColorMusic($user){
    $value = (string)($user['user_profile'] ?? '');
    if ($value === '') return 'play_button';
    return preg_match('/\A[a-zA-Z0-9_-]{1,80}\z/', $value) ? $value . ' white' : 'play_button';
}
function userAllowFrame($user){
	if($user['user_frame'] == ''){
		return userAvatarProfile($user);
	}
	if($user['user_frame'] == 'user'){
		return userAvatarProfile($user);
	}
	return userFrameProfile($user);
}

function userTopProfile($user){
	return userAllowShadow($user) . '  ' . userAllowColor($user);
}
function userPhotoProfile($user){
    $photo = basename((string)($user['user_photo'] ?? ''));
    if ($photo === '' || !preg_match('/\A[a-zA-Z0-9_.-]{1,120}\.(?:png|jpe?g|gif|webp)\z/i', $photo)) return false;
    $path = BOOM_PATH . '/upload/upload/' . $photo;
    if (!is_file($path) || is_link($path)) return false;
    $url = 'upload/upload/' . rawurlencode($photo);
    return '<style>.store_profile_bg_active{background-image:url("' . $url . '")!important}</style>';
}
function getProfileNote($user){
	echo boomTemplate('../addons/aps_store_gold/system/element/note', $user);
}
function userAvatarProfile($user){
	echo boomTemplate('../addons/aps_store_gold/system/element/avatar', $user);
}
function userFrameProfile($user){
	echo boomTemplate('../addons/aps_store_gold/system/element/avatar_frame', $user);
}
function storeItemPrice($s){
    global $mysqli;
    $id = (int)$s;
    $stmt = $mysqli->prepare("SELECT store_gold FROM boom_store WHERE id = ? LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : false;
    $stmt->close();
    return $row ? (int)$row['store_gold'] : false;
}
function storeDetails($id){
    global $mysqli;
    $id = (int)$id;
    $stmt = $mysqli->prepare("SELECT * FROM boom_store WHERE id = ? LIMIT 1");
    if (!$stmt) return array();
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : false;
    $stmt->close();
    return $row ?: array();
}
function customPriceForItem($p){
	return is_numeric($p) && (float)$p >= 0;
}
function changeItemStore($s){
	$store = storeDetails((int)$s);
	if(empty($store) || !in_array((int)$store['store_type'], array(1, 2), true) || (int)$store['store_gold'] < 0){
		return false;
	}
	if(!walletBalance((int)$store['store_type'], (int)$store['store_gold'])){
		return false;
	}
	return boomAllow((int)$store['store_rank']);
}
function changeItemStoreUser($s){
	$store = storeDetails((int)$s);
	return !empty($store) && in_array((int)$store['store_type'], array(1, 2), true) && boomAllow((int)$store['store_rank']);
}
function customBuyForItem($t, $p){
	global $data;
	$store = storeDetails($t);
	removeWallet($data, $store['store_type'], $p);
}
function changeItem(){
    global $mysqli;
    if (!canManageAddons()) return false;
    $item = isset($_POST['change_item']) ? (int)$_POST['change_item'] : 0;
    $name = trim((string)($_POST['store_name'] ?? ''));
    $gold = isset($_POST['store_gold']) ? (int)$_POST['store_gold'] : -1;
    $rank = isset($_POST['store_rank']) ? (int)$_POST['store_rank'] : -1;
    $method = isset($_POST['store_method']) ? (int)$_POST['store_method'] : 0;
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    if ($item < 1 || $name === '' || $nameLength > 100 || $gold < 0 || $gold > 100000000 || $rank < 0 || $rank > 100 || !in_array($method, array(1, 2), true)) return false;
    $stmt = $mysqli->prepare("UPDATE boom_store SET store_name = ?, store_gold = ?, store_rank = ?, store_type = ? WHERE id = ?");
    if (!$stmt) return false;
    $stmt->bind_param('siiii', $name, $gold, $rank, $method, $item);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok ? 5 : false;
}?>