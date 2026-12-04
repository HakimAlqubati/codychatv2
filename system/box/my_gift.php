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
start();
?>
<div class="tpad10 bpad15 hpad5">
	<button class="small_button ok_btn boom_request" data-boom="box/gift" data-target="<?php echo $data['user_id']; ?>"><i class="fa fa-gift"></i> <?php echo $lang['self_gift']; ?></button>
</div>
<div id="view_gift_box">
	<?php echo userGiftList($data); ?>
</div>
<?php echo boomTemplate('element/gift_view_temp', 1); ?>
<?php
echo boomOverModal(clean(), 440);
?>