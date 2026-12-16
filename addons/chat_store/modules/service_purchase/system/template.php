<?php
if(defined('BOOM') && defined('BOOM_PATH')) require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php';
require_once __DIR__.'/functions.php';
if(!isMember($data) || !csStoreModuleCan('service_purchase','view')) die();
$s=spSettings();
if(empty($s['enabled'])) die();
$spCategory=csStoreModuleCategory('service_purchase');
$spPageTitle=$spCategory ? (string)$spCategory['category_name'] : (string)$s['page_title'];
$plans=spAllPlans(true,(int)$data['user_rank']);
$categories=spCategories();
$grouped=array();foreach($plans as $p){$grouped[$p['category']][]=$p;}
$ready=(strlen(spNormalizeWhatsApp($s['whatsapp_number']))>=8 && strlen(spNormalizeWhatsApp($s['whatsapp_number']))<=15);
$token=setToken();
?>
<link rel="stylesheet" href="addons/chat_store/modules/service_purchase/files/service_purchase.css?v=1">
<div class="sp-page" dir="rtl">
  <div class="sp-hero">
    <div class="sp-hero-symbol"><i class="fa fa-shopping-bag"></i></div>
    <div class="sp-hero-title"><?php echo htmlspecialchars($spPageTitle,ENT_QUOTES,'UTF-8'); ?></div>
    <div class="sp-hero-sub">اختر الباقة المناسبة، ثم تواصل معنا لإتمام طلب الشراء.</div>
  </div>
  <?php if(empty($plans)){ ?><div class="sp-empty"><i class="fa fa-box-open"></i><strong>لا توجد باقات متاحة حالياً</strong><span>يمكنك التواصل معنا للاستفسار عن الخدمات أو العودة لاحقاً.</span></div><?php } ?>
  <?php foreach($categories as $category=>$label){ if(empty($grouped[$category])) continue; ?>
    <section class="sp-section" aria-label="<?php echo htmlspecialchars($label,ENT_QUOTES,'UTF-8'); ?>">
      <div class="sp-section-head"><span class="sp-section-mark"></span><h3><?php echo htmlspecialchars($label,ENT_QUOTES,'UTF-8'); ?></h3><span class="sp-section-count"><?php echo count($grouped[$category]); ?> باقة</span></div>
      <div class="sp-plan-grid">
        <?php foreach($grouped[$category] as $p){ $icon=spPlanIcon($p); ?>
          <button type="button" class="sp-plan-card" onclick="spOpenPlan(<?php echo (int)$p['plan_id']; ?>)" data-plan-id="<?php echo (int)$p['plan_id']; ?>">
            <span class="sp-plan-top"><span class="sp-plan-icon"><img src="<?php echo htmlspecialchars($icon,ENT_QUOTES,'UTF-8'); ?>" alt=""></span><span class="sp-plan-arrow"><i class="fa fa-chevron-left"></i></span></span>
            <span class="sp-plan-name"><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?></span>
            <?php if(trim((string)$p['description'])!==''){ ?><span class="sp-plan-description"><?php echo htmlspecialchars($p['description'],ENT_QUOTES,'UTF-8'); ?></span><?php } ?>
            <span class="sp-plan-details"><?php echo htmlspecialchars(spPlanDetails($p),ENT_QUOTES,'UTF-8'); ?></span>
            <span class="sp-plan-bottom"><span class="sp-plan-price"><?php echo spMoneyText($p['price']); ?><small><?php echo htmlspecialchars($s['currency_label'],ENT_QUOTES,'UTF-8'); ?></small></span><span class="sp-plan-cta"><?php echo htmlspecialchars($s['button_label'],ENT_QUOTES,'UTF-8'); ?></span></span>
          </button>
        <?php } ?>
      </div>
    </section>
  <?php } ?>
  <div class="sp-contact-card">
    <div class="sp-contact-icon"><i class="fa fa-whatsapp"></i></div>
    <div class="sp-contact-copy"><strong><?php echo htmlspecialchars($s['footer_title'],ENT_QUOTES,'UTF-8'); ?></strong><span><?php echo nl2br(htmlspecialchars($s['footer_note'],ENT_QUOTES,'UTF-8')); ?></span></div>
    <button type="button" class="sp-contact-main" onclick="spOpenPlan(0)" <?php echo !$ready?'disabled':''; ?>><i class="fa fa-whatsapp"></i> <?php echo htmlspecialchars($s['button_label'],ENT_QUOTES,'UTF-8'); ?></button>
  </div>
  <?php if(!$ready){ ?><div class="sp-config-warning">خدمة التواصل غير مهيأة حالياً. يرجى مراجعة إدارة الشات.</div><?php } ?>
