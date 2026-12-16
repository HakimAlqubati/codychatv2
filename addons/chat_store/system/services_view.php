<?php
require_once __DIR__.'/../modules/module_bootstrap.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
csStoreExpireSubscriptions((int)($data['user_id']??0));
if(csStoreGetMeta('store_lifecycle','installed')!=='installed' || csStoreGetMeta('store_enabled','1')!=='1'){
    echo '<div class="page_element sub_text centered_element pad15">لا توجد خدمات متاحة حالياً في المتجر.</div>';
    return;
}
// Four first-party store sections render their original local service templates inside this one store page. Their purchase, delivery, and records remain intact; no external add-on entry is used.
require_once __DIR__.'/../modules/purchase_store/system/addons_function.php';
require_once __DIR__.'/../modules/service_purchase/system/functions.php';
require_once __DIR__.'/../modules/vip/system/addons_function.php';
require_once __DIR__.'/../modules/aps_store_gold/system/addons_function.php';
ps2EnsureSchema();
spEnsureSchema();
vipMembershipEnsureTables();
apsEnsureNativeSchema();
$csCats=csStoreCategories();
$csEmbeddedSections=csStoreEmbeddedSections();
$csProdQ=$mysqli->query("SELECT p.*,c.view_ranks AS category_view_ranks,c.buy_ranks AS category_buy_ranks,(SELECT COUNT(*) FROM cs_store_orders o WHERE o.product_id=p.product_id AND o.order_status=1) AS purchase_count FROM cs_store_products p JOIN cs_store_categories c ON c.category_id=p.category_id WHERE p.is_active=1 AND c.is_enabled=1 ORDER BY p.category_id,p.sort_order,p.product_id");
$csProducts=array();if($csProdQ){while($r=$csProdQ->fetch_assoc()){$csProducts[$r['category_id']][]=$r;}}
$csVisibleCats=array();foreach($csCats as $cat){if(csStoreCanViewCategory($cat,$data))$csVisibleCats[]=$cat;}
$csFirstCat=count($csVisibleCats)?$csVisibleCats[0]['category_id']:'';
$csMemberSubscriptions=array();$csSubSt=$mysqli->prepare('SELECT s.*,p.plan_name FROM cs_store_subscriptions s LEFT JOIN cs_store_subscription_plans p ON p.plan_id=s.plan_id WHERE s.user_id=? ORDER BY s.subscription_id DESC LIMIT 40');if($csSubSt){$csUid=(int)$data['user_id'];$csSubSt->bind_param('i',$csUid);$csSubSt->execute();$csSubQ=$csSubSt->get_result();if($csSubQ)while($csSubRow=$csSubQ->fetch_assoc())$csMemberSubscriptions[]=$csSubRow;$csSubSt->close();}
$csPrivateBgUploadAllowed=false;
foreach($csCats as $privateBgCategory){
    if((string)$privateBgCategory['category_id']==='private_bg' && csStoreCanViewCategory($privateBgCategory,$data) && csStoreCanBuyCategory($privateBgCategory,$data)){
        $privateBgCheck=$mysqli->prepare("SELECT order_id FROM cs_store_orders WHERE user_id=? AND category_id='private_bg' AND order_status=1 AND (expires_at=0 OR expires_at>?) LIMIT 1");
        if($privateBgCheck){$privateBgUid=(int)$data['user_id'];$privateBgNow=time();$privateBgCheck->bind_param('ii',$privateBgUid,$privateBgNow);$privateBgCheck->execute();$privateBgResult=$privateBgCheck->get_result();$csPrivateBgUploadAllowed=$privateBgResult&&$privateBgResult->num_rows>0;$privateBgCheck->close();}
        break;
    }
}

