<?php
/**
 * Member Rank Guide for CodyChat
 * Completely isolated informational catalogue. It never reads or writes member ranks.
 */
if (!defined('BOOM')) { die(); }
require_once __DIR__ . '/privacy-defaults.php';

if (!function_exists('rmgDefaultSettings')) {
function rmgDefaultSettings() {
    $base = array(
        'page' => array(
            'enabled' => 1, 'allowed_ranks' => '',
            'title' => 'نظام رتب الأعضاء',
            'subtitle' => 'تسلسل هرمي واضح يبرز الحضور الفعّال، التميز المستحق، والمسؤوليات الإشرافية والإدارية داخل المجتمع.',
            'empty_text' => 'لا توجد رتب مطابقة للفئة المحددة حالياً.',
            'background' => '#f6f8fb',
            'surface' => '#ffffff',
            'text' => '#0f172a',
            'muted' => '#64748b',
            'max_width' => 780,
            'font' => 'inherit',
            'sticky_header' => 1
        ),
        'menu' => array(
            'enabled' => 1,
            'label' => 'نظام رتب الأعضاء',
            'short_label' => 'دليل الرتب',
            'icon' => 'fa-medal',
            'position' => 'end',
            'target' => 'boom:panel/news',
            'desktop' => 1,
            'mobile' => 1,
            'icon_color' => '#b45309',
            'icon_size' => 19, 'visible_ranks' => '',
            'gap' => 8,
            'background' => 'transparent'
        ),
        'design' => array(
            'page_pad_top' => 20, 'page_pad_x' => 14, 'page_pad_bottom' => 48,
            'page_header_gap' => 18, 'title_size' => 32, 'subtitle_size' => 14,
            'controls_gap' => 10, 'controls_radius' => 12, 'controls_padding' => 8,
            'filter_gap' => 6, 'button_radius' => 8, 'button_font_size' => 12,
            'button_pad_y' => 6, 'button_pad_x' => 12, 'button_height' => 36,
            'card_gap' => 10, 'card_radius' => 14, 'card_border_width' => 1,
            'card_min_height' => 58, 'header_pad_y' => 9, 'header_pad_x' => 14,
            'header_gap' => 10, 'side_bar_width' => 5, 'header_radius' => 0, 'icon_border_width' => 1, 'icon_box_size' => 40, 'icon_radius' => 10,
            'icon_size' => 21, 'title_font_size' => 17, 'badge_font_size' => 11,
            'badge_pad_y' => 2, 'badge_pad_x' => 8, 'badge_radius' => 7,
            'chevron_size' => 32, 'chevron_radius' => 9, 'chevron_icon_size' => 16,
            'body_margin' => 12, 'body_padding' => 14, 'body_radius' => 12,
            'section_gap' => 12, 'section_radius' => 10, 'section_pad_y' => 10,
            'section_pad_x' => 12, 'section_title_size' => 13, 'detail_text_size' => 13,
            'detail_line_height' => 1.65, 'requirement_gap' => 6,
            'requirement_pad_y' => 6, 'requirement_pad_x' => 9, 'requirement_radius' => 8,
            'requirement_text_size' => 12, 'perk_gap' => 7, 'perk_pad_y' => 5,
            'perk_pad_x' => 10, 'perk_radius' => 8, 'perk_text_size' => 12,
            'empty_padding' => 28, 'shadow_level' => 1
        ),
        'responsive' => array(
            'mobile_breakpoint' => 640, 'tablet_breakpoint' => 1024,
            'mobile' => array(
                'page_pad_top' => 18, 'page_pad_x' => 10, 'page_pad_bottom' => 32,
                'title_size' => 25, 'subtitle_size' => 12, 'card_gap' => 8,
                'card_min_height' => 54, 'header_pad_y' => 7, 'header_pad_x' => 10,
                'header_gap' => 8, 'icon_box_size' => 36, 'icon_size' => 19,
                'title_font_size' => 15, 'badge_font_size' => 10,
                'chevron_size' => 30, 'body_margin' => 8, 'body_padding' => 10,
                'section_pad_y' => 9, 'section_pad_x' => 10, 'detail_text_size' => 12
            ),
            'tablet' => array(
                'page_pad_top' => 24, 'page_pad_x' => 16, 'page_pad_bottom' => 40,
                'title_size' => 29, 'subtitle_size' => 13, 'card_gap' => 9,
                'card_min_height' => 56, 'icon_box_size' => 38, 'icon_size' => 20
            )
        ),
        'motion' => array('enabled' => 1, 'open_ms' => 280, 'close_ms' => 240, 'hover_scale' => 1.04),
        'filters' => array('active_background' => '#0f172a', 'active_text' => '#ffffff', 'text' => '#475569'),
        'labels' => array('all'=>'الكل','open_all'=>'فتح الكل','close_all'=>'طي الكل','description'=>'الوصف ووظيفة الرتبة','requirements'=>'متطلبات الحصول على الرتبة','perks'=>'أبرز المميزات'),
        'sections' => array('description'=>1, 'requirements'=>1, 'perks'=>1),
        'verification_menu' => array(
            'enabled'=>1, 'label'=>'شارة التوثيق', 'short_label'=>'التوثيق', 'icon'=>'fa-certificate',
            'position'=>'start', 'target'=>'boom:panel/news', 'pin_top'=>1, 'desktop'=>1, 'mobile'=>1,
            'icon_color'=>'#0284ff', 'icon_size'=>19, 'gap'=>8, 'background'=>'transparent', 'visible_ranks'=>''
        ),
        'verification_page' => array(
            'enabled'=>1, 'page_title'=>'توثيق الحساب', 'header_label'=>'نظام التوثيق المعتمد',
            'blue'=>array(
                'tag'=>'التوثيق المعتمد • المستوى الأول', 'subtitle'=>'الشارة الزرقاء', 'tab_label'=>'الشارة الزرقاء',
                'description'=>'توضح هذه الشارة معايير التميز والثقة المقترحة، وتعرض أسلوب تمييز الحسابات في الدردشة دون تفعيل شارة فعلية.',
                'primary'=>'#0066ff','secondary'=>'#38bdf8','light'=>'#eff6ff','text'=>'#0052cc',
                'glow'=>'#38bdf8','icon'=>'check','icon_image'=>'','allowed_ranks'=>'',
                'perks'=>array(
                    array('title'=>'شارة زرقاء موثقة','desc'=>'تظهر بجانب اسمك في جميع الغرف','icon'=>'check','image'=>'','icon_size'=>14),
                    array('title'=>'تمييز بصري واضح','desc'=>'إبراز حسابك في قائمة المتواجدين','icon'=>'check','image'=>'','icon_size'=>14),
                    array('title'=>'موثوقية أعلى','desc'=>'تعزيز مصداقية حسابك أمام الأعضاء','icon'=>'check','image'=>'','icon_size'=>14),
                    array('title'=>'استيفاء معايير الشارة','desc'=>'تعرض هذه الصفحة المعايير الإرشادية فقط ولا تنفذ منح الشارة فعلياً','icon'=>'check','image'=>'','icon_size'=>14)
                )
            ),
            'gold'=>array(
                'tag'=>'التوثيق الملكي • النخبة العليا', 'subtitle'=>'الشارة الذهبية الفاخرة', 'tab_label'=>'الشارة الذهبية',
                'description'=>'تعرض الشارة الذهبية مستوى التميز القيادي المقترح لقادة ورموز المجتمع، كدليل معلوماتي فقط دون منح أو صلاحيات فعلية.',
                'primary'=>'#d97706','secondary'=>'#fbbf24','light'=>'#fffbeb','text'=>'#92400e',
                'glow'=>'#f59e0b','icon'=>'check','icon_image'=>'','allowed_ranks'=>'',
                'perks'=>array(
                    array('title'=>'إطار ذهبي مميز','desc'=>'إطار ملكي متدرج يبرز حسابك بقوة','icon'=>'check','image'=>'','icon_size'=>14),
                    array('title'=>'أولوية الظهور','desc'=>'صدارة الترتيب في قوائم الدردشة','icon'=>'check','image'=>'','icon_size'=>14),
                    array('title'=>'مكانة النخبة العليا','desc'=>'حضور استثنائي بين صفوة نخبة الشات','icon'=>'check','image'=>'','icon_size'=>14),
                    array('title'=>'استيفاء معايير الشارة','desc'=>'تعرض هذه الصفحة المعايير الإرشادية فقط ولا تنفذ منح الشارة فعلياً','icon'=>'check','image'=>'','icon_size'=>14)
                )
            ),
            'requirements'=>array(
                array('title'=>'الحصول على رتبة نخبة الشات المتقدمة','desc'=>'الوصول إلى أعلى مستويات التميز ضمن نخبة الشات.','icon'=>'crown','image'=>'','icon_size'=>24),
                array('title'=>'اشتراك فعال لمدة 90 يوماً أو أكثر','desc'=>'استمرارية الاشتراك النشط لمدة لا تقل عن 90 يوماً.','icon'=>'calendar','image'=>'','icon_size'=>24)
            ),
            'footer_note'=>'هذه صفحة تعريفية لشرح شروط ومعايير الحصول على الشارة فقط؛ ولا تنفذ منح شارة فعلية أو تغيّر رتب الأعضاء.', 'footer_icon_image'=>'', 'footer_icon_size'=>20,
            'comparison_title'=>'مقارنة سريعة بين الشارتين', 'compare_rank_label'=>'رتبة', 'compare_rank'=>'نخبة الشات المتقدمة', 'compare_duration_label'=>'اشتراك', 'compare_duration'=>'90 يوماً', 'compare_suffix'=>'أو أكثر',
            'requirements_title'=>'كيفية الحصول عليها','perks_title'=>'امتيازات حامل الشارة:', 'step_label'=>'متطلبان أساسيان',
            'background'=>'#f8fafc','surface'=>'#ffffff','text_color'=>'#0f172a','muted'=>'#475569',
            'max_width'=>576,'allowed_ranks'=>'','page_padding_x'=>16,'page_padding_y'=>20,'hero_padding'=>28,
            'card_radius'=>36,'section_radius'=>28,'badge_icon_box'=>112,'badge_icon_size'=>96,
            'requirement_icon_size'=>48,'shimmer_seconds'=>4.5,'float_seconds'=>3.8,'float_distance'=>6,
            'transition_ms'=>300,'animation_enabled'=>1,'font'=>'Almarai',
            'title_size'=>24,'subtitle_size'=>18,'description_size'=>14,'section_title_size'=>18,
            'requirement_gap'=>16,'requirement_padding'=>16,'footer_padding'=>16,'tab_font_size'=>14,
            'perk_title_size'=>12,'perk_desc_size'=>11,'compare_padding'=>20,'compare_gap'=>14
        ),
        'version' => 2
    );
    return array_replace_recursive($base, rmgPrivacyDefaultSettings());
}}

