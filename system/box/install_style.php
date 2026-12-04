<?php
require(__DIR__ . '/../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<div class="modal_content tpad15">
	<div class="text_med pad5 bpad10 bborder">
		<?php echo $lang['pstyle']; ?>
	</div>
	<div class="style_listing tmargin20">
		<?php echo adminStyleList(); ?>
	</div>
</div>
<?php
echo boomModal(clean());
?>