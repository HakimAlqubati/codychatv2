(function (window, document, $) {
    'use strict';
    if (!$ || window.rmgAdminBooted) return;
    window.rmgAdminBooted = true;

    var boot = window.RMG_ADMIN_BOOT || {};
    var state = {
        snapshot: boot.snapshot || { settings: {}, cards: [], categories: [] },
        history: boot.history || [],
        currentCard: null,
        currentCategory: null,
        previewOpen: false,
        previewCardId: null,
        previewMode: 'desktop',
        busy: false
    };
    var apiUrl = boot.api || 'addons/member_rank_guide/system/action.php';
    // Expose the existing in-memory settings object so independent admin sections
    // can edit their own settings without replacing or duplicating the core state.
    window.RMG_ADMIN_GET_SETTINGS = function () { return state.snapshot.settings; };
    var icons = [
        ['fa-medal','وسام'],['fa-award','جائزة'],['fa-star','نجمة'],['fa-crown','تاج'],['fa-trophy','كأس'],
        ['fa-gem','جوهرة'],['fa-shield-alt','درع'],['fa-certificate','شارة'],['fa-sparkles','بريق'],
        ['fa-user-shield','حماية'],['fa-users','مجموعة'],['fa-chess-king','ملك'],['fa-bolt','وميض'],
        ['fa-heart','قلب'],['fa-handshake','تعاون'],['fa-flag','راية'],['fa-fire','شعلة'],['fa-graduation-cap','تعليم']
    ];

    var schema = {
        visibility: [
            f('menu.enabled','تفعيل ظهور الإضافة', 'checkbox'),
            f('menu.desktop','إظهار الإضافة على الكمبيوتر', 'checkbox'),
            f('menu.mobile','إظهار الإضافة على الهاتف', 'checkbox'),
            f('page.enabled','تفعيل صفحة دليل الرتب نفسها','checkbox'),
            f('page.allowed_ranks','رتب CodyChat المسموح لها بفتح صفحة دليل الرتب (user_rank، فارغ = الجميع)','text',{help:'هذه صلاحية فتح الصفحة، مستقلة عن صلاحية رؤية عنصر القائمة الجانبية.'})
        ],
        menu: [
            f('menu.label','الاسم الظاهر في القائمة', 'text'), f('menu.short_label','الاسم المختصر للهاتف', 'text'),
            f('menu.icon','أيقونة القائمة', 'select', { options: icons }),
            f('menu.position','مكان عنصر القائمة', 'select', { options:[['start','أعلى القائمة'],['end','نهاية القائمة'],['before','قبل العنصر المحدد'],['after','بعد العنصر المحدد']] }),
            f('menu.target','العنصر المرجعي من القائمة الأصلية', 'menu-target', {help:'تُقرأ الخيارات مباشرة من عناصر قائمة CodyChat الأصلية، ويمكن تحديثها بعد إضافة عنصر جديد.'}),
            f('menu.icon_color','لون الأيقونة', 'color'), f('menu.icon_size','حجم الأيقونة (px)', 'number',{min:12,max:32}),
            f('menu.visible_ranks','رتب CodyChat المسموح لها برؤية دليل الرتب (أرقام مفصولة بفواصل، اتركه فارغاً للجميع)','text',{help:'استخدم أرقام رتبة CodyChat كما تظهر في user_rank، وليس اسم بطاقة الدليل.'}),
            f('menu.gap','المسافة بين الأيقونة والنص (px)', 'number',{min:0,max:32}),
            f('menu.background','خلفية عنصر القائمة', 'select',{options:[['transparent','شفافة'],['#f8fafc','رمادي فاتح'],['#eff6ff','أزرق فاتح'],['#fff7ed','برتقالي فاتح']]})
        ],
        content: [
            f('page.title','عنوان الصفحة داخل الشات', 'text'), f('page.subtitle','الوصف العلوي داخل الشات', 'textarea'), f('page.empty_text','رسالة عدم وجود نتائج', 'text'),
            f('labels.all','اسم زر عرض الكل', 'text'), f('labels.open_all','اسم زر فتح الكل', 'text'), f('labels.close_all','اسم زر طي الكل', 'text'),
            f('labels.description','عنوان قسم الوصف', 'text'), f('labels.requirements','عنوان قسم المتطلبات', 'text'), f('labels.perks','عنوان قسم المميزات', 'text'),
            f('page.max_width','أقصى عرض للصفحة (px)', 'number',{min:320,max:1600}),
            f('page.sticky_header','تثبيت عنوان الصفحة وأزرار التصنيف أثناء تمرير البطاقات','checkbox',{help:'عند التفعيل يبقى العنوان والفلاتر ثابتة ويجري تمرير البطاقات فقط. عند الإيقاف تتحرك جميعها معاً.'})
        ],
        card: [
            f('design.card_min_height','أقل ارتفاع لرأس البطاقة (px)','number',{min:40,max:160}),
            f('design.side_bar_width','عرض الشريط اللوني (px)','number',{min:1,max:20}),
            f('design.header_radius','حواف رأس البطاقة (px)','number',{min:0,max:40}),
            f('design.card_radius','حواف البطاقة الخارجية (px)','number',{min:0,max:40}),
            f('design.card_border_width','سمك إطار البطاقة (px)','number',{min:0,max:8}),
            f('design.card_gap','المسافة بين البطاقات (px)','number',{min:0,max:40}),
            f('design.header_pad_y','حشو الرأس عمودياً (px)','number',{min:0,max:40}),
            f('design.header_pad_x','حشو الرأس أفقياً (px)','number',{min:0,max:50}),
            f('design.header_gap','المسافة بين الأيقونة والاسم (px)','number',{min:0,max:40})
        ],
        icons: [
            f('design.icon_box_size','عرض وارتفاع مربع الأيقونة (px)','number',{min:20,max:100}),
            f('design.icon_border_width','سمك إطار مربع الأيقونة (px)','number',{min:0,max:8}),
            f('design.icon_radius','حواف مربع الأيقونة (px)','number',{min:0,max:40}),
            f('design.icon_size','حجم الأيقونة داخل المربع (px)','number',{min:10,max:64})
        ],
        card_name: [
            f('design.title_font_size','حجم اسم الرتبة (px)','number',{min:10,max:40})
        ],
        badge: [
            f('design.badge_font_size','حجم خط الشارة (px)','number',{min:8,max:24}),
            f('design.badge_pad_y','حشو الشارة عمودياً (px)','number',{min:0,max:20}),
            f('design.badge_pad_x','حشو الشارة أفقياً (px)','number',{min:0,max:30}),
            f('design.badge_radius','حواف الشارة (px)','number',{min:0,max:30})
        ],
        open_card: [
            f('design.body_margin','هامش الصندوق الداخلي (px)','number',{min:0,max:40}),
            f('design.body_padding','حشو الصندوق الداخلي (px)','number',{min:0,max:50}),
            f('design.body_radius','حواف الصندوق الداخلي (px)','number',{min:0,max:40}),
            f('design.section_gap','المسافة بين الأقسام (px)','number',{min:0,max:40})
        ],
        sections: [
            f('sections.description','إظهار قسم الوصف', 'checkbox'),
            f('sections.requirements','إظهار قسم المتطلبات', 'checkbox'),
            f('sections.perks','إظهار قسم المميزات', 'checkbox'),
            f('design.section_radius','حواف القسم (px)','number',{min:0,max:40}),
            f('design.section_pad_y','حشو القسم عمودياً (px)','number',{min:0,max:40}),
            f('design.section_pad_x','حشو القسم أفقياً (px)','number',{min:0,max:50}),
            f('design.section_title_size','حجم عنوان القسم (px)','number',{min:9,max:30}),
            f('design.detail_text_size','حجم نص الوصف (px)','number',{min:9,max:30}),
            f('design.detail_line_height','ارتفاع السطر (نسبة)','number',{min:1,max:2.4,step:0.05})
        ],
        requirements: [
            f('design.requirement_gap','المسافة بين الشروط (px)','number',{min:0,max:30}),
            f('design.requirement_pad_y','حشو الشرط عمودياً (px)','number',{min:0,max:30}),
            f('design.requirement_pad_x','حشو الشرط أفقياً (px)','number',{min:0,max:30}),
            f('design.requirement_radius','حواف الشرط (px)','number',{min:0,max:30}),
            f('design.requirement_text_size','حجم نص الشرط (px)','number',{min:9,max:30}),
            f('design.perk_gap','المسافة بين المميزات (px)','number',{min:0,max:30}),
            f('design.perk_pad_y','حشو شارة الميزة عمودياً (px)','number',{min:0,max:30}),
            f('design.perk_pad_x','حشو شارة الميزة أفقياً (px)','number',{min:0,max:40}),
            f('design.perk_radius','حواف شارة الميزة (px)','number',{min:0,max:30}),
            f('design.perk_text_size','حجم خط الميزة (px)','number',{min:9,max:30})
        ],
        colors: [
            f('page.background','خلفية الصفحة','color'), f('page.surface','خلفية البطاقات','color'),
            f('page.text','لون النص الرئيسي','color'), f('page.muted','لون النص الثانوي','color'),
            f('filters.active_background','خلفية زر التصنيف المحدد','color'),
            f('filters.active_text','نص زر التصنيف المحدد','color'), f('filters.text','نص أزرار التصنيف','color')
        ],
        borders: [
            f('design.chevron_radius','حواف مربع السهم (px)','number',{min:0,max:30}),
            f('design.controls_radius','حواف شريط التحكم (px)','number',{min:0,max:40}),
            f('design.button_radius','حواف أزرار التصفية (px)','number',{min:0,max:30})
        ],
        shadows: [
            f('design.shadow_level','مستوى الظلال','select',{options:[[0,'بدون ظل'],[1,'خفيف'],[2,'متوسط'],[3,'بارز']]})
        ],
        spacing: [
            f('design.page_pad_top','حشو أعلى الصفحة (px)','number',{min:0,max:100}),
            f('design.page_pad_x','الحشو الأفقي للصفحة (px)','number',{min:0,max:100}),
            f('design.page_pad_bottom','حشو أسفل الصفحة (px)','number',{min:0,max:160}),
            f('design.page_header_gap','المسافة أسفل الترويسة (px)','number',{min:0,max:80}),
            f('design.controls_gap','المسافة داخل شريط التحكم (px)','number',{min:0,max:40}),
            f('design.controls_padding','حشو شريط التحكم (px)','number',{min:0,max:40}),
            f('design.filter_gap','المسافة بين أزرار التصنيفات (px)','number',{min:0,max:30}),
            f('design.empty_padding','حشو رسالة عدم وجود النتائج (px)','number',{min:0,max:100})
        ],
        fonts: [
            f('design.title_size','حجم عنوان الصفحة (px)','number',{min:18,max:60}),
            f('design.subtitle_size','حجم وصف الصفحة (px)','number',{min:10,max:30})
        ],
        filters: [
            f('design.button_height','ارتفاع الأزرار (px)','number',{min:24,max:70}),
            f('design.button_font_size','حجم خط الأزرار (px)','number',{min:9,max:24}),
            f('design.button_pad_y','حشو الأزرار عمودياً (px)','number',{min:0,max:30}),
            f('design.button_pad_x','حشو الأزرار أفقياً (px)','number',{min:0,max:40})
        ],
        motion: [
            f('motion.enabled','تفعيل الحركة','checkbox'),
            f('motion.open_ms','مدة فتح البطاقة (مللي ثانية)','number',{min:0,max:2000}),
            f('motion.close_ms','مدة إغلاق البطاقة (مللي ثانية)','number',{min:0,max:2000}),
            f('motion.hover_scale','تكبير مربع الأيقونة عند التفاعل','number',{min:1,max:1.2,step:0.01})
        ],
        responsive: [
            f('responsive.mobile_breakpoint','نقطة التحول إلى الهاتف (px)','number',{min:480,max:800}),
            f('responsive.tablet_breakpoint','نقطة نهاية إعدادات الجهاز اللوحي (px)','number',{min:800,max:1400}),
            f('responsive.mobile.page_pad_x','الهاتف: الحشو الأفقي (px)','number',{min:0,max:40}),
            f('responsive.mobile.page_pad_top','الهاتف: الحشو العلوي (px)','number',{min:0,max:80}),
            f('responsive.mobile.title_size','الهاتف: حجم عنوان الصفحة (px)','number',{min:14,max:40}),
            f('responsive.mobile.card_min_height','الهاتف: ارتفاع البطاقة (px)','number',{min:38,max:120}),
            f('responsive.mobile.icon_box_size','الهاتف: مربع الأيقونة (px)','number',{min:20,max:80}),
            f('responsive.mobile.icon_size','الهاتف: حجم الأيقونة (px)','number',{min:10,max:64}),
            f('responsive.mobile.title_font_size','الهاتف: حجم اسم الرتبة (px)','number',{min:10,max:32}),
            f('responsive.mobile.chevron_size','الهاتف: مربع السهم (px)','number',{min:20,max:60}),
            f('responsive.mobile.body_padding','الهاتف: حشو التفاصيل (px)','number',{min:0,max:32}),
            f('responsive.tablet.page_pad_x','الجهاز اللوحي: الحشو الأفقي (px)','number',{min:0,max:50}),
            f('responsive.tablet.title_size','الجهاز اللوحي: حجم العنوان (px)','number',{min:16,max:50}),
            f('responsive.tablet.card_min_height','الجهاز اللوحي: ارتفاع البطاقة (px)','number',{min:38,max:140})
        ]
    };
    function f(path, label, type, extra) { var o = { path:path, label:label, type:type }; if (extra) Object.keys(extra).forEach(function(k){o[k]=extra[k];}); return o; }
    var paletteFields = [
        ['accentLight','درجة اللون الفاتحة'],['accentDark','درجة اللون الداكنة'],['border','إطار البطاقة'],['shadowSoft','ظل البطاقة'],
        ['headerTint','خلفية رأس البطاقة'],['headerHover','خلفية مرور المؤشر'],['iconBg','خلفية مربع الأيقونة'],['iconBorder','إطار مربع الأيقونة'],
        ['iconShadow','ظل مربع الأيقونة'],['iconShadowStrong','ظل مربع الأيقونة عند الفتح'],['iconColor','لون أيقونة Font Awesome'],
        ['badgeBg','خلفية الشارة'],['badgeText','نص الشارة'],['badgeBorder','إطار الشارة'],['badgeShadow','ظل الشارة'],
        ['chevronBg','خلفية مربع السهم'],['chevronBorder','إطار مربع السهم'],['panelBgStart','بداية تدرج التفاصيل'],['panelBgEnd','نهاية تدرج التفاصيل'],
        ['panelBorder','إطار التفاصيل'],['panelShadow','ظل التفاصيل'],['sectionBorder','إطار الأقسام الداخلية'],['sectionShadow','ظل الأقسام'],
        ['divider','الخط الفاصل داخل القسم'],['itemBorder','إطار شرط المتطلب'],['chipBorder','إطار شارة الميزة'],['chipShadow','ظل شارة الميزة'],['sectionBg','خلفية القسم الداخلي'],['detailText','لون نص الوصف'],['sectionTitle','لون عنوان القسم'],['sectionIconBg','خلفية أيقونة القسم'],['sectionIconColor','لون أيقونة القسم'],['reqBg','خلفية المتطلب'],['reqText','لون نص المتطلب'],['reqBullet','لون نقطة المتطلب'],['perkBg','خلفية الميزة'],['perkText','لون نص الميزة'],['perkDot','لون نقطة الميزة']
    ];


    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (s) {
            return ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' })[s];
        });
    }
    function getPath(obj, path) {
        return path.split('.').reduce(function (acc, key) { return acc && acc[key] !== undefined ? acc[key] : undefined; }, obj);
    }
    function setPath(obj, path, value) {
        var parts = path.split('.'), node = obj;
        for (var i=0; i<parts.length-1; i++) { if (!node[parts[i]] || typeof node[parts[i]] !== 'object') node[parts[i]] = {}; node = node[parts[i]]; }
        node[parts[parts.length-1]] = value;
    }
    function toast(message, error) {
        var el = document.getElementById('rmg-admin-toast'); if (!el) return;
        el.textContent = message || '';
        el.style.background = error ? '#991b1b' : '#0f172a';
        el.classList.add('is-visible');
        window.clearTimeout(toast._timer);
        toast._timer = window.setTimeout(function(){el.classList.remove('is-visible');}, 2600);
        if (!error && typeof window.callSuccess === 'function') window.callSuccess(message);
        if (error && typeof window.callError === 'function') window.callError(message);
    }
    function request(action, values) {
        var data = $.extend({ rmg_action: action }, values || {});
        if (typeof window.utk !== 'undefined') data.token = window.utk;
        return $.ajax({ url:apiUrl, method:'POST', data:data, dataType:'json' });
    }
    function saveSettings(quiet) {
        return request('save_settings', { payload:JSON.stringify(state.snapshot.settings) }).done(function(r){
            if (!r || !r.ok) { if (!quiet) toast((r && r.message) || 'تعذر حفظ الإعدادات.', true); }
            else if (!quiet) toast(r.message || 'تم الحفظ.');
        }).fail(function(){ if (!quiet) toast('تعذر الاتصال بالخادم أثناء الحفظ.', true); });
    }
    function refreshData() {
        return request('get_data').done(function(r){
            if (r && r.ok && r.snapshot) {
                state.snapshot = r.snapshot;
                state.history = r.history || [];
                renderAll();
            } else toast((r && r.message) || 'تعذر تحميل بيانات الإضافة.', true);
        }).fail(function(){ toast('تعذر تحديث بيانات الإضافة.', true); });
    }

    function discoverNativeMenuTargets() {
        var found = [], seen = {};
        var nodes = document.querySelectorAll('#left_menu_content .left_menu_item, #left_menu_content .lmenu_item, #left_menu_content .mmenu_item, #left_menu_content [data-boom], #left_menu_content [data-menu], #left_main_content .lmenu_item, #left_main_content .fmenu_item, #left_main_content .mmenu_item, #left_main_content [data-boom], #left_main_content [data-menu]');
        Array.prototype.forEach.call(nodes, function(el) {
            if (el.classList.contains('rmg-menu-entry') || el.closest('.rmg-admin')) return;
            var boom = el.getAttribute('data-boom'), menu = el.getAttribute('data-menu'), id = el.id;
            var token = boom ? 'boom:' + boom : (menu ? 'menu:' + menu : (id ? 'id:' + id : customMenuTargetToken(el)));
            if (!token || seen[token]) return;
            seen[token] = true;
            var title = el.getAttribute('title') || '';
            var textNode = el.querySelector('.page_menu_text, .fmenu_text, .left_text, .left_menu_text');
            var label = (title || (textNode ? textNode.textContent : el.textContent) || token).replace(/\s+/g,' ').trim();
            found.push({value:token,label:label.slice(0,90)});
        });
        return found;
    }

    function customMenuTargetToken(el) {
        var onclick = (el.getAttribute('onclick') || '').replace(/\s+/g,' ').trim();
        var title = (el.getAttribute('title') || '').replace(/\s+/g,' ').trim();
        var textNode = el.querySelector('.page_menu_text, .fmenu_text, .left_text, .left_menu_text');
        var text = (title || (textNode ? textNode.textContent : el.textContent) || '').replace(/\s+/g,' ').trim();
        var signature = onclick ? 'click|' + onclick : 'text|' + title + '|' + text;
        if (!signature.replace(/[|]/g,'')) return '';
        var hash = 2166136261;
        for (var i=0; i<signature.length; i++) { hash ^= signature.charCodeAt(i); hash = Math.imul(hash, 16777619); }
        return 'custom:' + (hash >>> 0).toString(16).padStart(8,'0');
    }

    function refreshNativeMenuTargetSelects() {
        var targets = discoverNativeMenuTargets();
        document.querySelectorAll('select[data-rmg-setting=\"menu.target\"]').forEach(function(select) {
            var current = select.value || String(getPath(state.snapshot.settings, 'menu.target') || '');
            var options = targets.slice();
            if (current && !options.some(function(item){ return item.value === current; })) options.push({value:current,label:'الموضع المحفوظ حالياً'});
            select.innerHTML = options.map(function(item) {
                return '<option value=\"' + esc(item.value) + '\">' + esc(item.label) + '</option>';
            }).join('');
            select.value = current;
        });
    }

    function watchNativeMenuTargets() {
        if (!window.MutationObserver || window.rmgNativeMenuObserver) return;
        var observer = new MutationObserver(function(records) {
            var changed = records.some(function(record) {
                var target = record.target && record.target.nodeType === 1 ? record.target : record.target.parentElement;
                if (target && target.closest && target.closest('.rmg-menu-entry')) return false;
                if (record.type === 'attributes') return true;
                return Array.prototype.some.call(record.addedNodes || [], function(node) {
                    return node.nodeType === 1 && (!node.classList.contains('rmg-menu-entry') || node.querySelector('.left_menu_item,.lmenu_item,.mmenu_item,.fmenu_item,[data-boom],[data-menu]'));
                });
            });
            if (changed) {
                window.clearTimeout(window.rmgNativeMenuRefreshTimer);
                window.rmgNativeMenuRefreshTimer = window.setTimeout(refreshNativeMenuTargetSelects, 80);
            }
        });
        var roots = ['left_menu_content','left_main_content'].map(function(id){return document.getElementById(id);}).filter(Boolean);
        roots.forEach(function(root){ observer.observe(root,{childList:true,subtree:true,attributes:true,attributeFilter:['data-boom','data-menu','id','title','onclick','class']}); });
        if (!roots.length && document.body) {
            var bodyObserver = new MutationObserver(function() {
                var found = ['left_menu_content','left_main_content'].map(function(id){return document.getElementById(id);}).filter(Boolean);
                if (!found.length) return;
                bodyObserver.disconnect();
                found.forEach(function(root){ observer.observe(root,{childList:true,subtree:true,attributes:true,attributeFilter:['data-boom','data-menu','id','title','onclick','class']}); });
                refreshNativeMenuTargetSelects();
            });
            bodyObserver.observe(document.body,{childList:true,subtree:true});
        }
        window.rmgNativeMenuObserver = observer;
    }

    function renderSettingField(field) {
        var value = getPath(state.snapshot.settings, field.path);
        var id = 'rmg-set-' + field.path.replace(/[^a-z0-9]/gi,'-');
        var input = '';
        if (field.type === 'checkbox') {
            input = '<input id="'+id+'" type="checkbox" data-rmg-setting="'+esc(field.path)+'" '+(value ? 'checked':'')+'>';
        } else if (field.type === 'menu-target') {
            var targets = discoverNativeMenuTargets();
            if (value && !targets.some(function(t){return t.value===String(value);})) targets.push({value:String(value),label:'الموضع المحفوظ حالياً'});
            input = '<select id="'+id+'" data-rmg-setting="'+esc(field.path)+'">'+targets.map(function(t){return '<option value="'+esc(t.value)+'" '+(String(value)===t.value?'selected':'')+'>'+esc(t.label)+'</option>';}).join('')+'</select><button type="button" class="rmg-admin-button small" data-rmg-refresh-menu-targets>تحديث عناصر القائمة الآن</button>';
        } else if (field.type === 'select') {
            input = '<select id="'+id+'" data-rmg-setting="'+esc(field.path)+'">';
            (field.options || []).forEach(function(opt){ input += '<option value="'+esc(opt[0])+'" '+(String(value)===String(opt[0])?'selected':'')+'>'+esc(opt[1])+'</option>'; });
            input += '</select>';
        } else if (field.type === 'textarea') {
            input = '<textarea id="'+id+'" rows="3" data-rmg-setting="'+esc(field.path)+'">'+esc(value)+'</textarea>';
        } else {
            var attrs = '';
            if (field.min !== undefined) attrs += ' min="'+field.min+'"';
            if (field.max !== undefined) attrs += ' max="'+field.max+'"';
            if (field.step !== undefined) attrs += ' step="'+field.step+'"';
            input = '<input id="'+id+'" type="'+field.type+'" value="'+esc(value)+'" data-rmg-setting="'+esc(field.path)+'"'+attrs+'>';
        }
        return '<label class="rmg-field"><span>'+esc(field.label)+'</span>'+input+(field.help?'<small class="rmg-setting-help">'+esc(field.help)+'</small>':'')+'</label>';
    }
    function renderSettings() {
        document.querySelectorAll('[data-rmg-setting-zone]').forEach(function(zone){
            var key = zone.getAttribute('data-rmg-setting-zone');
            var defs = schema[key] || [];
            zone.innerHTML = defs.map(renderSettingField).join('');
        });
    }

    function sortedCards() {
        return (state.snapshot.cards || []).slice().sort(function(a,b){
            var ao = parseInt(a.sort_order,10)||0, bo=parseInt(b.sort_order,10)||0;
            return ao===bo ? (parseInt(a.card_id,10)||0)-(parseInt(b.card_id,10)||0) : ao-bo;
        });
    }
    function safeSvgPreview(svg) {
        try {
            var doc = new DOMParser().parseFromString(String(svg || ''), 'image/svg+xml');
            if (doc.querySelector('parsererror') || !doc.documentElement || doc.documentElement.localName.toLowerCase() !== 'svg') return '';
            var allowedTags = ['svg','path','circle','rect','polygon','polyline','line','ellipse','image'];
            var allowedAttrs = ['viewBox','xmlns','fill','stroke','stroke-width','stroke-linecap','stroke-linejoin','d','cx','cy','r','x','y','width','height','rx','ry','points','transform','opacity','preserveAspectRatio'];
            Array.prototype.slice.call(doc.getElementsByTagName('*')).forEach(function(el){
                var tag = el.localName.toLowerCase();
                if (allowedTags.indexOf(tag) === -1) { if (el.parentNode) el.parentNode.removeChild(el); return; }
                Array.prototype.slice.call(el.attributes).forEach(function(a){
                    var attrName = a.name.toLowerCase();
                    if (attrName === 'href' || attrName === 'xlink:href') {
                        var safeEmbedded = tag === 'image'
                            && /^data:image\/(?:png|jpeg|webp);base64,[A-Za-z0-9+/]+={0,2}$/i.test(a.value)
                            && a.value.length <= 150120;
                        if (!safeEmbedded) el.removeAttribute(a.name);
                        return;
                    }
                    if (allowedAttrs.indexOf(a.name) === -1 || /url\s*\(|javascript:|data:/i.test(a.value)) el.removeAttribute(a.name);
                });
            });
            return new XMLSerializer().serializeToString(doc.documentElement);
        } catch (e) { return ''; }
    }
    function rankIconUrl(value, draft) {
        var match = String(value || '').match(/^uploads\/(rmg-[a-f0-9]{24}\.(?:png|jpg|webp|svg))$/);
        if (!match) return '';
        return 'addons/member_rank_guide/system/rank-icon.php?f=' + encodeURIComponent(match[1]) + (draft ? '&draft=1' : '');
    }
    function cardIconMarkup(card, compact) {
        var type = card.icon_type || 'fa', value = String(card.icon_value || 'fa-medal');
        if (type === 'image' && /^uploads\/rmg-[a-f0-9]{24}\.(png|jpg|webp|svg)$/.test(value)) {
            return '<img src="'+esc(rankIconUrl(value, true))+'" alt="" loading="lazy" draggable="false">';
        }
        if (type === 'svg') {
            var safe = safeSvgPreview(value);
            if (safe) return safe;
        }
        return '<i class="fa '+esc(type==='fa' ? value : 'fa-medal')+'"></i>';
    }
    function cardPalette(card) {
        var base = autoPalette(card.primary_color || '#000000');
        return $.extend({}, base, card.palette || {});
    }
    function adminCardTilesMarkup(cards) {
        if (!cards.length) return '<div class="rmg-empty-action"><i class="fa fa-medal"></i><strong>لا توجد بطاقات حالياً</strong><p>أدخل اسم البطاقة في الحقل أعلاه لإنشائها، ثم افتح مربع التعديل لإكمال بياناتها.</p><button class="rmg-admin-button primary" data-rmg-open-rank>إضافة بطاقة</button></div>';
        return cards.map(function(card,index){
            var p = cardPalette(card), vars = cssRankVars(p), icon = cardIconMarkup(card, true), d={}; try{d=JSON.parse(card.design_json||'{}');}catch(e){} vars += '--rmg-icon-size:'+(parseInt(d.icon_size,10)||21)+'px;';
            var cat = (state.snapshot.categories || []).find(function(c){return parseInt(c.category_id,10)===parseInt(card.category_id,10);});
            var visible = parseInt(card.is_visible,10) === 1;
            var id = parseInt(card.card_id,10) || 0;
            var hasDetails = !!String(card.description || '').trim() || (Array.isArray(card.requirements) && card.requirements.some(function(x){return String(x || '').trim();})) || (Array.isArray(card.perks) && card.perks.some(function(x){return String(x || '').trim();}));
            var chevron = hasDetails ? '<span class="rmg-chevron"><i class="fa fa-chevron-down"></i></span>' : '';
            return '<div class="rmg-admin-rank-tile" data-rmg-card-row="'+id+'" data-rmg-card-tile="'+id+'">'
                + '<div class="rmg-admin-tile-toolbar">'
                + '<button type="button" class="rmg-icon-button rmg-admin-edit-square" title="فتح محرر البطاقة الكامل" aria-label="تعديل '+esc(card.name)+'" data-rmg-card-act="edit" data-id="'+id+'"><i class="fa fa-pen-to-square"></i></button>'
                + '<span class="rmg-pill '+(visible?'':'hidden')+'">'+(visible?'مفعّلة':'متوقفة')+'</span>'
                + '<button type="button" class="rmg-icon-button rmg-admin-drag-handle" title="اضغط مطولاً ثم اسحب لترتيب البطاقة" aria-label="اسحب لترتيب البطاقة" data-rmg-drag-handle="1" data-id="'+id+'"><i class="fa fa-grip-vertical"></i></button>'
                + '<button type="button" class="rmg-icon-button" title="'+(visible?'إيقاف البطاقة':'تشغيل البطاقة')+'" data-rmg-card-act="toggle" data-id="'+id+'"><i class="fa '+(visible?'fa-toggle-on':'fa-toggle-off')+'"></i></button>'
                + '<button type="button" class="rmg-icon-button" title="نسخ البطاقة" data-rmg-card-act="copy" data-id="'+id+'"><i class="fa fa-copy"></i></button>'
                + '<button type="button" class="rmg-icon-button danger" title="حذف البطاقة" data-rmg-card-act="delete" data-id="'+id+'"><i class="fa fa-trash"></i></button>'
                + '</div>'
                + '<article class="rmg-rank-card rmg-admin-card-preview" style="'+vars+'"><span class="rmg-side-bar" aria-hidden="true"></span>'
                + '<div class="rmg-rank-header"><span class="rmg-header-start"><span class="rmg-icon-box">'+icon+'</span><span class="rmg-title-group"><span class="rmg-rank-name">'+esc(card.name)+'</span>'+(card.badge?'<span class="rmg-title-badge">'+esc(card.badge)+'</span>':'')+'</span></span>'+chevron+'</div>'
                + '</article><div class="rmg-admin-tile-meta"><span>'+esc(cat?cat.name:'دون تصنيف')+'</span><span>الترتيب '+(parseInt(card.sort_order,10)||0)+'</span><span>'+((card.requirements||[]).length)+' متطلبات · '+((card.perks||[]).length)+' مميزات</span></div>'
                + '<div class="rmg-admin-tile-actions"><button type="button" class="rmg-admin-button small" data-rmg-card-act="edit" data-id="'+id+'"><i class="fa fa-sliders"></i> تحرير كامل</button><button type="button" class="rmg-admin-button small" data-rmg-card-act="up" data-id="'+id+'" '+(index===0?'disabled':'')+'>أعلى</button><button type="button" class="rmg-admin-button small" data-rmg-card-act="down" data-id="'+id+'" '+(index===cards.length-1?'disabled':'')+'>أسفل</button></div>'
                + '</div>';
        }).join('');
    }
    function renderCards() {
        var cards = sortedCards();
        var html = '<div class="rmg-page rmg-admin-rank-preview" dir="rtl" style="'+cssDesignVars()+'"><div class="rmg-container"><section class="rmg-ranks-list">'+adminCardTilesMarkup(cards)+'</section></div></div>';
        var zone = document.getElementById('rmg-card-admin-list');
        var home = document.getElementById('rmg-home-ranks');
        if (zone) zone.innerHTML = html;
        if (home) home.innerHTML = html;
    }
    function renderCategories() {
        var zone = document.getElementById('rmg-category-admin-list'); if (!zone) return;
        var cats = (state.snapshot.categories || []).slice().sort(function(a,b){return (parseInt(a.sort_order,10)||0)-(parseInt(b.sort_order,10)||0);});
        if (!cats.length) { zone.innerHTML = '<div class="rmg-empty-action"><strong>لا توجد تصنيفات</strong><p>أضف تصنيفاً جديداً لفرز الرتب.</p></div>'; return; }
        zone.innerHTML = cats.map(function(cat,index){
            var count = (state.snapshot.cards || []).filter(function(r){return parseInt(r.category_id,10)===parseInt(cat.category_id,10);}).length;
            return '<div class="rmg-admin-row" data-rmg-cat-row="'+cat.category_id+'"><div class="rmg-row-icon" style="color:'+esc(cat.color)+'"><i class="fa '+esc(cat.icon)+'"></i></div><div class="rmg-row-main"><strong>'+esc(cat.name)+' <span class="rmg-pill">'+count+' رتبة</span></strong><span>'+ (parseInt(cat.is_visible,10)?'ظاهر للزوار':'مخفي')+' · ترتيب '+(parseInt(cat.sort_order,10)||0)+'</span></div><div class="rmg-row-actions"><button class="rmg-icon-button" title="أعلى" data-rmg-cat-act="up" data-id="'+cat.category_id+'" '+(index===0?'disabled':'')+'><i class="fa fa-arrow-up"></i></button><button class="rmg-icon-button" title="أسفل" data-rmg-cat-act="down" data-id="'+cat.category_id+'" '+(index===cats.length-1?'disabled':'')+'><i class="fa fa-arrow-down"></i></button><button class="rmg-icon-button" title="تعديل" data-rmg-cat-act="edit" data-id="'+cat.category_id+'"><i class="fa fa-pen"></i></button><button class="rmg-icon-button" title="إخفاء/إظهار" data-rmg-cat-act="toggle" data-id="'+cat.category_id+'"><i class="fa '+(parseInt(cat.is_visible,10)?'fa-eye-slash':'fa-eye')+'"></i></button><button class="rmg-icon-button danger" title="حذف" data-rmg-cat-act="delete" data-id="'+cat.category_id+'"><i class="fa fa-trash"></i></button></div></div>';
        }).join('');
    }
    function renderHistory() {
        var zone = document.getElementById('rmg-history-list'); if (!zone) return;
        if (!state.history.length) { zone.innerHTML = '<div class="rmg-empty-action"><i class="fa fa-clock"></i><strong>لا توجد تعديلات مسجلة بعد</strong></div>'; return; }
        zone.innerHTML = state.history.map(function(row){
            var date = new Date((parseInt(row.created_at,10)||0)*1000);
            var formatted = isNaN(date.getTime()) ? '' : date.toLocaleString('ar');
            return '<div class="rmg-history-row"><strong>'+esc(row.action_name)+'</strong><span>'+esc(row.detail_text)+'</span><time>'+esc(formatted)+'</time></div>';
        }).join('');
    }
    function renderStats() {
        var cards = state.snapshot.cards || [], cats = state.snapshot.categories || [];
        $('#rmg-stat-cards').text(cards.length);
        $('#rmg-stat-visible').text(cards.filter(function(r){return parseInt(r.is_visible,10)===1;}).length);
        $('#rmg-stat-cats').text(cats.length);
        var publishedAt = parseInt(boot.publishedAt,10) || 0;
        var dateText = publishedAt ? new Date(publishedAt*1000).toLocaleString('ar') : 'لم يُنشر بعد';
        $('#rmg-stat-published').text(dateText);
    }
    function renderAll() { renderSettings(); renderCards(); renderCategories(); renderHistory(); renderStats(); renderPreview(); }

    function activateTab(key) {
        $('[data-rmg-tab]').removeClass('is-active'); $('[data-rmg-tab="'+key+'"]').addClass('is-active');
        $('[data-rmg-panel]').removeClass('is-active'); $('[data-rmg-panel="'+key+'"]').addClass('is-active');
        if (key === 'new_card') openCardEditor(null);
        if (key === 'preview') renderPreview();
    }

    function cssColorToHex(value, fallback) {
        var v = String(value || '');
        var hex = v.match(/#[0-9a-fA-F]{6}/);
        if (hex) return hex[0].toLowerCase();
        var rgb = v.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
        if (rgb) return '#' + [1,2,3].map(function(i){return Math.max(0,Math.min(255,parseInt(rgb[i],10)||0)).toString(16).padStart(2,'0');}).join('');
        return fallback || '#000000';
    }
    function renderCardPaletteOverrides(card) {
        var color = $('#rmg-card-color').val() || '#000000';
        var base = autoPalette(color), stored = card && card._rmgLegacyPalette ? {} : (card && card.palette ? card.palette : {});
        var html = paletteFields.map(function(item){
            var key=item[0], label=item[1], has=Object.prototype.hasOwnProperty.call(stored,key);
            var active=has;
            var value=cssColorToHex(has?stored[key]:base[key],color);
            return '<label class="rmg-color-override"><input type="checkbox" data-rmg-palette-enable="'+key+'" '+(active?'checked':'')+'><span>'+esc(label)+'</span><input type="color" data-rmg-palette-color="'+key+'" value="'+value+'" '+(active?'':'disabled')+'></label>';
        }).join('');
        $('#rmg-card-color-overrides').html(html || '<p>لا توجد تجاوزات لونية.</p>');
    }
    function collectCardPaletteOverrides() {
        var out={};
        $('[data-rmg-palette-enable]:checked').each(function(){
            var key=$(this).attr('data-rmg-palette-enable');
            var input=$('[data-rmg-palette-color="'+key+'"]');
            if (input.length) out[key]=input.val();
        });
        return out;
    }
    function renderCardTextItems(kind, values) {
        var zone = document.getElementById(kind === 'requirements' ? 'rmg-card-requirements-list' : 'rmg-card-perks-list');
        if (!zone) return;
        values = Array.isArray(values) ? values : [];
        if (!values.length) {
            zone.innerHTML = '<div class="rmg-text-list-empty">لا توجد عناصر بعد. اضغط إضافة لإدخال أول عنصر.</div>';
            return;
        }
        zone.innerHTML = values.map(function(value, index) {
            return '<div class="rmg-editable-text-item" data-rmg-text-kind="'+kind+'" data-rmg-text-index="'+index+'">'
                + '<textarea rows="2" data-rmg-text-value="'+kind+'" aria-label="'+(kind==='requirements'?'نص الشرط':'نص الميزة')+' رقم '+(index+1)+'">'+esc(value)+'</textarea>'
                + '<div class="rmg-editable-text-actions">'
                + '<button type="button" class="rmg-icon-button" title="تحريك للأعلى" data-rmg-item-act="up" data-kind="'+kind+'" data-index="'+index+'" '+(index===0?'disabled':'')+'><i class="fa fa-arrow-up"></i></button>'
                + '<button type="button" class="rmg-icon-button" title="تحريك للأسفل" data-rmg-item-act="down" data-kind="'+kind+'" data-index="'+index+'" '+(index===values.length-1?'disabled':'')+'><i class="fa fa-arrow-down"></i></button>'
                + '<button type="button" class="rmg-icon-button" title="نسخ العنصر" data-rmg-item-act="copy" data-kind="'+kind+'" data-index="'+index+'"><i class="fa fa-copy"></i></button>'
                + '<button type="button" class="rmg-icon-button danger" title="حذف العنصر" data-rmg-item-act="delete" data-kind="'+kind+'" data-index="'+index+'"><i class="fa fa-trash"></i></button>'
                + '</div></div>';
        }).join('');
    }
    function readCardTextItems(kind) {
        var values = [];
        document.querySelectorAll('[data-rmg-text-value="'+kind+'"]').forEach(function(input) {
            var value = String(input.value || '').trim();
            if (value) values.push(value);
        });
        return values;
    }
    function mutateCardTextItems(kind, action, index) {
        var values = readCardTextItems(kind);
        index = parseInt(index,10);
        if (action === 'add') values.push('');
        else if (action === 'delete' && index >= 0 && index < values.length) values.splice(index,1);
        else if (action === 'copy' && index >= 0 && index < values.length) values.splice(index+1,0,values[index]);
        else if ((action === 'up' || action === 'down') && index >= 0 && index < values.length) {
            var other = index + (action === 'up' ? -1 : 1);
            if (other >= 0 && other < values.length) { var tmp=values[index]; values[index]=values[other]; values[other]=tmp; }
        }
        renderCardTextItems(kind, values);
        if (action === 'add') {
            var fields=document.querySelectorAll('[data-rmg-text-value="'+kind+'"]');
            if (fields.length) fields[fields.length-1].focus();
        }
    }

    function openCardEditor(card) {
        state.currentCard = card ? $.extend({}, card) : null;
        var isEdit = !!card;
        if (isEdit && parseInt(card.palette_auto,10)===0 && card.palette && Object.keys(card.palette).length >= 25) { state.currentCard._rmgLegacyPalette = true; state.currentCard._rmgOriginalPalette = $.extend({}, card.palette); state.currentCard._rmgOriginalPrimary = card.primary_color; }
        $('#rmg-editor-title').text(isEdit ? 'تعديل البطاقة' : 'إضافة بطاقة جديدة');
        $('#rmg-card-id').val(isEdit ? card.card_id : 0);
        $('#rmg-card-name').val(isEdit ? card.name : '');
        $('#rmg-card-badge').val(isEdit ? card.badge : '');
        $('#rmg-card-description').val(isEdit ? card.description : '');
        renderCardTextItems('requirements', isEdit && Array.isArray(card.requirements) ? card.requirements : []);
        renderCardTextItems('perks', isEdit && Array.isArray(card.perks) ? card.perks : []);
        $('#rmg-card-color').val(isEdit ? (card.primary_color || '#000000') : '#000000');
        $('#rmg-card-order').val(isEdit ? card.sort_order : (sortedCards().length + 1) * 10);
        var cardDesign = {}; try { cardDesign = JSON.parse(isEdit ? (card.design_json || '{}') : '{}'); } catch(e) {}
        var selectedIconSize = Math.max(8, Math.min(56, parseInt(cardDesign.icon_size,10) || 21));
        $('#rmg-card-icon-size').val(selectedIconSize); $('#rmg-card-icon-size-value').text(selectedIconSize+'px');
        $('#rmg-card-visible').prop('checked', isEdit ? parseInt(card.is_visible,10)===1 : true);
        renderCardPaletteOverrides(state.currentCard);
        var iconSelect = $('#rmg-card-icon');
        iconSelect.find('option[value="__uploaded_image"],option[value="__original_svg"]').remove();
        $('#rmg-card-icon-upload').val('');
        $('#rmg-card-icon-type').val(isEdit ? (card.icon_type || 'fa') : 'fa');
        $('#rmg-card-icon-value').val(isEdit ? (card.icon_value || 'fa-medal') : 'fa-medal');
        if (isEdit && card.icon_type === 'image') {
            iconSelect.prepend('<option value="__uploaded_image">الأيقونة المرفوعة حالياً</option>').val('__uploaded_image');
            $('#rmg-card-icon-preview').html('<img alt="" draggable="false" src="'+esc(rankIconUrl(card.icon_value, true))+'">');
        } else if (isEdit && card.icon_type === 'svg') {
            iconSelect.prepend('<option value="__original_svg">الأيقونة الأصلية المرفقة</option>').val('__original_svg');
            $('#rmg-card-icon-preview').html(safeSvgPreview(card.icon_value) || '<span>أيقونة SVG</span>');
        } else {
            iconSelect.val(isEdit ? card.icon_value : 'fa-medal');
            $('#rmg-card-icon-preview').html('<i class="fa '+esc(isEdit ? card.icon_value : 'fa-medal')+'"></i>');
        }
        var catSelect = $('#rmg-card-category');
        catSelect.empty().append('<option value="0">دون تصنيف</option>');
        (state.snapshot.categories || []).forEach(function(cat){catSelect.append('<option value="'+cat.category_id+'">'+esc(cat.name)+'</option>');});
        catSelect.val(isEdit && card.category_id ? String(card.category_id) : '0');
        updateCardMiniPreview();
        $('#rmg-card-editor').addClass('is-open').attr('aria-hidden','false');
    }
    function closeCardEditor() { $('#rmg-card-editor').removeClass('is-open').attr('aria-hidden','true'); state.currentCard = null; }
    function openCategoryEditor(cat) {
        state.currentCategory = cat || null;
        $('#rmg-category-title').text(cat ? 'تعديل التصنيف' : 'إضافة تصنيف');
        $('#rmg-category-id').val(cat ? cat.category_id : 0);
        $('#rmg-category-name').val(cat ? cat.name : '');
        $('#rmg-category-icon').val(cat ? cat.icon : 'fa-star');
        $('#rmg-category-color').val(cat ? cat.color : '#d97706');
        $('#rmg-category-visible').prop('checked', cat ? parseInt(cat.is_visible,10)===1 : true);
        $('#rmg-category-order').val(cat ? cat.sort_order : (state.snapshot.categories.length+1)*10);
        $('#rmg-category-editor').addClass('is-open').attr('aria-hidden','false');
    }
    function closeCategoryEditor() { $('#rmg-category-editor').removeClass('is-open').attr('aria-hidden','true'); state.currentCategory=null; }

    function updateCardMiniPreview() {
        var name = esc($('#rmg-card-name').val() || 'اسم البطاقة');
        var badgeRaw = String($('#rmg-card-badge').val() || '').trim();
        var badge = badgeRaw ? '<span class="rmg-title-badge">'+esc(badgeRaw)+'</span>' : '';
        var color = $('#rmg-card-color').val() || '#000000';
        var type = $('#rmg-card-icon-type').val() || 'fa';
        var value = $('#rmg-card-icon-value').val() || 'fa-medal';
        var iconSize = Math.max(8, Math.min(56, parseInt($('#rmg-card-icon-size').val(),10) || 21));
        var icon = type === 'image' && /^uploads\/rmg-[a-f0-9]{24}\.(png|jpg|webp|svg)$/.test(value)
            ? '<img src="'+esc(rankIconUrl(value, true))+'" alt="" draggable="false">'
            : (type === 'svg' ? safeSvgPreview(value) : '<i class="fa '+esc(value)+'"></i>');
        var palette = (state.currentCard && state.currentCard._rmgLegacyPalette && !state.currentCard._rmgLegacyPaletteChanged)
            ? state.currentCard._rmgOriginalPalette
            : $.extend({}, autoPalette(color), collectCardPaletteOverrides());
        var description = String($('#rmg-card-description').val() || '').trim();
        var requirements = readCardTextItems('requirements');
        var perks = readCardTextItems('perks');
        var labels = (state.snapshot.settings || {}).labels || {};
        var sectionHtml = '';
        if (description) sectionHtml += '<section class="rmg-detail-section"><div class="rmg-section-header"><span class="rmg-section-icon"><i class="fa fa-circle-info"></i></span><h2 class="rmg-section-title">'+esc(labels.description || 'الوصف ووظيفة الرتبة')+'</h2></div><p class="rmg-detail-text">'+esc(description)+'</p></section>';
        if (requirements.length) sectionHtml += '<section class="rmg-detail-section"><div class="rmg-section-header"><span class="rmg-section-icon"><i class="fa fa-list-check"></i></span><h2 class="rmg-section-title">'+esc(labels.requirements || 'متطلبات الحصول على الرتبة')+'</h2></div><ul class="rmg-requirements">'+requirements.map(function(item){return '<li class="rmg-requirement"><span class="rmg-req-bullet"></span><span>'+esc(item)+'</span></li>';}).join('')+'</ul></section>';
        if (perks.length) sectionHtml += '<section class="rmg-detail-section"><div class="rmg-section-header"><span class="rmg-section-icon"><i class="fa fa-star"></i></span><h2 class="rmg-section-title">'+esc(labels.perks || 'أبرز المميزات')+'</h2></div><div class="rmg-perks">'+perks.map(function(item){return '<span class="rmg-perk"><span class="rmg-perk-dot"></span><span>'+esc(item)+'</span></span>';}).join('')+'</div></section>';
        var body = sectionHtml ? '<div class="rmg-collapse" style="grid-template-rows:1fr"><div class="rmg-collapse-inner"><div class="rmg-body-panel" style="opacity:1;transform:none">'+sectionHtml+'</div></div></div>' : '';
        var chevron = sectionHtml ? '<span class="rmg-chevron"><i class="fa fa-chevron-down"></i></span>' : '';
        var html = '<article class="rmg-rank-card '+(sectionHtml?'is-open':'')+'" style="'+cssRankVars(palette)+';--rmg-icon-size:'+iconSize+'px"><span class="rmg-side-bar"></span><div class="rmg-rank-header"><span class="rmg-header-start"><span class="rmg-icon-box">'+icon+'</span><span class="rmg-title-group"><span class="rmg-rank-name">'+name+'</span>'+badge+'</span></span>'+chevron+'</div>'+body+'</article>';
        $('#rmg-card-mini-preview').html(html);
        $('#rmg-card-icon-size-value').text(iconSize+'px');
    }
    function saveCard() {
        var iconType = $('#rmg-card-icon-type').val() || 'fa';
        var iconValue = $('#rmg-card-icon-value').val() || '';
        var iconChoice = $('#rmg-card-icon').val();
        if (iconChoice && iconChoice !== '__original_svg' && iconChoice !== '__uploaded_image') { iconType='fa'; iconValue=iconChoice; }
        var payload = {
            card_id:parseInt($('#rmg-card-id').val(),10)||0,
            name:$('#rmg-card-name').val(), badge:$('#rmg-card-badge').val(),
            category_id:parseInt($('#rmg-card-category').val(),10)||0,
            description:$('#rmg-card-description').val(), icon_type:iconType, icon_value:iconValue,
            primary_color:$('#rmg-card-color').val(), sort_order:parseInt($('#rmg-card-order').val(),10)||0,
            is_visible:$('#rmg-card-visible').is(':checked')?1:0,
            palette_auto:(state.currentCard && state.currentCard._rmgLegacyPalette && !state.currentCard._rmgLegacyPaletteChanged ? 0 : 1),
            palette_json:JSON.stringify(state.currentCard && state.currentCard._rmgLegacyPalette && !state.currentCard._rmgLegacyPaletteChanged ? state.currentCard._rmgOriginalPalette : collectCardPaletteOverrides()),
            requirements:readCardTextItems('requirements'), perks:readCardTextItems('perks'),
            design_json:JSON.stringify({icon_size:parseInt($('#rmg-card-icon-size').val(),10)||21})
        };
        if (!String(payload.name).trim() || !String(payload.icon_value).trim()) { toast('اسم البطاقة وأيقونتها مطلوبان.'); return; }
        request('save_card',{payload:JSON.stringify(payload)}).done(function(r){
            if (!r || !r.ok) { toast((r&&r.message)||'تعذر حفظ البطاقة.',true); return; }
            closeCardEditor(); toast(r.message || 'تم حفظ البطاقة.'); refreshData();
        }).fail(function(){toast('تعذر الاتصال بالخادم أثناء حفظ البطاقة.',true);});
    }
    function quickCreateCard() {
        var name = String($('#rmg-quick-name').val() || '').trim();
        if (!name) { toast('اكتب اسم البطاقة أولاً.',true); $('#rmg-quick-name').trigger('focus'); return; }
        request('save_card',{payload:JSON.stringify({
            card_id:0,name:name,badge:'',category_id:0,description:'',icon_type:'fa',icon_value:'fa-medal',
            primary_color:'#000000',sort_order:(sortedCards().length+1)*10,is_visible:0,palette_auto:1,design_json:JSON.stringify({icon_size:21}),
            palette_json:'{}',requirements:[],perks:[]
        })}).done(function(r){
            if (!r || !r.ok) { toast((r&&r.message)||'تعذر إنشاء البطاقة.',true); return; }
            $('#rmg-quick-name').val('');
            refreshData().done(function(){
                var created=(state.snapshot.cards||[]).find(function(x){return parseInt(x.card_id,10)===parseInt(r.card_id,10);});
                if (created) openCardEditor(created);
            });
            toast('تم إنشاء بطاقة مخفية. أكمل تفاصيلها من محرر البطاقة.');
        }).fail(function(){toast('تعذر الاتصال بالخادم.',true);});
    }
    function uploadCardIcon(file) {
        if (!file) return;
        if (file.size > 2*1024*1024) { toast('حجم الأيقونة يتجاوز 2 ميجابايت.',true); return; }
        var data=new FormData(); data.append('rmg_action','upload_icon'); data.append('icon_file',file);
        if (typeof window.utk !== 'undefined') data.append('token',window.utk);
        var input=$('#rmg-card-icon-upload'); input.prop('disabled',true);
        $.ajax({url:apiUrl,method:'POST',data:data,contentType:false,processData:false,dataType:'json'}).done(function(r){
            if (!r || !r.ok) { toast((r&&r.message)||'تعذر رفع الأيقونة.',true); return; }
            $('#rmg-card-icon-type').val(r.icon_type); $('#rmg-card-icon-value').val(r.icon_value);
            var select=$('#rmg-card-icon'); select.find('option[value="__uploaded_image"]').remove();
            select.prepend('<option value="__uploaded_image">الأيقونة المرفوعة</option>').val('__uploaded_image');
            $('#rmg-card-icon-preview').html('<img alt="" src="'+esc(r.url)+'">');
            toast(r.message||'تم رفع الأيقونة.'); updateCardMiniPreview();
        }).fail(function(){toast('فشل رفع الأيقونة. تحقق من إعدادات رفع الملفات في الخادم.',true);}).always(function(){input.prop('disabled',false);});
    }
    function saveCategory() {
        var payload = {
            category_id:parseInt($('#rmg-category-id').val(),10)||0,
            name:$('#rmg-category-name').val(), icon:$('#rmg-category-icon').val(),
            color:$('#rmg-category-color').val(), is_visible:$('#rmg-category-visible').is(':checked')?1:0,
            sort_order:parseInt($('#rmg-category-order').val(),10)||0
        };
        if (!String(payload.name).trim()) { toast('اسم التصنيف مطلوب.',true); return; }
        request('save_category',{payload:JSON.stringify(payload)}).done(function(r){
            if (!r || !r.ok) { toast((r&&r.message)||'تعذر حفظ التصنيف.',true); return; }
            closeCategoryEditor(); toast(r.message||'تم حفظ التصنيف.'); refreshData();
        }).fail(function(){toast('تعذر الاتصال بالخادم.',true);});
    }

    function hexRgb(hex) { var v=String(hex||'#64748b').replace('#',''); return [parseInt(v.substr(0,2),16)||0,parseInt(v.substr(2,2),16)||0,parseInt(v.substr(4,2),16)||0]; }
    function mix(hex,target,amount) { var a=hexRgb(hex),b=hexRgb(target); return '#'+a.map(function(v,i){return Math.round(v+(b[i]-v)*amount).toString(16).padStart(2,'0');}).join(''); }
    function rgba(hex,alpha) { var c=hexRgb(hex); return 'rgba('+c[0]+','+c[1]+','+c[2]+','+alpha+')'; }
    function autoPalette(color) {
        var c=color||'#000000',light=mix(c,'#ffffff',.43),dark=mix(c,'#000000',.24),border=mix(c,'#ffffff',.65),soft=mix(c,'#ffffff',.88),pale=mix(c,'#ffffff',.94);
        return {accent:c,accentLight:light,accentDark:dark,border:border,shadowSoft:rgba(c,.22),headerTint:rgba(c,.09),headerHover:rgba(c,.15),iconBg:'linear-gradient(145deg,'+pale+' 0%,'+soft+' 100%)',iconBorder:light,iconShadow:rgba(c,.30),iconShadowStrong:rgba(c,.43),iconColor:dark,badgeBg:soft,badgeText:dark,badgeBorder:light,badgeShadow:rgba(c,.20),chevronBg:pale,chevronBorder:border,panelBgStart:pale,panelBgEnd:soft,panelBorder:light,panelShadow:rgba(c,.24),sectionBorder:border,sectionShadow:rgba(c,.08),divider:border,itemBorder:soft,chipBorder:light,chipShadow:rgba(c,.14),sectionBg:rgba(c,.035),detailText:dark,sectionTitle:dark,sectionIconBg:soft,sectionIconColor:dark,reqBg:pale,reqText:dark,reqBullet:c,perkBg:pale,perkText:dark,perkDot:c};
    }
    function cssRankVars(p) {
        var m={'--rmg-accent':'accent','--rmg-accent-light':'accentLight','--rmg-accent-dark':'accentDark','--rmg-rank-border':'border','--rmg-shadow-soft':'shadowSoft','--rmg-header-tint':'headerTint','--rmg-header-hover':'headerHover','--rmg-icon-bg':'iconBg','--rmg-icon-border':'iconBorder','--rmg-icon-shadow':'iconShadow','--rmg-icon-shadow-strong':'iconShadowStrong','--rmg-icon-color':'iconColor','--rmg-badge-bg':'badgeBg','--rmg-badge-text':'badgeText','--rmg-badge-border':'badgeBorder','--rmg-badge-shadow':'badgeShadow','--rmg-chevron-bg':'chevronBg','--rmg-chevron-border':'chevronBorder','--rmg-panel-bg-start':'panelBgStart','--rmg-panel-bg-end':'panelBgEnd','--rmg-panel-border':'panelBorder','--rmg-panel-shadow':'panelShadow','--rmg-section-border':'sectionBorder','--rmg-section-shadow':'sectionShadow','--rmg-divider':'divider','--rmg-item-border':'itemBorder','--rmg-chip-border':'chipBorder','--rmg-chip-shadow':'chipShadow','--rmg-section-bg':'sectionBg','--rmg-detail-color':'detailText','--rmg-section-title-color':'sectionTitle','--rmg-section-icon-bg':'sectionIconBg','--rmg-section-icon-color':'sectionIconColor','--rmg-req-bg':'reqBg','--rmg-req-color':'reqText','--rmg-req-bullet':'reqBullet','--rmg-perk-bg':'perkBg','--rmg-perk-color':'perkText','--rmg-perk-dot':'perkDot'};
        return Object.keys(m).map(function(k){return k+':'+String(p[m[k]]).replace(/[;{}]/g,'')+';';}).join('');
    }
    function cssDesignVars() {
        var s=state.snapshot.settings||{},d=s.design||{},p=s.page||{},m=s.motion||{};
        var map={
            '--rmg-page-bg':p.background,'--rmg-surface':p.surface,'--rmg-text':p.text,'--rmg-muted':p.muted,
            '--rmg-max-width':(p.max_width||780)+'px','--rmg-page-top':(d.page_pad_top||20)+'px','--rmg-page-x':(d.page_pad_x||14)+'px','--rmg-page-bottom':(d.page_pad_bottom||48)+'px',
            '--rmg-header-gap':(d.page_header_gap||18)+'px','--rmg-title-size':(d.title_size||32)+'px','--rmg-subtitle-size':(d.subtitle_size||14)+'px',
            '--rmg-controls-gap':(d.controls_gap||10)+'px','--rmg-controls-radius':(d.controls_radius||12)+'px','--rmg-controls-padding':(d.controls_padding||8)+'px','--rmg-filter-gap':(d.filter_gap||6)+'px','--rmg-filter-active-bg':(s.filters||{}).active_background||'#0f172a','--rmg-filter-active-text':(s.filters||{}).active_text||'#ffffff','--rmg-filter-text':(s.filters||{}).text||'#475569',
            '--rmg-button-radius':(d.button_radius||8)+'px','--rmg-button-font':(d.button_font_size||12)+'px','--rmg-button-py':(d.button_pad_y||6)+'px','--rmg-button-px':(d.button_pad_x||12)+'px','--rmg-button-height':(d.button_height||36)+'px',
            '--rmg-card-gap':(d.card_gap||10)+'px','--rmg-card-radius':(d.card_radius||14)+'px','--rmg-card-border':(d.card_border_width||1)+'px','--rmg-card-min-height':(d.card_min_height||58)+'px',
            '--rmg-header-py':(d.header_pad_y||9)+'px','--rmg-header-px':(d.header_pad_x||14)+'px','--rmg-header-gap-inner':(d.header_gap||10)+'px',
            '--rmg-icon-box':(d.icon_box_size||40)+'px','--rmg-icon-radius':(d.icon_radius||10)+'px','--rmg-icon-size':(d.icon_size||21)+'px','--rmg-title-font':(d.title_font_size||17)+'px',
            '--rmg-badge-font':(d.badge_font_size||11)+'px','--rmg-badge-py':(d.badge_pad_y||2)+'px','--rmg-badge-px':(d.badge_pad_x||8)+'px','--rmg-badge-radius':(d.badge_radius||7)+'px',
            '--rmg-chevron-size':(d.chevron_size||32)+'px','--rmg-chevron-radius':(d.chevron_radius||9)+'px','--rmg-chevron-icon':(d.chevron_icon_size||16)+'px',
            '--rmg-body-margin':(d.body_margin||12)+'px','--rmg-body-padding':(d.body_padding||14)+'px','--rmg-body-radius':(d.body_radius||12)+'px','--rmg-section-gap':(d.section_gap||12)+'px','--rmg-side-bar-width':(d.side_bar_width||5)+'px','--rmg-header-radius':(d.header_radius||0)+'px','--rmg-icon-border-width':(d.icon_border_width||1)+'px',
            '--rmg-section-radius':(d.section_radius||10)+'px','--rmg-section-py':(d.section_pad_y||10)+'px','--rmg-section-px':(d.section_pad_x||12)+'px','--rmg-section-title':(d.section_title_size||13)+'px','--rmg-detail-text':(d.detail_text_size||13)+'px','--rmg-detail-line':(d.detail_line_height||1.65),
            '--rmg-req-gap':(d.requirement_gap||6)+'px','--rmg-req-py':(d.requirement_pad_y||6)+'px','--rmg-req-px':(d.requirement_pad_x||9)+'px','--rmg-req-radius':(d.requirement_radius||8)+'px','--rmg-req-text':(d.requirement_text_size||12)+'px',
            '--rmg-perk-gap':(d.perk_gap||7)+'px','--rmg-perk-py':(d.perk_pad_y||5)+'px','--rmg-perk-px':(d.perk_pad_x||10)+'px','--rmg-perk-radius':(d.perk_radius||8)+'px','--rmg-perk-text':(d.perk_text_size||12)+'px','--rmg-empty-pad':(d.empty_padding||28)+'px','--rmg-mobile-page-top':((s.responsive||{}).mobile||{}).page_pad_top+'px','--rmg-mobile-page-x':((s.responsive||{}).mobile||{}).page_pad_x+'px','--rmg-mobile-page-bottom':((s.responsive||{}).mobile||{}).page_pad_bottom+'px','--rmg-mobile-title-size':((s.responsive||{}).mobile||{}).title_size+'px','--rmg-mobile-subtitle-size':((s.responsive||{}).mobile||{}).subtitle_size+'px','--rmg-mobile-card-gap':((s.responsive||{}).mobile||{}).card_gap+'px','--rmg-mobile-card-min-height':((s.responsive||{}).mobile||{}).card_min_height+'px','--rmg-mobile-icon-box':((s.responsive||{}).mobile||{}).icon_box_size+'px','--rmg-mobile-icon-size':((s.responsive||{}).mobile||{}).icon_size+'px','--rmg-mobile-title-font':((s.responsive||{}).mobile||{}).title_font_size+'px','--rmg-mobile-chevron-size':((s.responsive||{}).mobile||{}).chevron_size+'px','--rmg-mobile-body-padding':((s.responsive||{}).mobile||{}).body_padding+'px','--rmg-tablet-page-top':((s.responsive||{}).tablet||{}).page_pad_top+'px','--rmg-tablet-page-x':((s.responsive||{}).tablet||{}).page_pad_x+'px','--rmg-tablet-page-bottom':((s.responsive||{}).tablet||{}).page_pad_bottom+'px','--rmg-tablet-title-size':((s.responsive||{}).tablet||{}).title_size+'px','--rmg-tablet-subtitle-size':((s.responsive||{}).tablet||{}).subtitle_size+'px','--rmg-tablet-card-gap':((s.responsive||{}).tablet||{}).card_gap+'px','--rmg-tablet-card-min-height':((s.responsive||{}).tablet||{}).card_min_height+'px','--rmg-tablet-icon-box':((s.responsive||{}).tablet||{}).icon_box_size+'px','--rmg-tablet-icon-size':((s.responsive||{}).tablet||{}).icon_size+'px',
            '--rmg-open-ms':(m.enabled?(m.open_ms||280):0)+'ms','--rmg-close-ms':(m.enabled?(m.close_ms||240):0)+'ms','--rmg-animation-ms':(m.enabled?220:0)+'ms','--rmg-hover-scale':m.hover_scale||1.04,'--rmg-font':'inherit'
        };
        var responsive=s.responsive||{}, mobile=responsive.mobile||{}, tablet=responsive.tablet||{};
        if(state.previewMode==='mobile'){
            map['--rmg-page-top']=(mobile.page_pad_top||18)+'px';map['--rmg-page-x']=(mobile.page_pad_x||10)+'px';map['--rmg-page-bottom']=(mobile.page_pad_bottom||32)+'px';
            map['--rmg-title-size']=(mobile.title_size||25)+'px';map['--rmg-subtitle-size']=(mobile.subtitle_size||12)+'px';map['--rmg-card-gap']=(mobile.card_gap||8)+'px';
            map['--rmg-card-min-height']=(mobile.card_min_height||54)+'px';map['--rmg-header-py']=(mobile.header_pad_y||7)+'px';map['--rmg-header-px']=(mobile.header_pad_x||10)+'px';
            map['--rmg-header-gap-inner']=(mobile.header_gap||8)+'px';map['--rmg-icon-box']=(mobile.icon_box_size||36)+'px';map['--rmg-icon-size']=(mobile.icon_size||19)+'px';
            map['--rmg-title-font']=(mobile.title_font_size||15)+'px';map['--rmg-badge-font']=(mobile.badge_font_size||10)+'px';map['--rmg-chevron-size']=(mobile.chevron_size||30)+'px';
            map['--rmg-body-margin']=(mobile.body_margin||8)+'px';map['--rmg-body-padding']=(mobile.body_padding||10)+'px';map['--rmg-section-py']=(mobile.section_pad_y||9)+'px';
            map['--rmg-section-px']=(mobile.section_pad_x||10)+'px';map['--rmg-detail-text']=(mobile.detail_text_size||12)+'px';
        } else if(state.previewMode==='tablet'){
            map['--rmg-page-top']=(tablet.page_pad_top||24)+'px';map['--rmg-page-x']=(tablet.page_pad_x||16)+'px';map['--rmg-page-bottom']=(tablet.page_pad_bottom||40)+'px';
            map['--rmg-title-size']=(tablet.title_size||29)+'px';map['--rmg-subtitle-size']=(tablet.subtitle_size||13)+'px';map['--rmg-card-gap']=(tablet.card_gap||9)+'px';
            map['--rmg-card-min-height']=(tablet.card_min_height||56)+'px';map['--rmg-icon-box']=(tablet.icon_box_size||38)+'px';map['--rmg-icon-size']=(tablet.icon_size||20)+'px';
        }
        return Object.keys(map).map(function(k){return k+':'+String(map[k]).replace(/[;{}]/g,'')+';';}).join('');
    }
    function renderPreview() {
        var zone=document.getElementById('rmg-live-preview');
        if (!zone) return;
        var sourceCard = null;
        if (state.previewCardId) sourceCard=(state.snapshot.cards||[]).find(function(item){return parseInt(item.card_id,10)===parseInt(state.previewCardId,10);});
        if (!sourceCard) sourceCard=(state.snapshot.cards||[]).find(function(item){return parseInt(item.is_visible,10)===1;}) || (state.snapshot.cards||[])[0];
        if (!sourceCard) { zone.innerHTML='<div class="rmg-empty-state" style="display:block">أضف بطاقة لمعاينة التصميم.</div>'; return; }
        var settings=state.snapshot.settings||{}, labels=settings.labels||{}, flags=settings.sections||{};
        var palette=cardPalette(sourceCard), design={}; try{design=JSON.parse(sourceCard.design_json||'{}');}catch(e){}
        var iconSize=Math.max(8,Math.min(56,parseInt(design.icon_size,10)||21));
        var icon=cardIconMarkup(sourceCard,false);
        var badge=String(sourceCard.badge||'').trim() ? '<span class="rmg-title-badge">'+esc(sourceCard.badge)+'</span>' : '';
        var sectionHtml='';
        if (flags.description !== 0 && String(sourceCard.description||'').trim()) sectionHtml+='<section class="rmg-detail-section"><div class="rmg-section-header"><span class="rmg-section-icon"><i class="fa fa-circle-info"></i></span><h2 class="rmg-section-title">'+esc(labels.description||'الوصف ووظيفة الرتبة')+'</h2></div><p class="rmg-detail-text">'+esc(sourceCard.description)+'</p></section>';
        var requirements=(sourceCard.requirements||[]).filter(function(x){return String(x||'').trim();});
        if (flags.requirements !== 0 && requirements.length) sectionHtml+='<section class="rmg-detail-section"><div class="rmg-section-header"><span class="rmg-section-icon"><i class="fa fa-list-check"></i></span><h2 class="rmg-section-title">'+esc(labels.requirements||'متطلبات الحصول على الرتبة')+'</h2></div><ul class="rmg-requirements">'+requirements.map(function(x){return '<li class="rmg-requirement"><span class="rmg-req-bullet"></span><span>'+esc(x)+'</span></li>';}).join('')+'</ul></section>';
        var perks=(sourceCard.perks||[]).filter(function(x){return String(x||'').trim();});
        if (flags.perks !== 0 && perks.length) sectionHtml+='<section class="rmg-detail-section"><div class="rmg-section-header"><span class="rmg-section-icon"><i class="fa fa-star"></i></span><h2 class="rmg-section-title">'+esc(labels.perks||'أبرز المميزات')+'</h2></div><div class="rmg-perks">'+perks.map(function(x){return '<span class="rmg-perk"><span class="rmg-perk-dot"></span><span>'+esc(x)+'</span></span>';}).join('')+'</div></section>';
        var hasDetails=sectionHtml!=='';
        var chevron=hasDetails?'<span class="rmg-chevron"><i class="fa fa-chevron-down"></i></span>':'';
        var header=hasDetails?'<button type="button" class="rmg-rank-header"><span class="rmg-header-start"><span class="rmg-icon-box">'+icon+'</span><span class="rmg-title-group"><span class="rmg-rank-name">'+esc(sourceCard.name)+'</span>'+badge+'</span></span>'+chevron+'</button>':'<div class="rmg-rank-header"><span class="rmg-header-start"><span class="rmg-icon-box">'+icon+'</span><span class="rmg-title-group"><span class="rmg-rank-name">'+esc(sourceCard.name)+'</span>'+badge+'</span></span></div>';
        var body=(hasDetails && state.previewOpen)?'<div class="rmg-collapse" style="grid-template-rows:1fr"><div class="rmg-collapse-inner"><div class="rmg-body-panel" style="opacity:1;transform:none">'+sectionHtml+'</div></div></div>':'';
        var cardHtml='<article class="rmg-rank-card '+((hasDetails && state.previewOpen)?'is-open':'')+'" style="'+cssRankVars(palette)+';--rmg-icon-size:'+iconSize+'px"><span class="rmg-side-bar"></span>'+header+body+'</article>';
        var title=esc((settings.page||{}).title||'نظام رتب الأعضاء');
        var subtitle=esc((settings.page||{}).subtitle||'');
        var sticky=(settings.page||{}).sticky_header ? '1':'0';
        var categoryButtons='<button class="rmg-filter-btn is-active">'+esc(labels.all||'الكل')+' ('+(state.snapshot.cards||[]).filter(function(x){return parseInt(x.is_visible,10)===1;}).length+')</button>';
        (state.snapshot.categories||[]).filter(function(x){return parseInt(x.is_visible,10)===1;}).forEach(function(cat){categoryButtons+='<button class="rmg-filter-btn"><i class="fa '+esc(cat.icon)+'"></i> '+esc(cat.name)+'</button>';});
        zone.innerHTML='<main class="rmg-page" dir="rtl" data-rmg-sticky="'+sticky+'" style="'+cssDesignVars()+'"><div class="rmg-container"><div class="rmg-sticky-shell"><header class="rmg-page-header"><h1 class="rmg-page-title">'+title+'</h1><p class="rmg-page-subtitle">'+subtitle+'</p></header><section class="rmg-controls"><div class="rmg-filter-tabs">'+categoryButtons+'</div><button class="rmg-toggle-all">'+esc(labels.open_all||'فتح الكل')+'</button></section></div><section class="rmg-ranks-list">'+cardHtml+'</section></div></main>';
        zone.classList.remove('desktop-preview','tablet-preview','mobile-preview');
        zone.classList.add(state.previewMode==='mobile'?'mobile-preview':(state.previewMode==='tablet'?'tablet-preview':'desktop-preview'));
    }

    function moveCard(id, delta) {
        var cards=sortedCards(); var index=cards.findIndex(function(r){return parseInt(r.card_id,10)===id;});
        if(index<0) return; var other=index+delta; if(other<0||other>=cards.length) return;
        var temp=cards[index]; cards[index]=cards[other]; cards[other]=temp;
        cards.forEach(function(r,i){r.sort_order=(i+1)*10;});
        state.snapshot.cards=cards; renderCards(); renderStats();
        request('sort_cards',{ids:JSON.stringify(cards.map(function(r){return r.card_id;}))}).done(function(r){if(!r||!r.ok)toast((r&&r.message)||'تعذر حفظ الترتيب.',true);else toast(r.message||'تم حفظ الترتيب.');});
    }

    var rmgDrag = {timer:null, active:false, tile:null, container:null, pointerId:null};
    function finishCardDrag() {
        if (rmgDrag.timer) window.clearTimeout(rmgDrag.timer);
        if (rmgDrag.tile) rmgDrag.tile.classList.remove('is-dragging');
        var container=rmgDrag.container, active=rmgDrag.active;
        rmgDrag={timer:null,active:false,tile:null,container:null,pointerId:null};
        if (!active || !container) return;
        var ids=Array.prototype.map.call(container.querySelectorAll('[data-rmg-card-tile]'),function(el){return parseInt(el.getAttribute('data-rmg-card-tile'),10)||0;}).filter(Boolean);
        if (ids.length) {
            request('sort_cards',{ids:JSON.stringify(ids)}).done(function(r){
                if(!r||!r.ok){toast((r&&r.message)||'تعذر حفظ ترتيب البطاقات.',true);refreshData();return;}
                var index={};ids.forEach(function(id,i){index[id]=i+1;});
                (state.snapshot.cards||[]).forEach(function(card){if(index[parseInt(card.card_id,10)])card.sort_order=index[parseInt(card.card_id,10)]*10;});
                renderCards(); toast('تم حفظ ترتيب البطاقات بالسحب.');
            }).fail(function(){toast('تعذر حفظ ترتيب البطاقات.',true);refreshData();});
        }
    }
    document.addEventListener('pointerdown',function(event){
        var handle=event.target.closest ? event.target.closest('[data-rmg-drag-handle]') : null;
        if(!handle) return;
        var tile=handle.closest('[data-rmg-card-tile]'), container=tile && tile.parentElement;
        if(!tile||!container) return;
        rmgDrag.tile=tile; rmgDrag.container=container; rmgDrag.pointerId=event.pointerId;
        rmgDrag.timer=window.setTimeout(function(){rmgDrag.active=true;tile.classList.add('is-dragging');},360);
    },{passive:true});
    document.addEventListener('pointermove',function(event){
        if(!rmgDrag.active||!rmgDrag.container) return;
        var under=document.elementFromPoint(event.clientX,event.clientY);
        var target=under && under.closest ? under.closest('[data-rmg-card-tile]') : null;
        if(!target||target===rmgDrag.tile||target.parentElement!==rmgDrag.container) return;
        var rect=target.getBoundingClientRect();
        var after=event.clientY > rect.top + rect.height/2;
        if(after) { if(target.nextElementSibling!==rmgDrag.tile) rmgDrag.container.insertBefore(rmgDrag.tile,target.nextElementSibling); }
        else if(target!==rmgDrag.tile.nextElementSibling) rmgDrag.container.insertBefore(rmgDrag.tile,target);
    },{passive:true});
    document.addEventListener('pointerup',finishCardDrag,{passive:true});
    document.addEventListener('pointercancel',finishCardDrag,{passive:true});

    $(document).on('click.rmgAdmin','[data-rmg-tab]',function(){ activateTab($(this).attr('data-rmg-tab')); });
    $(document).on('click.rmgAdmin','[data-rmg-tab-link]',function(){ activateTab($(this).attr('data-rmg-tab-link')); });
    $(document).on('input.rmgAdmin change.rmgAdmin','[data-rmg-setting]',function(){
        var path=$(this).attr('data-rmg-setting'), value;
        if($(this).is(':checkbox')) value=$(this).is(':checked')?1:0;
        else if($(this).attr('type')==='number') value=parseFloat($(this).val());
        else value=$(this).val();
        setPath(state.snapshot.settings,path,value);
        renderPreview();
    });
    $(document).on('click.rmgAdmin','[data-rmg-open-rank]',function(){openCardEditor(null);});
    $(document).on('click.rmgAdmin','[data-rmg-editor-close],[data-rmg-editor-cancel]',closeCardEditor);
    $(document).on('click.rmgAdmin','[data-rmg-card-save]',saveCard);
    $(document).on('input.rmgAdmin change.rmgAdmin','#rmg-card-name,#rmg-card-badge,#rmg-card-color,#rmg-card-icon,#rmg-card-icon-size',function(){
        if ($(this).is('#rmg-card-color')) { if (state.currentCard && state.currentCard._rmgLegacyPalette) state.currentCard._rmgLegacyPaletteChanged = true; var generated=autoPalette($(this).val()); $('[data-rmg-palette-enable]').each(function(){var key=$(this).attr('data-rmg-palette-enable');if(!this.checked)$('[data-rmg-palette-color="'+key+'"]').val(cssColorToHex(generated[key],$('#rmg-card-color').val()));}); }
        if ($(this).is('#rmg-card-icon')) {
            var choice=$(this).val();
            if (choice && choice !== '__original_svg' && choice !== '__uploaded_image') {
                $('#rmg-card-icon-type').val('fa'); $('#rmg-card-icon-value').val(choice);
                $('#rmg-card-icon-preview').html('<i class="fa '+esc(choice)+'"></i>');
            } else if (choice === '__original_svg' && state.currentCard) {
                $('#rmg-card-icon-type').val('svg'); $('#rmg-card-icon-value').val(state.currentCard.icon_value);
                $('#rmg-card-icon-preview').html(safeSvgPreview(state.currentCard.icon_value));
            }
        }
        updateCardMiniPreview();
    });
    $(document).on('change.rmgAdmin','#rmg-card-icon-upload',function(){ uploadCardIcon(this.files && this.files[0]); });
    $(document).on('change.rmgAdmin','[data-rmg-palette-enable]',function(){
        var key=$(this).attr('data-rmg-palette-enable');
        if (state.currentCard && state.currentCard._rmgLegacyPalette) state.currentCard._rmgLegacyPaletteChanged = true;
        $('[data-rmg-palette-color="'+key+'"]').prop('disabled',!this.checked);
        updateCardMiniPreview();
    });
    $(document).on('input.rmgAdmin change.rmgAdmin','[data-rmg-palette-color]',function(){
        if (state.currentCard && state.currentCard._rmgLegacyPalette) state.currentCard._rmgLegacyPaletteChanged = true;
        updateCardMiniPreview();
    });
    $(document).on('input.rmgAdmin change.rmgAdmin','#rmg-card-description,[data-rmg-text-value]',updateCardMiniPreview);
    $(document).on('click.rmgAdmin','[data-rmg-item-add]',function(){ mutateCardTextItems($(this).attr('data-rmg-item-add'),'add',-1); });
    $(document).on('click.rmgAdmin','[data-rmg-item-act]',function(){
        mutateCardTextItems($(this).attr('data-kind'),$(this).attr('data-rmg-item-act'),$(this).attr('data-index'));
    });
    $(document).on('click.rmgAdmin','[data-rmg-quick-create]',quickCreateCard);
    $(document).on('click.rmgAdmin','[data-rmg-refresh-menu-targets]',function(){
        refreshNativeMenuTargetSelects();
        toast('تم تحديث عناصر القائمة المكتشفة.');
    });
    $(document).on('click.rmgAdmin','[data-rmg-card-act]',function(){
        var act=$(this).attr('data-rmg-card-act'), id=parseInt($(this).attr('data-id'),10)||0;
        var card=(state.snapshot.cards||[]).find(function(r){return parseInt(r.card_id,10)===id;}); if(!card)return;
        if(act==='edit'){openCardEditor(card);return;}
        if(act==='preview'){state.previewCardId=id;state.previewOpen=false;activateTab('preview');return;}
        if(act==='up'){moveCard(id,-1);return;}
        if(act==='down'){moveCard(id,1);return;}
        if(act==='delete'){if(!window.confirm('هل تريد حذف بطاقة '+card.name+' من دليل الرتب؟'))return;request('delete_card',{card_id:id}).done(function(r){toast((r&&r.message)||'تم الحذف.',!(r&&r.ok));if(r&&r.ok)refreshData();});return;}
        if(act==='copy'){request('copy_card',{card_id:id}).done(function(r){toast((r&&r.message)||'تم النسخ.',!(r&&r.ok));if(r&&r.ok)refreshData();});return;}
        if(act==='toggle'){request('toggle_card',{card_id:id,visible:parseInt(card.is_visible,10)?0:1}).done(function(r){toast((r&&r.message)||'تم التحديث.',!(r&&r.ok));if(r&&r.ok)refreshData();});return;}
        if(act==='reset'){if(!window.confirm('استعادة الألوان التلقائية لهذه الرتبة؟'))return;request('reset_card_design',{card_id:id}).done(function(r){toast((r&&r.message)||'تمت الاستعادة.',!(r&&r.ok));if(r&&r.ok)refreshData();});}
    });
    $(document).on('click.rmgAdmin','[data-rmg-add-category]',function(){openCategoryEditor(null);});
    $(document).on('click.rmgAdmin','[data-rmg-category-close],[data-rmg-category-cancel]',closeCategoryEditor);
    $(document).on('click.rmgAdmin','[data-rmg-category-save]',saveCategory);
    $(document).on('click.rmgAdmin','[data-rmg-cat-act]',function(){
        var act=$(this).attr('data-rmg-cat-act'), id=parseInt($(this).attr('data-id'),10)||0;
        var cat=(state.snapshot.categories||[]).find(function(c){return parseInt(c.category_id,10)===id;}); if(!cat)return;
        if(act==='edit'){openCategoryEditor(cat);return;}
        if(act==='up' || act==='down'){
            var cats=(state.snapshot.categories||[]).slice().sort(function(a,b){return (parseInt(a.sort_order,10)||0)-(parseInt(b.sort_order,10)||0);});
            var at=cats.findIndex(function(x){return parseInt(x.category_id,10)===id;}), next=at+(act==='up'?-1:1);
            if(at<0 || next<0 || next>=cats.length)return; var swap=cats[at];cats[at]=cats[next];cats[next]=swap;
            var ids=cats.map(function(x,i){x.sort_order=(i+1)*10;return x.category_id;});state.snapshot.categories=cats;renderCategories();
            request('sort_categories',{ids:JSON.stringify(ids)}).done(function(r){toast((r&&r.message)||'تم تحديث ترتيب التصنيفات.',!(r&&r.ok));if(!r||!r.ok)refreshData();});return;
        }
        if(act==='toggle'){cat.is_visible=parseInt(cat.is_visible,10)?0:1;request('save_category',{payload:JSON.stringify({category_id:cat.category_id,name:cat.name,icon:cat.icon,color:cat.color,is_visible:cat.is_visible,sort_order:cat.sort_order})}).done(function(r){toast((r&&r.message)||'تم التحديث.',!(r&&r.ok));if(r&&r.ok)refreshData();});return;}
        if(act==='delete'){if(!window.confirm('حذف التصنيف؟ ستبقى الرتب ولكن دون تصنيف.'))return;request('delete_category',{category_id:id}).done(function(r){toast((r&&r.message)||'تم الحذف.',!(r&&r.ok));if(r&&r.ok)refreshData();});}
    });
    $(document).on('click.rmgAdmin','[data-rmg-save-settings]',function(){saveSettings(false);});
    $(document).on('click.rmgAdmin','[data-rmg-publish]',function(){
        var btn=$(this); if(btn.data('busy'))return; btn.data('busy',1).prop('disabled',true);
        saveSettings(true).done(function(saveResult){
            if(!saveResult || !saveResult.ok){toast((saveResult&&saveResult.message)||'تعذر حفظ المسودة قبل النشر.',true);return;}
            request('publish').done(function(r){toast((r&&r.message)||'تم النشر.',!(r&&r.ok));if(r&&r.ok)refreshData();}).fail(function(){toast('تعذر الاتصال أثناء النشر.',true);});
        }).fail(function(){toast('تعذر حفظ الإعدادات قبل النشر.',true);}).always(function(){btn.data('busy',0).prop('disabled',false);});
    });
    $(document).on('click.rmgAdmin','[data-rmg-reset-design]',function(){if(!window.confirm('استعادة التصميم الافتراضي؟ لن يتم حذف الرتب أو محتواها.'))return;request('reset_design').done(function(r){toast((r&&r.message)||'تمت الاستعادة.',!(r&&r.ok));if(r&&r.ok)refreshData();});});
    $(document).on('click.rmgAdmin','[data-rmg-cancel]',function(){if(window.confirm('إلغاء التعديلات غير المحفوظة وإعادة تحميل المسودة المحفوظة؟'))refreshData();});
    $(document).on('click.rmgAdmin','[data-rmg-preview-mode]',function(){state.previewMode=$(this).attr('data-rmg-preview-mode');renderPreview();});
    $(document).on('click.rmgAdmin','[data-rmg-preview-open]',function(){state.previewOpen=!state.previewOpen;renderPreview();});
    $(document).on('keydown.rmgAdmin',function(e){if(e.key==='Escape'){closeCardEditor();closeCategoryEditor();}});

    function addStyles() {
        if (!document.getElementById('rmg-admin-css')) { var l=document.createElement('link');l.id='rmg-admin-css';l.rel='stylesheet';l.href='addons/member_rank_guide/files/admin.css?v=7';document.head.appendChild(l); }
        if (!document.getElementById('rmg-fonts-style-link')) { var f=document.createElement('link');f.id='rmg-fonts-style-link';f.rel='stylesheet';f.href='addons/member_rank_guide/files/rmg-fonts.css?v=4';document.head.appendChild(f); }
        if (!document.getElementById('rmg-guide-css')) { var g=document.createElement('link');g.id='rmg-guide-css';g.rel='stylesheet';g.href='addons/member_rank_guide/files/guide.css?v=9';document.head.appendChild(g); }
        
    }
    addStyles();
    renderAll();
    watchNativeMenuTargets();
})(window, document, window.jQuery);