if (!function_exists('rmgJson')) {
function rmgJson($value) {
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}}
if (!function_exists('rmgEsc')) {
function rmgEsc($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}}
if (!function_exists('rmgIsInstalled')) {
function rmgIsInstalled() {
    global $mysqli;
    if (!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
    $name = 'member_rank_guide';
    $stmt = $mysqli->prepare('SELECT addons_id FROM boom_addons WHERE addons = ? LIMIT 1');
    if (!$stmt) return false;
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $stmt->store_result();
    $yes = $stmt->num_rows > 0;
    $stmt->close();
    return $yes;
}
}
if (!function_exists('rmgSettingsRow')) {
function rmgSettingsRow() {
    global $mysqli;
    $res = $mysqli->query('SELECT * FROM boom_rmg_settings WHERE id = 1 LIMIT 1');
    if ($res && $res->num_rows) return $res->fetch_assoc();
    return array();
}
}
if (!function_exists('rmgMigrateVerificationNotice')) {
function rmgMigrateVerificationNotice($settings) {
    $legacy = 'الشارة يتم منحها للمشتركين تلقائياً بدون تدخل منهم، في حال استوفى المشترك المتطلبات أعلاه.';
    $safe = 'هذه صفحة تعريفية لشرح شروط ومعايير الحصول على الشارة فقط؛ ولا تنفذ منح شارة فعلية أو تغيّر رتب الأعضاء.';
    if (isset($settings['verification_page']['footer_note']) && trim((string)$settings['verification_page']['footer_note']) === $legacy) {
        $settings['verification_page']['footer_note'] = $safe;
    }
    // Migrate only exact built-in contact copy from older releases; keep custom manager text unchanged.
    if (isset($settings['privacy_module']['pages']['contact']['intro']) && is_array($settings['privacy_module']['pages']['contact']['intro'])) {
        $intro = $settings['privacy_module']['pages']['contact']['intro'];
        if (($intro['ar'] ?? '') === 'لديك سؤال أو مشكلة؟ اكتب لنا وسنرد عليك عبر بريدك الإلكتروني في أقرب وقت. كلما كانت رسالتك أوضح كان ردّنا أسرع.') $intro['ar'] = 'لديك سؤال أو مشكلة؟ اكتب رسالتك وستصل إلى إدارة الشات في قائمة «إدارة الاتصالات» داخل لوحة الإدارة.';
        if (($intro['en'] ?? '') === 'Have a question or issue? Write to us and we will reply via email soon. The clearer your message, the faster our reply.') $intro['en'] = 'Have a question or issue? Send a message and it will appear in Contact Management in the chat admin panel.';
        $settings['privacy_module']['pages']['contact']['intro'] = $intro;
    }
    if (isset($settings['privacy_module']['pages']['contact']['footer_note'])) {
        $footer = $settings['privacy_module']['pages']['contact']['footer_note'];
        if (is_array($footer)) {
            if (($footer['ar'] ?? '') === 'يصلك الرد على بريدك الإلكتروني، فتأكد من كتابته بشكل صحيح.') $footer['ar'] = 'تُحفظ رسالتك في إدارة الاتصالات، وتظهر للإدارة بيانات حسابك للرد عليك.';
            if (($footer['en'] ?? '') === 'Our reply will be sent to your email, so make sure it is typed correctly.') $footer['en'] = 'Your message is saved in Contact Management with your account details for the team to respond.';
            $settings['privacy_module']['pages']['contact']['footer_note'] = $footer;
        }
    }
    if (isset($settings['privacy_module']['pages']['contact']['success'])) {
        $success = $settings['privacy_module']['pages']['contact']['success'];
        if (is_array($success)) {
            if (($success['ar'] ?? '') === 'قبلت خدمة البريد على الخادم رسالتك لإرسالها إلى بريد الدعم المحدد.') $success['ar'] = 'تم حفظ رسالتك بنجاح في صندوق إدارة الاتصالات.';
            if (($success['en'] ?? '') === 'Your message was accepted by the server mail service for delivery.') $success['en'] = 'Your message has been saved successfully in the contact inbox.';
            $settings['privacy_module']['pages']['contact']['success'] = $success;
        }
    }
    if (isset($settings['privacy_module']['pages']['contact']['error'])) {
        $error = $settings['privacy_module']['pages']['contact']['error'];
        if (is_array($error)) {
            if (($error['ar'] ?? '') === 'تعذر إرسال الرسالة عبر خدمة البريد على الخادم. حاول لاحقاً أو تواصل مع إدارة الموقع.') $error['ar'] = 'تعذر حفظ الرسالة في صندوق إدارة الاتصالات. حاول مرة أخرى لاحقاً.';
            if (($error['en'] ?? '') === 'The server mail service could not accept your message. Please try again or contact the site administrator.') $error['en'] = 'The message could not be saved to Contact Management. Please try again later.';
            $settings['privacy_module']['pages']['contact']['error'] = $error;
        }
    }
    // Migrate only the exact old built-in copy; leave every custom manager edit untouched.
    $oldBlue = 'شارة حصرية تُمنح للمستخدمين الموثوقين والمميزين الذين يستوفون معايير محددة، لتمييزهم في الدردشة وإبراز حساباتهم عن البقية.';
    if (($settings['verification_page']['blue']['description'] ?? '') === $oldBlue) {
        $settings['verification_page']['blue']['description'] = 'توضح هذه الشارة معايير التميز والثقة المقترحة، وتعرض أسلوب تمييز الحسابات في الدردشة دون تفعيل شارة فعلية.';
    }
    $oldGold = 'أعلى شارة توثيق ملكية، تُمنح حصرياً لقادة ورموز نخبة الشات المتقدمة لمنح حساباتهم حضوراً استثنائياً وأولوية مطلقة في المنصة.';
    if (($settings['verification_page']['gold']['description'] ?? '') === $oldGold) {
        $settings['verification_page']['gold']['description'] = 'تعرض الشارة الذهبية مستوى التميز القيادي المقترح لقادة ورموز المجتمع، كدليل معلوماتي فقط دون منح أو صلاحيات فعلية.';
    }
    foreach (array('blue','gold') as $theme) {
        if (isset($settings['verification_page'][$theme]['perks'][3]['title']) && $settings['verification_page'][$theme]['perks'][3]['title'] === 'تفعيل تلقائي فوري') {
            $settings['verification_page'][$theme]['perks'][3]['title'] = 'استيفاء معايير الشارة';
        }
        if (isset($settings['verification_page'][$theme]['perks'][3]['desc']) && $settings['verification_page'][$theme]['perks'][3]['desc'] === 'تُمنح تلقائياً فور استيفاء الشروط') {
            $settings['verification_page'][$theme]['perks'][3]['desc'] = 'تعرض هذه الصفحة المعايير الإرشادية فقط ولا تنفذ منح الشارة فعلياً';
        }
    }
    return $settings;
}
}
if (!function_exists('rmgGetSettings')) {
function rmgGetSettings() {
    $row = rmgSettingsRow();
    $saved = isset($row['settings_json']) ? json_decode($row['settings_json'], true) : array();
    $settings = rmgSanitizeSettings(rmgMergeDefaults(rmgDefaultSettings(), is_array($saved) ? $saved : array()));
    return rmgMigrateVerificationNotice($settings);
}
}
if (!function_exists('rmgMergeDefaults')) {
function rmgIsListArray($value) {
    if (!is_array($value)) return false;
    $i = 0;
    foreach ($value as $key => $unused) { if ($key !== $i++) return false; }
    return true;
}
function rmgMergeDefaults($defaults, $values) {
    foreach ($defaults as $key => $default) {
        if (!array_key_exists($key, $values)) continue;
        $incoming = $values[$key];
        if (is_array($default) && is_array($incoming)) {
            if ($default === array()) {
                $defaults[$key] = $incoming;
            } elseif (rmgIsListArray($default)) {
                $merged = array();
                foreach ($incoming as $index => $entry) {
                    $template = array_key_exists($index, $default) ? $default[$index] : (isset($default[0]) ? $default[0] : array());
                    $merged[$index] = (is_array($template) && is_array($entry)) ? rmgMergeDefaults($template, $entry) : $entry;
                }
                $defaults[$key] = $merged;
            } else {
                $defaults[$key] = rmgMergeDefaults($default, $incoming);
            }
        } elseif (is_array($default) && !is_array($incoming)) {
            continue;
        } else {
            $defaults[$key] = $incoming;
        }
    }
    return $defaults;
}
}
if (!function_exists('rmgCleanText')) {
function rmgCleanText($value, $max = 4000) {
    $value = trim(strip_tags((string)$value));
    if (function_exists('mb_substr')) return mb_substr($value, 0, $max, 'UTF-8');
    return substr($value, 0, $max);
}
}
if (!function_exists('rmgValidColor')) {
function rmgValidColor($value, $fallback = '#64748b') {
    $value = trim((string)$value);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $fallback;
}
}
if (!function_exists('rmgClamp')) {
function rmgClamp($value, $min, $max, $fallback) {
    if (!is_numeric($value)) return $fallback;
    return max($min, min($max, (float)$value));
}
}
if (!function_exists('rmgNormalizeRankList')) {
function rmgNormalizeRankList($value) {
    $value = trim((string)$value);
    if ($value === '') return '';
    $parts = preg_split('/[,،\s]+/u', $value, -1, PREG_SPLIT_NO_EMPTY);
    $valid = array();
    foreach ($parts as $part) { if (preg_match('/^\d{1,3}$/', $part)) $valid[(int)$part] = (int)$part; }
    return implode(',', array_values($valid));
}}
if (!function_exists('rmgVerificationAssetName')) {
function rmgVerificationAssetName($value) {
    $value = trim((string)$value);
    return preg_match('/^vpa-[a-f0-9]{24}\.(png|jpg|webp|svg)$/', $value) ? $value : '';
}}
if (!function_exists('rmgVerificationPrivateDir')) {
function rmgVerificationPrivateDir($create = false) {
    $appRoot = realpath(dirname(__DIR__, 3));
    if (!$appRoot) return false;
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $base = ($docRoot && strpos($appRoot, $docRoot) === 0) ? dirname($docRoot) : dirname($appRoot);
    if ($docRoot && strpos($base, $docRoot) === 0) return false;
    $dir = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.codychat-rmg-' . substr(hash('sha256', $appRoot), 0, 12);
    if (!is_dir($dir) && $create) @mkdir($dir, 0700, true);
    if (!is_dir($dir) || !is_writable($dir)) return false;
    return $dir;
}}
if (!function_exists('rmgStorePrivateImageUpload')) {
function rmgStorePrivateImageUpload($fieldName = 'icon_file', $prefix = 'vpa', $maxBytes = 5242880, $maxDimension = 4096) {
    if (empty($_FILES[$fieldName]) || empty($_FILES[$fieldName]['tmp_name']) || !is_uploaded_file($_FILES[$fieldName]['tmp_name'])) return array(false, 'اختر صورة من المعرض أولاً.');
    $file = $_FILES[$fieldName];
    if (!empty($file['error']) || (int)$file['size'] < 1 || (int)$file['size'] > (int)$maxBytes) return array(false, 'حجم الصورة يتجاوز الحد المسموح.');
    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) finfo_close($finfo);
    $extensions = array('image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/svg+xml'=>'svg');
    if (!isset($extensions[$mime])) return array(false, 'الصيغ المسموحة: PNG وJPG وWebP وSVG فقط.');
    $dir = rmgVerificationPrivateDir(true);
    if (!$dir) return array(false, 'تعذر إنشاء مخزن الصور الخاص خارج مجلد الموقع.');
    $ext = $extensions[$mime];
    $prefix = preg_match('/^[a-z]{2,8}$/', (string)$prefix) ? $prefix : 'vpa';
    $filename = $prefix . '-' . bin2hex(random_bytes(12)) . '.' . $ext;
    $destination = $dir . DIRECTORY_SEPARATOR . $filename;
    if ($ext === 'svg') {
        $raw = @file_get_contents($file['tmp_name']);
        $safe = $raw === false ? '' : rmgSanitizeSvg($raw);
        if ($safe === '' || stripos($safe, '<svg') === false) return array(false, 'ملف SVG غير صالح أو يحتوي عناصر غير مسموحة.');
        if (file_put_contents($destination, $safe, LOCK_EX) === false) return array(false, 'تعذر حفظ الصورة.');
    } else {
        $info = @getimagesize($file['tmp_name']);
        if (!$info || empty($info['mime']) || $info['mime'] !== $mime || (int)$info[0] < 1 || (int)$info[1] < 1 || (int)$info[0] > (int)$maxDimension || (int)$info[1] > (int)$maxDimension) {
            return array(false, 'الصورة غير سليمة أو أبعادها تتجاوز الحد المسموح.');
        }
        if (!move_uploaded_file($file['tmp_name'], $destination)) return array(false, 'تعذر حفظ الصورة المرفوعة.');
    }
    @chmod($destination, 0600);
    return array(true, $filename);
}}

if (!function_exists('rmgIconAssetFile')) {
function rmgIconAssetFile($value, $migrateLegacy = false) {
    $value = (string)$value;
    if (!preg_match('~^uploads/(rmg-[a-f0-9]{24}\.(?:png|jpg|webp|svg))$~', $value, $m)) return false;
    $filename = $m[1];
    $privateDir = rmgVerificationPrivateDir((bool)$migrateLegacy);
    if ($privateDir) {
        $privateFile = $privateDir . DIRECTORY_SEPARATOR . $filename;
        if (is_file($privateFile) && is_readable($privateFile)) return $privateFile;
        $legacyFile = dirname(__DIR__) . '/files/uploads/' . $filename;
        if ($migrateLegacy && is_file($legacyFile) && is_readable($legacyFile) && @copy($legacyFile, $privateFile)) {
            @chmod($privateFile, 0600);
            if (is_file($privateFile) && filesize($privateFile) > 0) {
                @unlink($legacyFile);
                return $privateFile;
            }
            @unlink($privateFile);
        }
    }
    // Read-only compatibility fallback for older installations where the private path is unavailable.
    $legacyFile = dirname(__DIR__) . '/files/uploads/' . $filename;
    return (is_file($legacyFile) && is_readable($legacyFile)) ? $legacyFile : false;
}}

if (!function_exists('rmgMigrateReferencedIconAssets')) {
function rmgMigrateReferencedIconAssets() {
    global $mysqli;
    static $done = false;
    if ($done) return;
    $done = true;
    $res = $mysqli->query("SELECT DISTINCT icon_value FROM boom_rmg_cards WHERE icon_type = 'image'");
    if (!$res) return;
    while ($row = $res->fetch_assoc()) {
        rmgIconAssetFile($row['icon_value'] ?? '', true);
    }
}}

