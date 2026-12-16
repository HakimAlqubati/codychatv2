/* APS profile tools embedded in the native Chat Store; intentionally no menu entry or getProfile override. */
(function(w,$){
 if(!$ || w.csApsStoreEmbedded) return; w.csApsStoreEmbedded=true;
 function postModal(url,over){ $.post(url,{token:w.utk},function(html){ if(over && typeof w.overModal==='function') w.overModal(html); else if(typeof w.showModal==='function') w.showModal(html,540); }); }
 w.openPurchases=function(){postModal('addons/chat_store/modules/aps_store_gold/system/box/Purchases_box.php',false);};
 function refreshPurchases(){postModal('addons/chat_store/modules/aps_store_gold/system/box/Purchases_box.php',true);}
 w.apsClearMyPurchases=function(){if(!w.confirm('سيتم حذف سجل الشراء فقط، ولن يؤثر ذلك على الخدمات النشطة أو الأرصدة. هل تريد المتابعة؟'))return;$.post('addons/chat_store/modules/aps_store_gold/system/action/php81/action.php',{clear_my_purchases:1,token:w.utk},function(r){if(String(r)==='5'){if(typeof w.callSaved==='function')w.callSaved('تم مسح سجل المشتريات.',1);refreshPurchases();}else if(typeof w.callSaved==='function')w.callSaved((w.system&&w.system.error)||'تعذر تنفيذ الطلب.',3);});};
 $(document).off('click.csApsActions').on('click.csApsActions','[data-aps-cancel-service]',function(){var b=$(this),field=b.attr('data-aps-cancel-service');if(!w.confirm('سيتم إيقاف الخدمة دون استرداد قيمة الشراء. هل تريد المتابعة؟'))return;b.prop('disabled',true);$.post('addons/chat_store/modules/aps_store_gold/system/action/php81/action.php',{cancel_profile_service:field,token:w.utk},function(r){if(String(r)==='5'){if(typeof w.callSaved==='function')w.callSaved('تم إيقاف الخدمة.',1);refreshPurchases();}else{if(typeof w.callSaved==='function')w.callSaved((w.system&&w.system.error)||'تعذر إيقاف الخدمة.',3);b.prop('disabled',false);}}).fail(function(){b.prop('disabled',false);if(typeof w.callSaved==='function')w.callSaved((w.system&&w.system.error)||'تعذر الاتصال.',3);});});
 w.openSongProfile=function(){postModal('addons/chat_store/modules/aps_store_gold/system/box/song_box.php',true);};
 w.openColorProfile=function(){postModal('addons/chat_store/modules/aps_store_gold/system/box/color_box.php',true);};
 w.openPhotoProfile=function(){postModal('addons/chat_store/modules/aps_store_gold/system/box/photo_box.php',true);};
 w.openShadowProfile=function(){postModal('addons/chat_store/modules/aps_store_gold/system/box/shadow_box.php',true);};
 w.openFrameProfile=function(){postModal('addons/chat_store/modules/aps_store_gold/system/box/frame_profile.php',true);};
 w.openIconProfile=function(){postModal('addons/chat_store/modules/aps_store_gold/system/box/color_icon.php',true);};
 w.openBadgeProfile=function(){postModal('addons/chat_store/modules/aps_store_gold/system/box/badge_profile.php',true);};
})(window,window.jQuery);
