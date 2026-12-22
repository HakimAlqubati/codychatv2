
<?php
// Keep store services dormant after uninstall; reactivation is an explicit admin action.
$csStoreLifecycleActive = false;
if (isset($mysqli) && defined('BOOM_PATH')) {
    require_once BOOM_PATH . '/addons/chat_store/system/integrated_lib.php';
    csStoreEnsureSchema();
    csStoreEnsureExtensionSchema();
    $csStoreLifecycleActive = csStoreGetMeta('store_lifecycle', 'installed') === 'installed' && csStoreGetMeta('store_enabled', '1') === '1';
}
// Keep an online member's VIP expiry synchronized only while the store is active.
if ($csStoreLifecycleActive && isset($data, $mysqli) && is_array($data) && !empty($data['user_id']) && function_exists('isMember') && isMember($data) && (!function_exists('isBot') || !isBot($data)) && defined('BOOM_PATH')) {
    $vipTable = $mysqli->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='boom_vip_memberships'");
    if ($vipTable && $vipTable->num_rows > 0) {
        require_once BOOM_PATH . '/addons/chat_store/modules/vip/system/addons_function.php';
        vipMembershipCleanUser((int)$data['user_id']);
    }
}
?>
<style>
	@keyframes csGiftBackInDown {from{opacity:0;transform:translate3d(0,-35px,0) scale(.96)}to{opacity:1;transform:translate3d(0,0,0) scale(1)}}
	.animate__animated.animate__backInDown {animation:csGiftBackInDown .75s both;}
	.gift_msg {
		background: #fdf9ee;
		color: #080703;
		padding: 1px 10px;
		border-radius: 10px 0 10px 10px;
		box-shadow: 0px 1px 5px #bfbfbfa6;
		border: 1px dashed #00ccff;
		margin-top: 5px;
	}

	.gift_bg {
		/* Permalink - use to edit and share this gradient: https://colorzilla.com/gradient-editor/#e9f6fd+0,d3eefb+100;Blue+3D+%233 */
		background: rgb(233, 246, 253);
		/* Old browsers */
		background: -moz-linear-gradient(top, rgba(233, 246, 253, 1) 0%, rgba(211, 238, 251, 1) 100%);
		/* FF3.6-15 */
		background: -webkit-linear-gradient(top, rgba(233, 246, 253, 1) 0%, rgba(211, 238, 251, 1) 100%);
		/* Chrome10-25,Safari5.1-6 */
		background: linear-gradient(to bottom, rgba(233, 246, 253, 1) 0%, rgba(211, 238, 251, 1) 100%);
		/* W3C, IE10+, FF16+, Chrome26+, Opera12+, Safari7+ */
		filter: progid:DXImageTransform.Microsoft.gradient(startColorstr='#e9f6fd', endColorstr='#d3eefb', GradientType=0);
		/* IE6-9 */
		border: 1px dashed #a8c9d2;
		border-radius: 25px;
		box-shadow: 0 6px 10px #d2d2d2cc;

	}

	.gift_bg .username {
		color: black;
	}
