<?php
$load_addons = 'AA_photo_frame';
require_once('../../../system/config_addons.php');
if(!boomAllow($addons['addons_access'])) die('0');
$currentFrame = '';
$q = $mysqli->query("SELECT frame_name FROM photo_frames WHERE user_id = '" . (int)$data['user_id'] . "' LIMIT 1");
if($q && $q->num_rows) $currentFrame = $q->fetch_assoc()['frame_name'];
?>
<div class="brow"><div class="bcell border_bottom"><div class="modal_top_menu"><div class="bcell_mid hpad15"><p class="label"><i class="fa fa-image"></i> <?php echo htmlspecialchars($lang['open_list_frame'], ENT_QUOTES, 'UTF-8'); ?></p></div><div class="cancel_modal cover_text modal_top_item"><i class="fa fa-times"></i></div></div></div></div>
<div class="pad10">
    <p class="label">اختر الإطار الذي تريد استخدامه لصورتك</p>
    <div class="centered_element ulist_container" style="padding:0;max-height:390px">
        <div class="gift-responsive" onclick="delPhotoFrame()"><div class="gift-container"><div style="height:80px;display:flex;align-items:center;justify-content:center"><i class="fa fa-ban" style="font-size:34px;color:#d33"></i></div><div class="gift-desc" style="background:#a22">إزالة الإطار</div></div></div>
        <?php foreach(aaFrameList() as $frame){ $safe = htmlspecialchars($frame, ENT_QUOTES, 'UTF-8'); ?>
            <div class="gift-responsive" onclick="savePhotoFrame(<?php echo htmlspecialchars(json_encode($frame), ENT_QUOTES, 'UTF-8'); ?>)"><div class="gift-container"><div style="height:80px;display:flex;align-items:center;justify-content:center"><img style="height:72px;width:72px;padding:0;object-fit:contain" src="addons/AA_photo_frame/files/frame/<?php echo rawurlencode($frame); ?>" alt=""></div><div class="gift-desc"><?php echo $currentFrame === $frame ? 'الإطار الحالي' : 'اضغط للاستخدام'; ?></div></div></div>
        <?php } ?>
    </div>
</div>
