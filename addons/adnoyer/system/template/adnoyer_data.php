<div class="sub_list_item blisting adnoyer<?php echo (int)$boom['adnoyer_id']; ?>">
    <div class="sub_list_content hpad5">
        <?php echo htmlspecialchars($boom['adnoyer_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
        <?php if(!empty($boom['reward_enabled'])){ ?> <span class="text_small">· مكافأة <?php echo (int)$boom['reward_gold']; ?> ذهب</span><?php } ?>
    </div>
    <div onclick="editAdnoyer(<?php echo (int)$boom['adnoyer_id']; ?>);" class="sub_list_option"><i class="fa fa-edit"></i></div>
    <div onclick="deleteAdnoyer(<?php echo (int)$boom['adnoyer_id']; ?>);" class="sub_list_option"><i class="fa fa-times"></i></div>
</div>