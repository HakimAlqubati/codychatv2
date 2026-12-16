<?php
require(__DIR__ . '/../config_session.php');
start();
?>
<div id="ev_search_container" class="boom_keep cr_search_wrap">
	<div class="cr_search_input_box">
		<i class="fa-solid fa-magnifying-glass" style="color:var(--cr-text-muted);"></i>
		<input id="usearch_input" name="evolve_users" class="evolve_users" value="" type="text" placeholder="ابحث باسم العضو..." autocomplete="off" />
	</div>

	<div class="cr_gender_seg">
		<button type="button" class="cr_gseg_btn is_active" onclick="crSetSearchGender(1, this);">
			<i class="fa-solid fa-users"></i><span>الكل</span>
		</button>
		<button type="button" class="cr_gseg_btn" onclick="crSetSearchGender(2, this);">
			<i class="fa-solid fa-venus" style="color:#db2777;"></i><span>إناث</span>
		</button>
		<button type="button" class="cr_gseg_btn" onclick="crSetSearchGender(3, this);">
			<i class="fa-solid fa-mars" style="color:#0284c7;"></i><span>ذكور</span>
		</button>
	</div>

	<select id="usearch_type" style="display:none;">
		<option value="1" selected><?php echo $lang['all']; ?></option>
		<option value="2"><?php echo $lang['female']; ?></option>
		<option value="3"><?php echo $lang['male']; ?></option>
		<option value="4"><?php echo $lang['staff']; ?></option>
	</select>

	<div class="cr_menu_card" style="margin-bottom:12px;">
		<div class="cr_menu_row" style="cursor:default;">
			<span class="cr_mrow_ic ic_orange"><i class="fa-solid fa-arrow-down-wide-short"></i></span>
			<span class="cr_mrow_title">ترتيب النتائج</span>
			<select id="usearch_order" style="border:none;background:transparent;color:var(--cr-text-muted);font-weight:700;font-size:12.5px;outline:none;">
				<option value="0">ترتيب عشوائي</option>
				<option value="1">الأحدث</option>
				<option value="2">آخر نشاط</option>
				<option value="3">الاسم</option>
				<option value="4">الرتبة</option>
			</select>
		</div>
	</div>

	<div id="usearch_result"></div>
</div>
<?php
$content = clean();
echo boomRightPanel('search_option', $content);
?>
