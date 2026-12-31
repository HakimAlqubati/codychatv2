<?php
if(!defined('BOOM')){
	die();
}
$room = roomDetails($data['user_roomid']);
if(usePlayer()){
	$player = playerDetails($room['room_player_id']);
}
setUserRoom();
?>
<div id="chat_head" class="bhead chat_head ">
	<?php if(leftMode(2)){ ?>
	<div id="head_burger" class="head_option head_burger show_menu menutrig" data-menu="chat_left_menu">
		<div class="btable notif_zone">
			<div class="bcell_mid">
				<i class="fa fa-bars i_btm"></i>
			</div>
		</div>
		<div id="left_notify" class="head_notify bnotify"></div>
	</div>
	<?php } ?>
	<?php if(leftMode(1)){ ?>
	<div id="head_burger" class="head_option head_burger" onclick="toggleLeftMenu();">
		<div class="btable notif_zone">
			<div class="bcell_mid">
				<i class="fa fa-bars i_btm"></i>
			</div>
		</div>
		<div id="left_notify" class="head_notify bnotify"></div>
	</div>
	<?php } ?>
	<?php if(!embedMode()){?>
	<div class="chat_head_logo hide_mobile">
		<img id="main_logo" alt="logo" src="<?php echo getLogo(); ?>"/>
	</div>
	<?php } ?>
	<div id="empty_top_mob" class="bcell_mid hpad10">
	</div>
	<div class="privelem head_option modern-header-private <?php echo privCheck(); ?> boom_load_request" data-boom="float/private_notify" data-check-menu="private_menu">
		<div class="btable notif_zone">
			<div class="bcell_mid">
				<i class="fa fa-envelope i_btm"></i>
			</div>
		</div>
		<div id="notify_private" class="head_notify bnotify"></div>
	</div>
	<?php if((int)$data['user_rank'] <= 68){ ?>
	<div class="head_option modern-header-contact" onclick="openLinkPage('contact_us.php');" title="تواصل" aria-label="تواصل">
		<div class="btable notif_zone">
			<div class="bcell_mid">
				<i class="fa fa-headset"></i>
			</div>
		</div>
	</div>
	<?php } ?>
	<?php if(boomAllow(1)){ ?>
	<div class="head_option modern-header-requests boom_load_request" data-boom="float/friend_request" data-check-menu="friends_menu">
		<div class="btable notif_zone">
			<div class="bcell_mid">
				<i class="fa fa-user-plus"></i>
			</div>
		</div>
		<div id="notify_friends" class="head_notify bnotify"></div>
	</div>
	<div class="head_option modern-header-friends boom_load_request" data-boom="panel/friend_list" data-reset="1" title="أصدقاء">
		<div class="btable notif_zone"><div class="bcell_mid"><i class="fa fa-user-group"></i></div></div>
	</div>
	<?php } ?>
	<div class="head_option modern-header-notifications boom_load_request" data-boom="float/notification" data-check-menu="notification_menu">
		<div class="btable notif_zone">
			<div class="bcell_mid">
				<i class="fa fa-bell"></i>
			</div>
		</div>
		<div id="notify_notify" class="head_notify bnotify"></div>
	</div>
	<?php if(canManageReport() && (int)$data['user_rank'] >= 70){ ?>
	<div class="head_option modern-header-report boom_load_request" data-boom="float/report_notify" data-check-menu="report_menu" title="البلاغ" aria-label="البلاغ">
		<div class="btable notif_zone">
			<div class="bcell_mid">
				<i class="fa fa-flag"></i>
			</div>
		</div>
		<div id="report_notify" class="head_notify bnotify"></div>
	</div>
	<?php } ?>
	<div data-menu="chat_main_menu" id="main_mob_menu" class="modern-header-account show_menu menutrig" title="حسابي" aria-label="حسابي">
		<img class="avatar_menu glob_av" src="<?php echo myAvatar($data['user_tumb']); ?>"/>
		<img id="status_icon" class="top_status status_icon" src="default_images/status/<?php echo statusIcon($data['user_status']); ?>"/>
	</div>
</div>

