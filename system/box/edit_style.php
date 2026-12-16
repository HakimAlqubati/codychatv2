<?php
require(__DIR__ . '/../config_session.php');

function styleOutput($s){
	return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

if(!isset($_POST['id'])){
	die();
}

if(!boomAllow(100)){
	die();
}

$id = escape($_POST['id'], true);
$style = styleDetails($id);

if(empty($style)){
	die();
}
start();
?>
<div id="style_form" data-boom="action/system_style" name="sva_save_style" data-id="<?php echo $style['id']; ?>" class="modal_content">
	<div class="setting_element">
		<p class="label">Style name</p>
		<input name="name" class="full_input form_data" type="text" value="<?php echo $style['style_name']; ?>"/>
	</div>
	<div class="setting_element ">
		<p class="label">Active</p>
		<select class="form_data" name="active">
			<?php echo yesNo($style['style_active']); ?>
		</select>
	</div>
	<div class="pro_style_edit">
		<div class="profile_style_editor">
			<div class="reg_menu_container tmargin10">		
				<div class="reg_menu">
					<ul>
						<li class="reg_menu_item rselected" data="style_tab" data-z="edit_style_wrap">Wrap</li>
						<li class="reg_menu_item" data="style_tab" data-z="edit_style_top">Top</li>
						<li class="reg_menu_item" data="style_tab" data-z="edit_style_avatar">Avatar</li>
						<li class="reg_menu_item" data="style_tab" data-z="edit_style_menu">Menu</li>
						<li class="reg_menu_item" data="style_tab" data-z="edit_style_content">Content</li>
						<li class="reg_menu_item" data="style_tab" data-z="edit_style_custom">Custom</li>
					</ul>
				</div>
			</div>
			<div id="style_tab">
				<div id="edit_style_wrap" class="reg_zone vpad5">
					<div class="setting_element">
						<textarea name="wrap" class="full_textarea large_textarea form_data" type="text" maxlength="1000"><?php echo styleOutput($style['style_wrap']); ?></textarea>
					</div>
				</div>
				<div id="edit_style_top" class="reg_zone vpad5 hide_zone">
					<div class="setting_element">
						<textarea name="top" class="full_textarea large_textarea form_data" type="text" maxlength="1000"><?php echo styleOutput($style['style_top']); ?></textarea>
					</div>
				</div>
				<div id="edit_style_avatar" class="reg_zone vpad5 hide_zone">
					<div class="setting_element">
						<textarea name="avatar" class="full_textarea large_textarea form_data" type="text" maxlength="1000"><?php echo styleOutput($style['style_avatar']); ?></textarea>
					</div>
				</div>
				<div id="edit_style_menu" class="reg_zone vpad5 hide_zone">
					<div class="setting_element">
						<textarea name="menu" class="full_textarea large_textarea form_data" type="text" maxlength="1000"><?php echo styleOutput($style['style_menu']); ?></textarea>
					</div>
				</div>
				<div id="edit_style_content" class="reg_zone vpad5 hide_zone">
					<div class="setting_element">
						<textarea name="content" class="full_textarea large_textarea form_data" type="text" maxlength="1000"><?php echo styleOutput($style['style_content']); ?></textarea>
					</div>
				</div>
				<div id="edit_style_custom" class="reg_zone vpad5 hide_zone">
					<div class="setting_element">
						<textarea name="custom" class="full_textarea large_textarea form_data" type="text" maxlength="1000"><?php echo styleOutput($style['style_custom']); ?></textarea>
					</div>
				</div>
			</div>
		</div>
		<div class="clear"></div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="style_form"><?php echo $lang['save']; ?></button>
	<button type="button" class="reg_button default_btn boom_request" data-boom="box/style_preview" data-id="<?php echo $style['id']; ?>"><?php echo $lang['preview']; ?></button>
	<button class="button fright rtl_fleft delete_btn boom_request" data-boom="action/system_style" name="aca_del_style" data-id="<?php echo $style['id']; ?>"><i class="fa fa-trash-can"></i></button>
</div>
<?php
echo boomModal(clean(), 500);
?>