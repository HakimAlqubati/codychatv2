<?php
if(!defined('BOOM')){ die(); }
$root = dirname(__DIR__, 3);
$markers = array(
    'system/action/action_member.php' => array('DR_HOOK_SHARE_GOLD'),
    'system/action/action_gift.php' => array('DR_HOOK_GIFT_SENT'),
    'system/action/action_news.php' => array('DR_HOOK_NEWS_COMMENT', 'DR_HOOK_NEWS_LIKE'),
);
function drAtomicRemoveWrite($path, $contents){
    clearstatcache(true, $path);
    $mode = @fileperms($path);
    $owner = @fileowner($path);
    $group = @filegroup($path);
    if($mode === false || $owner === false){ return false; }
    $tmp = $path . '.drremove';
    if(file_put_contents($tmp, $contents, LOCK_EX) === false){ @unlink($tmp); return false; }
    if(!@chmod($tmp, $mode & 0777)){ @unlink($tmp); return false; }
    clearstatcache(true, $tmp);
    if(@fileowner($tmp) !== $owner && (!function_exists('chown') || !@chown($tmp, $owner))){ @unlink($tmp); return false; }
    if($group !== false && @filegroup($tmp) !== $group && (!function_exists('chgrp') || !@chgrp($tmp, $group))){ @unlink($tmp); return false; }
    clearstatcache(true, $tmp);
    if(@fileowner($tmp) !== $owner || ($group !== false && @filegroup($tmp) !== $group) || !@rename($tmp, $path)){ @unlink($tmp); return false; }
    return true;
}

$prepared = array();
foreach($markers as $file => $fileMarkers){
    $path = $root . '/' . $file;
    // Missing core files cannot retain a live reference; do not try to recreate them.
    if(!is_file($path)){ continue; }
    $raw = file_get_contents($path);
    if($raw === false){ echo 'تعذر قراءة ملف النواة أثناء إزالة ربط المكافآت: ' . $file; die(); }
    $normalized = str_replace("\r\n", "\n", $raw);
    $updated = $normalized;
    foreach($fileMarkers as $marker){
        $startToken = '/* ' . $marker . ' */';
        $endToken = '/* END_' . $marker . ' */';
        $startCount = substr_count($updated, $startToken);
        $endCount = substr_count($updated, $endToken);
        if($startCount === 0 && $endCount === 0){ continue; }
        if($startCount !== 1 || $endCount !== 1 || strpos($updated, $startToken) > strpos($updated, $endToken)){
            echo 'وجد ربط غير مكتمل أو مكرر في ' . $file . '؛ لم تُحذف الإضافة لحماية نواة الشات.';
            die();
        }
        $pattern = '/\n[ \t]*\/\* ' . preg_quote($marker, '/') . ' \*\/.*?\/\* END_' . preg_quote($marker, '/') . ' \*\//s';
        $count = 0;
        $updated = preg_replace($pattern, '', $updated, 1, $count);
        if($count !== 1){ echo 'تعذر إزالة كتلة الربط من ' . $file . '؛ تم إيقاف الإزالة.'; die(); }
    }
    if($updated !== $normalized){
        if(!is_writable($path)){ echo 'ملف النواة غير قابل للكتابة أثناء إزالة الإضافة: ' . $file; die(); }
        $prepared[] = array('path'=>$path, 'file'=>$file, 'raw'=>$raw, 'updated'=> (strpos($raw, "\r\n") !== false ? str_replace("\n", "\r\n", $updated) : $updated));
    }
}
$applied = array();
foreach($prepared as $item){
    if(!drAtomicRemoveWrite($item['path'], $item['updated'])){
        foreach($applied as $done){ drAtomicRemoveWrite($done['path'], $done['raw']); }
        echo 'تعذر حفظ إزالة ربط النواة مع الحفاظ على صلاحيات وملكية الملف: ' . $item['file'] . '؛ تم إيقاف الإزالة.';
        die();
    }
    $applied[] = $item;
}

// Remove only this addon's private tables after every core marker was removed.
$drop = $mysqli->query("DROP TABLE IF EXISTS boom_dr_claim_log, boom_dr_heartbeat, boom_dr_week_claims, boom_dr_days, boom_dr_progress, boom_dr_settings");
if(!$drop){
    // Core event hooks are already removed. Keep the addon registration in place
    // so an administrator can retry cleanup without leaving active orphan hooks.
    echo 'تمت إزالة روابط النواة، لكن تعذر حذف جداول المكافآت. أعد محاولة إزالة الإضافة.';
    die();
}
?>
