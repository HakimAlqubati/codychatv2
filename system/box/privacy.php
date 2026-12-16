<?php
require(__DIR__ . '/../config.php');
start();
?>
<div class="modal_content">
	<div class="text_box">
		<?php echo loadPageData('privacy_policy'); ?>
	</div>
</div>
<?php
echo boomModal(clean(), 500);
?>