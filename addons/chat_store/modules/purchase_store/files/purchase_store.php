<?php
require_once BOOM_PATH . '/addons/chat_store/modules/purchase_store/system/addons_function.php';
require_once BOOM_PATH . '/system/addon_menu_labels.php';
$ps2Settings=ps2Settings();
$ps2ShowStore=isMember($data) && !empty($ps2Settings['enabled']) && boomAllow($addons['addons_access']);
if($ps2ShowStore){
?>
<link rel="stylesheet" href="addons/chat_store/modules/purchase_store/files/purchase_store.css?v=2.1.0"/>
<script data-cfasync="false">
$(function(){
    if(typeof addonStoreMenu==='function' && $('#addon_store_menu_purchase_store').length===0 && $('#purchase_store_menu_item').length===0){
        addonStoreMenu('purchase_store',10,'addons/chat_store/modules/purchase_store/files/icon.svg',<?php echo json_encode($ps2MenuTitle,JSON_UNESCAPED_UNICODE); ?>,'openPurchaseStore()');
        if(typeof leftMenuCheck==='function'){ leftMenuCheck(); }
    }
});
openPurchaseStore=function(){
    $.post('addons/chat_store/modules/purchase_store/system/template.php',{token:utk},function(response){
        if(response && response.trim()!==''){ showAddonFullPage(response,620,'large'); }
        else { callError('خدمة الشراء غير متاحة حالياً.'); }
    }).fail(function(){callError(system.error);});
};
</script>
<?php } ?>
