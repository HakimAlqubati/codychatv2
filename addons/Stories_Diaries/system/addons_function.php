<?php
if (!defined('BOOM')) { die(); }

if (!function_exists('sd_defaults')) {
function sd_defaults() {
    return array(
        'general' => array('enabled'=>1,'stories_enabled'=>1,'diaries_enabled'=>1,'show_menu'=>1),
        'stories' => array('expiry_hours'=>24,'text_display_seconds'=>5,'image_display_seconds'=>5,'text_max'=>200,'caption_max'=>140,'max_image_mb'=>10,'max_video_mb'=>50,'max_audio_mb'=>15,'max_batch_items'=>5,'publish_delay_seconds'=>0,'reactions_enabled'=>1,'replies_enabled'=>1,'viewers_enabled'=>1,'pin_enabled'=>1),
        'diaries' => array('expiry_days'=>30,'title_max'=>100,'text_max'=>5000,'max_image_mb'=>10,'max_video_mb'=>50,'max_audio_mb'=>15,'publish_delay_seconds'=>0,'comments_enabled'=>1,'replies_enabled'=>1,'nested_replies'=>1,'max_comment_depth'=>2,'comment_max'=>1000,'comment_reactions_enabled'=>1,'pin_enabled'=>1),
        'permissions' => array(
            'story_view'=>0,'story_publish'=>0,'story_edit'=>70,'story_delete'=>70,'story_pin'=>80,'story_react'=>0,'story_reply'=>0,'story_viewers'=>70,
            'diary_view'=>0,'diary_publish'=>0,'diary_edit'=>70,'diary_delete'=>70,'diary_pin'=>80,'diary_react'=>0,'diary_comment'=>0,'diary_reply'=>0,'comment_react'=>0,
            
        ),
        'owners' => array('edit'=>1,'delete'=>1,'pin'=>0,'viewers'=>1),
        'privacy' => array('friends_enabled'=>1,'rank_enabled'=>1,'private_enabled'=>1),
        'wallet' => array('enabled'=>0,'story_text'=>0,'story_image'=>0,'story_video'=>0,'story_audio'=>0,'diary_text'=>0,'diary_image'=>0,'diary_video'=>0,'diary_audio'=>0),
        'notifications' => array('story_reactions'=>1,'story_replies'=>1,'diary_reactions'=>1,'diary_comments'=>1,'comment_replies'=>1,'friends_new_story'=>0,'native_bridge'=>0),
        'reactions' => array(
            array('key'=>'like','label'=>'إعجاب','emoji'=>'👍'),
            array('key'=>'love','label'=>'أحببته','emoji'=>'❤️'),
            array('key'=>'funny','label'=>'مضحك','emoji'=>'😆'),
            array('key'=>'dislike','label'=>'عدم إعجاب','emoji'=>'👎')
        ),
        'appearance' => array('ring_new'=>'linear-gradient(45deg,#f09433 0%,#e6683c 25%,#dc2743 50%,#cc2366 75%,#bc1888 100%)','ring_seen'=>'#D1D5DB','ring_special'=>'#4F46E5','ring_size'=>64,'ring_thickness'=>2.5,'card_radius'=>14,'story_grid_height'=>224,'nav_counter_enabled'=>1,'nav_counter_background'=>'#2563EB','nav_counter_text'=>'#FFFFFF','nav_counter_size'=>22,'nav_counter_font_size'=>10),
        'storage' => array('max_total_mb'=>2048,'staging_hours'=>24),
        'moderation' => array('allow_reports'=>1)
    );
}
}

