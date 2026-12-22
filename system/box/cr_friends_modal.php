<?php
require(__DIR__ . '/../config_session.php');

$uid = (int) $data['user_id'];

// Format Arabic last-seen timestamp (e.g. "آخر ظهور 17/12 - 2:40 ص")
function crFormatLastSeen($ts) {
	$ts = (int) $ts;
	if ($ts <= 0) {
		return '';
	}
	$dayMonth = date('d/m', $ts);
	$hour12   = date('g:i', $ts);
	$ampm     = (date('A', $ts) === 'AM') ? 'ص' : 'م';
	return 'آخر ظهور ' . $dayMonth . ' - ' . $hour12 . ' ' . $ampm;
}

// Fetch confirmed friends (hunter = user_id AND fstatus = 3)
$friends = [];
$fQuery = $mysqli->query("
	SELECT u.user_id, u.user_name, u.user_tumb, u.user_color, u.user_font, u.last_action, u.user_rank, u.user_status, u.user_bot
	FROM boom_friends f
	INNER JOIN boom_users u ON u.user_id = f.target
	WHERE f.hunter = '$uid' AND f.fstatus = 3
	ORDER BY u.last_action DESC, u.user_name ASC
");
if ($fQuery && $fQuery->num_rows > 0) {
	while ($row = $fQuery->fetch_assoc()) {
		$friends[] = $row;
	}
}

// Fetch ignored users (ignorer = user_id)
$ignored = [];
$iQuery = $mysqli->query("
	SELECT u.user_id, u.user_name, u.user_tumb, u.user_color, u.user_font, u.last_action, u.user_rank, u.user_status, u.user_bot
	FROM boom_ignore i
	INNER JOIN boom_users u ON u.user_id = i.ignored
	WHERE i.ignorer = '$uid'
	ORDER BY u.user_name ASC
");
if ($iQuery && $iQuery->num_rows > 0) {
	while ($row = $iQuery->fetch_assoc()) {
		$ignored[] = $row;
	}
}

$friendsCount = count($friends);
$ignoredCount = count($ignored);
$onlineCutoff = getDelay();

start();
?>
<style>
.cr_fr_wrap {
	direction: rtl;
	text-align: right;
	background: #f3f4f8;
	margin: -15px;
	padding: 0 0 18px 0;
	border-radius: 16px;
	font-family: inherit;
	color: #1e293b;
}
.cr_fr_header {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding: 16px 18px 14px 52px;
	background: #ffffff;
	border-bottom: 1px solid #eceef4;
	border-radius: 16px 16px 0 0;
}
.cr_fr_title {
	font-size: 18px;
	font-weight: 800;
	color: #111827;
	margin: 0;
	line-height: 1.3;
}
.cr_fr_body {
	padding: 14px;
}

/* Top 2 selectable card tabs */
.cr_fr_tabs {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 10px;
	margin-bottom: 14px;
}
.cr_fr_tab_card {
	display: flex;
	align-items: center;
	justify-content: flex-start;
	gap: 12px;
	background: #ffffff;
	border: 2px solid transparent;
	border-radius: 16px;
	padding: 12px 14px;
	cursor: pointer;
	box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
	transition: all 0.18s ease;
	font-family: inherit;
	text-align: right;
}
.cr_fr_tab_card:hover {
	border-color: #d8b4fe;
}
.cr_fr_tab_card.is_active {
	border-color: #7c3aed;
	box-shadow: 0 4px 14px rgba(124, 58, 237, 0.14);
}
.cr_fr_tab_ico {
	width: 42px;
	height: 42px;
	border-radius: 13px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	color: #ffffff;
	font-size: 18px;
	flex-shrink: 0;
}
.cr_fr_tab_ico.ico_friends {
	background: linear-gradient(135deg, #8b5cf6, #6d28d9);
}
.cr_fr_tab_ico.ico_ignore {
	background: #64748b;
}
.cr_fr_tab_meta {
	display: flex;
	flex-direction: column;
	min-width: 0;
}
.cr_fr_tab_count {
	font-size: 18px;
	font-weight: 800;
	color: #111827;
	line-height: 1.15;
}
.cr_fr_tab_label {
	font-size: 12.5px;
	font-weight: 600;
	color: #64748b;
	margin-top: 2px;
}

/* List card */
.cr_fr_panel {
	display: none;
}
.cr_fr_panel.is_active {
	display: block;
}
.cr_fr_list_card {
	background: #ffffff;
	border-radius: 16px;
	box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
	border: 1px solid #eef0f6;
	overflow: hidden;
	max-height: 56vh;
	overflow-y: auto;
	-webkit-overflow-scrolling: touch;
}
.cr_fr_row {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
	padding: 12px 14px;
	border-bottom: 1px solid #f1f3f8;
	transition: background 0.15s ease;
}
.cr_fr_row:last-child {
	border-bottom: none;
}
.cr_fr_row:hover {
	background: #fafafe;
}
.cr_fr_user {
	display: flex;
	align-items: center;
	gap: 11px;
	min-width: 0;
	flex: 1;
	cursor: pointer;
}
.cr_fr_avatar_wrap {
	position: relative;
	width: 46px;
	height: 46px;
	flex-shrink: 0;
}
.cr_fr_avatar {
	width: 46px;
	height: 46px;
	border-radius: 50%;
	object-fit: cover;
	border: 2px solid #e2e8f0;
	display: block;
}
.cr_fr_online_dot {
	position: absolute;
	bottom: 1px;
	right: 1px;
	width: 11px;
	height: 11px;
	border-radius: 50%;
	background: #22c55e;
	border: 2px solid #ffffff;
}
.cr_fr_uinfo {
	min-width: 0;
	flex: 1;
}
.cr_fr_uname {
	font-size: 14.5px;
	font-weight: 700;
	line-height: 1.3;
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}
.cr_fr_usub {
	display: flex;
	align-items: center;
	gap: 5px;
	font-size: 11.5px;
	color: #8b95a5;
	margin-top: 3px;
}
.cr_fr_rank_ico {
	width: 14px;
	height: 14px;
	object-fit: contain;
	vertical-align: middle;
}

/* Action buttons */
.cr_fr_actions {
	display: flex;
	align-items: center;
	gap: 7px;
	flex-shrink: 0;
}
.cr_fr_btn {
	width: 36px;
	height: 36px;
	border-radius: 11px;
	border: none;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	cursor: pointer;
	font-size: 15px;
	transition: transform 0.15s ease, opacity 0.15s ease;
}
.cr_fr_btn:active {
	transform: scale(0.93);
}
.cr_fr_btn_priv {
	background: #f3e8ff;
	color: #7c3aed;
}
.cr_fr_btn_priv:hover {
	background: #e9d5ff;
}
.cr_fr_btn_del {
	background: #fee2e2;
	color: #ef4444;
}
.cr_fr_btn_del:hover {
	background: #fecaca;
}
.cr_fr_btn_unignore {
	height: 34px;
	padding: 0 12px;
	border-radius: 10px;
	border: none;
	background: #f3e8ff;
	color: #7c3aed;
	font-size: 12px;
	font-weight: 700;
	display: inline-flex;
	align-items: center;
	gap: 5px;
	cursor: pointer;
	font-family: inherit;
	transition: background 0.15s ease;
}
.cr_fr_btn_unignore:hover {
	background: #e9d5ff;
}

/* Empty State */
.cr_fr_empty {
	background: #ffffff;
	border-radius: 16px;
	border: 1px solid #eef0f6;
	box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
	padding: 36px 20px;
	text-align: center;
}
.cr_fr_empty_ico {
	width: 58px;
	height: 58px;
	border-radius: 16px;
	background: #f3e8ff;
	color: #7c3aed;
	font-size: 24px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	margin-bottom: 14px;
}
.cr_fr_empty_title {
	font-size: 15.5px;
	font-weight: 800;
	color: #111827;
	margin-bottom: 6px;
}
.cr_fr_empty_sub {
	font-size: 12.5px;
	color: #8b95a5;
	line-height: 1.5;
}

/* Dark Mode */
body.cr_dark .cr_fr_wrap {
	background: #14161f;
	color: #e2e8f0;
}
body.cr_dark .cr_fr_header {
	background: #1b1e2b;
	border-bottom-color: #2a2f42;
}
body.cr_dark .cr_fr_title {
	color: #f8fafc;
}
body.cr_dark .cr_fr_tab_card {
	background: #1d2030;
	box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
}
body.cr_dark .cr_fr_tab_card.is_active {
	border-color: #8b5cf6;
}
body.cr_dark .cr_fr_tab_count {
	color: #f8fafc;
}
body.cr_dark .cr_fr_tab_label {
	color: #94a3b8;
}
body.cr_dark .cr_fr_list_card,
body.cr_dark .cr_fr_empty {
	background: #1d2030;
	border-color: #2a2f42;
}
body.cr_dark .cr_fr_row {
	border-bottom-color: #262b3d;
}
body.cr_dark .cr_fr_row:hover {
	background: #23273b;
}
body.cr_dark .cr_fr_avatar {
	border-color: #33394f;
}
body.cr_dark .cr_fr_online_dot {
	border-color: #1d2030;
}
body.cr_dark .cr_fr_usub,
body.cr_dark .cr_fr_empty_sub {
	color: #94a3b8;
}
body.cr_dark .cr_fr_empty_title {
	color: #f8fafc;
}
body.cr_dark .cr_fr_btn_priv,
body.cr_dark .cr_fr_btn_unignore,
body.cr_dark .cr_fr_empty_ico {
	background: rgba(124, 58, 237, 0.18);
	color: #c4b5fd;
}
body.cr_dark .cr_fr_btn_del {
	background: rgba(239, 68, 68, 0.16);
	color: #fca5a5;
}
</style>

<div id="cr_friends_modal" class="cr_fr_wrap">
	<div class="cr_fr_header">
		<h3 class="cr_fr_title">الأصدقاء</h3>
	</div>

	<div class="cr_fr_body">
		<div class="cr_fr_tabs">
			<button type="button" class="cr_fr_tab_card is_active" data-tab="friends">
				<span class="cr_fr_tab_ico ico_friends"><i class="fa fa-users"></i></span>
				<span class="cr_fr_tab_meta">
					<span id="cr_friends_count" class="cr_fr_tab_count"><?php echo $friendsCount; ?></span>
					<span class="cr_fr_tab_label">أصدقائي</span>
				</span>
			</button>

			<button type="button" class="cr_fr_tab_card" data-tab="ignored">
				<span class="cr_fr_tab_ico ico_ignore"><i class="fa fa-eye-slash"></i></span>
				<span class="cr_fr_tab_meta">
					<span id="cr_ignore_count" class="cr_fr_tab_count"><?php echo $ignoredCount; ?></span>
					<span class="cr_fr_tab_label">المتجاهلون</span>
				</span>
			</button>
		</div>

		<!-- Tab 1: أصدقائي -->
		<div id="cr_tab_friends" class="cr_fr_panel is_active">
			<div id="cr_friends_list" class="cr_fr_list_card" style="<?php echo $friendsCount ? '' : 'display:none;'; ?>">
				<?php foreach ($friends as $f) {
					$fid      = (int) $f['user_id'];
					$fname    = htmlspecialchars($f['user_name'], ENT_QUOTES, 'UTF-8');
					$favatar  = htmlspecialchars(myAvatar($f['user_tumb']), ENT_QUOTES, 'UTF-8');
					$isOnline = ((int) $f['last_action'] >= $onlineCutoff || !empty($f['user_bot'])) && isVisible($f);
					$rIcon    = 'default_images/rank/' . rankIcon($f['user_rank']);
					$rTitle   = htmlspecialchars(rankTitle($f['user_rank']), ENT_QUOTES, 'UTF-8');
				?>
				<div id="cr_mfriend_<?php echo $fid; ?>" class="cr_fr_row">
					<div class="cr_fr_user" onclick="getProfile(<?php echo $fid; ?>);">
						<div class="cr_fr_avatar_wrap">
							<img class="cr_fr_avatar" src="<?php echo $favatar; ?>" alt="<?php echo $fname; ?>">
							<?php if ($isOnline) { ?>
							<span class="cr_fr_online_dot"></span>
							<?php } ?>
						</div>
						<div class="cr_fr_uinfo">
							<div class="cr_fr_uname <?php echo myColorFont($f); ?>"><?php echo $fname; ?></div>
							<div class="cr_fr_usub">
								<?php if ($isOnline) { ?>
									<img class="cr_fr_rank_ico" src="<?php echo $rIcon; ?>" alt="">
									<span><?php echo $rTitle; ?></span>
								<?php } else { ?>
									<span><?php echo crFormatLastSeen($f['last_action']); ?></span>
								<?php } ?>
							</div>
						</div>
					</div>
					<div class="cr_fr_actions">
						<button type="button" class="cr_fr_btn cr_fr_btn_priv gprivate" data="<?php echo $fid; ?>" value="<?php echo $fname; ?>" data-av="<?php echo $favatar; ?>" title="محادثة خاصة">
							<i class="fa fa-commenting"></i>
						</button>
						<button type="button" class="cr_fr_btn cr_fr_btn_del cr_del_friend_btn" data-target="<?php echo $fid; ?>" title="إزالة صديق">
							<i class="fa fa-user-times"></i>
						</button>
					</div>
				</div>
				<?php } ?>
			</div>

			<div id="cr_friends_empty" class="cr_fr_empty" style="<?php echo $friendsCount ? 'display:none;' : ''; ?>">
				<div class="cr_fr_empty_ico"><i class="fa fa-users"></i></div>
				<div class="cr_fr_empty_title">لا يوجد أصدقاء</div>
				<div class="cr_fr_empty_sub">يمكنك إضافة أصدقاء جدد من ملفاتهم الشخصية</div>
			</div>
		</div>

		<!-- Tab 2: المتجاهلون -->
		<div id="cr_tab_ignored" class="cr_fr_panel">
			<div id="cr_ignore_list" class="cr_fr_list_card" style="<?php echo $ignoredCount ? '' : 'display:none;'; ?>">
				<?php foreach ($ignored as $ig) {
					$iid     = (int) $ig['user_id'];
					$iname   = htmlspecialchars($ig['user_name'], ENT_QUOTES, 'UTF-8');
					$iavatar = htmlspecialchars(myAvatar($ig['user_tumb']), ENT_QUOTES, 'UTF-8');
					$rIcon   = 'default_images/rank/' . rankIcon($ig['user_rank']);
					$rTitle  = htmlspecialchars(rankTitle($ig['user_rank']), ENT_QUOTES, 'UTF-8');
				?>
				<div id="cr_mignore_<?php echo $iid; ?>" class="cr_fr_row">
					<div class="cr_fr_user" onclick="getProfile(<?php echo $iid; ?>);">
						<div class="cr_fr_avatar_wrap">
							<img class="cr_fr_avatar" src="<?php echo $iavatar; ?>" alt="<?php echo $iname; ?>">
						</div>
						<div class="cr_fr_uinfo">
							<div class="cr_fr_uname <?php echo myColorFont($ig); ?>"><?php echo $iname; ?></div>
							<div class="cr_fr_usub">
								<img class="cr_fr_rank_ico" src="<?php echo $rIcon; ?>" alt="">
								<span><?php echo $rTitle; ?></span>
							</div>
						</div>
					</div>
					<div class="cr_fr_actions">
						<button type="button" class="cr_fr_btn_unignore cr_unignore_btn" data-target="<?php echo $iid; ?>">
							<i class="fa fa-eye"></i>
							<span>إلغاء التجاهل</span>
						</button>
					</div>
				</div>
				<?php } ?>
			</div>

			<div id="cr_ignore_empty" class="cr_fr_empty" style="<?php echo $ignoredCount ? 'display:none;' : ''; ?>">
				<div class="cr_fr_empty_ico"><i class="fa fa-eye-slash"></i></div>
				<div class="cr_fr_empty_title">لا يوجد متجاهلون</div>
				<div class="cr_fr_empty_sub">من تتجاهله من الملف الشخصي أو المحادثة يظهر هنا</div>
			</div>
		</div>
	</div>
</div>

<script>
(function(){
	var $modal = $('#cr_friends_modal');

	// Switch tabs
	$modal.on('click', '.cr_fr_tab_card', function() {
		var tab = $(this).data('tab');
		$modal.find('.cr_fr_tab_card').removeClass('is_active');
		$(this).addClass('is_active');
		$modal.find('.cr_fr_panel').removeClass('is_active');
		$('#cr_tab_' + tab).addClass('is_active');
	});

	// Remove friend (reuses CodyChat's native action_friend.php)
	$modal.on('click', '.cr_del_friend_btn', function() {
		var $btn = $(this);
		if ($btn.prop('disabled')) return;
		var target = $btn.data('target');
		$btn.prop('disabled', true);

		$.post('system/action/action_friend.php', {
			acu_del_friend: 1,
			target: target,
			token: (typeof utk !== 'undefined' && utk) ? utk : (window.utk || '')
		}, function() {
			$('#cr_mfriend_' + target).slideUp(180, function() {
				$(this).remove();
				var rem = $('#cr_friends_list .cr_fr_row').length;
				$('#cr_friends_count').text(rem);
				if (rem === 0) {
					$('#cr_friends_list').hide();
					$('#cr_friends_empty').fadeIn(150);
				}
			});
		}).fail(function() {
			$btn.prop('disabled', false);
		});
	});

	// Unignore user (reuses CodyChat's native action_member.php)
	$modal.on('click', '.cr_unignore_btn', function() {
		var $btn = $(this);
		if ($btn.prop('disabled')) return;
		var target = $btn.data('target');
		$btn.prop('disabled', true);

		$.post('system/action/action_member.php', {
			acu_unignore: 1,
			target: target,
			token: (typeof utk !== 'undefined' && utk) ? utk : (window.utk || '')
		}, function() {
			$('#cr_mignore_' + target).slideUp(180, function() {
				$(this).remove();
				var rem = $('#cr_ignore_list .cr_fr_row').length;
				$('#cr_ignore_count').text(rem);
				if (rem === 0) {
					$('#cr_ignore_list').hide();
					$('#cr_ignore_empty').fadeIn(150);
				}
			});
		}).fail(function() {
			$btn.prop('disabled', false);
		});
	});
})();
</script>
<?php
echo boomModal(clean(), 460);
?>
