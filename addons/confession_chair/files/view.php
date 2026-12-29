<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>كرسي الاعتراف</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @font-face {
      font-family: 'Almarai';
      src: url('assets/fonts/Almarai-Light.ttf') format('truetype');
      font-style: normal;
      font-weight: 300;
      font-display: swap;
    }
    @font-face {
      font-family: 'Almarai';
      src: url('assets/fonts/Almarai-Regular.ttf') format('truetype');
      font-style: normal;
      font-weight: 400;
      font-display: swap;
    }
    @font-face {
      font-family: 'Almarai';
      src: url('assets/fonts/Almarai-Bold.ttf') format('truetype');
      font-style: normal;
      font-weight: 600;
      font-display: swap;
    }

    :root {
      --bg-page: #f4f2f8;
      --surface: #ffffff;
      --ink: #1e1633;
      --muted: #6c637e;
      --line: #e6e0f2;
      --font-almarai: 'Almarai', sans-serif;
      --fw-light: 300;
      --fw-regular: 400;
      --fw-medium: 400;
      --fw-semibold: 600;
      --fs-title: 14.5px;
      --fs-card-title: 14px;
      --fs-body: 12.5px;
      --fs-reply: 12px;
      --fs-ui: 11.5px;
      --fs-meta: 10px;
      --fs-stat: 15px;
      --avatar-question: 44px;
      --avatar-reply: 36px;
      --menu-width: 136px;
      --menu-height: 108px;
      --menu-pad: 10px;
      --menu-offset-y: 14px;
      --menu-offset-x: 18px;
      --toast-bottom: 20px;
      --session-default-ms: 3600000;
      --question-max-vh: 30dvh;
    }

    * {
      box-sizing: border-box;
      -webkit-tap-highlight-color: transparent;
    }

    html, body {
      margin: 0;
      padding: 0;
      min-height: 100%;
      height: 100%;
      font-family: var(--font-almarai);
      font-weight: var(--fw-regular);
      font-size: var(--fs-body);
      background-color: var(--bg-page);
      color: var(--ink);
      overflow: hidden;
    }

    .app-shell {
      min-height: 100%;
      height: 100%;
      max-width: 920px;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      background: var(--bg-page);
      overflow-x: hidden;
      overflow-y: auto;
      overscroll-behavior: contain;
    }

    .close-gold-btn {
      width: 36px;
      height: 36px;
      border-radius: 9999px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: rgba(255, 227, 143, 0.08);
      color: #8a5607;
      border: 0;
      box-shadow: 0 6px 18px rgba(212, 152, 24, 0.24);
      cursor: pointer;
      transition: transform 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .close-gold-btn:hover {
      background: rgba(255, 227, 143, 0.18);
      box-shadow: 0 8px 22px rgba(212, 152, 24, 0.34);
    }

    .close-gold-btn:active { transform: scale(0.94); }

    .add-bar-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      border-radius: 10px;
      padding: 6px 13px;
      font-size: var(--fs-ui);
      font-weight: var(--fw-semibold);
      color: #240a4d;
      background: linear-gradient(135deg, #ffe89e 0%, #eab308 58%, #b9720d 100%);
      box-shadow: 0 6px 14px -6px rgba(185, 114, 13, 0.52);
      cursor: pointer;
      transition: transform 0.15s ease, filter 0.15s ease;
    }

    .add-bar-btn:hover { filter: brightness(1.04); }
    .add-bar-btn:active { transform: scale(0.97); }

    .empty-stage {
      flex: 1 1 auto;
      display: flex;
      flex-direction: column;
      padding: 4px 16px 20px;
    }

    .empty-card {
      flex: 1 1 auto;
      width: 100%;
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 22px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-start;
      padding: 26px 20px 32px;
      box-shadow: 0 10px 26px -18px rgba(36, 10, 77, 0.22);
    }

    .empty-chair-circle {
      width: 96px;
      height: 96px;
      border-radius: 9999px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: radial-gradient(circle at 30% 25%, rgba(255, 236, 179, 0.36), rgba(234, 179, 8, 0.12) 65%, rgba(168, 100, 11, 0.05) 100%);
      box-shadow: 0 8px 20px rgba(202, 138, 4, 0.11);
    }

    .hero-card {
      position: relative;
      overflow: hidden;
      border-radius: 24px;
      background:
        radial-gradient(circle at 50% 0%, rgba(138, 86, 235, 0.52), transparent 58%),
        linear-gradient(165deg, #6231b8 0%, #451b8f 48%, #2a0c5e 100%);
      color: #ffffff;
      box-shadow: 0 18px 36px -18px rgba(42, 12, 94, 0.72);
    }

    .royal-throne-accent {
      position: absolute;
      pointer-events: none;
      color: #ffe38f;
      opacity: 0.08;
    }

    .live-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 4px 12px;
      border-radius: 9999px;
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(6px);
      font-size: var(--fs-ui);
      font-weight: var(--fw-medium);
      color: #ffffff;
    }

    .live-dots {
      display: inline-flex;
      align-items: center;
      margin-right: 1px;
    }

    .live-dots span {
      opacity: 0.25;
      animation: liveDotsFade 1.5s linear infinite;
    }

    .live-dots span:nth-child(2) { animation-delay: 0.35s; }
    .live-dots span:nth-child(3) { animation-delay: 0.7s; }

    @keyframes liveDotsFade {
      0%, 25% { opacity: 1; }
      55%, 100% { opacity: 0.2; }
    }

    .gold-pulse-dot {
      position: relative;
      width: 8px;
      height: 8px;
      border-radius: 9999px;
      background: #ffd866;
      box-shadow: 0 0 8px rgba(255, 216, 102, 0.85);
      flex-shrink: 0;
    }

    .gold-pulse-dot::after {
      content: '';
      position: absolute;
      inset: 0;
      border-radius: 9999px;
      background: rgba(255, 216, 102, 0.9);
      animation: goldOneWayPulse 1.6s cubic-bezier(0.16, 1, 0.3, 1) infinite;
      pointer-events: none;
    }

    @keyframes goldOneWayPulse {
      0% {
        transform: scale(1);
        opacity: 0.9;
        box-shadow: 0 0 0 0 rgba(255, 216, 102, 0.85);
      }
      100% {
        transform: scale(2.45);
        opacity: 0;
        box-shadow: 0 0 12px 4px rgba(255, 216, 102, 0);
      }
    }

    .hero-avatar-ring {
      width: 70px;
      height: 70px;
      border-radius: 9999px;
      padding: 3px;
      background: linear-gradient(145deg, #fff0b3, #eab308, #b86f09);
      box-shadow: 0 10px 22px rgba(0, 0, 0, 0.32);
    }

    .hero-chair-badge {
      position: absolute;
      bottom: -3px;
      left: 50%;
      transform: translateX(-50%);
      width: 25px;
      height: 25px;
      border-radius: 9999px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(180deg, #ffd866 0%, #d99409 100%);
      border: 2px solid #451b8f;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.35);
    }

    .timer-pill {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      border-radius: 9999px;
      padding: 5px 14px;
      background: rgba(25, 8, 56, 0.56);
      border: 1px solid rgba(255, 227, 143, 0.16);
      font-size: var(--fs-ui);
      font-weight: var(--fw-medium);
      color: #ffe38f;
      font-variant-numeric: tabular-nums;
    }

    .hourglass-flip {
      animation: hourglassFlip 2.8s cubic-bezier(0.65, 0, 0.35, 1) infinite;
      transform-origin: center;
    }

    @keyframes hourglassFlip {
      0%, 40% { transform: rotate(0deg); }
      50%, 90% { transform: rotate(180deg); }
      100% { transform: rotate(360deg); }
    }

    .stat-pill {
      border-radius: 16px;
      padding: 8px 12px;
      min-height: 48px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.1);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 2px;
      line-height: 1.25;
    }

    .question-card {
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: 0 6px 18px -14px rgba(36, 10, 77, 0.22);
    }

    .reply-card {
      background: linear-gradient(90deg, #fff9e6 0%, #f7f4fc 70%, #f3eff9 100%);
      border-left: 3px solid #eab308;
      border-radius: 12px;
    }

    .avatar-question {
      width: var(--avatar-question);
      height: var(--avatar-question);
    }

    .avatar-reply {
      width: var(--avatar-reply);
      height: var(--avatar-reply);
    }

    .entry-body {
      font-family: var(--font-almarai);
      text-align: right;
      unicode-bidi: plaintext;
    }

    .entry-body--question {
      font-size: var(--fs-body);
      font-weight: var(--fw-medium);
      line-height: 1.7;
      margin-top: 12px;
      padding-right: 4px;
    }

    .entry-body--reply {
      font-size: var(--fs-reply);
      font-weight: var(--fw-regular);
      line-height: 1.65;
      margin-top: 10px;
      padding-right: 4px;
    }

    .input-field {
      width: 100%;
      border: 1px solid #dcd4eb;
      border-radius: 12px;
      background: #faf8fd;
      padding: 9px 12px;
      font-family: var(--font-almarai);
      font-size: var(--fs-body);
      font-weight: var(--fw-regular);
      color: var(--ink);
      outline: none;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .input-field:focus {
      border-color: #5a27a8;
      box-shadow: 0 0 0 3px rgba(90, 39, 168, 0.12);
      background: #ffffff;
    }

    .question-textarea {
      min-height: 54px;
      max-height: var(--question-max-vh);
      overflow-y: auto;
    }

    .modal-backdrop {
      position: fixed;
      inset: 0;
      z-index: 60;
      background: rgba(21, 8, 46, 0.55);
      backdrop-filter: blur(3px);
      display: none;
      align-items: flex-start;
      justify-content: center;
      padding: 25px 16px 16px;
      overflow-y: auto;
    }

    .modal-backdrop.open { display: flex; }

    .floating-menu {
      position: fixed;
      z-index: 70;
      width: var(--menu-width);
      border-radius: 12px;
      background: #ffffff;
      border: 1px solid #e6e0f2;
      box-shadow: 0 14px 30px -10px rgba(30, 22, 51, 0.28);
      padding: 4px 0;
      display: none;
    }

    .floating-menu.open { display: block; }

    .cc-reaction-line {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 10px;
      padding-right: 4px;
      min-height: 28px;
    }
    .cc-reaction-trigger {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      min-height: 28px;
      padding: 3px 8px;
      border: 1px solid #e6e0f2;
      border-radius: 9999px;
      background: #faf8fd;
      color: #5b526e;
      font: inherit;
      font-size: 10.5px;
      cursor: pointer;
      transition: background-color .15s ease, border-color .15s ease, transform .15s ease;
    }
    .cc-reaction-trigger:hover { background: #f1ecfa; border-color: #d8ccec; }
    .cc-reaction-trigger:active { transform: scale(.97); }
    .cc-reaction-trigger img, .cc-reaction-count img { width: 17px; height: 17px; display: block; }
    .cc-reaction-counts { display: inline-flex; align-items: center; flex-wrap: wrap; gap: 7px; }
    .cc-reaction-count { display: inline-flex; align-items: center; gap: 3px; color: #6c637e; font-size: 10px; font-variant-numeric: tabular-nums; }

    .toast-banner {
      position: fixed;
      bottom: var(--toast-bottom);
      left: 50%;
      transform: translateX(-50%) translateY(18px);
      z-index: 80;
      background: #240a4d;
      color: #ffe89e;
      border: 1px solid rgba(255, 227, 143, 0.35);
      border-radius: 9999px;
      padding: 8px 16px;
      font-size: var(--fs-ui);
      font-weight: var(--fw-medium);
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.2s ease, transform 0.2s ease;
      box-shadow: 0 12px 26px rgba(0, 0, 0, 0.26);
    }

    .toast-banner.show {
      opacity: 1;
      transform: translateX(-50%) translateY(0);
    }
  </style>
</head>
<body>
  <div class="app-shell">
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-[#e6e0f2] px-4 py-2.5 flex items-center justify-between">
      <div class="flex items-center gap-2 min-w-0">
        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M8 4h8l1.5 7h-11L8 4Z" fill="#eab308" />
          <path d="M5 11h14v3.5H5V11Z" fill="#ca8a04" />
          <path d="M7 14.5V20M17 14.5V20" stroke="#9c5e07" stroke-width="2.1" stroke-linecap="round" />
        </svg>
        <h1 class="text-[14.5px] font-semibold text-[#1e1633] truncate">كرسي الاعتراف</h1>
      </div>

      <button id="closeTopBtn" type="button" class="close-gold-btn shrink-0" aria-label="إغلاق" title="إغلاق">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
          <path d="M6 6l12 12M18 6L6 18" />
        </svg>
      </button>
    </header>

    <div class="px-4 pt-2.5 pb-1 flex items-center justify-between gap-3">
      <button id="openAddBtn" type="button" class="add-bar-btn">
        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linecap="round">
          <path d="M12 5v14M5 12h14" />
        </svg>
        <span>إضافة</span>
      </button>

      <button
        id="endSessionBtn"
        type="button"
        class="hidden rounded-xl border border-[#dcd4eb] bg-white px-3 py-1.5 text-[11.5px] font-medium text-[#4b435c] hover:bg-[#f7f4fc] transition cursor-pointer"
      >
        إنهاء الجلسة
      </button>
    </div>

    <main id="emptyState" class="empty-stage">
      <section class="empty-card">
        <div class="empty-chair-circle" aria-hidden="true">
          <svg class="w-[68px] h-[68px]" viewBox="0 0 80 80" fill="none">
            <defs>
              <linearGradient id="royalChairGrad" x1="16" y1="10" x2="64" y2="70" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#f7dc84" />
                <stop offset="55%" stop-color="#d89e18" />
                <stop offset="100%" stop-color="#9a610c" />
              </linearGradient>
            </defs>
            <path d="M29 16l5 6 6-8 6 8 5-6-2 10H31l-2-10Z" fill="url(#royalChairGrad)" />
            <path d="M25 26h30l3 22H22l3-22Z" stroke="url(#royalChairGrad)" stroke-width="3.2" fill="rgba(234,179,8,0.12)" />
            <path d="M33 31v13M40 31v13M47 31v13" stroke="url(#royalChairGrad)" stroke-width="2.4" stroke-linecap="round" />
            <rect x="17" y="48" width="46" height="9" rx="4.5" fill="url(#royalChairGrad)" />
            <path d="M18 39v9M62 39v9" stroke="url(#royalChairGrad)" stroke-width="3.2" stroke-linecap="round" />
            <path d="M24 57v13M56 57v13M32 57v7M48 57v7" stroke="url(#royalChairGrad)" stroke-width="3.4" stroke-linecap="round" />
          </svg>
        </div>

        <h2 class="mt-4 text-[14px] font-semibold text-[#1e1633] text-center">
          كرسي الاعتراف غير مفعّل الآن من قبل الإدارة
        </h2>
        <p class="mt-1.5 text-[12px] font-light text-[#6c637e] text-center max-w-md leading-relaxed">
          ترقّبوا الفقرة القادمة، سيُعلَن عنها في المجموعة العامة.
        </p>
      </section>
    </main>

    <main id="activeState" class="hidden flex-1 flex-col gap-3.5 px-4 pt-1.5 pb-8">
      <section class="hero-card px-4 py-4 sm:px-6">
        <svg class="royal-throne-accent w-14 h-14 -top-2 right-3 rotate-[-12deg]" viewBox="0 0 80 80" fill="none" aria-hidden="true">
          <path d="M28 18l6 6 6-8 6 8 6-6-2 10H30l-2-10Z" fill="currentColor" />
          <path d="M24 28h32l3 21H21l3-21Z" stroke="currentColor" stroke-width="3" />
          <rect x="17" y="49" width="46" height="8" rx="4" fill="currentColor" />
          <path d="M24 57v12M56 57v12" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" />
        </svg>

        <svg class="royal-throne-accent w-14 h-14 bottom-3 left-2 rotate-[10deg]" viewBox="0 0 80 80" fill="none" aria-hidden="true">
          <path d="M28 18l6 6 6-8 6 8 6-6-2 10H30l-2-10Z" fill="currentColor" />
          <path d="M24 28h32l3 21H21l3-21Z" stroke="currentColor" stroke-width="3" />
          <rect x="17" y="49" width="46" height="8" rx="4" fill="currentColor" />
          <path d="M24 57v12M56 57v12" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" />
        </svg>

        <svg class="royal-throne-accent w-11 h-11 top-1/2 left-5 -translate-y-1/2 rotate-[-6deg]" viewBox="0 0 80 80" fill="none" aria-hidden="true">
          <path d="M24 28h32l3 21H21l3-21Z" stroke="currentColor" stroke-width="3.2" />
          <rect x="17" y="49" width="46" height="8" rx="4" fill="currentColor" />
          <path d="M24 57v12M56 57v12" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" />
        </svg>

        <div class="relative z-10 flex flex-col items-center text-center">
          <div class="live-pill">
            <span id="liveLabel">الفقرة مباشرة الآن<span class="live-dots" aria-hidden="true"><span>.</span><span>.</span><span>.</span></span></span>
            <span class="gold-pulse-dot" aria-hidden="true"></span>
          </div>

          <div class="relative mt-3">
            <div class="hero-avatar-ring">
              <img id="memberAvatar" src="" alt="" class="w-full h-full rounded-full object-cover bg-[#2a0c5e]" />
            </div>
            <div class="hero-chair-badge" aria-hidden="true">
              <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none">
                <path d="M7.5 4.5h9l1.2 6.5H6.3l1.2-6.5Z" fill="#2a0c5e" />
                <path d="M5 11h14v3.2H5V11Z" fill="#2a0c5e" />
                <path d="M7 14.2V19.5M17 14.2V19.5" stroke="#2a0c5e" stroke-width="2" stroke-linecap="round" />
              </svg>
            </div>
          </div>

          <h2 id="memberName" class="mt-2.5 text-[14px] font-semibold text-white tracking-tight"></h2>

          <div class="mt-0.5 inline-flex items-center gap-1 text-[10.5px] font-medium text-amber-200">
            <svg class="w-3 h-3 text-amber-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M4 18l-1-9 6 4 3-7 3 7 6-4-1 9H4Zm1 2h14v1.5H5V20Z" />
            </svg>
            <span id="memberRole"></span>
          </div>

          <div class="timer-pill mt-2.5">
            <span class="font-normal text-[#ffe38f]">تنتهي الفقره بعد</span>
            <span id="countdownText" class="text-[#ffd866] font-semibold tracking-wide">00:00:00</span>
            <svg class="w-3.5 h-3.5 shrink-0 hourglass-flip text-[#ffd866]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M6 3h12M6 21h12M8 3v4l4 5-4 5v4M16 3v4l-4 5 4 5v4" />
            </svg>
          </div>
        </div>

        <div class="relative z-10 mt-3.5 grid grid-cols-2 gap-2.5">
          <div class="stat-pill">
            <span id="answeredCount" class="text-[15px] font-semibold text-white tabular-nums">0</span>
            <span class="text-[11px] font-normal text-purple-100/90">إجابة</span>
          </div>
          <div class="stat-pill">
            <span id="pendingCount" class="text-[15px] font-semibold text-white tabular-nums">0</span>
            <span class="text-[11px] font-normal text-purple-100/90">سؤال بانتظار الإجابة</span>
          </div>
        </div>
      </section>

      <section class="question-card p-3.5">
        <form id="questionForm" class="space-y-2.5">
          <label for="questionInput" class="block text-[12.5px] font-medium text-[#1e1633]">
            اكتب سؤالك لضيف الكرسي
          </label>
          <textarea
            id="questionInput"
            rows="2"
            maxlength="300"
            class="input-field question-textarea resize-none"
            placeholder="اكتب سؤالك هنا..."
            required
          ></textarea>
          <div class="flex items-center justify-between gap-3">
            <span id="questionCounter" class="text-[11px] font-light text-[#6c637e] tabular-nums">0/300</span>
            <button
              type="submit"
              class="rounded-xl bg-gradient-to-l from-[#451b8f] to-[#6231b8] px-4 py-1.5 text-[12px] font-semibold text-white hover:brightness-110 active:scale-95 transition cursor-pointer"
            >
              إرسال السؤال
            </button>
          </div>
        </form>
      </section>

      <section class="space-y-2.5">
        <div class="flex items-center justify-between px-1">
          <h3 class="text-[13.5px] font-semibold text-[#1e1633]">الأسئلة المجاب عليها</h3>
          <span id="sectionBadge" class="text-[11.5px] font-light text-[#6c637e] tabular-nums">0</span>
        </div>
        <div id="questionsList" class="space-y-2.5"></div>
      </section>
    </main>
  </div>

  <!-- Add Member Modal -->
  <div id="addModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="addModalTitle">
    <div class="w-full max-w-md bg-white border border-[#e6e0f2] rounded-2xl p-5 shadow-2xl space-y-4">
      <h2 id="addModalTitle" class="text-[14px] font-semibold text-[#1e1633]">إضافة عضو للكرسي</h2>

      <form id="addMemberForm" class="space-y-3.5">
        <input
          id="memberQueryInput"
          type="text"
          class="input-field"
          placeholder="ابحث باسم العضو أو المعرف"
          autocomplete="off"
        />
        <div id="memberSearchResults" class="hidden max-h-48 overflow-y-auto rounded-xl border border-[#e6e0f2] bg-white shadow-sm"></div>

        <div id="memberPreview" class="hidden items-center gap-2.5 rounded-xl bg-[#f7f4fc] border border-[#e6e0f2] px-3 py-2">
          <img id="previewAvatar" src="" alt="" class="w-8 h-8 rounded-full object-cover border border-amber-400 shrink-0" />
          <div class="min-w-0 leading-tight">
            <div id="previewName" class="text-[12px] font-semibold text-[#1e1633] truncate"></div>
            <div id="previewRole" class="text-[10.5px] font-medium text-[#8a5607] truncate"></div>
            <div id="previewMeta" class="text-[10px] font-light text-[#6c637e] truncate"></div>
          </div>
        </div>

        <div class="grid grid-cols-3 gap-2" id="durationFields">
          <div class="cc-time-field" id="daysField"><input id="daysInput" type="number" min="0" max="30" class="input-field text-center" placeholder="أيام" /></div>
          <div class="cc-time-field" id="hoursField"><input id="hoursInput" type="number" min="0" max="23" class="input-field text-center" placeholder="ساعات" /></div>
          <div class="cc-time-field" id="minutesField"><input id="minutesInput" type="number" min="0" max="59" class="input-field text-center" placeholder="دقائق" /></div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-1">
          <button
            id="cancelAddBtn"
            type="button"
            class="rounded-xl border border-[#dcd4eb] bg-white px-4 py-2 text-[12px] font-medium text-[#4b435c] hover:bg-[#f7f4fc] transition cursor-pointer"
          >
            إلغاء
          </button>
          <button
            type="submit"
            class="rounded-xl bg-gradient-to-l from-[#451b8f] to-[#6231b8] px-5 py-2 text-[12px] font-semibold text-white hover:brightness-110 transition cursor-pointer"
          >
            تأكيد
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Edit Question / Reply Modal -->
  <div id="editModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="editModalTitle">
    <div class="w-full max-w-md bg-white border border-[#e6e0f2] rounded-2xl p-5 shadow-2xl space-y-4">
      <h2 id="editModalTitle" class="text-[14px] font-semibold text-[#1e1633]">تعديل السؤال</h2>
      <form id="editForm" class="space-y-3">
        <textarea id="editTextarea" rows="3" maxlength="300" class="input-field resize-none" required></textarea>
        <div class="flex items-center justify-end gap-2">
          <button
            id="cancelEditBtn"
            type="button"
            class="rounded-xl border border-[#dcd4eb] bg-white px-4 py-2 text-[12px] font-medium text-[#4b435c] cursor-pointer"
          >
            إلغاء
          </button>
          <button
            type="submit"
            class="rounded-xl bg-[#451b8f] px-4 py-2 text-[12px] font-semibold text-white cursor-pointer"
          >
            تأكيد
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Viewport-clamped floating menu for questions & replies -->
  <div id="floatingMenu" class="floating-menu text-right" dir="rtl" role="menu">
    <button type="button" data-action="edit" class="w-full px-3 py-1.5 text-[11.5px] font-semibold text-[#1e1633] hover:bg-[#f4f2f8] text-right cursor-pointer">تعديل</button>
    <button type="button" data-action="report" class="w-full px-3 py-1.5 text-[11.5px] font-medium text-[#8a5607] hover:bg-[#fff9e6] text-right cursor-pointer">إبلاغ</button>
    <button type="button" data-action="delete" class="w-full px-3 py-1.5 text-[11.5px] font-medium text-rose-600 hover:bg-rose-50 text-right cursor-pointer">حذف</button>
  </div>

  <div id="reportModal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="reportModalTitle">
    <div class="w-full max-w-md bg-white border border-[#e6e0f2] rounded-2xl p-5 shadow-2xl space-y-4">
      <h2 id="reportModalTitle" class="text-[14px] font-semibold text-[#1e1633]">إبلاغ عن المحتوى</h2>
      <form id="reportForm" class="space-y-3">
        <select id="reportReason" class="input-field" required>
          <option value=""><?php echo htmlspecialchars($lang['report_select'], ENT_QUOTES, 'UTF-8'); ?></option>
          <option value="1"><?php echo htmlspecialchars($lang['report_language'], ENT_QUOTES, 'UTF-8'); ?></option>
          <option value="2"><?php echo htmlspecialchars($lang['report_content'], ENT_QUOTES, 'UTF-8'); ?></option>
          <option value="3"><?php echo htmlspecialchars($lang['report_fraud'], ENT_QUOTES, 'UTF-8'); ?></option>
        </select>
        <div class="flex items-center justify-end gap-2">
          <button id="cancelReportBtn" type="button" class="rounded-xl border border-[#dcd4eb] bg-white px-4 py-2 text-[12px] font-medium text-[#4b435c] cursor-pointer">إلغاء</button>
          <button type="submit" class="rounded-xl bg-[#451b8f] px-4 py-2 text-[12px] font-semibold text-white cursor-pointer">إرسال البلاغ</button>
        </div>
      </form>
    </div>
  </div>
  <div id="toast" class="toast-banner" role="status" aria-live="polite"></div>

  <script data-cfasync="false">
    window.CC_CHAIR_TOKEN = <?php echo json_encode($CC_CHAIR_TOKEN, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    window.CC_CHAIR_API_URL = <?php echo json_encode(rtrim((string)$setting['domain'], '/') . '/addons/confession_chair/system/action.php', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    window.CC_CHAIR_SESSION_HINT = <?php echo (int)$CC_CHAIR_SESSION_HINT; ?>;
    window.CC_CHAIR_QUESTION_HINT = <?php echo (int)$CC_CHAIR_QUESTION_HINT; ?>;
  </script>
  <script>
    (() => {
      'use strict';
      const API_URL = String(window.CC_CHAIR_API_URL || '');
      const FALLBACK_AVATAR = 'https://placehold.co/160x160/451b8f/ffe38f?text=G';
      const $ = id => document.getElementById(id);
      let state = { session: null, questions: [], current_user: {id: 0, rank: 0}, permissions: {}, config: {}, stats: {} };
      let timerId = null, toastTimerId = null, activeMenuTarget = null;
      let editTarget = null, reportTarget = null, selectedMember = null, searchTimer = null, searchSeq = 0;
      let questionRequestKey = null, replyRequestKeys = {};
      let sessionHint = Number(window.CC_CHAIR_SESSION_HINT || 0);
      const questionHint = Number(window.CC_CHAIR_QUESTION_HINT || 0);

      const esc = value => String(value == null ? '' : value).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
      const newKey = () => {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') return window.crypto.randomUUID();
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => { const r=Math.random()*16|0; return (c==='x'?r:(r&3|8)).toString(16); });
      };
      async function api(action, payload) {
        const body = new URLSearchParams();
        body.set('action', action);
        body.set('payload', JSON.stringify(payload || {}));
        body.set('token', String(window.CC_CHAIR_TOKEN || ''));
        const response = await fetch(API_URL, {method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'}, body:body.toString(), cache:'no-store'});
        if (!response.ok) throw new Error('تعذر الاتصال بخادم كرسي الاعتراف.');
        const result = await response.json();
        if (!result || !result.ok) throw new Error(result && result.message ? result.message : 'تعذر تنفيذ العملية.');
        return result;
      }
      function toast(message) {
        const el = $('toast'); if (!el) return;
        el.textContent = message; el.classList.add('show');
        if (toastTimerId) clearTimeout(toastTimerId);
        toastTimerId = setTimeout(() => { el.classList.remove('show'); toastTimerId = null; }, 2400);
      }
      function safeAvatar(url) { return url || FALLBACK_AVATAR; }
      function formatClock(ms) {
        const seconds=Math.max(0,Math.floor(ms/1000));
        const days=Math.floor(seconds/86400), hours=Math.floor((seconds%86400)/3600), mins=Math.floor((seconds%3600)/60), secs=seconds%60;
        return [days ? String(days).padStart(2,'0') : null, String(hours).padStart(2,'0'), String(mins).padStart(2,'0'), String(secs).padStart(2,'0')].filter(v=>v!==null).join(':');
      }
      function resizeQuestionTextarea(el) {
        if (!(el instanceof HTMLTextAreaElement)) return;
        el.style.height='auto'; el.style.height=Math.min(el.scrollHeight, window.innerHeight*0.3)+'px';
      }
      function closeMenu() { activeMenuTarget=null; $('floatingMenu')?.classList.remove('open'); }
      function positionMenu(anchor) {
        const menu=$('floatingMenu'); if(!menu || !anchor) return;
        const rect=anchor.getBoundingClientRect(), rootStyle=getComputedStyle(document.documentElement);
        const width=menu.getBoundingClientRect().width || parseFloat(rootStyle.getPropertyValue('--menu-width'));
        const height=parseFloat(rootStyle.getPropertyValue('--menu-height'));
        const pad=parseFloat(rootStyle.getPropertyValue('--menu-pad'));
        const offsetY=parseFloat(rootStyle.getPropertyValue('--menu-offset-y'));
        const offsetX=parseFloat(rootStyle.getPropertyValue('--menu-offset-x'));
        menu.style.left=Math.min(Math.max(pad,rect.left-offsetX),Math.max(pad,window.innerWidth-width-pad))+'px';
        menu.style.top=(window.innerHeight-rect.bottom>=height+offsetY+pad?rect.bottom+offsetY:Math.max(pad,rect.top-height-offsetY))+'px';
        menu.classList.add('open');
      }
      function renderMenu(target, anchor) {
        const menu=$('floatingMenu'); if(!menu) return;
        activeMenuTarget=target;
        let rows='';
        if(target.can_edit) rows+='<button type="button" data-action="edit" class="w-full px-3 py-1.5 text-[11.5px] font-semibold text-[#1e1633] hover:bg-[#f4f2f8] text-right cursor-pointer">تعديل</button>';
        if(target.can_report) rows+='<button type="button" data-action="report" class="w-full px-3 py-1.5 text-[11.5px] font-medium text-[#8a5607] hover:bg-[#fff9e6] text-right cursor-pointer">إبلاغ</button>';
        if(target.can_delete) rows+='<button type="button" data-action="delete" class="w-full px-3 py-1.5 text-[11.5px] font-medium text-rose-600 hover:bg-rose-50 text-right cursor-pointer">حذف</button>';
        menu.innerHTML=rows; if(rows) positionMenu(anchor); else closeMenu();
      }
      function renderReactionControl(item, kind, id) {
        const catalog = Array.isArray(state.config.reaction_types) ? state.config.reaction_types : [];
        const summary = item.reactions || {counts:{}, mine:0};
        const mine = Number(summary.mine || 0);
        const selected = catalog.find(type => Number(type.id) === mine);
        const primary = selected || catalog.find(type => Number(type.id) === 1);
        const trigger = state.permissions.can_view_reactions && primary ? `<button type="button" class="cc-reaction-trigger" data-reaction-open data-kind="${kind}" data-id="${Number(id)}" aria-label="فتح التفاعلات"><img src="${esc(primary.asset)}" alt=""/><span>${selected ? esc(selected.label) : 'تفاعل'}</span></button>` : '';
        const counts = catalog.map(type => {
          const count = Number((summary.counts || {})[type.id] || 0);
          return count > 0 ? `<span class="cc-reaction-count"><img src="${esc(type.asset)}" alt="${esc(type.label)}"/><span>${count}</span></span>` : '';
        }).join('');
        if (!trigger && !counts) return '';
        return `<div class="cc-reaction-line" dir="rtl">${trigger}<div class="cc-reaction-counts">${counts}</div></div>`;
      }
      function renderAuthorHeader(item, kind, id, qid) {
        const actions=item.can_edit || item.can_delete || item.can_report;
        const avatarClass=kind==='reply'?'avatar-reply border border-amber-400':'avatar-question border border-[#e6e0f2]';
        const roleClass=kind==='reply'?'text-[#8a5607]':'text-[#6c637e]';
        const dots=actions?`<button type="button" class="menu-toggle w-7 h-7 rounded-full hover:bg-[#f4f2f8] flex items-center justify-center text-[#5b526e] cursor-pointer" aria-label="خيارات"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg></button>`:'';
        return `<div class="flex items-start justify-between gap-3" dir="ltr"><div class="flex items-center gap-2.5 min-w-0"><img src="${esc(safeAvatar(item.avatar))}" alt="${esc(item.author)}" class="${avatarClass} rounded-full object-cover shrink-0" onerror="this.onerror=null;this.src='${FALLBACK_AVATAR}';"/><div class="min-w-0 text-left leading-tight"><div class="text-[12px] font-semibold text-[#1e1633] truncate">${esc(item.author)}</div><div class="text-[10px] font-medium ${roleClass} truncate mt-0.5">${esc(item.role)}</div></div></div><div class="flex flex-col items-end gap-1.5 pr-1 shrink-0" dir="rtl"><div class="flex items-center gap-1.5">${dots}<span class="text-[10px] font-light text-[#6c637e] tabular-nums">${esc(item.time)}</span></div></div></div><p class="entry-body ${kind==='reply'?'entry-body--reply text-[#2b233d]':'entry-body--question text-[#1e1633]'} text-[#1e1633] break-words whitespace-pre-line">${esc(item.text)}</p>${renderReactionControl(item,kind,id)}`;
      }
      function renderReplies(question) {
        if(!question.replies || !question.replies.length) return '';
        return `<div class="mt-3 space-y-2">${question.replies.map(r=>`<div class="reply-card px-3 py-2.5" data-rid="${r.id}">${renderAuthorHeader(r,'reply',r.id,question.id)}</div>`).join('')}</div>`;
      }
      function renderQuestions() {
        const list=$('questionsList'); if(!list) return;
        if(!state.questions || !state.questions.length) { list.innerHTML='<div class="question-card p-5 text-center text-[12.5px] font-normal text-[#6c637e]">لا توجد أسئلة حتى الآن.</div>'; return; }
        list.innerHTML=state.questions.map(q=>{
          const replyForm=state.permissions.can_reply ? `<div class="relative mt-3 pt-2.5 border-t border-[#efeaf7]"><form class="reply-form flex items-center gap-2"><input type="text" maxlength="${state.config.reply_max_chars||300}" class="reply-input input-field py-2 text-[12px]" placeholder="اكتب ردك..." required/><button type="submit" class="rounded-xl bg-[#451b8f] hover:bg-[#6231b8] px-3.5 py-2 text-[11.5px] font-semibold text-white shrink-0 transition cursor-pointer">إرسال</button></form></div>`:'';
          return `<article class="question-card p-3.5" data-qid="${q.id}">${renderAuthorHeader(q,'question',q.id,q.id)}${renderReplies(q)}${replyForm}</article>`;
        }).join('');
      }
      function applyConfig() {
        const c=state.config||{};
        const qInput=$('questionInput'); if(qInput) qInput.maxLength=Number(c.question_max_chars||300);
        if($('daysInput')) $('daysInput').max=Number(c.max_days||30);
        const qCounter=$('questionCounter'); if(qCounter){qCounter.parentElement.style.display=c.question_counter?'flex':'none';qCounter.textContent='0/'+(Number(c.question_max_chars)||300);}
        const fields=[['daysField','show_days','daysInput'],['hoursField','show_hours','hoursInput'],['minutesField','show_minutes','minutesInput']];
        fields.forEach(([wrap,key,input])=>{const visible=!!c[key]; const box=$(wrap), el=$(input); if(box)box.style.display=visible?'block':'none'; if(el)el.disabled=!visible;});
        if($('questionForm')) $('questionForm').style.display=state.permissions.can_ask?'block':'none';
        if($('openAddBtn')) $('openAddBtn').style.display=state.permissions.can_add?'inline-flex':'none';
        if($('endSessionBtn')) $('endSessionBtn').style.display=(state.session && state.permissions.can_end)?'inline-flex':'none';
        if($('emptyState')) $('emptyState').style.display=state.session?'none':(c.show_empty?'flex':'none');
        if($('activeState')) $('activeState').style.display=state.session?'flex':'none';
        if($('activeState')) { if(state.session) $('activeState').classList.add('flex'); else $('activeState').classList.remove('flex'); }
        if($('liveLabel')) $('liveLabel').childNodes[0].textContent=(state.session && state.session.is_active)?'الفقرة مباشرة الآن':'جلسة سابقة';
        const shell=document.querySelector('.app-shell'); if(shell) shell.style.overflowY=(c.internal_scroll===false?'hidden':'auto');
      }
      function updateStats() {
        if($('answeredCount')) $('answeredCount').textContent=String((state.stats&&state.stats.answered)||0);
        if($('pendingCount')) $('pendingCount').textContent=String((state.stats&&state.stats.pending)||0);
        if($('sectionBadge')) $('sectionBadge').textContent=String((state.stats&&state.stats.questions)||0);
      }
      function updateCountdown() {
        const el=$('countdownText'); if(!el) return;
        if(!state.session){el.textContent='00:00:00';return;}
        const remaining=state.session.end_ms-Date.now();
        if(!state.session.is_active){el.textContent='انتهت الجلسة';return;} if(remaining<=0){el.textContent='00:00:00'; loadState(true); return;}
        el.textContent=formatClock(remaining);
      }
      function startTimer() { if(timerId)clearInterval(timerId); updateCountdown(); if(state.session && state.session.is_active)timerId=setInterval(updateCountdown,1000); }
      async function loadState(quiet) {
        try {
          const res=await api('state',{session_id:sessionHint}); state.session=res.session||null; state.questions=res.questions||[]; state.permissions=res.permissions||{}; state.config=res.config||{}; state.stats=res.stats||{}; state.current_user=res.current_user||state.current_user;
          applyConfig(); updateStats(); renderQuestions(); startTimer();
          if(questionHint && state.session && (!sessionHint || Number(state.session.id)===sessionHint)) {
            const target=document.querySelector('[data-qid="'+questionHint+'"]'); if(target){target.scrollIntoView({behavior:'smooth',block:'center'});target.style.boxShadow='0 0 0 2px rgba(234,179,8,.65)';setTimeout(()=>{target.style.boxShadow='';},2400);}
          }
        } catch(err) { if(!quiet)toast(err.message||'تعذر تحميل بيانات كرسي الاعتراف.'); }
      }
      function openModal(id){$(id)?.classList.add('open');}
      function closeModal(id){$(id)?.classList.remove('open');}
      function resetAddModal(){selectedMember=null;$('memberQueryInput').value='';$('memberSearchResults').innerHTML='';$('memberSearchResults').classList.add('hidden');$('memberPreview').classList.add('hidden');$('memberPreview').classList.remove('flex');['daysInput','hoursInput','minutesInput'].forEach(id=>{if($(id))$(id).value='0';});}
      function selectMember(member){selectedMember=member;$('memberQueryInput').value=member.name;$('previewAvatar').src=safeAvatar(member.avatar);$('previewName').textContent=member.name;$('previewRole').textContent=member.role;$('previewMeta').textContent='#'+member.id;$('memberPreview').classList.remove('hidden');$('memberPreview').classList.add('flex');$('memberSearchResults').classList.add('hidden');}
      async function searchMembers(query,seq){
        try { const r=await api('search_member',{query}); if(seq!==searchSeq)return; const box=$('memberSearchResults'); if(!r.members.length){box.innerHTML='<div class="px-3 py-2 text-[11px] text-[#6c637e]">لم يتم العثور على أعضاء مطابقين.</div>';box.classList.remove('hidden');return;}
          box.innerHTML=r.members.map(m=>`<button type="button" data-member="${m.id}" class="w-full flex items-center gap-2 px-3 py-2 text-right hover:bg-[#f7f4fc] border-b border-[#f0ebf7]"><img src="${esc(safeAvatar(m.avatar))}" class="w-8 h-8 rounded-full object-cover border border-amber-300"/><span class="min-w-0 text-right"><span class="block text-[12px] font-semibold text-[#1e1633]">${esc(m.name)}</span><span class="block text-[10px] text-[#6c637e]">${esc(m.role)} · #${m.id}</span></span></button>`).join('');
          box.classList.remove('hidden'); box.querySelectorAll('[data-member]').forEach(btn=>btn.addEventListener('click',()=>{const m=r.members.find(x=>String(x.id)===btn.getAttribute('data-member'));if(m)selectMember(m);}));
        } catch(err){if(seq===searchSeq)toast(err.message);}
      }
      $('memberQueryInput')?.addEventListener('input',()=>{
        selectedMember=null; $('memberPreview').classList.add('hidden'); const query=$('memberQueryInput').value.trim(); if(searchTimer)clearTimeout(searchTimer); searchSeq++;
        if(query.length<2 && !/^\d+$/.test(query)){$('memberSearchResults').classList.add('hidden');$('memberSearchResults').innerHTML='';return;}
        const seq=searchSeq; searchTimer=setTimeout(()=>searchMembers(query,seq),280);
      });
      $('openAddBtn')?.addEventListener('click',()=>{resetAddModal();openModal('addModal');$('memberQueryInput')?.focus();});
      $('cancelAddBtn')?.addEventListener('click',()=>closeModal('addModal'));
      $('addModal')?.addEventListener('click',e=>{if(e.target===$('addModal'))closeModal('addModal');});
      $('addMemberForm')?.addEventListener('submit',async e=>{
        e.preventDefault(); if(!selectedMember){toast('اختر عضواً حقيقياً من نتائج البحث أولاً.');return;}
        const payload={member_id:selectedMember.id,days:$('daysInput').disabled?0:$('daysInput').value,hours:$('hoursInput').disabled?0:$('hoursInput').value,minutes:$('minutesInput').disabled?0:$('minutesInput').value,request_key:newKey()};
        try{await api('create_session',payload);sessionHint=0;closeModal('addModal');resetAddModal();toast('تمت إضافة العضو للكرسي.');await loadState(true);}catch(err){toast(err.message);}
      });
      $('closeTopBtn')?.addEventListener('click',()=>{try{parent.postMessage({type:'cc-chair-close'},location.origin);}catch(e){}});
      $('endSessionBtn')?.addEventListener('click',async()=>{
        if(!state.session||!confirm('هل تريد إنهاء جلسة كرسي الاعتراف؟ ستبقى الأسئلة والردود محفوظة.'))return;
        try{await api('end_session',{session_id:state.session.id});toast('تم إنهاء الجلسة.');await loadState(true);}catch(err){toast(err.message);}
      });
      const questionInput=$('questionInput');
      questionInput?.addEventListener('input',()=>{resizeQuestionTextarea(questionInput);if($('questionCounter'))$('questionCounter').textContent=questionInput.value.length+'/'+(state.config.question_max_chars||300);});
      $('questionForm')?.addEventListener('submit',async e=>{
        e.preventDefault(); if(!questionInput||!state.session||!state.permissions.can_ask)return;
        const text=questionInput.value.trim(); if(!text){toast('اكتب السؤال أولاً.');return;} if(!questionRequestKey)questionRequestKey=newKey();
        try{await api('submit_question',{text,request_key:questionRequestKey});questionRequestKey=null;questionInput.value='';resizeQuestionTextarea(questionInput);if($('questionCounter'))$('questionCounter').textContent='0/'+(state.config.question_max_chars||300);toast('تم إرسال السؤال.');await loadState(true);}catch(err){toast(err.message);}
      });
      $('questionsList')?.addEventListener('click',async e=>{
        const target=e.target instanceof Element?e.target:null;if(!target)return;
        const qCard=target.closest('[data-qid]');if(!qCard)return;const qid=Number(qCard.getAttribute('data-qid'));
        if(target.closest('.menu-toggle')){
          e.stopPropagation();const rCard=target.closest('[data-rid]');
          if(rCard){const rid=Number(rCard.getAttribute('data-rid'));const q=state.questions.find(x=>x.id===qid);const r=q&&q.replies.find(x=>x.id===rid);if(r)renderMenu({kind:'reply',id:rid,qid,can_edit:r.can_edit,can_delete:r.can_delete,can_report:r.can_report},target.closest('.menu-toggle'));}
          else {const q=state.questions.find(x=>x.id===qid);if(q)renderMenu({kind:'question',id:qid,qid,can_edit:q.can_edit,can_delete:q.can_delete,can_report:q.can_report},target.closest('.menu-toggle'));}
          return;
        }
        const reactionButton=target.closest('[data-reaction-open]');
        if(reactionButton){
          e.stopPropagation();
          const kind=reactionButton.getAttribute('data-kind')==='reply'?'reply':'question';
          const id=Number(reactionButton.getAttribute('data-id'));
          const question=state.questions.find(item=>item.id===qid);
          const item=kind==='reply'?(question&&question.replies.find(reply=>reply.id===id)):question;
          if(item && state.permissions.can_view_reactions){
            try{
              const people=await api('reaction_members',{kind,id,session_id:state.session.id});
              parent.postMessage({type:'cc-chair-open-reactions',kind,id,sessionId:state.session.id,canReact:!!people.can_react,reactions:item.reactions||{counts:{},mine:0},reactionTypes:state.config.reaction_types||[],members:people.members||{}},location.origin);
            }catch(err){toast(err.message||'تعذر فتح نافذة التفاعلات.');}
          }
          return;
        }
      });
      $('questionsList')?.addEventListener('submit',async e=>{
        const form=e.target instanceof Element?e.target.closest('.reply-form'):null;if(!form)return;e.preventDefault();
        if(!state.permissions.can_reply){toast('الرد متاح لصاحب الكرسي فقط.');return;}
        const qid=Number(form.closest('[data-qid]')?.getAttribute('data-qid'));const input=form.querySelector('.reply-input');const text=input?input.value.trim():'';if(!qid||!text)return;
        if(!replyRequestKeys[qid])replyRequestKeys[qid]=newKey();
        try{await api('submit_reply',{question_id:qid,text,request_key:replyRequestKeys[qid]});delete replyRequestKeys[qid];toast('تم إرسال الرد.');await loadState(true);}catch(err){toast(err.message);}
      });
      $('floatingMenu')?.addEventListener('click',async e=>{
        const btn=e.target instanceof Element?e.target.closest('[data-action]'):null;if(!btn||!activeMenuTarget)return;
        const action=btn.getAttribute('data-action'),target=activeMenuTarget;closeMenu();
        if(action==='edit'){
          editTarget=target;const q=state.questions.find(x=>x.id===target.qid);const item=target.kind==='reply'?(q&&q.replies.find(r=>r.id===target.id)):q;if(!item)return;
          $('editModalTitle').textContent=target.kind==='reply'?'تعديل الرد':'تعديل السؤال';$('editTextarea').maxLength=Number(target.kind==='reply'?state.config.reply_max_chars:state.config.question_max_chars)||300;$('editTextarea').value=item.text;openModal('editModal');$('editTextarea').focus();
        }else if(action==='report'){reportTarget=target;$('reportReason').value='';openModal('reportModal');$('reportReason').focus();}
        else if(action==='delete'){
          if(!confirm('هل تريد حذف هذا المحتوى؟'))return;
          try{await api(target.kind==='reply'?'delete_reply':'delete_question',{kind:target.kind,id:target.id});toast('تم حذف المحتوى.');await loadState(true);}catch(err){toast(err.message);}
        }
      });
      function closeEdit(){editTarget=null;closeModal('editModal');}
      $('cancelEditBtn')?.addEventListener('click',closeEdit);
      $('editModal')?.addEventListener('click',e=>{if(e.target===$('editModal'))closeEdit();});
      $('editForm')?.addEventListener('submit',async e=>{
        e.preventDefault();if(!editTarget)return;const text=$('editTextarea').value.trim();if(!text)return;
        try{await api(editTarget.kind==='reply'?'edit_reply':'edit_question',{kind:editTarget.kind,id:editTarget.id,text});closeEdit();toast('تم تعديل المحتوى.');await loadState(true);}catch(err){toast(err.message);}
      });
      function closeReport(){reportTarget=null;closeModal('reportModal');}
      $('cancelReportBtn')?.addEventListener('click',closeReport);
      $('reportModal')?.addEventListener('click',e=>{if(e.target===$('reportModal'))closeReport();});
      $('reportForm')?.addEventListener('submit',async e=>{
        e.preventDefault();if(!reportTarget)return;const reason=Number($('reportReason').value);if(![1,2,3].includes(reason))return;
        try{await api('report',{kind:reportTarget.kind,id:reportTarget.id,reason});closeReport();toast('تم إرسال البلاغ إلى إدارة الشات.');}catch(err){toast(err.message);}
      });
      document.addEventListener('click',e=>{const t=e.target instanceof Element?e.target:null;if(activeMenuTarget&&!t?.closest('#floatingMenu')&&!t?.closest('.menu-toggle'))closeMenu();});
      window.addEventListener('scroll',closeMenu,{passive:true});
      window.addEventListener('resize',()=>{closeMenu();resizeQuestionTextarea(questionInput);},{passive:true});
      window.addEventListener('message',async e=>{
        if(e.origin!==location.origin||e.source!==parent||!e.data||typeof e.data!=='object')return;
        if(e.data.type==='cc-chair-focus'&&e.data.question){const node=document.querySelector('[data-qid="'+Number(e.data.question)+'"]');if(node){node.scrollIntoView({behavior:'smooth',block:'center'});node.style.boxShadow='0 0 0 2px rgba(234,179,8,.65)';setTimeout(()=>{node.style.boxShadow='';},2400);}}
        if(e.data.type==='cc-chair-reaction-selected'){
          const kind=e.data.kind==='reply'?'reply':'question';
          const id=Number(e.data.id), reactionType=Number(e.data.reactionType);
          const catalog=Array.isArray(state.config.reaction_types)?state.config.reaction_types:[];
          if(!id||!catalog.some(type=>Number(type.id)===reactionType)||!state.permissions.can_react)return;
          try{await api('toggle_reaction',{kind,id,reaction_type:reactionType});await loadState(true);}
          catch(err){toast(err.message);}
        }
      });
      window.addEventListener('beforeunload',()=>{if(timerId)clearInterval(timerId);if(toastTimerId)clearTimeout(toastTimerId);if(searchTimer)clearTimeout(searchTimer);});
      loadState(false).then(()=>{resizeQuestionTextarea(questionInput);});
    })();
  </script>
</body>
</html>
