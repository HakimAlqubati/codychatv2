<?php
if(!defined('BOOM')){ die(); }
require_once __DIR__ . '/lib.php';

// CodyChat calls install.php before its own duplicate-addon check. Return a
// harmless descriptor on duplicate attempts so no source file is touched.
$drExistingAddon = $mysqli->query("SELECT addons FROM boom_addons WHERE addons = 'daily_rewards' LIMIT 1");
if($drExistingAddon && $drExistingAddon->num_rows > 0){
    $ad = array('name' => 'daily_rewards', 'sql' => '');
    return;
}

function drAtomicCoreWrite($path, $contents){
    clearstatcache(true, $path);
    $mode = @fileperms($path);
    $owner = @fileowner($path);
    $group = @filegroup($path);
    if($mode === false || $owner === false){ return false; }
    $tmp = $path . '.drtmp';
    if(file_put_contents($tmp, $contents, LOCK_EX) === false){ @unlink($tmp); return false; }
    if(!@chmod($tmp, $mode & 0777)){ @unlink($tmp); return false; }
    clearstatcache(true, $tmp);
    if(@fileowner($tmp) !== $owner && (!function_exists('chown') || !@chown($tmp, $owner))){ @unlink($tmp); return false; }
    if($group !== false && @filegroup($tmp) !== $group && (!function_exists('chgrp') || !@chgrp($tmp, $group))){ @unlink($tmp); return false; }
    clearstatcache(true, $tmp);
    if(@fileowner($tmp) !== $owner || ($group !== false && @filegroup($tmp) !== $group) || !@rename($tmp, $path)){ @unlink($tmp); return false; }
    return true;
}

function drInstallCoreHooks(){
    $root = dirname(__DIR__, 3);
    $patches = array(
        array(
            'file' => 'system/action/action_member.php',
            'anchor' => "    boomConsole('share_gold', [\n        'from'   => \$data['user_id'],\n        'to'     => \$target,\n        'amount' => \$amount\n    ]);",
            'marker' => 'DR_HOOK_SHARE_GOLD',
            'insert' => "\n    /* DR_HOOK_SHARE_GOLD */\n    if (is_file(BOOM_PATH . '/addons/daily_rewards/system/hook.php')) {\n        require_once BOOM_PATH . '/addons/daily_rewards/system/hook.php';\n        if (function_exists('dailyRewardsTrack')) { dailyRewardsTrack('gold_sent', (int)\$amount, (int)\$mysqli->insert_id); }\n    }\n    /* END_DR_HOOK_SHARE_GOLD */",
        ),
        array(
            'file' => 'system/action/action_gift.php',
            'anchor' => "    giftRecord(\$target_user, \$gift_data);",
            'marker' => 'DR_HOOK_GIFT_SENT',
            'insert' => "\n    /* DR_HOOK_GIFT_SENT */\n    if (is_file(BOOM_PATH . '/addons/daily_rewards/system/hook.php')) {\n        require_once BOOM_PATH . '/addons/daily_rewards/system/hook.php';\n        if (function_exists('dailyRewardsTrack')) { dailyRewardsTrack('gift_sent', 1, (int)\$gift_data['id']); }\n    }\n    /* END_DR_HOOK_GIFT_SENT */",
        ),
        array(
            'file' => 'system/action/action_news.php',
            'anchor' => <<<'ANCHOR'
	$mysqli->query("INSERT INTO boom_news_reply (parent_id, reply_user, reply_content, reply_date) VALUES ('$id', '{$data['user_id']}', '$content', '" . time() . "')");
	$last_id = $mysqli->insert_id;
ANCHOR,
            'marker' => 'DR_HOOK_NEWS_COMMENT',
            'insert' => "\n\t/* DR_HOOK_NEWS_COMMENT */\n\tif ((int)\$last_id > 0 && is_file(BOOM_PATH . '/addons/daily_rewards/system/hook.php')) {\n\t\trequire_once BOOM_PATH . '/addons/daily_rewards/system/hook.php';\n\t\tif (function_exists('dailyRewardsTrack')) { dailyRewardsTrack('news_comment', 1, (int)\$last_id); }\n\t}\n\t/* END_DR_HOOK_NEWS_COMMENT */",
        ),
        array(
            'file' => 'system/action/action_news.php',
            'anchor' => <<<'ANCHOR'
		$mysqli->query("INSERT INTO boom_news_like (like_post, uid, like_type, like_date) VALUES ('$id', '{$data['user_id']}', '$type', '" . time() . "')");
ANCHOR,
            'marker' => 'DR_HOOK_NEWS_LIKE',
            'insert' => "\n\t\t/* DR_HOOK_NEWS_LIKE */\n\t\tif (is_file(BOOM_PATH . '/addons/daily_rewards/system/hook.php')) {\n\t\t\trequire_once BOOM_PATH . '/addons/daily_rewards/system/hook.php';\n\t\t\tif (function_exists('dailyRewardsTrack')) { dailyRewardsTrack('news_like', 1, (int)\$id); }\n\t\t}\n\t\t/* END_DR_HOOK_NEWS_LIKE */",
        ),
    );

    // Multiple hooks may target one core file. Build one combined edit per file
    // so a later hook cannot overwrite an earlier hook from the same original.
    $groups = array();
    foreach($patches as $patch){
        $path = $root . '/' . $patch['file'];
        if(!isset($groups[$path])){
            if(!is_file($path) || !is_writable($path)){
                return 'تعذر ربط النواة: الملف غير موجود أو غير قابل للكتابة: ' . $patch['file'];
            }
            $raw = file_get_contents($path);
            if($raw === false){ return 'تعذر قراءة الملف: ' . $patch['file']; }
            $groups[$path] = array(
                'path' => $path,
                'file' => $patch['file'],
                'raw' => $raw,
                'normalized' => str_replace("\r\n", "\n", $raw),
                'newline' => (strpos($raw, "\r\n") !== false ? "\r\n" : "\n"),
            );
        }
        $groups[$path]['patches'][] = $patch;
    }

    $prepared = array();
    foreach($groups as $group){
        $content = $group['normalized'];
        foreach($group['patches'] as $patch){
            $startMarker = '/* ' . $patch['marker'] . ' */';
            $endMarker = '/* END_' . $patch['marker'] . ' */';
            $startCount = substr_count($content, $startMarker);
            $endCount = substr_count($content, $endMarker);
            if($startCount > 0 || $endCount > 0){
                if($startCount !== 1 || $endCount !== 1 || strpos($content, $startMarker) > strpos($content, $endMarker)){
                    return 'وجد ربط سابق غير مكتمل في ' . $patch['file'] . '؛ أوقف التثبيت لحماية ملفات الشات.';
                }
                continue;
            }
            if(substr_count($content, $patch['anchor']) !== 1){
                return 'تعذر ربط النواة بسبب اختلاف موضع الدمج المتوقع في: ' . $patch['file'];
            }
            $content = str_replace($patch['anchor'], $patch['anchor'] . $patch['insert'], $content);
        }
        $group['patched'] = str_replace("\n", $group['newline'], $content);
        $prepared[] = $group;
    }

    $applied = array();
    foreach($prepared as $item){
        if(!drAtomicCoreWrite($item['path'], $item['patched'])){
            foreach($applied as $done){ drAtomicCoreWrite($done['path'], $done['raw']); }
            return 'تعذر حفظ تعديل ربط النواة مع الحفاظ على صلاحيات وملكية الملف: ' . $item['file'];
        }
        $applied[] = $item;
    }
    return true;
}

