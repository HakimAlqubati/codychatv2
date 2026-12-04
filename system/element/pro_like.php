<?php
if($boom['liked'] > 0){
	$liked = 'proliked.svg';
}
else {
	$liked = 'prolike.svg';
}
?>
<?php if(showUserLike($boom)){ ?>
	<?php if($boom['liking'] > 0){ ?>
		<div id="plikepro" class="lite_olay plike_item plikes boom_request" data-boom="action/action_member" name="acu_pro_like" data-target="<?php echo $boom['user']; ?>">
			<img src="default_images/prolike/<?php echo $liked; ?>"/> <span class="plike_count"><?php echo $boom['total_like']; ?></span>
		</div>
	<?php } else { ?>
		<div id="plikepro" class="lite_olay plike_item plikes">
			<img src="default_images/prolike/<?php echo $liked; ?>"/> <span class="plike_count"><?php echo $boom['total_like']; ?></span>
		</div>
	<?php } ?>
<?php } ?>