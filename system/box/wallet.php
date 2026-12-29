<?php
require(__DIR__ . '/../config_session.php');

start();
?>
<div class="modal_content">
	<div class="text_med bborder bpad10 bmargin10">
		<?php echo $lang['wallet']; ?>
	</div>
	<div class="pad10">
		<div class="text_med"></div>
		<div class="vpad10 blist">
			<p class="text_small bold bpad5"><?php echo $lang['ruby']; ?></p>
			<div class="btable">
				<div class="bcell_mid ruby_icon">
					<img src="<?php echo rubyIcon(); ?>"/>
				</div>
				<div id="ruby" class="bcell_mid ruby_text bold hpad5">
					<?php echo $data['user_ruby']; ?>
				</div>
			</div>
		</div>
		<div class="vpad10">
			<p class="text_small bold bpad5"><?php echo $lang['gold']; ?></p>
			<div class="btable">
				<div class="bcell_mid gold_icon">
					<img src="<?php echo goldIcon(); ?>"/>
				</div>
				<div id="gold" class="bcell_mid gold_text bold hpad5">
					<?php echo $data['user_gold']; ?>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomModal(clean());
?>