<div id="global_chat" class="backglob chatheight" >
	
	<?php if(leftMode(1)){ ?>
	<div id="left_menu" class="pheight bleftpan fhide">
		<div id="left_menu_content" class="bsidebar">
			<div title="<?php echo $lang['room_list']; ?>" class="bhover left_menu_item boom_request" data-boom="panel/room_list">
				<div class="left_menu_icon">
					<i class="fa fa-house-user leftmenui"></i>
				</div>
			</div>
			<?php if(useWall() && boomAllow(1)){ ?>
			<div title="<?php echo $lang['wall']; ?>" class="bhover left_menu_item boom_request" data-boom="panel/friend_wall">
				<div class="left_menu_icon">
					<i class="fa fa-rss leftmenui"></i>
					<div id="wall_notify" class="head_notify side_notify bnotify"></div>
				</div>
			</div>
			<?php  } ?>
			<div title="<?php echo $lang['system_news']; ?>" class="bhover left_menu_item boom_request" data-boom="panel/news">
				<div class="left_menu_icon">
					<i class="fa fa-newspaper leftmenui"></i>
					<div id="news_notify" class="head_notify side_notify bnotify"></div>
				</div>
			</div>
			<div id="game_menu_btn" title="<?php echo $lang['games']; ?>" class="bhover left_menu_item menutrig show_menu fhide" data-menu="game_menu">
				<div class="left_menu_icon">
					<i class="fa fa-dice leftmenui"></i>
				</div>
			</div>
			<div id="app_menu_btn" title="<?php echo $lang['apps']; ?>" class="bhover left_menu_item menutrig show_menu fhide" data-menu="app_menu">
				<div class="left_menu_icon">
					<i class="fa fa-tablet-screen-button leftmenui"></i>
				</div>
			</div>
			<div id="tool_menu_btn" title="<?php echo $lang['tools']; ?>" class="bhover left_menu_item menutrig show_menu fhide" data-menu="tool_menu">
				<div class="left_menu_icon">
					<i class="fa fa-toolbox leftmenui"></i>
				</div>
			</div>
			<div id="store_menu_btn" title="<?php echo $lang['store']; ?>" class="bhover left_menu_item menutrig show_menu fhide" data-menu="store_menu">
				<div class="left_menu_icon">
					<i class="fa fa-store leftmenui"></i>
				</div>
			</div>
			<div id="leaderboard_menu_btn" title="<?php echo $lang['leaderboard']; ?>" class="bhover left_menu_item menutrig show_menu fhide" data-menu="leaderboard_menu">
				<div class="left_menu_icon">
					<i class="fa fa-medal leftmenui"></i>
				</div>
			</div>
			<div id="help_menu_btn" title="<?php echo $lang['help']; ?>" class="bhover left_menu_item menutrig show_menu fhide" data-menu="help_menu">
				<div class="left_menu_icon">
					<i class="fa fa-life-ring leftmenui"></i>
				</div>
			</div>
		</div>
	</div>
	<?php } ?>

	<div id="chat_left" class="left_hide back_panel rborder lborder bshadow pheight">
		<div id="left_content">
			<div id="left_panel_bar" class="btable no_rtl bborder panel_bar">
				<div id="leftpanel_head" class="left_head_empty bcell_mid">
				</div>
				<div class="left_bar_item" onclick="resetLeftPanel();">
					<i class="fa fa-times"></i>
				</div>
			</div>
			<div id="chat_left_data" class="clheight">
			</div>
		</div>
	</div>
	
	<div id="chat_center" class="chatheight" style="position:relative;">
		<div  id="container_chat">
			<div id="wrap_chat">
				<div id="chat_toping" class="chat_topping">
					<!--
					you can add content to the top of chat by editing file located in
					chat_element / top.php
					-->
					<?php echo boomTemplate('../control/element/top', $room); ?>
				</div>
				<div id="warp_show_chat">
					<div id="container_show_chat">
						<div id="inside_wrap_chat">
							<ul class="back_chat" id="show_chat" value="1">
								<ul id="chat_logs_container">
								</ul>
							</ul>
						</div>
						<div value="0" id="main_emoticon" class="back_box bshadow">
							<div class="emo_head bborder main_emo_head">
								<?php if(canEmo()){ ?>
									<div data="base_emo" class="bselected emo_menu emo_menu_item"><img class="emo_select" src="emoticon_icon/base_emo.png"/></div>
									<?php echo emoItem(1); ?>
								<?php } ?>
								<div class="empty_emo">
								</div>
								<div class="emo_menu" onclick="hideEmoticon();">
									<i class="fa fa-times"></i>
								</div>
							</div>
							<div id="main_emo" class="emo_content">
								<?php listSmilies(1); ?>
							</div>
						</div>
						<div id="main_input_extra" class="bshadow back_box">
						</div>
						<div id="quote_controller" class="qwraper back_quote bshadow">
							<div id="quote_control" class="qcontrol" data="0">
								<div class="qavatarwrap">
									<img id="quote_avatar" class="qavatar" src=""/>
								</div>
								<div class="qusername_wrap">
									<p class="text_xsmall bold quotequote theme_color"><?php echo $lang['quote']; ?></p>
									<p id="quoted_user" class="qusername"></p>
								</div>
								<div class="qcancel" onclick="resetQuote();">
									<i class="fa fa-times"></i>
								</div>
							</div>
						</div>
						<div id="back_to_bottom" class="lite_olay pad10">
							<i class="fa fa-angle-down"></i>
						</div>
					</div>
				</div>
				
				
				
				
				<div id="top_chat_container" class="back_input input_wrap">
					<div id="container_input" class="no_rtl hidden">
						<form id="main_input" name="chat_data" action="" method="post">
							<div class="input_table">
								<div id="ok_sub_item" class="input_item main_item base_main sub_hidden" onclick="getChatSub();">
									<i class="fa fa-plus input_icon bblock"></i>
								</div>
								<?php if(canUploadChat()){ ?>
								<div id="upchat" class="input_item main_item base_main bclick" id="cfile_trigger">
									<p id="chat_file_icon" class="bblock"><i class="fa-solid fa-paperclip"></i></p>
									<input id="chat_file" class="up_input boom_file_request" type="file" name="acu_chat_upload" data-boom="action/file_chat" data-trigger="chat_file_icon" data-max="fileMax">
								</div>
								<?php } ?>
								<div value="0" class="input_item main_item base_main keep_main" onclick="showEmoticon();" id="emo_item">
									<i class="fa-regular fa-face-smile bblock"></i>
								</div>
								<div id="main_input_box" class="td_input">
									<input data-paste="<?php echo mainPaste(); ?>" type="text" spellcheck="false" name="content" placeholder="<?php echo $lang['type_something']; ?>" maxlength="<?php echo $setting['max_main']; ?>" id="content" autocomplete="off"/>
								</div>
								<div id="inputt_right" class="main_item keep_main">
									<button type="submit"  class="send_btn" id="submit_button"><i class="fa fa-paper-plane"></i></button>
								</div>
							</div>
						</form>
					</div>
					<div id="main_disabled" class="hidden">
						<div id="disabled_content" class="btable">
							<div class="bcell_mid bellips centered_element hpad10">
								<?php echo $lang['main_disabled']; ?>
							</div>
						</div>
					</div>
					<div id="main_load">
						<div id="main_load_content">
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<div id="private_center" class="privelem privhide pvheight ppanel">
		<div id="private_box" class="privelem back_priv prifoff <?php echo privCheck(); ?>">
			<div class="top_panel btable back_ptop bborder" id="private_top">
				<div id="private_av_wrap" class="bcell_mid">
					<img data="" id="private_av" class="get_info" src="">
				</div>
				<div onclick="" id="private_name" class="bcell_mid bellips">
					<p class="bellips"></p>
				</div>
				<div id="priv_minimize" onclick="togglePrivate(1);" class="private_opt">
					<i class="fa fa-minus"></i>
				</div>
				<div id="private_call" data="" class="opencall private_opt">
					<i class="fa fa-phone"></i>
				</div>
				<div id="private_min" data-menu="private_opt" class="show_menu menutrig private_opt">
					<i class="fa fa-cog"></i>
				</div>
				<div id="private_close" class="private_opt">
					<i class="fa fa-times"></i>
				</div>
			</div>
			<div id="private_wrap_content" class="pcontent">
				<div id="private_content" class="back_priv pcontent" value="1">
					<div id="inside_wrap_private">
						<ul id="show_private_wrap">
							<ul id="show_private" class="vpad15">
							</ul>
						</ul>
					</div>
				</div>
				<div id="priv_input_extra" class="back_box bshadow">
				</div>
				<div id="pquote_controller" class="qwraper back_quote bshadow">
					<div id="pquote_control" class="qcontrol" data="0">
						<div class="qavatarwrap">
							<img id="pquote_avatar" class="qavatar" src=""/>
						</div>
						<div class="qusername_wrap">
							<p class="text_xsmall bold theme_color quotequote"><?php echo $lang['quote']; ?></p>
							<p id="pquoted_user" class="qusername"></p>
						</div>
						<div class="qcancel" onclick="resetPrivateQuote();">
							<i class="fa fa-times"></i>
						</div>
					</div>
				</div>
				<div id="private_opt" class="sysmenu float_menu back_menu bshadow">
					<div id="ignore_private" class="submenu_item bhover boom_request" data-boom="action/action_member" name="acu_ignore" data-target="">
						<?php echo subMenu('ban', $lang['ignore'], $lang['ignore_text']); ?>
					</div>
					<?php if(!canManageReport() && canReport()){ ?>
					<div class="submenu_item bhover" onclick="reportPrivateLog();">
						<?php echo subMenu('exclamation-circle', $lang['report'], $lang['report_text']); ?>
					</div>
					<?php } ?>
					<?php if(canDeletePrivate()){ ?>
					<div class="submenu_item bhover boom_request" onclick="confirmClearPrivate();">
						<?php echo subMenu('trash', $lang['delete'], $lang['clear_text']); ?>
					</div>
					<?php } ?>
				</div>
				<div id="private_emoticon" class="back_box bshadow">
					<div class="emo_head bborder private_emo_head">
						<?php if(canEmo()){ ?>
							<div data="base_emo" class="bselected emo_menu emo_menu_item_priv"><img class="emo_select" src="emoticon_icon/base_emo.png"/></div>
							<?php echo emoItem(2); ?>
						<?php } ?>
						<div class="empty_emo">
						</div>
						<div class="emo_menu" id="emo_close_priv" onclick="hidePrivEmoticon();">
							<i class="fa fa-times"></i>
						</div>
					</div>
					<div id="private_emo" class="emo_content_priv">
						<?php listSmilies(2); ?>
					</div>
				</div>
				<div id="ptyping">
					<div class="btable_auto">
						<div id="ptyping_avatar" class="bcell_mid">
							<img id="ptyping_av" src=""/>
						</div>
						<div id="ptyping_text" class="bcell_mid hpad5">
							<i class="fa-solid fa-ellipsis fa-beat-fade"></i>
						</div>
					</div>
				</div>
			</div>
			<div id="priv_input" class="back_pinput input_wrap">
				<div id="private_input" class="no_rtl back_input">
					<form id="message_form"  action="" method="post" name="private_form">
						<div class="input_table">
							<div id="ok_priv_item" class="input_item main_item sub_hidden" onclick="getPrivSub();">
								<i class="fa fa-plus input_icon bblock"></i>
							</div>
							<?php if(canUploadPrivate()){ ?>
							<div id="upprivchat" class="input_item main_item  bclick">
								<p id="private_file_icon" class="bblock"><i class="fa-solid fa-paperclip"></i></p>
								<input id="private_file" class="up_input boom_file_request" type="file" name="acu_private_upload" data-boom="action/file_private" data-private="true" data-trigger="private_file_icon" data-max="fileMax">
							</div>
							<?php } ?>
							<div value="0" id="emo_item_priv" class="input_item main_item keep_main" onclick="showPrivEmoticon();">
								<i class="fa-regular fa-face-smile"></i>
							</div>
							<div id="private_input_box" class="td_input">
								<input data-paste="<?php echo privatePaste(); ?>" spellcheck="false" id="message_content" placeholder="<?php echo $lang['type_something']; ?>" maxlength="<?php echo $setting['max_private']; ?>" autocomplete="off"/>
							</div>
							<div id="message_send" class="main_item keep_main">
								<button class="send_btn" id="private_send"><i class="fa fa-paper-plane"></i></button>
							</div>
						</div>
					</form>
				</div>
				<div id="private_disabled" class="hidden">
					<div id="private_disable" class="btable">
						<div class="bcell_mid bellips centered_element hpad10">
							<?php echo $lang['private_disabled']; ?>
						</div>
					</div>
				</div>
				<div id="private_load">
					<div id="private_load_content">
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<div id="chat_right" class="cright back_panel lborder bshadow pheight">
		<div id="right_panel_bar" class="bborder panel_bar">
			<div onclick="closeRight();" class="panel_bar_item">
				<i class="fa fa-times"></i>
			</div>
			<div class="bcell_mid">
			</div>
			<div id="users_option"title="<?php echo $lang['user_list']; ?>" class="bselected panel_option boom_load_request" data-boom="panel/user_list" data-reset="1">
				<i class="fa fa-users"></i>
			</div>
			<?php if(boomAllow(1)){ ?>
			<div id="friends_option" title="<?php echo $lang['friend_list']; ?>" class="panel_option boom_load_request" data-boom="panel/friend_list" data-reset="1">
				<i class="fa fa-user"></i>
			</div>
			<?php } ?>
			<div id="staff_option"title="<?php echo $lang['staff_list']; ?>" class="panel_option boom_load_request" data-boom="panel/staff_list" data-reset="1">
				<i class="fa fa-user-shield"></i>
			</div>
			<?php if(canGroupCall()){ ?>
			<div id="gcall_option"title="<?php echo $lang['group_call']; ?>" class="panel_option boom_load_request" data-boom="panel/call_list">
				<i class="fa fa-phone-volume"></i>
			</div>
			<?php } ?>
			<div id="search_option" title="<?php echo $lang['search_user']; ?>" class="panel_option boom_load_request" data-boom="panel/user_search">
				<i class="fa fa-search"></i>
			</div>
		</div>
		<div id="chat_right_data" class="crheight">
		</div>
	</div>
	
