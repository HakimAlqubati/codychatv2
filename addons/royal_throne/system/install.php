<?php
/* Royal Throne installer. This file is included by the native addon installer. */
$ad = array(
    'name' => 'royal_throne',
    'access' => 0,
    'load' => 0,
);

$tables = array();
$tables[] = "CREATE TABLE IF NOT EXISTS boom_rt_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    contest_days TINYINT UNSIGNED NOT NULL DEFAULT 7,
    contest_state VARCHAR(16) NOT NULL DEFAULT 'idle',
    contest_id INT UNSIGNED NOT NULL DEFAULT 0,
    participate_ranks VARCHAR(120) NOT NULL DEFAULT '1,50,70,80,90,100',
    view_ranks VARCHAR(120) NOT NULL DEFAULT '1,50,70,80,90,100',
    contest_started INT UNSIGNED NOT NULL DEFAULT 0,
    contest_ends INT UNSIGNED NOT NULL DEFAULT 0,
    king_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
    minister_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
    prince_days SMALLINT UNSIGNED NOT NULL DEFAULT 7,
    king_power TINYINT UNSIGNED NOT NULL DEFAULT 100,
    minister_power TINYINT UNSIGNED NOT NULL DEFAULT 80,
    prince_power TINYINT UNSIGNED NOT NULL DEFAULT 70,
    vault_gold BIGINT UNSIGNED NOT NULL DEFAULT 0,
    vault_ruby BIGINT UNSIGNED NOT NULL DEFAULT 0,
    vault_level BIGINT UNSIGNED NOT NULL DEFAULT 0,
    hour_gold BIGINT UNSIGNED NOT NULL DEFAULT 0,
    hour_ruby BIGINT UNSIGNED NOT NULL DEFAULT 0,
    hour_level BIGINT UNSIGNED NOT NULL DEFAULT 0,
    economy_last INT UNSIGNED NOT NULL DEFAULT 0,
    sidebar_enabled TINYINT(1) NOT NULL DEFAULT 1,
    sidebar_position VARCHAR(24) NOT NULL DEFAULT 'after_news',
    page_style TINYINT UNSIGNED NOT NULL DEFAULT 0,
    card_style TINYINT UNSIGNED NOT NULL DEFAULT 0,
    storm_enabled TINYINT(1) NOT NULL DEFAULT 1,
    storm_mode VARCHAR(20) NOT NULL DEFAULT 'always',
    storm_every SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    storm_interval SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    king_entry_text VARCHAR(240) NOT NULL DEFAULT 'دخل ملك العرش… فاهتزت أركان المملكة!',
    minister_entry_text VARCHAR(240) NOT NULL DEFAULT 'وصل الوزير المالي إلى أروقة المملكة.',
    prince_entry_text VARCHAR(240) NOT NULL DEFAULT 'دخل الأمير الملكي بكل هيبة.',
    updated_at INT UNSIGNED NOT NULL DEFAULT 0,
    maintenance_at INT UNSIGNED NOT NULL DEFAULT 0,
    leaderboard_cache MEDIUMTEXT NULL,
    leaderboard_cache_at INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$tables[] = "CREATE TABLE IF NOT EXISTS boom_rt_roles (
    role_key VARCHAR(16) NOT NULL PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL DEFAULT 0,
    assigned_at INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at INT UNSIGNED NOT NULL DEFAULT 0,
    KEY idx_rt_role_user (user_id),
    KEY idx_rt_role_expire (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$tables[] = "CREATE TABLE IF NOT EXISTS boom_rt_assets (
    role_key VARCHAR(16) NOT NULL PRIMARY KEY,
    icon_path VARCHAR(255) NOT NULL DEFAULT '',
    frame_path VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$tables[] = "CREATE TABLE IF NOT EXISTS boom_rt_awards (
    position_no TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    reward_type VARCHAR(12) NOT NULL DEFAULT 'none',
    reward_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
    enabled TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$tables[] = "CREATE TABLE IF NOT EXISTS boom_rt_results (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    contest_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    position_no TINYINT UNSIGNED NOT NULL,
    points BIGINT UNSIGNED NOT NULL DEFAULT 0,
    message_points BIGINT UNSIGNED NOT NULL DEFAULT 0,
    gold_points BIGINT UNSIGNED NOT NULL DEFAULT 0,
    ruby_points BIGINT UNSIGNED NOT NULL DEFAULT 0,
    reward_type VARCHAR(12) NOT NULL DEFAULT 'none',
    reward_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_rt_contest_user (contest_id, user_id),
    KEY idx_rt_result_rank (contest_id, position_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$tables[] = "CREATE TABLE IF NOT EXISTS boom_rt_king_state (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    king_user_id INT UNSIGNED NOT NULL DEFAULT 0,
    last_room_id INT UNSIGNED NOT NULL DEFAULT 0,
    transition_count INT UNSIGNED NOT NULL DEFAULT 0,
    last_effect_at INT UNSIGNED NOT NULL DEFAULT 0,
    last_effect_room INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$tables[] = "CREATE TABLE IF NOT EXISTS boom_rt_entry_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    king_user_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NOT NULL,
    entered_at INT UNSIGNED NOT NULL,
    effect_sent TINYINT(1) NOT NULL DEFAULT 0,
    KEY idx_rt_once_room (king_user_id, room_id, effect_sent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$tables[] = "CREATE TABLE IF NOT EXISTS boom_rt_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(24) NOT NULL,
    room_id INT UNSIGNED NOT NULL DEFAULT 0,
    role_key VARCHAR(16) NOT NULL DEFAULT '',
    event_text VARCHAR(500) NOT NULL DEFAULT '',
    created_at INT UNSIGNED NOT NULL,
    KEY idx_rt_events_room (room_id, created_at),
    KEY idx_rt_events_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$tables[] = "CREATE TABLE IF NOT EXISTS boom_rt_admin_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    actor_id INT UNSIGNED NOT NULL DEFAULT 0,
    actor_name VARCHAR(80) NOT NULL DEFAULT '',
    actor_role VARCHAR(16) NOT NULL DEFAULT '',
    action_key VARCHAR(32) NOT NULL DEFAULT '',
    action_text VARCHAR(500) NOT NULL DEFAULT '',
    details_json TEXT NULL,
    created_at INT UNSIGNED NOT NULL,
    KEY idx_rt_admin_log_date (created_at),
    KEY idx_rt_admin_log_actor (actor_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

foreach ($tables as $sql) {
    if (!$mysqli->query($sql)) {
        // Keep the native installer from marking a partially created addon as healthy.
        $ad = array();
        return;
    }
}

$now = time();
$mysqli->query("INSERT IGNORE INTO boom_rt_settings (id, economy_last, updated_at) VALUES (1, '$now', '$now')");
$roles = array('king', 'minister', 'prince');
foreach ($roles as $role) {
    $mysqli->query("INSERT IGNORE INTO boom_rt_roles (role_key) VALUES ('$role')");
    $mysqli->query("INSERT IGNORE INTO boom_rt_assets (role_key) VALUES ('$role')");
}
for ($rank = 4; $rank <= 15; $rank++) {
    $mysqli->query("INSERT IGNORE INTO boom_rt_awards (position_no) VALUES ('$rank')");
}
$mysqli->query("INSERT IGNORE INTO boom_rt_king_state (id) VALUES (1)");
?>
