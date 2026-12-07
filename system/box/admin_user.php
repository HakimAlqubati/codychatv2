<?php 
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
if(!boomAllow(70)){
	die();
}
$result = '';
$target = escape($_POST['target'], true);
$user = userDetails($target);
if(!canEditUser($user, 70)){
	die();
}
$music = userProfileMusic($user);
$verification_inline_allowed = false;
$verification_inline_type = 0;
$verification_inline_name = '';
$verification_inline_blue = false;
$verification_inline_gold = false;
$verification_addon = $mysqli->query("SELECT addons_access FROM boom_addons WHERE addons='verification_badge' LIMIT 1");
if($verification_addon && $verification_addon->num_rows > 0 && canManageAddons() && (int)$data['user_rank'] >= 90 && canEditUser($user, 70)){
    $verification_addon_row = $verification_addon->fetch_assoc();
    if(boomAllow((int)$verification_addon_row['addons_access'])){
        $verification_inline_allowed = true;
        $verification_stmt = $mysqli->prepare("SELECT v.type_id,t.type_name FROM boom_verification_users v INNER JOIN boom_verification_types t ON t.type_id=v.type_id WHERE v.user_id=? AND t.active=1 LIMIT 1");
        if($verification_stmt){$verification_stmt->bind_param('i',$user['user_id']);$verification_stmt->execute();$verification_result=$verification_stmt->get_result();$verification_row=$verification_result?$verification_result->fetch_assoc():null;if($verification_row){$verification_inline_type=(int)$verification_row['type_id'];$verification_inline_name=(string)$verification_row['type_name'];}$verification_stmt->close();}
        if((int)$data['user_rank'] >= 100){$verification_inline_blue=true;$verification_inline_gold=true;}
        else{
            $permission_stmt=$mysqli->prepare("SELECT allowed_types FROM boom_verification_permissions WHERE rank_value=? LIMIT 1");
            if($permission_stmt){$actorRank=(int)$data['user_rank'];$permission_stmt->bind_param('i',$actorRank);$permission_stmt->execute();$permission_result=$permission_stmt->get_result();$permission_row=$permission_result?$permission_result->fetch_assoc():null;$permission_stmt->close();if($permission_row){$allowedTypes=json_decode((string)$permission_row['allowed_types'],true);if(is_array($allowedTypes)){$allowedTypes=array_map('intval',$allowedTypes);$verification_inline_blue=in_array(1,$allowedTypes,true);$verification_inline_gold=in_array(2,$allowedTypes,true);}}}
        }
        if(!$verification_inline_blue && !$verification_inline_gold && $verification_inline_type===0)$verification_inline_allowed=false;
    }
}
start();
?>
<div class="modal_wrap_top pro_top  profile_background <?php echo coverClass($user); ?>" <?php echo getCover($user); ?>>
	<div class="btable">
		<div class="bcell">
			<div class="modal_top_menu">
				<div class="bcell_mid">
				</div>
				<?php if(canModifyCover($user)){ ?>
					<div class="cover_menu">
						<div class="cover_item_wrap lite_olay">
							<div class="cover_item boom_load_request" data-boom="action/cover" name="acs_del_cover" data-target="<?php echo $user['user_id']; ?>">
								<i class="fa fa-times" id="cover_button"></i>
							</div>
							<div class="cover_item add_cover">
								<p id="staff_cover_trigger"><i class="fa fa-camera" id="admin_cover_icon" data="fa-camera"></i></p>
								<input id="admin_cover_file" class="up_input boom_file_request" data-boom="action/cover" name="acs_cover" data-trigger="staff_cover_trigger" data-max="coverMax" data-target="<?php echo $user['user_id']; ?>" type="file"/>
							</div>
						</div>
					</div>
				<?php } ?>
				<div class="modal_top_menu_empty">
				</div>
				<div onclick="getProfile(<?php echo $user['user_id']; ?>);" class="modal_top_item cover_text">
					<i class="fa-regular fa-eye"></i>
				</div>
				<div class="close_modal modal_top_item cover_text">
					<i class="fa fa-times"></i>
				</div>
			</div>
		</div>
	</div>
	<div class="btable vpad10">
		<div class="bcell">
		</div>
		<div id="proav" class="profile_avatar" data="<?php echo $data['user_tumb']; ?>" >
			<div class="avatar_spin">
				<img data-fancybox class="avatar_profile" href="<?php echo myAvatar($user['user_tumb']); ?>" src="<?php echo myAvatar($user['user_tumb']); ?>"/>
			</div>
			<?php 
			if(canModifyAvatar($user)){ ?>
			<div class="avatar_control olay">
				<div class="avatar_button boom_load_request" data-boom="action/avatar" name="acs_del_avatar" data-target="<?php echo $user['user_id']; ?>">
					<i class="fa fa-times"></i>
				</div>
				<div id="avatarupload" class="avatar_button boom_request" data-boom="box/avatar"  data-target="<?php echo $user['user_id']; ?>">
					<i class="fa fa-camera" id="avat_admin" data="fa-camera"></i>
				</div>
			</div>
			<?php } ?>
		</div>
		<div class="bcell">
		</div>
	</div>
	<div class="cover_text centered_element bpad15">
		<div class="pdetails">
			<div id="pro_admin_name" class="globname pdetails_text pro_name">
				<?php echo $user['user_name']; ?>
			</div>
		</div>
		<?php if(!empty($music) && canDeleteProfileMusic($user)){ ?>
		<div id="staff_pmusic" class="pdetails tpad5">
			<div id="del_pmusic" class="lite_olay proplayer_btn boom_request" data-boom="action/file_music" name="acs_del_pmusic" data-target="<?php echo $user['user_id']; ?>">
				 <i class="fa fa-circle-play"></i> <?php echo $lang['del_music']; ?>
			</div>
		</div>
		<?php } ?>
	</div>