if (!function_exists('rmgCurrentUserRank')) {
function rmgCurrentUserRank() {
    global $data;
    return (isset($data['user_rank']) && is_numeric($data['user_rank'])) ? (int)$data['user_rank'] : -1;
}}
if (!function_exists('rmgRankAllowed')) {
function rmgRankAllowed($list, $rank = null) {
    $list = rmgNormalizeRankList($list);
    if ($list === '') return true;
    if ($rank === null) $rank = rmgCurrentUserRank();
    if ((int)$rank < 0) return false;
    return in_array((int)$rank, array_map('intval', explode(',', $list)), true);
}}
if (!function_exists('rmgSanitizeSettings')) {
function rmgSanitizeSettings($incoming) {
    $defaults = rmgDefaultSettings();
    $incoming = is_array($incoming) ? $incoming : array();
    $out = rmgSanitizeSettingsNode($defaults, $incoming);
    // Bounded private contact inbox is stored in the existing settings JSON row.
    $out['privacy_inbox'] = array();
    $inboxInput = isset($incoming['privacy_inbox']) && is_array($incoming['privacy_inbox']) ? array_slice($incoming['privacy_inbox'], -500) : array();
    foreach ($inboxInput as $entry) {
        if (!is_array($entry)) continue;
        $id = preg_replace('/[^a-f0-9]/', '', (string)($entry['id'] ?? ''));
        if (strlen($id) !== 16) continue;
        $out['privacy_inbox'][] = array(
            'id'=>$id,
            'user_id'=>(int)($entry['user_id'] ?? 0),
            'name'=>rmgCleanText($entry['name'] ?? '',120),
            'email'=>rmgCleanText($entry['email'] ?? '',190),
            'message'=>rmgCleanText($entry['message'] ?? '',5000),
            'created_at'=>(int)($entry['created_at'] ?? 0),
            'is_read'=>!empty($entry['is_read']) ? 1 : 0
        );
    }
    $out['privacy_inbox_migrated'] = !empty($incoming['privacy_inbox_migrated']) ? 1 : 0;

    // Apply top-level toggles and constrained values once, after recursive sanitizing.
    $menuIn = isset($incoming['menu']) && is_array($incoming['menu']) ? $incoming['menu'] : array();
    $motionIn = isset($incoming['motion']) && is_array($incoming['motion']) ? $incoming['motion'] : array();
    $sectionsIn = isset($incoming['sections']) && is_array($incoming['sections']) ? $incoming['sections'] : array();
    $pageIn = isset($incoming['page']) && is_array($incoming['page']) ? $incoming['page'] : array();
    $verificationMenuIn = isset($incoming['verification_menu']) && is_array($incoming['verification_menu']) ? $incoming['verification_menu'] : array();
    $verificationPageIn = isset($incoming['verification_page']) && is_array($incoming['verification_page']) ? $incoming['verification_page'] : array();

    foreach (array('enabled','desktop','mobile') as $key) {
        if (array_key_exists($key, $menuIn)) $out['menu'][$key] = !empty($menuIn[$key]) ? 1 : 0;
    }
    if (array_key_exists('enabled', $motionIn)) $out['motion']['enabled'] = !empty($motionIn['enabled']) ? 1 : 0;
    if (array_key_exists('sticky_header', $pageIn)) $out['page']['sticky_header'] = !empty($pageIn['sticky_header']) ? 1 : 0;
    if (array_key_exists('enabled', $pageIn)) $out['page']['enabled'] = !empty($pageIn['enabled']) ? 1 : 0;
    $out['page']['allowed_ranks'] = rmgNormalizeRankList($pageIn['allowed_ranks'] ?? ($out['page']['allowed_ranks'] ?? ''));
    foreach (array('description','requirements','perks') as $sectionKey) {
        if (array_key_exists($sectionKey, $sectionsIn)) $out['sections'][$sectionKey] = !empty($sectionsIn[$sectionKey]) ? 1 : 0;
    }

    $out['menu']['position'] = in_array($out['menu']['position'], array('start','end','before','after'), true) ? $out['menu']['position'] : 'end';
    $target = trim((string)$out['menu']['target']);
    $legacyTargets = array('room'=>'boom:panel/room_list','wall'=>'boom:panel/friend_wall','news'=>'boom:panel/news','games'=>'id:game_menu_btn','apps'=>'id:app_menu_btn','tools'=>'id:tool_menu_btn','store'=>'id:store_menu_btn','leaderboard'=>'id:leaderboard_menu_btn','help'=>'id:help_menu_btn');
    if (isset($legacyTargets[$target])) $target = $legacyTargets[$target];
    $out['menu']['target'] = preg_match('/^(id|boom|menu):[A-Za-z0-9_\/-]{1,160}$|^custom:[a-f0-9]{8}$/', $target) ? $target : 'boom:panel/news';
    $out['menu']['icon'] = preg_match('/^[a-z0-9-]{2,40}$/', $out['menu']['icon']) ? $out['menu']['icon'] : 'fa-medal';
    if (trim($out['menu']['label']) === '') $out['menu']['label'] = 'نظام رتب الأعضاء';
    if (trim($out['menu']['short_label']) === '') $out['menu']['short_label'] = 'دليل الرتب';
    $out['menu']['icon_color'] = rmgValidColor($out['menu']['icon_color'], '#b45309');
    $out['menu']['icon_size'] = (int)rmgClamp($out['menu']['icon_size'], 12, 32, 19);
    $out['menu']['gap'] = (int)rmgClamp($out['menu']['gap'], 0, 32, 8);
    $out['menu']['background'] = in_array($out['menu']['background'], array('transparent','#f8fafc','#eff6ff','#fff7ed'), true) ? $out['menu']['background'] : 'transparent';
    $out['menu']['visible_ranks'] = rmgNormalizeRankList($menuIn['visible_ranks'] ?? ($out['menu']['visible_ranks'] ?? ''));
    $out['responsive']['mobile_breakpoint'] = (int)rmgClamp($out['responsive']['mobile_breakpoint'], 480, 800, 640);
    $out['responsive']['tablet_breakpoint'] = (int)rmgClamp($out['responsive']['tablet_breakpoint'], 800, 1400, 1024);
    $out['page']['font'] = 'Almarai';
    foreach (array('enabled','desktop','mobile','pin_top') as $key) {
        if (array_key_exists($key, $verificationMenuIn)) $out['verification_menu'][$key] = !empty($verificationMenuIn[$key]) ? 1 : 0;
    }
    $out['verification_menu']['position'] = in_array($out['verification_menu']['position'], array('start','end','before','after'), true) ? $out['verification_menu']['position'] : 'start';
    $vtarget = trim((string)$out['verification_menu']['target']);
    $out['verification_menu']['target'] = preg_match('/^(id|boom|menu):[A-Za-z0-9_\/-]{1,160}$|^custom:[a-f0-9]{8}$/', $vtarget) ? $vtarget : 'boom:panel/news';
    $out['verification_menu']['icon'] = preg_match('/^[a-z0-9-]{2,40}$/', $out['verification_menu']['icon']) ? $out['verification_menu']['icon'] : 'fa-certificate';
    $out['verification_menu']['icon_color'] = rmgValidColor($out['verification_menu']['icon_color'], '#0284ff');
    $out['verification_menu']['icon_size'] = (int)rmgClamp($out['verification_menu']['icon_size'], 12, 32, 19);
    $out['verification_menu']['gap'] = (int)rmgClamp($out['verification_menu']['gap'], 0, 32, 8);
    $out['verification_menu']['visible_ranks'] = rmgNormalizeRankList($verificationMenuIn['visible_ranks'] ?? ($out['verification_menu']['visible_ranks'] ?? ''));
    if (array_key_exists('enabled', $verificationPageIn)) $out['verification_page']['enabled'] = !empty($verificationPageIn['enabled']) ? 1 : 0;
    if (array_key_exists('animation_enabled', $verificationPageIn)) $out['verification_page']['animation_enabled'] = !empty($verificationPageIn['animation_enabled']) ? 1 : 0;
    foreach (array('blue','gold') as $themeKey) {
        $themeIn = isset($verificationPageIn[$themeKey]) && is_array($verificationPageIn[$themeKey]) ? $verificationPageIn[$themeKey] : array();
        foreach (array('primary','secondary','light','text','glow') as $colorKey) {
            $out['verification_page'][$themeKey][$colorKey] = rmgValidColor($out['verification_page'][$themeKey][$colorKey], $defaults['verification_page'][$themeKey][$colorKey]);
        }
        if (!in_array($out['verification_page'][$themeKey]['icon'], array('check','star','shield','crown'), true)) $out['verification_page'][$themeKey]['icon'] = 'check';
        $out['verification_page'][$themeKey]['icon_image'] = rmgVerificationAssetName($themeIn['icon_image'] ?? ($out['verification_page'][$themeKey]['icon_image'] ?? ''));
        $out['verification_page'][$themeKey]['allowed_ranks'] = rmgNormalizeRankList($themeIn['allowed_ranks'] ?? ($out['verification_page'][$themeKey]['allowed_ranks'] ?? ''));
        if (isset($themeIn['perks']) && is_array($themeIn['perks'])) {
            foreach ($out['verification_page'][$themeKey]['perks'] as $i => $perk) {
                if (!isset($themeIn['perks'][$i]) || !is_array($themeIn['perks'][$i])) continue;
                $out['verification_page'][$themeKey]['perks'][$i]['title'] = rmgCleanText($themeIn['perks'][$i]['title'] ?? $perk['title'], 120);
                $out['verification_page'][$themeKey]['perks'][$i]['desc'] = rmgCleanText($themeIn['perks'][$i]['desc'] ?? $perk['desc'], 240);
                $perkIcon = (string)($themeIn['perks'][$i]['icon'] ?? ($perk['icon'] ?? 'check'));
                $out['verification_page'][$themeKey]['perks'][$i]['icon'] = in_array($perkIcon, array('check','star','shield','crown','calendar','user'), true) ? $perkIcon : 'check';
                $out['verification_page'][$themeKey]['perks'][$i]['image'] = rmgVerificationAssetName($themeIn['perks'][$i]['image'] ?? ($perk['image'] ?? ''));
                $out['verification_page'][$themeKey]['perks'][$i]['icon_size'] = (int)rmgClamp($themeIn['perks'][$i]['icon_size'] ?? ($perk['icon_size'] ?? 14), 8, 40, 14);
            }
        }
    }
    if (isset($verificationPageIn['requirements']) && is_array($verificationPageIn['requirements'])) {
        foreach ($out['verification_page']['requirements'] as $i => $req) {
            if (!isset($verificationPageIn['requirements'][$i]) || !is_array($verificationPageIn['requirements'][$i])) continue;
            $out['verification_page']['requirements'][$i]['title'] = rmgCleanText($verificationPageIn['requirements'][$i]['title'] ?? $req['title'], 160);
            $out['verification_page']['requirements'][$i]['desc'] = rmgCleanText($verificationPageIn['requirements'][$i]['desc'] ?? $req['desc'], 260);
            $iconName = (string)($verificationPageIn['requirements'][$i]['icon'] ?? $req['icon']);
            $out['verification_page']['requirements'][$i]['icon'] = in_array($iconName, array('crown','calendar','star','shield','user'), true) ? $iconName : 'star';
            $out['verification_page']['requirements'][$i]['image'] = rmgVerificationAssetName($verificationPageIn['requirements'][$i]['image'] ?? ($req['image'] ?? ''));
            $out['verification_page']['requirements'][$i]['icon_size'] = (int)rmgClamp($verificationPageIn['requirements'][$i]['icon_size'] ?? ($req['icon_size'] ?? 24), 8, 80, 24);
        }
    }
    foreach (array('max_width','page_padding_x','page_padding_y','hero_padding','card_radius','section_radius','badge_icon_box','badge_icon_size','requirement_icon_size','transition_ms','title_size','subtitle_size','description_size','section_title_size','requirement_gap','requirement_padding','footer_padding','tab_font_size','perk_title_size','perk_desc_size','compare_padding','compare_gap') as $numKey) {
        $out['verification_page'][$numKey] = (int)rmgClamp($out['verification_page'][$numKey], 0, 1200, $defaults['verification_page'][$numKey]);
    }
    foreach (array('shimmer_seconds','float_seconds') as $numKey) $out['verification_page'][$numKey] = rmgClamp($out['verification_page'][$numKey], 0, 30, $defaults['verification_page'][$numKey]);
    $out['verification_page']['float_distance'] = (int)rmgClamp($out['verification_page']['float_distance'], 0, 40, 6);
    foreach (array('background','surface','text_color','muted') as $colorKey) $out['verification_page'][$colorKey] = rmgValidColor($out['verification_page'][$colorKey], $defaults['verification_page'][$colorKey]);
    $fontChoice = isset($verificationPageIn['font']) ? (string)$verificationPageIn['font'] : 'Almarai';
    $out['verification_page']['font'] = 'Almarai';
    $out['verification_page']['footer_icon_image'] = rmgVerificationAssetName($verificationPageIn['footer_icon_image'] ?? ($out['verification_page']['footer_icon_image'] ?? ''));
    $out['verification_page']['footer_icon_size'] = (int)rmgClamp($verificationPageIn['footer_icon_size'] ?? ($out['verification_page']['footer_icon_size'] ?? 20), 8, 48, 20);
    $out['verification_page']['allowed_ranks'] = rmgNormalizeRankList($verificationPageIn['allowed_ranks'] ?? ($out['verification_page']['allowed_ranks'] ?? ''));

    // Privacy suite: each side-menu destination and each page has its own ACL.
    $privacyMenusIn = isset($incoming['privacy_menus']) && is_array($incoming['privacy_menus']) ? $incoming['privacy_menus'] : array();
    $privacyIn = isset($incoming['privacy_module']) && is_array($incoming['privacy_module']) ? $incoming['privacy_module'] : array();
    foreach (array('privacy','contact','child','delete') as $menuKey) {
        $menuIn = isset($privacyMenusIn[$menuKey]) && is_array($privacyMenusIn[$menuKey]) ? $privacyMenusIn[$menuKey] : array();
        foreach (array('enabled','desktop','mobile','pin_top','topic_enabled') as $toggleKey) {
            if (array_key_exists($toggleKey, $menuIn)) $out['privacy_menus'][$menuKey][$toggleKey] = !empty($menuIn[$toggleKey]) ? 1 : 0;
        }
        $out['privacy_menus'][$menuKey]['topic_ranks'] = rmgNormalizeRankList($menuIn['topic_ranks'] ?? ($out['privacy_menus'][$menuKey]['topic_ranks'] ?? ''));
        $out['privacy_menus'][$menuKey]['position'] = in_array($out['privacy_menus'][$menuKey]['position'], array('start','end','before','after'), true) ? $out['privacy_menus'][$menuKey]['position'] : 'end';
        $menuTarget = trim((string)$out['privacy_menus'][$menuKey]['target']);
        $out['privacy_menus'][$menuKey]['target'] = preg_match('/^(id|boom|menu):[A-Za-z0-9_\/-]{1,160}$|^custom:[a-f0-9]{8}$/', $menuTarget) ? $menuTarget : 'boom:panel/news';
        $out['privacy_menus'][$menuKey]['icon'] = preg_match('/^[a-z0-9-]{2,40}$/', $out['privacy_menus'][$menuKey]['icon']) ? $out['privacy_menus'][$menuKey]['icon'] : 'fa-file-lines';
        $out['privacy_menus'][$menuKey]['icon_color'] = rmgValidColor($out['privacy_menus'][$menuKey]['icon_color'], '#6d28d9');
        $out['privacy_menus'][$menuKey]['icon_size'] = (int)rmgClamp($out['privacy_menus'][$menuKey]['icon_size'], 12, 32, 19);
        $out['privacy_menus'][$menuKey]['order'] = (int)rmgClamp($out['privacy_menus'][$menuKey]['order'], 1, 100, 3);
        foreach (array('visible_ranks','allowed_ranks') as $rankKey) $out['privacy_menus'][$menuKey][$rankKey] = rmgNormalizeRankList($menuIn[$rankKey] ?? ($out['privacy_menus'][$menuKey][$rankKey] ?? ''));
    }
    if (isset($privacyIn['show_update_date'])) $out['privacy_module']['show_update_date'] = !empty($privacyIn['show_update_date']) ? 1 : 0;
    if (isset($privacyIn['auto_english'])) $out['privacy_module']['auto_english'] = !empty($privacyIn['auto_english']) ? 1 : 0;
    $out['privacy_module']['default_language'] = in_array(($privacyIn['default_language'] ?? ($out['privacy_module']['default_language'] ?? 'ar')), array('ar','en'), true) ? ($privacyIn['default_language'] ?? $out['privacy_module']['default_language']) : 'ar';
    if (isset($privacyIn['enabled'])) $out['privacy_module']['enabled'] = !empty($privacyIn['enabled']) ? 1 : 0;
    $out['privacy_module']['last_updated'] = rmgCleanText($privacyIn['last_updated'] ?? $out['privacy_module']['last_updated'], 80);
    $out['privacy_module']['last_updated_en'] = rmgCleanText($privacyIn['last_updated_en'] ?? ($out['privacy_module']['last_updated_en'] ?? ''), 80);
    foreach (array('privacy','contact','child','delete') as $pageKey) {
        $pIn = isset($privacyIn['pages'][$pageKey]) && is_array($privacyIn['pages'][$pageKey]) ? $privacyIn['pages'][$pageKey] : array();
        if (array_key_exists('enabled', $pIn)) $out['privacy_module']['pages'][$pageKey]['enabled'] = !empty($pIn['enabled']) ? 1 : 0;
        $out['privacy_module']['pages'][$pageKey]['allowed_ranks'] = rmgNormalizeRankList($pIn['allowed_ranks'] ?? ($out['privacy_module']['pages'][$pageKey]['allowed_ranks'] ?? ''));
    }
    $designIn = isset($privacyIn['design']) && is_array($privacyIn['design']) ? $privacyIn['design'] : array();
    foreach (array('background','surface','text','muted','accent') as $colorKey) $out['privacy_module']['design'][$colorKey] = rmgValidColor($out['privacy_module']['design'][$colorKey], rmgPrivacyDefaultSettings()['privacy_module']['design'][$colorKey]);
    foreach (array('max_width'=>array(320,1200,740),'mobile_width'=>array(320,700,480),'radius'=>array(0,40,14),'icon_box'=>array(24,80,36),'page_padding'=>array(0,60,16),'section_gap'=>array(0,50,16),'body_size'=>array(10,24,13),'title_size'=>array(12,36,18),'heading_size'=>array(10,28,14),'line_height'=>array(1.2,2.4,1.6),'step_image_max_height'=>array(100,900,360),'animation_ms'=>array(0,1200,220)) as $k=>$bounds) $out['privacy_module']['design'][$k] = rmgClamp($out['privacy_module']['design'][$k], $bounds[0], $bounds[1], $bounds[2]);
    $out['privacy_module']['design']['animation_enabled'] = !empty($privacyIn['design']['animation_enabled']) ? 1 : 0;
    $out['privacy_module']['design']['font'] = 'Almarai';
    // Asset identifiers are validated, never interpreted as paths.
    foreach (array('privacy','contact','child','delete') as $pageKey) {
        $page =& $out['privacy_module']['pages'][$pageKey];
        $pageInput = isset($privacyIn['pages'][$pageKey]) && is_array($privacyIn['pages'][$pageKey]) ? $privacyIn['pages'][$pageKey] : array();
        if ($pageKey === 'privacy' && array_key_exists('rights_enabled',$pageInput)) $page['rights_enabled'] = !empty($pageInput['rights_enabled']) ? 1 : 0;
        if ($pageKey === 'privacy' && isset($page['rights_links']) && is_array($page['rights_links'])) {
            foreach ($page['rights_links'] as $rightIndex=>&$rightLink) {
                $rightInput = isset($pageInput['rights_links'][$rightIndex]) && is_array($pageInput['rights_links'][$rightIndex]) ? $pageInput['rights_links'][$rightIndex] : array();
                if (array_key_exists('enabled',$rightInput)) $rightLink['enabled'] = !empty($rightInput['enabled']) ? 1 : 0;
                $rightLink['order'] = (int)rmgClamp($rightInput['order'] ?? ($rightLink['order'] ?? ($rightIndex+1)), 1, 10000, $rightIndex+1);
                $rightLink['allowed_ranks'] = rmgNormalizeRankList($rightInput['allowed_ranks'] ?? ($rightLink['allowed_ranks'] ?? ''));
                $rightLink['route'] = in_array($rightLink['route'] ?? '', array('delete','child','contact'), true) ? $rightLink['route'] : 'contact';
                $rightLink['icon'] = preg_match('/^[A-Za-z][A-Za-z0-9]{1,24}$/', (string)($rightLink['icon'] ?? 'shield')) ? $rightLink['icon'] : 'shield';
                $rightLink['tone'] = in_array($rightLink['tone'] ?? '', array('sq-rose','sq-violet','sq-amber','sq-sky','sq-indigo','sq-teal','sq-emerald','sq-slate'), true) ? $rightLink['tone'] : 'sq-slate';
            }
            unset($rightLink);
        }
        foreach (array('sections','rules','steps') as $collectionKey) {
            if (!isset($page[$collectionKey]) || !is_array($page[$collectionKey])) continue;
            $incomingCollection = isset($pageInput[$collectionKey]) && is_array($pageInput[$collectionKey]) ? $pageInput[$collectionKey] : array();
            foreach ($page[$collectionKey] as $index=>&$entry) {
                $entryInput = isset($incomingCollection[$index]) && is_array($incomingCollection[$index]) ? $incomingCollection[$index] : array();
                if (array_key_exists('enabled',$entryInput)) $entry['enabled'] = !empty($entryInput['enabled']) ? 1 : 0;
                $entry['order'] = (int)rmgClamp($entryInput['order'] ?? ($entry['order'] ?? ($index+1)), 1, 10000, $index+1);
                $entry['allowed_ranks'] = rmgNormalizeRankList($entryInput['allowed_ranks'] ?? ($entry['allowed_ranks'] ?? ''));
                if ($collectionKey === 'sections' && isset($entry['items']) && is_array($entry['items'])) {
                    $incomingItems = isset($entryInput['items']) && is_array($entryInput['items']) ? $entryInput['items'] : array();
                    foreach ($entry['items'] as $itemIndex=>&$item) {
                        $itemInput = isset($incomingItems[$itemIndex]) && is_array($incomingItems[$itemIndex]) ? $incomingItems[$itemIndex] : array();
                        if (array_key_exists('enabled',$itemInput)) $item['enabled'] = !empty($itemInput['enabled']) ? 1 : 0;
                        $item['order'] = (int)rmgClamp($itemInput['order'] ?? ($item['order'] ?? ($itemIndex+1)), 1, 10000, $itemIndex+1);
                        $item['allowed_ranks'] = rmgNormalizeRankList($itemInput['allowed_ranks'] ?? ($item['allowed_ranks'] ?? ''));
                    }
                    unset($item);
                }
                if ($collectionKey === 'rules') {
                    $entry['image'] = rmgVerificationAssetName($entryInput['image'] ?? ($entry['image'] ?? ''));
                    $entry['image_ar'] = rmgVerificationAssetName($entryInput['image_ar'] ?? ($entry['image_ar'] ?? ''));
                    $entry['image_en'] = rmgVerificationAssetName($entryInput['image_en'] ?? ($entry['image_en'] ?? ''));
                }
                if ($collectionKey === 'steps') {
                    $entry['image_ar'] = rmgVerificationAssetName($entryInput['image_ar'] ?? ($entry['image_ar'] ?? ''));
                    $entry['image_en'] = rmgVerificationAssetName($entryInput['image_en'] ?? ($entry['image_en'] ?? ''));
                    $entry['image_fit'] = in_array($entryInput['image_fit'] ?? ($entry['image_fit'] ?? 'cover'), array('cover','contain'), true) ? ($entryInput['image_fit'] ?? $entry['image_fit']) : 'cover';
                }
            }
            unset($entry);
        }
        if (isset($page['sections']) && is_array($page['sections'])) foreach ($page['sections'] as &$section) {
            if (isset($section['items']) && is_array($section['items'])) foreach ($section['items'] as &$item) {
                $item['image'] = rmgVerificationAssetName($item['image'] ?? '');
                $item['image_ar'] = rmgVerificationAssetName($item['image_ar'] ?? '');
                $item['image_en'] = rmgVerificationAssetName($item['image_en'] ?? '');
            }
            unset($item);
        }
        unset($section);
        unset($page);
    }
    return $out;
}
}
if (!function_exists('rmgSanitizeSettingsNode')) {
function rmgSanitizeSettingsNode($defaults, $incoming) {
    $out = $defaults;
    foreach ($defaults as $key => $default) {
        if (!array_key_exists($key, $incoming)) continue;
        $v = $incoming[$key];
        if (is_array($default)) {
            if ($default === array()) {
                $out[$key] = is_array($v) ? $v : array();
            } elseif (rmgIsListArray($default)) {
                $out[$key] = array();
                if (is_array($v)) foreach ($v as $index => $entry) {
                    $template = array_key_exists($index, $default) ? $default[$index] : (isset($default[0]) ? $default[0] : array());
                    $out[$key][$index] = (is_array($template) && is_array($entry)) ? rmgSanitizeSettingsNode($template, $entry) : $template;
                }
            } else {
                $out[$key] = rmgSanitizeSettingsNode($default, is_array($v) ? $v : array());
            }
        } elseif (is_int($default) || is_float($default)) {
            $out[$key] = rmgClamp($v, 0, 2000, $default);
        } elseif (is_string($default) && preg_match('/^#[0-9a-fA-F]{6}$/', $default)) {
            $out[$key] = rmgValidColor($v, $default);
        } elseif (is_string($default)) {
            $out[$key] = rmgCleanText($v, 500);
        }
    }
    return $out;
}
}
if (!function_exists('rmgAudit')) {
function rmgAudit($action, $detail = '') {
    global $mysqli;
    $action = rmgCleanText($action, 80);
    $detail = rmgCleanText($detail, 500);
    $time = time();
    $stmt = $mysqli->prepare('INSERT INTO boom_rmg_audit (action_name, detail_text, created_at) VALUES (?, ?, ?)');
    if ($stmt) { $stmt->bind_param('ssi', $action, $detail, $time); $stmt->execute(); $stmt->close(); }
}
}
if (!function_exists('rmgDefaultCards')) {
function rmgDefaultCards() {
    $common = array(
        'shadowSoft'=>'rgba(2, 132, 199, 0.22)', 'headerTint'=>'rgba(224, 242, 254, 0.58)',
        'headerHover'=>'rgba(186, 230, 253, 0.65)', 'iconBg'=>'linear-gradient(145deg, #e0f2fe 0%, #bae6fd 100%)',
        'iconBorder'=>'#7dd3fc', 'iconShadow'=>'rgba(2, 132, 199, 0.34)', 'iconShadowStrong'=>'rgba(2, 132, 199, 0.46)',
        'iconColor'=>'#0369a1', 'badgeBg'=>'#e0f2fe', 'badgeText'=>'#0369a1', 'badgeBorder'=>'#7dd3fc',
        'badgeShadow'=>'rgba(2, 132, 199, 0.22)', 'chevronBg'=>'#f0f9ff', 'chevronBorder'=>'#bae6fd',
        'panelBgStart'=>'#f0f9ff', 'panelBgEnd'=>'#e0f2fe', 'panelBorder'=>'#7dd3fc',
        'panelShadow'=>'rgba(2, 132, 199, 0.25)', 'sectionBorder'=>'#bae6fd', 'sectionShadow'=>'rgba(2, 132, 199, 0.08)',
        'divider'=>'#bae6fd', 'itemBorder'=>'#e0f2fe', 'chipBorder'=>'#7dd3fc', 'chipShadow'=>'rgba(2, 132, 199, 0.14)'
    );
    $makePalette = function($accent,$light,$dark,$border,$shadow,$tint,$hover,$iconBg,$iconBorder,$iconShadow,$iconStrong,$iconColor,$badgeBg,$badgeText,$badgeBorder,$badgeShadow,$chevronBg,$chevronBorder,$panelStart,$panelEnd,$panelBorder,$panelShadow,$sectionBorder,$sectionShadow,$divider,$itemBorder,$chipBorder,$chipShadow) {
        return array('accent'=>$accent,'accentLight'=>$light,'accentDark'=>$dark,'border'=>$border,'shadowSoft'=>$shadow,
            'headerTint'=>$tint,'headerHover'=>$hover,'iconBg'=>$iconBg,'iconBorder'=>$iconBorder,'iconShadow'=>$iconShadow,
            'iconShadowStrong'=>$iconStrong,'iconColor'=>$iconColor,'badgeBg'=>$badgeBg,'badgeText'=>$badgeText,'badgeBorder'=>$badgeBorder,
            'badgeShadow'=>$badgeShadow,'chevronBg'=>$chevronBg,'chevronBorder'=>$chevronBorder,'panelBgStart'=>$panelStart,
            'panelBgEnd'=>$panelEnd,'panelBorder'=>$panelBorder,'panelShadow'=>$panelShadow,'sectionBorder'=>$sectionBorder,
            'sectionShadow'=>$sectionShadow,'divider'=>$divider,'itemBorder'=>$itemBorder,'chipBorder'=>$chipBorder,'chipShadow'=>$chipShadow);
    };
    return array(
        array('slug'=>'momayaz','name'=>'مميز','badge'=>'شارة التميز','category'=>'distinction','color'=>'#0284c7','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2.5L14.6 9.4L21.5 12L14.6 14.6L12 21.5L9.4 14.6L2.5 12L9.4 9.4L12 2.5Z" fill="#0284c7" stroke="#0369a1" stroke-width="1.3" stroke-linejoin="round"/><path d="M18.5 3.5L19.4 5.8L21.7 6.7L19.4 7.6L18.5 9.9L17.6 7.6L15.3 6.7L17.6 5.8L18.5 3.5Z" fill="#0369a1"/><circle cx="6.2" cy="18.2" r="1.6" fill="#0369a1"/></svg>',
            'description'=>'بداية الحضور الملحوظ والمشاركة الإيجابية في المجتمع؛ تُمنح للأعضاء الذين يثبتون تفاعلاً منظماً وأسلوباً راقياً يثري الحوار اليومي.',
            'requirements'=>array('الالتزام التام بقوانين المجتمع وآداب الحوار في جميع الغرف.','تقديم مشاركات واضحة ومفيدة واستمرارية ملحوظة في التفاعل.'),
            'perks'=>array('شارة التميز الزرقاء الواضحة','أولوية في إبراز التفاعل اليومي','حضور أنيق في قائمة الأعضاء'),
            'palette'=>$makePalette('#0284c7','#38bdf8','#0369a1','#bae6fd','rgba(2, 132, 199, 0.22)','rgba(224, 242, 254, 0.58)','rgba(186, 230, 253, 0.65)','linear-gradient(145deg, #e0f2fe 0%, #bae6fd 100%)','#7dd3fc','rgba(2, 132, 199, 0.34)','rgba(2, 132, 199, 0.46)','#0369a1','#e0f2fe','#0369a1','#7dd3fc','rgba(2, 132, 199, 0.22)','#f0f9ff','#bae6fd','#f0f9ff','#e0f2fe','#7dd3fc','rgba(2, 132, 199, 0.25)','#bae6fd','rgba(2, 132, 199, 0.08)','#bae6fd','#e0f2fe','#7dd3fc','rgba(2, 132, 199, 0.14)'),
            'order'=>1),
        array('slug'=>'momayaz-bijadara','name'=>'مميز بجدارة','badge'=>'تميز مستحق','category'=>'distinction','color'=>'#0d9488','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="9.5" r="5.5" fill="#0d9488" stroke="#0f766e" stroke-width="1.4"/><path d="M12 6.6L12.9 8.5L15 8.8L13.5 10.2L13.8 12.3L12 11.3L10.2 12.3L10.5 10.2L9 8.8L11.1 8.5L12 6.6Z" fill="#ffffff"/><path d="M9 14.5L7.5 21L12 18.8L16.5 21L15 14.5" fill="#14b8a6" stroke="#0f766e" stroke-width="1.3" stroke-linejoin="round"/></svg>',
            'description'=>'تقدير متقدم للأعضاء الذين يتجاوزون التفاعل العادي ليصبحوا مرجعاً إيجابياً وداعماً للهدوء والانضباط والروح التعاونية.',
            'requirements'=>array('قضاء فترة مستقرة في رتبة مميز مع سجل خالٍ من المخالفات.','المساهمة الفعّالة في تهدئة النقاشات ومساعدة الأعضاء الجدد.'),
            'perks'=>array('وسام جدارة بارز ومميز','أولوية في الترشيحات المجتمعية','إطار تعريفي خاص بالرتبة'),
            'palette'=>$makePalette('#0d9488','#2dd4bf','#0f766e','#99f6e4','rgba(13, 148, 136, 0.2)','rgba(204, 251, 241, 0.5)','rgba(153, 246, 228, 0.6)','linear-gradient(145deg, #f0fdfa 0%, #ccfbf1 100%)','#5eead4','rgba(13, 148, 136, 0.3)','rgba(13, 148, 136, 0.42)','#0f766e','#ccfbf1','#0f766e','#5eead4','rgba(13, 148, 136, 0.2)','#f0fdfa','#99f6e4','#f0fdfa','#ccfbf1','#5eead4','rgba(13, 148, 136, 0.22)','#99f6e4','rgba(13, 148, 136, 0.08)','#99f6e4','#ccfbf1','#5eead4','rgba(13, 148, 136, 0.14)'),
            'order'=>2),
        array('slug'=>'nujoom-alchat','name'=>'نجوم الشات','badge'=>'نجم متألق','category'=>'distinction','color'=>'#d97706','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2.8L14.85 8.58L21.2 9.5L16.6 13.98L17.69 20.3L12 17.32L6.31 20.3L7.4 13.98L2.8 9.5L9.15 8.58L12 2.8Z" fill="#f59e0b" stroke="#b45309" stroke-width="1.4" stroke-linejoin="round"/></svg>',
            'description'=>'رتبة تسلط الضوء على الوجوه الأكثر تألقاً وحضوراً جذاباً في المحادثات، ممن يضفون حيوية متوازنة وطاقة إيجابية مستمرة.',
            'requirements'=>array('حضور نشط ومنتظم في أوقات الذروة والفعاليات الحوارية.','الحفاظ على مستوى رفيع من اللباقة والتأثير الإيجابي.'),
            'perks'=>array('أيقونة النجمة الذهبية اللامعة','ظهور متقدم بين أبرز المتفاعلين','امتيازات تفاعلية إضافية داخل الغرف'),
            'palette'=>$makePalette('#d97706','#fbbf24','#b45309','#fde68a','rgba(217, 119, 6, 0.22)','rgba(254, 243, 199, 0.55)','rgba(253, 230, 138, 0.65)','linear-gradient(145deg, #fffbeb 0%, #fef3c7 100%)','#fcd34d','rgba(217, 119, 6, 0.32)','rgba(217, 119, 6, 0.44)','#b45309','#fef3c7','#b45309','#fcd34d','rgba(217, 119, 6, 0.22)','#fffbeb','#fde68a','#fffbeb','#fef3c7','#fcd34d','rgba(217, 119, 6, 0.24)','#fde68a','rgba(217, 119, 6, 0.08)','#fde68a','#fef3c7','#fcd34d','rgba(217, 119, 6, 0.14)'),
            'order'=>3),
        array('slug'=>'nukhbat-alchat','name'=>'نخبة الشات','badge'=>'صفوة المجتمع','category'=>'distinction','color'=>'#7c3aed','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3.5 18L5.5 7.5L10 11.5L12 6L14 11.5L18.5 7.5L20.5 18H3.5Z" fill="#7c3aed" stroke="#5b21b6" stroke-width="1.4" stroke-linejoin="round"/><rect x="3.5" y="18" width="17" height="2.4" rx="1.2" fill="#5b21b6"/></svg>',
            'description'=>'تجمع الصفوة من الأعضاء أصحاب الحنكة والحضور الوازن الذين يرتقون بجودة المحتوى والحوار ويصنعون نموذجاً يُحتذى به.',
            'requirements'=>array('خبرة واضحة ومستمرة في المجتمع مع سجل انضباط مثالي.','إثراء الحوارات بأفكار ناضجة ومواقف متزنة وموثوقة.'),
            'perks'=>array('لقب صفوة المجتمع البنفسجي الفاخر','أولوية في الاستشارات والمبادرات النوعية','تميّز بصري راقٍ في مختلف القوائم'),
            'palette'=>$makePalette('#7c3aed','#a78bfa','#6d28d9','#ddd6fe','rgba(124, 58, 237, 0.22)','rgba(237, 233, 254, 0.55)','rgba(221, 214, 254, 0.65)','linear-gradient(145deg, #f5f3ff 0%, #ede9fe 100%)','#c4b5fd','rgba(124, 58, 237, 0.32)','rgba(124, 58, 237, 0.44)','#6d28d9','#ede9fe','#6d28d9','#c4b5fd','rgba(124, 58, 237, 0.22)','#f5f3ff','#ddd6fe','#f5f3ff','#ede9fe','#c4b5fd','rgba(124, 58, 237, 0.24)','#ddd6fe','rgba(124, 58, 237, 0.08)','#ddd6fe','#ede9fe','#c4b5fd','rgba(124, 58, 237, 0.14)'),
            'order'=>4),
        array('slug'=>'asateer-alchat','name'=>'أساطير الشات','badge'=>'رتبة شرفية','category'=>'distinction','color'=>'#e11d48','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6.5 4.5H17.5L21.5 9.8L12 20.5L2.5 9.8L6.5 4.5Z" fill="#e11d48" stroke="#9f1239" stroke-width="1.4" stroke-linejoin="round"/><path d="M2.5 9.8H21.5M9.2 4.5L7.5 9.8L12 20.5L16.5 9.8L14.8 4.5" stroke="#ffe4e6" stroke-width="1.2" stroke-linejoin="round"/></svg>',
            'description'=>'رتبة شرفية رفيعة تُمنح للرموز البارزة التي تركت بصمة خالدة وأثراً عميقاً في مسيرة المجتمع وترابط أعضائه عبر الزمن.',
            'requirements'=>array('مسيرة طويلة ومشهودة بالعطاء والوفاء لمجتمع المنصة.','تقدير إداري ومجتمعي واسع للدور الاستثنائي الذي قدمه العضو.'),
            'perks'=>array('مكانة شرفية مرموقة وحضور لافت','تقدير خاص في المناسبات الكبرى للمجتمع','بطاقة تعريفية بلمسة قرمزية فخمة'),
            'palette'=>$makePalette('#e11d48','#fb7185','#be123c','#fecdd3','rgba(225, 29, 72, 0.22)','rgba(255, 228, 230, 0.55)','rgba(254, 205, 211, 0.65)','linear-gradient(145deg, #fff1f2 0%, #ffe4e6 100%)','#fda4af','rgba(225, 29, 72, 0.32)','rgba(225, 29, 72, 0.44)','#be123c','#ffe4e6','#be123c','#fda4af','rgba(225, 29, 72, 0.22)','#fff1f2','#fecdd3','#fff1f2','#ffe4e6','#fda4af','rgba(225, 29, 72, 0.24)','#fecdd3','rgba(225, 29, 72, 0.08)','#fecdd3','#ffe4e6','#fda4af','rgba(225, 29, 72, 0.14)'),
            'order'=>5),
        array('slug'=>'uzama-alchat','name'=>'عظماء الشات','badge'=>'كبار الحضور','category'=>'distinction','color'=>'#b45309','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2.5L14.4 7.6L20 8.4L16 12.3L16.9 17.9L12 15.3L7.1 17.9L8 12.3L4 8.4L9.6 7.6L12 2.5Z" fill="#d97706" stroke="#78350f" stroke-width="1.3" stroke-linejoin="round"/><path d="M7 20.5H17" stroke="#78350f" stroke-width="2" stroke-linecap="round"/></svg>',
            'description'=>'قمة التقدير الشرفي لكبار الحضور الذين يجمعون بين الرزانة، عمق التجربة، والحفاظ الدائم على هيبة المجتمع ووقاره.',
            'requirements'=>array('ثبات استثنائي على القيم والمبادئ الأساسية للمجتمع.','دور مؤثر في دعم الاستقرار ونشر الوعي الإيجابي بين الأعضاء.'),
            'perks'=>array('لقب كبار الحضور بوزن رفيع','حضور بارز وحماية أدبية عالية','أولوية خاصة في التواصل مع الإدارة'),
            'palette'=>$makePalette('#b45309','#f59e0b','#92400e','#fed7aa','rgba(180, 83, 9, 0.22)','rgba(255, 237, 213, 0.58)','rgba(254, 215, 170, 0.68)','linear-gradient(145deg, #fff7ed 0%, #ffedd5 100%)','#fdba74','rgba(180, 83, 9, 0.34)','rgba(180, 83, 9, 0.46)','#92400e','#ffedd5','#92400e','#fdba74','rgba(180, 83, 9, 0.22)','#fff7ed','#fed7aa','#fff7ed','#ffedd5','#fdba74','rgba(180, 83, 9, 0.25)','#fed7aa','rgba(180, 83, 9, 0.08)','#fed7aa','#ffedd5','#fdba74','rgba(180, 83, 9, 0.14)'),
            'order'=>6),
        array('slug'=>'mushrif-ghurfa','name'=>'مشرف غرفة','badge'=>'مشرف فرعي','category'=>'administration','color'=>'#0891b2','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3L4.5 6.4V11.8C4.5 16.6 7.7 20.9 12 22C16.3 20.9 19.5 16.6 19.5 11.8V6.4L12 3Z" fill="#06b6d4" stroke="#0e7490" stroke-width="1.4" stroke-linejoin="round"/><path d="M9.2 12.2L11.2 14.2L15.2 10.2" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'description'=>'يتولى متابعة سير الحوار داخل الغرفة المحددة، وتطبيق القواعد بهدوء وإنصاف، وتوجيه الأعضاء نحو التفاعل البنّاء.',
            'requirements'=>array('فهم دقيق لقوانين الغرفة والقدرة على تطبيقها بحكمة وحياد.','تواجد مناسب وسرعة استجابة للتنبيهات والملاحظات اليومية.'),
            'perks'=>array('صلاحيات متابعة وتنظيم داخل الغرفة','شارة إشراف فرعي واضحة للأعضاء','تنسيق مباشر مع مدير الغرفة'),
            'palette'=>$makePalette('#0891b2','#22d3ee','#0e7490','#a5f3fc','rgba(8, 145, 178, 0.22)','rgba(207, 250, 254, 0.55)','rgba(165, 243, 252, 0.65)','linear-gradient(145deg, #ecfeff 0%, #cffafe 100%)','#67e8f9','rgba(8, 145, 178, 0.32)','rgba(8, 145, 178, 0.44)','#0e7490','#cffafe','#0e7490','#67e8f9','rgba(8, 145, 178, 0.22)','#ecfeff','#a5f3fc','#ecfeff','#cffafe','#67e8f9','rgba(8, 145, 178, 0.24)','#a5f3fc','rgba(8, 145, 178, 0.08)','#a5f3fc','#cffafe','#67e8f9','rgba(8, 145, 178, 0.14)'),
            'order'=>7),
        array('slug'=>'mudeer-ghurfa','name'=>'مدير غرفة','badge'=>'إدارة غرفة','category'=>'administration','color'=>'#ea580c','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2.8L4.8 6.2V11.6C4.8 16.3 7.9 20.5 12 21.6C16.1 20.5 19.2 16.3 19.2 11.6V6.2L12 2.8Z" fill="#f97316" stroke="#c2410c" stroke-width="1.4" stroke-linejoin="round"/><path d="M12 8.2L13.1 10.5L15.6 10.9L13.8 12.6L14.2 15.1L12 13.9L9.8 15.1L10.2 12.6L8.4 10.9L10.9 10.5L12 8.2Z" fill="#ffffff"/></svg>',
            'description'=>'يقود التشغيل اليومي للغرفة وينسق عمل المشرفين فيها، ويحرص على جودة الأجواء العامة وتحقيق أهداف الغرفة وموضوعاتها.',
            'requirements'=>array('خبرة إشرافية مثبتة وقدرة عالية على إدارة المواقف والحوارات.','التزام إداري مستمر وتنسيق منظم مع مالك الغرفة والإشراف.'),
            'perks'=>array('إدارة تشغيلية متكاملة لشؤون الغرفة','تنسيق فرق الإشراف وتنظيم الأنشطة','لقب إدارة غرفة بوضوح وثبات'),
            'palette'=>$makePalette('#ea580c','#fb923c','#c2410c','#fed7aa','rgba(234, 88, 12, 0.22)','rgba(255, 237, 213, 0.55)','rgba(254, 215, 170, 0.65)','linear-gradient(145deg, #fff7ed 0%, #ffedd5 100%)','#fdba74','rgba(234, 88, 12, 0.32)','rgba(234, 88, 12, 0.44)','#c2410c','#ffedd5','#c2410c','#fdba74','rgba(234, 88, 12, 0.22)','#fff7ed','#fed7aa','#fff7ed','#ffedd5','#fdba74','rgba(234, 88, 12, 0.24)','#fed7aa','rgba(234, 88, 12, 0.08)','#fed7aa','#ffedd5','#fdba74','rgba(234, 88, 12, 0.14)'),
            'order'=>8),
        array('slug'=>'malik-ghurfa','name'=>'مالك غرفة','badge'=>'إدارة الغرفة','category'=>'administration','color'=>'#dc2626','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2.8L4.8 6.2V11.6C4.8 16.3 7.9 20.5 12 21.6C16.1 20.5 19.2 16.3 19.2 11.6V6.2L12 2.8Z" fill="#ef4444" stroke="#991b1b" stroke-width="1.4" stroke-linejoin="round"/><path d="M7.5 14L8.5 9.5L11 11.5L12 8.8L13 11.5L15.5 9.5L16.5 14H7.5Z" fill="#ffffff"/></svg>',
            'description'=>'المرجع الأساسي للغرفة وصاحب الرؤية العامة لهويتها وضوابطها، ويتولى الإشراف على هيكلها الإداري بما يتوافق مع أنظمة المنصة.',
            'requirements'=>array('تحمل المسؤولية الكاملة عن هوية الغرفة والتزامها بالسياسات العامة.','القدرة على بناء فريق إداري متعاون وضمان استقرار الغرفة.'),
            'perks'=>array('مرجعية إدارية كاملة داخل الغرفة','تحديد الطابع والضوابط الخاصة بالغرفة','شارة إدارة الغرفة باللون القرمزي الواضح'),
            'palette'=>$makePalette('#dc2626','#f87171','#b91c1c','#fecaca','rgba(220, 38, 38, 0.22)','rgba(254, 226, 226, 0.55)','rgba(254, 202, 202, 0.65)','linear-gradient(145deg, #fef2f2 0%, #fee2e2 100%)','#fca5a5','rgba(220, 38, 38, 0.32)','rgba(220, 38, 38, 0.44)','#b91c1c','#fee2e2','#b91c1c','#fca5a5','rgba(220, 38, 38, 0.22)','#fef2f2','#fecaca','#fef2f2','#fee2e2','#fca5a5','rgba(220, 38, 38, 0.24)','#fecaca','rgba(220, 38, 38, 0.08)','#fecaca','#fee2e2','#fca5a5','rgba(220, 38, 38, 0.14)'),
            'order'=>9),
        array('slug'=>'mushrif-aam','name'=>'مشرف عام','badge'=>'إشراف عام','category'=>'administration','color'=>'#4f46e5','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2.6L4.5 6V11.8C4.5 16.7 7.7 21 12 22.2C16.3 21 19.5 16.7 19.5 11.8V6L12 2.6Z" fill="#4f46e5" stroke="#3730a3" stroke-width="1.4" stroke-linejoin="round"/><circle cx="12" cy="12" r="3.4" fill="#ffffff"/><path d="M12 6.8V8.2M12 15.8V17.2M6.8 12H8.2M15.8 12H17.2" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round"/></svg>',
            'description'=>'يتابع الأداء الإشرافي عبر مختلف الغرف، ويضمن توحيد معايير التعامل والعدالة، ويمثل حلقة وصل فاعلة بين الغرف والإدارة العليا.',
            'requirements'=>array('كفاءة إدارية عالية ونزاهة تامة في معالجة القضايا والملاحظات.','قدرة متقدمة على متابعة الغرف وتوجيه المشرفين والمديرين بوضوح.'),
            'perks'=>array('متابعة إشرافية شاملة لعدة غرف','دور محوري في فض النزاعات وتوحيد المعايير','لقب إشراف عام بوضوح وموثوقية عالية'),
            'palette'=>$makePalette('#4f46e5','#818cf8','#4338ca','#c7d2fe','rgba(79, 70, 229, 0.22)','rgba(224, 231, 255, 0.55)','rgba(199, 210, 254, 0.65)','linear-gradient(145deg, #eef2ff 0%, #e0e7ff 100%)','#a5b4fc','rgba(79, 70, 229, 0.34)','rgba(79, 70, 229, 0.46)','#4338ca','#e0e7ff','#4338ca','#a5b4fc','rgba(79, 70, 229, 0.22)','#eef2ff','#c7d2fe','#eef2ff','#e0e7ff','#a5b4fc','rgba(79, 70, 229, 0.25)','#c7d2fe','rgba(79, 70, 229, 0.08)','#c7d2fe','#e0e7ff','#a5b4fc','rgba(79, 70, 229, 0.14)'),
            'order'=>10),
        array('slug'=>'idara-ulya','name'=>'إدارة عليا','badge'=>'أعلى سلطة','category'=>'administration','color'=>'#b91c1c','icon'=>'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 17.5L5.2 7.2L10 11.4L12 5.2L14 11.4L18.8 7.2L21 17.5H3Z" fill="#eab308" stroke="#991b1b" stroke-width="1.4" stroke-linejoin="round"/><circle cx="12" cy="4.2" r="1.5" fill="#991b1b"/><rect x="3" y="17.5" width="18" height="2.6" rx="1.3" fill="#991b1b"/></svg>',
            'description'=>'القيادة العليا للمجتمع والمسؤولة عن رسم السياسات العامة، اعتماد الرتب والقرارات الكبرى، وحماية استقرار المنصة واستدامتها.',
            'requirements'=>array('تعيين مباشر وفق الرؤية الاستراتيجية والقيادية للمجتمع.','الالتزام التام بالمسؤولية العليا والحكمة في اتخاذ القرارات.'),
            'perks'=>array('أعلى سلطة تنظيمية وقرارية في المجتمع','اعتماد السياسات والرتب والقرارات النهائية','لقب أعلى سلطة بهوية قيادية بارزة'),
            'palette'=>$makePalette('#b91c1c','#eab308','#7f1d1d','#fde047','rgba(185, 28, 28, 0.24)','rgba(254, 249, 195, 0.58)','rgba(254, 240, 138, 0.68)','linear-gradient(145deg, #fefce8 0%, #fef08a 100%)','#facc15','rgba(185, 28, 28, 0.35)','rgba(185, 28, 28, 0.48)','#7f1d1d','#fef08a','#7f1d1d','#eab308','rgba(185, 28, 28, 0.24)','#fefce8','#fde047','#fefce8','#fef08a','#eab308','rgba(185, 28, 28, 0.26)','#fde047','rgba(185, 28, 28, 0.09)','#facc15','#fef9c3','#eab308','rgba(185, 28, 28, 0.16)'),
            'order'=>11)
    );
}}

