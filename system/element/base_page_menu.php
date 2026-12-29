<?php
if(!defined('BOOM')){
    die();
}
$adminDisplayName = isset($data['user_name']) ? (string)$data['user_name'] : '';
$adminDisplayRank = isset($data['user_rank']) ? rankTitle((int)$data['user_rank']) : '';
?>
<div id="page_full_content" class="admin_stage3_workspace">
    <div id="page_full_global" class="admin_stage3_layout">
        <aside id="page_menu" class="page_menu back_pmenu menu_page admin_stage3_sidebar" aria-label="<?php echo htmlspecialchars($lang['admin_panel'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="admin_stage3_sidebar_identity">
                <div class="admin_stage3_identity_avatar">
                    <img src="<?php echo myAvatar($data['user_tumb']); ?>" alt="<?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?>" />
                </div>
                <div class="admin_stage3_identity_text">
                    <strong><?php echo htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8'); ?></strong>
                    <span><?php echo htmlspecialchars($adminDisplayRank, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
            <div class="admin_stage3_sidebar_heading">
                <span><?php echo htmlspecialchars($lang['admin_panel'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="page_menu_wrapper pph admin_stage3_menu_scroll">
                <div class="page_menu_content admin_stage3_menu_content">
                    <?php echo $boom; ?>
                </div>
            </div>
        </aside>
        <main class="page_full_indata admin_stage3_main" aria-live="polite">
            <div id="page_wrapper" class="page_wrapper_in pph admin_stage3_page_wrapper"></div>
        </main>
    </div>
</div>
<div id="side_menu" class="bshadow hideall back_pmenu admin_stage3_mobile_sidebar" aria-label="<?php echo htmlspecialchars($lang['admin_panel'], ENT_QUOTES, 'UTF-8'); ?>">
    <div class="admin_stage3_mobile_sidebar_head">
        <strong><?php echo htmlspecialchars($lang['admin_panel'], ENT_QUOTES, 'UTF-8'); ?></strong>
        <button type="button" id="close_sub_mobile" aria-label="<?php echo htmlspecialchars($lang['close'] ?? 'إغلاق', ENT_QUOTES, 'UTF-8'); ?>">
            <i class="fa fa-times" aria-hidden="true"></i>
        </button>
    </div>
    <div class="page_menu_wrapper menu_page admin_stage3_mobile_menu_scroll">
        <div class="side_smenu_content admin_stage3_menu_content">
            <?php echo $boom; ?>
        </div>
    </div>
</div>
<script data-cfasync="false">
(function(){
    function sizeAdminWorkspace(){
        var header = document.getElementById('header_full');
        var workspace = document.getElementById('page_full_content');
        if(!workspace){ return; }
        var headerHeight = header ? header.getBoundingClientRect().height : 0;
        workspace.style.height = 'calc(100dvh - ' + headerHeight + 'px)';
    }
    if(document.readyState === 'loading'){
        document.addEventListener('DOMContentLoaded', sizeAdminWorkspace, {once:true});
    } else {
        sizeAdminWorkspace();
    }
    window.addEventListener('resize', sizeAdminWorkspace, {passive:true});
})();
</script>
