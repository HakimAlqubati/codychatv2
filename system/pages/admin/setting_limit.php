<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['member_permission']); ?>
<div class="page_full">

	<div>		
		<div class="tab_menu">
			<ul>
				<li class="tab_menu_item tab_selected" data="limtab" data-z="limit_profile"><?php echo $lang['account']; ?></li>
				<li class="tab_menu_item" data="limtab" data-z="limit_upload"><?php echo $lang['upload']; ?></li>
				<li class="tab_menu_item" data="limtab" data-z="limit_chat"><?php echo $lang['chat']; ?></li>
				<li class="tab_menu_item" data="limtab" data-z="limit_display"><?php echo $lang['display']; ?></li>
				<li class="tab_menu_item" data="limtab" data-z="limit_other"><?php echo $lang['other']; ?></li>
			</ul>
		</div>
	</div>
	<div class="page_element">
		<div id="limtab">
			<div id="limit_form" data-boom="action/system_save" name="sva_user_perm">
				<div id="limit_profile" class="tab_zone">
					<div class="form_content">
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_avatar']; ?></p>
							<select class="form_data" name="allow_avatar">
								<?php echo listRank($setting['allow_avatar']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_name']; ?></p>
							<select class="form_data" name="allow_name">
								<?php echo listRankMember($setting['allow_name']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_pmusic']; ?></p>
							<select class="form_data" name="allow_pmusic">
								<?php echo listRankMember($setting['allow_pmusic']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_pstyle']; ?></p>
							<select class="form_data" name="allow_pstyle">
								<?php echo listRankMember($setting['allow_pstyle']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_cover']; ?></p>
							<select class="form_data" name="allow_cover">
								<?php echo listRank($setting['allow_cover']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_gcover']; ?></p>
							<select class="form_data" name="allow_gcover">
								<?php echo listRank($setting['allow_gcover']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_gavatar']; ?></p>
							<select class="form_data" name="allow_gavatar">
								<?php echo listRank($setting['allow_gavatar']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_mood']; ?></p>
							<select class="form_data" name="allow_mood">
								<?php echo listRank($setting['allow_mood']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_about']; ?></p>
							<select class="form_data" name="allow_about">
								<?php echo listRank($setting['allow_about']); ?>
							</select>
						</div>
					</div>
					<div class="form_control">
						<button type="button" class="reg_button theme_btn boom_form_request" data-form="limit_form"><?php echo $lang['save']; ?></button>					
					</div>
				</div>
				<div id="limit_upload" class="hide_zone tab_zone">
					<div class="form_content">
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_cupload']; ?></p>
							<select class="form_data" name="cupload">
								<?php echo listRank($setting['allow_cupload']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_pupload']; ?></p>
							<select class="form_data" name="pupload">
								<?php echo listRank($setting['allow_pupload']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_wupload']; ?></p>
							<select class="form_data" name="wupload">
								<?php echo listRank($setting['allow_wupload']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_video']; ?></p>
							<select class="form_data" name="allow_vid">
								<?php echo listRank($setting['allow_video']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_audio']; ?></p>
							<select class="form_data" name="allow_audio">
								<?php echo listRank($setting['allow_audio']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_zip']; ?></p>
							<select class="form_data" name="allow_zip">
								<?php echo listRank($setting['allow_zip']); ?>
							</select>
						</div>
					</div>
					<div class="form_control">
						<button type="button" class="reg_button theme_btn boom_form_request" data-form="limit_form"><?php echo $lang['save']; ?></button>					
					</div>
				</div>
				<div id="limit_display" class="hide_zone tab_zone">
					<div class="form_content">
						<div class="setting_element">
							<p class="label"><?php echo $lang['name_color']; ?></p>
							<select class="form_data" name="allow_ncolor">
								<?php echo listRank($setting['allow_name_color']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['name_grad']; ?></p>
							<select class="form_data" name="allow_ngrad">
								<?php echo listRank($setting['allow_name_grad']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['name_neon']; ?></p>
							<select class="form_data" name="allow_nneon">
								<?php echo listRank($setting['allow_name_neon']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['name_font']; ?></p>
							<select class="form_data" name="allow_nfont">
								<?php echo listRank($setting['allow_name_font']); ?>
							</select>
						</div>
						<?php if(useBubble()){ ?>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_colors']; ?></p>
							<select class="form_data" name="allow_color">
								<?php echo listRank($setting['allow_colors']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_grad']; ?></p>
							<select class="form_data" name="allow_grad">
								<?php echo listRank($setting['allow_grad']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_neon']; ?></p>
							<select class="form_data" name="allow_neon">
								<?php echo listRank($setting['allow_neon']); ?>
							</select>
						</div>
						<?php } ?>
						<?php if(!useBubble()){ ?>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_tcolors']; ?></p>
							<select class="form_data" name="allow_color">
								<?php echo listRank($setting['allow_colors']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_tgrad']; ?></p>
							<select class="form_data" name="allow_grad">
								<?php echo listRank($setting['allow_grad']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_tneon']; ?></p>
							<select class="form_data" name="allow_neon">
								<?php echo listRank($setting['allow_neon']); ?>
							</select>
						</div>
						<?php } ?>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_font']; ?></p>
							<select class="form_data" name="allow_font">
								<?php echo listRank($setting['allow_font']); ?>
							</select>
						</div>
					</div>
					<div class="form_control">
						<button type="button" class="reg_button theme_btn boom_form_request" data-form="limit_form"><?php echo $lang['save']; ?></button>					
					</div>
				</div>
				<div id="limit_chat" class=" hide_zone tab_zone">
					<div class="form_content">
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_main']; ?></p>
							<select class="form_data" name="allow_main">
								<?php echo listRank($setting['allow_main']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_private']; ?></p>
							<select class="form_data" name="allow_private">
								<?php echo listRank($setting['allow_private']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_quote']; ?></p>
							<select class="form_data" name="allow_quote">
								<?php echo listRank($setting['allow_quote']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_pquote']; ?></p>
							<select class="form_data" name="allow_pquote">
								<?php echo listRank($setting['allow_pquote']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['emo_plus']; ?></p>
							<select class="form_data" name="emo_plus">
								<?php echo listRank($setting['emo_plus']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_direct']; ?></p>
							<select class="form_data" name="direct">
								<?php echo listRank($setting['allow_direct']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_scontent']; ?></p>
							<select class="form_data" name="allow_scontent">
								<?php echo listRank($setting['allow_scontent']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_history']; ?></p>
							<select class="form_data" name="allow_history">
								<?php echo listRank($setting['allow_history']); ?>
							</select>
						</div>
					</div>
					<div class="form_control">
						<button type="button" class="reg_button theme_btn boom_form_request" data-form="limit_form"><?php echo $lang['save']; ?></button>					
					</div>
				</div>
				<div id="limit_other" class="hide_zone tab_zone">
					<div class="form_content">
						<div class="setting_element">
							<p class="label"><?php echo $lang['word_proof']; ?></p>
							<select class="form_data" name="word_proof">
								<?php echo listRank($setting['word_proof']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_vroom']; ?></p>
							<select class="form_data" name="allow_vroom">
								<?php echo listRank($setting['allow_vroom']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_room']; ?></p>
							<select class="form_data" name="allow_room">
								<?php echo listRankMember($setting['allow_room']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_user_theme']; ?></p>
							<select class="form_data" name="allow_theme">
								<?php echo listRank($setting['allow_theme']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_report']; ?></p>
							<select class="form_data" name="allow_report">
								<?php echo listRank($setting['allow_report']); ?>
							</select>
						</div>
						<div class="setting_element">
							<p class="label"><?php echo $lang['allow_rnews']; ?></p>
							<select class="form_data" name="allow_rnews">
								<?php echo listRank($setting['allow_rnews']); ?>
							</select>
						</div>
					</div>
					<div class="form_control">
						<button type="button" class="reg_button theme_btn boom_form_request" data-form="limit_form"><?php echo $lang['save']; ?></button>					
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>