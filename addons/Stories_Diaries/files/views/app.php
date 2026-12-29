<?php if (!defined('BOOM')) { die(); } ?>

  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  
  <!-- Tailwind CSS -->
  <script>window.tailwind = window.tailwind || {}; window.tailwind.config = {corePlugins:{preflight:false}, important:"#sd-app"};</script>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @font-face{font-family:'Almarai';src:url('addons/Stories_Diaries/files/assets/fonts/Almarai-Light.ttf') format('truetype');font-style:normal;font-weight:300;font-display:swap}
    @font-face{font-family:'Almarai';src:url('addons/Stories_Diaries/files/assets/fonts/Almarai-Regular.ttf') format('truetype');font-style:normal;font-weight:400 500;font-display:swap}
    @font-face{font-family:'Almarai';src:url('addons/Stories_Diaries/files/assets/fonts/Almarai-Bold.ttf') format('truetype');font-style:normal;font-weight:600;font-display:swap}

    #sd-app, #sd-app * {
      font-family: 'Almarai', sans-serif;
      -webkit-tap-highlight-color: transparent;
    }
    #sd-app .font-bold,#sd-app .font-extrabold,#sd-app .font-black{font-weight:600!important}
    #sd-app {
      background-color: #F0F2F5;
      color: #1F2937;
    }
    /* إخفاء شريط التمرير مع الحفاظ على السلاسة */
    #sd-app .no-scrollbar::-webkit-scrollbar {
      display: none;
    }
    #sd-app .no-scrollbar {
      -ms-overflow-style: none;
      scrollbar-width: none;
    }
    /* حلقات القصص */
    #sd-app .story-ring {
      background: var(--sd-ring-new, linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%));
    }
    #sd-app .story-ring-seen {
      background: var(--sd-ring-seen, #D1D5DB);
    }
    #sd-app .story-ring-special {
      background: var(--sd-ring-special, #4F46E5);
    }
    #sd-app .story-ring-friends { background: linear-gradient(135deg,#0EA5E9,#22C55E,#0EA5E9); }
    /* تأثيرات ناعمة للنوافذ والإشعارات */
    @keyframes sdFadeInUp {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    #sd-app .animate-fade-in-up {
      animation: sdFadeInUp 0.25s ease-out forwards;
    }
    @keyframes sdPopIn {
      from { opacity: 0; transform: scale(0.95); }
      to { opacity: 1; transform: scale(1); }
    }
    #sd-app .animate-pop-in {
      animation: sdPopIn 0.2s ease-out forwards;
    }
  </style>

