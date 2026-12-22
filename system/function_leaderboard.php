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

function crLeaderboardThemeCss(){
	static $rendered = false;
	if($rendered){
		return '';
	}
	$rendered = true;
	return '<style class="cr_lb_theme_css">
.cr_lb_wrap .cr_podium_wrap{position:relative;border-radius:18px;padding:22px 10px 0;margin-bottom:14px;overflow:hidden;border:1px solid var(--cr-border,#ebe8f1)}
.cr_lb_wrap .cr_pod_score{display:inline-flex;align-items:center;justify-content:center;font-size:11.5px;font-weight:800;margin:4px 0 8px;padding:2px 11px;border-radius:999px;line-height:1.4}
.cr_lb_wrap .cr_pod_step{display:flex;align-items:center;justify-content:center;font-weight:900;font-size:22px;color:#fff;width:100%}
.cr_lb_wrap .cr_pod_1 .cr_pod_step{height:92px}
.cr_lb_wrap .cr_pod_2 .cr_pod_step{height:68px}
.cr_lb_wrap .cr_pod_3 .cr_pod_step{height:52px}
.cr_lb_wrap .cr_my_rank_bar{position:sticky;bottom:0;z-index:2;border-radius:14px;padding:9px 12px;display:flex;align-items:center;gap:10px;margin-top:12px;direction:rtl;color:#fff}
.cr_lb_wrap .cr_my_rank_score{background:rgba(255,255,255,0.22);padding:4px 12px;border-radius:999px;font-weight:800;font-size:12.5px}

/* 1. Level (Purple / Indigo / Teal) */
.cr_lb_level .cr_podium_wrap{background:radial-gradient(90% 70% at 50% 100%,rgba(139,92,246,.22),transparent 70%),var(--cr-surface,#fff)}
.cr_lb_level .cr_pod_1 .cr_pod_av{border-color:#7c3aed}
.cr_lb_level .cr_pod_2 .cr_pod_av{border-color:#4f6bed}
.cr_lb_level .cr_pod_3 .cr_pod_av{border-color:#0ea5b7}
.cr_lb_level .cr_pod_1 .cr_pod_step{background:linear-gradient(180deg,#b794f6,#7c3aed)}
.cr_lb_level .cr_pod_2 .cr_pod_step{background:linear-gradient(180deg,#a5b4fc,#4f6bed)}
.cr_lb_level .cr_pod_3 .cr_pod_step{background:linear-gradient(180deg,#7ddde8,#0ea5b7)}
.cr_lb_level .cr_pod_score{color:#fff;clip-path:polygon(14% 0,86% 0,100% 50%,86% 100%,14% 100%,0 50%);border-radius:0;padding:2px 14px}
.cr_lb_level .cr_pod_1 .cr_pod_score{background:linear-gradient(180deg,#b794f6,#7c3aed)}
.cr_lb_level .cr_pod_2 .cr_pod_score{background:linear-gradient(180deg,#a5b4fc,#4f6bed)}
.cr_lb_level .cr_pod_3 .cr_pod_score{background:linear-gradient(180deg,#7ddde8,#0ea5b7)}
.cr_lb_level .cr_lead_score_pill{background:rgba(124,58,237,.11);border-color:rgba(124,58,237,.28);color:#6d28d9}
body.cr_dark .cr_lb_level .cr_lead_score_pill{color:#c4b5fd}
.cr_lb_level .cr_my_rank_bar{background:linear-gradient(135deg,#673ab7,#8e5be0);box-shadow:0 -6px 20px -8px rgba(40,20,80,.45)}

/* 2. Gift (Magenta / Purple / Teal wrapped boxes with gold ribbon) */
.cr_lb_gift .cr_podium_wrap{background:radial-gradient(90% 70% at 50% 100%,rgba(214,5,175,.16),transparent 70%),var(--cr-surface,#fff)}
.cr_lb_gift .cr_pod_1 .cr_pod_av{border-color:#e33bc4}
.cr_lb_gift .cr_pod_2 .cr_pod_av{border-color:#9b6bf2}
.cr_lb_gift .cr_pod_3 .cr_pod_av{border-color:#2cc0cf}
.cr_lb_gift .cr_pod_1 .cr_pod_step{background:linear-gradient(90deg,transparent 42%,#ffd24a 42%,#ffd24a 58%,transparent 58%),linear-gradient(180deg,#e33bc4,#a3128a)}
.cr_lb_gift .cr_pod_2 .cr_pod_step{background:linear-gradient(90deg,transparent 42%,#ffd24a 42%,#ffd24a 58%,transparent 58%),linear-gradient(180deg,#9b6bf2,#6a35d1)}
.cr_lb_gift .cr_pod_3 .cr_pod_step{background:linear-gradient(90deg,transparent 42%,#ffd24a 42%,#ffd24a 58%,transparent 58%),linear-gradient(180deg,#2cc0cf,#0b8796)}
.cr_lb_gift .cr_pod_step_num{background:#fff8e6;color:#8a0d75;padding:1px 9px;border-radius:6px;font-size:15px;transform:rotate(-8deg);box-shadow:0 2px 6px rgba(0,0,0,.22)}
.cr_lb_gift .cr_pod_1 .cr_pod_score{background:linear-gradient(135deg,#a3128a,#e33bc4);color:#fff}
.cr_lb_gift .cr_pod_2 .cr_pod_score{background:linear-gradient(135deg,#6a35d1,#9b6bf2);color:#fff}
.cr_lb_gift .cr_pod_3 .cr_pod_score{background:linear-gradient(135deg,#0b8796,#2cc0cf);color:#fff}
.cr_lb_gift .cr_lead_score_pill{background:rgba(214,5,175,.10);border-color:rgba(214,5,175,.28);color:#a3128a}
body.cr_dark .cr_lb_gift .cr_lead_score_pill{color:#f472b6}
.cr_lb_gift .cr_my_rank_bar{background:linear-gradient(135deg,#a3128a,#e040c8);box-shadow:0 -6px 20px -8px rgba(120,10,100,.5)}

/* 3. Gold (Joined Metallic Gold Podium) */
.cr_lb_gold .cr_podium_wrap{background:radial-gradient(90% 70% at 50% 100%,rgba(245,197,66,.24),transparent 70%),var(--cr-surface,#fff)}
.cr_lb_gold .cr_podium{gap:0}
.cr_lb_gold .cr_pod_av{border-color:#eab308}
.cr_lb_gold .cr_pod_step{color:#8f5d00;text-shadow:0 1px 0 rgba(255,255,255,.55);box-shadow:inset 0 5px 0 rgba(255,255,255,.45)}
.cr_lb_gold .cr_pod_1 .cr_pod_step{background:linear-gradient(180deg,#ffd24a,#f0b02a 58%,#c98a0c);border-radius:10px 10px 0 0}
.cr_lb_gold .cr_pod_2 .cr_pod_step{background:linear-gradient(180deg,#ffdc6e,#f3ba3c 60%,#d2941a);border-radius:0 10px 0 0}
.cr_lb_gold .cr_pod_3 .cr_pod_step{background:linear-gradient(180deg,#ffdc6e,#f3ba3c 60%,#d2941a);border-radius:10px 0 0 0}
.cr_lb_gold .cr_pod_score{background:linear-gradient(135deg,#e0a21c,#f5c542);color:#4a2f00}
.cr_lb_gold .cr_lead_score_pill{background:rgba(245,158,11,.14);border-color:rgba(245,158,11,.35);color:#b45309}
body.cr_dark .cr_lb_gold .cr_lead_score_pill{color:#fcd34d}
.cr_lb_gold .cr_my_rank_bar{background:linear-gradient(135deg,#e0a21c,#f5c542);color:#4a2f00;box-shadow:0 -6px 20px -8px rgba(120,75,0,.45)}
.cr_lb_gold .cr_my_rank_score{background:rgba(255,255,255,.55);color:#4a2f00}

/* 4. Likes (Joined Rose / Crimson Pink Podium) */
.cr_lb_like .cr_podium_wrap{background:radial-gradient(90% 70% at 50% 100%,rgba(255,79,139,.24),transparent 70%),var(--cr-surface,#fff)}
.cr_lb_like .cr_podium{gap:0}
.cr_lb_like .cr_pod_av{border-color:#f53d7c}
.cr_lb_like .cr_pod_step{color:#fff;text-shadow:0 2px 6px rgba(150,10,60,.45)}
.cr_lb_like .cr_pod_1 .cr_pod_step{background:linear-gradient(180deg,#ff6f9f,#f53d7c 58%,#c9184f);border-radius:10px 10px 0 0}
.cr_lb_like .cr_pod_2 .cr_pod_step{background:linear-gradient(180deg,#ff8fb4,#ff5c93 60%,#e3245f);border-radius:0 10px 0 0}
.cr_lb_like .cr_pod_3 .cr_pod_step{background:linear-gradient(180deg,#ff8fb4,#ff5c93 60%,#e3245f);border-radius:10px 0 0 0}
.cr_lb_like .cr_pod_score{background:linear-gradient(135deg,#e3245f,#ff6f91);color:#fff}
.cr_lb_like .cr_lead_score_pill{background:rgba(245,61,124,.12);border-color:rgba(245,61,124,.30);color:#be123c}
body.cr_dark .cr_lb_like .cr_lead_score_pill{color:#fda4af}
.cr_lb_like .cr_my_rank_bar{background:linear-gradient(135deg,#e3245f,#ff6f91);box-shadow:0 -6px 20px -8px rgba(150,20,60,.5)}

/* 5. Ruby / الجواهر (Cohesive Ruby-Coral Podium + Fiery Ruby-Coral Bar) */
.cr_lb_ruby .cr_podium_wrap{background:radial-gradient(90% 70% at 50% 100%,rgba(229,57,80,.22),transparent 70%),var(--cr-surface,#fff)}
.cr_lb_ruby .cr_pod_1 .cr_pod_av{border-color:#e53950}
.cr_lb_ruby .cr_pod_2 .cr_pod_av{border-color:#9aa3b2}
.cr_lb_ruby .cr_pod_3 .cr_pod_av{border-color:#c27a45}
.cr_lb_ruby .cr_pod_1 .cr_pod_step{background:linear-gradient(180deg,#ff7a59 0%,#e53950 100%)}
.cr_lb_ruby .cr_pod_2 .cr_pod_step{background:linear-gradient(180deg,#dfe4ec,#9aa3b2)}
.cr_lb_ruby .cr_pod_3 .cr_pod_step{background:linear-gradient(180deg,#efb689,#c27a45)}
.cr_lb_ruby .cr_pod_score{background:linear-gradient(135deg,#e8431b,#ff8a3d);color:#fff}
.cr_lb_ruby .cr_lead_score_pill{background:rgba(232,67,27,.12);border-color:rgba(232,67,27,.30);color:#c23110}
body.cr_dark .cr_lb_ruby .cr_lead_score_pill{color:#fdba74}
.cr_lb_ruby .cr_my_rank_bar{background:linear-gradient(135deg,#e8431b,#ff8a3d);box-shadow:0 -6px 20px -8px rgba(160,50,10,.5)}

/* 6. XP (Emerald / Sky / Indigo) */
.cr_lb_xp .cr_podium_wrap{background:radial-gradient(90% 70% at 50% 100%,rgba(16,185,129,.20),transparent 70%),var(--cr-surface,#fff)}
.cr_lb_xp .cr_pod_1 .cr_pod_av{border-color:#059669}
.cr_lb_xp .cr_pod_2 .cr_pod_av{border-color:#0284c7}
.cr_lb_xp .cr_pod_3 .cr_pod_av{border-color:#4f46e5}
.cr_lb_xp .cr_pod_1 .cr_pod_step{background:linear-gradient(180deg,#34d399,#059669)}
.cr_lb_xp .cr_pod_2 .cr_pod_step{background:linear-gradient(180deg,#38bdf8,#0284c7)}
.cr_lb_xp .cr_pod_3 .cr_pod_step{background:linear-gradient(180deg,#818cf8,#4f46e5)}
.cr_lb_xp .cr_pod_score{background:linear-gradient(135deg,#059669,#10b981);color:#fff}
.cr_lb_xp .cr_lead_score_pill{background:rgba(16,185,129,.12);border-color:rgba(16,185,129,.30);color:#047857}
body.cr_dark .cr_lb_xp .cr_lead_score_pill{color:#6ee7b7}
.cr_lb_xp .cr_my_rank_bar{background:linear-gradient(135deg,#059669,#10b981);box-shadow:0 -6px 20px -8px rgba(5,150,105,.45)}
</style>';
}

function crRenderLeaderboardPodiumAndList($rows, $type, $icon, $myLabel = 'نقاطك', $theme = 'level'){
	global $data, $lang;
	if(empty($rows)){
		return emptyZone($lang['no_data']);
	}

	$top3 = array_slice($rows, 0, 3);
	$rest = array_slice($rows, 3);
	$themeClass = 'cr_lb_' . preg_replace('/[^a-z0-9_]/', '', strtolower($theme));
	$html = crLeaderboardThemeCss() . '<div class="cr_lb_wrap ' . $themeClass . '">';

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
					<div class="cr_pod_step"><span class="cr_pod_step_num">' . $pos . '</span></div>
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
	$myScore = isset($data[$type]) ? (int)$data[$type] : 0;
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
						<div style="font-size:11px;opacity:.9;">ترتيبك الحالي <bdi>' . $myRank . '</bdi></div>
					</div>
					<div class="cr_my_rank_score">' . number_format($myScore) . '</div>
				  </div>';
	}

	$html .= '</div>';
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
	return crRenderLeaderboardPodiumAndList($rows, $type, xpIcon(), 'شعلاتك', 'xp');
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
	return crRenderLeaderboardPodiumAndList($rows, $type, goldIcon(), 'نقودك', 'gold');
}

function getRubyLeader(){
	global $mysqli;
	$rows = [];
	$get_leader = $mysqli->query("
		SELECT user_id, user_name, user_color, user_rank, user_tumb, user_ruby, user_bot
		FROM boom_users
		WHERE user_rank > 0 AND user_bot = 0
		ORDER BY user_ruby DESC LIMIT 100
	");
	if($get_leader && $get_leader->num_rows > 0){
		while($lead = $get_leader->fetch_assoc()){
			$rows[] = $lead;
		}
	}
	return crRenderLeaderboardPodiumAndList($rows, 'user_ruby', rubyIcon(), 'جواهرك', 'ruby');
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
	return crRenderLeaderboardPodiumAndList($rows, 'user_level', levelIcon(), 'مستواك', 'level');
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
	return crRenderLeaderboardPodiumAndList($rows, 'like_count', likeIcon(), 'إعجاباتك', 'like');
}

function getGiftLeader($type){
	global $mysqli;
	$rows = [];
	if($type == 'count'){
		$q = '
			SELECT
				u.user_id, u.user_name, u.user_tumb, u.user_rank, u.user_color, g.total_count
			FROM boom_users u
			JOIN (
				SELECT l.target AS user_id, SUM(l.gift_count) AS total_count
				FROM boom_users_gift l
				GROUP BY l.target
			) g ON u.user_id = g.user_id
			ORDER BY g.total_count DESC
			LIMIT 100
		';
	} else if($type == 'gold'){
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
	return crRenderLeaderboardPodiumAndList($rows, 'total_count', giftIcon(), 'هداياك', 'gift');
}
?>
