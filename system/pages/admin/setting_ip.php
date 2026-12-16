<?php
require(__DIR__ . '/../../config_session.php');

if(!canManageIp()){
	die();
}
start();
?>
<?php echo elementTitle($lang['manage_ban']); ?>
<div class="page_full">
	<div class="page_element">
		<div id="ip_search">
			<div class="search_bar">
				<input placeholder="<?php echo $lang['search']; ?>" class="full_input boom_search" data-container="ip_list" data-target="ip_item" type="text"/>
				<div class="clear"></div>
			</div>
		</div>
	</div>
	<div class="page_element">
		<div id="ip_list">
			<?php echo listAdminIp(); ?>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>