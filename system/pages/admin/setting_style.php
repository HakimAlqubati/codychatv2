<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
function listAdminProfileStyle(){
	global $mysqli, $data, $lang;
	$list = '';
	$get_style = $mysqli->query("SELECT * FROM boom_style WHERE id > 0 ORDER BY style_name ASC");
	if($get_style->num_rows > 0){
		while($style = $get_style->fetch_assoc()){
			$list .= boomTemplate('element/admin_style', $style);
		}
	}
	return $list;
}
start();
?>
<?php echo elementTitle($lang['pstyle']); ?>
<div class="page_full">
	<div class="page_element">
		<div class="btable_auto brelative">
			<button class="theme_btn reg_button boom_request" data-boom="box/add_style"><i class="fa fa-palette"></i> <?php echo $lang['create']; ?></button>
			<button class="default_btn reg_button boom_request" data-boom="box/install_style"><i class="fa fa-plus"></i> <?php echo $lang['add']; ?></button>
		</div>
		<div id="style_search" class="vpad15">
			<div class="search_bar">
				<input placeholder="<?php echo $lang['search']; ?>" class="full_input boom_search" data-container="style_list" data-target="style_item" type="text"/>
				<div class="clear"></div>
			</div>
		</div>
	</div>
	<div class="page_full">
		<div class="page_element">
			<div id="style_list">
				<?php echo listAdminProfileStyle(); ?>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>