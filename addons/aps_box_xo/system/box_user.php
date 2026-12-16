<?php
$load_addons = 'aps_box_xo';
require('../../../system/config_addons.php');
$id = (int)($_POST['xo'] ?? 0); $game = getDataXo($id);
if (!$game || !xoIsParticipant($game, (int)$data['user_id'])) { echo '<div class="pad15">يجب قبول الدعوة قبل فتح اللعبة.</div>'; exit; }
?>
<div class="modal_top_xo"><span class="p_X"><b id="xo_my_name"></b> <b class="p_Xred">VS</b> <b id="xo_other_name"></b></span><div class="modal_top_element" style="display:flex;gap:8px;align-items:center"><button type="button" class="button default_btn xo-leave-game">إنهاء اللعبة</button><span class="close_modal" style="cursor:pointer;padding:6px"><i class="fa fa-times"></i></span></div></div>
<div class="xo-board" data-xo-id="<?php echo $id; ?>" data-xo-mode="player">
    <p class="turns" id="xo_turns"></p>
    <div class="wrap">
        <?php for ($i=1;$i<=9;$i++) { ?><button type="button" class="X_O xo-cell" data-cell="A<?php echo $i; ?>" aria-label="مربع <?php echo $i; ?>"></button><?php } ?>
    </div>
    <div class="user_win" id="xo_win"></div>
</div>
