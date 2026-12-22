<?php
require(__DIR__ . '/../config_session.php');

$canMemberOpts = boomAllow(1);
$curPrivate    = (int) ($data['user_private'] ?? 1);
$curCall       = (int) ($data['user_call'] ?? 1);
$curFriend     = (int) ($data['ufriend'] ?? 1);
$curBubble     = (int) ($data['user_bubble'] ?? 1);
$curMusic      = (int) ($data['pmusic'] ?? 1);

$sndChat       = soundStatus(1);
$sndPrivate    = soundStatus(2);
$sndNotify     = soundStatus(3);
$sndName       = soundStatus(4);
$sndCall       = soundStatus(5);

$curAshare     = (int) ($data['ashare'] ?? 1);
$curSshare     = (int) ($data['sshare'] ?? 1);
$curLshare     = (int) ($data['lshare'] ?? 1);
$curFshare     = (int) ($data['fshare'] ?? 1);
$curGshare     = (int) ($data['gshare'] ?? 1);

$segOptions = $canMemberOpts
	? [
		1 => 'الجميع',
		3 => 'الأعضاء',
		2 => 'الأصدقاء',
		0 => 'لا أحد',
	]
	: [
		1 => 'الجميع',
		0 => 'لا أحد',
	];

start();
?>
<style>
.cr_pref_wrap {
	direction: rtl;
	text-align: right;
	background: #f3f4f8;
	margin: -15px;
	padding: 0 0 18px 0;
	border-radius: 16px;
	font-family: inherit;
	color: #1e293b;
}
.cr_pref_header {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding: 14px 16px;
	background: #ffffff;
	border-bottom: 1px solid #eceef4;
	border-radius: 16px 16px 0 0;
	position: sticky;
	top: 0;
	z-index: 5;
}
.cr_pref_title {
	font-size: 18px;
	font-weight: 800;
	color: #111827;
	margin: 0;
	line-height: 1.3;
}
.cr_pref_close {
	width: 34px;
	height: 34px;
	border-radius: 50%;
	border: none;
	background: #f1f3f8;
	color: #475569;
	font-size: 14px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	cursor: pointer;
	flex-shrink: 0;
	transition: background 0.15s ease, color 0.15s ease;
}
.cr_pref_close:hover {
	background: #e2e8f0;
	color: #111827;
}
.cr_pref_body {
	padding: 12px 14px 6px 14px;
	max-height: 74vh;
	overflow-y: auto;
	-webkit-overflow-scrolling: touch;
}
.cr_pref_sec_title {
	font-size: 13px;
	font-weight: 700;
	color: #64748b;
	margin: 14px 6px 8px 6px;
}
.cr_pref_sec_title:first-child {
	margin-top: 2px;
}
.cr_pref_card {
	background: #ffffff;
	border-radius: 16px;
	box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
	border: 1px solid #eef0f6;
	overflow: hidden;
}
.cr_pref_row {
	padding: 13px 14px;
	border-bottom: 1px solid #f1f3f8;
}
.cr_pref_row:last-child {
	border-bottom: none;
}
.cr_pref_row_flex {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
}
.cr_pref_info {
	display: flex;
	align-items: center;
	gap: 12px;
	min-width: 0;
	flex: 1;
}
.cr_pref_ico {
	width: 38px;
	height: 38px;
	border-radius: 12px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	color: #ffffff;
	font-size: 16px;
	flex-shrink: 0;
}
.cr_ico_orange { background: #f59e0b; }
.cr_ico_green  { background: #22c55e; }
.cr_ico_sky    { background: #38bdf8; }
.cr_ico_purple { background: #7c3aed; }
.cr_ico_red    { background: #ef4444; }
.cr_ico_blue   { background: #3b82f6; }
.cr_ico_indigo { background: #6366f1; }
.cr_ico_cyan   { background: #0ea5e9; }

.cr_pref_text {
	min-width: 0;
	flex: 1;
}
.cr_pref_label {
	font-size: 14px;
	font-weight: 700;
	color: #111827;
	line-height: 1.35;
}
.cr_pref_sub {
	font-size: 11.5px;
	color: #8b95a5;
	margin-top: 2px;
	line-height: 1.35;
}

/* Segmented pills */
.cr_seg_group {
	display: flex;
	align-items: center;
	gap: 4px;
	background: #f1f3f8;
	padding: 4px;
	border-radius: 12px;
	margin-top: 11px;
}
.cr_seg_btn {
	flex: 1;
	border: none;
	background: transparent;
	color: #475569;
	font-size: 12.5px;
	font-weight: 700;
	padding: 8px 6px;
	border-radius: 9px;
	cursor: pointer;
	transition: all 0.18s ease;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	gap: 4px;
	font-family: inherit;
	white-space: nowrap;
}
.cr_seg_btn:hover {
	color: #1e293b;
}
.cr_seg_btn .cr_seg_chk {
	display: none;
	font-size: 11px;
}
.cr_seg_btn.is_active {
	background: linear-gradient(135deg, #7c3aed, #6d28d9);
	color: #ffffff;
	box-shadow: 0 3px 10px rgba(124, 58, 237, 0.28);
}
.cr_seg_btn.is_active .cr_seg_chk {
	display: inline-block;
}

/* Modern Toggle Switch */
.cr_switch {
	position: relative;
	display: inline-block;
	width: 46px !important;
	height: 26px !important;
	flex-shrink: 0;
	cursor: pointer;
	box-sizing: border-box !important;
	margin: 0 !important;
	padding: 0 !important;
}
.cr_switch input {
	opacity: 0;
	width: 0;
	height: 0;
	position: absolute;
}
.cr_switch_slider {
	position: absolute;
	inset: 0;
	background: #d5d9e2;
	border-radius: 999px;
	transition: background 0.2s ease;
	box-sizing: border-box !important;
	overflow: hidden;
}
.cr_switch_slider::before {
	content: "";
	position: absolute;
	width: 20px !important;
	height: 20px !important;
	left: 3px !important;
	right: auto !important;
	top: 3px !important;
	margin: 0 !important;
	background: #ffffff;
	border-radius: 50%;
	box-shadow: 0 2px 5px rgba(15, 23, 42, 0.18);
	transition: transform 0.2s ease;
	transform: translateX(0);
}
.cr_switch input:checked + .cr_switch_slider {
	background: linear-gradient(135deg, #7c3aed, #6d28d9);
}
.cr_switch input:checked + .cr_switch_slider::before {
	transform: translateX(20px) !important;
}

.cr_pref_saving {
	opacity: 0.65;
	pointer-events: none;
}

/* Dark Mode */
body.cr_dark .cr_pref_wrap {
	background: #14161f;
	color: #e2e8f0;
}
body.cr_dark .cr_pref_header {
	background: #1b1e2b;
	border-bottom-color: #2a2f42;
}
body.cr_dark .cr_pref_title {
	color: #f8fafc;
}
body.cr_dark .cr_pref_close {
	background: #262b3d;
	color: #cbd5e1;
}
body.cr_dark .cr_pref_close:hover {
	background: #33394f;
	color: #ffffff;
}
body.cr_dark .cr_pref_sec_title {
	color: #94a3b8;
}
body.cr_dark .cr_pref_card {
	background: #1d2030;
	border-color: #2a2f42;
	box-shadow: 0 4px 14px rgba(0, 0, 0, 0.28);
}
body.cr_dark .cr_pref_row {
	border-bottom-color: #262b3d;
}
body.cr_dark .cr_pref_label {
	color: #f1f5f9;
}
body.cr_dark .cr_pref_sub {
	color: #94a3b8;
}
body.cr_dark .cr_seg_group {
	background: #14161f;
}
body.cr_dark .cr_seg_btn {
	color: #94a3b8;
}
body.cr_dark .cr_seg_btn:hover {
	color: #e2e8f0;
}
body.cr_dark .cr_seg_btn.is_active {
	color: #ffffff;
}
body.cr_dark .cr_switch_slider {
	background: #33394f;
}
</style>

<div id="cr_pref_modal" class="cr_pref_wrap">
	<div class="cr_pref_header">
		<h3 class="cr_pref_title">التفضيلات والخصوصية</h3>
		<button type="button" class="cr_pref_close" onclick="hideModal();" aria-label="إغلاق"><i class="fa-solid fa-times"></i></button>
	</div>

	<div class="cr_pref_body">
		<!-- Section 1: التواصل معي -->
		<div class="cr_pref_sec_title">التواصل معي</div>
		<div class="cr_pref_card">
			<div class="cr_pref_row">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_orange"><i class="fa fa-envelope"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">من يمكنه مراسلتي على الخاص</div>
						<div class="cr_pref_sub">اختر من يستطيع إرسال رسائل خاصة إليك</div>
					</div>
				</div>
				<div class="cr_seg_group" data-field="user_private">
					<?php foreach ($segOptions as $val => $label) { ?>
					<button type="button" class="cr_seg_btn <?php echo ($curPrivate === $val) ? 'is_active' : ''; ?>" data-val="<?php echo $val; ?>">
						<i class="fa fa-check cr_seg_chk"></i>
						<span><?php echo $label; ?></span>
					</button>
					<?php } ?>
				</div>
			</div>

			<div class="cr_pref_row">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_green"><i class="fa fa-phone"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">من يمكنه الاتصال بي</div>
						<div class="cr_pref_sub">اختر من يستطيع الاتصال بك</div>
					</div>
				</div>
				<div class="cr_seg_group" data-field="user_call">
					<?php foreach ($segOptions as $val => $label) { ?>
					<button type="button" class="cr_seg_btn <?php echo ($curCall === $val) ? 'is_active' : ''; ?>" data-val="<?php echo $val; ?>">
						<i class="fa fa-check cr_seg_chk"></i>
						<span><?php echo $label; ?></span>
					</button>
					<?php } ?>
				</div>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_sky"><i class="fa fa-user-plus"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">السماح باستقبال طلبات الصداقة</div>
						<div class="cr_pref_sub">عند الإيقاف لن تصلك طلبات صداقة</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_pref_toggle" data-field="ufriend" <?php echo $curFriend ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>
		</div>

		<!-- Section 2: الدردشة -->
		<div class="cr_pref_sec_title">الدردشة</div>
		<div class="cr_pref_card">
			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_purple"><i class="fa fa-paint-brush"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">ألوان نص الأعضاء في الدردشة</div>
						<div class="cr_pref_sub">عرض الرسائل بالألوان التي اختارها كل عضو</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_pref_toggle" data-field="user_bubble" <?php echo $curBubble ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_red"><i class="fa fa-music"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">تشغيل الموسيقى تلقائياً</div>
						<div class="cr_pref_sub">تشغيل موسيقى الملف الشخصي عند فتحه</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_pref_toggle" data-field="pmusic" <?php echo $curMusic ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>
		</div>

		<!-- Section 3: الأصوات -->
		<div class="cr_pref_sec_title">الأصوات</div>
		<div class="cr_pref_card" id="cr_sound_group">
			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_purple"><i class="fa fa-comments"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">تشغيل صوت الرسائل العامة</div>
						<div class="cr_pref_sub">تنبيه عند وصول رسالة في العام</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_sound_toggle" data-sound="sound_chat" <?php echo $sndChat ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_orange"><i class="fa fa-envelope"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">تشغيل صوت الرسائل الخاصة</div>
						<div class="cr_pref_sub">تنبيه عند وصول رسالة خاصة</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_sound_toggle" data-sound="sound_private" <?php echo $sndPrivate ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_red"><i class="fa fa-bell"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">تشغيل صوت الإشعارات</div>
						<div class="cr_pref_sub">تنبيه عند وصول إشعار جديد</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_sound_toggle" data-sound="sound_notify" <?php echo $sndNotify ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_blue"><i class="fa fa-at"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">تشغيل صوت الضغط على الاسم</div>
						<div class="cr_pref_sub">تنبيه عندما يذكر أحد اسمك</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_sound_toggle" data-sound="sound_name" <?php echo $sndName ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_green"><i class="fa fa-phone"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">تشغيل أصوات المكالمات</div>
						<div class="cr_pref_sub">رنين المكالمات وأصوات الاتصال</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_sound_toggle" data-sound="sound_call" <?php echo $sndCall ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>
		</div>

		<!-- Section 4: ما يظهر للآخرين في ملفي -->
		<div class="cr_pref_sec_title">ما يظهر للآخرين في ملفي</div>
		<div class="cr_pref_card">
			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_orange"><i class="fa fa-birthday-cake"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">إظهار العمر وتاريخ الميلاد</div>
						<div class="cr_pref_sub">عرضهما للآخرين في ملفك الشخصي</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_pref_toggle" data-field="ashare" <?php echo $curAshare ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_indigo"><i class="fa fa-venus-mars"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">إظهار الجنس</div>
						<div class="cr_pref_sub">عرض جنسك في ملفك الشخصي</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_pref_toggle" data-field="sshare" <?php echo $curSshare ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_blue"><i class="fa fa-map-marker"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">إظهار الموقع الجغرافي</div>
						<div class="cr_pref_sub">عرض دولتك في ملفك الشخصي</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_pref_toggle" data-field="lshare" <?php echo $curLshare ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_cyan"><i class="fa fa-users"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">إظهار قائمة أصدقائي</div>
						<div class="cr_pref_sub">السماح للآخرين بمشاهدة أصدقائك</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_pref_toggle" data-field="fshare" <?php echo $curFshare ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>

			<div class="cr_pref_row cr_pref_row_flex">
				<div class="cr_pref_info">
					<span class="cr_pref_ico cr_ico_red"><i class="fa fa-gift"></i></span>
					<div class="cr_pref_text">
						<div class="cr_pref_label">إظهار قائمة الهدايا</div>
						<div class="cr_pref_sub">السماح للآخرين بمشاهدة هداياك</div>
					</div>
				</div>
				<label class="cr_switch">
					<input type="checkbox" class="cr_pref_toggle" data-field="gshare" <?php echo $curGshare ? 'checked' : ''; ?>>
					<span class="cr_switch_slider"></span>
				</label>
			</div>
		</div>
	</div>
</div>

<script>
(function(){
	var $wrap = $('#cr_pref_modal');

	function crSavePref(payload, onError) {
		payload.token = (typeof utk !== 'undefined' && utk) ? utk : (window.utk || '');
		$.ajax({
			url: 'system/action/cr_preferences.php',
			type: 'POST',
			dataType: 'json',
			data: payload,
			success: function(res) {
				if (res && res.code == 1) {
					if (typeof res.sound !== 'undefined') {
						if (typeof uSound !== 'undefined') {
							uSound = res.sound;
						}
						window.uSound = res.sound;
					}
				} else if (typeof onError === 'function') {
					onError();
				}
			},
			error: function() {
				if (typeof onError === 'function') {
					onError();
				}
			}
		});
	}

	// Segmented pill buttons
	$wrap.on('click', '.cr_seg_btn', function() {
		var $btn = $(this);
		if ($btn.hasClass('is_active')) return;
		var $group = $btn.closest('.cr_seg_group');
		var field = $group.data('field');
		var val = $btn.data('val');
		var $prev = $group.find('.cr_seg_btn.is_active');

		$group.find('.cr_seg_btn').removeClass('is_active');
		$btn.addClass('is_active');

		var payload = {};
		payload[field] = val;
		crSavePref(payload, function() {
			$group.find('.cr_seg_btn').removeClass('is_active');
			$prev.addClass('is_active');
		});
	});

	// Standard preference & privacy toggles
	$wrap.on('change', '.cr_pref_toggle', function() {
		var $inp = $(this);
		var field = $inp.data('field');
		var val = $inp.is(':checked') ? 1 : 0;
		var payload = {};
		payload[field] = val;

		crSavePref(payload, function() {
			$inp.prop('checked', !val);
		});
	});

	// Sound toggles (send full 5-flag state so user_sound stays 100% in sync)
	$wrap.on('change', '.cr_sound_toggle', function() {
		var $inp = $(this);
		var checked = $inp.is(':checked');
		var payload = { sound_update: 1 };
		$wrap.find('.cr_sound_toggle').each(function() {
			payload[$(this).data('sound')] = $(this).is(':checked') ? 1 : 0;
		});

		crSavePref(payload, function() {
			$inp.prop('checked', !checked);
		});
	});
})();
</script>
<?php
echo boomModal(clean(), 460);
?>
