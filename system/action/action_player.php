<?php
require(__DIR__ . '/../config_session.php');

function staffAddPlayer(){
	global $mysqli, $data;
	if (!setPost('alias', 'url')){
		return;
	}
	if (!canManagePlayer()){
		return boomCode(0);
	}
	$url = escape($_POST['url']);
	$alias = escape($_POST['alias']);
	if ($url == '' || $alias == ''){
		return boomError('error');
	}
	$mysqli->query("INSERT INTO boom_radio_stream (stream_url, stream_alias) VALUES ('$url', '$alias')");
	$last_id = $mysqli->insert_id;
	$mysqli->query("UPDATE boom_setting SET player_id = '$last_id'");
	$stream = array('id' => $last_id, 'stream_url' => $url, 'stream_alias' => $alias, 'default' => '<div class="sub_list_selected"><i class="fa fa-circle success"></i></div>');
	$stream_html = boomTemplate('element/stream_player', $stream);
	return batch(
		batchHideModal(),
		batchPrepend('admiN_stream_list', $stream_html),
		batchRemoveEmptyZone('admiN_stream_list'),
		batchSuccess('action_complete')
	);
}

function staffEditStream(){
	global $mysqli, $data;
	if (!setPost('id', 'url', 'alias')){
		return;
	}
	if (!canManagePlayer()){
		return boomCode(0);
	}
	$id = escape($_POST['id'], true);
	$url = escape($_POST['url']);
	$alias = escape($_POST['alias']);
	if ($url == '' || $alias == ''){
		return boomError('error');
	}
	$mysqli->query("UPDATE boom_radio_stream SET stream_url = '$url', stream_alias = '$alias' WHERE id = '$id'");
	global $setting;
	$stream = array('id' => $id, 'stream_url' => $url, 'stream_alias' => $alias, 'default' => '');
	if ($setting['player_id'] == $id) {
		$stream['default'] = '<div class="sub_list_selected"><i class="fa fa-circle success"></i></div>';
	}
	$stream_html = boomTemplate('element/stream_player', $stream);
	return batch(
		batchHideModal(),
		batchReplace('adminplayer' . $id, $stream_html),
		batchSuccess('action_complete')
	);
}

function deletePlayer(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	if (!canManagePlayer()){
		return boomCode(0);
	}
	$id = escape($_POST['id'], true);
	$mysqli->query("DELETE FROM boom_radio_stream WHERE id = '$id'");
	$mysqli->query("UPDATE boom_setting SET player_id = '0' WHERE player_id = '$id'");
	$mysqli->query("UPDATE boom_rooms SET room_player_id = '0' WHERE room_player_id = '$id'");
	return batch(
		batchDelete('adminplayer' . $id),
		batchSuccess('action_complete')
	);
}

if (isset($_POST['svs_add_player'])){
	echo staffAddPlayer();
}
if (isset($_POST['svs_player'])){
	echo staffEditStream();
}
if (isset($_POST['acs_del_player'])){
	echo deletePlayer();
}
die();
?>
