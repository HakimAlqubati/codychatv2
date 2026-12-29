<?php
if(!defined('BOOM')){ die(); }
if(empty($data) || empty($data['user_id'])){ return; }
if((int)$data['user_roomid'] < 1){
    // The lobby has no mic window, but still tells the addon to revoke this member's old-room subscriptions.
    $micx_cleanup_token = setToken();
    ?>
    <script data-cfasync="false">(function(){var b=new URLSearchParams({token:<?php echo json_encode($micx_cleanup_token); ?>,op:'state'});fetch('addons/mic_studio/system/api.php',{method:'POST',body:b,credentials:'same-origin',cache:'no-store'}).catch(function(){});})();</script>
    <?php
    return;
}
$micx_mount = file_get_contents(__DIR__ . '/mount.html');
$micx_mount = str_replace('__TOKEN__', htmlspecialchars(setToken(), ENT_QUOTES, 'UTF-8'), $micx_mount);
$micx_mount = str_replace('__ROOM__', (string)(int)$data['user_roomid'], $micx_mount);
$micx_mount = str_replace('__USER__', (string)(int)$data['user_id'], $micx_mount);
?>
<script data-cfasync="false">
(function(){
  if(window.ccmxMicStudioBooted){return;}
  window.ccmxMicStudioBooted = true;
  function mountMicStudio(){
    var css = document.createElement('link');
    css.rel = 'stylesheet'; css.href = 'addons/mic_studio/files/mic-studio.css?v=1.0.6';
    document.head.appendChild(css);
    var holder = document.createElement('div');
    holder.innerHTML = <?php echo json_encode($micx_mount, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    while(holder.firstChild){ document.body.appendChild(holder.firstChild); }
    var script = document.createElement('script');
    script.src = 'addons/mic_studio/files/mic-studio.js?v=1.0.6';
    script.defer = true;
    document.body.appendChild(script);
  }
  if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountMicStudio, {once:true});
  else mountMicStudio();
})();
</script>
