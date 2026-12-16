<div class="bcell_mid call_avatar">
	<img id="call_request_avatar" src="<?php echo $boom['avatar']; ?>"/>
</div>
<div class="bcell_mid call_name bellips hpad10">
	<input type="hidden" id="callid" value="<?php echo $boom['id']; ?>"/>
	<p id="call_request_type" class="text_xsmall"><?php echo $boom['type']; ?></p>
	<p id="call_request_name" class="bold"><?php echo $boom['user_name']; ?></p>
</div>
<div class="bcell_mid call_btn boom_request" data-boom="action/action_call" name="acu_accept_call" data-id="<?php echo $boom['id']; ?>">
	<img src="default_images/call/accept.svg"/>
</div>
<div class="bcell_mid call_spacer">
</div>
<div onclick="declineCall(<?php echo $boom['id']; ?>);" class="bcell_mid call_btn">
	<img src="default_images/call/decline.svg"/>
</div>
<?php if(playSound(5)){ ?>
<audio class="hidden" id="action_sound" src="sounds/call_in.mp3" autoplay loop></audio>
<?php } ?>