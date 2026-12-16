<?php
if(!defined('BOOM')) die();
require_once BOOM_PATH.'/addons/chat_store/modules/service_purchase/system/functions.php';
require_once BOOM_PATH.'/system/addon_menu_labels.php';
$spSettings=spSettings();
// Keep the legacy WhatsApp catalogue available for likes/gems, but avoid a duplicate default menu name beside the new integrated store.
$spPlans=spAllPlans(true,(int)$data['user_rank']);
if(isMember($data) && !empty($spSettings['enabled']) && boomAllow((int)$addons['addons_access'])){
    $spMenuJson=json_encode($spMenuTitle,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
    echo '<script data-cfasync="false">$(function(){if(typeof addonStoreMenu==="function"){addonStoreMenu("service_purchase",40,"addons/chat_store/modules/service_purchase/files/icon.svg",'.$spMenuJson.',"servicePurchaseOpen()");}});';
    echo 'window.servicePurchaseOpen=function(){$.post("addons/chat_store/modules/service_purchase/system/template.php",{token:utk},function(html){if(html&&String(html).trim()!==""){showAddonFullPage(html,620,"large");}else{callError("لا توجد باقات شراء متاحة لحسابك حالياً");}}).fail(function(){callError(system.error);});};</script>';
}
?>