$csHomeCats=$csVisibleCats;
usort($csHomeCats,function($a,$b){$pa=!empty($a['home_pinned'])?1:0;$pb=!empty($b['home_pinned'])?1:0;if($pa!==$pb)return $pb-$pa;$oa=(int)($a['home_order']??0);$ob=(int)($b['home_order']??0);if($oa===0)$oa=(int)$a['sort_order'];if($ob===0)$ob=(int)$b['sort_order'];$order=$oa-$ob;return $order!==0?$order:((int)$a['sort_order']-(int)$b['sort_order']);});
$csHomeIconAliases=array('fa-palette'=>'fa-paint-brush','fa-sun'=>'fa-sun-o','fa-wand-magic-sparkles'=>'fa-magic','fa-comment-dots'=>'fa-commenting','fa-droplet'=>'fa-tint','fa-swatchbook'=>'fa-adjust','fa-face-smile'=>'fa-smile-o','fa-house'=>'fa-home','fa-images'=>'fa-film','fa-image'=>'fa-file-image-o','fa-crown'=>'fa-trophy','fa-bag-shopping'=>'fa-shopping-bag','fa-headset'=>'fa-headphones','fa-gem'=>'fa-diamond','fa-user-gear'=>'fa-user','fa-sparkles'=>'fa-magic');
$csHomeIconAllowed=array('fa-paint-brush','fa-sun-o','fa-magic','fa-font','fa-commenting','fa-tint','fa-adjust','fa-smile-o','fa-home','fa-film','fa-file-image-o','fa-picture-o','fa-comments','fa-trophy','fa-shopping-bag','fa-headphones','fa-diamond','fa-user');
$csHomeStyleAllowed=array('neutral','auto','violet','blue','cyan','pink','indigo','green','teal','slate','gold','silver','orange','rose');
$csHomeLayoutAllowed=array('classic','compact','stacked','banner','minimal');
$csCategoryIconAllowed=array('fa-paint-brush','fa-sun-o','fa-magic','fa-font','fa-commenting','fa-tint','fa-adjust','fa-smile-o','fa-home','fa-film','fa-file-image-o','fa-comments','fa-trophy','fa-picture-o','fa-shopping-bag','fa-headphones','fa-diamond','fa-user','fa-whatsapp','fa-user-circle');
$csPrivateSlots=array(
 'top_bg'=>'خلفية شريط الخاص','input_bg'=>'خلفية حقل الكتابة','incoming_bg'=>'خلفية الرسائل الواردة','incoming_text'=>'لون الرسائل الواردة',
 'outgoing_bg'=>'خلفية الرسائل المرسلة','outgoing_text'=>'لون الرسائل المرسلة','composer_bg'=>'خلفية صندوق الكتابة','composer_text'=>'لون نص صندوق الكتابة',
 'actions'=>'لون أيقونات وأزرار الخاص','dates'=>'لون تواريخ الرسائل','content_bg'=>'خلفية مساحة المحادثة','top_text'=>'لون نص شريط الخاص'
);
$csFonts=array(''=>'الخط الافتراضي');for($i=1;$i<=20;$i++)$csFonts['bfont'.$i]='الخط '.$i;
$csNameFonts=array(''=>'الخط الافتراضي');for($i=1;$i<=20;$i++)$csNameFonts['bnfont'.$i]='الخط '.$i;
$csWeights=array(''=>'عادي','ital'=>'مائل','bold'=>'عريض','boldital'=>'عريض مائل','heavybold'=>'عريض جداً','heavyital'=>'مائل عريض');
$csPrivateBgOpacity=100;$csPbgSt=$mysqli->prepare("SELECT effect_meta FROM cs_store_effects WHERE user_id=? AND effect_key='private_background' LIMIT 1");if($csPbgSt){$csPbgUid=(int)$data['user_id'];$csPbgSt->bind_param('i',$csPbgUid);$csPbgSt->execute();$csPbgQ=$csPbgSt->get_result();$csPbgRow=$csPbgQ?$csPbgQ->fetch_assoc():null;$csPbgSt->close();if($csPbgRow){$csPbgMeta=json_decode($csPbgRow['effect_meta'],true);if(is_array($csPbgMeta)&&isset($csPbgMeta['opacity']))$csPrivateBgOpacity=max(0,min(100,(int)$csPbgMeta['opacity']));}}
$csMemberOrders=array();$csOrderSt=$mysqli->prepare("SELECT o.*,p.product_name,p.product_desc,p.price,p.currency,p.duration_days,p.is_active,c.category_name,c.is_enabled FROM cs_store_orders o LEFT JOIN cs_store_products p ON p.product_id=o.product_id LEFT JOIN cs_store_categories c ON c.category_id=o.category_id WHERE o.user_id=? ORDER BY o.bought_at DESC,o.order_id DESC LIMIT 200");if($csOrderSt){$csOrderUid=(int)$data['user_id'];$csOrderSt->bind_param('i',$csOrderUid);$csOrderSt->execute();$csOrderQ=$csOrderSt->get_result();if($csOrderQ){while($csOrderRow=$csOrderQ->fetch_assoc())$csMemberOrders[]=$csOrderRow;}$csOrderSt->close();}
$csModuleOrders=array();
$csPsHistory=$mysqli->prepare("SELECT order_code,product_title,category,quantity,price,currency_label,status,created_at FROM boom_ps2_store_orders WHERE buyer_id=? ORDER BY order_id DESC LIMIT 80");if($csPsHistory){$uid=(int)$data['user_id'];$csPsHistory->bind_param('i',$uid);$csPsHistory->execute();$r=$csPsHistory->get_result();if($r){while($x=$r->fetch_assoc())$csModuleOrders[]=$x;}$csPsHistory->close();}
// Remove expired memberships before building the member's purchase history.
vipMembershipCleanUser((int)$data['user_id']);
$csVipHistory=$mysqli->prepare("SELECT m.rank_value,m.expires_at,m.started_at,o.title FROM boom_vip_memberships m LEFT JOIN boom_vip_membership_offers o ON o.offer_id=m.offer_id WHERE m.user_id=? LIMIT 1");$csVipCurrent=null;if($csVipHistory){$uid=(int)$data['user_id'];$csVipHistory->bind_param('i',$uid);$csVipHistory->execute();$r=$csVipHistory->get_result();$csVipCurrent=$r?$r->fetch_assoc():null;$csVipHistory->close();}
$csApsCount=0;$csApsHistory=$mysqli->prepare("SELECT COUNT(*) AS total FROM aps_store_purchases WHERE user_id=?");if($csApsHistory){$uid=(int)$data['user_id'];$csApsHistory->bind_param('i',$uid);$csApsHistory->execute();$r=$csApsHistory->get_result();if($r){$x=$r->fetch_assoc();$csApsCount=(int)$x['total'];}$csApsHistory->close();}
?>
<style>
.cs-store-home-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:6px 0 12px;flex-wrap:wrap}
.cs-store-home-head .cs-home-title{font-size:15px;font-weight:700}
.cs-store-home-head .cs-home-subtitle{font-size:11px;color:var(--text-muted,#888);margin-top:3px}
.cs-home-purchases{border:1px solid #8885;border-radius:10px;padding:9px 12px;background:rgba(120,120,120,.08);font-size:12px;cursor:pointer;white-space:nowrap}
.cs-home-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px;padding:3px 0 10px}
.cs-home-card{position:relative;display:flex;align-items:center;gap:12px;width:100%;min-width:0;min-height:100px;text-align:right;border:1px solid rgba(150,150,190,.22);border-radius:15px;padding:13px;background:linear-gradient(135deg,rgba(113,84,168,.18),rgba(70,84,118,.10));color:inherit;overflow:hidden;cursor:pointer;isolation:isolate;transition:border-color .12s ease,transform .12s ease}
.cs-home-card:before{content:"";position:absolute;inset:0;z-index:-1;opacity:.95;background:linear-gradient(125deg,rgba(139,92,246,.20),rgba(40,50,80,.04) 70%)}
.cs-home-card:after{content:"";position:absolute;width:110px;height:110px;left:-38px;bottom:-58px;border-radius:50%;background:rgba(255,255,255,.06);z-index:-1}
.cs-home-card:active{transform:scale(.99)}
.cs-home-icon{flex:0 0 48px;width:48px;height:48px;display:grid;place-items:center;border-radius:13px;background:rgba(25,25,38,.36);border:1px solid rgba(255,255,255,.13);box-shadow:inset 0 1px 0 rgba(255,255,255,.08);font-size:20px;color:var(--cs-card-accent,#b69cff)}
.cs-home-copy{display:flex;flex:1;min-width:0;flex-direction:column;gap:5px}
.cs-home-copy b{font-size:13px;line-height:1.35;overflow-wrap:anywhere}
.cs-home-copy small{font-size:10px;color:var(--text-muted,#999);line-height:1.45;max-height:30px;overflow:hidden}
.cs-home-foot{display:flex;align-items:center;gap:7px;font-size:10px;color:var(--cs-card-accent,#b69cff)}
.cs-home-pin{font-size:9px;color:#d8b76a;border:1px solid #d8b76a55;border-radius:20px;padding:2px 6px}
.cs-home-arrow{font-size:13px;color:var(--text-muted,#888);margin-right:auto}
.cs-tone-violet{--cs-card-accent:#b79aff}.cs-tone-violet:before{background:linear-gradient(120deg,rgba(139,92,246,.27),rgba(48,35,75,.08))}
.cs-tone-blue{--cs-card-accent:#83b9ff}.cs-tone-blue:before{background:linear-gradient(120deg,rgba(52,125,220,.26),rgba(30,60,85,.08))}
.cs-tone-cyan{--cs-card-accent:#72d9e7}.cs-tone-cyan:before{background:linear-gradient(120deg,rgba(37,177,190,.24),rgba(30,67,79,.08))}
.cs-tone-pink{--cs-card-accent:#f2a5d4}.cs-tone-pink:before{background:linear-gradient(120deg,rgba(205,81,155,.23),rgba(75,40,76,.08))}
.cs-tone-indigo{--cs-card-accent:#a4a7ff}.cs-tone-indigo:before{background:linear-gradient(120deg,rgba(94,93,214,.26),rgba(43,43,87,.08))}
.cs-tone-green{--cs-card-accent:#8ed8a1}.cs-tone-green:before{background:linear-gradient(120deg,rgba(53,158,88,.23),rgba(39,75,53,.08))}
.cs-tone-teal{--cs-card-accent:#83d7c8}.cs-tone-teal:before{background:linear-gradient(120deg,rgba(36,160,148,.23),rgba(31,70,68,.08))}
.cs-tone-slate{--cs-card-accent:#b8c5d6}.cs-tone-slate:before{background:linear-gradient(120deg,rgba(103,127,150,.22),rgba(49,62,79,.08))}
.cs-tone-gold{--cs-card-accent:#e5c17a}.cs-tone-gold:before{background:linear-gradient(120deg,rgba(194,145,47,.24),rgba(80,64,30,.08))}
.cs-tone-silver{--cs-card-accent:#cad7e8}.cs-tone-silver:before{background:linear-gradient(120deg,rgba(155,176,197,.22),rgba(63,74,87,.08))}
.cs-tone-orange{--cs-card-accent:#ffb47a}.cs-tone-orange:before{background:linear-gradient(120deg,rgba(217,123,47,.23),rgba(89,53,28,.08))}
.cs-tone-rose{--cs-card-accent:#e9a4ae}.cs-tone-rose:before{background:linear-gradient(120deg,rgba(190,94,115,.23),rgba(83,43,54,.08))}
.cs-tone-neutral{--cs-card-accent:#74787a;background:#fafaf8;color:#3c4042;border-color:#e5e5e1;box-shadow:0 2px 7px rgba(25,30,35,.035)}
.cs-tone-neutral:before{opacity:1;background:linear-gradient(135deg,rgba(255,255,255,.58),transparent 48%),linear-gradient(145deg,rgba(50,55,60,.012),transparent 72%),repeating-linear-gradient(135deg,transparent 0 42px,rgba(90,95,100,.018) 43px,transparent 44px 82px)}
.cs-tone-neutral:after{width:27px;height:27px;left:0;top:0;bottom:auto;border-radius:0 0 9px 0;background:rgba(90,95,100,.035);clip-path:polygon(0 0,100% 0,0 100%)}
.cs-tone-neutral .cs-home-icon{background:#f1f1ee;border:1px solid #e3e3df;box-shadow:inset 0 1px 0 rgba(255,255,255,.95);color:#666b6e}
.cs-tone-neutral .cs-home-copy b{color:#3e4244}
.cs-tone-neutral .cs-home-copy small{color:#777c7e}
.cs-tone-neutral .cs-home-foot{color:#777b7d}
.cs-tone-neutral .cs-home-arrow{color:#8a8e90}
.cs-tone-neutral .cs-home-pin{color:#666b6e;border-color:#c9cac6;background:rgba(255,255,255,.56)}
.cs-tone-auto{--cs-card-accent:var(--theme-main,#b69cff)}
/* Five independent home-card compositions; section internals remain unchanged. */
.cs-home-card.cs-layout-classic{min-height:100px;flex-direction:row;align-items:center;text-align:right}
.cs-home-card.cs-layout-compact{min-height:76px;padding:9px 11px;border-radius:11px;gap:9px}
.cs-home-card.cs-layout-compact .cs-home-icon{width:38px;height:38px;flex-basis:38px;border-radius:10px;font-size:17px}
.cs-home-card.cs-layout-compact .cs-home-copy{gap:3px}.cs-home-card.cs-layout-compact .cs-home-copy b{font-size:12px}.cs-home-card.cs-layout-compact .cs-home-copy small{max-height:22px}
.cs-home-card.cs-layout-stacked{min-height:148px;flex-direction:column;justify-content:center;align-items:center;text-align:center;gap:7px;padding:12px 9px}
.cs-home-card.cs-layout-stacked .cs-home-icon{width:46px;height:46px;flex-basis:46px;border-radius:14px}
.cs-home-card.cs-layout-stacked .cs-home-copy{align-items:center;text-align:center;gap:4px}.cs-home-card.cs-layout-stacked .cs-home-foot{justify-content:center;flex-wrap:wrap}
.cs-home-card.cs-layout-stacked .cs-home-arrow{position:absolute;left:10px;top:10px;margin:0;transform:rotate(-45deg)}
.cs-home-card.cs-layout-banner{min-height:116px;border-radius:17px;padding:15px 13px;border-color:rgba(140,110,190,.35);background:linear-gradient(115deg,rgba(120,95,165,.20),rgba(55,65,95,.10));box-shadow:inset -3px 0 0 var(--cs-card-accent,#9875d5)}
.cs-home-card.cs-layout-banner:before{opacity:1;background:linear-gradient(100deg,rgba(130,100,190,.24),transparent 74%)}
.cs-home-card.cs-layout-banner .cs-home-icon{width:54px;height:54px;flex-basis:54px;border-radius:17px;background:rgba(20,20,35,.46)}
.cs-home-card.cs-layout-minimal{min-height:78px;padding:9px 8px;border:0;border-bottom:1px solid rgba(140,140,160,.25);border-radius:8px;background:transparent;box-shadow:none}
.cs-home-card.cs-layout-minimal:before,.cs-home-card.cs-layout-minimal:after{display:none}
.cs-home-card.cs-layout-minimal .cs-home-icon{width:38px;height:38px;flex-basis:38px;border-radius:11px;background:rgba(120,120,120,.07);box-shadow:none}
.cs-home-card.cs-layout-minimal .cs-home-copy small{max-height:24px}
.cs-home-card.cs-tone-neutral.cs-layout-banner{background:#fafaf8;border-color:#e5e5e1;box-shadow:inset -3px 0 0 #e7e7e3,0 2px 7px rgba(25,30,35,.035)}
.cs-home-card.cs-tone-neutral.cs-layout-banner:before{background:linear-gradient(135deg,rgba(255,255,255,.58),transparent 48%),repeating-linear-gradient(135deg,transparent 0 42px,rgba(90,95,100,.018) 43px,transparent 44px 82px)}
.cs-home-card.cs-tone-neutral.cs-layout-minimal{background:#fafaf8;border:1px solid #e8e8e4;box-shadow:none}
.cs-store-section{--cs-product-card-bg:rgba(128,128,128,.05);--cs-product-card-border:rgba(128,128,128,.18)}
.cs-store-module-content .ps2-product,.cs-store-module-content .sp-plan-card,.cs-store-module-content .vm_offer_card,.cs-store-module-content .vip_plan.store_item{background-color:var(--cs-product-card-bg,rgba(128,128,128,.05))!important;border-color:var(--cs-product-card-border,#8884)!important}
.cs-store-section-title{display:flex;align-items:center;gap:8px;font-size:14px;margin:8px 0 3px;min-width:0}
.cs-store-section-title i{width:30px;height:30px;flex:0 0 30px;display:inline-grid;place-items:center;border-radius:9px;background:rgba(120,120,120,.09);font-size:14px;color:var(--theme-main,#777)}

.cs-sections-back{display:flex;justify-content:flex-start;margin:0 0 8px}
.cs-sections-back button{border:1px solid #8885;background:rgba(120,120,120,.08);color:inherit;border-radius:9px;padding:7px 11px;font-size:11px;cursor:pointer}
.cs-store-tools{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin:8px 0}
.cs-store-tools select{max-width:190px}
.cs-store-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;align-items:stretch;padding:6px 0;max-height:min(64vh,700px);overflow-y:auto;overscroll-behavior:contain}
.cs-store-product{min-width:0;border:1px solid var(--cs-product-card-border,rgba(128,128,128,.18));border-radius:11px;padding:10px;background:var(--cs-product-card-bg,rgba(128,128,128,.05));display:flex;flex-direction:column;gap:7px;text-align:center;overflow:hidden}
.cs-store-product img{width:100%;height:78px;object-fit:contain;border-radius:7px;pointer-events:none;user-select:none;-webkit-user-select:none;-webkit-user-drag:none;-webkit-touch-callout:none;pointer-events:none}
#csIntegratedStore img,#csIntegratedStore .cs-store-swatch{-webkit-touch-callout:none;user-select:none;-webkit-user-select:none;}
.cs-store-product .cs-store-product-icon{height:78px;display:grid;place-items:center;font-size:32px;color:var(--theme-main,#777)}
.cs-store-product b{font-size:13px;line-height:1.4;overflow-wrap:anywhere}
.cs-store-product small{font-size:11px;color:var(--text-muted,#888);min-height:30px;line-height:1.5}
.cs-store-price{font-weight:700;font-size:12px;margin-top:auto;display:flex;align-items:center;justify-content:center;gap:5px}.cs-store-price img{width:16px!important;height:16px!important;object-fit:contain}
.cs-store-product button{width:100%}
.cs-store-product input[type=color]{width:100%;height:32px;border:0;background:transparent;padding:0}
.cs-store-product select,.cs-store-product input[type=text]{font-size:11px;min-width:0}
.cs-store-swatch{width:100%;height:24px;border-radius:6px;border:1px solid #8885}
.cs-store-section{display:none}.cs-store-section.active{display:block}
.cs-store-upload-box{border:1px dashed #8888;border-radius:9px;padding:12px;margin-top:10px}
.cs-store-hidden{display:none!important}.cs-store-module-content{margin-top:10px}.cs-store-module-readonly{opacity:.62;pointer-events:none;filter:grayscale(.15)}
@media(max-width:850px){.cs-store-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.cs-home-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.cs-store-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;max-height:62vh}.cs-store-product{padding:8px}.cs-home-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.cs-home-card{min-height:90px;padding:10px;gap:9px}.cs-home-icon{width:42px;height:42px;flex-basis:42px;font-size:18px}.cs-home-copy b{font-size:12px}.cs-home-copy small{font-size:9px}}
@media(max-width:350px){.cs-store-grid{grid-template-columns:1fr}.cs-home-grid{grid-template-columns:1fr}}
@media(max-width:600px){.cs-home-card.cs-layout-stacked{min-height:132px;padding:10px 7px}.cs-home-card.cs-layout-banner{min-height:104px;padding:11px 9px}.cs-home-card.cs-layout-banner .cs-home-icon{width:45px;height:45px;flex-basis:45px}.cs-home-card.cs-layout-compact{min-height:72px}.cs-store-section-title{font-size:13px}}
@media(prefers-reduced-motion:reduce){.cs-home-card{transition:none}.cs-home-card:active{transform:none}}

/* Store member header, product preview and single confirmation flow */
.cs-store-member{display:flex;align-items:center;gap:12px;padding:12px;border:1px solid rgba(130,130,160,.25);border-radius:15px;margin:4px 0 14px;background:linear-gradient(130deg,rgba(118,91,174,.13),rgba(70,100,130,.08));min-width:0}
.cs-store-member img{width:54px;height:54px;flex:0 0 54px;border-radius:50%;object-fit:cover;border:2px solid rgba(150,130,220,.6)}
.cs-store-member-copy{flex:1;min-width:0}.cs-store-member-copy b{font-size:14px;display:block;overflow-wrap:anywhere}.cs-store-member-meta{display:flex;gap:7px;flex-wrap:wrap;margin-top:5px;font-size:10px;color:var(--text-muted,#888)}
.cs-store-member-meta span{padding:3px 7px;border-radius:20px;background:rgba(120,120,120,.1)}
.cs-product-preview{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(210px,.9fr);gap:12px;border:1px solid rgba(130,130,160,.24);border-radius:14px;padding:12px;margin:12px 0;background:var(--chatbox2,rgba(120,120,120,.035))}
.cs-preview-stage{min-height:205px;border-radius:12px;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden;background:linear-gradient(145deg,rgba(115,99,160,.12),rgba(60,85,115,.08));border:1px solid rgba(140,140,170,.2);padding:15px}
.cs-preview-avatar-wrap{width:120px;height:120px;position:relative;display:grid;place-items:center}
.cs-preview-avatar{width:92px;height:92px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,.7);box-shadow:0 5px 18px rgba(0,0,0,.18)}
.cs-preview-frame{position:absolute;inset:-15px;width:150px;height:150px;object-fit:contain;pointer-events:none;display:none}
.cs-preview-name{font-weight:800;font-size:19px;line-height:1.6;max-width:100%;padding:8px 14px;border-radius:8px;text-align:center;overflow-wrap:anywhere;background:rgba(120,120,120,.12)}
.cs-preview-product-image{max-width:100%;max-height:150px;object-fit:contain;display:none}
.cs-preview-caption{font-size:11px;color:var(--text-muted,#888);margin-top:8px;text-align:center}
.cs-preview-controls{display:flex;flex-direction:column;gap:8px;min-width:0;justify-content:center}
.cs-preview-product-title{font-size:15px;font-weight:800;line-height:1.5}.cs-preview-product-desc{font-size:11px;color:var(--text-muted,#888);line-height:1.6;min-height:34px}
.cs-preview-price{display:flex;align-items:center;gap:6px;font-size:18px;font-weight:800;margin-top:2px}.cs-preview-price img{width:20px;height:20px}
.cs-preview-actions{display:flex;gap:8px;flex-wrap:wrap}.cs-preview-actions button{flex:1;min-width:110px}
.cs-preview-badge{font-size:10px;border-radius:20px;padding:4px 8px;background:rgba(190,150,40,.13);color:#bd9236;width:max-content}
.cs-store-grid .cs-store-product{cursor:pointer;transition:border-color .15s,transform .15s}.cs-store-grid .cs-store-product.cs-selected{border:2px solid #438cf3!important;box-shadow:0 0 0 2px rgba(67,140,243,.12)}
.cs-store-grid .cs-store-product .cs-store-price{display:none!important}.cs-store-grid .cs-store-product>small{display:none}.cs-store-grid .cs-store-product .cs-store-custom-value,.cs-store-grid .cs-store-product .cs-store-custom-font,.cs-store-grid .cs-store-product .cs-store-custom-weight,.cs-store-grid .cs-store-product .cs-store-custom-text{display:none}
.cs-store-grid .cs-store-product.cs-selected .cs-store-custom-value,.cs-store-grid .cs-store-product.cs-selected .cs-store-custom-font,.cs-store-grid .cs-store-product.cs-selected .cs-store-custom-weight,.cs-store-grid .cs-store-product.cs-selected .cs-store-custom-text{display:block;width:100%;margin-top:6px}
.cs-store-grid .cs-store-product>button[data-cs-buy],.cs-store-grid .cs-store-product>button[data-cs-select]{display:none}
.cs-store-confirm-backdrop{position:fixed;inset:0;z-index:100000;background:rgba(0,0,0,.68);display:none;align-items:center;justify-content:center;padding:16px}
.cs-store-confirm-backdrop.open{display:flex}.cs-store-confirm{width:min(100%,440px);background:var(--modal-bg,#20222b);color:var(--text-color,#fff);border:1px solid rgba(150,150,180,.3);border-radius:17px;padding:18px;box-shadow:0 18px 60px rgba(0,0,0,.35)}
.cs-store-confirm h3{text-align:center;font-size:17px;margin:0 0 14px}.cs-store-confirm-row{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid rgba(130,130,150,.18);font-size:12px}.cs-store-confirm-total{font-size:16px;font-weight:800}.cs-store-confirm-actions{display:flex;gap:9px;margin-top:16px}.cs-store-confirm-actions button{flex:1;min-height:40px;border-radius:9px}
@media(max-width:620px){.cs-product-preview{grid-template-columns:1fr;padding:9px;gap:9px}.cs-preview-stage{min-height:175px}.cs-preview-controls{gap:6px}.cs-store-member{padding:9px}.cs-store-member img{width:46px;height:46px;flex-basis:46px}}
</style>
<div class="pad10" id="csIntegratedStore">
  <div id="csStoreHome">
    <div class="cs-store-member"><img src="<?php echo csStoreH(myAvatar($data['user_tumb'])); ?>" alt=""><div class="cs-store-member-copy"><b>مرحباً، <?php echo csStoreH($data['user_name']); ?></b><div class="cs-store-member-meta"><span>الرتبة: <?php echo (int)$data['user_rank']; ?></span><span>المستوى: <?php echo (int)$data['user_level']; ?></span><span>الذهب: <b id="csStoreGoldBalance"><?php echo number_format((int)$data['user_gold']); ?></b> <img src="default_images/icons/gold.svg" alt="" style="width:13px;height:13px;vertical-align:middle"></span><span>الياقوت: <?php echo number_format((int)$data['user_ruby']); ?></span></div></div></div>
    <div class="cs-store-home-head">
      <div><div class="cs-home-title">استكشف أقسام المتجر</div><div class="cs-home-subtitle">اختر القسم لعرض الخدمات والمنتجات المتاحة لك.</div></div>
      <button type="button" class="cs-home-purchases" data-cs-open-section="my_purchases"><i class="fa fa-shopping-bag"></i> مشترياتي (<?php echo count(array_filter($csMemberOrders,function($o){return (int)$o['order_status']===1;}))+count(array_filter($csMemberSubscriptions,function($s){return (int)$s['status']===1 && ((int)$s['expires_at']===0 || (int)$s['expires_at']>time());}))+count($csModuleOrders)+($csVipCurrent?1:0)+$csApsCount; ?>)</button>
    </div>
    <?php if(!$csVisibleCats){ ?><div class="page_element sub_text">لا توجد خدمات متاحة حالياً في المتجر.</div><?php } else { ?>
    <div class="cs-home-grid">
      <?php foreach($csHomeCats as $homeCat){
        $homeId=(string)$homeCat['category_id'];$homeIconRaw=(string)($homeCat['home_icon']??'fa-magic');$homeIcon=$csHomeIconAliases[$homeIconRaw]??$homeIconRaw;$homeStyle=(string)($homeCat['home_style']??'neutral');$homeLayout=(string)($homeCat['home_layout']??'classic');
        if(!in_array($homeIcon,$csHomeIconAllowed,true))$homeIcon='fa-magic';if(!in_array($homeStyle,$csHomeStyleAllowed,true))$homeStyle='auto';if(!in_array($homeLayout,$csHomeLayoutAllowed,true))$homeLayout='classic';
        $homeCount=count($csProducts[$homeId]??array());$homeHasEmbeddedService=isset($csEmbeddedSections[$homeId]);
        $homeSub=trim((string)$homeCat['category_desc']);if($homeSub==='')$homeSub=$homeHasEmbeddedService?'خدمات المتجر المدمجة':'خدمات تخصيص واختيارات متعددة';
      ?>
      <button type="button" class="cs-home-card cs-layout-<?php echo csStoreH($homeLayout); ?> cs-tone-<?php echo csStoreH($homeStyle); ?>" data-cs-open-section="<?php echo csStoreH($homeId); ?>">
        <span class="cs-home-icon"><i class="fa <?php echo csStoreH($homeIcon); ?>" aria-hidden="true"></i></span>
        <span class="cs-home-copy"><b><?php echo csStoreH($homeCat['category_name']); ?></b><small><?php echo csStoreH($homeSub); ?></small><span class="cs-home-foot"><?php echo $homeHasEmbeddedService?'خدمات المتجر':('الخدمات: '.number_format($homeCount)); ?><?php if(!empty($homeCat['home_pinned'])){ ?><span class="cs-home-pin"><i class="fa fa-thumb-tack"></i> مثبت</span><?php } ?></span></span>
        <i class="fa fa-angle-left cs-home-arrow" aria-hidden="true"></i>
      </button>
      <?php } ?>
    </div>
    <?php } ?>
  </div>
  <div id="csStoreSections" style="display:none">
  <section class="cs-store-section" data-cs-section="my_purchases">
    <div class="cs-sections-back"><button type="button" data-cs-home-back><i class="fa fa-arrow-right"></i> العودة إلى أقسام المتجر</button></div>
    <h3 style="font-size:14px;margin:8px 0 3px">مشترياتي</h3><div class="sub_text">عرض وإدارة الخدمات التي اشتريتها. الإلغاء يوقف الخدمة دون استرداد قيمة الشراء، والتجديد يخصم من المحفظة إذا كانت الخدمة مدفوعة.</div>
    <?php if(!$csMemberOrders && !$csModuleOrders && !$csVipCurrent && !$csApsCount && !$csMemberSubscriptions){ ?><div class="page_element sub_text">لا توجد مشتريات مسجلة بعد.</div><?php } else { ?><div class="cs-store-grid">
    <?php foreach($csMemberOrders as $o){$active=(int)$o['order_status']===1;$expired=$active && (int)$o['expires_at']>0 && (int)$o['expires_at']<=time();$duration=(int)($o['duration_days']??0); ?>
      <article class="cs-store-product"><b><?php echo csStoreH($o['product_name']?:'خدمة محذوفة من الكتالوج'); ?></b><small><?php echo csStoreH($o['category_name']?:$o['category_id']); ?><br><?php echo !$active?'ملغاة':($expired?'منتهية':'نشطة'); ?><?php if((int)$o['expires_at']>0){ ?><br>الانتهاء: <?php echo date('Y-m-d H:i',(int)$o['expires_at']); ?><?php } elseif($active){ ?><br>دائمة<?php } ?></small><div class="cs-store-price">المدفوع: <?php echo number_format((int)$o['price_paid']); ?> <img src="<?php echo (int)$o['currency']===2?'default_images/icons/ruby.svg':'default_images/icons/gold.svg'; ?>" alt="" draggable="false"></div>
      <?php if($active){ ?><button type="button" class="tiny_button delete_btn" data-cs-cancel="<?php echo (int)$o['product_id']; ?>">إلغاء الخدمة</button><?php if($duration>0 && (int)$o['is_active']===1 && (int)$o['is_enabled']===1){ ?><button type="button" class="tiny_button theme_btn" data-cs-renew="<?php echo (int)$o['product_id']; ?>">تجديد الخدمة</button><?php } ?><?php } ?>
      </article>
    <?php } ?>
    <?php foreach($csMemberSubscriptions as $sub){ ?><article class="cs-store-product"><b><?php echo csStoreH($sub['plan_name']?:'اشتراك في القسم'); ?></b><small><?php echo csStoreH($sub['category_id']); ?><br>النمط: <?php echo (int)$sub['subscription_mode']; ?><br><?php echo (int)$sub['status']===1 && ((int)$sub['expires_at']===0 || (int)$sub['expires_at']>time())?'نشط':'منتهٍ أو ملغى'; ?><br>الانتهاء: <?php echo (int)$sub['expires_at']>0?date('Y-m-d H:i',(int)$sub['expires_at']):'دائم'; ?></small><div class="cs-store-price">المدفوع: <?php echo number_format((int)$sub['price_paid']); ?> <img src="<?php echo (int)$sub['currency']===2?'default_images/icons/ruby.svg':'default_images/icons/gold.svg'; ?>" alt=""></div></article><?php } ?>
    <?php foreach($csModuleOrders as $mo){ ?><article class="cs-store-product"><b><?php echo csStoreH($mo['product_title']); ?></b><small>الباقات والشراء · <?php echo csStoreH($mo['category']); ?><br>الحالة: <?php echo csStoreH($mo['status']); ?><br>رقم الطلب: <?php echo csStoreH($mo['order_code']); ?><br><?php echo date('Y-m-d H:i',(int)$mo['created_at']); ?></small><div class="cs-store-price">الكمية: <?php echo number_format((float)$mo['quantity'],0); ?> · المدفوع: <?php echo number_format((float)$mo['price'],2).' '.csStoreH($mo['currency_label']); ?></div></article><?php } ?>
    <?php if($csVipCurrent){ ?><article class="cs-store-product"><b>عضوية VIP الحالية</b><small><?php echo csStoreH($csVipCurrent['title']?:'عضوية'); ?><br>الرتبة: <?php echo (int)$csVipCurrent['rank_value']; ?><br><?php echo (int)$csVipCurrent['expires_at']===0?'دائمة':'تنتهي: '.date('Y-m-d H:i',(int)$csVipCurrent['expires_at']); ?></small><button type="button" class="tiny_button theme_btn" onclick="csStoreOpenSection('vip_membership');">عرض وتجديد العضوية</button><button type="button" class="tiny_button delete_btn" data-cs-vip-cancel="1">إلغاء عضوية VIP</button></article><?php } ?>
    <?php if($csApsCount>0){ ?><article class="cs-store-product"><b>خدمات الملف الشخصي</b><small>عدد عمليات الشراء المحفوظة: <?php echo $csApsCount; ?><br>يمكنك إدارة ملفاتك وتفعيلها من تفاصيل هذه الخدمة.</small><button type="button" class="tiny_button theme_btn" onclick="openPurchases();">إدارة مشتريات الملف الشخصي</button></article><?php } ?>
    </div><?php } ?>
  </section>
  <?php
  // Four existing service systems are first-party categories in this store page.
  // Keep their original local templates and purchase engines, without duplicating tables.
  $embeddedSections=$csEmbeddedSections;
  foreach($csVisibleCats as $cat){$cid=$cat['category_id'];$products=$csProducts[$cid]??array(); ?>
  <?php
    $sectionIcon=(string)($cat['category_icon']??'fa-magic');if(!in_array($sectionIcon,$csCategoryIconAllowed,true))$sectionIcon='fa-magic';
    $sectionColor=(string)($cat['product_card_color']??'#808080');if(!preg_match('/^#[0-9a-fA-F]{6}$/',$sectionColor))$sectionColor='#808080';
    $sectionTransparency=max(0,min(100,(int)($cat['product_card_transparency']??95)));
    $sectionRgb=sscanf($sectionColor,'#%02x%02x%02x');if(!is_array($sectionRgb)||count($sectionRgb)!==3)$sectionRgb=array(128,128,128);
    $sectionAlpha=number_format((100-$sectionTransparency)/100,2,'.','');
    $sectionBg='rgba('.(int)$sectionRgb[0].','.(int)$sectionRgb[1].','.(int)$sectionRgb[2].','.$sectionAlpha.')';
    $sectionBorder='rgba('.(int)$sectionRgb[0].','.(int)$sectionRgb[1].','.(int)$sectionRgb[2].','.number_format(max(.08,min(.32,(100-$sectionTransparency)/100+.12)),2,'.','').')';
  ?>
  <section class="cs-store-section" data-cs-section="<?php echo csStoreH($cid); ?>" style="--cs-product-card-bg:<?php echo csStoreH($sectionBg); ?>;--cs-product-card-border:<?php echo csStoreH($sectionBorder); ?>">
    <div class="cs-sections-back"><button type="button" data-cs-home-back><i class="fa fa-arrow-right"></i> العودة إلى أقسام المتجر</button></div>
    <h3 class="cs-store-section-title"><i class="fa <?php echo csStoreH($sectionIcon); ?>" aria-hidden="true"></i><span><?php echo csStoreH($cat['category_name']); ?></span></h3>
    <div class="sub_text"><?php echo csStoreH($cat['category_desc']); ?></div>
    <?php if(isset($embeddedSections[$cid])) { $moduleSlug=$embeddedSections[$cid]['slug']; $readOnly=!csStoreCanBuyCategory($cat,$data); $moduleLang=__DIR__.'/../modules/'.$moduleSlug.'/language/'.preg_replace('/[^a-zA-Z0-9_-]/','',(string)$data['user_language']).'.php'; if(!is_file($moduleLang))$moduleLang=__DIR__.'/../modules/'.$moduleSlug.'/language/Default.php'; if(is_file($moduleLang))require $moduleLang; ?>
      <?php if($readOnly){ ?><div class="page_element sub_text">يمكنك مشاهدة هذا القسم، لكن رتبتك لا تملك صلاحية الشراء فيه.</div><?php } ?>
      <div class="cs-store-module-content <?php echo $readOnly?'cs-store-module-readonly':''; ?>">
      <?php if($cid==='purchase_store'){ require __DIR__.'/../modules/purchase_store/system/template.php'; }
        elseif($cid==='service_purchase'){ require __DIR__.'/../modules/service_purchase/system/template.php'; }
        elseif($cid==='vip_membership'){ require __DIR__.'/../modules/vip/system/template.php'; }
        elseif($cid==='aps_profile'){ require __DIR__.'/../modules/aps_store_gold/system/box/store_box.php'; } ?>
      </div>
    <?php } else { $csServiceType=trim((string)($cat['service_type']??''));if($csServiceType==='')$csServiceType=$cid;$csPlans=csStorePlanRows($cid);$csFirstPlan=(count($csPlans)>0?$csPlans[0]:null); ?>
    <div class="cs-product-preview" data-cs-preview="<?php echo csStoreH($cid); ?>" data-cs-service-type="<?php echo csStoreH($csServiceType); ?>">
      <div><div class="cs-preview-stage"><div class="cs-preview-avatar-wrap"><img class="cs-preview-avatar" src="<?php echo csStoreH(myAvatar($data['user_tumb'])); ?>" alt=""><img class="cs-preview-frame" alt=""></div><div class="cs-preview-name"><?php echo csStoreH($data['user_name']); ?></div><img class="cs-preview-product-image" alt=""></div><div class="cs-preview-caption">معاينة تقريبية لمظهر الخدمة في واجهة الشات الفعلية</div></div>
      <div class="cs-preview-controls"><div class="cs-preview-product-title">اختر منتجاً لمعاينته</div><div class="cs-preview-product-desc">حدد بطاقة من المنتجات بالأسفل لعرض شكلها وسعرها وباقاتها.</div>
        <label class="label">نوع الشراء أو الاشتراك</label><select class="full_input cs-plan-select"><option value="0">شراء منفرد</option><?php foreach($csPlans as $pl){ ?><option value="<?php echo (int)$pl['plan_id']; ?>" data-price="<?php echo (int)$pl['price']; ?>" data-currency="<?php echo (int)$pl['currency']; ?>" data-days="<?php echo (int)$pl['duration_days']; ?>" data-mode="<?php echo (int)$pl['subscription_mode']; ?>" data-badge="<?php echo csStoreH($pl['badge_visible']?$pl['badge_text']:''); ?>" data-description-mode="<?php echo csStoreH($pl['description_mode']); ?>" data-description="<?php echo csStoreH($pl['description_text']); ?>"><?php echo csStoreH($pl['plan_name']); ?> — <?php echo number_format((int)$pl['price']); ?> <?php echo (int)$pl['currency']===2?'ياقوت':'ذهب'; ?> / <?php echo (int)$pl['duration_days']; ?> يوم</option><?php } ?></select>
        <div class="cs-preview-badge" style="display:none"></div><div class="cs-preview-price"><span>السعر:</span><b class="cs-preview-price-value">—</b><img class="cs-preview-currency" src="default_images/icons/gold.svg" alt=""></div><div class="cs-preview-duration sub_text">المدة: حسب المنتج أو الباقة</div>
        <div class="cs-preview-actions"><button type="button" class="reg_button ok_btn cs-preview-single" disabled>شراء منفرد</button><button type="button" class="reg_button theme_btn cs-preview-subscribe" style="display:none" disabled>تأكيد الاشتراك</button></div>
      </div>
    </div>
    <div class="cs-store-tools"><span class="sub_text">عدد الخدمات: <?php echo count($products); ?></span><select class="full_input cs-store-sort" aria-label="ترتيب الخدمات"><option value="manual">ترتيب الإدارة</option><option value="free">المجانية أولاً</option><option value="low">الأقل سعراً</option><option value="high">الأعلى سعراً</option><option value="new">الأحدث</option><option value="popular">الأكثر شراءً</option></select></div>
    <?php if(!$products){ ?><div class="page_element sub_text">لا توجد منتجات منشورة في هذا القسم حالياً.</div><?php } ?>
    <div class="cs-store-grid">
    <?php foreach($products as $p){
      if(!csStoreCanViewProduct($p,$data))continue;
      $owned=csStoreUserOwns($data['user_id'],$p['product_id']);$effectActive=csStoreEffectIsActive($data['user_id'],$p,$data['user_roomid']);$isFree=csStoreProductIsFree($p,$data);
      $img='';
      if($p['product_image']!=='')$img='addons/chat_store/files/products/'.rawurlencode(basename($p['product_image']));
      elseif(in_array($cid,array('vip_frames','standard_frames'),true))$img=csStoreFrameUrl($p['effect_value']);
      $safeEffect=csStoreValidCssValue($p['effect_value']);
      ?>
      <article class="cs-store-product" data-cs-product="<?php echo (int)$p['product_id']; ?>" data-price="<?php echo (int)$p['price']; ?>" data-currency="<?php echo (int)$p['currency']; ?>" data-free="<?php echo $isFree?'1':'0'; ?>" data-days="<?php echo (int)$p['duration_days']; ?>" data-created="<?php echo (int)$p['created_at']; ?>" data-popular="<?php echo (int)$p['purchase_count']; ?>" data-order="<?php echo (int)$p['sort_order']; ?>" data-name="<?php echo csStoreH($p['product_name']); ?>" data-desc="<?php echo csStoreH($p['product_desc']); ?>" data-image="<?php echo csStoreH($img); ?>" data-effect="<?php echo csStoreH($p['effect_value']); ?>" data-type="<?php echo csStoreH($csServiceType); ?>" data-owned="<?php echo $owned?'1':'0'; ?>">
        <?php if($img!==''){ ?><img src="<?php echo csStoreH($img); ?>" alt="" draggable="false"><?php } elseif($cid==='nick_styles' && preg_match('/^(?:nbgif|nbackgif)([0-9]{1,3})$/',(string)$p['effect_value'],$gifMatch) && is_file(__DIR__.'/../files/integrated_assets/Nick_Styles/images/'.(int)$gifMatch[1].'.gif')){ ?><div class="cs-store-swatch" style="background-image:url('addons/chat_store/files/integrated_assets/Nick_Styles/images/<?php echo (int)$gifMatch[1]; ?>.gif');background-size:cover;background-position:center"></div><?php } elseif(in_array($cid,array('name_colors','text_colors'),true) && preg_match('/^(?:ncolor|n2color|n3color|bcolor|bgradd|bgcolor|bg2color|bgif)[0-9]+$/',(string)$p['effect_value'])){ ?><div class="cs-store-swatch"><span class="<?php echo csStoreH($p['effect_value']); ?>">Aa</span></div><?php } elseif(is_string($safeEffect) && strpos($safeEffect,'linear-gradient')===0){ ?><div class="cs-store-swatch" style="background:<?php echo csStoreH($safeEffect); ?>"></div><?php } elseif(is_string($safeEffect) && preg_match('/^#[0-9a-f]{3,8}$/i',$safeEffect)){ ?><div class="cs-store-swatch" style="background:<?php echo csStoreH($safeEffect); ?>"></div><?php } else { ?><div class="cs-store-product-icon"><i class="fa fa-magic"></i></div><?php } ?>
        <b><?php echo csStoreH($p['product_name']); ?></b>
        <small><?php echo csStoreH($p['product_desc']); ?><?php if($cid==='private_box_color' && isset($csPrivateSlots[$p['effect_slot']])){ ?><br><?php echo csStoreH($csPrivateSlots[$p['effect_slot']]); ?><?php } ?></small>
        <?php if(in_array($cid,array('name_colors','userlist_glow','text_colors','chat_colors','mood_color','private_box_color'),true)){ $v=csStoreValidCssValue($p['effect_value']);if(is_string($v)&&preg_match('/^#[0-9a-f]{3,8}$/i',$v)){ ?><input type="color" class="cs-store-custom-value" value="<?php echo csStoreH($v); ?>" aria-label="اختيار اللون"><?php } } ?>
        <?php if($cid==='text_colors'){ ?>
          <select class="full_input cs-store-custom-font" aria-label="خط الرسالة"><?php foreach($csFonts as $fv=>$fl){ ?><option value="<?php echo csStoreH($fv); ?>"><?php echo csStoreH($fl); ?></option><?php } ?></select>
          <select class="full_input cs-store-custom-weight" aria-label="وزن الخط"><?php foreach($csWeights as $wv=>$wl){ ?><option value="<?php echo csStoreH($wv); ?>"><?php echo csStoreH($wl); ?></option><?php } ?></select>
        <?php } ?>
        <?php if(in_array($cid,array('name_colors','fancy_name','nick_styles'),true)){ ?>
          <select class="full_input cs-store-custom-font" aria-label="خط الاسم"><?php foreach($csNameFonts as $fv=>$fl){ ?><option value="<?php echo csStoreH($fv); ?>"><?php echo csStoreH($fl); ?></option><?php } ?></select>
        <?php } ?>
        <?php if($cid==='mood_color'){ ?><input type="text" class="full_input cs-store-custom-text" maxlength="80" placeholder="اكتب حالتك (اختياري)"><?php } ?>
        <?php if($cid==='fancy_name'){ ?><input type="text" class="full_input cs-store-custom-text" maxlength="80" placeholder="اسم مزخرف مخصص (اختياري)"><?php } ?>
        <div class="cs-store-price"><?php if($isFree){echo 'مجاني';}else{echo number_format((int)$p['price']); ?><img src="<?php echo (int)$p['currency']===2?'default_images/icons/ruby.svg':'default_images/icons/gold.svg'; ?>" alt="" draggable="false"><?php } ?></div>
        <button type="button" data-cs-select="<?php echo (int)$p['product_id']; ?>">اختيار</button>
        <?php if($effectActive){ ?><button type="button" class="tiny_button delete_btn" data-cs-clear="<?php echo (int)$p['product_id']; ?>">إيقاف التأثير (تبقى الملكية)</button><?php } ?>
      </article>
    <?php } ?>
    </div>
    <?php if($cid==='private_bg'){ ?>
      <div class="cs-store-upload-box">
        <?php if($csPrivateBgUploadAllowed){ ?>
          <p class="label"><i class="fa fa-upload"></i> رفع خلفية شخصية خاصة بك</p>
          <input type="file" class="full_input" accept="image/png,image/jpeg,image/webp,image/gif" data-cs-upload="private_bg">
          <button type="button" class="reg_button theme_btn tmargin10" data-cs-upload-btn="private_bg">رفع وتفعيل الخلفية</button>
          <small class="sub_text">الخلفية تظهر لك في محادثاتك الخاصة فقط. الصيغ المقبولة PNG وJPG وWEBP وGIF، بحد أقصى 4 ميغابايت وضمن أبعاد آمنة.</small>
        <?php } else { ?>
          <div class="sub_text">اشترِ خدمة خلفية الخاص أولاً لفتح خيار رفع خلفيتك الشخصية.</div>
        <?php } ?>
        <div class="tmargin10"><label class="label">شفافية خلفية الخاص: <b id="csPrivateOpacityValue"><?php echo $csPrivateBgOpacity; ?>%</b></label><input type="range" min="0" max="100" step="1" value="<?php echo $csPrivateBgOpacity; ?>" id="csPrivateOpacity" style="width:100%" <?php echo $csPrivateBgUploadAllowed?'':'disabled'; ?>></div>
      </div>
    <?php } ?>
    <?php } // end native product category branch ?>
  </section>
  <?php } ?>
  </div>
</div>

<div class="cs-store-confirm-backdrop" id="csStoreConfirmModal" role="dialog" aria-modal="true" aria-labelledby="csStoreConfirmTitle"><div class="cs-store-confirm"><h3 id="csStoreConfirmTitle"><i class="fa fa-shopping-cart"></i> تأكيد الشراء</h3><div class="cs-store-confirm-row"><span>المنتج</span><b data-cs-confirm-name>—</b></div><div class="cs-store-confirm-row"><span>الباقة / العملية</span><b data-cs-confirm-plan>شراء منفرد</b></div><div class="cs-store-confirm-row"><span>المدة</span><b data-cs-confirm-days>—</b></div><div class="cs-store-confirm-row cs-store-confirm-total"><span>السعر النهائي</span><b data-cs-confirm-price>—</b></div><div class="cs-store-confirm-actions"><button type="button" class="default_btn" data-cs-confirm-cancel>إلغاء</button><button type="button" class="ok_btn" data-cs-confirm-accept>تأكيد</button></div></div></div>

<script data-cfasync="false">
(function($){
 if(!$) return;
 window.csStoreOpenSection=function(id){var target=$('#csIntegratedStore .cs-store-section').filter(function(){return $(this).attr('data-cs-section')===id;}).first();if(!target.length)return;$('#csStoreHome').hide();$('#csStoreSections').show();$('#csIntegratedStore .cs-store-section').removeClass('active');target.addClass('active');};
 $('#csIntegratedStore').off('click.csHome').on('click.csHome','[data-cs-open-section]',function(){window.csStoreOpenSection($(this).attr('data-cs-open-section'));}).on('click.csBack','[data-cs-home-back]',function(){$('#csStoreSections').hide();$('#csIntegratedStore .cs-store-section').removeClass('active');$('#csStoreHome').show();});
 $('#csIntegratedStore').off('change.csSort').on('change.csSort','.cs-store-sort',function(){var mode=$(this).val(),grid=$(this).closest('.cs-store-section').find('.cs-store-grid'),cards=grid.children('.cs-store-product').get();cards.sort(function(a,b){var A=$(a).data(),B=$(b).data();if(mode==='free')return B.free-A.free||(A.order-B.order);if(mode==='low')return A.price-B.price;if(mode==='high')return B.price-A.price;if(mode==='new')return B.created-A.created;if(mode==='popular')return B.popular-A.popular;return A.order-B.order;});$.each(cards,function(i,c){grid.append(c);});});
 var csPending=null;
 function csRequestId(){return 'cs'+Date.now().toString(36)+'_'+Math.random().toString(36).slice(2,14);}
 function csCurrency(n,c){return String(n||0).replace(/\B(?=(\d{3})+(?!\d))/g,',')+' '+(parseInt(c,10)===2?'ياقوت':'ذهب');}
 function csSelectProduct(card){var $card=$(card),$section=$card.closest('.cs-store-section'),$preview=$section.find('.cs-product-preview').first();if(!$preview.length)return;
   $section.find('.cs-store-product').removeClass('cs-selected');$card.addClass('cs-selected');
   var d=$card.data();$preview.attr('data-selected-product',d.csProduct||$card.attr('data-cs-product'));
   var pid=parseInt($card.attr('data-cs-product'),10)||0;
   $preview.find('.cs-preview-product-title').text(d.name||$card.attr('data-name')||'المنتج');$preview.find('.cs-preview-product-desc').text(d.desc||$card.attr('data-desc')||'');
   var $stage=$preview.find('.cs-preview-stage'),$name=$stage.find('.cs-preview-name'),$img=$stage.find('.cs-preview-product-image'),$frame=$stage.find('.cs-preview-frame');
   $name.show().css({background:'rgba(120,120,120,.12)',backgroundImage:'none',color:'inherit'});$img.hide().attr('src','');$frame.hide().attr('src','');
   var type=String($card.attr('data-type')||''),image=String($card.attr('data-image')||''),effect=String($card.attr('data-effect')||'');
   if(type==='vip_frames'||type==='standard_frames'){if(image){$frame.attr('src',image).show();}}
   else if(type==='name_banner'){if(image){$name.css({backgroundImage:'url("'+image.replace(/["\\]/g,'')+'")',backgroundSize:'100% 100%',backgroundPosition:'center',backgroundRepeat:'no-repeat',padding:'9px 18px'});}}
   else if(type==='message_banner'){if(image){$name.css({backgroundImage:'url("'+image.replace(/["\\]/g,'')+'")',backgroundSize:'100% 100%',padding:'12px 20px'}).text('مثال رسالة عامة');}}
   else if(image){$img.attr('src',image).show();$name.hide();}
   else if(/^#[0-9a-f]{3,8}$/i.test(effect))$name.css({color:effect});
   else if(/^linear-gradient/i.test(effect))$name.css({background:effect,backgroundClip:'text',webkitBackgroundClip:'text',color:'transparent'});
   var owned=String($card.attr('data-owned'))==='1';$preview.find('.cs-preview-single').prop('disabled',false).text(owned?'تفعيل / تطبيق':'شراء منفرد');
   csUpdatePlan($preview);
 }
 function csUpdatePlan($preview){var $card=$preview.closest('.cs-store-section').find('.cs-store-product.cs-selected').first();if(!$card.length)return;var p=$card.data(),$sel=$preview.find('.cs-plan-select'),$opt=$sel.find('option:selected'),planId=parseInt($sel.val(),10)||0;
   var price=planId?parseInt($opt.attr('data-price'),10)||0:(parseInt($card.attr('data-free'),10)===1?0:parseInt($card.attr('data-price'),10)||0);
   var currency=planId?parseInt($opt.attr('data-currency'),10)||1:parseInt($card.attr('data-currency'),10)||1;
   var days=planId?parseInt($opt.attr('data-days'),10)||0:parseInt($card.attr('data-days'),10)||0;
   var badge=planId?String($opt.attr('data-badge')||''):'';
   var mode=planId?parseInt($opt.attr('data-mode'),10)||1:0;
   var description=planId?String($opt.attr('data-description')||''):'';
   var descriptionMode=planId?String($opt.attr('data-description-mode')||'auto'):'auto';
   if(planId){
     if(descriptionMode==='product')description=String($card.attr('data-desc')||'');
     else if(descriptionMode==='auto'){
       if(mode===1)description='اشتراك يتيح لك اختيار أي منتج متاح في هذا القسم وتغييره طوال مدة الاشتراك.';
       else if(mode===2)description='اشتراك يتيح استخدام المنتجات المحددة في مجموعة هذه الباقة فقط.';
       else if(mode===3)description='اشتراك مخصص للخدمة أو القسم المحدد في هذه الباقة.';
       else description='هذا الاشتراك يمنحك المنتج الذي اخترته وحده طوال مدة الاشتراك.';
     }
   }
   $preview.find('.cs-preview-price-value').text(price===0?'مجاني':csCurrency(price,currency));$preview.find('.cs-preview-currency').toggle(price>0).attr('src',currency===2?'default_images/icons/ruby.svg':'default_images/icons/gold.svg');
   $preview.find('.cs-preview-duration').text(days>0?'المدة: '+days+' يوم':'المدة: دائمة / حسب الخدمة');
   $preview.find('.cs-preview-badge').toggle(!!badge).text(badge);
   if(planId){$preview.find('.cs-preview-subscribe').show().prop('disabled',false);$preview.find('.cs-preview-single').hide();$preview.find('.cs-preview-product-desc').text(description||String($card.attr('data-desc')||''));}
   else{$preview.find('.cs-preview-subscribe').hide();$preview.find('.cs-preview-single').show();$preview.find('.cs-preview-product-desc').text(String($card.attr('data-desc')||''));}
 }
 $('#csIntegratedStore').off('click.csSelect').on('click.csSelect','[data-cs-select],.cs-store-product',function(e){if($(e.target).is('input,select,option') || ($(e.target).is('button') && !$(e.target).is('[data-cs-select]')))return;var card=$(this).closest('.cs-store-product');if(card.length)csSelectProduct(card);})
 .off('change.csPlan').on('change.csPlan','.cs-plan-select',function(){csUpdatePlan($(this).closest('.cs-product-preview'));})
 .off('click.csPreviewAction').on('click.csPreviewAction','.cs-preview-single,.cs-preview-subscribe',function(){var $b=$(this),$preview=$b.closest('.cs-product-preview'),$card=$preview.closest('.cs-store-section').find('.cs-store-product.cs-selected').first();if(!$card.length){callSaved('اختر منتجاً أولاً لمعاينته.',3);return;}var planId=parseInt($preview.find('.cs-plan-select').val(),10)||0;var d=$card.data();var $opt=$preview.find('.cs-plan-select option:selected');var price=planId?(parseInt($opt.attr('data-price'),10)||0):(parseInt($card.attr('data-free'),10)===1?0:parseInt($card.attr('data-price'),10)||0);var currency=planId?(parseInt($opt.attr('data-currency'),10)||1):(parseInt($card.attr('data-currency'),10)||1);var days=planId?(parseInt($opt.attr('data-days'),10)||0):(parseInt($card.attr('data-days'),10)||0);csPending={action:planId?'buy_plan':'buy',request_id:csRequestId(),product_id:parseInt($card.attr('data-cs-product'),10),plan_id:planId,selected_value:$card.find('.cs-store-custom-value').val()||'',custom_text:$card.find('.cs-store-custom-text').val()||'',custom_font:$card.find('.cs-store-custom-font').val()||'',custom_weight:$card.find('.cs-store-custom-weight').val()||''};$('#csStoreConfirmModal').addClass('open').find('[data-cs-confirm-name]').text($card.attr('data-name')||'منتج');$('#csStoreConfirmModal [data-cs-confirm-plan]').text(planId?($opt.text().split(' — ')[0]||'اشتراك'):'شراء منفرد');$('#csStoreConfirmModal [data-cs-confirm-days]').text(days>0?days+' يوم':'دائم');$('#csStoreConfirmModal [data-cs-confirm-price]').text(price===0?'مجاني':csCurrency(price,currency));$('#csStoreConfirmModal [data-cs-confirm-accept]').text(planId?'تأكيد الاشتراك':'تأكيد الشراء').prop('disabled',false);})
 .off('click.csConfirmCancel').on('click.csConfirmCancel','[data-cs-confirm-cancel]',function(){$('#csStoreConfirmModal').removeClass('open');csPending=null;})
 .off('click.csConfirmAccept').on('click.csConfirmAccept','[data-cs-confirm-accept]',function(){if(!csPending)return;var b=$(this);b.prop('disabled',true).text('جارٍ التنفيذ...');var payload=$.extend({token:utk},csPending);$.post('addons/chat_store/system/integrated_action.php',payload,function(r){if(r&&r.success){$('#csStoreConfirmModal').removeClass('open');callSaved(r.message||'تمت العملية بنجاح',1);location.reload();}else{callSaved((r&&r.message)||system.error,3);b.prop('disabled',false).text(csPending.action==='buy_plan'?'تأكيد الاشتراك':'تأكيد الشراء');}},'json').fail(function(){callSaved(system.error,3);b.prop('disabled',false).text('تأكيد');});});
 $('#csIntegratedStore').off('click.csMember').on('click.csMember','[data-cs-cancel],[data-cs-renew]',function(){var b=$(this),cancel=b.is('[data-cs-cancel]'),pid=cancel?b.attr('data-cs-cancel'):b.attr('data-cs-renew');if(cancel&&!confirm('سيتم إلغاء الخدمة وإيقاف تأثيرها، ولن تُسترد قيمة الشراء. هل تريد المتابعة؟'))return;b.prop('disabled',true);$.post('addons/chat_store/system/integrated_action.php',{action:cancel?'member_cancel':'member_renew',product_id:pid,token:utk},function(r){callSaved((r&&r.message)||system.error,r&&r.success?1:3);if(r&&r.success)location.reload();else b.prop('disabled',false);},'json').fail(function(){callSaved(system.error,3);b.prop('disabled',false);});});
 $('#csIntegratedStore').off('click.csVipCancel').on('click.csVipCancel','[data-cs-vip-cancel]',function(){var b=$(this);if(!confirm('سيتم إنهاء عضوية VIP وإعادة رتبتك السابقة دون استرداد قيمة الشراء. هل تريد المتابعة؟'))return;b.prop('disabled',true);$.post('addons/chat_store/modules/vip/system/action.php',{cancel_membership:1,token:utk},function(r){if(r&&r.code){callSaved(r.emessage||'تم إلغاء العضوية',1);location.reload();}else{callSaved((r&&r.emessage)||system.error,3);b.prop('disabled',false);}},'json').fail(function(){callSaved(system.error,3);b.prop('disabled',false);});});
 $('#csIntegratedStore').off('click.csClear').on('click.csClear','[data-cs-clear]',function(){var b=$(this);if(!confirm('إيقاف التأثير الحالي؟ ستبقى ملكية المنتج في مشترياتك.'))return;b.prop('disabled',true);$.post('addons/chat_store/system/integrated_action.php',{action:'clear_effect',product_id:b.attr('data-cs-clear'),token:utk},function(r){if(r&&r.success){callSaved(r.message||'تم إيقاف التأثير',1);location.reload();}else{callSaved((r&&r.message)||system.error,3);b.prop('disabled',false);}},'json').fail(function(){b.prop('disabled',false);callSaved(system.error,3);});});
 $('#csIntegratedStore').off('click.csUpload').on('click.csUpload','[data-cs-upload-btn]',function(){var cat=$(this).attr('data-cs-upload-btn'),input=$('#csIntegratedStore [data-cs-upload="'+cat+'"]').get(0);if(!input||!input.files||!input.files[0]){callSaved(system.noFile,3);return;}var fd=new FormData();fd.append('action','member_upload');fd.append('category_id',cat);fd.append('file',input.files[0]);fd.append('token',utk);var b=$(this);b.prop('disabled',true);$.ajax({url:'addons/chat_store/system/integrated_action.php',type:'POST',data:fd,processData:false,contentType:false,dataType:'json',success:function(r){if(r&&r.success){callSaved(r.message||'تم الرفع والتفعيل',1);location.reload();}else{callSaved((r&&r.message)||system.error,3);}},error:function(){callSaved(system.error,3);},complete:function(){b.prop('disabled',false);}});});
 $('#csIntegratedStore').off('input.csPrivateOpacity').on('input.csPrivateOpacity','#csPrivateOpacity',function(){$('#csPrivateOpacityValue').text($(this).val()+'%');});
 $('#csIntegratedStore').off('change.csPrivateOpacity').on('change.csPrivateOpacity','#csPrivateOpacity',function(){var v=parseInt($(this).val(),10)||0;$.post('addons/chat_store/system/integrated_action.php',{action:'set_private_bg_opacity',opacity:v,token:utk},function(r){callSaved((r&&r.message)||system.error,r&&r.success?1:3);},'json').fail(function(){callSaved(system.error,3);});});
})(window.jQuery);
</script>