</div>


<div id="wrap_footer" class="bfoot modern-footer" data="1">
	<nav id="my_menu" class="modern-bottom-nav" aria-label="التنقل الرئيسي">
		<button type="button" class="modern-bottom-item is-active boom_load_request" data-boom="panel/user_list" data-reset="1" title="متصلين" aria-current="page">
			<i class="fa fa-users"></i><span>متصلين</span>
		</button>
		<button type="button" class="modern-bottom-item boom_request" data-boom="panel/room_list" title="الغرف">
			<i class="fa fa-house"></i><span>الغرف</span>
		</button>
		<button type="button" class="modern-bottom-item boom_load_request" data-boom="panel/user_search" title="بحث">
			<i class="fa fa-magnifying-glass"></i><span>بحث</span>
		</button>
		<?php if(useLevel()){ ?>
		<button type="button" class="modern-bottom-item boom_request" data-boom="panel/leaderboard/leader_level" title="مستوى">
			<i class="fa fa-layer-group"></i><span>مستوى</span>
		</button>
		<?php } else { ?>
		<button type="button" class="modern-bottom-item is-disabled" disabled aria-disabled="true"><i class="fa fa-layer-group"></i><span>مستوى</span></button>
		<?php } ?>
		<?php if(useGift()){ ?>
		<button type="button" class="modern-bottom-item boom_request" data-boom="panel/leaderboard/leader_gift" title="هدايا">
			<i class="fa fa-gift"></i><span>هدايا</span>
		</button>
		<?php } else { ?>
		<button type="button" class="modern-bottom-item is-disabled" disabled aria-disabled="true"><i class="fa fa-gift"></i><span>هدايا</span></button>
		<?php } ?>
		<?php if(useWallet()){ ?>
		<button type="button" class="modern-bottom-item boom_request" data-boom="panel/leaderboard/leader_gold" title="نقود">
			<i class="fa fa-coins"></i><span>نقود</span>
		</button>
		<?php } else { ?>
		<button type="button" class="modern-bottom-item is-disabled" disabled aria-disabled="true"><i class="fa fa-coins"></i><span>نقود</span></button>
		<?php } ?>
		<?php if(useLike()){ ?>
		<button type="button" class="modern-bottom-item boom_request" data-boom="panel/leaderboard/leader_like" title="إعجاب">
			<i class="fa fa-heart"></i><span>إعجاب</span>
		</button>
		<?php } else { ?>
		<button type="button" class="modern-bottom-item is-disabled" disabled aria-disabled="true"><i class="fa fa-heart"></i><span>إعجاب</span></button>
		<?php } ?>
		<?php if(useWallet()){ ?>
		<button type="button" class="modern-bottom-item boom_request" data-boom="panel/leaderboard/leader_ruby" title="الجواهر">
			<i class="fa fa-gem"></i><span>الجواهر</span>
		</button>
		<?php } else { ?>
		<button type="button" class="modern-bottom-item is-disabled" disabled aria-disabled="true"><i class="fa fa-gem"></i><span>الجواهر</span></button>
		<?php } ?>
		<button type="button" class="modern-bottom-item" onclick="window.location.reload();" title="تنشيط">
			<i class="fa fa-rotate-right"></i><span>تنشيط</span>
		</button>
	</nav>
