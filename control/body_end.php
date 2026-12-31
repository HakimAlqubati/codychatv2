<?php
if(!defined('BOOM')){
	die();
}
include('box.php');
include('control/fonts.php');
if(boomLogged()){
	include('js/function_ranking.php');
}
 ?>
<script>
var system = <?php echo jsonSystemMessage(); ?>;
var notification = <?php echo jsonNotificationMessage(); ?>;
</script>
<script>
(function() {
  var isStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
  if (!isStandalone) return;
  try {
    if (sessionStorage.getItem('ons_pwa_splash_seen') === '1') return;
    sessionStorage.setItem('ons_pwa_splash_seen', '1');
  } catch (e) {
    return;
  }

  var style = document.createElement('style');
  style.id = 'ons-pwa-splash-style';
  style.textContent = [
    '#ons-pwa-splash{position:fixed;inset:0;z-index:2147483000;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:24px;text-align:center;direction:rtl;color:#fff;font-family:"Almarai",system-ui,sans-serif;background:radial-gradient(circle at 50% 30%,rgba(142,68,255,.38),transparent 54%),linear-gradient(165deg,#5312b5 0%,#3b0b86 50%,#1e0548 100%);opacity:1;transition:opacity .35s ease;}',
    '#ons-pwa-splash.is-leaving{opacity:0;pointer-events:none;}',
    '#ons-pwa-splash .ons-sp-logo{width:116px;height:116px;object-fit:contain;filter:drop-shadow(0 14px 24px rgba(14,3,36,.62));}',
    '#ons-pwa-splash .ons-sp-title{margin:0;font-size:1.7rem;font-weight:700;background:linear-gradient(180deg,#fff 0%,#ffe08a 68%,#f5b027 100%);-webkit-background-clip:text;background-clip:text;color:transparent;}',
    '#ons-pwa-splash .ons-sp-bar{width:200px;height:4px;border-radius:999px;background:rgba(255,255,255,.16);overflow:hidden;margin-top:8px;}',
    '#ons-pwa-splash .ons-sp-fill{width:0;height:100%;border-radius:inherit;background:linear-gradient(90deg,#b87308,#ffe08a,#fff);transition:width .35s ease;}',
    '#ons-pwa-splash .ons-sp-status{margin:0;font-size:.8rem;color:#ffe08a;min-height:1.3em;}'
  ].join('');
  document.head.appendChild(style);

  var overlay = document.createElement('div');
  overlay.id = 'ons-pwa-splash';
  overlay.setAttribute('aria-label', 'شاشة افتتاح شات اونس العرب');
  overlay.innerHTML =
    '<img class="ons-sp-logo" src="default_images/pwa/icon_192.png" alt="شعار شات اونس العرب" width="116" height="116" />' +
    '<h2 class="ons-sp-title">شات اونس العرب</h2>' +
    '<div class="ons-sp-bar"><div class="ons-sp-fill" id="ons-sp-fill"></div></div>' +
    '<p class="ons-sp-status" id="ons-sp-status">جارٍ تجهيز مساحتك...</p>';
  document.body.appendChild(overlay);

  var fill = document.getElementById('ons-sp-fill');
  var status = document.getElementById('ons-sp-status');
  var stages = [
    { value: '35%', text: 'جارٍ تجهيز مساحتك...' },
    { value: '72%', text: 'جارٍ تأمين الاتصال...' },
    { value: '100%', text: 'مرحباً بك في شات اونس العرب' }
  ];
  stages.forEach(function(stage, idx) {
    setTimeout(function() {
      if (fill) fill.style.width = stage.value;
      if (status) status.textContent = stage.text;
      if (idx === stages.length - 1) {
        setTimeout(function() {
          overlay.classList.add('is-leaving');
          setTimeout(function() {
            if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
            if (style.parentNode) style.parentNode.removeChild(style);
          }, 380);
        }, 420);
      }
    }, (idx + 1) * 550);
  });
})();
</script>
</body>
</html>