<?php
if(!defined('BOOM')){ die(); }

function rdmInstallProfileDateHook(){
    $profilePath = BOOM_PATH . '/system/box/profile.php';
    if(!is_file($profilePath) || !is_readable($profilePath) || !is_writable($profilePath)) return false;
    $contents = file_get_contents($profilePath);
    if($contents === false) return false;
    $startMarker = 'RDM_PROFILE_DATE_HOOK_START';
    $endMarker = 'RDM_PROFILE_DATE_HOOK_END';
    if(strpos($contents, $startMarker) !== false && strpos($contents, $endMarker) !== false) return true;

    $needle = '<div class="btable blisting proitem">' . "\n"
        . "\t\t\t\t\t<div class=\"bcell_mid bold\"><i class=\"fa fa-user proicon\"></i><?php echo \$lang['join_chat']; ?></div>\n"
        . "\t\t\t\t\t<div class=\"bcell_mid prodata\"><?php echo longDate(\$user['user_join']); ?></div>\n"
        . "\t\t\t\t</div>";

    $replacement = '<div class="btable blisting proitem">' . "\n"
        . "\t\t\t\t\t<div class=\"bcell_mid bold\"><i class=\"fa fa-user proicon\"></i><?php /* RDM_PROFILE_DATE_HOOK_START */ \$rdmProfileHook = BOOM_PATH . '/addons/registration_date_manager/system/profile_hook.php'; if(is_file(\$rdmProfileHook)){ require \$rdmProfileHook; } /* RDM_PROFILE_DATE_HOOK_END */ ?><?php echo \$lang['join_chat']; ?></div>\n"
        . "\t\t\t\t\t<div class=\"bcell_mid prodata\"><?php echo longDate(\$user['user_join']); ?></div>\n"
        . "\t\t\t\t</div>";

    if(substr_count($contents, $needle) !== 1) return false;
    $updated = str_replace($needle, $replacement, $contents);
    if($updated === $contents) return false;
    $written = file_put_contents($profilePath, $updated, LOCK_EX) !== false;
    if($written && function_exists('opcache_invalidate')) @opcache_invalidate($profilePath, true);
    return $written;
}

if(!rdmInstallProfileDateHook()){
    global $mysqli;
    if(isset($mysqli) && $mysqli instanceof mysqli){
        $addonName = 'registration_date_manager';
        $remove = $mysqli->prepare('DELETE FROM boom_addons WHERE addons = ? LIMIT 1');
        if($remove){
            $remove->bind_param('s', $addonName);
            $remove->execute();
            $remove->close();
        }
        if(function_exists('redisUpdateAddons')) redisUpdateAddons($addonName);
    }
    die('تعذر ربط زر تعديل التاريخ بملف العضو. تحقق من صلاحية الكتابة ونسخة CodyChat 11.');
}

$ad = array(
    'name' => 'registration_date_manager',
    'access' => 100,
    'custom1' => '1.1.4',
    'custom2' => '',
    'custom3' => '',
    // Store the authoritative join date directly in boom_users. This is persistent
    // member data, not add-on data: uninstall.php must never revert or drop it.
    // Widening INT to BIGINT preserves all current values and supports future dates.
    'sql' => "ALTER TABLE `boom_users` MODIFY `user_join` BIGINT NOT NULL DEFAULT '0';"
);
?>
