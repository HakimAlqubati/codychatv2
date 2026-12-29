<?php
$load_addons = 'royal_throne';
require('../../../system/config_addons.php');
require_once __DIR__ . '/royal_lib.php';

header('Content-Type: application/json; charset=utf-8');
if(!boomAllow($addons['addons_access']) || royal_setting('enabled','1') !== '1'){
    royal_reply(false,array('html'=>'','count'=>0),'');
}

$rows=royal_online_roster((int)$data['user_roomid']);
$assetRows=royal_all("SELECT asset_key,file_name FROM boom_rt_assets");
$assets=array();
foreach($assetRows as $assetRow){$assets[$assetRow['asset_key']]=basename((string)$assetRow['file_name']);}
$items='';
$signatureRows=array();
foreach($rows as $user){
    if(!isVisible($user)){
        continue;
    }
    $id=(int)$user['user_id'];
    $signatureRows[]=array($id,$user['royal_role'],$user['user_name'],$user['user_rank'],$user['user_level'],$user['user_sex'],$user['user_tumb'],$user['user_cover'],$user['user_status'],$user['user_mood'],$user['user_color'],$user['user_font'],$user['user_ghost'],$user['user_mute'],$user['user_rmute'],$user['user_mmute'],$user['room_mute'],$user['user_dj'],$user['user_onair']);
    $name=htmlspecialchars((string)$user['user_name'],ENT_QUOTES,'UTF-8');
    $avatar=htmlspecialchars((string)myAvatar($user['user_tumb']),ENT_QUOTES,'UTF-8');
    $cover=htmlspecialchars((string)$user['user_cover'],ENT_QUOTES,'UTF-8');
    $country=htmlspecialchars((string)uCountry($user),ENT_QUOTES,'UTF-8');
    $gender=htmlspecialchars((string)uGender($user),ENT_QUOTES,'UTF-8');
    $age=htmlspecialchars((string)uAge($user),ENT_QUOTES,'UTF-8');
    $mood=htmlspecialchars((string)$user['user_mood'],ENT_QUOTES,'UTF-8');
    $status=getListStatus($user);
    $roleKey=(string)($user['royal_role'] ?? '');
    $roleLabels=array('king'=>'ملك/ملكة العرش','minister'=>'الوزير المالي','prince'=>'الأمير الملكي');
    $assetRole=$roleKey==='king' ? (((int)$user['user_sex']===2)?'queen':'king') : $roleKey;
    $iconFile=$assetRole!=='' ? ($assets[$assetRole.'_icon'] ?? '') : '';
    $frameFile=$assetRole!=='' ? ($assets['frame_'.$assetRole] ?? '') : '';
    $assetBase='addons/royal_throne/files/uploads/';
    $frameHtml=$frameFile!=='' ? '<img src="'.$assetBase.htmlspecialchars($frameFile,ENT_QUOTES,'UTF-8').'" alt="" aria-hidden="true" style="position:absolute;inset:-7px;width:calc(100% + 14px);height:calc(100% + 14px);object-fit:contain;pointer-events:none;z-index:2" />' : '';
    $fallbackIcon=array('king'=>'fa-crown','minister'=>'fa-coins','prince'=>'fa-gem');
    $rankHtml=$iconFile!==''
        ? '<img src="'.$assetBase.htmlspecialchars($iconFile,ENT_QUOTES,'UTF-8').'" alt="'.htmlspecialchars($roleLabels[$roleKey] ?? 'منصب ملكي',ENT_QUOTES,'UTF-8').'" title="'.htmlspecialchars($roleLabels[$roleKey] ?? 'منصب ملكي',ENT_QUOTES,'UTF-8').'" style="width:22px;height:22px;object-fit:contain">'
        : ($roleKey!=='' ? '<i class="fas '.($fallbackIcon[$roleKey] ?? 'fa-crown').'" title="'.htmlspecialchars($roleLabels[$roleKey] ?? 'منصب ملكي',ENT_QUOTES,'UTF-8').'"></i>' : userListRank($user));
    $items.='<div data-i="u'.$id.'" data-av="'.$avatar.'" data-cover="'.$cover.'" data-id="'.$id.'" data-name="'.$name.'" data-rank="'.(int)$user['user_rank'].'" data-level="'.(int)$user['user_level'].'" data-bot="0" data-country="'.$country.'" data-gender="'.$gender.'" data-age="'.$age.'" class="avtrig drop_user bhover user_item">'
        .'<div class="user_item_avatar" style="position:relative"><img class="avav acav '.htmlspecialchars((string)genderBorder($user),ENT_QUOTES,'UTF-8').'" src="'.$avatar.'"/>'.$frameHtml.' '.$status.'</div>'
        .'<div class="user_item_data"><p class="username '.htmlspecialchars((string)myColorFont($user),ENT_QUOTES,'UTF-8').'">'.$name.'</p><p class="list_mood">'.$mood.'</p></div>'
        .getListAction($user)
        .'<div class="user_item_icon icrank">'.$rankHtml.'</div>'
        .getListFlag($user)
        .'</div>';
}

if($items===''){
    royal_reply(true,array('html'=>'','count'=>0,'signature'=>''));
}
$count=count($signatureRows);
$signature=hash('sha256',json_encode($signatureRows,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE));
$html='<div id="royal-online-section" data-signature="'.htmlspecialchars($signature,ENT_QUOTES,'UTF-8').'">'
    .'<div class="ulist_label" style="border-color:#e2b84b;background:linear-gradient(135deg,#7a4b12 0%,#3d2a0a 55%,#a8791b 100%);">'
    .'<div class="ulist_label_icon"><i class="fas fa-crown"></i></div>'
    .'<div class="ulist_label_data"><p class="bellips">العرش الملكي ('.$count.')</p></div>'
    .'<div class="ulist_label_icon"><i class="fas fa-chess-king"></i></div>'
    .'</div><div class="vpad5 royal_throne_user">'.$items.'</div></div>';

royal_reply(true,array('html'=>$html,'count'=>$count,'signature'=>$signature));
?>
