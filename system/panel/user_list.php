<?php
require(__DIR__ . '/../config_session.php');

$load = isset($_POST['load']) ? 1 : 0;
$reset = isset($_POST['reset']) ? (int) $_POST['reset'] : 0;
$roomId = (int) $data['user_roomid'];
$systemBotRank = (int) botRank();
$hiddenRank = 999;
$onlineCutoff = (int) getDelay();
$offlineCutoff = time() - (86400 * 7);
$lazyState = 0;
$lazyMin = 20;

/*
 * Grouping follows CodyChat's real rank model:
 * 91-100: highest staff, 80-90: administration, 70-79: supervision,
 * <=68: members. Rank 69 is the built-in bot rank (botRank() = 69),
 * while room roles 4/5/6 remain independent of global member rank.
 */
$groups = [
    'top' => ['title' => 'الطاقم الأعلى', 'members' => '', 'count' => 0],
    'admin' => ['title' => 'طاقم الإدارة', 'members' => '', 'count' => 0],
    'supervisor' => ['title' => 'طاقم الإشراف', 'members' => '', 'count' => 0],
    'members' => ['title' => 'الأعضاء المتصلون الآن', 'members' => '', 'count' => 0],
    'bots' => ['title' => 'بوتات النظام', 'members' => '', 'count' => 0],
];

$onAirHtml = '';
$onAirCount = 0;
$offlineHtml = '';
$offlineCount = 0;
$totalOnline = 0;
$seenOnlineIds = [];

$selectFields = "user_id, user_name, user_color, user_font, user_rank, user_level,
    user_dj, user_onair, user_join, user_sex, user_age, user_relation, user_tumb,
    user_cover, user_status, country, user_ghost, user_mute, user_rmute,
    user_mmute, room_mute, last_action, user_bot, user_role, user_mood,
    sshare, lshare, ashare, user_auth";

$dataList = $mysqli->query("\n    SELECT $selectFields\n    FROM `boom_users`\n    WHERE `user_roomid` = '$roomId'\n      AND ((`last_action` > '$onlineCutoff' AND `user_status` != 99) OR `user_bot` = 1)\n    ORDER BY `user_rank` DESC, `user_level` DESC, `user_role` DESC, `user_name` ASC\n");

$offlineList = false;
if ((int) $setting['max_offcount'] > 0) {
    $offlineLimit = max(0, (int) $setting['max_offcount']);
    $offlineList = $mysqli->query("\n        SELECT $selectFields\n        FROM `boom_users`\n        WHERE `user_roomid` = '$roomId'\n          AND `last_action` > '$offlineCutoff'\n          AND `last_action` < '$onlineCutoff'\n          AND `user_status` != 99\n          AND `user_rank` != 0\n          AND `user_rank` != '$systemBotRank'\n          AND `user_rank` != '$hiddenRank'\n          AND `user_bot` = 0\n        ORDER BY `user_rank` DESC, `user_level` DESC, `last_action` DESC, `user_name` ASC\n        LIMIT $offlineLimit\n    ");
}

if ($dataList instanceof mysqli_result) {
    while ($list = $dataList->fetch_assoc()) {
        $memberId = (int) $list['user_id'];
        $rank = (int) $list['user_rank'];
        $isSystemBot = isBot($list) || $rank === $systemBotRank;
        // Invisible and special 'nobody' accounts are not rendered or counted.
        if (!isVisible($list) || $rank === $hiddenRank || $memberId <= 0 || isset($seenOnlineIds[$memberId])) {
            continue;
        }
        $seenOnlineIds[$memberId] = true;
        $totalOnline++;

        $render = static function (array $member) use (&$lazyState, $lazyMin): string {
            $useLazy = $lazyState >= $lazyMin;
            $lazyState++;
            return (string) createUserlist($member, $useLazy, true);
        };

        if ((int) $list['user_dj'] === 1 && (int) $list['user_onair'] === 1 && !$isSystemBot) {
            $onAirHtml .= $render($list);
            $onAirCount++;
            continue;
        }

        $roomRole = (int) $list['user_role'];

        if ($isSystemBot) {
            $bucket = 'bots';
        } elseif ($rank >= 91 && $rank <= 100) {
            $bucket = 'top';
        } elseif ($rank >= 80 && $rank <= 90) {
            $bucket = 'admin';
        } elseif (($rank >= 70 && $rank <= 79) || in_array($roomRole, [4, 5, 6], true)) {
            // Room moderator/admin/owner roles are sourced from user_role,
            // not inferred from names and not confused with global rank.
            $bucket = 'supervisor';
        } elseif ($rank <= 68 && $rank >= 0) {
            $bucket = 'members';
        } else {
            // Unknown/custom rank: keep visible in a safe, non-staff bucket.
            $bucket = 'members';
        }

        $groups[$bucket]['members'] .= $render($list);
        $groups[$bucket]['count']++;
    }
}

