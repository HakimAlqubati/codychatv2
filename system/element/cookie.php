<?php if(boomCookieLaw()){ ?>
<div id="cookie_bar" class="cookie_wrap back_modal">
	<div class="cookie_img">
		<img src="default_images/icons/cookies.svg"/>
	</div>
	<div class="cookie_text">
		<p class="text_med bold bpad5"><?php echo $lang['cookie_title']; ?></p>
		<p><?php echo str_replace('%data%', '<span onclick="openSamePage(\'privacy.php\');" class="bclick link_like">' . $lang['privacy'] . '</span>', $lang['cookie_text']); ?></p>
	</div>
	<div class="cookie_button">
		<button class="ok_btn reg_button boom_request" data-boom="action/cookie_law" name="hide_cookie"><?php echo $lang['ok']; ?></button>
	</div>
</div>
<?php } ?>