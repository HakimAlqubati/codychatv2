<?php
/* Royal Throne helpers. All custom names are prefixed rt_ to avoid CodyChat collisions. */
if (!function_exists('rt_now')) {
    function rt_now() { return time(); }

    function rt_escape($value) {
        global $mysqli;
        return $mysqli->real_escape_string((string)$value);
    }

    function rt_ensure_schema() {
        global $mysqli;
        static $checked = false;
        if ($checked) return;
        $checked = true;
        // Runtime-safe, idempotent column upgrades only. Table creation belongs to install.php.
        $columns = array(
            'participate_ranks' => "ALTER TABLE boom_rt_settings ADD COLUMN participate_ranks VARCHAR(120) NOT NULL DEFAULT '1,50,70,80,90,100'",
            'view_ranks' => "ALTER TABLE boom_rt_settings ADD COLUMN view_ranks VARCHAR(120) NOT NULL DEFAULT '1,50,70,80,90,100'",
            'maintenance_at' => "ALTER TABLE boom_rt_settings ADD COLUMN maintenance_at INT UNSIGNED NOT NULL DEFAULT 0",
            'leaderboard_cache' => "ALTER TABLE boom_rt_settings ADD COLUMN leaderboard_cache MEDIUMTEXT NULL",
            'leaderboard_cache_at' => "ALTER TABLE boom_rt_settings ADD COLUMN leaderboard_cache_at INT UNSIGNED NOT NULL DEFAULT 0"
        );
        foreach ($columns as $column => $sql) {
            $check = $mysqli->query("SHOW COLUMNS FROM boom_rt_settings LIKE '" . $mysqli->real_escape_string($column) . "'");
            if ($check && !$check->num_rows) $mysqli->query($sql);
        }
        // Existing untouched installs used style 1 as the implicit default; switch only
        // those untouched rows to the requested neutral appearance. Explicit choices stay.
        $mysqli->query("UPDATE boom_rt_settings SET page_style = 0, card_style = 0 WHERE id = 1 AND updated_at = 0 AND page_style = 1 AND card_style = 1");
    }

    function rt_settings() {
        global $mysqli;
        rt_ensure_schema();
        $q = $mysqli->query("SELECT * FROM boom_rt_settings WHERE id = 1 LIMIT 1");
        if ($q && $q->num_rows) return $q->fetch_assoc();
        return array();
    }

    function rt_valid_chat_ranks() {
        // Use the chat's live rank registry so custom ranks can participate too.
        $source = function_exists('rankList') ? rankList() : array(0, 1, 50, 70, 80, 90, 100);
        $out = array();
        foreach ($source as $value) {
            $rank = (int)$value;
            if ($rank >= 0 && $rank <= 100 && $rank !== 69 && !in_array($rank, $out, true)) $out[] = $rank;
        }
        sort($out, SORT_NUMERIC);
        return $out;
    }

    function rt_parse_rank_ids($raw) {
        $valid = rt_valid_chat_ranks();
        $values = is_array($raw) ? $raw : explode(',', (string)$raw);
        $out = array();
        foreach ($values as $value) {
            $rank = (int)$value;
            if (in_array($rank, $valid, true) && !in_array($rank, $out, true)) $out[] = $rank;
        }
        sort($out, SORT_NUMERIC);
        return $out;
    }

    function rt_rank_setting($key) {
        $s = rt_settings();
        $raw = isset($s[$key]) ? $s[$key] : '1,50,70,80,90,100';
        return rt_parse_rank_ids($raw);
    }

    function rt_is_rank100_manager($userId = 0) {
        global $mysqli, $data;
        $uid = (int)$userId;
        if ($uid < 1 && isset($data['user_id'])) $uid = (int)$data['user_id'];
        if ($uid < 1) return false;
        // Read the live database rank, not a client-supplied value or a throne display power.
        $q = $mysqli->query("SELECT user_rank FROM boom_users WHERE user_id = '$uid' AND user_bot = 0 AND user_delete = 0 LIMIT 1");
        if (!$q || !$q->num_rows) return false;
        $r = $q->fetch_assoc();
        return isset($r['user_rank']) && (int)$r['user_rank'] === 100;
    }

    function rt_can_assign_roles($userId = 0) {
        return rt_is_admin() || rt_is_rank100_manager($userId);
    }

    function rt_can_view_page($userId = 0, $userRank = null) {
        global $data;
        if (rt_is_admin()) return true;
        $userId = (int)$userId;
        if ($userId < 1 && isset($data['user_id'])) $userId = (int)$data['user_id'];
        // A rank-100 chat owner can open the throne page to manage royal offices at any time.
        if ($userId > 0 && rt_is_rank100_manager($userId)) return true;
        // A current throne holder must be able to use the throne controls.
        if ($userId > 0 && rt_role_for_user($userId) !== '') return true;
        if ($userRank === null && isset($data['user_rank'])) $userRank = (int)$data['user_rank'];
        if ($userRank === null) return false;
        return in_array((int)$userRank, rt_rank_setting('view_ranks'), true);
    }

    function rt_audit($actionKey, $actionText, $details = array(), $actorId = null) {
        global $mysqli, $data;
        rt_ensure_schema();
        $actorId = ($actorId === null) ? (isset($data['user_id']) ? (int)$data['user_id'] : 0) : (int)$actorId;
        $actorName = 'النظام';
        if ($actorId > 0) {
            if (isset($data['user_id']) && (int)$data['user_id'] === $actorId && !empty($data['user_name'])) {
                $actorName = (string)$data['user_name'];
            } else {
                $who = $mysqli->query("SELECT user_name FROM boom_users WHERE user_id = '$actorId' LIMIT 1");
                if ($who && $who->num_rows) { $wr = $who->fetch_assoc(); $actorName = $wr['user_name']; }
            }
        }
        $actorRole = ($actorId > 0) ? rt_role_for_user($actorId) : '';
        $actionKey = rt_escape(substr((string)$actionKey, 0, 32));
        $actionText = rt_escape(substr((string)$actionText, 0, 500));
        $actorName = rt_escape(substr((string)$actorName, 0, 80));
        $actorRole = rt_escape($actorRole);
        $detailsJson = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($detailsJson === false) $detailsJson = '{}';
        $detailsJson = rt_escape($detailsJson);
        $now = time();
        return $mysqli->query("INSERT INTO boom_rt_admin_log (actor_id, actor_name, actor_role, action_key, action_text, details_json, created_at)
            VALUES ('$actorId', '$actorName', '$actorRole', '$actionKey', '$actionText', '$detailsJson', '$now')");
    }

    function rt_get_admin_logs($limit = 100, $offset = 0) {
        global $mysqli;
        rt_ensure_schema();
        if (!rt_is_admin()) return array();
        $limit = max(1, min(100, (int)$limit));
        $offset = max(0, min(10000000, (int)$offset));
        $out = array();
        $q = $mysqli->query("SELECT id, actor_id, actor_name, actor_role, action_key, action_text, details_json, created_at FROM boom_rt_admin_log ORDER BY id DESC LIMIT $offset, $limit");
        if ($q) while ($r = $q->fetch_assoc()) $out[] = $r;
        return $out;
    }

    function rt_clear_admin_logs() {
        global $mysqli;
        rt_ensure_schema();
        if (!rt_is_admin()) return array('ok' => false, 'message' => 'غير مصرح لك بحذف السجلات.');
        if (!$mysqli->query("DELETE FROM boom_rt_admin_log")) return array('ok' => false, 'message' => 'تعذر حذف السجلات.');
        return array('ok' => true, 'message' => 'تم حذف جميع سجلات إدارة العرش.');
    }

    function rt_asset_rows() {
        global $mysqli;
        static $cache = null;
        if ($cache !== null) return $cache;
        $cache = array();
        $q = $mysqli->query("SELECT * FROM boom_rt_assets");
        if ($q) while ($r = $q->fetch_assoc()) $cache[$r['role_key']] = $r;
        return $cache;
    }

    function rt_role_rows($includeExpired) {
        global $mysqli;
        $out = array();
        $now = time();
        $where = $includeExpired ? '' : " WHERE (expires_at = 0 OR expires_at > '$now')";
        $q = $mysqli->query("SELECT r.*, u.user_name, u.user_sex, u.user_tumb, u.user_level
            FROM boom_rt_roles r LEFT JOIN boom_users u ON u.user_id = r.user_id $where");
        if ($q) {
            while ($r = $q->fetch_assoc()) {
                if (!empty($r['user_id']) && empty($r['user_name'])) $r['user_id'] = 0;
                $out[$r['role_key']] = $r;
            }
        }
        return $out;
    }

    function rt_role_map($refresh = false) {
        global $mysqli;
        static $map = null;
        if (!$refresh && $map !== null) return $map;
        $map = array();
        $now = time();
        $q = $mysqli->query("SELECT r.role_key, r.user_id, u.user_sex FROM boom_rt_roles r LEFT JOIN boom_users u ON u.user_id = r.user_id WHERE r.user_id > 0 AND (r.expires_at = 0 OR r.expires_at > '$now')");
        if ($q) while ($r = $q->fetch_assoc()) $map[(int)$r['user_id']] = array('role' => (string)$r['role_key'], 'sex' => isset($r['user_sex']) ? (int)$r['user_sex'] : 1);
        return $map;
    }

    function rt_role_for_user($userId) {
        $uid = (int)$userId;
        if ($uid < 1) return '';
        $map = rt_role_map();
        return isset($map[$uid]) ? (string)$map[$uid]['role'] : '';
    }

    function rt_role_rank_markup($userId, $sex = 1, $mode = 'profile') {
        $uid = (int)$userId;
        if ($uid < 1) return '';
        $map = rt_role_map();
        if (empty($map[$uid])) return '';
        $role = (string)$map[$uid]['role'];
        $sex = (int)$sex;
        if ($sex !== 2 && isset($map[$uid]['sex'])) $sex = (int)$map[$uid]['sex'];
        $title = rt_role_title($role, $sex);
        $assets = rt_asset_rows();
        $icon = !empty($assets[$role]['icon_path']) ? (string)$assets[$role]['icon_path'] : '';
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        if ($icon !== '' && strpos($icon, 'addons/royal_throne/files/assets/') === 0) {
            $iconHtml = '<img class="rt-royal-rank-icon" src="' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '" alt="" />';
        } else {
            $iconHtml = '<span class="rt-royal-rank-symbol" aria-hidden="true">♛</span>';
        }
        if ($mode === 'icon') return '<span class="rt-royal-rank rt-royal-rank-icon-only" title="' . $safeTitle . '" aria-label="' . $safeTitle . '">' . $iconHtml . '</span>';
        return '<span class="rt-royal-rank rt-royal-rank-' . htmlspecialchars($mode, ENT_QUOTES, 'UTF-8') . '" title="' . $safeTitle . '">' . $iconHtml . '<span class="rt-royal-rank-title">' . $safeTitle . '</span></span>';
    }

    function rt_invalidate_leaderboard_cache() {
        global $mysqli;
        $mysqli->query("UPDATE boom_rt_settings SET leaderboard_cache = NULL, leaderboard_cache_at = 0 WHERE id = 1");
    }

    function rt_role_title($role, $sex) {
        if ($role === 'king') return ((int)$sex === 2) ? 'ملكة العرش' : 'ملك العرش';
        if ($role === 'minister') return 'الوزير المالي';
        if ($role === 'prince') return 'الأمير الملكي';
        return '';
    }

    function rt_frontend_role_state() {
        $settings = rt_settings();
        $rows = rt_role_rows(false);
        $assets = rt_asset_rows();
        $power = array(
            'king' => isset($settings['king_power']) ? (int)$settings['king_power'] : 100,
            'minister' => isset($settings['minister_power']) ? (int)$settings['minister_power'] : 80,
            'prince' => isset($settings['prince_power']) ? (int)$settings['prince_power'] : 70
        );
        $out = array();
        foreach (array('king', 'minister', 'prince') as $role) {
            $row = isset($rows[$role]) ? $rows[$role] : array();
            if (empty($row['user_id'])) continue;
            $asset = isset($assets[$role]) ? $assets[$role] : array();
            $out[$role] = array(
                'role' => $role,
                'user_id' => (int)$row['user_id'],
                'title' => rt_role_title($role, isset($row['user_sex']) ? (int)$row['user_sex'] : 1),
                'power' => isset($power[$role]) ? (int)$power[$role] : 0,
                'icon' => !empty($asset['icon_path']) ? (string)$asset['icon_path'] : '',
                'frame' => !empty($asset['frame_path']) ? (string)$asset['frame_path'] : ''
            );
        }
        return $out;
    }

    function rt_role_label($role) {
        if ($role === 'king') return 'ملك / ملكة العرش';
        if ($role === 'minister') return 'الوزير المالي';
        if ($role === 'prince') return 'الأمير الملكي';
        return 'عضو';
    }

    function rt_is_admin() {
        return function_exists('canManageAddons') && canManageAddons();
    }

    function rt_manager_permissions($userId) {
        $role = rt_role_for_user($userId);
        return array(
            'role' => $role,
            'gold' => ($role === 'king' || $role === 'minister'),
            'ruby' => ($role === 'king' || $role === 'minister'),
            'level' => ($role === 'king' || $role === 'prince'),
            'all' => ($role === 'king')
        );
    }

    function rt_event($type, $text, $roomId, $role) {
        global $mysqli;
        $type = rt_escape($type);
        $text = rt_escape($text);
        $roomId = (int)$roomId;
        $role = rt_escape($role);
        $now = time();
        $mysqli->query("INSERT INTO boom_rt_events (event_type, room_id, role_key, event_text, created_at)
            VALUES ('$type', '$roomId', '$role', '$text', '$now')");
        return (int)$mysqli->insert_id;
    }

    function rt_send_notice($targetId, $senderId, $icon, $message) {
        global $mysqli, $setting;
        $targetId = (int)$targetId;
        $senderId = (int)$senderId;
        $senderId = max(0, $senderId);
        if ($senderId < 1 && isset($setting['system_id'])) $senderId = (int)$setting['system_id'];
        if ($targetId < 1) return false;
        $message = strip_tags((string)$message);
        $custom = rt_escape($message);
        $icon = rt_escape($icon);
        $now = time();
        $mysqli->query("INSERT INTO boom_notification
            (notifier, notified, notify_type, notify_date, notify_source, notify_id, notify_rank, notify_delay, notify_reason, notify_custom, notify_custom2, notify_icon, notify_class, notify_data)
            VALUES ('$senderId', '$targetId', 'custom', '$now', 'system', '0', '0', '0', '', '$custom', '', '$icon', '', '')");
        if (function_exists('updateNotify')) updateNotify($targetId);
        $private = rt_escape($message);
        if (function_exists('botPostPrivate')) {
            botPostPrivate($senderId, $targetId, $private);
        }
        else {
            $mysqli->query("INSERT INTO boom_private (time, target, hunter, message) VALUES ('$now', '$targetId', '$senderId', '$private')");
            $mysqli->query("UPDATE boom_users SET pcount = pcount + 1 WHERE user_id = '$targetId'");
        }
        return true;
    }

    function rt_user_by_name($name) {
        global $mysqli;
        $name = trim((string)$name);
        if ($name === '' || strlen($name) > 80) return array();
        $safe = rt_escape($name);
        $q = $mysqli->query("SELECT user_id, user_name, user_sex, user_level, user_gold, user_ruby, user_bot FROM boom_users WHERE user_name = '$safe' LIMIT 2");
        if ($q && $q->num_rows === 1) return $q->fetch_assoc();
        return array();
    }

    function rt_assign_role_by_email($actorId, $email, $role, $days) {
        global $mysqli;
        $actorId = (int)$actorId;
        $email = trim((string)$email);
        $role = (string)$role;
        $days = max(0, min(3650, (int)$days));
        if (!rt_can_assign_roles($actorId)) return array('ok' => false, 'message' => 'هذه الصلاحية مخصصة لرتبة الشات 100.');
        if (!in_array($role, array('king', 'minister', 'prince'), true)) return array('ok' => false, 'message' => 'اختر رتبة ملكية صحيحة.');
        if ($email === '' || strlen($email) > 80 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return array('ok' => false, 'message' => 'أدخل بريداً إلكترونياً صحيحاً للعضو.');
        // Maintenance is throttled once globally from the API; do not run it inside this transaction path.
        $safeEmail = rt_escape($email);
        $userQ = $mysqli->query("SELECT user_id, user_name, user_sex, user_tumb, user_bot, user_delete FROM boom_users WHERE LOWER(TRIM(user_email)) = LOWER('$safeEmail') AND user_bot = 0 AND user_delete = 0 LIMIT 2");
        if (!$userQ || $userQ->num_rows !== 1) return array('ok' => false, 'message' => 'لم يتم العثور على عضو واحد مطابق لهذا البريد الإلكتروني. تحقق من البريد المنسوخ.');
        $member = $userQ->fetch_assoc();
        $targetId = (int)$member['user_id'];
        if ($targetId < 1) return array('ok' => false, 'message' => 'حساب العضو غير صالح.');

        $now = time();
        $expires = ($days > 0) ? ($now + ($days * 86400)) : 0;
        $oldRole = '';
        $displacedId = 0;
        $displacedName = '';
        $seatExists = array();
        $mysqli->begin_transaction();
        $lock = $mysqli->query("SELECT role_key, user_id FROM boom_rt_roles WHERE role_key IN ('king','minister','prince') FOR UPDATE");
        if (!$lock) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'تعذر قفل مقاعد العرش. لم يتم تغيير أي رتبة.');
        }
        while ($seat = $lock->fetch_assoc()) {
            $seatExists[(string)$seat['role_key']] = true;
            if ((int)$seat['user_id'] === $targetId) $oldRole = (string)$seat['role_key'];
            if ((string)$seat['role_key'] === $role && (int)$seat['user_id'] > 0 && (int)$seat['user_id'] !== $targetId) $displacedId = (int)$seat['user_id'];
        }
        if (empty($seatExists[$role])) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'مقعد الرتبة غير موجود في جدول العرش. لم يتم إنشاء أي جدول أو تغيير البيانات.');
        }
        if ($displacedId > 0) {
            $oldQ = $mysqli->query("SELECT user_name FROM boom_users WHERE user_id = '$displacedId' LIMIT 1");
            if ($oldQ && $oldQ->num_rows) { $old = $oldQ->fetch_assoc(); $displacedName = (string)$old['user_name']; }
        }
        // Release any other royal seat held by the target, then assign the requested seat.
        if (!$mysqli->query("UPDATE boom_rt_roles SET user_id = 0, assigned_at = 0, expires_at = 0 WHERE user_id = '$targetId' AND role_key <> '" . rt_escape($role) . "'")) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'تعذر نقل العضو من منصبه السابق.');
        }
        $sql = "UPDATE boom_rt_roles SET user_id = '$targetId', assigned_at = '$now', expires_at = '$expires' WHERE role_key = '" . rt_escape($role) . "'";
        if (!$mysqli->query($sql)) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'تعذر تعيين الرتبة الملكية.');
        }
        $verify = $mysqli->query("SELECT user_id FROM boom_rt_roles WHERE role_key = '" . rt_escape($role) . "' LIMIT 1");
        if (!$verify || !$verify->num_rows || (int)$verify->fetch_assoc()['user_id'] !== $targetId) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'لم يتم تأكيد التعيين داخل قاعدة البيانات. لم يتم اعتماد العملية.');
        }
        if (!$mysqli->commit()) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'تعذر اعتماد التغييرات في قاعدة البيانات.');
        }
        rt_role_map(true);
        rt_invalidate_leaderboard_cache();

        $roleTitle = rt_role_title($role, isset($member['user_sex']) ? (int)$member['user_sex'] : 1);
        $durationText = $days > 0 ? ('لمدة ' . $days . ' يوم') : 'دون تاريخ انتهاء';
        $actorName = 'إدارة العرش';
        $actorQ = $mysqli->query("SELECT user_name FROM boom_users WHERE user_id = '$actorId' LIMIT 1");
        if ($actorQ && $actorQ->num_rows) { $actor = $actorQ->fetch_assoc(); $actorName = (string)$actor['user_name']; }
        if ($oldRole !== '' && $oldRole !== $role) {
            $notice = 'تم نقل منصبك الملكي من ' . rt_role_label($oldRole) . ' إلى ' . $roleTitle . ' في العرش الملكي ' . $durationText . '. تم اعتماد التغيير بواسطة ' . $actorName . '.';
        } else {
            $notice = 'تهانينا! تم تعيينك في منصب ' . $roleTitle . ' في العرش الملكي ' . $durationText . '. تم اعتماد التعيين بواسطة ' . $actorName . '.';
        }
        rt_send_notice($targetId, $actorId, 'announce', $notice);
        if ($displacedId > 0) {
            rt_send_notice($displacedId, $actorId, 'announce', 'تم نقل منصب ' . rt_role_label($role) . ' إلى عضو آخر بقرار من إدارة العرش. نشكرك على فترة خدمتك.');
        }
        $details = array(
            'role' => $role,
            'user_id' => $targetId,
            'user_name' => (string)$member['user_name'],
            'days' => $days,
            'ends_at' => $expires,
            'previous_role' => $oldRole,
            'replaced_user_id' => $displacedId,
            'replaced_user_name' => $displacedName,
            'source' => 'email_manual'
        );
        rt_audit('manual_appoint', 'تعيين ' . (string)$member['user_name'] . ' في منصب ' . rt_role_label($role) . ' خارج المسابقة', $details, $actorId);
        rt_event('crown', 'تم تعيين ' . (string)$member['user_name'] . ' في منصب ' . $roleTitle, 0, $role);
        return array('ok' => true, 'message' => 'تم تعيين ' . (string)$member['user_name'] . ' في منصب ' . $roleTitle . ' بنجاح.', 'role' => $role, 'user_id' => $targetId);
    }

    function rt_resource_label($type) {
        if ($type === 'gold') return 'ذهب';
        if ($type === 'ruby') return 'ياقوت';
        if ($type === 'level') return 'مستوى';
        return 'مورد';
    }

    function rt_resource_column($type) {
        if ($type === 'gold') return 'vault_gold';
        if ($type === 'ruby') return 'vault_ruby';
        if ($type === 'level') return 'vault_level';
        return '';
    }

    function rt_user_resource_column($type) {
        if ($type === 'gold') return 'user_gold';
        if ($type === 'ruby') return 'user_ruby';
        if ($type === 'level') return 'user_level';
        return '';
    }

    function rt_award_from_vault($sender, $recipient, $type, $amount) {
        global $mysqli;
        $sender = (int)$sender;
        $amount = (int)$amount;
        if ($sender < 1 || $amount < 1 || $amount > 1000000000) return array('ok' => false, 'message' => 'تحقق من المبلغ المحدد.');
        $perms = rt_manager_permissions($sender);
        $type = (string)$type;
        if (!in_array($type, array('gold', 'ruby', 'level'), true)) return array('ok' => false, 'message' => 'نوع المورد غير صحيح.');
        if (empty($perms[$type])) return array('ok' => false, 'message' => 'رتبتك لا تملك صلاحية إدارة هذا المورد.');
        $column = rt_resource_column($type);
        $userColumn = rt_user_resource_column($type);
        if ($column === '' || $userColumn === '') return array('ok' => false, 'message' => 'تعذر تحديد المورد.');
        $mysqli->begin_transaction();
        $stockQuery = $mysqli->query("SELECT $column AS balance FROM boom_rt_settings WHERE id = 1 FOR UPDATE");
        if (!$stockQuery || !$stockQuery->num_rows) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'تعذر قراءة رصيد خزينة العرش.');
        }
        $stockRow = $stockQuery->fetch_assoc();
        $available = (int)$stockRow['balance'];
        if ($available <= 0) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'خزينة هذا المورد فارغة حالياً. لا يمكن إرسال أي هدية حتى تتجدد الخزينة.');
        }
        if ($amount > $available) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'الرصيد المتاح لا يكفي. المتوفر حالياً: ' . number_format($available) . ' ' . rt_resource_label($type) . '.');
        }
        $ok = $mysqli->query("UPDATE boom_rt_settings SET $column = $column - '$amount' WHERE id = 1 AND $column >= '$amount'");
        if (!$ok || $mysqli->affected_rows !== 1) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'تغير رصيد الخزينة أثناء العملية. حدّث الصفحة وحاول مجدداً.');
        }
        $recipientId = (int)$recipient['user_id'];
        $updated = $mysqli->query("UPDATE boom_users SET $userColumn = $userColumn + '$amount' WHERE user_id = '$recipientId' AND user_bot = 0");
        if (!$updated || $mysqli->affected_rows !== 1) {
            $mysqli->rollback();
            return array('ok' => false, 'message' => 'تعذر إضافة الهدية إلى حساب العضو.');
        }
        $mysqli->commit();
        if (function_exists('redisUpdateUser')) redisUpdateUser($recipientId);
        $senderUser = userDetails($sender);
        $senderName = !empty($senderUser['user_name']) ? $senderUser['user_name'] : 'إدارة العرش';
        $senderRole = rt_role_for_user($sender);
        $senderTitle = $senderRole === 'king' ? rt_role_title('king', isset($senderUser['user_sex']) ? $senderUser['user_sex'] : 1) : rt_role_label($senderRole);
        $formatted = number_format($amount);
        $msg = 'تهانينا! أرسل لك ' . $senderTitle . ' ' . $senderName . ' هدية من خزينة العرش: ' . $formatted . ' ' . rt_resource_label($type) . '. نتمنى لك مزيداً من التألق في المملكة.';
        $icon = ($type === 'gold') ? 'gold' : (($type === 'ruby') ? 'ruby' : 'level');
        rt_send_notice($recipientId, $sender, $icon, $msg);
        rt_event('gift', 'منح ' . $senderTitle . ' هدية إلى ' . $recipient['user_name'], 0, $senderRole);
        rt_audit('gift', 'إرسال هدية إلى ' . $recipient['user_name'], array('recipient_id' => $recipientId, 'resource' => $type, 'amount' => $amount), $sender);
        return array('ok' => true, 'message' => 'تم إرسال الهدية بنجاح إلى ' . $recipient['user_name'] . '.');
    }

    function rt_get_leaderboard($start, $end, $limit = 15) {
        global $mysqli;
        $start = (int)$start;
        $end = (int)$end;
        if ($start < 1 || $end < $start) return array();
        $eligibleRanks = rt_rank_setting('participate_ranks');
        if (empty($eligibleRanks)) return array();
        $rankSql = implode(',', array_map('intval', $eligibleRanks));
        $stats = array();
        $chat = $mysqli->query("SELECT c.user_id, COUNT(*) AS total FROM boom_chat c
            INNER JOIN boom_users u ON u.user_id = c.user_id AND u.user_bot = 0 AND u.user_rank IN ($rankSql)
            WHERE c.post_date >= '$start' AND c.post_date <= '$end' AND c.type = 'public__message'
            GROUP BY c.user_id");
        if ($chat) {
            while ($r = $chat->fetch_assoc()) {
                $uid = (int)$r['user_id'];
                if (!isset($stats[$uid])) $stats[$uid] = array('messages' => 0, 'gold_points' => 0, 'ruby_points' => 0, 'points' => 0);
                $stats[$uid]['messages'] = (int)$r['total'];
                $stats[$uid]['points'] += (int)$r['total'];
            }
        }
        $sent = $mysqli->query("SELECT n.id, n.notifier, n.notified, n.notify_type, n.notify_data FROM boom_notification n
            INNER JOIN boom_users u ON u.user_id = n.notifier AND u.user_bot = 0 AND u.user_rank IN ($rankSql)
            WHERE n.notify_date >= '$start' AND n.notify_date <= '$end'
            AND n.notify_type IN ('gold_share', 'ruby_share') AND n.notifier > 0 AND n.notified > 0
            ORDER BY n.id ASC");
        $used = array();
        if ($sent) {
            while ($r = $sent->fetch_assoc()) {
                $sender = (int)$r['notifier'];
                $receiver = (int)$r['notified'];
                if ($sender < 1 || $receiver < 1 || $sender === $receiver) continue;
                $key = $sender . ':' . $receiver;
                if (!isset($used[$key])) $used[$key] = 0;
                if ($used[$key] >= 3) continue;
                $used[$key]++;
                $amount = (int)$r['notify_data'];
                if ($amount < 1) continue;
                if ($r['notify_type'] === 'gold_share') {
                    $points = (int)floor($amount / 100);
                    if (!isset($stats[$sender])) $stats[$sender] = array('messages' => 0, 'gold_points' => 0, 'ruby_points' => 0, 'points' => 0);
                    $stats[$sender]['gold_points'] += $points;
                    $stats[$sender]['points'] += $points;
                } else {
                    $points = (int)floor($amount / 50);
                    if (!isset($stats[$sender])) $stats[$sender] = array('messages' => 0, 'gold_points' => 0, 'ruby_points' => 0, 'points' => 0);
                    $stats[$sender]['ruby_points'] += $points;
                    $stats[$sender]['points'] += $points;
                }
            }
        }
        if (empty($stats)) return array();
        $ids = array();
        foreach ($stats as $uid => $s) if ($s['points'] > 0) $ids[] = (int)$uid;
        if (empty($ids)) return array();
        $idList = implode(',', $ids);
        $users = array();
        $uq = $mysqli->query("SELECT user_id, user_name, user_sex, user_tumb, user_level, user_color FROM boom_users WHERE user_id IN ($idList) AND user_bot = 0");
        if ($uq) while ($u = $uq->fetch_assoc()) {
            // Use CodyChat's own avatar resolver and stock male/female images if a profile photo is empty.
            $avatarThumb = !empty($u['user_tumb']) ? $u['user_tumb'] : (((int)$u['user_sex'] === 2) ? 'default_female.png' : 'default_male.png');
            $u['avatar'] = myAvatar($avatarThumb);
            // Reuse CodyChat's own member-name color class instead of inventing a second color system.
            $u['display_class'] = function_exists('myColor') ? myColor($u) : '';
            $users[(int)$u['user_id']] = $u;
        }
        $out = array();
        foreach ($stats as $uid => $s) {
            if ($s['points'] < 1 || !isset($users[$uid])) continue;
            $entry = array_merge($users[$uid], $s);
            $entry['display_name'] = (string)$entry['user_name'];
            $out[] = $entry;
        }
        usort($out, function($a, $b) {
            if ($a['points'] !== $b['points']) return ($a['points'] > $b['points']) ? -1 : 1;
            if ($a['messages'] !== $b['messages']) return ($a['messages'] > $b['messages']) ? -1 : 1;
            return strcmp($a['user_name'], $b['user_name']);
        });
        return ((int)$limit > 0) ? array_slice($out, 0, (int)$limit) : $out;
    }

    function rt_prizes() {
        global $mysqli;
        $out = array();
        $q = $mysqli->query("SELECT * FROM boom_rt_awards ORDER BY position_no ASC");
        if ($q) while ($r = $q->fetch_assoc()) $out[(int)$r['position_no']] = $r;
        return $out;
    }

    function rt_start_competition($days) {
        global $mysqli;
        // If the administrator explicitly starts a new contest after an elapsed one, finalize it first.
        $settings = rt_settings();
        if (!empty($settings) && $settings['contest_state'] === 'active' && (int)$settings['contest_ends'] > 0 && (int)$settings['contest_ends'] <= time()) {
            rt_finalize_competition();
            $settings = rt_settings();
        }
        $days = max(1, min(30, (int)$days));
        $now = time();
        if (!empty($settings['contest_state']) && $settings['contest_state'] === 'active') {
            return array('ok' => false, 'message' => 'هناك منافسة عرش جارية بالفعل.');
        }
        $newId = (int)$settings['contest_id'] + 1;
        $end = $now + ($days * 86400);
        $mysqli->query("UPDATE boom_rt_settings SET contest_days = '$days', contest_id = '$newId', contest_state = 'active', contest_started = '$now', contest_ends = '$end', economy_last = '$now', leaderboard_cache = NULL, leaderboard_cache_at = 0, updated_at = '$now' WHERE id = 1");
        rt_event('contest_start', 'انطلقت منافسة العرش الملكي! ابدأ التحدي واجمع نقاطك لتصل إلى قمة المملكة.', 0, '');
        rt_audit('contest_start', 'بدء منافسة عرش جديدة لمدة ' . $days . ' يوم', array('contest_id' => $newId, 'days' => $days, 'ends_at' => $end));
        return array('ok' => true, 'message' => 'بدأت منافسة العرش بنجاح.', 'end' => $end);
    }

    function rt_apply_reward_locked($userId, $type, $amount) {
        global $mysqli;
        $userId = (int)$userId;
        $amount = (int)$amount;
        $vaultColumn = rt_resource_column($type);
        $userColumn = rt_user_resource_column($type);
        if ($userId < 1 || $amount < 1 || $vaultColumn === '' || $userColumn === '') return false;
        $deduct = $mysqli->query("UPDATE boom_rt_settings SET $vaultColumn = $vaultColumn - '$amount' WHERE id = 1 AND $vaultColumn >= '$amount'");
        if (!$deduct || $mysqli->affected_rows !== 1) return false;
        $credit = $mysqli->query("UPDATE boom_users SET $userColumn = $userColumn + '$amount' WHERE user_id = '$userId' AND user_bot = 0");
        if (!$credit || $mysqli->affected_rows !== 1) {
            // Keep the vault balanced when a member row cannot be credited.
            $mysqli->query("UPDATE boom_rt_settings SET $vaultColumn = $vaultColumn + '$amount' WHERE id = 1");
            return false;
        }
        return true;
    }

    function rt_finalize_competition() {
        global $mysqli, $setting;
        $now = time();
        // The expensive leaderboard aggregation is deliberately outside the row-locking transaction.
        $snapshot = rt_settings();
        if (empty($snapshot) || $snapshot['contest_state'] !== 'active' || (int)$snapshot['contest_ends'] > $now || (int)$snapshot['contest_started'] < 1) return false;
        $ranking = rt_get_leaderboard((int)$snapshot['contest_started'], (int)$snapshot['contest_ends'], 15);
        $prizes = rt_prizes();
        $roles = array('king', 'minister', 'prince');
        $duration = array('king' => (int)$snapshot['king_days'], 'minister' => (int)$snapshot['minister_days'], 'prince' => (int)$snapshot['prince_days']);
        $senderId = isset($setting['system_id']) ? (int)$setting['system_id'] : 0;
        $roleNotices = array();
        $rewardNotices = array();
        $resultAudit = array();
        $winnerIds = array();
        $winnerNames = array();

        $mysqli->begin_transaction();
        $lock = $mysqli->query("SELECT * FROM boom_rt_settings WHERE id = 1 FOR UPDATE");
        if (!$lock || !$lock->num_rows) { $mysqli->rollback(); return false; }
        $s = $lock->fetch_assoc();
        if ($s['contest_state'] !== 'active' || (int)$s['contest_ends'] > $now || (int)$s['contest_started'] < 1 || (int)$s['contest_id'] !== (int)$snapshot['contest_id']) {
            $mysqli->commit();
            return false;
        }
        if (!$mysqli->query("UPDATE boom_rt_settings SET contest_state = 'processing' WHERE id = 1 AND contest_state = 'active'")) {
            $mysqli->rollback();
            return false;
        }

        foreach ($roles as $idx => $role) {
            $member = isset($ranking[$idx]) ? $ranking[$idx] : array();
            $uid = !empty($member['user_id']) ? (int)$member['user_id'] : 0;
            $exp = $uid ? ($now + max(1, $duration[$role]) * 86400) : 0;
            if (!$mysqli->query("UPDATE boom_rt_roles SET user_id = '$uid', assigned_at = '$now', expires_at = '$exp' WHERE role_key = '" . rt_escape($role) . "'")) {
                $mysqli->rollback();
                return false;
            }
            if ($uid) $roleNotices[] = array('uid' => $uid, 'role' => $role, 'name' => (string)$member['user_name'], 'sex' => (int)$member['user_sex'], 'rank' => $idx + 1, 'until' => $exp);
        }

        foreach ($ranking as $i => $member) {
            $position = $i + 1;
            $uid = (int)$member['user_id'];
            $rewardType = 'none';
            $rewardAmount = 0;
            if ($position >= 4 && $position <= 15 && isset($prizes[$position])) {
                $prize = $prizes[$position];
                if (!empty($prize['enabled']) && (int)$prize['reward_amount'] > 0 && in_array($prize['reward_type'], array('gold','ruby','level'), true)) {
                    $candidateType = (string)$prize['reward_type'];
                    $candidateAmount = (int)$prize['reward_amount'];
                    if (rt_apply_reward_locked($uid, $candidateType, $candidateAmount)) {
                        $rewardType = $candidateType;
                        $rewardAmount = $candidateAmount;
                        $rewardNotices[] = array('uid' => $uid, 'type' => $candidateType, 'amount' => $candidateAmount);
                    }
                }
            }
            $messagePoints = (int)$member['messages'];
            $goldPoints = (int)$member['gold_points'];
            $rubyPoints = (int)$member['ruby_points'];
            $totalPoints = (int)$member['points'];
            $insert = $mysqli->query("INSERT INTO boom_rt_results (contest_id, user_id, position_no, points, message_points, gold_points, ruby_points, reward_type, reward_amount, created_at)
                VALUES ('" . (int)$s['contest_id'] . "', '$uid', '$position', '$totalPoints', '$messagePoints', '$goldPoints', '$rubyPoints', '$rewardType', '$rewardAmount', '$now')");
            if (!$insert) {
                $mysqli->rollback();
                return false;
            }
            $resultAudit[] = array('position_no' => $position, 'user_id' => $uid, 'user_name' => (string)$member['user_name'], 'points' => $totalPoints, 'reward_type' => $rewardType, 'reward_amount' => $rewardAmount);
            if ($position <= 3) {
                $winnerIds[] = $uid;
                $winnerNames[] = (string)$member['user_name'];
            }
        }

        $done = $mysqli->query("UPDATE boom_rt_settings SET contest_state = 'finished', leaderboard_cache = NULL, leaderboard_cache_at = 0, updated_at = '$now' WHERE id = 1");
        if (!$done || !$mysqli->commit()) {
            $mysqli->rollback();
            return false;
        }

        // Send notifications and invalidate live user caches only after the data transaction commits.
        rt_role_map(true);
        foreach ($rewardNotices as $gift) {
            $msg = 'مكافأة العرش الملكي: حصلت على ' . number_format($gift['amount']) . ' ' . rt_resource_label($gift['type']) . ' تقديراً لمركزك في المسابقة. ألف مبروك!';
            $icon = ($gift['type'] === 'gold') ? 'gold' : (($gift['type'] === 'ruby') ? 'ruby' : 'level');
            rt_send_notice($gift['uid'], $senderId, $icon, $msg);
            if (function_exists('redisUpdateUser')) redisUpdateUser($gift['uid']);
        }
        foreach ($roleNotices as $rn) {
            $title = rt_role_title($rn['role'], $rn['sex']);
            $durationDays = max(1, (int)$duration[$rn['role']]);
            rt_send_notice($rn['uid'], $senderId, 'vip', 'مبارك التتويج! حصلت على لقب ' . $title . ' بعد تصدرك المركز ' . $rn['rank'] . ' في منافسة العرش. مدة التتويج ' . $durationDays . ' يوماً.');
            rt_event('crown', 'تم تتويج ' . $rn['name'] . ' بلقب ' . $title . '!', 0, $rn['role']);
        }
        rt_event('contest_end', 'انتهت منافسة العرش! تم إعلان أصحاب المراكز الثلاثة وصرف الجوائز المستحقة.', 0, '');
        $summary = empty($winnerNames) ? 'لم يوجد فائزون مستوفون لشروط المشاركة' : 'الفائزون: ' . implode('، ', $winnerNames);
        rt_audit('contest_end', 'انتهت المنافسة وتم التتويج وإعلان النتائج. ' . $summary, array('contest_id' => (int)$s['contest_id'], 'winner_ids' => $winnerIds, 'top_positions_saved' => count($ranking), 'results' => $resultAudit), 0);
        return true;
    }

    function rt_cron_tick() {
        global $mysqli;
        $s = rt_settings();
        if (empty($s)) return;
        $now = time();
        $last = (int)$s['economy_last'];
        if ($last < 1) $last = $now;
        $hours = (int)floor(($now - $last) / 3600);
        if ($hours > 0 && ($s['hour_gold'] || $s['hour_ruby'] || $s['hour_level'])) {
            $gold = (int)$s['hour_gold'] * $hours;
            $ruby = (int)$s['hour_ruby'] * $hours;
            $level = (int)$s['hour_level'] * $hours;
            $next = $last + ($hours * 3600);
            $regen = $mysqli->query("UPDATE boom_rt_settings SET vault_gold = vault_gold + '$gold', vault_ruby = vault_ruby + '$ruby', vault_level = vault_level + '$level', economy_last = '$next' WHERE id = 1 AND economy_last = '" . (int)$s['economy_last'] . "'");
            if ($regen && $mysqli->affected_rows) rt_audit('vault_regen', 'تجددت موارد خزينة العرش تلقائياً', array('hours' => $hours, 'gold' => $gold, 'ruby' => $ruby, 'level' => $level), 0);
        }
        else if ($hours > 0) {
            $next = $last + ($hours * 3600);
            $mysqli->query("UPDATE boom_rt_settings SET economy_last = '$next' WHERE id = 1 AND economy_last = '" . (int)$s['economy_last'] . "'");
        }
        // Expire titles once; no user_rank / moderation permission is ever changed.
        $expired = $mysqli->query("SELECT role_key, user_id FROM boom_rt_roles WHERE user_id > 0 AND expires_at > 0 AND expires_at <= '$now'");
        $rolesExpired = false;
        if ($expired && $expired->num_rows) {
            while ($r = $expired->fetch_assoc()) {
                $uid = (int)$r['user_id'];
                $mysqli->query("UPDATE boom_rt_roles SET user_id = 0, assigned_at = 0, expires_at = 0 WHERE role_key = '" . rt_escape($r['role_key']) . "' AND user_id = '$uid'");
                if ($mysqli->affected_rows) {
                    $rolesExpired = true;
                    rt_send_notice($uid, 0, 'announce', 'انتهت مدة تتويجك في العرش الملكي. شكراً لمشاركتك، ويمكنك خوض المنافسة القادمة لاستعادة اللقب.');
                    rt_audit('title_expired', 'انتهت مدة رتبة ' . rt_role_label($r['role_key']), array('user_id' => $uid, 'role' => $r['role_key']), 0);
                }
            }
        }
        if ($rolesExpired) rt_role_map(true);
        if ($s['contest_state'] === 'active' && (int)$s['contest_ends'] > 0 && (int)$s['contest_ends'] <= $now) {
            rt_finalize_competition();
        }
    }

    function rt_maintenance_tick() {
        global $mysqli;
        $now = time();
        // One worker across all sessions may run economy, expiry and competition finalization every 20 seconds.
        $claim = $mysqli->query("UPDATE boom_rt_settings SET maintenance_at = '$now' WHERE id = 1 AND maintenance_at <= '" . ($now - 20) . "'");
        if ($claim && $mysqli->affected_rows === 1) {
            rt_cron_tick();
            return true;
        }
        return false;
    }

    function rt_cached_leaderboard($settings) {
        global $mysqli;
        $start = (int)$settings['contest_started'];
        $end = ($settings['contest_state'] === 'active') ? time() : (int)$settings['contest_ends'];
        if ($start < 1 || $end < $start) return array();
        $now = time();
        $cacheRaw = isset($settings['leaderboard_cache']) ? (string)$settings['leaderboard_cache'] : '';
        $cacheAt = isset($settings['leaderboard_cache_at']) ? (int)$settings['leaderboard_cache_at'] : 0;
        if ($cacheRaw !== '' && $cacheAt >= ($now - 30)) {
            $decoded = json_decode($cacheRaw, true);
            if (is_array($decoded)) return $decoded;
        }
        // A named lock keeps simultaneous chat sessions from running the same heavy aggregate.
        $lockQ = $mysqli->query("SELECT GET_LOCK('royal_throne_leaderboard', 0) AS got_lock");
        $lockRow = $lockQ ? $lockQ->fetch_assoc() : array();
        if (isset($lockRow['got_lock']) && (int)$lockRow['got_lock'] === 1) {
            try {
                $freshQ = $mysqli->query("SELECT leaderboard_cache, leaderboard_cache_at FROM boom_rt_settings WHERE id = 1 LIMIT 1");
                if ($freshQ && $freshQ->num_rows) {
                    $fresh = $freshQ->fetch_assoc();
                    if (!empty($fresh['leaderboard_cache']) && (int)$fresh['leaderboard_cache_at'] >= ($now - 30)) {
                        $decoded = json_decode((string)$fresh['leaderboard_cache'], true);
                        if (is_array($decoded)) return $decoded;
                    }
                }
                $all = rt_get_leaderboard($start, $end, 0);
                $json = json_encode($all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($json !== false) {
                    $safe = rt_escape($json);
                    $mysqli->query("UPDATE boom_rt_settings SET leaderboard_cache = '$safe', leaderboard_cache_at = '$now' WHERE id = 1");
                }
                return $all;
            } finally {
                $mysqli->query("SELECT RELEASE_LOCK('royal_throne_leaderboard')");
            }
        }
        // Serve stale cache rather than launching duplicate heavy queries for every visitor.
        if ($cacheRaw !== '') {
            $decoded = json_decode($cacheRaw, true);
            if (is_array($decoded)) return $decoded;
        }
        return array();
    }

    function rt_public_payload() {
        global $mysqli, $data;
        $s = rt_settings();
        $assetRows = rt_asset_rows();
        $roleRows = rt_role_rows(false);
        $roles = array();
        $powerMap = array('king' => (int)$s['king_power'], 'minister' => (int)$s['minister_power'], 'prince' => (int)$s['prince_power']);
        foreach (array('minister','king','prince') as $rk) {
            $r = isset($roleRows[$rk]) ? $roleRows[$rk] : array();
            $a = isset($assetRows[$rk]) ? $assetRows[$rk] : array();
            $uid = !empty($r['user_id']) ? (int)$r['user_id'] : 0;
            $roles[$rk] = array(
                'role' => $rk,
                'user_id' => $uid,
                'name' => !empty($r['user_name']) ? $r['user_name'] : '',
                'sex' => isset($r['user_sex']) ? (int)$r['user_sex'] : 1,
                'title' => rt_role_title($rk, isset($r['user_sex']) ? $r['user_sex'] : 1),
                'avatar' => myAvatar(!empty($r['user_tumb']) ? $r['user_tumb'] : (((int)(isset($r['user_sex']) ? $r['user_sex'] : 1) === 2) ? 'default_female.png' : 'default_male.png')),
                'power' => isset($powerMap[$rk]) ? $powerMap[$rk] : 0,
                'expires_at' => isset($r['expires_at']) ? (int)$r['expires_at'] : 0,
                'icon' => !empty($a['icon_path']) ? $a['icon_path'] : '',
                'frame' => !empty($a['frame_path']) ? $a['frame_path'] : '',
                'entry_text' => (string)$s[$rk . '_entry_text']
            );
        }
        $start = (int)$s['contest_started'];
        $end = (int)$s['contest_ends'];
        $allRanks = ($start > 0) ? rt_cached_leaderboard($s) : array();
        $board = array_slice($allRanks, 0, 15);
        $mine = array();
        foreach ($allRanks as $i => $u) {
            if ((int)$u['user_id'] === (int)$data['user_id']) { $mine = array_merge(array('position' => $i + 1), $u); break; }
        }
        $manager = rt_manager_permissions((int)$data['user_id']);
        $events = array();
        $eventQ = $mysqli->query("SELECT id, event_type, room_id, role_key, event_text, created_at FROM boom_rt_events WHERE created_at >= '" . (time() - 120) . "' ORDER BY id DESC LIMIT 10");
        if ($eventQ) while ($ev = $eventQ->fetch_assoc()) $events[] = $ev;
        return array(
            'enabled' => (int)$s['enabled'],
            'contest' => array('id' => (int)$s['contest_id'], 'state' => $s['contest_state'], 'days' => (int)$s['contest_days'], 'start' => $start, 'end' => $end, 'remaining' => max(0, $end - time())),
            'vault' => array('gold' => (int)$s['vault_gold'], 'ruby' => (int)$s['vault_ruby'], 'level' => (int)$s['vault_level']),
            'roles' => $roles,
            'leaderboard' => $board,
            'mine' => $mine,
            'manager' => $manager,
            'permissions' => array(
                'can_view' => rt_can_view_page((int)$data['user_id'], isset($data['user_rank']) ? (int)$data['user_rank'] : null),
                'can_assign_roles' => rt_can_assign_roles((int)$data['user_id'])
            ),
            'appearance' => array('page' => (int)$s['page_style'], 'card' => (int)$s['card_style'], 'sidebar' => (int)$s['sidebar_enabled'], 'sidebar_position' => $s['sidebar_position']),
            'events' => $events
        );
    }

    function rt_save_admin_section($post, $section) {
        global $mysqli;
        $section = (string)$section;
        $now = time();
        if ($section === 'contest') {
            $days = max(1, min(30, (int)(isset($post['contest_days']) ? $post['contest_days'] : 7)));
            $kingDays = max(1, min(365, (int)(isset($post['king_days']) ? $post['king_days'] : 7)));
            $ministerDays = max(1, min(365, (int)(isset($post['minister_days']) ? $post['minister_days'] : 7)));
            $princeDays = max(1, min(365, (int)(isset($post['prince_days']) ? $post['prince_days'] : 7)));
            $kingPower = max(1, min(100, (int)(isset($post['king_power']) ? $post['king_power'] : 100)));
            $ministerPower = max(1, min(100, (int)(isset($post['minister_power']) ? $post['minister_power'] : 80)));
            $princePower = max(1, min(100, (int)(isset($post['prince_power']) ? $post['prince_power'] : 70)));
            $ok = $mysqli->query("UPDATE boom_rt_settings SET contest_days='$days', king_days='$kingDays', minister_days='$ministerDays', prince_days='$princeDays', king_power='$kingPower', minister_power='$ministerPower', prince_power='$princePower', updated_at='$now' WHERE id=1");
            if (!$ok) return array('ok'=>false,'message'=>'تعذر حفظ إعدادات المنافسة.');
            rt_invalidate_leaderboard_cache();
            rt_audit('settings_saved','حفظ مدة المنافسة وقوة المناصب الملكية',array('contest_days'=>$days,'role_days'=>array('king'=>$kingDays,'minister'=>$ministerDays,'prince'=>$princeDays),'role_display_power'=>array('king'=>$kingPower,'minister'=>$ministerPower,'prince'=>$princePower)));
        }
        else if ($section === 'access') {
            $participate = rt_parse_rank_ids(isset($post['participate_ranks']) ? $post['participate_ranks'] : array());
            $view = rt_parse_rank_ids(isset($post['view_ranks']) ? $post['view_ranks'] : array());
            $p = rt_escape(implode(',', $participate));
            $v = rt_escape(implode(',', $view));
            $ok = $mysqli->query("UPDATE boom_rt_settings SET participate_ranks='$p', view_ranks='$v', updated_at='$now' WHERE id=1");
            if (!$ok) return array('ok'=>false,'message'=>'تعذر حفظ صلاحيات الرتب.');
            rt_invalidate_leaderboard_cache();
            rt_audit('settings_saved','حفظ صلاحيات المشاركة ومشاهدة صفحة العرش',array('participate_ranks'=>$participate,'view_ranks'=>$view));
        }
        else if ($section === 'economy') {
            $gold = max(0,(int)(isset($post['vault_gold'])?$post['vault_gold']:0));
            $ruby = max(0,(int)(isset($post['vault_ruby'])?$post['vault_ruby']:0));
            $level = max(0,(int)(isset($post['vault_level'])?$post['vault_level']:0));
            $hourGold = max(0,(int)(isset($post['hour_gold'])?$post['hour_gold']:0));
            $hourRuby = max(0,(int)(isset($post['hour_ruby'])?$post['hour_ruby']:0));
            $hourLevel = max(0,(int)(isset($post['hour_level'])?$post['hour_level']:0));
            $ok = $mysqli->query("UPDATE boom_rt_settings SET vault_gold='$gold', vault_ruby='$ruby', vault_level='$level', hour_gold='$hourGold', hour_ruby='$hourRuby', hour_level='$hourLevel', economy_last='$now', updated_at='$now' WHERE id=1");
            if (!$ok) return array('ok'=>false,'message'=>'تعذر حفظ إعدادات الخزينة.');
            rt_audit('settings_saved','حفظ رصيد الخزينة ومعدلات التجدد',array('vault'=>array('gold'=>$gold,'ruby'=>$ruby,'level'=>$level),'hourly'=>array('gold'=>$hourGold,'ruby'=>$hourRuby,'level'=>$hourLevel)));
        }
        else if ($section === 'appearance') {
            $enabled = !empty($post['enabled']) ? 1 : 0;
            $sidebar = !empty($post['sidebar_enabled']) ? 1 : 0;
            $sideValue = isset($post['sidebar_position']) ? (string)$post['sidebar_position'] : 'after_news';
            $sidebarPos = in_array($sideValue,array('after_room','after_wall','after_news','after_leaderboard','last'),true) ? $sideValue : 'after_news';
            $page = max(0,min(20,(int)(isset($post['page_style'])?$post['page_style']:0)));
            $card = max(0,min(20,(int)(isset($post['card_style'])?$post['card_style']:0)));
            $ok = $mysqli->query("UPDATE boom_rt_settings SET enabled='$enabled', sidebar_enabled='$sidebar', sidebar_position='".rt_escape($sidebarPos)."', page_style='$page', card_style='$card', updated_at='$now' WHERE id=1");
            if (!$ok) return array('ok'=>false,'message'=>'تعذر حفظ إعدادات الظهور والتصميم.');
            rt_audit('settings_saved','حفظ الظهور والقائمة الجانبية وتصميم العرش',array('enabled'=>$enabled,'sidebar'=>array('enabled'=>$sidebar,'position'=>$sidebarPos),'styles'=>array('page'=>$page,'cards'=>$card)));
        }
        else if ($section === 'entry') {
            $king = rt_escape(substr(trim((string)(isset($post['king_entry_text'])?$post['king_entry_text']:'')),0,240));
            $minister = rt_escape(substr(trim((string)(isset($post['minister_entry_text'])?$post['minister_entry_text']:'')),0,240));
            $prince = rt_escape(substr(trim((string)(isset($post['prince_entry_text'])?$post['prince_entry_text']:'')),0,240));
            $ok = $mysqli->query("UPDATE boom_rt_settings SET king_entry_text='$king', minister_entry_text='$minister', prince_entry_text='$prince', updated_at='$now' WHERE id=1");
            if (!$ok) return array('ok'=>false,'message'=>'تعذر حفظ نصوص الدخول.');
            rt_audit('settings_saved','حفظ رسائل دخول أصحاب الرتب',array('entry_text'=>array('king'=>$king,'minister'=>$minister,'prince'=>$prince)));
        }
        else if ($section === 'storm') {
            $enabled = !empty($post['storm_enabled']) ? 1 : 0;
            $modeValue = isset($post['storm_mode']) ? (string)$post['storm_mode'] : 'always';
            $mode = in_array($modeValue,array('always','hourly','every_n','once_room'),true) ? $modeValue : 'always';
            $every = max(2,min(100,(int)(isset($post['storm_every'])?$post['storm_every']:10)));
            $interval = max(1,min(1440,(int)(isset($post['storm_interval'])?$post['storm_interval']:60)));
            $ok = $mysqli->query("UPDATE boom_rt_settings SET storm_enabled='$enabled', storm_mode='".rt_escape($mode)."', storm_every='$every', storm_interval='$interval', updated_at='$now' WHERE id=1");
            if (!$ok) return array('ok'=>false,'message'=>'تعذر حفظ إعدادات تأثير الدخول.');
            rt_audit('settings_saved','حفظ إعدادات تأثير دخول الملك',array('storm'=>array('enabled'=>$enabled,'mode'=>$mode,'every_n'=>$every,'interval_minutes'=>$interval)));
        }
        else if ($section === 'awards') {
            $types = isset($post['award_type']) && is_array($post['award_type']) ? $post['award_type'] : array();
            $amounts = isset($post['award_amount']) && is_array($post['award_amount']) ? $post['award_amount'] : array();
            $enabled = isset($post['award_enabled']) && is_array($post['award_enabled']) ? $post['award_enabled'] : array();
            $audit = array();
            for ($rank=4; $rank<=15; $rank++) {
                $type = isset($types[$rank]) && in_array($types[$rank],array('none','gold','ruby','level'),true) ? $types[$rank] : 'none';
                $amount = isset($amounts[$rank]) ? max(0,(int)$amounts[$rank]) : 0;
                $on = (!empty($enabled[$rank]) && $type !== 'none' && $amount > 0) ? 1 : 0;
                $safeType = rt_escape($type);
                if (!$mysqli->query("REPLACE INTO boom_rt_awards (position_no,reward_type,reward_amount,enabled) VALUES ('$rank','$safeType','$amount','$on')")) return array('ok'=>false,'message'=>'تعذر حفظ جوائز المراكز.');
                $audit[$rank] = array('type'=>$type,'amount'=>$amount,'enabled'=>$on);
            }
            rt_audit('settings_saved','حفظ جوائز المراكز من الرابع إلى الخامس عشر',array('prizes'=>$audit));
        }
        else {
            return array('ok'=>false,'message'=>'قسم الحفظ غير معروف.');
        }
        return array('ok'=>true,'message'=>'تم حفظ هذا القسم بنجاح.');
    }

    function rt_save_admin_settings($post) {
        global $mysqli;
        rt_ensure_schema();
        $days = max(1, min(30, (int)(isset($post['contest_days']) ? $post['contest_days'] : 7)));
        $kingDays = max(1, min(365, (int)(isset($post['king_days']) ? $post['king_days'] : 7)));
        $ministerDays = max(1, min(365, (int)(isset($post['minister_days']) ? $post['minister_days'] : 7)));
        $princeDays = max(1, min(365, (int)(isset($post['prince_days']) ? $post['prince_days'] : 7)));
        $kingPower = max(1, min(100, (int)(isset($post['king_power']) ? $post['king_power'] : 100)));
        $ministerPower = max(1, min(100, (int)(isset($post['minister_power']) ? $post['minister_power'] : 80)));
        $princePower = max(1, min(100, (int)(isset($post['prince_power']) ? $post['prince_power'] : 70)));
        $gold = max(0, (int)(isset($post['vault_gold']) ? $post['vault_gold'] : 0));
        $ruby = max(0, (int)(isset($post['vault_ruby']) ? $post['vault_ruby'] : 0));
        $level = max(0, (int)(isset($post['vault_level']) ? $post['vault_level'] : 0));
        $hourGold = max(0, (int)(isset($post['hour_gold']) ? $post['hour_gold'] : 0));
        $hourRuby = max(0, (int)(isset($post['hour_ruby']) ? $post['hour_ruby'] : 0));
        $hourLevel = max(0, (int)(isset($post['hour_level']) ? $post['hour_level'] : 0));
        $enabled = !empty($post['enabled']) ? 1 : 0;
        $addonEnabled = $enabled;
        $sidebar = !empty($post['sidebar_enabled']) ? 1 : 0;
        $sideValue = isset($post['sidebar_position']) ? (string)$post['sidebar_position'] : 'after_news';
        $sidebarPos = in_array($sideValue, array('after_room','after_wall','after_news','after_leaderboard','last'), true) ? $sideValue : 'after_news';
        $pageStyle = max(0, min(20, (int)(isset($post['page_style']) ? $post['page_style'] : 0)));
        $cardStyle = max(0, min(20, (int)(isset($post['card_style']) ? $post['card_style'] : 0)));
        $stormEnabled = !empty($post['storm_enabled']) ? 1 : 0;
        $stormValue = isset($post['storm_mode']) ? (string)$post['storm_mode'] : 'always';
        $stormMode = in_array($stormValue, array('always','hourly','every_n','once_room'), true) ? $stormValue : 'always';
        $stormEvery = max(2, min(100, (int)(isset($post['storm_every']) ? $post['storm_every'] : 10)));
        $stormInterval = max(1, min(1440, (int)(isset($post['storm_interval']) ? $post['storm_interval'] : 60)));
        $kingText = rt_escape(substr(trim((string)(isset($post['king_entry_text']) ? $post['king_entry_text'] : '')), 0, 240));
        $ministerText = rt_escape(substr(trim((string)(isset($post['minister_entry_text']) ? $post['minister_entry_text'] : '')), 0, 240));
        $princeText = rt_escape(substr(trim((string)(isset($post['prince_entry_text']) ? $post['prince_entry_text'] : '')), 0, 240));
        $participateRanks = rt_parse_rank_ids(isset($post['participate_ranks']) ? $post['participate_ranks'] : array());
        $viewRanks = rt_parse_rank_ids(isset($post['view_ranks']) ? $post['view_ranks'] : array());
        $participateSql = rt_escape(implode(',', $participateRanks));
        $viewSql = rt_escape(implode(',', $viewRanks));
        $now = time();
        $ok = $mysqli->query("UPDATE boom_rt_settings SET enabled = '$enabled', contest_days = '$days', king_days = '$kingDays', minister_days = '$ministerDays', prince_days = '$princeDays',
            king_power = '$kingPower', minister_power = '$ministerPower', prince_power = '$princePower',
            participate_ranks = '$participateSql', view_ranks = '$viewSql',
            vault_gold = '$gold', vault_ruby = '$ruby', vault_level = '$level',
            hour_gold = '$hourGold', hour_ruby = '$hourRuby', hour_level = '$hourLevel', economy_last = '$now',
            sidebar_enabled = '$sidebar', sidebar_position = '" . rt_escape($sidebarPos) . "', page_style = '$pageStyle', card_style = '$cardStyle',
            storm_enabled = '$stormEnabled', storm_mode = '" . rt_escape($stormMode) . "', storm_every = '$stormEvery', storm_interval = '$stormInterval',
            king_entry_text = '$kingText', minister_entry_text = '$ministerText', prince_entry_text = '$princeText', leaderboard_cache = NULL, leaderboard_cache_at = 0, updated_at = '$now' WHERE id = 1");
        if (!$ok) return array('ok' => false, 'message' => 'تعذر حفظ الإعدادات.');
        $types = isset($post['award_type']) && is_array($post['award_type']) ? $post['award_type'] : array();
        $amounts = isset($post['award_amount']) && is_array($post['award_amount']) ? $post['award_amount'] : array();
        $enabled = isset($post['award_enabled']) && is_array($post['award_enabled']) ? $post['award_enabled'] : array();
        $prizeAudit = array();
        for ($rank = 4; $rank <= 15; $rank++) {
            $type = isset($types[$rank]) && in_array($types[$rank], array('none','gold','ruby','level'), true) ? $types[$rank] : 'none';
            $amount = isset($amounts[$rank]) ? max(0, (int)$amounts[$rank]) : 0;
            $on = (!empty($enabled[$rank]) && $type !== 'none' && $amount > 0) ? 1 : 0;
            $mysqli->query("REPLACE INTO boom_rt_awards (position_no, reward_type, reward_amount, enabled) VALUES ('$rank', '$type', '$amount', '$on')");
            $prizeAudit[$rank] = array('type' => $type, 'amount' => $amount, 'enabled' => $on);
        }
        rt_audit('settings_saved', 'حفظ إعدادات العرش والخزينة والتصاميم والجوائز', array(
            'enabled' => $addonEnabled,
            'contest_days' => $days,
            'role_days' => array('king' => $kingDays, 'minister' => $ministerDays, 'prince' => $princeDays),
            'role_display_power' => array('king' => $kingPower, 'minister' => $ministerPower, 'prince' => $princePower),
            'participate_ranks' => $participateRanks,
            'view_ranks' => $viewRanks,
            'vault' => array('gold' => $gold, 'ruby' => $ruby, 'level' => $level),
            'hourly' => array('gold' => $hourGold, 'ruby' => $hourRuby, 'level' => $hourLevel),
            'sidebar' => array('enabled' => $sidebar, 'position' => $sidebarPos),
            'styles' => array('page' => $pageStyle, 'cards' => $cardStyle),
            'storm' => array('enabled' => $stormEnabled, 'mode' => $stormMode, 'every_n' => $stormEvery, 'interval_minutes' => $stormInterval),
            'entry_text' => array('king' => $kingText, 'minister' => $ministerText, 'prince' => $princeText),
            'prizes' => $prizeAudit
        ));
        return array('ok' => true, 'message' => 'تم حفظ إعدادات العرش وجوائزه وصلاحيات الرؤية والمشاركة.');
    }

    function rt_upload_asset($role, $kind, $file) {
        global $mysqli;
        if (!in_array($role, array('king','minister','prince'), true) || !in_array($kind, array('icon','frame'), true)) return array('ok' => false, 'message' => 'نوع الملف غير صحيح.');
        if (empty($file) || !isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) return array('ok' => false, 'message' => 'اختر صورة أولاً.');
        if (!empty($file['size']) && (int)$file['size'] > 4 * 1024 * 1024) return array('ok' => false, 'message' => 'الحد الأقصى لحجم الصورة 4 ميجابايت.');
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !isset($info['mime'])) return array('ok' => false, 'message' => 'الملف ليس صورة صالحة.');
        if ((int)$info[0] < 16 || (int)$info[1] < 16 || (int)$info[0] > 4000 || (int)$info[1] > 4000) return array('ok' => false, 'message' => 'أبعاد الصورة يجب أن تكون بين 16 و4000 بكسل.');
        $exts = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp');
        if (!isset($exts[$info['mime']])) return array('ok' => false, 'message' => 'الصيغ المدعومة JPG وPNG وWebP فقط.');
        $ext = $exts[$info['mime']];
        $dir = dirname(__DIR__) . '/files/assets';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) return array('ok' => false, 'message' => 'تعذر إنشاء مجلد الصور.');
        $fileName = 'rt_' . $role . '_' . $kind . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $dir . '/' . $fileName;
        if (!move_uploaded_file($file['tmp_name'], $dest)) return array('ok' => false, 'message' => 'تعذر حفظ الصورة على الخادم.');
        $relative = 'addons/royal_throne/files/assets/' . $fileName;
        $col = ($kind === 'icon') ? 'icon_path' : 'frame_path';
        $safe = rt_escape($relative);
        $oldPath = '';
        $oldQ = $mysqli->query("SELECT $col FROM boom_rt_assets WHERE role_key = '" . rt_escape($role) . "' LIMIT 1");
        if ($oldQ && $oldQ->num_rows) { $oldRow = $oldQ->fetch_assoc(); $oldPath = (string)$oldRow[$col]; }
        $mysqli->query("INSERT IGNORE INTO boom_rt_assets (role_key) VALUES ('" . rt_escape($role) . "')");
        $saved = $mysqli->query("UPDATE boom_rt_assets SET $col = '$safe' WHERE role_key = '" . rt_escape($role) . "'");
        if (!$saved || $mysqli->affected_rows !== 1) {
            @unlink($dest);
            return array('ok' => false, 'message' => 'تعذر ربط الصورة بالرتبة في قاعدة البيانات.');
        }
        // Remove only a replaced file that is not referenced by any other royal asset slot.
        if ($oldPath !== '' && strpos($oldPath, 'addons/royal_throne/files/assets/') === 0) {
            $oldName = basename($oldPath);
            if (preg_match('/\Art_(king|minister|prince)_(icon|frame)_\d+_[a-f0-9]+\.(jpg|jpeg|png|webp)\z/i', $oldName)) {
                $oldSafe = rt_escape($oldPath);
                $refQ = $mysqli->query("SELECT COUNT(*) AS total FROM boom_rt_assets WHERE icon_path = '$oldSafe' OR frame_path = '$oldSafe'");
                $refRow = $refQ ? $refQ->fetch_assoc() : array('total' => 1);
                if ((int)$refRow['total'] === 0) {
                    $oldFile = $dir . '/' . $oldName;
                    if (is_file($oldFile) && !is_link($oldFile)) @unlink($oldFile);
                }
            }
        }
        rt_audit('asset_upload', 'رفع ' . ($kind === 'icon' ? 'أيقونة' : 'إطار صورة') . ' لرتبة ' . rt_role_label($role), array('role' => $role, 'kind' => $kind, 'path' => $relative));
        return array('ok' => true, 'message' => 'تم رفع الصورة بنجاح.', 'path' => $relative);
    }

    function rt_check_king_entry() {
        global $mysqli, $data;
        $uid = (int)$data['user_id'];
        $room = (int)$data['user_roomid'];
        if ($uid < 1 || $room < 1) return;
        $role = rt_role_for_user($uid);
        if (!in_array($role, array('king', 'minister', 'prince'), true)) return;
        $now = time();
        $s = rt_settings();
        if (empty($s)) return;

        if ($role !== 'king') {
            $last = $mysqli->query("SELECT room_id FROM boom_rt_entry_log WHERE king_user_id = '$uid' ORDER BY id DESC LIMIT 1");
            if ($last && $last->num_rows) {
                $prev = $last->fetch_assoc();
                if ((int)$prev['room_id'] === $room) return;
            }
            $mysqli->query("INSERT INTO boom_rt_entry_log (king_user_id, room_id, entered_at, effect_sent) VALUES ('$uid', '$room', '$now', 0)");
            $text = (string)$s[$role . '_entry_text'];
            if ($text !== '') rt_event('role_entry', $text, $room, $role);
            return;
        }

        $mysqli->begin_transaction();
        $stateQ = $mysqli->query("SELECT * FROM boom_rt_king_state WHERE id = 1 FOR UPDATE");
        if (!$stateQ || !$stateQ->num_rows) { $mysqli->rollback(); return; }
        $state = $stateQ->fetch_assoc();
        if ((int)$state['king_user_id'] !== $uid) {
            $count = 1;
            $trigger = !empty($s['storm_enabled']) && in_array($s['storm_mode'], array('always','hourly','once_room'), true);
            $mysqli->query("UPDATE boom_rt_king_state SET king_user_id = '$uid', last_room_id = '$room', transition_count = '$count', last_effect_room = " . ($trigger ? "'$room'" : '0') . ", last_effect_at = " . ($trigger ? "'$now'" : '0') . " WHERE id = 1");
            $mysqli->query("INSERT INTO boom_rt_entry_log (king_user_id, room_id, entered_at, effect_sent) VALUES ('$uid', '$room', '$now', '" . ($trigger ? 1 : 0) . "')");
            $mysqli->commit();
            $text = (string)$s['king_entry_text'];
            if ($text !== '') rt_event($trigger ? 'entry_storm' : 'role_entry', $text, $room, 'king');
            return;
        }
        if ((int)$state['last_room_id'] === $room) { $mysqli->commit(); return; }
        $count = (int)$state['transition_count'] + 1;
        $trigger = false;
        if (!empty($s['storm_enabled'])) {
            if ($s['storm_mode'] === 'always') $trigger = true;
            else if ($s['storm_mode'] === 'hourly') $trigger = ((int)$state['last_effect_at'] === 0 || $now - (int)$state['last_effect_at'] >= max(1, (int)$s['storm_interval']) * 60);
            else if ($s['storm_mode'] === 'every_n') $trigger = ($count % max(2, (int)$s['storm_every']) === 0);
            else if ($s['storm_mode'] === 'once_room') {
                $seen = $mysqli->query("SELECT id FROM boom_rt_entry_log WHERE king_user_id = '$uid' AND room_id = '$room' AND effect_sent = 1 LIMIT 1");
                $trigger = (!$seen || !$seen->num_rows);
            }
        }
        $mysqli->query("UPDATE boom_rt_king_state SET last_room_id = '$room', transition_count = '$count', last_effect_room = " . ($trigger ? "'$room'" : 'last_effect_room') . ", last_effect_at = " . ($trigger ? "'$now'" : 'last_effect_at') . " WHERE id = 1");
        $mysqli->query("INSERT INTO boom_rt_entry_log (king_user_id, room_id, entered_at, effect_sent) VALUES ('$uid', '$room', '$now', '" . ($trigger ? 1 : 0) . "')");
        $mysqli->commit();
        $text = (string)$s['king_entry_text'];
        if ($text !== '') rt_event($trigger ? 'entry_storm' : 'role_entry', $text, $room, 'king');
    }

    function rt_events_for_room($roomId) {
        global $mysqli;
        $roomId = (int)$roomId;
        $since = time() - 100;
        $q = $mysqli->query("SELECT id, event_type, room_id, role_key, event_text, created_at FROM boom_rt_events
            WHERE created_at >= '$since' AND (room_id = 0 OR room_id = '$roomId') ORDER BY id DESC LIMIT 8");
        $out = array();
        if ($q) while ($r = $q->fetch_assoc()) $out[] = $r;
        return $out;
    }
}
?>
