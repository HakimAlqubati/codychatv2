<?php
$load_addons = 'daily_rewards';
require(__DIR__ . '/../../../system/config_addons.php');
require_once __DIR__ . '/lib.php';
$config = drGetConfig();
if(!drUserAllowed($config)){ die(); }
?>
<div id="dr-root" aria-hidden="true">
    <div id="dr-sheet" role="dialog" aria-modal="true" aria-labelledby="dr-title">
        <header id="dr-header">
            <div class="dr-handle-wrap"><span class="dr-handle"></span></div>
            <div class="dr-head-main">
                <div class="dr-head-title">
                    <div class="dr-head-icon"><i class="fa fa-gift"></i></div>
                    <div class="dr-head-copy">
                        <h2 id="dr-title">المكافآت اليومية</h2>
                        <p>أكمل مهام اليوم واستلم جائزتك، وأكمل الأسبوع للجائزة الكبرى</p>
                    </div>
                </div>
                <button type="button" id="dr-close" aria-label="إغلاق"><i class="fa fa-times"></i></button>
            </div>
            <div class="dr-head-stats">
                <div class="dr-stat">
                    <span class="dr-stat-icon dr-stat-star"><i class="fa fa-star-o"></i></span>
                    <span class="dr-stat-copy"><small>الأيام المكتملة</small><b id="dr-completed-head" dir="ltr">0/7</b></span>
                </div>
                <div class="dr-stat">
                    <span class="dr-stat-icon"><i class="fa fa-clock-o"></i></span>
                    <span class="dr-stat-copy"><small>ينتهي اليوم بعد</small><b id="dr-daily-timer" dir="ltr">00:00:00</b></span>
                </div>
            </div>
        </header>
        <div id="dr-scroll">
            <section class="dr-card dr-glow-indigo">
                <div class="dr-section-heading">
                    <div class="dr-section-label"><span class="dr-heading-icon dr-icon-indigo"><i class="fa fa-star-o"></i></span><h3>أيام الأسبوع</h3></div>
                    <span class="dr-muted">من الأحد إلى السبت</span>
                </div>
                <div id="dr-days" class="dr-days"></div>
                <div class="dr-legend">
                    <span><i class="dr-dot dr-dot-done"></i>مكتمل</span>
                    <span><i class="dr-dot dr-dot-ready"></i>جائزة جاهزة</span>
                    <span><i class="dr-dot dr-dot-today"></i>اليوم</span>
                    <span><i class="dr-dot dr-dot-missed"></i>فائت</span>
                    <span><i class="dr-dot dr-dot-next"></i>قادم</span>
                </div>
            </section>
            <section class="dr-card dr-glow-emerald">
                <div class="dr-section-heading dr-task-heading">
                    <div class="dr-section-label"><span class="dr-heading-icon dr-icon-emerald"><i class="fa fa-check"></i></span><h3>مهام اليوم</h3></div>
                    <span id="dr-remaining" class="dr-pill">متبقي 5 من 5</span>
                </div>
                <div id="dr-tasks" class="dr-tasks"></div>
                <button type="button" id="dr-claim-daily" class="dr-claim dr-claim-disabled" disabled><i class="fa fa-gift"></i><span>استلام جائزة اليوم</span></button>
            </section>
            <section class="dr-card dr-weekly-card dr-glow-grand">
                <div class="dr-weekly-title">
                    <span class="dr-trophy"><i class="fa fa-trophy"></i></span>
                    <span><b>الجائزة الكبرى الأسبوعية</b><small>أكمل مهام كل يوم واستلم مكافأته؛ تفويت يوم واحد يلغي الجائزة الكبرى</small></span>
                </div>
                <div id="dr-weekly-prizes" class="dr-weekly-prizes"></div>
                <div class="dr-weekly-progress">
                    <div class="dr-weekly-meta"><b id="dr-week-progress">0 من 7 أيام</b><span id="dr-week-timer">ينتهي الأسبوع بعد 0ي 00:00:00</span></div>
                    <div class="dr-progress-track dr-week-track"><span id="dr-week-bar"></span></div>
                </div>
                <button type="button" id="dr-claim-weekly" class="dr-claim dr-claim-weekly" disabled><i class="fa fa-trophy"></i><span>المطالبة بالجائزة الكبرى</span></button>
            </section>
            <div id="dr-feature-note" class="dr-feature-note" hidden></div>
        </div>
    </div>
    <div id="dr-toasts" aria-live="polite"></div>
</div>