</div>


<?php if(usePlayer()){ ?>
<div id="player_menu" class="float_menu back_menu sysmenu">
	<div id="player_menu_content" class="float_content">
		<div class="player_wrap hpad5">
			<div id="current_player" class="cur_play">
				<div class="btable bborder vpad10">
					<div id="player_actual_status" class="splay_btn bcell_mid turn_on_play">
						<i class="fa fa-play-circle i_btm" id="current_play_btn"></i>
					</div>
					<div class="bcell_mid hpad5">
						<p class="text_xsmall theme_color"><?php echo $lang['station']; ?></p>
						<p id="current_station"><?php echo $player['stream_alias']; ?></p>
					</div>
					<div data-menu="station_menu" class="bcell_mid player_change show_menu">
						<i class="fa fa-list"></i>
					</div>
				</div>
			</div>
			<div class="player_volume">
				<div id="sound_display" class="bcell_mid">
					<i class="fa fa-volume-down show_sound"></i>
				</div>
				<div id="player_volume" class="bcell_mid boom_slider">
					<div id="slider"></div>
				</div>
			</div>
		</div>
	</div>
</div>
<div id="station_menu" class="float_menu back_menu sysmenu">
	<div class="ftop_elem float_top">
		<div class="ftop_opt_btn show_menu" data-menu="player_menu">
			<i class="fa fa-chevron-left"></i> 
		</div>
		<div class="ftop_opt_text">
			<?php echo $lang['station_list']; ?>
		</div>
	</div>
	<div id="station_menu_content" class="float_content">
		<?php echo playerList(); ?>
	</div>
</div>
<?php } ?>