</div>
<div class="sp-modal-backdrop" id="sp_plan_modal" hidden onclick="if(event.target===this)spClosePlan()">
  <div class="sp-modal" role="dialog" aria-modal="true" aria-labelledby="sp_modal_title">
    <button type="button" class="sp-modal-close" onclick="spClosePlan()" aria-label="إغلاق">×</button>
    <div class="sp-modal-icon"><i class="fa fa-whatsapp"></i></div>
    <h3 id="sp_modal_title">تأكيد طلب الباقة</h3>
    <div class="sp-modal-summary" id="sp_modal_summary">اختر الباقة التي تريدها.</div>
    <p class="sp-modal-note">سيتم فتح واتساب برسالة تحتوي على اسم الباقة وسعرها وتفاصيلها، دون إظهار رقم التواصل في صفحة الشات.</p>
    <form id="sp_contact_form" method="post" action="addons/chat_store/modules/service_purchase/system/contact.php" target="_blank">
      <input type="hidden" name="token" value="<?php echo htmlspecialchars($token,ENT_QUOTES,'UTF-8'); ?>">
      <input type="hidden" name="plan_id" id="sp_contact_plan_id" value="0">
      <button type="submit" class="sp-modal-contact" <?php echo !$ready?'disabled':''; ?>><i class="fa fa-whatsapp"></i> <?php echo htmlspecialchars($s['button_label'],ENT_QUOTES,'UTF-8'); ?></button>
    </form>
    <button type="button" class="sp-modal-cancel" onclick="spClosePlan()">رجوع</button>
  </div>
</div>
<script data-cfasync="false">
var spPlanData=<?php echo json_encode(array_map(function($p) use ($s){return array('id'=>(int)$p['plan_id'],'title'=>$p['title'],'description'=>$p['description'],'category'=>spCategories()[$p['category']]??$p['category'],'details'=>spPlanDetails($p),'price'=>spMoneyText($p['price']),'currency'=>$s['currency_label']);},$plans),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
function spOpenPlan(id){var p=spPlanData.find(function(x){return Number(x.id)===Number(id);});$('#sp_contact_plan_id').val(p?Number(p.id):0);var lines=[];if(p){lines.push('<b>'+ $('<div>').text(p.title).html() +'</b>');lines.push($('<div>').text(p.category).html());lines.push($('<div>').text(p.details).html());lines.push('<strong>'+ $('<div>').text(p.price+' '+p.currency).html() +'</strong>');if(p.description){lines.push($('<div>').text(p.description).html());}}else{lines.push('تواصل للاستفسار عن الباقات المتاحة.');}$('#sp_modal_summary').html(lines.join('<br>'));$('#sp_plan_modal').prop('hidden',false).addClass('sp-modal-open');$('body').addClass('sp-no-scroll');}
function spClosePlan(){$('#sp_plan_modal').prop('hidden',true).removeClass('sp-modal-open');$('body').removeClass('sp-no-scroll');}
$('#sp_contact_form').on('submit',function(){setTimeout(spClosePlan,150);});
$(document).on('keydown.spPurchase',function(e){if(e.key==='Escape')spClosePlan();});
</script>
