<?php
require(__DIR__ . '/../config_session.php');
	
$target = escape($_POST['target'], true);

if(!canPrivate()){
	$cpriv = 0;
}

echo boomActionArgs('loadPrivateHistory', array(getPrivateHistory($target)));
?>