if ($offlineList instanceof mysqli_result) {
    while ($offList = $offlineList->fetch_assoc()) {
        $offlineHtml .= createUserlist($offList, $lazyState >= $lazyMin, true);
        $lazyState++;
        $offlineCount++;
    }
}

if ($dataList instanceof mysqli_result) {
    $dataList->free();
}
if ($offlineList instanceof mysqli_result) {
    $offlineList->free();
}
mysqli_close($mysqli);

start();
?>
<style>
#container_user{padding:12px 10px 18px;background:#f4f4f9;color:#1e2430;font-family:Almarai,Arial,sans-serif}
#container_user .visual-effects-container{display:none}
#container_user .user_count{display:flex;align-items:center;justify-content:center;gap:8px;width:max-content;max-width:100%;margin:0 auto 14px;padding:9px 16px;border:1px solid rgba(109,40,217,.16);border-radius:14px;background:linear-gradient(135deg,#5a2aa8 0%,#6d28d9 55%,#8b5cf6 100%);box-shadow:0 8px 22px rgba(91,42,168,.20);color:#fff;font-size:13px;font-weight:700}
#container_user .user_count .ucount{display:inline-flex;align-items:center;justify-content:center;min-width:27px;height:25px;padding:0 8px;border:1px solid rgba(255,255,255,.35);border-radius:9px;background:rgba(255,255,255,.18);color:#fff;font-variant-numeric:tabular-nums}
#container_user .cody-section{margin:0 0 12px}
#container_user .cody-section-heading{position:relative;overflow:hidden;display:flex;align-items:center;gap:9px;min-height:38px;margin:12px 0 7px;padding:8px 11px;border:1px solid var(--section-border,#e4dcf5);border-radius:12px;background:var(--section-bg,#f8f3ff);color:var(--section-text,#5b2da5);font-size:12px;font-weight:800}
#container_user .cody-section-heading .section-icon{display:inline-flex;align-items:center;justify-content:center;width:25px;height:25px;border-radius:8px;background:rgba(255,255,255,.8);font-size:13px}
#container_user .cody-section-heading .section-count{margin-inline-start:auto;min-width:24px;height:23px;padding:0 7px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;background:rgba(255,255,255,.78);font-size:11px;font-weight:800;font-variant-numeric:tabular-nums}
#container_user .cody-section-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(94px,1fr));gap:7px;margin:0;padding:0}
#container_user .cody-section-list .user_item{min-width:0;margin:0;border:1px solid #e6e8ef;border-radius:13px;background:#fff;box-shadow:0 3px 10px rgba(31,36,48,.045);overflow:hidden;transition:transform .15s ease,border-color .15s ease,box-shadow .15s ease}
#container_user .cody-section-list .user_item:active{transform:scale(.975)}
#container_user .cody-section-list .user_item .user_item_data{min-width:0}
#container_user .cody-section-list .user_item .username{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-family:Almarai,Arial,sans-serif;font-size:11px;font-weight:700}
#container_user .cody-section-list .user_item .list_mood{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-family:Almarai,Arial,sans-serif;font-size:9px}
#container_user .cody-section-list .user_item .user_item_icon{max-width:22px}
#container_user .cody-section-list .user_item.offline{opacity:.72;filter:saturate(.65)}
#container_user .cody-empty-state{padding:14px 10px;border:1px dashed #d8dbe5;border-radius:12px;background:#fff;color:#8991a2;text-align:center;font-size:11px}
#container_user .section-top{--section-bg:#fff0f3;--section-border:#f5cbd5;--section-text:#bd3153}
#container_user .section-admin{--section-bg:#fff8e8;--section-border:#f4e1b3;--section-text:#99620c}
#container_user .section-supervisor{--section-bg:#eef5ff;--section-border:#d5e4fa;--section-text:#2863a8}
#container_user .section-members{--section-bg:#effbf5;--section-border:#cfeee0;--section-text:#16815c}
#container_user .section-onair{--section-bg:#f8efff;--section-border:#e8d7f7;--section-text:#8241a8}
#container_user .section-onair:after{content:"";position:absolute;inset:-20% auto -20% -35%;width:24%;background:linear-gradient(90deg,transparent,rgba(255,255,255,.62),transparent);transform:skewX(-20deg);animation:onairSweep 3.6s ease-in-out infinite;pointer-events:none}
#container_user .onair-equalizer{display:inline-flex;align-items:center;gap:2px;height:19px;margin-inline-start:3px}
#container_user .onair-equalizer i{display:block;width:3px;height:6px;border-radius:4px;background:#a34fca;animation:onairBars .8s ease-in-out infinite alternate}
#container_user .onair-equalizer i:nth-child(2){height:13px;animation-delay:.16s}
#container_user .onair-equalizer i:nth-child(3){height:9px;animation-delay:.3s}
#container_user .onair-equalizer i:nth-child(4){height:15px;animation-delay:.45s}
#container_user .section-bots{--section-bg:#f2f3f6;--section-border:#e0e2e8;--section-text:#616b7b}
#container_user .section-offline{--section-bg:#f1f2f4;--section-border:#e1e3e8;--section-text:#697180}
@media(min-width:600px){#container_user .cody-section-list{grid-template-columns:repeat(auto-fill,minmax(106px,1fr));gap:9px}}
@keyframes onairBars{to{transform:scaleY(.45);opacity:.58}}
@keyframes onairSweep{0%,18%{left:-35%}72%,100%{left:120%}}
@media(prefers-reduced-motion:reduce){#container_user .cody-section-list .user_item{transition:none}#container_user .onair-equalizer i,#container_user .section-onair:after{animation:none}}
</style>

<div class="pad10" id="container_user">
    <div class="user_count">
        <span>المتصلون الآن</span>
        <span class="ucount"><?php echo (int) $totalOnline; ?></span>
    </div>

    <?php if ($onAirCount > 0) { ?>
    <section class="cody-section">
        <div class="cody-section-heading section-onair"><span class="section-icon"><i class="fa fa-headphones"></i></span><span>على الهواء</span><span class="onair-equalizer" aria-hidden="true"><i></i><i></i><i></i><i></i></span><span class="section-count"><?php echo $onAirCount; ?></span></div>
        <div class="cody-section-list onairdj_user"><?php echo $onAirHtml; ?></div>
    </section>
    <?php } ?>

    <?php foreach (['top', 'admin', 'supervisor'] as $key) { ?>
        <?php if ($groups[$key]['count'] > 0) { ?>
        <section class="cody-section">
            <div class="cody-section-heading section-<?php echo $key === 'top' ? 'top' : ($key === 'admin' ? 'admin' : 'supervisor'); ?>">
                <span class="section-icon"><i class="fa <?php echo $key === 'top' ? 'fa-crown' : ($key === 'admin' ? 'fa-user-shield' : 'fa-user-check'); ?>"></i></span>
                <span><?php echo $groups[$key]['title']; ?></span>
                <span class="section-count"><?php echo (int) $groups[$key]['count']; ?></span>
            </div>
            <div class="cody-section-list"><?php echo $groups[$key]['members']; ?></div>
        </section>
        <?php } ?>
    <?php } ?>

    <section class="cody-section">
        <div class="cody-section-heading section-members">
            <span class="section-icon"><i class="fa fa-users"></i></span>
            <span>الأعضاء المتصلون الآن</span>
            <span class="section-count"><?php echo (int) $groups['members']['count']; ?></span>
        </div>
        <?php if ($groups['members']['count'] > 0) { ?>
            <div class="cody-section-list"><?php echo $groups['members']['members']; ?></div>
        <?php } else { ?>
            <div class="cody-empty-state">لا يوجد أعضاء متصلون حالياً</div>
        <?php } ?>
    </section>

    <?php if ($groups['bots']['count'] > 0) { ?>
    <section class="cody-section">
        <div class="cody-section-heading section-bots"><span class="section-icon"><i class="fa fa-robot"></i></span><span>بوتات النظام</span><span class="section-count"><?php echo (int) $groups['bots']['count']; ?></span></div>
        <div class="cody-section-list"><?php echo $groups['bots']['members']; ?></div>
    </section>
    <?php } ?>

    <?php if ($offlineCount > 0) { ?>
    <section class="cody-section">
        <div class="cody-section-heading section-offline"><span class="section-icon"><i class="fa fa-power-off"></i></span><span>غير متصل</span><span class="section-count"><?php echo $offlineCount; ?></span></div>
        <div class="cody-section-list offline_user"><?php echo $offlineHtml; ?></div>
    </section>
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