<?php
$load_addons = 'AA_left_menu_welcome';
require_once('../../../system/config_addons.php');
?>
<?php echo elementTitle($data['addons'], 'loadLob(\'admin/setting_addons.php\');'); ?>
<div class="page_full">
	<div>
		<div class="tab_menu">
			<ul>
				<li class="tab_menu_item tab_selected" data="korsy" data-z="korsy_setting"><i class="fa fa-cogs"></i> <?php echo $lang['settings']; ?></li>
			</ul>
		</div>
	</div>
	<div class="page_element">
		<div id="korsy" class="tpad15">
			<div id="korsy_setting" class="tab_zone">
				<div class="setting_element ">
					<p class="label">Show / Hide welcome section in left menu</p>
					<select id="set_addon_access">
						<option <?php echo selCurrent($data['custom1'], '1'); ?> value="1">show</option>
						<option <?php echo selCurrent($data['custom1'], '2'); ?> value="2">hide</option>
					</select>
				</div>
				<button onclick="saveSettings();" type="button" class="clear_top reg_button theme_btn"><i class="fa fa-floppy-o"></i> <?php echo $lang['save']; ?></button>
			</div>
		</div>
		<div class="config_section">
			<script data-cfasync="false" type="text/javascript">
				saveSettings = function() {
					$.post('addons/AA_left_menu_welcome/system/action.php', {
						set_addon_access: $('#set_addon_access').val(),
						token: utk,
					}, function(response) {
						if (response == 1) {
							callSaved(system.saved, 1);
						} else {
							callSaved(system.error, 3);
						}

					});
				}
			</script>
		</div>
	</div>
</div>