</style>
<?php $bbfv = boomFileVersion(); if ($csStoreLifecycleActive && boomAllow($addons['addons_access'])) {
    require_once __DIR__ . '/../system/integrated_lib.php';
    csStoreEnsureSchema();
    $csStoreTitle = csStoreGetMeta('store_title', 'متجر الخدمات');
    $csStoreMenuAnchor = csStoreGetMeta('sidebar_anchor', 'id:news_menu');
    $csStoreMenuPosition = csStoreGetMeta('sidebar_position', 'before');
?>
	<script data-cfasync="false" type="text/javascript">
		$(document).ready(function() {
			appLeftMenu('shopping-basket', <?php echo json_encode($csStoreTitle, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG); ?>, 'showChatStore();');
			function csPlaceStoreMenu(){
				var root=$('#left_main_content'), selector='.lmenu_item';
				var own=root.children(selector).filter(function(){return (this.getAttribute('onclick')||'').indexOf('showChatStore')!==-1;}).first();
				if(!own.length){var compactRoot=$('#left_menu_content'),compactOwn=compactRoot.children('.left_menu_item').filter(function(){return (this.getAttribute('onclick')||'').indexOf('showChatStore')!==-1;}).first();if(compactOwn.length){root=compactRoot;selector='.left_menu_item';own=compactOwn;}}
				if(!own.length)return;
				own.attr('data-cs-store-menu','1');
				var anchorSpec=<?php echo json_encode($csStoreMenuAnchor, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG); ?>;
				var position=<?php echo json_encode($csStoreMenuPosition); ?>;
				if(anchorSpec==='top'){root.prepend(own);return;}
				var parts=anchorSpec.split(':'), kind=parts.shift(), value=parts.join(':');
				var target=root.children(selector).not(own).filter(function(){var el=this;if(kind==='id')return el.id===value;if(kind==='title')return (el.getAttribute('title')||'')===value;var text=$(el).find('.fmenu_text').first().text()||el.getAttribute('title')||$(el).text();return $.trim(text)===value;}).first();
				if(!target.length){target=root.children(selector).not(own).filter(function(){var el=this, t=el.getAttribute('title')||$(el).find('.fmenu_text').first().text()||$(el).text();return /الأخبار|news/i.test(t);}).first();}
				if(!target.length)target=root.children(selector).not(own).first();
				if(target.length){if(position==='after')own.insertAfter(target);else own.insertBefore(target);}else root.prepend(own);
			}
			csPlaceStoreMenu();setTimeout(csPlaceStoreMenu,150);setTimeout(csPlaceStoreMenu,650);setTimeout(csPlaceStoreMenu,1500);setTimeout(csPlaceStoreMenu,3000);

			showChatStore = function() {
				$.post('addons/chat_store/system/sw_chat_store.php', {
					token: utk,
				}, function(response) {
					if (response == 0) {
						callSaved(system.error, 3);
					} else {
						overModal(response);
					}
				});
			}
			buyStoreMemberVip = function() {
				$.post('addons/chat_store/system/action_store.php', {
					buy_vip_store: 1,
					token: utk,
				}, function(response) {
					if (response == 1) {
						callSaved('Successfully purchased membership ', 1);
						location.reload();
					} else if (response == 2) {
						callSaved('coins are enough to buy ', 3);
					} else if (response == 3) {
						callSaved('Your current membership is higher than this', 3);
					} else if (response == 4) {
						callSaved('You have to register first', 3);
					} else if (response == 5) {
						callSaved('Less than required to buy', 3);
					} else if (response == 7) {
						callSaved('So buy a rank you already own', 3);
					} else {
						callSaved(system.error, 3);
					}
				});
			}
			buyStoreMemberMod = function() {
				$.post('addons/chat_store/system/action_store.php', {
					buy_mod_store: 1,
					token: utk,
				}, function(response) {
					if (response == 1) {
						callSaved('Membership successfully completed', 1);
						location.reload();
					} else if (response == 2) {
						callSaved('Coins Not Enough to buy', 3);
					} else if (response == 3) {
						callSaved('Your current membership is higher than this', 3);
					} else if (response == 4) {
						callSaved('You have to register first', 3);
					} else if (response == 5) {
						callSaved('Less than required to buy', 3);
					} else if (response == 7) {
						callSaved('So buy a rank you already own', 3);
					} else {
						callSaved(system.error, 3);
					}
				});
			}
			buyStoreMemberAdm = function() {
				$.post('addons/chat_store/system/action_store.php', {
					buy_adm_store: 1,
					token: utk,
				}, function(response) {
					if (response == 1) {
						callSaved('With the membership completed successfully', 1);
						location.reload();
					} else if (response == 2) {
						callSaved('Coins Not Enough to buy', 3);
					} else if (response == 3) {
						callSaved('Your current membership is higher than this', 3);
					} else if (response == 4) {
						callSaved('You have to register first', 3);
					} else if (response == 5) {
						callSaved('Less than required to buy', 3);
					} else if (response == 7) {
						callSaved('So buy a rank you already own', 3);
					} else {
						callSaved(system.error, 3);
					}
				});
			}
			buyStorePrem7 = function() {
				$.post('addons/chat_store/system/action_store.php', {
					buy_prem7_store: 1,
					token: utk,
				}, function(response) {
					if (response == 1) {
						callSaved('With the membership completed successfully', 1);
						location.reload();
					} else if (response == 2) {
						callSaved('Coins Not Enough to buy', 3);
					} else if (response == 3) {
						callSaved('Your current membership is higher than this', 3);
					} else if (response == 4) {
						callSaved('You have to register first', 3);
					} else if (response == 5) {
						callSaved('Less than required to buy', 3);
					} else if (response == 6) {
						callSaved('This is really a Premium membership', 3);
					} else {
						callSaved(system.error, 3);
					}
				});
			}
			buyStorePrem15 = function() {
				$.post('addons/chat_store/system/action_store.php', {
					buy_prem15_store: 1,
					token: utk,
				}, function(response) {
					if (response == 1) {
						callSaved('With  the membership completed successfully', 1);
						location.reload();
					} else if (response == 2) {
						callSaved('Coins Not Enough to buy', 3);
					} else if (response == 3) {
						callSaved('Your current membership is higher than this', 3);
					} else if (response == 4) {
						callSaved('You have to register first', 3);
					} else if (response == 5) {
						callSaved('Less than required to buy', 3);
					} else if (response == 6) {
						callSaved('This  is really a Premium membership', 3);
					} else {
						callSaved(system.error, 3);
					}
				});
			}
			buyStorePrem30 = function() {
				$.post('addons/chat_store/system/action_store.php', {
					buy_prem30_store: 1,
					token: utk,
				}, function(response) {
					if (response == 1) {
						callSaved('the membership completed successfully', 1);
						location.reload();
					} else if (response == 2) {
						callSaved('Coins Not Enough to buy', 3);
					} else if (response == 3) {
						callSaved('Your current membership is higher than this', 3);
					} else if (response == 4) {
						callSaved('You have to register first', 3);
					} else if (response == 5) {
						callSaved('Less than required to buy', 3);
					} else if (response == 6) {
						callSaved('This is really a Premium membership', 3);
					} else {
						callSaved(system.error, 3);
					}
				});
			}
		});
	</script>
<?php } ?>
<script data-cfasync="false" src="addons/chat_store/files/vendor/spectrum.js<?php echo $bbfv; ?>"></script>
<script data-cfasync="false" type="text/javascript">
	$(document).ready(function() {
		boomAddCss('addons/chat_store/files/store.css');
		boomAddCss('addons/chat_store/files/vendor/spectrum.css');
		<?php if (!empty($data['user_prim']) && (int)$data['user_prim'] > 0) { ?>
			$("<div onclick='showPrimOptions();' class='head_option'><i class='fa fa-cogs'></i><p style='font-size: 11px;'> Prem. </p></div>").insertBefore("#get_private");
		<?php } ?>
		$("<div onclick='showTopLevels();' class='chat_footer_item'><i class='i_btm fa fa-diamond'></i></div>").insertBefore("#dpriv");
		$("<div onclick='showTopCoins();' class='chat_footer_item'><i class='i_btm fa fa-btc'></i></div>").insertBefore("#dpriv");
$(document).on('click', '.pro_choice', function() {
			var curColor = $(this).attr('data');
			if ($('.my_pro_color').attr('data') == curColor) {
				$('.bccheck').remove();
				$('.my_pro_color').attr('data', '');
				saveProColor('user');
			} else {
				$('.bccheck').remove();
				$(this).append('<i class="bccheck fa fa-check"></i>');
				$('.my_pro_color').attr('data', curColor);
				saveProColor(curColor);
			}
		});
		$(document).on('click', '.pro_shadow', function() {
			var curColor = $(this).attr('data');
			if ($('.my_pro_shadow').attr('data') == curColor) {
				$('.bccheck').remove();
				$('.my_pro_shadow').attr('data', '');
				saveProShadow('user');
			} else {
				$('.bccheck').remove();
				$(this).append('<i class="bccheck fa fa-check"></i>');
				$('.my_pro_shadow').attr('data', curColor);
				saveProShadow(curColor);
			}
		});
		$(document).on('click', '.pic_shadow', function() {
			var curColor = $(this).attr('data');
			if ($('.my_pic_shadow').attr('data') == curColor) {
				$('.bccheck').remove();
				$('.my_pic_shadow').attr('data', '');
				savePicShadow('user');
			} else {
				$('.bccheck').remove();
				$(this).append('<i class="bccheck fa fa-check"></i>');
				$('.my_pic_shadow').attr('data', curColor);
				savePicShadow(curColor);
			}
		});

		showTopLevels = function() {
			$.post('addons/chat_store/system/show_top_levels.php', { 
				token: utk,
			}, function(response) {
				showModal(response, 500);
			});
		}
		showTopCoins = function() {
			$.post('addons/chat_store/system/show_top_coins.php', {
				token: utk,
			}, function(response) {
				showModal(response, 500);
			});
		}
		// Premium features
		saveNameColors = function() {
			$.post('addons/chat_store/system/action_features.php', {
				my_username_color: $('.user_color').attr('data'),
				token: utk,
			}, function(response) {
				if (response == 1) {
					callSaved(system.saved, 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		saveFancySystem = function() {
			$.post('addons/chat_store/system/action_features.php', {
				set_fancy_name: $('#set_fancy_name').val(),
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save decoration settings', 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		delFancySystem = function() {
			$.post('addons/chat_store/system/action_features.php', {
				delete_fancy_system: 1,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save decoration settings', 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		var waitAvatarSong = 0;
		uploadProfileSong = function() {
			var file_data = $("#pro_song").prop("files")[0];
			if ($("#pro_song").val() === "") {
				callSaved('You choose a song first', 3);
			} else {
				if (waitAvatarSong == 0) {
					waitAvatarSong = 1;
					uploadIcon('avat_icon_song', 1);
					var form_data = new FormData();
					form_data.append("file", file_data)
					form_data.append("token", utk)
					$.ajax({
						url: "addons/chat_store/system/action_song.php",
						dataType: 'json',
						cache: false,
						contentType: false,
						processData: false,
						data: form_data,
						type: 'post',
						success: function(response) {
							if (response == 1) {
								callSaved('Be downloading this file', 3);
							} else if (response == 5) {
								callSaved('Song Updated', 1);
							} else {
								callSaved('Loading Error', 3);
							}
							uploadIcon('avat_icon_song', 2);
							waitAvatarSong = 0;
						},
						error: function() {
							callSaved('Loading error', 3);
							uploadIcon('avat_icon_song', 2);
							waitAvatarSong = 0;
						}
					})
				} else {
					return false;
				}
			}
		}
		delProfileSong = function() {
			$.post('addons/chat_store/system/action_features.php', {
				delete_profile_song: 1,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		saveNameWings = function(wing1, wing2) {
			$.post('addons/chat_store/system/action_features.php', {
				set_wing1: wing1,
				set_wing2: wing2,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
					userReload(1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		delNameWings = function() {
			$.post('addons/chat_store/system/action_features.php', {
				delete_name_wings: 1,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		saveProColor = function(newColor) {
			$.post('addons/chat_store/system/action_features.php', {
				my_newpro_color: newColor,
				token: utk,
			}, function(response) {
				callSaved('Save settings', 1)
			});
		}
		saveProShadow = function(newColor) {
			$.post('addons/chat_store/system/action_features.php', {
				my_newpro_shadow: newColor,
				token: utk,
			}, function(response) {
				callSaved('Save settings', 1)
			});
		}
		saveProSettings = function() {
			$.post('addons/chat_store/system/action_features.php', {
				pro_main_color: $('#pro_text_main').val(),
				pro_sub_color: $('#pro_text_sub').val(),
				pro_menu_color: $('#pro_text_menu').val(),
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		delProColors = function() {
			$.post('addons/chat_store/system/action_features.php', {
				delete_profile_colors: 1,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		var waitProBackground = 0;
		uploadProBackground = function() {
			var file_data = $("#pro_background").prop("files")[0];
			if ($("#pro_background").val() === "") {
				callSaved(system.noFile, 3);
			} else {
				if (waitProBackground == 0) {
					waitProBackground = 1;
					uploadIcon('pro_bg_icon', 1);
					var form_data = new FormData();
					form_data.append("file", file_data)
					form_data.append("token", utk)
					$.ajax({
						url: "addons/chat_store/system/profile_background.php",
						dataType: 'json',
						cache: false,
						contentType: false,
						processData: false,
						data: form_data,
						type: 'post',
						success: function(response) {
							if (response == 1) {
								callSaved(system.wrongFile, 3);
							} else if (response == 5) {
								callSaved(system.saved, 1);
							} else {
								callSaved(system.error, 3);
							}
							uploadIcon('pro_bg_icon', 2);
							waitProBackground = 0;
						},
						error: function() {
							callSaved(system.error, 3);
							uploadIcon('pro_bg_icon', 2);
							waitProBackground = 0;
						}
					})
				} else {
					return false;
				}
			}
		}
		saveNameSmile = function(smile) {
			$.post('addons/chat_store/system/action_features.php', {
				set_name_smile: smile,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
					userReload(1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		delNameSmile = function() {
			$.post('addons/chat_store/system/action_features.php', {
				delete_name_smile: 1,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		var waitAvatarGif = 0;
		uploadAvatarGif = function() {
			var file_data = $("#gif_avatar").prop("files")[0];
			if ($("#gif_avatar").val() === "") {
				callSaved(system.noFile, 3);
			} else {
				if (waitAvatarGif == 0) {
					waitAvatarGif = 1;
					uploadIcon('avat_icon_gif', 1);
					var form_data = new FormData();
					form_data.append("file", file_data)
					form_data.append("token", utk)
					$.ajax({
						url: "addons/chat_store/system/profile_gif.php",
						dataType: 'json',
						cache: false,
						contentType: false,
						processData: false,
						data: form_data,
						type: 'post',
						success: function(response) {
							if (response == 1) {
								callSaved(system.wrongFile, 3);
							} else if (response == 5) {
								callSaved(system.saved, 1);
							} else {
								callSaved(system.error, 3);
							}
							uploadIcon('avat_icon_gif', 2);
							waitAvatarGif = 0;
						},
						error: function() {
							callSaved(system.error, 3);
							uploadIcon('avat_icon_gif', 2);
							waitAvatarGif = 0;
						}
					})
				} else {
					return false;
				}
			}
		}
		saveProfileSocial = function() {
			$.post('addons/chat_store/system/action_features.php', {
				set_pro_fb: $('#set_pro_fb').val(),
				set_pro_insta: $('#set_pro_insta').val(),
				set_pro_tw: $('#set_pro_tw').val(),
				set_pro_wp: $('#set_pro_wp').val(),
				set_pro_phone: $('#set_pro_phone').val(),
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		savePicShadow = function(newColor) {
			$.post('addons/chat_store/system/action_features.php', {
				my_newpic_color: newColor,
				token: utk,
			}, function(response) {
				hideOver();
			});
		}
		delPicShadow = function() {
			$.post('addons/chat_store/system/action_features.php', {
				delete_pic_shadow: 1,
				token: utk,
			}, function(response) {
				hideOver();
			});
		}
		savePhotoFrame = function(frame) {
			$.post('addons/chat_store/system/action_features.php', {
				set_photo_frame: frame,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
					userReload(1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		delPhotoFrame = function() {
			$.post('addons/chat_store/system/action_features.php', {
				delete_photo_frame: 1,
				token: utk,
			}, function(response) {
				hideOver();
			});
		}
		saveNameFlare = function(flare) {
			$.post('addons/chat_store/system/action_features.php', {
				set_name_flare: flare,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved('Save settings', 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}

		// End Premium Features ========================================>
		// ----------------------->
		// =============================================================

		// show premium options
		showPrimOptions = function(u) {
			$.post('addons/chat_store/system/prim_options.php', {
				target: u,
				token: utk,
			}, function(response) {
				if (response == 0) {
					callSaved(system.error, 3);
				} else {
					overModal(response);
				}
			});
		}
		// upgrade user to premium
		upgradeToPremium = function(u) {
			$.post('addons/chat_store/system/admin_upgrade_premium.php', {
				target: u,
				token: utk,
			}, function(response) {
				if (response == 0) {
					callSaved(system.error, 3);
				} else {
					overModal(response);
				}
			});
		}
		upgradeUserPremium = function(target) {
			$.post('addons/chat_store/system/action.php', {
				premium_plan: $('#upgrade_premium_user').val(),
				premium_target: target,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved(system.saved, 1);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		// Developer Mode
		saveDeveloperSetting = function(id) {
			$.post('addons/chat_store/system/action.php', {
				setdev_coins: $('#dev_usercoins').val(),
				setdev_level: $('#dev_userlevel').val(),
				setdev_target: id,
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved(system.saved, 1);
				}
			});
		}
		premiumClean = function() {
			$.post('addons/chat_store/system/premium_clean.php', {
				clean_premium: 1,
				token: utk,
			}, function(response) {});
		}
		membersClean = function() {
			$.post('addons/chat_store/system/members_clean.php', {
				clean_members: 1,
				token: utk,
			}, function(response) {});
		}
		// show coins trans
		showCoinsTrans = function(source) {
			var target = $(source).attr('data');
			$.post('addons/chat_store/system/coins_trans.php', {
				target: target,
				token: utk,
			}, function(response) {
				showModal(response);
				closeTrigger();
			});
		}
		sendMyCoins = function() {
			$.post('addons/chat_store/system/action.php', {
				send_coins: $('#send_my_coins').val(),
				target: $('#target').val(),
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved(system.saved, 1);
				} else if (response == 2) {
					callSaved(system.error, 3);
				} else {
					callSaved(system.error, 3);
				}
			});
		}
		takeMyCoins = function() {
			$.post('addons/chat_store/system/action.php', {
				take_coins: $('#take_my_coins').val(),
				target: $('#target').val(),
				token: utk
			}, function(response) {
				if (response == 1) {
					callSaved(system.saved, 1);
				} else if (response == 2) {
					callSaved(system.error, 3);
				} else {
					callSaved(system.error, 3);
				}
			});
		}

	});
	$(document).ready(function() {
		$(document).on('click', '.ch_logs .copy_gift_code', function() {
			var copyGift = $(this).attr('data');
			emoticon('content', copyGift);
		});
		$(document).on('click', '.post_content .copy_gift_code', function() {
			var copyGift = $(this).attr('data');
			emoticon('content', copyGift);
		});
		$(document).on('click', '.name_choices, .choice', function() {
			var curColor = $(this).attr('data');
			if ($('.user_color').attr('data') == curColor) {
				$('.bccheck').remove();
				$('.user_color').attr('data', 'user');
				saveNameColors();
			} else {
				$('.bccheck').remove();
				$(this).append('<i class="fa fa-check bccheck"></i>');
				$('.user_color').attr('data', curColor);
				saveNameColors();
			}
			userReload(1);
		});
		cleanPremium = setInterval(premiumClean, 1200000);
		premiumClean();
		cleanMembers = setInterval(membersClean, 1200000);
		membersClean();
		$(".avstaff").append("<div data='' onclick='showCoinsTrans(this)' class='avset avitem rcoins'><span class='list_icon'><i class='fa fa-btc error'></i></span>Coins</div>");
		$(".avother").append("<div data='' onclick='showCoinsTrans(this)' class='avset avitem rcoins'><span class='list_icon'><i class='fa fa-btc error'></i></span>Coins</div>");
		$(".avroomstaff").append("<div data='' onclick='showCoinsTrans(this)' class='avset avitem rcoins'><span class='list_icon'><i class='fa fa-btc error'></i></span>Coins</div>");
	});
</script>

<?php
$csBadgeSettings = array('size' => 22, 'font_size' => 11, 'x' => -7, 'y' => 0);
$csBadgeFile = __DIR__ . '/level_badge_settings.json';
if (is_file($csBadgeFile) && !is_link($csBadgeFile)) {
    $csBadgeRead = json_decode((string)@file_get_contents($csBadgeFile), true);
    if (is_array($csBadgeRead)) $csBadgeSettings = array_merge($csBadgeSettings, array_intersect_key($csBadgeRead, $csBadgeSettings));
}
$csBadgeSettings['size'] = max(16, min(38, (int)$csBadgeSettings['size']));
$csBadgeSettings['font_size'] = max(9, min(19, (int)$csBadgeSettings['font_size']));
$csBadgeSettings['x'] = max(-28, min(28, (int)$csBadgeSettings['x']));
$csBadgeSettings['y'] = max(-28, min(28, (int)$csBadgeSettings['y']));
$csFrameLayout = array('size'=>132,'x'=>50,'y'=>50);
$csFrameLayoutFile = __DIR__ . '/frame_layout_settings.json';
if (is_file($csFrameLayoutFile) && !is_link($csFrameLayoutFile)) { $csFrameRead=json_decode((string)@file_get_contents($csFrameLayoutFile),true); if(is_array($csFrameRead)) $csFrameLayout=array_merge($csFrameLayout,array_intersect_key($csFrameRead,$csFrameLayout)); }
$csFrameLayout['size']=max(100,min(190,(int)$csFrameLayout['size']));
$csFrameLayout['x']=max(0,min(100,(int)$csFrameLayout['x']));
$csFrameLayout['y']=max(0,min(100,(int)$csFrameLayout['y']));
?>
<style id="cs-public-avatar-enhancements">
.chat_avatar,.user_item_avatar,.profile_avatar{position:relative;}
.chat_avatar .cs-photo-frame,.user_item_avatar .cs-photo-frame,.profile_avatar .cs-photo-frame{position:absolute;left:<?php echo $csFrameLayout['x']; ?>%;top:<?php echo $csFrameLayout['y']; ?>%;width:<?php echo $csFrameLayout['size']; ?>%;height:<?php echo $csFrameLayout['size']; ?>%;max-width:none;display:block;object-fit:contain;transform:translate(-50%,-50%);pointer-events:none!important;user-select:none;-webkit-user-select:none;-webkit-user-drag:none;-webkit-touch-callout:none;z-index:35;}
.chat_avatar .cs-level-badge{position:absolute;left:<?php echo $csBadgeSettings['x']; ?>px;top:calc(50% + <?php echo $csBadgeSettings['y']; ?>px);transform:translate(0,-50%);width:<?php echo $csBadgeSettings['size']; ?>px;height:<?php echo $csBadgeSettings['size']; ?>px;display:flex;align-items:center;justify-content:center;border-radius:50%;font-size:<?php echo $csBadgeSettings['font_size']; ?>px;font-weight:700;line-height:1;white-space:nowrap;z-index:40;pointer-events:none;}
.chat_avatar .cavatar,.user_item_avatar .avav,.profile_avatar .avatar_spin{position:relative;z-index:1;}
.cs-photo-frame{user-select:none!important;-webkit-user-select:none!important;-webkit-touch-callout:none!important;}
</style>
<script data-cfasync="false">
(function($){
    if (!$ || window.csPublicAvatarEnhancementsLoaded) return;
    window.csPublicAvatarEnhancementsLoaded = true;
    var pending = [], scheduled = false, requested = {}, frameMap = {};
    var frameBase = 'addons/chat_store/files/frame/';
    function targetsForId(id){
        var safe=String(id).replace(/[^0-9]/g,'');
        if(!safe)return $();
        return $('.chat_avatar[data-id="'+safe+'"],.user_item[data-id="'+safe+'"]').map(function(){
            if($(this).hasClass('user_item')) return $(this).find('> .user_item_avatar').get(0);
            return this;
        }).get().concat($('.profile_avatar[data-id="'+safe+'"],.profile_avatar[data-user="'+safe+'"]').get());
    }
    function ensureBadge(node){
        var $node=$(node), id=$node.attr('data-id');
        if(!id) id=$node.closest('.user_item[data-id]').attr('data-id');
        if (!$node.hasClass('chat_avatar') || $node.find('> .cs-level-badge').length) return;
        var level=$node.attr('data-level');
        if (level === undefined || level === null || level === '') return;
        var numeric=parseInt(level,10);
        if (isNaN(numeric)) return;
        $('<span class="cs-level-badge lite_olay" aria-hidden="true"></span>').text(numeric).appendTo($node);
    }
    function applyFrame(id, frameData){
        var name=(frameData&&typeof frameData==='object')?String(frameData.frame||''):String(frameData||'');
        var locations=(frameData&&typeof frameData==='object'&&frameData.locations)?frameData.locations:null;
        if (!/^(?:(vip|standard):)?[a-zA-Z0-9_-]{1,80}\.(png|webp)$/i.test(name)) return;
        frameMap[String(id)]={frame:name,locations:locations};
        targetsForId(id).forEach(function(node){
            var $avatar=$(node);if(!$avatar.length)return;
            var location=$avatar.closest('.user_item').length?'online_list':($avatar.closest('.profile_avatar').length?'profile':'public_chat');
            if(locations && locations[location]===false){$avatar.children('.cs-photo-frame').remove();return;}
            if($avatar.children('.cs-photo-frame').length)return;
            var parts=name.match(/^(vip|standard):(.+)$/i);var src=parts?frameBase+parts[1].toLowerCase()+'/'+encodeURIComponent(parts[2]):frameBase+encodeURIComponent(name);
            $('<img class="cs-photo-frame" alt="" aria-hidden="true" draggable="false">').attr('src',src).appendTo($avatar);
        });
    }
    function queueFrame(id){
        id=String(id||'').replace(/[^0-9]/g,'');if(!id)return;
        if(frameMap[id]){applyFrame(id,frameMap[id]);return;}
        if(requested[id])return;
        requested[id]=true;pending.push(id);
        if(!scheduled){scheduled=true;window.setTimeout(flushFrames,40);}
    }
    function flushFrames(){
        scheduled=false;
        var ids=pending.splice(0,80);
        if (!ids.length) return;
        $.post('addons/chat_store/system/frame_data.php',{ids:ids.join(','),token:window.utk},function(data){
            if (!data || typeof data !== 'object') return;
            Object.keys(data).forEach(function(id){applyFrame(id,data[id]);});
        },'json').fail(function(){ids.forEach(function(id){delete requested[id];});});
    }
    function scan(root){
        var $root=$(root || document), found=$root.find('.chat_avatar[data-id],.user_item[data-id],.profile_avatar[data-id],.profile_avatar[data-user]');
        if($root.is('.chat_avatar[data-id],.user_item[data-id],.profile_avatar[data-id],.profile_avatar[data-user]'))found=found.add($root);
        found.each(function(){
            var $el=$(this),id=String($el.attr('data-id')||$el.attr('data-user')||'').replace(/[^0-9]/g,'');
            if($el.hasClass('user_item')){
                id=String($el.attr('data-id')||'').replace(/[^0-9]/g,'');
                var $av=$el.children('.user_item_avatar');if($av.length&&frameMap[id])applyFrame(id,frameMap[id]);
            }else if($el.hasClass('profile_avatar')){
                if(frameMap[id])applyFrame(id,frameMap[id]);
            }else{
                ensureBadge(this);if(frameMap[id])applyFrame(id,frameMap[id]);
            }
            queueFrame(id);
        });
    }
    $(document).on('contextmenu', '#csIntegratedStore img,.cs-feature-grid img,.cs-frame-admin-grid img,.frame_div img,.cs-photo-frame', function(e){ e.preventDefault(); return false; });
    $(document).on('dragstart', '#csIntegratedStore img,.cs-feature-grid img,.cs-frame-admin-grid img,.frame_div img,.cs-photo-frame', function(e){ e.preventDefault(); return false; });
    $(document).on('selectstart', '#csIntegratedStore img,.cs-photo-frame', function(e){ e.preventDefault(); return false; });
    $(function(){
        scan(document.body || document);
        if (window.MutationObserver && document.body){
            var observer=new MutationObserver(function(records){
                records.forEach(function(record){Array.prototype.forEach.call(record.addedNodes||[],function(node){if(node.nodeType===1)scan(node);});});
            });
            observer.observe(document.body,{childList:true,subtree:true});
        }
    });
})(window.jQuery);
</script>

<?php require_once __DIR__ . '/../system/integrated_render.php'; ?>

<script data-cfasync="false" src="addons/chat_store/files/aps_store_gold_embedded.js"></script>
