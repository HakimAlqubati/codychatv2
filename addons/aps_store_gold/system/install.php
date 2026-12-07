<?php
if (!defined('BOOM')) {
    die();
}

$ad = array(
    'name' => 'aps_store_gold',
    'access' => 1,
);

function apsStoreColumnExists($table, $column) {
    global $mysqli;
    $allowed = array('boom_users', 'boom_store');
    if (!in_array($table, $allowed, true) || !preg_match('/\\A[a-zA-Z0-9_]+\\z/', $column)) {
        return false;
    }
    $result = $mysqli->query("SHOW COLUMNS FROM `{$table}` LIKE '" . $mysqli->real_escape_string($column) . "'");
    return $result && $result->num_rows > 0;
}

function apsStoreEnsureColumn($table, $column, $definition) {
    global $mysqli;
    if (apsStoreColumnExists($table, $column)) {
        return true;
    }
    return (bool)$mysqli->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
}

// Create the store table only when it does not exist. Never drop user or store data.
$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_store` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `store_name` varchar(255) NOT NULL DEFAULT '',
    `store_gold` int(11) NOT NULL DEFAULT 0,
    `store_info` varchar(255) NOT NULL DEFAULT '',
    `store_type` int(11) NOT NULL DEFAULT 1,
    `store_rank` int(11) NOT NULL DEFAULT 0,
    `store_click` varchar(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Migrate the legacy currency column only when the new column is absent.
if (!apsStoreColumnExists('boom_store', 'store_gold')) {
    if (apsStoreColumnExists('boom_store', 'store_quiz')) {
        $mysqli->query("ALTER TABLE `boom_store` CHANGE `store_quiz` `store_gold` int(11) NOT NULL DEFAULT 0");
    } else {
        apsStoreEnsureColumn('boom_store', 'store_gold', "int(11) NOT NULL DEFAULT 0");
    }
}

// Ensure all columns used by this add-on are present without deleting legacy columns.
apsStoreEnsureColumn('boom_store', 'store_name', "varchar(255) NOT NULL DEFAULT ''");
apsStoreEnsureColumn('boom_store', 'store_info', "varchar(255) NOT NULL DEFAULT ''");
apsStoreEnsureColumn('boom_store', 'store_type', "int(11) NOT NULL DEFAULT 1");
apsStoreEnsureColumn('boom_store', 'store_rank', "int(11) NOT NULL DEFAULT 0");
apsStoreEnsureColumn('boom_store', 'store_click', "varchar(255) NOT NULL DEFAULT ''");

$userColumns = array(
    'user_music' => "varchar(255) NOT NULL DEFAULT ''",
    'user_profile' => "varchar(255) NOT NULL DEFAULT ''",
    'user_photo' => "varchar(255) NOT NULL DEFAULT ''",
    'user_shadow' => "varchar(255) NOT NULL DEFAULT ''",
    'user_frame' => "varchar(255) NOT NULL DEFAULT ''",
    'user_icon' => "varchar(255) NOT NULL DEFAULT ''",
    'user_badge' => "varchar(255) NOT NULL DEFAULT ''",
);
foreach ($userColumns as $column => $definition) {
    apsStoreEnsureColumn('boom_users', $column, $definition);
}

$mysqli->query("INSERT IGNORE INTO `boom_store`
    (`id`, `store_name`, `store_gold`, `store_info`, `store_type`, `store_rank`, `store_click`) VALUES
    (1, 'Profile music', 10, 'Empty', 2, 0, 'openSongProfile'),
    (2, 'Profile shadow', 1000, 'Empty', 1, 0, 'openShadowProfile'),
    (3, 'Profile color', 1000, 'Empty', 1, 0, 'openColorProfile'),
    (4, 'Background image', 15, 'Empty', 2, 0, 'openPhotoProfile'),
    (5, 'Photo frame', 20, 'Empty', 2, 0, 'openFrameProfile'),
    (6, 'Icon color', 1000, 'Empty', 1, 0, 'openIconProfile'),
    (7, 'Name badge', 1000, 'Empty', 1, 0, 'openBadgeProfile')");

$mysqli->query("CREATE TABLE IF NOT EXISTS `aps_store_purchases` (
    `purchase_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `product_id` int(11) NOT NULL,
    `product_name` varchar(255) NOT NULL DEFAULT '',
    `amount` bigint(20) unsigned NOT NULL DEFAULT 0,
    `wallet_type` tinyint(3) NOT NULL DEFAULT 1,
    `purchased_at` int(11) NOT NULL DEFAULT 0,
    PRIMARY KEY (`purchase_id`),
    KEY `idx_aps_purchase_user_time` (`user_id`, `purchased_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Use the unified frame engine if installed; its schema helper is safe to run repeatedly.
$frameHelper = BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php';
if (is_file($frameHelper)) {
    require_once $frameHelper;
    if (function_exists('aaEnsureFrameSchema')) {
        aaEnsureFrameSchema();

        // Preserve the one legacy APS frame asset and users who had selected it.
        $legacyFrame = BOOM_PATH . '/addons/aps_store_gold/files/frame/f13.webp';
        $unifiedFrame = BOOM_PATH . '/addons/AA_photo_frame/files/frame/store_aps_f13.webp';
        if (is_file($legacyFrame) && !is_link($legacyFrame) && !is_file($unifiedFrame) && function_exists('getimagesize')) {
            $imageInfo = @getimagesize($legacyFrame);
            if ($imageInfo && isset($imageInfo['mime']) && $imageInfo['mime'] === 'image/webp') {
                @copy($legacyFrame, $unifiedFrame);
                if (is_file($unifiedFrame)) @chmod($unifiedFrame, 0644);
            }
        }

        $legacyUsers = $mysqli->query("SELECT user_id, user_frame FROM boom_users WHERE user_frame <> '' AND user_frame <> 'user'");
        if ($legacyUsers) {
            $saveFrame = $mysqli->prepare("INSERT IGNORE INTO photo_frames (user_id, frame_name) VALUES (?, ?)");
            $readFrame = $mysqli->prepare("SELECT frame_name FROM photo_frames WHERE user_id = ? LIMIT 1");
            $syncFrame = $mysqli->prepare("UPDATE boom_users SET user_frame = ? WHERE user_id = ? LIMIT 1");
            if ($saveFrame && $readFrame && $syncFrame) {
                while ($legacyUser = $legacyUsers->fetch_assoc()) {
                    $uid = (int)$legacyUser['user_id'];
                    $oldName = basename((string)$legacyUser['user_frame']);
                    $newName = ($oldName === 'f13.webp' && aaSafeFrame('store_aps_f13.webp')) ? 'store_aps_f13.webp' : aaSafeFrame($oldName);
                    if (!$newName) continue;
                    $saveFrame->bind_param('is', $uid, $newName);
                    $saveFrame->execute();
                    $readFrame->bind_param('i', $uid);
                    $readFrame->execute();
                    $currentFrameResult = $readFrame->get_result();
                    $currentFrameRow = $currentFrameResult ? $currentFrameResult->fetch_assoc() : false;
                    if ($currentFrameRow && aaSafeFrame($currentFrameRow['frame_name'])) {
                        $currentName = $currentFrameRow['frame_name'];
                        $syncFrame->bind_param('si', $currentName, $uid);
                        $syncFrame->execute();
                    }
                }
                $saveFrame->close();
                $readFrame->close();
                $syncFrame->close();
            } else {
                if ($saveFrame) $saveFrame->close();
                if ($readFrame) $readFrame->close();
                if ($syncFrame) $syncFrame->close();
            }
        }
    }
}
?>