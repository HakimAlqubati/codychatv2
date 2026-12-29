<?php
if (!function_exists('cnf_h')) {
    function cnf_h($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('cnf_now')) {
    function cnf_now() { return time(); }
}
if (!function_exists('cnf_is_logged')) {
    function cnf_is_logged() {
        global $data;
        return isset($data['user_id']) && (int)$data['user_id'] > 0;
    }
}
if (!function_exists('cnf_can_send')) {
    function cnf_can_send() {
        global $data;
        return cnf_is_logged() && isset($data['user_rank']) && (int)$data['user_rank'] > 0 && (int)$data['user_rank'] !== 69 && (int)$data['user_rank'] < 999 && (int)($data['user_bot'] ?? 0) === 0;
    }
}
if (!function_exists('cnf_is_admin')) {
    function cnf_is_admin() {
        return function_exists('canManageAddons') && canManageAddons();
    }
}
if (!function_exists('cnf_settings')) {
    function cnf_settings() {
        global $mysqli;
        $defaults = array(
            'enabled' => 1, 'page_enabled' => 1, 'menu_enabled' => 1,
            'private_enabled' => 1, 'native_enabled' => 1, 'native_system_id' => 0,
            'ticker_enabled' => 1, 'ticker_interval' => 6
        );
        $res = $mysqli->query("SELECT * FROM boom_chatnotif_settings WHERE id = 1 LIMIT 1");
        if ($res && $res->num_rows > 0) return array_merge($defaults, $res->fetch_assoc());
        return $defaults;
    }
}
if (!function_exists('cnf_rank_values')) {
    function cnf_rank_values() {
        $ranks = function_exists('rankList') ? rankList() : array(0, 1, 50, 69, 70, 80, 90, 100, 999);
        $out = array();
        foreach ($ranks as $rank) {
            $rank = (int)$rank;
            // Guest, bot and sentinel ranks are not selectable member audiences.
            if ($rank < 1 || $rank === 69 || $rank === 999) continue;
            if (!in_array($rank, $out, true)) $out[] = $rank;
        }
        sort($out, SORT_NUMERIC);
        return $out;
    }
}
if (!function_exists('cnf_rank_name')) {
    function cnf_rank_name($rank) {
        return function_exists('rankTitle') ? rankTitle((int)$rank) : ('رتبة ' . (int)$rank);
    }
}
if (!function_exists('cnf_viewer_key')) {
    function cnf_viewer_key() {
        global $data;
        if (cnf_is_logged()) return hash('sha256', 'user:' . (int)$data['user_id']);
        return hash('sha256', 'visitor:' . session_id());
    }
}
if (!function_exists('cnf_action_token')) {
    function cnf_action_token() {
        if (empty($_SESSION['cnf_action_token'])) {
            $_SESSION['cnf_action_token'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['cnf_action_token'];
    }
}
if (!function_exists('cnf_check_action_token')) {
    function cnf_check_action_token() {
        $posted = isset($_POST['cnf_token']) ? (string)$_POST['cnf_token'] : '';
        return $posted !== '' && !empty($_SESSION['cnf_action_token']) && hash_equals($_SESSION['cnf_action_token'], $posted);
    }
}
if (!function_exists('cnf_log')) {
    function cnf_log($event, $refType, $refId, $result, $details = '') {
        global $mysqli, $data;
        $actorId = cnf_is_logged() ? (int)$data['user_id'] : 0;
        $actorName = cnf_is_logged() ? (string)$data['user_name'] : 'زائر';
        $now = cnf_now();
        $stmt = $mysqli->prepare('INSERT INTO boom_chatnotif_log (event_type, ref_type, ref_id, actor_id, actor_name, result, details, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) return false;
        $stmt->bind_param('ssiisssi', $event, $refType, $refId, $actorId, $actorName, $result, $details, $now);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
if (!function_exists('cnf_record_view')) {
    function cnf_record_view($type, $id, $markRead = false) {
        global $mysqli, $data;
        if (!in_array($type, array('announcement', 'private'), true) || (int)$id < 1) return false;
        $uid = cnf_is_logged() ? (int)$data['user_id'] : 0;
        $viewer = cnf_viewer_key();
        $now = cnf_now();
        $readAt = $markRead ? $now : 0;
        $stmt = $mysqli->prepare("INSERT INTO boom_chatnotif_reads (ref_type, ref_id, viewer_key, user_id, viewed_at, read_at) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE viewed_at = IF(viewed_at = 0, VALUES(viewed_at), viewed_at), read_at = IF(VALUES(read_at) > 0, VALUES(read_at), read_at), user_id = VALUES(user_id)");
        if (!$stmt) return false;
        $stmt->bind_param('sisiii', $type, $id, $viewer, $uid, $now, $readAt);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
if (!function_exists('cnf_user_can_view_announcement')) {
    function cnf_user_can_view_announcement($announcement) {
        global $data;
        $audience = (string)$announcement['audience'];
        if ($audience === 'all') return true;
        if (!cnf_is_logged()) return false;
        $rank = isset($data['user_rank']) ? (int)$data['user_rank'] : 0;
        if ($audience === 'rank') return $rank === (int)$announcement['target_rank'];
        if ($audience === 'staff') return function_exists('isStaffRank') ? isStaffRank($rank) : $rank >= 70;
        return false;
    }
}
if (!function_exists('cnf_load_feed')) {
    function cnf_load_feed($limit = 100, $recordViews = true) {
        global $mysqli, $data;
        $settings = cnf_settings();
        if (empty($settings['enabled']) || empty($settings['page_enabled'])) return array();
        $limit = max(1, min(150, (int)$limit));
        $uid = cnf_is_logged() ? (int)$data['user_id'] : 0;
        $loggedFlag = $uid > 0 ? 1 : 0;
        $rank = cnf_is_logged() ? (int)$data['user_rank'] : 0;
        $staff = cnf_is_logged() && (function_exists('isStaffRank') ? isStaffRank($rank) : $rank >= 70) ? 1 : 0;
        $viewer = cnf_viewer_key();
        $now = cnf_now();
        $sql = "SELECT a.*, COALESCE(r.read_at, 0) AS read_at, COALESCE(r.viewed_at, 0) AS viewed_at
            FROM boom_chatnotif_announcements a
            LEFT JOIN boom_chatnotif_reads r ON r.ref_type = 'announcement' AND r.ref_id = a.id AND r.viewer_key = ?
            WHERE a.status = 'active' AND a.is_deleted = 0 AND (a.expires_at = 0 OR a.expires_at > ?)
            AND (a.audience = 'all' OR (? = 1 AND a.audience = 'rank' AND a.target_rank = ?) OR (? = 1 AND a.audience = 'staff'))
            ORDER BY a.created_at DESC LIMIT ?";
        $stmt = $mysqli->prepare($sql);
        $public = array();
        if ($stmt) {
            $stmt->bind_param('siiiii', $viewer, $now, $loggedFlag, $rank, $staff, $limit);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res) while ($row = $res->fetch_assoc()) {
                $row['feed_type'] = 'announcement';
                $public[] = $row;
            }
            $stmt->close();
        }
        if ($recordViews) {
            foreach ($public as $row) cnf_record_view('announcement', (int)$row['id'], false);
        }
        $private = array();
        if ($uid > 0 && !empty($settings['private_enabled'])) {
            $sql = "SELECT p.*, COALESCE(r.read_at, 0) AS read_at, COALESCE(r.viewed_at, 0) AS viewed_at
                FROM boom_chatnotif_private p
                INNER JOIN boom_chatnotif_private_recipient pr ON pr.notification_id = p.id AND pr.user_id = ?
                LEFT JOIN boom_chatnotif_reads r ON r.ref_type = 'private' AND r.ref_id = p.id AND r.viewer_key = ?
                WHERE p.status = 'active' AND p.is_deleted = 0 AND (p.expires_at = 0 OR p.expires_at > ?)
                ORDER BY p.created_at DESC LIMIT ?";
            $stmt = $mysqli->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('isii', $uid, $viewer, $now, $limit);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res) while ($row = $res->fetch_assoc()) {
                    $row['feed_type'] = 'private';
                    $row['audience'] = 'private';
                    $row['target_rank'] = 0;
                    $row['show_ticker'] = 0;
                    $private[] = $row;
                }
                $stmt->close();
            }
            if ($recordViews) {
                foreach ($private as $row) cnf_record_view('private', (int)$row['id'], false);
            }
        }
        $feed = array_merge($public, $private);
        $currentId = cnf_is_logged() ? (int)$data['user_id'] : 0;
        foreach ($feed as &$feedItem) {
            $feedItem['can_edit'] = ($feedItem['feed_type'] === 'announcement' && $currentId > 0 && ((int)$feedItem['sender_id'] === $currentId || cnf_is_admin())) ? 1 : 0;
            $feedItem['can_manage'] = cnf_is_admin() ? 1 : 0;
        }
        unset($feedItem);
        usort($feed, function($a, $b) { return (int)$b['created_at'] - (int)$a['created_at']; });
        return array_slice($feed, 0, $limit);
    }
}
if (!function_exists('cnf_load_ticker')) {
    function cnf_load_ticker($limit = 10) {
        global $mysqli, $data;
        $settings = cnf_settings();
        if (empty($settings['enabled']) || empty($settings['ticker_enabled'])) return array();
        $limit = max(1, min(20, (int)$limit));
        $uid = cnf_is_logged() ? (int)$data['user_id'] : 0;
        $loggedFlag = $uid > 0 ? 1 : 0;
        $rank = cnf_is_logged() ? (int)$data['user_rank'] : 0;
        $staff = cnf_is_logged() && (function_exists('isStaffRank') ? isStaffRank($rank) : $rank >= 70) ? 1 : 0;
        $now = cnf_now();
        $sql = "SELECT id, title, body, audience, target_rank, created_at
            FROM boom_chatnotif_announcements
            WHERE status = 'active' AND is_deleted = 0 AND show_ticker = 1
            AND (expires_at = 0 OR expires_at > ?)
            AND (audience = 'all' OR (? = 1 AND audience = 'rank' AND target_rank = ?) OR (? = 1 AND audience = 'staff'))
            ORDER BY created_at DESC LIMIT ?";
        $stmt = $mysqli->prepare($sql);
        $items = array();
        if ($stmt) {
            $stmt->bind_param('iiiii', $now, $loggedFlag, $rank, $staff, $limit);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res) while ($row = $res->fetch_assoc()) $items[] = $row;
            $stmt->close();
        }
        return $items;
    }
}
if (!function_exists('cnf_user_exists')) {
    function cnf_user_exists($uid) {
        global $mysqli;
        $uid = (int)$uid;
        if ($uid < 1) return false;
        $stmt = $mysqli->prepare('SELECT user_id FROM boom_users WHERE user_id = ? AND user_bot = 0 AND user_rank > 0 LIMIT 1');
        if (!$stmt) return false;
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        return $exists;
    }
}
if (!function_exists('cnf_get_system_user_id')) {
    function cnf_get_system_user_id() {
        global $setting;
        $prefs = cnf_settings();
        $candidate = (int)$prefs['native_system_id'];
        if ($candidate < 1) $candidate = isset($setting['system_id']) ? (int)$setting['system_id'] : 0;
        if ($candidate < 1) return 0;
        global $mysqli;
        $stmt = $mysqli->prepare('SELECT user_id FROM boom_users WHERE user_id = ? AND user_bot = 1 LIMIT 1');
        if (!$stmt) return 0;
        $stmt->bind_param('i', $candidate);
        $stmt->execute();
        $stmt->store_result();
        $valid = $stmt->num_rows > 0;
        $stmt->close();
        return $valid ? $candidate : 0;
    }
}
if (!function_exists('cnf_dispatch_native')) {
    function cnf_dispatch_native($refType, $refId) {
        global $mysqli;
        $refId = (int)$refId;
        if ($refId < 1 || !in_array($refType, array('announcement', 'private'), true)) return false;
        $table = $refType === 'private' ? 'boom_chatnotif_private' : 'boom_chatnotif_announcements';
        $mysqli->begin_transaction();
        $stmt = $mysqli->prepare("SELECT * FROM {$table} WHERE id = ? LIMIT 1 FOR UPDATE");
        if (!$stmt) { $mysqli->rollback(); return false; }
        $stmt->bind_param('i', $refId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        if (!$row || (int)$row['native_requested'] !== 1 || (int)$row['native_sent'] === 1 || (int)$row['native_sent'] === 2) {
            $mysqli->commit();
            return false;
        }
        $claim = $mysqli->prepare("UPDATE {$table} SET native_sent = 2 WHERE id = ? AND native_sent <> 1");
        if (!$claim) { $mysqli->rollback(); return false; }
        $claim->bind_param('i', $refId);
        $claim->execute();
        $claim->close();
        $mysqli->commit();

        $targets = array();
        if ($refType === 'private') {
            $q = $mysqli->prepare('SELECT user_id FROM boom_chatnotif_private_recipient WHERE notification_id = ?');
            if ($q) {
                $q->bind_param('i', $refId); $q->execute(); $rs = $q->get_result();
                if ($rs) while ($u = $rs->fetch_assoc()) $targets[] = (int)$u['user_id'];
                $q->close();
            }
        } else {
            $aud = (string)$row['audience'];
            if ($aud === 'all') $q = $mysqli->prepare('SELECT user_id FROM boom_users WHERE user_bot = 0');
            elseif ($aud === 'rank') $q = $mysqli->prepare('SELECT user_id FROM boom_users WHERE user_bot = 0 AND user_rank = ?');
            else $q = $mysqli->prepare('SELECT user_id FROM boom_users WHERE user_bot = 0 AND user_rank >= 70');
            if ($q) {
                if ($aud === 'rank') { $rank = (int)$row['target_rank']; $q->bind_param('i', $rank); }
                $q->execute(); $rs = $q->get_result();
                if ($rs) while ($u = $rs->fetch_assoc()) $targets[] = (int)$u['user_id'];
                $q->close();
            }
        }
        $targets = array_values(array_unique(array_filter($targets)));
        $senderId = (int)$row['native_sender_id'];
        $preview = 'إشعار الشات: ' . (string)$row['title'] . ' — ' . trim(strip_tags((string)$row['body']));
        if (function_exists('mb_substr')) $preview = mb_substr($preview, 0, 220, 'UTF-8'); else $preview = substr($preview, 0, 220);
        $now = cnf_now();
        $insert = $mysqli->prepare("INSERT INTO boom_notification (notifier, notified, notify_type, notify_date, notify_source, notify_id, notify_rank, notify_delay, notify_reason, notify_custom, notify_custom2, notify_icon, notify_class, notify_data) VALUES (?, ?, 'custom', ?, 'system', 0, 0, 0, '', ?, '', 'announce', '', '')");
        $success = $insert ? true : false;
        if ($insert) {
            foreach ($targets as $targetId) {
                $insert->bind_param('iiis', $senderId, $targetId, $now, $preview);
                if (!$insert->execute()) { $success = false; break; }
                if (function_exists('updateNotify')) updateNotify($targetId);
            }
            $insert->close();
        }
        $final = $success ? 1 : -1;
        $finish = $mysqli->prepare("UPDATE {$table} SET native_sent = ? WHERE id = ?");
        if ($finish) { $finish->bind_param('ii', $final, $refId); $finish->execute(); $finish->close(); }
        cnf_log('native_send', $refType, $refId, $success ? 'success' : 'failed', 'المستلمون: ' . count($targets));
        return $success;
    }
}
if (!function_exists('cnf_upload_image')) {
    function cnf_upload_image($file) {
        if (!is_array($file) || !isset($file['error']) || (int)$file['error'] !== UPLOAD_ERR_OK) return array('ok' => false, 'message' => 'تعذر رفع الصورة.');
        if ((int)$file['size'] < 1 || (int)$file['size'] > 5 * 1024 * 1024) return array('ok' => false, 'message' => 'حجم الصورة يتجاوز 5 ميجابايت.');
        $info = @getimagesize($file['tmp_name']);
        if (!$info || empty($info['mime'])) return array('ok' => false, 'message' => 'الملف المرفوع ليس صورة صالحة.');
        $types = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp');
        if (!isset($types[$info['mime']])) return array('ok' => false, 'message' => 'صيغة الصورة غير مدعومة.');
        $folder = dirname(__DIR__) . '/upload';
        if (!is_dir($folder) && !mkdir($folder, 0755, true)) return array('ok' => false, 'message' => 'تعذر تجهيز مجلد الصور.');
        $name = bin2hex(random_bytes(16)) . '.' . $types[$info['mime']];
        $dest = $folder . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest)) return array('ok' => false, 'message' => 'تعذر حفظ الصورة.');
        return array('ok' => true, 'path' => 'addons/chat_notifications/upload/' . $name);
    }
}
if (!function_exists('cnf_save_announcement')) {
    function cnf_save_announcement() {
        global $mysqli, $data;
        if (!cnf_can_send()) return array('ok' => false, 'message' => 'يجب تسجيل الدخول بحساب عضو لإرسال الإشعار.');
        $settings = cnf_settings();
        if (empty($settings['enabled'])) return array('ok' => false, 'message' => 'الإضافة متوقفة حالياً.');
        $title = trim(strip_tags((string)($_POST['title'] ?? '')));
        $body = trim((string)($_POST['body'] ?? ''));
        $body = strip_tags($body);
        if ($title === '' || $body === '') return array('ok' => false, 'message' => 'أدخل عنوان الإشعار ومحتواه.');
        if (function_exists('mb_strlen') && mb_strlen($title, 'UTF-8') > 190) return array('ok' => false, 'message' => 'عنوان الإشعار طويل جداً.');
        if (strlen($title) > 760) return array('ok' => false, 'message' => 'عنوان الإشعار طويل جداً.');
        if (strlen($body) > 50000) return array('ok' => false, 'message' => 'محتوى الإشعار طويل جداً.');
        $private = !empty($_POST['is_private']);
        if ($private && empty($settings['private_enabled'])) return array('ok' => false, 'message' => 'الإشعارات الخاصة متوقفة من إعدادات الإضافة.');
        $imagePath = '';
        if (isset($_FILES['image']) && (int)$_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = cnf_upload_image($_FILES['image']);
            if (!$upload['ok']) return array('ok' => false, 'message' => $upload['message']);
            $imagePath = $upload['path'];
        }
        $expiresAt = 0;
        $expiresInput = trim((string)($_POST['expires_at'] ?? ''));
        if ($expiresInput !== '') {
            $parsed = strtotime($expiresInput);
            if ($parsed === false || $parsed <= cnf_now()) return array('ok' => false, 'message' => 'تاريخ انتهاء الصلاحية غير صالح.');
            $expiresAt = $parsed;
        }
        $native = !empty($_POST['native_copy']) && !empty($settings['native_enabled']);
        $nativeMode = (string)($_POST['native_sender_mode'] ?? 'current');
        if (!in_array($nativeMode, array('current', 'system'), true)) $nativeMode = 'current';
        $nativeSenderId = (int)$data['user_id'];
        if ($native && $nativeMode === 'system') {
            $nativeSenderId = cnf_get_system_user_id();
            if ($nativeSenderId < 1) return array('ok' => false, 'message' => 'حدد حساب النظام من إعدادات الإضافة أولاً.');
        }
        $senderId = (int)$data['user_id'];
        $senderName = (string)$data['user_name'];
        $editId = (int)($_POST['edit_id'] ?? 0);
        if ($private) {
            $recipientId = (int)($_POST['target_user_id'] ?? 0);
            if (!cnf_user_exists($recipientId)) return array('ok' => false, 'message' => 'اختر عضواً صحيحاً للإشعار الخاص.');
            if ($editId > 0) return array('ok' => false, 'message' => 'لا يمكن تعديل الإشعار الخاص بعد إرساله.');
            $now = cnf_now();
            $stmt = $mysqli->prepare("INSERT INTO boom_chatnotif_private (title, body, image_path, sender_id, sender_name, created_at, updated_at, expires_at, status, native_requested, native_sender_mode, native_sender_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?)");
            if (!$stmt) return array('ok' => false, 'message' => 'تعذر تجهيز حفظ الإشعار الخاص.');
            $stmt->bind_param('sssisiiiisi', $title, $body, $imagePath, $senderId, $senderName, $now, $now, $expiresAt, $native, $nativeMode, $nativeSenderId);
            $ok = $stmt->execute();
            $privateId = (int)$stmt->insert_id;
            $stmt->close();
            if (!$ok || $privateId < 1) return array('ok' => false, 'message' => 'تعذر حفظ الإشعار الخاص.');
            $rec = $mysqli->prepare('INSERT INTO boom_chatnotif_private_recipient (notification_id, user_id, created_at) VALUES (?, ?, ?)');
            if (!$rec) {
                $del = $mysqli->prepare('DELETE FROM boom_chatnotif_private WHERE id = ? LIMIT 1');
                if ($del) { $del->bind_param('i', $privateId); $del->execute(); $del->close(); }
                return array('ok' => false, 'message' => 'تعذر تسجيل المستلم؛ لم يتم اعتماد الإشعار.');
            }
            $rec->bind_param('iii', $privateId, $recipientId, $now);
            $recOk = $rec->execute();
            $rec->close();
            if (!$recOk) {
                $del = $mysqli->prepare('DELETE FROM boom_chatnotif_private WHERE id = ? LIMIT 1');
                if ($del) { $del->bind_param('i', $privateId); $del->execute(); $del->close(); }
                return array('ok' => false, 'message' => 'تعذر تسجيل مستلم الإشعار الخاص؛ لم يتم اعتماده.');
            }
            cnf_log('private_send', 'private', $privateId, 'success', 'المستلم: ' . $recipientId);
            if ($native) cnf_dispatch_native('private', $privateId);
            return array('ok' => true, 'message' => 'تم إرسال الإشعار الخاص.', 'id' => $privateId);
        }
        $audience = (string)($_POST['audience'] ?? 'all');
        if (!in_array($audience, array('all', 'rank', 'staff'), true)) $audience = 'all';
        $targetRank = 0;
        if ($audience === 'rank') {
            $targetRank = (int)($_POST['target_rank'] ?? -1);
            if (!in_array($targetRank, cnf_rank_values(), true)) return array('ok' => false, 'message' => 'الرتبة المحددة غير موجودة في نظام الرتب.');
        }
        $ticker = !empty($_POST['show_ticker']) && !empty($settings['ticker_enabled']) ? 1 : 0;
        $now = cnf_now();
        if ($editId > 0) {
            $stmt = $mysqli->prepare('SELECT sender_id FROM boom_chatnotif_announcements WHERE id = ? AND is_deleted = 0 LIMIT 1');
            if (!$stmt) return array('ok' => false, 'message' => 'تعذر التحقق من الإعلان.');
            $stmt->bind_param('i', $editId); $stmt->execute(); $stmt->bind_result($ownerId); $found = $stmt->fetch(); $stmt->close();
            if (!$found || ((int)$ownerId !== $senderId && !cnf_is_admin())) return array('ok' => false, 'message' => 'ليس لديك صلاحية تعديل هذا الإعلان.');
            $sql = 'UPDATE boom_chatnotif_announcements SET title = ?, body = ?, audience = ?, target_rank = ?, show_ticker = ?, expires_at = ?, updated_at = ?' . ($imagePath !== '' ? ', image_path = ?' : '') . ' WHERE id = ? LIMIT 1';
            $stmt = $mysqli->prepare($sql);
            if (!$stmt) return array('ok' => false, 'message' => 'تعذر تجهيز تعديل الإعلان.');
            if ($imagePath !== '') $stmt->bind_param('sssiiiisi', $title, $body, $audience, $targetRank, $ticker, $expiresAt, $now, $imagePath, $editId);
            else $stmt->bind_param('sssiiiii', $title, $body, $audience, $targetRank, $ticker, $expiresAt, $now, $editId);
            $ok = $stmt->execute(); $stmt->close();
            if (!$ok) return array('ok' => false, 'message' => 'تعذر تعديل الإعلان.');
            $mysqli->query('DELETE FROM boom_chatnotif_targets WHERE announcement_id = ' . (int)$editId);
            $target = $mysqli->prepare('INSERT INTO boom_chatnotif_targets (announcement_id, target_type, target_value, created_at) VALUES (?, ?, ?, ?)');
            if ($target) { $target->bind_param('isii', $editId, $audience, $targetRank, $now); $target->execute(); $target->close(); }
            cnf_log('announcement_edit', 'announcement', $editId, 'success', 'تعديل الإعلان');
            return array('ok' => true, 'message' => 'تم تعديل الإعلان.', 'id' => $editId);
        }
        $stmt = $mysqli->prepare("INSERT INTO boom_chatnotif_announcements (title, body, image_path, sender_id, sender_name, audience, target_rank, show_ticker, created_at, updated_at, expires_at, status, native_requested, native_sender_mode, native_sender_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?)");
        if (!$stmt) return array('ok' => false, 'message' => 'تعذر تجهيز حفظ الإعلان.');
        $stmt->bind_param('sssissiiiiiisi', $title, $body, $imagePath, $senderId, $senderName, $audience, $targetRank, $ticker, $now, $now, $expiresAt, $native, $nativeMode, $nativeSenderId);
        $ok = $stmt->execute(); $announcementId = (int)$stmt->insert_id; $stmt->close();
        if (!$ok || $announcementId < 1) return array('ok' => false, 'message' => 'تعذر حفظ الإعلان.');
        $target = $mysqli->prepare('INSERT INTO boom_chatnotif_targets (announcement_id, target_type, target_value, created_at) VALUES (?, ?, ?, ?)');
        if ($target) { $target->bind_param('isii', $announcementId, $audience, $targetRank, $now); $target->execute(); $target->close(); }
        cnf_log('announcement_send', 'announcement', $announcementId, 'success', 'الجمهور: ' . $audience . '; الرتبة: ' . $targetRank);
        if ($native) cnf_dispatch_native('announcement', $announcementId);
        return array('ok' => true, 'message' => 'تم إرسال الإعلان.', 'id' => $announcementId);
    }
}
?>
