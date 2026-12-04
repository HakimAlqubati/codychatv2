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
<style>
.user_count{
    display:block;
    padding:4px 8px;
    font-weight:600;
    font-size:12px;
    width:fit-content;
    margin:0 auto 8px;
    border-radius:3px;
    background:linear-gradient(to bottom, #2E7D32 0%, #1B5E20 100%);
    border:2px solid #66BB6A;
    text-align:center;
    min-width:120px;
}
.user_count .bcell{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:5px;
}

.ucount{
    padding:2px 6px;
    border-radius:2px;
    background:rgba(255,255,255,0.25);
    color:#fff;
    font-weight:600;
    border:1px solid rgba(255,255,255,0.4);
}

.ulist_label{
    position:relative;
    color:#fff;
    padding:5px 8px;
    margin:8px 0 4px 0;
    border-radius:3px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    font-size:11px;
    font-weight:600;
    text-transform:uppercase;
    letter-spacing:0.3px;
    border:2px solid;
    text-shadow:0 1px 1px rgba(0,0,0,0.2);
    min-height:28px;
}

.ulist_label_icon{
    display:flex;
    align-items:center;
    font-size:12px;
    z-index:1;
}

.ulist_label_data{
    flex:1;
    text-align:center;
    margin:0 6px;
    z-index:1;
}

.ulist_label_data p{
    margin:0;
    font-size:11px;
    font-weight:600;
}

.vpad5{
    padding:3px 0;
}

.rank_icon{
    width:14px;
    height:14px;
    object-fit:contain;
}

.onairdj_user,
.rank_0_user,
.rank_1_user,
.rank_2_user,
.rank_3_user,
.rank_4_user,
.rank_5_user,
.rank_6_user,
.rank_7_user,
.rank_8_user,
.rank_9_user,
.rank_10_user,
.offline_user{
    gap:5px;
    margin-bottom:8px;
}

@media(max-width:768px){
    .onairdj_user,
    .rank_0_user,
    .rank_1_user,
    .rank_2_user,
    .rank_3_user,
    .rank_4_user,
    .rank_5_user,
    .rank_6_user,
    .rank_7_user,
    .rank_8_user,
    .rank_9_user,
    .rank_10_user,
    .offline_user{
        grid-template-columns:repeat(auto-fill, minmax(90px, 1fr));
    }
}
</style>

<div class="pad10" id="container_user">
    <div class="visual-effects-container"></div>

    <div class="user_count">
        <div class="bcell">
            <?php echo $lang['online']; ?>
            <span class="theme_btn ucount"><?php echo $total_online; ?></span>
        </div>
    </div>

    <?php if($onairdj_user != '') { ?>
    <div class="ulist_label" style="border-color:#42A5F5; background:linear-gradient(to bottom, #2196F3 0%, #0D47A1 100%);">
        <div class="ulist_label_icon"><i class="fas fa-headphones"></i></div>
        <div class="ulist_label_data">
            <p class="bellips"><?php echo $lang['onair']; ?> DJs</p>
        </div>
        <div class="ulist_label_icon"><i class="fas fa-broadcast-tower"></i></div>
    </div>
    <div class="vpad5 onairdj_user"><?php echo $onairdj_user; ?></div>
    <?php } ?>

    <?php
    $sorted_ranks = array_reverse(rankList());
    $theme_colors = [
        ['gradient'=>'#5C6BC0 0%, #283593 100%', 'border'=>'#7986CB'], // Indigo
        ['gradient'=>'#43A047 0%, #1B5E20 100%', 'border'=>'#66BB6A'], // Forest Green
        ['gradient'=>'#FF5722 0%, #BF360C 100%', 'border'=>'#FF7043'], // Deep Coral
        ['gradient'=>'#7CB342 0%, #558B2F 100%', 'border'=>'#9CCC65'], // Lime Green
        ['gradient'=>'#E53935 0%, #B71C1C 100%', 'border'=>'#EF5350'], // Deep Red
        ['gradient'=>'#1E88E5 0%, #0D47A1 100%', 'border'=>'#42A5F5'], // Royal Blue
        ['gradient'=>'#5E35B1 0%, #311B92 100%', 'border'=>'#7E57C2'], // Deep Purple
        ['gradient'=>'#D81B60 0%, #880E4F 100%', 'border'=>'#EC407A'], // Magenta Pink
        ['gradient'=>'#FB8C00 0%, #E65100 100%', 'border'=>'#FF9800'], // Dark Orange
        ['gradient'=>'#039BE5 0%, #01579B 100%', 'border'=>'#29B6F6'], // Sky Blue
        ['gradient'=>'#8E24AA 0%, #4A148C 100%', 'border'=>'#AB47BC'], // Violet
        ['gradient'=>'#FF7043 0%, #BF360C 100%', 'border'=>'#FF8A65'], // Coral Orange
        ['gradient'=>'#00C853 0%, #1B5E20 100%', 'border'=>'#00E676'], // Emerald Green
        ['gradient'=>'#0097A7 0%, #004D40 100%', 'border'=>'#00BCD4'], // Ocean Blue
        ['gradient'=>'#F4511E 0%, #BF360C 100%', 'border'=>'#FF5722'], // Burnt Orange
        ['gradient'=>'#33B679 0%, #0D8043 100%', 'border'=>'#4CAF50'], // Jade Green
        ['gradient'=>'#4285F4 0%, #0D47A1 100%', 'border'=>'#5C6BC0'], // Google Blue
        ['gradient'=>'#9C27B0 0%, #6A1B9A 100%', 'border'=>'#BA68C8'], // Orchid Purple
        ['gradient'=>'#FF9800 0%, #E65100 100%', 'border'=>'#FFB74D'], // Amber Orange
        ['gradient'=>'#00BFA5 0%, #004D40 100%', 'border'=>'#26A69A'], // Aqua Green
        ['gradient'=>'#3F51B5 0%, #1A237E 100%', 'border'=>'#5C6BC0'], // Sapphire Blue
        ['gradient'=>'#00ACC1 0%, #006064 100%', 'border'=>'#26C6DA'], // Teal Cyan
        ['gradient'=>'#E91E63 0%, #880E4F 100%', 'border'=>'#F06292'], // Rose Red
        ['gradient'=>'#FDD835 0%, #F57F17 100%', 'border'=>'#FFEB3B']  // Golden Yellow
    ];

    foreach($sorted_ranks as $rank) {
        if($user_counts[$rank] > 0) {
            $rank_title = rankTitle($rank);
            $rank_icon = rankIcon($rank);
            $color_index = $rank % count($theme_colors);
            $color = $theme_colors[$color_index];
    ?>
    <div class="ulist_label" style="border-color:<?php echo $color['border']; ?>; background:linear-gradient(to bottom, <?php echo $color['gradient']; ?>);">
        <div class="ulist_label_icon"><img src="default_images/rank/<?php echo $rank_icon; ?>" class="rank_icon"></div>
        <div class="ulist_label_data">
            <p class="bellips"><?php echo $rank_title; ?> (<?php echo $user_counts[$rank]; ?>)</p>
        </div>
        <div class="ulist_label_icon"><img src="default_images/rank/<?php echo $rank_icon; ?>" class="rank_icon"></div>
    </div>
    <div class="vpad5 rank_<?php echo $rank; ?>_user"><?php echo $user_containers[$rank]; ?></div>
    <?php
        }
    }
    ?>

    <?php if($offline_user != '') { ?>
    <div class="ulist_label" style="border-color:#757575; background:linear-gradient(to bottom, #9E9E9E 0%, #424242 100%);">
        <div class="ulist_label_icon"><i class="fas fa-power-off"></i></div>
        <div class="ulist_label_data">
            <p class="bellips"><?php echo $lang['offline']; ?> (<?php echo $offline_count; ?>)</p>
        </div>
        <div class="ulist_label_icon"><i class="fas fa-moon"></i></div>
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