$hookResult = drInstallCoreHooks();
if($hookResult !== true){
    echo $hookResult;
    die();
}

$defaultJson = json_encode(drDefaultConfig(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$defaultSql = addslashes($defaultJson);
$ad = array(
    'name' => 'daily_rewards',
    'access' => 1,
    'custom1' => '1',
    'custom2' => '',
    'sql' => "
        CREATE TABLE IF NOT EXISTS boom_dr_settings (
            id TINYINT NOT NULL,
            config_json LONGTEXT NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS boom_dr_progress (
            id BIGINT NOT NULL AUTO_INCREMENT,
            uid INT NOT NULL DEFAULT 0,
            day_date DATE NOT NULL,
            metric VARCHAR(50) NOT NULL DEFAULT '',
            amount BIGINT NOT NULL DEFAULT 0,
            last_update INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY dr_uid_day_metric (uid, day_date, metric),
            KEY dr_day_metric (day_date, metric)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS boom_dr_days (
            id BIGINT NOT NULL AUTO_INCREMENT,
            uid INT NOT NULL DEFAULT 0,
            week_start DATE NOT NULL,
            day_date DATE NOT NULL,
            day_index TINYINT NOT NULL DEFAULT 0,
            daily_claimed TINYINT NOT NULL DEFAULT 0,
            claim_time INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY dr_uid_date (uid, day_date),
            KEY dr_uid_week (uid, week_start)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS boom_dr_week_claims (
            id BIGINT NOT NULL AUTO_INCREMENT,
            uid INT NOT NULL DEFAULT 0,
            week_start DATE NOT NULL,
            claimed TINYINT NOT NULL DEFAULT 0,
            claim_time INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY dr_uid_week_claim (uid, week_start)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS boom_dr_heartbeat (
            uid INT NOT NULL DEFAULT 0,
            day_date DATE NOT NULL,
            last_ping INT NOT NULL DEFAULT 0,
            PRIMARY KEY (uid),
            KEY dr_heartbeat_day (day_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS boom_dr_claim_log (
            id BIGINT NOT NULL AUTO_INCREMENT,
            uid INT NOT NULL DEFAULT 0,
            week_start DATE NOT NULL,
            day_date DATE NULL,
            claim_type VARCHAR(12) NOT NULL DEFAULT 'daily',
            gold_amount BIGINT NOT NULL DEFAULT 0,
            ruby_amount BIGINT NOT NULL DEFAULT 0,
            level_amount INT NOT NULL DEFAULT 0,
            created_at INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY dr_claim_uid (uid),
            KEY dr_claim_date (created_at),
            KEY dr_claim_type (claim_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        INSERT IGNORE INTO boom_dr_settings (id, config_json) VALUES (1, '$defaultSql');
    ",
);
?>
