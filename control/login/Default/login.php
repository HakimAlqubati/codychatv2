<div id="login_wrap" class="cr_login_wrap">
	<div class="cr_login_hero">
		<div class="cr_login_hero_inner">
			<h1 class="cr_login_title">مرحباً بك في الدردشة <span class="cr_wave">👋</span></h1>
			<p class="cr_login_subtitle">اختر طريقة الدخول المناسبة لك</p>
		</div>
	</div>

	<div class="cr_login_body">
		<div class="cr_login_card">
			<div class="cr_login_options">
				<?php if(allowGuest()){ ?>
				<button type="button" class="cr_login_opt cr_opt_guest boom_request" data-boom="box/guest_login">
					<span class="cr_opt_icon cr_icon_purple"><i class="fa-solid fa-bolt"></i></span>
					<span class="cr_opt_text">
						<span class="cr_opt_title">دخول سريع فوري</span>
						<span class="cr_opt_sub">اختر اسماً وادخل مباشرة</span>
					</span>
					<span class="cr_opt_arrow cr_arrow_purple"><i class="fa-solid fa-chevron-left"></i></span>
				</button>
				<?php } ?>

				<?php if(bridgeMode(0)){ ?>
				<button type="button" class="cr_login_opt cr_opt_login boom_request" data-boom="box/login">
					<span class="cr_opt_icon cr_icon_blue"><i class="fa-solid fa-right-to-bracket"></i></span>
					<span class="cr_opt_text">
						<span class="cr_opt_title">الدخول إلى حسابك</span>
						<span class="cr_opt_sub">لديك حساب؟ سجّل دخولك</span>
					</span>
					<span class="cr_opt_arrow cr_arrow_blue"><i class="fa-solid fa-chevron-left"></i></span>
				</button>
				<?php } ?>

				<?php if(bridgeMode(1)){ ?>
				<button type="button" onclick="bridgeLogin('<?php echo getChatPath(); ?>');" class="cr_login_opt cr_opt_login">
					<span class="cr_opt_icon cr_icon_blue"><i class="fa-solid fa-user"></i></span>
					<span class="cr_opt_text">
						<span class="cr_opt_title"><?php echo $lang['enter_now']; ?></span>
						<span class="cr_opt_sub">الدخول المباشر عبر حسابك</span>
					</span>
					<span class="cr_opt_arrow cr_arrow_blue"><i class="fa-solid fa-chevron-left"></i></span>
				</button>
				<?php } ?>

				<?php if(registration()){ ?>
				<button type="button" class="cr_login_opt cr_opt_register boom_request" data-boom="box/registration">
					<span class="cr_opt_icon cr_icon_green"><i class="fa-solid fa-user-plus"></i></span>
					<span class="cr_opt_text">
						<span class="cr_opt_title">إنشاء حساب جديد</span>
						<span class="cr_opt_sub">احفظ اسمك ومستواك وأصدقاءك</span>
					</span>
					<span class="cr_opt_arrow cr_arrow_green"><i class="fa-solid fa-chevron-left"></i></span>
				</button>
				<?php } ?>
			</div>

			<div class="cr_ugc_box">
				<div class="cr_ugc_shield">
					<i class="fa-solid fa-shield-halved"></i>
				</div>
				<div class="cr_ugc_title">محتوى المستخدم (UGC)</div>
				<p class="cr_ugc_desc">
					نحرص على محتوى هادف ومفيد وبيئة آمنة ومحترمة. أي مخالفة لسياسة التطبيق أو شروط الاستخدام قد تؤدي إلى الحظر النهائي للحساب.
				</p>
			</div>

			<div class="cr_login_links">
				<a href="privacy.php" class="cr_link_pill">
					<i class="fa-solid fa-user-shield"></i>
					<span>الخصوصية</span>
				</a>
				<a href="rules.php" class="cr_link_pill">
					<i class="fa-solid fa-file-shield"></i>
					<span>سياسة المحتوى</span>
				</a>
			</div>

			<div id="intro_lang" class="cr_lang_btn bclick boom_request" data-boom="box/language" title="Language">
				<img alt="flag" class="intro_lang" src="system/language/<?php echo BOOM_LANG; ?>/flag.png"/>
			</div>
		</div>

		<div class="cr_login_footer">
			<div class="cr_footer_shield">
				<i class="fa-solid fa-shield-halved"></i>
			</div>
			<p class="cr_footer_ar">استمتع بتطبيق آمن، نحن لا نشارك بياناتك مع طرف ثالث.</p>
			<p class="cr_footer_en">We work according to UGC. Rest assured.</p>
		</div>
	</div>
</div>
<?php echo boomTemplate('element/cookie'); ?>
<script data-cfasync="false" src="js/function_login.js<?php echo $bbfv; ?>"></script>
