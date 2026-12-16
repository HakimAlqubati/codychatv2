<?php
require(__DIR__ . '/../config_session.php');

if(!canManageContact()){
	echo 0;
	die();
}
if(!isset($_POST['id'])){
	echo 0;
	die();
}
$id = escape($_POST['id'], true);
$get_contact = $mysqli->query("SELECT * FROM boom_contact WHERE id = '$id'");
$mysqli->query("UPDATE boom_contact SET cview = 1 WHERE id = '$id'");
if($get_contact->num_rows < 1){
	echo 0;
	die();
}
$contact = $get_contact->fetch_assoc();
start();
?>
<div class="modal_content">
		<div class="vpad10">
			<p class="bold text_med"><?php echo $contact['cname']; ?></p>
			<p class="sub_text"><?php echo $contact['cemail']; ?></p>
			<div class="vpad15">
				<p class=""><?php echo linkingLink(nl2br($contact['cmessage'])); ?></p>
			</div>
		</div>
		<div id="contact_reply_form" class="vpad10" data-boom="action/action_contacts" name="acs_reply_contact" data-id="<?php echo $contact['id']; ?>">
			<textarea spellcheck="false" class="large_textarea full_textarea form_data" name="content"></textarea>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="contact_reply_form"><i class="fa fa-paper-plane"></i> <?php echo $lang['reply']; ?></button>
	<button class="reg_button default_btn close_modal"><?php echo $lang['cancel']; ?></button>
	<button class="button fright rtl_fleft delete_btn boom_request" data-boom="action/action_contacts" name="acs_del_contact" data-id="<?php echo $contact['id']; ?>"><i class="fa fa-trash-can"></i></button>
</div>
<?php
echo batch(
	batchDelete('unread_contact'.$id),
	batchModal(clean(), 700)
);
?>