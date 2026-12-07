<?php
require_once(BOOM_PATH . '/addons/AA_photo_frame/system/addons_function.php');
include(addonsLang('AA_photo_frame'));

$aaFramePayload = array(
    'FrameUser' => array(),
    'FrameRules' => aaFrameGetRules(),
    'LevelSettings' => aaFrameGetLevelSettings(),
    'UserMeta' => array()
);
$aaFrameQuery = $mysqli->query("SELECT user_id, frame_name FROM photo_frames");
if($aaFrameQuery){
    while($aaFrameRow = $aaFrameQuery->fetch_assoc()) $aaFramePayload['FrameUser'][] = $aaFrameRow;
    $aaFrameQuery->free();
}
?>
<script data-cfasync="false" type="text/javascript">
window.AAFramePayload = <?php echo json_encode($aaFramePayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
(function($){
    'use strict';
    var frameData = window.AAFramePayload || {FrameUser:[], FrameRules:[], LevelSettings:{}, UserMeta:{}};
    var metaPending = {};
    var scanQueued = false;

    function ownFrame(userId){
        var found = null;
        (frameData.FrameUser || []).some(function(item){
            if(String(item.user_id) === String(userId)){ found = item.frame_name; return true; }
            return false;
        });
        return found;
    }
    function ruleFrame(rank, place){
        var found = null;
        (frameData.FrameRules || []).some(function(rule){
            var ranks = (rule.ranks || []).map(function(v){ return String(v); });
            var rankPlaces = rule.rank_places || {};
            var places = rankPlaces[String(rank)] || [];
            // Backward compatibility for older cached payloads without per-rank mappings.
            if(!Object.prototype.hasOwnProperty.call(rankPlaces, String(rank)) && ranks.indexOf(String(rank)) !== -1){
                places = rule.places || [];
            }
            if(ranks.indexOf(String(rank)) !== -1 && places.indexOf(place) !== -1){
                found = {name:rule.frame_name, size:parseInt(rule.frame_size,10) || 140};
                return true;
            }
        });
        return found;
    }
    function directChild(host, className){
        for(var i=0;i<host.children.length;i++){
            if(host.children[i].classList && host.children[i].classList.contains(className)) return host.children[i];
        }
        return null;
    }
    function setAvatarFrame(host, userId, rank, level, place){
        if(!host || !userId) return;
        var metaSet = (frameData.UserMeta || {});
        var hasMeta = Object.prototype.hasOwnProperty.call(metaSet, String(userId));
        var meta = hasMeta ? metaSet[String(userId)] : {};
        if(rank === null || typeof rank === 'undefined' || rank === '') rank = hasMeta ? meta.rank : null;
        if(level === null || typeof level === 'undefined' || level === '') level = hasMeta ? meta.level : 0;
        var selectedRule = rank === null ? null : ruleFrame(rank, place);
        var selectedName = selectedRule ? selectedRule.name : ownFrame(userId);
        var selectedSize = selectedRule ? selectedRule.size : 140;
        var settings = frameData.LevelSettings || {};
        var levelValue = parseInt(level,10) || 0;
        var levelEnabled = parseInt(settings.level_enabled,10) === 1 && levelValue > 0 && (typeof useLevel === 'undefined' || parseInt(useLevel,10) !== 0);

        host.classList.add('aa-frame-host');
        var currentFrame = directChild(host, 'aa-photo-frame');
        if(selectedName){
            if(!currentFrame){
                currentFrame = document.createElement('img');
                currentFrame.className = 'aa-photo-frame';
                currentFrame.alt = '';
                currentFrame.setAttribute('aria-hidden','true');
                host.appendChild(currentFrame);
            }
            var wantedSrc = 'addons/AA_photo_frame/files/frame/' + encodeURIComponent(selectedName);
            if(currentFrame.getAttribute('data-frame-name') !== selectedName){
                currentFrame.src = wantedSrc;
                currentFrame.setAttribute('data-frame-name', selectedName);
            }
            currentFrame.style.setProperty('--aa-frame-size', selectedSize + '%');
            currentFrame.setAttribute('data-frame-size', String(selectedSize));
        }
        else if(currentFrame){ currentFrame.remove(); }

        var currentBadge = directChild(host, 'aa-level-badge');
        if(selectedName && levelEnabled){
            if(!currentBadge){
                currentBadge = document.createElement('span');
                currentBadge.className = 'aa-level-badge';
                host.appendChild(currentBadge);
            }
            if(currentBadge.textContent !== String(levelValue)) currentBadge.textContent = String(levelValue);
            currentBadge.setAttribute('aria-label','Level ' + levelValue);
            currentBadge.style.setProperty('--aa-level-x', (parseInt(settings.level_x,10) || 0) + 'px');
            currentBadge.style.setProperty('--aa-level-y', (parseInt(settings.level_y,10) || 0) + 'px');
            currentBadge.style.setProperty('--aa-level-scale', (Math.max(55,Math.min(180,parseInt(settings.level_scale,10) || 100)) / 100));
            currentBadge.style.setProperty('--aa-level-font', (Math.max(7,Math.min(18,parseInt(settings.level_font,10) || 10))) + 'px');
        }
        else if(currentBadge){ currentBadge.remove(); }
    }
    function userIdFrom(host){
        if(!host) return '';
        var id = host.getAttribute('data-user-id') || host.getAttribute('data-id') || host.getAttribute('data');
        if(!id){
            var child = host.querySelector('[data-user-id],[data-id],[data].get_info,.get_info[data]');
            if(child) id = child.getAttribute('data-user-id') || child.getAttribute('data-id') || child.getAttribute('data');
        }
        return id ? String(id).replace(/[^0-9]/g,'') : '';
    }
    function collectExternalTargets(){
        var targets = [];
        document.querySelectorAll('.post_avatar[data]').forEach(function(host){ targets.push({host:host, place:'social'}); });
        document.querySelectorAll('.reply_avatar[data]').forEach(function(host){ targets.push({host:host, place:'comments'}); });
        document.querySelectorAll('.puser_avatar[data]').forEach(function(host){ targets.push({host:host, place:'leaderboard'}); });
        document.querySelectorAll('.ulist_avatar[data-user-id],.ulist_avatar[data]').forEach(function(host){ targets.push({host:host, place:'friends'}); });
        document.querySelectorAll('.aa-avatar-square-wrap[data-user-id]').forEach(function(host){ targets.push({host:host, place:'friends'}); });
        document.querySelectorAll('.private_avatar').forEach(function(host){ targets.push({host:host, place:'private'}); });
        document.querySelectorAll('.profile_avatar[data-user-id] .avatar_spin').forEach(function(host){ targets.push({host:host, place:'profile', owner:host.closest('.profile_avatar')}); });
        document.querySelectorAll('.aa-header-avatar-wrap[data-user-id]').forEach(function(host){ targets.push({host:host, place:'header'}); });
        document.querySelectorAll('.aa-action-avatar-wrap[data-user-id]').forEach(function(host){ targets.push({host:host, place:'profile'}); });
        document.querySelectorAll('.aa-menu-avatar-wrap[data-user-id]').forEach(function(host){ targets.push({host:host, place:'header'}); });
        document.querySelectorAll('.cqav[data-user-id]').forEach(function(host){ targets.push({host:host, place:'chat'}); });
        return targets;
    }
    function requestUserMeta(ids){
        var fresh = [];
        ids.forEach(function(id){
            if(id && !(frameData.UserMeta || {})[String(id)] && !metaPending[String(id)]){
                metaPending[String(id)] = true;
                fresh.push(String(id));
            }
        });
        if(!fresh.length) return;
        for(var start=0; start<fresh.length; start+=150){
            (function(batch){
                $.post('addons/AA_photo_frame/system/api.php', {token:utk, user_ids:batch}, function(response){
                    try{
                        var result = JSON.parse(response);
                        frameData.UserMeta = frameData.UserMeta || {};
                        $.extend(frameData.UserMeta, result.UserMeta || {});
                        batch.forEach(function(id){
                            if(!Object.prototype.hasOwnProperty.call(frameData.UserMeta, String(id))) frameData.UserMeta[String(id)] = {rank:null, level:0};
                            delete metaPending[String(id)];
                        });
                        scanFrames();
                    }catch(e){ batch.forEach(function(id){ delete metaPending[String(id)]; }); }
                }).fail(function(){
                    batch.forEach(function(id){ delete metaPending[String(id)]; });
                });
            })(fresh.slice(start, start+150));
        }
    }
    function scanFrames(){
        document.querySelectorAll('.user_item .user_item_avatar').forEach(function(host){
            var owner = host.closest('.user_item');
            if(!owner) return;
            setAvatarFrame(host, owner.getAttribute('data-id'), owner.getAttribute('data-rank'), owner.getAttribute('data-level'), 'list');
        });
        document.querySelectorAll('.chat_avatar[data-id]').forEach(function(host){
            setAvatarFrame(host, host.getAttribute('data-id'), host.getAttribute('data-rank'), host.getAttribute('data-level'), 'chat');
        });
        var targets = collectExternalTargets();
        var needMeta = [];
        targets.forEach(function(target){
            var id = target.owner ? target.owner.getAttribute('data-user-id') : userIdFrom(target.host);
            if(!id) return;
            var meta = (frameData.UserMeta || {})[String(id)];
            var hostRank = target.host.getAttribute('data-rank');
            var hostLevel = target.host.getAttribute('data-level');
            if(!meta && (hostRank === null || hostRank === '' || hostLevel === null || hostLevel === '')) needMeta.push(id);
            setAvatarFrame(target.host, id,
                hostRank !== null && hostRank !== '' ? hostRank : (meta ? meta.rank : null),
                hostLevel !== null && hostLevel !== '' ? hostLevel : (meta ? meta.level : null),
                target.place
            );
        });
        requestUserMeta(needMeta);
    }
    function queueScan(){
        if(scanQueued) return;
        scanQueued = true;
        window.setTimeout(function(){ scanQueued = false; scanFrames(); }, 60);
    }
    window.AAFrameReloadData = function(){
        $.post('addons/AA_photo_frame/system/api.php', {token:utk}, function(response){
            try{
                var oldMeta = frameData.UserMeta || {};
                frameData = JSON.parse(response);
                frameData.UserMeta = frameData.UserMeta || {};
                $.extend(frameData.UserMeta, oldMeta);
                window.AAFramePayload = frameData;
                scanFrames();
            }catch(e){}
        });
    };
    $(document).ready(function(){
        if(typeof boomAddCss === 'function') boomAddCss('addons/AA_photo_frame/files/frame.css?v=5');
        scanFrames();
        if(window.MutationObserver && document.body){
            var observer = new MutationObserver(function(){ queueScan(); });
            observer.observe(document.body, {childList:true, subtree:true, attributes:true, attributeFilter:['src','data-id','data-user-id','data-rank','data-level']});
        }

        <?php if(boomAllow($addons['addons_access'])){ ?>
            <?php if(aaFrameStaffAllowed()){ ?>
                $('.avstaff').append("<div data='' onclick='showListFramesStaff(this)' class='avset avitem rcustom'><span class='list_icon'><i class='fa fa-image bgrad27'></i></span> <?php echo addslashes($lang['open_list_frame']); ?></div>");
            <?php } ?>
            $('.avself').append("<div data='' onclick='showListFrames(this)' class='avset avitem rcustom'><span class='list_icon'><i class='fa fa-image bgrad27'></i></span> <?php echo addslashes($lang['open_list_frame']); ?></div>");
        <?php } ?>

        window.showListFramesStaff = function(source){
            var target = $(source).attr('data');
            $.post('addons/AA_photo_frame/system/open_frames_staff.php', {target:target, token:utk}, function(response){
                if(response == 0) callSaved(system.error, 3); else showEmptyModal(response, 450);
            });
        };
        window.showListFrames = function(){
            $.post('addons/AA_photo_frame/system/open_frames.php', {token:utk}, function(response){
                if(response == 0) callSaved(system.error, 3); else showEmptyModal(response, 450);
            });
        };
        window.savePhotoFrame = function(frame){
            $.post('addons/AA_photo_frame/system/action.php', {set_photo_frame:frame, token:utk}, function(response){
                if(response == 1){ callSaved(system.saved, 1); window.AAFrameReloadData(); if(typeof userReload === 'function') userReload(1); }
                else callSaved(system.error, 3);
            });
        };
        window.delPhotoFrame = function(){
            $.post('addons/AA_photo_frame/system/action.php', {del_frame_target:1, token:utk}, function(response){
                if(response == 1){ callSaved(system.saved, 1); window.AAFrameReloadData(); if(typeof userReload === 'function') userReload(1); }
                else callSaved(system.error, 3);
            });
        };
        window.savePhotoFrameStaff = function(frame){
            var target = $('.found_user_frame').attr('data');
            $.post('addons/AA_photo_frame/system/action.php', {set_photo_frame_staff:frame, frame_target_staff:target, token:utk}, function(response){
                if(response == 1){ callSaved(system.saved, 1); window.AAFrameReloadData(); if(typeof userReload === 'function') userReload(1); }
                else callSaved(system.error, 3);
            });
        };
        window.delPhotoFrameStaff = function(){
            var target = $('.found_user_frame').attr('data');
            $.post('addons/AA_photo_frame/system/action.php', {del_frame_target_staff:target, token:utk}, function(response){
                if(response == 1){ callSaved(system.saved, 1); window.AAFrameReloadData(); if(typeof userReload === 'function') userReload(1); }
                else callSaved(system.error, 3);
            });
        };
    });
})(jQuery);
</script>
