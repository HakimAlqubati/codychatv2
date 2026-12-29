<?php
$ad = array(
    'name' => 'chat_notifications',
    'access' => 0,
    'sql' => "
CREATE TABLE IF NOT EXISTS boom_chatnotif_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    page_enabled TINYINT(1) NOT NULL DEFAULT 1,
    menu_enabled TINYINT(1) NOT NULL DEFAULT 1,
    private_enabled TINYINT(1) NOT NULL DEFAULT 1,
    native_enabled TINYINT(1) NOT NULL DEFAULT 1,
    native_system_id INT UNSIGNED NOT NULL DEFAULT 0,
    ticker_enabled TINYINT(1) NOT NULL DEFAULT 1,
    ticker_interval INT UNSIGNED NOT NULL DEFAULT 6,
    updated_by INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO boom_chatnotif_settings (id, enabled, page_enabled, menu_enabled, private_enabled, native_enabled, ticker_enabled, ticker_interval) VALUES (1, 1, 1, 1, 1, 1, 1, 6);

CREATE TABLE IF NOT EXISTS boom_chatnotif_announcements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    body MEDIUMTEXT NOT NULL,
    image_path VARCHAR(255) NOT NULL DEFAULT '',
    sender_id INT UNSIGNED NOT NULL DEFAULT 0,
    sender_name VARCHAR(100) NOT NULL DEFAULT '',
    audience VARCHAR(16) NOT NULL DEFAULT 'all',
    target_rank SMALLINT NOT NULL DEFAULT 0,
    show_ticker TINYINT(1) NOT NULL DEFAULT 0,
    created_at INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at INT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    native_requested TINYINT(1) NOT NULL DEFAULT 0,
    native_sender_mode VARCHAR(12) NOT NULL DEFAULT 'current',
    native_sender_id INT UNSIGNED NOT NULL DEFAULT 0,
    native_sent TINYINT NOT NULL DEFAULT 0,
    INDEX idx_cnotif_announcement_feed (status, is_deleted, expires_at, created_at),
    INDEX idx_cnotif_announcement_audience (audience, target_rank),
    INDEX idx_cnotif_announcement_sender (sender_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_chatnotif_targets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    announcement_id INT UNSIGNED NOT NULL,
    target_type VARCHAR(16) NOT NULL DEFAULT 'all',
    target_value INT NOT NULL DEFAULT 0,
    created_at INT UNSIGNED NOT NULL DEFAULT 0,
    INDEX idx_cnotif_target_announcement (announcement_id),
    INDEX idx_cnotif_target_rank (target_type, target_value)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_chatnotif_private (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    body MEDIUMTEXT NOT NULL,
    image_path VARCHAR(255) NOT NULL DEFAULT '',
    sender_id INT UNSIGNED NOT NULL DEFAULT 0,
    sender_name VARCHAR(100) NOT NULL DEFAULT '',
    created_at INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at INT UNSIGNED NOT NULL DEFAULT 0,
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    native_requested TINYINT(1) NOT NULL DEFAULT 0,
    native_sender_mode VARCHAR(12) NOT NULL DEFAULT 'current',
    native_sender_id INT UNSIGNED NOT NULL DEFAULT 0,
    native_sent TINYINT NOT NULL DEFAULT 0,
    INDEX idx_cnotif_private_sender (sender_id),
    INDEX idx_cnotif_private_state (status, is_deleted, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_chatnotif_private_recipient (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    notification_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_cnotif_private_recipient (notification_id, user_id),
    INDEX idx_cnotif_private_user (user_id, notification_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_chatnotif_reads (
    ref_type VARCHAR(16) NOT NULL,
    ref_id INT UNSIGNED NOT NULL,
    viewer_key CHAR(64) NOT NULL,
    user_id INT UNSIGNED NOT NULL DEFAULT 0,
    viewed_at INT UNSIGNED NOT NULL DEFAULT 0,
    read_at INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (ref_type, ref_id, viewer_key),
    INDEX idx_cnotif_reads_user (user_id, ref_type, read_at),
    INDEX idx_cnotif_reads_ref (ref_type, ref_id, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_chatnotif_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(32) NOT NULL,
    ref_type VARCHAR(16) NOT NULL DEFAULT '',
    ref_id INT UNSIGNED NOT NULL DEFAULT 0,
    actor_id INT UNSIGNED NOT NULL DEFAULT 0,
    actor_name VARCHAR(100) NOT NULL DEFAULT '',
    result VARCHAR(16) NOT NULL DEFAULT 'success',
    details TEXT NOT NULL,
    created_at INT UNSIGNED NOT NULL DEFAULT 0,
    INDEX idx_cnotif_log_time (created_at),
    INDEX idx_cnotif_log_actor (actor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"
);

// Reversible global-page hook: CodyChat has a native addon output hook inside the chat view,
// but no global ticker hook. This tiny marker block loads only this addon's ticker bridge.
$cnfRoot = dirname(__DIR__, 3);
$cnfHeadFile = $cnfRoot . '/control/head_load.php';
$cnfBegin = '<!-- CHAT_NOTIFICATIONS_GLOBAL_BEGIN -->';
$cnfEnd = '<!-- CHAT_NOTIFICATIONS_GLOBAL_END -->';
if (is_file($cnfHeadFile) && is_writable($cnfHeadFile)) {
    $cnfHeadContent = file_get_contents($cnfHeadFile);
    if ($cnfHeadContent !== false && strpos($cnfHeadContent, $cnfBegin) === false && strpos($cnfHeadContent, '</head>') !== false) {
        $cnfHook = "\n{$cnfBegin}\n<?php if (is_file(BOOM_PATH . '/addons/chat_notifications/files/global.php')) { require BOOM_PATH . '/addons/chat_notifications/files/global.php'; } ?>\n{$cnfEnd}\n";
        $cnfHeadContent = str_replace('</head>', $cnfHook . '</head>', $cnfHeadContent);
        file_put_contents($cnfHeadFile, $cnfHeadContent, LOCK_EX);
    }
}
?>
