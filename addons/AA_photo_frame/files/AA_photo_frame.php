<?php
require_once(BOOM_PATH . '/addons/AA_photo_frame/system/addons_function.php');
include(addonsLang('AA_photo_frame'));

$aaFramePayload = array(
    'FrameUser' => array(),
    'FrameFiles' => aaFrameList(),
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

    function frameExists(name){
        if(!name) return false;
        var files = frameData.FrameFiles || [];
        // Older cached payloads may not carry FrameFiles; validate against the
        // server-side file list whenever it is present.
        return Object.prototype.hasOwnProperty.call(frameData, 'FrameFiles') ? files.indexOf(String(name)) !== -1 : true;
    }
    function ownFrame(userId){
        var found = null;
        (frameData.FrameUser || []).some(function(item){
            if(String(item.user_id) === String(userId) && frameExists(item.frame_name)){
                found = item.frame_name;
                return true;
            }
            return false;
        });
        return found;
    }
    function frameSizeForPlace(rule, place){
        var sizes = rule.place_sizes || {};
        var key = (place === 'daily' || place === 'stories') ? 'daily_stories' : place;
        var size = parseInt(sizes[key],10) || parseInt(rule.frame_size,10) || 140;
        return Math.max(105, Math.min(220, size));
    }
    function frameSizeForName(name, place){
        var size = 140;
        (frameData.FrameRules || []).some(function(rule){
            if(String(rule.frame_name) === String(name)){
                size = frameSizeForPlace(rule, place);
                return true;
            }
            return false;
        });
        return size;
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
            if(ranks.indexOf(String(rank)) !== -1 && places.indexOf(place) !== -1 && frameExists(rule.frame_name)){
                found = {name:rule.frame_name, size:frameSizeForPlace(rule, place)};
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
        var rankKnown = rank !== null && typeof rank !== 'undefined' && rank !== '';
        host.classList.add('aa-frame-host');
        var logRow = host.closest('.ch_logs');
        if(logRow) logRow.classList.add('aa-frame-overflow');
        var privateRow = host.closest('.privlog');
        if(privateRow) privateRow.classList.add('aa-frame-overflow');
        // Avoid briefly showing a personal frame before the user's rank-specific
        // rule arrives from the metadata endpoint.
        if(!rankKnown && !hasMeta && (frameData.FrameRules || []).length){
            if(place !== 'chat'){
                var pendingBadge = directChild(host, 'aa-level-badge');
                if(pendingBadge) pendingBadge.remove();
            }
            return;
        }
        var selectedRule = rankKnown ? ruleFrame(rank, place) : null;
        var selectedName = selectedRule ? selectedRule.name : ownFrame(userId);
        var selectedSize = selectedName ? frameSizeForName(selectedName, place) : 140;
        var settings = frameData.LevelSettings || {};
        var levelValue = parseInt(level,10) || 0;
        // The level number belongs to the public chat only, never online lists,
        // profile, private messages, news, comments, or story avatars.
        var levelEnabled = place === 'chat' && parseInt(settings.level_enabled,10) === 1 && levelValue > 0 && (typeof useLevel === 'undefined' || parseInt(useLevel,10) !== 0);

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
                currentBadge.className = 'aa-level-badge lite_olay';
                host.appendChild(currentBadge);
            }
            currentBadge.classList.add('lite_olay');
            if(currentBadge.textContent !== String(levelValue)) currentBadge.textContent = String(levelValue);
            currentBadge.setAttribute('aria-label','Level ' + levelValue);
            currentBadge.style.setProperty('--aa-level-x', (parseInt(settings.level_x,10) || 0) + 'px');
            currentBadge.style.setProperty('--aa-level-y', (parseInt(settings.level_y,10) || 0) + 'px');
            currentBadge.style.setProperty('--aa-level-scale', (Math.max(55,Math.min(180,parseInt(settings.level_scale,10) || 100)) / 100));
            currentBadge.style.setProperty('--aa-level-font', (Math.max(7,Math.min(18,parseInt(settings.level_font,10) || 10))) + 'px');
            currentBadge.style.setProperty('--aa-level-height', Math.max(12,Math.min(30,parseInt(settings.level_height,10) || 17)) + 'px');
            currentBadge.style.setProperty('--aa-level-radius', Math.max(0,Math.min(24,isNaN(parseInt(settings.level_radius,10)) ? 20 : parseInt(settings.level_radius,10))) + 'px');
        }
        else if(currentBadge){ currentBadge.remove(); }
    }
    function numericId(value){
        if(value === null || typeof value === 'undefined') return '';
        var str = String(value).trim();
        return /^\d+$/.test(str) ? str : '';
    }
    function userIdFrom(host){
        if(!host) return '';
        if(host.classList && host.classList.contains('private_avatar')){
            var privateAvatar = host.querySelector('.avatar_private.get_info[data]');
            var privateOwner = privateAvatar ? numericId(privateAvatar.getAttribute('data')) : '';
            if(privateOwner) return privateOwner;
        }
        var node = host;
        for(var depth=0; node && depth<5; depth++, node=node.parentElement){
            var id = numericId(node.getAttribute('data-user-id')) || numericId(node.getAttribute('data-user')) || numericId(node.getAttribute('data-id')) || numericId(node.getAttribute('data'));
            if(id) return id;
            var elementId = node.id || '';
            var prefixed = elementId.match(/^(?:mfriend|mignore|roomstaff|ruaction|mrequest|user|member)(\d+)$/i);
            if(prefixed) return prefixed[1];
            var click = node.getAttribute('onclick') || '';
            var clickMatch = click.match(/getProfile\s*\(\s*['"]?(\d+)/i);
            if(clickMatch) return clickMatch[1];
        }
        var child = host.querySelector('[data-user-id],[data-user],[data-id],[data].get_info,.get_info[data]');
        if(child){
            return numericId(child.getAttribute('data-user-id')) || numericId(child.getAttribute('data-user')) || numericId(child.getAttribute('data-id')) || numericId(child.getAttribute('data'));
        }
        if(host.closest('.profile_wrap') && window.AAFrameProfileTarget && /^\d+$/.test(String(window.AAFrameProfileTarget))) return String(window.AAFrameProfileTarget);
        if(host.closest('#proav') && window.user_id && /^\d+$/.test(String(window.user_id))) return String(window.user_id);
        return '';
    }
    function ensureAvatarImageHost(image, className, userId, rank, level){
        if(!image) return null;
        var host = image.parentElement;
        if(!host || !host.classList.contains(className)){
            host = document.createElement('span');
            host.className = className;
            image.parentNode.insertBefore(host, image);
            host.appendChild(image);
        }
        if(userId !== null && typeof userId !== 'undefined' && String(userId) !== '') host.setAttribute('data-user-id', String(userId));
        else host.removeAttribute('data-user-id');
        if(rank !== null && typeof rank !== 'undefined' && String(rank) !== '') host.setAttribute('data-rank', String(rank));
        else host.removeAttribute('data-rank');
        if(level !== null && typeof level !== 'undefined' && String(level) !== '') host.setAttribute('data-level', String(level));
        else host.removeAttribute('data-level');
        return host;
    }
    function storyViewerHost(){
        var image = document.getElementById('rw_story_avatar');
        if(!image) return null;
        var wrapper = image.parentElement;
        if(!wrapper || !wrapper.classList.contains('aa-story-viewer-avatar')){
            wrapper = document.createElement('span');
            wrapper.className = 'aa-story-viewer-avatar';
            image.parentNode.insertBefore(wrapper, image);
            wrapper.appendChild(image);
        }
        var stories = window.rwStories || [];
        var index = parseInt(window.rwStoryIndex,10) || 0;
        var current = stories[index] || null;
        var ownerId = current && current.user_id ? current.user_id : (window.rwStoryOwner || '');
        if(ownerId) wrapper.setAttribute('data-user-id', String(ownerId));
        else wrapper.removeAttribute('data-user-id');
        return wrapper;
    }
    function collectExternalTargets(){
        var targets = [];
        document.querySelectorAll('.post_avatar[data],.post_avatar[data-user]').forEach(function(host){
            targets.push({host:host, place:host.closest('.gen_box') ? 'daily' : 'social'});
        });
        document.querySelectorAll('.reply_avatar[data],.reply_avatar[data-user]').forEach(function(host){ targets.push({host:host, place:'comments'}); });
        document.querySelectorAll('.puser_avatar[data],.puser_avatar[data-user]').forEach(function(host){ targets.push({host:host, place:'leaderboard'}); });
        document.querySelectorAll('.ulist_avatar').forEach(function(container){
            var item = container.closest('.ulist_item');
            var rowId = item ? (item.id || '') : '';
            var place = /^mfriend\d+$/i.test(rowId) ? 'friends' : 'categories';
            var image = container.querySelector('img');
            var id = userIdFrom(container);
            var host = ensureAvatarImageHost(image, 'aa-category-avatar-wrap', id, null, null);
            if(host) targets.push({host:host, place:place});
        });
        document.querySelectorAll('.user_square_elem[data-id] img.avatar_friends').forEach(function(image){
            var square = image.closest('.user_square_elem');
            if(!square) return;
            var wrapper = image.parentElement;
            if(!wrapper || !wrapper.classList.contains('aa-avatar-square-wrap')){
                wrapper = document.createElement('span');
                wrapper.className = 'aa-avatar-square-wrap';
                wrapper.setAttribute('data-user-id', square.getAttribute('data-id') || '');
                image.parentNode.insertBefore(wrapper, image);
                wrapper.appendChild(image);
            }
            square.classList.add('aa-frame-square-overflow');
            targets.push({host:wrapper, place:'friends'});
        });
        document.querySelectorAll('.aa-avatar-square-wrap[data-user-id]').forEach(function(host){
            if(!host.closest('.user_square_elem')) targets.push({host:host, place:'friends'});
        });
        document.querySelectorAll('.private_avatar').forEach(function(container){
            var image = container.querySelector('.avatar_private.get_info[data]');
            if(!image) return;
            var host = ensureAvatarImageHost(image, 'aa-private-avatar-wrap', image.getAttribute('data'), null, null);
            if(host) targets.push({host:host, place:'private'});
        });
        document.querySelectorAll('.profile_wrap .profile_avatar .avatar_spin,#proav .avatar_spin,.profile_avatar[data-user] .avatar_spin,.profile_avatar[data-user-id] .avatar_spin').forEach(function(host){ targets.push({host:host, place:'profile'}); });
        document.querySelectorAll('.aa-header-avatar-wrap[data-user-id]').forEach(function(host){ targets.push({host:host, place:'header'}); });
        document.querySelectorAll('.aa-action-avatar-wrap[data-user-id]').forEach(function(host){ targets.push({host:host, place:'profile'}); });
        document.querySelectorAll('.aa-menu-avatar-wrap[data-user-id]').forEach(function(host){ targets.push({host:host, place:'header'}); });
        document.querySelectorAll('.cqav[data-user-id]').forEach(function(host){ targets.push({host:host, place:'chat'}); });
        document.querySelectorAll('.rw-story-user[data-user] .rw-story-ring').forEach(function(host){ targets.push({host:host, place:'stories'}); });
        var viewer = storyViewerHost();
        if(viewer) targets.push({host:viewer, place:'stories'});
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
        document.querySelectorAll('.user_item .user_item_avatar').forEach(function(container){
            var owner = container.closest('.user_item');
            if(!owner) return;
            var image = container.querySelector('img.acav') || container.querySelector('img');
            var userId = owner.getAttribute('data-id') || owner.getAttribute('data-user-id') || '';
            var rank = owner.getAttribute('data-rank');
            var level = owner.getAttribute('data-level');
            var host = ensureAvatarImageHost(image, 'aa-online-avatar-wrap', userId, rank, level);
            if(host) setAvatarFrame(host, userId, rank, level, 'list');
        });
        document.querySelectorAll('.chat_avatar[data-id]').forEach(function(container){
            var image = container.querySelector('.cavatar');
            var userId = container.getAttribute('data-id') || '';
            var rank = container.getAttribute('data-rank');
            var level = container.getAttribute('data-level');
            var host = ensureAvatarImageHost(image, 'aa-chat-avatar-wrap', userId, rank, level);
            if(host) setAvatarFrame(host, userId, rank, level, 'chat');
        });
        var targets = collectExternalTargets();
        var needMeta = [];
        targets.forEach(function(target){
            var id = userIdFrom(target.host);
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
        if(typeof boomAddCss === 'function') boomAddCss('addons/AA_photo_frame/files/frame.css?v=8');
        if($.ajaxPrefilter){
            $.ajaxPrefilter(function(options, originalOptions){
                var url = String(options.url || '');
                if(url.indexOf('system/box/profile.php') === -1) return;
                var data = (originalOptions && originalOptions.data) || options.data || {};
                var target = (typeof data === 'object') ? data.target : ((String(data).match(/(?:^|&)target=(\d+)/) || [])[1]);
                if(target && /^\d+$/.test(String(target))) window.AAFrameProfileTarget = String(target);
            });
        }
        scanFrames();
        if(window.MutationObserver && document.body){
            var observer = new MutationObserver(function(){ queueScan(); });
            observer.observe(document.body, {childList:true, subtree:true, attributes:true, attributeFilter:['src','data','data-id','data-user','data-user-id','data-rank','data-level']});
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
