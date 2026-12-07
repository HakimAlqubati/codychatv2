<?php
require(__DIR__ . '/../../config_session.php');

if(!canManageUser()){
	die();
}
start();
$member_rows = array();
$member_query = $mysqli->query("SELECT * FROM boom_users WHERE user_rank != 0 AND user_bot = 0 ORDER BY user_id DESC LIMIT 51");
if ($member_query) {
    while ($member_row = $member_query->fetch_assoc()) {
        $member_rows[] = $member_row;
    }
}
$member_has_more = count($member_rows) > 50;
if ($member_has_more) {
    $member_rows = array_slice($member_rows, 0, 50);
}
$member_last_id = 0;
$member_list_html = '';
foreach ($member_rows as $member_row) {
    $member_list_html .= boomTemplate('element/admin_user', $member_row);
    $member_last_id = (int)$member_row['user_id'];
}
if ($member_list_html === '') {
    $member_list_html = emptyZone($lang['empty']);
}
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
					<?php echo $member_list_html; ?>
			</div>
			<div id="more_admin_container" class="vpad15 centered_element<?php echo $member_has_more ? '' : ' hidden'; ?>">
				<button id="more_admin" class="reg_button default_btn boom_load_request" data-boom="action/action_search" name="acs_search_more" data-mode="latest" data-last="<?php echo $member_last_id; ?>" data-criteria="" data-query=""><?php echo $lang['load_more']; ?></button>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>