if (!function_exists('sd_config')) {
function sd_config($refresh = false) {
    global $mysqli;
    static $cached = null;
    if ($cached !== null && !$refresh) return $cached;
    $defaults = sd_defaults();
    $raw = '';
    $stmt = $mysqli->prepare('SELECT config_json FROM boom_sd_settings WHERE id = 1 LIMIT 1');
    if ($stmt) {
        if ($stmt->execute()) {
            $stmt->bind_result($rawValue);
            if ($stmt->fetch()) $raw = (string)$rawValue;
        }
        $stmt->close();
    }
    $saved = json_decode($raw, true);
    $cached = is_array($saved) ? array_replace_recursive($defaults, $saved) : $defaults;
    // Migrate the previous combined timer to separate text/image durations once.
    if (isset($saved['stories']['display_seconds'])) {
        $legacyDuration = max(1, min(60, (int)$saved['stories']['display_seconds']));
        if (!array_key_exists('text_display_seconds', $saved['stories'])) $cached['stories']['text_display_seconds'] = $legacyDuration;
        if (!array_key_exists('image_display_seconds', $saved['stories'])) $cached['stories']['image_display_seconds'] = $legacyDuration;
    }
    unset($cached['stories']['display_seconds']);

    // Preserve saved reaction order and custom reactions; defaults still use the supplied SVG assets.
    if (isset($saved['reactions']) && is_array($saved['reactions'])) {
        if (!$saved['reactions']) { $cached['reactions'] = array(); }
        else {
        $savedKeys = array();
        foreach ($saved['reactions'] as $reactionRow) if (is_array($reactionRow) && isset($reactionRow['key'])) $savedKeys[] = (string)$reactionRow['key'];
        if (array_intersect($savedKeys, array('heart','haha','fire','sad')) && !array_intersect($savedKeys, array('love','funny','dislike'))) {
            $cached['reactions'] = $defaults['reactions'];
        } else {
            $defaultByKey = array();
            foreach ($defaults['reactions'] as $reactionRow) $defaultByKey[$reactionRow['key']] = $reactionRow;
            $normalised = array(); $seen = array(); $seenEmoji = array();
            foreach (array_slice($saved['reactions'], 0, 12) as $row) {
                if (!is_array($row)) continue;
                $key = isset($row['key']) ? preg_replace('/[^a-z0-9_-]/i', '', (string)$row['key']) : '';
                if ($key === '' || isset($seen[$key])) continue;
                $fallback = isset($defaultByKey[$key]) ? $defaultByKey[$key] : array('label'=>$key, 'emoji'=>'✨');
                $emoji = isset($row['emoji']) && trim((string)$row['emoji']) !== '' ? (string)$row['emoji'] : $fallback['emoji'];
                $label = isset($row['label']) && trim((string)$row['label']) !== '' ? (string)$row['label'] : $fallback['label'];
                if (isset($seenEmoji[$emoji])) continue;
                $seen[$key] = true; $seenEmoji[$emoji] = true;
                $normalised[] = array('key'=>$key, 'label'=>$label, 'emoji'=>$emoji);
            }
            $cached['reactions'] = $normalised;
        }
        }
    }
    return $cached;
}
}

if (!function_exists('sd_update_config')) {
function sd_update_config($config, $actorId = 0) {
    global $mysqli;
    $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) return false;
    $now = time();
    $stmt = $mysqli->prepare('INSERT INTO boom_sd_settings (id, config_json, updated_by, updated_at) VALUES (1, ?, ?, ?) ON DUPLICATE KEY UPDATE config_json = VALUES(config_json), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)');
    if (!$stmt) return false;
    $stmt->bind_param('sii', $json, $actorId, $now);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) sd_config(true);
    return $ok;
}
}

if (!function_exists('sd_storage_dir')) {
function sd_storage_dir($create = false) {
    $base = rtrim(dirname(BOOM_PATH), '/\\');
    $local = $base . DIRECTORY_SEPARATOR . '.stories_diaries_private';
    $fallback = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'cody_sd_' . substr(hash('sha256', BOOM_PATH), 0, 18);
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $localResolved = realpath($local) ?: $local;
    $insideDocumentRoot = $documentRoot && ($localResolved === $documentRoot || strpos($localResolved, rtrim($documentRoot, '/\\') . DIRECTORY_SEPARATOR) === 0);

    // Once the fallback directory exists, keep using it so uploads and reads resolve identically.
    if (is_dir($fallback)) return $fallback;

    $localUsable = !$insideDocumentRoot && (is_dir($local) ? is_readable($local) && is_writable($local) : is_writable($base));
    if ($localUsable) {
        if ($create && !is_dir($local) && !@mkdir($local, 0750, true)) $localUsable = false;
        if ($localUsable) return $local;
    }

    if ($create && !is_dir($fallback)) @mkdir($fallback, 0750, true);
    return $fallback;
}
}

if (!function_exists('sd_media_path')) {
function sd_media_path($filename) {
    if (!is_string($filename) || !preg_match('/\A[a-f0-9]{40,64}\.(?:jpg|jpeg|png|webp|gif|mp4|webm|mp3|ogg|wav)\z/i', $filename)) return false;
    $base = realpath(sd_storage_dir(false));
    if (!$base) return false;
    $path = $base . DIRECTORY_SEPARATOR . $filename;
    $real = realpath($path);
    if (!$real || strpos($real, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) !== 0 || !is_file($real)) return false;
    return $real;
}
}

if (!function_exists('sd_rank_can')) {
function sd_rank_can($permission, $user = null) {
    global $data;
    $config = sd_config();
    $user = is_array($user) ? $user : $data;
    $required = isset($config['permissions'][$permission]) ? (int)$config['permissions'][$permission] : 0;
    return isset($user['user_rank']) && (int)$user['user_rank'] >= $required;
}
}

if (!function_exists('sd_is_admin')) {
function sd_is_admin() {
    return function_exists('canManageAddons') && canManageAddons();
}
}

