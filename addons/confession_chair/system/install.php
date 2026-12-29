<?php
require_once __DIR__ . '/settings_defaults.php';
$defaults = ccChairDefaultSettings();
$defaultJson = json_encode($defaults, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
$ad = array(
    'name' => 'confession_chair',
    'access' => 0,
    'sql' => "
CREATE TABLE IF NOT EXISTS confession_chair_settings (
  settings_id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  settings_json LONGTEXT NOT NULL,
  updated_by INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO confession_chair_settings (settings_id, settings_json, updated_by, updated_at) VALUES (1, '" . $mysqli->real_escape_string($defaultJson) . "', 0, " . time() . ");
CREATE TABLE IF NOT EXISTS confession_chair_sessions (
  session_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  chair_member_id INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  start_at INT UNSIGNED NOT NULL,
  end_at INT UNSIGNED NOT NULL,
  session_status VARCHAR(16) NOT NULL DEFAULT 'active',
  session_active_lock TINYINT UNSIGNED NULL DEFAULT NULL,
  duration_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  create_request_key CHAR(36) NULL,
  session_config LONGTEXT NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  ended_at INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_confession_active_lock (session_active_lock),
  UNIQUE KEY uq_confession_session_request (create_request_key),
  KEY idx_confession_session_status (session_status, end_at),
  KEY idx_confession_chair_member (chair_member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS confession_chair_questions (
  question_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  session_id BIGINT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  question_text TEXT NOT NULL,
  question_status VARCHAR(16) NOT NULL DEFAULT 'active',
  request_key CHAR(36) NULL,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_confession_question_request (request_key),
  KEY idx_confession_question_session (session_id, question_status, created_at),
  KEY idx_confession_question_member (session_id, member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS confession_chair_replies (
  reply_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  question_id BIGINT UNSIGNED NOT NULL,
  session_id BIGINT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  reply_text TEXT NOT NULL,
  reply_status VARCHAR(16) NOT NULL DEFAULT 'active',
  request_key CHAR(36) NULL,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_confession_reply_request (request_key),
  KEY idx_confession_reply_question (question_id, reply_status, created_at),
  KEY idx_confession_reply_session (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS confession_chair_notice_reads (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  last_seen_session_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_confession_notice_seen (last_seen_session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"
);
?>
