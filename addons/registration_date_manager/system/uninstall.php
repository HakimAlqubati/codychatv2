<?php
if(!defined('BOOM')){ die(); }

// Remove only this add-on's profile-view injection. The authoritative date is
// stored in boom_users.user_join and must survive add-on removal unchanged.
// Never UPDATE user_join, DROP/RESET the column, or delete member records here.
$profilePath = BOOM_PATH . '/system/box/profile.php';
if(is_file($profilePath)){
    $contents = is_readable($profilePath) ? file_get_contents($profilePath) : false;
    if($contents === false){
        die('تعذر قراءة ملف الملف الشخصي لإزالة ربط الإضافة.');
    }
    $hasHook = strpos($contents, 'RDM_PROFILE_DATE_HOOK_START') !== false;
    if($hasHook){
        if(!is_writable($profilePath)){
            die('ملف الملف الشخصي غير قابل للكتابة؛ لم تتم إزالة الإضافة حتى لا يبقى ربط غير مكتمل.');
        }
        $pattern = '~<\?php\s*/\*\s*RDM_PROFILE_DATE_HOOK_START\s*\*/.*?/\*\s*RDM_PROFILE_DATE_HOOK_END\s*\*/\s*\?>~s';
        $updated = preg_replace($pattern, '', $contents, 1, $count);
        if($updated === null || $count !== 1 || file_put_contents($profilePath, $updated, LOCK_EX) === false){
            die('تعذر إزالة ربط الإضافة من ملف العضو.');
        }
        if(function_exists('opcache_invalidate')) @opcache_invalidate($profilePath, true);
    }
}
?>
