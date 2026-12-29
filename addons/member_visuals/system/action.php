<?php
$load_addons = 'member_visuals';
require('../../../system/config_addons.php');
require_once __DIR__ . '/helpers.php';

header('Content-Type: application/json; charset=utf-8');
function mvReply($success, $message = '', $extra = []){
    echo json_encode(array_merge(['success' => (bool)$success, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    die();
}
function mvInt($value, $min, $max, $fallback){
    $n = filter_var($value, FILTER_VALIDATE_INT);
    if($n === false){ return $fallback; }
    return max($min, min($max, (int)$n));
}
function mvAllowedPlaces(){
    return ['chat','private','comments','online','news','friendwall','profile','message','commands','categories','other'];
}
function mvRank($rank){
    $rank = (int)$rank;
    return ($rank > 0 && validRank($rank) && $rank != 999) ? $rank : false;
}
function mvCleanSvg($source){
    if(class_exists('DOMDocument')){
        $old = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $loaded = $dom->loadXML($source, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        if(!$loaded || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg'){
            return false;
        }
        $removeTags = ['script','style','foreignobject','iframe','object','embed','audio','video','animate','animatetransform','set'];
        $nodes = [];
        foreach($dom->getElementsByTagName('*') as $node){ $nodes[] = $node; }
        foreach($nodes as $node){
            if(in_array(strtolower($node->localName), $removeTags, true)){
                if($node->parentNode){ $node->parentNode->removeChild($node); }
                continue;
            }
            if(!$node->hasAttributes()){ continue; }
            $attrs = [];
            foreach($node->attributes as $attr){ $attrs[] = $attr->name; }
            foreach($attrs as $name){
                $value = trim($node->getAttribute($name));
                $lower = strtolower($name);
                if(strpos($lower, 'on') === 0 || ($lower === 'style' && preg_match('/url\s*\(|expression\s*\(/i', $value))){
                    $node->removeAttribute($name);
                }
                else if(in_array($lower, ['href','xlink:href','src'], true) && $value !== '' && $value[0] !== '#'){
                    $node->removeAttribute($name);
                }
            }
        }
        return $dom->saveXML($dom->documentElement);
    }
    // Minimal fallback for hosts without ext-dom: strip executable/external SVG features before saving.
    $source = preg_replace('/<!DOCTYPE[\s\S]*?>/i', '', $source);
    $source = preg_replace('/<\s*(script|foreignObject|iframe|object|embed|audio|video|animate|animateTransform|set)\b[\s\S]*?<\s*\/\s*\1\s*>/i', '', $source);
    $source = preg_replace('/<\s*(script|foreignObject|iframe|object|embed|audio|video|animate|animateTransform|set)\b[^>]*\/\s*>/i', '', $source);
    $source = preg_replace('/\s+on[a-z0-9_-]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $source);
    $source = preg_replace('/\s+(href|xlink:href|src)\s*=\s*("(?!#)[^"]*"|\'(?!#)[^\']*\')/i', '', $source);
    $source = preg_replace('/\s+style\s*=\s*("[^"]*(?:url\s*\(|expression\s*\()[^"]*"|\'[^\']*(?:url\s*\(|expression\s*\()[^\']*\')/i', '', $source);
    $source = preg_replace('/<\s*style\b[^>]*>[\s\S]*?<\s*\/\s*style\s*>/i', '', $source);
    if(!preg_match('/^\s*(?:<\?xml[^>]*>\s*)?<svg\b/i', $source)){
        return false;
    }
    return $source;
}
function mvStoreUploadedImage($file){
    if(!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK){
        return false;
    }
    if($file['size'] <= 0 || $file['size'] > 12 * 1024 * 1024){
        return false;
    }
    $original = basename($file['name']);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $allowedExt = ['jpg','jpeg','png','gif','webp','bmp','avif','svg'];
    if(!in_array($ext, $allowedExt, true)){
        return false;
    }
    if(!class_exists('finfo')){ return false; }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensionMimes = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'bmp' => ['image/bmp','image/x-ms-bmp'],
        'avif' => ['image/avif'],
        'svg' => ['image/svg+xml'],
    ];
    if(!isset($extensionMimes[$ext]) || !in_array($mime, $extensionMimes[$ext], true)){
        return false;
    }
    if($mime === 'image/svg+xml'){
        if($file['size'] > 2 * 1024 * 1024 || !class_exists('DOMDocument')){ return false; }
        $svg = mvCleanSvg(file_get_contents($file['tmp_name']));
        if($svg === false){ return false; }
        $tmp = tempnam(sys_get_temp_dir(), 'mvsvg');
        if($tmp === false || file_put_contents($tmp, $svg) === false){ return false; }
        $sourcePath = $tmp;
    }
    else {
        // finfo MIME plus a strict extension/MIME map validates the raster file
        // without rejecting formats (such as AVIF) unsupported by local GD.
        $sourcePath = $file['tmp_name'];
    }
    $dir = BOOM_PATH . '/addons/member_visuals/files/uploads';
    if(!is_dir($dir) && !mkdir($dir, 0755, true)){
        if(isset($tmp)){ @unlink($tmp); }
        return false;
    }
    try{ $newName = bin2hex(random_bytes(16)) . '.' . $ext; }
    catch(Exception $e){ $newName = md5(uniqid('', true)) . '.' . $ext; }
    $destination = $dir . '/' . $newName;
    $moved = ($sourcePath === $file['tmp_name']) ? move_uploaded_file($sourcePath, $destination) : rename($sourcePath, $destination);
    if(isset($tmp) && file_exists($tmp)){ @unlink($tmp); }
    if(!$moved){ return false; }
    $title = pathinfo($original, PATHINFO_FILENAME);
    $title = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $title));
    if($title === ''){ $title = 'صورة جديدة'; }
    if(function_exists('mb_substr')){ $title = mb_substr($title, 0, 250, 'UTF-8'); }
    else { $title = substr($title, 0, 250); }
    return ['file' => $newName, 'title' => $title];
}

if(!boomRank(100)){
    mvReply(false, 'هذه العملية متاحة للمالك صاحب الرتبة 100 فقط.');
}
$action = isset($_POST['mv_action']) ? trim($_POST['mv_action']) : '';

if($action === 'upload'){
    $type = isset($_POST['visual_type']) ? $_POST['visual_type'] : '';
    if(!in_array($type, ['frame','background'], true)){
        mvReply(false, 'نوع الملف غير صالح.');
    }
    $uploaded = mvStoreUploadedImage($_FILES['visual_file'] ?? []);
    if(!$uploaded){
        mvReply(false, 'تعذر رفع الصورة. استخدم ملف صورة صالحاً بصيغة مدعومة وبحجم لا يتجاوز 12 ميجابايت.');
    }
    $now = time();
    $visualTitle = $uploaded['title'];
    $visualFile = $uploaded['file'];
    $stmt = $mysqli->prepare("INSERT INTO boom_member_visuals (visual_type, visual_name, visual_file, target_rank, places, sizes, settings, is_active, created_at, updated_at) VALUES (?, ?, ?, 0, NULL, NULL, NULL, 0, ?, ?)");
    if(!$stmt){ @unlink(BOOM_PATH . '/addons/member_visuals/files/uploads/' . $visualFile); mvReply(false, 'تعذر حفظ بيانات الصورة.'); }
    $stmt->bind_param('sssii', $type, $visualTitle, $visualFile, $now, $now);
    $ok = $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    if(!$ok){ @unlink(BOOM_PATH . '/addons/member_visuals/files/uploads/' . $uploaded['file']); mvReply(false, 'تعذر حفظ بيانات الصورة.'); }
    mvReply(true, 'تم رفع الصورة.', ['asset' => ['id' => (int)$id, 'type' => $type, 'name' => $uploaded['title'], 'file' => 'addons/member_visuals/files/uploads/' . rawurlencode($uploaded['file']), 'rank' => 0, 'active' => 0, 'places' => [], 'sizes' => []]]);
}

if($action === 'save_frame' || $action === 'save_background'){
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $rank = mvRank($_POST['rank'] ?? 0);
    if($id < 1 || $rank === false){ mvReply(false, 'اختر رتبة صحيحة.'); }
    $type = ($action === 'save_frame') ? 'frame' : 'background';
    $idSafe = (int)$id;
    $check = $mysqli->query("SELECT visual_id FROM boom_member_visuals WHERE visual_id = '$idSafe' AND visual_type = '$type' LIMIT 1");
    if(!$check || !$check->num_rows){ mvReply(false, 'العنصر غير موجود في المكتبة.'); }
    if($type === 'frame'){
        $rawPlaces = json_decode($_POST['places'] ?? '{}', true);
        $rawSizes = json_decode($_POST['sizes'] ?? '{}', true);
        if(!is_array($rawPlaces) || !is_array($rawSizes)){ mvReply(false, 'إعدادات المواضع غير صالحة.'); }
        $places = [];
        foreach(mvAllowedPlaces() as $place){ if(!empty($rawPlaces[$place])){ $places[$place] = 1; } }
        if(empty($places)){ mvReply(false, 'حدد موضع ظهور واحداً على الأقل.'); }
        $sizes = [];
        foreach(mvAllowedPlaces() as $place){ $sizes[$place] = mvInt($rawSizes[$place] ?? 120, 70, 180, 120); }
        $placesJson = json_encode($places, JSON_UNESCAPED_UNICODE);
        $sizesJson = json_encode($sizes, JSON_UNESCAPED_UNICODE);
        $now = time();
        if(!$mysqli->begin_transaction()){ mvReply(false, 'تعذر بدء حفظ إعدادات الإطار.'); }
        $stmt = $mysqli->prepare("UPDATE boom_member_visuals SET is_active = 0 WHERE visual_type = 'frame' AND target_rank = ? AND visual_id <> ?");
        if(!$stmt){ $mysqli->rollback(); mvReply(false, 'تعذر تجهيز حفظ الإطار.'); }
        $stmt->bind_param('ii', $rank, $id);
        $ok = $stmt->execute();
        $stmt->close();
        if(!$ok){ $mysqli->rollback(); mvReply(false, 'تعذر تحديث الإطار السابق للرتبة.'); }
        $stmt = $mysqli->prepare("UPDATE boom_member_visuals SET target_rank = ?, places = ?, sizes = ?, is_active = 1, updated_at = ? WHERE visual_id = ? AND visual_type = 'frame'");
        if(!$stmt){ $mysqli->rollback(); mvReply(false, 'تعذر تجهيز إعدادات الإطار.'); }
        $stmt->bind_param('issii', $rank, $placesJson, $sizesJson, $now, $id);
        $ok = $stmt->execute(); $stmt->close();
        if($ok && $mysqli->commit()){ } else { $mysqli->rollback(); mvReply(false, 'تعذر حفظ إعدادات الإطار.'); }
        mvReply(true, 'تم تفعيل الإطار.', ['asset' => ['id'=>$id,'type'=>'frame','rank'=>$rank,'active'=>1,'places'=>$places,'sizes'=>$sizes]]);
    }
    else {
        $now = time();
        if(!$mysqli->begin_transaction()){ mvReply(false, 'تعذر بدء حفظ إعدادات الخلفية.'); }
        $stmt = $mysqli->prepare("UPDATE boom_member_visuals SET is_active = 0 WHERE visual_type = 'background' AND target_rank = ? AND visual_id <> ?");
        if(!$stmt){ $mysqli->rollback(); mvReply(false, 'تعذر تجهيز حفظ الخلفية.'); }
        $stmt->bind_param('ii', $rank, $id);
        $ok = $stmt->execute();
        $stmt->close();
        if(!$ok){ $mysqli->rollback(); mvReply(false, 'تعذر تحديث الخلفية السابقة للرتبة.'); }
        $stmt = $mysqli->prepare("UPDATE boom_member_visuals SET target_rank = ?, is_active = 1, updated_at = ? WHERE visual_id = ? AND visual_type = 'background'");
        if(!$stmt){ $mysqli->rollback(); mvReply(false, 'تعذر تجهيز إعدادات الخلفية.'); }
        $stmt->bind_param('iii', $rank, $now, $id);
        $ok = $stmt->execute(); $stmt->close();
        if($ok && $mysqli->commit()){ } else { $mysqli->rollback(); mvReply(false, 'تعذر حفظ إعدادات الخلفية.'); }
        mvReply(true, 'تم تفعيل الخلفية.', ['asset' => ['id'=>$id,'type'=>'background','rank'=>$rank,'active'=>1]]);
    }
}


if($action === 'save_background_color'){
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $rank = mvRank($_POST['rank'] ?? 0);
    $color = mvCleanBackgroundValue($_POST['color'] ?? '');
    if($rank === false){ mvReply(false, 'اختر رتبة صحيحة.'); }
    if($color === false){ mvReply(false, 'أدخل قيمة CSS صحيحة للون أو التدرج، مثل #1A2B3C أو rgba(20,40,60,.7) أو linear-gradient(135deg,#222,#777).'); }
    $fileStored = '';
    if($id > 0){
        $check = $mysqli->prepare("SELECT visual_file FROM boom_member_visuals WHERE visual_id = ? AND visual_type = 'background_color' LIMIT 1");
        if(!$check){ mvReply(false, 'تعذر التحقق من عنصر اللون.'); }
        $check->bind_param('i', $id);
        if(!$check->execute()){ $check->close(); mvReply(false, 'تعذر قراءة عنصر اللون.'); }
        $check->store_result();
        if($check->num_rows < 1){ $check->close(); mvReply(false, 'كود اللون غير موجود في المكتبة.'); }
        $check->bind_result($fileStored);
        $check->fetch();
        $check->close();
    }
    $settings = json_encode(['color'=>$color], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $name = function_exists('mb_substr') ? mb_substr($color, 0, 250, 'UTF-8') : substr($color, 0, 250);
    $empty = '';
    $now = time();
    if(!$mysqli->begin_transaction()){ mvReply(false, 'تعذر بدء حفظ لون البطاقة.'); }
    $stmt = $mysqli->prepare("UPDATE boom_member_visuals SET is_active = 0 WHERE visual_type = 'background_color' AND target_rank = ? AND visual_id <> ?");
    if(!$stmt){ $mysqli->rollback(); mvReply(false, 'تعذر تجهيز حفظ لون البطاقة.'); }
    $stmt->bind_param('ii', $rank, $id);
    $deactivateOk = $stmt->execute();
    $stmt->close();
    if(!$deactivateOk){ $mysqli->rollback(); mvReply(false, 'تعذر تحديث لون البطاقة السابق للرتبة.'); }
    if($id > 0){
        // Keep a bundled color-texture file (if present) attached to this library card.
        $stmt = $mysqli->prepare("UPDATE boom_member_visuals SET visual_name = ?, target_rank = ?, settings = ?, is_active = 1, updated_at = ? WHERE visual_id = ? AND visual_type = 'background_color'");
        if($stmt){ $stmt->bind_param('sisii', $name, $rank, $settings, $now, $id); $ok = $stmt->execute(); $stmt->close(); }
        else { $ok = false; }
    }
    else {
        $type = 'background_color';
        $stmt = $mysqli->prepare("INSERT INTO boom_member_visuals (visual_type, visual_name, visual_file, target_rank, settings, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 1, ?, ?)");
        if($stmt){ $stmt->bind_param('sssisii', $type, $name, $empty, $rank, $settings, $now, $now); $ok = $stmt->execute(); $id = (int)$stmt->insert_id; $stmt->close(); }
        else { $ok = false; }
    }
    if(!$ok){ $mysqli->rollback(); mvReply(false, 'تعذر حفظ كود اللون.'); }
    if(!$mysqli->commit()){ $mysqli->rollback(); mvReply(false, 'تعذر إتمام حفظ لون بطاقة المتصلين.'); }
    mvReply(true, 'تم حفظ كود اللون أو التدرج وتفعيله.', ['asset'=>['id'=>$id,'type'=>'background_color','name'=>$name,'file'=>mvAssetUrl($fileStored),'color'=>$color,'rank'=>$rank,'active'=>1,'places'=>[],'sizes'=>[]]]);
}

if($action === 'save_level'){
    $settings = [
        'size' => mvInt($_POST['size'] ?? 18, 10, 36, 18),
        'radius' => mvInt($_POST['radius'] ?? 8, 0, 24, 8),
        'offset_y' => mvInt($_POST['offset_y'] ?? -4, -18, 18, -4),
        'background_opacity' => mvInt($_POST['background_opacity'] ?? 40, 0, 100, 40),
        'number_color' => '#ffffff',
    ];
    $color = isset($_POST['number_color']) ? strtolower(trim($_POST['number_color'])) : '#ffffff';
    if(preg_match('/^#[0-9a-f]{6}$/', $color)){ $settings['number_color'] = $color; }
    $json = json_encode($settings, JSON_UNESCAPED_UNICODE);
    $q = $mysqli->query("SELECT visual_id FROM boom_member_visuals WHERE visual_type = 'level_badge' ORDER BY visual_id ASC LIMIT 1");
    $now = time();
    if(!$q){ mvReply(false, 'تعذر قراءة إعدادات شارة المستوى.'); }
    if($q->num_rows){
        $row = $q->fetch_assoc(); $id = (int)$row['visual_id'];
        $stmt = $mysqli->prepare("UPDATE boom_member_visuals SET settings = ?, updated_at = ? WHERE visual_id = ?");
        if(!$stmt){ mvReply(false, 'تعذر تجهيز حفظ إعدادات الشارة.'); }
        $stmt->bind_param('sii', $json, $now, $id); $ok = $stmt->execute(); $stmt->close();
    }
    else {
        $type = 'level_badge'; $name = 'إعدادات شارة المستوى'; $empty = ''; $zero = 0;
        $stmt = $mysqli->prepare("INSERT INTO boom_member_visuals (visual_type, visual_name, visual_file, target_rank, settings, is_active, created_at, updated_at) VALUES (?, ?, ?, 0, ?, 1, ?, ?)");
        if(!$stmt){ mvReply(false, 'تعذر تجهيز حفظ إعدادات الشارة.'); }
        $stmt->bind_param('ssssii', $type, $name, $empty, $json, $now, $now); $ok = $stmt->execute(); $stmt->close();
    }
    if(!$ok){ mvReply(false, 'تعذر حفظ إعدادات الشارة.'); }
    mvReply(true, 'تم حفظ إعدادات شارة المستوى.');
}

if($action === 'unassign'){
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if($id < 1){ mvReply(false, 'العنصر غير صالح لإلغاء التثبيت.'); }
    $stmt = $mysqli->prepare("SELECT visual_type, target_rank FROM boom_member_visuals WHERE visual_id = ? AND visual_type IN ('frame','background_color') AND is_active = 1 LIMIT 1");
    if(!$stmt){ mvReply(false, 'تعذر تجهيز إلغاء التثبيت.'); }
    $stmt->bind_param('i', $id);
    if(!$stmt->execute()){ $stmt->close(); mvReply(false, 'تعذر قراءة العنصر المطلوب إلغاء تثبيته.'); }
    $stmt->store_result();
    if($stmt->num_rows < 1){ $stmt->close(); mvReply(false, 'العنصر غير مثبت حالياً على أي رتبة.'); }
    $stmt->bind_result($typeStored, $rankStored);
    $stmt->fetch();
    $stmt->close();
    $stmt = $mysqli->prepare("UPDATE boom_member_visuals SET is_active = 0, target_rank = 0, updated_at = ? WHERE visual_id = ? AND visual_type IN ('frame','background_color') AND is_active = 1");
    if(!$stmt){ mvReply(false, 'تعذر تجهيز تحديث حالة العنصر.'); }
    $now = time();
    $stmt->bind_param('ii', $now, $id);
    $ok = $stmt->execute();
    $changed = $stmt->affected_rows;
    $stmt->close();
    if(!$ok || $changed < 1){ mvReply(false, 'تعذر إلغاء تثبيت العنصر.'); }
    mvReply(true, ($typeStored === 'frame' ? 'تم إلغاء الإطار عن الرتبة ' : 'تم إلغاء اللون عن الرتبة ') . (int)$rankStored . ' مع الاحتفاظ به في المكتبة.', ['asset'=>['id'=>$id,'type'=>$typeStored,'rank'=>0,'active'=>0]]);
}

if($action === 'delete'){
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if($id < 1){ mvReply(false, 'العنصر غير صالح.'); }
    $stmt = $mysqli->prepare("SELECT visual_file, visual_type FROM boom_member_visuals WHERE visual_id = ? AND visual_type IN ('frame','background','background_color') LIMIT 1");
    if(!$stmt){ mvReply(false, 'تعذر تجهيز حذف العنصر.'); }
    $stmt->bind_param('i', $id);
    if(!$stmt->execute()){ $stmt->close(); mvReply(false, 'تعذر قراءة العنصر المطلوب حذفه.'); }
    $stmt->store_result();
    if($stmt->num_rows < 1){ $stmt->close(); mvReply(false, 'العنصر غير موجود.'); }
    $stmt->bind_result($fileStored, $typeStored);
    $stmt->fetch();
    $row = ['visual_file' => $fileStored, 'visual_type' => $typeStored];
    $stmt->close();
    if(strpos((string)$row['visual_file'], '@') === 0){ mvReply(false, 'هذا ملف مرفق أساسياً مع الإضافة ولا يمكن حذف ملفه من الحزمة.'); }
    $stmt = $mysqli->prepare("DELETE FROM boom_member_visuals WHERE visual_id = ? AND visual_type IN ('frame','background','background_color')");
    if(!$stmt){ mvReply(false, 'تعذر تجهيز حذف العنصر.'); }
    $stmt->bind_param('i', $id);
    $deleted = $stmt->execute();
    $stmt->close();
    if(!$deleted){ mvReply(false, 'تعذر حذف العنصر من قاعدة البيانات.'); }
    if(!empty($row['visual_file']) && strpos($row['visual_file'], '@') !== 0){
        $path = BOOM_PATH . '/addons/member_visuals/files/uploads/' . basename($row['visual_file']);
        if(is_file($path)){ @unlink($path); }
    }
    mvReply(true, 'تم حذف العنصر.');
}

mvReply(false, 'العملية غير معروفة.');
?>
