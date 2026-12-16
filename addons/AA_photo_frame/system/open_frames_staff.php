<?php
$load_addons = 'AA_photo_frame';
require_once('../../../system/config_addons.php');
if(!boomAllow($addons['addons_access']) || !aaFrameStaffAllowed()) die('0');
$target = (int)($_POST['target'] ?? 0);
$user = $target > 0 ? userDetails($target) : array();
if(empty($user)) die('0');
$currentFrame = '';
$q = $mysqli->query("SELECT frame_name FROM photo_frames WHERE user_id = '" . $target . "' LIMIT 1");
if($q && $q->num_rows) $currentFrame = $q->fetch_assoc()['frame_name'];
?>
<div class="found_user_frame" data="<?php echo $target; ?>" style="display:none"></div>
<div class="brow"><div class="bcell border_bottom"><div class="modal_top_menu"><div class="bcell_mid hpad15"><p class="label"><i class="fa fa-image"></i> إطارات صورة العضو: <?php echo htmlspecialchars($user['user_name'], ENT_QUOTES, 'UTF-8'); ?></p></div><div class="cancel_modal cover_text modal_top_item"><i class="fa fa-times"></i></div></div></div></div>
<div class="pad10">
    <p class="label">اختر الإطار الذي تريد تعيينه لهذا العضو</p>
    <div class="aa-frame-picker-grid">
        <button type="button" class="aa-frame-picker-card aa-frame-picker-remove" onclick="delPhotoFrameStaff()">
            <span class="aa-frame-picker-thumb"><i class="fa fa-ban" aria-hidden="true"></i></span>
            <span class="aa-frame-picker-label">إزالة الإطار</span>
        </button>
        <?php foreach(aaFrameList() as $frame){ ?>
            <button type="button" class="aa-frame-picker-card" onclick="savePhotoFrameStaff(<?php echo htmlspecialchars(json_encode($frame), ENT_QUOTES, 'UTF-8'); ?>)">
                <span class="aa-frame-picker-thumb"><span class="aa-frame-picker-avatar"><i class="fa fa-user" aria-hidden="true"></i></span><img src="addons/AA_photo_frame/files/frame/<?php echo rawurlencode($frame); ?>" alt="" loading="lazy"></span>
                <span class="aa-frame-picker-label"><?php echo $currentFrame === $frame ? 'الإطار الحالي' : 'تعيين الإطار'; ?></span>
            </button>
        <?php } ?>
    </div>
</div>
