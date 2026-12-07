<?php
require(__DIR__ . '/../config_session.php');

function chatMoreChat(){
	global $mysqli, $data;
	
	if(!setPost('last')){
		return;
	}
	
	$last = escape($_POST['last'], true);
	
	$clogs = [];
	if(!canHistory()){
		return boomCode(0, array("total" => 0, "clogs"=> $clogs));
	}
	$logs = getMoreChatHistory($last);
	return boomCode(0, array("total" => count($logs), "clogs"=> $logs ));
}
function privateMorePrivate(){
	global $mysqli, $data;
	
	if(!setPost('last','target')){
		return;
	}
	if(!canPrivate()){
		return boomCode(0);
	}
	
	$last = escape($_POST['last'], true);
	$priv = escape($_POST['target'], true);
	if(function_exists('megaStorePrivateNeedsApproval') && megaStorePrivateNeedsApproval((int)$priv,(int)$data['user_id'])){
		return boomActionArgs('megaStorePrivateGate', array((int)$priv, megaStorePrivateRequestState((int)$priv,(int)$data['user_id'])));
	}
	$plogs = getMorePrivateHistory($priv, $last);
	
	return boomCode(0, array("total" => count($plogs), "clogs"=> $plogs ));
}

 

if(isset($_POST['acu_mchat'])){
	echo chatMoreChat();
	die();
}
if(isset($_POST['acu_mpriv'])){
	echo privateMorePrivate();
	die();
}
die();
?>