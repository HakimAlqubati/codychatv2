<?php
require(__DIR__ . '/../config_session.php');

function createFriendRequest($friend){
	
	$id = $friend['user_id'];
	$name = $friend['user_name'];
	$avatar = $friend['user_tumb'];
	
	return '
	<div id="friend_request'.$id.'" class="fmenu_item fmuser bhover brad5 friend_request">
		<div class="ulist_avatar get_info" data="' . $id . '">
			<img src="' . myAvatar($avatar) . '"/>
		</div>
		<div class="fmenu_name">
			<p class="username ' . myColor($friend) . '">
				' . $name . '
			</p>
		</div>
		<div class="fmenu_option boom_request" data-boom="action/action_friend" name="acu_decline_friend" data-target="'.$id.'">
			<i class="fa fa-times error"></i>
		</div>
		<div class="fmenu_option boom_request" data-boom="action/action_friend" name="acu_accept_friend" data-id="'.$friend['id'].'">
			<i class="fa fa-check success"></i>
		</div>
	</div>';
}

if(!boomAllow(1)){
	die();
}
$flist = '';
$find_friend = $mysqli->query("
	SELECT boom_users.user_name, boom_users.user_id, boom_users.user_tumb, boom_users.user_color, boom_friends.*
	FROM boom_users, boom_friends 
	WHERE boom_friends.target = '{$data['user_id']}' AND boom_friends.fstatus = '2' AND boom_friends.hunter = boom_users.user_id
	ORDER BY user_status ASC, user_name ASC
");

$mysqli->query("UPDATE boom_friends SET viewed = '1' WHERE target = '{$data['user_id']}'");

$flist = '';

while($friend = $find_friend->fetch_assoc()){
	$flist .= createFriendRequest($friend);
}

if($flist == ''){
	$flist = emptyZone($lang['no_friend_request'], array('size'=> 'reg_icon'));
}

echo batch(
	batchLoadMenu('friends_menu', 'friends_menu_content', $flist),
	batchHide('notify_friends'),
	batchVar('curFriends', 0),
);
?>