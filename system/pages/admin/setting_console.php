<?php
require(__DIR__ . '/../../config_session.php');

if(!canManageConsole()){
	die();
}
start();
?>
<?php echo elementTitle($lang['system_logs']); ?>
<div class="page_full">
	<div class="page_element">
		<?php if(boomAllow(100)){ ?>
		<div class="bpad15">
			<button id="load_system_console" class="hidden boom_request" data-boom="action/system_console" name="aca_lconsole"/></button>
			<button class="reg_button theme_btn boom_load_request" data-boom="action/system_console" name="aca_lconsole"/><i class="fa fa-refresh"></i> <?php echo $lang['reload']; ?></button>
			<button class="reg_button delete_btn boom_request" data-boom="box/console_confirm"><i class="fa fa-trash-can"></i> <?php echo $lang['clear']; ?></button>
		</div>
		<?php } ?>
		<div class="bpad15 console_logs_search">
			<input id="search_system_console" class="full_input boom_key_request" data-boom="action/system_console" name="aca_sconsole" placeholder="<?php echo $lang['search']; ?>" type="text"/>
		</div>
	</div>
	<div class="page_element">
		<div id="console_logs_box">
			<div id="console_results">
			</div>
		</div>
	</div>
</div>
<script>
$('#load_system_console').click();
</script>
<?php
echo boomPage(clean());
?>