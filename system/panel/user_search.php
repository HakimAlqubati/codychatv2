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

	<div class="cr_menu_card cr_search_filters" style="margin-bottom:12px;">
		<label class="cr_menu_row cr_sfilter_row" for="usearch_online">
			<span class="cr_mrow_ic ic_green"><i class="fa-solid fa-wifi"></i></span>
			<span class="cr_mrow_title">المتصلون الآن فقط</span>
			<span class="cr_uswitch">
				<input id="usearch_online" type="checkbox" value="1" />
				<span class="cr_uswitch_track"></span>
			</span>
		</label>

		<div class="cr_menu_row cr_sfilter_row" style="cursor:default;">
			<span class="cr_mrow_ic ic_blue"><i class="fa-solid fa-earth-americas"></i></span>
			<span class="cr_mrow_title">الدولة</span>
			<div class="cr_sfilter_val">
				<select id="usearch_country" class="cr_sfilter_select">
					<option value="" selected>جميع الدول (العالم)</option>
					<?php echo listCountry(''); ?>
				</select>
			</div>
		</div>

		<div class="cr_menu_row cr_sfilter_row" style="cursor:default;">
			<span class="cr_mrow_ic ic_orange"><i class="fa-solid fa-arrow-down-wide-short"></i></span>
			<span class="cr_mrow_title">ترتيب النتائج</span>
			<div class="cr_sfilter_val">
				<select id="usearch_order" class="cr_sfilter_select">
					<option value="0">ترتيب عشوائي</option>
					<option value="1">الأحدث</option>
					<option value="2">آخر نشاط</option>
					<option value="3">الاسم</option>
					<option value="4">الرتبة</option>
				</select>
			</div>
		</div>
	</div>

	<div id="usearch_result"></div>
</div>
<?php
$content = clean();
echo boomRightPanel('search_option', $content);
?>
