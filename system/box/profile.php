<?php
require(__DIR__ . '/../config_session.php');

if(!setPost('target','cp')){
	die();
}

$id = escape($_POST['target'], true);
$curpage = escape($_POST['cp']);

$user = userProfileDetails($id);
if(empty($user)){
	die();
}
if(!mySelf($user['user_id']) && function_exists('megaStoreProfileLocked') && megaStoreProfileLocked($user['user_id'])){
	start();
	$lockedName = htmlspecialchars((string)$user['user_name'], ENT_QUOTES, 'UTF-8');
	$lockedCover = getCover($user);
	echo '<div class="profile_wrap mega-store-profile-locked"><div class="modal_wrap_top pro_top profile_background" style="min-height:210px;" '. $lockedCover .'><div class="btable bpad10"><div class="bcell"></div><div class="profile_avatar"><div class="avatar_spin"><img class="avatar_profile" src="'.htmlspecialchars(myAvatar($user['user_tumb']),ENT_QUOTES,'UTF-8').'" alt=""></div></div><div class="bcell"></div></div><div class="cover_text centered_element bpad15"><div class="pdetails"><div class="pdetails_text pro_name">'.$lockedName.'</div></div></div></div><div class="mega-store-profile-lock-card"><div class="mega-store-lock-icon"><i class="fa fa-lock"></i></div><strong>الملف الشخصي مقفل</strong><span>صاحب الحساب وحده يستطيع مشاهدة محتويات ملفه الشخصي.</span></div></div>';
	echo boomEmptyModal(clean(),520);
	die();
}
$verified_profile_badge = '';
$verification_helper = BOOM_PATH . '/addons/verification_badge/system/functions.php';
if(is_file($verification_helper)){
	require_once $verification_helper;
	if(function_exists('verificationBadgeHtml')) $verified_profile_badge = verificationBadgeHtml($user, 'profile');
}
start();
$other = boomTemplate('element/profile_other', $user);
if(useBadge() && canBadge($user)){
	$badge = boomTemplate('element/profile_badge', $user);
}
else {
	$badge = '';
}
$music = userProfileMusic($user);
if(!autoProfileMusic()){
	$music_status = 99;
}
else {
	$music_status = 0;
}
$use_style = false;
if(profileStyle($user)){
	$style = styleDetails($user['user_pstyle']);
	if(!empty($style)){
		$use_style = true;
	}
}
if($use_style){
	echo boomTemplate('element/profile_style_load', $style);
}
$show_photo = false;
if(canPhoto($user)){
	$show_photo = userHavePhoto($user);
}
?>
<div class="profile_wrap <?php if($use_style){ echo 'pstyle_box'; } ?> pstylewrap">
	<div class="modal_wrap_top pro_top profile_background <?php echo coverClass($user); ?> pstyletop" <?php echo getCover($user); ?>>
		<div class="btable">
			<div class="bcell">
				<div class="modal_top_menu">
					<div class="bcell_mid hpad15">
						<?php if(showUserLike($user) || (useLevel() && canLevel($user))){ ?>
						<div id="profile_like">
							<?php echo getProfileLevel($user); ?>
							<?php echo getProfileLikes($user); ?>
						</div>
						<?php } ?>
					</div>
					<?php if(canEditUser($user, 70)){ ?>
					<div class="cover_text modal_top_item boom_request" data-boom="box/admin_user" data-target="<?php echo $user['user_id']; ?>">
						<i class="fa fa-edit"></i>
					</div>
					<?php } ?>
					<?php if(!canManageReport() && !mySelf($user['user_id']) && !isBot($user) && canReport()){ ?>
					<div onclick="openReport(<?php echo $user['user_id']; ?>, 4);" class="cover_text modal_top_item">
						<i class="fa fa-flag"></i>
					</div>
					<?php } ?>
					<?php if(!mySelf($user['user_id']) && !isBot($user)){ ?>
					<div onclick="getActions(<?php echo $user['user_id']; ?>);" class="cover_text modal_top_item">
						<i class="fa fa-bars"></i>
					</div>
					<?php } ?>
					<?php if(mySelf($user['user_id'])){ ?>
					<div class="modal_top_item cover_text boom_request" data-boom="box/edit_profile">
						<i class="fa-regular fa-edit"></i>
					</div>
					<?php } ?>
					<div class="close_modal cover_text modal_top_item">
						<i class="fa fa-times"></i>
					</div>
				</div>
			</div>
		</div>
		<div class="btable bpad10">
			<div class="bcell">
			</div>
			<div id="proav" class="profile_avatar" data="<?php echo $user['user_tumb']; ?>" >
				<div class="avatar_spin">
					<img data-fancybox class="avatar_profile pstyleavatar" href="<?php echo myAvatar($user['user_tumb']); ?>" src="<?php echo myAvatar($user['user_tumb']); ?>"/>
				</div>
				<img class="state_profile" src="<?php echo userActive($user); ?>"/>
				<?php if(canNote($user) && !empty($user['user_note'])){ ?>
				<img class="state_note boom_request" data-boom="box/admin_note" data-target="<?php echo $user['user_id']; ?>" src="default_images/icons/note.svg"/>
				<?php } ?>
			</div>
			<div class="bcell">
			</div>
		</div>
		<div class="cover_text centered_element bpad15">
			<div class="pdetails">
				<div id="mprofrank" class="pdetails_text pro_rank">
					<?php echo proRank($user); ?>
				</div>
			</div>
			<div class="pdetails">
				<div class="pdetails_text pro_name">
					<?php echo $user['user_name']; ?> <?php echo $verified_profile_badge; ?>
				</div>
			</div>
			<?php if(!empty($user['user_mood'])){ ?>
			<div class="pdetails">
				<div class="pdetails_text pro_mood bellips">
					<?php echo $user['user_mood']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(!empty($music)){ ?>
			<div class="pdetails tpad5">
				<div id="proplayer" class="lite_olay proplayer" data-state="<?php echo $music_status; ?>" onclick="proPlayer();">
					<img class="proplayer_play back_theme" src="<?php echo playIcon(); ?>"/><img class="proplayer_beat" src="default_images/profile/wavestop.gif"/>
					<audio id="promusic" class="hidden" preload="none" src="sounds/mute.mp3" data-pmusic="<?php echo $music; ?>" loop></audio>
				</div>
				<?php if(autoProfileMusic()){ ?>
				<script>
					loadProMusic();
				</script>
				<?php } ?>
			</div>
			<?php } ?>
		</div>
	</div>
	<?php if(isMuted($user) && !isBanned($user)){ ?>
	<div id="im_muted" class="im_muted profile_info_box warn_btn">
		<i class="fa fa-exclamation-circle"></i> <?php echo $lang['user_muted']; ?>
	</div>
	<?php } ?>
	<?php if(isBanned($user)){ ?>
	<div id="im_banned" class="im_banned profile_info_box delete_btn">
		<i class="fa fa-exclamation-circle"></i> <?php echo $lang['user_banned']; ?>
	</div>
	<?php } ?>
	<div class="pro_menu_wrap pstylemenu">
		<div class="modal_menu modal_mback hpad15 centered_element">
			<ul>
				<li class="modal_menu_item modal_selected" data="mprofilemenu" data-z="probio"><?php echo $lang['bio']; ?></li>
				<?php if(!empty($user['user_about'])){ ?>
				<li class="modal_menu_item" data="mprofilemenu" data-z="proabout"><?php echo $lang['about_me']; ?></li>
				<?php } ?>
				<?php if(userShareFriend($user)){ ?>
				<li id="pro_user_friends" class="modal_menu_item boom_request" data-boom="box/friend_view" data-target="<?php echo $user['user_id']; ?>" data="mprofilemenu" data-z="profriend"><?php echo $lang['friends']; ?></li>
				<?php } ?>
				<?php if($show_photo){ ?>
				<li id="pro_user_photo" class="modal_menu_item boom_request" data-boom="box/photo_view" data-target="<?php echo $user['user_id']; ?>" data="mprofilemenu" data-z="prophoto"><?php echo $lang['photo']; ?></li>
				<?php } ?>
				<?php if(userShareGift($user)){ ?>
				<li id="pro_user_gift" class="modal_menu_item boom_request" data-boom="box/gift_view" name="target" data-target="<?php echo $user['user_id']; ?>" data="mprofilemenu" data-z="progift"><?php echo $lang['gift']; ?></li>
				<?php } ?>
				<?php if($other != ''){ ?>
				<li class="modal_menu_item" data="mprofilemenu" data-z="profile_more"><?php echo $lang['more']; ?></li>
				<?php } ?>
			</ul>
		</div>
	</div>
	<div id="mprofilemenu" class="profile_content_wrap pstylecontent">
		<div class="modal_zone pad25 tpad15" id="probio">
			<div class="tpad10">
				<?php if(userShareAge($user)){ ?>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-calendar proicon"></i><?php echo $lang['age']; ?></div>
					<div class="bcell_mid prodata"><?php echo getUserAge($user['user_age']); ?></div>
				</div>
				<?php } ?>
				<?php if(userShareGender($user)){ ?>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-venus-mars proicon"></i><?php echo $lang['gender']; ?></div>
					<div class="bcell_mid prodata"><?php echo genderTitle($user['user_sex']); ?></div>
				</div>
				<?php } ?>
				<?php if(userShareRelation($user)){ ?>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-heart proicon"></i><?php echo $lang['relationship']; ?></div>
					<div class="bcell_mid prodata"><?php echo relationTitle($user['user_relation']); ?></div>
				</div>
				<?php } ?>
				<?php if(userShareLocation($user)){ ?>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-globe proicon"></i><?php echo $lang['country']; ?></div>
					<div class="bcell_mid prodata bbreak"><?php echo countryName($user['country']); ?></div>
				</div>
				<?php } ?>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-language proicon"></i><?php echo $lang['language']; ?></div>
					<div class="bcell_mid prodata"><?php echo $user['user_language']; ?></div>
				</div>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-user proicon"></i><?php /* RDM_PROFILE_DATE_HOOK_START */ $rdmProfileHook = BOOM_PATH . '/addons/registration_date_manager/system/profile_hook.php'; if(is_file($rdmProfileHook)){ require $rdmProfileHook; } /* RDM_PROFILE_DATE_HOOK_END */ ?><?php echo $lang['join_chat']; ?></div>
					<div class="bcell_mid prodata"><?php echo longDate($user['user_join']); ?></div>
				</div>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-home proicon"></i><?php echo $lang['cur_room']; ?></div>
					<div class="bcell_mid prodata"><?php echo currentUserRoom($user); ?></div>
				</div>
				<?php if(isVisible($user) && !isBot($user)){ ?>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-eye proicon"></i><?php echo $lang['last_seen']; ?></div>
					<div class="bcell_mid prodata"><?php echo longDateTime($user['last_action']); ?></div>
				</div>
				<?php } ?>
				<?php if(!empty($badge)){ ?>
				<div class="btable blist proitem">
					<div class="bcell_mid prodata tpad5">
						<?php echo $badge; ?>
					</div>
				</div>	
				<?php } ?>
			</div>
		</div>
		<?php if(!empty($user['user_about'])){ ?>
		<div class="modal_zone hide_zone pad25" id="proabout">
			<div class="listing_element info_item">
				<div class="sub_text tbreak"><?php echo boomFormat($user['user_about']);?></div>
			</div>
		</div>
		<?php } ?>
		<div class="modal_zone hide_zone pad25" id="profriend">
			<div class="menu_spinner_wrap"><i class="fa fa-circle-notch fa-spin fa-fw bspin menu_spinner"></i></div>
		</div>
		<div class="modal_zone hide_zone pad25" id="progift">
			<div class="menu_spinner_wrap"><i class="fa fa-circle-notch fa-spin fa-fw bspin menu_spinner"></i></div>
		</div>
		<?php if($show_photo){ ?>
		<div class="modal_zone hide_zone pad25" id="prophoto" value="0">
			<div class="menu_spinner_wrap"><i class="fa fa-circle-notch fa-spin fa-fw bspin menu_spinner"></i></div>
		</div>
		<?php } ?>
		<div class="modal_zone hide_zone pad25" id="profile_more">
			<?php echo $other; ?>
		</div>
	</div>
</div>
<script>
</script>
<?php
echo boomEmptyModal(clean(), 520);
?>