</div>
<div id="madminuser">
	<div class="modal_zone pad25 tpad15" id="admin_pro_details">
		<?php if(!isGuest($user) && canEditUser($user, $setting['can_rank'])){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_rank" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-star proicon"></i><?php echo $lang['change_rank']; ?></div>
		</div>
		<?php } ?>
		<?php if(!authUser($user) && !isGuest($user) && canEditUser($user, $setting['can_auth'])){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_auth" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-check-circle proicon"></i><?php echo $lang['edit_auth']; ?></div>
		</div>
		<?php } ?>
		<?php if($verification_inline_allowed){ ?>
		<div class="btable blisting proitem verification-inline-row" data-verification-target="<?php echo (int)$user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-certificate proicon"></i> شارة التوثيق</div>
			<div class="bcell_mid verification-inline-control"><select class="full_input" id="verification_badge_choice_<?php echo (int)$user['user_id']; ?>">
				<?php if($verification_inline_type>2){ ?><option value="custom" selected disabled>شارة مخصصة حالياً: <?php echo htmlspecialchars($verification_inline_name,ENT_QUOTES,'UTF-8'); ?></option><?php } elseif($verification_inline_type===1 && !$verification_inline_blue){ ?><option value="current" selected disabled>مؤكد أزرق (حالي)</option><?php } elseif($verification_inline_type===2 && !$verification_inline_gold){ ?><option value="current" selected disabled>مؤكد ذهبي (حالي)</option><?php } ?>
				<option value="0" <?php echo $verification_inline_type===0?'selected':''; ?>>لا شيء</option>
				<?php if($verification_inline_blue){ ?><option value="1" <?php echo $verification_inline_type===1?'selected':''; ?>>مؤكد أزرق</option><?php } ?>
				<?php if($verification_inline_gold){ ?><option value="2" <?php echo $verification_inline_type===2?'selected':''; ?>>مؤكد ذهبي</option><?php } ?>
			</select></div>
			<button type="button" class="button theme_btn verification-inline-save" data-target="<?php echo (int)$user['user_id']; ?>">حفظ</button>
		</div>
		<?php } ?>
		<?php if(canModifyName($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_name" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-edit proicon"></i><?php echo $lang['edit_username']; ?></div>
		</div>
		<?php } ?>
		<?php if(canModifyColor($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_color" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-paint-brush proicon"></i><?php echo $lang['edit_color']; ?></div>
		</div>
		<?php } ?>
		<?php if(canModifyMood($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_mood" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-pencil proicon"></i><?php echo $lang['edit_mood']; ?></div>
		</div>
		<?php } ?>
		<?php if(canModifyEmail($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_email" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-envelope proicon"></i><?php echo $lang['edit_email']; ?></div>
		</div>
		<?php } ?>
		<?php if(canModifyAbout($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_about" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-user proicon"></i><?php echo $lang['edit_about']; ?></div>
		</div>
		<?php } ?>
		<?php if(canModifyPhoto($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_photo" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-images proicon"></i><?php echo $lang['edit_photo']; ?></div>
		</div>
		<?php } ?>
		<?php if(canModifyPassword($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_password" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-key proicon"></i><?php echo $lang['change_password']; ?></div>
		</div>
		<?php } ?>
		<?php if(!verified($user) && canEditUser($user, $setting['can_verify'], 1)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_verify" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-check-circle proicon"></i><?php echo $lang['mail_verify']; ?></div>
		</div>
		<?php } ?>
		<?php if(canWhitelist($user) && !userCanVpn($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_whitelist" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-ghost proicon"></i><?php echo $lang['vpn_option']; ?></div>
		</div>
		<?php } ?>
		<?php if(canBlockUser($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/admin_edit_block" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-ban proicon"></i><?php echo $lang['block_feature']; ?></div>
		</div>
		<?php } ?>
		<?php if(canDeleteUser($user)){ ?>
		<div class="btable blisting proitem boom_request" data-boom="box/delete_account" data-target="<?php echo $user['user_id']; ?>">
			<div class="bcell_mid"><i class="fa fa-trash-can proicon"></i><?php echo $lang['delete_account']; ?></div>
		</div>
		<?php } ?>
	</div>
</div>

<?php if($verification_inline_allowed){ ?>
<style>.verification-inline-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.verification-inline-control{flex:1;min-width:145px}.verification-inline-control select{width:100%;min-height:34px}</style>
<script data-cfasync="false">(function($){$(document).off('click.verificationInline','.verification-inline-save').on('click.verificationInline','.verification-inline-save',function(){var target=parseInt($(this).attr('data-target'),10)||0;var select=document.getElementById('verification_badge_choice_'+target);var choice=select?String(select.value):'';if(!target||!select||choice==='custom'||choice==='current'){callError('اختر إحدى حالات التوثيق المتاحة أولاً.');return;}var payload={action:choice==='0'?'revoke':'assign',user_id:target,token:utk};if(choice!=='0')payload.type_id=parseInt(choice,10)||0;var button=$(this).prop('disabled',true);$.post('addons/verification_badge/system/action.php',payload,function(r){if(r&&r.ok){callSuccess(r.message||'تم تحديث شارة التوثيق.');getProfile(target);}else{callError((r&&r.message)||'تعذر تحديث شارة التوثيق.');}},'json').fail(function(){callError(system.error);}).always(function(){button.prop('disabled',false);});});})(jQuery);</script>
<?php } ?>
<?php
echo boomEmptyModal(clean(), 520);
?>