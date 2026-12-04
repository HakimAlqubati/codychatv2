<?php
require(__DIR__ . '/../config_session.php');

if (!boomLogged()) {
    echo boomError('site_connect');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo boomError('error');
    exit();
}

if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    echo boomError('error');
    exit();
}

if (!boomAllow(100)) {
    echo boomError('cannot_action');
    exit();
}

function validateSecurity() {
    $max_input_length = 8192;
    
    foreach (array(&$_GET, &$_POST, &$_COOKIE) as &$sg) {
        foreach ($sg as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $k2 => $v2) {
                    if (is_string($v2) && strlen($v2) > $max_input_length) {
                        echo boomError('restricted_content');
                        exit();
                    }
                }
            } elseif (is_string($v) && strlen($v) > $max_input_length) {
                echo boomError('restricted_content');
                exit();
            }
        }
    }
    
    if (php_sapi_name() === 'cli') {
        echo boomError('error');
        exit();
    }
}

validateSecurity();

function saveSecurity() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $use_recapt = escape($_POST['use_recapt'] ?? '');
    $recapt_key = escape($_POST['recapt_key'] ?? '');
    $recapt_secret = escape($_POST['recapt_secret'] ?? '');
    $use_vpn = escape($_POST['use_vpn'] ?? '');
    $key_vpn = escape($_POST['key_vpn'] ?? '');
    $delay_vpn = escape($_POST['delay_vpn'] ?? '');
    $flood_act = escape($_POST['flood_act'] ?? '');
    $max_flood = escape($_POST['max_flood'] ?? '');
    $flood_delay = escape($_POST['flood_delay'] ?? '');
    $use_rate = escape($_POST['use_rate'] ?? '');
    $rate_limit = escape($_POST['rate_limit'] ?? '');
    $child_safety = escape($_POST['child_safety'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_recapt = '$use_recapt',
        recapt_key = '$recapt_key',
        recapt_secret = '$recapt_secret',
        use_vpn = '$use_vpn',
        vpn_key = '$key_vpn',
        vpn_delay = '$delay_vpn',
        flood_action = '$flood_act',
        max_flood = '$max_flood',
        flood_delay = '$flood_delay',
        use_rate = '$use_rate',
        rate_limit = '$rate_limit',
        child_safe = '$child_safety'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveLevel() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $use_level = escape($_POST['use_level'] ?? '');
    $level_mode = escape($_POST['level_mode'] ?? '');
    $exp_chat = escape($_POST['exp_chat'] ?? '');
    $exp_priv = escape($_POST['exp_priv'] ?? '');
    $exp_post = escape($_POST['exp_post'] ?? '');
    $exp_gift = escape($_POST['exp_gift'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_level = '$use_level',
        level_mode = '$level_mode',
        exp_chat = '$exp_chat',
        exp_priv = '$exp_priv',
        exp_post = '$exp_post',
        exp_gift = '$exp_gift'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function savePhoto() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $use_photo = escape($_POST['use_photo'] ?? '');
    $allow_photo = escape($_POST['allow_photo'] ?? '');
    $max_photo = escape($_POST['max_photo'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_photo = '$use_photo',
        allow_photo = '$allow_photo',
        max_photo = '$max_photo'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function savePage() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $page = escape($_POST['page'] ?? '');
    $content = escape($_POST['content'] ?? '');
    if (!in_array($page, ['privacy_policy', 'terms_of_use', 'rules'])) {
        die();
    }
    $check = $mysqli->query("SELECT * FROM boom_page WHERE page_name = '$page' LIMIT 1");
    if ($check->num_rows > 0) {
        $mysqli->query("UPDATE boom_page SET page_content = '$content' WHERE page_name = '$page'");
    } else {
        $mysqli->query("INSERT INTO boom_page (page_name, page_content) VALUES ('$page', '$content')");
    }
    redisDel('page:' . $page);
    echo batch(batchSuccess('saved'));
    die();
}

function saveUserPerm() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $allow_avatar = escape($_POST['allow_avatar'] ?? '');
    $allow_name = escape($_POST['allow_name'] ?? '');
    $allow_pmusic = escape($_POST['allow_pmusic'] ?? '');
    $allow_pstyle = escape($_POST['allow_pstyle'] ?? '');
    $allow_cover = escape($_POST['allow_cover'] ?? '');
	$allow_gcover = escape($_POST['allow_gcover'] ?? '');
	$allow_gavatar = escape($_POST['allow_gavatar'] ?? '');
	$allow_mood = escape($_POST['allow_mood'] ?? '');
    $allow_about = escape($_POST['allow_about'] ?? '');
    $cupload = escape($_POST['cupload'] ?? '');
    $pupload = escape($_POST['pupload'] ?? '');
    $wupload = escape($_POST['wupload'] ?? '');
    $allow_vid = escape($_POST['allow_vid'] ?? '');
    $allow_audio = escape($_POST['allow_audio'] ?? '');
    $allow_zip = escape($_POST['allow_zip'] ?? '');
    $allow_ncolor = escape($_POST['allow_ncolor'] ?? '');
    $allow_ngrad = escape($_POST['allow_ngrad'] ?? '');
    $allow_nneon = escape($_POST['allow_nneon'] ?? '');
    $allow_nfont = escape($_POST['allow_nfont'] ?? '');
    $allow_color = escape($_POST['allow_color'] ?? '');
    $allow_grad = escape($_POST['allow_grad'] ?? '');
    $allow_neon = escape($_POST['allow_neon'] ?? '');
    $allow_font = escape($_POST['allow_font'] ?? '');
    $allow_main = escape($_POST['allow_main'] ?? '');
    $allow_private = escape($_POST['allow_private'] ?? '');
    $allow_quote = escape($_POST['allow_quote'] ?? '');
    $allow_pquote = escape($_POST['allow_pquote'] ?? '');
    $emo_plus = escape($_POST['emo_plus'] ?? '');
    $direct = escape($_POST['direct'] ?? '');
    $allow_scontent = escape($_POST['allow_scontent'] ?? '');
    $allow_history = escape($_POST['allow_history'] ?? '');
    $word_proof = escape($_POST['word_proof'] ?? '');
    $allow_vroom = escape($_POST['allow_vroom'] ?? '');
    $allow_room = escape($_POST['allow_room'] ?? '');
    $allow_theme = escape($_POST['allow_theme'] ?? '');
    $allow_report = escape($_POST['allow_report'] ?? '');
    $allow_rnews = escape($_POST['allow_rnews'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        allow_avatar = '$allow_avatar',
        allow_name = '$allow_name',
        allow_pmusic = '$allow_pmusic',
        allow_pstyle = '$allow_pstyle',
        allow_cover = '$allow_cover',
        allow_gcover = '$allow_gcover',
        allow_gavatar = '$allow_gavatar',
        allow_mood = '$allow_mood',
        allow_about = '$allow_about',
        allow_cupload = '$cupload',
        allow_pupload = '$pupload',
        allow_wupload = '$wupload',
        allow_video = '$allow_vid',
        allow_audio = '$allow_audio',
        allow_zip = '$allow_zip',
        allow_name_color = '$allow_ncolor',
        allow_name_grad = '$allow_ngrad',
        allow_name_neon = '$allow_nneon',
        allow_name_font = '$allow_nfont',
        allow_colors = '$allow_color',
        allow_grad = '$allow_grad',
        allow_neon = '$allow_neon',
        allow_font = '$allow_font',
        allow_main = '$allow_main',
        allow_private = '$allow_private',
        allow_quote = '$allow_quote',
        allow_pquote = '$allow_pquote',
        emo_plus = '$emo_plus',
        allow_direct = '$direct',
        allow_scontent = '$allow_scontent',
        allow_history = '$allow_history',
        word_proof = '$word_proof',
        allow_vroom = '$allow_vroom',
        allow_room = '$allow_room',
        allow_theme = '$allow_theme',
        allow_report = '$allow_report',
        allow_rnews = '$allow_rnews'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveEmail() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $mail_type = escape($_POST['mail_type'] ?? '');
    $site_email = escape($_POST['site_email'] ?? '');
    $email_from = escape($_POST['email_from'] ?? '');
    $smtp_host = escape($_POST['smtp_host'] ?? '');
    $smtp_user = escape($_POST['smtp_user'] ?? '');
    $smtp_pass = escape($_POST['smtp_pass'] ?? '');
    $smtp_port = escape($_POST['smtp_port'] ?? '');
    $smtp_type = escape($_POST['smtp_type'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        mail_type = '$mail_type',
        site_email = '$site_email',
        email_from = '$email_from',
        smtp_host = '$smtp_host',
        smtp_username = '$smtp_user',
        smtp_password = '$smtp_pass',
        smtp_port = '$smtp_port',
        smtp_type = '$smtp_type'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveBadge() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $use_badge = escape($_POST['use_badge'] ?? '');
    $bachat = escape($_POST['bachat'] ?? '');
    $bagift = escape($_POST['bagift'] ?? '');
    $balike = escape($_POST['balike'] ?? '');
    $bafriend = escape($_POST['bafriend'] ?? '');
    $baruby = escape($_POST['baruby'] ?? '');
    $bagold = escape($_POST['bagold'] ?? '');
    $babeat = escape($_POST['babeat'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_badge = '$use_badge',
        bachat = '$bachat',
        bagift = '$bagift',
        balike = '$balike',
        bfriend = '$bafriend',
        baruby = '$baruby',
        bagold = '$bagold',
        babeat = '$babeat'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveReg() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $reg = escape($_POST['reg'] ?? '');
    $max_reg = escape($_POST['max_reg'] ?? '');
    $activation = escape($_POST['activation'] ?? '');
    $max_name = escape($_POST['max_name'] ?? '');
    $min_age = escape($_POST['min_age'] ?? '');
    $coppa = escape($_POST['coppa'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        registration = '$reg',
        max_reg = '$max_reg',
        activation = '$activation',
        max_username = '$max_name',
        min_age = '$min_age',
        coppa = '$coppa'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveRact() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $reg_act = escape($_POST['reg_act'] ?? '');
    $reg_delay = escape($_POST['reg_delay'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        reg_act = '$reg_act',
        reg_delay = '$reg_delay'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveGuest() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $allow_guest = escape($_POST['allow_guest'] ?? '');
    $max_guest = escape($_POST['max_guest'] ?? '');
    $guest_form = escape($_POST['guest_form'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        allow_guest = '$allow_guest',
        max_greg = '$max_guest',
        guest_form = '$guest_form'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveBridge() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $use_bridge = escape($_POST['use_bridge'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_bridge = '$use_bridge'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveDisplay() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $def_theme = escape($_POST['def_theme'] ?? '');
    $left_mode = escape($_POST['left_mode'] ?? '');
    $log_mode = escape($_POST['log_mode'] ?? '');
    $login_page = escape($_POST['login_page'] ?? '');
    $use_gender = escape($_POST['use_gender'] ?? '');
    $use_flag = escape($_POST['use_flag'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        default_theme = '$def_theme',
        left_mode = '$left_mode',
        log_mode = '$log_mode',
        login_page = '$login_page',
        use_gender = '$use_gender',
        use_flag = '$use_flag'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveAi() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $openai_key = escape($_POST['openai_key'] ?? '');
    $img_mod = escape($_POST['img_mod'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        openai_key = '$openai_key',
        img_mod = '$img_mod'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveModules() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $use_like = escape($_POST['use_like'] ?? '');
    $use_lobby = escape($_POST['use_lobby'] ?? '');
    $use_wall = escape($_POST['use_wall'] ?? '');
    $use_geo = escape($_POST['use_geo'] ?? '');
    $use_cookie = escape($_POST['use_cookie'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_like = '$use_like',
        use_lobby = '$use_lobby',
        use_wall = '$use_wall',
        use_geo = '$use_geo',
        cookie_law = '$use_cookie'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveData() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $max_avatar = escape($_POST['max_avatar'] ?? '');
    $max_cover = escape($_POST['max_cover'] ?? '');
    $max_ricon = escape($_POST['max_ricon'] ?? '');
    $max_pphoto = escape($_POST['max_pphoto'] ?? '');
    $max_music = escape($_POST['max_music'] ?? '');
    $max_file = escape($_POST['max_file'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        max_avatar = '$max_avatar',
        max_cover = '$max_cover',
        max_ricon = '$max_ricon',
        max_pphoto = '$max_pphoto',
        max_music = '$max_music',
        file_weight = '$max_file'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveWallet() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $use_wallet = escape($_POST['use_wallet'] ?? '');
    $can_wallet = escape($_POST['can_wallet'] ?? '');
    $can_ruby = escape($_POST['can_ruby'] ?? '');
    $ruby_delay = escape($_POST['ruby_delay'] ?? '');
    $ruby_base = escape($_POST['ruby_base'] ?? '');
    $can_gold = escape($_POST['can_gold'] ?? '');
    $gold_delay = escape($_POST['gold_delay'] ?? '');
    $gold_base = escape($_POST['gold_base'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_wallet = '$use_wallet',
        can_swallet = '$can_wallet',
        can_ruby = '$can_ruby',
        ruby_delay = '$ruby_delay',
        ruby_base = '$ruby_base',
        can_gold = '$can_gold',
        gold_delay = '$gold_delay',
        gold_base = '$gold_base'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveChat() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $max_main = escape($_POST['max_main'] ?? '');
    $max_priv = escape($_POST['max_priv'] ?? '');
    $max_emo = escape($_POST['max_emo'] ?? '');
    $offcount = escape($_POST['offcount'] ?? '');
    $chat_speed = escape($_POST['chat_speed'] ?? '');
    $max_room = escape($_POST['max_room'] ?? '');
    $sub_font = escape($_POST['sub_font'] ?? '');
    $join_log = (int)($_POST['join_log'] ?? 0);
    $name_log = (int)($_POST['name_log'] ?? 0);
    $action_log = (int)($_POST['action_log'] ?? 0);
    $use_logs = '';
    if ($join_log) { $use_logs .= '1'; }
    if ($name_log) { $use_logs .= '2'; }
    if ($action_log) { $use_logs .= '3'; }
    $mysqli->query("UPDATE boom_setting SET 
        max_main = '$max_main',
        max_private = '$max_priv',
        max_emo = '$max_emo',
        max_offcount = '$offcount',
        speed = '$chat_speed',
        max_room = '$max_room',
        sub_font = '$sub_font',
        use_logs = '$use_logs'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveCache() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $redis_status = escape($_POST['redis_status'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        redis_status = '$redis_status'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function delCache() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    redisFlushAll();
    echo batch(batchSuccess('saved'));
    die();
}

function saveRperm() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $can_rlogs = escape($_POST['can_rlogs'] ?? '');
    $can_rclear = escape($_POST['can_rclear'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        can_rlogs = '$can_rlogs',
        can_rclear = '$can_rclear'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveGift() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $sva_gift = escape($_POST['sva_gift'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_gift = '$sva_gift'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveMain() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $index_path = escape($_POST['index_path'] ?? '');
    $title = escape($_POST['title'] ?? '');
    $description = escape($_POST['description'] ?? '');
    $keyword = escape($_POST['keyword'] ?? '');
    $timezone = escape($_POST['timezone'] ?? '');
    $theme = escape($_POST['theme'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        domain = '$index_path',
        title = '$title',
        site_description = '$description',
        site_keyword = '$keyword',
        timezone = '$timezone',
        language = '$theme'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveApp() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $use_app = escape($_POST['use_app'] ?? '');
    $app_name = escape($_POST['app_name'] ?? '');
    $app_color = escape($_POST['app_color'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_app = '$use_app',
        app_name = '$app_name',
        app_color = '$app_color'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveMaint() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $maintenance = escape($_POST['maintenance'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        maint_mode = '$maintenance'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveStaffPerm() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $can_mute = escape($_POST['can_mute'] ?? '');
    $can_warn = escape($_POST['can_warn'] ?? '');
    $can_kick = escape($_POST['can_kick'] ?? '');
    $can_ghost = escape($_POST['can_ghost'] ?? '');
    $can_ban = escape($_POST['can_ban'] ?? '');
    $can_del = escape($_POST['can_del'] ?? '');
    $can_mrank = escape($_POST['can_mrank'] ?? '');
    $can_raction = escape($_POST['can_raction'] ?? '');
    $can_mavat = escape($_POST['can_mavat'] ?? '');
    $can_mcover = escape($_POST['can_mcover'] ?? '');
    $can_mpmusic = escape($_POST['can_mpmusic'] ?? '');
    $can_mphoto = escape($_POST['can_mphoto'] ?? '');
    $can_mmood = escape($_POST['can_mmood'] ?? '');
    $can_mabout = escape($_POST['can_mabout'] ?? '');
    $can_mcolor = escape($_POST['can_mcolor'] ?? '');
    $can_mname = escape($_POST['can_mname'] ?? '');
    $can_memail = escape($_POST['can_memail'] ?? '');
    $can_mpass = escape($_POST['can_mpass'] ?? '');
    $can_mvpn = escape($_POST['can_mvpn'] ?? '');
    $can_mblock = escape($_POST['can_mblock'] ?? '');
    $can_mauth = escape($_POST['can_mauth'] ?? '');
    $can_mverify = escape($_POST['can_mverify'] ?? '');
    $can_mnote = escape($_POST['can_mnote'] ?? '');
    $can_vghost = escape($_POST['can_vghost'] ?? '');
    $can_mvip = escape($_POST['can_mvip'] ?? '');
    $can_vemail = escape($_POST['can_vemail'] ?? '');
    $can_vname = escape($_POST['can_vname'] ?? '');
    $can_vhistory = escape($_POST['can_vhistory'] ?? '');
    $can_vwallet = escape($_POST['can_vwallet'] ?? '');
    $can_vother = escape($_POST['can_vother'] ?? '');
    $can_news = escape($_POST['can_news'] ?? '');
    $can_mcontact = escape($_POST['can_mcontact'] ?? '');
    $can_mip = escape($_POST['can_mip'] ?? '');
    $can_mplay = escape($_POST['can_mplay'] ?? '');
    $can_mlogs = escape($_POST['can_mlogs'] ?? '');
    $can_mroom = escape($_POST['can_mroom'] ?? '');
    $can_mfilter = escape($_POST['can_mfilter'] ?? '');
    $can_maddons = escape($_POST['can_maddons'] ?? '');
    $can_mdj = escape($_POST['can_mdj'] ?? '');
    $can_cuser = escape($_POST['can_cuser'] ?? '');
    $can_minv = escape($_POST['can_minv'] ?? '');
    $can_mcontent = escape($_POST['can_mcontent'] ?? '');
    $can_topic = escape($_POST['can_topic'] ?? '');
    $can_mclear = escape($_POST['can_mclear'] ?? '');
    $can_rpass = escape($_POST['can_rpass'] ?? '');
    $can_bpriv = escape($_POST['can_bpriv'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        can_mute = '$can_mute',
        can_warn = '$can_warn',
        can_kick = '$can_kick',
        can_ghost = '$can_ghost',
        can_ban = '$can_ban',
        can_delete = '$can_del',
        can_rank = '$can_mrank',
        can_raction = '$can_raction',
        can_modavat = '$can_mavat',
        can_modcover = '$can_mcover',
        can_pmusic = '$can_mpmusic',
        can_photo = '$can_mphoto',
        can_modmood = '$can_mmood',
        can_modabout = '$can_mabout',
        can_modcolor = '$can_mcolor',
        can_modname = '$can_mname',
        can_modemail = '$can_memail',
        can_modpass = '$can_mpass',
        can_modvpn = '$can_mvpn',
        can_modblock = '$can_mblock',
        can_auth = '$can_mauth',
        can_verify = '$can_mverify',
        can_note = '$can_mnote',
        can_vghost = '$can_vghost',
        can_vip = '$can_mvip',
        can_vemail = '$can_vemail',
        can_vname = '$can_vname',
        can_vhistory = '$can_vhistory',
        can_vwallet = '$can_vwallet',
        can_vother = '$can_vother',
        can_news = '$can_news',
        can_mcontact = '$can_mcontact',
        can_mip = '$can_mip',
        can_mplay = '$can_mplay',
        can_mlogs = '$can_mlogs',
        can_mroom = '$can_mroom',
        can_mfilter = '$can_mfilter',
        can_maddons = '$can_maddons',
        can_dj = '$can_mdj',
        can_cuser = '$can_cuser',
        can_inv = '$can_minv',
        can_content = '$can_mcontent',
        can_topic = '$can_topic',
        can_clear = '$can_mclear',
        can_rpass = '$can_rpass',
        can_bpriv = '$can_bpriv'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveCall() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $use_call = escape($_POST['use_call'] ?? '');
    $call_method = escape($_POST['call_method'] ?? '');
    $call_cost = escape($_POST['call_cost'] ?? '');
    $can_vcall = escape($_POST['can_vcall'] ?? '');
    $can_acall = escape($_POST['can_acall'] ?? '');
    $call_max = escape($_POST['call_max'] ?? '');
    $can_agcall = escape($_POST['can_agcall'] ?? '');
    $can_vgcall = escape($_POST['can_vgcall'] ?? '');
    $can_gcall = escape($_POST['can_gcall'] ?? '');
    $can_mgcall = escape($_POST['can_mgcall'] ?? '');
    $max_gcall = escape($_POST['max_gcall'] ?? '');
    $call_appid = escape($_POST['call_appid'] ?? '');
    $call_secret = escape($_POST['call_secret'] ?? '');
    $live_url = escape($_POST['live_url'] ?? '');
    $live_appid = escape($_POST['live_appid'] ?? '');
    $live_secret = escape($_POST['live_secret'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        use_call = '$use_call',
        call_method = '$call_method',
        call_cost = '$call_cost',
        can_vcall = '$can_vcall',
        can_acall = '$can_acall',
        call_max = '$call_max',
        can_agcall = '$can_agcall',
        can_vgcall = '$can_vgcall',
        can_gcall = '$can_gcall',
        can_mgcall = '$can_mgcall',
        max_gcall = '$max_gcall',
        call_appid = '$call_appid',
        call_secret = '$call_secret',
        live_url = '$live_url',
        live_appid = '$live_appid',
        live_secret = '$live_secret'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveDelay() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $act_delay = escape($_POST['act_delay'] ?? '');
    $chat_delete = escape($_POST['chat_delete'] ?? '');
    $private_delete = escape($_POST['private_delete'] ?? '');
    $wall_delete = escape($_POST['wall_delete'] ?? '');
    $memb_delete = escape($_POST['memb_delete'] ?? '');
    $room_delete = escape($_POST['room_delete'] ?? '');
    $ign_delete = escape($_POST['ign_delete'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        act_delay = '$act_delay',
        chat_delete = '$chat_delete',
        private_delete = '$private_delete',
        wall_delete = '$wall_delete',
        member_delete = '$memb_delete',
        room_delete = '$room_delete',
        ignore_delete = '$ign_delete'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function savePlayer() {
    global $mysqli, $data, $setting;
    if (!canManagePlayer()) { die(); }
    $default_player = escape($_POST['default_player'] ?? '');
    $mysqli->query("UPDATE boom_setting SET 
        player_id = '$default_player'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function saveModcat() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $mod_cat = [];
    if (!(int)($_POST['mod_sex'] ?? 1)) { $mod_cat[] = 'sexual'; }
    if (!(int)($_POST['mod_hate'] ?? 1)) { $mod_cat[] = 'hate'; }
    if (!(int)($_POST['mod_harass'] ?? 1)) { $mod_cat[] = 'harassment'; }
    if (!(int)($_POST['mod_illicit'] ?? 1)) { $mod_cat[] = 'illicit'; }
    if (!(int)($_POST['mod_violence'] ?? 1)) { $mod_cat[] = 'violence'; }
    $mod_cat_str = escape(implode(',', $mod_cat));
    $mysqli->query("UPDATE boom_setting SET 
        mod_cat = '$mod_cat_str'
        WHERE id = 1");
    boomSaveSettings();
    reloadSettings(true);
    echo batch(batchSuccess('saved'));
    die();
}

function testMail() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    $email = escape($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo batch(batchError('invalid_email'));
        die();
    }
    $subject = 'Test Mail';
    $content = 'This is a test mail from your chat system.';
    if (boomMail($email, $subject, $content)) {
        echo batch(batchSuccess('action_complete'));
    } else {
        echo batch(batchError('error'));
    }
    die();
}

function acaCheck() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) { die(); }
    echo getUpdateList();
    die();
}

if (isset($_POST['sva_security'])) {
    saveSecurity();
    die();
}
if (isset($_POST['sva_level'])) {
    saveLevel();
    die();
}
if (isset($_POST['sva_photo'])) {
    savePhoto();
    die();
}
if (isset($_POST['save_page'])) {
    savePage();
    die();
}
if (isset($_POST['sva_user_perm'])) {
    saveUserPerm();
    die();
}
if (isset($_POST['sva_email'])) {
    saveEmail();
    die();
}
if (isset($_POST['sva_badge'])) {
    saveBadge();
    die();
}
if (isset($_POST['sva_reg'])) {
    saveReg();
    die();
}
if (isset($_POST['sva_ract'])) {
    saveRact();
    die();
}
if (isset($_POST['sva_guest'])) {
    saveGuest();
    die();
}
if (isset($_POST['sva_bridge'])) {
    saveBridge();
    die();
}
if (isset($_POST['sva_display'])) {
    saveDisplay();
    die();
}
if (isset($_POST['sva_ai'])) {
    saveAi();
    die();
}
if (isset($_POST['sva_modules'])) {
    saveModules();
    die();
}
if (isset($_POST['sva_data'])) {
    saveData();
    die();
}
if (isset($_POST['sva_wallet'])) {
    saveWallet();
    die();
}
if (isset($_POST['sva_chat'])) {
    saveChat();
    die();
}
if (isset($_POST['sva_cache'])) {
    saveCache();
    die();
}
if (isset($_POST['del_cache'])) {
    delCache();
    die();
}
if (isset($_POST['sva_rperm'])) {
    saveRperm();
    die();
}
if (isset($_POST['sva_gift'])) {
    saveGift();
    die();
}
if (isset($_POST['sva_main'])) {
    saveMain();
    die();
}
if (isset($_POST['sva_app'])) {
    saveApp();
    die();
}
if (isset($_POST['sva_maint'])) {
    saveMaint();
    die();
}
if (isset($_POST['sva_staff_perm'])) {
    saveStaffPerm();
    die();
}
if (isset($_POST['sva_call'])) {
    saveCall();
    die();
}
if (isset($_POST['sva_delay'])) {
    saveDelay();
    die();
}
if (isset($_POST['sva_player'])) {
    savePlayer();
    die();
}
if (isset($_POST['sva_modcat'])) {
    saveModcat();
    die();
}
if (isset($_POST['test_mail'])) {
    testMail();
    die();
}
if (isset($_POST['aca_check'])) {
    acaCheck();
    die();
}
die();
