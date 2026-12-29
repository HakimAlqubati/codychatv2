<?php
include(addonsLang('DSG_Admin_User_Manager'));
$showDsgManager = isset($addons['addons_access']) && boomAllow((int)$addons['addons_access']);
?>
<style>
.dsg-admin-modal-tabs{display:flex;align-items:stretch;direction:rtl;width:100%;gap:0;padding:0 10px;box-sizing:border-box;border-bottom:1px solid rgba(120,120,120,.22);background:var(--bcolor,transparent);}
.dsg-admin-modal-tab{flex:1 1 50%;display:flex;align-items:center;justify-content:center;min-width:0;min-height:44px;padding:8px 10px;border:0;border-bottom:2px solid transparent;background:transparent;color:inherit;font:inherit;font-size:13px;font-weight:800;white-space:nowrap;cursor:pointer;opacity:.72;}
.dsg-admin-modal-tab.active{border-bottom-color:var(--theme-color,#7353b8);color:var(--theme-color,#7353b8);opacity:1;}
.dsg-admin-modal-divider{width:1px;flex:0 0 1px;margin:8px 0;background:rgba(120,120,120,.35);}
.dsg-admin-manager-panel{display:none;width:100%;max-width:100%;box-sizing:border-box;overflow-x:hidden;}
.dsg-admin-manager-panel .dsg-manager-modal{margin:0;padding:12px 14px;max-width:100%;box-sizing:border-box;}
.dsg-admin-manager-panel .dsg-manager-title{margin-bottom:10px;}
.dsg-admin-manager-loading{padding:22px 10px;text-align:center;font-size:13px;opacity:.72;}
@media(max-width:600px){.dsg-admin-modal-tab{min-height:42px;padding:7px 5px;font-size:12px}.dsg-admin-manager-panel .dsg-manager-modal{padding:9px;}}
</style>
<script data-cfasync="false" type="text/javascript">
(function($){
    var dsgManagerEnabled = <?php echo $showDsgManager ? 'true' : 'false'; ?>;

    function dsgReadTarget($box){
        var raw = $box.find('#admin_pro_details [data-target]').first().attr('data-target');
        if(!raw) raw = $box.find('[data-target]').first().attr('data-target');
        var target = parseInt(raw,10) || 0;
        if(target > 0) return target;
        var clickText = $box.closest('.modal_content').find('.modal_top_menu [onclick*="getProfile("]').first().attr('onclick') || '';
        var match = clickText.match(/getProfile\s*\(\s*(\d+)\s*\)/);
        return match ? (parseInt(match[1],10) || 0) : 0;
    }

    function dsgInstallAdminModalTabs($box){
        if(!dsgManagerEnabled || !$box.length || $box.attr('data-dsg-tabs') === '1') return;
        var $options = $box.find('#admin_pro_details').first();
        if(!$options.length) return;
        var targetId = dsgReadTarget($box);
        if(!targetId) return;
        $box.attr('data-dsg-tabs','loading');
        var $bar = $('<div class="dsg-admin-modal-tabs" role="tablist" aria-label="خيارات وإدارة بيانات العضو">' +
            '<button type="button" class="dsg-admin-modal-tab active" data-dsg-admin-view="options">خيارات</button>' +
            '<span class="dsg-admin-modal-divider" aria-hidden="true"></span>' +
            '<button type="button" class="dsg-admin-modal-tab" data-dsg-admin-view="manager">إدارة بيانات العضو</button>' +
            '</div>');
        var $panel = $('<div class="dsg-admin-manager-panel" aria-live="polite"><div class="dsg-admin-manager-loading">جارٍ التحقق من صلاحية إدارة بيانات العضو...</div></div>');
        $options.before($bar);
        $options.after($panel);
        $.post('addons/DSG_Admin_User_Manager/system/edituser_simple.php',{
            target:targetId,inline:1,token:typeof utk !== 'undefined' ? utk : ''
        },function(markup){
            if(typeof markup !== 'string' || markup.indexOf('dsg-manager-modal') === -1){
                $bar.remove();$panel.remove();$box.attr('data-dsg-tabs','');return;
            }
            $panel.html(markup);
            $box.attr('data-dsg-tabs','1').attr('data-dsg-target',targetId);
            $options.show();$panel.hide();
        }).fail(function(){
            $bar.remove();$panel.remove();$box.attr('data-dsg-tabs','');
        });
    }

    function dsgScanAdminModals(root){
        var $root = $(root || document);
        $root.find('#madminuser').addBack('#madminuser').each(function(){dsgInstallAdminModalTabs($(this));});
    }

    function dsgProfileTarget($profile){
        var clickText = $profile.find('.modal_top_menu [onclick*="getActions("]').first().attr('onclick') || '';
        var match = clickText.match(/getActions\s*\(\s*(\d+)\s*\)/);
        if(match) return parseInt(match[1],10) || 0;
        var ownId = $profile.find('.modal_top_menu .get_info[data], .modal_top_menu .get_info[data-user], .get_info[data]').first();
        var raw = ownId.attr('data-user') || ownId.attr('data') || '';
        var parsed = parseInt(raw,10) || 0;
        if(parsed > 0) return parsed;
        // CodyChat's global user_id is the open profile's owner only when
        // getActions() is absent (the member is viewing their own profile).
        if(typeof user_id !== 'undefined') return parseInt(user_id,10) || 0;
        return 0;
    }

    function dsgFormatLikes(value){
        var number = parseInt(value,10) || 0;
        // Match PHP number_format() used by CodyChat's native profile element.
        return String(number).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function dsgUpdateOneProfileLike($profile, force){
        if(!$profile || !$profile.length) return;
        var targetId = dsgProfileTarget($profile);
        if(targetId <= 0) return;
        var $like = $profile.find('#profile_like #plikepro').first();
        if(!$like.length) return;
        if(!force && parseInt($profile.attr('data-dsg-combined-like-target'),10) === targetId && $profile.attr('data-dsg-combined-like-loaded') === '1') return;
        if($profile.attr('data-dsg-combined-like-loading') === '1') return;
        $profile.attr('data-dsg-combined-like-loading','1');
        $.post('addons/DSG_Admin_User_Manager/system/action.php',{
            action:'get_combined_profile_likes',target:targetId,token:typeof utk !== 'undefined' ? utk : ''
        },function(result){
            if(!result || result.code != 1 || result.total_likes === undefined) return;
            var $currentLike = $profile.find('#profile_like #plikepro').first();
            if(!$currentLike.length) return;
            $currentLike.find('.plike_count').first().text(dsgFormatLikes(result.total_likes));
            $currentLike.attr('data-dsg-native-likes',String(result.native_likes || 0));
            $currentLike.attr('data-dsg-admin-bonus',String(result.admin_bonus || 0));
            $profile.attr('data-dsg-combined-like-target',targetId).attr('data-dsg-combined-like-loaded','1');
        },'json').always(function(){
            $profile.removeAttr('data-dsg-combined-like-loading');
        });
    }

    function dsgScanProfileLikes(root, force){
        var $root = $(root || document);
        $root.find('.profile_wrap').addBack('.profile_wrap').each(function(){dsgUpdateOneProfileLike($(this),!!force);});
    }

    function dsgRefreshNativeLikeLeaderboard($container, force){
        if(!$container || !$container.length) return;
        if(!force && $container.attr('data-dsg-combined-like-loaded') === '1') return;
        if($container.attr('data-dsg-combined-like-loading') === '1') return;
        $container.attr('data-dsg-combined-like-loading','1');
        $.post('addons/DSG_Admin_User_Manager/system/action.php',{
            action:'get_combined_like_leaderboard',token:typeof utk !== 'undefined' ? utk : ''
        },function(result){
            if(!result || result.code != 1 || typeof result.html !== 'string') return;
            // Replace the content inside CodyChat's original leaderboard ID.
            // No extra leaderboard section is added to the page.
            $container.html(result.html);
            $container.attr('data-dsg-combined-like-loaded','1');
        },'json').always(function(){
            $container.removeAttr('data-dsg-combined-like-loading');
        });
    }

    function dsgScanLikeLeaderboard(root, force){
        var $root = $(root || document);
        var $containers = $root.find('#like_leaderboard_content').addBack('#like_leaderboard_content');
        var $parent = $root.closest('#like_leaderboard_content');
        if($parent.length) $containers = $containers.add($parent);
        $containers.each(function(){dsgRefreshNativeLikeLeaderboard($(this),!!force);});
    }

    $(document).off('click.dsgAdminModalTabs','.dsg-admin-modal-tab')
        .on('click.dsgAdminModalTabs','.dsg-admin-modal-tab',function(){
            var view = $(this).attr('data-dsg-admin-view');
            var $box = $(this).closest('#madminuser');
            var $options = $box.find('#admin_pro_details').first();
            var $panel = $box.find('.dsg-admin-manager-panel').first();
            $box.find('.dsg-admin-modal-tab').removeClass('active');
            $(this).addClass('active');
            if(view === 'manager'){$options.hide();$panel.show();}
            else{$panel.hide();$options.show();}
        });

    // A member's ordinary like click remains handled by CodyChat. Once its native
    // request completes, refresh the same profile count and native leaderboard.
    $(document).off('click.dsgCombinedLike','#profile_like #plikepro')
        .on('click.dsgCombinedLike','#profile_like #plikepro',function(){
            var $profile = $(this).closest('.profile_wrap');
            // Retry after the native boom_request finishes; the count query is
            // read-only and will always reflect the committed native row state.
            setTimeout(function(){
                dsgUpdateOneProfileLike($profile,true);
                dsgScanLikeLeaderboard(document,true);
            },700);
            setTimeout(function(){
                dsgUpdateOneProfileLike($profile,true);
                dsgScanLikeLeaderboard(document,true);
            },1500);
        });

    $(document).on('dsg:statUpdated',function(event,targetId,stat,newValue){
        var target = parseInt(targetId,10) || 0;
        $('.profile_wrap').each(function(){
            var $profile = $(this);
            if(target > 0 && dsgProfileTarget($profile) !== target) return;
            if(stat === 'level') $profile.find('.plevel_count').text(String(newValue));
            if(stat === 'likes') dsgUpdateOneProfileLike($profile,true);
        });
        if(stat === 'likes') dsgScanLikeLeaderboard(document,true);
    });

    $(function(){
        dsgScanAdminModals(document);
        dsgScanProfileLikes(document,false);
        dsgScanLikeLeaderboard(document,false);
        if(window.MutationObserver && document.body){
            var observer = new MutationObserver(function(mutations){
                mutations.forEach(function(mutation){
                    if(!mutation.addedNodes) return;
                    $(mutation.addedNodes).each(function(){
                        if(this.nodeType !== 1) return;
                        dsgScanAdminModals(this);
                        dsgScanProfileLikes(this,false);
                        dsgScanLikeLeaderboard(this,false);
                        var $profile = $(this).closest('.profile_wrap');
                        if($profile.length) dsgUpdateOneProfileLike($profile,false);
                        var $leaderboard = $(this).closest('#like_leaderboard_content');
                        if($leaderboard.length) dsgScanLikeLeaderboard($leaderboard,false);
                    });
                });
            });
            observer.observe(document.body,{childList:true,subtree:true});
        }
    });
})(jQuery);
</script>
