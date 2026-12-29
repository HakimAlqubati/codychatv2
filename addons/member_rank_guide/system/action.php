<?php
require(__DIR__ . '/../../../system/config_session.php');
require_once __DIR__ . '/functions.php';
header('Content-Type: application/json; charset=utf-8');

function rmgReply($ok, $message, $extra = array()) {
    echo rmgJson(array_merge(array('ok'=>$ok ? 1 : 0, 'message'=>$message), $extra));
    die();
}
function rmgPostJson($key) {
    if (!isset($_POST[$key])) return array();
    $decoded = json_decode((string)$_POST[$key], true);
    return is_array($decoded) ? $decoded : array();
}

/**
 * Move the legacy add-on inbox into CodyChat's existing contact table exactly once.
 * The transaction updates both tables together, so a retry cannot duplicate a partial import.
 */
function rmgMigrateLegacyPrivacyInboxToNative() {
    global $mysqli;
    $row = $mysqli->query('SELECT settings_json FROM boom_rmg_settings WHERE id = 1 LIMIT 1');
    if (!$row || !$row->num_rows) return false;
    $current = $row->fetch_assoc();
    $raw = json_decode((string)($current['settings_json'] ?? ''), true);
    if (!is_array($raw)) return false;
    if (!empty($raw['privacy_inbox_migrated'])) return true;

    $legacy = isset($raw['privacy_inbox']) && is_array($raw['privacy_inbox']) ? $raw['privacy_inbox'] : array();
    $mysqli->begin_transaction();
    $insert = $mysqli->prepare('INSERT INTO boom_contact (cname,cmessage,cemail,cip,cdate,cview) VALUES (?,?,?,?,?,?)');
    if (!$insert) { $mysqli->rollback(); return false; }
    foreach ($legacy as $entry) {
        if (!is_array($entry)) continue;
        $message = rmgCleanText($entry['message'] ?? '', 3900);
        if ($message === '') continue;
        $name = rmgCleanText($entry['name'] ?? 'عضو في الشات', 100);
        if ($name === '') $name = 'عضو في الشات';
        $email = rmgCleanText($entry['email'] ?? '', 100);
        $ip = '';
        $created = max(0, (int)($entry['created_at'] ?? time()));
        $read = !empty($entry['is_read']) ? 1 : 0;
        $insert->bind_param('ssssii', $name, $message, $email, $ip, $created, $read);
        if (!$insert->execute()) { $insert->close(); $mysqli->rollback(); return false; }
    }
    $insert->close();

    // Keep the unified records in boom_contact and clear only the migrated copy.
    $raw['privacy_inbox'] = array();
    $raw['privacy_inbox_migrated'] = 1;
    $json = rmgJson($raw);
    $updated = time();
    $save = $mysqli->prepare('UPDATE boom_rmg_settings SET settings_json = ?, updated_at = ? WHERE id = 1');
    if (!$save) { $mysqli->rollback(); return false; }
    $save->bind_param('si', $json, $updated);
    $ok = $save->execute();
    $save->close();
    if (!$ok) { $mysqli->rollback(); return false; }
    if (!$mysqli->commit()) return false;
    return true;
}

function rmgActionDeepMerge($base, $incoming) {
    if (!is_array($base) || !is_array($incoming)) return $incoming;
    foreach ($incoming as $key => $value) {
        if (isset($base[$key]) && is_array($base[$key]) && is_array($value)) {
            if (function_exists('rmgIsListArray') && rmgIsListArray($value)) $base[$key] = $value;
            else $base[$key] = rmgActionDeepMerge($base[$key], $value);
        } else $base[$key] = $value;
    }
    return $base;
}
function rmgActionPublishPrivacyScope($payload, $draftSettings) {
    global $mysqli;
    $snapshot = rmgGetPublishedSnapshot();
    if (!isset($snapshot['settings']) || !is_array($snapshot['settings'])) $snapshot['settings'] = rmgDefaultSettings();
    if (isset($payload['privacy_module']) && is_array($payload['privacy_module'])) {
        foreach ($payload['privacy_module'] as $key => $value) {
            if ($key === 'pages' && is_array($value)) {
                foreach ($value as $pageKey => $ignored) {
                    if (isset($draftSettings['privacy_module']['pages'][$pageKey])) $snapshot['settings']['privacy_module']['pages'][$pageKey] = $draftSettings['privacy_module']['pages'][$pageKey];
                }
            } elseif (array_key_exists($key, $draftSettings['privacy_module'])) {
                $snapshot['settings']['privacy_module'][$key] = $draftSettings['privacy_module'][$key];
            }
        }
    }
    if (isset($payload['privacy_menus']) && is_array($payload['privacy_menus'])) {
        foreach ($payload['privacy_menus'] as $menuKey => $ignored) {
            if (isset($draftSettings['privacy_menus'][$menuKey])) $snapshot['settings']['privacy_menus'][$menuKey] = $draftSettings['privacy_menus'][$menuKey];
        }
    }
    unset($snapshot['settings']['privacy_inbox']);
    $json = rmgJson($snapshot); $now = time();
    $stmt = $mysqli->prepare('UPDATE boom_rmg_settings SET published_json = ?, published_at = ?, updated_at = ? WHERE id = 1');
    if (!$stmt) return false;
    $stmt->bind_param('sii', $json, $now, $now); $ok = $stmt->execute(); $stmt->close();
    return $ok;
}

