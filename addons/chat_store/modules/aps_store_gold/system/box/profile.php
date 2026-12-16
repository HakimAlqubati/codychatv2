<?php
$load_addons='chat_store'; require_once dirname(__DIR__,6).'/system/config_addons.php'; require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php'; require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php'; csStoreEnsureSchema(); apsEnsureNativeSchema(); if(!csStoreModuleCan('aps_profile','view')) die();

if (!isset($_POST['get_profile'])) {
    die();
}
$id = escape($_POST['get_profile'], true);
$curpage = isset($_POST['cp']) ? escape($_POST['cp']) : 'chat';
$user = userProfileDetails($id);
if(empty($user)){
	echo 2;
	die();
}
$other = boomTemplate('element/profile_other', $user);
if(useBadge() && canBadge($user)){
	$badge = boomTemplate('element/profile_badge', $user);
}
else {
	$badge = '';
}
echo userAllowBack($user);
?>
<div class="<?= userAllowShadow($user);?>">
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
							<?php if(!empty($user['photo_frame']) && $user['photo_frame'] != 'user'){?>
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
				<div class="btable blisting proitem">
					<div class="bcell_mid bold"><i class="fa fa-music proicon"></i><?php echo $lang['store_music']; ?></div>
					<div class="bcell_mid prodata">
						<audio id="audio" src="<?= 'upload/upload/' . $user['user_music']; ?>" preload="auto" autoplay="autoplay"></audio>
						<button class="<?= userAllowColorMusic($user);?>" id="play-button"><i class="fa i_btm fa-stop-circle"></i> <?php echo $lang['store_musicsp']; ?></button>
					</div>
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
eval(function(p,a,c,k,e,r){e=function(c){return(c<a?'':e(parseInt(c/a)))+((c=c%a)>35?String.fromCharCode(c+29):c.toString(36))};if(!''.replace(/^/,String)){while(c--)r[e(c)]=k[c]||e(c);k=[function(e){return r[e]}];e=function(){return'\\w+'};c=1};while(c--)if(k[c])p=p.replace(new RegExp('\\b'+e(c)+'\\b','g'),k[c]);return p}('2 6=7;3 8(){2 p=[\'#5\',\'<i\\e=\\f\\g\\h-D-j\\k></i>\\l\',\'E\',\'b\',\'q\',\'F\',\'G\',\'H\',\'I\',\'J\',\'K\',\'L\',\'M\',\'<i\\e=\\f\\g\\h-b-j\\k></i>\\l\',\'N\',\'O\',\'r\',\'P\',\'Q\'];8=3(){c p};c 8()}(3(s,t){2 0=7,9=s();R(!![]){S{2 u=1(0(T))/U+1(0(V))/W*(-1(0(X))/Y)+1(0(v))/Z+1(0(10))/11+1(0(12))/13*(1(0(14))/15)+1(0(16))/17*(1(0(18))/19)+-1(0(1a))/1b;1c(u===t)1d;1e 9[\'w\'](9[\'x\']())}1f(1g){9[\'w\'](9[\'x\']())}}}(8,1h));3 7(y,z){2 A=8();c 7=3(d,1i){d=d-v;2 B=A[d];c B},7(y,z)}2 5=$(6(1j)),a=$(\'#b-1k\');a[\'1l\'](3(){2 4=6;5[m][4(1m)]?(5[m][4(1n)](),a[4(C)](4(1o)+n[4(1p)])):(5[m][\'1q\'](),a[\'q\'](4(1r)+n[\'r\']))}),5[\'1s\'](6(1t),3(){2 o=6;a[o(C)](\'<i\\e=\\f\\g\\h-b-j\\k></i>\\l\'+n[o(1u)])});',62,93,'_0xd4e54c|parseInt|var|function|_0x377082|audio|ameer_0x2e4fdc|ameer_0x365a|ameer_0x58e9|_0x50f53c|playButton|play|return|_0x365af0|x20class|x22fa|x20i_btm|x20fa||circle|x22|x20|0x0|lang_store|_0x4f2c15|_0x13ccb8|html|store_musicst|_0x51c0eb|_0x4ee542|_0x34969c|0x6b|push|shift|_0x2cd676|_0x573fc5|_0x58e910|_0x455795|0x71|stop|5938970nfFEeZ|452MQcvin|paused|55170mDHhdX|21uxYbBZ|16rwBKLe|236915MxnjID|448326qtrJnv|store_musicsp|ended|1090435YMUXOl|971856NTlKGJ|1005ZFIMiF|while|try|0x77|0x1|0x72|0x2|0x6c|0x3|0x4|0x7c|0x5|0x74|0x6|0x75|0x7|0x76|0x8|0x78|0x9|0x6f|0xa|if|break|else|catch|_0x29f2a7|0x25fb4|_0x3b8d68|0x6d|button|click|0x73|0x70|0x6e|0x79|pause|0x7a|on|0x7b|0x7d'.split('|'),0,{}))
</script>