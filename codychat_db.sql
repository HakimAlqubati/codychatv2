/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

CREATE TABLE `boom_act` (
  `act_user` int NOT NULL DEFAULT '0',
  `act_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `act_time` int NOT NULL DEFAULT '0',
  KEY `act_name` (`act_name`),
  KEY `act_user` (`act_user`),
  KEY `act_time` (`act_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_addons` (
  `addons_id` int NOT NULL AUTO_INCREMENT,
  `addons` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `addons_load` int NOT NULL DEFAULT '0',
  `addons_key` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `addons_access` int NOT NULL DEFAULT '0',
  `bot_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `bot_id` int NOT NULL DEFAULT '0',
  `custom1` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom2` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom3` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom4` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom5` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom6` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom7` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom8` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom9` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom10` varchar(4000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`addons_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_banned` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ip` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `ban_user` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `ip` (`ip`),
  KEY `ban_user` (`ban_user`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_call` (
  `call_id` int NOT NULL AUTO_INCREMENT,
  `call_hunter` int NOT NULL DEFAULT '0',
  `call_target` int NOT NULL DEFAULT '0',
  `call_type` int NOT NULL DEFAULT '0',
  `call_status` int NOT NULL DEFAULT '0',
  `call_reason` int NOT NULL DEFAULT '0',
  `call_method` int NOT NULL DEFAULT '1',
  `call_paid` int NOT NULL DEFAULT '0',
  `call_time` int NOT NULL DEFAULT '0',
  `call_last` int NOT NULL DEFAULT '0',
  `call_active` int NOT NULL DEFAULT '0',
  `call_room` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`call_id`),
  KEY `call_hunter` (`call_hunter`),
  KEY `call_target` (`call_target`),
  KEY `call_status` (`call_status`),
  KEY `call_time` (`call_time`),
  KEY `call_active` (`call_active`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_call_action` (
  `id` int NOT NULL AUTO_INCREMENT,
  `call_room` int NOT NULL DEFAULT '0',
  `hunter` int NOT NULL DEFAULT '0',
  `target` int NOT NULL DEFAULT '0',
  `action_time` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `target` (`target`),
  KEY `action_time` (`action_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_call_user` (
  `id` int NOT NULL AUTO_INCREMENT,
  `croom` int NOT NULL DEFAULT '0',
  `cuser` int NOT NULL DEFAULT '0',
  `cdate` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `croom` (`croom`),
  KEY `cuser` (`cuser`),
  KEY `cdate` (`cdate`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_chat` (
  `post_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL DEFAULT '0',
  `post_date` int NOT NULL DEFAULT '0',
  `post_message` varchar(3000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `post_roomid` int NOT NULL DEFAULT '1',
  `type` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `log_rank` int NOT NULL DEFAULT '999',
  `file` int NOT NULL DEFAULT '0',
  `quser` int NOT NULL DEFAULT '0',
  `qpost` int NOT NULL DEFAULT '0',
  `pghost` int NOT NULL DEFAULT '0',
  `syslog` int NOT NULL DEFAULT '0',
  `log_uid` int NOT NULL DEFAULT '0',
  `tid` int NOT NULL DEFAULT '0',
  `tname` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom` varchar(2000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`post_id`),
  KEY `post_roomid` (`post_roomid`),
  KEY `user_id` (`user_id`),
  KEY `post_date` (`post_date`),
  KEY `quser` (`quser`),
  KEY `qpost` (`qpost`),
  KEY `pghost` (`pghost`),
  KEY `room_post` (`post_roomid`,`post_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9874 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_clean` (
  `id` int NOT NULL AUTO_INCREMENT,
  `last_clean` int NOT NULL DEFAULT '0',
  `last_expw` int NOT NULL DEFAULT '0',
  `last_expm` int NOT NULL DEFAULT '0',
  `last_photo` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_console` (
  `id` int NOT NULL AUTO_INCREMENT,
  `hunter` int NOT NULL DEFAULT '0',
  `target` int NOT NULL DEFAULT '0',
  `room` int NOT NULL DEFAULT '0',
  `ctype` varchar(200) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `crank` int NOT NULL DEFAULT '0',
  `delay` int NOT NULL DEFAULT '0',
  `reason` varchar(2000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `ctext` varchar(400) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom` varchar(2000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `custom2` varchar(2000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `cdate` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `hunter` (`hunter`),
  KEY `target` (`target`),
  KEY `room` (`room`)
) ENGINE=InnoDB AUTO_INCREMENT=340 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_contact` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cname` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `cmessage` varchar(4000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `cemail` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `cip` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `cdate` int NOT NULL DEFAULT '0',
  `cview` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `cip` (`cip`),
  KEY `cview` (`cview`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_conversation` (
  `cid` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `hunter` int NOT NULL DEFAULT '0',
  `target` int NOT NULL DEFAULT '0',
  `unread` int NOT NULL DEFAULT '0',
  `cdate` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`cid`),
  KEY `hunter` (`hunter`),
  KEY `target` (`target`),
  KEY `cdate` (`cdate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_data` (
  `id` int NOT NULL AUTO_INCREMENT,
  `data_user` int NOT NULL DEFAULT '0',
  `data_key` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `data_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `data_user` (`data_user`),
  KEY `data_key` (`data_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_exp` (
  `uid` int NOT NULL AUTO_INCREMENT,
  `exp_current` int NOT NULL DEFAULT '0',
  `exp_week` int NOT NULL DEFAULT '0',
  `exp_month` int NOT NULL DEFAULT '0',
  `exp_total` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=147 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_filter` (
  `id` int NOT NULL AUTO_INCREMENT,
  `word` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `word_type` varchar(12) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'word',
  PRIMARY KEY (`id`),
  KEY `word_type` (`word_type`)
) ENGINE=InnoDB AUTO_INCREMENT=259 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_friends` (
  `id` int NOT NULL AUTO_INCREMENT,
  `hunter` int NOT NULL DEFAULT '0',
  `target` int NOT NULL DEFAULT '0',
  `fstatus` int NOT NULL DEFAULT '1',
  `viewed` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `hunter` (`hunter`),
  KEY `target` (`target`),
  KEY `hunter_status_target` (`hunter`,`fstatus`,`target`)
) ENGINE=InnoDB AUTO_INCREMENT=457 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_gift` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gift_image` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `gift_title` varchar(300) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Gift',
  `gift_method` int NOT NULL DEFAULT '1',
  `gift_cost` int NOT NULL DEFAULT '0',
  `gift_rank` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `gift_rank` (`gift_rank`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_group_call` (
  `call_id` int NOT NULL AUTO_INCREMENT,
  `call_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `call_creator` int NOT NULL DEFAULT '0',
  `call_type` int NOT NULL DEFAULT '1',
  `call_active` int NOT NULL DEFAULT '0',
  `call_time` int NOT NULL DEFAULT '0',
  `call_paid` int NOT NULL DEFAULT '0',
  `call_method` int NOT NULL DEFAULT '0',
  `call_room` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `call_password` varchar(40) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `call_date` int NOT NULL DEFAULT '0',
  `call_access` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`call_id`),
  KEY `call_date` (`call_date`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `hunter` int NOT NULL DEFAULT '0',
  `target` int NOT NULL DEFAULT '0',
  `htype` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `reason` varchar(2000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `delay` int NOT NULL DEFAULT '0',
  `history_date` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `hunter` (`hunter`),
  KEY `target` (`target`),
  KEY `htype` (`htype`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_ignore` (
  `ignore_id` int NOT NULL AUTO_INCREMENT,
  `ignorer` int NOT NULL DEFAULT '0',
  `ignored` int NOT NULL DEFAULT '0',
  `ignore_date` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`ignore_id`),
  KEY `ignorer` (`ignorer`),
  KEY `ignored` (`ignored`),
  KEY `ignore_date` (`ignore_date`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_login` (
  `id` int NOT NULL AUTO_INCREMENT,
  `logip` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `logdate` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `logip` (`logip`),
  KEY `logdate` (`logdate`)
) ENGINE=InnoDB AUTO_INCREMENT=237 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_mail` (
  `id` int NOT NULL AUTO_INCREMENT,
  `mail_user` int NOT NULL DEFAULT '0',
  `mail_date` int NOT NULL DEFAULT '0',
  `mail_type` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `mail_user` (`mail_user`),
  KEY `mail_date` (`mail_date`),
  KEY `mail_type` (`mail_type`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_name` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL DEFAULT '0',
  `uname` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `udate` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_news` (
  `id` int NOT NULL AUTO_INCREMENT,
  `news_comment` int NOT NULL DEFAULT '1',
  `news_like` int NOT NULL DEFAULT '1',
  `news_poster` int NOT NULL DEFAULT '0',
  `news_message` varchar(3000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `news_file` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `news_file_type` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `news_date` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `news_date` (`news_date`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_news_like` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL DEFAULT '0',
  `liked_uid` int NOT NULL DEFAULT '0',
  `like_type` int NOT NULL DEFAULT '1',
  `like_post` int NOT NULL DEFAULT '1',
  `like_date` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `liked_uid` (`liked_uid`),
  KEY `like_date` (`like_date`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_news_reply` (
  `reply_id` int NOT NULL AUTO_INCREMENT,
  `parent_id` int NOT NULL DEFAULT '0',
  `reply_user` int NOT NULL DEFAULT '0',
  `reply_date` int NOT NULL DEFAULT '0',
  `reply_content` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `reply_uid` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`reply_id`),
  KEY `parent_id` (`parent_id`),
  KEY `reply_user` (`reply_user`),
  KEY `reply_date` (`reply_date`),
  KEY `reply_uid` (`reply_uid`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_notification` (
  `id` int NOT NULL AUTO_INCREMENT,
  `notifier` int NOT NULL DEFAULT '0',
  `notified` int NOT NULL DEFAULT '0',
  `notify_type` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `notify_date` int NOT NULL DEFAULT '0',
  `notify_source` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `notify_id` int NOT NULL DEFAULT '0',
  `notify_rank` int NOT NULL DEFAULT '0',
  `notify_delay` int NOT NULL DEFAULT '0',
  `notify_reason` varchar(2000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `notify_view` int NOT NULL DEFAULT '0',
  `notify_custom` varchar(2000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `notify_custom2` varchar(2000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `notify_icon` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `notify_class` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `notify_data` varchar(300) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `notifier` (`notifier`),
  KEY `notified` (`notified`),
  KEY `notify_date` (`notify_date`),
  KEY `notify_source` (`notify_source`),
  KEY `notify_id` (`notify_id`),
  KEY `notify_view` (`notify_view`),
  KEY `notified_view` (`notified`,`notify_view`)
) ENGINE=InnoDB AUTO_INCREMENT=1217 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_page` (
  `page_id` int NOT NULL AUTO_INCREMENT,
  `page_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `page_content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`page_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_photo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `photo_user` int NOT NULL DEFAULT '0',
  `photo_tumb` varchar(100) NOT NULL DEFAULT '',
  `photo_full` varchar(100) NOT NULL DEFAULT '',
  `photo_date` int NOT NULL DEFAULT '0',
  `photo_del` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `photo_user` (`photo_user`),
  KEY `photo_del` (`photo_del`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

CREATE TABLE `boom_post` (
  `post_id` int NOT NULL AUTO_INCREMENT,
  `post_comment` int NOT NULL DEFAULT '1',
  `post_like` int NOT NULL DEFAULT '1',
  `post_user` int NOT NULL DEFAULT '0',
  `post_date` int NOT NULL DEFAULT '0',
  `post_content` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `post_file` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `post_file_type` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `post_actual` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`post_id`),
  KEY `post_user` (`post_user`),
  KEY `post_date` (`post_date`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_post_like` (
  `id` int NOT NULL AUTO_INCREMENT,
  `uid` int NOT NULL DEFAULT '0',
  `liked_uid` int NOT NULL DEFAULT '0',
  `like_type` int NOT NULL DEFAULT '1',
  `like_post` int NOT NULL DEFAULT '1',
  `like_date` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `uid` (`uid`),
  KEY `liked_uid` (`liked_uid`),
  KEY `like_date` (`like_date`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_post_reply` (
  `reply_id` int NOT NULL AUTO_INCREMENT,
  `parent_id` int NOT NULL DEFAULT '0',
  `reply_user` int NOT NULL DEFAULT '0',
  `reply_date` int NOT NULL DEFAULT '0',
  `reply_content` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `reply_uid` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`reply_id`),
  KEY `parent_id` (`parent_id`),
  KEY `reply_user` (`reply_user`),
  KEY `reply_date` (`reply_date`),
  KEY `reply_uid` (`reply_uid`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_private` (
  `id` int NOT NULL AUTO_INCREMENT,
  `time` int NOT NULL DEFAULT '0',
  `message` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `hunter` int NOT NULL DEFAULT '0',
  `target` int NOT NULL DEFAULT '0',
  `status` int NOT NULL DEFAULT '0',
  `view` int NOT NULL DEFAULT '0',
  `file` int NOT NULL DEFAULT '0',
  `qpost` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `hunter` (`hunter`),
  KEY `target` (`target`),
  KEY `time` (`time`),
  KEY `status` (`status`),
  KEY `qpost` (`qpost`),
  KEY `hunter_target_id` (`hunter`,`target`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8452 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_pro_like` (
  `id` int NOT NULL AUTO_INCREMENT,
  `hunter` int NOT NULL DEFAULT '0',
  `target` int NOT NULL DEFAULT '0',
  `like_date` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `hunter` (`hunter`),
  KEY `target` (`target`),
  KEY `like_date` (`like_date`)
) ENGINE=InnoDB AUTO_INCREMENT=657 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_radio_stream` (
  `id` int NOT NULL AUTO_INCREMENT,
  `stream_url` varchar(300) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `stream_alias` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_report` (
  `report_id` int NOT NULL AUTO_INCREMENT,
  `report_type` int NOT NULL DEFAULT '0',
  `report_user` int NOT NULL DEFAULT '0',
  `report_target` int NOT NULL DEFAULT '0',
  `report_post` int NOT NULL DEFAULT '0',
  `report_reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `report_room` int NOT NULL DEFAULT '0',
  `report_date` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`report_id`),
  KEY `report_user` (`report_user`),
  KEY `report_target` (`report_target`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_room_action` (
  `id` int NOT NULL AUTO_INCREMENT,
  `action_room` int NOT NULL DEFAULT '0',
  `action_user` int NOT NULL DEFAULT '0',
  `action_muted` int NOT NULL DEFAULT '0',
  `action_blocked` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `action_user` (`action_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_room_staff` (
  `id` int NOT NULL AUTO_INCREMENT,
  `room_id` int NOT NULL DEFAULT '0',
  `room_staff` int NOT NULL DEFAULT '0',
  `room_rank` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `room_id` (`room_id`),
  KEY `room_staff` (`room_staff`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_rooms` (
  `room_id` int NOT NULL AUTO_INCREMENT,
  `room_name` varchar(40) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `topic` varchar(1000) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `access` int NOT NULL DEFAULT '0',
  `description` varchar(400) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `room_icon` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'default_room.png',
  `max_user` int NOT NULL DEFAULT '0',
  `password` varchar(40) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `room_system` int NOT NULL DEFAULT '1',
  `room_action` int NOT NULL DEFAULT '0',
  `room_player_id` int NOT NULL DEFAULT '0',
  `room_creator` int NOT NULL DEFAULT '0',
  `rcaction` int NOT NULL DEFAULT '0',
  `rldelete` varchar(300) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `rltime` int NOT NULL DEFAULT '0',
  `pinned` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`room_id`),
  KEY `room_system` (`room_system`),
  KEY `room_action` (`room_action`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_setting` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(200) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Codychat',
  `site_description` varchar(600) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `site_keyword` varchar(600) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `login_page` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Default',
  `dat` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `system_id` int NOT NULL DEFAULT '0',
  `registration` int NOT NULL DEFAULT '1',
  `reg_act` int NOT NULL DEFAULT '0',
  `reg_delay` int NOT NULL DEFAULT '5',
  `maint_mode` int NOT NULL DEFAULT '0',
  `use_bridge` int NOT NULL DEFAULT '0',
  `use_lobby` int NOT NULL DEFAULT '0',
  `use_logs` int NOT NULL DEFAULT '12345',
  `allow_guest` int NOT NULL DEFAULT '0',
  `guest_form` int NOT NULL DEFAULT '0',
  `default_theme` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Lite',
  `allow_theme` int NOT NULL DEFAULT '100',
  `max_avatar` int NOT NULL DEFAULT '1',
  `max_cover` int NOT NULL DEFAULT '1',
  `max_ricon` int NOT NULL DEFAULT '1',
  `file_weight` int NOT NULL DEFAULT '2',
  `domain` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `allow_avatar` int NOT NULL DEFAULT '1',
  `allow_cover` int NOT NULL DEFAULT '100',
  `allow_gcover` int NOT NULL DEFAULT '100',
  `allow_gavatar` int NOT NULL DEFAULT '100',
  `allow_name_color` int NOT NULL DEFAULT '100',
  `allow_name_grad` int NOT NULL DEFAULT '100',
  `allow_name_neon` int NOT NULL DEFAULT '100',
  `allow_name_font` int NOT NULL DEFAULT '100',
  `allow_pstyle` int NOT NULL DEFAULT '100',
  `allow_history` int NOT NULL DEFAULT '100',
  `allow_main` int NOT NULL DEFAULT '0',
  `allow_private` int NOT NULL DEFAULT '0',
  `allow_cupload` int NOT NULL DEFAULT '100',
  `allow_pupload` int NOT NULL DEFAULT '100',
  `allow_wupload` int NOT NULL DEFAULT '100',
  `allow_direct` int NOT NULL DEFAULT '0',
  `allow_room` int NOT NULL DEFAULT '100',
  `allow_vroom` int NOT NULL DEFAULT '100',
  `allow_quote` int NOT NULL DEFAULT '100',
  `allow_pquote` int NOT NULL DEFAULT '100',
  `allow_video` int NOT NULL DEFAULT '100',
  `allow_audio` int NOT NULL DEFAULT '100',
  `allow_zip` int NOT NULL DEFAULT '100',
  `use_like` int NOT NULL DEFAULT '0',
  `use_flag` int NOT NULL DEFAULT '0',
  `use_gender` int NOT NULL DEFAULT '0',
  `use_geo` int NOT NULL DEFAULT '1',
  `version` varchar(5) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '11',
  `bbfv` varchar(5) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '1.0',
  `language` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'English',
  `activation` int NOT NULL DEFAULT '0',
  `use_wall` int NOT NULL DEFAULT '1',
  `timezone` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'America/Toronto',
  `boom` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `sat` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `min_age` int NOT NULL DEFAULT '14',
  `allow_colors` int NOT NULL DEFAULT '100',
  `allow_grad` int NOT NULL DEFAULT '100',
  `allow_neon` int NOT NULL DEFAULT '100',
  `allow_font` int NOT NULL DEFAULT '100',
  `allow_mood` int NOT NULL DEFAULT '100',
  `allow_scontent` int NOT NULL DEFAULT '100',
  `allow_rnews` int NOT NULL DEFAULT '100',
  `allow_about` int NOT NULL DEFAULT '100',
  `allow_report` int NOT NULL DEFAULT '100',
  `emo_plus` int NOT NULL DEFAULT '100',
  `speed` int NOT NULL DEFAULT '3000',
  `player_id` int NOT NULL DEFAULT '0',
  `max_main` int NOT NULL DEFAULT '300',
  `max_private` int NOT NULL DEFAULT '200',
  `word_action` int NOT NULL DEFAULT '0',
  `word_delay` int NOT NULL DEFAULT '5',
  `spam_action` int NOT NULL DEFAULT '0',
  `spam_delay` int NOT NULL DEFAULT '60',
  `flood_action` int NOT NULL DEFAULT '1',
  `flood_delay` int NOT NULL DEFAULT '5',
  `vpn_delay` int NOT NULL DEFAULT '5',
  `email_filter` int NOT NULL DEFAULT '0',
  `max_username` int NOT NULL DEFAULT '18',
  `chat_delete` int NOT NULL DEFAULT '0',
  `private_delete` int NOT NULL DEFAULT '0',
  `wall_delete` int NOT NULL DEFAULT '0',
  `member_delete` int NOT NULL DEFAULT '0',
  `room_delete` int NOT NULL DEFAULT '0',
  `ignore_delete` int NOT NULL DEFAULT '0',
  `max_offcount` int NOT NULL DEFAULT '0',
  `site_email` varchar(200) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'yoursiteemail@email.com',
  `email_from` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Codychat',
  `mail_type` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'mail',
  `smtp_host` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `smtp_username` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `smtp_password` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `smtp_port` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '465',
  `smtp_type` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'tls',
  `allow_name` int NOT NULL DEFAULT '100',
  `act_delay` int NOT NULL DEFAULT '0',
  `cookie_law` int NOT NULL DEFAULT '0',
  `use_recapt` int NOT NULL DEFAULT '0',
  `recapt_key` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `recapt_secret` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `gat` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `can_raction` int NOT NULL DEFAULT '100',
  `can_mute` int NOT NULL DEFAULT '100',
  `can_warn` int NOT NULL DEFAULT '100',
  `can_kick` int NOT NULL DEFAULT '100',
  `can_ghost` int NOT NULL DEFAULT '100',
  `can_ban` int NOT NULL DEFAULT '100',
  `can_delete` int NOT NULL DEFAULT '100',
  `can_modavat` int NOT NULL DEFAULT '100',
  `can_modcover` int NOT NULL DEFAULT '100',
  `can_modmood` int NOT NULL DEFAULT '100',
  `can_modabout` int NOT NULL DEFAULT '100',
  `can_modcolor` int NOT NULL DEFAULT '100',
  `can_modname` int NOT NULL DEFAULT '100',
  `can_modemail` int NOT NULL DEFAULT '100',
  `can_modpass` int NOT NULL DEFAULT '100',
  `can_modblock` int NOT NULL DEFAULT '100',
  `can_modvpn` int NOT NULL DEFAULT '100',
  `can_verify` int NOT NULL DEFAULT '100',
  `can_vip` int NOT NULL DEFAULT '100',
  `can_vemail` int NOT NULL DEFAULT '100',
  `can_vghost` int NOT NULL DEFAULT '999',
  `can_vother` int NOT NULL DEFAULT '100',
  `can_vname` int NOT NULL DEFAULT '100',
  `can_vhistory` int NOT NULL DEFAULT '100',
  `can_note` int NOT NULL DEFAULT '100',
  `can_news` int NOT NULL DEFAULT '100',
  `can_rank` int NOT NULL DEFAULT '100',
  `can_auth` int NOT NULL DEFAULT '100',
  `can_inv` int NOT NULL DEFAULT '100',
  `can_clear` int NOT NULL DEFAULT '100',
  `can_bpriv` int NOT NULL DEFAULT '100',
  `can_rpass` int NOT NULL DEFAULT '100',
  `can_topic` int NOT NULL DEFAULT '100',
  `can_content` int NOT NULL DEFAULT '100',
  `can_maddons` int NOT NULL DEFAULT '100',
  `can_mroom` int NOT NULL DEFAULT '100',
  `can_mfilter` int NOT NULL DEFAULT '100',
  `can_dj` int NOT NULL DEFAULT '100',
  `can_cuser` int NOT NULL DEFAULT '100',
  `can_mip` int NOT NULL DEFAULT '100',
  `can_mlogs` int NOT NULL DEFAULT '100',
  `can_mplay` int NOT NULL DEFAULT '100',
  `can_mcontact` int NOT NULL DEFAULT '100',
  `use_vpn` int NOT NULL DEFAULT '0',
  `vpn_key` varchar(80) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `mat` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `coppa` int NOT NULL DEFAULT '0',
  `redis_status` int NOT NULL DEFAULT '0',
  `max_flood` int NOT NULL DEFAULT '6',
  `max_emo` int NOT NULL DEFAULT '10',
  `max_room` int NOT NULL DEFAULT '1',
  `max_reg` int NOT NULL DEFAULT '5',
  `max_greg` int NOT NULL DEFAULT '25',
  `curset` int NOT NULL DEFAULT '0',
  `can_rclear` int NOT NULL DEFAULT '6',
  `can_rlogs` int NOT NULL DEFAULT '6',
  `use_level` int NOT NULL DEFAULT '0',
  `level_mode` int NOT NULL DEFAULT '10',
  `exp_chat` int NOT NULL DEFAULT '1',
  `exp_priv` int NOT NULL DEFAULT '1',
  `exp_gift` int NOT NULL DEFAULT '1',
  `exp_post` int NOT NULL DEFAULT '1',
  `use_rate` int NOT NULL DEFAULT '0',
  `rate_limit` int NOT NULL DEFAULT '50',
  `word_proof` int NOT NULL DEFAULT '100',
  `use_badge` int NOT NULL DEFAULT '0',
  `bachat` int NOT NULL DEFAULT '10',
  `bagift` int NOT NULL DEFAULT '10',
  `balike` int NOT NULL DEFAULT '10',
  `bfriend` int NOT NULL DEFAULT '10',
  `baruby` int NOT NULL DEFAULT '100',
  `bagold` int NOT NULL DEFAULT '5000',
  `babeat` int NOT NULL DEFAULT '1000',
  `use_gift` int NOT NULL DEFAULT '0',
  `use_wallet` int NOT NULL DEFAULT '0',
  `can_vwallet` int NOT NULL DEFAULT '100',
  `can_swallet` int NOT NULL DEFAULT '100',
  `can_ruby` int NOT NULL DEFAULT '100',
  `ruby_delay` int NOT NULL DEFAULT '60',
  `ruby_base` int NOT NULL DEFAULT '0',
  `can_gold` int NOT NULL DEFAULT '100',
  `gold_delay` int NOT NULL DEFAULT '2',
  `gold_base` int NOT NULL DEFAULT '0',
  `use_call` int NOT NULL DEFAULT '0',
  `can_acall` int NOT NULL DEFAULT '100',
  `can_vcall` int NOT NULL DEFAULT '100',
  `call_appid` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `call_secret` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `call_max` int NOT NULL DEFAULT '60',
  `call_method` int NOT NULL DEFAULT '1',
  `call_cost` int NOT NULL DEFAULT '0',
  `live_url` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `live_appid` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `live_secret` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `use_app` int NOT NULL DEFAULT '0',
  `app_name` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Chat',
  `app_color` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '#000000',
  `openai_key` varchar(200) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `mod_cat` varchar(200) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `img_mod` int NOT NULL DEFAULT '0',
  `can_gcall` int NOT NULL DEFAULT '100',
  `can_mgcall` int NOT NULL DEFAULT '100',
  `max_gcall` int NOT NULL DEFAULT '180',
  `can_agcall` int NOT NULL DEFAULT '100',
  `can_cgcall` int NOT NULL DEFAULT '100',
  `can_vgcall` int NOT NULL DEFAULT '100',
  `log_mode` int NOT NULL DEFAULT '1',
  `can_pmusic` int NOT NULL DEFAULT '1',
  `allow_pmusic` int NOT NULL DEFAULT '100',
  `left_mode` int NOT NULL DEFAULT '1',
  `chat_mode` int NOT NULL DEFAULT '1',
  `use_photo` int NOT NULL DEFAULT '0',
  `allow_photo` int NOT NULL DEFAULT '100',
  `max_photo` int NOT NULL DEFAULT '5',
  `can_photo` int NOT NULL DEFAULT '100',
  `max_pphoto` int NOT NULL DEFAULT '1',
  `max_music` int NOT NULL DEFAULT '5',
  `child_safe` int NOT NULL DEFAULT '0',
  `sub_font` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_style` (
  `id` int NOT NULL AUTO_INCREMENT,
  `style_ref` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `style_name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `style_active` tinyint NOT NULL DEFAULT '1',
  `style_wrap` text COLLATE utf8mb4_general_ci,
  `style_top` text COLLATE utf8mb4_general_ci,
  `style_avatar` text COLLATE utf8mb4_general_ci,
  `style_menu` text COLLATE utf8mb4_general_ci,
  `style_content` text COLLATE utf8mb4_general_ci,
  `style_custom` text COLLATE utf8mb4_general_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `style_ref` (`style_ref`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_temp` (
  `id` int NOT NULL AUTO_INCREMENT,
  `temp_user` int NOT NULL DEFAULT '0',
  `temp_key` varchar(200) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `temp_date` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `temp_user` (`temp_user`),
  KEY `temp_key` (`temp_key`),
  KEY `temp_date` (`temp_date`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_upload` (
  `id` int NOT NULL AUTO_INCREMENT,
  `file_name` varchar(300) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `file_key` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `date_sent` int NOT NULL DEFAULT '0',
  `file_user` int NOT NULL DEFAULT '0',
  `file_zone` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '1',
  `file_type` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `file_complete` int NOT NULL DEFAULT '1',
  `relative_post` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `date_sent` (`date_sent`),
  KEY `file_zone` (`file_zone`),
  KEY `file_complete` (`file_complete`)
) ENGINE=InnoDB AUTO_INCREMENT=694 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `user_name` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_password` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_email` varchar(80) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_smail` varchar(80) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `sub_id` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_ip` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_auth` int NOT NULL DEFAULT '0',
  `user_join` int NOT NULL DEFAULT '0',
  `user_move` int NOT NULL DEFAULT '0',
  `last_action` int NOT NULL DEFAULT '0',
  `user_beat` int NOT NULL DEFAULT '0',
  `user_language` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'English',
  `user_timezone` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'America/Toronto',
  `user_status` int NOT NULL DEFAULT '1',
  `user_color` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'user',
  `user_pstyle` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_font` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `bccolor` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `bcbold` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `bcfont` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_rank` int NOT NULL DEFAULT '1',
  `user_level` int NOT NULL DEFAULT '1',
  `vip_end` int NOT NULL DEFAULT '0',
  `user_dj` int NOT NULL DEFAULT '0',
  `user_onair` int NOT NULL DEFAULT '0',
  `user_roomid` int NOT NULL DEFAULT '1',
  `user_theme` varchar(30) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'system',
  `user_sex` int NOT NULL DEFAULT '0',
  `user_age` int NOT NULL DEFAULT '0',
  `user_tumb` varchar(200) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'default_avatar.png',
  `user_relation` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_pmusic` varchar(200) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `pmusic` int NOT NULL DEFAULT '1',
  `user_birth` date DEFAULT NULL,
  `user_cover` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_sound` int NOT NULL DEFAULT '12345',
  `user_verify` int NOT NULL DEFAULT '0',
  `valid_key` varchar(64) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `country` varchar(10) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `session_id` int NOT NULL DEFAULT '1',
  `pcount` int NOT NULL DEFAULT '0',
  `user_news` int NOT NULL DEFAULT '0',
  `user_ghost` int NOT NULL DEFAULT '0',
  `user_mute` int NOT NULL DEFAULT '0',
  `user_rmute` int NOT NULL DEFAULT '0',
  `user_mmute` int NOT NULL DEFAULT '0',
  `user_pmute` int NOT NULL DEFAULT '0',
  `user_banned` int NOT NULL DEFAULT '0',
  `user_kick` int NOT NULL DEFAULT '0',
  `kick_msg` varchar(300) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `warn_msg` varchar(500) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `ban_msg` varchar(300) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `user_role` int NOT NULL DEFAULT '0',
  `user_action` int NOT NULL DEFAULT '0',
  `room_mute` int NOT NULL DEFAULT '0',
  `user_mood` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `user_bot` int NOT NULL DEFAULT '0',
  `naction` int NOT NULL DEFAULT '1',
  `user_private` int NOT NULL DEFAULT '1',
  `user_delete` int NOT NULL DEFAULT '0',
  `user_gold` int NOT NULL DEFAULT '0',
  `user_sgold` int NOT NULL DEFAULT '0',
  `last_gold` int NOT NULL DEFAULT '0',
  `user_ruby` int NOT NULL DEFAULT '0',
  `user_sruby` int NOT NULL DEFAULT '0',
  `last_ruby` int NOT NULL DEFAULT '0',
  `pdel` varchar(300) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `pdeltime` int NOT NULL DEFAULT '0',
  `ulogin` int NOT NULL DEFAULT '0',
  `uvpn` int NOT NULL DEFAULT '1',
  `bupload` int NOT NULL DEFAULT '0',
  `bcall` int NOT NULL DEFAULT '0',
  `bnews` int NOT NULL DEFAULT '0',
  `ashare` int NOT NULL DEFAULT '1',
  `sshare` int NOT NULL DEFAULT '1',
  `lshare` int NOT NULL DEFAULT '1',
  `fshare` int NOT NULL DEFAULT '1',
  `gshare` int NOT NULL DEFAULT '1',
  `ucall` int NOT NULL DEFAULT '0',
  `user_call` int NOT NULL DEFAULT '1',
  `ufriend` int NOT NULL DEFAULT '1',
  `ugcall` int NOT NULL DEFAULT '0',
  `user_wall` int NOT NULL DEFAULT '0',
  `user_bubble` int NOT NULL DEFAULT '0',
  `user_token` varchar(60) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `last_token` int NOT NULL DEFAULT '0',
  `user_seen` int NOT NULL DEFAULT '1',
  `user_info` int NOT NULL DEFAULT '0',
  `uchild` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`user_id`),
  KEY `user_ip` (`user_ip`),
  KEY `user_email` (`user_email`),
  KEY `user_smail` (`user_smail`),
  KEY `user_roomid` (`user_roomid`),
  KEY `last_action` (`last_action`),
  KEY `user_rank` (`user_rank`),
  KEY `user_bot` (`user_bot`),
  KEY `user_status` (`user_status`),
  KEY `user_delete` (`user_delete`),
  KEY `vip_end` (`vip_end`),
  KEY `room_action` (`user_roomid`,`last_action`)
) ENGINE=InnoDB AUTO_INCREMENT=147 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_users_data` (
  `uid` int NOT NULL AUTO_INCREMENT,
  `badge_auth` int NOT NULL DEFAULT '0',
  `badge_member` int NOT NULL DEFAULT '0',
  `badge_chat` int NOT NULL DEFAULT '0',
  `badge_top` int NOT NULL DEFAULT '0',
  `badge_qtop` int NOT NULL DEFAULT '0',
  `badge_ruby` int NOT NULL DEFAULT '0',
  `badge_beat` int NOT NULL DEFAULT '0',
  `badge_gold` int NOT NULL DEFAULT '0',
  `badge_like` int NOT NULL DEFAULT '0',
  `badge_friend` int NOT NULL DEFAULT '0',
  `badge_gift` int NOT NULL DEFAULT '0',
  `user_about` varchar(4000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `user_note` varchar(4000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=147 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_users_gift` (
  `id` int NOT NULL AUTO_INCREMENT,
  `target` int NOT NULL DEFAULT '0',
  `gift` int NOT NULL DEFAULT '0',
  `gift_count` int NOT NULL DEFAULT '1',
  `gift_date` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `target` (`target`),
  KEY `gift` (`gift`),
  KEY `gift_date` (`gift_date`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_vip` (
  `id` int NOT NULL AUTO_INCREMENT,
  `userid` int NOT NULL DEFAULT '11',
  `userp` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `plan` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `price` varchar(20) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `vdate` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `userid` (`userid`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `boom_vpn` (
  `id` int NOT NULL AUTO_INCREMENT,
  `vip` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '0',
  `vtype` int NOT NULL DEFAULT '0',
  `vdate` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `vip` (`vip`),
  KEY `vtype` (`vtype`),
  KEY `vdate` (`vdate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;













INSERT INTO `boom_chat` (`post_id`, `user_id`, `post_date`, `post_message`, `post_roomid`, `type`, `log_rank`, `file`, `quser`, `qpost`, `pghost`, `syslog`, `log_uid`, `tid`, `tname`, `custom`) VALUES
(9873, 2, 1796418730, '', 1, 'system__join', 999, 0, 0, 0, 0, 1, 0, 1, 'Admin', '');












INSERT INTO `boom_exp` (`uid`, `exp_current`, `exp_week`, `exp_month`, `exp_total`) VALUES
(1, 0, 0, 0, 0);


INSERT INTO `boom_filter` (`id`, `word`, `word_type`) VALUES
(162, 'aol', 'email');
INSERT INTO `boom_filter` (`id`, `word`, `word_type`) VALUES
(163, 'att', 'email');
INSERT INTO `boom_filter` (`id`, `word`, `word_type`) VALUES
(164, 'comcast', 'email');
INSERT INTO `boom_filter` (`id`, `word`, `word_type`) VALUES
(165, 'facebook', 'email'),
(166, 'gmail', 'email'),
(167, 'gmx', 'email'),
(168, 'googlemail', 'email'),
(169, 'google', 'email'),
(170, 'hotmail', 'email'),
(171, 'mac', 'email'),
(172, 'me', 'email'),
(173, 'mail', 'email'),
(174, 'msn', 'email'),
(175, 'live', 'email'),
(176, 'sbcglobal', 'email'),
(177, 'verizon', 'email'),
(178, 'yahoo', 'email'),
(179, 'email', 'email'),
(180, 'fastmail', 'email'),
(181, 'games', 'email'),
(182, 'hush', 'email'),
(183, 'hushmail', 'email'),
(184, 'icloud', 'email'),
(185, 'iname', 'email'),
(186, 'inbox', 'email'),
(187, 'lavabit', 'email'),
(188, 'love', 'email'),
(189, 'outlook', 'email'),
(190, 'pobox', 'email'),
(191, 'protonmail', 'email'),
(192, 'rocketmail', 'email'),
(193, 'safe-mail', 'email'),
(194, 'wow', 'email'),
(195, 'ygm', 'email'),
(196, 'ymail', 'email'),
(197, 'yandex', 'email'),
(198, 'zoho', 'email'),
(199, 'bellsouth', 'email'),
(200, 'charter', 'email'),
(201, 'cox', 'email'),
(202, 'earthlink', 'email'),
(203, 'juno', 'email'),
(204, 'btinternet', 'email'),
(205, 'virginmedia', 'email'),
(206, 'blueyonder', 'email'),
(207, 'freeserve', 'email'),
(208, 'ntlworld', 'email'),
(209, 'o2', 'email'),
(210, 'orange', 'email'),
(211, 'sky', 'email'),
(212, 'talktalk', 'email'),
(213, 'tiscali', 'email'),
(214, 'virgin', 'email'),
(215, 'wanadoo', 'email'),
(216, 'bt', 'email'),
(217, 'sina', 'email'),
(218, 'qq', 'email'),
(219, 'naver', 'email'),
(220, 'hanmail', 'email'),
(221, 'daum', 'email'),
(222, 'nate', 'email'),
(223, 'laposte', 'email'),
(224, 'gmx', 'email'),
(225, 'sfr', 'email'),
(226, 'neuf', 'email'),
(227, 'free', 'email'),
(228, 'online', 'email'),
(229, 't-online', 'email'),
(230, 'web', 'email'),
(231, 'libero', 'email'),
(232, 'virgilio', 'email'),
(233, 'alice', 'email'),
(234, 'tin', 'email'),
(235, 'poste', 'email'),
(236, 'teletu', 'email'),
(237, 'mail', 'email'),
(238, 'rambler', 'email'),
(239, 'ya', 'email'),
(240, 'list', 'email'),
(241, 'skynet', 'email'),
(242, 'voo', 'email'),
(243, 'tvcablenet', 'email'),
(244, 'telenet', 'email'),
(245, 'fibertel', 'email'),
(246, 'speedy', 'email'),
(247, 'arnet', 'email'),
(248, 'prodigy.mx', 'email'),
(249, 'uol', 'email'),
(250, 'bol', 'email'),
(251, 'terra', 'email'),
(252, 'ig', 'email'),
(253, 'itelefonica', 'email'),
(254, 'r7', 'email'),
(255, 'zipmail', 'email'),
(256, 'globo', 'email'),
(257, 'globomail', 'email'),
(258, 'oi', 'email');



INSERT INTO `boom_gift` (`id`, `gift_image`, `gift_title`, `gift_method`, `gift_cost`, `gift_rank`) VALUES
(1, 'clover.svg', 'Lucky clover', 1, 100, 1);
INSERT INTO `boom_gift` (`id`, `gift_image`, `gift_title`, `gift_method`, `gift_cost`, `gift_rank`) VALUES
(2, 'clown.svg', 'Clown face', 1, 100, 1);
INSERT INTO `boom_gift` (`id`, `gift_image`, `gift_title`, `gift_method`, `gift_cost`, `gift_rank`) VALUES
(3, 'coffee.svg', 'Hot coffee cup', 1, 100, 1);
INSERT INTO `boom_gift` (`id`, `gift_image`, `gift_title`, `gift_method`, `gift_cost`, `gift_rank`) VALUES
(4, 'cool.svg', 'Cool guy face', 1, 100, 1),
(5, 'crown.svg', 'Nice crown', 1, 100, 1),
(6, 'cure.svg', 'Magic potion', 1, 100, 1),
(7, 'diamond.svg', 'Glossy diamond', 1, 100, 1),
(8, 'fishbone.svg', 'Fish bones', 1, 100, 1),
(9, 'flowers.svg', 'Flower bouquet', 1, 100, 1),
(10, 'gift.svg', 'Gift box', 1, 100, 1),
(11, 'goldpot.svg', 'Pot of gold', 1, 100, 1),
(12, 'hot.svg', 'Hot fire flame', 1, 100, 1),
(13, 'icecream.svg', 'Ice cream', 1, 100, 1),
(14, 'karma.svg', 'Karma back', 1, 100, 1),
(15, 'kiss.svg', 'Gentle kiss', 1, 100, 1),
(16, 'like.svg', 'Tumbs up', 1, 100, 1),
(17, 'love.svg', 'Love', 1, 100, 1),
(18, 'lovepotion.svg', 'Love potion', 1, 100, 1),
(19, 'loverepair.svg', 'Broken heart', 1, 100, 1),
(20, 'medal.svg', 'Winner medal', 1, 100, 1),
(21, 'money.svg', 'Pile of cash', 1, 100, 1),
(22, 'pizza.svg', 'Pizza slice', 1, 100, 1),
(23, 'poison.svg', 'Poison potion', 1, 100, 1),
(24, 'power.svg', 'Energy potion', 1, 100, 1),
(25, 'ring.svg', 'Expensive ring', 1, 100, 1),
(26, 'rose.svg', 'Fresh rose', 1, 100, 1),
(27, 'smile.svg', 'Smiley face', 1, 100, 1),
(28, 'star.svg', 'Night star', 1, 100, 1),
(29, 'teddy.svg', 'Teddy bear', 1, 100, 1),
(30, 'trophy.svg', 'Gold trophy', 1, 100, 1),
(31, 'voodoo.svg', 'Voodo doll', 1, 100, 1),
(34, 'energy.svg', 'Power energy', 1, 100, 1);



















INSERT INTO `boom_notification` (`id`, `notifier`, `notified`, `notify_type`, `notify_date`, `notify_source`, `notify_id`, `notify_rank`, `notify_delay`, `notify_reason`, `notify_view`, `notify_custom`, `notify_custom2`, `notify_icon`, `notify_class`, `notify_data`) VALUES
(1216, 2, 1, 'badge_friend', 1796419027, 'badge', 0, 0, 0, '', 0, '1', '', 'badge', '', '');


INSERT INTO `boom_page` (`page_id`, `page_name`, `page_content`) VALUES
(1, 'terms_of_use', '<p class=\"text_title\">Title here</p>\n<p class=\"text_text sub_text\">\nSed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium,\ntotam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae dicta\nsunt explicabo. Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia\nconsequuntur magni dolores eos qui ratione voluptatem sequi nesciunt. Neque porro quisquam est, qui\ndolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius modi tempora\nincidunt ut labore et dolore magnam aliquam quaerat voluptatem. Ut enim ad minima veniam, quis nostrum\n</p>\n\n<p class=\"text_title\">Title here</p>\n<p class=\"text_text sub_text\">\nSed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium,\ntotam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae dicta\nsunt explicabo. Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia\nconsequuntur magni dolores eos qui ratione voluptatem sequi nesciunt. Neque porro quisquam est, qui\ndolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius modi tempora\nincidunt ut labore et dolore magnam aliquam quaerat voluptatem. Ut enim ad minima veniam, quis nostrum\n</p>');
INSERT INTO `boom_page` (`page_id`, `page_name`, `page_content`) VALUES
(2, 'privacy_policy', '<p class=\"text_title\">Title here</p>\n<p class=\"text_text sub_text\">\nSed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium,\ntotam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae dicta\nsunt explicabo. Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia\nconsequuntur magni dolores eos qui ratione voluptatem sequi nesciunt. Neque porro quisquam est, qui\ndolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius modi tempora\nincidunt ut labore et dolore magnam aliquam quaerat voluptatem. Ut enim ad minima veniam, quis nostrum\n</p>\n\n<p class=\"text_title\">Title here</p>\n<p class=\"text_text sub_text\">\nSed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium,\ntotam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae dicta\nsunt explicabo. Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia\nconsequuntur magni dolores eos qui ratione voluptatem sequi nesciunt. Neque porro quisquam est, qui\ndolorem ipsum quia dolor sit amet, consectetur, adipisci velit, sed quia non numquam eius modi tempora\nincidunt ut labore et dolore magnam aliquam quaerat voluptatem. Ut enim ad minima veniam, quis nostrum\n</p>');
INSERT INTO `boom_page` (`page_id`, `page_name`, `page_content`) VALUES
(3, 'rules', '<p class=\"text_title\">Title here</p>\n<p class=\"text_text sub_text\">\nSed ut perspiciatiae dicta\nsunt explicabo. Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia\nconsequuntur magni dolores eos qui ratione adipisci velit, sed quia non numquam eius modi tempora\nincidunt uaerat voluptatem. Ut enim ad minima veniam, quis nostrum\n</p>\n\n<p class=\"text_title\">Title here</p>\n<p class=\"text_text sub_text\">\nSed ut perspiciatiae dicta\nsunt explicabo. Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia\nconsequuntur magni dolores eos qui ratione adipisci velit, sed quia non numquam eius modi tempora\nincidunt uaerat voluptatem. Ut enim ad minima veniam, quis nostrum\n</p>\n\n<p class=\"text_title\">Title here</p>\n<p class=\"text_text sub_text\">\nSed ut perspiciatiae dicta\nsunt explicabo. Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia\nconsequuntur magni dolores eos qui ratione adipisci velit, sed quia non numquam eius modi tempora\nincidunt uaerat voluptatem. Ut enim ad minima veniam, quis nostrum\n</p>');





















INSERT INTO `boom_rooms` (`room_id`, `room_name`, `topic`, `access`, `description`, `room_icon`, `max_user`, `password`, `room_system`, `room_action`, `room_player_id`, `room_creator`, `rcaction`, `rldelete`, `rltime`, `pinned`) VALUES
(1, 'Main room', '', 0, '', 'default_room.png', 0, '', 1, 1796418730, 0, 1, 1, '', 0, 0);


INSERT INTO `boom_setting` (`id`, `title`, `site_description`, `site_keyword`, `login_page`, `dat`, `system_id`, `registration`, `reg_act`, `reg_delay`, `maint_mode`, `use_bridge`, `use_lobby`, `use_logs`, `allow_guest`, `guest_form`, `default_theme`, `allow_theme`, `max_avatar`, `max_cover`, `max_ricon`, `file_weight`, `domain`, `allow_avatar`, `allow_cover`, `allow_gcover`, `allow_gavatar`, `allow_name_color`, `allow_name_grad`, `allow_name_neon`, `allow_name_font`, `allow_pstyle`, `allow_history`, `allow_main`, `allow_private`, `allow_cupload`, `allow_pupload`, `allow_wupload`, `allow_direct`, `allow_room`, `allow_vroom`, `allow_quote`, `allow_pquote`, `allow_video`, `allow_audio`, `allow_zip`, `use_like`, `use_flag`, `use_gender`, `use_geo`, `version`, `bbfv`, `language`, `activation`, `use_wall`, `timezone`, `boom`, `sat`, `min_age`, `allow_colors`, `allow_grad`, `allow_neon`, `allow_font`, `allow_mood`, `allow_scontent`, `allow_rnews`, `allow_about`, `allow_report`, `emo_plus`, `speed`, `player_id`, `max_main`, `max_private`, `word_action`, `word_delay`, `spam_action`, `spam_delay`, `flood_action`, `flood_delay`, `vpn_delay`, `email_filter`, `max_username`, `chat_delete`, `private_delete`, `wall_delete`, `member_delete`, `room_delete`, `ignore_delete`, `max_offcount`, `site_email`, `email_from`, `mail_type`, `smtp_host`, `smtp_username`, `smtp_password`, `smtp_port`, `smtp_type`, `allow_name`, `act_delay`, `cookie_law`, `use_recapt`, `recapt_key`, `recapt_secret`, `gat`, `can_raction`, `can_mute`, `can_warn`, `can_kick`, `can_ghost`, `can_ban`, `can_delete`, `can_modavat`, `can_modcover`, `can_modmood`, `can_modabout`, `can_modcolor`, `can_modname`, `can_modemail`, `can_modpass`, `can_modblock`, `can_modvpn`, `can_verify`, `can_vip`, `can_vemail`, `can_vghost`, `can_vother`, `can_vname`, `can_vhistory`, `can_note`, `can_news`, `can_rank`, `can_auth`, `can_inv`, `can_clear`, `can_bpriv`, `can_rpass`, `can_topic`, `can_content`, `can_maddons`, `can_mroom`, `can_mfilter`, `can_dj`, `can_cuser`, `can_mip`, `can_mlogs`, `can_mplay`, `can_mcontact`, `use_vpn`, `vpn_key`, `mat`, `coppa`, `redis_status`, `max_flood`, `max_emo`, `max_room`, `max_reg`, `max_greg`, `curset`, `can_rclear`, `can_rlogs`, `use_level`, `level_mode`, `exp_chat`, `exp_priv`, `exp_gift`, `exp_post`, `use_rate`, `rate_limit`, `word_proof`, `use_badge`, `bachat`, `bagift`, `balike`, `bfriend`, `baruby`, `bagold`, `babeat`, `use_gift`, `use_wallet`, `can_vwallet`, `can_swallet`, `can_ruby`, `ruby_delay`, `ruby_base`, `can_gold`, `gold_delay`, `gold_base`, `use_call`, `can_acall`, `can_vcall`, `call_appid`, `call_secret`, `call_max`, `call_method`, `call_cost`, `live_url`, `live_appid`, `live_secret`, `use_app`, `app_name`, `app_color`, `openai_key`, `mod_cat`, `img_mod`, `can_gcall`, `can_mgcall`, `max_gcall`, `can_agcall`, `can_cgcall`, `can_vgcall`, `log_mode`, `can_pmusic`, `allow_pmusic`, `left_mode`, `chat_mode`, `use_photo`, `allow_photo`, `max_photo`, `can_photo`, `max_pphoto`, `max_music`, `child_safe`, `sub_font`) VALUES
(1, 'Codychat', '', '', 'Default', '', 2, 1, 0, 5, 0, 0, 0, 12345, 0, 0, 'Dark', 100, 1, 1, 1, 2, 'http://codychat.test', 1, 100, 100, 100, 100, 100, 100, 100, 100, 100, 0, 0, 100, 100, 100, 0, 100, 100, 100, 100, 100, 100, 100, 0, 0, 0, 1, '11', '1.0', 'Arabic', 0, 1, 'America/Toronto', 'nulledbyblackhunterandfxntxm', '', 14, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 3000, 0, 300, 200, 0, 5, 0, 60, 1, 5, 5, 0, 18, 0, 0, 0, 0, 0, 0, 0, 'yoursiteemail@email.com', 'Codychat', 'mail', '', '', '', '465', 'tls', 100, 0, 0, 0, '', '', '', 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 999, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 100, 0, '', '', 0, 0, 6, 10, 1, 5, 25, 0, 6, 6, 0, 10, 1, 1, 1, 1, 0, 50, 100, 0, 10, 10, 10, 10, 100, 5000, 1000, 0, 0, 100, 100, 100, 60, 0, 100, 2, 0, 0, 100, 100, '', '', 60, 1, 0, '', '', '', 0, 'Chat', '#000000', '', '', 0, 100, 100, 180, 100, 100, 100, 1, 1, 100, 1, 1, 0, 100, 5, 100, 1, 5, 0, 1);


INSERT INTO `boom_style` (`id`, `style_ref`, `style_name`, `style_active`, `style_wrap`, `style_top`, `style_avatar`, `style_menu`, `style_content`, `style_custom`) VALUES
(1, 'amber_orange', 'Amber Orange', 1, 'border:1px solid rgba(255,140,0,0.6); box-shadow:0 0 16px rgba(255,140,0,0.45), 0 0 40px rgba(255,140,0,0.30);', NULL, NULL, 'background:linear-gradient(to bottom, rgba(200,110,0,1), rgba(150,80,0,1));', NULL, NULL);
INSERT INTO `boom_style` (`id`, `style_ref`, `style_name`, `style_active`, `style_wrap`, `style_top`, `style_avatar`, `style_menu`, `style_content`, `style_custom`) VALUES
(2, 'neon_blue', 'Neon Blue', 1, 'border:1px solid rgba(0,190,255,0.6); box-shadow:0 0 16px rgba(0,190,255,0.45), 0 0 40px rgba(0,190,255,0.30);', NULL, NULL, 'background:linear-gradient(to bottom, rgba(0,150,200,1), rgba(0,110,160,1));', NULL, NULL);
INSERT INTO `boom_style` (`id`, `style_ref`, `style_name`, `style_active`, `style_wrap`, `style_top`, `style_avatar`, `style_menu`, `style_content`, `style_custom`) VALUES
(3, 'cherry_red', 'Cherry Red', 1, 'border:1px solid rgba(255,80,80,0.6); box-shadow:0 0 16px rgba(255,80,80,0.45), 0 0 40px rgba(255,80,80,0.30);', NULL, NULL, 'background:linear-gradient(to bottom, rgba(200,60,60,1), rgba(150,40,40,1));', NULL, NULL);
INSERT INTO `boom_style` (`id`, `style_ref`, `style_name`, `style_active`, `style_wrap`, `style_top`, `style_avatar`, `style_menu`, `style_content`, `style_custom`) VALUES
(4, 'emerald_green', 'Emerald Green', 1, 'border:1px solid rgba(70,200,110,0.6); box-shadow:0 0 16px rgba(70,200,110,0.45), 0 0 40px rgba(70,200,110,0.30);', NULL, NULL, 'background:linear-gradient(to bottom, rgba(60,160,90,1), rgba(40,120,65,1));', NULL, NULL);





INSERT INTO `boom_users` (`user_id`, `user_name`, `user_password`, `user_email`, `user_smail`, `sub_id`, `user_ip`, `user_auth`, `user_join`, `user_move`, `last_action`, `user_beat`, `user_language`, `user_timezone`, `user_status`, `user_color`, `user_pstyle`, `user_font`, `bccolor`, `bcbold`, `bcfont`, `user_rank`, `user_level`, `vip_end`, `user_dj`, `user_onair`, `user_roomid`, `user_theme`, `user_sex`, `user_age`, `user_tumb`, `user_relation`, `user_pmusic`, `pmusic`, `user_birth`, `user_cover`, `user_sound`, `user_verify`, `valid_key`, `country`, `session_id`, `pcount`, `user_news`, `user_ghost`, `user_mute`, `user_rmute`, `user_mmute`, `user_pmute`, `user_banned`, `user_kick`, `kick_msg`, `warn_msg`, `ban_msg`, `user_role`, `user_action`, `room_mute`, `user_mood`, `user_bot`, `naction`, `user_private`, `user_delete`, `user_gold`, `user_sgold`, `last_gold`, `user_ruby`, `user_sruby`, `last_ruby`, `pdel`, `pdeltime`, `ulogin`, `uvpn`, `bupload`, `bcall`, `bnews`, `ashare`, `sshare`, `lshare`, `fshare`, `gshare`, `ucall`, `user_call`, `ufriend`, `ugcall`, `user_wall`, `user_bubble`, `user_token`, `last_token`, `user_seen`, `user_info`, `uchild`) VALUES
(1, 'Admin', '$2y$10$jFnvtQl.snysd1h0EKG5KeOPN.0Ux08XIA0GK7X.ziqi7G.EtxjRi', 'admin@codychat.test', '', '', '127.0.0.1', 0, 1796418460, 1796419024, 1796419121, 3, 'Arabic', 'America/Toronto', 1, 'user', '', '', '', '', '', 100, 1, 0, 0, 0, 1, 'system', 0, 0, 'default_avatar.png', '', '', 1, NULL, '', 12345, 1, '', 'ZZ', 402990517, 0, 0, 0, 0, 0, 0, 0, 0, 0, '', '', '', 0, 0, 0, '', 0, 2, 1, 0, 2, 0, 1796419055, 1, 0, 1796419055, '', 0, 0, 1, 0, 0, 0, 1, 1, 1, 1, 1, 0, 1, 1, 0, 0, 0, '', 0, 1, 0, 1);
INSERT INTO `boom_users` (`user_id`, `user_name`, `user_password`, `user_email`, `user_smail`, `sub_id`, `user_ip`, `user_auth`, `user_join`, `user_move`, `last_action`, `user_beat`, `user_language`, `user_timezone`, `user_status`, `user_color`, `user_pstyle`, `user_font`, `bccolor`, `bcbold`, `bcfont`, `user_rank`, `user_level`, `vip_end`, `user_dj`, `user_onair`, `user_roomid`, `user_theme`, `user_sex`, `user_age`, `user_tumb`, `user_relation`, `user_pmusic`, `pmusic`, `user_birth`, `user_cover`, `user_sound`, `user_verify`, `valid_key`, `country`, `session_id`, `pcount`, `user_news`, `user_ghost`, `user_mute`, `user_rmute`, `user_mmute`, `user_pmute`, `user_banned`, `user_kick`, `kick_msg`, `warn_msg`, `ban_msg`, `user_role`, `user_action`, `room_mute`, `user_mood`, `user_bot`, `naction`, `user_private`, `user_delete`, `user_gold`, `user_sgold`, `last_gold`, `user_ruby`, `user_sruby`, `last_ruby`, `pdel`, `pdeltime`, `ulogin`, `uvpn`, `bupload`, `bcall`, `bnews`, `ashare`, `sshare`, `lshare`, `fshare`, `gshare`, `ucall`, `user_call`, `ufriend`, `ugcall`, `user_wall`, `user_bubble`, `user_token`, `last_token`, `user_seen`, `user_info`, `uchild`) VALUES
(2, 'System', '$2y$10$JWJbmYMPFb9/uoAzRCMmVOkGmtLMLq9gwsPYJv5vG4TcVMVxr5aM6', '', '', '', '0.0.0.0', 0, 1796418460, 0, 0, 0, 'English', 'America/Toronto', 1, 'user', '', '', '', '', '', 69, 1, 0, 0, 0, 1, 'system', 0, 0, 'default_system.png', '', '', 1, NULL, '', 12345, 0, '', '', 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, '', '', '', 0, 0, 0, '', 1, 1, 1, 0, 0, 0, 0, 0, 0, 0, '', 0, 0, 1, 0, 0, 0, 1, 1, 1, 1, 1, 0, 1, 1, 0, 0, 0, '', 0, 1, 0, 1);


INSERT INTO `boom_users_data` (`uid`, `badge_auth`, `badge_member`, `badge_chat`, `badge_top`, `badge_qtop`, `badge_ruby`, `badge_beat`, `badge_gold`, `badge_like`, `badge_friend`, `badge_gift`, `user_about`, `user_note`) VALUES
(1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 0, '', '');









/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;