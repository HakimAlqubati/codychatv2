<?php
// APS profile services are embedded in Chat Store and share its frame engine.
if (!defined('COUNTGOLD')) define('COUNTGOLD', 10000);

function apsEnsureNativeSchema(){
    global $mysqli;
    static $ready = null; if($ready !== null) return $ready;
    $sql = "CREATE TABLE IF NOT EXISTS cs_store_aps_products (
        id int(11) NOT NULL AUTO_INCREMENT, store_name varchar(255) NOT NULL DEFAULT '',
        store_gold int(11) NOT NULL DEFAULT 0, store_info varchar(255) NOT NULL DEFAULT '',
        store_type int(11) NOT NULL DEFAULT 1, store_rank int(11) NOT NULL DEFAULT 0,
        store_click varchar(255) NOT NULL DEFAULT '', is_active tinyint(1) NOT NULL DEFAULT 1, sort_order int(11) NOT NULL DEFAULT 0, PRIMARY KEY(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if(!$mysqli->query($sql)) return $ready=false;
    $productColumns=array(
        'store_name'=>"varchar(255) NOT NULL DEFAULT ''", 'store_gold'=>"int(11) NOT NULL DEFAULT 0",
        'store_info'=>"varchar(255) NOT NULL DEFAULT ''", 'store_type'=>"int(11) NOT NULL DEFAULT 1",
        'store_rank'=>"int(11) NOT NULL DEFAULT 0", 'store_click'=>"varchar(255) NOT NULL DEFAULT ''",
        'is_active'=>"tinyint(1) NOT NULL DEFAULT 1", 'sort_order'=>"int(11) NOT NULL DEFAULT 0"
    );
    foreach($productColumns as $column=>$definition){ if(!function_exists('csStoreEnsureColumn') || !csStoreEnsureColumn('cs_store_aps_products',$column,$definition)) return $ready=false; }
    $sql="CREATE TABLE IF NOT EXISTS aps_store_purchases (
        purchase_id bigint(20) unsigned NOT NULL AUTO_INCREMENT, user_id int(11) NOT NULL,
        product_id int(11) NOT NULL, product_name varchar(255) NOT NULL DEFAULT '',
        amount bigint(20) unsigned NOT NULL DEFAULT 0, wallet_type tinyint(3) NOT NULL DEFAULT 1,
        purchased_at int(11) NOT NULL DEFAULT 0, PRIMARY KEY(purchase_id), KEY idx_aps_purchase_user_time(user_id,purchased_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if(!$mysqli->query($sql)) return $ready=false;
    $purchaseColumns=array(
        'user_id'=>"int(11) NOT NULL DEFAULT 0", 'product_id'=>"int(11) NOT NULL DEFAULT 0",
        'product_name'=>"varchar(255) NOT NULL DEFAULT ''", 'amount'=>"bigint(20) unsigned NOT NULL DEFAULT 0",
        'wallet_type'=>"tinyint(3) NOT NULL DEFAULT 1", 'purchased_at'=>"int(11) NOT NULL DEFAULT 0"
    );
    foreach($purchaseColumns as $column=>$definition){ if(!function_exists('csStoreEnsureColumn') || !csStoreEnsureColumn('aps_store_purchases',$column,$definition)) return $ready=false; }
    $cols=array('user_music'=>"varchar(255) NOT NULL DEFAULT ''",'user_profile'=>"varchar(255) NOT NULL DEFAULT ''",'user_photo'=>"varchar(255) NOT NULL DEFAULT ''",'user_shadow'=>"varchar(255) NOT NULL DEFAULT ''",'user_icon'=>"varchar(255) NOT NULL DEFAULT ''",'user_badge'=>"varchar(255) NOT NULL DEFAULT ''");
    foreach($cols as $col=>$def){ if(!function_exists('csStoreEnsureColumn') || !csStoreEnsureColumn('boom_users',$col,$def)) return $ready=false; }
    $legacyUserFrame=$mysqli->query("SHOW COLUMNS FROM boom_users WHERE Field='user_frame'");
    if($legacyUserFrame && $legacyUserFrame->num_rows>0){
        $oldFrames=$mysqli->query("SELECT user_id,user_frame FROM boom_users WHERE user_frame<>'' AND user_frame<>'user' AND photo_frame='' LIMIT 5000");
        if($oldFrames){ $saveFrame=$mysqli->prepare("UPDATE boom_users SET photo_frame=? WHERE user_id=? AND photo_frame='' LIMIT 1"); if($saveFrame){ while($old=$oldFrames->fetch_assoc()){ $base=basename((string)$old['user_frame']); if(preg_match('/\A[a-zA-Z0-9_-]{1,80}\.(?:png|webp)\z/i',$base)){ $new='standard:'.$base; $uid=(int)$old['user_id']; $saveFrame->bind_param('si',$new,$uid); $saveFrame->execute(); } } $saveFrame->close(); } }
    }
    // Migrate the legacy APS catalog only when its complete legacy column set exists.
    $legacy=$mysqli->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='boom_store'");
    if($legacy && $legacy->num_rows>0){
      $needed=array('id','store_name','store_gold','store_info','store_type','store_rank','store_click');$ok=true;
      foreach($needed as $c){$q=$mysqli->query("SHOW COLUMNS FROM boom_store WHERE Field='".$mysqli->real_escape_string($c)."'");if(!$q||$q->num_rows<1){$ok=false;break;}}
      if($ok){$mysqli->query("INSERT IGNORE INTO cs_store_aps_products(id,store_name,store_gold,store_info,store_type,store_rank,store_click) SELECT id,store_name,store_gold,store_info,store_type,store_rank,store_click FROM boom_store");}
    }
    $seed=$mysqli->query('SELECT COUNT(*) AS n FROM cs_store_aps_products');$count=$seed? (int)$seed->fetch_assoc()['n']:0;
    if($count===0){$mysqli->query("INSERT IGNORE INTO cs_store_aps_products(id,store_name,store_gold,store_info,store_type,store_rank,store_click) VALUES (1,'موسيقى الملف الشخصي',10,'رفع مقطع موسيقي للملف الشخصي',2,1,'openSongProfile'),(2,'ظل الملف الشخصي',1000,'تأثير ظل للملف الشخصي',1,1,'openShadowProfile'),(3,'لون الملف الشخصي',1000,'لون خلفية الملف الشخصي',1,1,'openColorProfile'),(4,'صورة خلفية الملف الشخصي',15,'رفع خلفية شخصية',2,1,'openPhotoProfile'),(5,'إطار الصورة العادي',20,'إطار عادي من مكتبة المتجر',2,1,'openFrameProfile'),(6,'لون الأيقونات',1000,'تغيير لون أيقونات الملف الشخصي',1,1,'openIconProfile'),(7,'شارة الاسم',1000,'شارة مرئية بجانب الاسم',1,1,'openBadgeProfile')");}
    $std=BOOM_PATH.'/addons/chat_store/files/frame/standard'; if(!is_dir($std)) @mkdir($std,0755,true);
    $legacyFrame=__DIR__.'/../files/frame/f13.webp';
    if(is_file($legacyFrame)&&!is_link($legacyFrame)&&!is_file($std.'/f13.webp')) @copy($legacyFrame,$std.'/f13.webp');
    return $ready=true;
}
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
function frameProfile($sel, $type = 3){
    if(function_exists('apsEnsureNativeSchema')) apsEnsureNativeSchema();
    $dir=BOOM_PATH.'/addons/chat_store/files/frame/standard';
    $html='';
    foreach(glob($dir.'/*')?:array() as $path){
        if(!is_file($path)||is_link($path)) continue;
        $name=basename($path);
        if(!preg_match('/\A[a-zA-Z0-9_-]{1,80}\.(?:png|webp)\z/i',$name)) continue;
        $info=@getimagesize($path); if(!$info||!in_array($info['mime'],array('image/png','image/webp'),true)) continue;
        $value='standard:'.$name; $selected=((string)$sel===$value||(string)$sel===$name)?'<i class="bccheck fa fa-check"></i>':'';
        $url='addons/chat_store/files/frame/standard/'.rawurlencode($name);
        $html.='<div data="'.htmlspecialchars($value,ENT_QUOTES,'UTF-8').'" class="name_choice ps_choice_frame frame_div"><img class="frame_switch" src="'.htmlspecialchars($url,ENT_QUOTES,'UTF-8').'" alt="" draggable="false">'.$selected.'</div>';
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
	$get = $mysqli->query("SELECT * FROM cs_store_aps_products ORDER BY store_gold ,store_type  ASC");
	if($get && $get->num_rows > 0){
		while($product = $get->fetch_assoc()){
			if($admin != 1 && changeItemStoreUser($product['id'])){
				$store_list .= boomTemplate('../addons/chat_store/modules/aps_store_gold/system/element/item_sotre', $product);
			}else if($admin == 1){
				$store_list .= boomTemplate('../addons/chat_store/modules/aps_store_gold/system/element/item_sotre_manage', $product);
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
    $get = $mysqli->query("SELECT id, store_name FROM cs_store_aps_products ORDER BY id ASC");
    if ($get) {
        while ($item = $get->fetch_assoc()) {
            $menu .= '<option value="' . (int)$item['id'] . '" ' . selCurrent($r, $item['id']) . '>' . htmlspecialchars((string)$item['store_name'], ENT_QUOTES, 'UTF-8') . '</option>';
        }
    }
    return $menu;
}

function userSearchStore($user){
    return boomTemplate('../addons/chat_store/modules/aps_store_gold/system/element/user_data', $user);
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
            $list_members .= boomTemplate('../addons/chat_store/modules/aps_store_gold/system/element/data_search', $members);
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
			return 'photo_frame';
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
    // Avatar frame is attached once by the unified Chat Store frame renderer.
    return userAvatarProfile($user);
}
function userTopProfile($user){
	return userAllowShadow($user) . '  ' . userAllowColor($user);
}
function userPhotoProfile($user){
    $photo = basename((string)($user['user_photo'] ?? ''));
    if ($photo === '' || !preg_match('/\A[a-zA-Z0-9_.-]{1,120}\.(?:png|jpe?g|gif|webp)\z/i', $photo)) return '';
    $path = BOOM_PATH . '/upload/upload/' . $photo;
    if (!is_file($path) || is_link($path)) return '';
    $url = 'upload/upload/' . rawurlencode($photo);
    return '<style>.bod_menu{background:#0000008f}#mprofilemenu{color:white;background-image:url("' . $url . '")!important;background-size:cover!important;background-color:#000!important;background-position:50% 50%!important}#probio,#profriend,#progift,#proabout{background:#afafaf99}</style>';
}
function getProfileNote($user){
	echo boomTemplate('../addons/chat_store/modules/aps_store_gold/system/element/note', $user);
}
function userAvatarProfile($user){
	echo boomTemplate('../addons/chat_store/modules/aps_store_gold/system/element/avatar', $user);
}
function userFrameProfile($user){
	echo boomTemplate('../addons/chat_store/modules/aps_store_gold/system/element/avatar_frame', $user);
}
function storeItemPrice($s){
    global $mysqli;
    $id = (int)$s;
    $stmt = $mysqli->prepare("SELECT store_gold FROM cs_store_aps_products WHERE id = ? LIMIT 1");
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
    $stmt = $mysqli->prepare("SELECT * FROM cs_store_aps_products WHERE id = ? LIMIT 1");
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
	return !empty($store) && (int)($store['is_active'] ?? 1)===1 && in_array((int)$store['store_type'], array(1, 2), true) && boomAllow((int)$store['store_rank']);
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
    $stmt = $mysqli->prepare("UPDATE cs_store_aps_products SET store_name = ?, store_gold = ?, store_rank = ?, store_type = ? WHERE id = ?");
    if (!$stmt) return false;
    $stmt->bind_param('siiii', $name, $gold, $rank, $method, $item);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok ? 5 : false;
}?>