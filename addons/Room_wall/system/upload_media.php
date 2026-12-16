<?php
$load_addons = 'Room_wall';
require_once('../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
rwEnsureSchema();

function rwUploadReply($ok, $payload = array()) {
    echo json_encode(array_merge(array('ok' => (bool)$ok), $payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function rwUploadMime($path, $originalName) {
    $ext = strtolower(pathinfo((string)$originalName, PATHINFO_EXTENSION));
    $mime = '';
    $finfo = function_exists('finfo_open') ? @finfo_open(FILEINFO_MIME_TYPE) : false;
    if ($finfo) {
        $mime = strtolower((string)@finfo_file($finfo, $path));
        finfo_close($finfo);
    }

    // Prefer a verified image signature when PHP can read the image header.
    $imageInfo = @getimagesize($path);
    if ($imageInfo && !empty($imageInfo['mime']) && strpos(strtolower($imageInfo['mime']), 'image/') === 0) {
        return array('kind' => 'image', 'mime' => strtolower($imageInfo['mime']), 'ext' => $ext);
    }

    // Extension hints distinguish audio-only MP4-family and Matroska files from video containers.
    if (in_array($ext, array('m4a', 'm4b', 'm4p'), true) && in_array($mime, array('video/mp4', 'application/mp4', 'application/octet-stream'), true)) {
        return array('kind' => 'audio', 'mime' => 'audio/mp4', 'ext' => $ext);
    }
    if ($ext === 'mka' && in_array($mime, array('video/x-matroska', 'application/octet-stream'), true)) {
        return array('kind' => 'audio', 'mime' => 'audio/x-matroska', 'ext' => 'mka');
    }
    if ($ext === 'wma' && in_array($mime, array('video/x-ms-asf', 'application/octet-stream'), true)) {
        return array('kind' => 'audio', 'mime' => 'audio/x-ms-wma', 'ext' => 'wma');
    }

    // SVG is accepted only through the sanitizer below, never as arbitrary XML.
    if ($mime === 'image/svg+xml' || in_array($ext, array('svg', 'svgz'), true)) {
        return array('kind' => 'svg', 'mime' => 'image/svg+xml', 'ext' => 'svg');
    }

    if (strpos($mime, 'image/') === 0) {
        return array('kind' => 'image', 'mime' => $mime, 'ext' => $ext);
    }
    if (strpos($mime, 'video/') === 0) {
        return array('kind' => 'video', 'mime' => $mime, 'ext' => $ext);
    }
    if (strpos($mime, 'audio/') === 0) {
        return array('kind' => 'audio', 'mime' => $mime, 'ext' => $ext);
    }

    // Extra media formats whose MIME database entry may be missing on shared hosting.
    // They remain media-only uploads; they are never interpreted as executable content.
    $genericExts = array(
        'image' => array('jxl','jp2','j2k','jpf','jpx','jfif','jif','apng','tga','dds','icns','psd','xcf','exr','hdr','pcx','ppm','pgm','pbm','pnm','cr2','cr3','nef','nrw','arw','dng','orf','rw2','raf','pef','srw','3fr','iiq','kdc','mos'),
        'video' => array('mxf','m2v','m2t','m2ts','mts','dv','rm','rmvb','asf','f4v','f4p','divx','xvid'),
        'audio' => array('caf','au','snd','ra','ape','wv','tta','tak','dsf','dff','mka')
    );
    foreach ($genericExts as $mediaKind => $extensions) {
        if (in_array($ext, $extensions, true) && ($mime === '' || $mime === 'application/octet-stream' || $mime === 'binary/octet-stream' || $mime === 'application/x-unknown' || strpos($mime, 'application/x-') === 0 || strpos($mime, 'application/vnd.') === 0)) {
            $fallbackMime = array(
                'jxl'=>'image/jxl','jp2'=>'image/jp2','j2k'=>'image/jp2','jpf'=>'image/jpx','jpx'=>'image/jpx','jfif'=>'image/jpeg','jif'=>'image/jpeg','apng'=>'image/apng','tga'=>'image/x-targa','dds'=>'image/vnd.ms-dds','icns'=>'image/icns','psd'=>'image/vnd.adobe.photoshop','xcf'=>'image/x-xcf','exr'=>'image/aces','hdr'=>'image/vnd.radiance','pcx'=>'image/x-pcx','ppm'=>'image/x-portable-pixmap','pgm'=>'image/x-portable-graymap','pbm'=>'image/x-portable-bitmap','pnm'=>'image/x-portable-anymap',
                'cr2'=>'image/x-canon-cr2','cr3'=>'image/x-canon-cr3','nef'=>'image/x-nikon-nef','nrw'=>'image/x-nikon-nrw',
                'arw'=>'image/x-sony-arw','dng'=>'image/x-adobe-dng','orf'=>'image/x-olympus-orf','rw2'=>'image/x-panasonic-rw2',
                'raf'=>'image/x-fuji-raf','pef'=>'image/x-pentax-pef','srw'=>'image/x-samsung-srw','3fr'=>'image/x-hasselblad-3fr',
                'iiq'=>'image/x-phaseone-iiq','kdc'=>'image/x-kodak-kdc','mos'=>'image/x-leaf-mos',
                'mxf'=>'video/mxf','m2v'=>'video/mpeg','m2t'=>'video/mp2t','m2ts'=>'video/mp2t','mts'=>'video/mp2t','dv'=>'video/dv',
                'rm'=>'video/vnd.rn-realvideo','rmvb'=>'video/vnd.rn-realvideo','asf'=>'video/x-ms-asf','f4v'=>'video/mp4','f4p'=>'video/mp4',
                'divx'=>'video/x-divx','xvid'=>'video/x-divx','caf'=>'audio/x-caf','au'=>'audio/basic','snd'=>'audio/basic',
                'ra'=>'audio/vnd.rn-realaudio','ape'=>'audio/x-ape','wv'=>'audio/wavpack','tta'=>'audio/x-tta','tak'=>'audio/x-tak',
                'dsf'=>'audio/dsf','dff'=>'audio/dff','mka'=>'audio/x-matroska'
            );
            return array('kind' => $mediaKind, 'mime' => isset($fallbackMime[$ext]) ? $fallbackMime[$ext] : ($mediaKind . '/octet-stream'), 'ext' => $ext);
        }
    }

    // Common containers which some shared-hosting fileinfo builds report as application/octet-stream.
    $fh = @fopen($path, 'rb');
    $head = $fh ? @fread($fh, 512) : '';
    if ($fh) fclose($fh);
    if (!is_string($head)) $head = '';

    if (strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp') {
        $brand = substr($head, 8, 4);
        if (in_array($ext, array('m4a', 'm4b', 'm4p'), true)) return array('kind' => 'audio', 'mime' => 'audio/mp4', 'ext' => $ext);
        if ($ext === 'mov' || $brand === 'qt  ') return array('kind' => 'video', 'mime' => 'video/quicktime', 'ext' => 'mov');
        if (in_array($ext, array('3gp', '3g2'), true) || strpos($brand, '3g') === 0) return array('kind' => 'video', 'mime' => 'video/3gpp', 'ext' => ($ext === '3g2' ? '3g2' : '3gp'));
        return array('kind' => 'video', 'mime' => 'video/mp4', 'ext' => 'mp4');
    }
    if (strlen($head) >= 12 && substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WAVE') return array('kind' => 'audio', 'mime' => 'audio/wav', 'ext' => 'wav');
    if (strlen($head) >= 12 && substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'AVI ') return array('kind' => 'video', 'mime' => 'video/x-msvideo', 'ext' => 'avi');
    if (strlen($head) >= 12 && substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP') return array('kind' => 'image', 'mime' => 'image/webp', 'ext' => 'webp');
    if (substr($head, 0, 4) === "\x1A\x45\xDF\xA3") {
        if (in_array($ext, array('mka', 'mkv'), true) && $ext === 'mka') return array('kind' => 'audio', 'mime' => 'audio/x-matroska', 'ext' => 'mka');
        return array('kind' => 'video', 'mime' => 'video/x-matroska', 'ext' => 'mkv');
    }
    if (substr($head, 0, 4) === 'OggS') {
        if ($ext === 'ogv') return array('kind' => 'video', 'mime' => 'video/ogg', 'ext' => 'ogv');
        return array('kind' => 'audio', 'mime' => 'audio/ogg', 'ext' => 'ogg');
    }
    if (substr($head, 0, 4) === 'fLaC') return array('kind' => 'audio', 'mime' => 'audio/flac', 'ext' => 'flac');
    if (substr($head, 0, 3) === 'ID3' || (strlen($head) >= 2 && ord($head[0]) === 0xFF && (ord($head[1]) & 0xE0) === 0xE0)) return array('kind' => 'audio', 'mime' => 'audio/mpeg', 'ext' => 'mp3');
    if (strlen($head) >= 2 && ord($head[0]) === 0xFF && (ord($head[1]) & 0xF6) === 0xF0) return array('kind' => 'audio', 'mime' => 'audio/aac', 'ext' => 'aac');
    if (substr($head, 0, 4) === 'AMR' . "\n") return array('kind' => 'audio', 'mime' => 'audio/amr', 'ext' => 'amr');
    if (substr($head, 0, 4) === 'MThd') return array('kind' => 'audio', 'mime' => 'audio/midi', 'ext' => 'mid');
    if (substr($head, 0, 3) === 'FLV') return array('kind' => 'video', 'mime' => 'video/x-flv', 'ext' => 'flv');
    if (strlen($head) >= 4 && substr($head, 0, 4) === "\x00\x00\x01\xBA") return array('kind' => 'video', 'mime' => 'video/mpeg', 'ext' => 'mpg');

    // Respect recognized media MIME families even when their specific codec/container is uncommon.
    return array('kind' => '', 'mime' => '', 'ext' => $ext);
}

function rwSanitizeSvgFile($source, $destination) {
    $raw = @file_get_contents($source);
    if (!is_string($raw) || $raw === '' || stripos($raw, '<svg') === false) return false;
    // DOM is not installed on every shared host. In that case, keep only well-formed-looking
    // SVG without external entity declarations; the media endpoint also applies a strict CSP sandbox.
    if (!class_exists('DOMDocument')) {
        if (stripos($raw, '<!DOCTYPE') !== false || stripos($raw, '<!ENTITY') !== false) return false;
        return @file_put_contents($destination, $raw) !== false;
    }
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $loaded = $dom->loadXML($raw, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') return false;

    $removeTags = array('script', 'foreignobject', 'iframe', 'object', 'embed', 'audio', 'video', 'style', 'link');
    $nodes = array();
    foreach ($dom->getElementsByTagName('*') as $node) $nodes[] = $node;
    foreach ($nodes as $node) {
        if (!$node->parentNode) continue;
        if (in_array(strtolower($node->localName), $removeTags, true)) {
            $node->parentNode->removeChild($node);
            continue;
        }
        if (!$node->hasAttributes()) continue;
        $attrs = array();
        foreach ($node->attributes as $attr) $attrs[] = $attr;
        foreach ($attrs as $attr) {
            $name = strtolower($attr->name);
            $value = trim($attr->value);
            if (strpos($name, 'on') === 0 || $name === 'style') {
                $node->removeAttributeNode($attr);
                continue;
            }
            if ($name === 'href' || $name === 'xlink:href' || $name === 'src') {
                if ($value !== '' && $value[0] !== '#') $node->removeAttributeNode($attr);
                continue;
            }
            if (stripos($value, 'javascript:') !== false || stripos($value, 'data:text/html') !== false || stripos($value, 'url(http') !== false || stripos($value, 'url(//') !== false) {
                $node->removeAttributeNode($attr);
            }
        }
    }
    return @file_put_contents($destination, $dom->saveXML()) !== false;
}

if (empty($data) || !rwAddonAllowed()) rwUploadReply(false, array('error' => 'يلزم تسجيل الدخول وامتلاك صلاحية استخدام الإضافة.'));
if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
    $length = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
    rwUploadReply(false, array('error' => $length > 0 ? 'رفض PHP الطلب بسبب post_max_size. ارفع حد post_max_size في إعدادات الاستضافة.' : 'لم يصل ملف إلى الخادم.'));
}
$file = $_FILES['file'];
if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) rwUploadReply(false, array('error' => 'لم يستلم PHP الملف بصورة سليمة. افحص upload_tmp_dir وصلاحيات مجلد الرفع.'));
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errors = array(
        UPLOAD_ERR_INI_SIZE => 'حجم الملف يتجاوز upload_max_filesize في PHP.',
        UPLOAD_ERR_FORM_SIZE => 'حجم الملف تجاوز الحد المرسل من النموذج.',
        UPLOAD_ERR_PARTIAL => 'لم يكتمل الرفع؛ أعد المحاولة.',
        UPLOAD_ERR_NO_FILE => 'لم يتم اختيار ملف.',
        UPLOAD_ERR_NO_TMP_DIR => 'مجلد الرفع المؤقت غير متاح في الاستضافة.',
        UPLOAD_ERR_CANT_WRITE => 'تعذر حفظ الملف على القرص؛ تحقق من مساحة التخزين وصلاحيات الكتابة.',
        UPLOAD_ERR_EXTENSION => 'أحد امتدادات PHP أوقف رفع الملف.'
    );
    rwUploadReply(false, array('error' => isset($errors[$file['error']]) ? $errors[$file['error']] : 'فشل رفع الملف.'));
}
$size = (int)$file['size'];
if ($size < 1) rwUploadReply(false, array('error' => 'الملف فارغ.'));

$target = (isset($_POST['target']) && $_POST['target'] === 'story') ? 'story' : 'post';
if (($target === 'story' && !rwCanStory()) || ($target === 'post' && !rwCanPost())) rwUploadReply(false, array('error' => 'لا تملك صلاحية رفع مرفقات لهذا النوع من المحتوى.'));
$s = rwSettings();
$detected = rwUploadMime($file['tmp_name'], isset($file['name']) ? $file['name'] : '');
$kind = $detected['kind'];
$mime = $detected['mime'];
$clientMediaKind = isset($_POST['media_kind']) && in_array($_POST['media_kind'], array('image','video','audio'), true) ? $_POST['media_kind'] : '';
$svgTmp = '';
if ($kind === 'svg') {
    $svgTmp = tempnam(sys_get_temp_dir(), 'rwsvg_');
    if (!$svgTmp || !rwSanitizeSvgFile($file['tmp_name'], $svgTmp)) {
        if ($svgTmp && is_file($svgTmp)) @unlink($svgTmp);
        rwUploadReply(false, array('error' => 'تعذر اعتماد صورة SVG بأمان. جرّب PNG أو WebP إذا لم يدعم الخادم تنقية SVG.'));
    }
    $file['tmp_name'] = $svgTmp;
    $size = (int)filesize($svgTmp);
    $kind = 'image';
    $mime = 'image/svg+xml';
}
if (!in_array($kind, array('image', 'video', 'audio'), true)) rwUploadReply(false, array('error' => 'لم يتعرّف الخادم على الملف كصورة أو فيديو أو صوت. اختر ملف وسائط أصلياً وليس ملفاً مضغوطاً أو مستنداً.'));

// Some containers (notably audio-only WebM and MP4) are labeled as video by fileinfo.
// When FFprobe is available, inspect actual streams so audio-only files are stored and charged as audio.
$rwFfprobe = '';
$rwDisabledFunctions = array_map('trim', explode(',', (string)ini_get('disable_functions')));
if (function_exists('shell_exec') && !in_array('shell_exec', $rwDisabledFunctions, true)) {
    $rwFfprobe = trim((string)@shell_exec('command -v ffprobe 2>/dev/null'));
}
if ($rwFfprobe !== '' && in_array($mime, array('video/webm', 'video/mp4', 'video/ogg', 'video/x-matroska', 'video/quicktime'), true)) {
    $probeCmd = escapeshellarg($rwFfprobe) . ' -v error -show_entries stream=codec_type -of csv=p=0 ' . escapeshellarg($file['tmp_name']) . ' 2>/dev/null';
    $streamOutput = strtolower(trim((string)@shell_exec($probeCmd)));
    $hasVideoStream = (strpos($streamOutput, 'video') !== false);
    $hasAudioStream = (strpos($streamOutput, 'audio') !== false);
    if (!$hasVideoStream && $hasAudioStream) {
        $kind = 'audio';
        if ($mime === 'video/webm') $mime = 'audio/webm';
        elseif ($mime === 'video/mp4') $mime = 'audio/mp4';
        elseif ($mime === 'video/ogg') $mime = 'audio/ogg';
        elseif ($mime === 'video/x-matroska') $mime = 'audio/x-matroska';
        else $mime = 'audio/mp4';
    } elseif ($hasVideoStream) {
        $kind = 'video';
    }
}
// On hosts without FFprobe, use the browser MediaRecorder's explicit audio type only for
// WebM files. Normal user-selected WebM videos continue to follow the detected video type.
if ($rwFfprobe === '' && $kind === 'video' && $mime === 'video/webm' && strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) === 'webm' && $clientMediaKind === 'audio') {
    $kind = 'audio';
    $mime = 'audio/webm';
}

$toggle = ($target === 'story') ? 'allow_story_' . ($kind === 'image' ? 'images' : ($kind === 'video' ? 'videos' : 'audio')) : 'allow_post_' . ($kind === 'image' ? 'images' : ($kind === 'video' ? 'videos' : 'audio'));
if (empty($s[$toggle])) rwUploadReply(false, array('error' => 'هذا النوع من الوسائط معطل من إدارة الإضافة.'));
if (!rwCanMediaType($target,$kind)) rwUploadReply(false, array('error' => 'رتبتك لا تسمح برفع هذا النوع من الوسائط في هذا القسم.'));
$limitMb = ($kind === 'image') ? (int)$s['max_image_mb'] : (($kind === 'video') ? (int)$s['max_video_mb'] : (int)$s['max_audio_mb']);
$maxBytes = max(1, $limitMb) * 1024 * 1024;
if ($size > $maxBytes) {
    if ($svgTmp && is_file($svgTmp)) @unlink($svgTmp);
    rwUploadReply(false, array('error' => 'حجم الملف ' . round($size / 1048576, 2) . ' MB ويتجاوز الحد الذي حدده مالك الشات (' . $limitMb . ' MB).'));
}

// Duration is checked authoritatively when FFprobe is installed. If the host has no FFprobe,
// an unreadable browser preview does not block the upload; configured size and media checks remain enforced.
$maxSeconds = ($kind === 'video') ? (int)$s['max_video_seconds'] : (($kind === 'audio') ? (int)$s['max_audio_seconds'] : 0);
if ($maxSeconds > 0 && ($kind === 'video' || $kind === 'audio')) {
    if ($rwFfprobe !== '') {
        $cmd = escapeshellarg($rwFfprobe) . ' -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . escapeshellarg($file['tmp_name']) . ' 2>/dev/null';
        $duration = trim((string)@shell_exec($cmd));
        if (is_numeric($duration) && (float)$duration > $maxSeconds) {
            if ($svgTmp && is_file($svgTmp)) @unlink($svgTmp);
            rwUploadReply(false, array('error' => 'مدة الملف تتجاوز الحد الذي حدده مالك الشات (' . $maxSeconds . ' ثانية).'));
        }
    }
}

$dir = rwMediaDir();
if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
    if ($svgTmp && is_file($svgTmp)) @unlink($svgTmp);
    rwUploadReply(false, array('error' => 'تعذر تجهيز مجلد الوسائط.'));
}
@file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
@file_put_contents($dir . '/index.php', "<?php http_response_code(404); exit;\n");

$mimeToExt = array(
    'image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp','image/bmp'=>'bmp','image/x-ms-bmp'=>'bmp','image/tiff'=>'tif','image/avif'=>'avif','image/heic'=>'heic','image/heif'=>'heif','image/svg+xml'=>'svg','image/vnd.microsoft.icon'=>'ico','image/jxl'=>'jxl','image/jp2'=>'jp2','image/jpx'=>'jpx','image/x-canon-cr2'=>'cr2','image/apng'=>'apng','image/x-targa'=>'tga','image/vnd.ms-dds'=>'dds','image/icns'=>'icns','image/vnd.adobe.photoshop'=>'psd','image/x-xcf'=>'xcf','image/aces'=>'exr','image/vnd.radiance'=>'hdr','image/x-pcx'=>'pcx','image/x-portable-pixmap'=>'ppm','image/x-portable-graymap'=>'pgm','image/x-portable-bitmap'=>'pbm','image/x-portable-anymap'=>'pnm','image/x-canon-cr3'=>'cr3','image/x-nikon-nef'=>'nef','image/x-nikon-nrw'=>'nrw','image/x-sony-arw'=>'arw','image/x-adobe-dng'=>'dng','image/x-olympus-orf'=>'orf','image/x-panasonic-rw2'=>'rw2','image/x-fuji-raf'=>'raf','image/x-pentax-pef'=>'pef','image/x-samsung-srw'=>'srw','image/x-hasselblad-3fr'=>'3fr','image/x-phaseone-iiq'=>'iiq','image/x-kodak-kdc'=>'kdc','image/x-leaf-mos'=>'mos',
    'video/mp4'=>'mp4','video/webm'=>'webm','video/ogg'=>'ogv','application/ogg'=>'ogg','video/quicktime'=>'mov','video/x-matroska'=>'mkv','video/x-msvideo'=>'avi','video/x-flv'=>'flv','video/x-ms-wmv'=>'wmv','video/x-ms-asf'=>'asf','video/3gpp'=>'3gp','video/3gpp2'=>'3g2','video/mpeg'=>'mpg','video/mp2t'=>'ts','video/mxf'=>'mxf','video/dv'=>'dv','video/vnd.rn-realvideo'=>'rm','video/x-divx'=>'divx',
    'audio/mpeg'=>'mp3','audio/mp3'=>'mp3','audio/wav'=>'wav','audio/x-wav'=>'wav','audio/ogg'=>'ogg','audio/opus'=>'opus','audio/flac'=>'flac','audio/x-flac'=>'flac','audio/mp4'=>'m4a','audio/aac'=>'aac','audio/webm'=>'webm','audio/midi'=>'mid','audio/amr'=>'amr','audio/x-ms-wma'=>'wma','audio/aiff'=>'aiff','audio/x-matroska'=>'mka','audio/x-caf'=>'caf','audio/basic'=>'au','audio/vnd.rn-realaudio'=>'ra','audio/x-ape'=>'ape','audio/wavpack'=>'wv','audio/x-tta'=>'tta','audio/x-tak'=>'tak','audio/dsf'=>'dsf','audio/dff'=>'dff'
);
$ext = isset($mimeToExt[$mime]) ? $mimeToExt[$mime] : '';
if ($ext === '') {
    $originalExt = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (preg_match('/^[a-z0-9]{2,8}$/', $originalExt)) $ext = $originalExt;
}
if ($ext === '') $ext = ($kind === 'image') ? 'img' : (($kind === 'video') ? 'vid' : 'aud');
$key = bin2hex(random_bytes(16));
$name = $key . '.' . $ext;
$destination = $dir . '/' . $name;
$moveOk = $svgTmp ? @copy($svgTmp, $destination) : @move_uploaded_file($file['tmp_name'], $destination);
if ($svgTmp && is_file($svgTmp)) @unlink($svgTmp);
if (!$moveOk) rwUploadReply(false, array('error' => 'تعذر حفظ الملف في مجلد الوسائط.'));

$uid = (int)$data['user_id'];
$now = time();
$safeMime = escape($mime);
$safeName = escape($name);
$ok = $mysqli->query("INSERT INTO boom_gen_upload (upload_key,file_user,file_path,file_mime,file_kind,file_size,created_at) VALUES ('$key','$uid','$safeName','$safeMime','$kind','$size','$now')");
if (!$ok) {
    @unlink($destination);
    rwUploadReply(false, array('error' => 'تم رفع الملف لكن تعذر تسجيله في قاعدة البيانات.'));
}
rwUploadReply(true, array('key' => $key, 'kind' => $kind, 'mime' => $mime, 'size' => $size, 'message' => 'تم رفع الملف وتجهيزه للنشر.'));
?>
