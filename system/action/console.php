<?php
require(__DIR__ . '/../config_session.php');

function executeConsole() {
    global $mysqli, $data, $setting;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    if (!setPost('console')) {
        die();
    }
    $command = escape($_POST['console']);
    $parts = explode(' ', $command);
    $action = $parts[0] ?? '';
    if ($action == 'report' && isset($parts[1])) {
        $target = escape($parts[1], true);
        $user = userDetails($target);
        if (empty($user)) {
            echo boomError('error');
            die();
        }
        $mysqli->query("DELETE FROM boom_report WHERE report_user1 = '$target' OR report_user2 = '$target'");
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearprivate') {
        $mysqli->query("DELETE FROM boom_private");
        $mysqli->query("DELETE FROM boom_conversation");
        boomConsole('clear_private', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearnotification') {
        $mysqli->query("DELETE FROM boom_notification");
        boomConsole('clear_notification', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearchat') {
        $mysqli->query("TRUNCATE boom_chat");
        boomConsole('clear_chat', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearreport') {
        $mysqli->query("DELETE FROM boom_report");
        boomConsole('clear_report', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearmail') {
        $mysqli->query("DELETE FROM boom_mail");
        boomConsole('clear_mail', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearban') {
        $mysqli->query("DELETE FROM boom_banned");
        $mysqli->query("UPDATE boom_users SET user_banned = 0, ban_msg = ''");
        boomConsole('clear_ban', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearmute') {
        $mysqli->query("UPDATE boom_users SET user_mute = 0, user_rmute = 0, user_mmute = 0, user_pmute = 0");
        $mysqli->query("DELETE FROM boom_room_action WHERE action_type = 'mute'");
        boomConsole('clear_mute', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearmainmute') {
        $mysqli->query("UPDATE boom_users SET user_mmute = 0");
        boomConsole('clear_main_mute', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearkick') {
        $mysqli->query("UPDATE boom_users SET user_kick = 0, kick_msg = ''");
        $mysqli->query("DELETE FROM boom_room_action WHERE action_type = 'kick'");
        boomConsole('clear_kick', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearghost') {
        $mysqli->query("UPDATE boom_users SET user_ghost = 0 WHERE user_ghost > 0");
        boomConsole('clear_ghost', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearwall') {
        $mysqli->query("DELETE FROM boom_post");
        $mysqli->query("DELETE FROM boom_post_reply");
        $mysqli->query("DELETE FROM boom_post_like");
        $mysqli->query("DELETE FROM boom_notification WHERE notify_source = 'post'");
        boomConsole('clear_wall', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearnews') {
        $mysqli->query("DELETE FROM boom_news");
        $mysqli->query("DELETE FROM boom_news_reply");
        $mysqli->query("DELETE FROM boom_news_like");
        $mysqli->query("UPDATE boom_users SET user_news = '" . time() . "'");
        updateAllNotify();
        boomConsole('clear_news', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearconsole') {
        $mysqli->query("TRUNCATE boom_console");
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/resetgeo') {
        $mysqli->query("UPDATE boom_users SET country = '' WHERE user_bot = 0");
        $mysqli->query("UPDATE boom_users SET country = 'ZZ' WHERE user_bot > 0");
        boomConsole('reset_geo', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/resetcover') {
        $mysqli->query("UPDATE boom_users SET user_cover = ''");
        $files = glob(__DIR__ . '/../../upload/cover/*');
        if ($files) {
            foreach ($files as $file) {
                if (is_file($file) && basename($file) != 'index.html') {
                    unlink($file);
                }
            }
        }
        boomConsole('reset_cover', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/resetsystembot') {
        $bot = userDetails($setting['system_id'] ?? 0);
        if (!empty($bot) && !empty($bot['user_id'])) {
            $id = $bot['user_id'];
            $mysqli->query("UPDATE boom_users SET user_name = 'System', user_rank = '" . botRank() . "', user_tumb = 'default_system.png', user_bot = '1' WHERE user_id = '$id'");
            $mysqli->query("INSERT INTO boom_users_data (uid) VALUES ('$id') ON DUPLICATE KEY UPDATE uid = uid");
        } else {
            $mysqli->query("INSERT INTO boom_users (user_name, user_ip, user_join, user_password, user_rank, user_tumb, user_bot) VALUES ('System', '0.0.0.0', '" . time() . "', '" . randomPass() . "', '" . botRank() . "', 'default_system.png', '1')");
            $last_id = $mysqli->insert_id;
            $mysqli->query("UPDATE boom_setting SET system_id = '" . $last_id . "'");
            $mysqli->query("INSERT INTO boom_users_data (uid) VALUES ('$last_id')");
        }
        boomConsole('reset_system_bot', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/setinvisible') {
        $mysqli->query("UPDATE boom_users SET user_status = 99 WHERE user_id = '{$data['user_id']}'");
        redisUpdateUser($data['user_id']);
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/setvisible') {
        $mysqli->query("UPDATE boom_users SET user_status = 1 WHERE user_id = '{$data['user_id']}'");
        redisUpdateUser($data['user_id']);
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/makevisible' && isset($parts[1])) {
        $u = escape($parts[1], true);
        $user = userDetails($u);
        if (!empty($user)) {
            $mysqli->query("UPDATE boom_users SET user_status = 1 WHERE user_id = '{$user['user_id']}'");
            redisUpdateUser($user['user_id']);
            boomConsole('make_visible', array('target' => $user['user_id']));
            echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        } else {
            echo boomError('error');
        }
        die();
    }
    if ($action == '/fixmain') {
        $check = $mysqli->query("SELECT * FROM boom_rooms WHERE room_id = 1");
        if ($check->num_rows < 1) {
            $mysqli->query("INSERT INTO boom_rooms (room_id, room_name, access, room_system, room_action, room_creator) VALUES (1, 'Main', 0, 1, '" . time() . "', '{$data['user_id']}')");
        } else {
            $mysqli->query("UPDATE boom_rooms SET room_name = 'Main', room_password = '', room_private = 0 WHERE room_id = 1");
        }
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/resetchat') {
        $mysqli->query("TRUNCATE boom_chat");
        $mysqli->query("DELETE FROM boom_private");
        $mysqli->query("UPDATE boom_setting SET max_main = '500', max_private = '100', max_wall = '500', max_news = '500', chat_sleep = '3', caction = caction + 1");
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/resetclean') {
        $mysqli->query("TRUNCATE boom_chat");
        $mysqli->query("DELETE FROM boom_notification WHERE notify_date < '" . (time() - 604800) . "'");
        $mysqli->query("DELETE FROM boom_room_action WHERE action_time < '" . (time() - 604800) . "'");
        boomConsole('reset_clean', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/resetsystem') {
        $mysqli->query("TRUNCATE boom_chat");
        $mysqli->query("DELETE FROM boom_private");
        $mysqli->query("DELETE FROM boom_notification");
        $mysqli->query("DELETE FROM boom_post");
        $mysqli->query("DELETE FROM boom_post_reply");
        $mysqli->query("DELETE FROM boom_post_like");
        $mysqli->query("UPDATE boom_setting SET registration = '1', allow_guest = '0', use_badge = '0', use_gift = '0', use_wallet = '0', use_rate = '0', maint_mode = '0'");
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/banip' && isset($parts[1])) {
        $ip = escape($parts[1]);
        if (filter_var($ip, FILTER_VALIDATE_IP) === false && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            echo boomError('error');
            die();
        }
        $check = $mysqli->query("SELECT * FROM boom_banned WHERE ip = '$ip'");
        if ($check->num_rows < 1) {
            $mysqli->query("INSERT INTO boom_banned (ip, ban_date, ban_reason) VALUES ('$ip', '" . time() . "', 'Banned by admin')");
            boomConsole('ban_ip', array('target' => $data['user_id'], 'custom' => $ip));
            echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        } else {
            echo boomError('already_action');
        }
        die();
    }
    if ($action == '/resetterms') {
        require BOOM_PATH . '/system/template/data_template.php';
        $mysqli->query("UPDATE boom_page SET page_content = '" . escape($term_content) . "' WHERE page_name = 'terms_of_use'");
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/resetfail') {
        $mysqli->query("DELETE FROM boom_fail");
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/resetprivacy') {
        require BOOM_PATH . '/system/template/data_template.php';
        $mysqli->query("UPDATE boom_page SET page_content = '" . escape($privacy_content) . "' WHERE page_name = 'privacy_policy'");
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/resetemailfilter') {
        $mysqli->query("UPDATE boom_setting SET email_filter = '0', email_block = ''");
        $mysqli->query("DELETE FROM boom_filter WHERE word_type = 'email'");
        $mysqli->query("INSERT INTO boom_filter (word, word_type) VALUES ('aol','email'),('att','email'),('comcast','email'),('facebook','email'),('gmail','email'),('gmx','email'),('googlemail','email'),('google','email'),('hotmail','email'),('mac','email'),('me','email'),('mail','email'),('msn','email'),('live','email'),('sbcglobal','email'),('verizon','email'),('yahoo','email'),('email','email'),('fastmail','email'),('games','email'),('hush','email'),('hushmail','email'),('icloud','email'),('iname','email'),('inbox','email'),('lavabit','email'),('love','email'),('outlook','email'),('pobox','email'),('protonmail','email'),('rocketmail','email'),('safe-mail','email'),('wow','email'),('ygm','email'),('ymail','email'),('yandex','email'),('zoho','email'),('bellsouth','email'),('charter','email'),('cox','email'),('earthlink','email'),('juno','email'),('btinternet','email'),('virginmedia','email'),('blueyonder','email'),('freeserve','email'),('ntlworld','email'),('o2','email'),('orange','email'),('sky','email'),('talktalk','email'),('tiscali','email'),('virgin','email'),('wanadoo','email'),('bt','email'),('sina','email'),('qq','email'),('naver','email'),('hanmail','email'),('daum','email'),('nate','email'),('laposte','email'),('gmx','email'),('sfr','email'),('neuf','email'),('free','email'),('online','email'),('t-online','email'),('web','email'),('libero','email'),('virgilio','email'),('alice','email'),('tin','email'),('poste','email'),('teletu','email'),('mail','email'),('rambler','email'),('ya','email'),('list','email'),('skynet','email'),('voo','email'),('tvcablenet','email'),('telenet','email'),('fibertel','email'),('speedy','email'),('arnet','email'),('prodigy.mx','email'),('uol','email'),('bol','email'),('terra','email'),('ig','email'),('itelefonica','email'),('r7','email'),('zipmail','email'),('globo','email'),('globomail','email'),('oi','email')");
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/stylereset') {
        $u = isset($parts[1]) ? escape($parts[1], true) : '';
        if (!empty($u)) {
            $user = userDetails($u);
            if (!empty($user)) {
                $mysqli->query("UPDATE boom_users SET user_pstyle = '' WHERE user_id = '{$user['user_id']}'");
                if(!empty($user['user_pstyle']) && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($user['user_id'], ['feature.profile-color','feature.profile-shadow','feature.profile-icons-color']); }
                redisUpdateUser($user['user_id']);
                boomConsole('style_reset', array('target' => $user['user_id']));
            } else {
                echo boomError('error');
                die();
            }
        } else {
            $mysqli->query("UPDATE boom_users SET user_pstyle = '' WHERE user_id = '{$data['user_id']}'");
            if(!empty($data['user_pstyle']) && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], ['feature.profile-color','feature.profile-shadow','feature.profile-icons-color']); }
            redisUpdateUser($data['user_id']);
        }
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/fontreset') {
        $u = isset($parts[1]) ? escape($parts[1], true) : '';
        if (!empty($u)) {
            $user = userDetails($u);
            if (!empty($user)) {
                $mysqli->query("UPDATE boom_users SET user_font = '' WHERE user_id = '{$user['user_id']}'");
                if(!empty($user['user_font']) && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($user['user_id'], ['feature.name-font']); }
                redisUpdateUser($user['user_id']);
                boomConsole('font_reset', array('target' => $user['user_id']));
            } else {
                echo boomError('error');
                die();
            }
        } else {
            $mysqli->query("UPDATE boom_users SET user_font = '' WHERE user_id = '{$data['user_id']}'");
            if(!empty($data['user_font']) && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], ['feature.name-font']); }
            redisUpdateUser($data['user_id']);
        }
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/moodreset') {
        $u = isset($parts[1]) ? escape($parts[1], true) : '';
        if (!empty($u)) {
            $user = userDetails($u);
            if (!empty($user)) {
                $mysqli->query("UPDATE boom_users SET user_mood = '' WHERE user_id = '{$user['user_id']}'");
                if(!empty($user['user_mood']) && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($user['user_id'], ['feature.status-text']); }
                redisUpdateUser($user['user_id']);
                boomConsole('mood_reset', array('target' => $user['user_id']));
            } else {
                echo boomError('error');
                die();
            }
        } else {
            $mysqli->query("UPDATE boom_users SET user_mood = '' WHERE user_id = '{$data['user_id']}'");
            if(!empty($data['user_mood']) && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], ['feature.status-text']); }
            redisUpdateUser($data['user_id']);
        }
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/themereset') {
        $u = isset($parts[1]) ? escape($parts[1], true) : '';
        if (!empty($u)) {
            $user = userDetails($u);
            if (!empty($user)) {
                $mysqli->query("UPDATE boom_users SET user_theme = 'system' WHERE user_id = '{$user['user_id']}'");
                if((string)$user['user_theme'] !== 'system' && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($user['user_id'], ['feature.theme']); }
                redisUpdateUser($user['user_id']);
                boomConsole('theme_reset', array('target' => $user['user_id']));
            } else {
                echo boomError('error');
                die();
            }
        } else {
            $mysqli->query("UPDATE boom_users SET user_theme = 'system' WHERE user_id = '{$data['user_id']}'");
            if((string)$data['user_theme'] !== 'system' && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($data['user_id'], ['feature.theme']); }
            redisUpdateUser($data['user_id']);
        }
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/clearcache') {
        boomCacheUpdate();
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/fixdata') {
        $mysqli->query("UPDATE boom_users SET user_rank = 0 WHERE user_rank IS NULL");
        $mysqli->query("UPDATE boom_users SET user_status = 1 WHERE user_status IS NULL OR user_status = 0");
        $mysqli->query("UPDATE boom_users SET user_verify = 0 WHERE user_verify IS NULL");
        $mysqli->query("UPDATE boom_users SET user_language = '{$setting['language']}' WHERE user_language = '' OR user_language IS NULL");
        $mysqli->query("UPDATE boom_users SET user_bot = 0 WHERE user_bot IS NULL");
        $check = $mysqli->query("SELECT * FROM boom_rooms WHERE room_id = 1");
        if ($check->num_rows < 1) {
            $mysqli->query("INSERT INTO boom_rooms (room_id, room_name, access, room_system, room_action, room_creator) VALUES (1, 'Main', 0, 1, '" . time() . "', '{$data['user_id']}')");
        }
        $bot = userDetails($setting['system_id'] ?? 0);
        if (!empty($bot) && !empty($bot['user_id'])) {
            $id = $bot['user_id'];
            $mysqli->query("UPDATE boom_users SET user_name = 'System', user_rank = '" . botRank() . "', user_tumb = 'default_system.png', user_bot = '1' WHERE user_id = '$id'");
            $mysqli->query("INSERT INTO boom_users_data (uid) VALUES ('$id') ON DUPLICATE KEY UPDATE uid = uid");
        } else {
            $mysqli->query("INSERT INTO boom_users (user_name, user_ip, user_join, user_password, user_rank, user_tumb, user_bot) VALUES ('System', '0.0.0.0', '" . time() . "', '" . randomPass() . "', '" . botRank() . "', 'default_system.png', '1')");
            $last_id = $mysqli->insert_id;
            $mysqli->query("UPDATE boom_setting SET system_id = '" . $last_id . "'");
            $mysqli->query("INSERT INTO boom_users_data (uid) VALUES ('$last_id')");
        }
        $mysqli->query("DELETE FROM boom_session WHERE session_time < '" . (time() - 86400) . "'");
        redisFlushAll();
        reloadSettings();
        boomConsole('fix_data', array('target' => $data['user_id']));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    if ($action == '/removelanguage' && isset($parts[1])) {
        $langName = escape($parts[1]);
        $langPath = BOOM_PATH . '/system/language/' . $langName;
        if (!is_dir($langPath) || $langName == 'English' || !file_exists($langPath . '/language.php')) {
            echo boomError('error');
            die();
        }
        $dir = new RecursiveDirectoryIterator($langPath, RecursiveDirectoryIterator::SKIP_DOTS);
        $files = new RecursiveIteratorIterator($dir, RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getRealPath()) : unlink($file->getRealPath());
        }
        rmdir($langPath);
        if ($setting['language'] == $langName) {
            $mysqli->query("UPDATE boom_setting SET language = 'English'");
        }
        $mysqli->query("UPDATE boom_users SET user_language = '{$setting['language']}' WHERE user_language = '$langName'");
        boomConsole('remove_language', array('target' => $data['user_id'], 'custom' => $langName));
        echo batch(batchSuccess('action_complete'), ['etype' => 'reset', 'eitem' => 'console_content']);
        die();
    }
    echo boomError('error');
    die();
}

if (isset($_POST['acs_console'])) {
    echo executeConsole();
    die();
}
die();
