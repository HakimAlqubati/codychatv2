<?php
$load_addons='chat_store'; require_once('../../../system/config_addons.php'); require_once __DIR__.'/integrated_lib.php';
if(!csStoreIsAdmin()){http_response_code(403);exit('No permission');}
$ok=csStoreEnsureSchema() && csStoreEnsureExtensionSchema(); echo $ok?'Integrated store schema is ready.':'Unable to prepare the integrated store schema.';
?>