if (!function_exists('rmgApplyBundledRankIcons')) {
function rmgApplyBundledRankIcons() {
    global $mysqli;
    static $checked = false;
    if ($checked) return;
    $checked = true;
    $marker = $mysqli->query("SELECT audit_id FROM boom_rmg_audit WHERE action_name = 'تحديث أيقونات البطاقات' AND detail_text = 'member-rank-icons-v1' LIMIT 1");
    if ($marker && $marker->num_rows) {
        // Older packages shipped standalone SVGs in the public tree. Remove those leftovers
        // after the successful one-time database import; their SVG markup is already stored in the cards.
        foreach (glob(dirname(__DIR__) . '/files/rank-icons/*.svg') ?: array() as $legacyAsset) @unlink($legacyAsset);
        return;
    }
    $assetFile = __DIR__ . '/rank_icons.php';
    if (!is_file($assetFile)) return;
    $bundled = require $assetFile;
    if (!is_array($bundled) || count($bundled) !== 11) return;
    $defaults = array();
    foreach (rmgDefaultCards() as $defaultCard) $defaults[$defaultCard['slug']] = $defaultCard;
    $prepared = array();
    // Validate every asset before updating any row, so a partial/invalid bundle is never applied.
    foreach ($bundled as $slug => $asset) {
        if (!isset($defaults[$slug]) || !is_array($asset) || !isset($asset['name']) || (!isset($asset['svg_b64']) && !isset($asset['file']))) return;
        if ((string)$defaults[$slug]['name'] !== (string)$asset['name']) return;
        if (isset($asset['svg_b64'])) {
            $sourceSvg = base64_decode((string)$asset['svg_b64'], true);
            if ($sourceSvg === false) return;
        } else {
            // Backward-compatible migration path for older bundles that stored SVG files separately.
            $iconPath = dirname(__DIR__) . '/files/rank-icons/' . basename((string)$asset['file']);
            if (!is_file($iconPath) || !is_readable($iconPath)) return;
            $sourceSvg = file_get_contents($iconPath);
            if ($sourceSvg === false) return;
        }
        $safeSvg = rmgSanitizeSvg($sourceSvg);
        if ($safeSvg === '') return;
        $prepared[$slug] = array('name'=>$asset['name'], 'old'=>$defaults[$slug]['icon'], 'svg'=>$safeSvg);
    }
    if (count($prepared) !== count($defaults)) return;
    $stmt = $mysqli->prepare("UPDATE boom_rmg_cards SET icon_type='svg', icon_value=? WHERE slug=? AND name=? AND icon_type='svg' AND icon_value=? LIMIT 1");
    if (!$stmt) return;
    $changed = array();
    foreach ($prepared as $slug => $asset) {
        $svg = $asset['svg']; $name = $asset['name']; $old = $asset['old'];
        $stmt->bind_param('ssss', $svg, $slug, $name, $old);
        if (!$stmt->execute()) { $stmt->close(); return; }
        if ($stmt->affected_rows > 0) $changed[$slug] = $asset;
    }
    $stmt->close();
    // Patch only the published icon fields; do not publish unrelated drafts or change colors/order/settings.
    if (count($changed)) {
        $settingsRow = rmgSettingsRow();
        $published = isset($settingsRow['published_json']) ? json_decode($settingsRow['published_json'], true) : null;
        $publishedChanged = false;
        if (is_array($published) && isset($published['cards']) && is_array($published['cards'])) {
            foreach ($published['cards'] as &$card) {
                $slug = isset($card['slug']) ? (string)$card['slug'] : '';
                if (!isset($changed[$slug])) continue;
                $asset = $changed[$slug];
                if (isset($card['name'], $card['icon_type'], $card['icon_value'])
                    && (string)$card['name'] === (string)$asset['name']
                    && (string)$card['icon_type'] === 'svg'
                    && (string)$card['icon_value'] === (string)$asset['old']) {
                    $card['icon_type'] = 'svg';
                    $card['icon_value'] = $asset['svg'];
                    $publishedChanged = true;
                }
            }
            unset($card);
        }
        if ($publishedChanged) {
            $publishedJson = rmgJson($published);
            $now = time();
            $save = $mysqli->prepare('UPDATE boom_rmg_settings SET published_json = ?, updated_at = ? WHERE id = 1');
            if (!$save) return;
            $save->bind_param('si', $publishedJson, $now);
            if (!$save->execute()) { $save->close(); return; }
            $save->close();
        }
    }
    rmgAudit('تحديث أيقونات البطاقات', 'member-rank-icons-v1');
    foreach (glob(dirname(__DIR__) . '/files/rank-icons/*.svg') ?: array() as $legacyAsset) @unlink($legacyAsset);
}
}

