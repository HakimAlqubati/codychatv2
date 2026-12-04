<?php
require(__DIR__ . '/../config_session.php');
$music = userProfileMusic($data);
$use_style = false;
if(profileStyle($data)){
	$style = styleDetails($data['user_pstyle']);
	if(!empty($style)){
		$use_style = true;
	}
}
start();
?>
<?php
if($use_style){
	echo boomTemplate('element/profile_style_load', $style);
}
?>
<div class="profile_wrap <?php if($use_style){ echo 'pstyle_box'; } ?> pstylewrap">
	<div id="my_profile_top" class="modal_wrap_top pro_top profile_background <?php echo coverClass($data); ?> pstyletop" <?php echo getCover($data); ?>>
		<div class="btable">
			<div class="bcell">
				<div class="modal_top_menu">
					<div class="bcell_mid hpad15">
						<?php if(useLike() || useLevel()){ ?>
						<div id="profile_like">
							<?php echo getProfileLevel($data); ?>
							<?php echo getProfileLikes($data); ?>
						</div>
						<?php } ?>
					</div>
					<?php if(canCover()){ ?>
					<div class="cover_menu">
						<div class="cover_item_wrap lite_olay">
							<div class="cover_item boom_load_request" data-boom="action/cover" name="acu_del_cover">
								<i class="fa fa-times" id="cover_button"></i>
							</div>
							<div class="cover_item add_cover">
									<p id="cover_trigger"><i class="fa fa-camera" id="cover_icon" data="fa-camera"></i></p>
									<input id="cover_file" class="up_input boom_file_request" data-boom="action/cover" name="acu_cover" data-trigger="cover_trigger" data-max="coverMax" type="file"/>
							</div>
						</div>
					</div>
					<div class="modal_top_menu_empty">
					</div>
					<?php } ?>
					<div data="<?php echo $data['user_id']; ?>" class="get_info modal_top_item cover_text">
						<i class="fa-regular fa-eye"></i>
					</div>
					<div class="close_modal modal_top_item cover_text">
						<i class="fa fa-times"></i>
					</div>
				</div>
			</div>
		</div>
		<div class="btable bpad10">
			<div class="bcell">
			</div>
			<div id="proav" class="profile_avatar" data="<?php echo $data['user_tumb']; ?>" >
				<div class="avatar_spin">
					<img data-fancybox class="avatar_profile pstyleavatar" href="<?php echo myAvatar($data['user_tumb']); ?>" src="<?php echo myAvatar($data['user_tumb']); ?>"/>
				</div>
				<?php if(canAvatar()){ ?>
				<div class="avatar_control olay">
					<div class="avatar_button boom_load_request" data-boom="action/avatar" name="acu_del_avatar" id="delete_avatar">
						<i class="fa fa-times"></i>
					</div>
					<div id="avatarupload" class="avatar_button boom_request" data-boom="box/avatar">
						<i class="fa fa-camera" id="avat_icon" data="fa-camera"></i>
					</div>
				</div>
				<?php } ?>
			</div>
			<div class="bcell">
			</div>
		</div>
		<div class="cover_text centered_element bpad15">
			<div class="pdetails">
				<div class="pdetails_text pro_rank">
					<?php echo proRank($data); ?>
				</div>
			</div>
			<div class="pdetails">
				<div id="pro_name" class="globname pdetails_text pro_name">
					<?php echo $data['user_name']; ?>
				</div>
			</div>
			<?php if(canProfileMusic()){ ?>
			<div class="pdetails tpad5">
				<div id="add_pmusic" class="lite_olay proplayer_btn <?php if(!empty($music)){ echo 'fhide'; } ?>">
					 <p id="music_trigger"><i class="fa fa-circle-play"></i> <?php echo $lang['add_music']; ?></p>
					 <input id="pmusic_file" class="up_input boom_file_request" data-boom="action/file_music" name="acu_pmusic" data-trigger="music_trigger"  data-max="musicMax" accept=".mp3" type="file"/>
				</div>
				<div id="del_pmusic" class="lite_olay proplayer_btn <?php if(empty($music)){ echo 'fhide'; } ?> boom_request" data-boom="action/file_music" name="acu_del_pmusic">
					 <i class="fa fa-circle-play"></i> <?php echo $lang['del_music']; ?>
				</div>
			</div>
			<?php } ?>
		</div>
	</div>
	<?php if(!isSecure($data) && isMember($data)){ ?>
	<div id="secure_account_warn" class="profile_info_box ok_btn boom_request" data-boom="box/secure_account">
		<i class="fa fa-exclamation-circle"></i> <?php echo $lang['secure_account']; ?>
	</div>
	<?php } ?>
	<?php if(guestCanRegister()){ ?>
	<div id="secure_account_warn" class="profile_info_box ok_btn boom_request" data-boom="box/guest_register">
		<i class="fa fa-exclamation-circle"></i> <?php echo $lang['register_guest']; ?>
	</div>
	<?php } ?>
	<?php if(userDelete($data)){ ?>
	<div id="delete_warn" class="pad15 warn_btn">
		<p class="text_xsmall">
		<span><?php echo str_replace('%date%', longDate($data['user_delete']), $lang['close_warning']); ?></span> 
		<span class="link_like boom_request" data-boom="action/action_secure" name="acu_undel_self"><?php echo $lang['cancel_request']; ?></span>
		</p>
	</div>
	<?php } ?>
	<div class="pro_menu_wrap pstylemenu">
		<div class="modal_menu modal_mback hpad15 centered_element">
			<ul>
				<li class="modal_menu_item modal_selected" data="meditprofile" data-z="personal_account"><?php echo $lang['account']; ?></li>
				<li class="modal_menu_item" data="meditprofile" data-z="personal_more"><?php echo $lang['more']; ?></li>
			</ul>
		</div>
	</div>
	<div id="meditprofile" class="edit_profile_content_wrap  pstylecontent">
		<div class="modal_zone pad25 tpad15" id="personal_account">
			<div class="btable blisting proitem boom_request" data-boom="box/edit_info">
				<div class="bcell_mid"><i class="fa fa-address-card proicon"></i><?php echo $lang['edit_info']; ?></div>
			</div>
			<div class="btable blisting proitem boom_request" data-boom="box/edit_relation">
				<div class="bcell_mid"><i class="fa fa-heart proicon"></i><?php echo $lang['edit_relation']; ?></div>
			</div>
			<?php if(canName()){ ?>
			<div class="btable blisting proitem boom_request" data-boom="box/edit_name">
				<div class="bcell_mid"><i class="fa fa-edit proicon"></i><?php echo $lang['edit_username']; ?></div>
			</div>
			<?php } ?>
			<?php if(canAbout()){ ?>
			<div class="btable blisting proitem boom_request" data-boom="box/edit_about">
				<div class="bcell_mid"><i class="fa fa-question-circle proicon"></i><?php echo $lang['edit_about']; ?></div>
			</div>
			<?php } ?>
			<?php if(canMood()){ ?>
			<div class="btable blisting proitem boom_request" data-boom="box/edit_mood">
				<div class="bcell_mid"><i class="fa fa-heart proicon"></i><?php echo $lang['edit_mood']; ?></div>
			</div>
			<?php } ?>
			<?php if(isMember($data) && isSecure($data)){ ?>
			<div class="btable blisting proitem boom_request" data-boom="box/edit_email">
				<div class="bcell_mid"><i class="fa fa-envelope proicon"></i><?php echo $lang['edit_email']; ?></div>
			</div>
			<div class="btable blisting proitem boom_request" data-boom="box/edit_password">
				<div class="bcell_mid"><i class="fa fa-key proicon"></i><?php echo $lang['change_password']; ?></div>
			</div>
			<?php } ?>
		</div>
		<div class="modal_zone hide_zone pad25 tpad15" id="personal_more">
			<?php if(useGift()){ ?>
			<div class="btable blisting proitem boom_request" data-boom="box/my_gift">
				<div class="bcell_mid"><i class="fa fa-gift proicon"></i><?php echo $lang['gift']; ?></div>
			</div>
			<?php } ?>
			<?php if(isMember($data)){ ?>
			<div class="btable blisting proitem boom_request" data-boom="box/manage_friends">
				<div class="bcell_mid"><i class="fa fa-user-plus proicon"></i><?php echo $lang['manage_friends']; ?></div>
			</div>
			<?php } ?>
			<?php if(canPhoto($data)){ ?>
			<div class="btable blisting proitem boom_request" data-boom="box/manage_photo">
				<div class="bcell_mid"><i class="fa fa-images proicon"></i><?php echo $lang['manage_photo']; ?></div>
			</div>
			<?php } ?>
			<div class="btable blisting proitem boom_request" data-boom="box/manage_ignore">
				<div class="bcell_mid"><i class="fa fa-ban proicon"></i><?php echo $lang['manage_ignores']; ?></div>
			</div>
			<div class="btable blisting proitem boom_request" data-boom="box/preference">
				<div class="bcell_mid"><i class="fa fa-user-tie proicon"></i><?php echo 'Preferences'; ?></div>
			</div>
			<div class="btable blisting proitem boom_request" data-boom="box/edit_shared">
				<div class="bcell_mid"><i class="fa fa-ghost proicon"></i><?php echo $lang['edit_privacy']; ?></div>
			</div>
			<div class="btable blisting proitem boom_request" data-boom="box/location">
				<div class="bcell_mid"><i class="fa fa-globe proicon"></i><?php echo $lang['lang_location']; ?></div>
			</div>
			<?php if(useChildSafe()){ ?>
			<div class="btable blisting proitem boom_request" data-boom="box/csafety">
				<div class="bcell_mid"><i class="fa-solid fa-shield-heart proicon"></i><?php echo $lang['child_safety']; ?></div>
			</div>
			<?php } ?>
			<?php if(isMember($data) && isSecure($data)){ ?>
			<div class="btable blisting proitem boom_request" data-boom="box/other_logout">
				<div class="bcell_mid"><i class="fa fa-sign-out proicon"></i><?php echo $lang['logout_option']; ?></div>
			</div>
			<?php } ?>
			<?php if(!boomAllow(100) && !userDelete($data) && !isBot($data) && isSecure($data)){ ?>
			<div id="del_account_btn" class="btable blisting proitem boom_request" data-boom="box/user_delete">
				<div class="bcell_mid"><i class="fa fa-trash-can proicon"></i><?php echo $lang['close_account']; ?></div>
			</div>
			<?php } ?>
		</div>
	</div>
</div>
<?php
echo boomEmptyModal(clean(), 520);
?>