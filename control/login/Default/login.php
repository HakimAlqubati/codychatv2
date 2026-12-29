<?php
if(!defined('BOOM')){
    die();
}
?>
<main class="page-main">
    <header class="hero-bg">
      <div class="hero-content">
        <div class="brand-pill">
          <span class="live-dot" aria-hidden="true"></span>
          <span>شات اونس العرب · متصل وآمن</span>
        </div>
        <h1 class="hero-title">
          <span class="wave-emoji" aria-hidden="true">👋</span>
          <span>مرحباً بك في شات اونس العرب</span>
        </h1>
        <p class="hero-subtitle">اختر طريقة الدخول المناسبة لك وابدأ الدردشة فوراً</p>
      </div>
    </header>

    <section class="auth-card" aria-label="خيارات تسجيل الدخول">
      <div class="option-list">
        <?php if(allowGuest()){ ?>
        <button type="button" class="option-btn theme-purple boom_request" data-boom="box/guest_login">
          <span class="option-icon" data-icon="zap" data-size="24"></span>
          <span class="option-text">
            <span class="option-title">دخول سريع فوري</span>
            <span class="option-sub">اختر اسماً وادخل مباشرة</span>
          </span>
          <span class="option-arrow" data-icon="chevronLeft" data-size="16"></span>
        </button>
        <?php } ?>

        <?php if(bridgeMode(0)){ ?>
        <button type="button" class="option-btn theme-blue boom_request" data-boom="box/login">
          <span class="option-icon" data-icon="login" data-size="24"></span>
          <span class="option-text">
            <span class="option-title">الدخول إلى حسابك</span>
            <span class="option-sub">لديك حساب؟ سجّل دخولك</span>
          </span>
          <span class="option-arrow" data-icon="chevronLeft" data-size="16"></span>
        </button>
        <?php } elseif(bridgeMode(1)){ ?>
        <button type="button" class="option-btn theme-blue" onclick="bridgeLogin('<?php echo getChatPath(); ?>');">
          <span class="option-icon" data-icon="login" data-size="24"></span>
          <span class="option-text">
            <span class="option-title">الدخول إلى حسابك</span>
            <span class="option-sub">الدخول عبر الحساب المرتبط</span>
          </span>
          <span class="option-arrow" data-icon="chevronLeft" data-size="16"></span>
        </button>
        <?php } ?>

        <?php if(registration()){ ?>
        <button type="button" class="option-btn theme-green boom_request" data-boom="box/registration">
          <span class="option-icon" data-icon="userPlus" data-size="24"></span>
          <span class="option-text">
            <span class="option-title">إنشاء حساب جديد</span>
            <span class="option-sub">احفظ اسمك ومستواك وأصدقاءك</span>
          </span>
          <span class="option-arrow" data-icon="chevronLeft" data-size="16"></span>
        </button>
        <?php } ?>
      </div>

      <div class="ugc-box">
        <div class="ugc-badge" data-icon="shieldHeart" data-size="22"></div>
        <h2 class="ugc-title">محتوى المستخدم (UGC)</h2>
        <p class="ugc-desc">
          نحرص على محتوى هادف ومفيد وبيئة آمنة ومحترمة. أي مخالفة لسياسة التطبيق أو شروط الاستخدام قد تؤدي إلى الحظر النهائي للحساب.
        </p>
      </div>

      <div class="card-policy-row">
        <button type="button" class="policy-pill-btn" data-open="privacy">
          <span data-icon="userShield" data-size="18"></span>
          <span>الخصوصية</span>
        </button>
        <button type="button" class="policy-pill-btn" data-open="content">
          <span data-icon="fileShield" data-size="18"></span>
          <span>سياسة المحتوى</span>
        </button>
      </div>
    </section>
  </main>

  <footer class="trust-footer">
    <div class="footer-shield-row" aria-hidden="true">
      <span class="footer-line"></span>
      <span class="footer-shield" data-icon="shield" data-size="20"></span>
      <span class="footer-line"></span>
    </div>
    <p class="footer-ar">استمتع بتطبيق آمن، نحن لا نشارك بياناتك مع طرف ثالث.</p>
    <p class="footer-en">We work according to UGC. Rest assured.</p>
  </footer>

  <!-- Modal Container -->
  <div class="modal-backdrop" id="modalBackdrop" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal-sheet" id="modalSheet"></div>
  </div>


  <script>
    const ICONS = {
      zap: '<path d="M13 2 3 14h7l-1 8 10-12h-7l1-8z" fill="currentColor" stroke="none"/>',
      login: '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
      userPlus: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
      user: '<circle cx="12" cy="8" r="4" fill="currentColor" stroke="none"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6" fill="currentColor" stroke="none"/>',
      lock: '<rect x="5" y="11" width="14" height="10" rx="2" fill="currentColor" stroke="none"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
      key: '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.8 12.2 9.2-9.2M17 6l3 3M14.5 8.5l2 2"/>',
      close: '<path d="M18 6 6 18M6 6l12 12"/>',
      chevronLeft: '<path d="m15 18-6-6 6-6"/>',
      chevronDown: '<path d="m6 9 6 6 6-6"/>',
      cake: '<path d="M4 18h16v3H4zM5 13h14v5H5zM12 7v3M8 8v2M16 8v2"/><path d="M5 13c1.5 1.5 3 1.5 4.5 0s3 1.5 4.5 0 3 1.5 5 0"/>',
      gender: '<circle cx="9.5" cy="14.5" r="4.5"/><path d="m12.8 11.2 6.2-6.2M15 5h4v4M9.5 19v3M7.5 20.5h4"/>',
      shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" fill="currentColor" stroke="none"/>',
      shieldHeart: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" fill="currentColor" stroke="none"/><path d="M12 14.2s-3-1.8-3-3.7a1.6 1.6 0 0 1 3-.8 1.6 1.6 0 0 1 3 .8c0 1.9-3 3.7-3 3.7z" fill="#6b3ec2" stroke="none"/>',
      userShield: '<circle cx="9" cy="8" r="3.5" fill="currentColor" stroke="none"/><path d="M3 19c0-3 2.5-5 6-5 1.2 0 2.3.2 3.2.6" fill="currentColor" stroke="none"/><path d="M17 12.5l4 1.5v3.2c0 2.5-1.7 4-4 4.8-2.3-.8-4-2.3-4-4.8V14l4-1.5z"/>',
      fileShield: '<path d="M6 2h8l4 4v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z" fill="currentColor" stroke="none"/><path d="M16 12.5l3.5 1.2v2.8c0 2-1.5 3.2-3.5 3.8-2-.6-3.5-1.8-3.5-3.8v-2.8l3.5-1.2z" fill="#ffffff" stroke="currentColor" stroke-width="1.5"/>',
      ban: '<circle cx="12" cy="12" r="9"/><path d="m5.7 5.7 12.6 12.6"/>',
      flag: '<path d="M5 3v18M5 4h11l-2 4 2 4H5" fill="currentColor" stroke="none"/><path d="M5 3v18"/>',
      idCard: '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M14 10h4M14 14h4M6 16c.8-1.5 2-2 3-2s2.2.5 3 2"/>',
      chat: '<path d="M21 12a8 8 0 0 1-11.8 7l-4.2 1 1-4.2A8 8 0 1 1 21 12z" fill="currentColor" stroke="none"/>',
      phone: '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
      camera: '<path d="M4 7h4l2-2h4l2 2h4a1 1 0 0 1 1 1v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a1 1 0 0 1 1-1z" fill="currentColor" stroke="none"/><circle cx="12" cy="13" r="3" fill="#fff" stroke="none"/>',
      settings: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
      server: '<rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M7 7h.01M7 17h.01"/>',
      hand: '<path d="M18 11V6a2 2 0 0 0-4 0v4M14 10V4a2 2 0 0 0-4 0v6M10 10V6a2 2 0 0 0-4 0v8a6 6 0 0 0 12 0v-3a2 2 0 0 0-4 0" fill="currentColor" stroke="none"/>',
      scale: '<path d="M12 3v18M5 21h14M4 7h16M6 7l-3 7h6L6 7zM18 7l-3 7h6l-3-7z"/>',
      history: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
      calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
      users: '<circle cx="9" cy="8" r="3" fill="currentColor" stroke="none"/><path d="M3 19c0-3 2.5-5 6-5s6 2 6 5" fill="currentColor" stroke="none"/><circle cx="17" cy="9" r="2.5" fill="currentColor" stroke="none"/><path d="M16 14c2.8 0 5 1.6 5 4.2" stroke-width="2"/>',
      smile: '<circle cx="12" cy="12" r="9" fill="currentColor" stroke="none"/><circle cx="9" cy="10" r="1" fill="#fff" stroke="none"/><circle cx="15" cy="10" r="1" fill="#fff" stroke="none"/><path d="M8.5 14.5c1 1.5 2.2 2 3.5 2s2.5-.5 3.5-2" stroke="#fff"/>',
      bulb: '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.7.5 1.2 1.3 1.4 2.1h4.2c.2-.8.7-1.6 1.4-2.1A6 6 0 0 0 12 3z" fill="currentColor" stroke="none"/>',
      alert: '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" fill="currentColor" stroke="none"/><path d="M12 9v4M12 17h.01" stroke="#fff"/>',
      eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3" fill="currentColor" stroke="none"/>',
      gavel: '<path d="m14 13-7.5 7.5a1.5 1.5 0 0 1-2.1-2.1L12 11M11 6l7 7M8.5 8.5l5-5 4 4-5 5z"/>',
      userCheck: '<circle cx="9" cy="8" r="3.5" fill="currentColor" stroke="none"/><path d="M3 19c0-3 2.5-5 6-5s6 2 6 5" fill="currentColor" stroke="none"/><path d="m16 12 2 2 4-4"/>',
      child: '<circle cx="12" cy="5.5" r="2" fill="currentColor" stroke="none"/><path d="M7 9l5 2 5-2M12 11v5M12 16l-3 5M12 16l3 5"/>',
      textCheck: '<path d="M4 16l3-8 3 8M5 13.5h4M13 10.5c0-1 .8-1.5 2-1.5s2 .5 2 1.5-.8 1.5-2 1.5h-1v3h1.5c1.2 0 2 .6 2 1.5s-.8 1.5-2 1.5-2-.5-2-1.5"/><path d="m17 17 2 2 3-4"/>'
    };

    function iconSvg(name, size = 20) {
      return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name] || ""}</svg>`;
    }

    function hydrateIcons(root = document) {
      root.querySelectorAll("[data-icon]").forEach((el) => {
        const size = Number(el.dataset.size) || 20;
        el.innerHTML = iconSvg(el.dataset.icon, size);
      });
    }

    const POLICY_DATA = {
      privacy: {
        icon: "userShield",
        ar: {
          dir: "rtl",
          title: "سياسة الخصوصية",
          subtitle: "ما نجمعه من بيانات وكيف نحميها",
          badgeIcon: "calendar",
          badgeText: "آخر تحديث: 23 ديسمبر 2026",
          intro: "نوضح هنا ما نجمعه من بيانات، ولماذا نجمعه، وكيف نحميه، وما الخيارات المتاحة لك.",
          sections: [
            {
              title: "قواعد المجتمع",
              items: [
                { icon: "ban", tint: "tint-red", title: "محتوى ممنوع", desc: "الكراهية والتهديد والتحرش والمحتوى الجنسي وأي محتوى غير قانوني." },
                { icon: "shield", tint: "tint-purple", title: "الإشراف", desc: "نراجع المحتوى آلياً وبشرياً، وقد نحذفه أو نقيّد الحساب المخالف." },
                { icon: "flag", tint: "tint-amber", title: "الإبلاغ", desc: "استخدم زر «إبلاغ» داخل التطبيق، وسنراجع البلاغ بسرعة." },
                { icon: "userShield", tint: "tint-blue", title: "الحظر", desc: "احظر أي عضو لإيقاف تواصله معك." }
              ]
            },
            {
              title: "البيانات التي نعالجها",
              items: [
                { icon: "idCard", tint: "tint-purple", title: "الحساب", desc: "اسم المستخدم والصورة ومعلومات التسجيل." },
                { icon: "chat", tint: "tint-blue", title: "المحتوى", desc: "الرسائل والمنشورات والوسائط والبلاغات." },
                { icon: "phone", tint: "tint-teal", title: "بيانات تقنية", desc: "عنوان IP ومعلومات الجهاز وسجلات الأمان." },
                { icon: "camera", tint: "tint-amber", title: "الأذونات", desc: "الكاميرا والميكروفون والصور، فقط عند استخدام ميزة تحتاجها." }
              ]
            },
            {
              title: "الاستخدام والمشاركة",
              items: [
                { icon: "settings", tint: "tint-purple", title: "تشغيل الخدمة", desc: "تسجيل الدخول والدردشة والملف الشخصي والدعم الفني." },
                { icon: "userShield", tint: "tint-green", title: "الحماية", desc: "مكافحة الاحتيال والإزعاج والتحقيق في البلاغات." },
                { icon: "server", tint: "tint-teal", title: "مزودو الخدمة", desc: "الاستضافة والأمان فقط، وبالقدر اللازم." },
                { icon: "hand", tint: "tint-red", title: "لا نبيع بياناتك", desc: "لا نبيع بياناتك الشخصية لأي جهة." },
                { icon: "scale", tint: "tint-gray", title: "المتطلبات القانونية", desc: "نكشف معلومات محددة فقط بطلب قانوني أو لحماية المستخدمين." }
              ]
            },
            {
              title: "الأمان والاحتفاظ",
              items: [
                { icon: "lock", tint: "tint-green", title: "حماية البيانات", desc: "تشفير الاتصال ووسائل حماية تقنية وتنظيمية." },
                { icon: "history", tint: "tint-blue", title: "مدة الاحتفاظ", desc: "نحتفظ بالبيانات للمدة اللازمة فقط، ثم نحذفها." }
              ]
            }
          ],
          alert: "أي محتوى يستغل الأطفال أو يسيء إليهم محظور تماماً، وقد يُبلّغ عنه للجهات المختصة.",
          note: "قد نحدّث هذه السياسة عند الحاجة، ويظهر تاريخ آخر تحديث أعلى الصفحة."
        },
        en: {
          dir: "ltr",
          title: "Privacy Policy",
          subtitle: "What data we collect and how we protect it",
          badgeIcon: "calendar",
          badgeText: "Last updated: Dec 23, 2026",
          intro: "Here we explain what data we collect, why we collect it, how we protect it, and the choices available to you.",
          sections: [
            {
              title: "Community Rules",
              items: [
                { icon: "ban", tint: "tint-red", title: "Prohibited Content", desc: "Hate, threats, harassment, sexual content, and any illegal content." },
                { icon: "shield", tint: "tint-purple", title: "Moderation", desc: "We review content automatically and manually, and may remove it or restrict violating accounts." },
                { icon: "flag", tint: "tint-amber", title: "Reporting", desc: "Use the in-app Report button and we will review it promptly." },
                { icon: "userShield", tint: "tint-blue", title: "Blocking", desc: "Block any member to stop them from contacting you." }
              ]
            },
            {
              title: "Data We Process",
              items: [
                { icon: "idCard", tint: "tint-purple", title: "Account", desc: "Username, avatar, and registration details." },
                { icon: "chat", tint: "tint-blue", title: "Content", desc: "Messages, posts, media, and reports." },
                { icon: "phone", tint: "tint-teal", title: "Technical Data", desc: "IP address, device info, and security logs." },
                { icon: "camera", tint: "tint-amber", title: "Permissions", desc: "Camera, microphone, and photos only when you use a feature that needs them." }
              ]
            },
            {
              title: "Use & Sharing",
              items: [
                { icon: "settings", tint: "tint-purple", title: "Service Operation", desc: "Login, chat, profile features, and technical support." },
                { icon: "userShield", tint: "tint-green", title: "Protection", desc: "Preventing fraud, abuse, and investigating reports." },
                { icon: "server", tint: "tint-teal", title: "Service Providers", desc: "Hosting and security providers only, as strictly necessary." },
                { icon: "hand", tint: "tint-red", title: "No Data Selling", desc: "We never sell your personal data to any third party." },
                { icon: "scale", tint: "tint-gray", title: "Legal Requirements", desc: "We disclose specific data only when legally required or to protect users." }
              ]
            },
            {
              title: "Security & Retention",
              items: [
                { icon: "lock", tint: "tint-green", title: "Data Protection", desc: "Encrypted connections with technical and organizational safeguards." },
                { icon: "history", tint: "tint-blue", title: "Retention Period", desc: "We keep data only as long as needed, then delete it." }
              ]
            }
          ],
          alert: "Any content that exploits or harms children is strictly prohibited and may be reported to the relevant authorities.",
          note: "We may update this policy when needed; the latest update date appears at the top of the page."
        }
      },
      content: {
        icon: "fileShield",
        ar: {
          dir: "rtl",
          title: "سياسة المحتوى",
          subtitle: "قواعد المحتوى والسلوك في الدردشة",
          badgeIcon: "users",
          badgeText: "محتوى المستخدم (UGC)",
          intro: "نرحب بكم في مجتمعنا! نسعى لتوفير بيئة آمنة ومحترمة وممتعة للجميع، ويُمنع أي محتوى أو سلوك غير لائق.",
          sections: [
            {
              title: "السلوكيات المسموح بها",
              items: [
                { icon: "smile", tint: "tint-green", title: "الأدب والاحترام", desc: "المحادثة بأدب واحترام تام مع جميع الأعضاء." },
                { icon: "chat", tint: "tint-blue", title: "النقاش البنّاء", desc: "النقاش في مواضيع هادفة ومتنوعة." },
                { icon: "bulb", tint: "tint-amber", title: "حرية الرأي", desc: "مشاركة الآراء بحرية دون تجريح للآخرين." },
                { icon: "textCheck", tint: "tint-purple", title: "لغة راقية", desc: "استخدام لغة مناسبة لجميع الفئات." }
              ]
            },
            {
              title: "المحظورات الصارمة",
              items: [
                { icon: "ban", tint: "tint-red", title: "المحتوى الجنسي", desc: "أي محتوى جنسي صريح أو تلميحات، أو إرسال صور وروابط غير لائقة." },
                { icon: "hand", tint: "tint-red", title: "التحرش والمضايقات", desc: "التحرش أو المغازلة غير المرغوب فيها أو الرسائل المسيئة." },
                { icon: "users", tint: "tint-red", title: "الكراهية والتنمر", desc: "لا تسامح مع العنصرية والطائفية والتنمر وإذلال الآخرين." },
                { icon: "idCard", tint: "tint-red", title: "المعلومات الشخصية", desc: "طلب أو نشر أرقام الهواتف أو حسابات التواصل أو العناوين." },
                { icon: "alert", tint: "tint-red", title: "التهديد والعنف", desc: "أي تهديد للأعضاء، ولو بقصد المزاح، يؤدي إلى حظر نهائي." },
                { icon: "smile", tint: "tint-red", title: "الانتحال والحسابات الوهمية", desc: "انتحال شخصية مشهورة أو شخصية عضو آخر." }
              ]
            },
            {
              title: "الحماية والمراقبة",
              items: [
                { icon: "eye", tint: "tint-purple", title: "المراقبة", desc: "تخضع المحادثات للمراجعة تلقائياً أو يدوياً لضمان الأمان." },
                { icon: "flag", tint: "tint-amber", title: "الإبلاغ", desc: "أبلغ عن أي انتهاك فوراً من أزرار الإبلاغ." },
                { icon: "gavel", tint: "tint-gray", title: "العقوبات", desc: "تتدرج من التحذير إلى الطرد المؤقت، وصولاً إلى الحظر النهائي." }
              ]
            },
            {
              title: "إرشادات",
              items: [
                { icon: "userCheck", tint: "tint-blue", title: "المسؤولية", desc: "أنت المسؤول عن كل محتوى تنشره." },
                { icon: "child", tint: "tint-teal", title: "القاصرون", desc: "لا يُنصح باستخدام المنصة لمن هم دون 13 عاماً دون إشراف عائلي." }
              ]
            }
          ]
        },
        en: {
          dir: "ltr",
          title: "Content Policy",
          subtitle: "Content and behavior rules in chat",
          badgeIcon: "users",
          badgeText: "User Content (UGC)",
          intro: "Welcome to our community! We strive to provide a safe, respectful, and enjoyable environment for everyone. Inappropriate content or behavior is prohibited.",
          sections: [
            {
              title: "Allowed Behavior",
              items: [
                { icon: "smile", tint: "tint-green", title: "Politeness & Respect", desc: "Communicate politely and respectfully with all members." },
                { icon: "chat", tint: "tint-blue", title: "Constructive Discussion", desc: "Discuss meaningful and diverse topics." },
                { icon: "bulb", tint: "tint-amber", title: "Freedom of Opinion", desc: "Share your views freely without offending others." },
                { icon: "textCheck", tint: "tint-purple", title: "Decent Language", desc: "Use language suitable for all audiences." }
              ]
            },
            {
              title: "Strictly Prohibited",
              items: [
                { icon: "ban", tint: "tint-red", title: "Sexual Content", desc: "Explicit sexual content, hints, or inappropriate images and links." },
                { icon: "hand", tint: "tint-red", title: "Harassment", desc: "Harassment, unwanted flirting, or abusive messages." },
                { icon: "users", tint: "tint-red", title: "Hate & Bullying", desc: "Zero tolerance for racism, sectarianism, bullying, or humiliation." },
                { icon: "idCard", tint: "tint-red", title: "Personal Info", desc: "Requesting or sharing phone numbers, social accounts, or addresses." },
                { icon: "alert", tint: "tint-red", title: "Threats & Violence", desc: "Any threat toward members, even as a joke, leads to a permanent ban." },
                { icon: "smile", tint: "tint-red", title: "Impersonation", desc: "Impersonating celebrities or other community members." }
              ]
            },
            {
              title: "Safety & Monitoring",
              items: [
                { icon: "eye", tint: "tint-purple", title: "Monitoring", desc: "Conversations are reviewed automatically or manually to ensure safety." },
                { icon: "flag", tint: "tint-amber", title: "Reporting", desc: "Report any violation immediately using the report buttons." },
                { icon: "gavel", tint: "tint-gray", title: "Penalties", desc: "Range from warnings and temporary kicks to permanent bans." }
              ]
            },
            {
              title: "Guidelines",
              items: [
                { icon: "userCheck", tint: "tint-blue", title: "Responsibility", desc: "You are responsible for all content you publish." },
                { icon: "child", tint: "tint-teal", title: "Minors", desc: "Not recommended for users under 13 without parental supervision." }
              ]
            }
          ]
        }
      }
    };

    const backdrop = document.getElementById("modalBackdrop");
    const sheet = document.getElementById("modalSheet");

    let activeModal = null;
    let policyLang = "ar";


    function renderModalHeader({ title, subtitle, icon, bordered = false }) {
      const info = icon
        ? `<div class="modal-head-info">
            <span class="modal-head-icon">${iconSvg(icon, 22)}</span>
            <div>
              <h2 class="modal-title">${title}</h2>
              ${subtitle ? `<p class="modal-subtitle">${subtitle}</p>` : ""}
            </div>
          </div>`
        : `<h2 class="modal-title">${title}</h2>`;

      return `
        <div class="modal-header ${bordered ? "has-border" : ""}">
          ${info}
          <button type="button" class="close-btn" data-close aria-label="إغلاق">
            ${iconSvg("close", 18)}
          </button>
        </div>
      `;
    }

    function renderAgreementButtons() {
      return `
        <div class="agree-grid">
          <button type="button" class="agree-card" data-open="privacy">
            <span class="agree-icon">${iconSvg("shield", 16)}</span>
            <span class="agree-text">
              <span class="agree-title">الخصوصية</span>
              <span class="agree-sub">بتسجيلك تعني موافقتك</span>
            </span>
          </button>
          <button type="button" class="agree-card" data-open="content">
            <span class="agree-icon">${iconSvg("fileShield", 16)}</span>
            <span class="agree-text">
              <span class="agree-title">المحتوى UGC</span>
              <span class="agree-sub">بتسجيلك تعني موافقتك</span>
            </span>
          </button>
        </div>
      `;
    }

    function renderPolicyModal(type) {
      const data = POLICY_DATA[type][policyLang];
      const sectionsHtml = data.sections
        .map(
          (sec) => `
          <h3 class="policy-section-title">${sec.title}</h3>
          <div class="policy-group">
            ${sec.items
              .map(
                (item) => `
              <div class="policy-item">
                <span class="policy-item-icon ${item.tint}">${iconSvg(item.icon, 18)}</span>
                <span class="policy-item-text">
                  <span class="policy-item-title">${item.title}</span>
                  <span class="policy-item-desc">${item.desc}</span>
                </span>
              </div>`
              )
              .join("")}
          </div>`
        )
        .join("");

      return `
        <div dir="${data.dir}" style="display:flex;flex-direction:column;min-height:0;flex:1;">
          ${renderModalHeader({
            icon: POLICY_DATA[type].icon,
            title: data.title,
            subtitle: data.subtitle,
            bordered: type === "content"
          })}
          <div class="modal-body" style="padding-top: 12px;">
            <div class="policy-container">
              <div class="policy-toolbar">
                <span class="policy-badge">
                  ${iconSvg(data.badgeIcon, 14)}
                  <span>${data.badgeText}</span>
                </span>
                <div class="lang-switch" role="group" aria-label="Language">
                  <button type="button" class="lang-btn ${policyLang === "ar" ? "is-active" : ""}" data-lang="ar">عربي</button>
                  <button type="button" class="lang-btn ${policyLang === "en" ? "is-active" : ""}" data-lang="en">EN</button>
                </div>
              </div>
              <p class="policy-intro">${data.intro}</p>
              ${sectionsHtml}
              ${
                data.alert
                  ? `<div class="policy-alert">${iconSvg("child", 20)}<span>${data.alert}</span></div>`
                  : ""
              }
              ${data.note ? `<p class="policy-note">${data.note}</p>` : ""}
            </div>
          </div>
        </div>
      `;
    }

    const MODAL_RENDERERS = {
      privacy: () => renderPolicyModal("privacy"),
      content: () => renderPolicyModal("content")
    };

    function openModal(name) {
      if (!MODAL_RENDERERS[name]) return;
      activeModal = name;
      sheet.innerHTML = MODAL_RENDERERS[name]();
      backdrop.classList.add("is-open");
      backdrop.setAttribute("aria-hidden", "false");
      document.body.style.overflow = "hidden";

      const firstInput = sheet.querySelector("input");
      if (firstInput) setTimeout(() => firstInput.focus(), 120);
    }

    function closeModal() {
      activeModal = null;
      backdrop.classList.remove("is-open");
      backdrop.setAttribute("aria-hidden", "true");
      document.body.style.overflow = "";
    }

    // Event Delegation (zero duplicate listeners)
    document.addEventListener("click", (e) => {
      const openBtn = e.target.closest("[data-open]");
      if (openBtn) {
        openModal(openBtn.dataset.open);
        return;
      }

      if (e.target.closest("[data-close]") || e.target === backdrop) {
        closeModal();
        return;
      }

      const langBtn = e.target.closest("[data-lang]");
      if (langBtn && (activeModal === "privacy" || activeModal === "content")) {
        const nextLang = langBtn.dataset.lang;
        if (nextLang !== policyLang) {
          policyLang = nextLang;
          sheet.innerHTML = renderPolicyModal(activeModal);
        }
      }
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && activeModal) closeModal();
    });

    hydrateIcons();
  </script>
<script data-cfasync="false" src="js/function_login.js<?php echo $bbfv; ?>"></script>
