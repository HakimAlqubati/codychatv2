<?php
if (!defined('CC_CHAIR_MAX_DAYS')) define('CC_CHAIR_MAX_DAYS', 30);
if (!defined('CC_CHAIR_DEFAULT_DURATION_SECONDS')) define('CC_CHAIR_DEFAULT_DURATION_SECONDS', 3600);
if (!defined('CC_CHAIR_START_NOTICE_SECONDS')) define('CC_CHAIR_START_NOTICE_SECONDS', 10);
if (!function_exists('ccChairDefaultSettings')) {
    function ccChairDefaultSettings() {
        $all = array();
        foreach (rankList() as $rank) {
            $rank = (int)$rank;
            if ($rank >= 0 && $rank <= 100) $all[] = $rank;
        }
        return array(
            'enabled' => 0,
            'show_menu' => 1,
            'show_empty' => 1,
            'viewer_ranks' => $all,
            'page_ranks' => $all,
            'internal_scroll' => 1,
            'add_button_enabled' => 1,
            'add_button_ranks' => array(100),
            'create_session_ranks' => array(100),
            'end_session_ranks' => array(100),
            'show_days' => 1,
            'show_hours' => 1,
            'show_minutes' => 1,
            'max_days' => CC_CHAIR_MAX_DAYS,
            'question_max_chars' => 300,
            'question_counter' => 1,
            'question_limit' => 5,
            'question_ranks' => $all,
            'accept_questions' => 1,
            'question_count_mode' => 'per_session',
            'show_reply_form' => 1,
            'reply_max_chars' => 300,
            'max_replies_per_question' => 10,
            'owner_reply_limit_enabled' => 1,
            'owner_reply_limit' => 10,
            'own_question_edit' => 1,
            'own_question_delete' => 1,
            'own_reply_edit' => 1,
            'own_reply_delete' => 1,
            'admin_edit_show' => 1,
            'admin_delete_show' => 1,
            'admin_edit_ranks' => array(100),
            'admin_delete_ranks' => array(100),
            'notifications_enabled' => 1,
            'start_notice_enabled' => 1,
            'start_notice_text' => 'بدأ كرسي الاعتراف مع {member}',
            'start_notice_height' => 44,
            'start_notice_bg' => '#d8a52b',
            'start_notice_text_color' => '#201600',
            'badge_enabled' => 1,
            'badge_size' => 22,
            'badge_font_size' => 12,
            'badge_bg' => '#d8a52b',
            'badge_text_color' => '#17120a',
            'rate_limit_window' => 60,
            'rate_limit_max' => 24
        );
    }
}
