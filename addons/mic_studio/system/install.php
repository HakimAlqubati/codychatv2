<?php
if(!defined('BOOM')){ die(); }
global $mysqli;
$micx_tables = array(
    'boom_micstudio_settings', 'boom_micstudio_rooms', 'boom_micstudio_sessions',
    'boom_micstudio_seats', 'boom_micstudio_members', 'boom_micstudio_restrictions',
    'boom_micstudio_permissions', 'boom_micstudio_music', 'boom_micstudio_mic_pauses'
);
$micx_exists = $mysqli->prepare("SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?");
if(!$micx_exists) die('Mic Studio: تعذر فحص الجداول الموجودة.');
$micx_existing_count=0;
foreach($micx_tables as $micx_table){
    $micx_exists->bind_param('s',$micx_table);if(!$micx_exists->execute()){$micx_exists->close();die('Mic Studio: تعذر فحص الجداول الموجودة.');}
    $micx_result=$micx_exists->get_result();$micx_count=$micx_result?$micx_result->fetch_assoc():array('total'=>0);
    if((int)$micx_count['total']>0)$micx_existing_count++;
}
$micx_exists->close();
if($micx_existing_count>0 && $micx_existing_count<count($micx_tables)) die('Mic Studio: توجد مجموعة جداول غير مكتملة. أوقف التثبيت وافحص قاعدة الإضافة قبل المتابعة.');
// Reinstallation reuses the complete Mic Studio schema and its saved settings.
// A partial schema is rejected instead of creating duplicates or risking data loss.
$micx_seed = "INSERT IGNORE INTO boom_micstudio_settings (id, config_json, updated_by, updated_at) VALUES (1, '{\"config_version\":5,\"global_enabled\":true,\"service_enabled\":false,\"room_scope\":\"all\",\"show_on_enter\":true,\"speaker_join_enabled\":false,\"listener_join_enabled\":false,\"seat_limit\":20,\"listener_limit\":100,\"max_upload_mb\":20,\"music_audience\":\"members\",\"audio\":{\"echoCancellation\":true,\"noiseSuppression\":true,\"autoGainControl\":true,\"profile\":\"balanced\"},\"visual\":{\"top\":55,\"right\":5,\"miniRight\":5,\"width\":460,\"cardRadius\":26,\"seatSize\":46,\"controlSize\":31,\"blur\":18,\"opacity\":88,\"musicBarHeight\":36,\"pauseBannerHeight\":34,\"pulse_enabled\":true,\"pulse_strength\":\"low\",\"pulse_speed\":\"slow\",\"primary\":\"#4f46e5\",\"violet\":\"#7c3aed\",\"dark\":\"#18142c\",\"blue\":\"#2563eb\",\"accent\":\"#a855f7\"},\"texts\":{\"title\":\"المايكات\",\"listeners\":\"المستمعون\",\"speakers\":\"المتصلون\"}}', 0, UNIX_TIMESTAMP());";
$micx_sql = $micx_existing_count===count($micx_tables) ? $micx_seed : "

