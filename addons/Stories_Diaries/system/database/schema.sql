CREATE TABLE IF NOT EXISTS boom_sd_settings (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  config_json LONGTEXT NOT NULL,
  updated_by INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_stories (
  story_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  story_type VARCHAR(12) NOT NULL,
  request_key VARCHAR(64) NOT NULL,
  text_content TEXT NULL,
  caption VARCHAR(500) NOT NULL DEFAULT '',
  background VARCHAR(180) NOT NULL DEFAULT '',
  privacy VARCHAR(12) NOT NULL DEFAULT 'public',
  privacy_rank SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  expires_at INT UNSIGNED NOT NULL,
  display_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_sd_story_request (user_id, request_key),
  KEY ix_sd_story_expiry (status, expires_at, created_at),
  KEY ix_sd_story_owner (user_id, status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_files (
  media_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  story_id BIGINT UNSIGNED NULL,
  diary_id BIGINT UNSIGNED NULL,
  media_kind VARCHAR(12) NOT NULL,
  file_name VARCHAR(190) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  status TINYINT(1) NOT NULL DEFAULT 0,
  KEY ix_sd_file_owner_status (user_id, status, created_at),
  UNIQUE KEY uq_sd_file_story (story_id),
  UNIQUE KEY uq_sd_file_diary (diary_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_story_views (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  story_id BIGINT UNSIGNED NOT NULL,
  viewer_id INT UNSIGNED NOT NULL,
  viewed_at INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_sd_story_view (story_id, viewer_id),
  KEY ix_sd_story_viewer (viewer_id, viewed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_story_reactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  story_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  reaction VARCHAR(24) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_sd_story_reaction (story_id, user_id),
  KEY ix_sd_story_reaction_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_story_replies (
  reply_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  story_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  reply_text VARCHAR(1200) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  KEY ix_sd_story_replies (story_id, created_at),
  KEY ix_sd_story_reply_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_diaries (
  diary_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL DEFAULT '',
  content MEDIUMTEXT NOT NULL,
  category VARCHAR(64) NOT NULL DEFAULT 'يوميات',
  request_key VARCHAR(64) NOT NULL,
  tags TEXT NULL,
  privacy VARCHAR(12) NOT NULL DEFAULT 'public',
  privacy_rank SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  expires_at INT UNSIGNED NOT NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_sd_diary_request (user_id, request_key),
  KEY ix_sd_diary_expiry (status, expires_at, is_pinned, created_at),
  KEY ix_sd_diary_owner (user_id, status, expires_at),
  FULLTEXT KEY ft_sd_diary_text (title, content, tags)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_diary_reactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  diary_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  reaction VARCHAR(24) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_sd_diary_reaction (diary_id, user_id),
  KEY ix_sd_diary_reaction_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_diary_comments (
  comment_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  diary_id BIGINT UNSIGNED NOT NULL,
  parent_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  user_id INT UNSIGNED NOT NULL,
  content VARCHAR(2000) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  status TINYINT(1) NOT NULL DEFAULT 1,
  KEY ix_sd_comments_diary (diary_id, parent_id, created_at),
  KEY ix_sd_comments_parent (parent_id),
  KEY ix_sd_comments_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_comment_reactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  comment_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  reaction VARCHAR(24) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_sd_comment_reaction (comment_id, user_id),
  KEY ix_sd_comment_reaction_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_notifications (
  notification_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  recipient_id INT UNSIGNED NOT NULL,
  actor_id INT UNSIGNED NOT NULL DEFAULT 0,
  object_type VARCHAR(16) NOT NULL,
  object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  event_type VARCHAR(32) NOT NULL,
  message VARCHAR(255) NOT NULL,
  dedupe_key VARCHAR(190) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_sd_notification_dedupe (dedupe_key),
  KEY ix_sd_notifications_user (recipient_id, is_read, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_reports (
  report_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT UNSIGNED NOT NULL,
  object_type VARCHAR(16) NOT NULL,
  object_id BIGINT UNSIGNED NOT NULL,
  reason VARCHAR(1000) NOT NULL DEFAULT '',
  status TINYINT(1) NOT NULL DEFAULT 0,
  reviewed_by INT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  reviewed_at INT UNSIGNED NOT NULL DEFAULT 0,
  KEY ix_sd_reports_status (status, created_at),
  UNIQUE KEY uq_sd_reporter_object (reporter_id, object_type, object_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_payments (
  payment_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  object_type VARCHAR(16) NOT NULL,
  object_id BIGINT UNSIGNED NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  currency VARCHAR(12) NOT NULL DEFAULT 'gold',
  request_key VARCHAR(64) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_sd_payment_request (request_key),
  KEY ix_sd_payment_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_operations (
  operation_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  actor_id INT UNSIGNED NOT NULL DEFAULT 0,
  action_name VARCHAR(64) NOT NULL,
  object_type VARCHAR(16) NOT NULL DEFAULT '',
  object_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  details VARCHAR(1000) NOT NULL DEFAULT '',
  created_at INT UNSIGNED NOT NULL,
  KEY ix_sd_operations_date (created_at),
  KEY ix_sd_operations_actor (actor_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_badge_reads (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  last_seen_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  KEY ix_sd_badge_reads_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boom_sd_uploads (
  upload_id CHAR(32) NOT NULL PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  context VARCHAR(8) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  file_ext VARCHAR(8) NOT NULL,
  media_kind VARCHAR(12) NOT NULL,
  total_size BIGINT UNSIGNED NOT NULL,
  uploaded_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
  temp_name VARCHAR(64) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_sd_upload_temp (temp_name),
  KEY ix_sd_upload_owner (user_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
