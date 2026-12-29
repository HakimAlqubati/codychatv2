(function (window, document, $) {
    'use strict';
    if (!$ || window.rmgPrivacyAdminBooted) return;
    window.rmgPrivacyAdminBooted = true;
    var boot = window.RMG_ADMIN_BOOT || {};
    var settings = (typeof window.RMG_ADMIN_GET_SETTINGS === 'function') ? window.RMG_ADMIN_GET_SETTINGS() : (boot.snapshot && boot.snapshot.settings ? boot.snapshot.settings : {});
    var api = boot.api || 'addons/member_rank_guide/system/action.php';
    settings.privacy_module = settings.privacy_module || {};
    settings.privacy_menus = settings.privacy_menus || {};

    function getPath(obj, path) { return path.split('.').reduce(function (node, key) { return node != null ? node[key] : undefined; }, obj); }
    function setPath(obj, path, value) {
        var parts = path.split('.'), node = obj;
        for (var i = 0; i < parts.length - 1; i++) { if (!node[parts[i]] || typeof node[parts[i]] !== 'object') node[parts[i]] = {}; node = node[parts[i]]; }
        node[parts[parts.length - 1]] = value;
    }
    function merge(target, source) {
        Object.keys(source || {}).forEach(function (key) {
            if (source[key] && typeof source[key] === 'object' && !Array.isArray(source[key])) { if (!target[key] || typeof target[key] !== 'object') target[key] = {}; merge(target[key], source[key]); }
            else target[key] = source[key];
        }); return target;
    }
    function collectPrefix(obj, prefix) {
        var output = {};
        function walk(node, path) {
            Object.keys(node || {}).forEach(function (key) {
                var next = path ? path + '.' + key : key, value = node[key];
                if (value && typeof value === 'object' && !Array.isArray(value)) walk(value, next);
                else if (next.indexOf(prefix) === 0) setPath(output, next, value);
            });
        }
        walk(obj, ''); return output;
    }
    function toast(message, error) {
        var el = document.getElementById('rmg-admin-toast');
        if (el) { el.textContent = message; el.style.background = error ? '#991b1b' : '#0f172a'; el.classList.add('is-visible'); clearTimeout(toast.timer); toast.timer = setTimeout(function(){el.classList.remove('is-visible');},3200); }
        var fn = error ? window.callError : window.callSuccess; if (typeof fn === 'function') fn(message);
    }
    function loadFields() {
        document.querySelectorAll('[data-rp-field]').forEach(function (el) {
            var path = el.getAttribute('data-rp-field'), value = getPath(settings, path);
            if (el.type === 'checkbox') el.checked = !!Number(value);
            else if (value !== undefined && value !== null && el.tagName !== 'SELECT') el.value = value;
        });
        document.querySelectorAll('[data-rp-options="position"]').forEach(function (el) {
            var options = [['start','أعلى القائمة'],['end','أسفل القائمة'],['before','قبل عنصر محدد'],['after','بعد عنصر محدد']];
            el.innerHTML = options.map(function(o){return '<option value="'+o[0]+'">'+o[1]+'</option>';}).join('');
            var v = getPath(settings, el.getAttribute('data-rp-field')); if (v) el.value = v;
        });
        document.querySelectorAll('[data-rp-options="language"]').forEach(function(el){
            el.innerHTML = '<option value="ar">العربية</option><option value="en">English</option>';
            var v = getPath(settings, el.getAttribute('data-rp-field')); if (v) el.value = v;
        });
        document.querySelectorAll('[data-rp-options="imagefit"]').forEach(function(el){
            el.innerHTML = '<option value="contain">إظهار الصورة كاملة دون قص</option><option value="cover">ملء المربع مع احتمال قص الأطراف</option>';
            var v = getPath(settings, el.getAttribute('data-rp-field')); if (v) el.value = v;
        });
        document.querySelectorAll('[data-rp-field]').forEach(function (el) {
            var path = el.getAttribute('data-rp-field');
            if (el.type === 'checkbox') setPath(settings,path,el.checked?1:0);
            else if (el.type === 'number') setPath(settings,path,el.value===''?0:Number(el.value));
            else if (el.value !== undefined) setPath(settings,path,el.value);
        });
    }
    function readField(el) {
        var path = el.getAttribute('data-rp-field'); if (!path) return;
        var val = el.type === 'checkbox' ? (el.checked ? 1 : 0) : (el.type === 'number' ? (el.value === '' ? 0 : Number(el.value)) : el.value);
        setPath(settings,path,val);
    }
    document.addEventListener('input',function(event){var el=event.target;if(el&&el.matches&&el.matches('[data-rp-field]'))readField(el);});
    document.addEventListener('change',function(event){var el=event.target;if(el&&el.matches&&el.matches('[data-rp-field]'))readField(el);});
    function selectScope(scope) {
        if (scope === 'all') return {privacy_module:settings.privacy_module,privacy_menus:settings.privacy_menus};
        if (scope === 'menu') {
            var out = {privacy_module:{}};
            ['enabled','show_update_date','last_updated','last_updated_en','auto_english','default_language'].forEach(function(k){out.privacy_module[k]=settings.privacy_module[k];});
            return out;
        }
        if (scope.indexOf('menu:') === 0) {
            var menuKey = scope.slice(5);
            if (['privacy','contact','child','delete'].indexOf(menuKey) === -1) return {};
            var outMenu = {privacy_menus:{},privacy_module:{pages:{}}};
            outMenu.privacy_menus[menuKey] = settings.privacy_menus[menuKey];
            outMenu.privacy_module.pages[menuKey] = {enabled:settings.privacy_module.pages[menuKey].enabled,allowed_ranks:settings.privacy_module.pages[menuKey].allowed_ranks};
            return outMenu;
        }
        if (scope === 'design') return {privacy_module:{design:settings.privacy_module.design}};
        return {privacy_module:{pages:(function(){var x={};x[scope]=settings.privacy_module.pages[scope];return x;})()}};
    }
    function refreshPreview() {
        var data = {rmg_action:'render_privacy_preview'};
        if (typeof window.utk !== 'undefined') data.token = window.utk;
        $.ajax({url:api,method:'POST',data:data,dataType:'json'}).done(function(res){
            if (!res || !res.ok || !res.pages) return;
            Object.keys(res.pages).forEach(function(route){
                var target = document.querySelector('[data-rp-preview-page="'+route+'"]');
                if (target) target.innerHTML = res.pages[route];
            });
        });
    }
    function save(scope, button) {
        var payload = selectScope(scope || 'all');
        if (button) { button.disabled = true; button.classList.add('is-loading'); }
        var data = {rmg_action:'save_privacy',payload:JSON.stringify(payload)};
        if (typeof window.utk !== 'undefined') data.token=window.utk;
        $.ajax({url:api,method:'POST',data:data,dataType:'json'})
            .done(function(res){
                if (res && res.ok) { if (boot.snapshot && boot.snapshot.settings) merge(boot.snapshot.settings,payload); refreshPreview(); toast(res.message || 'تم الحفظ والتفعيل.'); }
                else toast((res && res.message) || 'تعذر الحفظ.',true);
            }).fail(function(){toast('تعذر الاتصال بالخادم أثناء الحفظ.',true);})
            .always(function(){if(button){button.disabled=false;button.classList.remove('is-loading');}});
    }
    document.querySelectorAll('[data-rp-save]').forEach(function(button){button.addEventListener('click',function(){save(button.getAttribute('data-rp-save'),button);});});
    document.querySelectorAll('[data-rp-save-menu]').forEach(function(button){button.addEventListener('click',function(){save('menu:'+button.getAttribute('data-rp-save-menu'),button);});});
    function showTab(name) {
        document.querySelectorAll('[data-rp-panel]').forEach(function(p){p.hidden=p.getAttribute('data-rp-panel')!==name;});
        document.querySelectorAll('[data-rp-tab]').forEach(function(b){var active=b.getAttribute('data-rp-tab')===name;b.classList.toggle('is-active',active);b.setAttribute('aria-selected',active?'true':'false');});
    }
    document.querySelectorAll('[data-rp-tab]').forEach(function(button){button.addEventListener('click',function(){showTab(button.getAttribute('data-rp-tab'));});});
    document.querySelectorAll('[data-rp-preview-choice]').forEach(function(button){button.addEventListener('click',function(){
        var key=button.getAttribute('data-rp-preview-choice');
        document.querySelectorAll('[data-rp-preview-page]').forEach(function(page){page.hidden=page.getAttribute('data-rp-preview-page')!==key;});
        document.querySelectorAll('[data-rp-preview-choice]').forEach(function(b){b.classList.toggle('is-active',b===button);});
    });});
    function loadInbox() {
        var host=document.querySelector('[data-rp-inbox-list]'); if(!host)return;
        host.textContent='جارٍ تحميل الرسائل...';
        var data={rmg_action:'get_privacy_inbox'}; if(typeof window.utk!=='undefined')data.token=window.utk;
        $.ajax({url:api,method:'POST',data:data,dataType:'json'}).done(function(res){
            host.textContent='';
            if(!res||!res.ok){host.textContent=(res&&res.message)||'تعذر تحميل الرسائل.';return;}
            var items=res.items||[];
            if(!items.length){var empty=document.createElement('p');empty.className='rmg-p-admin-help';empty.textContent='لا توجد رسائل واردة حتى الآن.';host.appendChild(empty);return;}
            items.forEach(function(item){
                var card=document.createElement('article');card.className='rmg-p-inbox-message'+(Number(item.is_read)?' is-read':'');
                var meta=document.createElement('div');meta.className='rmg-p-inbox-meta';
                var sender=document.createElement('strong');sender.textContent=(item.name||'عضو')+' — '+(item.email||'بلا بريد');
                var date=document.createElement('span');date.textContent=item.created_at?new Date(Number(item.created_at)*1000).toLocaleString():'—';
                meta.appendChild(sender);meta.appendChild(date);card.appendChild(meta);
                var uid=document.createElement('div');uid.className='rmg-p-admin-help';uid.textContent=(item.user_id?'رقم العضو: '+item.user_id+' · ':'')+(Number(item.is_read)?'مقروءة':'جديدة')+' · محفوظة في جدول اتصالات الشات الأصلي';card.appendChild(uid);
                var body=document.createElement('pre');body.textContent=item.message||'';card.appendChild(body);
                var actions=document.createElement('div');actions.className='rmg-p-inbox-actions';
                if(!Number(item.is_read)){var read=document.createElement('button');read.type='button';read.className='rmg-admin-button small';read.textContent='تحديد كمقروءة';read.setAttribute('data-rp-inbox-read',item.id);actions.appendChild(read);}
                var del=document.createElement('button');del.type='button';del.className='rmg-admin-button small danger';del.textContent='حذف الرسالة';del.setAttribute('data-rp-inbox-delete',item.id);actions.appendChild(del);
                card.appendChild(actions);host.appendChild(card);
            });
        }).fail(function(){host.textContent='تعذر الاتصال بالخادم لتحميل الرسائل.';});
    }
    function inboxAction(action,id){
        var data={rmg_action:action};if(id)data.message_id=id;if(typeof window.utk!=='undefined')data.token=window.utk;
        $.ajax({url:api,method:'POST',data:data,dataType:'json'}).done(function(res){if(res&&res.ok){toast(res.message||'تم.');loadInbox();}else toast((res&&res.message)||'تعذر تنفيذ الإجراء.',true);}).fail(function(){toast('تعذر الاتصال بالخادم.',true);});
    }
    document.addEventListener('click',function(event){
        var removeStep=event.target.closest&&event.target.closest('[data-rp-remove-step]');
        if(removeStep){
            var removePage=removeStep.getAttribute('data-rp-remove-step');
            var removeIndex=Number(removeStep.getAttribute('data-rp-step-index'));
            var removePath='privacy_module.pages.'+removePage+'.steps';
            var removeSteps=getPath(settings,removePath)||[];
            if(removeSteps.length<=1){toast('اترك بطاقة واحدة على الأقل كقالب؛ يمكنك إيقافها وإفراغ نصها وصورتها.');return;}
            if(!window.confirm('حذف بطاقة الخطوة المحددة؟'))return;
            removeSteps.splice(removeIndex,1);
            removeSteps.forEach(function(step,i){step.num=i+1;step.order=Number(step.order)||i+1;});
            setPath(settings,removePath,removeSteps);
            var removeList=document.querySelector('[data-rp-steps-list="'+removePage+'"]');
            if(removeList){
                var cards=Array.prototype.slice.call(removeList.querySelectorAll('[data-rp-step-card]'));
                var removedCard=removeStep.closest('[data-rp-step-card]');
                if(removedCard)removedCard.remove();
                cards.filter(function(card){return card!==removedCard;}).forEach(function(card,newIndex){
                    var oldIndex=Number((card.getAttribute('data-rp-step-card')||'').split(':')[1]||0);
                    card.querySelectorAll('[data-rp-field],[data-rp-upload],[data-rp-upload-status],[data-rp-remove]').forEach(function(el){
                        ['data-rp-field','data-rp-upload','data-rp-upload-status','data-rp-remove'].forEach(function(attr){var value=el.getAttribute(attr);if(value){value=value.replace(new RegExp('steps\\.'+oldIndex+'\\.','g'),'steps.'+newIndex+'.');el.setAttribute(attr,value);}});
                    });
                    var btn=card.querySelector('[data-rp-remove-step]');if(btn)btn.setAttribute('data-rp-step-index',String(newIndex));
                    card.setAttribute('data-rp-step-card',removePage+':'+newIndex);
                    card.querySelectorAll('[data-rp-field]').forEach(function(field){var fieldPath=field.getAttribute('data-rp-field');if(/\.order$/.test(fieldPath))field.value=newIndex+1;});
                    var heading=card.querySelector('.rmg-p-admin-step-head h4')||card.querySelector('h4');if(heading)heading.textContent='Step '+(newIndex+1);
                });
            }
            toast('تم حذف الخطوة من الإعدادات. احفظ قسم الصفحة لتفعيل الحذف.');return;
        }
        var add=event.target.closest&&event.target.closest('[data-rp-add-step]');
        if(add){
            var page=add.getAttribute('data-rp-add-step'),list=document.querySelector('[data-rp-steps-list="'+page+'"]');
            var steps=getPath(settings,'privacy_module.pages.'+page+'.steps')||[];var index=steps.length;
            var template=list&&list.querySelector('[data-rp-step-card]');
            if(!list||!template){toast('تعذر تجهيز بطاقة الخطوة.',true);return;}
            var clone=template.cloneNode(true);var oldIndex=Number((template.getAttribute('data-rp-step-card')||'').split(':')[1]||0);
            clone.querySelectorAll('[data-rp-field],[data-rp-upload],[data-rp-upload-status],[data-rp-remove]').forEach(function(el){
                ['data-rp-field','data-rp-upload','data-rp-upload-status','data-rp-remove'].forEach(function(attr){var v=el.getAttribute(attr);if(v)v=v.replace(new RegExp('steps\\.'+oldIndex+'\\.','g'),'steps.'+index+'.');if(v)el.setAttribute(attr,v);});
            });
            clone.setAttribute('data-rp-step-card',page+':'+index);var heading=clone.querySelector('.rmg-p-admin-step-head h4')||clone.querySelector('h4');if(heading)heading.textContent='Step '+(index+1);
            var removeBtn=clone.querySelector('[data-rp-remove-step]');if(removeBtn)removeBtn.setAttribute('data-rp-step-index',String(index));
            clone.querySelectorAll('[data-rp-field]').forEach(function(el){var key=el.getAttribute('data-rp-field').split('.').pop();if(el.type==='checkbox')el.checked=true;else if(key==='order'||key==='num')el.value=index+1;else if(key==='image_fit')el.value='contain';else el.value='';});
            clone.querySelectorAll('[data-rp-upload-status]').forEach(function(el){el.textContent='اختياري — لا توجد صورة';});
            steps.push({enabled:1,order:index+1,allowed_ranks:'',num:index+1,title:{ar:'',en:''},desc:{ar:'',en:''},img_label:'',image_ar:'',image_en:'',image_fit:'contain'});
            setPath(settings,'privacy_module.pages.'+page+'.steps',steps);list.appendChild(clone);toast('أضيفت بطاقة خطوة جديدة. اكتب ما تحتاجه فقط؛ الصورة والنص اختياريان.');return;
        }
        var refresh=event.target.closest&&event.target.closest('[data-rp-inbox-refresh]');if(refresh){loadInbox();return;}
        var read=event.target.closest&&event.target.closest('[data-rp-inbox-read]');if(read){inboxAction('mark_privacy_contact_read',read.getAttribute('data-rp-inbox-read'));return;}
        var del=event.target.closest&&event.target.closest('[data-rp-inbox-delete]');if(del){if(window.confirm('حذف هذه الرسالة؟'))inboxAction('delete_privacy_contact',del.getAttribute('data-rp-inbox-delete'));return;}
    });
    document.querySelectorAll('[data-rp-tab]').forEach(function(btn){btn.addEventListener('click',function(){if(btn.getAttribute('data-rp-tab')==='inbox')loadInbox();});});
    showTab('menu');
    function upload(input) {
        var file=input.files && input.files[0]; if(!file)return;
        if(file.size>5*1024*1024){toast('حجم الصورة يجب ألا يتجاوز 5 ميجابايت.',true);input.value='';return;}
        var path=input.getAttribute('data-rp-upload'), status=document.querySelector('[data-rp-upload-status="'+path+'"]');
        if(status)status.textContent='جارٍ رفع الصورة...';
        var form=new FormData();form.append('rmg_action','upload_privacy_asset');form.append('privacy_file',file);if(typeof window.utk!=='undefined')form.append('token',window.utk);
        $.ajax({url:api,method:'POST',data:form,dataType:'json',processData:false,contentType:false})
          .done(function(res){if(!res||!res.ok||!res.asset){toast((res&&res.message)||'تعذر الرفع.',true);if(status)status.textContent='لم يتم رفع الصورة.';return;}setPath(settings,path,res.asset);if(status)status.textContent='تم رفع: '+file.name+' — احفظ القسم لتفعيلها.';toast('تم رفع الصورة التعليمية. احفظ القسم لتفعيلها.');})
          .fail(function(){toast('تعذر الاتصال بالخادم أثناء رفع الصورة.',true);if(status)status.textContent='تعذر الاتصال بالخادم.';})
          .always(function(){input.value='';});
    }
    document.addEventListener('change',function(event){var input=event.target;if(input&&input.matches&&input.matches('[data-rp-upload]'))upload(input);});
    document.addEventListener('click',function(event){var button=event.target.closest&&event.target.closest('[data-rp-remove]');if(!button)return;var path=button.getAttribute('data-rp-remove');setPath(settings,path,'');var status=document.querySelector('[data-rp-upload-status="'+path+'"]');if(status)status.textContent='تمت إزالة الصورة من إعدادات العنصر؛ احفظ القسم لتفعيل التغيير.';toast('تمت إزالة الصورة من إعدادات هذا العنصر.');});
    loadFields();
})(window,document,window.jQuery);
