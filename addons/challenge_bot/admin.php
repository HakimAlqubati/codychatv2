<?php
require(dirname(__DIR__,2).'/system/config.php');
require_once __DIR__.'/system/addons_function.php';
cb_ensure_schema();
if(($chat_install??0)!==1 || empty($data) || !canManageAddons()){ http_response_code(403); exit('غير مصرح بالدخول'); }
$settings=cb_settings();
if(empty($settings['owner_id']) || (int)$settings['owner_id']!==(int)$data['user_id']){ http_response_code(403); exit('هذه الصفحة مخصصة للمسؤول الأساسي الذي ثبّت الإضافة.'); }
$addons=addonsDetails('challenge_bot');
if(empty($addons)){http_response_code(404);exit('الإضافة غير مثبتة.');}
$cfg=['api'=>'system/api.php','token'=>setToken(),'canManage'=>1,'isOwner'=>1,'timezone'=>$setting['timezone']??'UTC','standalone'=>1];
?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>إدارة بوت المسابقة الآلي</title><link rel="stylesheet" href="../../css/main.css"><link rel="stylesheet" href="../../css/rtl.css"><link rel="stylesheet" href="../../css/awesome/css/all.min.css"><link rel="stylesheet" href="../../css/themes/<?php echo htmlspecialchars(getTheme(),ENT_QUOTES,'UTF-8'); ?>"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&display=swap"><link rel="stylesheet" href="assets/challenge_bot.css?v=1.2.2"><style>body{margin:0;padding:16px;color:inherit;font-family:inherit}.cb-standalone{max-width:1200px;margin:auto}</style></head><body class="backglob"><div class="cb-standalone"><div id="cb-admin-root"></div></div><script>window.CHALLENGE_BOT_CONFIG=<?php echo json_encode($cfg,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;</script><script src="assets/challenge_bot.js?v=1.2.2"></script></body></html>
