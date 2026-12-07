<?php
$load_addons = 'aps_store_gold';
require_once('../../../../system/config_addons.php');

if (!isset($_POST['get_profile'])) {
    die();
}
$id = escape($_POST['get_profile'], true);
$curpage = isset($_POST['cp']) ? escape($_POST['cp']) : 'chat';
$user = userProfileDetails($id);
$saraha = isset($saraha) ? $saraha : '';
if(empty($user)){
	echo 2;
	die();
}
$other = boomTemplate('element/profile_other', $user);
$profile_background_style = userAllowBack($user);
$has_profile_background = ($profile_background_style !== false && $profile_background_style !== '');
if(useBadge() && canBadge($user)){
	$badge = boomTemplate('element/profile_badge', $user);
}
else {
	$badge = '';
}
if($has_profile_background){
    echo $profile_background_style;
}
?>
<div class="<?= userAllowShadow($user); ?><?= $has_profile_background ? ' store_profile_bg_active' : ''; ?>">
	<div class="modal_wrap_top pro_top profile_background <?php echo coverClass($user); ?>" <?php echo getCover($user); ?>>
		<div class="brow">
			<div class="bcell">
				<div class="modal_top_menu">
					<div class="bcell_mid hpad15">
					</div>
					<?php if(canEditUser($user, 70)){ ?>
					<div onclick="editUser(<?php echo $user['user_id']; ?>);" class="cover_text modal_top_item brad50 <?= userAllowColor($user);?>">
						<i class="fa fa-edit"></i>
					</div>
					<?php } ?>
					<?php if(!canManageReport() && !mySelf($user['user_id']) && !isBot($user) && canReport()){ ?>
					<div onclick="openReport(<?php echo $user['user_id']; ?>, 4);" class="cover_text modal_top_item brad50 <?= userAllowColor($user);?>">
						<i class="fa fa-flag"></i>
					</div>
					<?php } ?>
					<?php if(!mySelf($user['user_id']) && !isBot($user)){ ?>
					<div onclick="getActions(<?php echo $user['user_id']; ?>);" class="cover_text modal_top_item brad50 <?= userAllowColor($user);?>">
						<i class="fa fa-bars"></i>
					</div>
					<?php } ?>
					<?php if(mySelf($user['user_id'])){ ?>
					<div onclick="editProfile();" class="modal_top_item cover_text brad50 <?= userAllowColor($user);?>">
						<i class="fa-regular fa-edit"></i>
					</div>
					<?php } ?>
					<div class="cancel_modal cover_text modal_top_item brad50 <?= userAllowColor($user);?>">
						<i class="fa fa-times"></i>
					</div>
				</div>
			</div>
		</div>
		<div class="brow">
			<div class="bcell_bottom profile_top">
				<div class="btable_auto">
					<?= userAllowFrame($user);?> 
					<div class="profile_tinfo cover_text">
						<div class="pdetails">
							<div class="pdetails_text pro_rank">
								<?php echo proRank($user); ?>
							</div>
						</div>
						<div class="pdetails">
							<div class="pdetails_text pro_name">
								<?= userAllowBadge($user); ?>
							</div>
						</div>
						<?php if(!empty($user['user_mood'])){ ?>
						<div class="pdetails">
							<div class="pdetails_text pro_mood bellips">
								<?php echo $user['user_mood']; ?>
							</div>
						</div>
						<?php } ?>
						<?php if(showUserLike($user) || (useLevel() && canLevel($user))){ ?>
						<div id="profile_like" class="pdetails tpad5">
							<?php if(!empty($user['user_frame']) && $user['user_frame'] != 'user'){?>
							<?php echo getProfileNote($user); ?>
							<?php } ?>
							<?php echo getProfileLevel($user); ?>
							<?php echo getProfileLikes($user); ?>
						</div>
						<?php } ?>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php if(isMuted($user) && !isBanned($user)){ ?>
	<div class="im_muted profile_info_box warn_btn">
		<i class="fa fa-exclamation-circle"></i> <?php echo $lang['user_muted']; ?>
	</div>
	<?php } ?>
	<?php if(isBanned($user)){ ?>
	<div class="im_banned profile_info_box delete_btn">
		<i class="fa fa-exclamation-circle"></i> <?php echo $lang['user_banned']; ?>
	</div>
	<?php } ?>
	<div class="pro_menu_wrap <?= userAllowColor($user);?>">
		<div class="modal_menu modal_mback hpad15">
			<ul>
				<li class="modal_menu_item modal_selected" data="mprofilemenu" data-z="probio"><?php echo $lang['bio']; ?></li>
				<?php if(!empty($user['user_about'])){ ?>
				<li class="modal_menu_item" data="mprofilemenu" data-z="proabout"><?php echo $lang['about_me']; ?></li>
				<?php } ?>
				<?php if(userShareFriend($user)){ ?>
				<li class="modal_menu_item" data="mprofilemenu" data-z="profriend" onclick="getUserFriend(<?php echo $user['user_id']; ?>);"><?php echo $lang['friends']; ?></li>
				<?php } ?>

				<?php if(userShareGift($user)){ ?>
				<li class="modal_menu_item" data="mprofilemenu" data-z="progift" onclick="getUserGift(<?php echo $user['user_id']; ?>);"><?php echo $lang['gift']; ?></li>
				<?php } ?>

				<?php if($other != ''){ ?>
				<li class="modal_menu_item" data="mprofilemenu" data-z="profile_more"><?php echo $lang['more']; ?></li>
				<?php } ?>

                                <?php if($saraha != '') { ?>
                                <li class="modal_menu_item" data="mprofilemenu" data-z="profile_saraha"><?php echo $lang['saraha']; ?></li>
                                <?php } ?>

			</ul>
		</div>
	</div>
	<div id="mprofilemenu" class="<?= userAllowColor($user);?>">
		<div class="modal_zone pad25 tpad15" id="probio">
			<div class="tpad10 <?= userAllowIcon($user); ?>">
				<?php if(userAllowMusic($user)){ ?>
				<div class="btable blisting proitem store_music_row">
					<div class="bcell_mid prodata store_music_control">
						<audio id="audio" src="<?= htmlspecialchars('upload/upload/' . rawurlencode(basename((string)$user['user_music'])), ENT_QUOTES, 'UTF-8'); ?>" preload="auto" autoplay="autoplay"></audio>
						<button class="<?= userAllowColorMusic($user);?>" id="play-button" type="button"><i class="fa i_btm fa-play-circle"></i> <?php echo $lang['store_musicst']; ?></button>
					</div>
					<div class="bcell_mid bold store_music_label"><i class="fa fa-music proicon"></i><?php echo $lang['store_music']; ?></div>
				</div>
				<?php } ?>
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
					<div class="bcell_mid bold"><i class="fa fa-user proicon"></i><?php echo $lang['join_chat']; ?></div>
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
				<?php if(canViewWallet($user)){ ?>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-gem proicon"></i><?php echo $lang['ruby']; ?></div>
					<div class="bcell_mid prodata"><?php echo $user['user_ruby']; ?></div>
				</div>
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-coins proicon"></i><?php echo $lang['gold']; ?></div>
					<div class="bcell_mid prodata"><?php echo $user['user_gold']; ?></div>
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
				<div class="sub_text tbreak <?= userAllowIcon($user); ?>"><?php echo boomFormat($user['user_about']);?></div>
			</div>
		</div>
		<?php } ?>
		<div class="modal_zone hide_zone pad25" id="profriend" value="0">
			<div class="menu_spinner_wrap"><i class="fa fa-circle-notch fa-spin fa-fw bspin menu_spinner"></i></div>
		</div>

		<div class="modal_zone hide_zone pad25" id="progift" value="0">
			<div class="menu_spinner_wrap"><i class="fa fa-circle-notch fa-spin fa-fw bspin menu_spinner"></i></div>
		</div>

		<div class="modal_zone hide_zone pad25" id="profile_more">
			<?php echo $other; ?>
		</div>

                <div class="modal_zone hide_zone pad25" id="profile_saraha">
                         <?php echo $saraha; ?>
                </div>

	</div>
</div>
<script>
(function($) {
    var audio = document.getElementById('audio');
    var button = $('#play-button');
    if (!audio || !button.length) return;

    function setMusicButton(isPlaying) {
        var icon = isPlaying ? 'fa-stop-circle' : 'fa-play-circle';
        var label = isPlaying ? lang_store.store_musicsp : lang_store.store_musicst;
        button.html('<i class="fa i_btm ' + icon + '"></i> ' + label);
    }

    setMusicButton(!audio.paused);
    audio.addEventListener('play', function() { setMusicButton(true); });
    audio.addEventListener('pause', function() { setMusicButton(false); });
    audio.addEventListener('ended', function() { setMusicButton(false); });

    button.on('click', function() {
        if (audio.paused) {
            var playRequest = audio.play();
            if (playRequest && typeof playRequest.catch === 'function') {
                playRequest.catch(function() { setMusicButton(false); });
            }
        } else {
            audio.pause();
        }
    });
})(jQuery);
</script>