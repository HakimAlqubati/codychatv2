<?php
require(__DIR__ . '/../config_session.php');
require(__DIR__ . '/../function_colors.php');

if(!canNameColor()){
	die();
}
start();
?>
<div class="modal_content">
	<div id="color_form" data-boom="action/action_profile" name="svu_name_color" data-color="<?php echo $data['user_color']; ?>">
		<div class="preview_zone">
			<p class="label"><?php echo $lang['preview']; ?></p>
			<p id="preview_name" class="<?php echo myColorFont($data); ?>"><?php echo $data['user_name']; ?></p>
		</div>
		<div class="user_edit_color">
			<div class="user_color">
				<?php if(canNameGrad() || canNameNeon()){ ?>
				<div class="reg_menu_container tmargin10">		
					<div class="reg_menu">
						<ul>
							<li class="reg_menu_item rselected" data="color_tab" data-z="reg_color"><?php echo $lang['color']; ?></li>
							<?php if(canNameNeon()){ ?>
							<li class="reg_menu_item" data="color_tab" data-z="neon_color"><?php echo $lang['neon']; ?></li>
							<?php } ?>
							<?php if(canNameGrad()){ ?>
							<li class="reg_menu_item" data="color_tab" data-z="grad_color"><?php echo $lang['gradient']; ?></li>
							<?php } ?>
						</ul>
					</div>
				</div>
				<?php } ?>
				<div id="color_tab">
					<div id="reg_color" class="reg_zone vpad5">
						<?php echo colorChoice($data['user_color']); ?>
						<div class="clear"></div>
					</div>
					<?php if(canNameGrad()){ ?>
					<div id="grad_color" class="reg_zone vpad5 hide_zone">
						<?php echo gradChoice($data['user_color']); ?>
						<div class="clear"></div>
					</div>
					<?php } ?>
					<?php if(canNameNeon()){ ?>
					<div id="neon_color" class="reg_zone vpad5 hide_zone">
						<?php echo neonChoice($data['user_color']); ?>
						<div class="clear"></div>
					</div>
					<?php } ?>
				</div>
			</div>
			<div class="clear"></div>
		</div>
		<div>
			<?php if(canNameFont()){ ?>
			<div class="setting_element">
				<p class="label"><?php echo $lang['font']; ?></p>
				<select id="fontitname" class="form_data" name="font">
					<?php echo listNameFont($data['user_font']); ?>
				</select>
			</div>
			<?php } ?>
			<?php if(!canNameFont()){ ?>
			<input id="fontitname" value="" class="hidden form_data" name="font"/>
			<?php } ?>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="color_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>