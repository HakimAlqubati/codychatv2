<?php
$load_addons = 'royal_throne';
require('../../system/config_addons.php');
require_once __DIR__ . '/system/royal_lib.php';
if(!boomAllow($addons['addons_access'])){ die(); }
if(royal_setting('enabled','1')!=='1'){
    ?><!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>العرش الملكي</title><body style="margin:0;background:#111827;color:#fff;font-family:Tahoma,Arial,sans-serif;display:grid;place-items:center;min-height:100vh;text-align:center"><main><h2>العرش الملكي غير متاح حاليًا</h2><p>تم تعطيل الإضافة من لوحة إدارة الإضافات.</p></main></body></html><?php
    exit;
}
royal_tick();
$state = royal_public_state((int)$data['user_id']);
$kingdoms = json_decode(file_get_contents(__DIR__ . '/files/themes.json'), true) ?: array();
$bootstrap = array(
    'token' => setToken(),
    'api' => 'system/api.php',
    'theme_id' => $state['theme_id'],
    'kingdoms' => $kingdoms
);
?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>العرش الملكي</title>
<script src="../../js/jquery-3.5.1.min.js"></script><script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="../../css/awesome/css/all.min.css">
<link rel="stylesheet" href="files/css/royal.css"></head><body class="antialiased selection:bg-amber-200 selection:text-slate-900">
<?php readfile(__DIR__.'/files/view_body.html'); ?>
<script>window.ROYAL_BOOTSTRAP = <?php echo json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;</script>
<script src="files/js/royal.js"></script>
</body></html>