function rmgListFromValue($value, $maxItems = 100) {
    if (is_string($value)) $value = preg_split('/\r\n|\r|\n/', $value);
    if (!is_array($value)) return array();
    $items = array();
    foreach ($value as $item) {
        $item = rmgCleanText($item, 700);
        if ($item !== '') $items[] = $item;
        if (count($items) >= $maxItems) break;
    }
    return $items;
}
function rmgSafeRankIcon($type, $value) {
    if ($type === 'svg') {
        $safe = rmgSanitizeSvg($value);
        if ($safe === '') return array('fa', 'fa-medal');
        return array('svg', $safe);
    }
    if ($type === 'image' && preg_match('/^uploads\/rmg-[a-f0-9]{24}\.(png|jpg|webp|svg)$/', (string)$value)) {
        $full = function_exists('rmgIconAssetFile') ? rmgIconAssetFile($value, true) : false;
        if ($full && is_file($full) && is_readable($full)) return array('image', $value);
    }
    $allowed = array('fa-medal','fa-award','fa-star','fa-crown','fa-trophy','fa-gem','fa-shield-alt','fa-certificate','fa-sparkles','fa-user-shield','fa-users','fa-chess-king','fa-star-half-alt','fa-bolt','fa-heart','fa-handshake','fa-flag','fa-fire','fa-graduation-cap');
    $icon = in_array((string)$value, $allowed, true) ? (string)$value : 'fa-medal';
    return array('fa', $icon);
}
function rmgFindCard($id) {
    global $mysqli;
    $id = (int)$id;
    $stmt = $mysqli->prepare('SELECT * FROM boom_rmg_cards WHERE card_id = ? LIMIT 1');
    if (!$stmt) return array();
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : array();
    $stmt->close();
    return is_array($row) ? $row : array();
}
function rmgNewCardSlug() { return 'card_' . bin2hex(random_bytes(8)); }
function rmgSaveCardRecord($payload) {
    global $mysqli;
    $id = isset($payload['card_id']) ? (int)$payload['card_id'] : 0;
    $name = rmgCleanText(isset($payload['name']) ? $payload['name'] : '', 120);
    $iconValue = isset($payload['icon_value']) ? (string)$payload['icon_value'] : '';
    if ($name === '' || trim($iconValue) === '') return false;
    $badge = rmgCleanText(isset($payload['badge']) ? $payload['badge'] : '', 120);
    $description = rmgCleanText(isset($payload['description']) ? $payload['description'] : '', 8000);
    $categoryId = isset($payload['category_id']) ? (int)$payload['category_id'] : 0;
    if ($categoryId > 0) {
        $check = $mysqli->prepare('SELECT category_id FROM boom_rmg_categories WHERE category_id = ? LIMIT 1');
        if (!$check) return false;
        $check->bind_param('i', $categoryId); $check->execute(); $check->store_result();
        if (!$check->num_rows) $categoryId = 0;
        $check->close();
    }
    $color = rmgValidColor(isset($payload['primary_color']) ? $payload['primary_color'] : '#000000', '#000000');
    $auto = !empty($payload['palette_auto']) ? 1 : 0;
    $visible = !empty($payload['is_visible']) ? 1 : 0;
    $order = (int)rmgClamp(isset($payload['sort_order']) ? $payload['sort_order'] : 0, 0, 100000, 0);
    $iconType = isset($payload['icon_type']) ? (string)$payload['icon_type'] : 'fa';
    list($iconType, $iconValue) = rmgSafeRankIcon($iconType, $iconValue);
    $requirements = rmgJson(rmgListFromValue(isset($payload['requirements']) ? $payload['requirements'] : array()));
    $perks = rmgJson(rmgListFromValue(isset($payload['perks']) ? $payload['perks'] : array()));
    $now = time();
    $paletteJson = '{}';
    $designJson = '{}';
    if (isset($payload['design_json'])) {
        $candidateDesign = json_decode((string)$payload['design_json'], true);
        $designJson = rmgJson(array('icon_size'=>isset($candidateDesign['icon_size']) ? (int)rmgClamp($candidateDesign['icon_size'], 8, 56, 21) : 21));
    }
    $existing = $id > 0 ? rmgFindCard($id) : array();
    if ($id > 0 && empty($existing)) return false;
    if (array_key_exists('palette_json', $payload)) {
        $candidatePalette = json_decode((string)$payload['palette_json'], true);
        $paletteJson = rmgJson(rmgSanitizePaletteOverrides(is_array($candidatePalette) ? $candidatePalette : array()));
    } elseif (!empty($existing['palette_json'])) {
        $candidatePalette = json_decode($existing['palette_json'], true);
        $paletteJson = rmgJson(rmgSanitizePaletteOverrides(is_array($candidatePalette) ? $candidatePalette : array()));
    }
    if (!isset($payload['design_json']) && !empty($existing['design_json'])) $designJson = $existing['design_json'];
    if ($id > 0) {
        $stmt = $mysqli->prepare('UPDATE boom_rmg_cards SET name=?, badge=?, category_id=NULLIF(?,0), description=?, icon_type=?, icon_value=?, primary_color=?, palette_auto=?, palette_json=?, is_visible=?, sort_order=?, requirements_json=?, perks_json=?, design_json=?, updated_at=? WHERE card_id=? LIMIT 1');
        if (!$stmt) return false;
        $stmt->bind_param('ssissssisiisssii', $name, $badge, $categoryId, $description, $iconType, $iconValue, $color, $auto, $paletteJson, $visible, $order, $requirements, $perks, $designJson, $now, $id);
        $ok = $stmt->execute(); $stmt->close();
        if ($ok) rmgAudit('تعديل بطاقة', 'تم تعديل بيانات البطاقة: ' . $name);
        return $ok;
    }
    $slug = rmgNewCardSlug();
    $stmt = $mysqli->prepare('INSERT INTO boom_rmg_cards (slug,name,badge,category_id,description,icon_type,icon_value,primary_color,palette_auto,palette_json,is_visible,sort_order,requirements_json,perks_json,design_json,updated_at) VALUES (?,?,?,NULLIF(?,0),?,?,?,?,?,?,?,?,?,?,?,?)');
    if (!$stmt) return false;
    $stmt->bind_param('sssissssisiisssi', $slug, $name, $badge, $categoryId, $description, $iconType, $iconValue, $color, $auto, $paletteJson, $visible, $order, $requirements, $perks, $designJson, $now);
    $ok = $stmt->execute(); $newId = (int)$stmt->insert_id; $stmt->close();
    if ($ok) rmgAudit('إضافة بطاقة', 'تم إنشاء بطاقة جديدة: ' . $name);
    return $ok ? $newId : false;
}