<style>
.sd-reference-root{width:100%;height:100%;min-height:0;overflow:hidden;}
#sd-app{position:relative;width:100%;height:100%;min-height:0;display:flex;flex-direction:column;overflow:hidden;background:#F0F2F5;color:#1F2937;isolation:isolate;}
#sd-app .sd-scroll{overscroll-behavior:contain;scrollbar-width:none;}
#sd-app .sd-scroll::-webkit-scrollbar{display:none;}
#sd-app .story-media-fit{max-width:100%;max-height:100%;object-fit:contain;}
#sd-app .sd-comments{max-height:420px;overflow-y:auto;overscroll-behavior:contain;}
#sd-app button:disabled{opacity:.55;cursor:not-allowed;}
#sd-app .sd-reply-child{margin-right:28px;}
#sd-app .sd-pinned{border-color:#C7D2FE;box-shadow:0 0 0 1px rgba(79,70,229,.08);}
#sd-app .sd-viewers-list{max-height:55vh;overflow:auto;}
#sd-app .sd-hidden{display:none!important;}
#sd-app .story-ring,#sd-app .story-ring-seen,#sd-app .story-ring-special,#sd-app .story-ring-friends{padding:var(--sd-ring-thickness,2.5px)!important;}
#sd-app .story-circle{width:var(--sd-ring-size,64px)!important;height:var(--sd-ring-size,64px)!important;}
#sd-app .grid-story-btn{height:var(--sd-grid-height,224px)!important;border-radius:var(--sd-card-radius,14px)!important;}
#sd-app .sd-card{border-radius:var(--sd-card-radius,14px)!important;}
#sd-app .story-view-count{border:0;cursor:pointer;font:inherit;background:transparent;color:inherit;padding:0;}
@keyframes sdReactionPop{0%{transform:scale(1)}45%{transform:scale(1.22)}100%{transform:scale(1)}}
#sd-app .sd-reaction-pop img,#sd-app .sd-reaction-pop span{animation:sdReactionPop .22s ease-out;}
@media(prefers-reduced-motion:reduce){#sd-app .sd-reaction-pop img,#sd-app .sd-reaction-pop span{animation:none!important;}}
</style>

<div class="sd-reference-root">
<div id="sd-app" dir="rtl" lang="ar">


  <!-- الهيدر العلوي الثابت -->
  <header class="shrink-0 sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-[#E5E7EB]">
    <div class="max-w-[700px] mx-auto px-3 sm:px-4 h-16 flex items-center justify-between gap-2">
      <!-- العنوان -->
      <div class="flex items-center gap-2 shrink-0">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#4F46E5] to-[#7C3AED] text-white flex items-center justify-center shadow-sm">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
          </svg>
        </div>
        <h1 class="text-base sm:text-lg font-extrabold text-[#111827] leading-tight">القصص واليوميات</h1>
      </div>

      <!-- أزرار التبويب (على الشاشات المتوسطة وأكبر) -->
      <nav class="hidden sm:flex items-center bg-[#F3F4F6] p-1 rounded-full border border-[#E5E7EB]">
        <button type="button" data-tab="diaries" class="tab-btn px-4 py-1.5 rounded-full text-xs font-extrabold transition bg-white text-[#4F46E5] shadow-sm">اليوميات</button>
        <button type="button" data-tab="stories" class="tab-btn px-4 py-1.5 rounded-full text-xs font-bold transition text-[#4B5563] hover:text-[#111827]">القصص</button>
      </nav>

      <!-- إجراءات الهيدر -->
      <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <div class="relative">
          <button type="button" id="headerAddBtn" class="flex items-center gap-1 bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold px-3 sm:px-3.5 py-2 rounded-full shadow-sm transition active:scale-95">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            <span class="hidden xs:inline">إضافة جديد</span>
            <span class="xs:hidden">إضافة</span>
          </button>
          <!-- قائمة منسدلة لزر إضافة جديد -->
          <div id="addDropdown" class="hidden absolute left-0 mt-2 w-44 bg-white rounded-xl shadow-lg border border-[#E5E7EB] py-1.5 z-40 animate-pop-in">
            <button type="button" id="openNotificationsFromMenu" class="w-full px-3.5 py-2 text-right text-sm font-bold text-[#374151] hover:bg-[#EEF2FF] hover:text-[#4F46E5] flex items-center gap-2 transition"><i class="fa fa-bell text-[#4F46E5]"></i> الإشعارات <span id="notificationUnreadCount" class="mr-auto text-[10px] text-[#4F46E5]"></span></button>
            <button type="button" id="openCreateStoryFromMenu" class="w-full px-3.5 py-2 text-right text-sm font-bold text-[#374151] hover:bg-[#EEF2FF] hover:text-[#4F46E5] flex items-center gap-2 transition">
              <span>⭕</span> إضافة قصة جديدة
            </button>
            <button type="button" id="openCreateDiaryFromMenu" class="w-full px-3.5 py-2 text-right text-sm font-bold text-[#374151] hover:bg-[#EEF2FF] hover:text-[#4F46E5] flex items-center gap-2 transition">
              <span>📝</span> كتابة يومية جديدة
            </button>
          </div>
        </div>

        <button type="button" id="closePageBtn" class="w-9 h-9 rounded-full flex items-center justify-center text-[#4B5563] hover:bg-gray-100 hover:text-[#111827] transition" aria-label="إغلاق الصفحة">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
    </div>

    <!-- أزرار التبويب للجوال -->
    <div class="sm:hidden px-3 pb-2.5 flex items-center gap-2">
      <button type="button" data-tab="diaries" class="tab-btn flex-1 py-2 rounded-xl text-xs font-extrabold transition bg-[#EEF2FF] text-[#4F46E5] border border-[#C7D2FE]">اليوميات</button>
      <button type="button" data-tab="stories" class="tab-btn flex-1 py-2 rounded-xl text-xs font-bold transition bg-[#F3F4F6] text-[#4B5563] border border-transparent">القصص</button>
    </div>
  </header>

  <!-- الحاوية الرئيسية -->
  <main class="sd-scroll flex-1 min-h-0 max-w-[700px] w-full mx-auto px-3 sm:px-4 mt-4 pb-5 space-y-4 overflow-y-auto overflow-x-hidden">

    <!-- ==================== قسم تبويب اليوميات (الافتراضي) ==================== -->
    <div id="diariesView" class="space-y-4">

      <!-- بطاقة شريط القصص الأفقي -->
      <section class="bg-white rounded-[14px] border border-[#E5E7EB] shadow-sm p-3.5">
        <div class="flex items-center justify-between mb-2.5 px-1">
          <h2 class="text-xs font-extrabold text-[#4B5563]">القصص النشطة</h2>
          <div class="flex items-center gap-2">
            <select id="quickStoryPrivacy" aria-label="خصوصية القصص الجديدة" class="h-8 rounded-lg border border-[#E5E7EB] bg-white px-2 text-[10px] font-bold text-[#4B5563]">
              <option value="public">عامة</option><option value="friends">الأصدقاء</option><option value="private">خاصة</option><option value="rank">رتب محددة</option>
            </select>
            <input type="number" id="quickStoryPrivacyRank" min="0" max="100" value="0" aria-label="أقل رتبة مسموحة للقصص" class="hidden w-16 h-8 rounded-lg border border-[#E5E7EB] bg-white px-2 text-[10px] font-bold text-[#4B5563]" />
            <button type="button" id="viewAllStoriesBtn" class="text-xs font-bold text-[#4F46E5] hover:underline">عرض الكل</button>
          </div>
        </div>
        <div id="storiesStrip" class="flex items-center gap-3 overflow-x-auto no-scrollbar pb-1" dir="rtl">
          <!-- يُملأ ديناميكياً عبر JavaScript -->
        </div>
        <div id="storyUploadQueue" class="hidden flex flex-wrap items-center gap-2 pt-2" aria-live="polite"></div>
        <input type="file" id="storyQuickFiles" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,audio/mpeg,audio/ogg,audio/wav" class="hidden" />
      </section>

      <!-- شريط البحث والتصفية وإنشاء يومية -->
      <section class="bg-white rounded-[14px] border border-[#E5E7EB] shadow-sm p-3.5 space-y-3">
        <div class="flex items-center gap-2">
          <div class="relative flex-1">
            <svg class="w-4 h-4 text-[#9CA3AF] absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input type="text" id="diarySearchInput" placeholder="ابحث في اليوميات أو الوسوم أو الأعضاء..." class="w-full h-10 bg-[#F9FAFB] border border-[#E5E7EB] focus:bg-white focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/15 rounded-full pr-10 pl-4 text-sm text-[#1F2937] outline-none transition" />
          </div>
          <button type="button" id="openDiaryModalBtn" class="shrink-0 h-10 px-4 rounded-full bg-[#EEF2FF] hover:bg-[#E0E7FF] text-[#4F46E5] text-xs font-extrabold flex items-center gap-1.5 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
            <span class="hidden sm:inline">يومية جديدة</span>
            <span class="sm:hidden">اكتب</span>
          </button>
        </div>

        <!-- فلاتر التصنيف والوسوم -->
        <div id="categoryFilters" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
          <button type="button" data-cat="الكل" class="cat-chip shrink-0 px-3.5 py-1.5 rounded-full text-xs font-extrabold bg-[#4F46E5] text-white transition">الكل</button>
          <button type="button" data-cat="خواطر" class="cat-chip shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#F3F4F6] text-[#4B5563] hover:bg-[#E5E7EB] transition">خواطر</button>
          <button type="button" data-cat="يوميات" class="cat-chip shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#F3F4F6] text-[#4B5563] hover:bg-[#E5E7EB] transition">يوميات</button>
          <button type="button" data-cat="تقنية" class="cat-chip shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#F3F4F6] text-[#4B5563] hover:bg-[#E5E7EB] transition">تقنية</button>
          <button type="button" data-cat="اقتباسات" class="cat-chip shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#F3F4F6] text-[#4B5563] hover:bg-[#E5E7EB] transition">اقتباسات</button>
</div>
      </section>

      <!-- قائمة بطاقات اليوميات -->
      <div id="diariesList" class="space-y-4">
        <!-- يُملأ ديناميكياً عبر JavaScript -->
      </div>
    </div>

    <!-- ==================== قسم تبويب القصص المستقل ==================== -->
    <div id="storiesView" class="hidden space-y-4">
      <section class="bg-white rounded-[14px] border border-[#E5E7EB] shadow-sm p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-base font-extrabold text-[#111827]">جميع القصص النشطة</h2>
          <p class="text-xs text-[#6B7280] mt-0.5">تختفي القصص تلقائياً بعد مرور <?php echo (int)$config['stories']['expiry_hours']; ?> ساعة من نشرها</p>
        </div>
        <button type="button" id="openStoryModalFromTabBtn" class="px-4 py-2 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
          </svg>
          إنشاء قصة جديدة
        </button>
      </section>

      <!-- شبكة القصص (Grid) -->
      <div id="storiesGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-3.5">
        <!-- يُملأ ديناميكياً عبر JavaScript -->
      </div>
    </div>

  </main>

  <!-- ==================== عارض القصص بملء الشاشة ==================== -->
  <div id="storyViewer" class="hidden absolute inset-0 z-50 bg-black/95 flex items-center justify-center select-none">
    <div id="storyViewerCard" class="relative w-full h-full sm:w-[420px] sm:h-[90%] sm:max-h-full sm:rounded-2xl overflow-hidden flex flex-col justify-between bg-[#111827] shadow-2xl">
      
      <!-- شريط التقدم العلوي + رأس القصة -->
      <div class="relative z-20 p-3.5 pt-4 bg-gradient-to-b from-black/70 via-black/30 to-transparent">
        <!-- أشرطة التقدم -->
        <div id="storyProgressBars" class="flex items-center gap-1 mb-3"></div>
        <!-- معلومات الناشر -->
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <img id="viewerAvatar" src="" alt="" class="w-9 h-9 rounded-full object-cover border-2 border-white/80" />
            <div>
              <div class="flex items-center gap-1.5">
                <span id="viewerAuthor" class="text-white text-sm font-extrabold"></span>
                <span id="viewerBadge" class="hidden text-[9px] font-bold px-1.5 py-0.5 rounded bg-[#EF4444] text-white"></span>
              </div>
              <div class="flex items-center gap-2 text-[11px] text-white/80">
                <span id="viewerTime"></span>
                <span>•</span>
                <span id="viewerPrivacy" class="bg-white/20 px-1.5 py-0.2 rounded text-[10px]"></span>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-1.5">
            <button type="button" id="viewerPauseBtn" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition" title="إيقاف/تشغيل">
              <svg id="pauseIcon" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
              <svg id="playIcon" class="w-4 h-4 hidden" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
            </button>
            <button type="button" id="viewerEditBtn" class="hidden w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition" title="تعديل القصة"><i class="fa fa-pen"></i></button>
            <button type="button" id="viewerPinBtn" class="hidden w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition" title="تثبيت القصة"><i class="fa fa-thumbtack"></i></button>
            <button type="button" id="viewerDeleteBtn" class="hidden w-8 h-8 rounded-full bg-red-500/80 hover:bg-red-600 text-white flex items-center justify-center transition" title="حذف قصتك">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
            <button type="button" id="viewerShareBtn" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition" title="نسخ رابط القصة"><i class="fa fa-link"></i></button>
            <button type="button" id="viewerReportBtn" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition" title="إبلاغ">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/></svg>
            </button>
            <button type="button" id="closeViewerBtn" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/30 text-white flex items-center justify-center transition" title="إغلاق">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>
        </div>
      </div>

      <!-- محتوى القصة -->
      <div id="viewerContentArea" class="absolute inset-0 flex items-center justify-center cursor-pointer">
        <!-- صورة أو خلفية متدرجة -->
        <img id="viewerImage" src="" alt="" class="hidden w-full h-full object-cover" />
        <video id="viewerVideo" class="hidden w-full h-full object-contain" playsinline controls></video>
        <div id="viewerAudioWrap" class="hidden w-full px-7">
          <div class="w-full rounded-2xl bg-white/10 p-5 text-center text-white">
            <div class="text-4xl mb-3">🎵</div><p class="text-sm font-extrabold mb-3">مقطع صوتي</p>
            <audio id="viewerAudio" class="w-full" controls></audio>
          </div>
        </div>
        <div id="viewerTextBox" class="hidden w-full h-full flex flex-col items-center justify-center p-8 text-center">
          <p id="viewerTextContent" class="text-white text-2xl sm:text-3xl font-extrabold leading-relaxed drop-shadow-md"></p>
        </div>
        <!-- وصف الصورة إن وجد -->
        <div id="viewerCaptionWrap" class="hidden absolute bottom-28 inset-x-4 text-center">
          <p id="viewerCaption" class="inline-block bg-black/55 backdrop-blur-sm text-white text-sm font-bold px-4 py-2 rounded-xl"></p>
        </div>
      </div>

      <!-- أزرار التنقل اليمين/اليسار (مناسبة للكمبيوتر والجوال) -->
      <button type="button" id="prevStoryBtn" class="absolute right-2 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/30 hover:bg-black/50 text-white flex items-center justify-center transition" aria-label="السابق">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
      </button>
      <button type="button" id="nextStoryBtn" class="absolute left-2 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/30 hover:bg-black/50 text-white flex items-center justify-center transition" aria-label="التالي">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
      </button>

      <!-- الشريط السفلي (المشاهدات + التفاعلات + الرد السريع) -->
      <div class="relative z-20 p-3.5 pb-5 bg-gradient-to-t from-black/85 via-black/45 to-transparent space-y-2.5">
        <div class="flex items-center justify-between px-1">
          <div class="flex items-center gap-2"><button type="button" id="viewerViewsWrap" class="story-view-count flex items-center gap-1.5 text-white/90 text-xs font-bold bg-black/30 px-2.5 py-1 rounded-full" title="عدد المشاهدات">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            <span id="viewerViews">0</span> مشاهدة
          </button><button type="button" id="viewerRepliesBtn" class="hidden story-view-count text-white/90 text-xs font-bold bg-black/30 px-2.5 py-1 rounded-full" title="ردود القصة">💬 <span id="viewerRepliesCount">0</span></button></div>
          <!-- تفاعلات سريعة -->
          <div id="storyReactionButtons" class="flex items-center justify-center flex-wrap gap-1.5">
            <button type="button" class="story-react-btn w-9 h-9 rounded-full bg-white/15 hover:bg-white/30 hover:scale-110 transition text-lg flex items-center justify-center" data-emoji="👍">👍</button>
            <button type="button" class="story-react-btn w-9 h-9 rounded-full bg-white/15 hover:bg-white/30 hover:scale-110 transition text-lg flex items-center justify-center" data-emoji="❤️">❤️</button>
            <button type="button" class="story-react-btn w-9 h-9 rounded-full bg-white/15 hover:bg-white/30 hover:scale-110 transition text-lg flex items-center justify-center" data-emoji="😆">😆</button>
            <button type="button" class="story-react-btn w-9 h-9 rounded-full bg-white/15 hover:bg-white/30 hover:scale-110 transition text-lg flex items-center justify-center" data-emoji="🔥">🔥</button>
          </div>
        </div>
        <!-- حقل الرد السريع -->
        <form id="storyReplyForm" class="flex items-center gap-2">
          <input type="text" id="storyReplyInput" placeholder="أرسل رداً سريعاً لصاحب القصة..." class="flex-1 h-10 bg-white/15 border border-white/30 focus:border-white text-white placeholder:text-white/70 rounded-full px-4 text-xs font-bold outline-none backdrop-blur-sm transition" />
          <button type="submit" class="w-10 h-10 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white flex items-center justify-center shrink-0 transition active:scale-95">
            <svg class="w-4 h-4 -rotate-180" fill="currentColor" viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- ==================== نافذة إنشاء قصة جديدة (Modal) ==================== -->
  <div id="createStoryModal" data-mode="create" class="hidden absolute inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-3">
    <div class="bg-white rounded-[16px] border border-[#E5E7EB] shadow-2xl w-full max-w-[460px] max-h-[92vh] overflow-y-auto animate-pop-in">
      <div class="sticky top-0 bg-white px-5 py-3.5 border-b border-[#E5E7EB] flex items-center justify-between z-10">
        <h3 class="text-base font-extrabold text-[#111827]">إنشاء قصة جديدة</h3>
        <button type="button" data-close-modal="createStoryModal" class="w-8 h-8 rounded-full hover:bg-gray-100 flex items-center justify-center text-[#6B7280]">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <form id="createStoryForm" class="p-5 space-y-4">
        <!-- اختيار نوع القصة -->
        <div class="grid grid-cols-2 gap-2 bg-[#F3F4F6] p-1 rounded-xl">
          <button type="button" id="storyTypeTextBtn" class="py-2 rounded-lg text-xs font-extrabold bg-white text-[#4F46E5] shadow-sm transition">قصة نصية</button>
          <button type="button" id="storyTypeImageBtn" class="py-2 rounded-lg text-xs font-bold text-[#4B5563] transition">وسائط مع وصف</button>
        </div>

        <!-- خيارات القصة النصية -->
        <div id="storyTextFields" class="space-y-3">
          <div id="storyTextPreview" class="w-full h-44 rounded-2xl flex items-center justify-center p-5 text-center text-white text-xl font-extrabold shadow-inner transition-all" style="background: linear-gradient(135deg, #4F46E5, #9333EA);">
            اكتب رسالتك هنا...
          </div>
          <textarea id="storyTextInput" rows="3" maxlength="200" placeholder="ماذا يدور في ذهنك اليوم؟" class="w-full bg-[#F9FAFB] border border-[#D1D5DB] focus:bg-white focus:border-[#4F46E5] rounded-xl p-3 text-sm outline-none resize-none transition"></textarea>

          <!-- اختيار الخلفية المتدرجة -->
          <div class="flex items-center justify-between flex-wrap gap-2">
            <span class="text-xs font-bold text-[#4B5563]">لون الخلفية:</span>
            <div class="flex items-center gap-2" id="storyBgChoices">
              <button type="button" class="w-7 h-7 rounded-full ring-2 ring-offset-2 ring-[#4F46E5]" style="background: linear-gradient(135deg, #4F46E5, #9333EA);" data-bg="linear-gradient(135deg, #4F46E5, #9333EA)"></button>
              <button type="button" class="w-7 h-7 rounded-full" style="background: linear-gradient(135deg, #EC4899, #F43F5E);" data-bg="linear-gradient(135deg, #EC4899, #F43F5E)"></button>
              <button type="button" class="w-7 h-7 rounded-full" style="background: linear-gradient(135deg, #0EA5E9, #2563EB);" data-bg="linear-gradient(135deg, #0EA5E9, #2563EB)"></button>
              <button type="button" class="w-7 h-7 rounded-full" style="background: linear-gradient(135deg, #10B981, #059669);" data-bg="linear-gradient(135deg, #10B981, #059669)"></button>
              <button type="button" class="w-7 h-7 rounded-full" style="background: linear-gradient(135deg, #F59E0B, #EA580C);" data-bg="linear-gradient(135deg, #F59E0B, #EA580C)"></button>
              <button type="button" class="w-7 h-7 rounded-full" style="background: linear-gradient(135deg, #1F2937, #4B5563);" data-bg="linear-gradient(135deg, #1F2937, #4B5563)"></button>
            </div>
          </div>

          <!-- رموز تعبيرية سريعة -->
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-xs font-bold text-[#4B5563] ml-1">إيموجي:</span>
            <button type="button" class="story-emoji-pick w-8 h-8 rounded-lg bg-[#F3F4F6] hover:bg-[#E5E7EB] text-base transition">✨</button>
            <button type="button" class="story-emoji-pick w-8 h-8 rounded-lg bg-[#F3F4F6] hover:bg-[#E5E7EB] text-base transition">❤️</button>
            <button type="button" class="story-emoji-pick w-8 h-8 rounded-lg bg-[#F3F4F6] hover:bg-[#E5E7EB] text-base transition">🌹</button>
            <button type="button" class="story-emoji-pick w-8 h-8 rounded-lg bg-[#F3F4F6] hover:bg-[#E5E7EB] text-base transition">🔥</button>
            <button type="button" class="story-emoji-pick w-8 h-8 rounded-lg bg-[#F3F4F6] hover:bg-[#E5E7EB] text-base transition">😊</button>
            <button type="button" class="story-emoji-pick w-8 h-8 rounded-lg bg-[#F3F4F6] hover:bg-[#E5E7EB] text-base transition">☕</button>
          </div>
        </div>

        <!-- خيارات قصة الصورة -->
        <div id="storyImageFields" class="hidden space-y-3">
          <label class="block w-full border-2 border-dashed border-[#D1D5DB] hover:border-[#4F46E5] rounded-2xl p-4 text-center cursor-pointer transition bg-[#F9FAFB]">
            <input type="file" id="storyImageFile" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,audio/mpeg,audio/ogg,audio/wav" class="hidden" />
            <div id="storyImagePreviewWrap" class="hidden mb-2">
              <img id="storyImagePreview" src="" alt="" class="hidden w-full h-44 object-cover rounded-xl mx-auto" />
              <video id="storyVideoPreview" class="hidden w-full h-44 rounded-xl mx-auto" controls></video>
              <div id="storyAudioPreview" class="hidden text-sm font-bold text-[#4F46E5]">🎵 تم اختيار ملف صوتي</div>
            </div>
            <div id="storyImagePlaceholder" class="py-6 text-[#6B7280]">
              <svg class="w-8 h-8 mx-auto mb-2 text-[#4F46E5]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
              <p class="text-xs font-bold">اضغط لاختيار صورة أو فيديو أو ملف صوتي من جهازك</p>
            </div>
          </label>
          <div id="storyUploadProgress" class="hidden flex items-center gap-2">
            <div id="storyUploadCircle" class="w-9 h-9 rounded-full grid place-items-center shrink-0" style="background:conic-gradient(#4F46E5 0deg,#E5E7EB 0deg)"><span id="storyUploadPercent" class="w-7 h-7 rounded-full bg-white text-[9px] font-extrabold text-[#4F46E5] grid place-items-center">0%</span></div>
            <button type="button" id="storyUploadCancelBtn" class="w-7 h-7 rounded-full bg-red-50 text-red-600 font-bold" aria-label="إلغاء الرفع">×</button>
          </div>
          <p id="storyUploadStatus" class="text-[10px] text-[#6B7280]"></p>
          <input type="text" id="storyImageCaption" maxlength="140" placeholder="أضف وصفاً قصيراً للوسائط..." class="w-full h-10 bg-[#F9FAFB] border border-[#D1D5DB] focus:bg-white focus:border-[#4F46E5] rounded-xl px-3 text-sm outline-none transition" />
        </div>

        <!-- إعداد الخصوصية -->
        <div>
          <label class="block text-xs font-bold text-[#374151] mb-1.5">الخصوصية</label>
          <select id="storyPrivacySelect" class="w-full h-10 bg-[#F9FAFB] border border-[#D1D5DB] rounded-xl px-3 text-xs font-bold text-[#1F2937] outline-none focus:border-[#4F46E5]">
            <option value="عامة">🌍 عامة لجميع الأعضاء</option>
            <option value="الأصدقاء">👥 الأصدقاء فقط</option>
            <option value="خاصة">🔒 خاصة لي فقط</option>
            <option value="رتب محددة">🛡️ رتب محددة</option>
          </select>
          <input type="number" id="storyPrivacyRank" min="0" max="100" value="0" placeholder="أقل رتبة مسموحة" class="hidden mt-2 w-full h-10 bg-[#F9FAFB] border border-[#D1D5DB] rounded-xl px-3 text-xs" />
        </div>

        <button type="submit" class="w-full h-11 rounded-xl bg-[#4F46E5] hover:bg-[#4338CA] text-white text-sm font-extrabold shadow-sm transition active:scale-[0.98]">
          نشر القصة الآن
        </button>
      </form>
    </div>
  </div>

  <!-- ==================== نافذة محرر اليوميات (Modal) ==================== -->
  <div id="createDiaryModal" data-mode="create" class="hidden absolute inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-3">
    <div class="bg-white rounded-[16px] border border-[#E5E7EB] shadow-2xl w-full max-w-[560px] max-h-[92vh] overflow-y-auto animate-pop-in">
      <div class="sticky top-0 bg-white px-5 py-3.5 border-b border-[#E5E7EB] flex items-center justify-between z-10">
        <h3 class="text-base font-extrabold text-[#111827]">كتابة يومية جديدة</h3>
        <button type="button" data-close-modal="createDiaryModal" class="w-8 h-8 rounded-full hover:bg-gray-100 flex items-center justify-center text-[#6B7280]">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <form id="createDiaryForm" class="p-5 space-y-4">
        <div>
          <label class="block text-xs font-bold text-[#374151] mb-1.5">عنوان اليومية (اختياري)</label>
          <input type="text" id="diaryTitleInput" maxlength="100" placeholder="مثلاً: تأملات صباحية..." class="w-full h-10 bg-[#F9FAFB] border border-[#D1D5DB] focus:bg-white focus:border-[#4F46E5] rounded-xl px-3.5 text-sm outline-none transition" />
        </div>

        <div>
          <label class="block text-xs font-bold text-[#374151] mb-1.5">محتوى اليومية <span class="text-red-500">*</span></label>
          <textarea id="diaryContentInput" rows="5" placeholder="شارك أفكارك، يومياتك، أو اقتباساً أعجبك..." class="w-full bg-[#F9FAFB] border border-[#D1D5DB] focus:bg-white focus:border-[#4F46E5] rounded-xl p-3.5 text-sm leading-relaxed outline-none resize-y transition" required></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-[#374151] mb-1.5">التصنيف</label>
            <select id="diaryCategorySelect" class="w-full h-10 bg-[#F9FAFB] border border-[#D1D5DB] rounded-xl px-3 text-xs font-bold text-[#1F2937] outline-none focus:border-[#4F46E5]">
              <option value="خواطر">خواطر</option>
              <option value="يوميات">يوميات</option>
              <option value="تقنية">تقنية</option>
              <option value="اقتباسات">اقتباسات</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold text-[#374151] mb-1.5">الخصوصية</label>
            <select id="diaryPrivacySelect" class="w-full h-10 bg-[#F9FAFB] border border-[#D1D5DB] rounded-xl px-3 text-xs font-bold text-[#1F2937] outline-none focus:border-[#4F46E5]">
              <option value="عامة">🌍 عامة لجميع الأعضاء</option>
              <option value="الأصدقاء">👥 الأصدقاء فقط</option>
              <option value="خاصة">🔒 خاصة لي فقط</option>
              <option value="رتب محددة">🛡️ رتب محددة</option>
            </select>
            <input type="number" id="diaryPrivacyRank" min="0" max="100" value="0" placeholder="أقل رتبة مسموحة" class="hidden mt-2 w-full h-10 bg-[#F9FAFB] border border-[#D1D5DB] rounded-xl px-3 text-xs" />
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-[#374151] mb-1.5">وسوم إضافية (مفصولة بمسافة)</label>
          <input type="text" id="diaryTagsInput" placeholder="#صباح_الخير #أمل" class="w-full h-10 bg-[#F9FAFB] border border-[#D1D5DB] focus:bg-white focus:border-[#4F46E5] rounded-xl px-3.5 text-sm outline-none transition" />
        </div>

        <!-- صورة اختيارية مع معاينة -->
        <div class="space-y-2">
          <label class="block text-xs font-bold text-[#374151]">إرفاق صورة أو فيديو أو ملف صوتي (اختياري)</label>
          <div class="flex items-center gap-2">
            <label class="shrink-0 h-10 px-3.5 rounded-xl bg-[#F3F4F6] hover:bg-[#E5E7EB] text-[#374151] text-xs font-bold flex items-center gap-1.5 cursor-pointer transition">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
              رفع ملف
              <input type="file" id="diaryImageFileInput" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,audio/mpeg,audio/ogg,audio/wav" class="hidden" />
            </label>
          </div>
          <div id="diaryUploadProgress" class="hidden flex items-center gap-2">
            <div id="diaryUploadCircle" class="w-9 h-9 rounded-full grid place-items-center shrink-0" style="background:conic-gradient(#4F46E5 0deg,#E5E7EB 0deg)"><span id="diaryUploadPercent" class="w-7 h-7 rounded-full bg-white text-[9px] font-extrabold text-[#4F46E5] grid place-items-center">0%</span></div>
            <button type="button" id="diaryUploadCancelBtn" class="w-7 h-7 rounded-full bg-red-50 text-red-600 font-bold" aria-label="إلغاء الرفع">×</button>
          </div>
          <p id="diaryUploadStatus" class="text-[10px] text-[#6B7280]"></p>
          <div id="diaryImagePreviewWrap" class="hidden relative">
            <img id="diaryImagePreview" src="" alt="معاينة الصورة" class="hidden w-full max-h-52 object-cover rounded-xl border border-[#E5E7EB]" />
            <video id="diaryVideoPreview" class="hidden w-full max-h-52 rounded-xl border border-[#E5E7EB]" controls></video>
            <audio id="diaryAudioPreview" class="hidden w-full" controls></audio>
            <button type="button" id="clearDiaryImageBtn" class="absolute top-2 left-2 w-7 h-7 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center text-xs">✕</button>
          </div>
        </div>

        <div class="flex items-center gap-2.5 pt-2">
<button type="submit" class="w-full h-11 rounded-xl bg-[#4F46E5] hover:bg-[#4338CA] text-white text-sm font-extrabold shadow-sm transition active:scale-[0.98]">
            نشر اليومية
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== نافذة تأكيد الحذف ==================== -->
  <div id="confirmModal" class="hidden absolute inset-0 z-[60] bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-[16px] border border-[#E5E7EB] shadow-2xl w-full max-w-[360px] p-5 text-center animate-pop-in">
      <div class="w-12 h-12 rounded-full bg-red-50 text-red-500 flex items-center justify-center mx-auto mb-3">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
      </div>
      <h4 id="confirmTitle" class="text-base font-extrabold text-[#111827]">تأكيد الحذف</h4>
      <p id="confirmMessage" class="text-xs text-[#6B7280] mt-1.5 leading-relaxed">هل أنت متأكد من رغبتك في حذف هذا المحتوى؟ لا يمكن التراجع عن هذا الإجراء.</p>
      <div class="flex items-center gap-2.5 mt-5">
        <button type="button" id="confirmCancelBtn" class="flex-1 h-10 rounded-xl bg-[#F3F4F6] hover:bg-[#E5E7EB] text-[#374151] text-xs font-bold transition">إلغاء</button>
        <button type="button" id="confirmOkBtn" class="flex-1 h-10 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold transition">حذف</button>
      </div>
    </div>
  </div>

  <!-- حاوية الإشعارات المنبثقة (Toast) -->
  <div id="toastContainer" class="absolute bottom-4 left-1/2 -translate-x-1/2 sm:left-4 sm:translate-x-0 z-[70] flex flex-col gap-2 w-[92vw] sm:w-auto sm:max-w-sm pointer-events-none"></div>


</div>

</div>
