<?php
require(__DIR__ . '/../config_session.php');

if(!setPost('type','id')){
	die();
}
$id = escape($_POST['id'], true);
$type = escape($_POST['type'], true);

if(!canSendReport()){
	echo boomOverModal(boomTemplate('box/notice_over', $lang['report_limit']));
	die();
}
start();
?>
<div class="modal_content">
	<div id="mreport_form" data-boom="action/action_report" name="acu_report" data-type="<?php echo $type; ?>" data-id="<?php echo $id; ?>">
		<div class="bpad15 text_med bold">
			<i class="fa fa-exclamation-triangle error"></i> <?php echo $lang['report_post']; ?>
		</div>
		<div class="bpad10">
			<p class="text_small" ><?php echo $lang['report_warning']; ?></p>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['reason']; ?></p>
			<select id="report_reason" class="form_data" name="reason">
				<?php echo listReport(); ?>
			</select>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="mreport_form"><?php echo $lang['report']; ?></button>
	<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>