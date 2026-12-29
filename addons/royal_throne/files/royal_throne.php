<?php
$rtStatus=$mysqli->query("SELECT setting_value FROM boom_rt_settings WHERE setting_key='enabled' LIMIT 1");
$rtEnabled=false;
if($rtStatus && $rtStatus->num_rows){$rtRow=$rtStatus->fetch_assoc();$rtEnabled=($rtRow['setting_value']==='1');}
if(boomAllow($addons['addons_access']) && $rtEnabled){ ?>
<script data-cfasync="false">
(function(){
    if(window.royalThroneMenuLoaded){ return; }
    window.royalThroneMenuLoaded = true;
    window.openRoyalThrone = function(){
        if(document.getElementById('royal-throne-host')){ return; }
        var center = document.getElementById('chat_center');
        if(!center){ return; }
        // #chat_center is the content area between the fixed chat bars. Only establish
        // a temporary containing block when its computed position is static.
        var previousInlinePosition = center.style.position;
        var changedPosition = window.getComputedStyle(center).position === 'static';
        if(changedPosition){ center.style.position = 'relative'; }
        var host = document.createElement('div');
        host.id = 'royal-throne-host';
        host.style.cssText = 'position:absolute;inset:0;z-index:500;background:rgba(10,15,25,.76);display:flex;align-items:stretch;justify-content:center;padding:0;overflow:hidden;';
        host.innerHTML = '<div style="position:relative;width:100%;height:100%;min-height:0;background:#fff;overflow:hidden;"><button type="button" id="royal-throne-close" aria-label="إغلاق العرش" style="position:absolute;top:8px;left:8px;z-index:5;width:36px;height:36px;border:0;border-radius:10px;background:#1e2430;color:#fff;font-size:22px;line-height:1;cursor:pointer;">×</button><iframe id="royal-throne-frame" name="royal-throne-frame" title="العرش الملكي" style="display:block;width:100%;height:100%;min-height:0;border:0;background:#fff;"></iframe><form id="royal-throne-post" method="post" action="addons/royal_throne/view.php" target="royal-throne-frame" style="display:none"><input type="hidden" name="token" value="'+String(window.utk || '')+'"></form></div>';
        center.appendChild(host);
        function closeRoyalThrone(){
            host.remove();
            if(changedPosition){ center.style.position = previousInlinePosition; }
        }
        host.querySelector('#royal-throne-close').addEventListener('click',closeRoyalThrone);
        host.addEventListener('click',function(e){if(e.target===host){closeRoyalThrone();}});
        host.querySelector('#royal-throne-post').submit();
    };

    function installRoyalOnlineRoster(){
        if(window.royalThroneRosterLoaded || !document.body){ return; }
        window.royalThroneRosterLoaded=true;
        var timer=null,requesting=false,again=false;
        function nodeIsRoyal(node){
            if(!node || node.nodeType!==1){ return false; }
            return node.id==='royal-online-section' || !!(node.closest && node.closest('#royal-online-section'));
        }
        function refreshRoster(){
            timer=null;
            if(requesting){ again=true; return; }
            var container=document.getElementById('container_user');
            if(!container){ return; }
            requesting=true;
            $.ajax({url:'addons/royal_throne/system/online_roster.php',type:'POST',cache:false,dataType:'json',data:{token:window.utk || ''}})
             .done(function(response){
                if(!response || response.ok!==true || !response.data){ return; }
                var current=document.getElementById('container_user');
                if(!current){ return; }
                var old=current.querySelector('#royal-online-section');
                if(!response.data.html){ if(old){old.remove();} return; }
                if(old && old.getAttribute('data-signature')===response.data.signature){
                    var existingOnAir=current.querySelector('.onairdj_user');
                    if(existingOnAir && old.previousElementSibling!==existingOnAir){existingOnAir.insertAdjacentElement('afterend',old);}
                    else if(!existingOnAir){var existingCount=current.querySelector('.user_count');if(existingCount && old.previousElementSibling!==existingCount){existingCount.insertAdjacentElement('afterend',old);}}
                    return;
                }
                var holder=document.createElement('div');
                holder.innerHTML=response.data.html;
                var section=holder.firstElementChild;
                if(!section){ return; }
                if(old){ old.remove(); }
                var onAir=current.querySelector('.onairdj_user');
                if(onAir){ onAir.insertAdjacentElement('afterend',section); }
                else {
                    var count=current.querySelector('.user_count');
                    if(count){ count.insertAdjacentElement('afterend',section); }
                    else { current.insertAdjacentElement('afterbegin',section); }
                }
             })
             .always(function(){
                requesting=false;
                if(again){ again=false; queueRefresh(); }
             });
        }

        // Preserve CodyChat's native on-air list; a royal holder who is also a DJ
        // remains in the original category and is additionally shown in this section.
        function queueRefresh(){
            if(timer){ clearTimeout(timer); }
            timer=setTimeout(refreshRoster,180);
        }
        function relevant(records){
            for(var i=0;i<records.length;i++){
                var record=records[i];
                var target=record.target && record.target.nodeType===1 ? record.target : record.target.parentElement;
                if(target && target.closest && target.closest('#royal-online-section')){ continue; }
                var inside=target && target.closest ? target.closest('#container_user') : null;
                if(inside){
                    var changed=[].slice.call(record.addedNodes || []).concat([].slice.call(record.removedNodes || []));
                    if(changed.length && changed.every(nodeIsRoyal)){ continue; }
                    return true;
                }
                var nodes=[].slice.call(record.addedNodes || []);
                for(var j=0;j<nodes.length;j++){
                    var node=nodes[j];
                    if(node.nodeType===1 && (node.id==='container_user' || (node.querySelector && node.querySelector('#container_user')))){ return true; }
                }
            }
            return false;
        }
        var observer=new MutationObserver(function(records){ if(relevant(records)){ queueRefresh(); } });
        observer.observe(document.body,{childList:true,subtree:true});
        queueRefresh();
    }

    $(document).ready(function(){
        appAppMenu('addons/royal_throne/files/crown.svg','العرش الملكي','openRoyalThrone();');
        installRoyalOnlineRoster();
    });
})();
</script>
<?php } ?>