if (!rmgIsInstalled()) rmgReply(false, 'الإضافة غير مفعلة.');
rmgEnsureSeeded();
$action = isset($_POST['rmg_action']) ? (string)$_POST['rmg_action'] : '';
// The public contact form is the only action available to signed-in members.
// All settings, uploads and content-management actions remain administrator-only.
if ($action !== 'submit_privacy_contact' && !canManageAddons()) rmgReply(false, 'ليس لديك صلاحية لإدارة دليل الرتب.');

switch ($action) {
    case 'upload_icon':
        $upload = rmgStorePrivateImageUpload('icon_file', 'rmg', 2 * 1024 * 1024, 2048);
        if (empty($upload[0])) rmgReply(false, $upload[1]);
        $iconValue = 'uploads/' . $upload[1];
        $iconUrl = 'addons/member_rank_guide/system/rank-icon.php?f=' . rawurlencode($upload[1]) . '&draft=1';
        rmgAudit('رفع أيقونة', 'تم رفع أيقونة جديدة إلى مخزن الإضافة الخاص.');
        rmgReply(true, 'تم رفع الأيقونة بنجاح.', array('icon_type'=>'image','icon_value'=>$iconValue,'url'=>$iconUrl));

    case 'upload_verification_asset':
        $upload = rmgStorePrivateImageUpload('icon_file');
        if (empty($upload[0])) rmgReply(false, $upload[1]);
        rmgAudit('رفع صورة شارة التوثيق', 'تم رفع صورة إلى مخزن الصور الخاص.');
        rmgReply(true, 'تم رفع الصورة بنجاح. احفظ القسم ثم انشر التغييرات.', array('asset'=>$upload[1]));

    case 'upload_privacy_asset':
        $upload = rmgStorePrivateImageUpload('privacy_file');
        if (empty($upload[0])) rmgReply(false, $upload[1]);
        rmgAudit('رفع صورة سياسة الخصوصية', 'تم رفع صورة تعليمية إلى مخزن الصور الخاص.');
        rmgReply(true, 'تم رفع الصورة التعليمية بنجاح. احفظ القسم ثم انشر التغييرات.', array('asset'=>$upload[1]));

    case 'save_verification':
        $payload = rmgPostJson('payload');
        $current = rmgGetSettings();
        if (isset($payload['verification_page']) && is_array($payload['verification_page'])) $current['verification_page'] = rmgActionDeepMerge($current['verification_page'], $payload['verification_page']);
        if (isset($payload['verification_menu']) && is_array($payload['verification_menu'])) $current['verification_menu'] = rmgActionDeepMerge($current['verification_menu'], $payload['verification_menu']);
        if (!rmgSaveSettings($current)) rmgReply(false, 'تعذر حفظ إعدادات شارة التوثيق.');
        rmgReply(true, 'تم حفظ إعدادات شارة التوثيق كمسودة. انشر التغييرات لإظهارها للأعضاء.');

    case 'save_privacy':
        $payload = rmgPostJson('payload');
        $current = rmgGetSettings();
        if (isset($payload['privacy_module']) && is_array($payload['privacy_module'])) $current['privacy_module'] = rmgActionDeepMerge($current['privacy_module'], $payload['privacy_module']);
        if (isset($payload['privacy_menus']) && is_array($payload['privacy_menus'])) $current['privacy_menus'] = rmgActionDeepMerge($current['privacy_menus'], $payload['privacy_menus']);
        if (!rmgSaveSettings($current)) rmgReply(false, 'تعذر حفظ إعدادات سياسة الخصوصية.');
        $draftSettings = rmgGetSettings();
        if (!rmgActionPublishPrivacyScope($payload, $draftSettings)) rmgReply(false, 'حُفظت المسودة لكن تعذر تفعيلها في صفحة الأعضاء. أعد المحاولة.');
        rmgAudit('تفعيل إعدادات الخصوصية', 'تم تفعيل القسم الذي حُفظ دون نشر إعدادات الرتب أو التوثيق.');
        rmgReply(true, 'تم الحفظ والتفعيل فوراً للقسم المحدد.');

    case 'get_privacy_inbox':
        if (!rmgMigrateLegacyPrivacyInboxToNative()) rmgReply(false, 'تعذر توحيد صندوق الرسائل القديم مع إدارة الاتصالات الأصلية؛ لم تُحذف الرسائل القديمة.');
        $result = $mysqli->query('SELECT id,cname,cemail,cmessage,cdate,cview FROM boom_contact ORDER BY cdate DESC, id DESC LIMIT 250');
        if (!$result) rmgReply(false, 'تعذر الوصول إلى جدول الاتصالات الأصلي في الشات.');
        $items = array();
        while ($row = $result->fetch_assoc()) {
            $items[] = array(
                'id'=>(string)(int)$row['id'],
                'name'=>(string)$row['cname'],
                'email'=>(string)$row['cemail'],
                'message'=>(string)$row['cmessage'],
                'created_at'=>(int)$row['cdate'],
                'is_read'=>(int)$row['cview']
            );
        }
        rmgReply(true, '', array('items'=>$items));

    case 'mark_privacy_contact_read':
    case 'delete_privacy_contact':
        $id = filter_var($_POST['message_id'] ?? null, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1)));
        if (!$id) rmgReply(false, 'رقم الرسالة غير صالح.');
        $sql = $action === 'mark_privacy_contact_read' ? 'UPDATE boom_contact SET cview=1 WHERE id=? LIMIT 1' : 'DELETE FROM boom_contact WHERE id=? LIMIT 1';
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) rmgReply(false, 'تعذر تجهيز إجراء إدارة الاتصال.');
        $stmt->bind_param('i', $id); $ok = $stmt->execute(); $affected = $stmt->affected_rows; $stmt->close();
        if (!$ok || ($action === 'delete_privacy_contact' && $affected < 1)) rmgReply(false, 'تعذر تحديث الرسالة أو أنها لم تعد موجودة.');
        rmgAudit($action === 'mark_privacy_contact_read' ? 'قراءة رسالة اتصال' : 'حذف رسالة اتصال من الاتصالات الأصلية', 'رقم الرسالة: ' . $id);
        rmgReply(true, 'تم تحديث الرسالة في سجل اتصالات الشات الأصلي.');

    case 'clear_privacy_contacts':
        rmgReply(false, 'المسح الجماعي معطّل هنا حتى لا يحذف رسائل الاتصال الأخرى في الشات. استخدم إدارة الاتصالات الأصلية عند الحاجة.');

    case 'render_privacy_preview':
        require_once dirname(__DIR__) . '/files/privacy-render.php';
        $previewSnapshot = rmgGetDraftSnapshot();
        $previewModule = $previewSnapshot['settings']['privacy_module'] ?? array();
        $oldPreviewLang = $_GET['lang'] ?? null;
        $_GET['lang'] = 'ar';
        $GLOBALS['rmgPrivacyPreviewMode'] = true;
        $previewPages = array();
        foreach (array('privacy','contact','child','delete') as $previewRoute) {
            $previewPages[$previewRoute] = rmgRenderPrivacyPage($previewModule, $previewRoute, array('name'=>'اسم العضو التجريبي','email'=>'member@example.com'));
        }
        if ($oldPreviewLang === null) unset($_GET['lang']); else $_GET['lang'] = $oldPreviewLang;
        unset($GLOBALS['rmgPrivacyPreviewMode']);
        rmgReply(true, 'تم تحديث المعاينة من المسودة المحفوظة.', array('pages'=>$previewPages));

    case 'submit_privacy_contact':
        $message = rmgCleanText($_POST['message'] ?? '', 3900);
        if ($message === '') rmgReply(false, 'اكتب رسالتك أولاً.');
        if (empty($data['user_id'])) rmgReply(false, 'يجب تسجيل الدخول لإرسال الرسالة.');
        $sessionNonce = session_status() === PHP_SESSION_ACTIVE ? (string)($_SESSION['rmg_privacy_contact_nonce'] ?? '') : '';
        $postedNonce = (string)($_POST['contact_nonce'] ?? '');
        if ($sessionNonce === '' || $postedNonce === '' || !hash_equals($sessionNonce, $postedNonce)) rmgReply(false, 'انتهت صلاحية نموذج التواصل. أعد فتح الصفحة وحاول مجدداً.');
        if (session_status() === PHP_SESSION_ACTIVE) {
            $lastContact = isset($_SESSION['rmg_privacy_contact_at']) ? (int)$_SESSION['rmg_privacy_contact_at'] : 0;
            if ($lastContact > 0 && time() - $lastContact < 30) rmgReply(false, 'يرجى الانتظار قليلاً قبل إرسال رسالة أخرى.');
        }
        $published = rmgGetPublishedSnapshot();
        $privacyModule = $published['settings']['privacy_module'] ?? array();
        $contact = $privacyModule['pages']['contact'] ?? array();
        if (empty($privacyModule['enabled']) || empty($contact['enabled']) || !rmgRankAllowed($contact['allowed_ranks'] ?? '')) rmgReply(false, 'صفحة التواصل غير متاحة لحسابك.');
        $senderName = rmgCleanText($data['user_name'] ?? '', 100);
        $senderEmail = trim((string)($data['user_email'] ?? ''));
        if (($senderName === '' || $senderEmail === '') && isset($mysqli) && !empty($data['user_id'])) {
            $profileStmt = $mysqli->prepare('SELECT user_name, user_email FROM boom_users WHERE user_id = ? LIMIT 1');
            if ($profileStmt) {
                $profileUid = (int)$data['user_id']; $profileStmt->bind_param('i', $profileUid); $profileStmt->execute();
                $profileResult = $profileStmt->get_result(); $profileRow = $profileResult ? $profileResult->fetch_assoc() : null;
                if ($profileRow) { if ($senderName === '') $senderName = rmgCleanText($profileRow['user_name'] ?? '', 100); if ($senderEmail === '') $senderEmail = trim((string)($profileRow['user_email'] ?? '')); }
                $profileStmt->close();
            }
        }
        if ($senderName === '') $senderName = 'عضو في الشات';
        // Preserve CodyChat's stored account email as-is. Some deployments use generated/virtual
        // account identifiers; these must not block delivery of the contact message to the inbox.
        $senderEmail = rmgCleanText($senderEmail, 100);
        // CodyChat 11 already owns boom_contact and its Contact Management screen; reuse it directly.
        $senderIp = function_exists('getIp') ? getIp() : (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $createdAt = time();
        $insert = $mysqli->prepare('INSERT INTO boom_contact (cname,cmessage,cemail,cip,cdate,cview) VALUES (?,?,?,?,?,0)');
        if (!$insert) rmgReply(false, 'جدول إدارة الاتصالات الأصلي غير متاح في نسخة الشات الحالية.');
        $insert->bind_param('ssssi', $senderName, $message, $senderEmail, $senderIp, $createdAt);
        $saved = $insert->execute(); $contactId = (int)$insert->insert_id; $insert->close();
        if (!$saved || $contactId < 1) rmgReply(false, 'تعذر حفظ الرسالة في إدارة الاتصالات الأصلية. حاول مرة أخرى لاحقاً.');
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['rmg_privacy_contact_at'] = time();
            $_SESSION['rmg_privacy_contact_nonce'] = bin2hex(random_bytes(32));
        }
        rmgAudit('رسالة اتصل بنا', 'تم تسجيل رسالة في جدول boom_contact الأصلي، رقم الرسالة ' . $contactId . '.');
        $isEnglish = isset($_POST['lang']) && (string)$_POST['lang'] === 'en';
        $successPack = $contact['success'] ?? array();
        $successText = is_array($successPack) ? trim((string)($successPack[$isEnglish ? 'en' : 'ar'] ?? '')) : trim((string)$successPack);
        if ($successText === '') $successText = 'تم حفظ رسالتك في إدارة الاتصالات الأصلية للشات.';
        rmgReply(true, rmgCleanText($successText, 500), array('nonce'=>session_status() === PHP_SESSION_ACTIVE ? $_SESSION['rmg_privacy_contact_nonce'] : ''));

    case 'save_settings':
        $payload = rmgPostJson('payload');
        if (!rmgSaveSettings($payload)) rmgReply(false, 'تعذر حفظ الإعدادات.');
        rmgReply(true, 'تم حفظ الإعدادات كمسودة. لن تظهر للأعضاء قبل النشر.');

    case 'save_card':
        $payload = rmgPostJson('payload');
        $saved = rmgSaveCardRecord($payload);
        if (!$saved) rmgReply(false, 'تحقق من اسم البطاقة وأيقونتها ثم حاول مجدداً.');
        rmgReply(true, 'تم حفظ البطاقة كمسودة.', array('card_id'=>is_int($saved) ? $saved : (isset($payload['card_id']) ? (int)$payload['card_id'] : 0)));

    case 'delete_card':
        $id = isset($_POST['card_id']) ? (int)$_POST['card_id'] : 0;
        $rank = rmgFindCard($id);
        if (!$id || empty($rank)) rmgReply(false, 'البطاقة المطلوبة غير موجودة.');
        $stmt = $mysqli->prepare('DELETE FROM boom_rmg_cards WHERE card_id = ? LIMIT 1');
        if (!$stmt) rmgReply(false, 'تعذر تنفيذ الحذف.');
        $stmt->bind_param('i', $id); $ok = $stmt->execute(); $stmt->close();
        if ($ok) rmgAudit('حذف بطاقة', 'تم حذف البطاقة: ' . $rank['name']);
        rmgReply($ok, $ok ? 'تم حذف الرتبة من مسودة الدليل.' : 'تعذر حذف الرتبة.');

    case 'toggle_card':
        $id = isset($_POST['card_id']) ? (int)$_POST['card_id'] : 0;
        $visible = !empty($_POST['visible']) ? 1 : 0;
        $stmt = $mysqli->prepare('UPDATE boom_rmg_cards SET is_visible = ?, updated_at = ? WHERE card_id = ? LIMIT 1');
        $now = time();
        if (!$stmt) rmgReply(false, 'تعذر تغيير حالة الرتبة.');
        $stmt->bind_param('iii', $visible, $now, $id); $ok = $stmt->execute(); $stmt->close();
        if ($ok) rmgAudit($visible ? 'إظهار بطاقة' : 'إخفاء بطاقة', 'رقم الرتبة: ' . $id);
        rmgReply($ok, $ok ? 'تم تحديث حالة عرض البطاقة.' : 'تعذر تحديث الحالة.');

    case 'copy_card':
        $id = isset($_POST['card_id']) ? (int)$_POST['card_id'] : 0;
        $rank = rmgFindCard($id);
        if (empty($rank)) rmgReply(false, 'البطاقة المطلوبة غير موجودة.');
        $payload = array(
            'name'=>'نسخة من ' . $rank['name'], 'badge'=>$rank['badge'], 'category_id'=>$rank['category_id'],
            'description'=>$rank['description'], 'icon_type'=>$rank['icon_type'], 'icon_value'=>$rank['icon_value'],
            'primary_color'=>$rank['primary_color'], 'palette_auto'=>$rank['palette_auto'], 'palette_json'=>$rank['palette_json'], 'is_visible'=>0,
            'sort_order'=>((int)$rank['sort_order'] + 1), 'requirements'=>json_decode($rank['requirements_json'], true),
            'perks'=>json_decode($rank['perks_json'], true), 'design_json'=>$rank['design_json']
        );
        $copy = rmgSaveCardRecord($payload);
        rmgReply((bool)$copy, $copy ? 'تم إنشاء نسخة مخفية من البطاقة.' : 'تعذر نسخ الرتبة.', array('card_id'=>is_int($copy) ? $copy : 0));

    case 'sort_cards':
        $ids = rmgPostJson('ids');
        if (!is_array($ids) || count($ids) > 500) rmgReply(false, 'بيانات الترتيب غير صالحة.');
        $mysqli->begin_transaction();
        $stmt = $mysqli->prepare('UPDATE boom_rmg_cards SET sort_order = ?, updated_at = ? WHERE card_id = ?');
        $now = time(); $i = 0; $ok = (bool)$stmt;
        foreach ($ids as $rankId) {
            if (!$stmt) break;
            $rankId = (int)$rankId; $order = ++$i;
            $stmt->bind_param('iii', $order, $now, $rankId);
            if (!$stmt->execute()) $ok = false;
        }
        if ($stmt) $stmt->close();
        if ($ok) $mysqli->commit(); else $mysqli->rollback();
        if ($ok) rmgAudit('ترتيب البطاقات', 'تم تحديث ترتيب قائمة الرتب.');
        rmgReply($ok, $ok ? 'تم حفظ ترتيب البطاقات.' : 'تعذر حفظ الترتيب.');

    case 'save_category':
        $payload = rmgPostJson('payload');
        $id = isset($payload['category_id']) ? (int)$payload['category_id'] : 0;
        $name = rmgCleanText(isset($payload['name']) ? $payload['name'] : '', 120);
        if ($name === '') rmgReply(false, 'اسم التصنيف مطلوب.');
        $icon = isset($payload['icon']) && preg_match('/^[a-z0-9-]{2,40}$/', $payload['icon']) ? $payload['icon'] : 'fa-folder';
        $color = rmgValidColor(isset($payload['color']) ? $payload['color'] : '#64748b');
        $visible = !empty($payload['is_visible']) ? 1 : 0;
        $order = (int)rmgClamp(isset($payload['sort_order']) ? $payload['sort_order'] : 0, 0, 100000, 0);
        if ($id > 0) {
            $stmt = $mysqli->prepare('UPDATE boom_rmg_categories SET name=?, icon=?, color=?, is_visible=?, sort_order=? WHERE category_id=? LIMIT 1');
            if (!$stmt) rmgReply(false, 'تعذر حفظ التصنيف.');
            $stmt->bind_param('sssiii', $name, $icon, $color, $visible, $order, $id);
        } else {
            $slug = 'cat_' . bin2hex(random_bytes(6));
            $stmt = $mysqli->prepare('INSERT INTO boom_rmg_categories (slug,name,icon,color,is_visible,sort_order) VALUES (?,?,?,?,?,?)');
            if (!$stmt) rmgReply(false, 'تعذر إنشاء التصنيف.');
            $stmt->bind_param('ssssii', $slug, $name, $icon, $color, $visible, $order);
        }
        $ok = $stmt->execute(); $newId = $id > 0 ? $id : (int)$stmt->insert_id; $stmt->close();
        if ($ok) rmgAudit($id ? 'تعديل تصنيف' : 'إضافة تصنيف', 'التصنيف: ' . $name);
        rmgReply($ok, $ok ? 'تم حفظ التصنيف كمسودة.' : 'تعذر حفظ التصنيف.', array('category_id'=>$newId));

    case 'delete_category':
        $id = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
        $mysqli->begin_transaction();
        $stmtA = $mysqli->prepare('UPDATE boom_rmg_cards SET category_id = NULL WHERE category_id = ?');
        $stmtB = $mysqli->prepare('DELETE FROM boom_rmg_categories WHERE category_id = ? LIMIT 1');
        if (!$stmtA || !$stmtB) { $mysqli->rollback(); rmgReply(false, 'تعذر حذف التصنيف.'); }
        $stmtA->bind_param('i', $id); $okA = $stmtA->execute(); $stmtB->bind_param('i', $id); $okB = $stmtB->execute();
        $stmtA->close(); $stmtB->close();
        if ($okA && $okB) { $mysqli->commit(); rmgAudit('حذف تصنيف', 'رقم التصنيف: ' . $id); }
        else $mysqli->rollback();
        rmgReply($okA && $okB, ($okA && $okB) ? 'تم حذف التصنيف، وأصبحت رتبته غير مصنفة.' : 'تعذر حذف التصنيف.');

    case 'sort_categories':
        $ids = rmgPostJson('ids');
        if (!is_array($ids) || count($ids) > 100) rmgReply(false, 'بيانات الترتيب غير صالحة.');
        $stmt = $mysqli->prepare('UPDATE boom_rmg_categories SET sort_order = ? WHERE category_id = ?');
        $ok = (bool)$stmt; $i = 0;
        foreach ($ids as $catId) { if (!$stmt) break; $catId=(int)$catId; $order=++$i; $stmt->bind_param('ii',$order,$catId); if (!$stmt->execute()) $ok=false; }
        if ($stmt) $stmt->close();
        if ($ok) rmgAudit('ترتيب التصنيفات', 'تم تحديث ترتيب التصنيفات.');
        rmgReply($ok, $ok ? 'تم حفظ ترتيب التصنيفات.' : 'تعذر حفظ الترتيب.');

    case 'publish':
        $ok = rmgPublishSnapshot(true);
        rmgReply($ok, $ok ? 'تم نشر الدليل وإظهار التغييرات للأعضاء.' : 'تعذر نشر التغييرات.');

    case 'reset_design':
        $current = rmgGetSettings(); $defaults = rmgDefaultSettings();
        $current['design'] = $defaults['design'];
        foreach (array('background','surface','text','muted','max_width','font') as $pageDesignKey) {
            $current['page'][$pageDesignKey] = $defaults['page'][$pageDesignKey];
        }
        $current['responsive'] = $defaults['responsive'];
        $current['motion'] = $defaults['motion'];
        $current['filters'] = $defaults['filters'];
        $ok = rmgSaveSettings($current);
        rmgReply($ok, $ok ? 'تمت استعادة إعدادات التصميم الافتراضية دون حذف محتوى الرتب.' : 'تعذرت استعادة التصميم.');

    case 'reset_card_design':
        $id = isset($_POST['card_id']) ? (int)$_POST['card_id'] : 0;
        $stmt = $mysqli->prepare('UPDATE boom_rmg_cards SET palette_auto = 1, palette_json = NULL, design_json = NULL WHERE card_id = ? LIMIT 1');
        if (!$stmt) rmgReply(false, 'تعذرت استعادة تصميم الرتبة.');
        $stmt->bind_param('i', $id); $ok = $stmt->execute(); $stmt->close();
        if ($ok) rmgAudit('استعادة تصميم بطاقة', 'رقم البطاقة: ' . $id);
        rmgReply($ok, $ok ? 'تمت استعادة لوحة الألوان التلقائية للرتبة.' : 'تعذرت استعادة التصميم.');

    case 'get_data':
        $snapshot = rmgGetDraftSnapshot();
        $history = array();
        $res = $mysqli->query('SELECT action_name, detail_text, created_at FROM boom_rmg_audit ORDER BY audit_id DESC LIMIT 100');
        if ($res) while ($row = $res->fetch_assoc()) $history[] = $row;
        rmgReply(true, '', array('snapshot'=>$snapshot, 'history'=>$history));

    default:
        rmgReply(false, 'الطلب غير معروف.');
}
?>
