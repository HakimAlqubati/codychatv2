<?php
require(__DIR__ . '/../config_session.php');
	
$target = escape($_POST['target'], true);
if(function_exists('megaStorePrivateNeedsApproval') && megaStorePrivateNeedsApproval((int)$target,(int)$data['user_id'])){
	echo boomActionArgs('megaStorePrivateGate', array((int)$target, megaStorePrivateRequestState((int)$target,(int)$data['user_id'])));
	die();
}

if(!canPrivate()){
	$cpriv = 0;
}

echo boomActionArgs('loadPrivateHistory', array(getPrivateHistory($target)));
?>