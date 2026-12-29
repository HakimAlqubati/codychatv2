<?php
$page_info = array(
	'page'=> 'home',
	'page_nohome'=> 1,
);
require("system/config.php");

if($chat_install == 2){
	include('builder/encoded/installer.php');
	die();
}
if($chat_install == 3){
	http_response_code(500);
	echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Database Error</title><style>body{font-family:system-ui,sans-serif;background:#0b0f19;color:#f3f4f6;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}.box{background:#111827;border:1px solid #1f2937;border-radius:8px;padding:30px;max-width:460px;text-align:center}h2{color:#ef4444;margin:0 0 12px}p{color:#9ca3af;line-height:1.6;margin:0}</style></head><body><div class="box"><h2>خطأ في الاتصال بقاعدة البيانات</h2><p>النظام مثبت بالفعل، ولكن تعذر الاتصال بقاعدة البيانات. يرجى التحقق من إعدادات الاتصال في ملف system/database.php والتأكد من عمل خادم MySQL.</p></div></body></html>';
	die();
}

// loading head tag element
include('control/head_load.php');

// loading page content
$data['user_roomid'] = getRoomId();
if($data['user_roomid'] > 0){
	include('control/chat.php');
}
else {
	include('control/lobby.php');
}

// close page body
include('control/body_end.php');
?>