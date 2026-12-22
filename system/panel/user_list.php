<?php
require(__DIR__ . '/../config_session.php');
$load = 0;
$reset = 0;
if(isset($_POST['reset'])){
	$reset = intval($_POST['reset']);
}
if(isset($_POST['load'])){ 
	$load = 1;
}
$check_action = getDelay();
$online_delay = time() - ( 86400 * 7 );
$total_online = 0;
$lazy_state = 0;
$lazy_min = 20;

$user_containers = [];
$user_counts = [];

foreach(rankList() as $rank) {
    $user_containers[$rank] = '';
    $user_counts[$rank] = 0;
}

$onairdj_user = '';
$onairdj_count = 0;
$offline_user = '';
$offline_count = 0;

$data_list = $mysqli->query("
	SELECT user_id, user_name, user_color, user_font, user_rank, user_level, user_dj, user_onair, user_join, user_sex, user_age, user_relation, user_tumb, user_cover, user_status, country,
	user_ghost, user_mute, user_rmute, user_mmute, room_mute, last_action, user_bot, user_role, user_mood, sshare, lshare, ashare
	FROM `boom_users`
	WHERE `user_roomid` = {$data["user_roomid"]} AND (last_action > '$check_action' AND user_status != 99 OR user_bot = 1)
	ORDER BY `user_rank` DESC, user_role DESC, `user_name` ASC 
");

$offline_list = false;
if($setting['max_offcount'] > 0){
	$offline_list = $mysqli->query("
		SELECT user_id, user_name, user_color, user_font, user_rank, user_level, user_dj, user_onair, user_join, user_sex, user_age, user_relation, user_tumb, user_cover, user_status, country,
		user_ghost, user_mute, user_rmute, user_mmute, room_mute, last_action, user_bot, user_role, user_mood, sshare, lshare, ashare
		FROM `boom_users`
		WHERE `user_roomid` = {$data["user_roomid"]}  AND last_action > '$online_delay' AND last_action < '$check_action' AND user_status != 99 AND  user_rank != 0 AND user_bot = 0
		ORDER BY last_action DESC LIMIT {$setting['max_offcount']}
	");
}

mysqli_close($mysqli);

if($data_list->num_rows > 0) {
    while($list = $data_list->fetch_assoc()) {
        if($list['user_dj'] == 1 && $list['user_onair'] == 1) {
            $onairdj_user .= createUserlist($list);
            $onairdj_count++;
            $total_online++;
        }
        else if(isset($user_containers[$list['user_rank']])) {
            if($lazy_state < $lazy_min) {
                $user_containers[$list['user_rank']] .= createUserlist($list);
                $lazy_state++;
            } else {
                $user_containers[$list['user_rank']] .= createUserlist($list, true);
            }
            $user_counts[$list['user_rank']]++;
            $total_online++;
        }
    }
}

if($setting['max_offcount'] > 0 && isset($offline_list) && $offline_list->num_rows > 0) {
    while($offlist = $offline_list->fetch_assoc()) {
        if($lazy_state < $lazy_min) {
            $offline_user .= createUserlist($offlist);
            $lazy_state++;
        } else {
            $offline_user .= createUserlist($offlist, true);
        }
        $offline_count++;
    }
}

start();
?>
<div class="pad10" id="container_user">
	<div class="cr_ulist_banner">
		<div class="cr_ulist_banner_ic"><i class="fa-solid fa-users"></i></div>
		<div class="cr_ulist_banner_txt"><?php echo (int)$total_online; ?> إجمالي المتصلين الآن</div>
	</div>

	<div class="cr_ulist_sec_head">
		<span>الأعضاء المتصلين الآن</span>
		<span class="cr_ulist_sep"></span>
		<span class="cr_dot_on"></span>
		<span><?php echo (int)$total_online; ?></span>
	</div>

	<?php if($onairdj_user != '') { ?>
	<div class="vpad5 onairdj_user"><?php echo $onairdj_user; ?></div>
	<?php } ?>

	<?php
	$sorted_ranks = array_reverse(rankList());
	foreach($sorted_ranks as $rank) {
		if($user_counts[$rank] > 0) {
	?>
	<div class="vpad5 rank_<?php echo $rank; ?>_user"><?php echo $user_containers[$rank]; ?></div>
	<?php
		}
	}
	?>

	<?php if($offline_user != '') { ?>
	<div class="cr_ulist_sec_head is_off">
		<span>غير متصل</span>
		<span class="cr_dot_off"></span>
		<span><?php echo (int)$offline_count; ?></span>
	</div>
	<div class="vpad5 offline_user"><?php echo $offline_user; ?></div>
	<?php } ?>

	<div class="clear"></div>
</div>
<?php
$content = clean();
if($load > 0){ 
	echo boomCode(1, array('content'=> $content));
}
else if($reset > 0){
	echo boomRightPanel('users_option', $content);
}
else {
	echo boomRightPanelLoad('container_users', $content);
}
?>