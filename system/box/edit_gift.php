<?php
require(__DIR__ . '/../config_session.php');

if(!boomAllow(100)){
	die();
}
if(!isset($_POST['id'])){
	die();
}
$target = escape($_POST['id'], true);
$gift = giftDetails($target);

if(empty($gift)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="save_gift_form" data-boom="action/action_gift" name="aca_save_gift" data-id="<?php echo $gift['id']; ?>">
		<div>
			<img class="gift_edit_img" src="gift/<?php echo $gift['gift_image']; ?>"/>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['gift_title']; ?></p>
			<input class="full_input form_data" name="title" value="<?php echo $gift['gift_title']; ?>" type="text"/>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['rank_require']; ?></p>
			<select class="form_data" name="rank">
				<?php echo listRank($gift['gift_rank']); ?>
			</select>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['payment_method']; ?></p>
			<select class="form_data" name="method">
				<option value="1" <?php echo selCurrent($gift['gift_method'], 1); ?>><?php echo $lang['gold']; ?></option>
				<option value="2" <?php echo selCurrent($gift['gift_method'], 2); ?>><?php echo $lang['ruby']; ?></option>
			</select>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['amount_required']; ?></p>
			<select class="form_data" name="cost">
				<?php echo optionCount($gift['gift_cost'], 10, 90, 10); ?>
				<?php echo optionCount($gift['gift_cost'], 100, 900, 50); ?>
				<?php echo optionCount($gift['gift_cost'], 1000, 25000, 250); ?>
			</select>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="save_gift_form"><?php echo $lang['save']; ?></button>
	<button class="reg_button default_btn close_modal"><?php echo $lang['cancel']; ?></button>
	<button class="button fright rtl_fleft delete_btn boom_request" data-boom="action/action_gift" name="aca_del_gift" data-id="<?php echo $gift['id']; ?>"><i class="fa fa-trash-can"></i></button>
</div>
<?php
echo boomModal(clean(),500);
?>