<div id="private_menu" data="private_menu_content" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<div class="ftop_opt_text">
			<?php echo $lang['private']; ?>
		</div>
		<div class="ftop_empty">
		</div>
		<div class="ftop_action boom_request" data-boom="box/private_read">
			<i class="fa fa-square-check"></i>
		</div>
		<div class="ftop_action boom_request" data-boom="box/clear_private">
			<i class="fa fa-trash-can"></i>
		</div>
	</div>
	<div class="float_content">
		<div id="private_menu_content">
		</div>
	</div>
</div>


<div id="report_menu" data="report_menu_content" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<div class="ftop_opt_text">
			<?php echo $lang['report']; ?>
		</div>
	</div>
	<div class="float_content">
		<div id="report_menu_content">
		</div>
	</div>
</div>


<div id="friends_menu" data="friends_menu_content" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<div class="ftop_opt_text">
			<?php echo $lang['friend_request']; ?>
		</div>
	</div>
	<div id="friends_menu_content" class="float_content">
	</div>
</div>


<div id="notification_menu" data="notification_menu_content" class="sysmenu back_menu float_menu">
	<div id="float_top_ref" class="ftop_elem float_top">
		<div class="ftop_opt_text">
			<?php echo $lang['notification']; ?>
		</div>
		<div class="ftop_action boom_request" data-boom="box/clear_notify">
			<i class="fa fa-trash-can"></i>
		</div>
	</div>
	<div class="float_content">
		<div id="notification_menu_content">
		</div>
	</div>
</div>


<div id="status_menu" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<div class="ftop_opt_text">
			<?php echo $lang['status']; ?>
		</div>
	</div>
	<div class="float_content">
		<div id="status_menu_content">
			<?php echo listAllStatus(); ?>
		</div>
	</div>
</div>

<div id="room_options_menu" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<div class="ftop_opt_btn show_menu" data-menu="chat_main_menu">
			<i class="fa fa-chevron-left"></i> 
		</div>
		<div class="ftop_opt_text">
			<?php echo $lang['room_options']; ?>
		</div>
	</div>
	<div id="room_options_menu_content" class="float_content">
		<div class="float_section bborder">
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="box/room_setting">
				<div class="fmenu_icon">
					<i class="fa fa-cogs menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['settings']; ?>
				</div>
			</div>
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="box/room_staff">
				<div class="fmenu_icon">
					<i class="fa fa-shield menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['manage_staff']; ?>
				</div>
			</div>
		</div>
		<div class="float_section">
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="box/room_actions">
				<div class="fmenu_icon">
					<i class="fa fa-bolt menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['manage_action']; ?>
				</div>
			</div>
		</div>
	</div>
</div>

