(function (window, document, $) {
    'use strict';
    if (!$ || window.rmgVerificationAdminBooted) return;
    window.rmgVerificationAdminBooted = true;
    var boot = window.RMG_ADMIN_BOOT || {};
    var settings = (typeof window.RMG_ADMIN_GET_SETTINGS === 'function') ? window.RMG_ADMIN_GET_SETTINGS() : (boot.snapshot && boot.snapshot.settings ? boot.snapshot.settings : {});
    var api = boot.api || 'addons/member_rank_guide/system/action.php';
    var fields = document.querySelectorAll('[data-vp-field]');
    if (!document.getElementById('rmg-verification-admin-preview-css')) {
        var previewCss = document.createElement('link');
        previewCss.id = 'rmg-verification-admin-preview-css';
        previewCss.rel = 'stylesheet';
        previewCss.href = 'addons/member_rank_guide/files/verification.css?v=5';
        document.head.appendChild(previewCss);
    }

    function getPath(obj, path) {
        return path.split('.').reduce(function (node, key) {
            return node !== undefined && node !== null ? node[key] : undefined;
        }, obj);
    }
    function setPath(obj, path, value) {
        var parts = path.split('.'), node = obj;
        for (var i = 0; i < parts.length - 1; i++) {
            if (node[parts[i]] === undefined || node[parts[i]] === null) node[parts[i]] = {};
            node = node[parts[i]];
        }
        node[parts[parts.length - 1]] = value;
    }
    function assetUrl(name) {
        if (!name) return '';
        return 'addons/member_rank_guide/files/verification-asset.php?f=' + encodeURIComponent(name) + '&draft=1';
    }
    function makeImage(name, size, className) {
        if (!name) return null;
        var img = document.createElement('img');
        img.src = assetUrl(name); img.alt = ''; img.draggable = false; img.className = className || '';
        img.style.width = Math.max(8, Number(size) || 24) + 'px';
        img.style.height = Math.max(8, Number(size) || 24) + 'px';
        img.style.objectFit = 'contain'; img.style.pointerEvents = 'none';
        return img;
    }
    function mergeObject(target, source) {
        Object.keys(source || {}).forEach(function(key){
            if (source[key] && typeof source[key] === 'object' && !Array.isArray(source[key])) {
                if (!target[key] || typeof target[key] !== 'object') target[key] = {};
                mergeObject(target[key], source[key]);
            } else target[key] = source[key];
        });
        return target;
    }
    function loadFields() {
        Array.prototype.forEach.call(fields, function (el) {
            var value = getPath(settings, el.getAttribute('data-vp-field'));
            if (el.type === 'checkbox') el.checked = !!Number(value);
            else if (value !== undefined && value !== null) el.value = value;
        });
    }
    function readField(el) {
        var path = el.getAttribute('data-vp-field');
        if (!path) return;
        var value;
        if (el.type === 'checkbox') value = el.checked ? 1 : 0;
        else if (el.type === 'number' || el.type === 'range') value = el.value === '' ? 0 : Number(el.value);
        else value = el.value;
        setPath(settings, path, value);
        if (path === 'verification_menu.position' && value !== 'start') {
            setPath(settings, 'verification_menu.pin_top', 0);
            var pin = document.querySelector('[data-vp-field="verification_menu.pin_top"]');
            if (pin) pin.checked = false;
        }
        if (path === 'verification_menu.pin_top' && value) {
            setPath(settings, 'verification_menu.position', 'start');
            var position = document.querySelector('[data-vp-field="verification_menu.position"]');
            if (position) position.value = 'start';
        }
    }
    function toast(message, isError) {
        var node = document.getElementById('rmg-admin-toast');
        if (node) {
            node.textContent = message;
            node.style.background = isError ? '#991b1b' : '#0f172a';
            node.classList.add('is-visible');
            window.clearTimeout(toast.timer);
            toast.timer = window.setTimeout(function () { node.classList.remove('is-visible'); }, 3000);
        }
        var fn = isError ? window.callError : window.callSuccess;
        if (typeof fn === 'function') fn(message);
    }
    Array.prototype.forEach.call(fields, function (el) {
        el.addEventListener('input', function () { readField(el); updatePreview(); });
        el.addEventListener('change', function () { readField(el); updatePreview(); });
    });

    function iconPath(name) {
        var icons = {
            crown: '<path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/>',
            calendar: '<path d="M6.75 2.25A.75.75 0 017.5 3v1.5h9V3A.75.75 0 0118 3v1.5h.75a3 3 0 013 3v11.25a3 3 0 01-3 3H5.25a3 3 0 01-3-3V7.5a3 3 0 013-3H6V3a.75.75 0 01.75-.75zm13.5 9a1.5 1.5 0 00-1.5-1.5H5.25a1.5 1.5 0 00-1.5 1.5v7.5a1.5 1.5 0 001.5 1.5h13.5a1.5 1.5 0 001.5-1.5v-7.5z"/><path d="M15.53 12.97a.75.75 0 010 1.06l-4.25 4.25a.75.75 0 01-1.06 0l-1.75-1.75a.75.75 0 111.06-1.06l1.22 1.22 3.72-3.72a.75.75 0 011.06 0z"/>',
            star: '<path d="m12 2 2.9 6.2 6.8.8-5 4.7 1.3 6.7-6-3.4-6 3.4 1.3-6.7-5-4.7 6.8-.8L12 2z"/>',
            shield: '<path d="M12 2 4 5v6c0 5.1 3.4 9.2 8 11 4.6-1.8 8-5.9 8-11V5l-8-3zm-1.1 13.8-3.2-3.2 1.4-1.4 1.8 1.8 4-4 1.4 1.4-5.4 5.4z"/>',
            user: '<path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5z"/>',
            check: '<path d="M35.5 51.5L44.8 60.8L65.5 40.1" stroke="white" stroke-width="7.8" stroke-linecap="round" stroke-linejoin="round"/>',
            badgeStar: '<path d="m50 28 6.8 14 15.5 2.2-11.2 10.9 2.6 15.4L50 63.2l-13.7 7.3 2.6-15.4-11.2-10.9L43.2 42z" fill="white"/>',
            badgeShield: '<path d="M50 27 72 35v16c0 14-9 24-22 30-13-6-22-16-22-30V35l22-8zm-4 39 20-20-5-5-15 15-8-8-5 5 13 13z" fill="white"/>',
            badgeCrown: '<path d="m27 64-5-28 17 14 11-22 11 22 17-14-5 28H27zm3 7h40v5H30z" fill="white"/>'
        };
        return icons[name] || icons.star;
    }
    function perkIconPath(name) {
        var icons = {
            check: '<path d="M5 13l4 4L19 7" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>',
            star: '<path d="m12 2 2.9 6.2 6.8.8-5 4.7 1.3 6.7-6-3.4-6 3.4 1.3-6.7-5-4.7 6.8-.8L12 2z"/>',
            shield: '<path d="M12 2 4 5v6c0 5.1 3.4 9.2 8 11 4.6-1.8 8-5.9 8-11V5l-8-3zm-1.1 13.8-3.2-3.2 1.4-1.4 1.8 1.8 4-4 1.4 1.4-5.4 5.4z"/>',
            crown: '<path d="M5 16 3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/>',
            calendar: '<path d="M6 2h2v3h8V2h2v3h1a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h1V2zm13 8H5v9h14v-9z"/>',
            user: '<path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5z"/>'
        };
        return icons[name] || icons.check;
    }
    function setPreviewTheme(theme) {
        var $page = $('#rmg-vp-admin-preview .rmg-verification-page');
        if (!$page.length) return;
        theme = theme === 'gold' ? 'gold' : 'blue';
        $page.attr('data-theme', theme);
        $page.find('.rmg-vp-tab').removeClass('is-active').filter('[data-vp-theme="' + theme + '"]').addClass('is-active');
        $page.find('.rmg-vp-perks').prop('hidden', true).filter('[data-vp-perks="' + theme + '"]').prop('hidden', false);
        $page.find('[data-vp-mark]').css('display', 'none').filter('[data-vp-mark="' + theme + '"]').css('display', '');
        var $badgeImage = $page.find('[data-vp-badge-image="' + theme + '"]');
        $page.find('[data-vp-badge-image]').prop('hidden', true);
        $badgeImage.prop('hidden', false);
        $page.find('[data-vp-badge-fallback]').toggle(!$badgeImage.length);
        ['tag','subtitle','description'].forEach(function (key) {
            var $node = $page.find('[data-vp-text="' + key + '"]');
            $node.text($node.attr('data-' + theme + '-' + key) || '');
        });
    }
    function updatePreview() {
        var v = settings.verification_page || {}, $page = $('#rmg-vp-admin-preview .rmg-verification-page');
        if (!$page.length) return;
        var cssMap = {
            background:['--vp-page-bg',''], surface:['--vp-surface',''], text_color:['--vp-text',''], muted:['--vp-muted',''],
            max_width:['--vp-max-width','px'],page_padding_x:['--vp-pad-x','px'],page_padding_y:['--vp-pad-y','px'],hero_padding:['--vp-hero-pad','px'],
            card_radius:['--vp-card-radius','px'],section_radius:['--vp-section-radius','px'],badge_icon_box:['--vp-badge-box','px'],badge_icon_size:['--vp-badge-size','px'],requirement_icon_size:['--vp-req-size','px'],
            shimmer_seconds:['--vp-shimmer','s'],float_seconds:['--vp-float','s'],float_distance:['--vp-float-distance','px'],transition_ms:['--vp-transition','ms'],
            title_size:['--vp-title-size','px'],subtitle_size:['--vp-subtitle-size','px'],description_size:['--vp-description-size','px'],section_title_size:['--vp-section-title-size','px'],
            requirement_gap:['--vp-req-gap','px'],requirement_padding:['--vp-req-pad','px'],footer_padding:['--vp-footer-pad','px'],tab_font_size:['--vp-tab-font','px'],
            perk_title_size:['--vp-perk-title-size','px'],perk_desc_size:['--vp-perk-desc-size','px'],compare_padding:['--vp-compare-pad','px'],compare_gap:['--vp-compare-gap','px']
        };
        Object.keys(cssMap).forEach(function (key) { if (v[key] !== undefined) $page[0].style.setProperty(cssMap[key][0], v[key] + cssMap[key][1]); });
        $page[0].style.setProperty('--vp-font', v.font || 'Cairo');
        ['blue','gold'].forEach(function (theme) {
            var t = v[theme] || {};
            ['primary','secondary','light','text','glow'].forEach(function (key) { if (t[key]) $page[0].style.setProperty('--vp-' + theme + '-' + key, t[key]); });
            $page.find('.rmg-vp-tab[data-vp-theme="' + theme + '"]').contents().filter(function(){return this.nodeType === 3;}).remove();
            $page.find('.rmg-vp-tab[data-vp-theme="' + theme + '"]').append(document.createTextNode(t.tab_label || ''));
            $page.find('[data-vp-text="tag"]').attr('data-' + theme + '-tag', t.tag || '');
            $page.find('[data-vp-text="subtitle"]').attr('data-' + theme + '-subtitle', t.subtitle || '');
            $page.find('[data-vp-text="description"]').attr('data-' + theme + '-description', t.description || '');
            $page.find('.rmg-vp-perks[data-vp-perks="' + theme + '"] .rmg-vp-perk').each(function(i){
                var perk = t.perks && t.perks[i] ? t.perks[i] : {};
                $(this).find('.rmg-vp-perk-title').text(perk.title || '');
                $(this).find('.rmg-vp-perk-desc').text(perk.desc || '');
                var $check = $(this).find('.rmg-vp-check').empty();
                if (perk.image) { var perkImg = makeImage(perk.image, perk.icon_size || 14, 'rmg-vp-perk-image'); if (perkImg) $check.append(perkImg); }
                else $check.append('<svg viewBox="0 0 24 24" fill="currentColor" style="width:' + (Number(perk.icon_size)||14) + 'px;height:' + (Number(perk.icon_size)||14) + 'px">' + perkIconPath(perk.icon || 'check') + '</svg>');
            });
            var mark = t.icon === 'star' ? iconPath('badgeStar') : (t.icon === 'shield' ? iconPath('badgeShield') : (t.icon === 'crown' ? iconPath('badgeCrown') : iconPath('check')));
            $page.find('[data-vp-mark="' + theme + '"]').html(mark);
            var $stage = $page.find('.rmg-vp-badge-stage');
            var existingBadge = $page.find('[data-vp-badge-image="' + theme + '"]');
            if (t.icon_image) {
                if (!existingBadge.length) { existingBadge = $('<img data-vp-badge-image="' + theme + '" class="rmg-vp-badge-image" alt="" draggable="false">').appendTo($stage); }
                existingBadge.attr('src', assetUrl(t.icon_image)).css({width:(Number(v.badge_icon_size)||96)+'px',height:(Number(v.badge_icon_size)||96)+'px'});
            } else existingBadge.remove();
            var grad = theme === 'blue' ? '#rmgVpBlueGrad' : '#rmgVpGoldGrad';
            var colors = theme === 'blue' ? [t.secondary,t.primary,t.text] : [t.secondary,t.secondary,t.primary,t.text];
            $page.find(grad + ' stop').each(function(i){ if (colors[i]) $(this).attr('stop-color', colors[i]); });
        });
        $page.find('h1').first().text(v.page_title || '');
        $page.find('.rmg-vp-system').contents().filter(function(){return this.nodeType === 3;}).remove();
        $page.find('.rmg-vp-system').append(document.createTextNode(v.header_label || ''));
        $page.find('.rmg-vp-section-head h3').text(v.requirements_title || '');
        $page.find('.rmg-vp-count').text(v.step_label || '');
        $page.find('.rmg-vp-perks-area>h4').contents().filter(function(){return this.nodeType === 3;}).remove();
        $page.find('.rmg-vp-perks-area>h4').append(document.createTextNode(v.perks_title || ''));
        $page.find('.rmg-vp-compare h3').text(v.comparison_title || '');
        $page.find('.rmg-vp-compare-card.blue .rmg-vp-compare-head b').text((v.blue && v.blue.tab_label) || '');
        $page.find('.rmg-vp-compare-card.gold .rmg-vp-compare-head b').text((v.gold && v.gold.tab_label) || '');
        $page.find('.rmg-vp-compare-card ul').each(function(){
            $(this).find('li').eq(0).html('• ' + escText(v.compare_rank_label || 'رتبة') + ' <strong>' + escText(v.compare_rank) + '</strong>');
            $(this).find('li').eq(1).html('• ' + escText(v.compare_duration_label || 'اشتراك') + ' <strong>' + escText(v.compare_duration) + ' ' + escText(v.compare_suffix || 'أو أكثر') + '</strong>');
        });
        $page.find('.rmg-vp-footer p').text(v.footer_note || '');
        var $footerIcon = $page.find('.rmg-vp-footer-icon').empty();
        if (v.footer_icon_image) { var footerImg = makeImage(v.footer_icon_image, v.footer_icon_size || 20, 'rmg-vp-footer-image'); if (footerImg) $footerIcon.append(footerImg); }
        else $footerIcon.append('<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>');
        $footerIcon.css({'--vp-footer-art-size':(Number(v.footer_icon_size)||20)+'px'});
        $page.find('.rmg-vp-requirement').each(function(i){
            var req = v.requirements && v.requirements[i] ? v.requirements[i] : {};
            $(this).find('h4').text(req.title || ''); $(this).find('p').text(req.desc || '');
            var $reqIcon = $(this).find('.rmg-vp-req-icon').empty();
            var reqSize = Number(req.icon_size || v.requirement_icon_size || 24);
            $reqIcon.css({'--vp-req-art-size':reqSize+'px'});
            if (req.image) { var reqImg = makeImage(req.image, reqSize, 'rmg-vp-req-image'); if (reqImg) $reqIcon.append(reqImg); }
            else $reqIcon.append('<svg viewBox="0 0 24 24" fill="currentColor" style="width:'+reqSize+'px;height:'+reqSize+'px">'+iconPath(req.icon)+'</svg>');
        });
        $page.attr('data-animation', Number(v.animation_enabled) ? '1' : '0');
        setPreviewTheme($page.attr('data-theme') || 'blue');
    }
    function escText(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (s) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]); });
    }
    $('#rmg-vp-admin-preview').on('click', '[data-vp-theme]', function () { setPreviewTheme($(this).attr('data-vp-theme')); });
    $('#rmg-vp-preview-refresh').on('click', updatePreview);
    $('[data-vp-preview-mode]').on('click', function () {
        var mode = $(this).attr('data-vp-preview-mode') || 'desktop';
        $('#rmg-vp-admin-preview').removeClass('is-mobile is-tablet is-desktop').addClass('is-' + mode);
        $('[data-vp-preview-mode]').removeClass('is-active'); $(this).addClass('is-active');
    });

    function collectScope(scope) {
        var payload = {};
        var vp = settings.verification_page || {};
        if (scope === 'all') return {verification_page: vp, verification_menu: settings.verification_menu || {}};
        if (scope === 'menu') payload.verification_menu = settings.verification_menu || {};
        else if (scope === 'blue' || scope === 'gold') { payload.verification_page = {}; payload.verification_page[scope] = vp[scope] || {}; }
        else if (scope === 'requirements') payload.verification_page = {requirements: vp.requirements || []};
        else if (scope === 'general') {
            var keys = ['enabled','allowed_ranks','page_title','header_label','requirements_title','perks_title','step_label','comparison_title','compare_rank_label','compare_rank','compare_duration_label','compare_duration','compare_suffix','footer_note','footer_icon_image','footer_icon_size'];
            payload.verification_page = {}; keys.forEach(function(key){ if (vp[key] !== undefined) payload.verification_page[key] = vp[key]; });
        } else if (scope === 'design') {
            var keys = ['background','surface','text_color','muted','max_width','page_padding_x','page_padding_y','hero_padding','card_radius','section_radius','badge_icon_box','badge_icon_size','requirement_icon_size','shimmer_seconds','float_seconds','float_distance','transition_ms','animation_enabled','font','title_size','subtitle_size','description_size','section_title_size','requirement_gap','requirement_padding','footer_padding','tab_font_size','perk_title_size','perk_desc_size','compare_padding','compare_gap'];
            payload.verification_page = {}; keys.forEach(function(key){ if (vp[key] !== undefined) payload.verification_page[key] = vp[key]; });
        }
        return payload;
    }
    function save(scope, button) {
        scope = scope || 'all';
        var payload = collectScope(scope);
        var data = { rmg_action: 'save_verification', payload: JSON.stringify(payload) };
        if (typeof window.utk !== 'undefined') data.token = window.utk;
        button = button || document.getElementById('rmg-vp-save');
        if (button) { button.disabled = true; button.classList.add('is-loading'); }
        $.ajax({ url: api, method: 'POST', data: data, dataType: 'json' })
            .done(function (response) {
                if (response && response.ok) {
                    if (boot.snapshot && boot.snapshot.settings) mergeObject(boot.snapshot.settings, payload);
                    toast(response.message || 'تم حفظ إعدادات شارة التوثيق.');
                } else toast((response && response.message) || 'تعذر حفظ الإعدادات.', true);
            })
            .fail(function () { toast('تعذر الاتصال بالخادم أثناء حفظ إعدادات شارة التوثيق.', true); })
            .always(function () { if (button) { button.disabled = false; button.classList.remove('is-loading'); } });
    }
    var saveButton = document.getElementById('rmg-vp-save');
    if (saveButton) saveButton.addEventListener('click', function(){ save('all', saveButton); });
    document.querySelectorAll('[data-vp-save-scope]').forEach(function(button){ button.addEventListener('click', function(){ save(button.getAttribute('data-vp-save-scope'), button); }); });

    function showAdminTab(scope) {
        document.querySelectorAll('[data-vp-admin-panel]').forEach(function(panel){ panel.hidden = panel.getAttribute('data-vp-admin-panel') !== scope; });
        document.querySelectorAll('[data-vp-admin-tab]').forEach(function(tab){ var active = tab.getAttribute('data-vp-admin-tab') === scope; tab.classList.toggle('is-active', active); tab.setAttribute('aria-selected', active ? 'true' : 'false'); });
    }
    document.querySelectorAll('[data-vp-admin-tab]').forEach(function(tab){ tab.addEventListener('click', function(){ showAdminTab(tab.getAttribute('data-vp-admin-tab')); }); });
    showAdminTab('menu');

    function uploadAsset(input) {
        var file = input.files && input.files[0]; if (!file) return;
        if (file.size > 2 * 1024 * 1024) { toast('حجم الصورة يجب ألا يتجاوز 2 ميجابايت.', true); input.value=''; return; }
        var path = input.getAttribute('data-vp-upload');
        var status = document.querySelector('[data-vp-upload-status="' + path + '"]');
        if (status) status.textContent = 'جارٍ رفع الصورة...';
        var form = new FormData(); form.append('rmg_action','upload_verification_asset'); form.append('icon_file',file); if (typeof window.utk !== 'undefined') form.append('token',window.utk);
        $.ajax({url:api,method:'POST',data:form,dataType:'json',processData:false,contentType:false})
            .done(function(response){
                if (!response || !response.ok || !response.asset) { toast((response && response.message) || 'تعذر رفع الصورة.', true); if(status)status.textContent='لم يتم رفع الصورة.'; return; }
                setPath(settings,path,response.asset); updatePreview();
                if(status)status.textContent='تم رفع الصورة: ' + file.name + ' — احفظ هذا القسم ثم انشر التغييرات.';
                toast('تم رفع الصورة بنجاح. احفظ القسم المناسب لتثبيتها.');
            })
            .fail(function(){ if(status)status.textContent='تعذر الاتصال بالخادم.'; toast('تعذر رفع الصورة إلى الخادم.',true); })
            .always(function(){input.value='';});
    }
    document.querySelectorAll('[data-vp-upload]').forEach(function(input){ input.addEventListener('change',function(){uploadAsset(input);}); });
    document.querySelectorAll('[data-vp-remove-asset]').forEach(function(button){ button.addEventListener('click',function(){
        var path=button.getAttribute('data-vp-remove-asset'); setPath(settings,path,'');
        var status=document.querySelector('[data-vp-upload-status=\"'+path+'\"]'); if(status)status.textContent='تمت إزالة الصورة من الإعدادات؛ احفظ القسم لتثبيت الإزالة.';
        updatePreview(); toast('تمت إزالة الصورة من المعاينة. احفظ القسم ثم انشر التغييرات.');
    }); });
    loadFields();
    updatePreview();
})(window, document, window.jQuery);
