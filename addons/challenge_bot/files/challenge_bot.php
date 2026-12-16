<?php
global $data, $setting, $mysqli;
if(!defined('BOOM')){ die(); }
require_once BOOM_PATH.'/addons/challenge_bot/system/addons_function.php';
$cb_delegate_visible=cb_is_delegate();
$cb_cfg=[
 'api'=>'addons/challenge_bot/system/api.php',
 'token'=>setToken(),
 'canManage'=>$cb_delegate_visible?1:0,
 'userRank'=>(int)$data['user_rank'],
 'timezone'=>$setting['timezone']??'UTC',
 'botId'=>(int)((addonsDetails('challenge_bot')['bot_id']??0))
];
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&display=swap" />
<link rel="stylesheet" href="addons/challenge_bot/assets/challenge_bot.css?v=1.2.2" />
<script>window.CHALLENGE_BOT_CONFIG=<?php echo json_encode($cb_cfg,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;</script>
<script defer src="addons/challenge_bot/assets/challenge_bot.js?v=1.2.2"></script>