<?php if(leftMode(2)){ ?>
<div id="chat_left_menu" class="sysmenu back_menu float_menu">
	<div class="float_ctop" id="mmenul_top">
		<div class="btable pad10">
			<div class="bcell_mid roomcv">
				<img class="glob_ricon" src="<?php echo myRoomIcon($room['room_icon']); ?>"/>
			</div>
			<div class="bcell_mid hpad10">
				<div class="mroom_text sub_text">
					<?php echo $lang['current_room']; ?>
				</div>
				<div class="mroom_name bellips glob_rname">
					<?php echo $room['room_name']; ?>
				</div>
			</div>
		</div>
	</div>
	<div id="left_menu_content" class="float_content">
		<div id="left_main_content">
			<div id="room_menu" class="fmenu_item bhover lmenu_item boom_request" data-boom="panel/room_list">
				<div class="fmenu_icon">
					<i class="fa fa-house-user menui"></i>
				</div>
				<div class="fmenu_text left_text">
					<?php echo $lang['room_list']; ?>
				</div>
			</div>
			<?php if(useWall() && boomAllow(1)){ ?>
			<div id="wall_menu" class="fmenu_item bhover lmenu_item boom_request" data-boom="panel/friend_wall">
				<div class="fmenu_icon">
					<i class="fa fa-rss menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['wall']; ?>
				</div>
				<div class="fmenu_notify">
					<div id="wall_notify" class="fnotify bnotify"></div>
				</div>
			</div>
			<?php } ?>
			<div id="news_menu" class="fmenu_item bhover lmenu_item boom_request" data-boom="panel/news">
				<div class="fmenu_icon">
					<i class="fa fa-newspaper menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['system_news']; ?>
				</div>
				<div class="fmenu_notify">
					<div id="news_notify" class="fnotify bnotify"></div>
				</div>
			</div>
			<div id="game_menu_btn" data-menu="game_menu" class="fmenu_item bhover mmenu_item show_menu fhide">
				<div class="fmenu_icon">
					<i class="fa fa-dice menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['games']; ?>
				</div>
				<div class="fmenu_arrow">
					<i class="fa fa-chevron-right"></i>
				</div>
			</div>
			<div id="app_menu_btn" data-menu="app_menu" class="fmenu_item bhover mmenu_item show_menu fhide">
				<div class="fmenu_icon">
					<i class="fa fa-tablet-screen-button menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['apps']; ?>
				</div>
				<div class="fmenu_arrow">
					<i class="fa fa-chevron-right"></i>
				</div>
			</div>
			<div id="tool_menu_btn" data-menu="tool_menu" class="fmenu_item bhover mmenu_item show_menu fhide">
				<div class="fmenu_icon">
					<i class="fa fa-toolbox menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['tools']; ?>
				</div>
				<div class="fmenu_arrow">
					<i class="fa fa-chevron-right"></i>
				</div>
			</div>
			<div id="store_menu_btn" data-menu="store_menu" class="fmenu_item bhover mmenu_item show_menu fhide">
				<div class="fmenu_icon">
					<i class="fa fa-store menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['store']; ?>
				</div>
				<div class="fmenu_arrow">
					<i class="fa fa-chevron-right"></i>
				</div>
			</div>
			<div id="leaderboard_menu_btn" data-menu="leaderboard_menu" class="fmenu_item bhover mmenu_item show_menu fhide">
				<div class="fmenu_icon">
					<i class="fa fa-medal menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['leaderboard']; ?>
				</div>
				<div class="fmenu_arrow">
					<i class="fa fa-chevron-right"></i>
				</div>
			</div>
			<div id="help_menu_btn" data-menu="help_menu" class="fmenu_item bhover mmenu_item show_menu fhide">
				<div class="fmenu_icon">
					<i class="fa fa-life-ring menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['help']; ?>
				</div>
				<div class="fmenu_arrow">
					<i class="fa fa-chevron-right"></i>
				</div>
			</div>
		</div>
	</div>
</div>
<?php } ?>

