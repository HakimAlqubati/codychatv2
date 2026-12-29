<?php
if(!defined('BOOM') || !defined('BOOM_PATH')){
    die();
}
require_once __DIR__ . '/integration.php';
$manifestPath = BOOM_PATH . '/addons/member_visuals/system/integration_manifest.php';
if(is_file($manifestPath)){
    $manifest = include $manifestPath;
    if(!is_array($manifest) || !mvRestoreIntegration($manifest)){
        die('تعذر التراجع عن ربط ملفات CodyChat. لم يتم إكمال إزالة الإضافة لتجنب ترك تعديلات غير مكتملة.');
    }
    @unlink($manifestPath);
}
// Keep the table and uploaded library intact so uninstall/reinstall does not erase settings.
?>
