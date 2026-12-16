<?php
require(__DIR__ . '/../config.php');
start();
?>
<div class="modal_content">
	<div class="text_box">
		<?php echo loadPageData('terms_of_use'); ?>
	</div>
</div>
<?php
echo boomOverModal(clean(), 500);
?>