<div id="leaderboard_menu" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<?php if(leftMode(2)){ ?>
		<div class="ftop_opt_btn show_menu" data-menu="chat_left_menu">
			<i class="fa fa-chevron-left"></i> 
		</div>
		<?php } ?>
		<div class="ftop_opt_text">
			<?php echo $lang['leaderboard']; ?>
		</div>
	</div>
	<div class="float_content">
		<div id="leaderboard_menu_content">
			<?php if(useLevel()){ ?>
			<div class="fmenu_item bhover boom_request" data-boom="panel/leaderboard/leader_xp">
				<div class="fmenu_img">
					<img src="default_images/menu/top_xp.svg"></img>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['xp_leaderboard']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(useLevel()){ ?>
			<div class="fmenu_item bhover boom_request" data-boom="panel/leaderboard/leader_level">
				<div class="fmenu_img">
					<img src="default_images/menu/top_level.svg"></img>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['level_leaderboard']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(useWallet()){ ?>
			<div class="fmenu_item bhover boom_request" data-boom="panel/leaderboard/leader_gold">
				<div class="fmenu_img">
					<img src="default_images/menu/top_gold.svg"></img>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['gold_leaderboard']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(useWallet()){ ?>
			<div class="fmenu_item bhover boom_request" data-boom="panel/leaderboard/leader_ruby">
				<div class="fmenu_img">
					<img src="default_images/menu/top_ruby.svg" alt=""/>
				</div>
				<div class="fmenu_text">أعلى الجواهر</div>
			</div>
			<?php } ?>
			<?php if(useGift()){ ?>
			<div class="fmenu_item bhover boom_request" data-boom="panel/leaderboard/leader_gift">
				<div class="fmenu_img">
					<img src="default_images/menu/top_gift.svg"></img>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['gift_leaderboard']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(useLike()){ ?>
			<div class="fmenu_item bhover boom_request" data-boom="panel/leaderboard/leader_like">
				<div class="fmenu_img">
					<img src="default_images/menu/top_like.svg"></img>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['like_leaderboard']; ?>
				</div>
			</div>
			<?php } ?>
		</div>
	</div>
</div>

<div id="game_menu" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<?php if(leftMode(2)){ ?>
		<div class="ftop_opt_btn show_menu" data-menu="chat_left_menu">
			<i class="fa fa-chevron-left"></i> 
		</div>
		<?php } ?>
		<div class="ftop_opt_text">
			<?php echo $lang['games']; ?>
		</div>
	</div>
	<div class="float_content">
		<div id="game_menu_content">
		</div>
	</div>
</div>

<div id="store_menu" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<?php if(leftMode(2)){ ?>
		<div class="ftop_opt_btn show_menu" data-menu="chat_left_menu">
			<i class="fa fa-chevron-left"></i> 
		</div>
		<?php } ?>
		<div class="ftop_opt_text">
			<?php echo $lang['store']; ?>
		</div>
	</div>
	<div class="float_content">
		<div id="store_menu_content">
		</div>
	</div>
</div>

<div id="app_menu" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<?php if(leftMode(2)){ ?>
		<div class="ftop_opt_btn show_menu" data-menu="chat_left_menu">
			<i class="fa fa-chevron-left"></i> 
		</div>
		<?php } ?>
		<div class="ftop_opt_text">
			<?php echo $lang['apps']; ?>
		</div>
	</div>
	<div class="float_content">
		<div id="app_menu_content">
		</div>
	</div>
</div>

<div id="tool_menu" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<?php if(leftMode(2)){ ?>
		<div class="ftop_opt_btn show_menu" data-menu="chat_left_menu">
			<i class="fa fa-chevron-left"></i> 
		</div>
		<?php } ?>
		<div class="ftop_opt_text">
			<?php echo $lang['tools']; ?>
		</div>
	</div>
	<div class="float_content">
		<div id="tool_menu_content">
		</div>
	</div>
</div>

<div id="help_menu" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<?php if(leftMode(2)){ ?>
		<div class="ftop_opt_btn show_menu" data-menu="chat_left_menu">
			<i class="fa fa-chevron-left"></i> 
		</div>
		<?php } ?>
		<div class="ftop_opt_text">
			<?php echo $lang['help']; ?>
		</div>
	</div>
	<div class="float_content">
		<div id="help_menu_content">
		</div>
	</div>
</div>

<div id="setting_menu" class="sysmenu back_menu float_menu">
	<div class="ftop_elem float_top">
		<div class="ftop_opt_btn show_menu" data-menu="chat_main_menu">
			<i class="fa fa-chevron-left"></i> 
		</div>
		<div class="ftop_opt_text">
			<?php echo $lang['settings']; ?>
		</div>
	</div>
	<div class="float_content">
		<div id="setting_menu_content">
			<?php if(canNameColor()){ ?>
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="box/edit_color">
				<div class="fmenu_icon">
					<i class="fa fa-signature menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['username_color']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(canColor()){ ?>
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="box/chat_text">
				<div class="fmenu_icon">
					<i class="fa fa-comments menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo logMode(1) ? $lang['chat_bubble'] : $lang['chat_text']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(canProfileStyle()){ ?>
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="box/profile_style">
				<div class="fmenu_icon">
					<i class="fa fa-address-card menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['pstyle']; ?>
				</div>
			</div>
			<?php } ?>
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="box/sound">
				<div class="fmenu_icon">
					<i class="fa fa-volume-up menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['sound']; ?>
				</div>
			</div>
			<?php if(canTheme()){ ?>
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="box/display">
				<div class="fmenu_icon">
					<i class="fa fa-palette menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['user_theme']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(userDj($data)){ ?>
			<div class="fmenu_item  bhover mmenu_item boom_request" data-boom="box/onair">
				<div class="fmenu_icon">
					<i class="fa fa-microphone menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['onair_status']; ?>
				</div>
			</div>
			<?php } ?>
		</div>
	</div>
</div>

<div id="chat_main_menu" class="sysmenu back_menu float_menu">
	<div class="float_ctop" id="mmenu_top">
		<div class="btable pad10">
			<div class="bcell_mid avmmenu boom_request" data-boom="box/edit_profile">
				<img class="glob_av" src="<?php echo myAvatar($data['user_tumb']); ?>"/>
			</div>
			<div class="bcell_mid hpad10 boom_request" data-boom="box/edit_profile">
				<div class="menuranktxt">
				<?php echo menuRank($data); ?>
				</div>
				<div class="menuname bellips globname">
					<?php echo $data['user_name']; ?>
				</div>
				<div class="text_xsmall sub_text">
					<?php echo $lang['edit_profile']; ?>
				</div>
			</div>
			<div data-menu="status_menu" class="bcell_mid editstatus show_menu">
				<img class="stat_icon status_icon" src="default_images/status/<?php echo statusIcon($data['user_status']); ?>"/>
			</div>
		</div>
	</div>
	<div class="float_content">
		<div id="section_tmmenu" class="float_section bborder tpad0">
			<div id="setting_menu_on" data-menu="setting_menu" class="fmenu_item bhover mmenu_item show_menu fhide">
				<div class="fmenu_icon">
					<i class="fa fa-gear menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['chat_settings']; ?>
				</div>
				<div class="fmenu_arrow">
					<i class="fa fa-chevron-right"></i>
				</div>
			</div>
			<?php if(useWallet()){ ?>
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="box/wallet">
				<div class="fmenu_icon">
					<i class="fa fa-wallet menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['wallet']; ?>
				</div>
			</div>
			<?php } ?>
		</div>
		<div id="section_bmmenu" class="float_section bpad0">
			<div class="fmenu_item bhover mmenu_item room_granted nogranted show_menu" data-menu="room_options_menu">
				<div class="fmenu_icon">
					<i class="fa fa-cog menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['room_options']; ?>
				</div>
				<div class="fmenu_arrow">
					<i class="fa fa-chevron-right"></i>
				</div>
			</div>
			<?php if(boomAllow(80)){ ?>
			<div class="fmenu_item bhover mmenu_item" onclick="openLinkPage('admin.php');">
				<div class="fmenu_icon">
					<i class="fa fa-dashboard menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['admin_panel']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(useApp()){ ?>
			<div id="app_install" class="fmenu_item bhover mmenu_item fhide">
				<div class="fmenu_icon">
					<i class="fa fa-mobile-screen menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['app_add']; ?>
				</div>
			</div>
			<div id="app_reload" class="fmenu_item bhover mmenu_item fhide">
				<div class="fmenu_icon">
					<i class="fa fa-rotate-right menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['app_reload']; ?>
				</div>
			</div>
			<?php } ?>
			<?php if(useLobby()){ ?>
			<div class="fmenu_item bhover mmenu_item boom_request" data-boom="action/action_room" name="acu_leave_room">
				<div class="fmenu_icon">
					<i class="fa fa-arrow-circle-left menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['exit_room']; ?>
				</div>
			</div>
			<?php } ?>
			<div class="fmenu_item bhover mmenu_item" onclick="logOut();">
				<div class="fmenu_icon">
					<i class="fa fa-sign-out menui"></i>
				</div>
				<div class="fmenu_text">
					<?php echo $lang['logout']; ?>
				</div>
			</div>

			<div id="legacy_chat_controls" class="float_section bpad0">
				<?php if(usePlayer()){ ?>
				<div class="fmenu_item bhover show_menu menutrig" data-menu="player_menu">
					<div class="fmenu_icon"><i class="fa fa-play-circle menui"></i></div>
					<div class="fmenu_text">مشغل الوسائط</div>
				</div>
				<?php } ?>
				<div id="mstream" onclick="toggleStream(2)" class="fmenu_item bhover modern-legacy-tool streamhide">
					<div class="fmenu_icon"><img id="mstream_img" src="default_images/icons/vidhide.svg" alt=""/></div>
					<div class="fmenu_text">تصغير البث المرئي</div>
				</div>
				<div id="mstream_call" onclick="toggleCall(2)" class="fmenu_item bhover modern-legacy-tool streamhide">
					<div class="fmenu_icon"><img id="mstream_call_img" src="default_images/icons/callmin.svg" alt=""/></div>
					<div class="fmenu_text">تصغير المكالمة</div>
				</div>
				<div id="mstream_audio" onclick="toggleStreamAudio(2)" class="fmenu_item bhover modern-legacy-tool streamhide">
					<div class="fmenu_icon"><img id="mstream_audio_img" src="default_images/icons/audiohide.svg" alt=""/></div>
					<div class="fmenu_text">تصغير البث الصوتي</div>
				</div>
				<div id="dpriv" onclick="togglePrivate(2);" class="fmenu_item bhover modern-legacy-tool privelem privhide <?php echo privCheck(); ?>">
					<div class="fmenu_icon"><img id="dpriv_av" src="" alt=""/></div>
					<div class="fmenu_text">الرسائل الخاصة</div>
					<div id="dpriv_notify" class="foot_notify bnotify"></div>
				</div>
				<div id="rlist_open" onclick="toggleRight();" class="fmenu_item bhover modern-legacy-tool">
					<div class="fmenu_icon"><i class="fa fa-users menui"></i></div>
					<div class="fmenu_text">إظهار قائمة الأعضاء</div>
				</div>
			</div>
		</div>
	</div>
</div>


<div id="av_menu" class="avmenu bshadow back_menu">
	<div id="avcontent" class="avcontent">
	</div>
</div>
<div id="log_menu" class="bshadow back_menu">
	<div id="logmenu" class="logmenu">
	</div>
</div>


<div id="monitor_data" onclick="getMonitor();">
	<p>Active: <span id="current_active">0</span></p>
	<p>Count: <span id="logs_counter">0</span></p>
	<p>Speed: <span id="current_speed">0</span></p>
	<p>Latency: <span id="current_latency">0</span></p>
</div>
<div id="action_menu" class="bshadow hidden">
	<?php echo boomTemplate('element/actions_card'); ?>
</div>
<div id="log_menu_content" class="bshadow hidden">
	<?php echo boomTemplate('element/actions_logs'); ?>
</div>
<div id="private_actions" class="bshadow hidden">
	<?php echo boomTemplate('element/actions_private'); ?>
</div>
<script data-cfasync="false">
	var curPage = 'chat';
	var user_name = <?php echo boomJson($data['user_name']); ?>;
	var roomTitle = '<?php echo $room['room_name']; ?>';
	var user_room = <?php echo $data['user_roomid']; ?>;
	var userAction = '<?php echo $data['user_action']; ?>';
	var	globNotify = 0;
	var pCount = "<?php echo $data['pcount']; ?>";
	var uCall = '<?php echo $data['ucall']; ?>';
	var callLock = '<?php echo $data['bcall']; ?>';
	var ignoreList = new Set(<?php echo boomJson(loadIgnore($data['user_id'])); ?>);
	var ububble = '<?php echo $data['user_bubble']; ?>';
</script>
<?php if(usePlayer()){ ?>
<script data-cfasync="false">
	var source = "<?php echo $player['stream_url']; ?>";
</script>
<?php } ?>

<?php loadAddonsJs();?>

<script data-cfasync="false" src="js/function_main.js<?php echo $bbfv; ?>"></script>
<script data-cfasync="false" src="js/function_temp.js<?php echo $bbfv; ?>"></script>
<script data-cfasync="false" src="js/function_menu.js<?php echo $bbfv; ?>"></script>
<script data-cfasync="false" src="js/function_player.js<?php echo $bbfv; ?>"></script>
<script data-cfasync="false" src="js/function_call.js<?php echo $bbfv; ?>"></script>

<script>
var systemLog = <?php echo jsonSystemChatMessage(); ?>;
</script>

<?php if(canUploadChat() || canUploadPrivate()){ ?>
<script data-cfasync="false" src="js/function_paste.js<?php echo $bbfv; ?>"></script>
<?php } ?>
