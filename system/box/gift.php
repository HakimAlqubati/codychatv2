<?php
require(__DIR__ . '/../config_session.php');

if(!useGift()){
	die();
}

if(!isset($_POST['target'])){
	die();
}

$target = escape($_POST['target'], true);

$gift = $mysqli->query("
	SELECT * FROM boom_gift
	WHERE id > 0  AND gift_rank <= '{$data['user_rank']}' 
	ORDER BY gift_method ASC, gift_cost ASC
");

$text = $lang['ok_gift'];
if(myself($target)){
	$text = $lang['ok_buy'];
}

$button = $lang['send'];
if(myself($target)){
	$button = $lang['buy'];
}

start();
?>
<div id="gift_first">
<div class="modal_content">
	<div class="tpad10">
		<?php echo createPag($gift, 12, array('template'=> 'element/gift_element', 'style'=> 'arrow')); ?>
	</div>
</div>
</div>
<div id="gift_confirm_template" class="hidden">
	<div class="gift_confirm_wrap">
		<div class="modal_content">
			<div class="centered_element">
				<div class="tpad20">
					<img class="gift_selected" src=""/>
				</div>
				<div class="gift_title text_med bold tpad20"></div>
				<div class="gift_text sub_text">
					<?php echo $text; ?>
				</div>
				<div class="tpad20 bpad10">
					<div class="btable_auto mauto">
						<div class="gift_selicon bcell_mid">
							<img class="gift_sgold" src="<?php echo goldIcon(); ?>"/>
							<img class="gift_sruby" src="<?php echo rubyIcon(); ?>"/>
						</div>
						<div class="gift_pricing hpad5 bcell_mid"></div>
					</div>
				</div>
			</div>
		</div>
		<div class="modal_control centered_element">
			<button class="reg_button gift_send_btn theme_btn boom_request" data-boom="action/action_gift" name="acu_send_gift" data-id="" data-target="<?php echo $target; ?>"><?php echo $button; ?></button>
			<button class="reg_button default_btn close_modal"><?php echo $lang['cancel']; ?></button>
		</div>
	</div>
</div>
<?php
echo boomOverModal(clean(), 460);
?>