CREATE TABLE boom_micstudio_settings (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  config_json LONGTEXT NOT NULL,
  updated_by INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO boom_micstudio_settings (id, config_json, updated_by, updated_at) VALUES
(1, '{\"config_version\":5,\"global_enabled\":true,\"service_enabled\":false,\"room_scope\":\"all\",\"show_on_enter\":true,\"speaker_join_enabled\":false,\"listener_join_enabled\":false,\"seat_limit\":20,\"listener_limit\":100,\"max_upload_mb\":20,\"music_audience\":\"members\",\"audio\":{\"echoCancellation\":true,\"noiseSuppression\":true,\"autoGainControl\":true,\"profile\":\"balanced\"},\"visual\":{\"top\":55,\"right\":5,\"miniRight\":5,\"width\":460,\"cardRadius\":26,\"seatSize\":46,\"controlSize\":31,\"blur\":18,\"opacity\":88,\"musicBarHeight\":36,\"pauseBannerHeight\":34,\"pulse_enabled\":true,\"pulse_strength\":\"low\",\"pulse_speed\":\"slow\",\"primary\":\"#4f46e5\",\"violet\":\"#7c3aed\",\"dark\":\"#18142c\",\"blue\":\"#2563eb\",\"accent\":\"#a855f7\"},\"texts\":{\"title\":\"المايكات\",\"listeners\":\"المستمعون\",\"speakers\":\"المتصلون\"}}', 0, UNIX_TIMESTAMP());
CREATE TABLE boom_micstudio_rooms (
  room_id INT UNSIGNED NOT NULL PRIMARY KEY,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  show_on_enter TINYINT(1) NOT NULL DEFAULT 1,
  seat_limit TINYINT UNSIGNED NOT NULL DEFAULT 20,
  listener_limit TINYINT UNSIGNED NOT NULL DEFAULT 100,
  music_audience ENUM('all','listeners','members','speakers') NOT NULL DEFAULT 'members',
  config_json LONGTEXT NULL,
  updated_by INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_enabled (enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE boom_micstudio_sessions (
  room_id INT UNSIGNED NOT NULL PRIMARY KEY,
  session_uuid CHAR(36) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_session_uuid (session_uuid),
  KEY idx_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE boom_micstudio_seats (
  room_id INT UNSIGNED NOT NULL,
  seat_no TINYINT UNSIGNED NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  locked TINYINT(1) NOT NULL DEFAULT 0,
  label VARCHAR(80) NOT NULL DEFAULT '',
  reserved_user_id INT UNSIGNED NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (room_id, seat_no),
  KEY idx_reserved (room_id, reserved_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE boom_micstudio_members (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  session_uuid CHAR(36) NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  member_role ENUM('speaker','listener') NOT NULL,
  seat_no TINYINT UNSIGNED NULL,
  muted TINYINT(1) NOT NULL DEFAULT 0,
  delegated_permissions_json LONGTEXT NULL,
  joined_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_session_user (session_uuid, user_id),
  UNIQUE KEY uq_session_seat (session_uuid, seat_no),
  KEY idx_room_role (room_id, member_role),
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE boom_micstudio_restrictions (
  room_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  expires_at INT UNSIGNED NOT NULL DEFAULT 0,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  actor_id INT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (room_id, user_id),
  KEY idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE boom_micstudio_permissions (
  rank_id SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
  permissions_json LONGTEXT NOT NULL,
  updated_by INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE boom_micstudio_music (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  session_uuid CHAR(36) NOT NULL,
  file_name VARCHAR(190) NOT NULL,
  storage_name VARCHAR(96) NOT NULL,
  mime_type VARCHAR(80) NOT NULL,
  size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  audience ENUM('all','listeners','members','speakers') NOT NULL DEFAULT 'members',
  status ENUM('uploaded','playing','stopped') NOT NULL DEFAULT 'uploaded',
  uploaded_by INT UNSIGNED NOT NULL DEFAULT 0,
  started_by INT UNSIGNED NOT NULL DEFAULT 0,
  started_at INT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_room_status (room_id, status),
  KEY idx_session (session_uuid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE boom_micstudio_mic_pauses (
  room_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, pause_type ENUM('pause','mute') NOT NULL DEFAULT 'pause', reason VARCHAR(255) NOT NULL DEFAULT '', expires_at INT UNSIGNED NOT NULL DEFAULT 0, was_muted TINYINT(1) NOT NULL DEFAULT 0, actor_id INT UNSIGNED NOT NULL DEFAULT 0, created_at INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (room_id,user_id), KEY idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";
$ad = array(
    'name' => 'mic_studio',
    'access' => 0,
    'custom1' => '',
    'custom2' => 0,
    'custom3' => 0,
    'sql' => $micx_sql,
);
