<?php
$load_addons = 'emoji_manager';
require('../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
if(!canManageAddons()){
 http_response_code(403);
 echo json_encode(array('ok'=>false, 'message'=>'لا تملك صلاحية إدارة الإضافة'), JSON_UNESCAPED_UNICODE);
 exit;
}
require_once __DIR__ . '/runtime.php';
$base = realpath(BOOM_PATH . '/emoticon');
$iconBase = BOOM_PATH . '/emoticon_icon';
if(!$base || !is_dir($base)){
 http_response_code(500);
 echo json_encode(array('ok'=>false, 'message'=>'مجلد الإيموجي الأصلي غير موجود'), JSON_UNESCAPED_UNICODE);
 exit;
}
function emj_out($ok, $message, $extra=array()){
 echo json_encode(array_merge(array('ok'=>(bool)$ok, 'message'=>$message), $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
 exit;
}
function emj_slug($s){
 $s = trim((string)$s);
 $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
 $slug = strtolower(preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string)$ascii));
 $slug = trim($slug, '_-');
 if($slug === ''){ $slug = 'group_' . substr(bin2hex(random_bytes(5)), 0, 8); }
 return substr($slug, 0, 40);
}
function emj_read($name, $fallback=array()){
 if(!in_array($name, array('categories','items'), true)){ return $fallback; }
 $path = __DIR__ . '/../data/' . $name . '.json';
 if(!is_file($path)){ return $fallback; }
 $value = json_decode((string)@file_get_contents($path), true);
 return is_array($value) ? $value : $fallback;
}
function emj_write($name, $data){
 if(!in_array($name, array('categories','items'), true)){ return false; }
 $path = __DIR__ . '/../data/' . $name . '.json';
 $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
 if($json === false){ return false; }
 $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
 if(file_put_contents($tmp, $json, LOCK_EX) === false){ return false; }
 if(!@rename($tmp, $path)){ @unlink($tmp); return false; }
 return true;
}
function emj_valid_slug($slug){
 return is_string($slug) && preg_match('/^[A-Za-z0-9_-]{1,48}$/', $slug);
}
function emj_folder($slug){
 global $base;
 if($slug === ''){ return $base; }
 if(!emj_valid_slug($slug)){ return false; }
 $path = $base . DIRECTORY_SEPARATOR . $slug;
 if(is_link($path) || !is_dir($path)){ return false; }
 $real = realpath($path);
 if(!$real || dirname($real) !== $base){ return false; }
 return $real;
}
function emj_key_parts($key){
 if(!is_string($key) || $key === '' || strlen($key) > 255 || strpos($key, "\0") !== false || strpos($key, '\\') !== false){ return false; }
 $parts = explode('/', $key);
 if(count($parts) > 2){ return false; }
 $file = array_pop($parts);
 if($file === '' || $file === '.' || $file === '..' || strpos($file, '..') !== false){ return false; }
 $folder = isset($parts[0]) ? $parts[0] : '';
 if($folder !== '' && !emj_valid_slug($folder)){ return false; }
 $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
 if(!in_array($ext, array('png','gif','webp','svg'), true)){ return false; }
 return array($folder, $file);
}
function emj_count($folder){
 $path = emj_folder($folder);
 if(!$path){ return 0; }
 $count = 0;
 foreach(scandir($path) as $file){
  if($file === '.' || $file === '..'){ continue; }
  if(is_file($path . '/' . $file) && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), array('png','gif','webp','svg'), true)){ $count++; }
 }
 return $count;
}
function emj_is_valid_raster($tmp, $ext){
 $info = @getimagesize($tmp);
 if(!$info || empty($info[0]) || empty($info[1]) || $info[0] > 4096 || $info[1] > 4096){ return false; }
 if(($info[0] * $info[1]) > 16777216){ return false; }
 $fi = function_exists('finfo_open') ? @finfo_open(FILEINFO_MIME_TYPE) : false;
 $mime = $fi ? @finfo_file($fi, $tmp) : ($info['mime'] ?? '');
 if($fi){ finfo_close($fi); }
 $expected = array('png'=>'image/png', 'gif'=>'image/gif', 'webp'=>'image/webp');
 $typeOk = false;
 if($ext === 'png'){ $typeOk = isset($info[2]) && $info[2] === IMAGETYPE_PNG; }
 elseif($ext === 'gif'){ $typeOk = isset($info[2]) && $info[2] === IMAGETYPE_GIF; }
 elseif($ext === 'webp'){ $typeOk = defined('IMAGETYPE_WEBP') && isset($info[2]) && $info[2] === IMAGETYPE_WEBP; }
 return $typeOk && isset($expected[$ext]) && $mime === $expected[$ext];
}
function emj_remove_tree($path){
 if(is_link($path) || is_file($path)){ return @unlink($path); }
 if(!is_dir($path)){ return true; }
 $ok = true;
 foreach(scandir($path) as $name){
  if($name === '.' || $name === '..'){ continue; }
  $child = $path . DIRECTORY_SEPARATOR . $name;
  if(is_dir($child) && !is_link($child)){ if(!emj_remove_tree($child)) $ok = false; }
  else { if(!@unlink($child)) $ok = false; }
 }
 return @rmdir($path) && $ok;
}

