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
.dsg-admin-like-badge{display:inline-flex;align-items:center;gap:5px;margin:4px 0 0 7px;padding:4px 8px;border:1px solid rgba(217,74,114,.25);border-radius:14px;background:rgba(217,74,114,.08);color:var(--tcolor,inherit);font-size:11px;line-height:1.4;vertical-align:middle;}
.dsg-admin-like-badge i{color:#d94a72;}
.dsg-admin-like-badge strong{font-weight:800;}
.dsg-admin-like-leaderboard{margin:14px 0 4px;padding:12px;border:1px solid rgba(120,120,120,.2);border-radius:10px;}
.dsg-admin-like-leaderboard-title{font-size:14px;font-weight:800;margin:0 0 10px;}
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
        // CodyChat's own-profile editor uses get_info with the current user ID.
        var ownId = $profile.find('.modal_top_menu .get_info[data], .modal_top_menu .get_info[data-user], .get_info[data]').first();
        var raw = ownId.attr('data-user') || ownId.attr('data') || '';
        return parseInt(raw,10) || 0;
    }

    function dsgUpdateOneProfileLike($profile, force){
        if(!$profile || !$profile.length) return;
        var targetId = dsgProfileTarget($profile);
        if(targetId <= 0) return;
        var $profileLike = $profile.find('#profile_like').first();
        if(!$profileLike.length) return;
        var existingTarget = parseInt($profile.attr('data-dsg-admin-like-target'),10) || 0;
        if(!force && existingTarget === targetId && $profile.attr('data-dsg-admin-like-loaded') === '1') return;
        if($profile.attr('data-dsg-admin-like-loading') === '1') return;
        $profile.attr('data-dsg-admin-like-loading','1');
        $.post('addons/DSG_Admin_User_Manager/system/action.php',{
            action:'get_admin_like_bonus',target:targetId,token:typeof utk !== 'undefined' ? utk : ''
        },function(result){
            if(!result || result.code != 1 || result.bonus === undefined) return;
            var bonus = String(result.bonus);
            var value = parseInt(bonus,10) || 0;
            var $badge = $profileLike.find('.dsg-admin-like-badge').first();
            if(value <= 0){
                $badge.remove();
            } else {
                if(!$badge.length){
                    $badge = $('<span class="dsg-admin-like-badge" title="رصيد الإعجابات الإدارية الإضافية فقط"><i class="fa fa-heart"></i><strong></strong><span>إدارية</span></span>');
                    var $nativeLike = $profileLike.find('#plikepro').first();
                    if($nativeLike.length) $nativeLike.after($badge); else $profileLike.append($badge);
                }
                $badge.find('strong').text(value.toLocaleString());
                $badge.attr('data-dsg-admin-like-value',bonus);
            }
            $profile.attr('data-dsg-admin-like-target',targetId).attr('data-dsg-admin-like-loaded','1');
        },'json').always(function(){
            $profile.removeAttr('data-dsg-admin-like-loading');
        });
    }

    function dsgScanProfileLikes(root, force){
        var $root = $(root || document);
        $root.find('.profile_wrap').addBack('.profile_wrap').each(function(){dsgUpdateOneProfileLike($(this),!!force);});
    }

    function dsgScanLikeLeaderboard(root, force){
        var $root = $(root || document);
        var $containers = $root.find('#like_leaderboard_content').addBack('#like_leaderboard_content');
        var $parentContainer = $root.closest('#like_leaderboard_content');
        if($parentContainer.length) $containers = $containers.add($parentContainer);
        $containers.each(function(){
            var $container = $(this);
            if($container.attr('data-dsg-admin-like-loading') === '1') return;
            var $section = $container.children('.dsg-admin-like-leaderboard').first();
            if($section.length && !force) return;
            if($section.length) $section.remove();
            $container.attr('data-dsg-admin-like-loading','1');
            $.post('addons/DSG_Admin_User_Manager/system/action.php',{
                action:'get_admin_like_leaderboard',token:typeof utk !== 'undefined' ? utk : ''
            },function(result){
                if(!result || result.code != 1 || typeof result.html !== 'string') return;
                var $newSection = $('<div class="dsg-admin-like-leaderboard"><div class="dsg-admin-like-leaderboard-title">ترتيب الإعجابات الإدارية الإضافية</div><div class="dsg-admin-like-leaderboard-content"></div></div>');
                $newSection.find('.dsg-admin-like-leaderboard-content').html(result.html);
                // Append a separate administrative ranking; CodyChat's original
                // likes leaderboard and any store-owned sections remain untouched.
                $container.append($newSection);
            },'json').always(function(){
                $container.removeAttr('data-dsg-admin-like-loading');
            });
        });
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
                        var $profileParent = $(this).closest('.profile_wrap');
                        if($profileParent.length) dsgUpdateOneProfileLike($profileParent,false);
                        var $leaderParent = $(this).closest('#like_leaderboard_content');
                        if($leaderParent.length) dsgScanLikeLeaderboard($leaderParent,false);
                    });
                });
            });
            observer.observe(document.body,{childList:true,subtree:true});
        }
    });
})(jQuery);
</script>
