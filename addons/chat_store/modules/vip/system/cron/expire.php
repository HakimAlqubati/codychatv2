<?php
// CodyChat cron bootstrap: this membership system is a module inside chat_store,
// not a separate top-level addon named "vip".
require_once dirname(__DIR__, 6) . '/system/config_cron.php';
require_once dirname(__DIR__) . '/addons_function.php';
if (vipMembershipEnsureTables()) {
    vipMembershipCleanExpired(300);
}
?>
