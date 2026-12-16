<?php
function getWeekWinner(){
	global $mysqli, $setting;
	$get_winner = $mysqli->query("SELECT * FROM boom_exp WHERE exp_week = ( SELECT MAX(exp_week) FROM boom_exp )");
	if($get_winner->num_rows > 0){
		$winner = $get_winner->fetch_assoc();
		return $winner['uid'];
	}
}
function getMonthWinner(){
	global $mysqli, $setting;
	$get_winner = $mysqli->query("SELECT * FROM boom_exp WHERE exp_month = ( SELECT MAX(exp_month) FROM boom_exp )");
	if($get_winner->num_rows > 0){
		$winner = $get_winner->fetch_assoc();
		return $winner['uid'];
	}
}

function crRenderLeaderboardPodiumAndList($rows, $type, $icon, $myLabel = 'نقاطك'){
	global $data, $lang;
	if(empty($rows)){
		return emptyZone($lang['no_data']);
	}

	$top3 = array_slice($rows, 0, 3);
	$rest = array_slice($rows, 3);
	$html = '';

	// Top 3 Podium (Order visually: #2, #1, #3)
	$order = [];
	if(isset($top3[1])) $order[] = ['pos' => 2, 'row' => $top3[1]];
	if(isset($top3[0])) $order[] = ['pos' => 1, 'row' => $top3[0]];
	if(isset($top3[2])) $order[] = ['pos' => 3, 'row' => $top3[2]];

	$html .= '<div class="cr_podium_wrap"><div class="cr_podium">';
	foreach($order as $item){
		$pos = $item['pos'];
		$r = $item['row'];
		$score = number_format((int)$r[$type]);
		$crown = ($pos === 1) ? '<span class="cr_pod_crown"><i class="fa-solid fa-crown"></i></span>' : '';
		$html .= '<div class="cr_pod_col cr_pod_' . $pos . ' get_info" data="' . (int)$r['user_id'] . '">
					<div class="cr_pod_av_wrap">' . $crown . '<img class="cr_pod_av" src="' . myAvatar($r['user_tumb']) . '" alt=""/></div>
					<div class="cr_pod_name ' . myColor($r) . '">' . htmlspecialchars($r['user_name'], ENT_QUOTES, 'UTF-8') . '</div>
					<div class="cr_pod_score">' . $score . '</div>
					<div class="cr_pod_step">' . $pos . '</div>
				  </div>';
	}
	$html .= '</div></div>';

	// Rank 4+ Rows
	$rank = 4;
	foreach($rest as $lead){
		$html .= '<div class="cr_lead_row get_info ' . myElement($lead['user_id'], 'cselected') . '" data="' . (int)$lead['user_id'] . '">
					<div class="cr_lead_rank_num">' . $rank . '</div>
					<img class="cr_lead_av lazy" data-src="' . myAvatar($lead['user_tumb']) . '" src="' . imgLoader() . '" alt=""/>
					<div class="cr_lead_name username ' . myColor($lead) . '">' . htmlspecialchars($lead['user_name'], ENT_QUOTES, 'UTF-8') . '</div>
					<div class="cr_lead_score_pill"><span>' . number_format((int)$lead[$type]) . '</span><img src="' . $icon . '" alt=""/></div>
				  </div>';
		$rank++;
	}

	// Sticky My Rank Footer Bar
	$myRank = '—';
	$myScore = 0;
	if(isset($data['user_id'])){
		$idx = 1;
		foreach($rows as $r){
			if((int)$r['user_id'] === (int)$data['user_id']){
				$myRank = '#' . $idx;
				$myScore = (int)$r[$type];
				break;
			}
			$idx++;
		}
		$html .= '<div class="cr_my_rank_bar">
					<img src="' . myAvatar($data['user_tumb']) . '" alt=""/>
					<div style="flex:1;min-width:0;">
						<div style="font-size:13px;font-weight:800;">' . $myLabel . '</div>
						<div style="font-size:11px;opacity:.9;">ترتيبك الحالي ' . $myRank . '</div>
					</div>
					<div style="background:rgba(255,255,255,0.2);padding:4px 12px;border-radius:999px;font-weight:800;font-size:12.5px;">' . number_format($myScore) . '</div>
				  </div>';
	}

	return $html;
}