if (!function_exists('rmgEnsureCardSchema')) {
function rmgEnsureCardSchema() {
    global $mysqli;
    // Upgrade only the add-on's former private catalogue table; never inspect or alter CodyChat role tables.
    $hasCards = false; $hasLegacy = false;
    $res = $mysqli->query("SHOW TABLES LIKE 'boom_rmg_cards'"); if ($res && $res->num_rows) $hasCards = true;
    $res = $mysqli->query("SHOW TABLES LIKE 'boom_rmg_ranks'"); if ($res && $res->num_rows) $hasLegacy = true;
    if (!$hasCards && $hasLegacy) {
        if (!$mysqli->query('RENAME TABLE boom_rmg_ranks TO boom_rmg_cards')) return false;
        $mysqli->query('ALTER TABLE boom_rmg_cards CHANGE rank_id card_id INT UNSIGNED NOT NULL AUTO_INCREMENT');
    } elseif ($hasCards && $hasLegacy) {
        // If a partial deployment left both add-on-owned tables, migrate only missing cards then drop the old table.
        $mysqli->query('INSERT IGNORE INTO boom_rmg_cards (card_id,slug,name,badge,category_id,description,icon_type,icon_value,primary_color,palette_auto,palette_json,is_visible,sort_order,requirements_json,perks_json,design_json,updated_at) SELECT rank_id,slug,name,badge,category_id,description,icon_type,icon_value,primary_color,palette_auto,palette_json,is_visible,sort_order,requirements_json,perks_json,design_json,updated_at FROM boom_rmg_ranks');
        $mysqli->query('DROP TABLE boom_rmg_ranks');
    }
    return true;
}
}