if($_SERVER['REQUEST_METHOD'] !== 'POST'){ emj_out(false, 'طريقة الطلب غير مسموحة'); }

if(isset($_POST['list_categories'])){
 $cats = emj_read('categories', array());
 $out = array();
 $allItems = emj_read('items', array());
 $out[] = array('slug'=>'', 'label'=>'الرئيسية', 'rank'=>0, 'sort_order'=>0, 'count'=>emj_count(''), 'icon'=>rtrim(BOOM_DOMAIN, '/').'/emoticon_icon/base_emo.png', 'can_delete'=>false);
 foreach(emojiManagerOrderedFolders() as $slug){
  $m = isset($cats[$slug]) && is_array($cats[$slug]) ? $cats[$slug] : array();
  $managed = !empty($m['managed_by_addon']);
  $canDelete = $managed;
  $path = emj_folder($slug);
  if($canDelete && $path){
   foreach(scandir($path) as $file){
    if($file === '.' || $file === '..'){ continue; }
    if(is_link($path.'/'.$file) || !is_file($path.'/'.$file)){ $canDelete = false; break; }
    $key = $slug . '/' . $file;
    if(empty($allItems[$key]['managed_by_addon'])){ $canDelete = false; break; }
   }
  }
  $out[] = array(
   'slug'=>$slug,
   'label'=>isset($m['label']) && $m['label'] !== '' ? $m['label'] : $slug,
   'rank'=>isset($m['rank']) ? (int)$m['rank'] : 0,
   'sort_order'=>isset($m['sort_order']) ? (int)$m['sort_order'] : 999999,
   'count'=>emj_count($slug),
   'icon'=>rtrim(BOOM_DOMAIN, '/').'/emoticon_icon/'.rawurlencode($slug).'.png',
   'can_delete'=>$canDelete
  );
 }
 emj_out(true, '', array('categories'=>$out));
}

if(isset($_POST['list_items'])){
 $folder = isset($_POST['folder']) ? (string)$_POST['folder'] : '*';
 if($folder === '*'){
  $folders = array_merge(array(''), emojiManagerOrderedFolders());
 } else {
  if($folder !== '' && !emj_valid_slug($folder)){ emj_out(false, 'القسم غير صالح'); }
  $folders = array($folder);
 }
 $items = emj_read('items', array());
 $out = array();
 foreach($folders as $f){
  $path = emj_folder($f);
  if(!$path){ continue; }
  foreach(scandir($path) as $file){
   if($file === '.' || $file === '..'){ continue; }
   $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
   if(!in_array($ext, array('png','gif','webp','svg'), true) || !is_file($path.'/'.$file)){ continue; }
   $key = ($f === '' ? '' : $f.'/') . $file;
   $meta = isset($items[$key]) && is_array($items[$key]) ? $items[$key] : array();
   $url = rtrim(BOOM_DOMAIN, '/') . '/emoticon/' . ($f === '' ? '' : rawurlencode($f).'/') . rawurlencode($file);
   $out[] = array('key'=>$key, 'file'=>$file, 'label'=>isset($meta['label']) ? $meta['label'] : pathinfo($file, PATHINFO_FILENAME), 'url'=>$url, 'managed'=>!empty($meta['managed_by_addon']));
  }
 }
 emj_out(true, '', array('items'=>$out));
}

