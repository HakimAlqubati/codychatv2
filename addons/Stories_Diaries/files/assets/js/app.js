(function (window, document) {
    'use strict';

    const API = 'addons/Stories_Diaries/files/api.php';
    let app = null;
    const uploadRuntime = window.__sdUploadRuntime || (window.__sdUploadRuntime={quickStoryJobs:[],quickStoryBatchRunning:false,renderQueue:null,listenerInstalled:false});
    if(!uploadRuntime.listenerInstalled){uploadRuntime.listenerInstalled=true;window.addEventListener('sd-quick-story-upload-update',()=>{if(typeof uploadRuntime.renderQueue==='function')uploadRuntime.renderQueue();});}
    let state = { user: null, stories: [], diaries: [], permissions: {}, settings: {}, activeTab: 'diaries', category: 'الكل', search: '', storyIndex: -1, storyTimer: null, storyStarted: 0, storyElapsed: 0, paused: false, storyMediaId: 0, diaryMediaId: 0, storyFileKind: '', diaryFileKind: '', confirm: null, openedComments: new Set(), commentCache: {}, editingStory: 0, editingDiary: 0, editingStoryType: 'text', removeDiaryMedia: false, storyRequestKey: '', diaryRequestKey: '', storyUploadSeq: 0, diaryUploadSeq: 0, storyUploading: false, diaryUploading: false, storyPreviewUrl: '', diaryPreviewUrl: '', storyUploadController:null, diaryUploadController:null, quickStoryJobs:uploadRuntime.quickStoryJobs, quickStoryBatchRunning:uploadRuntime.quickStoryBatchRunning, deepLinkHandled:false };

    const $ = (selector, root) => (root || app || document).querySelector(selector);
    const $$ = (selector, root) => Array.from((root || app || document).querySelectorAll(selector));
    const esc = value => String(value == null ? '' : value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    const formPrivacy = value => ({'عامة':'public','الأصدقاء':'friends','خاصة':'private','رتب محددة':'rank'}[value] || value || 'public');
    const labelPrivacy = value => ({public:'عامة',friends:'الأصدقاء',private:'خاصة',rank:'رتب محددة'}[value] || 'عامة');
    const timeStamp = () => Math.floor(Date.now() / 1000);
    const requestKey = () => (window.crypto && crypto.randomUUID) ? crypto.randomUUID().replace(/-/g, '') : (Date.now().toString(36) + Math.random().toString(36).slice(2));
    const reactionAssets = { like:{file:'like.svg',emoji:'👍'}, love:{file:'love.svg',emoji:'❤️'}, funny:{file:'funny.svg',emoji:'😆'}, dislike:{file:'dislike.svg',emoji:'👎'} };
    function reactionIcon(key, fallback) {
        const asset = reactionAssets[key];
        return asset && (!fallback || fallback === asset.emoji) ? `<img src="addons/Stories_Diaries/files/assets/reactions/${asset.file}" alt="" draggable="false" class="w-full h-full object-contain"/>` : `<span>${esc(fallback || '')}</span>`;
    }

    async function api(action, payload) {
        const body = new URLSearchParams();
        body.set('action', action);
        body.set('token', window.utk || '');
        if (payload) Object.keys(payload).forEach(key => body.set(key, payload[key] == null ? '' : String(payload[key])));
        let response;
        try { response = await fetch(API, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: body.toString() }); }
        catch (networkError) { networkError.transient=true; throw networkError; }
        let json;
        try { json = await response.json(); } catch (_) { const error=new Error('تعذر قراءة استجابة الخادم.');error.transient=true;throw error; }
        if (!response.ok || !json.ok) { const error=new Error(json && json.message ? json.message : 'تعذر إكمال العملية.');error.permanent=!!((response.status>=400&&response.status<500&&![408,425,429].includes(response.status))||(response.ok&&json&&!json.ok));error.transient=!error.permanent;throw error; }
        return json.data || {};
    }

    function toast(message, type) {
        const wrap = $('#toastContainer');
        if (!wrap) return;
        const colors = { success: 'bg-[#10B981] text-white', error: 'bg-[#EF4444] text-white', info: 'bg-[#1F2937] text-white' };
        const item = document.createElement('div');
        item.className = `pointer-events-auto px-4 py-3 rounded-xl shadow-lg text-xs font-bold flex items-center gap-2 animate-fade-in-up ${colors[type || 'info']}`;
        item.textContent = message;
        wrap.appendChild(item);
        window.setTimeout(() => { item.style.opacity = '0'; item.style.transform = 'translateY(8px)'; item.style.transition = 'all .25s ease'; window.setTimeout(() => item.remove(), 260); }, 2800);
    }

    function confirmAction(title, message, callback) {
        $('#confirmTitle').textContent = title;
        $('#confirmMessage').textContent = message;
        state.confirm = callback;
        $('#confirmModal').classList.remove('hidden');
    }
    function discardUpload(mediaId) { if (mediaId) api('discard_upload', { media_id: mediaId }).catch(() => {}); }
    function revokePreview(kind) {
        const key = kind === 'story' ? 'storyPreviewUrl' : 'diaryPreviewUrl';
        if (state[key]) { URL.revokeObjectURL(state[key]); state[key] = ''; }
    }
    function closeModal(id) {
        const el = $('#' + id); if (el) el.classList.add('hidden');
        // Hiding a composer is not a cancellation: uploads continue independently of this view.
        if (id === 'createStoryModal' && !state.storyUploading && !state.storyMediaId) { state.editingStory=0; state.storyRequestKey=''; }
        if (id === 'createDiaryModal' && !state.diaryUploading && !state.diaryMediaId) { state.editingDiary=0; state.removeDiaryMedia=false; state.diaryRequestKey=''; }
    }
    function closeViewer() {
        stopStoryTimer();
        const viewer = $('#storyViewer');
        if (viewer) viewer.classList.add('hidden');
        const video = $('#viewerVideo'); if (video) { video.pause(); video.removeAttribute('src'); video.load(); }
        const audio = $('#viewerAudio'); if (audio) { audio.pause(); audio.removeAttribute('src'); audio.load(); }
        state.storyIndex = -1; state.paused = false;
    }
    function stopStoryTimer() { if (state.storyTimer) window.clearInterval(state.storyTimer); state.storyTimer = null; ['viewerVideo','viewerAudio'].forEach(id=>{const media=$('#'+id);if(media){media.ontimeupdate=null;media.onended=null;media.onloadedmetadata=null;media.onerror=null;}}); }

    function fillPrivacy(select, value) {
        if (!select) return;
        const normalized = formPrivacy(value);
        Array.from(select.options).forEach(option => { option.selected = formPrivacy(option.value) === normalized; });
    }
    function syncPrivacyRank(selectId, rankId) {
        const select = $('#' + selectId), rank = $('#' + rankId);
        if (select && rank) rank.classList.toggle('hidden', formPrivacy(select.value) !== 'rank');
    }

    function init() {
        app = document.getElementById('sd-app');
        if (!app || app.dataset.initialized === '1') return;
        app.dataset.initialized = '1';
        app.tabIndex = -1;
        bindEvents();
        uploadRuntime.renderQueue=renderQuickStoryQueue;
        renderQuickStoryQueue();
        loadBootstrap();
    }
    window.StoriesDiaries = { init };

    async function loadBootstrap() {
        try {
            const result = await api('bootstrap');
            state.user = result.user;
            state.stories = result.stories || [];
            state.diaries = result.diaries || [];
            state.permissions = result.permissions || {};
            state.settings = result.settings || {};
            if (!app || !app.isConnected || !document.getElementById('sd-app')) return;
            configureInterface();
            if (state.settings.enabled === false) return;
            renderAll();
            openDeepLink();
        } catch (error) { toast(error.message, 'error'); }
    }

    async function openDeepLink() {
        if (state.deepLinkHandled || !window.SD_DEEPLINK) return;
        const link = window.SD_DEEPLINK; state.deepLinkHandled = true;
        try {
            if (link.type === 'story') {
                let index = state.stories.findIndex(item => item.id === Number(link.id));
                if (index < 0) { const result=await api('shared_content',{type:'story',id:link.id});if(result.story){state.stories.push(result.story);index=state.stories.length-1;renderStoriesStrip();renderStoriesGrid();} }
                if (index >= 0) openStory(index); else toast('القصة غير متاحة أو لا تملك صلاحية مشاهدتها.', 'info');
            } else if (link.type === 'diary') {
                let diary=findDiary(link.id);
                if(!diary){const result=await api('shared_content',{type:'diary',id:link.id});if(result.diary){diary=result.diary;state.diaries.unshift(diary);}}
                if (diary) {
                    state.category = 'الكل'; updateCategoryChipsUI(); renderDiaries();
                    window.setTimeout(() => { const card = $(`[data-diary-id="${Number(link.id)}"]`); if (card) { card.scrollIntoView({behavior:'smooth',block:'center'}); card.classList.add('ring-2','ring-[#4F46E5]'); window.setTimeout(()=>card.classList.remove('ring-2','ring-[#4F46E5]'),1800); } }, 80);
                } else toast('اليومية غير متاحة أو لا تملك صلاحية مشاهدتها.', 'info');
            }
        } catch(error) { toast(error.message,'info'); }
    }

    function configureInterface() {
        if (state.settings.story_text_max != null) $('#storyTextInput').maxLength = Number(state.settings.story_text_max);
        if (state.settings.story_caption_max != null) $('#storyImageCaption').maxLength = Number(state.settings.story_caption_max);
        if (state.settings.diary_text_max != null) $('#diaryContentInput').maxLength = Number(state.settings.diary_text_max);
        if (state.settings.diary_title_max != null) $('#diaryTitleInput').maxLength = Number(state.settings.diary_title_max);
        if (state.settings.comment_max != null) {
            $$('#diariesList .add-comment-input').forEach(el => el.maxLength = state.settings.comment_max);
        }
        const privacyOptions = state.settings.privacy || {};
        const privacyAllowed = { friends: privacyOptions.friends_enabled !== false, rank: privacyOptions.rank_enabled !== false, private: privacyOptions.private_enabled !== false };
        ['storyPrivacySelect','diaryPrivacySelect'].forEach(id => {
            const select = $('#'+id);
            if (!select) return;
            Array.from(select.options).forEach(option => {
                const kind = formPrivacy(option.value);
                if (Object.prototype.hasOwnProperty.call(privacyAllowed, kind)) {
                    option.hidden = !privacyAllowed[kind];
                    option.disabled = !privacyAllowed[kind];
                }
            });
        });
        const addonEnabled = state.settings.enabled !== false;
        if (!addonEnabled) {
            app.innerHTML = '<div class="w-full h-full min-h-[280px] flex items-center justify-center p-6"><div class="max-w-sm w-full bg-white rounded-2xl border border-[#E5E7EB] p-6 text-center shadow-sm"><div class="text-3xl mb-3">⏸</div><h2 class="text-base font-extrabold text-[#111827]">الإضافة متوقفة مؤقتًا</h2><p class="text-sm text-[#6B7280] mt-2">أوقف المسؤول تشغيل القصص واليوميات من لوحة الإدارة.</p></div></div>';
            return;
        }
        const canOpenStories = !!state.settings.stories && !!state.permissions.can_story_view && addonEnabled;
        const canOpenDiaries = !!state.settings.diaries && !!state.permissions.can_diary_view && addonEnabled;
        const storyTabButtons = $$('[data-tab="stories"]');
        if (!canOpenStories) storyTabButtons.forEach(el => el.classList.add('hidden'));
        const diaryTabButtons = $$('[data-tab="diaries"]');
        if (!canOpenDiaries) diaryTabButtons.forEach(el => el.classList.add('hidden'));
        if (!canOpenStories) $('#storiesStrip')?.closest('section')?.classList.add('hidden');
        if (!canOpenStories && canOpenDiaries) switchTab('diaries');
        if (!canOpenDiaries && canOpenStories) switchTab('stories');
        const ring = state.settings.appearance || {};
        app.style.setProperty('--sd-ring-new', ring.ring_new || 'linear-gradient(45deg,#f09433,#bc1888)');
        app.style.setProperty('--sd-ring-seen', ring.ring_seen || '#D1D5DB');
        app.style.setProperty('--sd-ring-special', ring.ring_special || '#4F46E5');
        app.style.setProperty('--sd-ring-size', (Number.isFinite(Number(ring.ring_size)) ? Number(ring.ring_size) : 64)+'px');
        app.style.setProperty('--sd-ring-thickness', (Number.isFinite(Number(ring.ring_thickness)) ? Number(ring.ring_thickness) : 2.5)+'px');
        app.style.setProperty('--sd-grid-height', (Number.isFinite(Number(ring.story_grid_height)) ? Number(ring.story_grid_height) : 224)+'px');
        app.style.setProperty('--sd-card-radius', (Number.isFinite(Number(ring.card_radius)) ? Number(ring.card_radius) : 14)+'px');
        const reactionWrap=$('#storyReactionButtons');
        if (reactionWrap && Array.isArray(state.settings.reactions)) reactionWrap.innerHTML=state.settings.reactions.slice(0,12).map(r=>`<button type="button" class="story-react-btn w-10 h-10 rounded-full bg-white/15 hover:bg-white/30 transition flex items-center justify-center gap-0.5" data-key="${esc(r.key)}" data-emoji="${esc(r.emoji)}" title="${esc(r.label)}"><span class="sd-reaction-icon w-5 h-5 inline-flex items-center justify-center">${reactionIcon(r.key,r.emoji)}</span><span class="text-[9px] leading-none" data-count>${Number((currentStory()?.reactions||{})[r.emoji]?.count||0)||''}</span></button>`).join('');
        $$('.story-react-btn').forEach(el=>el.classList.toggle('hidden',!state.permissions.can_story_react));
        $('#storyReplyForm')?.classList.toggle('hidden',!state.permissions.can_story_reply);
        $('#openCreateStoryFromMenu')?.classList.toggle('hidden',!state.permissions.can_story_publish);
        $('#openCreateDiaryFromMenu')?.classList.toggle('hidden',!state.permissions.can_diary_publish);
        $('#openDiaryModalBtn')?.classList.toggle('hidden',!state.permissions.can_diary_publish);
        $('#openStoryModalFromTabBtn')?.classList.toggle('hidden',!state.permissions.can_story_publish);
        $('#headerAddBtn')?.classList.toggle('hidden',!state.permissions.can_story_publish&&!state.permissions.can_diary_publish);
        if (!state.permissions.can_story_publish) $('#addStoryCircleBtn')?.classList.add('hidden');
    }

    function renderAll() {
        renderStoriesStrip();
        renderStoriesGrid();
        renderDiaries();
        renderQuickStoryQueue();
        switchTab(state.activeTab, true);
    }

    function switchTab(tab, silent) {
        if (tab === 'stories' && (!state.settings.stories || !state.permissions.can_story_view)) tab = 'diaries';
        if (tab === 'diaries' && (!state.settings.diaries || !state.permissions.can_diary_view)) tab = 'stories';
        state.activeTab = tab;
        $$('button.tab-btn').forEach(btn => {
            const active = btn.dataset.tab === tab;
            if (window.innerWidth >= 640) btn.className = `tab-btn px-4 py-1.5 rounded-full text-xs transition ${active ? 'font-extrabold bg-white text-[#4F46E5] shadow-sm' : 'font-bold text-[#4B5563] hover:text-[#111827]'}`;
            else btn.className = `tab-btn flex-1 py-2 rounded-xl text-xs transition ${active ? 'font-extrabold bg-[#EEF2FF] text-[#4F46E5] border border-[#C7D2FE]' : 'font-bold bg-[#F3F4F6] text-[#4B5563] border border-transparent'}`;
        });
        $('#diariesView').classList.toggle('hidden', tab !== 'diaries');
        $('#storiesView').classList.toggle('hidden', tab !== 'stories');
        if (!silent) { if (tab === 'stories') renderStoriesGrid(); }
    }

    function groupStories() {
        const map = new Map();
        state.stories.forEach((story, index) => {
            if (!map.has(story.author_id)) map.set(story.author_id, { author_id: story.author_id, author_name: story.author_name, avatar: story.avatar, seen: true, special: false, friend: false, items: [], latest: Number(story.created_at) || 0 });
            const group = map.get(story.author_id);
            group.items.push(index);
            if (!story.seen) group.seen = false;
            if (story.privacy === 'private') group.special = true;
            if (story.privacy === 'friends') group.friend = true;
            group.latest = Math.max(group.latest, Number(story.created_at) || 0);
        });
        const groups = Array.from(map.values());
        groups.forEach(group => group.items.sort((a,b) => (Number(state.stories[b].created_at)||0) - (Number(state.stories[a].created_at)||0)));
        groups.sort((a,b) => b.latest - a.latest || a.author_id - b.author_id);
        return groups;
    }

    function renderStoriesStrip() {
        const strip = $('#storiesStrip');
        if (!strip) return;
        const myStories = state.stories.filter(s => s.author_id === state.user.id);
        let html = state.permissions.can_story_publish ? `<button type="button" id="addStoryCircleBtn" class="flex flex-col items-center shrink-0 cursor-pointer group w-[68px]"><div class="story-circle relative w-16 h-16 rounded-full p-[2px] border-2 border-dashed border-[#4F46E5]/50 group-hover:border-[#4F46E5] transition"><img src="${esc(state.user.avatar)}" alt="قصتك" class="w-full h-full rounded-full object-cover"/><span class="absolute bottom-0 right-0 w-5 h-5 rounded-full bg-[#4F46E5] text-white flex items-center justify-center border-2 border-white text-sm font-bold leading-none">+</span></div><span class="text-xs font-bold text-[#374151] mt-1.5 truncate w-full text-center">قصتك${myStories.length ? ` (${myStories.length})` : ''}</span></button>` : ''; 
        groupStories().filter(g => g.author_id !== state.user.id).forEach(group => {
            const ring = group.special ? 'story-ring-special' : (group.friend ? 'story-ring-friends' : (group.seen ? 'story-ring-seen' : 'story-ring'));
            html += `<button type="button" class="open-story-author flex flex-col items-center shrink-0 cursor-pointer group w-[68px]" data-author="${group.author_id}"><div class="story-circle relative w-16 h-16 rounded-full p-[2.5px] ${ring} group-hover:scale-105 transition"><div class="w-full h-full rounded-full bg-white p-[2px]"><img src="${esc(group.avatar)}" alt="${esc(group.author_name)}" class="w-full h-full rounded-full object-cover ${group.seen ? 'opacity-80' : ''}"/></div></div><span class="text-xs ${group.seen ? 'text-[#6B7280]' : 'text-[#374151] font-bold'} mt-1.5 truncate w-full text-center">${esc(group.author_name)}</span></button>`;
        });
        strip.innerHTML = html;
    }

    function renderStoriesGrid() {
        const grid = $('#storiesGrid');
        if (!grid) return;
        if (!state.stories.length) {
            grid.innerHTML = '<div class="col-span-full bg-white rounded-[14px] border border-[#E5E7EB] p-10 text-center text-sm text-[#6B7280] font-bold">لا توجد قصص نشطة حالياً. كن أول من ينشر قصة!</div>';
            return;
        }
        grid.innerHTML = state.stories.map((story, index) => {
            const style = story.type === 'text' ? `background:${esc(story.background || 'linear-gradient(135deg,#4F46E5,#9333EA)')};` : '';
            const media = story.type === 'image' && story.media ? `<img src="${esc(story.media.url)}" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy"/>` : '';
            const mediaMark = story.type === 'video' ? '<span class="text-white text-4xl drop-shadow">▶</span>' : story.type === 'audio' ? '<span class="text-white text-4xl drop-shadow">♫</span>' : '';
            const text = story.type === 'text' ? `<p class="text-white text-xs font-extrabold line-clamp-3 text-center px-1 drop-shadow">${esc(story.text)}</p>` : '';
            return `<button type="button" data-grid-index="${index}" class="grid-story-btn relative rounded-[14px] overflow-hidden border border-[#E5E7EB] shadow-sm text-right group transition hover:-translate-y-0.5 hover:shadow-md" style="${style}">${media}<div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-black/30"></div><div class="relative z-10 h-full flex flex-col justify-between p-3"><div class="flex items-center justify-between"><div class="w-9 h-9 rounded-full p-[2px] ${story.privacy === 'private' ? 'story-ring-special' : (story.privacy === 'friends' ? 'story-ring-friends' : (story.seen ? 'story-ring-seen' : 'story-ring'))}"><img src="${esc(story.avatar)}" alt="" class="w-full h-full rounded-full object-cover border border-white"/></div><span class="text-[10px] font-bold px-2 py-0.5 rounded-full ${story.seen ? 'bg-black/40 text-white/80' : 'bg-[#4F46E5] text-white'}">${story.seen ? 'مشاهدة' : 'جديد'}</span></div>${text}<div class="flex-1 flex items-center justify-center">${mediaMark}</div><div><p class="text-white text-xs font-extrabold truncate">${esc(story.author_name)}</p><p class="text-white/80 text-[10px] mt-0.5">${esc(story.time)} • ${story.views} مشاهدة</p></div></div></button>`;
        }).join('');
    }

    function openStory(index) {
        if (index < 0 || index >= state.stories.length) return;
        state.storyIndex = index; state.paused = false; state.storyElapsed = 0;
        $('#storyViewer').classList.remove('hidden');
        if (app) app.focus({preventScroll:true});
        $('#pauseIcon').classList.remove('hidden'); $('#playIcon').classList.add('hidden');
        loadStorySlide();
    }
    function openStoryAuthor(authorId) {
        const group = groupStories().find(item => item.author_id === Number(authorId));
        if (group && group.items.length) openStory(group.items[0]);
    }
    async function loadStorySlide() {
        stopStoryTimer();
        const slideIndex = state.storyIndex;
        const story = state.stories[slideIndex];
        if (!story) { closeViewer(); return; }
        $('#viewerAvatar').src = story.avatar;
        $('#viewerAuthor').textContent = story.author_name;
        $('#viewerTime').textContent = story.time;
        $('#viewerPrivacy').textContent = story.privacy_label;
        $('#viewerViews').textContent = story.views;
        $('#viewerRepliesCount').textContent = story.reply_count || 0;
        $$('.story-react-btn').forEach(button=>{const item=(story.reactions||{})[button.dataset.emoji]||{count:0,active:false};const count=button.querySelector('[data-count]');if(count)count.textContent=item.count>0?item.count:'';button.classList.toggle('bg-white/35',!!item.active);});
        $('#viewerRepliesBtn').classList.toggle('hidden', !story.mine);
        $('#storyReplyForm').classList.toggle('hidden', !state.permissions.can_story_reply || story.mine);
        $('#viewerViewsWrap').style.cursor = story.can_viewers ? 'pointer' : 'default';
        $('#viewerViewsWrap').title = story.can_viewers ? 'اضغط لعرض المشاهدين' : 'عدد المشاهدات';
        const editBtn = $('#viewerEditBtn'), pinBtn = $('#viewerPinBtn'), delBtn = $('#viewerDeleteBtn'), reportBtn = $('#viewerReportBtn');
        editBtn.classList.toggle('hidden', !story.can_edit);
        pinBtn.classList.toggle('hidden', !story.can_pin);
        delBtn.classList.toggle('hidden', !story.can_delete);
        reportBtn.classList.toggle('hidden', !story.can_report);
        pinBtn.title = story.pinned ? 'إلغاء تثبيت القصة' : 'تثبيت القصة';
        pinBtn.innerHTML = `<i class="fa fa-thumbtack ${story.pinned ? 'text-yellow-300' : ''}"></i>`;
        const image = $('#viewerImage'), textBox = $('#viewerTextBox'), video = $('#viewerVideo'), audioWrap = $('#viewerAudioWrap'), audio = $('#viewerAudio'), captionWrap = $('#viewerCaptionWrap');
        image.classList.add('hidden'); textBox.classList.add('hidden'); video.classList.add('hidden'); audioWrap.classList.add('hidden'); captionWrap.classList.add('hidden');
        video.pause(); audio.pause();
        if (story.type === 'image' && story.media) { image.src = story.media.url; image.classList.remove('hidden'); }
        else if (story.type === 'video' && story.media) { video.src = story.media.url; video.classList.remove('hidden'); video.load(); }
        else if (story.type === 'audio' && story.media) { audio.src = story.media.url; audioWrap.classList.remove('hidden'); audio.load(); }
        else { textBox.classList.remove('hidden'); textBox.style.background = story.background || 'linear-gradient(135deg,#4F46E5,#9333EA)'; $('#viewerTextContent').textContent = story.text || ''; }
        if (story.caption) { captionWrap.classList.remove('hidden'); $('#viewerCaption').textContent = story.caption; }
        const playbackOrder = groupStories().flatMap(group => group.items);
        const playbackPosition = playbackOrder.indexOf(state.storyIndex);
        $('#storyProgressBars').innerHTML = playbackOrder.map((storyIndex, i) => `<div class="flex-1 h-1 rounded-full bg-white/30 overflow-hidden"><div data-progress="${storyIndex}" class="h-full bg-white" style="width:${i < playbackPosition ? '100%' : '0%'}"></div></div>`).join('');
        // Start playback/timing before the view-count request so short media cannot finish before onended is attached.
        startStoryTimer(story);
        try {
            const result = await api('story_view', { id: story.id });
            if (result.new) story.views = result.views;
            if (state.storyIndex !== slideIndex) return;
            $('#viewerViews').textContent = result.views;
            story.seen = true;
            renderStoriesStrip();
            renderStoriesGrid();
        } catch (error) { /* do not block viewing when the view counter request fails */ }
    }
    function startStoryTimer(story) {
        stopStoryTimer();
        const seconds = Math.max(1, Number(story && story.type === 'image' ? state.settings.story_image_display_seconds : state.settings.story_text_display_seconds) || 5);
        const bar = () => $(`[data-progress="${state.storyIndex}"]`);
        if (story && (story.type === 'video' || story.type === 'audio')) {
            const media = story.type === 'video' ? $('#viewerVideo') : $('#viewerAudio');
            let advanced = false;
            media.ontimeupdate = () => {
                if (!media.duration || !Number.isFinite(media.duration)) return;
                const pct = Math.min(100, media.currentTime / media.duration * 100);
                if (bar()) bar().style.width = pct + '%';
            };
            media.onended = () => {
                if (advanced) return;
                advanced = true;
                if (bar()) bar().style.width = '100%';
                state.storyElapsed = 0;
                nextStory(1);
            };
            media.onerror = () => toast('تعذر تشغيل هذا الملف على الجهاز. يمكنك الانتقال للقصة التالية يدويًا.', 'info');
            // Video/audio have no artificial timeout: advance only after the media reports playback ended.
            const playAttempt = media.play();
            if (playAttempt && typeof playAttempt.catch === 'function') playAttempt.catch(() => {
                // Autoplay may be blocked by the browser; the native media controls remain available.
            });
            return;
        }
        state.storyStarted = Date.now();
        state.storyTimer = window.setInterval(() => {
            if (state.paused) return;
            const elapsed = state.storyElapsed + (Date.now() - state.storyStarted);
            const pct = Math.min(100, elapsed / (seconds * 1000) * 100);
            if (bar()) bar().style.width = pct + '%';
            if (pct >= 100) { state.storyElapsed = 0; nextStory(1); }
        }, 50);
    }
    function togglePause(force) {
        if (state.storyIndex < 0) return;
        const next = typeof force === 'boolean' ? force : !state.paused;
        if (next === state.paused) return;
        const story = currentStory();
        const activeMedia = story && story.type === 'video' ? $('#viewerVideo') : (story && story.type === 'audio' ? $('#viewerAudio') : null);
        if (next) {
            if (story && story.type !== 'video' && story.type !== 'audio') state.storyElapsed += Date.now() - state.storyStarted;
            state.paused = true; $('#pauseIcon').classList.add('hidden'); $('#playIcon').classList.remove('hidden');
            if (activeMedia) activeMedia.pause();
        } else {
            state.paused = false; $('#pauseIcon').classList.remove('hidden'); $('#playIcon').classList.add('hidden');
            startStoryTimer(story);
        }
    }
    function nextStory(direction) {
        const current = currentStory();
        if (!current) { closeViewer(); return; }
        const groups = groupStories();
        const groupIndex = groups.findIndex(group => group.author_id === current.author_id);
        const currentGroup = groupIndex >= 0 ? groups[groupIndex] : null;
        if (!currentGroup) { closeViewer(); return; }
        const position = currentGroup.items.indexOf(state.storyIndex);
        let nextIndex = direction > 0 ? currentGroup.items[position + 1] : currentGroup.items[position - 1];
        if (nextIndex == null) {
            const targetGroup = groups[groupIndex + (direction > 0 ? 1 : -1)];
            if (!targetGroup) { if (direction > 0) closeViewer(); return; }
            nextIndex = direction > 0 ? targetGroup.items[0] : targetGroup.items[targetGroup.items.length - 1];
        }
        state.storyIndex = nextIndex;
        state.storyElapsed = 0;
        state.paused = false;
        $('#pauseIcon')?.classList.remove('hidden');
        $('#playIcon')?.classList.add('hidden');
        loadStorySlide();
    }

    function renderDiaries() {
        const list = $('#diariesList'); if (!list) return;
        const q = state.search.toLocaleLowerCase();
        const items = state.diaries.filter(d => (state.category === 'الكل' || d.category === state.category) && (!q || (d.title + ' ' + d.content + ' ' + d.author_name + ' ' + (d.tags || []).join(' ')).toLocaleLowerCase().includes(q)));
        if (!items.length) { list.innerHTML = '<div class="bg-white rounded-[14px] border border-[#E5E7EB] p-10 text-center space-y-2"><div class="text-3xl">📭</div><p class="text-sm font-extrabold text-[#374151]">لا توجد يوميات مطابقة حالياً</p><p class="text-xs text-[#6B7280]">جرب تغيير التصنيف أو كلمة البحث، أو اكتب يومية جديدة.</p></div>'; return; }
        const reactions = state.settings.reactions || [];
        list.innerHTML = items.map(d => {
            const paragraphs = esc(d.content).split('\n').map(p => p.trim() ? `<p>${p}</p>` : '<div class="h-1"></div>').join('');
            const tags = (d.tags || []).length ? `<div class="flex flex-wrap gap-1.5 pt-2">${d.tags.map(t => `<span class="text-[#4F46E5] font-bold text-xs">${esc(t)}</span>`).join(' ')}</div>` : '';
            let media = '';
            if (d.media) {
                if (d.media.kind === 'image') media = `<div class="mt-3 rounded-xl overflow-hidden border border-[#E5E7EB]"><img src="${esc(d.media.url)}" alt="" class="w-full max-h-80 object-cover" loading="lazy"/></div>`;
                else if (d.media.kind === 'video') media = `<div class="mt-3 rounded-xl overflow-hidden border border-[#E5E7EB]"><video src="${esc(d.media.url)}" controls playsinline preload="metadata" class="w-full max-h-80"></video></div>`;
                else media = `<div class="mt-3 rounded-xl border border-[#E5E7EB] bg-[#F9FAFB] p-3"><audio src="${esc(d.media.url)}" controls class="w-full"></audio></div>`;
            }
            const menu = `<div class="diary-dropdown hidden absolute left-0 mt-1 w-44 bg-white rounded-xl shadow-lg border border-[#E5E7EB] py-1 z-20 animate-pop-in" data-dropdown-for="${d.id}">${d.can_edit ? `<button type="button" class="diary-edit-btn w-full px-3 py-2 text-right text-xs font-bold text-[#374151] hover:bg-gray-50" data-id="${d.id}">✏️ تعديل اليومية</button>` : ''}${d.can_pin ? `<button type="button" class="diary-pin-btn w-full px-3 py-2 text-right text-xs font-bold text-[#374151] hover:bg-gray-50" data-id="${d.id}">${d.pinned ? '📌 إلغاء التثبيت' : '📌 تثبيت اليومية'}</button>` : ''}<button type="button" class="diary-share-btn w-full px-3 py-2 text-right text-xs font-bold text-[#374151] hover:bg-gray-50" data-id="${d.id}">🔗 مشاركة الرابط</button>${d.can_report ? `<button type="button" class="diary-report-btn w-full px-3 py-2 text-right text-xs font-bold text-[#374151] hover:bg-gray-50" data-id="${d.id}">🚩 إبلاغ عن المحتوى</button>` : ''}${d.can_delete ? `<button type="button" class="diary-delete-btn w-full px-3 py-2 text-right text-xs font-bold text-red-600 hover:bg-red-50" data-id="${d.id}">🗑️ حذف اليومية</button>` : ''}</div>`;
            const reactionHtml = state.permissions.can_diary_react ? reactions.map(r => { const v=d.reactions && d.reactions[r.key] ? d.reactions[r.key] : {count:0,active:false}; return `<button type="button" class="react-btn flex items-center gap-1.5 px-2.5 py-1.5 rounded-full text-xs font-bold transition ${v.active ? 'bg-[#DBEAFE] text-[#1D4ED8]' : 'bg-[#F3F4F6] hover:bg-[#E5E7EB] text-[#374151]'}" data-id="${d.id}" data-type="${esc(r.key)}" title="${esc(r.label)}" aria-label="${esc(r.label)}"><span class="sd-reaction-icon w-4 h-4 inline-flex items-center justify-center">${reactionIcon(r.key,r.emoji)}</span><span data-count>${v.count > 0 ? v.count : ''}</span></button>`; }).join('') : '';
            const commentsOpen = state.openedComments.has(d.id);
            return `<article class="sd-card ${d.pinned ? 'sd-pinned ' : ''}bg-white rounded-[14px] border border-[#E5E7EB] shadow-sm p-4 text-right animate-fade-in-up" data-diary-id="${d.id}"><div class="flex items-start justify-between mb-3"><div class="flex items-center gap-3"><img src="${esc(d.avatar)}" alt="${esc(d.author_name)}" class="w-12 h-12 rounded-full object-cover border-2 border-[#C084FC] p-[1px]"/><div><h2 class="text-[15px] font-extrabold text-[#111827] leading-snug">${esc(d.author_name)} ${d.pinned ? '<span class="text-[#4F46E5] text-xs">📌</span>' : ''}</h2><div class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-xs mt-0.5"><span class="text-[#4F46E5] font-bold bg-[#EEF2FF] px-2 py-0.5 rounded-md">${esc(d.category)}</span><span class="text-[#6B7280]">${esc(d.time)}</span><span class="text-[#9CA3AF] text-[10px]">• ${esc(d.privacy_label)}</span></div></div></div><div class="relative"><button type="button" class="diary-menu-btn text-[#9CA3AF] hover:text-[#4B5563] p-1.5 rounded-full hover:bg-gray-100 transition" data-id="${d.id}"><svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 10c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm-7 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm14 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg></button>${menu}</div></div><div class="text-[15px] text-[#1F2937] leading-[1.85] space-y-1.5 pr-1 border-t border-b border-gray-50 py-3 my-2">${d.title ? `<h3 class="text-base font-extrabold text-[#111827] mb-1.5">${esc(d.title)}</h3>` : ''}${paragraphs}${media}${tags}</div><div class="flex items-center justify-between pt-2"><div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">${reactionHtml}</div><button type="button" class="toggle-comments-btn flex items-center gap-1.5 px-3 h-9 rounded-full bg-[#F3F4F6] hover:bg-[#E5E7EB] text-[#4B5563] text-xs font-bold transition" data-id="${d.id}"><span>💬</span><span>${d.comments_count || 0}</span></button></div><div class="${commentsOpen ? '' : 'hidden'} mt-3 pt-3 border-t border-gray-100 space-y-2.5" data-comments-for="${d.id}"><div class="sd-comments space-y-2.5" data-comment-list="${d.id}">${commentsOpen ? renderCommentPlaceholder(d.id) : ''}</div></div>${state.permissions.can_comment ? `<form class="add-comment-form flex items-center gap-2.5 mt-3 pt-2" data-id="${d.id}"><img src="${esc(state.user.avatar)}" alt="صورتك" class="w-9 h-9 rounded-full object-cover shrink-0 border border-[#E5E7EB]"/><input type="text" maxlength="${state.settings.comment_max || 1000}" placeholder="اكتب تعليقك..." class="add-comment-input flex-1 h-10 bg-white border border-[#D1D5DB] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/15 rounded-full px-4 text-sm text-[#1F2937] outline-none transition"/><button type="submit" class="w-10 h-10 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white flex items-center justify-center shrink-0 transition shadow-sm active:scale-95" aria-label="إرسال">➤</button></form>` : ''}</article>`;
        }).join('');
        items.forEach(d => { if (state.openedComments.has(d.id)) loadComments(d.id, false); });
    }

    function renderCommentPlaceholder(id) { return '<div class="text-xs text-[#9CA3AF] text-center py-2">جاري تحميل التعليقات...</div>'; }
    async function loadComments(diaryId, showErrors) {
        try {
            const result = await api('diary_comments', { id: diaryId });
            state.commentCache[diaryId] = result.comments || [];
            const host = $(`[data-comment-list="${diaryId}"]`);
            if (!host) return;
            const comments = state.commentCache[diaryId];
            if (!comments.length) { host.innerHTML = '<p class="text-xs text-[#9CA3AF] text-center py-2">لا توجد تعليقات حتى الآن.</p>'; return; }
            const byParent = new Map(); comments.forEach(c => { if (!byParent.has(c.parent_id)) byParent.set(c.parent_id, []); byParent.get(c.parent_id).push(c); });
            const build = (parent, depth) => (byParent.get(parent) || []).map(c => `<div class="flex items-start gap-2.5 ${depth ? 'sd-reply-child' : ''}"><img src="${esc(c.avatar)}" alt="" class="w-8 h-8 rounded-full object-cover shrink-0 border border-[#E5E7EB]"/><div class="bg-[#F3F4F6] rounded-2xl px-3.5 py-2 text-xs flex-1 min-w-0"><div class="flex items-center justify-between gap-2 mb-0.5"><span class="font-extrabold text-[#111827]">${esc(c.author)}</span><span class="text-[10px] text-[#6B7280]">${esc(c.time)}</span></div><p class="text-[#374151] leading-relaxed break-words">${esc(c.text)}</p><div class="flex gap-3 mt-1.5">${state.permissions.can_comment_react ? `<button type="button" class="comment-react-btn text-[#6B7280] ${c.my_reaction ? 'font-extrabold text-[#4F46E5]' : ''}" data-id="${c.id}" data-emoji="${esc((state.settings.reactions||[])[0]?.emoji||'👍')}">${esc((state.settings.reactions||[])[0]?.emoji||'👍')} ${c.reactions || ''}</button>` : ''}${state.permissions.can_comment_reply ? `<button type="button" class="comment-reply-btn text-[#4F46E5]" data-id="${c.id}" data-diary="${diaryId}">رد</button>` : ''}${c.can_delete ? `<button type="button" class="comment-delete-btn text-red-500" data-id="${c.id}">حذف</button>` : ''}</div><form class="comment-reply-form hidden mt-2 flex gap-2" data-id="${c.id}" data-diary="${diaryId}"><input type="text" maxlength="${state.settings.comment_max || 1000}" class="flex-1 min-w-0 rounded-full border border-[#D1D5DB] bg-white px-3 py-2 outline-none" placeholder="اكتب ردك..."/><button class="rounded-full bg-[#4F46E5] text-white px-3">إرسال</button></form></div></div>${build(c.id, depth + 1)}`).join('');
            host.innerHTML = build(0, 0);
        } catch (error) { if (showErrors) toast(error.message, 'error'); }
    }

    function bindEvents() {
        app.addEventListener('click', async event => {
            const target = event.target.closest('button'); if (!target) return;
            if (target.matches('[data-tab]')) { switchTab(target.dataset.tab); return; }
            if (target.id === 'viewAllStoriesBtn') { switchTab('stories'); return; }
            if (target.id === 'closePageBtn') { if (typeof window.closeAddonFullPage === 'function') window.closeAddonFullPage(); return; }
            if (target.id === 'headerAddBtn') { $('#addDropdown').classList.toggle('hidden'); return; }
            if (target.id === 'addStoryCircleBtn') { $('#storyQuickFiles')?.click(); return; }
            if (target.id === 'openCreateStoryFromMenu' || target.id === 'openStoryModalFromTabBtn') { openStoryModal(); return; }
            if (target.id === 'openCreateDiaryFromMenu' || target.id === 'openDiaryModalBtn') { openDiaryModal(); return; }
            if (target.matches('[data-close-modal]')) { closeModal(target.dataset.closeModal); return; }
            if (target.matches('.open-story-author')) { openStoryAuthor(target.dataset.author); return; }
            if (target.matches('.grid-story-btn')) { openStory(Number(target.dataset.gridIndex)); return; }
            if (target.id === 'closeViewerBtn') { closeViewer(); return; }
            if (target.id === 'prevStoryBtn') { nextStory(-1); return; }
            if (target.id === 'nextStoryBtn') { nextStory(1); return; }
            if (target.id === 'viewerPauseBtn') { togglePause(); return; }
            if (target.id === 'viewerRepliesBtn') { await showStoryReplies(); return; }
            if (target.id === 'openNotificationsFromMenu') { showNotifications(); $('#addDropdown').classList.add('hidden'); return; }
            if (target.classList.contains('notification-item')) { await openNotification(target); return; }
            if (target.id === 'viewerDeleteBtn') { deleteCurrentStory(); return; }
            if (target.id === 'viewerEditBtn') { editCurrentStory(); return; }
            if (target.id === 'viewerPinBtn') { toggleStoryPin(); return; }
            if (target.id === 'viewerReportBtn') { reportItem('story', currentStory()?.id); return; }
            if (target.id === 'viewerShareBtn') { shareStory(currentStory()?.id); return; }
            if (target.id === 'storyUploadCancelBtn') { cancelModalUpload('story'); return; }
            if (target.id === 'diaryUploadCancelBtn') { cancelModalUpload('diary'); return; }
            if (target.classList.contains('quick-story-cancel-btn')) { cancelQuickStory(target.dataset.job); return; }
            if (target.classList.contains('story-react-btn')) { await storyReact(target.dataset.emoji,target); return; }
            if (target.classList.contains('diary-menu-btn')) { toggleDiaryMenu(target); return; }
            if (target.classList.contains('diary-edit-btn')) { const d=findDiary(target.dataset.id); if(d)openDiaryModal(d); return; }
            if (target.classList.contains('diary-pin-btn')) { await toggleDiaryPin(target.dataset.id); return; }
            if (target.classList.contains('diary-delete-btn')) { deleteDiary(target.dataset.id); return; }
            if (target.classList.contains('diary-report-btn')) { reportItem('diary', target.dataset.id); return; }
            if (target.classList.contains('diary-share-btn')) { shareDiary(target.dataset.id); return; }
            if (target.classList.contains('react-btn')) { await diaryReact(target.dataset.id, target.dataset.type,target); return; }
            if (target.classList.contains('toggle-comments-btn')) { toggleComments(target.dataset.id); return; }
            if (target.classList.contains('comment-reply-btn')) { const form=$(`[data-id="${target.dataset.id}"].comment-reply-form`);form?.classList.toggle('hidden');form?.querySelector('input')?.focus();return; }
            if (target.classList.contains('comment-react-btn')) { await commentReact(target.dataset.id,target.dataset.emoji); return; }
            if (target.classList.contains('comment-delete-btn')) { deleteComment(target.dataset.id); return; }
            if (target.classList.contains('cat-chip')) { state.category=target.dataset.cat; updateCategoryChipsUI(); renderDiaries(); return; }
        });

        app.addEventListener('submit', async event => {
            const form=event.target;
            if(form.id==='createStoryForm'){event.preventDefault();await submitStory();return;}
            if(form.id==='createDiaryForm'){event.preventDefault();await submitDiary();return;}
            if(form.id==='storyReplyForm'){event.preventDefault();await submitStoryReply();return;}
            if(form.classList.contains('add-comment-form')){event.preventDefault();await submitComment(form);return;}
            if(form.classList.contains('comment-reply-form')){event.preventDefault();await submitReply(form);return;}
        });

        $('#storyTextInput').addEventListener('input', e => { $('#storyTextPreview').textContent = e.target.value.trim() || 'اكتب رسالتك هنا...'; });
        $('#viewerViewsWrap').addEventListener('click', () => { if (currentStory()?.can_viewers) showViewers(); });
        $('#storyTypeTextBtn').addEventListener('click', () => setStoryType('text'));
        $('#storyTypeImageBtn').addEventListener('click', () => setStoryType('media'));
        $$('#storyBgChoices button').forEach(btn => btn.addEventListener('click', () => { state.storyBackground=btn.dataset.bg; $('#storyTextPreview').style.background=btn.dataset.bg; $$('#storyBgChoices button').forEach(b=>b.classList.remove('ring-2','ring-offset-2','ring-[#4F46E5]'));btn.classList.add('ring-2','ring-offset-2','ring-[#4F46E5]'); }));
        $$('.story-emoji-pick').forEach(btn => btn.addEventListener('click', () => { const input=$('#storyTextInput');input.value+=btn.textContent;input.dispatchEvent(new Event('input'));input.focus(); }));
        $('#storyImageFile').addEventListener('change', e => previewAndUpload(e.target.files[0], 'story'));
        $('#storyQuickFiles').addEventListener('change', e => { processQuickStories(Array.from(e.target.files || [])); e.target.value=''; });
        $('#diaryImageFileInput').addEventListener('change', e => previewAndUpload(e.target.files[0], 'diary'));
        $('#clearDiaryImageBtn').addEventListener('click', () => { if(state.diaryUploadController)state.diaryUploadController.cancel();state.diaryUploadController=null;state.diaryUploading=false;state.diaryUploadSeq++;discardUpload(state.diaryMediaId); state.diaryMediaId=0;state.diaryFileKind='';state.removeDiaryMedia=!!state.editingDiary;$('#diaryImageFileInput').value='';$('#diaryImagePreviewWrap').classList.add('hidden');['diaryImagePreview','diaryVideoPreview','diaryAudioPreview'].forEach(id=>{const el=$('#'+id);el.classList.add('hidden');el.removeAttribute('src');}); });
        $('#storyPrivacySelect').addEventListener('change', () => syncPrivacyRank('storyPrivacySelect','storyPrivacyRank'));
        $('#quickStoryPrivacy').addEventListener('change', () => syncPrivacyRank('quickStoryPrivacy','quickStoryPrivacyRank'));
        $('#diaryPrivacySelect').addEventListener('change', () => syncPrivacyRank('diaryPrivacySelect','diaryPrivacyRank'));
        $('#diarySearchInput').addEventListener('input', e => { state.search=e.target.value.trim();renderDiaries(); });
        $('#confirmCancelBtn').addEventListener('click', () => closeModal('confirmModal'));
        $('#confirmOkBtn').addEventListener('click', async () => { const fn=state.confirm;state.confirm=null;closeModal('confirmModal');if(fn)await fn(); });
        app.addEventListener('click', event => { if (!event.target.closest('#addDropdown') && !event.target.closest('#headerAddBtn')) $('#addDropdown')?.classList.add('hidden'); if(!event.target.closest('.diary-menu-btn')&&!event.target.closest('.diary-dropdown')) $$('.diary-dropdown').forEach(el=>el.classList.add('hidden')); });
        $('#viewerContentArea').addEventListener('click', e => { if (e.target.closest('video, audio, button')) return; const rect=e.currentTarget.getBoundingClientRect();nextStory(e.clientX>rect.left+rect.width/2?-1:1); });
        app.addEventListener('keydown', e => { if(!app || !app.isConnected || $('#storyViewer').classList.contains('hidden'))return; if(e.key==='Escape')closeViewer();if(e.key==='ArrowLeft')nextStory(1);if(e.key==='ArrowRight')nextStory(-1);if(e.key===' ') {e.preventDefault();togglePause();} });
    }

    function updateCategoryChipsUI() {
        $$('.cat-chip').forEach(chip => { const active=chip.dataset.cat===state.category;chip.className=`cat-chip shrink-0 px-3.5 py-1.5 rounded-full text-xs font-${active?'extrabold':'bold'} ${active?'bg-[#4F46E5] text-white':'bg-[#F3F4F6] text-[#4B5563] hover:bg-[#E5E7EB]'} transition`; });
    }
    function openStoryModal(story) {
        if(!story && (state.storyUploading || state.storyMediaId)){ $('#createStoryModal').classList.remove('hidden'); return; }
        state.storyUploadSeq++;state.storyUploading=false;discardUpload(state.storyMediaId);state.storyMediaId=0;revokePreview('story');
        state.editingStory=story?story.id:0;state.editingStoryType=story?.type||'text';state.storyFileKind=story?.media?.kind||'';state.storyRequestKey='';
        $('#createStoryModal').dataset.mode=story?'edit':'create';$('#createStoryModal h3').textContent=story?'تعديل القصة':'إنشاء قصة جديدة';$('#createStoryForm button[type="submit"]').textContent=story?'حفظ التعديلات':'نشر القصة الآن';
        $('#storyTextInput').value=story?.type==='text'?story.text:'';$('#storyImageCaption').value=story?.caption||'';$('#storyTextPreview').textContent=$('#storyTextInput').value||'اكتب رسالتك هنا...';
        state.storyBackground=story?.background||'linear-gradient(135deg,#4F46E5,#9333EA)';$('#storyTextPreview').style.background=state.storyBackground;
        fillPrivacy($('#storyPrivacySelect'),story?.privacy||'public');$('#storyPrivacyRank').value=story?.privacy_rank||0;syncPrivacyRank('storyPrivacySelect','storyPrivacyRank');
        setStoryType(story && story.type!=='text'?'media':'text');$('#storyImageFile').value='';$('#storyUploadProgress').classList.add('hidden');$('#storyUploadStatus').textContent='';
        $('#storyImagePreviewWrap').classList.toggle('hidden',!story?.media);$('#storyImagePlaceholder').classList.toggle('hidden',!!story?.media);
        ['storyImagePreview','storyVideoPreview','storyAudioPreview'].forEach(id=>{const el=$('#'+id);el.classList.add('hidden');if(el.tagName==='IMG'||el.tagName==='VIDEO')el.removeAttribute('src');});
        if(story?.media){const kind=story.media.kind;const preview=kind==='image'?$('#storyImagePreview'):kind==='video'?$('#storyVideoPreview'):$('#storyAudioPreview');preview.src=story.media.url;preview.classList.remove('hidden');}
        $('#createStoryModal').classList.remove('hidden');
    }
    function openDiaryModal(diary) {
        if(!diary && (state.diaryUploading || state.diaryMediaId)){ $('#createDiaryModal').classList.remove('hidden'); return; }
        state.diaryUploadSeq++;state.diaryUploading=false;discardUpload(state.diaryMediaId);state.diaryMediaId=0;revokePreview('diary');state.editingDiary=diary?diary.id:0;state.diaryFileKind=diary?.media?.kind||'';state.removeDiaryMedia=false;state.diaryRequestKey='';
        $('#createDiaryModal').dataset.mode=diary?'edit':'create';$('#createDiaryModal h3').textContent=diary?'تعديل اليومية':'كتابة يومية جديدة';$('#createDiaryForm button[type="submit"]').textContent=diary?'حفظ التعديلات':'نشر اليومية';
        $('#diaryTitleInput').value=diary?.title||'';$('#diaryContentInput').value=diary?.content||'';$('#diaryCategorySelect').value=diary?.category||'خواطر';$('#diaryTagsInput').value=(diary?.tags||[]).join(' ');fillPrivacy($('#diaryPrivacySelect'),diary?.privacy||'public');$('#diaryPrivacyRank').value=diary?.privacy_rank||0;syncPrivacyRank('diaryPrivacySelect','diaryPrivacyRank');$('#diaryImageFileInput').value='';$('#diaryUploadProgress').classList.add('hidden');$('#diaryUploadStatus').textContent='';$('#diaryImagePreviewWrap').classList.toggle('hidden',!diary?.media);$('#createDiaryModal').classList.remove('hidden');
        ['diaryImagePreview','diaryVideoPreview','diaryAudioPreview'].forEach(id=>{const el=$('#'+id);el.classList.add('hidden');el.removeAttribute('src');});
        if(diary?.media){const preview=diary.media.kind==='image'?$('#diaryImagePreview'):diary.media.kind==='video'?$('#diaryVideoPreview'):$('#diaryAudioPreview');preview.src=diary.media.url;preview.classList.remove('hidden');}
    }
    function setStoryType(type) {
        const isText=type==='text';
        $('#storyTypeTextBtn').className=`py-2 rounded-lg text-xs font-${isText?'extrabold':'bold'} ${isText?'bg-white text-[#4F46E5] shadow-sm':'text-[#4B5563]'} transition`;
        $('#storyTypeImageBtn').className=`py-2 rounded-lg text-xs font-${!isText?'extrabold':'bold'} ${!isText?'bg-white text-[#4F46E5] shadow-sm':'text-[#4B5563]'} transition`;
        $('#storyTextFields').classList.toggle('hidden',!isText);$('#storyImageFields').classList.toggle('hidden',isText);
        state.currentStoryType=isText?'text':(state.storyFileKind||'image');
    }
    function openDiaryModalFromButton(){openDiaryModal(null);}

    function setUploadProgress(context, percent) {
        const isStory=context==='story';const circle=$('#'+(isStory?'storyUploadCircle':'diaryUploadCircle'));const text=$('#'+(isStory?'storyUploadPercent':'diaryUploadPercent'));
        const value=Math.max(0,Math.min(100,Number(percent)||0));if(circle)circle.style.background=`conic-gradient(#4F46E5 ${value*3.6}deg,#E5E7EB ${value*3.6}deg)`;if(text)text.textContent=Math.round(value)+'%';
    }

    async function previewAndUpload(file, context) {
        if (!file) return;
        const isStory=context==='story';
        const seqKey=isStory?'storyUploadSeq':'diaryUploadSeq';const previewKey=isStory?'storyPreviewUrl':'diaryPreviewUrl';
        const seq=++state[seqKey];
        if(isStory){if(state.storyUploadController)state.storyUploadController.cancel();discardUpload(state.storyMediaId);state.storyMediaId=0;}else{if(state.diaryUploadController)state.diaryUploadController.cancel();discardUpload(state.diaryMediaId);state.diaryMediaId=0;state.removeDiaryMedia=false;}
        revokePreview(context);
        const ext=file.name.split('.').pop().toLowerCase();
        const kind=file.type.startsWith('image/')?'image':file.type.startsWith('video/')?'video':file.type.startsWith('audio/')?'audio':(['jpg','jpeg','png','webp','gif'].includes(ext)?'image':(['mp4','webm'].includes(ext)?'video':(['mp3','ogg','wav'].includes(ext)?'audio':'')));
        if (!kind) { toast('نوع الملف غير مدعوم.','error');return; }
        if(isStory){state.storyMediaId=0;state.storyFileKind=kind;state.currentStoryType=kind;state.storyUploading=true;}else{state.diaryMediaId=0;state.diaryFileKind=kind;state.diaryUploading=true;}
        const url=URL.createObjectURL(file);state[previewKey]=url;
        if(isStory){
            ['storyImagePreview','storyVideoPreview'].forEach(id=>{const el=$('#'+id);el.classList.add('hidden');el.removeAttribute('src');});$('#storyAudioPreview').classList.add('hidden');$('#storyImagePreviewWrap').classList.remove('hidden');$('#storyImagePlaceholder').classList.add('hidden');
            if(kind==='image'){$('#storyImagePreview').src=url;$('#storyImagePreview').classList.remove('hidden');}else if(kind==='video'){$('#storyVideoPreview').src=url;$('#storyVideoPreview').classList.remove('hidden');}else $('#storyAudioPreview').classList.remove('hidden');
            $('#storyUploadProgress').classList.remove('hidden');setUploadProgress('story',0);$('#storyUploadStatus').textContent='جاري رفع الملف...';
        }else{
            ['diaryImagePreview','diaryVideoPreview','diaryAudioPreview'].forEach(id=>{const el=$('#'+id);el.classList.add('hidden');el.removeAttribute('src');});$('#diaryImagePreviewWrap').classList.remove('hidden');
            const target=kind==='image'?$('#diaryImagePreview'):kind==='video'?$('#diaryVideoPreview'):$('#diaryAudioPreview');target.src=url;target.classList.remove('hidden');$('#diaryUploadProgress').classList.remove('hidden');setUploadProgress('diary',0);$('#diaryUploadStatus').textContent='جاري رفع الملف...';
        }
        const transfer=uploadFile(file,context,percent=>{if(state[seqKey]===seq)setUploadProgress(context,percent);});
        if(isStory)state.storyUploadController=transfer;else state.diaryUploadController=transfer;
        try {
            const result=await transfer.promise;
            if(state[seqKey]!==seq){discardUpload(result.media_id);return;}
            if(isStory){state.storyUploading=false;state.storyMediaId=result.media_id;state.storyUploadController=null;$('#storyUploadStatus').textContent='تم رفع الملف بنجاح.';setStoryType('media');}
            else{state.diaryUploading=false;state.diaryMediaId=result.media_id;state.diaryUploadController=null;$('#diaryUploadStatus').textContent='تم رفع الملف بنجاح.';}
            toast('اكتمل رفع المرفق. يمكنك الآن نشر المحتوى.','success');
        }catch(error){if(state[seqKey]!==seq)return;if(isStory){state.storyUploading=false;state.storyMediaId=0;state.storyUploadController=null;$('#storyUploadStatus').textContent=error.message;}else{state.diaryUploading=false;state.diaryMediaId=0;state.diaryUploadController=null;$('#diaryUploadStatus').textContent=error.message;}toast(error.message,'error');}
    }

    function uploadFile(file, context, progress) {
        let cancelled=false, uploadId='', activeXhr=null;
        const cancelledError=()=>new Error('تم إلغاء رفع الملف.');
        const wait=ms=>new Promise(resolve=>window.setTimeout(resolve,ms));
        const sendChunk=(blob,offset,chunkSize)=>new Promise((resolve,reject)=>{
            const xhr=new XMLHttpRequest();activeXhr=xhr;const form=new FormData();form.append('action','upload_chunk');form.append('token',window.utk||'');form.append('upload_id',uploadId);form.append('offset',String(offset));form.append('chunk',blob,'chunk.bin');
            xhr.open('POST',API,true);xhr.withCredentials=true;xhr.upload.onprogress=e=>{if(e.lengthComputable)progress(Math.min(99,Math.round((offset+e.loaded)/(file.size||1)*100)));};
            xhr.onload=()=>{activeXhr=null;let result;try{result=JSON.parse(xhr.responseText);}catch(_){const error=new Error('تعذر قراءة استجابة جزء الرفع.');error.permanent=xhr.status>=400&&xhr.status<500&&![408,425,429].includes(xhr.status);error.transient=!error.permanent;reject(error);return;}if(xhr.status>=200&&xhr.status<300&&result.ok)resolve(result.data||{});else {const error=new Error(result.message||'تعذر رفع جزء الملف.');error.permanent=(xhr.status>=400&&xhr.status<500&&![408,425,429].includes(xhr.status))||(xhr.status>=200&&xhr.status<300&&!(result&&/تغير موضع الرفع/.test(result.message||'')));reject(error);}};
            xhr.onerror=()=>{activeXhr=null;const error=new Error('تعذر الاتصال بالخادم أثناء رفع جزء من الملف.');error.transient=true;reject(error);};xhr.onabort=()=>{activeXhr=null;reject(cancelledError());};xhr.send(form);
        });
        const promise=(async()=>{
            try {
                const begun=await api('upload_begin',{context,file_name:file.name,file_size:file.size});uploadId=begun.upload_id;const chunkSize=Math.max(65536,Number(begun.chunk_size)||262144);let offset=Number(begun.uploaded_size)||0;
                while(offset<file.size){if(cancelled)throw cancelledError();const end=Math.min(file.size,offset+chunkSize);const blob=file.slice(offset,end);let completed=false,lastError=null;
                    let attempt=0;
                    while(!completed){
                        if(cancelled)throw cancelledError();
                        try{const result=await sendChunk(blob,offset,chunkSize);offset=Number(result.uploaded_size)||end;completed=true;progress(Math.min(99,Math.round(offset/file.size*100)));}
                        catch(error){lastError=error;if(cancelled)throw cancelledError();if(error.permanent)throw error;
                            try{const status=await api('upload_status',{upload_id:uploadId});const received=Number(status.uploaded_size)||0;if(received>=end){offset=received;completed=true;}else if(received!==offset){offset=received;completed=true;} }
                            catch(statusError){lastError=statusError;if(/جلسة الرفع غير موجودة|انتهت/.test(statusError.message||'')){statusError.permanent=true;throw statusError;}}
                            if(!completed){if(!navigator.onLine){while(!navigator.onLine){if(cancelled)throw cancelledError();await wait(500);}}else await wait(Math.min(10000,700*(++attempt)));}
                        }
                    }
                }
                let finished=null,finishAttempt=0;
                while(!finished){
                    if(cancelled)throw cancelledError();
                    try{finished=await api('upload_finish',{upload_id:uploadId});}
                    catch(finishError){
                        if(cancelled)throw cancelledError();if(finishError.permanent)throw finishError;
                        try{const status=await api('upload_status',{upload_id:uploadId});if(status.finished&&Number(status.media_id)>0){finished=status;break;}}
                        catch(statusError){if(statusError.permanent)throw statusError;}
                        if(!navigator.onLine){while(!navigator.onLine){if(cancelled)throw cancelledError();await wait(500);}}
                        else await wait(Math.min(10000,700*(++finishAttempt)));
                    }
                }
                progress(100);uploadId='';return finished;
            } catch(error){if(uploadId&&(cancelled||error.permanent))api('upload_cancel',{upload_id:uploadId}).catch(()=>{});throw error;}
        })();
        return {promise,cancel(){if(cancelled)return;cancelled=true;if(activeXhr)activeXhr.abort();if(uploadId)api('upload_cancel',{upload_id:uploadId}).catch(()=>{});}};
    }

    function cancelModalUpload(context) {
        const isStory=context==='story';const controller=isStory?state.storyUploadController:state.diaryUploadController;const mediaId=isStory?state.storyMediaId:state.diaryMediaId;
        if(controller)controller.cancel();if(mediaId)discardUpload(mediaId);
        if(isStory){state.storyUploadSeq++;state.storyUploading=false;state.storyUploadController=null;state.storyMediaId=0;state.storyFileKind='';$('#storyUploadStatus').textContent='تم إلغاء الرفع.';setUploadProgress('story',0);$('#storyImagePreviewWrap').classList.add('hidden');$('#storyImagePlaceholder').classList.remove('hidden');['storyImagePreview','storyVideoPreview','storyAudioPreview'].forEach(id=>{const el=$('#'+id);el.classList.add('hidden');el.removeAttribute('src');});}
        else{state.diaryUploadSeq++;state.diaryUploading=false;state.diaryUploadController=null;state.diaryMediaId=0;state.diaryFileKind='';state.removeDiaryMedia=!!state.editingDiary;$('#diaryUploadStatus').textContent='تم إلغاء الرفع.';setUploadProgress('diary',0);$('#diaryImagePreviewWrap').classList.add('hidden');['diaryImagePreview','diaryVideoPreview','diaryAudioPreview'].forEach(id=>{const el=$('#'+id);el.classList.add('hidden');el.removeAttribute('src');});}
        revokePreview(context);
    }

    function releaseQuickStoryPreviews(jobs) {
        jobs.forEach(job=>{if(job.previewUrl){URL.revokeObjectURL(job.previewUrl);job.previewUrl='';}});
    }

    function renderQuickStoryQueue() {
        state.quickStoryJobs=uploadRuntime.quickStoryJobs;state.quickStoryBatchRunning=uploadRuntime.quickStoryBatchRunning;
        const host=$('#storyUploadQueue');if(!host||!app||!app.isConnected)return;const jobs=uploadRuntime.quickStoryJobs.filter(job=>!job.removed);
        host.classList.toggle('hidden',!jobs.length);
        host.innerHTML=jobs.map(job=>{const percent=Math.max(0,Math.min(100,Number(job.percent)||0));const preview=job.previewUrl&&job.kind==='image'?`<img src="${esc(job.previewUrl)}" alt="" class="w-full h-full object-cover"/>`:`<span class="text-xl font-bold text-[#4F46E5]">${job.kind==='video'?'▶':job.kind==='audio'?'♫':'＋'}</span>`;return `<div class="flex flex-col items-center gap-1 w-[68px] shrink-0" data-quick-job="${esc(job.id)}"><div class="relative w-16 h-16 rounded-full p-[3px]" style="background:conic-gradient(#4F46E5 ${percent}%,#E5E7EB ${percent}% 100%)"><div class="w-full h-full rounded-full overflow-hidden border-2 border-white bg-[#F3F4F6] grid place-items-center">${preview}</div>${job.status==='done'?'<span class="absolute inset-0 rounded-full bg-black/25 text-white flex items-center justify-center text-lg font-black">✓</span>':''}<button type="button" class="quick-story-cancel-btn absolute -top-1 -right-1 w-6 h-6 rounded-full bg-white border border-red-200 text-red-600 shadow-sm font-extrabold leading-none" data-job="${esc(job.id)}" aria-label="إلغاء هذا الرفع">×</button></div><p class="w-full text-[9px] font-bold truncate text-[#374151] text-center" title="${esc(job.file.name)}">${esc(job.file.name)}</p><p class="text-[9px] text-[#6B7280]">${esc(job.statusLabel)}${job.status==='uploading'?' · '+Math.round(percent)+'%':''}</p></div>`;}).join('');
    }

    function updateQuickStoryQueue() {
        uploadRuntime.quickStoryJobs=state.quickStoryJobs;uploadRuntime.quickStoryBatchRunning=state.quickStoryBatchRunning;
        window.dispatchEvent(new Event('sd-quick-story-upload-update'));
    }

    async function processQuickStories(files) {
        if(!files.length||uploadRuntime.quickStoryBatchRunning)return;
        const max=Math.max(1,Math.min(20,Number(state.settings.story_max_batch_items)||5));
        if(files.length>max){toast(`الحد الأقصى الذي حددته الإدارة هو ${max} قصص في الرفع الواحد.`, 'info');files=files.slice(0,max);}
        const jobs=files.map((file,index)=>({id:requestKey()+'_'+index,file,kind:file.type.startsWith('image/')?'image':file.type.startsWith('video/')?'video':file.type.startsWith('audio/')?'audio':'',previewUrl:file.type.startsWith('image/')?URL.createObjectURL(file):'',percent:0,status:'queued',statusLabel:'في الانتظار',controller:null,media_id:0,removed:false,cancelled:false}));
        state.quickStoryJobs=jobs;state.quickStoryBatchRunning=true;updateQuickStoryQueue();
        let failed=null;
        for(const job of jobs){
            if(job.cancelled)continue;
            try{
                job.status='uploading';job.statusLabel='جارٍ الرفع';updateQuickStoryQueue();
                const transfer=uploadFile(job.file,'story',pct=>{job.percent=pct;updateQuickStoryQueue();});job.controller=transfer;
                const result=await transfer.promise;if(job.cancelled){discardUpload(result.media_id);continue;}
                job.media_id=Number(result.media_id);job.status='done';job.statusLabel='اكتمل الرفع';job.percent=100;job.controller=null;updateQuickStoryQueue();
            }catch(error){if(!job.cancelled){job.status='error';job.statusLabel='تعذر الرفع';failed=error;updateQuickStoryQueue();break;}}
        }
        if(failed){jobs.forEach(job=>{if(job.controller)job.controller.cancel();if(job.media_id)discardUpload(job.media_id);job.media_id=0;job.status='error';job.statusLabel='تعذر الرفع';});state.quickStoryBatchRunning=false;uploadRuntime.quickStoryBatchRunning=false;toast(failed.message+' لم يتم نشر أي قصة من هذه المجموعة.','error');window.setTimeout(()=>{if(uploadRuntime.quickStoryJobs===jobs){releaseQuickStoryPreviews(jobs);state.quickStoryJobs=[];uploadRuntime.quickStoryJobs=[];updateQuickStoryQueue();}},3000);return;}
        const completed=jobs.filter(job=>!job.cancelled&&job.media_id>0);
        if(!completed.length){state.quickStoryBatchRunning=false;uploadRuntime.quickStoryBatchRunning=false;releaseQuickStoryPreviews(jobs);state.quickStoryJobs=[];uploadRuntime.quickStoryJobs=[];updateQuickStoryQueue();return;}
        try{
            await api('create_story_batch',{media_ids:JSON.stringify(completed.map(job=>job.media_id)),privacy:formPrivacy($('#quickStoryPrivacy')?.value||'public'),privacy_rank:Number($('#quickStoryPrivacyRank')?.value||0)});
            completed.forEach(job=>job.media_id=0);toast(`تم نشر ${completed.length} قصة بعد اكتمال الرفع.`, 'success');
            releaseQuickStoryPreviews(jobs);state.quickStoryJobs=[];uploadRuntime.quickStoryJobs=[];updateQuickStoryQueue();await loadBootstrap();
        }catch(error){completed.forEach(job=>{if(job.media_id)discardUpload(job.media_id);job.media_id=0;job.status='error';job.statusLabel='تعذر النشر';});toast(error.message,'error');window.setTimeout(()=>{if(uploadRuntime.quickStoryJobs===jobs){releaseQuickStoryPreviews(jobs);state.quickStoryJobs=[];uploadRuntime.quickStoryJobs=[];updateQuickStoryQueue();}},3000);}
        finally{state.quickStoryBatchRunning=false;uploadRuntime.quickStoryBatchRunning=false;}
    }

    function cancelQuickStory(id) {
        const job=uploadRuntime.quickStoryJobs.find(item=>item.id===id);if(!job||job.cancelled)return;job.cancelled=true;job.removed=true;
        if(job.controller)job.controller.cancel();if(job.media_id){discardUpload(job.media_id);job.media_id=0;}if(job.previewUrl){URL.revokeObjectURL(job.previewUrl);job.previewUrl='';}updateQuickStoryQueue();
        if(state.quickStoryJobs.every(item=>item.cancelled)){updateQuickStoryQueue();}
    }

    async function submitStory() {
        const type=state.currentStoryType||'text';const text=$('#storyTextInput').value.trim();const mediaId=state.storyMediaId;if(state.storyUploading){toast('انتظر حتى يكتمل رفع الملف.','info');return;}
        if(type==='text'&&!text){toast('اكتب محتوى القصة أولاً.','error');return;}
        if(type!=='text'&&!mediaId&&!state.editingStory){toast('اختر ملفاً وانتظر اكتمال رفعه.','error');return;}
        if(type!=='text'&&!mediaId&&state.editingStory&&state.editingStoryType==='text'){toast('اختر ملفاً جديداً لهذا النوع من القصص.','error');return;}
        const payload={type:type==='media'?(state.storyFileKind||'image'):type,text,caption:$('#storyImageCaption').value,background:state.storyBackground||'linear-gradient(135deg,#4F46E5,#9333EA)',privacy:formPrivacy($('#storyPrivacySelect').value),privacy_rank:$('#storyPrivacyRank').value,media_id:mediaId,request_key:(state.storyRequestKey||(state.storyRequestKey=requestKey()))};
        const submit=$('#createStoryForm button[type="submit"]');submit.disabled=true;
        try{if(state.editingStory){payload.id=state.editingStory;await api('edit_story',payload);}else await api('create_story',payload);state.storyMediaId=0;state.storyRequestKey='';state.storyUploadController=null;revokePreview('story');closeModal('createStoryModal');state.editingStory=0;toast('تم حفظ القصة بنجاح.','success');await loadBootstrap();}
        catch(error){toast(error.message,'error');}finally{submit.disabled=false;}
    }
    async function submitDiary() {
        const content=$('#diaryContentInput').value.trim();if(state.diaryUploading){toast('انتظر حتى يكتمل رفع المرفق.','info');return;}if(!content&&!state.diaryMediaId&&!state.editingDiary){toast('اكتب محتوى اليومية أو أرفق ملفاً.','error');return;}
        const payload={title:$('#diaryTitleInput').value,content,category:$('#diaryCategorySelect').value,tags:$('#diaryTagsInput').value,privacy:formPrivacy($('#diaryPrivacySelect').value),privacy_rank:$('#diaryPrivacyRank').value,media_id:state.diaryMediaId,remove_media:state.removeDiaryMedia?1:0,request_key:(state.diaryRequestKey||(state.diaryRequestKey=requestKey()))};
        const submit=$('#createDiaryForm button[type="submit"]');submit.disabled=true;
        try{if(state.editingDiary){payload.id=state.editingDiary;await api('edit_diary',payload);}else await api('create_diary',payload);state.diaryMediaId=0;state.removeDiaryMedia=false;state.diaryRequestKey='';state.diaryUploadController=null;revokePreview('diary');closeModal('createDiaryModal');state.editingDiary=0;toast('تم حفظ اليومية بنجاح.','success');await loadBootstrap();}
        catch(error){toast(error.message,'error');}finally{submit.disabled=false;}
    }
    function currentStory(){return state.storyIndex>=0?state.stories[state.storyIndex]:null;}
    function findDiary(id){return state.diaries.find(d=>d.id===Number(id));}
    async function submitStoryReply(){const input=$('#storyReplyInput');const text=input.value.trim();const story=currentStory();if(!story||!text)return;try{await api('story_reply',{id:story.id,text});input.value='';toast('تم إرسال الرد لصاحب القصة.','success');}catch(error){toast(error.message,'error');}}
    async function storyReact(emoji,button){const story=currentStory();if(!story)return;try{const result=await api('story_react',{id:story.id,reaction:emoji});if(story.reactions){if(result.previous&&result.previous!==emoji){story.reactions[result.previous]={...(story.reactions[result.previous]||{}),count:Math.max(0,(story.reactions[result.previous]?.count||1)-1),active:false};const oldButton=$$('.story-react-btn').find(item=>item.dataset.emoji===result.previous);if(oldButton){const n=oldButton.querySelector('[data-count]');if(n)n.textContent=story.reactions[result.previous].count||'';oldButton.classList.remove('bg-white/35');}}story.reactions[emoji]={...(story.reactions[emoji]||{}),count:result.count,active:!!result.active};}const count=button?.querySelector('[data-count]');if(count)count.textContent=result.count>0?result.count:'';button?.classList.toggle('bg-white/35',!!result.active);const icon=button?.querySelector('.sd-reaction-icon');if(icon){icon.classList.remove('sd-reaction-pop');void icon.offsetWidth;icon.classList.add('sd-reaction-pop');}}catch(error){toast(error.message,'error');}}
    async function showNotifications(){
        try{
            const result=await api('notifications');const items=result.items||[];const unread=items.filter(item=>!item.read).length;
            $('#notificationUnreadCount').textContent=unread?`(${unread})`:'';
            const html=items.length?items.map(item=>`<button type="button" class="notification-item w-full text-right flex items-start gap-3 py-3 border-b border-gray-100 ${item.read?'opacity-60':''}" data-id="${item.id}" data-type="${esc(item.object_type)}" data-event="${esc(item.type)}" data-object="${item.object_id}"><span class="w-8 h-8 rounded-full bg-[#EEF2FF] text-[#4F46E5] flex items-center justify-center shrink-0"><i class="fa fa-bell"></i></span><span class="flex-1 min-w-0"><span class="block text-xs font-extrabold text-[#111827]">${esc(item.message)}</span><span class="block text-[10px] text-[#6B7280] mt-1">${esc(item.time)}</span></span>${!item.read?'<span class="w-2 h-2 mt-2 rounded-full bg-[#4F46E5]"></span>':''}</button>`).join(''):'<p class="text-sm text-[#6B7280] text-center py-6">لا توجد إشعارات حالياً.</p>';
            showInlinePanel('الإشعارات',html);
        }catch(error){toast(error.message,'error');}
    }
    async function openNotification(button){
        const id=Number(button.dataset.id),type=button.dataset.type,eventType=button.dataset.event,objectId=Number(button.dataset.object);try{await api('notification_read',{id});button.classList.add('opacity-60');button.querySelector('.w-2.h-2')?.remove();const count=$('#notificationUnreadCount');const n=parseInt((count.textContent.match(/\d+/)||['0'])[0],10);count.textContent=n>1?`(${n-1})`:'';}catch(_){ }
        $('#sdInlinePanel')?.remove();if(type==='story'){const index=state.stories.findIndex(x=>x.id===objectId);if(index>=0){openStory(index);if(eventType==='story_reply')window.setTimeout(()=>showStoryReplies(),120);}else toast('لم تعد القصة متاحة أو انتهت صلاحيتها.','info');}else if(type==='diary'){const card=$(`[data-diary-id="${objectId}"]`);if(card){card.scrollIntoView({behavior:'smooth',block:'center'});card.classList.add('ring-2','ring-[#4F46E5]');window.setTimeout(()=>card.classList.remove('ring-2','ring-[#4F46E5]'),1500);}else toast('لم تعد اليومية متاحة أو انتهت صلاحيتها.','info');}
    }
    async function showStoryReplies(){
        const story=currentStory();if(!story||!story.mine)return;
        try{const result=await api('story_replies',{id:story.id});const items=result.replies||[];const html=items.length?items.map(r=>`<div class="flex items-start gap-3 py-3 border-b border-gray-100"><img src="${esc(r.avatar)}" class="w-9 h-9 rounded-full object-cover" alt=""/><div class="flex-1 min-w-0"><div class="flex justify-between gap-2"><b class="text-xs text-gray-900">${esc(r.author)}</b><span class="text-[10px] text-gray-500">${esc(r.time)}</span></div><p class="text-sm text-gray-700 mt-1 break-words">${esc(r.text)}</p></div></div>`).join(''):'<p class="text-sm text-gray-500 text-center py-5">لا توجد ردود على هذه القصة بعد.</p>';showInlinePanel('ردود القصة',html);}catch(error){toast(error.message,'error');}
    }
    async function showViewers(){const story=currentStory();if(!story)return;try{const result=await api('story_viewers',{id:story.id});const items=result.viewers||[];const html=items.length?items.map(v=>`<div class="flex items-center gap-3 py-2 border-b border-gray-100"><img src="${esc(v.avatar)}" class="w-9 h-9 rounded-full object-cover"/><div class="flex-1"><p class="text-sm font-bold">${esc(v.name)}</p><p class="text-[10px] text-gray-500">${esc(v.time)}</p></div></div>`).join(''):'<p class="text-sm text-gray-500 text-center py-5">لا توجد مشاهدات بعد.</p>';showInlinePanel('المشاهدون',html);}catch(error){toast(error.message,'error');}}
    function showInlinePanel(title, html){let panel=$('#sdInlinePanel');if(!panel){panel=document.createElement('div');panel.id='sdInlinePanel';panel.className='absolute inset-0 z-[80] bg-black/50 flex items-center justify-center p-3';panel.innerHTML='<div class="bg-white rounded-2xl w-full max-w-sm max-h-[80%] overflow-hidden shadow-2xl"><div class="flex items-center justify-between p-4 border-b"><b class="text-sm" data-panel-title></b><button type="button" data-panel-close class="w-8 h-8 rounded-full bg-gray-100">✕</button></div><div data-panel-body class="p-4 overflow-y-auto sd-viewers-list"></div></div>';app.appendChild(panel);panel.addEventListener('click',e=>{if(e.target===panel||e.target.closest('[data-panel-close]'))panel.remove();});}panel.querySelector('[data-panel-title]').textContent=title;panel.querySelector('[data-panel-body]').innerHTML=html;}
    async function deleteCurrentStory(){const story=currentStory();if(!story)return;togglePause(true);confirmAction('حذف القصة','هل أنت متأكد من حذف هذه القصة؟ لا يمكن التراجع عن هذا الإجراء.',async()=>{try{await api('delete_story',{id:story.id});toast('تم حذف القصة.','success');closeViewer();await loadBootstrap();}catch(error){toast(error.message,'error');}});}
    async function editCurrentStory(){const story=currentStory();if(!story)return;togglePause(true);closeViewer();openStoryModal(story);}
    async function toggleStoryPin(){const story=currentStory();if(!story)return;try{const r=await api('pin_story',{id:story.id});story.pinned=!!r.pinned;toast('تم تحديث تثبيت القصة.','success');await loadBootstrap();const idx=state.stories.findIndex(s=>s.id===story.id);if(idx>=0)openStory(idx);}catch(error){toast(error.message,'error');}}
    function toggleDiaryMenu(button){const id=button.dataset.id;const dd=$(`[data-dropdown-for="${id}"]`);$$('.diary-dropdown').forEach(el=>{if(el!==dd)el.classList.add('hidden');});dd?.classList.toggle('hidden');}
    async function diaryReact(id,reaction,button){try{const result=await api('diary_react',{id,reaction});const diary=findDiary(id);if(diary){if(result.previous)diary.reactions[result.previous]={...(diary.reactions[result.previous]||{}),count:Math.max(0,(diary.reactions[result.previous]?.count||1)-1),active:false};diary.reactions[reaction]={...(diary.reactions[reaction]||{}),count:result.count,active:!!result.active};}if(result.previous){const card=$(`[data-diary-id="${Number(id)}"]`);const previous=$$('.react-btn',card||document).find(item=>item.dataset.type===result.previous);if(previous){previous.classList.remove('bg-[#DBEAFE]','text-[#1D4ED8]');previous.classList.add('bg-[#F3F4F6]','text-[#374151]');const n=previous.querySelector('[data-count]');if(n)n.textContent=diary?.reactions[result.previous].count||'';}}if(button){button.classList.toggle('bg-[#DBEAFE]',!!result.active);button.classList.toggle('text-[#1D4ED8]',!!result.active);button.classList.toggle('bg-[#F3F4F6]',!result.active);button.classList.toggle('text-[#374151]',!result.active);const n=button.querySelector('[data-count]');if(n)n.textContent=result.count>0?result.count:'';const icon=button.querySelector('.sd-reaction-icon');if(icon){icon.classList.remove('sd-reaction-pop');void icon.offsetWidth;icon.classList.add('sd-reaction-pop');}}}catch(error){toast(error.message,'error');}}
    function toggleComments(id){const num=Number(id);if(state.openedComments.has(num))state.openedComments.delete(num);else state.openedComments.add(num);renderDiaries();}
    async function submitComment(form){const id=form.dataset.id;const input=form.querySelector('input');const text=input.value.trim();if(!text)return;try{await api('diary_comment',{id,text,parent_id:0});input.value='';state.openedComments.add(Number(id));await loadBootstrap();state.openedComments.add(Number(id));renderDiaries();await loadComments(Number(id),true);toast('تم إضافة تعليقك.','success');}catch(error){toast(error.message,'error');}}
    async function submitReply(form){const diaryId=form.dataset.diary;const parentId=form.dataset.id;const input=form.querySelector('input');const text=input.value.trim();if(!text)return;try{await api('diary_comment',{id:diaryId,parent_id:parentId,text});input.value='';await loadComments(Number(diaryId),true);toast('تم إرسال الرد.','success');}catch(error){toast(error.message,'error');}}
    async function commentReact(id,emoji){try{await api('comment_react',{id,reaction:emoji||((state.settings.reactions||[])[0]?.emoji||'👍')});const open=Array.from(state.openedComments);for(const diaryId of open)await loadComments(diaryId,false);}catch(error){toast(error.message,'error');}}
    async function deleteComment(id){confirmAction('حذف التعليق','هل تريد حذف هذا التعليق؟',async()=>{try{await api('delete_comment',{id});for(const diaryId of state.openedComments)await loadComments(diaryId,false);toast('تم حذف التعليق.','success');}catch(error){toast(error.message,'error');}});}
    async function toggleDiaryPin(id){try{await api('pin_diary',{id});toast('تم تحديث تثبيت اليومية.','success');await loadBootstrap();}catch(error){toast(error.message,'error');}}
    function deleteDiary(id){confirmAction('حذف اليومية','هل أنت متأكد من حذف هذه اليومية نهائياً؟',async()=>{try{await api('delete_diary',{id});toast('تم حذف اليومية.','success');await loadBootstrap();}catch(error){toast(error.message,'error');}});}
    async function reportItem(type,id){if(!id)return;const reason=window.prompt('اكتب سبب الإبلاغ (اختياري):','');if(reason===null)return;try{await api('report',{type,id,reason});toast('تم إرسال البلاغ للمراجعة.','success');}catch(error){toast(error.message,'error');}}
    function shareUrl(type,id){const url=new URL(window.location.href);url.searchParams.delete('sd_story');url.searchParams.delete('sd_diary');url.hash='';url.searchParams.set(type==='story'?'sd_story':'sd_diary',String(id));return url.toString();}
    async function copyShareUrl(type,id){if(!id)return;const url=shareUrl(type,id);try{if(navigator.clipboard&&navigator.clipboard.writeText)await navigator.clipboard.writeText(url);else{const temp=document.createElement('textarea');temp.value=url;app.appendChild(temp);temp.select();document.execCommand('copy');temp.remove();}toast(type==='story'?'تم نسخ رابط القصة.':'تم نسخ رابط اليومية.','info');}catch(_){toast('تعذر نسخ الرابط.','error');}}
    async function shareStory(id){await copyShareUrl('story',id);}
    async function shareDiary(id){await copyShareUrl('diary',id);}

    // The app is initialized only from the add-on page response, not by watching or modifying other chat elements.
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => { if (document.getElementById('sd-app')) init(); }, { once: true });
    else if (document.getElementById('sd-app')) init();
})(window, document);