if (!function_exists('rmgEnsureSeeded')) {
function rmgEnsureSeeded() {
    global $mysqli;
    if (!rmgEnsureCardSchema()) return;
    $defaults = rmgDefaultSettings();
    $json = rmgJson($defaults);
    $stmt = $mysqli->prepare('INSERT IGNORE INTO boom_rmg_settings (id, settings_json, published_json, updated_at, published_at, seeded_at) VALUES (1, ?, NULL, ?, 0, 0)');
    if ($stmt) { $now = time(); $stmt->bind_param('si', $json, $now); $stmt->execute(); $stmt->close(); }

    $settingsRow = rmgSettingsRow();
    if (!empty($settingsRow['seeded_at'])) {
        rmgApplyBundledRankIcons();
        rmgMigrateReferencedIconAssets();
        return;
    }

    $categoryIds = array();
    $categories = array(
        array('slug'=>'distinction','name'=>'التميز والنجوم','icon'=>'fa-star','color'=>'#d97706','sort'=>1),
        array('slug'=>'administration','name'=>'الإدارة والإشراف','icon'=>'fa-shield-alt','color'=>'#0891b2','sort'=>2)
    );
    foreach ($categories as $cat) {
        $stmt = $mysqli->prepare('INSERT IGNORE INTO boom_rmg_categories (slug, name, icon, color, is_visible, sort_order) VALUES (?, ?, ?, ?, 1, ?)');
        if ($stmt) {
            $stmt->bind_param('ssssi', $cat['slug'], $cat['name'], $cat['icon'], $cat['color'], $cat['sort']);
            $stmt->execute();
            $stmt->close();
        }
        $lookup = $mysqli->prepare('SELECT category_id FROM boom_rmg_categories WHERE slug = ? LIMIT 1');
        if ($lookup) { $lookup->bind_param('s', $cat['slug']); $lookup->execute(); $lookup->bind_result($foundCategoryId); if ($lookup->fetch()) $categoryIds[$cat['slug']] = (int)$foundCategoryId; $lookup->close(); }
    }
    foreach (rmgDefaultCards() as $rank) {
        $categoryId = isset($categoryIds[$rank['category']]) ? $categoryIds[$rank['category']] : 0;
        $requirements = rmgJson($rank['requirements']);
        $perks = rmgJson($rank['perks']);
        $palette = rmgJson($rank['palette']);
        $now = time();
        $iconType = 'svg';
        $paletteAuto = 0;
        $visible = 1;
        $design = '{}';
        $stmt = $mysqli->prepare('INSERT IGNORE INTO boom_rmg_cards (slug, name, badge, category_id, description, icon_type, icon_value, primary_color, palette_auto, palette_json, is_visible, sort_order, requirements_json, perks_json, design_json, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('sssissssisiisssi', $rank['slug'], $rank['name'], $rank['badge'], $categoryId, $rank['description'], $iconType, $rank['icon'], $rank['color'], $paletteAuto, $palette, $visible, $rank['order'], $requirements, $perks, $design, $now);
            $stmt->execute();
            $stmt->close();
        }
    }
    $seededAt = time();
    $marker = $mysqli->prepare('UPDATE boom_rmg_settings SET seeded_at = ? WHERE id = 1');
    if ($marker) { $marker->bind_param('i', $seededAt); $marker->execute(); $marker->close(); }
    rmgPublishSnapshot(false);
    rmgApplyBundledRankIcons();
    rmgMigrateReferencedIconAssets();
}
}

