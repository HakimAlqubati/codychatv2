<?php
if(!defined('BOOM') || !isset($data) || !isset($user) || (int)($data['user_rank'] ?? 0) !== 100 || (int)($user['user_id'] ?? 0) < 1 || !function_exists('addonsDetails') || empty(addonsDetails('registration_date_manager'))){
    return;
}
?>
<button type="button" class="rdm_profile_edit_btn" data-rdm-profile-edit="<?php echo (int)$user['user_id']; ?>" title="تعديل تاريخ الانضمام" aria-label="تعديل تاريخ الانضمام"><i class="fa fa-edit"></i></button>
<?php require __DIR__ . '/editor_modal.php'; ?>