if(isset($_POST['create_category'])){
 $label = trim((string)($_POST['label'] ?? ''));
 $rank = (int)($_POST['rank'] ?? 0);
 $sort = (int)($_POST['sort_order'] ?? 100);
 if($label === '' || mb_strlen($label) > 60 || $rank < 0 || $rank > 100 || $sort < 0 || $sort > 1000000){ emj_out(false, 'اسم القسم أو الرتبة أو الترتيب غير صالح'); }
 $slug = emj_slug($label);
 if(in_array($slug, array('base_emo', 'large_emoticons'), true)){ $slug .= '_' . substr(bin2hex(random_bytes(3)), 0, 6); }
 $dir = $base . DIRECTORY_SEPARATOR . $slug;
 if(file_exists($dir)){
  $slug .= '_' . substr(bin2hex(random_bytes(3)), 0, 6);
  $dir = $base . DIRECTORY_SEPARATOR . $slug;
 }
 if(!emj_valid_slug($slug) || file_exists($dir) || !@mkdir($dir, 0755)){ emj_out(false, 'تعذر إنشاء مجلد القسم'); }
 $cats = emj_read('categories', array());
 $cats[$slug] = array('label'=>$label, 'rank'=>$rank, 'sort_order'=>$sort, 'managed_by_addon'=>true);
 if(!emj_write('categories', $cats)){
  @rmdir($dir);
  emj_out(false, 'تعذر حفظ بيانات القسم؛ أُلغي إنشاء المجلد');
 }
 if(!is_dir($iconBase)){ @mkdir($iconBase, 0755, true); }
 $iconSaved = false;
 if(isset($_FILES['icon']) && ($_FILES['icon']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK){
  $tmp = $_FILES['icon']['tmp_name'];
  if(emj_is_valid_raster($tmp, 'png')){ $iconSaved = @move_uploaded_file($tmp, $iconBase.'/'.$slug.'.png'); }
 }
 if(!$iconSaved && is_file($iconBase.'/base_emo.png')){ @copy($iconBase.'/base_emo.png', $iconBase.'/'.$slug.'.png'); }
 emj_out(true, 'تم إنشاء القسم وحفظه. يمكن الآن رفع الإيموجيات إليه.', array('slug'=>$slug));
}

if(isset($_POST['change_icon'])){
 $slug = (string)($_POST['slug'] ?? '');
 $folder = emj_folder($slug);
 if(!$folder || !isset($_FILES['icon']) || ($_FILES['icon']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK){ emj_out(false, 'القسم أو ملف الأيقونة غير صالح'); }
 if(!emj_is_valid_raster($_FILES['icon']['tmp_name'], 'png')){ emj_out(false, 'الأيقونة يجب أن تكون صورة PNG سليمة'); }
 if(!is_dir($iconBase)){ @mkdir($iconBase, 0755, true); }
 if(!@move_uploaded_file($_FILES['icon']['tmp_name'], $iconBase.'/'.$slug.'.png')){ emj_out(false, 'تعذر حفظ الأيقونة'); }
 emj_out(true, 'تم تحديث أيقونة القسم');
}

if(isset($_POST['edit_category'])){
 $slug = (string)($_POST['slug'] ?? '');
 if($slug === '' || !emj_valid_slug($slug) || !emj_folder($slug)){ emj_out(false, 'القسم غير صالح'); }
 $label = trim((string)($_POST['label'] ?? ''));
 $rank = (int)($_POST['rank'] ?? 0);
 $sort = (int)($_POST['sort_order'] ?? 999999);
 if($label === '' || mb_strlen($label) > 60 || $rank < 0 || $rank > 100 || $sort < 0 || $sort > 1000000){ emj_out(false, 'البيانات غير صالحة'); }
 $cats = emj_read('categories', array());
 $old = isset($cats[$slug]) && is_array($cats[$slug]) ? $cats[$slug] : array();
 $cats[$slug] = array_merge($old, array('label'=>$label, 'rank'=>$rank, 'sort_order'=>$sort));
 emj_out(emj_write('categories', $cats), 'تم حفظ بيانات القسم');
}

if(isset($_POST['rename_item'])){
 $key = (string)($_POST['key'] ?? '');
 $label = trim((string)($_POST['label'] ?? ''));
 $parts = emj_key_parts($key);
 if(!$parts || $label === '' || mb_strlen($label) > 80){ emj_out(false, 'الاسم أو مسار الرمز غير صالح'); }
 list($folder, $file) = $parts;
 $path = emj_folder($folder);
 if(!$path || !is_file($path.'/'.$file) || is_link($path.'/'.$file)){ emj_out(false, 'الرمز غير موجود'); }
 $items = emj_read('items', array());
 $old = isset($items[$key]) && is_array($items[$key]) ? $items[$key] : array();
 $old['label'] = $label;
 emj_out(emj_write('items', $items), 'تم حفظ اسم العرض');
}

if(isset($_POST['delete_items'])){
 $keys = json_decode((string)($_POST['keys'] ?? ''), true);
 if(!is_array($keys) || count($keys) < 1 || count($keys) > 500){ emj_out(false, 'قائمة الحذف غير صالحة'); }
 $items = emj_read('items', array());
 $deleted = 0;
 $skipped = 0;
 foreach($keys as $key){
  $parts = emj_key_parts($key);
  if(!$parts){ $skipped++; continue; }
  list($folder, $file) = $parts;
  $path = emj_folder($folder);
  if(!$path || !is_file($path.'/'.$file) || is_link($path.'/'.$file) || empty($items[$key]['managed_by_addon'])){ $skipped++; continue; }
  if(@unlink($path.'/'.$file)){ $deleted++; unset($items[$key]); }
  else { $skipped++; }
 }
 $saved = emj_write('items', $items);
 emj_out($saved, 'تم حذف '.$deleted.' رمز مرفوع من خلال الإضافة، وتم تجاوز '.$skipped.' ملفاً أصلياً أو غير مملوك للإضافة', array('deleted'=>$deleted, 'skipped'=>$skipped));
}

if(isset($_POST['delete_category'])){
 $slug = (string)($_POST['slug'] ?? '');
 if($slug === '' || !emj_valid_slug($slug)){ emj_out(false, 'القسم غير صالح'); }
 $cats = emj_read('categories', array());
 if(empty($cats[$slug]['managed_by_addon'])){ emj_out(false, 'حمايةً للشات، لا يمكن حذف قسم أصلي. يمكن تعديل اسمه وأيقونته ورفع الإيموجيات إليه.'); }
 $path = emj_folder($slug);
 if(!$path){ emj_out(false, 'القسم غير موجود'); }
 $items = emj_read('items', array());
 foreach(scandir($path) as $file){
  if($file === '.' || $file === '..'){ continue; }
  if(is_link($path.'/'.$file) || !is_file($path.'/'.$file)){ emj_out(false, 'لم يُحذف القسم لأنه يحتوي مجلداً فرعياً أو رابطاً أو عنصراً غير معروف'); }
  $key = $slug.'/'.$file;
  if(empty($items[$key]['managed_by_addon'])){ emj_out(false, 'لم يُحذف القسم لأنه يحتوي ملفات غير مملوكة للإضافة'); }
 }
 if(!emj_remove_tree($path)){ emj_out(false, 'تعذر حذف القسم بالكامل؛ لم يتم حذف بياناته'); }
 foreach(array_keys($items) as $key){ if(strpos($key, $slug.'/') === 0){ unset($items[$key]); } }
 unset($cats[$slug]);
 $okItems = emj_write('items', $items);
 $okCats = emj_write('categories', $cats);
 @unlink($iconBase.'/'.$slug.'.png');
 emj_out($okItems && $okCats, 'تم حذف القسم الذي أنشأته الإضافة وملفاته فقط');
}

if(isset($_POST['upload_items'])){
 $folder = (string)($_POST['folder'] ?? '');
 $dest = emj_folder($folder);
 if(!$dest){ emj_out(false, 'القسم المحدد غير موجود'); }
 if(!isset($_FILES['emoji_files']) || !is_array($_FILES['emoji_files']['name'] ?? null)){ emj_out(false, 'لم يتم استلام ملفات الإيموجي'); }
 $names = $_FILES['emoji_files']['name'];
 $temps = $_FILES['emoji_files']['tmp_name'] ?? array();
 $errors = $_FILES['emoji_files']['error'] ?? array();
 if(count($names) < 1 || count($names) > 50){ emj_out(false, 'اختر من 1 إلى 50 ملفاً في العملية الواحدة'); }
 $label = trim((string)($_POST['label'] ?? ''));
 $items = emj_read('items', array());
 $done = 0; $failed = 0; $reasons = array(); $createdTargets = array();
 for($i=0; $i<count($names); $i++){
  $err = $errors[$i] ?? UPLOAD_ERR_NO_FILE;
  $tmp = $temps[$i] ?? '';
  if($err !== UPLOAD_ERR_OK || !$tmp || !is_uploaded_file($tmp)){ $failed++; $reasons['upload'] = true; continue; }
  $ext = strtolower(pathinfo((string)$names[$i], PATHINFO_EXTENSION));
  if(!in_array($ext, array('png','gif','webp'), true)){ $failed++; $reasons['format'] = true; continue; }
  // CodyChat's existing folder picker supports PNG/GIF. Its root picker also supports WebP.
  // Do not put WebP in subfolders, where the current native picker would not display it.
  if($ext === 'webp' && $folder !== ''){ $failed++; $reasons['webp_folder'] = true; continue; }
  $size = @filesize($tmp);
  if($size === false || $size > 15728640){ $failed++; $reasons['size'] = true; continue; }
  if(!emj_is_valid_raster($tmp, $ext)){ $failed++; $reasons['image'] = true; continue; }
  try { $stem = bin2hex(random_bytes(10)); }
  catch(Throwable $e){ $failed++; $reasons['random'] = true; continue; }
  $filename = $stem.'.'.$ext;
  $target = $dest.'/'.$filename;
  if(!@move_uploaded_file($tmp, $target)){ $failed++; $reasons['save'] = true; continue; }
  $createdTargets[] = $target;
  $key = ($folder === '' ? '' : $folder.'/').$filename;
  $items[$key] = array(
   'label'=>($label !== '' && count($names) === 1) ? $label : pathinfo((string)$names[$i], PATHINFO_FILENAME),
   'managed_by_addon'=>true
  );
  $done++;
 }
 $saved = emj_write('items', $items);
 if(!$saved){
  foreach($createdTargets as $created){ @unlink($created); }
  emj_out(false, 'تعذر حفظ بيانات الرفع؛ تم التراجع عن الملفات التي أُنشئت في هذه العملية', array('uploaded'=>0, 'failed'=>count($names)));
 }
 $message = 'تم رفع '.$done.' ملف، وتعذر رفع '.$failed;
 if(isset($reasons['webp_folder'])){ $message .= '. WebP مسموح في الرئيسية فقط حتى لا يختفي من نافذة الأقسام الأصلية'; }
 if(isset($reasons['format'])){ $message .= '. الصيغ المدعومة للرفع: PNG وGIF وWebP في الرئيسية'; }
 if(isset($reasons['image'])){ $message .= '. بعض الملفات ليست صوراً سليمة أو تتجاوز الأبعاد المسموحة'; }
 if(isset($reasons['size'])){ $message .= '. الحد الأقصى للملف 15 ميغابايت'; }
 emj_out($done > 0, $message, array('uploaded'=>$done, 'failed'=>$failed));
}

emj_out(false, 'طلب غير معروف');
?>
