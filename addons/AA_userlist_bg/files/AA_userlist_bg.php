<?php
include(addonsLang('AA_userlist_bg'));
require_once BOOM_PATH . '/system/addon_menu_labels.php';
$aaBgStoreTitle = addonMenuLabelGet('AA_userlist_bg', 'متجر خلفية العضو في المتصلين');
?>
<style>
/* Paint the existing online-list row only; never change CodyChat row layout. */
.aa_ulbg_preview{width:100%;height:64px;margin-bottom:10px;border-radius:8px;border:1px solid rgba(255,255,255,.14);background-size:cover;background-position:center;background-repeat:no-repeat}
#chat_right_data .user_item.aa_ulbg_has_background{background-repeat:no-repeat!important;background-position:center center!important;background-size:cover!important;background-origin:border-box!important}
</style>
<script data-cfasync="false" type="text/javascript">
(function($){
    window.aaListBgData = {ok:0, users:[], personal:[], active:[], assets:[], rankBg:[]};
    window.aaListBgSaved = <?php echo json_encode($lang['list_bg_saved'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    window.aaListBgRemoved = <?php echo json_encode($lang['list_bg_removed'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    window.aaListBgError = <?php echo json_encode($lang['list_bg_error'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

    var refreshRequest = null;
    var refreshQueued = false;
    var refreshTimer = null;
    var lastRefresh = 0;
    var lastIdKey = '';
    var minRefresh = 4500;
    var observer = null;
    var panelObserver = null;

    function normalizeData(){
        if(!window.aaListBgData || !Array.isArray(window.aaListBgData.users)){
            window.aaListBgData = {ok:0, users:[], personal:[], active:[], assets:[], rankBg:[]};
        }
        ['users','personal','active','assets','rankBg'].forEach(function(key){
            if(!Array.isArray(window.aaListBgData[key])){ window.aaListBgData[key] = []; }
        });
    }

    function lookup(list, key, value){
        for(var i=0;i<list.length;i++){
            if(String(list[i][key]) === String(value)){ return list[i]; }
        }
        return null;
    }

    function userIdFromItem(item){
        var node = $(item);
        var userId = node.attr('data-id') || node.data('id') || node.find('.get_info').attr('data') || '';
        userId = String(userId).replace(/[^0-9]/g, '');
        return userId;
    }

    function fileUrl(file){
        return 'addons/AA_userlist_bg/files/background/' + encodeURIComponent(file);
    }

    /*
     * null means the API has not supplied this user's current data yet.
     * An empty string means the user is known and has no assigned background.
     * Keeping these states separate prevents a temporary API/list refresh from
     * clearing a background and making it flash back a moment later.
     */
    function resolveBackground(userId){
        normalizeData();
        if(!window.aaListBgData || window.aaListBgData.ok !== 1){ return null; }
        var user = lookup(window.aaListBgData.users, 'user_id', userId);
        if(!user){ return null; }

        /* Exactly match CodyChat userListRank(): room role for non-staff only. */
        var systemRank = parseInt(user.user_rank, 10) || 0;
        var roomRole = parseInt(user.user_role, 10) || 0;
        var type = (roomRole > 0 && systemRank < 70) ? 'room' : 'system';
        var value = type === 'room' ? roomRole : systemRank;
        for(var i=0;i<window.aaListBgData.rankBg.length;i++){
            var rank = window.aaListBgData.rankBg[i];
            if(rank.rank_type === type && String(rank.rank_value) === String(value) && rank.bg_file){
                return rank.bg_file;
            }
        }

        var active = lookup(window.aaListBgData.active, 'user_id', userId);
        if(active){
            var asset = lookup(window.aaListBgData.assets, 'bg_id', active.bg_id);
            if(asset && asset.bg_file){ return asset.bg_file; }
        }
        var personal = lookup(window.aaListBgData.personal, 'user_id', userId);
        if(personal && personal.bg_file){ return personal.bg_file; }
        return '';
    }

    function getInlineStyle(el, property){
        return {
            value: el.style.getPropertyValue(property),
            priority: el.style.getPropertyPriority(property)
        };
    }

    function saveOriginalStyle(node){
        if(node.data('aa-ulbg-original-style')){ return; }
        var el = node[0];
        node.data('aa-ulbg-original-style', {
            image:getInlineStyle(el, 'background-image'),
            size:getInlineStyle(el, 'background-size'),
            position:getInlineStyle(el, 'background-position'),
            repeat:getInlineStyle(el, 'background-repeat')
        });
    }

    function restoreStyle(el, property, saved){
        if(saved && saved.value){
            el.style.setProperty(property, saved.value, saved.priority || '');
        }
        else {
            el.style.removeProperty(property);
        }
    }

    window.aaListBgApplyItem = function(item){
        var node = $(item);
        if(!node.length || !node[0]){ return; }
        var userId = userIdFromItem(item);
        if(!userId){ return; }
        var file = resolveBackground(userId);
        if(file === null){ return; }

        if(file){
            var currentFile = node.attr('data-aa-ulbg-file') || '';
            var liveBackground = node[0].style.getPropertyValue('background-image') || '';
            if(currentFile === file && node.hasClass('aa_ulbg_has_background') && liveBackground.indexOf(encodeURIComponent(file)) !== -1){ return; }
            saveOriginalStyle(node);
            var url = fileUrl(file).replace(/"/g, '%22');
            var background = 'linear-gradient(90deg, rgba(0,0,0,.45), rgba(0,0,0,.12) 52%, rgba(0,0,0,.42)), url("' + url + '")';
            node[0].style.setProperty('background-image', background, 'important');
            node[0].style.setProperty('background-size', 'cover', 'important');
            node[0].style.setProperty('background-position', 'center center', 'important');
            node[0].style.setProperty('background-repeat', 'no-repeat', 'important');
            node.attr('data-aa-ulbg-file', file);
            node.addClass('aa_ulbg_has_background');
        }
        else if(node.hasClass('aa_ulbg_has_background')){
            var original = node.data('aa-ulbg-original-style') || {};
            restoreStyle(node[0], 'background-image', original.image);
            restoreStyle(node[0], 'background-size', original.size);
            restoreStyle(node[0], 'background-position', original.position);
            restoreStyle(node[0], 'background-repeat', original.repeat);
            node.removeData('aa-ulbg-original-style');
            node.removeAttr('data-aa-ulbg-file');
            node.removeClass('aa_ulbg_has_background');
        }
    };

    window.aaListBgApplyAll = function(){
        document.querySelectorAll('#chat_right_data .user_item').forEach(function(item){
            window.aaListBgApplyItem(item);
        });
    };

    function visibleIds(){
        var out = [];
        $('#chat_right_data .user_item').each(function(){
            var id = userIdFromItem(this);
            if(id && out.indexOf(id) === -1){ out.push(id); }
        });
        return out;
    }

    window.aaListBgRefresh = function(force){
        var ids = visibleIds();
        var idKey = ids.slice().sort(function(a,b){return parseInt(a,10)-parseInt(b,10);}).join(',');
        var now = Date.now();
        if(refreshRequest){ refreshQueued = true; return; }
        if(force !== true && idKey === lastIdKey && (now - lastRefresh) < minRefresh){
            window.aaListBgApplyAll();
            return;
        }
        lastIdKey = idKey;
        lastRefresh = now;

        /* Call even with an empty list: this preloads all rank bindings before
           the member panel opens, so re-opening the panel uses the warm cache. */
        refreshRequest = $.ajax({
            url:'addons/AA_userlist_bg/system/api.php',
            type:'post', cache:false, timeout:10000,
            data:{token:utk, ids:JSON.stringify(ids)}, dataType:'json'
        }).done(function(response){
            if(response && response.ok === 1){
                window.aaListBgData = response;
                window.aaListBgApplyAll();
            }
        }).always(function(){
            refreshRequest = null;
            if(refreshQueued){
                refreshQueued = false;
                window.aaListBgRefresh(true);
            }
        });
    };

    window.aaListBgSetPersonal = function(userId, file){
        normalizeData();
        window.aaListBgData.personal = window.aaListBgData.personal.filter(function(row){return String(row.user_id) !== String(userId);});
        if(file){ window.aaListBgData.personal.push({user_id:String(userId), bg_file:file}); }
        window.aaListBgApplyAll();
    };

    function scheduleRefresh(){
        /* Apply cached rank data in the same mutation turn to prevent a flash. */
        window.aaListBgApplyAll();
        clearTimeout(refreshTimer);
        refreshTimer = setTimeout(function(){ window.aaListBgRefresh(true); }, 500);
    }

    $(document).ready(function(){
        var target = document.getElementById('chat_right_data');
        if(target && window.MutationObserver){
            observer = new MutationObserver(function(mutations){
                var relevant = false;
                for(var i=0;i<mutations.length;i++){
                    if(mutations[i].addedNodes.length || mutations[i].removedNodes.length){ relevant = true; break; }
                }
                if(relevant){ scheduleRefresh(); }
            });
            observer.observe(target, {childList:true, subtree:true});
        }
        var rightPanel = document.getElementById('chat_right');
        if(rightPanel && window.MutationObserver){
            panelObserver = new MutationObserver(function(){
                if($(rightPanel).is(':visible')){
                    window.aaListBgApplyAll();
                    window.aaListBgRefresh(true);
                }
            });
            panelObserver.observe(rightPanel, {attributes:true, attributeFilter:['style','class']});
        }
        window.aaListBgRefresh(true);
        window.aaListBgApplyAll();
        /* Refresh occasionally for rank changes; current styles stay in place. */
        window.setInterval(function(){ window.aaListBgRefresh(false); }, 10000);
    });

    <?php if(boomAllow($addons['addons_access'])){ ?>
    $(document).ready(function(){
        <?php if(boomAllow($addons['custom1'])){ ?>
        if($('.avstaff .aa-ulbg-staff-menu').length === 0){
            $('.avstaff').append(
                "<div data='' onclick='showListBgBoxStaff(this)' class='avset avitem rcustom aa-ulbg-staff-menu'><span class='list_icon'><i class='fa fa-image bgrad24'></i></span> <?php echo addslashes($lang['open_list_bg']); ?></div>"
            );
        }
        <?php } ?>
        if($('.avself .aa-ulbg-self-menu').length === 0){
            $('.avself').append(
                "<div data='' onclick='showListBgBox(this)' class='avset avitem rcustom aa-ulbg-self-menu'><span class='list_icon'><i class='fa fa-image bgrad24'></i></span> <?php echo addslashes($lang['open_list_bg']); ?></div>"
            );
        }
        window.showListBgBoxStaff = function(source){
            var targetId = $(source).attr('data');
            $.post('addons/AA_userlist_bg/system/open_bg_staff.php', {target:targetId, token:utk}, function(response){
                if(!response || response == 0){ callSaved(aaListBgError, 3); }
                else { showEmptyModal(response, 390); }
            });
        };
        window.showListBgBox = function(){
            $.post('addons/AA_userlist_bg/system/open_bg.php', {token:utk}, function(response){
                if(!response || response == 0){ callSaved(aaListBgError, 3); }
                else { showEmptyModal(response, 440); }
            });
        };
    });
    <?php } ?>
})(jQuery);
</script>

<?php if(boomAllow($addons['addons_access'])){ ?>
<script data-cfasync="false" type="text/javascript">
$(function(){
    window.openAAListBgStore = function(){
        $.post('addons/AA_userlist_bg/system/open_bg.php', {token:utk}, function(response){
            if(!response || response == 0){ callSaved(aaListBgError, 3); }
            else { showAddonFullPage(response, 520, 'large'); }
        }).fail(function(){ callError(system.error); });
    };
    if(typeof addonStoreMenu === 'function'){
        addonStoreMenu('AA_userlist_bg', 50, 'addons/AA_userlist_bg/files/icon.png', <?php echo json_encode($aaBgStoreTitle, JSON_UNESCAPED_UNICODE); ?>, 'openAAListBgStore()');
    }
});
</script>
<?php } ?>
