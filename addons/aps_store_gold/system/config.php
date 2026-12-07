<?php
$load_addons = 'aps_store_gold';
require('../../../system/config_addons.php');
if(!canManageAddons()){
	die();
}
$apsFrameAdminHelper = BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php';
if (is_file($apsFrameAdminHelper)) {
    require_once $apsFrameAdminHelper;
    aaEnsureFrameSchema();
}
?>
<?php echo elementTitle($addons['addons'], 'loadLob(\'admin/setting_addons.php\');'); ?>
<div class="page_full">
    <div>
        <div class="tab_menu">
            <ul>
                <li class="tab_menu_item tab_selected" data="psstore" data-z="store_setting"><?php echo $lang['settings']; ?></li>
                <li class="tab_menu_item" data="psstore" data-z="store_search"><?php echo $lang['store_vipitem']; ?> </li>
                <li class="tab_menu_item" data="psstore" data-z="store_manage"><?php echo $lang['store_control']; ?> </li>
                <li class="tab_menu_item" data="psstore" data-z="store_gold"><?php echo $lang['store_point']; ?></li>
                <li class="tab_menu_item" data="psstore" data-z="store_frames">إطارات الرتب والمستوى</li>
                <li onclick="configAddons('aps_store_gold');" class="tab_menu_item" data="psstore" data-z="superbot_help"><?php echo $lang['store_reload']; ?></li>
            </ul>
        </div>
    </div>
    <div class="page_element">
        <div class="tpad15">
            <div id="psstore">
                <div id="store_setting" class="tab_zone">
                    <div class="setting_element ">
                        <p class="label"><?php echo $lang['limit_feature']; ?></p>
                        <select id="set_store_access">
                            <?php echo listRank($addons['addons_access']); ?>
                        </select>
                    </div>
                    <button onclick="saveDataStore();" type="button" class="tmargin10 reg_button theme_btn"><i class="fa fa-floppy-o"></i> <?php echo $lang['save']; ?></button>
             </div>
                <div id="store_search" class="hide_zone tab_zone no_rtl">
                    <?php echo productStore(1); ?>
                </div>
                <div id="store_manage" class="tab_zone hide_zone">
                    <div class="hpad10">
                        <div class=" centered_element bold pad5">
                            <p class="text_small "><?php echo $lang['store_deleteus']; ?></p>
                        </div>
                    </div>
                    <select id="data_search_item">
                        <?php echo manageVipItem(1); ?>
                    </select>
                    <button onclick="openSearchItem();" type="button" class="tmargin10 reg_button theme_btn"><i class="fa fa-search"></i> <?php echo $lang['store_bymember']; ?> </button>
                </div>
                <div id="store_gold" class="tab_zone hide_zone">
                    <div id="ev_search_container" class="panel_wrap boom_keep">
                        <div class="bpad5">
                            <p class="label"><?php echo $lang['evolve_search_user']; ?></p>
                            <input id="ev_search_users" name="evolve_users" placeholder="<?php echo $lang['evolve_search_user']; ?>" class="evolve_users full_input" value="" type="text" autocomplete="off" />
                            <div class="tmargin15" id="ev_user_results">
                            </div>
                        </div>
                    </div>
                </div>
                <div id="store_frames" class="tab_zone hide_zone">
                    <?php require __DIR__ . '/frame_admin_panel.php'; ?>
                </div>
            </div>
        </div>
        <div class="config_section">
            <script data-cfasync="false">
                $(document).ready(function() {
                    $(document).on('keyup', '#ev_search_users', function() {
                        evSearchUser();
                    });
                });
                var ev_delay = (function() {
                    var timer = 0;
                    return function(callback, ms) {
                        clearTimeout(timer);
                        timer = setTimeout(callback, ms);
                    };
                })();
                evSearchUser = function() {
                    $("#ev_user_results").fadeIn().html('<div class="centered_element vpad15"><i class="fa fa-spinner fa-spin fa-3x fa-fw"></i></div>');
                    ev_delay(function() {
                        $.post('addons/aps_store_gold/system/action.php', {
                            query: $('#ev_search_users').val(),
                            token: utk,
                        }, function(response) {
                            $('#ev_user_results').fadeIn();
                            $("#ev_user_results").html(response);
                        });
                    }, 1000);
                }
                saveDataStore = function() {
                    $.post('addons/aps_store_gold/system/action.php', {
                        save: 1,
                        set_store_access: $('#set_store_access').val(),
                        token: utk,
                    }, function(response) {
                        if (response == 5) {
                            callSuccess(system.saved);
                        } else {
                            callError(system.error);
                        }
                    });
                }
                openDataItem = function(data) {
                    $.post('addons/aps_store_gold/system/box/manage_item.php', {
                        manage_item: data,
                        token: utk,
                    }, function(response) {
                        overModal(response);
                    });
                }
                openSearchItem = function() {
                    $.post('addons/aps_store_gold/system/box/search_item.php', {
                        data_search_item: $('#data_search_item').val(),
                        token: utk,
                    }, function(response) {
                        overModal(response);
                    });
                }
                openSendGold = function(data) {
                    $.post('addons/aps_store_gold/system/box/send_gold.php', {
                        user_gold: data,
                        token: utk,
                    }, function(response) {
                        overModal(response);
                    });
                }
            </script>
        </div>
    </div>
</div>