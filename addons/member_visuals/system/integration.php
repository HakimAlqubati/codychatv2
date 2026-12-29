<?php
if(!defined('BOOM') || !defined('BOOM_PATH')){
    die();
}

function mvIntegrationRules(){
    return [
        'js/function_temp.js' => [
            ["          <div class=\"cqav\">\n", "          <div class=\"cqav\" data-rank=\"\${t.quote.qrank || 0}\" data-level=\"\${t.quote.qlevel || 0}\" data-cvi-place=\"other\">\n", 1],
            ["\t\t<li  data-id=\"\${t.log_id}\" data-av=\"\${myAvatar(t.user_tumb)}\" data-name=\"\${t.user_name}\" class=\"outpriv privlog\" id=\"priv\${t.log_id}\">\n", "\t\t<li  data-id=\"\${t.log_id}\" data-av=\"\${myAvatar(t.user_tumb)}\" data-name=\"\${t.user_name}\" class=\"outpriv privlog\" data-rank=\"\${t.user_rank || 0}\" data-level=\"\${t.user_level || 0}\" id=\"priv\${t.log_id}\">\n", 1],
            ["\t\t<li data-id=\"\${t.log_id}\" data-av=\"\${myAvatar(t.user_tumb)}\" data-name=\"\${t.user_name}\" class=\"inpriv privlog\" id=\"priv\${t.log_id}\">\n", "\t\t<li data-id=\"\${t.log_id}\" data-av=\"\${myAvatar(t.user_tumb)}\" data-name=\"\${t.user_name}\" class=\"inpriv privlog\" data-rank=\"\${t.user_rank || 0}\" data-level=\"\${t.user_level || 0}\" id=\"priv\${t.log_id}\">\n", 1],
        ],
        'system/function.php' => [
            ["\t\tboom_users.user_name, boom_users.user_tumb, boom_users.user_bot\n", "\t\tboom_users.user_name, boom_users.user_tumb, boom_users.user_bot, boom_users.user_rank, boom_users.user_level\n", 1],
            ["\t\t\t'qtumb'=> \$quote['user_tumb'],\n", "\t\t\t'qtumb'=> \$quote['user_tumb'],\n\t\t\t'qrank'=> (int) (\$quote['user_rank'] ?? 0),\n\t\t\t'qlevel'=> (int) (\$quote['user_level'] ?? 0),\n", 1],
            ["\t\t'user_tumb'=> \$log['user_tumb'],\n", "\t\t'user_tumb'=> \$log['user_tumb'],\n\t\t'user_rank'=> (int) (\$log['user_rank'] ?? 0),\n\t\t'user_level'=> (int) (\$log['user_level'] ?? 0),\n", 1],
            ["boom_users.user_id, boom_users.user_name, boom_users.user_color, boom_users.bccolor, boom_users.user_tumb, boom_users.user_bot\n", "boom_users.user_id, boom_users.user_name, boom_users.user_color, boom_users.bccolor, boom_users.user_tumb, boom_users.user_bot, boom_users.user_rank, boom_users.user_level\n", 4],
        ],
        'system/action/action_news.php' => [
            ["\t\$get_reply = \$mysqli->query(\"SELECT * FROM boom_news_reply WHERE parent_id = '\$id' ORDER BY reply_date DESC LIMIT \$current, 5\");\n", "\t\$get_reply = \$mysqli->query(\"SELECT boom_news_reply.*, boom_users.* FROM boom_news_reply JOIN boom_users ON boom_news_reply.reply_user = boom_users.user_id WHERE boom_news_reply.parent_id = '\$id' ORDER BY boom_news_reply.reply_date DESC LIMIT \$current, 5\");\n", 1],
            ["\t\$get_reply = \$mysqli->query(\"SELECT * FROM boom_news_reply WHERE parent_id = '\$id' ORDER BY reply_date ASC LIMIT \$last, 5\");\n", "\t\$get_reply = \$mysqli->query(\"SELECT boom_news_reply.*, boom_users.* FROM boom_news_reply JOIN boom_users ON boom_news_reply.reply_user = boom_users.user_id WHERE boom_news_reply.parent_id = '\$id' ORDER BY boom_news_reply.reply_date ASC LIMIT \$last, 5\");\n", 1],
        ],
        'system/box/manage_friends.php' => [
            ["boom_users.last_action, boom_users.user_rank, boom_friends.*", "boom_users.last_action, boom_users.user_rank, boom_users.user_level, boom_friends.*", 1],
        ],
        'system/box/manage_ignore.php' => [
            ["boom_users.last_action, boom_users.user_rank, boom_ignore.*", "boom_users.last_action, boom_users.user_rank, boom_users.user_level, boom_ignore.*", 1],
        ],
        'system/box/friend_view.php' => [
            ["boom_users.user_status, boom_users.user_rank, boom_friends.*", "boom_users.user_status, boom_users.user_rank, boom_users.user_level, boom_friends.*", 1],
        ],
        'system/float/report_notify.php' => [
            ["boom_users.user_color, boom_users.user_tumb\n", "boom_users.user_color, boom_users.user_tumb, boom_users.user_rank, boom_users.user_level\n", 1],
        ],
        'system/function_all.php' => [
            ["boom_users.user_color, boom_users.user_tumb, boom_users.user_id\n", "boom_users.user_color, boom_users.user_tumb, boom_users.user_id, boom_users.user_rank, boom_users.user_level\n", 3],
        ],
        'system/box/profile.php' => [
            ["\t\t\t<div id=\"proav\" class=\"profile_avatar\" data=\"<?php echo \$user['user_tumb']; ?>\" >\n", "\t\t\t<div id=\"proav\" class=\"profile_avatar\" data=\"<?php echo \$user['user_tumb']; ?>\" data-rank=\"<?php echo (int)\$user['user_rank']; ?>\" data-level=\"<?php echo (int)\$user['user_level']; ?>\" data-cvi-place=\"profile\">\n", 1],
        ],
        'system/element/active_embed.php' => [
            ["<div class=\"active_embed\">\n", "<div class=\"active_embed\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\">\n", 1],
        ],
        'system/element/active_intro.php' => [
            ["<div class=\"active_user\">\n", "<div class=\"active_user\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\">\n", 1],
        ],
        'system/element/friend_element.php' => [
            ["\t<div class=\"ulist_avatar\">\n", "\t<div class=\"ulist_avatar\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"commands\">\n", 1],
        ],
        'system/element/ignore_element.php' => [
            ["\t<div class=\"ulist_avatar\">\n", "\t<div class=\"ulist_avatar\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"commands\">\n", 1],
        ],
        'system/element/list_user.php' => [
            ["<div class=\"bhover user_item\">\n", "<div class=\"bhover user_item\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\">\n", 1],
        ],
        'system/element/news.php' => [
            ["\t\t<div class=\" post_avatar get_info\" data=\"<?php echo \$boom['user_id']; ?>\">\n", "\t\t<div class=\"post_avatar get_info\" data=\"<?php echo \$boom['user_id']; ?>\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"news\">\n", 1],
        ],
        'system/element/news_reply.php' => [
            ["\t<div class=\"reply_avatar get_info\" data=\"<?php echo \$boom['user_id']; ?>\">\n", "\t<div class=\"reply_avatar get_info\" data=\"<?php echo \$boom['user_id']; ?>\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"comments\">\n", 1],
        ],
        'system/element/report_notify.php' => [
            ["\t<div class=\"notify_avatar\">\n", "\t<div class=\"notify_avatar\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"message\">\n", 1],
        ],
        'system/element/room_action_user.php' => [
            ["\t<div class=\"ulist_avatar\">\n", "\t<div class=\"ulist_avatar\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"commands\">\n", 1],
        ],
        'system/element/room_staff.php' => [
            ["\t<div class=\"ulist_avatar\">\n", "\t<div class=\"ulist_avatar\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"commands\">\n", 1],
        ],
        'system/element/room_user.php' => [
            ["\t<div class=\"ulist_avatar\">\n", "\t<div class=\"ulist_avatar\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"commands\">\n", 1],
        ],
        'system/element/top_notification.php' => [
            ["\t<div class=\"bcell_mid top_notify_avatar\">\n", "\t<div class=\"bcell_mid top_notify_avatar\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"message\">\n", 1],
        ],
        'system/element/user.php' => [
            ["\t<div class=\"ulist_avatar\">\n", "\t<div class=\"ulist_avatar\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"commands\">\n", 1],
        ],
        'system/element/user_square.php' => [
            ["<div class=\"user_square_elem view_friend\" data-name=\"<?php echo \$boom['user_name']; ?>\" data-avatar=\"<?php echo myAvatar(\$boom['user_tumb']); ?>\" data-id=\"<?php echo \$boom['user_id']; ?>\">\n", "<div class=\"user_square_elem view_friend\" data-name=\"<?php echo \$boom['user_name']; ?>\" data-avatar=\"<?php echo myAvatar(\$boom['user_tumb']); ?>\" data-id=\"<?php echo \$boom['user_id']; ?>\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"categories\">\n", 1],
        ],
        'system/element/wall_post.php' => [
            ["\t\t<div class=\"post_avatar get_info\" data=\"<?php echo \$boom['user_id']; ?>\">\n", "\t\t<div class=\"post_avatar get_info\" data=\"<?php echo \$boom['user_id']; ?>\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"friendwall\">\n", 1],
        ],
        'system/element/wall_reply.php' => [
            ["\t<div class=\"reply_avatar get_info\" data=\"<?php echo \$boom['user_id']; ?>\">\n", "\t<div class=\"reply_avatar get_info\" data=\"<?php echo \$boom['user_id']; ?>\" data-rank=\"<?php echo (int)\$boom['user_rank']; ?>\" data-level=\"<?php echo (int)\$boom['user_level']; ?>\" data-cvi-place=\"comments\">\n", 1],
        ],
    ];
}

