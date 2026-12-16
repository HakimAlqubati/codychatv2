<div class="contact_item sub_list_item members_item blisting boom_request" data-boom="box/contact_box" data-id="<?php echo $boom['id']; ?>" id="contact<?php echo $boom['id']; ?>">
	<div class="sub_list_img">
		<img class="brad50" src="default_images/icons/contact.svg"/>
	</div>
	<div class="sub_list_content hpad10">
		<p class="text_small bold"><?php echo $boom['cemail']; ?></p>
		<p class="text_small sub_text"><?php echo boomTimeAgo($boom['cdate']); ?></p>
	</div>
	<?php if($boom['cview'] == 0){ ?>
	<div id="unread_contact<?php echo $boom['id']; ?>" class="sub_list_option">
		<i class="fa fa-circle error"></i>
	</div>
	<?php } ?>
	<div class="sub_list_option boom_request" data-boom="action/action_contacts" name="acs_del_contact" data-id="<?php echo $boom['id']; ?>">
		<i class="fa fa-trash-can edit_btn"></i>
	</div>
</div>