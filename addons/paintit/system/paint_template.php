<?php
$load_addons = 'paintit';
require_once('../../../system/config_addons.php');

if (!isset($data['addons_access']) || !boomAllow($data['addons_access'])) {
    die();
}
$paintMode = isset($_POST['type']) ? (int)$_POST['type'] : 1;
if (($paintMode === 1 && (!isset($data['custom1']) || (int)$data['custom1'] !== 1)) || ($paintMode === 2 && (!isset($data['custom2']) || (int)$data['custom2'] !== 1)) || ($paintMode !== 1 && $paintMode !== 2)) {
    die();
}
?>
<div class="paintit-app-shell" id="paintitAppShell" data-user-id="<?php echo isset($data['user_id']) ? (int)$data['user_id'] : 0; ?>" data-file-weight="<?php echo isset($data['file_weight']) ? (float)$data['file_weight'] : 0; ?>">
    <header class="paintit-header">
        <div class="paintit-brand">
            <div class="paintit-brand-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19l7-7 3 3-7 7-3-3z"></path><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path><path d="M2 2l7.586 7.586"></path><circle cx="11" cy="11" r="2"></circle></svg>
            </div>
            <div class="paintit-heading"><strong>ارسم وأرسل</strong><span class="paintit-context-label">إلى الغرفة</span></div>
        </div>
        <div class="paintit-head-actions">
            <button id="undoBtn" class="paintit-head-btn" type="button" title="تراجع" aria-label="تراجع" disabled><svg viewBox="0 0 24 24"><path d="M9 14L4 9l5-5"></path><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5v0a5.5 5.5 0 0 1-5.5 5.5H11"></path></svg></button>
            <button id="redoBtn" class="paintit-head-btn" type="button" title="إعادة" aria-label="إعادة" disabled><svg viewBox="0 0 24 24"><path d="M15 14l5-5-5-5"></path><path d="M20 9H9.5A5.5 5.5 0 0 0 4 14.5v0A5.5 5.5 0 0 0 9.5 20H13"></path></svg></button>
            <button id="closeBtn" class="paintit-head-btn" type="button" title="إغلاق" aria-label="إغلاق"><svg viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"></path></svg></button>
        </div>
    </header>

    <main class="paintit-main">
        <div class="paintit-canvas-stage" id="canvasStage">
            <canvas id="bgCanvas" class="paintit-canvas-layer" aria-hidden="true"></canvas>
            <canvas id="drawCanvas" class="paintit-canvas-layer" aria-label="مساحة الرسم"></canvas>

            <div id="shapesPopover" class="paintit-popover paintit-hidden">
                <div class="paintit-shape-grid">
                    <button type="button" data-shape="line" class="paintit-shape-opt active"><svg viewBox="0 0 24 24"><path d="M5 19L19 5"></path></svg><span>خط</span></button>
                    <button type="button" data-shape="arrow" class="paintit-shape-opt"><svg viewBox="0 0 24 24"><path d="M5 19L19 5M11 5h8v8"></path></svg><span>سهم</span></button>
                    <button type="button" data-shape="rect" class="paintit-shape-opt"><svg viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="12" rx="1.5"></rect></svg><span>مستطيل</span></button>
                    <button type="button" data-shape="circle" class="paintit-shape-opt"><svg viewBox="0 0 24 24"><ellipse cx="12" cy="12" rx="8.5" ry="6"></ellipse></svg><span>دائرة</span></button>
                </div>
            </div>

            <div id="bgPopover" class="paintit-popover paintit-bg-popover paintit-hidden">
                <div class="paintit-popover-heading"><strong>خلفية اللوحة</strong><label class="paintit-upload-label">رفع صورة<input id="bgUploadInput" type="file" accept="image/*"></label></div>
                <div class="paintit-bg-grid">
                    <button type="button" data-bg="solid:#FFFFFF" class="paintit-bg-preset paintit-bg-white">أبيض</button>
                    <button type="button" data-bg="solid:#EFF6FF" class="paintit-bg-preset paintit-bg-blue">سماوي</button>
                    <button type="button" data-bg="solid:#FFFBEB" class="paintit-bg-preset paintit-bg-warm">دافئ</button>
                    <button type="button" data-bg="grid" class="paintit-bg-preset paintit-bg-grid">شبكة</button>
                    <button type="button" data-bg="dots" class="paintit-bg-preset paintit-bg-dots">نقاط</button>
                </div>
            </div>
        </div>
    </main>

    <section class="paintit-controls">
        <div class="paintit-color-row" aria-label="ألوان الرسم">
            <button type="button" data-color="#FFFFFF" class="paintit-color-swatch paintit-white" title="أبيض" aria-label="أبيض"></button>
            <button type="button" data-color="#8D6E63" class="paintit-color-swatch" style="background:#8D6E63" title="بني" aria-label="بني"></button>
            <button type="button" data-color="#EC407A" class="paintit-color-swatch" style="background:#EC407A" title="وردي" aria-label="وردي"></button>
            <button type="button" data-color="#1E88E5" class="paintit-color-swatch" style="background:#1E88E5" title="أزرق" aria-label="أزرق"></button>
            <button type="button" data-color="#43A047" class="paintit-color-swatch" style="background:#43A047" title="أخضر" aria-label="أخضر"></button>
            <button type="button" data-color="#FDD835" class="paintit-color-swatch" style="background:#FDD835" title="أصفر" aria-label="أصفر"></button>
            <button type="button" data-color="#FB8C00" class="paintit-color-swatch" style="background:#FB8C00" title="برتقالي" aria-label="برتقالي"></button>
            <button type="button" data-color="#E53935" class="paintit-color-swatch active" style="background:#E53935" title="أحمر" aria-label="أحمر"></button>
            <button type="button" data-color="#6C3CE9" class="paintit-color-swatch" style="background:#6C3CE9" title="بنفسجي" aria-label="بنفسجي"></button>
            <button type="button" data-color="#1F2937" class="paintit-color-swatch" style="background:#1F2937" title="داكن" aria-label="داكن"></button>
            <label class="paintit-color-swatch paintit-rainbow" title="لون مخصص"><input id="customColorInput" type="color" value="#E53935" aria-label="اختر لونًا مخصصًا"></label>
        </div>
        <div class="paintit-size-row">
            <div class="paintit-size-pill">
                <button type="button" data-size="18" class="paintit-size-btn" title="سميك جداً"><span style="width:15px;height:15px"></span></button>
                <button type="button" data-size="12" class="paintit-size-btn" title="سميك"><span style="width:11px;height:11px"></span></button>
                <button type="button" data-size="8" class="paintit-size-btn" title="متوسط"><span style="width:8px;height:8px"></span></button>
                <button type="button" data-size="5" class="paintit-size-btn active" title="رفيع"><span style="width:5.5px;height:5.5px"></span></button>
                <button type="button" data-size="2.5" class="paintit-size-btn" title="دقيق"><span style="width:3.5px;height:3.5px"></span></button>
            </div>
        </div>
    </section>

    <nav class="paintit-tool-nav" aria-label="أدوات الرسم">
        <button type="button" data-tool="pen" class="paintit-tool-btn active"><svg viewBox="0 0 24 24"><path d="M12 19l7-7 3 3-7 7-3-3z"></path><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path><path d="M2 2l7.586 7.586"></path></svg><span>قلم</span></button>
        <button type="button" data-tool="highlighter" class="paintit-tool-btn"><svg viewBox="0 0 24 24"><path d="m9 11-6 6v3h9l3-3M22 12l-4.6 4.6a2 2 0 0 1-2.8 0l-5.2-5.2a2 2 0 0 1 0-2.8L14 4"></path></svg><span>تظليل</span></button>
        <button type="button" data-tool="eraser" class="paintit-tool-btn"><svg viewBox="0 0 24 24"><path d="m7 21-4.3-4.3c-1-1-1-2.5 0-3.4l9.6-9.6c1-1 2.5-1 3.4 0l5.6 5.6c1 1 1 2.5 0 3.4L13 21M22 21H7m-2-10 9 9"></path></svg><span>ممحاة</span></button>
        <button type="button" data-tool="shapes" class="paintit-tool-btn"><span id="shapesNavIcon"><svg viewBox="0 0 24 24"><path d="M5 19L19 5"></path></svg></span><span>أشكال</span></button>
        <button type="button" data-tool="fill" class="paintit-tool-btn"><svg viewBox="0 0 24 24"><path d="m19 11-8-8-8.6 8.6a2 2 0 0 0 0 2.8l5.2 5.2c.8.8 2 .8 2.8 0L19 11ZM5 2l5 5M2 13h15"></path><path d="M22 20a2 2 0 1 1-4 0c0-1.6 1.7-2.4 2-4 .3 1.6 2 2.4 2 4Z"></path></svg><span>تعبئة</span></button>
        <button type="button" data-tool="background" class="paintit-tool-btn"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="3"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="m21 15-5-5L5 21"></path></svg><span>الخلفية</span></button>
    </nav>

    <footer class="paintit-footer">
        <button id="sendBtn" type="button" class="paintit-send-btn"><span class="paintit-send-label">إرسال الرسمة</span><svg viewBox="0 0 24 24"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"></path></svg></button>
        <button id="previewBtn" type="button" class="paintit-preview-btn" title="معاينة الرسمة" aria-label="معاينة الرسمة"><svg viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg></button>
        <button id="clearBtn" type="button" class="paintit-clear-btn">مسح الكل</button>
    </footer>

    <div id="previewModal" class="paintit-overlay paintit-hidden">
        <div class="paintit-dialog paintit-preview-dialog">
            <div class="paintit-dialog-title"><h2>معاينة الرسمة</h2><p>هكذا ستصل رسمتك</p></div>
            <div class="paintit-preview-card"><div class="paintit-preview-context"><strong>معاينة الإرسال</strong><span class="paintit-context-label">إلى الغرفة</span></div><div class="paintit-preview-image-wrap"><img id="previewImg" alt="معاينة الرسمة"></div></div>
            <div class="paintit-dialog-actions"><button id="modalSendBtn" type="button" class="paintit-send-btn">إرسال الرسمة <svg viewBox="0 0 24 24"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"></path></svg></button><button id="modalEditBtn" type="button" class="paintit-edit-btn">تعديل الرسمة</button></div>
        </div>
    </div>

    <div id="closeModal" class="paintit-overlay paintit-hidden">
        <div class="paintit-dialog paintit-close-dialog">
            <div class="paintit-dialog-title"><h2>إغلاق الرسم؟</h2><p>ستبقى رسمتك محفوظة، ويمكنك استعادتها عند الفتح القادم.</p></div>
            <div class="paintit-close-actions"><button id="continueBtn" type="button" class="paintit-send-btn">متابعة الرسم</button><button id="saveCloseBtn" type="button" class="paintit-neutral-btn">إغلاق</button><button id="deleteCloseBtn" type="button" class="paintit-delete-btn">حذف الرسمة وإغلاق</button></div>
        </div>
    </div>

    <div id="toast" class="paintit-toast paintit-hidden" role="status" aria-live="polite"></div>
</div>
