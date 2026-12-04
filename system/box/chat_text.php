<?php
require(__DIR__ . '/../config_session.php');
require(__DIR__ . '/../function_colors.php');

if(!canColor()){
	die();
}
start();
?>
<div class="modal_content">
	<div id="tcolor_form" data-boom="action/action_profile" name="svu_text_color" data-color="<?php echo $data['bccolor']; ?>">
		<div class="preview_zone">
			<p class="label"><?php echo $lang['preview']; ?></p>
			<p id="preview_text" class="<?php echo myBubbleColor($data); ?>">Lorem ipsum dolor sit amet. </p>
		</div>
		<div class="color_choices">
				<?php if(canGrad() || canNeon()){ ?>
				<div class="reg_menu_container">		
					<div class="reg_menu">
						<ul>
							<li class="reg_menu_item rselected" data="color_tab" data-z="reg_color"><?php echo $lang['color']; ?></li>
							<?php if(canNeon()){ ?>
							<li class="reg_menu_item" data="color_tab" data-z="neon_color"><?php echo $lang['neon']; ?></li>
							<?php } ?>
							<?php if(canGrad()){ ?>
							<li class="reg_menu_item" data="color_tab" data-z="grad_color"><?php echo $lang['gradient']; ?></li>
							<?php } ?>
						</ul>
					</div>
				</div>
				<?php } ?>
				<div id="color_tab">
					<div id="reg_color" class="reg_zone vpad5">
						<?php 
							if(logMode(1)){
								echo bubbleColorChoice($data['bccolor'], 2);
							}
							else {
								echo textColorChoice($data['bccolor'], 2);
							}
						?>
						<div class="clear"></div>
					</div>
					<?php if(canGrad()){ ?>
					<div id="grad_color" class="reg_zone vpad5 hide_zone">
						<?php 
							if(logMode(1)){ 
								echo bubbleGradChoice($data['bccolor'], 2);
							}
							else {
								echo textGradChoice($data['bccolor'], 2);
							}
						?>
						<div class="clear"></div>
					</div>
					<?php } ?>
					<?php if(canNeon()){ ?>
					<div id="neon_color" class="reg_zone vpad5 hide_zone">
						<?php 
							if(logMode(1)){
								echo bubbleNeonChoice($data['bccolor'], 2); 
							}
							else {
								echo textNeonChoice($data['bccolor'], 2); 
							}
						?>
						<div class="clear"></div>
					</div>
					<?php } ?>
				</div>
				<div class="clear"></div>
		</div>
		<div>
			<div class="btable">
				<div class="bcell_mid">
					<div class="setting_element">
						<p class="label"><?php echo $lang['font_style']; ?></p>
						<select id="boldit" class="form_data" name="bold">
							<?php echo listFontStyle($data['bcbold']); ?>
						</select>
						<?php if(!canFont()){ ?>
						<input id="fontit" value="" class="hidden form_data" name="font"/>
						<?php } ?>
					</div>
				</div>
				<?php if(canFont()){ ?>
				<div class="bcell_mid pwidth10">
				</div>
				<div class="bcell_mid">
					<div class="setting_element">
						<p class="label"><?php echo $lang['font']; ?></p>
						<select id="fontit" class="form_data" name="font">
							<?php echo listFont($data['bcfont']); ?>
						</select>
					</div>
				</div>
				<?php } ?>
			</div>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="tcolor_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
$content = clean();
echo boomOverModal($content);
?>