<?php
if(!defined('BOOM')){
    die();
}
if(isset($page['page']) && $page['page'] === 'admin'){
?>
<div id="header_full" class="bhead admin_stage3_header">
    <div id="wrap_full_header">
        <div id="main_header" class="out_head headers admin_stage3_header_inner">
            <div id="open_sub_mobile" class="admin_stage3_menu_trigger" role="button" tabindex="0" aria-label="<?php echo htmlspecialchars($lang['menu'] ?? 'القائمة', ENT_QUOTES, 'UTF-8'); ?>">
                <i class="fa fa-bars" aria-hidden="true"></i>
            </div>
            <a class="admin_stage3_brand" href="index.php" aria-label="CodyChat">
                <span class="admin_stage3_brand_word">CodyChat</span>
                <i class="fa fa-crown" aria-hidden="true"></i>
                <span class="admin_stage3_brand_caption"><?php echo htmlspecialchars($lang['admin_panel'], ENT_QUOTES, 'UTF-8'); ?></span>
            </a>
            <div class="admin_stage3_header_spacer"></div>
            <a class="admin_stage3_back_chat" href="index.php">
                <i class="fa fa-arrow-right" aria-hidden="true"></i>
                <span><?php echo htmlspecialchars($lang['back_to_chat'] ?? 'العودة إلى الشات', ENT_QUOTES, 'UTF-8'); ?></span>
            </a>
            <button type="button" class="admin_stage3_refresh" onclick="window.location.reload();" title="<?php echo htmlspecialchars($lang['refresh'] ?? 'تحديث', ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo htmlspecialchars($lang['refresh'] ?? 'تحديث', ENT_QUOTES, 'UTF-8'); ?>">
                <i class="fa fa-refresh" aria-hidden="true"></i>
            </button>
            <?php if(boomLogged()){ ?>
            <div data-menu="page_main_menu" id="main_mob_menu" class="show_menu menutrig bclick admin_stage3_account">
                <img class="menutrig glob_av avatar_menu" src="<?php echo myAvatar($data['user_tumb']); ?>" alt="<?php echo htmlspecialchars((string)$data['user_name'], ENT_QUOTES, 'UTF-8'); ?>" />
            </div>
            <div class="admin_stage3_header_identity">
                <strong><?php echo htmlspecialchars((string)$data['user_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <span><?php echo htmlspecialchars(rankTitle((int)$data['user_rank']), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <?php } ?>
        </div>
    </div>
</div>
<?php
} else {
?>
<div id="header_full" class="bhead">
	<div id="wrap_full_header">
		<div id="main_header" class="out_head headers">
			<?php if($page['page_menu'] == 1){ ?>
			<div id="open_sub_mobile">
			<i class="fa fa-bars"></i>
			</div>
			<?php } ?>
			<div class="head_logo">
				<img id="main_logo" alt="logo" src="<?php echo getLogo(); ?>"/>
			</div>
			<div id="empty_top_mob" class="bcell_mid hpad10">
			</div>
			<?php if($page['page_nohome'] == 0){ ?>
			<div onclick="openSamePage('<?php echo $setting['domain']; ?>');" class="head_option">
				<i class="fa fa-home i_btm"></i>
			</div>
			<?php } ?>
			<?php if(boomLogged()){?>
			<div data-menu="page_main_menu" id="main_mob_menu" class="show_menu menutrig bclick">
				<img class="menutrig glob_av avatar_menu" src="<?php echo myAvatar($data['user_tumb']); ?>"/>
			</div>
			<?php } ?>
		</div>
	</div>
</div>
<?php
}
?>
<?php if(boomLogged()){ ?>
<div id="page_main_menu" class="hideall sysmenu float_menu bshadow setdef back_menu">
	<div class="float_content" id="page_mmcontent">
		<div class="fmenu_item bhover pmenu_item boom_request" data-boom="box/edit_profile">
			<div class="fmenu_icon">
				<i class="fa fa-user-circle menui"></i>
			</div>
			<div class="fmenu_text">
				<?php echo $lang['my_profile']; ?>
			</div>
		</div>
		<?php if($page['page'] != 'admin' && boomAllow(80)){ ?>
		<div class="fmenu_item bhover pmenu_item" onclick="openLinkPage('admin.php');">
			<div class="fmenu_icon">
				<i class="fa fa-dashboard menui"></i>
			</div>
			<div class="fmenu_text">
				<?php echo $lang['admin_panel']; ?>
			</div>
		</div>
		<?php } ?>
		<div class="fmenu_item bhover pmenu_item" onclick="logOut();">
			<div class="fmenu_icon">
				<i class="fa fa-sign-out menui"></i>
			</div>
			<div class="fmenu_text">
				<?php echo $lang['logout']; ?>
			</div>
		</div>
	</div>
</div>
<?php } ?>