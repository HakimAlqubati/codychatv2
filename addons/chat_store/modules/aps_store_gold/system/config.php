<?php
$load_addons='chat_store';
require_once dirname(__DIR__,5).'/system/config_addons.php';
require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php';
require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php';
csStoreEnsureSchema();
if(!canManageAddons()) die();
?>
<?php echo elementTitle($addons['addons'], 'loadLob(\'admin/setting_addons.php\');'); ?>
<div class="tpad5 bpad10" style="padding:8px 12px"><button type="button" class="reg_button default_btn" onclick="loadLob('addons/chat_store/system/integrated_admin.php?category=aps_profile');"><i class="fa fa-arrow-right"></i> العودة إلى لوحة إدارة المتجر</button></div>
<div class="page_full">
    <div>
        <div class="tab_menu">
            <ul>
                <li class="tab_menu_item tab_selected" data="psstore" data-z="store_setting"><?php echo $lang['settings']; ?></li>
                <li class="tab_menu_item" data="psstore" data-z="store_search"><?php echo $lang['store_vipitem']; ?> </li>
                <li class="tab_menu_item" data="psstore" data-z="store_manage"><?php echo $lang['store_control']; ?> </li>
                <li class="tab_menu_item" data="psstore" data-z="store_gold"><?php echo $lang['store_point']; ?></li>
                <li class="tab_menu_item" data="psstore" data-z="store_frames">إطارات الرتب والمستوى</li>
                <li onclick="loadLob('addons/chat_store/modules/aps_store_gold/system/config.php');" class="tab_menu_item" data="psstore" data-z="superbot_help"><?php echo $lang['store_reload']; ?></li>
            </ul>
        </div>
    </div>
    <div class="page_element">
        <div class="tpad15">
            <div id="psstore">
                <div id="store_setting" class="tab_zone"><div class="sub_text pad10">تُدار صلاحيات الرتب من إعدادات قسم «خدمات الملف الشخصي» في لوحة المتجر الموحد.</div>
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
                function deleteApsStoreItem(data){if(!confirm('إخفاء هذه الخدمة عن جميع الأعضاء؟ ستبقى سجلات المشتريات السابقة محفوظة.'))return;$.post('addons/chat_store/modules/aps_store_gold/system/action.php',{delete_item:data,token:utk},function(response){if(response==5){callSuccess(system.saved);loadLob('addons/chat_store/modules/aps_store_gold/system/config.php');}else{callError(system.error);}});}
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
                        $.post('addons/chat_store/modules/aps_store_gold/system/action.php', {
                            query: $('#ev_search_users').val(),
                            token: utk,
                        }, function(response) {
                            $('#ev_user_results').fadeIn();
                            $("#ev_user_results").html(response);
                        });
                    }, 1000);
                }
                openDataItem = function(data) {
                    $.post('addons/chat_store/modules/aps_store_gold/system/box/manage_item.php', {
                        manage_item: data,
                        token: utk,
                    }, function(response) {
                        overModal(response);
                    });
                }
                openSearchItem = function() {
                    $.post('addons/chat_store/modules/aps_store_gold/system/box/search_item.php', {
                        data_search_item: $('#data_search_item').val(),
                        token: utk,
                    }, function(response) {
                        overModal(response);
                    });
                }
                openSendGold = function(data) {
                    $.post('addons/chat_store/modules/aps_store_gold/system/box/send_gold.php', {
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