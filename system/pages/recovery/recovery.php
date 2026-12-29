<?php
$valid = 1;
if(!isset($_GET['k'], $_GET['t'], $_GET['v'])){
	$valid = 0;
}
else if(!validRecovery($_GET['k'], $_GET['t'], $_GET['v'])){
	$valid = 0;
}
else {
	$chk_k = escape($_GET['k']);
	$chk_t = escape($_GET['t'], true);
	$chk_rec = $mysqli->query("SELECT id FROM boom_temp WHERE temp_key = '$chk_k' AND temp_date = '$chk_t' LIMIT 1");
	if(!$chk_rec || $chk_rec->num_rows < 1){
		$valid = 0;
	}
}
if($valid == 1){
	$reck = htmlspecialchars($_GET['k']);
	$recv = htmlspecialchars($_GET['v']);
	$rect = htmlspecialchars(intval($_GET['t']));
}
?>
<?php if($valid == 1){ ?>
<div class="page_full vheight">
	<div class="page_element">
		<div class="pad15">
			<div id="recovery_form">
				<div class="recovery_top bpad20">
					<p class="text_med bold bpad5"><?php echo $lang['pass_reset']; ?></p>
					<p><?php echo $lang['recovery_tip']; ?></p>
				</div>
				<div class="setting_element">
					<p class="label"><?php echo $lang['new_pass']; ?></p>
					<input type="password" maxlength="50" id="recovery_new" class="full_input"/>
				</div>
				<div class="setting_element">
					<p class="label"><?php echo $lang['repeat_pass']; ?></p>
					<input type="password" maxlength="50" id="recovery_repeat" class="full_input"/>
				</div>
				<div id="recovery_send" class="tpad5">
					<button onclick="sendRecoveryReset();"  class="reg_button theme_btn"><i class="fa fa-paper-plane"></i> <?php echo $lang['save']; ?></button>
				</div>
			</div>
			<div id="recovery_success" class="centered_element pad25 hidden">
				<p class="text_ultra success"><i class="fa fa-check-circle"></i></p>
				<p class="text_large bold bpad10"><?php echo $lang['pass_updated']; ?></p>
				<p class=""><?php echo $lang['recovery_done']; ?></p>
				<div class="tpad15">
					<button onclick="openSamePage('<?php echo $setting['domain']; ?>');" class="reg_button theme_btn"><?php echo $lang['login']; ?></button>
				</div>
			</div>
		</div>
	</div>
</div>
<script>
const recoveryK = '<?php echo $reck; ?>';
const recoveryV = '<?php echo $recv; ?>';
const recoveryT = '<?php echo $rect; ?>';

var waitRecovery = 0;
sendRecoveryReset = function(){
	if(!validForm('recovery_new', 'recovery_repeat')){
		return false;
	}
	else {
		if(waitRecovery == 0){
			waitRecovery = 1;
			$.post('system/action/recovery.php', {
				rpass: $('#recovery_new').val(), 
				rrepeat: $('#recovery_repeat').val(),
				rk: recoveryK,
				rv: recoveryV,
				rt: recoveryT
				}, function(response) {
					if(response.code == 1){
						resetRecoveryUrl();
					} else {
						callError(response.error || system.error);
					}
					waitRecovery = 0;
					return false;
			}, 'json');
		}
	}
}

resetRecoveryUrl = function(){
	$('#recovery_form').hide();
	$('#recovery_success').show();
	window.history.replaceState({}, null, '<?php echo $setting['domain'] . '/'; ?>');
}	
</script>
<?php } ?>
<?php if($valid == 0){ ?>
<div class="page_full vheight">
	<div class="page_element">
		<div class="pad15">
			<div id="recovery_form">
				<div class="centered_element pad25">
					<p class="text_ultra error"><i class="fa fa-exclamation-triangle"></i></p>
					<p class="text_large bold bpad10"><?php echo $lang['something_wrong']; ?></p>
					<p class=""><?php echo $lang['recovery_invalid']; ?></p>
				</div>
			</div>
		</div>
	</div>
</div>
<?php } ?>