function mvIntegrationWrite($path, $contents){
    $dir = dirname($path);
    if(!is_dir($dir) || !is_writable($dir) || (file_exists($path) && !is_writable($path))){
        return false;
    }
    $tmp = @tempnam($dir, '.mvtmp_');
    if($tmp === false){
        return false;
    }
    $written = @file_put_contents($tmp, $contents, LOCK_EX);
    if($written === false){
        @unlink($tmp);
        return false;
    }
    if(file_exists($path)){
        $mode = @fileperms($path);
        if($mode !== false){ @chmod($tmp, $mode & 0777); }
    }
    if(!@rename($tmp, $path)){
        @unlink($tmp);
        return false;
    }
    return true;
}

function mvRestoreIntegration($manifest){
    if(!is_array($manifest) || empty($manifest['applied']) || !is_array($manifest['applied'])){
        return true;
    }
    $groups = [];
    foreach($manifest['applied'] as $item){
        if(!isset($item['path'], $item['old'], $item['new'], $item['count'])){ continue; }
        $groups[$item['path']][] = $item;
    }

    // Validate every target and every replacement before writing anything.
    $pending = [];
    $originals = [];
    foreach($groups as $relative => $items){
        $path = BOOM_PATH . '/' . $relative;
        if(!is_file($path) || !is_readable($path) || !is_writable($path)){
            return false;
        }
        $contents = file_get_contents($path);
        if($contents === false){ return false; }
        $originals[$path] = $contents;
        foreach(array_reverse($items) as $item){
            $count = substr_count($contents, $item['new']);
            if($count !== (int)$item['count']){
                return false;
            }
            $contents = str_replace($item['new'], $item['old'], $contents);
        }
        $pending[$path] = $contents;
    }

    $written = [];
    foreach($pending as $path => $contents){
        if(!mvIntegrationWrite($path, $contents)){
            // If a later file cannot be written, put already-written files back.
            foreach(array_reverse($written) as $writtenPath){
                mvIntegrationWrite($writtenPath, $originals[$writtenPath]);
            }
            return false;
        }
        $written[] = $path;
    }
    return true;
}

