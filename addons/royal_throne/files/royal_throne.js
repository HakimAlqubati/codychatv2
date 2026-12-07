(function () {
    'use strict';
    if (!window.RoyalThroneConfig || window.__royalThroneLoaded) return;
    window.__royalThroneLoaded = true;
    var cfg = window.RoyalThroneConfig;
    var state = null;
    var seenEvents = {};
    var refreshBusy = false;
    var eventBusy = false;
    var root = null;
    var toastTimer = null;
    var knownUsers = {};

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }
    function num(v) { return (Number(v) || 0).toLocaleString('en-US'); }
    function dateLeft(seconds) {
        seconds = Math.max(0, Number(seconds) || 0);
        var d = Math.floor(seconds / 86400), h = Math.floor((seconds % 86400) / 3600), m = Math.floor((seconds % 3600) / 60), s = seconds % 60;
        return (d ? d + ' يوم ' : '') + String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    }
    function api(action, data) {
        var fd = new FormData();
        fd.append('rt_action', action);
        fd.append('token', cfg.token || '');
        Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
        return fetch(cfg.api, {method:'POST', body:fd, credentials:'same-origin'}).then(function (r) {
            if (!r.ok) throw new Error('network');
            return r.json();
        });
    }
    function ensureRoot() {
        if (root) return root;
        root = document.createElement('div');
        root.id = 'rtThroneOverlay';
        root.className = 'rt-overlay rt-hidden';
        root.setAttribute('dir', 'rtl');
        root.innerHTML = '<div class="rt-shell" role="dialog" aria-modal="true" aria-label="العرش الملكي">' +
            '<header class="rt-page-head"><div class="rt-brand"><span class="rt-brand-crown">♛</span><div><strong>العرش الملكي</strong><small>مملكة التحدي والإنجاز</small></div></div><div class="rt-head-actions"><span class="rt-live-pill"><i></i> المملكة نشطة</span><button type="button" class="rt-close" aria-label="إغلاق">×</button></div></header>' +
            '<div class="rt-scroll"><div class="rt-content"><div class="rt-loading">يجري تجهيز قاعة العرش...</div></div></div>' +
            '<div class="rt-bottom-line"><span>العرش الملكي</span><span>الهيبة تُكتسب بالإنجاز</span></div></div>';
        document.body.appendChild(root);
        root.querySelector('.rt-close').addEventListener('click', close);
        root.addEventListener('click', function (e) { if (e.target === root) close(); });
        return root;
    }
    function isOpen() { return root && !root.classList.contains('rt-hidden'); }
    function open() {
        ensureRoot();
        root.classList.remove('rt-hidden');
        document.body.classList.add('rt-modal-open');
        refresh(true);
        pollEvents();
    }
    function close() {
        if (!root) return;
        root.classList.add('rt-hidden');
        document.body.classList.remove('rt-modal-open');
    }
    function addSideButtons() {
        if (!cfg.sideEnabled) return;
        var compact = document.querySelector('#left_menu_content.bsidebar');
        if (compact && !compact.querySelector('.rt-side-button')) {
            var b = document.createElement('div');
            b.className = 'bhover left_menu_item rt-side-button';
            b.title = 'العرش الملكي';
            b.innerHTML = '<div class="left_menu_icon"><span class="rt-side-crown">♛</span></div>';
            b.addEventListener('click', open);
            var compactAnchor = cfg.sidePosition === 'after_room' ? compact.querySelector('[onclick*=\"getRoomList\"]') : cfg.sidePosition === 'after_wall' ? compact.querySelector('[onclick*=\"getWall\"]') : cfg.sidePosition === 'after_news' ? compact.querySelector('[onclick*=\"getNews\"]') : cfg.sidePosition === 'after_leaderboard' ? compact.querySelector('#leaderboard_menu_btn') : null;
            if (compactAnchor && compactAnchor.parentNode) compactAnchor.parentNode.insertBefore(b, compactAnchor.nextSibling); else compact.appendChild(b);
        }
        var full = document.querySelector('#chat_left_menu #left_main_content');
        if (full && !full.querySelector('.rt-side-entry')) {
            var item = document.createElement('div');
            item.className = 'fmenu_item bhover lmenu_item rt-side-entry';
            item.innerHTML = '<div class="fmenu_icon"><span class="rt-side-crown">♛</span></div><div class="fmenu_text">العرش الملكي</div>';
            item.addEventListener('click', open);
            var selector = {
                after_room:'#room_menu', after_wall:'#wall_menu', after_news:'#news_menu', after_leaderboard:'#leaderboard_menu_btn'
            }[cfg.sidePosition];
            var anchor = selector ? full.querySelector(selector) : null;
            if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(item, anchor.nextSibling);
            else full.appendChild(item);
        }
    }
    function card(role, r, style) {
        var assigned = !!(r && r.user_id);
        var icon = assigned && r.icon ? '<img class="rt-role-icon" src="' + esc(r.icon) + '" alt="">' : '<span class="rt-card-emblem">♛</span>';
        var avatar = assigned && r.avatar ? '<img class="rt-card-avatar" src="' + esc(r.avatar) + '" alt="">' : '<div class="rt-card-avatar rt-empty-avatar">?</div>';
        var frame = assigned && r.frame ? '<img class="rt-card-frame" src="' + esc(r.frame) + '" alt="">' : '';
        var expires = assigned && r.expires_at ? '<span class="rt-expire">ينتهي التتويج بعد <b data-expire="' + Number(r.expires_at) + '">—</b></span>' : '<span class="rt-expire">بانتظار التتويج القادم</span>';
        return '<article class="rt-role-card rt-' + role + '" data-card-style="' + style + '"><div class="rt-card-light"></div><div class="rt-card-head"><span class="rt-role-kicker">' + (role === 'king' ? 'التاج الأعلى' : role === 'minister' ? 'حارس الخزينة' : 'سليل المملكة') + '</span>' + icon + '</div><div class="rt-avatar-wrap">' + avatar + frame + '<span class="rt-avatar-glow"></span></div><div class="rt-role-nameplate rt-nameplate-' + role + '"><span>' + (assigned ? esc(r.name) : 'المقعد شاغر') + '</span></div><div class="rt-role-title">' + esc(r && r.title ? r.title : role === 'king' ? 'ملك / ملكة العرش' : role === 'minister' ? 'الوزير المالي' : 'الأمير الملكي') + '</div><div class="rt-role-power">قوة العرش <b>' + num(r && r.power) + '</b></div>' + expires + '</article>';
    }
    function renderBoard(rows) {
        if (!rows || !rows.length) return '<div class="rt-empty-board"><span>♜</span><b>لم تبدأ نقاط المنافسة بعد</b><small>ابدأ التحدي في الدردشة العامة وكن من صُنّاع العرش.</small></div>';
        return '<div class="rt-leaderboard">' + rows.map(function (u, i) {
            var memberName = u.display_name || u.user_name || 'عضو';
            var avatarUrl = u.avatar || '';
            var avatar = avatarUrl ? '<img loading="lazy" src="' + esc(avatarUrl) + '" alt="صورة ' + esc(memberName) + '">' : '<span class="rt-avatar-fallback">♙</span>';
            var nameClass = u.display_class ? ' ' + esc(u.display_class) : '';
            return '<div class="rt-board-row" data-member-id="' + Number(u.user_id || 0) + '"><span class="rt-place">' + (i + 1) + '</span><span class="rt-board-avatar">' + avatar + '</span><span class="rt-board-member"><b class="rt-board-name' + nameClass + '" title="' + esc(memberName) + '">' + esc(memberName) + '</b><small>' + num(u.messages) + ' رسالة · ذهب ' + num(u.gold_points) + ' · ياقوت ' + num(u.ruby_points) + '</small></span><strong class="rt-board-score">' + num(u.points) + '<small>نقطة</small></strong></div>';
        }).join('') + '</div>';
    }
    function renderRoleAppointment() {
        var permissions = state && state.permissions ? state.permissions : {};
        if (!permissions.can_assign_roles) return '';
        return '<section class="rt-panel rt-appoint-panel"><div class="rt-section-title"><div><small>صلاحية المالك · رتبة الشات 100</small><h3>التعيين الملكي المباشر</h3></div><span class="rt-permission-tag">بدون مسابقة</span></div>' +
            '<p class="rt-appoint-note">انسخ البريد الإلكتروني للعضو من ملفه في الشات والصقه هنا. يمكنك تعيين أي منصب ملكي في أي وقت، واستبدال شاغل المنصب الحالي. هذه الصلاحية لا تغيّر رتبة العضو الإشرافية.</p>' +
            '<form id="rtAppointForm" class="rt-appoint-form"><label>البريد الإلكتروني للعضو<input type="email" name="member_email" maxlength="80" autocomplete="off" spellcheck="false" required placeholder="انسخ بريد العضو والصقه هنا"></label>' +
            '<div class="rt-appoint-fields"><label>المنصب الملكي<select name="role" required><option value="king">ملك / ملكة العرش</option><option value="minister">الوزير المالي</option><option value="prince">الأمير الملكي</option></select></label>' +
            '<label>مدة التتويج بالأيام<input type="number" name="days" min="0" max="3650" value="7" required><small>ضع 0 ليكون التتويج دائماً</small></label><button type="submit" class="rt-btn rt-btn-gold">اعتماد التعيين</button></div>' +
            '<p class="rt-appoint-feedback" aria-live="polite"></p></form></section>';
    }
    function bindRoleAppointment() {
        var form = root.querySelector('#rtAppointForm');
        if (!form) return;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var email = form.querySelector('[name="member_email"]').value.trim();
            var role = form.querySelector('[name="role"]').value;
            var days = form.querySelector('[name="days"]').value;
            var button = form.querySelector('button[type="submit"]');
            var feedback = form.querySelector('.rt-appoint-feedback');
            if (!email) { feedback.textContent = 'أدخل البريد الإلكتروني أولاً.'; feedback.className = 'rt-appoint-feedback rt-bad'; return; }
            button.disabled = true;
            feedback.textContent = 'جارٍ التحقق من البريد واعتماد التعيين...';
            feedback.className = 'rt-appoint-feedback';
            api('manual_assign', {member_email:email, role:role, days:days}).then(function (r) {
                feedback.textContent = r.message || (r.ok ? 'تم التعيين.' : 'تعذر التعيين.');
                feedback.className = 'rt-appoint-feedback ' + (r.ok ? 'rt-good' : 'rt-bad');
                if (r.ok) {
                    form.querySelector('[name="member_email"]').value = '';
                    refresh(true);
                }
            }).catch(function () {
                feedback.textContent = 'تعذر الاتصال بالخادم. لم يتم تأكيد التعيين.';
                feedback.className = 'rt-appoint-feedback rt-bad';
            }).finally(function () { button.disabled = false; });
        });
    }
    function renderManager() {
        var p = state.manager || {}, v = state.vault || {};
        if (!p.gold && !p.ruby && !p.level) return '';
        var opts = '<option value="" selected disabled>اختر المورد المراد إهداؤه</option>';
        var resources = [
            {key:'gold', label:'الذهب', allowed:!!p.gold, balance:Number(v.gold)||0},
            {key:'ruby', label:'الياقوت', allowed:!!p.ruby, balance:Number(v.ruby)||0},
            {key:'level', label:'المستوى', allowed:!!p.level, balance:Number(v.level)||0}
        ];
        var available = 0;
        resources.forEach(function(r){
            if(!r.allowed) return;
            if(r.balance > 0) available++;
            opts += '<option value="'+r.key+'" '+(r.balance <= 0 ? 'disabled' : '')+'>'+r.label+' — المتوفر '+num(r.balance)+(r.balance <= 0 ? ' (الخزينة فارغة)' : '')+'</option>';
        });
        var blocked = available === 0;
        var notice = blocked ? '<div class="rt-vault-empty-alert"><b>الخزينة فارغة حالياً</b><span>تم إيقاف الإرسال لهذه الرتبة. ستعود إمكانية الإهداء تلقائياً عندما تتجدد موارد الخزينة.</span></div>' : '';
        return '<section class="rt-panel rt-manager"><div class="rt-section-title"><div><small>إدارة العطاء</small><h3>من خزينة العرش إلى الأعضاء</h3></div><span class="rt-permission-tag">' + esc(p.role === 'king' ? 'إدارة الذهب والياقوت والمستوى' : p.role === 'minister' ? 'إدارة الذهب والياقوت' : 'إدارة المستوى') + '</span></div>' + notice + '<form id="rtGiftForm" class="rt-gift-form"><label>اسم العضو في الشات<input name="member_name" type="text" maxlength="80" required placeholder="اكتب اسم العضو كما يظهر في الشات" '+(blocked?'disabled':'')+'></label><div class="rt-gift-fields"><label>نوع الهدية<select name="resource" required '+(blocked?'disabled':'')+'>' + opts + '</select></label><label>الكمية<input name="amount" type="number" min="1" max="1000000000" required placeholder="الكمية" '+(blocked?'disabled':'')+'></label><button type="submit" class="rt-btn rt-btn-gold" '+(blocked?'disabled':'')+'>إرسال الهدية</button></div><p class="rt-manager-feedback" aria-live="polite"></p></form></section>';
    }
    function render() {
        if (!state || !root) return;
        var c = state.contest || {}, roles = state.roles || {}, vault = state.vault || {}, app = state.appearance || {};
        var content = root.querySelector('.rt-content');
        root.querySelector('.rt-shell').setAttribute('data-page-style', app.page || 1);
        root.querySelector('.rt-shell').setAttribute('data-card-style', app.card || 1);
        var roleCards = card('minister', roles.minister || {}, app.card || 1) + card('king', roles.king || {}, app.card || 1) + card('prince', roles.prince || {}, app.card || 1);
        var contestText = c.state === 'active' ? 'المنافسة جارية' : c.state === 'finished' ? 'انتهت المنافسة' : 'المنافسة غير مفعلة';
        var remaining = c.state === 'active' ? '<span class="rt-countdown" data-countdown="' + Number(c.end) + '">—</span>' : '<span class="rt-countdown">—</span>';
        var mine = state.mine && state.mine.position ? '<div class="rt-mine-line">ترتيبك الحالي: <b>#' + state.mine.position + '</b> · مجموع نقاطك: <b>' + num(state.mine.points) + '</b></div>' : '<div class="rt-mine-line">ابدأ التفاعل لتظهر في سلم الإنجازات.</div>';
        content.innerHTML = '<div class="rt-hero"><div class="rt-hero-copy"><span class="rt-hero-overline">THE ROYAL THRONE</span><h1>حين يصنع الإنجازُ تاجاً</h1><p>ثلاثة مقاعد ملكية، خزينة مشتركة، ومنافسة عادلة تُحسم بالنقاط.</p><div class="rt-hero-stats"><span class="' + (c.state === 'active' ? 'is-live' : '') + '">' + contestText + '</span><span>مدة المسابقة ' + num(c.days) + ' يوم</span>' + remaining + '</div></div><div class="rt-hero-seal">♛<small>مملكة العرش</small></div></div>' +
            '<section class="rt-throne-section"><div class="rt-section-title"><div><small>المقاعد الملكية</small><h2>أصحاب العرش</h2></div><span class="rt-section-line"></span></div><div class="rt-podium">' + roleCards + '</div></section>' +
            '<section class="rt-treasury"><div class="rt-section-title"><div><small>مخزون المملكة</small><h2>خزينة العرش</h2></div><span class="rt-vault-seal">♜</span></div><div class="rt-vault-grid"><div class="rt-vault-item rt-gold"><span class="rt-resource-icon">✦</span><small>الذهب</small><strong>' + num(vault.gold) + '</strong></div><div class="rt-vault-item rt-ruby"><span class="rt-resource-icon">◆</span><small>الياقوت</small><strong>' + num(vault.ruby) + '</strong></div><div class="rt-vault-item rt-level"><span class="rt-resource-icon">⬡</span><small>المستوى</small><strong>' + num(vault.level) + '</strong></div></div>' + ((Number(vault.gold)||0)+(Number(vault.ruby)||0)+(Number(vault.level)||0) <= 0 ? '<div class="rt-vault-empty-alert"><b>خزينة العرش فارغة</b><span>لا يمكن إرسال الهدايا حتى تتجدد الموارد من إعدادات الاقتصاد.</span></div>' : '') + '<p class="rt-vault-caption">أرصدة الخزينة ظاهرة لجميع أعضاء المملكة، أما منح الموارد فيخضع لصلاحيات كل رتبة.</p></section>' +
            renderManager() +
            renderRoleAppointment() +
            '<section class="rt-panel rt-score-panel"><div class="rt-section-title"><div><small>سباق التتويج</small><h2>سُلّم الإنجازات</h2></div><span class="rt-top15">TOP 15</span></div><div class="rt-scoring-rules"><span>رسالة عامة = 1 نقطة</span><span>كل 100 ذهب = 1 نقطة</span><span>كل 50 ياقوت = 1 نقطة</span><span>حد 3 تحويلات لكل مستلم</span></div>' + mine + renderBoard(state.leaderboard || []) + '<p class="rt-rank-prizes">المركز الأول: ملك / ملكة العرش · الثاني: الوزير المالي · الثالث: الأمير الملكي · المراكز 4–15: جوائز حسب إعداد الإدارة.</p></section>' +
            '<section class="rt-panel rt-rules"><div class="rt-section-title"><div><small>ميثاق المملكة</small><h3>كيف تصعد إلى العرش؟</h3></div></div><div class="rt-rule-list"><div><b>01</b><span>تفاعل برسائل حقيقية في الدردشة العامة.</span></div><div><b>02</b><span>شارك الذهب والياقوت مع الأعضاء، ولا تُحتسب أكثر من ثلاث تحويلات للشخص المستلم.</span></div><div><b>03</b><span>يتصدر أصحاب أعلى النقاط عند انتهاء مدة المنافسة.</span></div></div></section>';
        if (cfg.isAdmin) content.innerHTML += '<div class="rt-admin-shortcut">إعدادات الرتب والمكافآت والتصاميم والصور متاحة من لوحة إدارة الإضافات.</div>';
        bindGiftForm();
        bindRoleAppointment();
        updateTimers();
        applyRoleBadges();
    }
    function bindGiftForm() {
        var form = root.querySelector('#rtGiftForm');
        if (!form) return;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var fd = new FormData(form), feedback = form.querySelector('.rt-manager-feedback');
            var button = form.querySelector('button[type="submit"]');
            button.disabled = true; feedback.textContent = 'جارٍ تنفيذ الهدية...';
            api('award', {member_name:fd.get('member_name'), resource:fd.get('resource'), amount:fd.get('amount')}).then(function (r) {
                feedback.textContent = r.message || (r.ok ? 'تم إرسال الهدية.' : 'تعذر إرسال الهدية.');
                feedback.className = 'rt-manager-feedback ' + (r.ok ? 'rt-good' : 'rt-bad');
                if (r.ok) form.reset();
                refresh(true);
            }).catch(function () { feedback.textContent = 'تعذر الاتصال بالخادم.'; feedback.className='rt-manager-feedback rt-bad'; }).finally(function(){ button.disabled=false; });
        });
    }
    function updateTimers() {
        if (!state || !root) return;
        var end = Number((state.contest || {}).end || 0), countdown = root.querySelector('[data-countdown]');
        if (countdown && end) countdown.textContent = dateLeft(end - Math.floor(Date.now()/1000));
        root.querySelectorAll('[data-expire]').forEach(function(el){ el.textContent = dateLeft(Number(el.dataset.expire)-Math.floor(Date.now()/1000)); });
    }
    function refresh(force) {
        if (refreshBusy || (!isOpen() && !force)) return;
        refreshBusy = true;
        api('data').then(function (r) { if (r && r.ok) { state = r.data; if (isOpen()) render(); } }).catch(function(){}).finally(function(){ refreshBusy=false; });
    }
    function showToast(txt, kind) {
        var box = document.getElementById('rtGlobalToast');
        if (!box) { box=document.createElement('div'); box.id='rtGlobalToast'; box.className='rt-global-toast'; document.body.appendChild(box); }
        box.className='rt-global-toast rt-toast-' + (kind || 'gold');
        box.textContent=txt;
        box.classList.add('rt-toast-show');
        clearTimeout(toastTimer); toastTimer=setTimeout(function(){box.classList.remove('rt-toast-show');},6500);
    }
    function playStorm(text) {
        var old = document.getElementById('rtStormEffect'); if (old) old.remove();
        var el=document.createElement('div'); el.id='rtStormEffect'; el.className='rt-storm-overlay';
        el.innerHTML='<div class="rt-storm-vortex"><i></i><i></i><i></i><i></i><i></i><div class="rt-storm-crown">♛</div><div class="rt-storm-title">' + esc(text || 'ملك العرش') + '</div><div class="rt-storm-sub">دخول مهيب إلى المملكة</div></div>';
        document.body.appendChild(el);
        setTimeout(function(){el.classList.add('rt-storm-out');},5500);
        setTimeout(function(){if(el.parentNode)el.remove();},6800);
    }
    function handleEvents(rows) {
        (rows || []).forEach(function(ev){
            var id=Number(ev.id); if (!id || seenEvents[id]) return; seenEvents[id]=true;
            if (ev.event_type === 'entry_storm') playStorm(ev.event_text);
            else if (ev.event_type === 'role_entry') showToast(ev.event_text,'gold');
            else if (ev.event_type === 'crown' || ev.event_type === 'contest_start' || ev.event_type === 'contest_end' || ev.event_type === 'gift') showToast(ev.event_text,'gold');
        });
        var keys=Object.keys(seenEvents); if(keys.length>200) keys.slice(0,100).forEach(function(k){delete seenEvents[k];});
    }
    function pollEvents() {
        if (eventBusy || !document.body) return;
        eventBusy=true;
        api('events').then(function(r){if(r && r.ok)handleEvents(r.events);}).catch(function(){}).finally(function(){eventBusy=false;});
    }
    function applyRoleBadges() {
        if (!state || !state.roles) return;
        var mapping = {};
        Object.keys(state.roles).forEach(function (role) {
            var r = state.roles[role];
            if (r && r.user_id) mapping[String(r.user_id)] = {role:role, title:r.title, icon:r.icon, frame:r.frame, power:r.power};
        });
        knownUsers = mapping;
        document.querySelectorAll('.user_item[data-id], .chat_avatar[data-id]').forEach(function (el) {
            var id = el.getAttribute('data-id'), info = mapping[id];
            var name = el.querySelector('.username');
            if (!name && el.classList.contains('chat_avatar')) {
                var log = el.closest('.chat_log');
                name = log ? log.querySelector('.cname .username') : null;
            }
            if (!info) {
                el.classList.remove('rt-ranked-user', 'rt-no-level', 'rt-has-frame');
                el.style.removeProperty('--rt-user-frame');
                if (name) {
                    var oldBadge = name.querySelector('.rt-inline-title');
                    var oldIcon = name.querySelector('.rt-inline-icon');
                    if (oldBadge) oldBadge.remove();
                    if (oldIcon) oldIcon.remove();
                }
                return;
            }
            el.classList.add('rt-ranked-user');
            if (info.frame) {
                el.classList.add('rt-no-level', 'rt-has-frame');
                el.setAttribute('data-level', '0');
                el.style.setProperty('--rt-user-frame', 'url("' + String(info.frame).replace(/["\\]/g, '') + '")');
            } else {
                el.classList.remove('rt-no-level', 'rt-has-frame');
                el.style.removeProperty('--rt-user-frame');
            }
            if (name) {
                var badge = name.querySelector('.rt-inline-title');
                if (!badge) { badge = document.createElement('span'); badge.className = 'rt-inline-title'; name.appendChild(badge); }
                badge.textContent = (info.title || '') + (info.power ? ' · قوة ' + info.power : '');
                var icon = name.querySelector('.rt-inline-icon');
                if (info.icon) {
                    if (!icon) { icon = document.createElement('img'); icon.className = 'rt-inline-icon'; icon.alt = ''; name.insertBefore(icon, name.firstChild); }
                    icon.src = info.icon;
                } else if (icon) icon.remove();
            }
        });
        document.querySelectorAll('.plevel_count').forEach(function (level) {
            var block = level.closest('[data-id]');
            if (block && mapping[block.getAttribute('data-id')] && mapping[block.getAttribute('data-id')].frame) level.style.display = 'none';
        });
    }
    function initObserver() {
        if (!window.MutationObserver || !document.body) return;
        var observer=new MutationObserver(function(){if(state)applyRoleBadges();});
        observer.observe(document.body,{childList:true,subtree:true});
    }
    function init() {
        addSideButtons();
        ensureRoot();
        refresh(true);
        initObserver();
        document.addEventListener('keydown',function(e){if(e.key==='Escape' && isOpen())close();});
        setInterval(function(){if(isOpen())refresh(false);},15000);
        setInterval(function(){pollEvents();},8000);
        setInterval(updateTimers,1000);
        setInterval(addSideButtons,3000);
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
    window.openRoyalThrone = open;
})();
