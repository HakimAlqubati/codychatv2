<?php
if(defined('BOOM') && defined('BOOM_PATH')) require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php';
if(!isMember($data) || !csStoreModuleCan('purchase_store','view') || !ps2EnsureSchema()){ die(); }
$psSettings=ps2Settings();
if(empty($psSettings['enabled'])){ die(); }
$psCategory=csStoreModuleCategory('purchase_store');
$psTitle=$psCategory ? (string)$psCategory['category_name'] : (trim((string)$psSettings['page_title'])!==''?(string)$psSettings['page_title']:'خدمة الشراء');
$psCategoryLabels=ps2Categories($psSettings);
$psRank=(int)$data['user_rank'];
$psGoldEnabled=useWallet();
$psLevelsEnabled=ps2LevelSystemEnabled();
$psLikesEnabled=function_exists('useLike') && useLike();
$psFlamesEnabled=!empty($psSettings['flames_enabled']);
$psGoldBalance=$psGoldEnabled?(int)$data['user_gold']:0;
$psRubyBalance=$psGoldEnabled?(int)$data['user_ruby']:0;
$psLevelBalance=(int)$data['user_level'];
$psFlameBalance=ps2FlameBalance((int)$data['user_id']);
$psGiftDaily=ps2DailyGiftStatus((int)$data['user_id'],(int)$psSettings['daily_gift_level_limit']);
$psPaymentOptions=ps2PaymentOptions($psSettings);
$psExternal=array();
foreach(array('membership','gold','flames','levels','likes') as $cat){
    $psExternal[$cat]=ps2AllProducts($cat,'external',$psRank);
    if($cat==='flames' && (!$psFlamesEnabled || !$psGoldEnabled)){ $psExternal[$cat]=array(); }
    if($cat==='gold' && !$psGoldEnabled){ $psExternal[$cat]=array(); }
    if($cat==='levels' && !$psLevelsEnabled){ $psExternal[$cat]=array(); }
    if($cat==='likes' && !$psLikesEnabled){ $psExternal[$cat]=array(); }
}
$psExternal['membership']=array_values(array_filter($psExternal['membership'],function($p) use($data){
    return !ps2MembershipAlreadyCovered((int)$data['user_id'],(int)$data['user_rank'],$p);
}));
$psWalletLevelProducts=($psGoldEnabled&&$psLevelsEnabled&&!empty($psSettings['internal_levels_enabled']))?ps2AllProducts('levels','wallet',$psRank):array();
$psWalletLikeProducts=($psGoldEnabled&&$psLikesEnabled&&!empty($psSettings['internal_levels_enabled']))?ps2AllProducts('likes','wallet',$psRank):array();
$psWalletProducts=array_merge($psWalletLevelProducts,$psWalletLikeProducts);
$psTabIcons=array('membership'=>'fa-crown','gold'=>'fa-coins','flames'=>'fa-fire','levels'=>'fa-level-up-alt','likes'=>'fa-heart');
$psTabProducts=array('membership'=>!empty($psExternal['membership']),'gold'=>!empty($psExternal['gold']),'flames'=>!empty($psExternal['flames']),'levels'=>!empty($psExternal['levels'])||!empty($psWalletLevelProducts),'likes'=>!empty($psExternal['likes'])||!empty($psWalletLikeProducts));
$psVisibleTabKeys=array_keys(array_filter($psTabProducts));
$psVisibleTabs=count($psVisibleTabKeys);
$psVisibleBalances=($psGoldEnabled?2:0)+($psLevelsEnabled?1:0);
$psRequestKey=bin2hex(random_bytes(32));
$psOrders=array();
$orderStmt=$mysqli->prepare('SELECT o.order_code,o.product_title,o.price,o.currency_label,o.status,o.created_at,o.payment_method,r.user_name AS recipient_name FROM boom_ps2_store_orders o LEFT JOIN boom_users r ON r.user_id=o.recipient_id WHERE o.buyer_id=? ORDER BY o.order_id DESC LIMIT 8');
if($orderStmt){
    $uid=(int)$data['user_id'];$orderStmt->bind_param('i',$uid);$orderStmt->execute();$res=$orderStmt->get_result();
    if($res){ while($row=$res->fetch_assoc()){ $psOrders[]=$row; } }
    $orderStmt->close();
}
$psExternalJson=json_encode($psExternal,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
$psWalletJson=json_encode($psWalletProducts,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
$psPaymentJson=json_encode($psPaymentOptions,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
?>
<link rel="stylesheet" href="addons/chat_store/modules/purchase_store/files/purchase_store.css?v=2.1.0">
<div class="ps2-store" dir="rtl" data-request-key="<?php echo htmlspecialchars($psRequestKey,ENT_QUOTES,'UTF-8'); ?>">
    <header class="ps2-head">
        <div class="ps2-head-icon"><i class="fa fa-shopping-bag"></i></div>
        <div class="ps2-head-title"><?php echo htmlspecialchars($psTitle,ENT_QUOTES,'UTF-8'); ?></div>
        <div class="ps2-head-sub">اختر القسم والباقة المناسبة لك</div>
    </header>

    <?php if($psVisibleBalances>0){ ?>
    <div class="ps2-balances" style="grid-template-columns:repeat(<?php echo (int)$psVisibleBalances; ?>,minmax(0,1fr))">
        <?php if($psGoldEnabled){ ?><div class="ps2-balance"><span class="ps2-balance-label">نقودي</span><b id="ps2_balance_gold"><?php echo number_format($psGoldBalance); ?></b><img src="<?php echo htmlspecialchars(goldIcon(),ENT_QUOTES,'UTF-8'); ?>" alt=""></div><?php } ?>
        <?php if($psGoldEnabled){ ?><div class="ps2-balance"><span class="ps2-balance-label">رصيد الياقوت</span><b id="ps2_balance_ruby"><?php echo number_format($psRubyBalance); ?></b><img src="<?php echo htmlspecialchars(rubyIcon(),ENT_QUOTES,'UTF-8'); ?>" alt=""></div><?php } ?>
        <?php if($psLevelsEnabled){ ?><div class="ps2-balance"><span class="ps2-balance-label">مستوياتي</span><b id="ps2_balance_levels"><?php echo number_format($psLevelBalance); ?></b><img src="<?php echo htmlspecialchars(levelIcon(),ENT_QUOTES,'UTF-8'); ?>" alt=""></div><?php } ?>
    </div>
    <?php } ?>

    <?php if($psVisibleTabs>0){ ?>
    <nav class="ps2-tabs" style="grid-template-columns:repeat(<?php echo (int)$psVisibleTabs; ?>,minmax(0,1fr))" aria-label="أقسام المتجر">
        <?php $firstTab=true; foreach($psVisibleTabKeys as $tabKey){ ?>
            <button type="button" class="ps2-tab <?php echo $firstTab?'active':''; ?>" data-tab="<?php echo htmlspecialchars($tabKey,ENT_QUOTES,'UTF-8'); ?>"><i class="fa <?php echo htmlspecialchars($psTabIcons[$tabKey],ENT_QUOTES,'UTF-8'); ?>"></i><span><?php echo htmlspecialchars($psCategoryLabels[$tabKey],ENT_QUOTES,'UTF-8'); ?></span></button>
        <?php $firstTab=false; } ?>
    </nav>
    <?php } else { ?><div class="ps2-empty">لا توجد خدمات مفعلة حالياً</div><?php } ?>

    <?php if(!empty($psTabProducts['membership'])){ ?>
    <section class="ps2-panel <?php echo $psVisibleTabKeys[0]==='membership'?'active':''; ?>" id="ps2_panel_membership">
        <?php $membershipGroups=ps2CategoryGroups(); foreach($membershipGroups as $kind=>$label){
            $list=array_values(array_filter($psExternal['membership'],function($p) use ($kind){ return (string)$p['membership_type']===$kind; }));
            if(empty($list)){ continue; }
        ?>
            <div class="ps2-section-head"><span class="ps2-mark"></span><h3><?php echo htmlspecialchars($psCategoryLabels['membership'],ENT_QUOTES,'UTF-8'); ?> · <?php echo htmlspecialchars($label,ENT_QUOTES,'UTF-8'); ?></h3></div>
            <div class="ps2-products">
            <?php foreach($list as $p){ $icon=ps2ProductIcon($p); ?>
                <button type="button" class="ps2-product" data-product-id="<?php echo (int)$p['product_id']; ?>" data-kind="external">
                    <span class="ps2-product-icon"><img src="<?php echo htmlspecialchars($icon,ENT_QUOTES,'UTF-8'); ?>" alt=""></span>
                    <span class="ps2-product-copy"><b><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?></b><small><?php echo htmlspecialchars($p['description'],ENT_QUOTES,'UTF-8'); ?></small></span>
                    <span class="ps2-product-price"><?php echo ps2FormatMoney($p['price']); ?><small><?php echo htmlspecialchars($psSettings['currency_label'],ENT_QUOTES,'UTF-8'); ?></small><?php if($psSettings['currency_label']==='ر.س' && (float)$psSettings['usd_rate']>0){ ?><small class="ps2-usd-approx">≈ <?php echo ps2FormatUsd($p['price'],$psSettings['usd_rate']); ?></small><?php } ?></span>
                </button>
            <?php } ?>
            </div>
        <?php } ?>
        <?php if(empty($psExternal['membership'])){ ?><div class="ps2-empty">سيتوفر قريباً</div><?php } ?>
    </section>
    <?php } ?>

    <?php if(!empty($psTabProducts['gold'])){ ?>
    <section class="ps2-panel" id="ps2_panel_gold">
        <div class="ps2-section-head"><span class="ps2-mark"></span><h3>باقات <?php echo htmlspecialchars($psCategoryLabels['gold'],ENT_QUOTES,'UTF-8'); ?></h3></div>
        <div class="ps2-products">
        <?php foreach($psExternal['gold'] as $p){ ?>
            <button type="button" class="ps2-product" data-product-id="<?php echo (int)$p['product_id']; ?>" data-kind="external">
                <span class="ps2-product-icon"><img src="<?php echo htmlspecialchars(ps2ProductIcon($p),ENT_QUOTES,'UTF-8'); ?>" alt=""></span>
                <span class="ps2-product-copy"><b><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?><?php if((int)$p['popular']===1){ ?><em class="ps2-popular">الأكثر طلباً</em><?php } ?></b><small><?php echo htmlspecialchars($p['description'],ENT_QUOTES,'UTF-8'); ?><?php if((float)$p['discount_percent']>0){ ?> · توفير <?php echo rtrim(rtrim(number_format((float)$p['discount_percent'],1), '0'),'.'); ?>%<?php } ?></small></span>
                <span class="ps2-product-price"><?php echo ps2FormatMoney($p['price']); ?><small><?php echo htmlspecialchars($psSettings['currency_label'],ENT_QUOTES,'UTF-8'); ?></small><?php if($psSettings['currency_label']==='ر.س' && (float)$psSettings['usd_rate']>0){ ?><small class="ps2-usd-approx">≈ <?php echo ps2FormatUsd($p['price'],$psSettings['usd_rate']); ?></small><?php } ?></span>
            </button>
        <?php } ?>
        </div>
        <?php if(empty($psExternal['gold'])){ ?><div class="ps2-empty">سيتوفر قريباً</div><?php } ?>
    </section>
    <?php } ?>

    <?php if(!empty($psTabProducts['flames'])){ ?>
    <section class="ps2-panel" id="ps2_panel_flames">
        <div class="ps2-section-head"><span class="ps2-mark"></span><h3>باقات <?php echo htmlspecialchars($psCategoryLabels['flames'],ENT_QUOTES,'UTF-8'); ?></h3></div>
        <div class="ps2-products">
        <?php foreach($psExternal['flames'] as $p){ ?>
            <button type="button" class="ps2-product" data-product-id="<?php echo (int)$p['product_id']; ?>" data-kind="external">
                <span class="ps2-product-icon"><img src="<?php echo htmlspecialchars(ps2ProductIcon($p),ENT_QUOTES,'UTF-8'); ?>" alt=""></span>
                <span class="ps2-product-copy"><b><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?><?php if((int)$p['popular']===1){ ?><em class="ps2-popular">الأكثر طلباً</em><?php } ?></b><small><?php echo htmlspecialchars($p['description'],ENT_QUOTES,'UTF-8'); ?><?php if((float)$p['discount_percent']>0){ ?> · توفير <?php echo rtrim(rtrim(number_format((float)$p['discount_percent'],1), '0'),'.'); ?>%<?php } ?></small></span>
                <span class="ps2-product-price"><?php echo ps2FormatMoney($p['price']); ?><small><?php echo htmlspecialchars($psSettings['currency_label'],ENT_QUOTES,'UTF-8'); ?></small><?php if($psSettings['currency_label']==='ر.س' && (float)$psSettings['usd_rate']>0){ ?><small class="ps2-usd-approx">≈ <?php echo ps2FormatUsd($p['price'],$psSettings['usd_rate']); ?></small><?php } ?></span>
            </button>
        <?php } ?>
        </div>
        <?php if(empty($psExternal['flames'])){ ?><div class="ps2-empty">سيتوفر قريباً</div><?php } ?>
    </section>
    <?php } ?>

    <?php if(!empty($psTabProducts['levels'])){ ?>
    <section class="ps2-panel" id="ps2_panel_levels">
        <div class="ps2-level-switch">
            <button type="button" class="active" data-level-mode="external">باقات <?php echo htmlspecialchars($psCategoryLabels['levels'],ENT_QUOTES,'UTF-8'); ?></button>
            <?php if(!empty($psWalletLevelProducts)){ ?><button type="button" data-level-mode="wallet">شراء بالذهب أو الياقوت</button><?php } ?>
        </div>
        <div class="ps2-level-mode active" id="ps2_levels_external">
            <div class="ps2-section-head"><span class="ps2-mark"></span><h3>باقات <?php echo htmlspecialchars($psCategoryLabels['levels'],ENT_QUOTES,'UTF-8'); ?></h3></div>
            <div class="ps2-products">
            <?php foreach($psExternal['levels'] as $p){ ?>
                <button type="button" class="ps2-product" data-product-id="<?php echo (int)$p['product_id']; ?>" data-kind="external">
                    <span class="ps2-product-icon"><img src="<?php echo htmlspecialchars(ps2ProductIcon($p),ENT_QUOTES,'UTF-8'); ?>" alt=""></span>
                    <span class="ps2-product-copy"><b><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?><?php if((int)$p['popular']===1){ ?><em class="ps2-popular">الأكثر طلباً</em><?php } ?></b><small><?php echo htmlspecialchars($p['description'],ENT_QUOTES,'UTF-8'); ?><?php if((float)$p['discount_percent']>0){ ?> · توفير <?php echo rtrim(rtrim(number_format((float)$p['discount_percent'],1), '0'),'.'); ?>%<?php } ?></small></span>
                    <span class="ps2-product-price"><?php echo ps2FormatMoney($p['price']); ?><small><?php echo htmlspecialchars($psSettings['currency_label'],ENT_QUOTES,'UTF-8'); ?></small><?php if($psSettings['currency_label']==='ر.س' && (float)$psSettings['usd_rate']>0){ ?><small class="ps2-usd-approx">≈ <?php echo ps2FormatUsd($p['price'],$psSettings['usd_rate']); ?></small><?php } ?></span>
                </button>
            <?php } ?>
            </div>
            <?php if(empty($psExternal['levels'])){ ?><div class="ps2-empty">سيتوفر قريباً</div><?php } ?>
        </div>
        <?php if(!empty($psWalletLevelProducts)){ ?>
        <div class="ps2-level-mode" id="ps2_levels_wallet">
            <div class="ps2-section-head"><span class="ps2-mark"></span><h3>شراء <?php echo htmlspecialchars($psCategoryLabels['levels'],ENT_QUOTES,'UTF-8'); ?> بالذهب أو الياقوت</h3></div>
            <div class="ps2-products">
            <?php foreach($psWalletLevelProducts as $p){ $goldPrice=(int)$p['wallet_price'];$rubyPrice=(int)$p['wallet_ruby_price'];$locked=!(($goldPrice>0&&$goldPrice<=$psGoldBalance)||($rubyPrice>0&&$rubyPrice<=$psRubyBalance)); ?>
                <button type="button" class="ps2-product ps2-wallet-product <?php echo $locked?'is-locked':''; ?>" data-product-id="<?php echo (int)$p['product_id']; ?>" data-kind="wallet" data-locked="<?php echo $locked?1:0; ?>">
                    <span class="ps2-product-icon"><img src="<?php echo htmlspecialchars(ps2ProductIcon($p),ENT_QUOTES,'UTF-8'); ?>" alt=""></span>
                    <span class="ps2-product-copy"><b><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?></b><small>+<?php echo number_format((int)$p['quantity']); ?> مستوى · <?php echo htmlspecialchars($p['description'],ENT_QUOTES,'UTF-8'); ?></small></span>
                    <span class="ps2-product-price"><?php if($goldPrice>0){ ?><small><?php echo number_format($goldPrice); ?> ذهب</small><?php } ?><?php if($rubyPrice>0){ ?><small><?php echo number_format($rubyPrice); ?> ياقوت</small><?php } ?></span>
                </button>
            <?php } ?>
            </div>
        </div>
        <?php } ?>
    </section>
    <?php } ?>

    <?php if(!empty($psTabProducts['likes'])){ ?>
    <section class="ps2-panel" id="ps2_panel_likes">
        <div class="ps2-section-head"><span class="ps2-mark"></span><h3>باقات <?php echo htmlspecialchars($psCategoryLabels['likes'],ENT_QUOTES,'UTF-8'); ?></h3></div>
        <?php if(!empty($psExternal['likes'])){ ?>
        <div class="ps2-products">
        <?php foreach($psExternal['likes'] as $p){ ?>
            <button type="button" class="ps2-product" data-product-id="<?php echo (int)$p['product_id']; ?>" data-kind="external">
                <span class="ps2-product-icon"><img src="<?php echo htmlspecialchars(ps2ProductIcon($p),ENT_QUOTES,'UTF-8'); ?>" alt=""></span>
                <span class="ps2-product-copy"><b><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?></b><small>+<?php echo number_format((int)$p['quantity']); ?> إعجاب · <?php echo htmlspecialchars($p['description'],ENT_QUOTES,'UTF-8'); ?></small></span>
                <span class="ps2-product-price"><?php echo ps2FormatMoney($p['price']); ?><small><?php echo htmlspecialchars($psSettings['currency_label'],ENT_QUOTES,'UTF-8'); ?></small></span>
            </button>
        <?php } ?>
        </div>
        <?php } ?>
        <?php if(!empty($psWalletLikeProducts)){ ?>
        <div class="ps2-section-head tmargin10"><span class="ps2-mark"></span><h3>شراء <?php echo htmlspecialchars($psCategoryLabels['likes'],ENT_QUOTES,'UTF-8'); ?> بالذهب أو الياقوت</h3></div>
        <div class="ps2-products">
        <?php foreach($psWalletLikeProducts as $p){ $goldPrice=(int)$p['wallet_price'];$rubyPrice=(int)$p['wallet_ruby_price'];$locked=!(($goldPrice>0&&$goldPrice<=$psGoldBalance)||($rubyPrice>0&&$rubyPrice<=$psRubyBalance)); ?>
            <button type="button" class="ps2-product ps2-wallet-product <?php echo $locked?'is-locked':''; ?>" data-product-id="<?php echo (int)$p['product_id']; ?>" data-kind="wallet" data-locked="<?php echo $locked?1:0; ?>">
                <span class="ps2-product-icon"><img src="<?php echo htmlspecialchars(ps2ProductIcon($p),ENT_QUOTES,'UTF-8'); ?>" alt=""></span>
                <span class="ps2-product-copy"><b><?php echo htmlspecialchars($p['title'],ENT_QUOTES,'UTF-8'); ?></b><small>+<?php echo number_format((int)$p['quantity']); ?> إعجاب · <?php echo htmlspecialchars($p['description'],ENT_QUOTES,'UTF-8'); ?></small></span>
                <span class="ps2-product-price"><?php if($goldPrice>0){ ?><small><?php echo number_format($goldPrice); ?> ذهب</small><?php } ?><?php if($rubyPrice>0){ ?><small><?php echo number_format($rubyPrice); ?> ياقوت</small><?php } ?></span>
            </button>
        <?php } ?>
        </div>
        <?php } ?>
        <?php if(empty($psExternal['likes'])&&empty($psWalletLikeProducts)){ ?><div class="ps2-empty">لا توجد باقات إعجابات مفعلة حالياً</div><?php } ?>
    </section>
    <?php } ?>

    <?php if(!empty($psSettings['payment_note'])){ ?><div class="ps2-payment-note"><i class="fa fa-info-circle"></i><?php echo nl2br(htmlspecialchars($psSettings['payment_note'],ENT_QUOTES,'UTF-8')); ?></div><?php } ?>

    <?php if(!empty($psOrders)){ ?>
    <section class="ps2-history">
        <div class="ps2-section-head"><span class="ps2-mark"></span><h3>طلباتي الأخيرة</h3></div>
        <?php foreach($psOrders as $o){ ?>
            <div class="ps2-history-row"><div><b><?php echo htmlspecialchars($o['product_title'],ENT_QUOTES,'UTF-8'); ?></b><small><?php echo htmlspecialchars($o['order_code'],ENT_QUOTES,'UTF-8'); ?> · المستفيد: <?php echo htmlspecialchars((string)($o['recipient_name']??''),ENT_QUOTES,'UTF-8'); ?> · <?php echo date('Y-m-d H:i',(int)$o['created_at']); ?></small></div><span class="ps2-status ps2-status-<?php echo htmlspecialchars($o['status'],ENT_QUOTES,'UTF-8'); ?>"><?php echo htmlspecialchars(ps2OrderStatusLabel($o['status']),ENT_QUOTES,'UTF-8'); ?></span></div>
        <?php } ?>
    </section>
    <?php } ?>
</div>

<div class="ps2-modal-backdrop" id="ps2_checkout_modal" hidden>
    <div class="ps2-modal" role="dialog" aria-modal="true" aria-labelledby="ps2_modal_title">
        <button type="button" class="ps2-close" data-close="checkout" aria-label="إغلاق">×</button>
        <div class="ps2-modal-symbol"><i class="fa fa-shopping-bag"></i></div>
        <h3 id="ps2_modal_title">إتمام الطلب</h3>
        <div class="ps2-checkout-account">الحساب: <b><?php echo htmlspecialchars((string)$data['user_name'],ENT_QUOTES,'UTF-8'); ?></b></div>
        <div id="ps2_modal_product" class="ps2-modal-product"></div>
        <div id="ps2_external_recipient" hidden>
            <div class="ps2-method-title">المستفيد من الباقة</div>
            <div class="ps2-recipient-tabs" id="ps2_external_recipient_tabs"><button type="button" class="active" data-external-recipient="self">لي</button><button type="button" data-external-recipient="gift">لصديق</button></div>
            <div id="ps2_external_gift_field" class="ps2-gift-field" hidden><label for="ps2_external_target_name">ابحث باسم العضو المستفيد</label><input id="ps2_external_target_name" type="text" maxlength="60" placeholder="اكتب اسم العضو" autocomplete="off"><input id="ps2_external_target_id" type="hidden" value="0"><div id="ps2_external_member_results" class="ps2-member-results" hidden></div><div id="ps2_external_selected_member" class="ps2-selected-member" hidden></div></div>
            <div class="ps2-modal-note" id="ps2_external_recipient_note">سيبقى الطلب بانتظار اعتماد الدفع، ثم تُسلّم الباقة للمستفيد المحدد.</div>
        </div>
        <div class="ps2-method-title">اختر طريقة الدفع</div>
        <div class="ps2-methods" id="ps2_methods">
            <?php foreach($psPaymentOptions as $method=>$label){ ?>
                <label class="ps2-method"><input type="radio" name="ps2_payment_method" value="<?php echo htmlspecialchars($method,ENT_QUOTES,'UTF-8'); ?>"><span><?php if($method==='whatsapp'){ ?><i class="fa fa-whatsapp"></i><?php } elseif($method==='paypal'){ ?><i class="fa fa-paypal"></i><?php } elseif($method==='usdt'){ ?><i class="fa fa-coins"></i><?php } elseif($method==='bank'){ ?><i class="fa fa-university"></i><?php } else { ?><i class="fa fa-credit-card"></i><?php } ?><?php echo htmlspecialchars($label,ENT_QUOTES,'UTF-8'); ?></span></label>
            <?php } ?>
        </div>
        <div class="ps2-modal-note" id="ps2_modal_note">بعد إرسال الطلب سيظهر رقم خاص به، ويبقى بانتظار التحقق من الدفع.</div>
        <button type="button" class="ps2-primary" id="ps2_create_order">إنشاء الطلب والمتابعة</button>
        <button type="button" class="ps2-secondary" data-close="checkout">رجوع</button>
    </div>
</div>

<div class="ps2-modal-backdrop" id="ps2_wallet_modal" hidden>
    <div class="ps2-modal" role="dialog" aria-modal="true" aria-labelledby="ps2_wallet_title">
        <button type="button" class="ps2-close" data-close="wallet" aria-label="إغلاق">×</button>
        <div class="ps2-modal-symbol ps2-gold-symbol"><i class="fa fa-level-up-alt"></i></div>
        <h3 id="ps2_wallet_title">شراء الخدمة</h3>
        <div id="ps2_wallet_product" class="ps2-modal-product"></div>
        <div class="ps2-method-title">طريقة الدفع من محفظة الشات</div>
        <div id="ps2_wallet_currency_options" class="ps2-wallet-currency-options"></div>
        <div class="ps2-recipient-tabs"><button type="button" class="active" data-recipient="self">لي</button><button type="button" data-recipient="gift">هدية لعضو</button></div>
        <div id="ps2_gift_field" class="ps2-gift-field" hidden><label for="ps2_target_name">ابحث باسم العضو</label><input id="ps2_target_name" type="text" maxlength="60" placeholder="اكتب اسم العضو" autocomplete="off"><input id="ps2_target_id" type="hidden" value="0"><div id="ps2_member_results" class="ps2-member-results" hidden></div><div id="ps2_selected_member" class="ps2-selected-member" hidden></div><div id="ps2_gift_quota" class="ps2-gift-quota">المتبقي لك للإهداء اليوم: <?php echo $psGiftDaily['unlimited']?'غير محدود':number_format($psGiftDaily['remaining']).' من '.number_format($psGiftDaily['limit']).' مستويات'; ?></div></div>
        <div class="ps2-modal-note" id="ps2_wallet_note">سيتم خصم العملة المختارة وتسليم الخدمة فور نجاح العملية.</div>
        <button type="button" class="ps2-primary" id="ps2_wallet_buy">تأكيد الشراء</button>
        <button type="button" class="ps2-secondary" data-close="wallet">رجوع</button>
    </div>
</div>

<div class="ps2-result-modal" id="ps2_result_modal" hidden>
    <div class="ps2-result-box"><div class="ps2-result-symbol"><i class="fa fa-check"></i></div><h3 id="ps2_result_title">تم إنشاء الطلب</h3><p id="ps2_result_text"></p><div class="ps2-result-code" id="ps2_result_code"></div><div id="ps2_result_extra"></div><button type="button" class="ps2-primary" id="ps2_result_done">حسناً</button></div>
</div>

<script data-cfasync="false">
(function($){
    var root=$('.ps2-store').last();
    if(!root.length){return;}
    var external=<?php echo $psExternalJson?:'{}'; ?>;
    var walletProducts=<?php echo $psWalletJson?:'[]'; ?>;
    var paymentOptions=<?php echo $psPaymentJson?:'{}'; ?>;
    var categoryLabels=<?php echo json_encode($psCategoryLabels,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
    var requestKey=root.attr('data-request-key')||'';
    var selectedExternal=null,selectedWallet=null,selectedExternalServiceName='الخدمة',externalRecipientMode='self',walletRecipientMode='self',busy=false;
    var giftLimit=<?php echo (int)$psGiftDaily['limit']; ?>,giftRemaining=<?php echo (int)$psGiftDaily['remaining']; ?>;
    var currentGoldBalance=<?php echo (int)$psGoldBalance; ?>,currentRubyBalance=<?php echo (int)$psRubyBalance; ?>,walletCurrency='gold';
    function htmlEscape(v){return $('<div>').text(String(v||'')).html();}
    function formatNumber(v){return Number(v||0).toLocaleString('en-US');}
    function freshKey(){return requestKey;}
    function showError(msg){if(typeof callError==='function'){callError(msg);}else{alert(msg);}}
    function showSuccess(msg){if(typeof callSuccess==='function'){callSuccess(msg);}else{alert(msg);}}
    function setBusy($button,on,label){busy=on;$button.prop('disabled',on);if(on){$button.data('old-label',$button.text());$button.text('جارٍ التنفيذ...');}else{$button.text(label||$button.data('old-label')||'تأكيد');}}
    function closeModal(id){$('#ps2_'+id+'_modal').prop('hidden',true).removeClass('open');$('body').removeClass('ps2-no-scroll');}
    function openModal(id){$('#ps2_'+id+'_modal').prop('hidden',false).addClass('open');$('body').addClass('ps2-no-scroll');}
    function openResult(title,text,code,extra){
        closeModal('checkout');closeModal('wallet');
        $('#ps2_result_title').text(title);$('#ps2_result_text').text(text);$('#ps2_result_code').text(code||'');$('#ps2_result_extra').html(extra||'');
        $('#ps2_result_modal').prop('hidden',false);
    }
    function updateKey(r){if(r&&r.next_key){requestKey=r.next_key;}}
    function send(action,data,done){
        data=data||{};data.action=action;data.token=utk;data.request_key=data.request_key||freshKey();
        $.ajax({url:'addons/chat_store/modules/purchase_store/system/action.php',method:'POST',data:data,dataType:'json'}).done(function(r){updateKey(r);done(r||{});}).fail(function(){busy=false;$('#ps2_create_order,#ps2_wallet_buy').each(function(){var old=$(this).data('old-label');if(old){$(this).text(old);}}).prop('disabled',false);if(typeof updateGiftPurchaseState==='function'){updateGiftPurchaseState();}showError((window.system&&system.error)||'تعذر الاتصال بالخادم.');});
    }
    root.on('click','.ps2-tab',function(){
        var tab=$(this).data('tab');root.find('.ps2-tab').removeClass('active');$(this).addClass('active');root.find('.ps2-panel').removeClass('active');$('#ps2_panel_'+tab).addClass('active');
    });
    root.on('click','[data-level-mode]',function(){var mode=$(this).data('level-mode');root.find('[data-level-mode]').removeClass('active');$(this).addClass('active');root.find('.ps2-level-mode').removeClass('active');$('#ps2_levels_'+mode).addClass('active');});

    root.on('click','.ps2-product[data-kind="external"]',function(){
        var id=Number($(this).data('product-id'));selectedExternal=null;
        Object.keys(external).some(function(cat){return (external[cat]||[]).some(function(p){if(Number(p.product_id)===id){selectedExternal=p;return true;}return false;});});
        if(!selectedExternal){showError('هذه الباقة لم تعد متاحة.');return;}
        selectedExternalServiceName=categoryLabels[selectedExternal.category]||'الخدمة';
        $('#ps2_modal_product').html('<b>'+htmlEscape(selectedExternal.title)+'</b><span>'+htmlEscape(selectedExternal.description||'')+'</span><strong>'+formatNumber(selectedExternal.price)+' <?php echo htmlspecialchars($psSettings['currency_label'],ENT_QUOTES,'UTF-8'); ?></strong><?php if($psSettings['currency_label']==='ر.س' && (float)$psSettings['usd_rate']>0){ ?><small class="ps2-usd-modal">≈ $'+(Number(selectedExternal.price)/<?php echo json_encode((float)$psSettings['usd_rate']); ?>).toFixed(2)+'</small><?php } ?>');
        var needsRecipient=selectedExternal.category==='levels'||selectedExternal.category==='likes';
        var canSelf=!needsRecipient || Number(selectedExternal.allow_self)===1;
        var canGift=needsRecipient && Number(selectedExternal.allow_gift)===1;
        externalRecipientMode=canSelf?'self':'gift';
        $('#ps2_external_recipient').prop('hidden',!needsRecipient);
        $('#ps2_external_recipient_tabs [data-external-recipient="self"]').toggle(canSelf).toggleClass('active',externalRecipientMode==='self');
        $('#ps2_external_recipient_tabs [data-external-recipient="gift"]').toggle(canGift).toggleClass('active',externalRecipientMode==='gift');
        $('#ps2_external_gift_field').prop('hidden',externalRecipientMode!=='gift');
        $('#ps2_external_recipient_note').text(externalRecipientMode==='gift'?'سيبقى طلب '+selectedExternalServiceName+' بانتظار اعتماد الدفع، ثم يُسلّم للعضو الذي اخترته.':'سيبقى الطلب بانتظار اعتماد الدفع، ثم تُسلّم الباقة إلى حسابك.');
        $('#ps2_external_target_name').val('');$('#ps2_external_target_id').val('0');$('#ps2_external_member_results,#ps2_external_selected_member').prop('hidden',true).empty();
        $('#ps2_methods input').prop('checked',false).first().prop('checked',true);
        if(!Object.keys(paymentOptions).length){$('#ps2_modal_note').text('لا توجد طرق دفع مفعّلة حالياً. يمكن تفعيل أي طريقة من إدارة خدمة الشراء.');$('#ps2_create_order').prop('disabled',true);}else{$('#ps2_modal_note').text('بعد إنشاء الطلب سيظهر رقمه، ويبقى بانتظار التحقق من الدفع.');$('#ps2_create_order').prop('disabled',false);}
        openModal('checkout');
    });
    $('#ps2_create_order').on('click',function(){
        if(!selectedExternal||busy){return;}
        var method=$('input[name="ps2_payment_method"]:checked').val();if(!method){showError('اختر طريقة الدفع أولاً.');return;}
        var externalTargetId=externalRecipientMode==='gift'?Number($('#ps2_external_target_id').val()||0):0;if(externalRecipientMode==='gift'&&externalTargetId<1){showError('ابحث عن العضو المستفيد واختره أولاً.');return;}var externalServiceName=categoryLabels[selectedExternal.category]||'الخدمة';var confirmText=externalRecipientMode==='gift'?'هل تؤكد إنشاء طلب شراء '+externalServiceName+' لهذا العضو؟':'هل تؤكد إنشاء طلب الشراء؟';if(!confirm(confirmText)){return;}var btn=$(this);setBusy(btn,true);send('create_order',{product_id:selectedExternal.product_id,payment_method:method,gift:externalRecipientMode==='gift'?1:0,target_id:externalTargetId},function(r){
            setBusy(btn,false,'إنشاء الطلب والمتابعة');
            if(r.code!==1){showError(r.emessage||'تعذر إنشاء الطلب.');return;}
            var extra='';
            if(r.payment_method==='usdt'){
                extra='<div class="ps2-payment-data"><b>الشبكة: '+htmlEscape(r.usdt_network)+'</b><div>'+htmlEscape(r.usdt_address)+'</div><button type="button" class="ps2-copy-address">نسخ عنوان USDT</button></div>';
                window.ps2UsdtAddress=r.usdt_address||'';
            } else if(r.payment_method==='bank'){
                extra='<div class="ps2-payment-data"><b>بيانات التحويل البنكي</b><div>'+htmlEscape(r.bank_details)+'</div></div>';
            } else if(r.payment_method==='custom'){
                extra='<div class="ps2-payment-data"><b>'+htmlEscape(r.custom_name)+'</b><div>'+htmlEscape(r.custom_details)+'</div></div>';
            } else if(r.payment_url){
                extra='<a class="ps2-payment-link" href="'+htmlEscape(r.payment_url)+'" target="_blank" rel="noopener">'+(r.payment_method==='whatsapp'?'متابعة عبر واتساب':'فتح PayPal')+'</a>';
            }
            if(r.payment_note){extra+='<div class="ps2-payment-data">'+htmlEscape(r.payment_note)+'</div>';}
            openResult('تم إنشاء الطلب','حُفظ طلبك وهو الآن بانتظار التحقق من الدفع.',r.order_code,extra);
        });
    });
    $(document).off('click.ps2Store').on('click.ps2Store','.ps2-copy-address',function(){var address=window.ps2UsdtAddress||'';if(!address){return;}if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(address).then(function(){showSuccess('تم نسخ عنوان USDT.');}).catch(function(){showError('تعذر النسخ تلقائياً؛ انسخ العنوان يدوياً.');});}else{showError('انسخ العنوان يدوياً.');}});

    function updateWalletCurrencyState(){
        if(!selectedWallet){$('#ps2_wallet_buy').prop('disabled',true);return;}
        var price=walletCurrency==='ruby'?Number(selectedWallet.wallet_ruby_price||0):Number(selectedWallet.wallet_price||0);
        var balance=walletCurrency==='ruby'?currentRubyBalance:currentGoldBalance;
        var canPay=price>0&&balance>=price;
        var overGift=selectedWallet.category==='levels'&&walletRecipientMode==='gift'&&giftLimit>0&&Number(selectedWallet.quantity)>giftRemaining;
        $('#ps2_wallet_buy').prop('disabled',!canPay||overGift);
        $('#ps2_wallet_currency_options input').each(function(){
            var c=$(this).val(),p=c==='ruby'?Number(selectedWallet.wallet_ruby_price||0):Number(selectedWallet.wallet_price||0),b=c==='ruby'?currentRubyBalance:currentGoldBalance;
            $(this).next('span').toggleClass('is-unavailable',p<1||b<p);
        });
        if(overGift){$('#ps2_wallet_buy').attr('title','الكمية تتجاوز المتبقي من حد إهداء المستويات اليوم');}
        else if(!canPay){$('#ps2_wallet_buy').attr('title','رصيد العملة المختارة غير كافٍ');}
        else{$('#ps2_wallet_buy').removeAttr('title');}
    }
    function updateGiftPurchaseState(){updateWalletCurrencyState();}
    root.on('click','.ps2-wallet-product',function(){
        var id=Number($(this).data('product-id'));selectedWallet=walletProducts.find(function(p){return Number(p.product_id)===id;});
        if(!selectedWallet){showError('هذه الباقة لم تعد متاحة.');return;}
        var isLevel=selectedWallet.category==='levels',unit=isLevel?'مستوى':'إعجاب',serviceName=categoryLabels[selectedWallet.category]||(isLevel?'المستويات':'الإعجابات');
        $('#ps2_wallet_title').text('شراء '+serviceName);$('#ps2_wallet_note').text('سيتم خصم العملة المختارة وتسليم '+serviceName+' فور نجاح العملية داخل الشات.');
        $('#ps2_wallet_product').html('<b>'+htmlEscape(selectedWallet.title)+'</b><span>+'+formatNumber(selectedWallet.quantity)+' '+unit+'</span>');
        var currencies='';
        var gp=Number(selectedWallet.wallet_price||0),rp=Number(selectedWallet.wallet_ruby_price||0);
        if(gp>0){currencies+='<label class="ps2-wallet-currency"><input type="radio" name="ps2_wallet_currency" value="gold"><span><img src="<?php echo htmlspecialchars(goldIcon(),ENT_QUOTES,'UTF-8'); ?>" alt="">'+formatNumber(gp)+' ذهب <small>رصيدك: '+formatNumber(currentGoldBalance)+'</small></span></label>';}
        if(rp>0){currencies+='<label class="ps2-wallet-currency"><input type="radio" name="ps2_wallet_currency" value="ruby"><span><img src="<?php echo htmlspecialchars(rubyIcon(),ENT_QUOTES,'UTF-8'); ?>" alt="">'+formatNumber(rp)+' ياقوت <small>رصيدك: '+formatNumber(currentRubyBalance)+'</small></span></label>';}
        $('#ps2_wallet_currency_options').html(currencies);
        var goldAvailable=gp>0&&currentGoldBalance>=gp,rubyAvailable=rp>0&&currentRubyBalance>=rp;
        walletCurrency=goldAvailable?'gold':(rubyAvailable?'ruby':(gp>0?'gold':'ruby'));
        $('#ps2_wallet_currency_options input[value="'+walletCurrency+'"]').prop('checked',true);
        $('#ps2_wallet_currency_options input').on('change',function(){walletCurrency=$(this).val();updateWalletCurrencyState();});
        var walletCanSelf=Number(selectedWallet.allow_self)===1,walletCanGift=Number(selectedWallet.allow_gift)===1;
        if(!walletCanSelf&&!walletCanGift){showError('خيارات المستفيد لهذه الباقة غير مهيأة.');return;}
        walletRecipientMode=walletCanSelf?'self':'gift';
        $('#ps2_wallet_modal .ps2-recipient-tabs [data-recipient="self"]').toggle(walletCanSelf).toggleClass('active',walletRecipientMode==='self');
        $('#ps2_wallet_modal .ps2-recipient-tabs [data-recipient="gift"]').toggle(walletCanGift).toggleClass('active',walletRecipientMode==='gift');
        $('#ps2_gift_field').prop('hidden',walletRecipientMode!=='gift');$('#ps2_target_name').val('');$('#ps2_target_id').val('0');$('#ps2_member_results,#ps2_selected_member').prop('hidden',true).empty();
        $('#ps2_gift_quota').toggle(isLevel);
        updateWalletCurrencyState();openModal('wallet');
    });
    $('#ps2_wallet_modal .ps2-recipient-tabs').on('click','button',function(){walletRecipientMode=$(this).data('recipient');$('#ps2_wallet_modal .ps2-recipient-tabs button').removeClass('active');$(this).addClass('active');$('#ps2_gift_field').prop('hidden',walletRecipientMode!=='gift');updateGiftPurchaseState();if(walletRecipientMode==='gift'){$('#ps2_target_name').trigger('focus');}});
    var memberSearchTimer=null;
    function searchMembersInto(query,product,paymentType,boxSelector){send('search_members',{query:query,product_id:product.product_id,payment_type:paymentType},function(r){var box=$(boxSelector).empty();if(r.code!==1||!r.members||!r.members.length){box.html('<div class="ps2-member-empty">لا توجد نتائج مطابقة</div>').prop('hidden',false);return;}r.members.forEach(function(m){var row=$('<button type="button" class="ps2-member-option"></button>').attr('data-user-id',m.user_id).attr('data-user-name',m.user_name);$('<img>').attr('src',m.avatar).attr('alt','').appendTo(row);$('<span>').text(m.user_name).appendTo(row);box.append(row);});box.prop('hidden',false);});}
    $('#ps2_target_name').on('input',function(){var q=$.trim($(this).val());$('#ps2_target_id').val('0');$('#ps2_selected_member').prop('hidden',true).empty();if(memberSearchTimer){clearTimeout(memberSearchTimer);}if(q.length<2){$('#ps2_member_results').prop('hidden',true).empty();return;}memberSearchTimer=setTimeout(function(){if(selectedWallet){searchMembersInto(q,selectedWallet,'wallet','#ps2_member_results');}},250);});
    $('#ps2_external_target_name').on('input',function(){var q=$.trim($(this).val());$('#ps2_external_target_id').val('0');$('#ps2_external_selected_member').prop('hidden',true).empty();if(memberSearchTimer){clearTimeout(memberSearchTimer);}if(q.length<2){$('#ps2_external_member_results').prop('hidden',true).empty();return;}memberSearchTimer=setTimeout(function(){if(selectedExternal){searchMembersInto(q,selectedExternal,'external','#ps2_external_member_results');}},250);});
    $('#ps2_member_results').on('click','.ps2-member-option',function(){var id=Number($(this).attr('data-user-id'));var name=$(this).attr('data-user-name')||'';var avatar=$(this).find('img').attr('src')||'';$('#ps2_target_id').val(id);$('#ps2_target_name').val(name);$('#ps2_member_results').prop('hidden',true).empty();$('#ps2_selected_member').html('<img src="'+htmlEscape(avatar)+'" alt=""><span>'+htmlEscape(name)+'</span><button type="button" id="ps2_clear_member">تغيير</button>').prop('hidden',false);});
    $('#ps2_external_member_results').on('click','.ps2-member-option',function(){var id=Number($(this).attr('data-user-id'));var name=$(this).attr('data-user-name')||'';var avatar=$(this).find('img').attr('src')||'';$('#ps2_external_target_id').val(id);$('#ps2_external_target_name').val(name);$('#ps2_external_member_results').prop('hidden',true).empty();$('#ps2_external_selected_member').html('<img src="'+htmlEscape(avatar)+'" alt=""><span>'+htmlEscape(name)+'</span><button type="button" id="ps2_external_clear_member">تغيير</button>').prop('hidden',false);});
    $('#ps2_external_selected_member').on('click','#ps2_external_clear_member',function(){$('#ps2_external_target_id').val('0');$('#ps2_external_target_name').val('').trigger('focus');$('#ps2_external_selected_member').prop('hidden',true).empty();});
    $('#ps2_external_recipient_tabs').on('click','button',function(){externalRecipientMode=$(this).data('external-recipient');$('#ps2_external_recipient_tabs button').removeClass('active');$(this).addClass('active');$('#ps2_external_gift_field').prop('hidden',externalRecipientMode!=='gift');$('#ps2_external_recipient_note').text(externalRecipientMode==='gift'?'سيبقى طلب '+selectedExternalServiceName+' بانتظار اعتماد الدفع، ثم يُسلّم للعضو الذي اخترته.':'سيبقى الطلب بانتظار اعتماد الدفع، ثم تُسلّم الباقة إلى حسابك.');if(externalRecipientMode==='gift')$('#ps2_external_target_name').trigger('focus');});
    $('#ps2_selected_member').on('click','#ps2_clear_member',function(){$('#ps2_target_id').val('0');$('#ps2_target_name').val('').trigger('focus');$('#ps2_selected_member').prop('hidden',true).empty();});
    $('#ps2_wallet_buy').on('click',function(){
        if(!selectedWallet||busy){return;}var target=$.trim($('#ps2_target_name').val()||'');var targetId=Number($('#ps2_target_id').val()||0);if(walletRecipientMode==='gift'&&targetId<1){showError('ابحث عن العضو واختره من النتائج أولاً.');return;}
        var msg=walletRecipientMode==='gift'?'هل تؤكد إهداء '+selectedWallet.title+' إلى '+target+'؟':'هل تؤكد شراء '+selectedWallet.title+' لنفسك؟';if(!confirm(msg)){return;}
        var btn=$(this);setBusy(btn,true);
        send('wallet_purchase',{product_id:selectedWallet.product_id,gift:walletRecipientMode==='gift'?1:0,target_id:targetId,wallet_currency:walletCurrency},function(r){
            setBusy(btn,false,'تأكيد الشراء');if(r.code!==1){showError(r.emessage||'تعذر إتمام الشراء.');return;}
            if(typeof r.new_gold_balance!=='undefined'){currentGoldBalance=Number(r.new_gold_balance);$('#ps2_balance_gold').text(formatNumber(currentGoldBalance));}
            if(typeof r.new_ruby_balance!=='undefined'){currentRubyBalance=Number(r.new_ruby_balance);$('#ps2_balance_ruby').text(formatNumber(currentRubyBalance));}
            if(typeof r.new_buyer_level!=='undefined'&&selectedWallet.category==='levels'){$('#ps2_balance_levels').text(formatNumber(r.new_buyer_level));}
            var changedUserId=Number(r.recipient_id||0);
            if(selectedWallet.category==='levels' && changedUserId>0 && typeof r.new_recipient_level!=='undefined'){
                $('.chat_avatar[data-id="'+changedUserId+'"],.user_item[data-id="'+changedUserId+'"]').attr('data-level',r.new_recipient_level);
                $('.chat_avatar[data-id="'+changedUserId+'"]').each(function(){var badge=$(this).children('.cs-level-badge');if(!badge.length){badge=$('<span class="cs-level-badge lite_olay" aria-hidden="true"></span>').appendTo(this);}badge.text(r.new_recipient_level);});
            }
            if(selectedWallet.category==='likes' && changedUserId>0 && r.new_likes_total!==null && typeof r.new_likes_total!=='undefined'){
                $('#profile_like[data-user-id="'+changedUserId+'"]').find('.plike_count').text(formatNumber(r.new_likes_total));
            }
            if(selectedWallet.category==='levels'&&walletRecipientMode==='gift'&&typeof r.gift_remaining!=='undefined'){giftRemaining=Number(r.gift_remaining);giftLimit=Number(r.gift_limit||0);$('#ps2_gift_quota').text(giftLimit>0?'المتبقي لك للإهداء اليوم: '+formatNumber(giftRemaining)+' من '+formatNumber(giftLimit)+' مستويات':'الإهداء اليومي غير محدود');updateGiftPurchaseState();}
            openResult('تم الشراء بنجاح',r.emessage||'تم التسليم فوراً.','رقم العملية: '+(r.order_code||''),'');
        });
    });
    $('[data-close]').on('click',function(){closeModal($(this).data('close'));});
    $('.ps2-modal-backdrop').on('click',function(e){if(e.target===this){closeModal(this.id==='ps2_wallet_modal'?'wallet':'checkout');}});
    $('#ps2_result_done').on('click',function(){$('#ps2_result_modal').prop('hidden',true);if(typeof configAddons==='function'&&false){loadLob('addons/chat_store/modules/purchase_store/system/config.php');}});
    $(document).off('keydown.ps2Store').on('keydown.ps2Store',function(e){if(e.key==='Escape'){$('.ps2-modal-backdrop.open').each(function(){closeModal(this.id==='ps2_wallet_modal'?'wallet':'checkout');});$('#ps2_result_modal').prop('hidden',true);}});
})(jQuery);
</script>