if (!function_exists('sd_can')) {
function sd_can($permission, $ownerId = 0, $ownerAction = '') {
    global $data;
    if (sd_is_admin()) return true;
    if ($ownerId > 0 && isset($data['user_id']) && (int)$ownerId === (int)$data['user_id'] && $ownerAction !== '') {
        $config = sd_config();
        if (!empty($config['owners'][$ownerAction])) return true;
    }
    return sd_rank_can($permission);
}
}

if (!function_exists('sd_is_friend')) {
function sd_is_friend($userA, $userB) {
    global $mysqli;
    $a = (int)$userA; $b = (int)$userB;
    if ($a < 1 || $b < 1 || $a === $b) return false;
    $stmt = $mysqli->prepare("SELECT id FROM boom_friends WHERE ((hunter = ? AND target = ?) OR (hunter = ? AND target = ?)) AND fstatus = 3 LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('iiii', $a, $b, $b, $a);
    $stmt->execute(); $stmt->store_result();
    $ok = $stmt->num_rows > 0; $stmt->close();
    return $ok;
}
}

if (!function_exists('sd_validate_privacy')) {
function sd_validate_privacy($value, $config = null, $existingValue = '') {
    $value = (string)$value;
    if (!in_array($value, array('public','friends','private','rank'), true)) return false;
    if ($value === (string)$existingValue) return $value;
    $config = is_array($config) ? $config : sd_config();
    if ($value === 'friends' && empty($config['privacy']['friends_enabled'])) return false;
    if ($value === 'private' && empty($config['privacy']['private_enabled'])) return false;
    if ($value === 'rank' && empty($config['privacy']['rank_enabled'])) return false;
    return $value;
}
}

if (!function_exists('sd_can_view')) {
function sd_can_view($item, $kind = 'story', $viewerData = null) {
    global $data;
    $viewerData = is_array($viewerData) ? $viewerData : $data;
    $owner = (int)$item['user_id'];
    $viewer = (int)$viewerData['user_id'];
    if ($owner === $viewer || ($viewerData === $data && sd_is_admin())) return true;
    $config = sd_config();
    $viewPermission = $kind === 'story' ? 'story_view' : 'diary_view';
    if (!sd_rank_can($viewPermission, $viewerData)) return false;
    $privacy = (string)$item['privacy'];
    if ($privacy === 'public') return true;
    if ($privacy === 'friends') return !empty($config['privacy']['friends_enabled']) && sd_is_friend($viewer, $owner);
    if ($privacy === 'rank') return !empty($config['privacy']['rank_enabled']) && (int)$viewerData['user_rank'] >= (int)$item['privacy_rank'];
    return false;
}
}

if (!function_exists('sd_user_public')) {
function sd_user_public($user) {
    return array(
        'id' => (int)$user['user_id'],
        'name' => (string)$user['user_name'],
        'avatar' => function_exists('myAvatar') ? myAvatar($user['user_tumb']) : 'default_images/avatar/default_avatar.png',
        'rank' => (int)$user['user_rank']
    );
}
}

if (!function_exists('sd_relative_time')) {
function sd_relative_time($stamp) {
    if (function_exists('displayDate')) return displayDate((int)$stamp);
    $delta = max(0, time() - (int)$stamp);
    if ($delta < 60) return 'الآن';
    if ($delta < 3600) return 'منذ ' . (int)floor($delta / 60) . ' دقيقة';
    if ($delta < 86400) return 'منذ ' . (int)floor($delta / 3600) . ' ساعة';
    return 'منذ ' . (int)floor($delta / 86400) . ' يوم';
}
}

if (!function_exists('sd_log')) {
function sd_log($action, $objectType = '', $objectId = 0, $details = '') {
    global $mysqli, $data;
    $actor = isset($data['user_id']) ? (int)$data['user_id'] : 0;
    $stmt = $mysqli->prepare('INSERT INTO boom_sd_operations (actor_id, action_name, object_type, object_id, details, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    if (!$stmt) return false;
    $now = time(); $id = (int)$objectId; $action = substr((string)$action, 0, 64); $objectType = substr((string)$objectType, 0, 16); $details = substr((string)$details, 0, 1000);
    $stmt->bind_param('issisi', $actor, $action, $objectType, $id, $details, $now);
    $ok = $stmt->execute(); $stmt->close();
    return $ok;
}
}

if (!function_exists('sd_notify')) {
function sd_notify($recipient, $actor, $objectType, $objectId, $eventType, $message, $dedupeKey) {
    global $mysqli;
    $recipient = (int)$recipient; $actor = (int)$actor; $objectId = (int)$objectId; $now = time();
    if ($recipient < 1 || $recipient === $actor) return false;
    $stmt = $mysqli->prepare('INSERT IGNORE INTO boom_sd_notifications (recipient_id, actor_id, object_type, object_id, event_type, message, dedupe_key, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) return false;
    $stmt->bind_param('iisisssi', $recipient, $actor, $objectType, $objectId, $eventType, $message, $dedupeKey, $now);
    $ok = $stmt->execute(); $inserted = $stmt->affected_rows > 0; $stmt->close();
    $cfg = sd_config();
    if ($inserted && !empty($cfg['notifications']['native_bridge']) && function_exists('boomNotify')) {
        $nativeMessage = $message;
        @boomNotify('custom', array('hunter'=>$actor, 'target'=>$recipient, 'source'=>'post', 'sourceid'=>$objectId, 'custom'=>$nativeMessage, 'icon'=>'post', 'class'=>'show_post', 'data'=>$objectId));
    }
    return $ok;
}
}

if (!function_exists('sd_operation_allowed')) {
function sd_operation_allowed($item, $permission, $ownerAction = '') {
    return sd_can($permission, (int)$item['user_id'], $ownerAction);
}
}

if (!function_exists('sd_format_media')) {
function sd_format_media($media) {
    if (empty($media)) return null;
    return array(
        'id'=>(int)$media['media_id'],
        'kind'=>(string)$media['media_kind'],
        'mime'=>(string)$media['mime_type'],
        'size'=>(int)$media['file_size'],
        'url'=>'addons/Stories_Diaries/files/media.php?id='.(int)$media['media_id'].'&token='.(function_exists('setToken') ? rawurlencode(setToken()) : '')
    );
}
}

if (!function_exists('sd_find_story')) {
function sd_find_story($id) {
    global $mysqli;
    $cfg = sd_config();
    if (empty($cfg['general']['enabled']) || empty($cfg['general']['stories_enabled'])) return null;
    $stmt = $mysqli->prepare('SELECT s.*, u.user_name, u.user_tumb, u.user_rank, f.media_id, f.media_kind, f.mime_type, f.file_size, f.file_name, (SELECT COUNT(*) FROM boom_sd_story_views v WHERE v.story_id=s.story_id) AS view_count FROM boom_sd_stories s JOIN boom_users u ON u.user_id=s.user_id LEFT JOIN boom_sd_files f ON f.story_id=s.story_id WHERE s.story_id = ? AND s.status = 1 AND s.expires_at > ? LIMIT 1');
    if (!$stmt) return null;
    $now = time(); $id = (int)$id;
    $stmt->bind_param('ii', $id, $now); $stmt->execute();
    $res = $stmt->get_result(); $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}
}

if (!function_exists('sd_find_diary')) {
function sd_find_diary($id) {
    global $mysqli;
    $cfg = sd_config();
    if (empty($cfg['general']['enabled']) || empty($cfg['general']['diaries_enabled'])) return null;
    $stmt = $mysqli->prepare('SELECT d.*, u.user_name, u.user_tumb, u.user_rank, f.media_id, f.media_kind, f.mime_type, f.file_size, f.file_name FROM boom_sd_diaries d JOIN boom_users u ON u.user_id=d.user_id LEFT JOIN boom_sd_files f ON f.diary_id=d.diary_id WHERE d.diary_id = ? AND d.status = 1 AND d.expires_at > ? LIMIT 1');
    if (!$stmt) return null;
    $now = time(); $id = (int)$id;
    $stmt->bind_param('ii', $id, $now); $stmt->execute();
    $res = $stmt->get_result(); $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}
}


if (!function_exists('sd_ensure_uploads_table')) {
function sd_ensure_uploads_table() {
    static $ready = false;
    global $mysqli;
    if ($ready) return true;
    $probe = $mysqli->query("SHOW TABLES LIKE 'boom_sd_uploads'");
    if ($probe && $probe->num_rows > 0) { $ready = true; return true; }
    // Apply the canonical idempotent schema once when upgrading an existing installation.
    $schemaFile = __DIR__ . '/database/schema.sql';
    if (!is_file($schemaFile) || !is_readable($schemaFile)) return false;
    $schema = file_get_contents($schemaFile);
    if (!is_string($schema) || $schema === '') return false;
    $statements = preg_split('/;\s*(?:\r?\n|$)/', trim($schema));
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '' && !$mysqli->query($statement)) return false;
    }
    $probe = $mysqli->query("SHOW TABLES LIKE 'boom_sd_uploads'");
    $ready = $probe && $probe->num_rows > 0;
    return $ready;
}
}

if (!function_exists('sd_get_media')) {
function sd_get_media($mediaId) {
    global $mysqli;
    $id = (int)$mediaId;
    $stmt = $mysqli->prepare('SELECT * FROM boom_sd_files WHERE media_id = ? LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('i', $id); $stmt->execute();
    $res = $stmt->get_result(); $row = $res ? $res->fetch_assoc() : null; $stmt->close();
    return $row ?: null;
}
}
?>
