<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
if ($data['user_prim'] == 0) {
	die();
}
?>
<style>
	.reg_menu ul li {
		border-radius: 5px;
		border: 1px solid;
		margin: 3px;
	}

	.sp-replacer {
		width: 100%;
	}

	.sp-dd {
		float: right;
	}

	.box_height {
		max-height: 150px;
	}

	.preview_zone {
		padding: 5px 0 20px 0;
		margin-bottom: 20px;
	}
</style>
<div class="pad_box">
	<div class="color_choices" data="bgcolor4">
		<div class="reg_menu_container">
			<div style="text-align: center;color: white;padding:3px 0px;border-radius:5px;" class="reg_menu chat_head">
				<ul>
					<li class="reg_menu_item reg_selected" data="staff_list" data-z="owner"><i class="fa fa-text-width"></i> Name Style</li>
					<li class="reg_menu_item" data="staff_list" data-z="superadmin"><i class="fa fa-music"></i> Profile Song</li>
					<li class="reg_menu_item" data="staff_list" data-z="mod"><i class="fa fa-paint-brush"></i>Profile Style</li>
					<li class="reg_menu_item" data="staff_list" data-z="mod2"><i class="fa fa-smile-o"></i> Name Icons</li>
					<li class="reg_menu_item" data="staff_list" data-z="mod3"><i class="fa fa-image"></i> Gif Profile Pic</li>
					
					<li class="reg_menu_item" data="staff_list" data-z="mod5"><i class="fa fa-free-code-camp"></i> Shadow Profile Pic</li>
					
				</ul>
			</div>
		</div>
		<div id="staff_list">
			<div id="owner" class="reg_zone vpad5">
				<div id="container_user">
					<div id="usersnames">
						<div class="online_user">
							<div class="pad_box">
								<div>
									<p class="label">Decoration  </p>
									<input type='text' value='<?php echo $data['fancy_name']; ?>' id='set_fancy_name' class='full_input' />
									<div class="pad10">
										<button onclick="saveFancySystem();" class="reg_button theme_btn"><i class="fa fa-save"></i>Save Name Style</button>
										<button onclick="delFancySystem();" class="reg_button delete_btn"><i class="fa fa-trash"></i>Delete</button>
									</div>
								</div>
								<div class="user_color" data="<?php echo $data['user_color']; ?>">
									<div class="reg_menu_container">
										<div class="reg_menu">
											<ul>
												<li class="reg_menu_item reg_selected" data="color_tab" data-z="grad_color">Color Move</li>
												<li class="reg_menu_item" data="color_tab" data-z="anim_color">Lisa Shapes</li>
											</ul>
										</div>
									</div>
									<div id="color_tab">
										<div id="grad_color" class="reg_zone vpad5">
											<?php echo gradyChoice($data['user_color'], 3); ?>
											<div class="clear"></div>
										</div>
										<div id="anim_color" class="reg_zone vpad5 hide_zone">
											<div>
												<div id="static_avatars" class="vpad5">
													<?php if ($data['user_language'] == 'Arabic') { ?>
														<div onclick="saveNameWings('yellows-wing1.png', 'yellows-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/yellows-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/yellows-wing1.png"></div>

														<div onclick="saveNameWings('simple-wing1.png', 'simple-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/simple-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/simple-wing1.png"></div>

														<div onclick="saveNameWings('white-wing1.png', 'white-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/white-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/white-wing1.png"></div>

														<div onclick="saveNameWings('frasha-wing1.png', 'frasha-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/frasha-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/frasha-wing1.png"></div>

														<div onclick="saveNameWings('fire-wing1.png', 'fire-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/fire-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/fire-wing1.png"></div>

														<div onclick="saveNameWings('girl-demon-wing1.png', 'girl-demon-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/girl-demon-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/girl-demon-wing1.png"></div>

														<div onclick="saveNameWings('green-wing1.png', 'green-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/green-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/green-wing1.png"></div>

														<div onclick="saveNameWings('blue-wing1.png', 'blue-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/blue-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/blue-wing1.png"></div>

														<div onclick="saveNameWings('demon-wing2.png', 'demon-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/demon-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/demon-wing2.png"></div>

														<div onclick="saveNameWings('lemon-wing2.png', 'lemon-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/lemon-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/lemon-wing2.png"></div>

														<div onclick="saveNameWings('angel-wing2.png', 'angel-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/angel-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/angel-wing2.png"></div>

														<div onclick="saveNameWings('old-green-wing2.png', 'old-green-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/old-green-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/old-green-wing2.png"></div>

														<div onclick="saveNameWings('old-blue-wing2.png', 'old-blue-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/old-blue-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/old-blue-wing2.png"></div>

														<div onclick="saveNameWings('red-wing2.png', 'red-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/red-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/red-wing2.png"></div>

														<div onclick="saveNameWings('gold-wing2.png', 'gold-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/gold-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/gold-wing2.png"></div>
													<?php } ?>
													<?php if ($data['user_language'] != 'Arabic') { ?>
														<div onclick="saveNameWings('yellows-wing2.png', 'yellows-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/yellows-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/yellows-wing2.png"></div>

														<div onclick="saveNameWings('simple-wing2.png', 'simple-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/simple-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/simple-wing2.png"></div>

														<div onclick="saveNameWings('white-wing2.png', 'white-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/white-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/white-wing2.png"></div>

														<div onclick="saveNameWings('frasha-wing2.png', 'frasha-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/frasha-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/frasha-wing2.png"></div>

														<div onclick="saveNameWings('fire-wing2.png', 'fire-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/fire-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/fire-wing2.png"></div>

														<div onclick="saveNameWings('girl-demon-wing2.png', 'girl-demon-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/girl-demon-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/girl-demon-wing2.png"></div>

														<div onclick="saveNameWings('green-wing2.png', 'green-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/green-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/green-wing2.png"></div>

														<div onclick="saveNameWings('blue-wing2.png', 'blue-wing1.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/blue-wing1.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/blue-wing2.png"></div>

														<div onclick="saveNameWings('demon-wing1.png', 'demon-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/demon-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/demon-wing1.png"></div>

														<div onclick="saveNameWings('lemon-wing1.png', 'lemon-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/lemon-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/lemon-wing1.png"></div>

														<div onclick="saveNameWings('angel-wing1.png', 'angel-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/angel-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/angel-wing1.png"></div>

														<div onclick="saveNameWings('old-green-wing1.png', 'old-green-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/old-green-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/old-green-wing1.png"></div>

														<div onclick="saveNameWings('old-blue-wing1.png', 'old-blue-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/old-blue-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/old-blue-wing1.png"></div>

														<div onclick="saveNameWings('red-wing1.png', 'red-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/red-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/red-wing1.png"></div>

														<div onclick="saveNameWings('gold-wing1.png', 'gold-wing2.png');" title="" class="predefined_avatar_layout">
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/gold-wing2.png">
															<span id="priv_wings" class="<?php echo $data['user_color']; ?> <?php echo $data['user_font']; ?>"><?php echo $data['user_name']; ?></span>
															<img style="height:25px;vertical-align: bottom;" src="addons/chat_store/files/wing/gold-wing1.png"></div>
													<?php } ?>

												</div>
											</div>
											<div class="clear"></div>
										</div>
									</div>
									<div class="clear"></div>
								</div>
								<div>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="clear"></div>
			</div>
			<div id="superadmin" class="reg_zone vpad5 hide_zone">
				<div id="container_user">
					<div id="usersnames">
						<div class="online_user">
							<div class="setting_element">
								<p class="label"><b style="color:red;">Select song </b></p>
								<input id="pro_song" class="full_input" type="file" />
								<p class="sub_text sub_label">The songs must be in MP3 format</p>
							</div>
							<div class="pad10">
								<button type="button" onclick="uploadProfileSong();" class="reg_button theme_btn"><i id="avat_icon_song" class="fa fa-floppy-o"></i> <?php echo $lang['save']; ?></button>
								<button type="button" onclick="delProfileSong();" class="reg_button delete_btn"><i class="fa fa-times"></i> Delete Song</button>
							</div>
						</div>
					</div>
				</div>
				<div class="clear"></div>
			</div>
			<div id="mod" class="reg_zone vpad5 hide_zone">
				<div id="container_user">
					<div id="usersnames">
						<div class="online_user">
							<p class="label">Text Color </p>
							<input type='hidden' value='<?php echo $data['pro_text_main']; ?>' name='triggerSet' id='pro_text_main' class="full_input" />
							<p class="label">Sub-text colorة</p>
							<input type='hidden' value='<?php echo $data['pro_text_sub']; ?>' name='triggerSet' id='pro_text_sub' class="full_input" />
							<p class="label">Color will lengthen profile lists</p>
							<input type='hidden' value='<?php echo $data['pro_text_menu']; ?>' name='triggerSet' id='pro_text_menu' class="full_input" />
							<div class="pad10">
								<button type="button" onclick="saveProSettings();" class="reg_button default_btn"><i class="fa fa-save"></i> Save</button>
							</div>
							<p class="label">Profile Wallpaper </p>
							<input id="pro_background" class="full_input" type="file" />
							<div class="pad10">
								<button type="button" onclick="uploadProBackground();" class="reg_button default_btn"><i id="pro_bg_icon" class="fa fa-save"></i> The Background</button>
							</div>
							<p class="label">Profile</p>
							<div data="<?php echo $data['pro_color']; ?>" class="my_pro_color vpad5 box_height">
								<?php echo proGradChoices($data['pro_color'], 4); ?>
								<div class="clear"></div>
							</div>
							<p class="label">Glow Profile</p>
							<div data="<?php echo $data['pro_shadow']; ?>" class="my_pro_shadow vpad5 box_height">
								<?php echo proShadowGradChoices($data['pro_shadow'], 4); ?>
								<div class="clear"></div>
							</div>
							<div class="pad10">
								<button type="button" onclick="delProColors();" class="reg_button delete_btn"><i class="fa fa-trash"></i> Default Profile</button>
							</div>
						</div>
					</div>
				</div>
				<div class="clear"></div>
			</div>
			<div id="mod2" class="reg_zone vpad5 hide_zone">
				<div id="container_user">
					<div id="usersnames">
						<div class="online_user">
							<div class="gift-responsive" onclick="saveNameSmile(1)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 46px; height: 46px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0px;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3312" style="position: absolute; top: 0px; left: 0px; width: 238464px; height: 46px; animation: 6s steps(72) 0s infinite normal none running sm_3312; background: url(&quot;https://gs.xat.com/s_(beat*ffb5d0*bubble*6e064*arachnid*ffb5d0*valentine*ilu)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(4)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 50px; height: 50px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0px;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3600" style="position: absolute; top: 0px; left: 0px; width: 259200px; height: 50px; animation: 6s steps(72) 0s infinite normal none running sm_3600; background: url(&quot;https://gs.xat.com/s_(cubear1*ff0000*valentine*ffffff*pigswing*holidays)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(6)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 48px; height: 48px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0px;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3456" style="position: absolute; top: 0px; left: 0px; width: 248832px; height: 48px; animation: 6s steps(72) 0s infinite normal none running sm_3456; background: url(&quot;https://gs.xat.com/s_(kwbowl*carve*ff0044*angel*none*octocute*none*none)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(7)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 34px; height: 34px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0px;"><span data-animation="6s steps(72) 0s infinite normal none running sm_2448" style="position: absolute; top: 0px; left: 0px; width: 176256px; height: 34px; animation: 6s steps(72) 0s infinite normal none running sm_2448; background: url(&quot;https://gs.xat.com/s_(ness*formal*none*loving)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(8)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 50px; height: 50px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0px;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3600" style="position: absolute; top: 0px; left: 0px; width: 259200px; height: 50px; animation: 6s steps(72) 0s infinite normal none running sm_3600; background: url(&quot;https://gs.xat.com/s_(sucool*c*f*lighting*ffffff*burningheart*5fb404*f*burningheart*ffffff*f*whirlfx*5fb404*w969*angel*5fb404*f)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(9)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 48px; height: 48px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0px;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3456" style="position: absolute; top: 0px; left: 0px; width: 248832px; height: 48px; animation: 6s steps(72) 0s infinite normal none running sm_3456; background: url(&quot;https://gs.xat.com/s_(cubow*cubow*d8d8d8*000001*tohypno*fan*valentine*angel)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(10)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 44px; height: 44px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0px;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3168" style="position: absolute; top: 0px; left: 0px; width: 228096px; height: 44px; animation: 6s steps(72) 0s infinite normal none running sm_3168; background: url(&quot;https://gs.xat.com/s_(pknfire*fireback*7e7e7e*energy5*000001)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(11)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 36px; height: 36px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0px;"><span data-animation="3s steps(36) 0s infinite normal none running sm_1296" style="position: absolute; top: 0px; left: 0px; width: 46656px; height: 36px; animation: 3s steps(36) 0s infinite normal none running sm_1296; background: url(&quot;https://gs.xat.com/s_(masks*ffffff*masks*d15ffe)_20&quot;) no-repeat;"></span></span></div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(12)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 34px; height: 34px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0;"><span data-animation="1.5s steps(18) 0s infinite normal none running sm_612" style="position: absolute; top: 0px; left: 0px; width: 11016px; height: 34px; animation: 1.5s steps(18) 0s infinite normal none running sm_612; background: url(&quot;https://gs.xat.com/s_(kduck)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(13)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 44px; height: 44px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3168" style="position: absolute; top: 0px; left: 0px; width: 228096px; height: 44px; animation: 6s steps(72) 0s infinite normal none running sm_3168; background: url(&quot;https://gs.xat.com/s_(cubear*accbow*f78181*fwings*8a4b08*beautifly*ffd700*valentine)_20&quot;) no-repeat;"></span></span>

									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(14)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 50px; height: 50px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3600" style="position: absolute; top: 0px; left: 0px; width: 259200px; height: 50px; animation: 6s steps(72) 0s infinite normal none running sm_3600; background: url(&quot;https://gs.xat.com/s_(whirlfx*w799*6d59ff)_20&quot;) no-repeat;"></span></span>

									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(15)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 50px; height: 50px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3600" style="position: absolute; top: 0px; left: 0px; width: 259200px; height: 50px; animation: 6s steps(72) 0s infinite normal none running sm_3600; background: url(&quot;https://gs.xat.com/s_(tickle*m*num*!bnVt4pi9*ffcfa8*desire*ffcfa8*nuclear*ffcfa8*wx12r5l2y12f0s1z50t12a0n1o3*m)_20&quot;) no-repeat;"></span></span>

									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(16)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 46px; height: 46px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3312" style="position: absolute; top: 0px; left: 0px; width: 238464px; height: 46px; animation: 6s steps(72) 0s infinite normal none running sm_3312; background: url(&quot;https://gs.xat.com/s_(butterfly*wings*0b0b0b*ffffff*klwindy*0b0b0b*valentine*kxsnowflake*uvcat*line4)_20&quot;) no-repeat;"></span></span>

									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(17)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 50px; height: 50px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3600" style="position: absolute; top: 0px; left: 0px; width: 259200px; height: 50px; animation: 6s steps(72) 0s infinite normal none running sm_3600; background: url(&quot;https://gs.xat.com/s_(smug*c*envy*ropeg*000001*)_20&quot;) no-repeat;"></span></span>

									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(18)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 40px; height: 40px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_2880" style="position: absolute; top: 0px; left: 0px; width: 207360px; height: 40px; animation: 6s steps(72) 0s infinite normal none running sm_2880; background: url(&quot;https://gs.xat.com/s_(pknfire*carve*f458f4*anime*f781f3)_20&quot;) no-repeat;"></span></span>

									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(19)">
								<div class="gift-container">
									<div style="height:60px;"><span style="transform: scale(0.7, 0.7); display: inline-block; width: 50px; height: 50px; overflow: hidden; position: relative; margin-top: 0px; margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3600" style="position: absolute; top: 0px; left: 0px; width: 3600px; height: 50px; animation: 6s steps(72) 0s infinite normal none running sm_3600; background: url(&quot;https://gs.xat.com/s_(tickle*energy6*num*!bnVt4pmx*000000*size*w7*lighting)_20&quot;) no-repeat;"></span></span>

									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(20)">
								<div class="gift-container">
									<div style="height:60px;"><span style="    transform: scale(0.8, 0.8);display: inline-block;width: 45px;height: 50px;overflow: hidden;position: relative;margin-top: 0px;margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3600" style="position: absolute; top: 0px; left: 0px; width: 3600px; height: 50px; animation: 6s steps(72) 0s infinite normal none running sm_3600; background: url(&quot;https://gs.xat.com/s_(redface*fffbff*m*sfeet*111111*shadesoff*im*111111*tiphat*111111*manga*none)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(21)">
								<div class="gift-container">
									<div style="height:60px;"><span style="    transform: scale(0.8, 0.8);display: inline-block;width: 45px;height: 50px;overflow: hidden;position: relative;margin-top: 0px;margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3456" style="position: absolute; top: 0px; left: 0px; width: 3456px; height: 48px; animation: 6s steps(72) 0s infinite normal none running sm_3456; background: url(&quot;https://gs.xat.com/s_(kwjam*none*f8d1d6*none*baf0d1*none*baf0d1*angel*40ffff)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(22)">
								<div class="gift-container">
									<div style="height:60px;"><span style="    transform: scale(0.8, 0.8);display: inline-block;width: 45px;height: 50px;overflow: hidden;position: relative;margin-top: 0px;margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3456" style="position: absolute; top: 0px; left: 0px; width: 3456px; height: 48px; animation: 6s steps(72) 0s infinite normal none running sm_3456; background: url(&quot;https://gs.xat.com/s_(gold*halo*fwings*none*angel*none*pray*fefcb4*gold)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="gift-responsive" onclick="saveNameSmile(23)">
								<div class="gift-container">
									<div style="height:60px;"><span style="    transform: scale(0.8, 0.8);display: inline-block;width: 45px;height: 50px;overflow: hidden;position: relative;margin-top: 0px;margin-left: 0;"><span data-animation="6s steps(72) 0s infinite normal none running sm_3600" style="position: absolute; top: 0px; left: 0px; width: 3600px; height: 50px; animation: 6s steps(72) 0s infinite normal none running sm_3600; background: url(&quot;https://gs.xat.com/s_(teddi*octocute*000001*halfangel*000001*jump10*polar6*angel*dfdfdf)_20&quot;) no-repeat;"></span></span>
									</div>
									<div class="gift-desc">Click to use</div>
								</div>
							</div>
							<div class="clear"></div>
							<div class="pad10">
								<button onclick="delNameSmile();" id="clear_sp_smile" class="reg_button delete_btn"><i class="fa fa-trash"></i> Delete</button>
							</div>
						</div>
					</div>
				</div>
				<div class="clear"></div>
			</div>
			<div id="mod3" class="reg_zone vpad5 hide_zone">
				<div id="container_user">
					<div id="usersnames">
						<div class="online_user">
							<div class="setting_element">
								<p class="label"><b>Animated Gif</b></p>
								<input id="gif_avatar" class="full_input" type="file" />
							</div>
							<div class="pad10">
								<button type="button" onclick="uploadAvatarGif();" class="reg_button theme_btn"><i id="avat_icon_gif" class="fa fa-camera"></i> <?php echo $lang['save']; ?></button>
							</div>
						</div>
					</div>
				</div>
				<div class="clear"></div>
			</div>
			<div id="mod4" class="reg_zone vpad5 hide_zone">
				<div id="container_user">
					<div id="usersnames">
						<div class="online_user">
							<div class="setting_element">
								<p class="label"><i style="color:#0063ff;" class="fa fa-facebook"></i> Facebook</p>
								<input value="<?php echo $data['pro_fb']; ?>" id="set_pro_fb" class="full_input" type="text" />
							</div>
							<div class="setting_element">
								<p class="label"><i style="color:#e613e6;" class="fa fa-instagram"></i> Instagram</p>
								<input value="<?php echo $data['pro_insta']; ?>" id="set_pro_insta" class="full_input" type="text" />
							</div>
							<div class="setting_element">
								<p class="label"><i style="color:#00c1ff;" class="fa fa-twitter"></i> Twitter</p>
								<input value="<?php echo $data['pro_tw']; ?>" id="set_pro_tw" class="full_input" type="text" />
							</div>
							<div class="setting_element">
								<p class="label"><i style="color:#0b9a0b;" class="fa fa-whatsapp"></i> Whatsapp</p>
								<input value="<?php echo $data['pro_wp']; ?>" id="set_pro_wp" class="full_input" type="number" />
							</div>
							<div class="setting_element">
								<p class="label"><i class="fa fa-phone error"></i> Phone</p>
								<input value="<?php echo $data['pro_phone']; ?>" id="set_pro_phone" class="full_input" type="number" />
							</div>
							<div class="pad10">
								<button type="button" onclick="saveProfileSocial();" class="reg_button theme_btn"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
							</div>
						</div>
					</div>
				</div>
				<div class="clear"></div>
			</div>
			<div id="mod5" class="reg_zone vpad5 hide_zone">
				<div id="container_user">
					<div id="usersnames">
						<div class="online_user">
							<p class="label">Personal photo</p>
							<div data="<?php echo $data['pic_shadow']; ?>" class="my_pic_shadow vpad5">
								<?php echo picBoxShadow($data['pic_shadow'], 4); ?>
								<div class="clear"></div>
							</div>
							<div class="pad10">
								<button type="button" onclick="delPicShadow();" class="reg_button delete_btn"><i class="fa fa-trash"></i> Delete the glow</button>
							</div>
						</div>
					</div>
				</div>
				<div class="clear"></div>
			</div>
			<div id="mod6" class="reg_zone vpad5 hide_zone">
				<div id="container_user">
                    <div id="usersnames">
                        <div class="online_user box_height cs-frame-gallery">
                            <?php
                            $csFrameDir = __DIR__ . '/../files/frame';
                            $csFrames = array();
                            foreach (glob($csFrameDir . '/*') ?: array() as $csFramePath) {
                                if (!is_file($csFramePath) || is_link($csFramePath)) continue;
                                $csFrameName = basename($csFramePath);
                                if (!preg_match('/\A[a-zA-Z0-9_-]{1,80}\.(?:png|webp)\z/i', $csFrameName)) continue;
                                $csFrameInfo = @getimagesize($csFramePath);
                                if (!$csFrameInfo || !in_array($csFrameInfo['mime'], array('image/png', 'image/webp'), true)) continue;
                                $csFrames[] = $csFrameName;
                            }
                            sort($csFrames, SORT_NATURAL | SORT_FLAG_CASE);
                            foreach ($csFrames as $csFrameName) {
                                $csFrameUrl = 'addons/chat_store/files/frame/' . rawurlencode($csFrameName);
                                $csFrameEsc = htmlspecialchars($csFrameName, ENT_QUOTES, 'UTF-8');
                                echo '<div class="gift-responsive" onclick="savePhotoFrame(\'' . $csFrameEsc . '\')"><div class="gift-container"><div style="height:60px"><img loading="lazy" alt="" style="height:55px;width:55px;object-fit:contain;padding:0" src="' . $csFrameUrl . '"></div><div class="gift-desc">' . $csFrameEsc . '</div></div></div>';
                            }
                            if (!$csFrames) echo '<div class="centered_element pad15">لا توجد إطارات متاحة حالياً.</div>';
                            ?>
                            <div class="clear"></div>
                            <button type="button" class="reg_button delete_btn tmargin10" onclick="deletePhotoFrame();"><i class="fa fa-trash"></i> إزالة الإطار الحالي</button>
                        </div>
                    </div>
                </div>
				</div>
				<div class="clear"></div>
			</div>
		</div>
	</div>
	<div class="clear"></div>
</div>
<script>
	$("#pro_text_main").spectrum({
		showPaletteOnly: true,
		togglePaletteOnly: true,
		allowEmpty: true,
		togglePaletteMoreText: 'more',
		togglePaletteLessText: 'less',
		showAlpha: true,
		showInput: true,
		showSelectionPalette: true,
		hideAfterPaletteSelect: true,
		showInitial: true,
		preferredFormat: "hex",
		color: '<?php echo $data['pro_text_main']; ?>',
		palette: [
			["#000", "#444", "#666", "#999", "#ccc", "#eee", "#f3f3f3", "#fff"],
			["#f00", "#f90", "#ff0", "#0f0", "#0ff", "#00f", "#90f", "#f0f"],
			["#f4cccc", "#fce5cd", "#fff2cc", "#d9ead3", "#d0e0e3", "#cfe2f3", "#d9d2e9", "#ead1dc"],
			["#ea9999", "#f9cb9c", "#ffe599", "#b6d7a8", "#a2c4c9", "#9fc5e8", "#b4a7d6", "#d5a6bd"],
			["#e06666", "#f6b26b", "#ffd966", "#93c47d", "#76a5af", "#6fa8dc", "#8e7cc3", "#c27ba0"],
			["#c00", "#e69138", "#f1c232", "#6aa84f", "#45818e", "#3d85c6", "#674ea7", "#a64d79"],
			["#900", "#b45f06", "#bf9000", "#38761d", "#134f5c", "#0b5394", "#351c75", "#741b47"],
			["#600", "#783f04", "#7f6000", "#274e13", "#0c343d", "#073763", "#20124d", "#4c1130"]
		]
	});

	// Show the original input to demonstrate the value changing when calling `set`
	$("#pro_text_main").show();
</script>
<script>
	$("#pro_text_sub").spectrum({
		showPaletteOnly: true,
		togglePaletteOnly: true,
		allowEmpty: true,
		togglePaletteMoreText: 'more',
		togglePaletteLessText: 'less',
		showAlpha: true,
		showInput: true,
		showSelectionPalette: true,
		hideAfterPaletteSelect: true,
		showInitial: true,
		preferredFormat: "hex",
		color: '<?php echo $data['pro_text_sub']; ?>',
		palette: [
			["#000", "#444", "#666", "#999", "#ccc", "#eee", "#f3f3f3", "#fff"],
			["#f00", "#f90", "#ff0", "#0f0", "#0ff", "#00f", "#90f", "#f0f"],
			["#f4cccc", "#fce5cd", "#fff2cc", "#d9ead3", "#d0e0e3", "#cfe2f3", "#d9d2e9", "#ead1dc"],
			["#ea9999", "#f9cb9c", "#ffe599", "#b6d7a8", "#a2c4c9", "#9fc5e8", "#b4a7d6", "#d5a6bd"],
			["#e06666", "#f6b26b", "#ffd966", "#93c47d", "#76a5af", "#6fa8dc", "#8e7cc3", "#c27ba0"],
			["#c00", "#e69138", "#f1c232", "#6aa84f", "#45818e", "#3d85c6", "#674ea7", "#a64d79"],
			["#900", "#b45f06", "#bf9000", "#38761d", "#134f5c", "#0b5394", "#351c75", "#741b47"],
			["#600", "#783f04", "#7f6000", "#274e13", "#0c343d", "#073763", "#20124d", "#4c1130"]
		]
	});

	// Show the original input to demonstrate the value changing when calling `set`
	$("#pro_text_sub").show();
</script>
<script>
	$("#pro_text_menu").spectrum({
		showPaletteOnly: true,
		togglePaletteOnly: true,
		allowEmpty: true,
		togglePaletteMoreText: 'more',
		togglePaletteLessText: 'less',
		showAlpha: true,
		showInput: true,
		showSelectionPalette: true,
		hideAfterPaletteSelect: true,
		showInitial: true,
		preferredFormat: "hex",
		color: '<?php echo $data['pro_text_menu']; ?>',
		palette: [
			["#000", "#444", "#666", "#999", "#ccc", "#eee", "#f3f3f3", "#fff"],
			["#f00", "#f90", "#ff0", "#0f0", "#0ff", "#00f", "#90f", "#f0f"],
			["#f4cccc", "#fce5cd", "#fff2cc", "#d9ead3", "#d0e0e3", "#cfe2f3", "#d9d2e9", "#ead1dc"],
			["#ea9999", "#f9cb9c", "#ffe599", "#b6d7a8", "#a2c4c9", "#9fc5e8", "#b4a7d6", "#d5a6bd"],
			["#e06666", "#f6b26b", "#ffd966", "#93c47d", "#76a5af", "#6fa8dc", "#8e7cc3", "#c27ba0"],
			["#c00", "#e69138", "#f1c232", "#6aa84f", "#45818e", "#3d85c6", "#674ea7", "#a64d79"],
			["#900", "#b45f06", "#bf9000", "#38761d", "#134f5c", "#0b5394", "#351c75", "#741b47"],
			["#600", "#783f04", "#7f6000", "#274e13", "#0c343d", "#073763", "#20124d", "#4c1130"]
		]
	});

	// Show the original input to demonstrate the value changing when calling `set`
	$("#pro_text_menu").show();
</script>