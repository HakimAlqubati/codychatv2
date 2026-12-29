(function($){
'use strict';
if(window.CodyStore && window.CodyStore.started) return;
var API='addons/store/system/store_main.php',ACTION='addons/store/system/action.php';
var app={started:true,open:false,data:null,tab:'',sub:{},selected:null,payment:null,recipient:null,gift:false,order:null,confirm:null,requestKey:null,purchaseQuantity:1,inner:{},centerPosition:'',searchTimer:null,searchSeq:0,myOrders:[],myOrdersLoaded:false,myMode:'cash'};
window.CodyStore=app;
function h(v){return $('<div>').text(v==null?'':String(v)).html();}
function n(v){return Number(v||0).toLocaleString('en-US');}
function key(){var a=new Uint8Array(18);if(window.crypto&&crypto.getRandomValues)crypto.getRandomValues(a);else for(var i=0;i<a.length;i++)a[i]=Math.floor(Math.random()*256);return Array.from(a).map(function(x){return x.toString(16).padStart(2,'0');}).join('');}
function post(url,data){data=data||{};data.token=window.utk||'0';return $.ajax({url:url,type:'POST',data:data,dataType:'json',cache:false});}
function fmtPrice(pkg){var v=Number(pkg.cash_price||0),cur=pkg.currency||((app.data.settings||{}).currency)||'SAR';return n(v.toFixed(2))+' '+(cur==='USD'?'$':'ر.س');}
function fmtPricePair(pkg,qty){var s=app.data&&app.data.settings||{},rate=Number(s.currency_pair_rate||0);if(!Number(s.show_currency_pair)||rate<=0)return '';var v=Number(pkg.cash_price||0)*(qty||1),cur=pkg.currency||s.currency||'SAR';return cur==='SAR'?'≈ '+(v/rate).toFixed(2)+' USD':'≈ '+(v*rate).toFixed(2)+' ر.س';}
function moneyKind(m){return m==='gold'?'نقود الشات':m==='ruby'?'جواهر':'الدفع النقدي';}
function hexRgb(hex){var m=/^#?([a-f0-9]{2})([a-f0-9]{2})([a-f0-9]{2})$/i.exec(String(hex||''));return m?[parseInt(m[1],16),parseInt(m[2],16),parseInt(m[3],16)]:null;}
function mixHex(color,base,weight){var a=hexRgb(color),b=hexRgb(base);if(!a||!b)return base;return '#'+a.map(function(v,i){return Math.round(v*weight+b[i]*(1-weight)).toString(16).padStart(2,'0');}).join('');}
function colorChannels(hex){
 var value=hexRgb(hex);
 return value?value.map(function(channel){return channel/255;}):null;
}
function relativeLuminance(hex){
 var channels=colorChannels(hex);
 if(!channels)return 0;
 var linear=channels.map(function(value){return value<=.04045?value/12.92:Math.pow((value+.055)/1.055,2.4);});
 return .2126*linear[0]+.7152*linear[1]+.0722*linear[2];
}
function contrastRatio(a,b){
 var la=relativeLuminance(a),lb=relativeLuminance(b);
 return (Math.max(la,lb)+.05)/(Math.min(la,lb)+.05);
}
function contrastColor(color,background,dark){
 var preferred=dark?'#F3F5F8':'#1F2937';
 if(!color)return preferred;
 if(contrastRatio(color,background)>=4.5)return color;
 for(var weight=.9;weight>=.1;weight-=.1){
  var mixed=mixHex(color,preferred,weight);
  if(contrastRatio(mixed,background)>=4.5)return mixed;
 }
 return preferred;
}
function rgbHex(rgb){var parts=String(rgb||'').split(',').map(function(value){return Math.max(0,Math.min(255,parseInt(value,10)||0));});if(parts.length!==3)return '#7C3AED';return '#'+parts.map(function(value){return value.toString(16).padStart(2,'0');}).join('').toUpperCase();}
function accentForeground(color){return contrastColor('#FFFFFF',color,false);}
function applyContrastAccents(){var $shell=$('#cody-store-shell');if(!$shell.length)return;$shell.find('.cs-tab').each(function(){var color=this.style.getPropertyValue('--cat-color');if(color)this.style.setProperty('--cat-foreground',accentForeground(color));});$shell.find('.cs-subtabs').each(function(){var color=this.style.getPropertyValue('--accent-color')||rgbHex(this.style.getPropertyValue('--accent-rgb'));this.style.setProperty('--accent-foreground',accentForeground(color));});$shell.find('.cs-row, .cs-product-card').each(function(){var rgb=this.style.getPropertyValue('--rgb');if(!rgb)return;var color=rgbHex(rgb),dark=$shell.attr('data-theme-scheme')==='dark',surface=dark?'#202735':'#FFFFFF',tint=mixHex(color,surface,.11),foreground=this.classList.contains('cs-product-card')?accentForeground(color):contrastColor(color,tint,dark);this.style.setProperty('--price-foreground',foreground);});$shell.find('.cs-modal').each(function(){var color=rgbHex(this.style.getPropertyValue('--accent-rgb')),dark=$shell.attr('data-theme-scheme')==='dark';this.style.setProperty('--accent-text',contrastColor(color,dark?'#202735':'#FFFFFF',dark));});}
function applyDesignTokens(){
 var $shell=$('#cody-store-shell');
 if(!$shell.length)return;
 var settings=app.data&&app.data.settings||{};
 var design=settings.design||{};
 var dark=$shell.attr('data-theme-scheme')==='dark';
 var element=$shell[0];
 var customProperties=[
  '--cs-page-bg','--cs-card-bg','--cs-border','--cs-border-strong','--cs-divider',
  '--cs-text','--cs-text-body','--cs-price-color',
  '--cs-card-radius','--cs-name-size','--cs-desc-size','--cs-heading-weight','--cs-body-weight','--cs-price-weight'
 ];
 customProperties.forEach(function(property){element.style.removeProperty(property);});
 var $app=$shell.find('.cs-app');
 $app.css('max-width','480px').css('font-family','');
 var page=design.page_bg||'';
 var card=design.card_bg||'';
 var border=design.border_color||'';
 if(page){if(dark)page=mixHex(page,'#171C27',.22);element.style.setProperty('--cs-page-bg',page);}
 if(card){if(dark)card=mixHex(card,'#202735',.18);element.style.setProperty('--cs-card-bg',card);}
 if(border){if(dark)border=mixHex(border,'#3A4557',.35);element.style.setProperty('--cs-border',border);element.style.setProperty('--cs-border-strong',border);element.style.setProperty('--cs-divider',mixHex(border,dark?'#202735':'#FFFFFF',.72));}
 var effectiveCard=card|| (dark?'#202735':'#FFFFFF');
 var effectivePage=page|| (dark?'#171C27':'#F4F5F9');
 if(design.text_color){element.style.setProperty('--cs-text',contrastColor(design.text_color,effectiveCard,dark));element.style.setProperty('--cs-text-body',contrastColor(design.text_color,effectivePage,dark));}
 if(design.price_color){
  element.style.setProperty('--cs-price-color',contrastColor(design.price_color,effectiveCard,dark));
 }
 var glow=design.glow_color||'#7C3AED';
 if(design.card_radius)element.style.setProperty('--cs-card-radius',Math.max(8,Math.min(32,Number(design.card_radius)))+'px');
 if(design.package_name_size)element.style.setProperty('--cs-name-size',Math.max(9,Math.min(24,Number(design.package_name_size)))+'px');
 if(design.package_desc_size)element.style.setProperty('--cs-desc-size',Math.max(8,Math.min(18,Number(design.package_desc_size)))+'px');
 var supportedWeights=[300,400,700,800];
 var headingWeight=Number(design.heading_weight), bodyWeight=Number(design.body_weight), priceWeight=Number(design.price_weight);
 if(supportedWeights.indexOf(headingWeight)!==-1)element.style.setProperty('--cs-heading-weight',headingWeight);
 if(supportedWeights.indexOf(bodyWeight)!==-1)element.style.setProperty('--cs-body-weight',bodyWeight);
 if(supportedWeights.indexOf(priceWeight)!==-1)element.style.setProperty('--cs-price-weight',priceWeight);
 if(settings.font_family)$app.css('font-family',settings.font_family);
 if(design.max_width){
  $app.css('max-width',Math.max(320,Math.min(700,Number(design.max_width)))+'px');
 }
}
function icon(path,cls){return path?'<img class="'+(cls||'')+'" src="addons/store/system/icon.php?f='+encodeURIComponent(path)+'" alt="" draggable="false" oncontextmenu="return false">':'';}
function menuIconMarkup(ic,extra){return /\.(svg|png|jpe?g|webp)$/i.test(String(ic||''))?'<img class="cs-menu-icon" src="addons/store/system/icon.php?f='+encodeURIComponent(ic)+'" alt="">':'<i class="'+h(ic||'fa-solid fa-store')+' '+(extra||'')+'"></i>'; }
function menuMarkup(){var b=window.CodyStoreBootstrap||{};var label=b.label||'المتجر',ic=b.icon||'fa-solid fa-store',color=b.iconColor||'#7C3AED';return '<div id="cs-store-menu" class="bhover" style="--cs-menu-color:'+h(color)+'" title="'+h(label)+'"><div class="left_menu_icon">'+menuIconMarkup(ic,'leftmenui')+'</div></div>';}
function insertMenu(){var b=window.CodyStoreBootstrap||{};if(!b.menuEnabled)return;var pos=Number(b.position||2);var $compact=$('#left_menu_content .left_menu_item').first().length?$('#left_menu_content .left_menu_item'): $();if($compact.length){if($('#cs-store-menu').length)return;var $item=$(menuMarkup()).addClass('left_menu_item').css('--cs-menu-color',b.iconColor||'#7C3AED');var anchors={1:$('#left_menu_content .left_menu_item[data-boom=\"panel/room_list\"]'),2:$('#left_menu_content .left_menu_item[data-boom=\"panel/news\"]'),3:$('#left_menu_content #game_menu_btn'),4:$('#left_menu_content #app_menu_btn')};if(pos===0)$compact.first().before($item);else if(anchors[pos]&&anchors[pos].length)anchors[pos].after($item);else if(anchors[2]&&anchors[2].length)anchors[2].after($item);else $('#left_menu_content').append($item);return;}
var $main=$('#left_main_content');if($main.length && !$('#cs-store-menu').length){var $item2=$(menuMarkup()).addClass('fmenu_item lmenu_item').html('<div class=\"fmenu_icon\">'+menuIconMarkup(b.icon||'fa-solid fa-store','menui')+'</div><div class=\"fmenu_text left_text\">'+h(b.label||'المتجر')+'</div>').css('--cs-menu-color',b.iconColor||'#7C3AED');var anchors2={1:$('#room_menu'),2:$('#news_menu'),3:$('#game_menu_btn'),4:$('#app_menu_btn')};if(pos===0)$main.children().first().before($item2);else if(anchors2[pos]&&anchors2[pos].length)anchors2[pos].after($item2);else if(anchors2[2]&&anchors2[2].length)anchors2[2].after($item2);else $main.append($item2);}}
function setOverlayBottom(){var $composer=$('#top_chat_container'),bottom=$composer.length?($composer.outerHeight()||0):0;$('#cody-store-shell').css('bottom',bottom+'px');}
window.CodyStoreRefreshMenu=function(next){if(next)window.CodyStoreBootstrap=$.extend({},window.CodyStoreBootstrap||{},next);$('#cs-store-menu').remove();insertMenu();};
function open(){if(app.open)return;app.open=true;var $center=$('#chat_center');if(!$center.length){app.open=false;return;}app.centerPosition=$center[0].style.position;$center.css('position','relative');if(!$('#cody-store-shell').length){$center.append('<div id="cody-store-shell"><div class="cs-app"><div class="cs-loading">جارٍ تحميل المتجر...</div></div><div class="cs-toast" id="cs-toast"></div></div>');}var bootAppearance=(window.CodyStoreBootstrap||{}).appearance;bootAppearance=['basic','developed','professional'].indexOf(bootAppearance)>-1?bootAppearance:'basic';$('#cody-store-shell').attr('data-appearance',bootAppearance);setOverlayBottom();$(window).off('resize.codyStore').on('resize.codyStore',setOverlayBottom);load();}
function close(){app.open=false;$('#cody-store-shell').remove();$(window).off('resize.codyStore');var $center=$('#chat_center');if($center.length)$center[0].style.position=app.centerPosition||'';app.data=null;app.selected=null;app.order=null;}
function toast(text){var $t=$('#cs-toast');if(!$t.length)return;$t.text(text).addClass('show');clearTimeout(toast.timer);toast.timer=setTimeout(function(){$t.removeClass('show');},2600);}
function load(){post(API,{action:'init'}).done(function(r){if(!r||!r.ok){$('#cody-store-shell .cs-app').html('<div class="cs-empty">'+h(r&&r.message||'تعذر فتح المتجر')+'</div>');return;}app.data=r;app.tab=app.tab||((r.categories[0]||{}).slug||'');render();}).fail(function(){ $('#cody-store-shell .cs-app').html('<div class="cs-empty">تعذر تحميل المتجر. تحقق من صلاحياتك واتصال الشات.</div>');});}
function statData(){var b=app.data.balances||{};return [
 {key:'coins',label:'نقودي',value:b.coins,rgb:'245, 158, 11',icon:'gold.svg'},
 {key:'gems',label:'جواهري',value:b.gems,rgb:'220, 38, 38',icon:'ruby.svg'},
 {key:'levels',label:'مستوياتي',value:b.levels,rgb:'99, 102, 241',icon:'level.svg'},
 {key:'likes',label:'إعجاباتي',value:b.likes,rgb:'236, 72, 153',icon:'like.svg'}];}
function render(){
 if(!app.open||!app.data)return;
 var tabs=app.data.categories||[],settings=app.data.settings||{};
 var hasMyOrders=Number(settings.my_purchases_enabled)!==0&&(Number(settings.my_purchases_cash_enabled)!==0||Number(settings.my_purchases_wallet_enabled)!==0);
 var appearance=['basic','developed','professional'].indexOf(settings.store_appearance)>-1?settings.store_appearance:'basic';
 if(app.tab==='__my_purchases__'&&!hasMyOrders)app.tab=(tabs[0]||{}).slug||'';
 if(app.tab!=='__my_purchases__'&&!tabs.some(function(c){return c.slug===app.tab;}))app.tab=(tabs[0]||{}).slug||'';
 var title=settings.page_title||'المتجر';
 var myGlow=hexRgb((settings.design||{}).glow_color||'#7C3AED')||[124,58,237];
 var myTab=hasMyOrders&&appearance!=='professional'?'<button class="cs-tab '+(app.tab==='__my_purchases__'?'active':'')+'" data-tab="__my_purchases__" style="--cat-color:'+h((settings.design||{}).glow_color||'#7C3AED')+';--cat-rgb:'+myGlow.join(', ')+'">مشترياتي</button>':'';
 var purchasesShortcut=hasMyOrders&&appearance==='professional'?'<button class="cs-purchases-shortcut '+(app.tab==='__my_purchases__'?'active':'')+'" type="button" data-tab="__my_purchases__" aria-label="مشترياتي"><span class="cs-purchases-mark"><i class="fa fa-receipt" aria-hidden="true"></i></span><span>مشترياتي</span></button>':'';
 var head='<header class="cs-head"><div class="cs-topline"><div class="cs-heading-wrap"><h1 class="cs-title">'+h(title)+'</h1>'+(settings.page_description?'<div class="cs-page-description">'+h(settings.page_description)+'</div>':'')+'</div><div class="cs-header-actions">'+purchasesShortcut+'<button class="cs-close" data-close aria-label="إغلاق"><i class="fa fa-times"></i></button></div></div><div class="cs-balances">'+statData().map(function(b){return '<div class="cs-stat" style="--rgb:'+b.rgb+'"><div class="cs-statline">'+icon(b.icon)+'<span class="cs-statlabel">'+b.label+'</span></div><span class="cs-statvalue">'+(b.value==null?'—':n(b.value))+'</span></div>';}).join('')+'</div><nav class="cs-tabs">'+tabs.map(function(t){return '<button class="cs-tab '+(app.tab===t.slug?'active':'')+'" data-tab="'+h(t.slug)+'" data-id="'+h(t.slug)+'" style="--cat-color:'+h(t.color||'#7C3AED')+';--cat-rgb:'+h(t.glow_rgb||'124, 58, 237')+'">'+h(t.name)+'</button>';}).join('')+myTab+'</nav></header>';
 var currentCat=tabs.find(function(c){return c.slug===app.tab;});
 var body='<main class="cs-content" id="cs-content">'+(app.tab==='__my_purchases__'?renderMyPurchases():renderCategory(currentCat))+'</main>';
 $('#cody-store-shell .cs-app').html(head+body);
 var $shell=$('#cody-store-shell'),el=$shell[0];
 $shell.attr('data-appearance',appearance);
 if(currentCat){el.style.setProperty('--cs-current-color',currentCat.color||'#7C3AED');el.style.setProperty('--cs-current-rgb',currentCat.glow_rgb||'124, 58, 237');}
 else{var fallbackGlow=hexRgb((settings.design||{}).glow_color||'#7C3AED')||[124,58,237];el.style.setProperty('--cs-current-color',(settings.design||{}).glow_color||'#7C3AED');el.style.setProperty('--cs-current-rgb',fallbackGlow.join(', '));}
 if(window.CodyStoreTheme&&window.CodyStoreTheme.refresh)window.CodyStoreTheme.refresh();
 applyDesignTokens();applyContrastAccents();bindEvents();
}
window.CodyStoreSetAppearance=function(appearance){
 if(['basic','developed','professional'].indexOf(appearance)===-1)return false;
 window.CodyStoreBootstrap=window.CodyStoreBootstrap||{};
 window.CodyStoreBootstrap.appearance=appearance;
 if(app.data){app.data.settings=app.data.settings||{};app.data.settings.store_appearance=appearance;}
 var $shell=$('#cody-store-shell');if($shell.length)$shell.attr('data-appearance',appearance);
 if(app.open&&app.data)render();
 return true;
};
function row(pkg,mode,categorySlug){
 var disabled=!pkg.can_buy || !pkg.enabled || (pkg.kind==='rank' && (!pkg.grant_type||pkg.grant_type==='none'));
 var rgb=pkg.rgb||'124, 58, 237';
 var price=mode==='cash'?fmtPrice(pkg):(mode==='gold'?n(pkg.gold_cost)+' نقود':n(pkg.ruby_cost)+' جواهر');
 var badge=(pkg.popular?'<span class="cs-badge popular">'+h(pkg.badge_text||'الأكثر طلباً')+'</span>':'')+(pkg.discount_text?'<span class="cs-badge save">'+h(pkg.discount_text)+'</span>':'');
 var pair=mode==='cash'&&fmtPricePair(pkg)?'<small>'+h(fmtPricePair(pkg))+'</small>':'';
 var appearance=app.data.settings&&app.data.settings.store_appearance||'basic';
 if(appearance==='developed'||appearance==='professional'){
  var priceForeground=accentForeground(rgbHex(rgb));
  var professional=appearance==='professional';
  var cardClass='cs-product-card '+(professional?'cs-professional-card':'')+(disabled?' cs-disabled':'');
  var ornaments=professional?'<span class="cs-professional-motif" aria-hidden="true"></span><span class="cs-professional-spine" aria-hidden="true"></span>':'';
  return '<button class="'+cardClass+'" data-category="'+h(categorySlug||'')+'" data-package="'+pkg.id+'" data-mode="'+mode+'" style="--rgb:'+h(rgb)+';--price-foreground:'+priceForeground+';opacity:'+(disabled?'.62':'1')+'" '+(disabled?'aria-disabled="true"':'')+'>'+ornaments+'<span class="cs-card-badges">'+badge+'</span><span class="cs-iconbox cs-product-icon" style="--rgb:'+h(rgb)+'">'+icon(pkg.icon)+'</span><span class="cs-product-copy"><span class="cs-name">'+h(pkg.name)+'</span><span class="cs-desc">'+h(pkg.description||'')+'</span></span><span class="cs-product-price">'+h(price)+pair+'</span></button>';
 }
 return '<button class="cs-row cs-glow '+(disabled?'cs-disabled':'')+'" data-package="'+pkg.id+'" data-mode="'+mode+'" style="--rgb:'+h(rgb)+';opacity:'+(disabled?'.62':'1')+'" '+(disabled?'aria-disabled="true"':'')+'><span class="cs-row-main"><span class="cs-iconbox" style="--rgb:'+h(rgb)+'">'+icon(pkg.icon)+'</span><span class="cs-copy"><span class="cs-name-line"><span class="cs-name">'+h(pkg.name)+'</span>'+badge+'</span><span class="cs-desc">'+h(pkg.description||'')+'</span></span></span><span class="cs-price '+(disabled?'muted':'')+'" style="--rgb:'+h(rgb)+'">'+h(price)+pair+'</span></button>';
}

function packageCollection(rows,mode,categorySlug){
 var appearance=app.data.settings&&app.data.settings.store_appearance||'basic';
 var cards=rows.map(function(p){return row(p,mode||'cash',categorySlug);}).join('');
 if(appearance==='developed')return '<div class="cs-product-grid">'+cards+'</div>';
 if(appearance==='professional'){
  var grid=['coins','gems','likes'].indexOf(categorySlug)>-1;
  return '<div class="'+(grid?'cs-professional-grid':'cs-professional-list')+'">'+cards+'</div>';
 }
 return '<div class="cs-group">'+cards+'</div>';
}
function groupRows(rows,mode,categorySlug){
 var groups={};rows.forEach(function(p){var g=p.section||'';if(!groups[g])groups[g]=[];groups[g].push(p);});
 return Object.keys(groups).map(function(k){return '<section class="cs-section">'+(k?'<h3 class="cs-section-title">'+h(k)+'</h3>':'')+packageCollection(groups[k],mode||'cash',categorySlug)+'</section>';}).join('');
}
function renderCategory(cat){
 if(!cat)return '<div class="cs-empty">لا توجد تصنيفات متاحة</div>';
 var rows=cat.packages||[];
 if(!rows.length)return '<div class="cs-empty">لا توجد باقات متاحة حالياً</div>';
 var hasCash=rows.some(function(p){return (p.available_methods||[]).indexOf('cash')>-1;});
 var hasGold=rows.some(function(p){return (p.available_methods||[]).indexOf('gold')>-1;});
 var hasRuby=rows.some(function(p){return (p.available_methods||[]).indexOf('ruby')>-1;});
 var hasInternal=hasGold||hasRuby;
 var mode=app.sub[cat.slug]||(hasCash?'cash':(hasGold?'gold':'ruby'));
 if(mode==='internal')mode=hasGold?'gold':'ruby';
 if(mode==='gold'&&!hasGold)mode=hasRuby?'ruby':(hasCash?'cash':'gold');
 if(mode==='ruby'&&!hasRuby)mode=hasGold?'gold':(hasCash?'cash':'ruby');
 if(mode!=='cash'&&!hasInternal)mode='cash';
 if(mode==='cash'&&!hasCash&&hasInternal)mode=hasGold?'gold':'ruby';
 app.sub[cat.slug]=mode==='gold'||mode==='ruby'?'internal':mode;
 var switcher=(!cat.enabled?'<div class="cs-empty">هذا التصنيف متوقف مؤقتاً؛ لا يمكن تنفيذ الشراء منه.</div>':'');
 if(hasCash&&hasInternal){
   switcher='<div class="cs-subtabs '+(cat.slug==='likes'?'like':'')+'" style="--accent-rgb:'+h(cat.glow_rgb||'124, 58, 237')+';--accent-color:'+h(cat.color||'#7C3AED')+'"><button data-sub="cash" class="'+(mode==='cash'?'active':'')+'">شراء نقدي</button><button data-sub="internal" class="'+(mode!=='cash'?'active':'')+'">'+((cat.slug==='levels'||cat.slug==='likes')?'شراء بنقود الشات':'شراء داخلي')+'</button></div>';
 }
 if(mode==='cash'){
   var cashRows=rows.filter(function(p){return (p.available_methods||[]).indexOf('cash')>-1;});
   return switcher+(cashRows.length?groupRows(cashRows,'cash',cat.slug):'<div class="cs-empty">لا توجد باقات نقدية مفعلة في هذا التصنيف</div>');
 }
 var innerMode=mode;
 if(mode==='internal'){
   innerMode=app.inner[cat.slug]||(hasGold?'gold':'ruby');
   if(innerMode==='gold'&&!hasGold)innerMode='ruby';
   if(innerMode==='ruby'&&!hasRuby)innerMode='gold';
   app.inner[cat.slug]=innerMode;
 }
 var innerTabs='';
 if(hasGold&&hasRuby){innerTabs='<div class="cs-subtabs cs-inner-tabs" style="--accent-rgb:'+h(cat.glow_rgb||'124, 58, 237')+';--accent-color:'+h(cat.color||'#7C3AED')+'"><button data-inner="gold" class="'+(innerMode==='gold'?'active':'')+'">الشراء بالذهب</button><button data-inner="ruby" class="'+(innerMode==='ruby'?'active':'')+'">الشراء بالياقوت</button></div>';}
 var internalRows=rows.filter(function(p){return (p.available_methods||[]).indexOf(innerMode)>-1;});
 var bal=app.data.balances||{},balance=innerMode==='gold'?bal.coins:bal.gems,unit=innerMode==='gold'?'نقود':'جواهر';
 var banner='<div class="cs-banner '+(cat.slug==='likes'?'like':'')+'" style="--accent-rgb:'+h(cat.glow_rgb||'124, 58, 237')+'"><div><small>رصيدك من '+unit+'</small><strong>'+n(balance)+' <span style="font-size:11px">'+unit+'</span></strong></div><span class="cs-hint-pill">شراء مباشر من رصيد الشات</span></div>';
 var internalView=packageCollection(internalRows,innerMode,cat.slug);return switcher+innerTabs+banner+(internalRows.length?internalView:'<div class="cs-empty">لا توجد باقات بهذه الطريقة في هذا التصنيف</div>');
}
function myStatus(o){if(o.execution_status==='completed')return ['تم التنفيذ','success'];if(o.payment_status==='rejected')return ['مرفوض','failed'];if(o.execution_status==='failed')return ['فشل التنفيذ','failed'];if(o.status==='pending_review')return ['بانتظار مراجعة الإدارة','pending'];if(o.payment_status==='pending')return ['بانتظار الدفع أو المراجعة','pending'];return ['قيد المعالجة','pending'];}
function renderMyPurchases(){var all=app.myOrders||[],cash=all.filter(function(o){return o.payment_method==='cash';}),wallet=all.filter(function(o){return o.payment_method==='gold'||o.payment_method==='ruby';});var s=app.data.settings||{};if(app.myMode==='cash'&&Number(s.my_purchases_cash_enabled)===0&&Number(s.my_purchases_wallet_enabled)!==0)app.myMode='wallet';if(app.myMode==='wallet'&&Number(s.my_purchases_wallet_enabled)===0&&Number(s.my_purchases_cash_enabled)!==0)app.myMode='cash';var rows=app.myMode==='cash'?cash:wallet;var tabs='';if(Number(s.my_purchases_cash_enabled)!==0)tabs+='<button class="cs-subtab '+(app.myMode==='cash'?'active':'')+'" data-my-mode="cash">الشراء النقدي</button>';if(Number(s.my_purchases_wallet_enabled)!==0)tabs+='<button class="cs-subtab '+(app.myMode==='wallet'?'active':'')+'" data-my-mode="wallet">محفظة الشات</button>';if(!app.myOrdersLoaded)return '<div class="cs-empty">جارٍ تحميل مشترياتك...</div>';var items=rows.map(function(o){var snap=o.snapshot||{},st=myStatus(o),method=o.payment_method==='gold'?'نقود الشات':(o.payment_method==='ruby'?'ياقوت الشات':(o.payment_method_name||o.payment_channel||'دفع نقدي'));var unit=snap.product_type==='levels'?'مستوى':(snap.product_type==='likes'?'إعجاب':(snap.product_type==='ruby'?'جوهرة':(snap.product_type==='gold'?'نقود':(snap.product_type==='rank'?'رتبة':''))));var price=o.payment_method==='cash'?n(Number(o.price_amount||0).toFixed(2))+' '+(o.currency==='USD'?'USD':'ر.س'):n(o.price_amount)+' '+(o.payment_method==='gold'?'نقود':'جواهر');var meta=o.payment_method==='cash'?'وسيلة الدفع: '+method: 'طريقة الشراء: '+method;var detail=o.execution_error?'<small class="cs-history-error">'+h(o.execution_error)+'</small>':'';return '<article class="cs-history-item"><div class="cs-history-top"><b>'+h(snap.name||'باقة متجر')+'</b><span class="cs-history-state '+st[1]+'">'+st[0]+'</span></div><div class="cs-history-meta"><span>'+h(price)+'</span><span>'+h(meta)+'</span></div><div class="cs-history-meta"><span>الكمية: '+n(o.quantity)+(unit?' '+h(unit):'')+'</span><span>الطلب: <b dir="ltr">'+h(o.order_no)+'</b></span><span>'+h(new Date(Number(o.created_at)*1000).toLocaleString())+'</span></div>'+(o.is_gift?'<div class="cs-history-gift">إهداء إلى: '+h(o.recipient_name||'عضو')+'</div>':'')+detail+(o.payment_reference?'<small class="cs-history-error">مرجع الدفع: '+h(o.payment_reference)+'</small>':'')+'</article>';}).join('');return '<div class="cs-my-purchases"><div class="cs-subtabs cs-history-tabs">'+tabs+'</div>'+(items||'<div class="cs-empty">لا توجد عمليات في هذا القسم حتى الآن</div>')+'</div>';}
function loadMyOrders(){if(!app.data||Number(app.data.settings.my_purchases_enabled)===0)return;post(ACTION,{action:'my_orders'}).done(function(r){if(r&&r.ok){app.myOrders=r.orders||[];app.myOrdersLoaded=true;if(app.tab==='__my_purchases__')render();}else{app.myOrders=[];app.myOrdersLoaded=true;if(app.tab==='__my_purchases__')render();toast(r&&r.message||'تعذر تحميل مشترياتك');}}).fail(function(){app.myOrders=[];app.myOrdersLoaded=true;if(app.tab==='__my_purchases__')render();toast('تعذر تحميل مشترياتك');});}

function findPackage(id){var out=null;(app.data.categories||[]).some(function(c){return (c.packages||[]).some(function(p){if(Number(p.id)===Number(id)){out=p;return true;}return false;});});return out;}
function methodList(pkg){var methods=(app.data.methods||[]).filter(function(m){var c=m.config||{};var currencies=c.currencies||[];if(currencies.length&&currencies.indexOf(pkg.currency)===-1)return false;if(c.categories&&c.categories.length&&c.categories.indexOf(pkg.category)===-1)return false;if(c.package_keys&&c.package_keys.length&&c.package_keys.indexOf(pkg.key)===-1)return false;if(c.allowed_ranks&&c.allowed_ranks.length&&c.allowed_ranks.map(Number).indexOf(Number(app.data.user.rank))===-1)return false;return true;});return methods;}
function showCheckout(pkg,mode){app.selected=pkg;app.payment=mode==='cash'?'':mode;app.gift=false;app.recipient=app.data.user;app.purchaseQuantity=1;app.requestKey=key();var methods=mode==='cash'?methodList(pkg):[];var appData=app.data;var bal=appData.balances||{},qcfg=pkg.purchase||{},showQty=Number(qcfg.allow_multiple)===1&&(Number(qcfg.max_quantity||1)>1||Number(qcfg.gift_max_quantity||1)>1);var body='<div class="cs-modal open" id="cs-checkout" style="--accent-rgb:'+h(pkg.rgb||'124, 58, 237')+'"><div class="cs-backdrop" data-dismiss></div><div class="cs-sheet"><div class="cs-modal-head"><div style="display:flex;align-items:center;gap:8px"><button class="cs-mini-btn" data-dismiss><i class="fa fa-chevron-right"></i></button><h3>إتمام الطلب</h3></div><button class="cs-mini-btn" data-dismiss><i class="fa fa-times"></i></button></div><div class="cs-summary cs-glow" style="--rgb:'+h(pkg.rgb)+'"><div class="cs-row-main"><span class="cs-iconbox" style="--rgb:'+h(pkg.rgb)+'">'+icon(pkg.icon)+'</span><span class="cs-copy"><span class="cs-name">'+h(pkg.name)+'</span><span class="cs-desc">'+h(pkg.description||'')+'</span></span></div><div class="cs-priceblock"><b id="cs-modal-total" style="font-size:14px">'+(mode==='cash'?h(fmtPrice(pkg)):h(mode==='gold'?n(pkg.gold_cost)+' نقود':n(pkg.ruby_cost)+' جواهر'))+'</b>'+(mode==='cash'?'<small id="cs-modal-pair">'+h(fmtPricePair(pkg))+'</small>':'')+'</div></div>'+(showQty?'<div class="cs-quantity-row"><span>عدد الباقات</span><input id="cs-quantity" class="cs-field" type="number" min="'+Number(qcfg.min_quantity||1)+'" max="'+Number(qcfg.max_quantity||1)+'" value="1" inputmode="numeric"><small id="cs-quantity-total"></small></div>':'')+'<div class="cs-info-grid"><div class="cs-info-box"><small>الحساب</small><span>'+h(appData.user.name)+' · #'+appData.user.id+'</span></div><div class="cs-info-box"><small>نوع العملية</small><span>'+h(mode==='cash'?'دفع خارجي':moneyKind(mode))+'</span></div></div>';
 if(pkg.kind==='rank' && pkg.config && pkg.config.terms){body+='<div class="cs-note">'+h(pkg.config.terms)+'</div>';}
 if(pkg.gift_enabled && appData.settings.gift_enabled){body+='<label class="cs-check" style="display:flex;align-items:center;gap:7px;margin:8px 0;font-size:11.5px"><input id="cs-gift-toggle" type="checkbox"> إهداء الباقة لعضو آخر</label><div id="cs-gift-search" style="display:none"><input class="cs-field" id="cs-member-query" placeholder="ابحث باسم العضو..."><div id="cs-member-results" class="cs-member-list"></div></div>';}
 if(mode==='cash'){
 body+='<div class="cs-section-title">طريقة الدفع</div><div class="cs-method-list">'+methods.map(function(m){return '<label class="cs-method" data-method="'+h(m.key)+'"><div class="cs-method-main"><span class="cs-method-icon" style="background:'+h(m.color||'#f1f5f9')+'">'+icon(m.icon)+'</span><span><span class="cs-method-name">'+h(m.name)+'</span><span class="cs-method-desc">'+h(m.description||'')+'</span></span></div><input class="cs-radio" type="radio" name="cs-payment" value="'+h(m.key)+'"></label>';}).join('')+'</div>'+(methods.length?'':'<div class="cs-empty">لا توجد وسيلة دفع مفعلة ومناسبة لهذه الباقة</div>')+'<button class="cs-action cs-wide" id="cs-create-order" '+(methods.length?'':'disabled')+'>إنشاء الطلب ومتابعة الدفع</button>';
 }else{
 var cost=mode==='gold'?pkg.gold_cost:pkg.ruby_cost,avail=mode==='gold'?bal.coins:bal.gems;
 body+='<div class="cs-confirm-box"><div class="cs-confirm-row"><span>الباقة</span><b>'+h(pkg.name)+'</b></div><div class="cs-confirm-row"><span>الرصيد المستخدم</span><b>'+h(moneyKind(mode))+'</b></div><div class="cs-confirm-row"><span>التكلفة</span><b id="cs-total-cost">'+n(cost)+'</b></div><div class="cs-confirm-row"><span>الرصيد الحالي</span><b>'+n(avail)+'</b></div><div class="cs-confirm-row"><span>المتبقي بعد العملية</span><b id="cs-total-after" class="cs-balance-after '+(avail>=cost?'positive':'negative')+'">'+n(Math.max(0,avail-cost))+'</b></div></div><button class="cs-action cs-wide" id="cs-confirm-buy" '+(avail>=cost?'':'disabled')+'>تأكيد الشراء</button>';
 }
 body+='</div></div>';$('#cody-store-shell').append(body);applyContrastAccents();bindModal(pkg,mode,methods);
}
function syncPurchaseQuantity(pkg,mode){
 var $q=$('#cs-checkout #cs-quantity'),cfg=pkg.purchase||{},min=app.gift?Number(cfg.gift_min_quantity||cfg.min_quantity||1):Number(cfg.min_quantity||1),max=app.gift?Number(cfg.gift_max_quantity||cfg.max_quantity||1):Number(cfg.max_quantity||1);
 if(!Number(cfg.allow_multiple)||pkg.kind==='rank') {min=1;max=1;}
 if($q.length){$q.attr({min:min,max:max});var v=parseInt($q.val(),10);if(!Number.isFinite(v))v=min;v=Math.max(min,Math.min(max,v));$q.val(v);app.purchaseQuantity=v;}
 else app.purchaseQuantity=1;
 var count=app.purchaseQuantity||1,totalAmount=Number(pkg.amount||0)*count;
 $('#cs-quantity-total').text('الإجمالي: '+n(totalAmount));
 var base=mode==='cash'?Number(pkg.cash_price||0):(mode==='gold'?Number(pkg.gold_cost||0):Number(pkg.ruby_cost||0));
 var total=base*count;
 if(mode==='cash'){$('#cs-modal-total').text(n(total.toFixed(2))+' '+(pkg.currency==='USD'?'$':'ر.س'));$('#cs-modal-pair').text(fmtPricePair(pkg,q));}
 else {$('#cs-modal-total').text(n(total)+' '+(mode==='gold'?'نقود':'جواهر'));$('#cs-total-cost').text(n(total));var bal=app.data.balances||{},available=mode==='gold'?Number(bal.coins||0):Number(bal.gems||0);$('#cs-total-after').text(n(Math.max(0,available-total))).toggleClass('positive',available>=total).toggleClass('negative',available<total);$('#cs-confirm-buy').prop('disabled',available<total);}
}
function bindModal(pkg,mode,methods){var $modal=$('#cs-checkout');syncPurchaseQuantity(pkg,mode);$modal.on('click','[data-dismiss],.cs-backdrop',function(){$modal.remove();});$modal.on('change','#cs-gift-toggle',function(){app.gift=this.checked;$('#cs-gift-search').toggle(app.gift);if(!app.gift){app.recipient=app.data.user;}syncPurchaseQuantity(pkg,mode);});$modal.on('input change','#cs-quantity',function(){syncPurchaseQuantity(pkg,mode);});$modal.on('input','#cs-member-query',function(){var q=this.value.trim(),seq=++app.searchSeq;clearTimeout(app.searchTimer);if(q.length<2){$('#cs-member-results').empty();return;}app.searchTimer=setTimeout(function(){post(API,{action:'search_members',term:q}).done(function(r){if(seq!==app.searchSeq)return;var list=r&&r.members||[];$('#cs-member-results').html(list.length?list.map(function(u){return '<button class="cs-member '+(app.recipient&&app.recipient.id===u.id&&app.gift?'selected':'')+'" data-recipient="'+u.id+'"><img src="'+h(u.avatar)+'" alt=""><span><b>'+h(u.name)+'</b><small class="cs-member-meta">#'+u.id+' · '+h(u.rank_name||'عضو')+'</small></span></button>';}).join(''):'<div class="cs-empty" style="grid-column:1/-1">لا توجد نتائج</div>');}).fail(function(){toast('تعذر البحث عن الأعضاء');});},260);});$modal.on('click','[data-recipient]',function(){var id=Number($(this).data('recipient'));post(API,{action:'search_members',term:$('#cs-member-query').val()}).done(function(r){var u=(r.members||[]).find(function(x){return Number(x.id)===id;});if(u){app.recipient=u;$('#cs-member-results .cs-member').removeClass('selected');$('#cs-member-results [data-recipient="'+id+'"]').addClass('selected');toast('تم اختيار '+u.name);}});});
 $modal.on('change','input[name="cs-payment"]',function(){$modal.find('.cs-method').removeClass('active');$(this).closest('.cs-method').addClass('active');app.payment=this.value;});
 $modal.on('click','#cs-confirm-buy',function(){var recipient=app.gift?(app.recipient&&app.recipient.id):app.data.user.id;if(app.gift&&(!recipient||recipient===app.data.user.id)){toast('اختر عضواً لاستلام الهدية');return;}var $btn=$(this).prop('disabled',true).text('جارٍ التنفيذ...');post(ACTION,{action:'internal_buy',package_id:pkg.id,method:mode,recipient_id:recipient,request_key:app.requestKey,quantity:app.purchaseQuantity||1}).done(function(r){if(r&&r.ok){$modal.remove();toast(r.message||'تمت العملية بنجاح');load();if(app.myOrdersLoaded)loadMyOrders();}else{$btn.prop('disabled',false).text('تأكيد الشراء');toast(r&&r.message||'تعذر تنفيذ العملية');}}).fail(function(){$btn.prop('disabled',false).text('تأكيد الشراء');toast('تعذر الاتصال بالخادم');});});
 $modal.on('click','#cs-create-order',function(){if(!app.payment){toast('اختر وسيلة الدفع أولاً');return;}var recipient=app.gift?(app.recipient&&app.recipient.id):app.data.user.id;if(app.gift&&(!recipient||recipient===app.data.user.id)){toast('اختر عضواً لاستلام الهدية');return;}var $btn=$(this).prop('disabled',true).text('جارٍ إنشاء الطلب...');post(ACTION,{action:'cash_create',package_id:pkg.id,method_key:app.payment,recipient_id:recipient,request_key:app.requestKey,quantity:app.purchaseQuantity||1}).done(function(r){if(r&&r.ok){app.order=r.data;renderPaymentResult(r.data);if(app.myOrdersLoaded)loadMyOrders(); }else{$btn.prop('disabled',false).text('إنشاء الطلب ومتابعة الدفع');toast(r&&r.message||'تعذر إنشاء الطلب');}}).fail(function(){$btn.prop('disabled',false).text('إنشاء الطلب ومتابعة الدفع');toast('تعذر الاتصال بالخادم');});});
}
function paymentUrl(m,c,order){var raw='',actions=Array.isArray(c.actions)?c.actions:['copy_number','open_whatsapp','open_url','open_app','copy_wallet','copy_account','show_qr','show_details'];if(m.key==='whatsapp'&&c.whatsapp_number&&actions.indexOf('open_whatsapp')>-1){var phone=String(c.whatsapp_number).replace(/[^0-9]/g,'');var msg=(c.whatsapp_text||'مرحباً، أريد تأكيد الطلب {order_no}').replace('{order_no}',order.order_no).replace('{package}',app.selected.name).replace('{amount}',order.amount).replace('{currency}',order.currency);raw='https://wa.me/'+phone+'?text='+encodeURIComponent(msg);}else if(m.key==='paypal'&&actions.indexOf('open_url')>-1)raw=c.paypal_url||'';if(!raw&&(actions.indexOf('open_url')>-1||actions.indexOf('open_app')>-1))raw=c.payment_url||'';return /^(https?:|whatsapp:|tel:|paypal:)/i.test(raw)?raw:'';}
function renderPaymentResult(order){var m=(app.data.methods||[]).find(function(x){return x.key===order.method_key;})||{},c=m.config||{};var actions='',detail='';if(m.key==='whatsapp'){detail='<div><b>رقم واتساب:</b> '+h(c.whatsapp_number||'لم يحدد المسؤول الرقم')+'</div>';}
 if(m.key==='paypal'){detail='<div><b>المستفيد:</b> '+h(c.beneficiary||c.paypal_email||'')+'</div><div><b>البريد:</b> '+h(c.paypal_email||'')+'</div>';}
 if(m.key==='usdt'){detail='<div><b>الشبكة:</b> '+h(c.network||'TRC20')+'</div><div><b>عنوان المحفظة:</b><br><b dir="ltr">'+h(c.wallet_address||'')+'</b></div>'; }if(c.account_number)detail+='<div><b>رقم الحساب:</b> '+h(c.account_number)+'</div>';if(c.iban)detail+='<div><b>IBAN:</b> '+h(c.iban)+'</div>';if(c.account_holder)detail+='<div><b>صاحب الحساب:</b> '+h(c.account_holder)+'</div>';if(c.phone_number)detail+='<div><b>رقم الهاتف:</b> '+h(c.phone_number)+'</div>';
 detail+='<div style="margin-top:7px">'+h(c.instructions||'يرجى إتمام التحويل ثم إرسال رقم العملية للمراجعة.')+'</div>';
 var enabledActions=Array.isArray(c.actions)?c.actions:['copy_number','open_whatsapp','open_url','open_app','copy_wallet','copy_account','show_qr','show_details'];if(c.whatsapp_number&&enabledActions.indexOf('copy_number')>-1)actions+='<button data-copy="'+h(c.whatsapp_number)+'">نسخ الرقم</button>';if(c.wallet_address&&enabledActions.indexOf('copy_wallet')>-1)actions+='<button data-copy="'+h(c.wallet_address)+'">نسخ عنوان المحفظة</button>';if(c.paypal_email&&enabledActions.indexOf('copy_account')>-1)actions+='<button data-copy="'+h(c.paypal_email)+'">نسخ البريد</button>';if(c.account_number&&enabledActions.indexOf('copy_account')>-1)actions+='<button data-copy="'+h(c.account_number)+'">نسخ رقم الحساب</button>';if(c.iban&&enabledActions.indexOf('copy_account')>-1)actions+='<button data-copy="'+h(c.iban)+'">نسخ IBAN</button>';if(c.phone_number&&enabledActions.indexOf('copy_number')>-1)actions+='<button data-copy="'+h(c.phone_number)+'">نسخ رقم الهاتف</button>';var url=paymentUrl(m,c,order);if(url)actions+='<button data-open="'+h(url)+'">'+(enabledActions.indexOf('open_app')>-1?'فتح تطبيق الدفع':'فتح وسيلة الدفع')+'</button>';if(c.qr_path&&enabledActions.indexOf('show_qr')>-1)detail+='<img src="'+h(c.qr_path)+'" style="width:130px;height:130px;object-fit:contain;display:block;margin:8px auto" alt="QR">';if(enabledActions.indexOf('show_details')<0)detail='';
 var box='<div class="cs-note"><b>تم إنشاء الطلب '+h(order.order_no)+'</b><br>الحالة: بانتظار تأكيد الدفع من الإدارة. لم يتم منح المنتج بعد.</div><div class="cs-payment-info">'+detail+'<div class="cs-payment-actions">'+actions+'</div></div><label class="cs-reference-label">رقم التحويل / TXID / مرجع الدفع</label><input class="cs-field" id="cs-reference" placeholder="أدخل مرجع العملية بعد التحويل"><button class="cs-action cs-wide" id="cs-send-reference">إرسال المرجع للمراجعة</button>';
 $('#cs-checkout .cs-sheet').append(box);$('#cs-checkout #cs-create-order').remove();$('#cs-checkout .cs-method-list').remove();$('#cs-checkout .cs-section-title').remove();$('#cs-checkout .cs-sheet').off('click.storepay').on('click.storepay','[data-copy]',function(){copyText($(this).data('copy'));}).on('click.storepay','[data-open]',function(){window.open($(this).data('open'),'_blank','noopener');}).on('click.storepay','#cs-send-reference',function(){var ref=$('#cs-reference').val().trim();if(!ref){toast('أدخل مرجع الدفع');return;}post(ACTION,{action:'submit_reference',order_no:order.order_no,reference:ref}).done(function(r){toast(r&&r.message||'تم إرسال المرجع');if(r&&r.ok){$('#cs-send-reference').prop('disabled',true).text('تم إرسال المرجع');}}).fail(function(){toast('تعذر إرسال المرجع');});});}
function copyText(text){if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(String(text)).then(function(){toast('تم النسخ');}).catch(function(){fallbackCopy(text);});else fallbackCopy(text);}function fallbackCopy(text){var el=document.createElement('textarea');el.value=text;el.style.position='fixed';el.style.opacity='0';document.body.appendChild(el);el.select();try{document.execCommand('copy');toast('تم النسخ');}catch(e){toast('تعذر النسخ');}document.body.removeChild(el);}
function bindEvents(){$('#cody-store-shell').off('click.store').on('click.store','[data-close]',close).on('click.store','[data-tab]',function(){app.tab=$(this).data('tab');render();if(app.tab==='__my_purchases__')loadMyOrders();}).on('click.store','[data-sub]',function(){app.sub[app.tab]=$(this).data('sub');render();}).on('click.store','[data-inner]',function(){app.inner[app.tab]=$(this).data('inner');render();}).on('click.store','[data-my-mode]',function(){app.myMode=$(this).data('my-mode');render();}).on('click.store','[data-package]',function(){var pkg=findPackage($(this).data('package'));if(!pkg)return;if($(this).attr('aria-disabled')==='true'){toast(pkg.kind==='rank'&&(!pkg.grant_type||pkg.grant_type==='none')?'لم يحدد المسؤول قوة رتبة CodyChat لهذه الباقة':'هذه الباقة غير متاحة للشراء');return;}var mode=$(this).data('mode');showCheckout(pkg,mode);});}
$(window).off('codyStoreThemeChange.store').on('codyStoreThemeChange.store',function(){applyDesignTokens();applyContrastAccents();});
$(document).on('click.codyStore','#cs-store-menu',function(e){e.preventDefault();e.stopPropagation();open();});$(document).on('contextmenu.codyStore dragstart.codyStore selectstart.codyStore','#cody-store-shell img,#cody-store-shell .cs-iconbox,#cody-store-shell .cs-stat',function(e){e.preventDefault();return false;});$(document).on('keydown.codyStore',function(e){if(!app.open)return;var keyName=(e.key||'').toLowerCase();if(e.key==='F12'||(e.ctrlKey&&['u','s','p'].indexOf(keyName)>-1)||(e.ctrlKey&&e.shiftKey&&['i','j','c'].indexOf(keyName)>-1)){e.preventDefault();e.stopPropagation();}});$(function(){insertMenu();var target=document.getElementById('left_menu_content')||document.getElementById('left_main_content');if(target&&window.MutationObserver){var obs=new MutationObserver(function(){if(!$('#cs-store-menu').length)insertMenu();});obs.observe(target,{childList:true,subtree:true});}});
})(jQuery);
