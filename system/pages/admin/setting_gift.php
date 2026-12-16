<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
function listAdminGift(){
	global $mysqli, $data, $lang;
	$list = '';
	$get_gift = $mysqli->query("SELECT * FROM boom_gift WHERE id > 0 ORDER BY id DESC");
	if($get_gift->num_rows > 0){
		while($gift = $get_gift->fetch_assoc()){
			$list .= boomTemplate('element/admin_gift', $gift);
		}
	}
	return $list;
}
start();
?>
<?php echo elementTitle($lang['gift_settings']); ?>
<div class="page_full">
	<div class="page_element">
		<div class="setting_element ">
			<p class="label"><?php echo $lang['use_gift']; ?>  <?php echo createInfo('gift'); ?></p>
			<select class="boom_change_request" data-boom="action/system_save" name="sva_gift">
				<?php echo onOff($setting['use_gift']); ?>
			</select>
		</div>
	</div>
	<div class="page_element">
		<div class="btable_auto brelative">
			<button id="gift_trigger" type="button" class="theme_btn reg_button boom_pick_file" data-target="add_gift"><i class="fa fa-plus-circle"></i> <?php echo $lang['add_gift']; ?></button>
			<input id="add_gift" class="up_input boom_file_request" data-boom="action/action_gift" name="aca_add_gift" type="file" data-trigger="gift_trigger">
		</div>
	</div>
	<div class="page_full">
		<div class="page_element">
			<div id="gift_list">
				<?php echo listAdminGift(); ?>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>