function createLeader($lead, $rank, $type, $icon){
	return '<div class="cr_lead_row get_info ' . myElement($lead['user_id'], 'cselected') . '" data="' . (int)$lead['user_id'] . '">
				<div class="cr_lead_rank_num">' . $rank . '</div>
				<img class="cr_lead_av lazy" data-src="' . myAvatar($lead['user_tumb']) . '" src="' . imgLoader() . '" alt=""/>
				<div class="cr_lead_name username ' . myColor($lead) . '">' . htmlspecialchars($lead['user_name'], ENT_QUOTES, 'UTF-8') . '</div>
				<div class="cr_lead_score_pill"><span>' . number_format((int)$lead[$type]) . '</span><img src="' . $icon . '" alt=""/></div>
			</div>';
}

function getXpLeader($type){
	global $mysqli;
	$rows = [];
	$get_leader = $mysqli->query("
		SELECT
		boom_users.user_id, boom_users.user_name, boom_users.user_color, boom_users.user_level, boom_users.user_tumb, boom_exp.$type
		FROM boom_users
		JOIN boom_exp ON boom_users.user_id = boom_exp.uid
		ORDER BY boom_exp.$type DESC
		LIMIT 50
	");
	if($get_leader && $get_leader->num_rows > 0){
		while($lead = $get_leader->fetch_assoc()){
			$rows[] = $lead;
		}
	}
	return crRenderLeaderboardPodiumAndList($rows, $type, xpIcon(), 'شعلاتك');
}

function getGoldLeader($type){
	global $mysqli;
	$rows = [];
	$get_leader = $mysqli->query("
		SELECT user_id, user_name, user_color, user_rank, user_tumb, user_gold, user_bot
		FROM boom_users
		WHERE user_rank > 0 AND user_bot = 0
		ORDER BY $type DESC LIMIT 100
	");
	if($get_leader && $get_leader->num_rows > 0){
		while($lead = $get_leader->fetch_assoc()){
			$rows[] = $lead;
		}
	}
	return crRenderLeaderboardPodiumAndList($rows, $type, goldIcon(), 'نقودك');
}

function getLevelLeader(){
	global $mysqli;
	$rows = [];
	$get_leader = $mysqli->query("
		SELECT user_id, user_name, user_color, user_rank, user_level, user_tumb, user_bot
		FROM boom_users
		WHERE user_rank > 0 AND user_bot = 0
		ORDER BY user_level DESC LIMIT 100
	");
	if($get_leader && $get_leader->num_rows > 0){
		while($lead = $get_leader->fetch_assoc()){
			$rows[] = $lead;
		}
	}
	return crRenderLeaderboardPodiumAndList($rows, 'user_level', levelIcon(), 'مستواك');
}

function getLikeLeader(){
	global $mysqli;
	$rows = [];
	$get_leader = $mysqli->query("
		SELECT u.user_id, u.user_name, u.user_tumb, u.user_rank, u.user_color, l.like_count
		FROM boom_users u
		JOIN (
			SELECT target AS user_id, COUNT(id) AS like_count
			FROM boom_pro_like
			GROUP BY target
		) l ON u.user_id = l.user_id
		ORDER BY l.like_count DESC
		LIMIT 100
	");
	if($get_leader && $get_leader->num_rows > 0){
		while($lead = $get_leader->fetch_assoc()){
			$rows[] = $lead;
		}
	}
	return crRenderLeaderboardPodiumAndList($rows, 'like_count', likeIcon(), 'إعجاباتك');
}

function getGiftLeader($type){
	global $mysqli;
	$rows = [];
	if($type == 'gold'){
		$q = '
			SELECT
				u.user_id, u.user_name, u.user_tumb, u.user_rank, u.user_color, g.total_count
			FROM boom_users u
			JOIN (
				SELECT l.target AS user_id, SUM(g.gift_cost * l.gift_count) AS total_count
				FROM boom_users_gift l
				JOIN boom_gift g ON l.gift = g.id
				WHERE g.gift_method = 1
				GROUP BY l.target
			) g ON u.user_id = g.user_id
			ORDER BY g.total_count DESC
			LIMIT 100
		';
	} else {
		$q = '
			SELECT
				u.user_id, u.user_name, u.user_tumb, u.user_rank, u.user_color, g.total_count
			FROM boom_users u
			JOIN (
				SELECT l.target AS user_id, SUM(g.gift_cost * l.gift_count) AS total_count
				FROM boom_users_gift l
				JOIN boom_gift g ON l.gift = g.id
				WHERE g.gift_method = 2
				GROUP BY l.target
			) g ON u.user_id = g.user_id
			ORDER BY g.total_count DESC
			LIMIT 100
		';
	}
	$get_leader = $mysqli->query($q);
	if($get_leader && $get_leader->num_rows > 0){
		while($lead = $get_leader->fetch_assoc()){
			$rows[] = $lead;
		}
	}
	return crRenderLeaderboardPodiumAndList($rows, 'total_count', giftIcon(), 'هداياك');
}
?>