if (!function_exists('rmgGetDraftSnapshot')) {
function rmgGetDraftSnapshot() {
    global $mysqli;
    $settings = rmgGetSettings();
    $categories = array();
    $res = $mysqli->query('SELECT * FROM boom_rmg_categories ORDER BY sort_order ASC, category_id ASC');
    if ($res) while ($row = $res->fetch_assoc()) $categories[] = $row;
    $ranks = array();
    $res = $mysqli->query('SELECT * FROM boom_rmg_cards ORDER BY sort_order ASC, card_id ASC');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $row['requirements'] = json_decode($row['requirements_json'], true);
            $row['perks'] = json_decode($row['perks_json'], true);
            $row['palette'] = json_decode($row['palette_json'], true);
            $row['design'] = json_decode($row['design_json'], true);
            if (!is_array($row['requirements'])) $row['requirements'] = array();
            if (!is_array($row['perks'])) $row['perks'] = array();
            if (!is_array($row['palette'])) $row['palette'] = array();
            if (!is_array($row['design'])) $row['design'] = array();
            $ranks[] = $row;
        }
    }
    return array('settings'=>$settings, 'categories'=>$categories, 'cards'=>$ranks);
}
}
if (!function_exists('rmgGetPublishedSnapshot')) {
function rmgGetPublishedSnapshot() {
    $row = rmgSettingsRow();
    $snapshot = isset($row['published_json']) ? json_decode($row['published_json'], true) : null;
    if (!is_array($snapshot) || !isset($snapshot['cards'])) {
        rmgEnsureSeeded();
        $row = rmgSettingsRow();
        $snapshot = isset($row['published_json']) ? json_decode($row['published_json'], true) : null;
    }
    if (!is_array($snapshot)) $snapshot = rmgGetDraftSnapshot();
    $snapshot['settings'] = rmgMigrateVerificationNotice(rmgMergeDefaults(rmgDefaultSettings(), isset($snapshot['settings']) && is_array($snapshot['settings']) ? $snapshot['settings'] : array()));
    return $snapshot;
}
}
if (!function_exists('rmgPublishSnapshot')) {
function rmgPublishSnapshot($audit = true) {
    global $mysqli;
    $snapshot = rmgGetDraftSnapshot();
    $json = rmgJson($snapshot);
    $now = time();
    $stmt = $mysqli->prepare('UPDATE boom_rmg_settings SET published_json = ?, published_at = ?, updated_at = ? WHERE id = 1');
    if (!$stmt) return false;
    $stmt->bind_param('sii', $json, $now, $now);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok && $audit) rmgAudit('نشر التغييرات', 'تم نشر نسخة جديدة من دليل الرتب.');
    return $ok;
}
}
if (!function_exists('rmgSaveSettings')) {
function rmgSaveSettings($incoming) {
    global $mysqli;
    $settings = rmgSanitizeSettings($incoming);
    $json = rmgJson($settings);
    $now = time();
    $stmt = $mysqli->prepare('INSERT INTO boom_rmg_settings (id, settings_json, updated_at) VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE settings_json = VALUES(settings_json), updated_at = VALUES(updated_at)');
    if (!$stmt) return false;
    $stmt->bind_param('si', $json, $now);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) rmgAudit('حفظ الإعدادات', 'تم حفظ إعدادات الصفحة والتصميم والقائمة.');
    return $ok;
}
}
if (!function_exists('rmgMixColor')) {
function rmgMixColor($hex, $target, $amount) {
    $hex = ltrim(rmgValidColor($hex), '#');
    $target = ltrim(rmgValidColor($target), '#');
    $out = '#';
    for ($i = 0; $i < 3; $i++) {
        $a = hexdec(substr($hex, $i * 2, 2));
        $b = hexdec(substr($target, $i * 2, 2));
        $v = (int)round($a + (($b - $a) * $amount));
        $out .= str_pad(dechex(max(0, min(255, $v))), 2, '0', STR_PAD_LEFT);
    }
    return $out;
}
}
if (!function_exists('rmgColorRgba')) {
function rmgColorRgba($hex, $alpha) {
    $hex = ltrim(rmgValidColor($hex), '#');
    return 'rgba(' . hexdec(substr($hex,0,2)) . ', ' . hexdec(substr($hex,2,2)) . ', ' . hexdec(substr($hex,4,2)) . ', ' . max(0, min(1, (float)$alpha)) . ')';
}
}
if (!function_exists('rmgAutoPalette')) {
function rmgAutoPalette($primary) {
    $c = rmgValidColor($primary, '#000000');
    $light = rmgMixColor($c, '#ffffff', 0.43);
    $dark = rmgMixColor($c, '#000000', 0.24);
    $border = rmgMixColor($c, '#ffffff', 0.65);
    $soft = rmgMixColor($c, '#ffffff', 0.88);
    $pale = rmgMixColor($c, '#ffffff', 0.94);
    return array(
        'accent'=>$c, 'accentLight'=>$light, 'accentDark'=>$dark, 'border'=>$border,
        'shadowSoft'=>rmgColorRgba($c, 0.22), 'headerTint'=>rmgColorRgba($c, 0.09),
        'headerHover'=>rmgColorRgba($c, 0.15), 'iconBg'=>'linear-gradient(145deg, '.$pale.' 0%, '.$soft.' 100%)',
        'iconBorder'=>$light, 'iconShadow'=>rmgColorRgba($c, 0.30), 'iconShadowStrong'=>rmgColorRgba($c, 0.43),
        'iconColor'=>$dark, 'badgeBg'=>$soft, 'badgeText'=>$dark, 'badgeBorder'=>$light,
        'badgeShadow'=>rmgColorRgba($c, 0.20), 'chevronBg'=>$pale, 'chevronBorder'=>$border,
        'panelBgStart'=>$pale, 'panelBgEnd'=>$soft, 'panelBorder'=>$light, 'panelShadow'=>rmgColorRgba($c, 0.24),
        'sectionBorder'=>$border, 'sectionShadow'=>rmgColorRgba($c, 0.08), 'divider'=>$border,
        'itemBorder'=>$soft, 'chipBorder'=>$light, 'chipShadow'=>rmgColorRgba($c, 0.14),
        'sectionBg'=>rmgColorRgba($c, 0.035), 'detailText'=>$dark, 'sectionTitle'=>$dark,
        'sectionIconBg'=>$soft, 'sectionIconColor'=>$dark, 'reqBg'=>$pale, 'reqText'=>$dark,
        'reqBullet'=>$c, 'perkBg'=>$pale, 'perkText'=>$dark, 'perkDot'=>$c
    );
}
}
if (!function_exists('rmgSanitizePaletteOverrides')) {
function rmgSanitizePaletteOverrides($palette) {
    $allowed = array('accentLight','accentDark','border','shadowSoft','headerTint','headerHover','iconBg','iconBorder','iconShadow','iconShadowStrong','iconColor','badgeBg','badgeText','badgeBorder','badgeShadow','chevronBg','chevronBorder','panelBgStart','panelBgEnd','panelBorder','panelShadow','sectionBorder','sectionShadow','divider','itemBorder','chipBorder','chipShadow','sectionBg','detailText','sectionTitle','sectionIconBg','sectionIconColor','reqBg','reqText','reqBullet','perkBg','perkText','perkDot');
    $out = array();
    if (!is_array($palette)) return $out;
    foreach ($allowed as $key) {
        if (!isset($palette[$key]) || !is_string($palette[$key])) continue;
        $value = trim($palette[$key]);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            $out[$key] = strtolower($value);
        } elseif (preg_match('/^rgba\(\s*(?:[0-9]{1,3})\s*,\s*(?:[0-9]{1,3})\s*,\s*(?:[0-9]{1,3})\s*,\s*(?:0|1|0?\.\d{1,3})\s*\)$/', $value)) {
            $out[$key] = $value;
        } elseif ($key === 'iconBg' && preg_match('/^linear-gradient\(145deg,\s*#[0-9a-fA-F]{6}\s+0%,\s*#[0-9a-fA-F]{6}\s+100%\)$/', $value)) {
            $out[$key] = $value;
        }
    }
    return $out;
}
}
if (!function_exists('rmgGetRankPalette')) {
function rmgGetRankPalette($rank) {
    $auto = rmgAutoPalette(isset($rank['primary_color']) ? $rank['primary_color'] : '#000000');
    $p = isset($rank['palette']) && is_array($rank['palette']) ? $rank['palette'] : array();
    if (empty($p) && isset($rank['palette_json'])) $p = json_decode($rank['palette_json'], true);
    $p = rmgSanitizePaletteOverrides($p);
    $out = array_merge($auto, $p);
    $out['accent'] = rmgValidColor(isset($rank['primary_color']) ? $rank['primary_color'] : (isset($out['accent']) ? $out['accent'] : '#000000'));
    return $out;
}
}
if (!function_exists('rmgSanitizeSvg')) {
function rmgSanitizeSvg($svg) {
    $svg = trim((string)$svg);
    $svg = preg_replace('/<\?xml[^>]*\?>/i', '', $svg);
    $svg = preg_replace('/<!DOCTYPE[\s\S]*?>/i', '', $svg);
    // Permit only compact, self-contained SVGs, including their own embedded raster payload.
    // External URLs, scripts, stylesheets, foreign objects and external image references remain forbidden.
    if (strlen($svg) > 180000 || stripos($svg, '<svg') === false) return '';
    if (preg_match('/<(script|style|foreignObject|iframe|object|embed|use)\b/i', $svg)) return '';
    $svg = preg_replace('/\s(on[a-z]+)\s*=\s*("|\').*?\2/i', '', $svg);
    $allowed = array('svg','path','circle','rect','polygon','polyline','line','ellipse','image');
    $svg = preg_replace_callback('/<\/?([a-zA-Z][a-zA-Z0-9:-]*)\b([^>]*)>/s', function($m) use ($allowed) {
        $tag = strtolower($m[1]);
        if (!in_array($tag, $allowed, true)) return '';
        $closing = (substr($m[0], 1, 1) === '/') ? '</' : '<';
        if ($closing === '</') return '</' . $tag . '>';
        $attrs = '';
        preg_match_all('/([a-zA-Z:-]+)\s*=\s*("|\')(.*?)\2/s', $m[2], $matches, PREG_SET_ORDER);
        $safeNames = array('viewbox','xmlns','fill','stroke','stroke-width','stroke-linecap','stroke-linejoin','d','cx','cy','r','x','y','width','height','rx','ry','points','transform','opacity','preserveaspectratio','href','xlink:href');
        foreach ($matches as $a) {
            $name = strtolower($a[1]);
            $value = trim($a[3]);
            if (!in_array($name, $safeNames, true)) continue;
            if ($name === 'href' || $name === 'xlink:href') {
                if ($tag !== 'image' || !preg_match('~^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=\s]+)$~s', $value, $embedded)) continue;
                $payload = preg_replace('/\s+/', '', $embedded[2]);
                if (strlen($payload) > 150000) continue;
                $binary = base64_decode($payload, true);
                if ($binary === false) continue;
                $mime = strtolower($embedded[1]);
                $valid = ($mime === 'png' && substr($binary, 0, 8) === "\x89PNG\r\n\x1a\n")
                    || ($mime === 'jpeg' && substr($binary, 0, 3) === "\xff\xd8\xff")
                    || ($mime === 'webp' && substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP');
                if (!$valid) continue;
                $value = 'data:image/' . $mime . ';base64,' . $payload;
                $name = 'href';
            } else {
                if (preg_match('/url\s*\(|javascript:|data:/i', $value)) continue;
                if (strlen($value) > 3000) continue;
            }
            $attributeName = ($name === 'viewbox') ? 'viewBox' : (($name === 'preserveaspectratio') ? 'preserveAspectRatio' : $name);
            $attrs .= ' ' . $attributeName . '="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
        }
        return '<' . $tag . $attrs . (preg_match('/\/\s*>$/', $m[0]) ? ' />' : '>');
    }, $svg);
    return $svg;
}
}
if (!function_exists('rmgIconHtml')) {
function rmgIconHtml($type, $value, $class = '') {
    $classAttr = $class !== '' ? ' class="' . rmgEsc($class) . '"' : '';
    if ($type === 'svg') {
        $svg = rmgSanitizeSvg($value);
        if ($svg !== '') return '<span' . $classAttr . ' aria-hidden="true" draggable="false">' . $svg . '</span>';
    }
    if ($type === 'image' && preg_match('/^uploads\/rmg-[a-f0-9]{24}\.(png|jpg|webp|svg)$/', (string)$value)) {
        $filename = basename((string)$value);
        $draft = function_exists('canManageAddons') && canManageAddons() ? '&amp;draft=1' : '';
        $src = 'addons/member_rank_guide/system/rank-icon.php?f=' . rawurlencode($filename) . $draft;
        return '<img' . $classAttr . ' src="' . rmgEsc($src) . '" alt="" loading="lazy" decoding="async" draggable="false">';
    }
    $icon = preg_match('/^[a-z0-9-]{2,40}$/', (string)$value) ? $value : 'fa-medal';
    return '<i aria-hidden="true"' . ($class !== '' ? ' class="' . rmgEsc($class) . ' fa ' . rmgEsc($icon) . '"' : ' class="fa ' . rmgEsc($icon) . '"') . '></i>';
}
}
if (!function_exists('rmgDesignCss')) {
function rmgDesignCss($settings) {
    $d = $settings['design'];
    $p = $settings['page'];
    $m = $settings['motion'];
    $f = $settings['filters'];
    $mobile = $settings['responsive']['mobile'];
    $tablet = $settings['responsive']['tablet'];
    $vals = array(
        '--rmg-page-bg'=>$p['background'], '--rmg-surface'=>$p['surface'], '--rmg-text'=>$p['text'], '--rmg-muted'=>$p['muted'],
        '--rmg-max-width'=>((int)$p['max_width']).'px', '--rmg-page-top'=>((int)$d['page_pad_top']).'px',
        '--rmg-page-x'=>((int)$d['page_pad_x']).'px', '--rmg-page-bottom'=>((int)$d['page_pad_bottom']).'px',
        '--rmg-header-gap'=>((int)$d['page_header_gap']).'px', '--rmg-title-size'=>((int)$d['title_size']).'px',
        '--rmg-subtitle-size'=>((int)$d['subtitle_size']).'px', '--rmg-controls-gap'=>((int)$d['controls_gap']).'px',
        '--rmg-controls-radius'=>((int)$d['controls_radius']).'px', '--rmg-controls-padding'=>((int)$d['controls_padding']).'px',
        '--rmg-filter-gap'=>((int)$d['filter_gap']).'px', '--rmg-button-radius'=>((int)$d['button_radius']).'px',
        '--rmg-button-font'=>((int)$d['button_font_size']).'px', '--rmg-button-py'=>((int)$d['button_pad_y']).'px',
        '--rmg-button-px'=>((int)$d['button_pad_x']).'px', '--rmg-button-height'=>((int)$d['button_height']).'px',
        '--rmg-card-gap'=>((int)$d['card_gap']).'px', '--rmg-card-radius'=>((int)$d['card_radius']).'px',
        '--rmg-card-border'=>((int)$d['card_border_width']).'px', '--rmg-card-min-height'=>((int)$d['card_min_height']).'px',
        '--rmg-header-py'=>((int)$d['header_pad_y']).'px', '--rmg-header-px'=>((int)$d['header_pad_x']).'px',
        '--rmg-header-gap-inner'=>((int)$d['header_gap']).'px', '--rmg-side-bar-width'=>((int)$d['side_bar_width']).'px',
        '--rmg-header-radius'=>((int)$d['header_radius']).'px', '--rmg-icon-border-width'=>((int)$d['icon_border_width']).'px', '--rmg-icon-box'=>((int)$d['icon_box_size']).'px',
        '--rmg-icon-radius'=>((int)$d['icon_radius']).'px', '--rmg-icon-size'=>((int)$d['icon_size']).'px',
        '--rmg-title-font'=>((int)$d['title_font_size']).'px', '--rmg-badge-font'=>((int)$d['badge_font_size']).'px',
        '--rmg-badge-py'=>((int)$d['badge_pad_y']).'px', '--rmg-badge-px'=>((int)$d['badge_pad_x']).'px',
        '--rmg-badge-radius'=>((int)$d['badge_radius']).'px', '--rmg-chevron-size'=>((int)$d['chevron_size']).'px',
        '--rmg-chevron-radius'=>((int)$d['chevron_radius']).'px', '--rmg-chevron-icon'=>((int)$d['chevron_icon_size']).'px',
        '--rmg-body-margin'=>((int)$d['body_margin']).'px', '--rmg-body-padding'=>((int)$d['body_padding']).'px',
        '--rmg-body-radius'=>((int)$d['body_radius']).'px', '--rmg-section-gap'=>((int)$d['section_gap']).'px',
        '--rmg-section-radius'=>((int)$d['section_radius']).'px', '--rmg-section-py'=>((int)$d['section_pad_y']).'px',
        '--rmg-section-px'=>((int)$d['section_pad_x']).'px', '--rmg-section-title'=>((int)$d['section_title_size']).'px',
        '--rmg-detail-text'=>((int)$d['detail_text_size']).'px', '--rmg-detail-line'=>rmgClamp($d['detail_line_height'],1,2.4,1.65),
        '--rmg-req-gap'=>((int)$d['requirement_gap']).'px', '--rmg-req-py'=>((int)$d['requirement_pad_y']).'px',
        '--rmg-req-px'=>((int)$d['requirement_pad_x']).'px', '--rmg-req-radius'=>((int)$d['requirement_radius']).'px',
        '--rmg-req-text'=>((int)$d['requirement_text_size']).'px', '--rmg-perk-gap'=>((int)$d['perk_gap']).'px',
        '--rmg-perk-py'=>((int)$d['perk_pad_y']).'px', '--rmg-perk-px'=>((int)$d['perk_pad_x']).'px',
        '--rmg-perk-radius'=>((int)$d['perk_radius']).'px', '--rmg-perk-text'=>((int)$d['perk_text_size']).'px',
        '--rmg-empty-pad'=>((int)$d['empty_padding']).'px', '--rmg-open-ms'=>(!empty($m['enabled']) ? ((int)$m['open_ms']).'ms' : '0ms'),
        '--rmg-close-ms'=>(!empty($m['enabled']) ? ((int)$m['close_ms']).'ms' : '0ms'), '--rmg-filter-active-bg'=>$f['active_background'],
        '--rmg-filter-active-text'=>$f['active_text'], '--rmg-filter-text'=>$f['text'],
        '--rmg-mobile-breakpoint'=>((int)$settings['responsive']['mobile_breakpoint']).'px',
        '--rmg-tablet-breakpoint'=>((int)$settings['responsive']['tablet_breakpoint']).'px',
        '--rmg-mobile-page-top'=>((int)$mobile['page_pad_top']).'px', '--rmg-mobile-page-x'=>((int)$mobile['page_pad_x']).'px',
        '--rmg-mobile-page-bottom'=>((int)$mobile['page_pad_bottom']).'px', '--rmg-mobile-title-size'=>((int)$mobile['title_size']).'px',
        '--rmg-mobile-subtitle-size'=>((int)$mobile['subtitle_size']).'px', '--rmg-mobile-card-gap'=>((int)$mobile['card_gap']).'px',
        '--rmg-mobile-card-min-height'=>((int)$mobile['card_min_height']).'px', '--rmg-mobile-header-py'=>((int)$mobile['header_pad_y']).'px',
        '--rmg-mobile-header-px'=>((int)$mobile['header_pad_x']).'px', '--rmg-mobile-header-gap'=>((int)$mobile['header_gap']).'px',
        '--rmg-mobile-icon-box'=>((int)$mobile['icon_box_size']).'px', '--rmg-mobile-icon-size'=>((int)$mobile['icon_size']).'px',
        '--rmg-mobile-title-font'=>((int)$mobile['title_font_size']).'px', '--rmg-mobile-badge-font'=>((int)$mobile['badge_font_size']).'px',
        '--rmg-mobile-chevron-size'=>((int)$mobile['chevron_size']).'px', '--rmg-mobile-body-margin'=>((int)$mobile['body_margin']).'px',
        '--rmg-mobile-body-padding'=>((int)$mobile['body_padding']).'px', '--rmg-mobile-section-py'=>((int)$mobile['section_pad_y']).'px',
        '--rmg-mobile-section-px'=>((int)$mobile['section_pad_x']).'px', '--rmg-mobile-detail-text'=>((int)$mobile['detail_text_size']).'px',
        '--rmg-tablet-page-top'=>((int)$tablet['page_pad_top']).'px', '--rmg-tablet-page-x'=>((int)$tablet['page_pad_x']).'px',
        '--rmg-tablet-page-bottom'=>((int)$tablet['page_pad_bottom']).'px', '--rmg-tablet-title-size'=>((int)$tablet['title_size']).'px',
        '--rmg-tablet-subtitle-size'=>((int)$tablet['subtitle_size']).'px', '--rmg-tablet-card-gap'=>((int)$tablet['card_gap']).'px',
        '--rmg-tablet-card-min-height'=>((int)$tablet['card_min_height']).'px', '--rmg-tablet-icon-box'=>((int)$tablet['icon_box_size']).'px',
        '--rmg-tablet-icon-size'=>((int)$tablet['icon_size']).'px', '--rmg-font'=>'inherit'
    );
    $css = '';
    foreach ($vals as $key=>$value) {
        $value = str_replace(array(';','{','}'), '', (string)$value);
        $css .= $key . ':' . $value . ';';
    }
    $css .= '--rmg-animate:' . (!empty($m['enabled']) ? '1' : '0') . ';';
    $css .= '--rmg-animation-ms:' . (!empty($m['enabled']) ? '220ms' : '0ms') . ';';
    $css .= '--rmg-hover-scale:' . rmgClamp($m['hover_scale'], 1, 1.2, 1.04) . ';';
    $shadowScale = array(0=>'0',1=>'1',2=>'1.25',3=>'1.6');
    $css .= '--rmg-shadow-scale:' . (isset($shadowScale[(int)$d['shadow_level']]) ? $shadowScale[(int)$d['shadow_level']] : '1') . ';';
    return $css;
}
}

if (!function_exists('rmgResponsiveStyleTag')) {
function rmgResponsiveStyleTag($settings) {
    $r = $settings['responsive'];
    $mobile = $r['mobile'];
    $tablet = $r['tablet'];
    $mobileBp = (int)rmgClamp($r['mobile_breakpoint'], 480, 800, 640);
    $tabletBp = (int)rmgClamp($r['tablet_breakpoint'], 800, 1400, 1024);
    if ($tabletBp <= $mobileBp) $tabletBp = min(1400, $mobileBp + 200);
    $mobileVars = array(
        '--rmg-page-top'=> $mobile['page_pad_top'].'px', '--rmg-page-x'=> $mobile['page_pad_x'].'px', '--rmg-page-bottom'=> $mobile['page_pad_bottom'].'px',
        '--rmg-title-size'=> $mobile['title_size'].'px', '--rmg-subtitle-size'=> $mobile['subtitle_size'].'px', '--rmg-card-gap'=> $mobile['card_gap'].'px',
        '--rmg-card-min-height'=> $mobile['card_min_height'].'px', '--rmg-header-py'=> $mobile['header_pad_y'].'px', '--rmg-header-px'=> $mobile['header_pad_x'].'px',
        '--rmg-header-gap-inner'=> $mobile['header_gap'].'px', '--rmg-icon-box'=> $mobile['icon_box_size'].'px', '--rmg-icon-size'=> $mobile['icon_size'].'px',
        '--rmg-title-font'=> $mobile['title_font_size'].'px', '--rmg-badge-font'=> $mobile['badge_font_size'].'px', '--rmg-chevron-size'=> $mobile['chevron_size'].'px',
        '--rmg-body-margin'=> $mobile['body_margin'].'px', '--rmg-body-padding'=> $mobile['body_padding'].'px', '--rmg-section-py'=> $mobile['section_pad_y'].'px',
        '--rmg-section-px'=> $mobile['section_pad_x'].'px', '--rmg-detail-text'=> $mobile['detail_text_size'].'px'
    );
    $tabletVars = array(
        '--rmg-page-top'=> $tablet['page_pad_top'].'px', '--rmg-page-x'=> $tablet['page_pad_x'].'px', '--rmg-page-bottom'=> $tablet['page_pad_bottom'].'px',
        '--rmg-title-size'=> $tablet['title_size'].'px', '--rmg-subtitle-size'=> $tablet['subtitle_size'].'px', '--rmg-card-gap'=> $tablet['card_gap'].'px',
        '--rmg-card-min-height'=> $tablet['card_min_height'].'px', '--rmg-icon-box'=> $tablet['icon_box_size'].'px', '--rmg-icon-size'=> $tablet['icon_size'].'px'
    );
    $toCss = function($vars) {
        $out = '';
        foreach ($vars as $key=>$value) $out .= $key . ':' . (int)rtrim((string)$value, 'px') . 'px;';
        return $out;
    };
    return '<style id="rmg-responsive-settings">@media (min-width:' . ($mobileBp + 1) . 'px) and (max-width:' . $tabletBp . 'px){.rmg-page{' . $toCss($tabletVars) . '}}@media (max-width:' . $mobileBp . 'px){.rmg-page{' . $toCss($mobileVars) . '}.rmg-page .rmg-page-title{font-size:clamp(1.35rem,6vw,var(--rmg-title-size))}.rmg-page .rmg-rank-name{max-width:min(62vw,360px)}.rmg-page .rmg-body-panel{gap:9px}.rmg-page .rmg-perk{max-width:100%}}</style>';
}
}
if (!function_exists('rmgRankCardHtml')) {
function rmgRankCardHtml($card, $settings) {
    $palette = rmgGetRankPalette($card);
    $cardStyle = '';
    $map = array(
        '--rmg-accent'=>'accent','--rmg-accent-light'=>'accentLight','--rmg-accent-dark'=>'accentDark','--rmg-rank-border'=>'border',
        '--rmg-shadow-soft'=>'shadowSoft','--rmg-header-tint'=>'headerTint','--rmg-header-hover'=>'headerHover',
        '--rmg-icon-bg'=>'iconBg','--rmg-icon-border'=>'iconBorder','--rmg-icon-shadow'=>'iconShadow','--rmg-icon-shadow-strong'=>'iconShadowStrong',
        '--rmg-icon-color'=>'iconColor','--rmg-badge-bg'=>'badgeBg','--rmg-badge-text'=>'badgeText','--rmg-badge-border'=>'badgeBorder',
        '--rmg-badge-shadow'=>'badgeShadow','--rmg-chevron-bg'=>'chevronBg','--rmg-chevron-border'=>'chevronBorder',
        '--rmg-panel-bg-start'=>'panelBgStart','--rmg-panel-bg-end'=>'panelBgEnd','--rmg-panel-border'=>'panelBorder','--rmg-panel-shadow'=>'panelShadow',
        '--rmg-section-border'=>'sectionBorder','--rmg-section-shadow'=>'sectionShadow','--rmg-divider'=>'divider','--rmg-item-border'=>'itemBorder',
        '--rmg-chip-border'=>'chipBorder','--rmg-chip-shadow'=>'chipShadow','--rmg-section-bg'=>'sectionBg','--rmg-detail-color'=>'detailText',
        '--rmg-section-title-color'=>'sectionTitle','--rmg-section-icon-bg'=>'sectionIconBg','--rmg-section-icon-color'=>'sectionIconColor',
        '--rmg-req-bg'=>'reqBg','--rmg-req-color'=>'reqText','--rmg-req-bullet'=>'reqBullet','--rmg-perk-bg'=>'perkBg','--rmg-perk-color'=>'perkText','--rmg-perk-dot'=>'perkDot'
    );
    foreach ($map as $css=>$key) {
        $value = isset($palette[$key]) ? str_replace(array(';','{','}'), '', (string)$palette[$key]) : '';
        $cardStyle .= $css . ':' . $value . ';';
    }
    $design = isset($card['design']) && is_array($card['design']) ? $card['design'] : (isset($card['design_json']) ? json_decode($card['design_json'], true) : array());
    $iconSize = is_array($design) && isset($design['icon_size']) ? (int)rmgClamp($design['icon_size'], 8, 56, 21) : 0;
    if ($iconSize > 0) $cardStyle .= '--rmg-icon-size:' . $iconSize . 'px;';
    $slug = isset($card['slug']) ? (string)$card['slug'] : ('card-' . (int)$card['card_id']);
    $name = rmgEsc(isset($card['name']) ? $card['name'] : '');
    $badge = rmgEsc(isset($card['badge']) ? $card['badge'] : '');
    $icon = rmgIconHtml(isset($card['icon_type']) ? $card['icon_type'] : 'fa', isset($card['icon_value']) ? $card['icon_value'] : 'fa-medal', 'rmg-rank-svg');
    $description = isset($card['description']) ? trim((string)$card['description']) : '';
    $requirements = isset($card['requirements']) && is_array($card['requirements']) ? array_values(array_filter($card['requirements'], function($v){ return trim((string)$v) !== ''; })) : array();
    $perks = isset($card['perks']) && is_array($card['perks']) ? array_values(array_filter($card['perks'], function($v){ return trim((string)$v) !== ''; })) : array();
    $labels = isset($settings['labels']) && is_array($settings['labels']) ? $settings['labels'] : array();
    $sections = isset($settings['sections']) && is_array($settings['sections']) ? $settings['sections'] : array('description'=>1,'requirements'=>1,'perks'=>1);
    $detailHtml = '';
    if (!empty($sections['description']) && $description !== '') {
        $detailHtml .= '<section class="rmg-detail-section"><div class="rmg-section-header"><span class="rmg-section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg></span><h2 class="rmg-section-title">' . rmgEsc(isset($labels['description']) ? $labels['description'] : 'الوصف ووظيفة الرتبة') . '</h2></div><p class="rmg-detail-text">' . rmgEsc($description) . '</p></section>';
    }
    if (!empty($sections['requirements']) && count($requirements)) {
        $detailHtml .= '<section class="rmg-detail-section"><div class="rmg-section-header"><span class="rmg-section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg></span><h2 class="rmg-section-title">' . rmgEsc(isset($labels['requirements']) ? $labels['requirements'] : 'متطلبات الحصول على الرتبة') . '</h2></div><ul class="rmg-requirements">';
        foreach ($requirements as $item) $detailHtml .= '<li class="rmg-requirement"><span class="rmg-req-bullet" aria-hidden="true"></span><span>' . rmgEsc($item) . '</span></li>';
        $detailHtml .= '</ul></section>';
    }
    if (!empty($sections['perks']) && count($perks)) {
        $detailHtml .= '<section class="rmg-detail-section"><div class="rmg-section-header"><span class="rmg-section-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg></span><h2 class="rmg-section-title">' . rmgEsc(isset($labels['perks']) ? $labels['perks'] : 'أبرز المميزات') . '</h2></div><div class="rmg-perks">';
        foreach ($perks as $item) $detailHtml .= '<span class="rmg-perk"><span class="rmg-perk-dot" aria-hidden="true"></span><span>' . rmgEsc($item) . '</span></span>';
        $detailHtml .= '</div></section>';
    }
    $html = '<article class="rmg-rank-card" data-rmg-rank="' . rmgEsc($slug) . '" data-rmg-category="' . rmgEsc(isset($card['category_slug']) ? $card['category_slug'] : '') . '" style="' . rmgEsc($cardStyle) . '">';
    $html .= '<span class="rmg-side-bar" aria-hidden="true"></span>';
    if ($detailHtml !== '') {
        $html .= '<button type="button" class="rmg-rank-header" aria-expanded="false" aria-controls="rmg-panel-' . rmgEsc($slug) . '">';
    } else {
        $html .= '<div class="rmg-rank-header">';
    }
    $html .= '<span class="rmg-header-start"><span class="rmg-icon-box" aria-hidden="true">' . $icon . '</span><span class="rmg-title-group"><span class="rmg-rank-name">' . $name . '</span>';
    if ($badge !== '') $html .= '<span class="rmg-title-badge">' . $badge . '</span>';
    $html .= '</span></span>';
    if ($detailHtml !== '') $html .= '<span class="rmg-chevron" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg></span>';
    $html .= $detailHtml !== '' ? '</button><div class="rmg-collapse" id="rmg-panel-' . rmgEsc($slug) . '"><div class="rmg-collapse-inner"><div class="rmg-body-panel">' . $detailHtml . '</div></div></div>' : '</div>';
    return $html . '</article>';
}
}
if (!function_exists('rmgRenderPage')) {
function rmgRenderPage($snapshot) {
    $settings = $snapshot['settings'];
    $categories = isset($snapshot['categories']) && is_array($snapshot['categories']) ? $snapshot['categories'] : array();
    $ranks = isset($snapshot['cards']) && is_array($snapshot['cards']) ? $snapshot['cards'] : array();
    $visibleRanks = array();
    foreach ($ranks as $rank) if (!isset($rank['is_visible']) || (int)$rank['is_visible'] === 1) $visibleRanks[] = $rank;
    usort($visibleRanks, function($a,$b) { $ao=isset($a['sort_order'])?(int)$a['sort_order']:0; $bo=isset($b['sort_order'])?(int)$b['sort_order']:0; return $ao === $bo ? ((int)($a['card_id']??0) <=> (int)($b['card_id']??0)) : ($ao <=> $bo); });
    $categoryLookup = array();
    foreach ($categories as $cat) {
        $categoryLookup[(int)$cat['category_id']] = (string)$cat['slug'];
    }
    foreach ($visibleRanks as &$rank) {
        $cid = isset($rank['category_id']) ? (int)$rank['category_id'] : 0;
        $rank['category_slug'] = isset($categoryLookup[$cid]) ? $categoryLookup[$cid] : '';
    }
    unset($rank);
    $cssVars = rmgDesignCss($settings);
    $title = rmgEsc($settings['page']['title']);
    $subtitle = rmgEsc($settings['page']['subtitle']);
    $empty = rmgEsc($settings['page']['empty_text']);
    $sticky = !empty($settings['page']['sticky_header']) ? '1' : '0';
    $html = rmgResponsiveStyleTag($settings) . '<main class="rmg-page" dir="rtl" lang="ar" style="' . rmgEsc($cssVars) . '" data-rmg-sticky="' . $sticky . '">';
    $html .= '<div class="rmg-container"><div class="rmg-sticky-shell"><header class="rmg-page-header"><button type="button" class="rmg-page-close" aria-label="إغلاق"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button><h1 class="rmg-page-title">' . $title . '</h1><p class="rmg-page-subtitle">' . $subtitle . '</p></header>';
    $html .= '<section class="rmg-controls" aria-label="أدوات تصفية والتحكم بالرتب"><div class="rmg-filter-tabs" role="tablist" aria-label="تصفية الرتب حسب الفئة">';
    $labels = isset($settings['labels']) && is_array($settings['labels']) ? $settings['labels'] : array();
    $html .= '<button type="button" class="rmg-filter-btn is-active" data-rmg-filter="all" role="tab" aria-selected="true">' . rmgEsc(isset($labels['all']) ? $labels['all'] : 'الكل') . ' <span class="rmg-filter-count">(' . count($visibleRanks) . ')</span></button>'; 
    foreach ($categories as $cat) {
        if (isset($cat['is_visible']) && (int)$cat['is_visible'] !== 1) continue;
        $slug = (string)$cat['slug'];
        $catColor = rmgValidColor(isset($cat['color']) ? $cat['color'] : '#64748b');
        $html .= '<button type="button" class="rmg-filter-btn" style="--rmg-filter-category-color:' . $catColor . '" data-rmg-filter="' . rmgEsc($slug) . '" role="tab" aria-selected="false">';
        if (!empty($cat['icon'])) $html .= '<i class="fa ' . rmgEsc($cat['icon']) . '" aria-hidden="true"></i> '; 
        $html .= rmgEsc($cat['name']) . '</button>';
    }
    $html .= '</div><button type="button" class="rmg-toggle-all" data-open-label="' . rmgEsc(isset($labels['open_all']) ? $labels['open_all'] : 'فتح الكل') . '" data-close-label="' . rmgEsc(isset($labels['close_all']) ? $labels['close_all'] : 'طي الكل') . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg><span>' . rmgEsc(isset($labels['open_all']) ? $labels['open_all'] : 'فتح الكل') . '</span></button></section></div>'; 
    $html .= '<section class="rmg-ranks-list" aria-label="قائمة بطاقات الدليل">';
    foreach ($visibleRanks as $rank) $html .= rmgRankCardHtml($rank, $settings);
    $html .= '</section><div class="rmg-empty-state"' . (count($visibleRanks) ? '' : ' style="display:block"') . '>' . $empty . '</div></div></main>';
    return $html;
}
}
?>
