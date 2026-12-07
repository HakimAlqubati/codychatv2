<?php
include(addonsLang('aps_store_gold'));
?>
<?php if(boomAllow($addons['addons_access'])){ ?>
<script data-cfasync="false">
var lang_store = {
	store_upbit: "<?php echo $lang['store_upbit']; ?>",
	store_upkb: "<?php echo $lang['store_upkb']; ?>",
	store_upmb: "<?php echo $lang['store_upmb']; ?>",
	store_upsel: "<?php echo $lang['store_upsel']; ?>",
	store_upsizejs: "<?php echo $lang['store_upsizejs']; ?>",
	store_musicsp: "<?php echo $lang['store_musicsp']; ?>",
	store_musicst: "<?php echo $lang['store_musicst']; ?>",
};
openStore = function(){
	$.post('addons/aps_store_gold/system/box/store_box.php', { 
		token: utk,
		}, function(response) {
			showModal(response, 540);
	});
}
openPurchases = function(){
	$.post('addons/aps_store_gold/system/box/Purchases_box.php', { 
		token: utk,
		}, function(response) {
			showModal(response, 540);
	});
}
openSongProfile = function(){
	$.post('addons/aps_store_gold/system/box/song_box.php', { 
		token: utk,
		}, function(response) {
			overModal(response);
	});
}
openColorProfile = function(){
	$.post('addons/aps_store_gold/system/box/color_box.php', { 
		token: utk,
		}, function(response) {
			overModal(response);
	});
}
openPhotoProfile = function(){
	$.post('addons/aps_store_gold/system/box/photo_box.php', { 
		token: utk,
		}, function(response) {
			overModal(response);
	});
}
openShadowProfile = function(){
	$.post('addons/aps_store_gold/system/box/shadow_box.php', {
		token: utk,
		}, function(response) {
			overModal(response);
	});
}
openFrameProfile = function(){
	$.post('addons/aps_store_gold/system/box/frame_profile.php', {
		token: utk,
		}, function(response) {
			overModal(response);
	});
}
openIconProfile = function(){
	$.post('addons/aps_store_gold/system/box/color_icon.php', {
		token: utk,
		}, function(response) {
			overModal(response);
	});
}
openBadgeProfile = function(){
	$.post('addons/aps_store_gold/system/box/badge_profile.php', {
		token: utk,
		}, function(response) {
			overModal(response);
	});
}
$(document).ready(function(){
	getProfile = function(profile){
		hideOver();
		$.post('addons/aps_store_gold/system/box/profile.php', {
			get_profile: profile,
			token: utk,
			}, function(response) {
				if(response == 1){
					return false;
				}
				else if(response == 2){
					callError(system.noUser);
				}
				else {
					showEmptyModal(response,580);
				}
		});
	}
});
$(document).ready(function(){
	boomAddCss('addons/aps_store_gold/files/aps_store_gold.css');
	appLeftMenu('shopping-cart', "<?php echo $lang['store_title']; ?>", 'openStore();', '', 'aps_store_gold');
});
window.apsClearMyPurchases = function(){
    if(!confirm('هل تريد مسح سجل مشترياتك؟')) return;
    $.post('addons/aps_store_gold/system/action.php', {
        clear_my_purchases: 1,
        token: utk
    }, function(response){
        if(String(response).trim() === '5'){
            callSuccess('تم مسح سجل مشترياتك.');
            openPurchases();
        } else {
            callError('تعذر مسح سجل المشتريات.');
        }
    }).fail(function(){ callError('تعذر الاتصال بالخادم.'); });
};

</script>
<?php } ?>