<?php
/* CHALLENGE BOT - CodyChat 10 installer */
global $mysqli, $data;
$charset = "DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$tables = [];
$tables[] = "CREATE TABLE IF NOT EXISTS cb_settings (
 id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 owner_id INT NOT NULL DEFAULT 0,
 bot_display_name VARCHAR(100) NOT NULL DEFAULT 'بوت المسابقة الآلي',
 bot_enabled TINYINT NOT NULL DEFAULT 1,
 announce_room_id INT NOT NULL DEFAULT 0,
 default_transition INT NOT NULL DEFAULT 3,
 default_reminder INT NOT NULL DEFAULT 10,
 created_at INT NOT NULL DEFAULT 0,
 updated_at INT NOT NULL DEFAULT 0
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_delegates (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 added_by INT NOT NULL DEFAULT 0,
 added_at INT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_cb_delegate_user (user_id),
 KEY idx_cb_delegate_user (user_id)
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_competitions (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(190) NOT NULL DEFAULT 'مسابقة جديدة',
 contest_type ENUM('individual','team') NOT NULL DEFAULT 'individual',
 room_id INT NOT NULL DEFAULT 0,
 announce_room_id INT NOT NULL DEFAULT 0,
 status ENUM('draft','scheduled','running','transition','paused','completed','cancelled') NOT NULL DEFAULT 'draft',
 starts_at INT NOT NULL DEFAULT 0,
 prestart_sent TINYINT NOT NULL DEFAULT 0,
 answer_seconds INT NOT NULL DEFAULT 30,
 transition_seconds INT NOT NULL DEFAULT 3,
 reminder_seconds INT NOT NULL DEFAULT 10,
 points_per_question INT NOT NULL DEFAULT 10,
 winner_count INT NOT NULL DEFAULT 10,
 current_question_id INT NOT NULL DEFAULT 0,
 next_action_at INT NOT NULL DEFAULT 0,
 question_deadline INT NOT NULL DEFAULT 0,
 question_started_at INT NOT NULL DEFAULT 0,
 reminder_sent TINYINT NOT NULL DEFAULT 0,
 paused_remaining INT NOT NULL DEFAULT 0,
 last_seen_post_id INT NOT NULL DEFAULT 0,
 created_by INT NOT NULL DEFAULT 0,
 created_at INT NOT NULL DEFAULT 0,
 updated_at INT NOT NULL DEFAULT 0,
 completed_at INT NOT NULL DEFAULT 0,
 payout_done TINYINT NOT NULL DEFAULT 0,
 final_announcement TINYINT NOT NULL DEFAULT 0,
 KEY idx_cb_status_start (status,starts_at),
 KEY idx_cb_room (room_id)
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_questions (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 contest_id INT NOT NULL,
 sort_order INT NOT NULL DEFAULT 1,
 question_text TEXT NOT NULL,
 answer_text VARCHAR(500) NOT NULL,
 hint_text VARCHAR(1000) NOT NULL DEFAULT '',
 hint_after_seconds INT NOT NULL DEFAULT 0,
 hint_sent_at INT NOT NULL DEFAULT 0,
 status ENUM('pending','open','won','timeout','skipped') NOT NULL DEFAULT 'pending',
 started_at INT NOT NULL DEFAULT 0,
 closed_at INT NOT NULL DEFAULT 0,
 winner_user_id INT NOT NULL DEFAULT 0,
 winner_team_id INT NOT NULL DEFAULT 0,
 KEY idx_cb_question_order (contest_id,sort_order),
 KEY idx_cb_question_status (contest_id,status)
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_teams (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 contest_id INT NOT NULL,
 team_no TINYINT NOT NULL DEFAULT 1,
 team_name VARCHAR(100) NOT NULL DEFAULT '',
 UNIQUE KEY uq_cb_team (contest_id,team_no),
 KEY idx_cb_team_contest (contest_id)
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_team_members (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 team_id INT NOT NULL,
 contest_id INT NOT NULL,
 user_id INT NOT NULL,
 slot_no TINYINT NOT NULL DEFAULT 1,
 user_name VARCHAR(60) NOT NULL DEFAULT '',
 UNIQUE KEY uq_cb_team_slot (team_id,slot_no),
 UNIQUE KEY uq_cb_contest_member (contest_id,user_id),
 KEY idx_cb_team_member (team_id,user_id)
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_rewards (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 contest_id INT NOT NULL,
 reward_scope ENUM('individual','team_win','team_loss') NOT NULL,
 rank_no INT NOT NULL DEFAULT 0,
 gold_amount INT NOT NULL DEFAULT 0,
 ruby_amount INT NOT NULL DEFAULT 0,
 level_amount INT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_cb_reward (contest_id,reward_scope,rank_no),
 KEY idx_cb_reward_contest (contest_id)
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_scores (
 id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 contest_id INT NOT NULL,
 user_id INT NOT NULL,
 team_id INT NOT NULL DEFAULT 0,
 points INT NOT NULL DEFAULT 0,
 correct_count INT NOT NULL DEFAULT 0,
 first_win_at INT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_cb_score (contest_id,user_id),
 KEY idx_cb_score_rank (contest_id,points,first_win_at),
 KEY idx_cb_score_team (contest_id,team_id)
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_answers (
 id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 contest_id INT NOT NULL,
 question_id INT NOT NULL,
 user_id INT NOT NULL,
 team_id INT NOT NULL DEFAULT 0,
 answer_text VARCHAR(1000) NOT NULL DEFAULT '',
 is_correct TINYINT NOT NULL DEFAULT 0,
 created_at INT NOT NULL DEFAULT 0,
 KEY idx_cb_answer_contest (contest_id),
 KEY idx_cb_answer_question (question_id),
 KEY idx_cb_answer_user (user_id)
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_payouts (
 id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 contest_id INT NOT NULL,
 user_id INT NOT NULL,
 target_type VARCHAR(30) NOT NULL,
 reward_type ENUM('gold','ruby','level') NOT NULL,
 amount INT NOT NULL DEFAULT 0,
 status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
 created_at INT NOT NULL DEFAULT 0,
 paid_at INT NOT NULL DEFAULT 0,
 error_text VARCHAR(500) NOT NULL DEFAULT '',
 UNIQUE KEY uq_cb_payout (contest_id,user_id,target_type,reward_type),
 KEY idx_cb_payout_contest (contest_id,status)
) ENGINE=InnoDB $charset";
$tables[] = "CREATE TABLE IF NOT EXISTS cb_logs (
 id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 contest_id INT NOT NULL DEFAULT 0,
 actor_user_id INT NOT NULL DEFAULT 0,
 action_name VARCHAR(80) NOT NULL DEFAULT '',
 details TEXT NOT NULL,
 created_at INT NOT NULL DEFAULT 0,
 KEY idx_cb_log_contest (contest_id),
 KEY idx_cb_log_time (created_at)
) ENGINE=InnoDB $charset";
$ok = true;
foreach($tables as $sql){ if(!$mysqli->query($sql)){ $ok = false; error_log('[CHALLENGE BOT] Table creation failed: '.$mysqli->error); } }
if(!$ok){ return; }
$owner = !empty($data['user_id']) ? (int)$data['user_id'] : 0;
$now = time();
$mysqli->query("INSERT IGNORE INTO cb_settings (id,owner_id,bot_display_name,bot_enabled,announce_room_id,default_transition,default_reminder,created_at,updated_at) VALUES (1,'$owner','بوت المسابقة الآلي',1,0,3,10,'$now','$now')");
if($owner > 0){ $mysqli->query("UPDATE cb_settings SET owner_id = IF(owner_id=0,'$owner',owner_id), updated_at='$now' WHERE id=1"); }
$ad = [
 'name' => 'challenge_bot',
 'load' => 1,
 'access' => 0,
 'bot_name' => 'بوت المسابقة الآلي',
 'bot_type' => 1
];
?>
