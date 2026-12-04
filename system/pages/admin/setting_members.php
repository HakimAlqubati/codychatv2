<?php
require(__DIR__ . '/../../config_session.php');

if(!canManageUser()){
	die();
}
start();
?>
<?php echo elementTitle($lang['manage_member']); ?>
<div class="page_full">
	<div class="page_element">
		<?php if(canCreateUser()){ ?>
		<button class="theme_btn bmargin10 reg_button boom_request" data-boom="box/create_user"><i class="fa fa-plus-circle"></i> <?php echo $lang['add_user']; ?></button>
		<?php } ?>
		<p class="label"><?php echo $lang['search_member']; ?></p>
		<div id="search_member_form" class="admin_search" data-boom="action/action_search" name="acs_search_member">
			<div class="admin_input bcell">
				<input class="full_input form_data" name="find" type="text"/>
			</div>
			<div class="admin_search_btn default_btn boom_form_request" data-form="search_member_form">
				<i class="fa fa-search" aria-hidden="true"></i>
			</div>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['advance_search']; ?></p>
			<select class="boom_change_request" name="acs_search_critera" data-boom="action/action_search" data-list="member_list">
				<option value="1000" selected disabled><?php echo $lang['select_critera']; ?></option>
				<?php echo searchRank(); ?>
				<option value="bot"><?php echo $lang['user_bot']; ?></option>
				<?php if(canViewInvisible()){ ?>
				<option value="invisible"><?php echo $lang['invisible']; ?></option>
				<?php } ?>
			</select>
		</div>
	</div>
	<div class="page_full">
		<div class="page_element">
			<div id="member_list">
					<?php echo listLastMembers(); ?>
			</div>
			<div id="more_admin_container" class="vpad15 centered_element hidden">
				<button id="more_admin" class="reg_button default_btn boom_load_request" data-boom="action/action_search" name="acs_search_more" data-last="" data-critera=""><?php echo $lang['load_more']; ?></button>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>