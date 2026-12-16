<?php
/**
 * Intentionally leave all DSG data untouched on uninstall.
 * CodyChat's addon manager removes the boom_addons registration after this hook.
 * Permissions, admin likes, limits, logs and user balances remain in place so a
 * later reinstall restores the same configuration without losing prior data.
 */
if(!defined('BOOM')){
    die();
}
?>