function mvApplyIntegration(){
    $manifestPath = BOOM_PATH . '/addons/member_visuals/system/integration_manifest.php';
    if(is_file($manifestPath)){
        $existing = include $manifestPath;
        if(is_array($existing) && isset($existing['version'], $existing['applied'])){
            return ['ok' => true, 'manifest' => $existing, 'existing' => true];
        }
        return ['ok' => false, 'message' => 'ملف تتبع الدمج موجود لكنه غير صالح.'];
    }

    $manifest = ['version' => 1, 'applied' => []];
    $rules = mvIntegrationRules();
    foreach($rules as $relative => $replacements){
        $path = BOOM_PATH . '/' . $relative;
        if(!is_file($path) || !is_readable($path) || !is_writable($path)){
            mvRestoreIntegration($manifest);
            return ['ok' => false, 'message' => 'تعذر الوصول إلى ملف ربط CodyChat أو الكتابة فيه: ' . $relative];
        }
        $contents = file_get_contents($path);
        if($contents === false){
            mvRestoreIntegration($manifest);
            return ['ok' => false, 'message' => 'تعذر قراءة ملف الربط: ' . $relative];
        }
        $newline = (strpos($contents, "\r\n") !== false) ? "\r\n" : "\n";
        $changed = false;
        foreach($replacements as $rule){
            $old = str_replace("\n", $newline, $rule[0]);
            $new = str_replace("\n", $newline, $rule[1]);
            $expected = (int)$rule[2];
            $oldCount = substr_count($contents, $old);
            $newCount = substr_count($contents, $new);
            // A replacement may contain its old prefix (for example a SELECT
            // column list followed by two newly-added columns). Exclude those
            // nested matches so an already-integrated file remains idempotent.
            $oldOnlyCount = (strpos($new, $old) !== false) ? max(0, $oldCount - $newCount) : $oldCount;
            if($oldOnlyCount === 0 && $newCount === $expected){
                continue;
            }
            if(($oldOnlyCount + $newCount) !== $expected){
                mvRestoreIntegration($manifest);
                return ['ok' => false, 'message' => 'تعذر مطابقة موضع الربط المتوقع في الملف ' . $relative . '. تأكد من إصدار CodyChat 11 وعدم تعديل هذه المواضع يدوياً.'];
            }
            if($oldCount > 0){
                $count = 0;
                $contents = str_replace($old, $new, $contents, $count);
                if($count !== $oldCount){
                    mvRestoreIntegration($manifest);
                    return ['ok' => false, 'message' => 'تعذر تطبيق أحد مواضع الربط في الملف ' . $relative . '.'];
                }
                $manifest['applied'][] = ['path' => $relative, 'old' => $old, 'new' => $new, 'count' => $count];
                $changed = true;
            }
        }
        if($changed && !mvIntegrationWrite($path, $contents)){
            mvRestoreIntegration($manifest);
            return ['ok' => false, 'message' => 'فشل حفظ تحديثات الربط في الملف ' . $relative . '.'];
        }
    }

    return ['ok' => true, 'manifest' => $manifest, 'existing' => false];
}

function mvSaveIntegrationManifest($manifest){
    $path = BOOM_PATH . '/addons/member_visuals/system/integration_manifest.php';
    $source = "<?php\nif(!defined('BOOM')){ die(); }\nreturn " . var_export($manifest, true) . ";\n";
    return mvIntegrationWrite($path, $source);
}
?>
