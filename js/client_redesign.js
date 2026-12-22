/* ==========================================================================
   CodyChat 11 — Client Redesign Interactive Helpers
   ========================================================================== */

(function () {
	'use strict';

	// 1. Theme Mode (light | dark | system)
	window.crApplyTheme = function (mode, save) {
		mode = mode || localStorage.getItem('cr_theme_mode') || 'light';
		if (save) {
			localStorage.setItem('cr_theme_mode', mode);
		}
		var isDark = false;
		if (mode === 'dark') {
			isDark = true;
		} else if (mode === 'system') {
			isDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
		}
		document.body.classList.toggle('cr_dark', isDark);

		// Update picker cards in My Profile drawer
		document.querySelectorAll('.cr_theme_pick').forEach(function (el) {
			el.classList.toggle('is_selected', el.getAttribute('data-mode') === mode);
		});

		// Update bottom nav dark toggle label/icon
		var darkBtn = document.getElementById('cr_bnav_dark');
		if (darkBtn) {
			var ic = darkBtn.querySelector('i');
			var sp = darkBtn.querySelector('span');
			if (ic) ic.className = isDark ? 'fa-solid fa-sun' : 'fa-regular fa-moon';
			if (sp) sp.textContent = isDark ? 'فاتح' : 'داكن';
		}
	};

	window.crToggleDarkQuick = function () {
		var isDark = document.body.classList.contains('cr_dark');
		window.crApplyTheme(isDark ? 'light' : 'dark', true);
	};

	// 2. Public Chat Layout Mode (basic = الأساسي | modern = المطور)
	window.crSetChatStyle = function (style, save) {
		style = style || localStorage.getItem('cr_chat_style') || 'basic';
		if (save) {
			localStorage.setItem('cr_chat_style', style);
		}
		document.body.classList.toggle('cr_chat_modern', style === 'modern');
		document.querySelectorAll('.cr_style_pick').forEach(function (el) {
			el.classList.toggle('is_selected', el.getAttribute('data-style') === style);
		});
	};

	// 3. Drawers (My Profile Drawer; Side Menu uses native #chat_left_menu)
	window.crCloseDrawers = function () {
		var bd = document.getElementById('cr_drawer_backdrop');
		var pd = document.getElementById('cr_profile_drawer');
		if (bd) bd.classList.remove('is_open');
		if (pd) pd.classList.remove('is_open');
	};

	window.crOpenSideDrawer = function () {
		window.crCloseDrawers();
		if (typeof showMenu === 'function') {
			showMenu('chat_left_menu');
		}
	};

	window.crOpenProfileDrawer = function () {
		var pd = document.getElementById('cr_profile_drawer');
		if (pd && pd.classList.contains('is_open')) {
			window.crCloseDrawers();
			return;
		}
		window.crCloseDrawers();
		var bd = document.getElementById('cr_drawer_backdrop');
		if (bd) bd.classList.add('is_open');
		if (pd) pd.classList.add('is_open');
	};

	// 4. Collapsible Accordions inside Profile Drawer
	window.crToggleAccordion = function (targetId, headerEl) {
		var body = document.getElementById(targetId);
		if (!body) return;
		var isHidden = body.style.display === 'none';
		body.style.display = isHidden ? '' : 'none';
		if (headerEl) {
			var chev = headerEl.querySelector('.cr_mrow_chev i');
			if (chev) {
				chev.className = isHidden ? 'fa-solid fa-chevron-up' : 'fa-solid fa-chevron-down';
			}
		}
	};

	// 5. Copy User ID in Profile Drawer
	window.crCopyId = function (idText) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(String(idText)).catch(function () {});
		}
		var el = document.getElementById('cr_id_copied');
		if (el) {
			el.style.opacity = '1';
			setTimeout(function () { el.style.opacity = '0'; }, 1200);
		}
	};

	// 6. Live Network Ping (ms)
	window.crMeasurePing = function () {
		var out = document.getElementById('cr_ping_val');
		if (!out) return;
		var start = performance.now();
		fetch('index.php?ping=' + Date.now(), { method: 'HEAD', cache: 'no-store' })
			.then(function () {
				var ms = Math.max(1, Math.round(performance.now() - start));
				out.textContent = ms + ' ms';
			})
			.catch(function () {
				out.textContent = '—';
			});
	};

	// 7. Silent click-to-insert username from Join Card into chat input (#content)
	// Requirement (Screenshot 005417): no toast, no alert, directly inserted into #content
	window.crInsertJoinName = function (name) {
		var input = document.getElementById('content');
		if (!input || !name) return;
		var cur = input.value || '';
		var sep = cur.length > 0 && !/\s$/.test(cur) ? ' ' : '';
		input.value = cur + sep + name + ' ';
		input.focus();
	};

	// 8. Bottom Navigation Active State & Actions
	window.crSetBottomActive = function (el) {
		document.querySelectorAll('.cr_bnav_item').forEach(function (item) {
			item.classList.remove('cr_active');
		});
		if (el) el.classList.add('cr_active');
	};

	window.crRefreshChat = function () {
		if (typeof chatReload === 'function') {
			chatReload();
		} else {
			location.reload();
		}
	};

	// 10. Search Panel Gender Segmented Control Helper
	window.crSetSearchGender = function (val, btn) {
		var sel = document.getElementById('usearch_type');
		if (sel) {
			sel.value = String(val);
			if (window.jQuery) {
				window.jQuery(sel).trigger('change');
			}
		}
		document.querySelectorAll('.cr_gseg_btn').forEach(function (b) {
			b.classList.remove('is_active');
		});
		if (btn) btn.classList.add('is_active');
	};

	// 11. Inline Wall Comment Submit
	window.crSubmitInlineWallComment = function (postId, inputId) {
		var inp = document.getElementById(inputId);
		if (!inp) return;
		var text = (inp.value || '').trim();
		if (!text) return;
		if (!window.jQuery) return;
		window.jQuery.post('system/action/action_wall.php', {
			token: window.utk || '',
			content: text,
			id: postId,
			reply_to_wall: 1
		}, function () {
			inp.value = '';
			var cnt = document.getElementById('repcount' + postId);
			if (cnt) {
				var n = parseInt(cnt.textContent, 10) || 0;
				cnt.textContent = String(n + 1);
			}
		});
	};

	var CR_SLIDE_MENUS = [
		'chat_left_menu',
		'game_menu',
		'app_menu',
		'tool_menu',
		'store_menu',
		'leaderboard_menu',
		'help_menu'
	];

	function crIsSlideMenu(id) {
		return CR_SLIDE_MENUS.indexOf(id) !== -1;
	}

	window.crCloseSlideMenus = function (exceptId) {
		CR_SLIDE_MENUS.forEach(function (mid) {
			if (mid !== exceptId) {
				var el = document.getElementById(mid);
				if (el) el.classList.remove('cr_slide_open');
			}
		});
	};

	function crWrapNativeMenus() {
		if (typeof window.showMenu === 'function' && !window.showMenu._crWrapped) {
			var origShowMenu = window.showMenu;
			window.showMenu = function (id) {
				if (crIsSlideMenu(id)) {
					if (typeof window.vidaudOff === 'function') window.vidaudOff();
					var el = document.getElementById(id);
					if (!el) return;
					var wasOpen = el.classList.contains('cr_slide_open');
					window.crCloseSlideMenus(wasOpen ? null : id);
					if (window.jQuery) {
						window.jQuery('.sysmenu').each(function () {
							var sid = this.id;
							if (!crIsSlideMenu(sid)) {
								window.jQuery(this).hide();
							}
						});
					}
					if (!wasOpen) {
						el.classList.add('cr_slide_open');
						var fc = el.querySelector('.float_content');
						if (fc) fc.scrollTop = 0;
						if (typeof window.selectIt === 'function') window.selectIt();
					}
					return;
				}
				window.crCloseSlideMenus(null);
				return origShowMenu.apply(this, arguments);
			};
			window.showMenu._crWrapped = true;
		}

		if (typeof window.hideMenu === 'function' && !window.hideMenu._crWrapped) {
			var origHideMenu = window.hideMenu;
			window.hideMenu = function (id) {
				if (crIsSlideMenu(id)) {
					var el = document.getElementById(id);
					if (el) el.classList.remove('cr_slide_open');
					return;
				}
				return origHideMenu.apply(this, arguments);
			};
			window.hideMenu._crWrapped = true;
		}

		if (typeof window.hideAllMenu === 'function' && !window.hideAllMenu._crWrapped) {
			var origHideAllMenu = window.hideAllMenu;
			window.hideAllMenu = function () {
				window.crCloseSlideMenus(null);
				return origHideAllMenu.apply(this, arguments);
			};
			window.hideAllMenu._crWrapped = true;
		}
	}

	// Initialize on DOM ready
	document.addEventListener('DOMContentLoaded', function () {
		window.crApplyTheme(null, false);
		window.crSetChatStyle(null, false);
		crWrapNativeMenus();
		var burger = document.getElementById('head_burger');
		if (burger) {
			burger.addEventListener('click', function (e) {
				e.stopPropagation();
				crWrapNativeMenus();
				window.crCloseDrawers();
				if (typeof window.showMenu === 'function') {
					window.showMenu('chat_left_menu');
				}
			});
		}
	});
	window.addEventListener('load', crWrapNativeMenus);
})();
