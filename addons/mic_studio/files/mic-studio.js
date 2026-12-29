(function () {
  'use strict';
  const root = document.getElementById('ccmx-root');
  if (!root || root.dataset.initialized === '1') return;
  root.dataset.initialized = '1';

  const API = root.dataset.api;
  const TOKEN = root.dataset.token;
  const USER_ID = Number(root.dataset.user || 0);
  const el = id => document.getElementById(id);
  const escapeHTML = value => String(value == null ? '' : value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const iconMic = muted => muted
    ? '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M9 9v2a3 3 0 0 0 5.12 2.12M15 9V5a3 3 0 0 0-5.8-1M5 11a7 7 0 0 0 12.1 4.8M19 11a7 7 0 0 1-.5 2.6M12 18v3m-4 0h8M3 3l18 18"/></svg>'
    : '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M12 14a3 3 0 0 0 3-3V5a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3z"/><path d="M19 11h-1.7c0 3-2.54 5.1-5.3 5.1S6.7 14 6.7 11H5c0 3.41 2.72 6.23 6 6.72V21h2v-3.28c3.28-.49 6-3.31 6-6.72z"/></svg>';

  let state = null;
  let currentRoom = Number(root.dataset.room || 0);
  let currentSession = '';
  let modeStep = 0;
  let compact = false;
  let selectedMember = null;
  let voiceRoom = null;
  let voiceTrack = null;
  let voiceRole = '';
  let voiceMuted = false;
  let musicRoom = null;
  let musicLocalTrack = null;
  let musicSourceStream = null;
  let musicSource = null;
  let musicObjectUrl = null;
  let musicAudioContext = null;
  let musicMediaSource = null;
  let musicId = 0;
  let pollTimer = null;
  let pauseCountdownTimer = null;
  let audioAdaptTimer = null;
  let currentPublishedAudioBitrate = 0;
  let currentPublishedAudioDtx = true;
  let lastAudioProfileSignature = '';
  let audioSettingsRetryAt = 0;
  let audioAdaptBusy = false;
  let toastTimer = null;
  let remoteVoiceVolume = 0.96;
  let remoteMusicVolume = 0.40;
  let remoteVoiceMuted = false;
  let livekitLoading = null;
  let lastMemberRole = '';
  let lastMeMuted = false;
  const speakingIds = new Set();
  const codyModalSelectors = ['#small_modal','#large_modal','#over_modal','#over_emodal','#top_modal'];
  const codyOtherSurfaces = ['#side_menu','#chat_left','#chat_right.cright2','#chat_left_menu','#chat_main_menu','#setting_menu','#room_options_menu','#status_menu','#friends_menu','#notification_menu','#report_menu','#av_menu','#container_call','#container_stream','#container_stream_audio','#call_request'];
  const nonChatPanelOptions = ['#friends_option','#staff_option','#gcall_option','#search_option'];
  const codySurfaceSelector = [...codyModalSelectors,...codyOtherSurfaces,...nonChatPanelOptions,'#private_center','.sysmenu'].join(',');
  let codySurfaceObserver = null;
  let codyTreeObserver = null;
  let codyChatResizeObserver = null;
  const observedCodySurfaces = new WeakSet();
  function positionRootToChat(){
    const chat=document.querySelector('#chat_center');
    if(!chat)return;
    const rect=chat.getBoundingClientRect();
    const offset=Math.max(0,window.innerWidth-rect.right);
    const width=Math.max(0,rect.width-10);
    const rightValue=`${Math.round(offset*100)/100}px`;
    const widthValue=`${Math.round(width*100)/100}px`;
    if(root.style.getPropertyValue('--ccmx-chat-right-offset')!==rightValue)root.style.setProperty('--ccmx-chat-right-offset',rightValue);
    if(root.style.getPropertyValue('--ccmx-chat-width')!==widthValue)root.style.setProperty('--ccmx-chat-width',widthValue);
  }
  function isVisibleSurface(node){
    if(!node || !node.isConnected) return false;
    const style=window.getComputedStyle(node);
    return style.display!=='none' && style.visibility!=='hidden' && Number(style.opacity||1)>0.02 && node.getClientRects().length>0;
  }
  function watchCodySurface(node){
    if(!node || node.nodeType!==1 || observedCodySurfaces.has(node) || !codySurfaceObserver) return;
    observedCodySurfaces.add(node);
    codySurfaceObserver.observe(node,{attributes:true,attributeFilter:['class','style','hidden']});
  }
  function scanCodySurfaceTree(node){
    if(!node || node.nodeType!==1) return false;
    let found=false;
    if(node.matches && node.matches(codySurfaceSelector)){watchCodySurface(node);found=true;}
    if(node.querySelectorAll){
      const matches=node.querySelectorAll(codySurfaceSelector);
      matches.forEach(watchCodySurface);
      if(matches.length)found=true;
    }
    return found;
  }
  function syncPublicChatSurface(){
    positionRootToChat();
    const notPublicPage = typeof window.curPage !== 'undefined' && window.curPage !== 'chat';
    const modalOpen=codyModalSelectors.some(sel=>isVisibleSurface(document.querySelector(sel)));
    const otherSurfaceOpen=codyOtherSurfaces.some(sel=>isVisibleSurface(document.querySelector(sel)));
    const floatMenuOpen=Array.from(document.querySelectorAll('.sysmenu')).some(isVisibleSurface);
    const privatePane=document.querySelector('#private_center');
    const privateOpen=!!privatePane && !privatePane.classList.contains('privhide') && isVisibleSurface(privatePane);
    const nonChatPanelOpen=nonChatPanelOptions.some(sel=>{const node=document.querySelector(sel);return !!node && node.classList.contains('bselected');});
    root.classList.toggle('ccmx-modal-hidden',notPublicPage || modalOpen || otherSurfaceOpen || floatMenuOpen || privateOpen || nonChatPanelOpen);
  }
  if(window.MutationObserver && document.documentElement){
    codySurfaceObserver=new MutationObserver(syncPublicChatSurface);
    document.querySelectorAll(codySurfaceSelector).forEach(watchCodySurface);
    // Watch the mobile sidebar container itself: CodyChat changes its class when the drawer opens.
    watchCodySurface(document.querySelector('#chat_right'));
    codyTreeObserver=new MutationObserver(records=>{
      let surfaceChanged=false;
      records.forEach(record=>{
        record.addedNodes.forEach(node=>{if(scanCodySurfaceTree(node))surfaceChanged=true;});
        record.removedNodes.forEach(node=>{
          if(node.nodeType===1 && ((node.matches && node.matches(codySurfaceSelector)) || (node.querySelector && node.querySelector(codySurfaceSelector))))surfaceChanged=true;
        });
      });
      if(surfaceChanged)syncPublicChatSurface();
    });
    codyTreeObserver.observe(document.documentElement,{subtree:true,childList:true});
    const chatCenter=document.querySelector('#chat_center');
    if(chatCenter && window.ResizeObserver){
      codyChatResizeObserver=new ResizeObserver(positionRootToChat);
      codyChatResizeObserver.observe(chatCenter);
    }
  }
  window.addEventListener('resize',positionRootToChat,{passive:true});
  syncPublicChatSurface();

  function api(op, params = {}, file = null) {
    let body;
    if (file) {
      body = new FormData();
      body.append('token', TOKEN);
      body.append('op', op);
      Object.keys(params).forEach(k => body.append(k, params[k]));
      body.append('song', file);
    } else {
      body = new URLSearchParams({ token: TOKEN, op });
      Object.entries(params).forEach(([k, v]) => body.set(k, typeof v === 'object' ? JSON.stringify(v) : String(v)));
    }
    return fetch(API, { method: 'POST', body, credentials: 'same-origin', cache: 'no-store' })
      .then(r => r.json())
      .then(result => {
        if (!result || result.ok !== true) throw new Error(result && result.message ? result.message : 'تعذر تنفيذ العملية.');
        return result.data || {};
      });
  }

  async function loadLiveKit() {
    if (window.LivekitClient) return window.LivekitClient;
    if (!livekitLoading) {
      livekitLoading = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'addons/mic_studio/files/livekit-client.js';
        script.onload = () => window.LivekitClient ? resolve(window.LivekitClient) : reject(new Error('لم يتم تحميل مكتبة WebRTC.'));
        script.onerror = () => reject(new Error('تعذر تحميل مكتبة WebRTC المستقلة.'));
        document.head.appendChild(script);
      });
    }
    return livekitLoading;
  }

  function toast(message) {
    const target = el('toastPill');
    if (!target) return;
    target.textContent = String(message || '');
    target.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => target.classList.remove('show'), 2500);
  }

  function closeSheets() {
    ['settingsSheet','listenersSheet','speakersSheet','userSheet'].forEach(id => {
      const sheet = el(id);
      if (sheet) { sheet.classList.remove('open'); sheet.setAttribute('aria-hidden','true'); }
    });
    const backdrop = el('sheetBackdrop');
    if (backdrop) backdrop.classList.remove('open');
  }
  function openSheet(id) {
    closeSheets();
    const sheet = el(id);
    if (sheet) { sheet.classList.add('open'); sheet.setAttribute('aria-hidden','false'); }
  }

  function collapseToPill() {
    closeSheets();
    const panel = el('micPanel');
    panel.classList.add('hidden');
    root.classList.add('ccmx-collapsed');
    el('collapsedPill').classList.remove('hidden');
    renderMicPauseBanner();
  }
  function expandPanel() {
    el('collapsedPill').classList.add('hidden');
    root.classList.remove('ccmx-collapsed');
    el('micPanel').classList.remove('hidden');
    applyMode();
    render();
  }

  function applyVisual() {
    if (!state || !state.global || !state.global.visual) return;
    const v = state.global.visual;
    const css = root.style;
    css.setProperty('--card-max-w', `${Number(v.width || 460)}px`);
    css.setProperty('--slot-size', `${Number(v.seatSize || 46)}px`);
    css.setProperty('--ctrl-size', `${Number(v.controlSize || 31)}px`);
    css.setProperty('--primary-royal', v.primary || '#4f46e5');
    css.setProperty('--violet-base', v.violet || '#7c3aed');
    css.setProperty('--obsidian', v.dark || '#18142c');
    css.setProperty('--transition-smooth', '.24s cubic-bezier(.22,1,.36,1)');
    css.setProperty('--ccmx-panel-top', `${Number(v.top || 55)}px`);
    css.setProperty('--ccmx-panel-right', `${Number(v.right ?? 5)}px`);
    css.setProperty('--ccmx-mini-right', `${Number(v.miniRight ?? 5)}px`);
    css.setProperty('--ccmx-music-height', `${Number(v.musicBarHeight || 36)}px`);
    css.setProperty('--ccmx-pause-height', `${Number(v.pauseBannerHeight || 34)}px`);
    const speed = v.pulse_speed === 'fast' ? 1.1 : (v.pulse_speed === 'normal' ? 1.8 : 2.6);
    css.setProperty('--ccmx-pulse-cycle', `${speed}s`);
    root.classList.toggle('ccmx-pulse-off', v.pulse_enabled === false);
    root.classList.toggle('ccmx-pulse-soft', v.pulse_strength !== 'strong');
    root.classList.toggle('ccmx-pulse-strong', v.pulse_strength === 'strong');
    const card = el('micPanel');
    card.style.width = `min(${Number(v.width || 460)}px, calc(100vw - 24px))`;
    card.style.borderRadius = `${Number(v.cardRadius || 26)}px`;
    card.style.backdropFilter = `blur(${Number(v.blur || 18)}px)`;
    card.style.opacity = String(Math.max(0.3, Math.min(1, Number(v.opacity || 88) / 100)));
    const title = el('collapsedTitle');
    if (title && state.global.texts && state.global.texts.title) title.textContent = state.global.texts.title;
  }

  function renderMemberRow(person, subline, className, attrs = '') {
    return `<button type="button" class="listener-card-row ${className || ''}" ${attrs} data-user-id="${Number(person.id)}" style="width:100%;text-align:right;cursor:pointer">` +
      `<span class="flex items-center gap-2 min-w-0"><img src="${escapeHTML(person.avatar)}" alt="" loading="lazy"><span class="min-w-0 flex flex-col"><span class="text-\[13px\] font-semibold text-\[\#18142c\] truncate">${escapeHTML(person.name)}</span><span class="text-\[11px\] font-normal text-\[\#6d28d9\] truncate">${escapeHTML(subline)}</span></span></span>` +
      `<span class="text-\[10px\] font-semibold text-\[\#5b5478\]">${person.muted ? 'مكتوم' : (person.role === 'speaker' ? `مايك ${Number(person.seat)}` : 'مستمع')}</span></button>`;
  }

  function speakers() { return state ? state.speakers || [] : []; }
  function listeners() { return state ? state.listeners || [] : []; }
  function me() { return state ? state.me : null; }
  function permissions() { return state ? state.permissions || {} : {}; }
  function mySpeaker() { const m = me(); return !!m && m.role === 'speaker'; }
  function myListener() { const m = me(); return !!m && m.role === 'listener'; }
  function can(p) { return !!permissions()[p]; }

  function renderSlots() {
    if (!state) return;
    const limit = Number(state.config.seat_limit || 20);
    const seatOptions = state.seats || {};
    const memberBySeat = new Map(speakers().map(m => [Number(m.seat), m]));
    const seatOrder = Array.from({length:limit},(_,i)=>i+1).sort((a,b)=>Number(seatOptions[a]?.sort_order||a)-Number(seatOptions[b]?.sort_order||b));
    const rows = seatOrder.map(no => {
      const m = memberBySeat.get(no);
      const opt = seatOptions[no] || {};
      const disabled = Object.prototype.hasOwnProperty.call(seatOptions, no) && Number(opt.enabled) === 0;
      const locked = !!Number(opt.locked || 0);
      const isSpeaking = !!m && speakingIds.has(Number(m.id)) && !m.muted;
      if (!m) {
        return `<div class="slot-item ${disabled ? 'ccmx-seat-disabled' : ''} ${locked ? 'ccmx-seat-locked' : ''}" data-seat="${no}" title="${disabled ? 'مقعد معطل' : locked ? 'مقعد مقفل من الإدارة' : escapeHTML(opt.label || `مايك ${no}`)}"><div class="slot-box slot-empty">` +
          (locked ? '<span class="ccmx-lock-icon" aria-label="مقفل" style="font-size:16px;color:#fff">🔒</span>' : disabled ? '<span style="font-size:12px;color:#fff">×</span>' : '<svg width="17" height="17" viewBox="0 0 24 24" fill="#fff"><path d="M12 14a3 3 0 0 0 3-3V5a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3z"/><path d="M19 11h-1.7c0 3-2.54 5.1-5.3 5.1S6.7 14 6.7 11H5c0 3.41 2.72 6.23 6 6.72V21h2v-3.28c3.28-.49 6-3.31 6-6.72z"/></svg>') +
          `<span class="slot-number">${no}</span></div><div class="slot-meta"><span class="slot-name">${escapeHTML(opt.label || `مايك ${no}`)}</span></div></div>`;
      }
      return `<div class="slot-item ${isSpeaking ? 'is-speaking' : ''}" data-user-id="${m.id}" data-seat="${no}"><div class="slot-box"><div class="slot-avatar-wrap"><img src="${escapeHTML(m.avatar)}" alt="${escapeHTML(m.name)}" loading="lazy">${m.muted ? `<div class="muted-badge" title="مكتوم">${iconMic(true)}</div>` : ''}</div>${locked ? '<div class="ccmx-seat-lock-overlay" title="مقفل من الإدارة">🔒</div>' : ''}${isSpeaking ? '<div class="eq-badge"><span class="eq-bar"></span><span class="eq-bar"></span><span class="eq-bar"></span></div>' : ''}</div><div class="slot-meta"><span class="slot-name">${escapeHTML(m.name)}</span><span class="rank-diamond-pill">◆</span></div></div>`;
    }).join('');
    el('micSlotsRow').innerHTML = rows;
    el('micSlotsRow').querySelectorAll('.slot-item').forEach(node => node.addEventListener('click', () => {
      if (node.dataset.userId) { const p = speakers().find(x => Number(x.id) === Number(node.dataset.userId)); if (p) openMemberSheet(p); }
      else if (Number(node.dataset.seat)) { const no = Number(node.dataset.seat); const option = seatOptions[no]; if (option && (Number(option.enabled) === 0 || Number(option.locked) === 1)) { toast(Number(option.locked) === 1 ? 'هذا المقعد مقفل من الإدارة.' : 'هذا المقعد معطل.'); return; } joinSpeaker(no); }
    }));
  }

  function renderPro() {
    if (!state) return;
    const limit = Number(state.config.seat_limit || 20);
    const occupied = speakers();
    el('proActiveCount').textContent = `${occupied.length} / ${limit}`;
    const memberBySeat = new Map(occupied.map(m => [Number(m.seat),m]));
    const seatOptions = state.seats || {};
    const seatOrder = Array.from({length:limit},(_,i)=>i+1).sort((a,b)=>Number(seatOptions[a]?.sort_order||a)-Number(seatOptions[b]?.sort_order||b));
    el('proSeatsGrid').innerHTML = seatOrder.map(no=>{
      const m=memberBySeat.get(no),opt=seatOptions[no]||{};
      if(!m) return `<div class="pro-seat-card empty-seat ${Number(opt.enabled)===0?'ccmx-seat-disabled':''} ${Number(opt.locked)===1?'ccmx-seat-locked':''}" data-seat="${no}"><div class="pro-avatar-mini">${Number(opt.locked)===1?'🔒':no}</div><div class="min-w-0 flex-1 leading-tight"><div class="text-\[11px\] font-semibold text-\[\#4f46e5\] truncate">${escapeHTML(opt.label || `مايك ${no}`)}</div><div class="text-\[9\.5px\] font-semibold text-\[\#6d28d9\]">${Number(opt.enabled)===0?'معطل':(Number(opt.locked)===1?'مقفل':'متاح للصعود')}</div></div></div>`;
      const talking=speakingIds.has(Number(m.id))&&!m.muted;
      return `<div class="pro-seat-card ${talking?'speaking':''} ${Number(opt.locked)===1?'ccmx-seat-locked':''}" data-user-id="${m.id}" data-seat="${no}"><img class="pro-avatar-mini" src="${escapeHTML(m.avatar)}" alt=""><div class="min-w-0 flex-1 leading-tight"><div class="text-\[11px\] font-semibold text-\[\#18142c\] truncate">${escapeHTML(m.name)}</div><div class="text-\[9\.5px\] font-semibold text-\[\#6d28d9\]">${m.muted?'مكتوم':(talking?'يتحدث الآن':`مايك ${no}`)}</div></div>${Number(opt.locked)===1?'<span class="ccmx-seat-lock-mark" title="المقعد مقفل">🔒</span>':''}${talking?'<div class="pro-wave"><span></span><span></span><span></span></div>':''}</div>`;
    }).join('');
    el('proSeatsGrid').querySelectorAll('.pro-seat-card').forEach(node => node.addEventListener('click',()=>{
      if(node.dataset.userId){const p=speakers().find(x=>Number(x.id)===Number(node.dataset.userId));if(p)openMemberSheet(p);}
      else if(Number(node.dataset.seat)){const opt=seatOptions[node.dataset.seat]||{};if(Number(opt.enabled)===0 || Number(opt.locked)===1){toast(Number(opt.locked)===1?'هذا المقعد مقفل من الإدارة.':'هذا المقعد معطل.');return;}joinSpeaker(Number(node.dataset.seat));}
    }));
    el('proListenersNum').textContent=listeners().length;
    el('proListenersAvatars').innerHTML=listeners().slice(0,3).map(p=>`<img src="${escapeHTML(p.avatar)}" alt="">`).join('');
    el('proAudienceTitle').textContent=state.global.texts?.listeners || 'المستمعون';
    el('proAudienceActionBtn').textContent=myListener()?'أنت مستمع حالياً':(mySpeaker()?'نزول للمستمعين':'انضمام كمستمع');
  }

  function renderHeader() {
    const list=listeners(), sp=speakers();
    el('listenersCount').textContent=list.length;
    el('listenersAvatars').innerHTML=list.slice(0,3).map(p=>`<img src="${escapeHTML(p.avatar)}" alt="">`).join('');
    el('miniListenerCount').textContent=list.length; el('miniSpeakerCount').textContent=sp.length;
    if(list[0]){el('miniListenerAvatar').src=list[0].avatar;el('miniListenerAvatar').alt=list[0].name;}
    if(sp[0]){el('miniSpeakerAvatar').src=sp[0].avatar;el('miniSpeakerAvatar').alt=sp[0].name;}
    el('pillCount').textContent=sp.length;
    const meState=me();
    const muted=meState && meState.muted;
    const audioSlot=`<div class="ccmx-actions-inline">${meState && meState.role==='speaker' ? `<button id="ccmxMicToggle" type="button" class="unified-ctrl-btn ${muted?'is-muted':''}" title="${muted?'تشغيل المايك':'كتم المايك'}">${iconMic(!!muted)}</button>`:''}<button id="ccmxListenToggle" type="button" class="circle-flat-btn" title="${meState?'الخروج من المايكات':'الانضمام كمستمع'}">${meState?'✓':'+'}</button></div>`;
    const mini=modeStep===2;
    el('headerLeftControls').innerHTML=`${mini?'':`<div id="headerAudioSlot" class="flex items-center gap-1.5">${audioSlot}</div>`}<button id="btnCollapseClose" class="circle-flat-btn arrow-rotate-btn" type="button" title="تصغير">${iconMic(false).replace('width="15" height="15"','width="16" height="16"')}</button>`;
    el('miniAudioControls').innerHTML=audioSlot;
    const banner=el('listenerBanner');
    banner.classList.toggle('hidden',!myListener() || mini);
    el('btnLeaveMicSettings').classList.toggle('hidden',!mySpeaker());
    el('btnExitMicsSettings').classList.toggle('hidden',!meState);
    bindHeaderButtons();
    const texts=state.global.texts||{};
    const headTitle=el('collapsedTitle');if(headTitle && texts.title)headTitle.textContent=texts.title;
    const listenersTitle=el('listenersSheetTitle');if(listenersTitle && texts.listeners)listenersTitle.textContent=texts.listeners;
    const speakersTitle=el('speakersSheetTitle');if(speakersTitle && texts.speakers)speakersTitle.textContent=texts.speakers;
    const listenersPill=el('listenersPill');if(listenersPill && texts.listeners)listenersPill.title=texts.listeners;
  }

  function bindHeaderButtons() {
    root.querySelectorAll('#ccmxMicToggle').forEach(b=>b.onclick=toggleMic);
    root.querySelectorAll('#ccmxListenToggle').forEach(b=>b.onclick=()=>me()?leaveMic():joinListener());
    const close=el('btnCollapseClose');if(close)close.onclick=collapseToPill;
  }

  function render() {
    if(!state || !state.active) return;
    applyVisual();
    renderHeader();renderSlots();renderPro();
    const upload=el('btnUploadSong'); if(upload) upload.classList.toggle('hidden',!can('can_upload_music'));
    const play=el('btnPlayPauseSong'), remove=el('btnRemoveSong');
    const playing=!!(state.music && state.music.status==='playing');
    const mayPlay=can('can_play_music');
    const mayStop=can('can_stop_music');
    if(play){play.classList.toggle('hidden',playing?!mayStop:!mayPlay);play.title=playing?'إيقاف الموسيقى':'تشغيل الموسيقى';}
    if(remove) remove.classList.toggle('hidden',!can('can_delete_music'));
    const player=el('songPlayerCard');
    const maySeeMusic=!!state.music && (can('can_upload_music')||mayPlay||mayStop||can('can_delete_music'));
    if(player) player.classList.toggle('hidden',!maySeeMusic);
    const audioStatus=el('audioToggleLabel');if(audioStatus)audioStatus.textContent=remoteVoiceMuted?'تشغيل صوت المتحدثين':'كتم صوت المتحدثين';
    if(state.music && maySeeMusic) el('songFileName').textContent=state.music.file_name||'الموسيقى';
    renderMusicBar();
    renderMicPauseBanner();
  }

  function renderMicPauseBanner(){
    const banner=el('micPauseBanner'),message=el('micPauseMessage'),date=el('micPauseDate'),countdown=el('micPauseCountdown');
    if(!banner||!message||!date||!countdown)return;
    const pause=state&&state.me&&state.me.mic_pause;
    const panel=el('micPanel'),pill=el('collapsedPill');
    const panelVisible=!!((panel&&!panel.classList.contains('hidden'))||(pill&&!pill.classList.contains('hidden')));
    const visible=!!pause&&panelVisible&&root.isConnected&&!root.classList.contains('ccmx-modal-hidden')&&!root.classList.contains('hidden');
    banner.classList.toggle('hidden',!visible);
    if(!visible)return;
    const prefix=pause.type==='mute'?'تم كتم المايك':'تم إيقاف المايك مؤقتاً';
    message.textContent=`${prefix}${pause.reason?` — ${pause.reason}`:''}`;
    const expiry=Number(pause.expires_at)||0;
    if(expiry>0){
      const now=Math.floor(Date.now()/1000),remaining=Math.max(0,expiry-now);
      const days=Math.floor(remaining/86400),hours=Math.floor((remaining%86400)/3600),minutes=Math.floor((remaining%3600)/60),seconds=remaining%60;
      const pad=n=>String(n).padStart(2,'0');
      date.textContent=new Date(expiry*1000).toLocaleString('ar');
      const clock=`${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
      countdown.textContent=days>0?`${days} يوم · ${clock} · ${Math.ceil(remaining/3600)} ساعة متبقية`:clock;
      countdown.classList.remove('hidden');
      if(remaining===0)countdown.textContent='انتهت مدة الإيقاف — جارٍ تحديث الحالة';
    }else{
      date.textContent='حتى استعادة المايك من الإدارة';
      countdown.textContent='إيقاف مفتوح';
      countdown.classList.remove('hidden');
    }
  }

  function renderMusicBar(){
    const bar=el('ccmxMusicBar');
    if(!bar)return;
    const music=state && state.music;
    const allowed=!!(music && music.status==='playing' && (state.music_allowed || can('can_upload_music') || can('can_stop_music') || can('can_play_music')));
    bar.classList.toggle('hidden',!allowed);
    if(!allowed)return;
    el('ccmxMusicName').textContent=music.file_name||'الموسيقى';
    el('ccmxMusicAdmin').textContent=music.started_by_name?`شغّلها ${music.started_by_name}`:(music.uploaded_by_name?`رفعها ${music.uploaded_by_name}`:'بث الموسيقى');
    el('ccmxMusicStop').classList.toggle('hidden',!can('can_stop_music'));
    const volume=el('ccmxMusicVolume');
    if(document.activeElement!==volume)volume.value=Math.round(remoteMusicVolume*100);
  }

  function applyMode() {
    const panel=el('micPanel');
    panel.classList.toggle('mode-pro',modeStep===1);
    panel.classList.toggle('mode-mini',modeStep===2);
    panel.classList.toggle('mode-closing',false);
    el('stageMorphWrap').classList.toggle('hidden',modeStep===2);
    el('basicStage').classList.toggle('hidden',modeStep!==0);
    el('proStage').classList.toggle('hidden',modeStep!==1);
    el('miniInlineGroup').classList.toggle('hidden',modeStep!==2);
    el('panelHeader').classList.toggle('mb-0',modeStep===2);
  }
  function nextMode(){
    closeSheets();
    if(modeStep===2){ modeStep=0; collapseToPill(); return; }
    el('stageMorphWrap').classList.add('is-switching');
    setTimeout(()=>{modeStep=(modeStep+1)%3;applyMode();render();el('stageMorphWrap').classList.remove('is-switching');toast(['الوضع الأساسي','الوضع الاحترافي','الوضع المصغر'][modeStep]);},130);
  }

  function openListeners() {
    const list=listeners();el('listenersSheetCount').textContent=list.length;
    el('listenersListContainer').innerHTML=list.length?list.map(p=>renderMemberRow(p,p.rankTitle,'ccmx-listener-row')).join(''):'<div class="ccmx-status-note">لا يوجد مستمعون حالياً</div>';
    el('listenersListContainer').querySelectorAll('[data-user-id]').forEach(b=>b.onclick=()=>{const p=list.find(x=>Number(x.id)===Number(b.dataset.userId));if(p)openMemberSheet(p);});
    openSheet('listenersSheet');
  }
  function openSpeakers() {
    const list=speakers();el('speakersSheetCount').textContent=list.length;
    el('speakersListContainer').innerHTML=list.length?list.map(p=>renderMemberRow(p,p.rankTitle,'ccmx-speaker-row')).join(''):'<div class="ccmx-status-note">لا يوجد متحدثون حالياً</div>';
    el('speakersListContainer').querySelectorAll('[data-user-id]').forEach(b=>b.onclick=()=>{const p=list.find(x=>Number(x.id)===Number(b.dataset.userId));if(p)openMemberSheet(p);});
    openSheet('speakersSheet');
  }

  function openMemberSheet(person) {
    selectedMember=person;
    const p=permissions();const admin=person.id!==USER_ID;
    const rows=[];
    const canGrant=admin && person.role==='speaker' && (p.can_grant_mute || p.can_grant_kick || p.can_grant_restrict);
    if(admin && p.can_moderate_mute && !person.muted) rows.push(['mute',person.role==='speaker'?'كتم مايك العضو':'منع الصعود للمايك']);
    if(admin && p.can_moderate_unmute && person.muted) rows.push(['unmute','إلغاء كتم المايك']);
    if(admin && person.role==='speaker'){
      if(p.can_pause_mic && !person.mic_paused) rows.push(['pause_mic','إيقاف المايك مؤقتاً']);
      if(p.can_resume_mic && person.mic_paused && person.mic_pause_type==='pause') rows.push(['resume_mic','استعادة المايك الآن']);
      if(p.can_demote) rows.push(['demote','إنزال إلى المستمعين']);
      if(p.can_kick_speaker) rows.push(['kick_speaker','طرد من المايك']);
    }
    if(admin && person.role==='listener' && p.can_kick_listener) rows.push(['kick_listener','طرد من المستمعين']);
    if(admin && p.can_restrict) rows.push(['restrict','تقييد العضو']);
    if(admin && ((person.role==='speaker' && p.can_kick_speaker) || (person.role==='listener' && p.can_kick_listener))) rows.push(['remove','إخراج من جلسة المايكات']);
    let html=`<div class="flex items-start gap-3 mb-4"><img src="${escapeHTML(person.avatar)}" alt="" class="w-14 h-14 rounded-\[14px\] object-cover border-2 border-\[\#7c3aed\] flex-shrink-0"><div class="pt-0.5 min-w-0"><div class="text-\[16px\] font-semibold text-\[\#18142c\] truncate">${escapeHTML(person.name)}</div><div class="text-\[12px\] font-normal text-\[\#6d28d9\]">${escapeHTML(person.rankTitle)} · ${person.role==='speaker'?'متحدث':'مستمع'}</div></div></div>`;
    if(rows.length===0 && !canGrant){
      closeSheets();
      if(typeof window.getProfile==='function') window.getProfile(Number(person.id));
      return;
    }
    html+='<div class="ccmx-member-actions">';
    rows.forEach(([act,label])=>{html+=`<button type="button" class="sheet-action-btn ${act==='remove'||act==='kick_listener'||act==='kick_speaker'?'ccmx-danger':''}" data-mod-action="${act}">${label}</button>`;});
    if(person.mic_paused) html+=`<div class="ccmx-offline">${escapeHTML(person.mic_pause_type==='mute'?'الكتم':'الإيقاف')}: ${escapeHTML(person.mic_pause_reason||'—')}<br>${Number(person.mic_pause_until)>0?`الموعد: ${new Date(Number(person.mic_pause_until)*1000).toLocaleString()}`:'حتى الاستعادة من الإدارة'}</div>`;
    if(canGrant)html+=`<button id="ccmxGrantPermissions" type="button" class="sheet-action-btn primary">فتح صلاحيات العضو مؤقتاً</button>`;
    html+=`<button id="ccmxOpenProfile" type="button" class="sheet-action-btn primary">الملف الشخصي</button></div>`;
    el('userSheetContent').innerHTML=html;
    el('userSheetContent').querySelectorAll('[data-mod-action]').forEach(b=>b.onclick=()=>['mute','pause_mic','kick_speaker','kick_listener','restrict'].includes(b.dataset.modAction)?showModerationForm(person,b.dataset.modAction):moderate(person,b.dataset.modAction));
    const grantButton=el('ccmxGrantPermissions');if(grantButton)grantButton.onclick=()=>showDelegatedPermissionsForm(person);
    el('ccmxOpenProfile').onclick=()=>{closeSheets();if(typeof window.getProfile==='function')window.getProfile(Number(person.id));};
    openSheet('userSheet');
  }

  function toLocalDateTimeValue(date){
    const local=new Date(date.getTime()-date.getTimezoneOffset()*60000);
    return local.toISOString().slice(0,16);
  }
  function showModerationForm(person,action){
    const titles={mute:'كتم مايك العضو',pause_mic:'إيقاف المايك مؤقتاً',kick_speaker:'طرد من المايك',kick_listener:'طرد المستمع',restrict:'تقييد العضو'};
    const minuteHint=action==='restrict'?'0 = تقييد دائم':(action==='kick_speaker'||action==='kick_listener'?'0 = طرد دون منع العودة':'0 = حتى إلغاء الإجراء من الإدارة');
    let durationField;
    if(action==='pause_mic'){
      durationField=`<label>طريقة تحديد العودة<select id="ccmxPauseMode"><option value="date">تاريخ ووقت من التقويم</option><option value="duration">مدة بالأيام والساعات والدقائق</option><option value="open">مفتوح حتى الاستعادة الإدارية</option></select></label>
        <div id="ccmxPauseDateWrap"><label>تاريخ ووقت العودة<input id="ccmxActionUntil" type="datetime-local" min="${escapeHTML(toLocalDateTimeValue(new Date()))}"></label></div>
        <div id="ccmxPauseDurationWrap" class="ccmx-pause-duration hidden"><label>الأيام<input id="ccmxPauseDays" type="number" min="0" max="365" value="0" inputmode="numeric"></label><label>الساعات<input id="ccmxPauseHours" type="number" min="0" max="23" value="0" inputmode="numeric"></label><label>الدقائق<input id="ccmxPauseMinutes" type="number" min="0" max="59" value="0" inputmode="numeric"></label></div>
        <span class="ccmx-form-hint" id="ccmxPauseModeHint">اختر موعد العودة بالتقويم، وسيظهر العد التنازلي أسفل نافذة المايكات.</span>`;
    }else{
      durationField=`<label>المدة بالدقائق (اختياري)<input id="ccmxActionMinutes" type="number" min="0" max="525600" value="0" inputmode="numeric"></label><span class="ccmx-form-hint">${minuteHint}</span>`;
    }
    const html=`<div class="flex items-center justify-between mb-2"><strong>${titles[action]||'إجراء إداري'}</strong><button type="button" id="ccmxActionCancel" class="circle-flat-btn" aria-label="إغلاق">×</button></div>
      <form id="ccmxActionForm" class="ccmx-pause-form">
        <label>السبب (اختياري)<textarea id="ccmxActionReason" maxlength="255" placeholder="اكتب السبب إن رغبت"></textarea></label>
        ${durationField}
        <button class="ccmx-pause-submit" type="submit">تأكيد الإجراء</button>
        <button class="ccmx-pause-cancel" id="ccmxActionCancel2" type="button">إلغاء</button>
      </form>`;
    el('userSheetContent').innerHTML=html;
    const cancel=()=>openMemberSheet(person);
    el('ccmxActionCancel').onclick=cancel;el('ccmxActionCancel2').onclick=cancel;
    if(action==='pause_mic'){
      const mode=el('ccmxPauseMode'),dateWrap=el('ccmxPauseDateWrap'),durationWrap=el('ccmxPauseDurationWrap'),hint=el('ccmxPauseModeHint');
      const updatePauseMode=()=>{
        dateWrap.classList.toggle('hidden',mode.value!=='date');
        durationWrap.classList.toggle('hidden',mode.value!=='duration');
        hint.textContent=mode.value==='date'?'اختر تاريخاً ووقتاً محددين من التقويم.':(mode.value==='duration'?'يمكن تحديد المدة بالأيام والساعات والدقائق.':'لن يُستعاد المايك إلا بقرار إداري.');
      };
      mode.addEventListener('change',updatePauseMode);updatePauseMode();
    }
    el('ccmxActionForm').onsubmit=async function(event){
      event.preventDefault();
      const params={target:person.id,action,reason:el('ccmxActionReason').value.trim()};
      if(action==='pause_mic'){
        const mode=el('ccmxPauseMode').value;
        if(mode==='date'){
          const dateValue=el('ccmxActionUntil').value;
          if(!dateValue){toast('حدد تاريخ ووقت العودة من التقويم.');return;}
          const expires=Math.floor(new Date(dateValue).getTime()/1000);
          if(!Number.isFinite(expires)||expires<=Math.floor(Date.now()/1000)||expires>Math.floor(Date.now()/1000)+31536000){toast('اختر موعد عودة مستقبلياً خلال سنة واحدة.');return;}
          params.expires_at=expires;
        }else if(mode==='duration'){
          const days=Math.max(0,Math.min(365,Math.floor(Number(el('ccmxPauseDays').value)||0)));
          const hours=Math.max(0,Math.min(23,Math.floor(Number(el('ccmxPauseHours').value)||0)));
          const minutes=Math.max(0,Math.min(59,Math.floor(Number(el('ccmxPauseMinutes').value)||0)));
          const seconds=days*86400+hours*3600+minutes*60;
          if(seconds<60||seconds>31536000){toast('حدد مدة صحيحة لا تقل عن دقيقة ولا تتجاوز سنة.');return;}
          params.expires_at=Math.floor(Date.now()/1000)+seconds;
        }else params.expires_at=0;
      }else params.minutes=Math.max(0,Math.min(525600,Math.floor(Number(el('ccmxActionMinutes').value)||0)));
      try{await api('moderate',params);closeSheets();if(Number(person.id)===USER_ID)await disconnectVoice();await refreshState(false);toast('تم تنفيذ الإجراء.');}
      catch(err){toast(err.message);}
    };
  }

  function showDelegatedPermissionsForm(person){
    const p=permissions(),saved=person.delegated_permissions||{};
    const rows=[['mute','can_grant_mute','صلاحية الكتم وإلغاء الكتم'],['kick','can_grant_kick','صلاحية الطرد'],['restrict','can_grant_restrict','صلاحية التقييد']].filter(x=>p[x[1]]);
    if(!rows.length)return toast('لا تملك صلاحية منح أي امتياز مؤقت.');
    const checks=rows.map(([key,perm,label])=>`<label class="ccmx-grant-option"><input type="checkbox" data-grant="${key}" ${saved[key]?'checked':''}><span>${label}</span></label>`).join('');
    el('userSheetContent').innerHTML=`<div class="flex items-center justify-between mb-2"><strong>صلاحيات العضو المؤقتة</strong><button id="ccmxGrantCancel" class="circle-flat-btn" type="button">×</button></div><p class="ccmx-form-hint">تستمر الصلاحيات ما دام العضو متحدثاً على المقعد. تُلغى تلقائياً عند نزوله أو خروجه.</p><form id="ccmxGrantForm" class="ccmx-pause-form">${checks}<button class="ccmx-pause-submit" type="submit">حفظ الصلاحيات المؤقتة</button><button id="ccmxGrantCancel2" class="ccmx-pause-cancel" type="button">إلغاء</button></form>`;
    const cancel=()=>openMemberSheet(person);el('ccmxGrantCancel').onclick=cancel;el('ccmxGrantCancel2').onclick=cancel;
    el('ccmxGrantForm').onsubmit=async event=>{event.preventDefault();const grants={mute:false,kick:false,restrict:false};el('ccmxGrantForm').querySelectorAll('[data-grant]').forEach(x=>grants[x.dataset.grant]=x.checked);try{await api('grant_member_permissions',{target:person.id,permissions:grants});await refreshState(false);const updated=[...speakers(),...listeners()].find(x=>Number(x.id)===Number(person.id));closeSheets();if(updated)openMemberSheet(updated);toast('تم تحديث الصلاحيات المؤقتة.');}catch(err){toast(err.message);}};
  }

  async function connectVoice(ticket, publishMic) {
    const LK=await loadLiveKit();
    await disconnectVoice();
    const room=new LK.Room({adaptiveStream:true,dynacast:true,autoSubscribe:true});
    room.on(LK.RoomEvent.TrackSubscribed,(track,publication,participant)=>{
      if(track.kind==='audio'){
        const audio=track.attach();audio.autoplay=true;audio.playsInline=true;audio.className='ccmx-audio-player';audio.volume=remoteVoiceMuted?0:remoteVoiceVolume;
        el('ccmxRemoteAudio').appendChild(audio);audio.play().catch(()=>{});
      }
    });
    room.on(LK.RoomEvent.TrackUnsubscribed,(track)=>{track.detach().forEach(node=>node.remove());});
    room.on(LK.RoomEvent.ActiveSpeakersChanged,(participants)=>{
      speakingIds.clear();participants.forEach(p=>{const id=Number(String(p.identity||'').replace(/^u/,''));if(id)speakingIds.add(id);});
      if(state)renderSlots();
    });
    room.on(LK.RoomEvent.Disconnected,()=>{if(voiceRoom===room){voiceRoom=null;voiceTrack=null;voiceRole='';toast('انقطع اتصال المايكات؛ ستتم محاولة إعادة الاتصال.');}});
    await room.connect(ticket.url,ticket.token);
    voiceRoom=room;voiceRole=ticket.canPublish?'speaker':'listener';
    if(publishMic && ticket.canPublish) await startLocalMic(LK,room);
    return room;
  }
  function audioProfileTarget(profile,stats){
    if(profile==='high')return {bitrate:64000,dtx:false};
    if(profile==='balanced')return {bitrate:32000,dtx:true};
    let bitrate=40000;
    if(stats){const rtt=Number(stats.roundTripTime||0),jitter=Number(stats.jitter||0),sent=Number(stats.packetsSent||0),lost=Number(stats.packetsLost||0),loss=sent+lost>0?lost/(sent+lost):0;if(rtt>0.45||jitter>0.04||loss>0.05)bitrate=20000;else if(rtt>0.25||jitter>0.025||loss>0.02)bitrate=28000;else bitrate=48000;}
    return {bitrate:bitrate,dtx:true};
  }
  function audioCaptureOptions(){const opts=(state&&state.global&&state.global.audio)||{};return {echoCancellation:opts.echoCancellation!==false,noiseSuppression:opts.noiseSuppression!==false,autoGainControl:opts.autoGainControl!==false};}
  function audioPublishOptions(stats){const opts=(state&&state.global&&state.global.audio)||{},target=audioProfileTarget(opts.profile||'balanced',stats);return {name:'mic-studio-voice',source:window.LivekitClient.Track.Source.Microphone,audioBitrate:target.bitrate,dtx:target.dtx};}
  async function applyLiveAudioSettings(){
    if(!voiceRoom||!voiceTrack||audioAdaptBusy||voiceTrack.isMuted||Date.now()<audioSettingsRetryAt)return;
    const opts=(state&&state.global&&state.global.audio)||{},signature=JSON.stringify(opts);
    let stats=null;if(opts.profile==='adaptive'&&typeof voiceTrack.getSenderStats==='function'){try{stats=await voiceTrack.getSenderStats();}catch(_e){}}
    const target=audioProfileTarget(opts.profile||'balanced',stats);
    const captureChanged=signature!==lastAudioProfileSignature;
    const publishChanged=target.bitrate!==currentPublishedAudioBitrate || target.dtx!==currentPublishedAudioDtx;
    if(!captureChanged && !publishChanged)return;
    audioAdaptBusy=true;
    try{
      if(captureChanged){
        const constraints=audioCaptureOptions();
        let captureApplied=false, captureError=null;
        if(typeof voiceTrack.restartTrack==='function'){
          try{await voiceTrack.restartTrack(constraints);captureApplied=true;}catch(err){captureError=err;}
        }
        if(!captureApplied && voiceTrack.mediaStreamTrack && typeof voiceTrack.mediaStreamTrack.applyConstraints==='function'){
          try{await voiceTrack.mediaStreamTrack.applyConstraints(constraints);captureApplied=true;}catch(err){captureError=err;}
        }
        if(!captureApplied) throw (captureError || new Error('This browser cannot apply updated microphone constraints.'));
      }
      if(publishChanged){
        const previousBitrate=currentPublishedAudioBitrate,previousDtx=currentPublishedAudioDtx;
        await voiceRoom.localParticipant.unpublishTrack(voiceTrack,false);
        try{
          await voiceRoom.localParticipant.publishTrack(voiceTrack,audioPublishOptions(stats));
          currentPublishedAudioBitrate=target.bitrate;currentPublishedAudioDtx=target.dtx;
        }catch(publishError){
          try{await voiceRoom.localParticipant.publishTrack(voiceTrack,{name:'mic-studio-voice',source:window.LivekitClient.Track.Source.Microphone,audioBitrate:previousBitrate||32000,dtx:previousDtx});}catch(_restoreError){}
          throw publishError;
        }
      }
      lastAudioProfileSignature=signature;audioSettingsRetryAt=0;
    }catch(err){audioSettingsRetryAt=Date.now()+12000;console.warn('Mic Studio audio profile update failed',err);}
    finally{audioAdaptBusy=false;}
  }
  async function startLocalMic(LK,room) {
    try {
      const track=await LK.createLocalAudioTrack(audioCaptureOptions());
      const opts=(state&&state.global&&state.global.audio)||{},target=audioProfileTarget(opts.profile||'balanced',null);
      await room.localParticipant.publishTrack(track,{name:'mic-studio-voice',source:LK.Track.Source.Microphone,audioBitrate:target.bitrate,dtx:target.dtx});
      voiceTrack=track;voiceMuted=false;currentPublishedAudioBitrate=target.bitrate;currentPublishedAudioDtx=target.dtx;lastAudioProfileSignature=JSON.stringify(opts);
    } catch(err) {
      console.warn('Mic Studio microphone permission error',err);
      let result=null;try{result=await api('mute_self',{muted:1});}catch(_e){}
      await disconnectVoice();
      if(result && result.ticket){try{await connectVoice(result.ticket,false);}catch(_e){}}
      toast('تعذر الوصول إلى المايك؛ بقيت مكتوماً. تحقق من إذن الميكروفون في المتصفح.');
      await refreshState(false);
    }
  }
  async function disconnectVoice(){
    const room=voiceRoom;voiceRoom=null;
    if(voiceTrack){try{voiceTrack.stop();}catch(_e){}voiceTrack=null;}
    currentPublishedAudioBitrate=0;currentPublishedAudioDtx=true;lastAudioProfileSignature='';audioSettingsRetryAt=0;
    if(room){try{await room.disconnect();}catch(_e){}}
    const target=el('ccmxRemoteAudio');if(target)target.innerHTML='';voiceRole='';speakingIds.clear();
  }

  function findFirstOpenSeat(){
    const used=new Set(speakers().map(m=>Number(m.seat)));
    for(let i=1;i<=Number(state?.config?.seat_limit||20);i++){const opt=state.seats?.[i];if(!used.has(i)&&(!opt||Number(opt.enabled)!==0)&&(!opt||Number(opt.locked)!==1))return i;}
    return 0;
  }
  async function joinSpeaker(seat) {
    if(!state || !state.global || !state.global.speaker_join_enabled || !can('can_speak')){toast('الصعود إلى المقاعد غير متاح حالياً.');return;}
    if(!seat){toast('لا يوجد مقعد متاح حالياً.');return;}
    try {
      const info=await api('join_speaker',{seat});
      await connectVoice(info.ticket,true);
      await refreshState(false);toast(`تم الصعود إلى المايك ${seat}.`);
    } catch(err){toast(err.message);}
  }
  async function joinListener(){
    if(!state || !state.global || !state.global.listener_join_enabled || !can('can_join_listeners')){toast('دخول المستمعين غير متاح حالياً.');return;}
    try{const info=await api('join_listener');await connectVoice(info.ticket,false);await refreshState(false);toast('تم الانضمام إلى المستمعين.');}
    catch(err){toast(err.message);}
  }
  async function leaveMic(){
    try{await api('leave');await disconnectVoice();await refreshState(false);toast('تم الخروج من المايكات.');}
    catch(err){toast(err.message);}
  }
  async function toggleMic(){
    const current=me();if(!current || current.role!=='speaker')return;
    try{
      if(!current.muted && !voiceTrack){
        if(!voiceRoom){const t=await api('ticket');await connectVoice(t,true);}
        else await startLocalMic(await loadLiveKit(),voiceRoom);
        await refreshState(false);toast('تم تشغيل المايك.');return;
      }
      const newMuted=!current.muted;
      const result=await api('mute_self',{muted:newMuted?1:0});
      await disconnectVoice();
      if(result.ticket) await connectVoice(result.ticket,!newMuted);
      await refreshState(false);toast(newMuted?'تم كتم المايك.':'تم تشغيل المايك.');
    }catch(err){toast(err.message);}
  }
  async function moderate(person,action){
    try{await api('moderate',{target:person.id,action});closeSheets();if(Number(person.id)===USER_ID)await disconnectVoice();await refreshState(false);toast('تم تنفيذ الإجراء.');}
    catch(err){toast(err.message);}
  }

  function openSettings(){
    const voice=el('speakerRange'),music=el('musicRange');
    voice.value=Math.round(remoteVoiceVolume*100);music.value=Math.round(remoteMusicVolume*100);
    syncSlider('speakerRange','speakerFill','speakerPercent',voice.value);
    syncSlider('musicRange','musicFill','musicPercent',music.value);
    openSheet('settingsSheet');
  }
  function syncSlider(id,fill,label,val){const n=Math.max(0,Math.min(100,Number(val)));el(fill).style.width=n+'%';el(label).textContent=n+'%';}

  async function connectMusicSubscriber(){
    if(!state || !state.music || state.music.status!=='playing' || !state.music_allowed) { await disconnectMusic(); return; }
    const id=Number(state.music.id||0);
    if(musicRoom && musicId===id) return;
    await disconnectMusic();
    try{
      const ticket=await api('music_token',{publish:0});
      const LK=await loadLiveKit();const room=new LK.Room({adaptiveStream:true,autoSubscribe:true});
      room.on(LK.RoomEvent.TrackSubscribed,(track)=>{if(track.kind==='audio'){const a=track.attach();a.autoplay=true;a.playsInline=true;a.className='ccmx-audio-player';a.volume=remoteMusicVolume;let t=el('ccmxMusicRemoteAudio');if(!t){t=document.createElement('div');t.id='ccmxMusicRemoteAudio';root.appendChild(t);}t.appendChild(a);a.play().catch(()=>{});}});
      room.on(LK.RoomEvent.TrackUnsubscribed,(track)=>track.detach().forEach(n=>n.remove()));
      await room.connect(ticket.url,ticket.token);musicRoom=room;musicId=id;
    }catch(err){console.warn('Mic Studio music join failed',err);}
  }
  async function disconnectMusic(){
    if(musicRoom){try{await musicRoom.disconnect();}catch(_e){}musicRoom=null;}
    if(musicLocalTrack){try{musicLocalTrack.stop();}catch(_e){}musicLocalTrack=null;}
    if(musicSource){try{musicSource.pause();musicSource.removeAttribute('src');musicSource.load();}catch(_e){}musicSource=null;}
    if(musicObjectUrl){try{URL.revokeObjectURL(musicObjectUrl);}catch(_e){}musicObjectUrl=null;}
    if(musicSourceStream){musicSourceStream.getTracks().forEach(t=>t.stop());musicSourceStream=null;}
    if(musicMediaSource){try{musicMediaSource.disconnect();}catch(_e){}musicMediaSource=null;}
    if(musicAudioContext){try{await musicAudioContext.close();}catch(_e){}musicAudioContext=null;}
    const t=el('ccmxMusicRemoteAudio');if(t)t.innerHTML='';musicId=0;
  }
  async function startMusicPublisher(id){
    try{
      const ticket=await api('music_token',{publish:1,music_id:Number(id)});
      const LK=await loadLiveKit();const room=new LK.Room({adaptiveStream:true,autoSubscribe:false});
      await room.connect(ticket.url,ticket.token);musicRoom=room;musicId=Number(id);
      const streamBody=new URLSearchParams({token:TOKEN,id:String(Number(id))});
      const streamResponse=await fetch('addons/mic_studio/system/music_stream.php',{method:'POST',body:streamBody,credentials:'same-origin',cache:'no-store'});
      if(!streamResponse.ok)throw new Error('تعذر تحميل ملف الموسيقى من الخادم.');
      const streamBlob=await streamResponse.blob();musicObjectUrl=URL.createObjectURL(streamBlob);
      const audio=el('ccmxMusicSource');audio.src=musicObjectUrl;audio.volume=Number(el('musicRange').value)/100;audio.loop=false;audio.load();musicSource=audio;
      await audio.play();
      let capture=audio.captureStream?audio.captureStream():(audio.mozCaptureStream?audio.mozCaptureStream():null);
      if(!capture || !capture.getAudioTracks().length){
        const Ctx=window.AudioContext||window.webkitAudioContext;
        if(!Ctx)throw new Error('المتصفح لا يدعم إنشاء مسار بث للموسيقى.');
        musicAudioContext=new Ctx();musicMediaSource=musicAudioContext.createMediaElementSource(audio);
        const destination=musicAudioContext.createMediaStreamDestination();
        musicMediaSource.connect(destination);musicMediaSource.connect(musicAudioContext.destination);
        await musicAudioContext.resume();capture=destination.stream;
      }
      if(!capture || !capture.getAudioTracks().length)throw new Error('تعذر إنشاء مسار بث للموسيقى.');
      musicSource=audio;musicSourceStream=capture;
      const mediaTrack=capture.getAudioTracks()[0];
      const local=new LK.LocalAudioTrack(mediaTrack,undefined,false);
      await room.localParticipant.publishTrack(local,{name:'mic-studio-music',source:LK.Track.Source.Microphone});musicLocalTrack=local;
      await api('music_status',{music_id:id,status:'playing'});toast('بدأ بث الموسيقى للجمهور المحدد.');
      audio.onended=()=>stopMusicPublisher(true);
    }catch(err){console.error(err);toast(err.message||'تعذر بدء بث الموسيقى.');await disconnectMusic();}
  }
  async function stopMusicPublisher(naturalEnd=false){
    const id=musicId;
    await disconnectMusic();
    if(id){try{await api('music_status',{music_id:id,status:naturalEnd?'ended':'stopped'});}catch(_e){}}
    toast('تم إيقاف الموسيقى.');
  }

  async function refreshState(allowAutoConnect=true){
    try{
      const next=await api('state');
      if(!next.active){
        if(state && state.active){await disconnectVoice();await disconnectMusic();}
        state=next;root.classList.add('hidden');return;
      }
      const hiddenByPermission=!!next.hidden_by_permission;
      root.classList.toggle('hidden',hiddenByPermission);
      const moved=state && (Number(next.room_id)!==currentRoom || next.session!==currentSession);
      const roleChanged=state && ((next.me?.role||'')!==lastMemberRole || !!(next.me?.muted)!==lastMeMuted || !!(next.me?.mic_pause)!==!!(state.me?.mic_pause));
      const musicAudienceChanged=state && (!!state.music_allowed!==!!next.music_allowed);
      const musicTrackChanged=state && Number(state.music?.id||0)!==Number(next.music?.id||0);
      const audioSettingsChanged=state && JSON.stringify(state.global?.audio||{})!==JSON.stringify(next.global?.audio||{});
      const musicStopped=state && state.music?.status==='playing' && (!next.music || next.music.status!=='playing');
      if(moved){await disconnectVoice();await disconnectMusic();currentRoom=Number(next.room_id);currentSession=next.session;}
      if((musicAudienceChanged || musicTrackChanged || (state && next.music?.status!=='playing')) && musicRoom && !musicLocalTrack) await disconnectMusic();
      if(musicStopped && musicLocalTrack) await disconnectMusic();
      if((hiddenByPermission || (state && !next.me)) && (voiceRoom || voiceTrack)) await disconnectVoice();
      state=next;
      if(voiceRoom && voiceTrack && (audioSettingsChanged || JSON.stringify(next.global?.audio||{})!==lastAudioProfileSignature)) await applyLiveAudioSettings();currentRoom=Number(next.room_id);currentSession=next.session;
      lastMemberRole=next.me?.role||'';lastMeMuted=!!next.me?.muted;
      if(!hiddenByPermission){
        root.classList.remove('hidden');
        applyVisual();
        if(el('micPanel').classList.contains('hidden') && el('collapsedPill').classList.contains('hidden') && next.config?.show_on_enter) { root.classList.add('ccmx-collapsed'); el('collapsedPill').classList.remove('hidden'); }
        if(next.config && !next.config.show_on_enter && el('micPanel').classList.contains('hidden')) { el('collapsedPill').classList.add('hidden'); root.classList.remove('ccmx-collapsed'); }
        if(!el('micPanel').classList.contains('hidden')) render();
      }
      if(!hiddenByPermission && next.me && next.service_ready && allowAutoConnect && (!voiceRoom || moved || roleChanged)){
        try{const t=await api('ticket');await connectVoice(t,!!t.canPublish);}catch(err){console.warn(err);}
      }
      if(next.service_ready && next.music && next.music.status==='playing' && next.music_allowed && !(musicRoom && musicId===Number(next.music.id))) await connectMusicSubscriber();
      else if((!next.music || next.music.status!=='playing' || !next.music_allowed) && musicRoom && !musicLocalTrack) await disconnectMusic();
      if(!hiddenByPermission) render();
    }catch(err){
      if(err && /الجلسة|تسجيل|رمز|token|انتهت/i.test(err.message||'')){console.warn('Mic Studio session refresh:',err.message);}
    }
  }

  // UI bindings from the reference design
  el('collapsedPill').onclick=expandPanel;
  root.classList.add('ccmx-collapsed');
  el('btnToggleMode').onclick=nextMode;
  el('btnSettings').onclick=openSettings;
  el('closeSettingsBtn').onclick=closeSheets;
  el('closeListenersBtn').onclick=closeSheets;
  el('closeSpeakersBtn').onclick=closeSheets;
  el('sheetBackdrop').onclick=closeSheets;
  document.addEventListener('keydown',e=>{if(e.key==='Escape')closeSheets();});
  el('listenersPill').onclick=openListeners;
  el('listenersPill').onkeydown=e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();openListeners();}};
  el('miniListenerChip').onclick=openListeners;
  el('miniSpeakerChip').onclick=openSpeakers;
  el('proAudienceTrigger').onclick=openListeners;
  el('btnBannerReturnMic').onclick=async()=>{if(myListener()) await joinSpeaker(findFirstOpenSeat());};
  el('proAudienceActionBtn').onclick=()=>myListener()?joinSpeaker(findFirstOpenSeat()):mySpeaker()?joinListener():joinListener();
  el('btnLeaveMicSettings').onclick=joinListener;
  el('btnExitMicsSettings').onclick=leaveMic;
  el('btnToggleCompact').onclick=()=>{compact=!compact;el('micPanel').classList.toggle('compact',compact);el('compactLabel').textContent=compact?'إظهار الحجم الكامل للمايكات':'شكل مصغّر بحجم المايكات';closeSheets();};
  el('speakerRange').oninput=e=>{remoteVoiceVolume=Number(e.target.value)/100;syncSlider('speakerRange','speakerFill','speakerPercent',e.target.value);root.querySelectorAll('#ccmxRemoteAudio audio').forEach(a=>a.volume=remoteVoiceMuted?0:remoteVoiceVolume);};
  el('musicRange').oninput=e=>{remoteMusicVolume=Number(e.target.value)/100;syncSlider('musicRange','musicFill','musicPercent',e.target.value);root.querySelectorAll('#ccmxMusicRemoteAudio audio').forEach(a=>a.volume=remoteMusicVolume);if(musicSource)musicSource.volume=remoteMusicVolume;};
  el('btnResetAudio').onclick=()=>{remoteVoiceMuted=!remoteVoiceMuted;root.querySelectorAll('#ccmxRemoteAudio audio').forEach(a=>a.volume=remoteVoiceMuted?0:remoteVoiceVolume);el('audioToggleLabel').textContent=remoteVoiceMuted?'تشغيل صوت المتحدثين':'كتم صوت المتحدثين';toast(remoteVoiceMuted?'تم كتم صوت المتحدثين لديك.':'تم تشغيل صوت المتحدثين.');};
  el('btnUploadSong').onclick=()=>{if(can('can_upload_music'))el('songFileInput').click();};
  el('ccmxMusicSettings').onclick=()=>openSettings();
  el('ccmxMusicStop').onclick=async()=>{if(!can('can_stop_music'))return toast('ليست لديك صلاحية إيقاف الموسيقى.');if(!state || !state.music || state.music.status!=='playing')return;await stopMusicPublisher(false);await refreshState(false);};
  el('ccmxMusicVolume').oninput=e=>{remoteMusicVolume=Number(e.target.value)/100;const n=String(e.target.value);syncSlider('musicRange','musicFill','musicPercent',n);el('musicRange').value=n;root.querySelectorAll('#ccmxMusicRemoteAudio audio').forEach(a=>a.volume=remoteMusicVolume);if(musicSource)musicSource.volume=remoteMusicVolume;};
  el('songFileInput').onchange=async e=>{ 
    const file=e.target.files && e.target.files[0];if(!file)return;
    try{if(!can('can_upload_music'))throw new Error('لا تملك صلاحية رفع الموسيقى.');const res=await api('music_upload',{},file);el('songFileName').textContent=res.name;el('songPlayerCard').classList.remove('hidden');await startMusicPublisher(res.id);await refreshState(false);}
    catch(err){toast(err.message);}finally{e.target.value='';}
  };
  el('btnPlayPauseSong').onclick=async()=>{
    if(state && state.music && state.music.status==='playing'){if(!can('can_stop_music'))return toast('ليست لديك صلاحية إيقاف الموسيقى.');await stopMusicPublisher();}
    else if(state && state.music && (can('can_play_music')||can('can_upload_music'))){await startMusicPublisher(state.music.id);}
    else toast('لا توجد موسيقى جاهزة للتشغيل أو لا تملك الصلاحية.');
  };
  el('btnRemoveSong').onclick=async()=>{
    if(!state || !state.music)return;
    if(!can('can_delete_music'))return toast('ليست لديك صلاحية حذف الموسيقى.');
    try{await disconnectMusic();await api('music_delete',{music_id:Number(state.music.id)});await refreshState(false);toast('تم حذف ملف الموسيقى.');}catch(err){toast(err.message);}
  };

  // Do not auto-join a voice room. Membership is explicit; ordinary room members get no mic audio.
  refreshState(true);
  pollTimer=setInterval(()=>refreshState(true),4000);
  audioAdaptTimer=setInterval(()=>{if(state&&state.global?.audio?.profile==='adaptive'&&voiceRoom&&voiceTrack)applyLiveAudioSettings();},12000);
  pauseCountdownTimer=setInterval(()=>{if(state&&state.me&&state.me.mic_pause)renderMicPauseBanner();},1000);
  window.addEventListener('pagehide',()=>{
    if(pollTimer)clearInterval(pollTimer);
    if(pauseCountdownTimer)clearInterval(pauseCountdownTimer);
    if(audioAdaptTimer)clearInterval(audioAdaptTimer);
    if(codySurfaceObserver)codySurfaceObserver.disconnect();
    if(codyTreeObserver)codyTreeObserver.disconnect();
    if(codyChatResizeObserver)codyChatResizeObserver.disconnect();
    window.removeEventListener('resize',positionRootToChat);
    if(musicLocalTrack && musicId && navigator.sendBeacon){
      const body=new URLSearchParams({token:TOKEN,op:'music_status',music_id:String(musicId),status:'ended'});
      navigator.sendBeacon(API,body);
    }
    disconnectVoice();disconnectMusic();
  });
})();
