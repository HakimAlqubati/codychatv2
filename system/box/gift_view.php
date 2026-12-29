<?php
require(__DIR__ . '/../config_session.php');

function userGiftList($user){
	global $mysqli, $lang;
	$get_gift = $mysqli->query("
		SELECT boom_gift.*, boom_users_gift.gift_count
		FROM boom_users_gift 
		LEFT JOIN boom_gift ON boom_gift.id = boom_users_gift.gift
		WHERE boom_users_gift.target = '{$user['user_id']}' ORDER BY boom_users_gift.gift_count DESC
	");
	return createPag($get_gift, 20, array('template'=> 'element/gift_profile', 'style'=> 'arrow'));
}

if(!useGift()){
	die();
}

if(!isset($_POST['target'])){
	die();
}
$target = escape($_POST['target'], true);
if(mySelf($target)){
	$user = $data;
}
else {
	$user = userDetails($target);
}
if(empty($user)){
	die();
}
if(function_exists('chatShopProfileLocked') && chatShopProfileLocked((int)$user['user_id'])){
	die();
}
if(!userShareGift($user)){
	die();
}
start();
?>
<div id="view_gift_box">
	<?php echo userGiftList($user); ?>
</div>
<?php echo boomTemplate('element/gift_view_temp', 0); ?>
<?php
echo batch(
	batchContent('progift', clean()),
	batchRemoveClass('pro_user_gift', 'boom_request'),
);
?>