<?php
if(!defined('BOOM')){ die(); }
$mysqli->query("CREATE TABLE IF NOT EXISTS boom_verification_types (
 type_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 type_name VARCHAR(80) NOT NULL,
 label_text VARCHAR(80) NOT NULL DEFAULT 'مؤكد',
 label_color CHAR(7) NOT NULL DEFAULT '#1877f2',
 icon_file VARCHAR(190) NOT NULL DEFAULT '',
 sort_order INT NOT NULL DEFAULT 0,
 is_default TINYINT(1) NOT NULL DEFAULT 0,
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at INT UNSIGNED NOT NULL DEFAULT 0,
 updated_at INT UNSIGNED NOT NULL DEFAULT 0,
 KEY idx_verify_active (active,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$mysqli->query("CREATE TABLE IF NOT EXISTS boom_verification_users (
 user_id INT UNSIGNED NOT NULL PRIMARY KEY,
 type_id INT UNSIGNED NOT NULL,
 granted_by INT UNSIGNED NOT NULL DEFAULT 0,
 granted_at INT UNSIGNED NOT NULL DEFAULT 0,
 KEY idx_verify_type (type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$mysqli->query("CREATE TABLE IF NOT EXISTS boom_verification_permissions (
 rank_value INT UNSIGNED NOT NULL PRIMARY KEY,
 allowed_types TEXT NOT NULL,
 updated_by INT UNSIGNED NOT NULL DEFAULT 0,
 updated_at INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$mysqli->query("CREATE TABLE IF NOT EXISTS boom_verification_settings (
 setting_id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 show_profile TINYINT(1) NOT NULL DEFAULT 1,
 show_online TINYINT(1) NOT NULL DEFAULT 1,
 show_other TINYINT(1) NOT NULL DEFAULT 1,
 show_room_staff TINYINT(1) NOT NULL DEFAULT 1,
 show_wall_post TINYINT(1) NOT NULL DEFAULT 1,
 show_news TINYINT(1) NOT NULL DEFAULT 1,
 show_news_blue TINYINT(1) NOT NULL DEFAULT 1,
 show_news_gold TINYINT(1) NOT NULL DEFAULT 1,
 show_room_user TINYINT(1) NOT NULL DEFAULT 1,
 show_user_list TINYINT(1) NOT NULL DEFAULT 1,
 show_user_square TINYINT(1) NOT NULL DEFAULT 1,
 show_friend TINYINT(1) NOT NULL DEFAULT 1,
 show_user TINYINT(1) NOT NULL DEFAULT 1,
 badge_size TINYINT UNSIGNED NOT NULL DEFAULT 18,
 size_profile TINYINT UNSIGNED NOT NULL DEFAULT 18,
 size_online TINYINT UNSIGNED NOT NULL DEFAULT 18,
 size_news TINYINT UNSIGNED NOT NULL DEFAULT 18,
 size_room_user TINYINT UNSIGNED NOT NULL DEFAULT 18
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$mysqli->query("CREATE TABLE IF NOT EXISTS boom_verification_audit (
 audit_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 admin_id INT UNSIGNED NOT NULL,
 target_id INT UNSIGNED NOT NULL DEFAULT 0,
 action_key VARCHAR(40) NOT NULL,
 details VARCHAR(255) NOT NULL DEFAULT '',
 created_at INT UNSIGNED NOT NULL,
 KEY idx_verification_audit_created (created_at),
 KEY idx_verification_audit_target (target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$now=time();
$mysqli->query("INSERT IGNORE INTO boom_verification_types(type_id,type_name,label_text,label_color,icon_file,sort_order,is_default,active,created_at,updated_at) VALUES
 (1,'مؤكد أزرق','مؤكد','#1877f2','verify_blue.svg',1,1,1,$now,$now),
 (2,'مؤكد ذهبي','مؤكد','#d5a52a','verify_gold.svg',2,1,1,$now,$now)");
$mysqli->query("INSERT IGNORE INTO boom_verification_settings(setting_id,show_profile,show_online,show_other,badge_size) VALUES(1,1,1,1,18)");
$ad=array('name'=>'verification_badge','access'=>90,'custom1'=>'1.0.0');
?>
