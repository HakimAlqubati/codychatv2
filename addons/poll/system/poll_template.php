<?php
$load_addons = 'poll';
require(__DIR__ . '/../../../system/config_addons.php');
if(empty($addons) || (int)$addons['custom10'] !== 1 || !boomAllow(0)){
    die();
}
?>
<div id="poll-addon-root" dir="rtl" lang="ar">
    <section id="poll-sheet" class="poll-sheet" role="dialog" aria-modal="false" aria-labelledby="poll-title">
        <header class="poll-topbar">
            <h2 id="poll-title">التصويت</h2>
            <button type="button" class="poll-close" data-poll-close aria-label="إغلاق">×</button>
        </header>
        <div class="poll-body">
            <div class="poll-actions" id="poll-actions" hidden>
                <button type="button" class="poll-action-card" id="poll-add-btn"><span>إضافة تصويت</span><i class="poll-dot"></i></button>
                <button type="button" class="poll-action-card" id="poll-toggle-btn"><span id="poll-toggle-label">إنهاء التصويت</span><i class="poll-dot"></i></button>
            </div>
            <div class="poll-switcher" id="poll-switcher" aria-label="التصويتات"></div>
            <div class="poll-hero">
                <h3 class="poll-question" id="poll-question">التصويت</h3>
                <div class="poll-status" id="poll-status"><span class="poll-status-dot"></span><span id="poll-status-label">جاري التحميل</span><span id="poll-countdown"></span></div>
            </div>
            <div class="poll-cards" id="poll-cards"></div>
            <div class="poll-empty" id="poll-empty" hidden>لا توجد تصويتات حالياً.</div>
        </div>
    </section>

    <section id="poll-composer" class="poll-sub-sheet" role="dialog" aria-modal="false" aria-labelledby="poll-composer-title">
        <header class="poll-topbar">
            <h2 id="poll-composer-title">إضافة تصويت</h2>
            <button type="button" class="poll-close" data-poll-composer-close aria-label="إغلاق">×</button>
        </header>
        <form id="poll-composer-form" class="poll-form">
            <label class="poll-field"><span>سؤال التصويت</span><input id="poll-question-input" maxlength="240" required autocomplete="off" placeholder="اكتب سؤال التصويت"></label>
            <label class="poll-field"><span>مدة التصويت</span><select id="poll-duration-select"><option value="45">45 ثانية</option><option value="120">دقيقتان</option><option value="300">5 دقائق</option><option value="0">مفتوح حتى الإنهاء اليدوي</option></select></label>
            <div class="poll-field"><span>خيارات التصويت</span><div class="poll-option-list" id="poll-option-list"></div><button type="button" id="poll-add-option" class="poll-secondary">+ إضافة خيار</button></div>
            <div class="poll-form-actions"><button type="button" class="poll-secondary" data-poll-composer-close>إلغاء</button><button type="submit" class="poll-primary" id="poll-save-btn">حفظ التصويت</button></div>
        </form>
    </section>

    <section id="poll-voters" class="poll-sub-sheet" role="dialog" aria-modal="false" aria-labelledby="poll-voters-title">
        <header class="poll-topbar">
            <div><h2 id="poll-voters-title">المصوتون</h2><p id="poll-voters-subtitle"></p></div>
            <button type="button" class="poll-close" data-poll-voters-close aria-label="إغلاق">×</button>
        </header>
        <div class="poll-voter-toolbar">
            <input id="poll-voters-search" type="search" placeholder="ابحث عن عضو..." autocomplete="off">
            <div class="poll-filter-pills"><button type="button" class="is-active" data-poll-role="all">الكل</button><button type="button" data-poll-role="featured">مميز</button><button type="button" data-poll-role="member">عضو</button></div>
        </div>
        <ul class="poll-voter-list" id="poll-voter-list"></ul>
        <button type="button" id="poll-voters-more" class="poll-secondary poll-more" hidden>تحميل المزيد</button>
    </section>
    <div id="poll-toast" class="poll-toast" role="status" aria-live="polite"></div>
</div>
