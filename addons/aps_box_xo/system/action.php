<?php
$load_addons = 'aps_box_xo';
require('../../../system/config_addons.php');

function xoReply($value) { echo (string)$value; exit; }
function xoUserHasActiveGame($userId) {
    global $mysqli;
    $stmt = $mysqli->prepare('SELECT user_Xo FROM boom_users WHERE user_id = ? LIMIT 1');
    if (!$stmt) return false;
    $stmt->bind_param('i', $userId); $stmt->execute(); $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null; $stmt->close();
    if (!$row) return 0;
    $activeId = (int)$row['user_Xo'];
    if ($activeId > 0) { $active = getDataXo($activeId); if (!$active || (int)$active['win'] !== 0) { xoSetUserGame($userId, 0); return 0; } }
    return $activeId;
}
function xoSetUserGame($userId, $gameId) {
    global $mysqli;
    $stmt = $mysqli->prepare('UPDATE boom_users SET user_Xo = ? WHERE user_id = ?');
    if (!$stmt) return false;
    $stmt->bind_param('ii', $gameId, $userId); $ok = $stmt->execute(); $stmt->close(); return $ok;
}
function xoClearGameUsers($game) {
    $id = (int)$game['id'];
    if ((int)$game['tid'] > 0) xoSetUserGame((int)$game['tid'], 0);
    if ((int)$game['uid'] > 0) xoSetUserGame((int)$game['uid'], 0);
    return true;
}
function xoFinalizeMove($game) {
    global $mysqli;
    $winner = xoBoardWinner($game);
    if ($winner === '') return;
    $win = $winner === 'draw' ? 2 : 1;
    $winId = $winner === 'x' ? (int)$game['tid'] : ($winner === 'o' ? (int)$game['uid'] : 0);
    $stmt = $mysqli->prepare('UPDATE ps_box_xo SET win = ?, win_id = ?, turn = 0 WHERE id = ? AND win = 0');
    if (!$stmt) return;
    $id = (int)$game['id']; $stmt->bind_param('iii', $win, $winId, $id); $stmt->execute(); $changed = $stmt->affected_rows; $stmt->close();
    if ($changed === 1) {
        $winnerUser = $winId ? userDetails($winId) : null;
        $line = $win === 2 ? 'انتهت لعبة XO بالتعادل' : 'الفائز في لعبة XO: ' . htmlspecialchars((string)($winnerUser['user_name'] ?? ''), ENT_QUOTES, 'UTF-8');
        if ((int)$game['type'] === 1) botPostChat((int)$game['tid'], (int)$game['room_id'], $line);
        elseif ((int)$game['tid'] > 0 && (int)$game['uid'] > 0) botPostPrivate((int)$game['tid'], (int)$game['uid'], $line);
    }
}
function xoCanUseAddon() {
    global $addons;
    return boomAllow((int)$addons['addons_access']);
}
function xoMakeMove($gameId, $cell, $actorId) {
    global $mysqli;
    $gameId = (int)$gameId;
    $actorId = (int)$actorId;
    $cell = strtoupper((string)$cell);
    $game = getDataXo($gameId);
    if (!$game || !preg_match('/\AA[1-9]\z/', $cell) || !xoIsParticipant($game, $actorId) || (int)$game['win'] !== 0 || (int)$game['turn'] !== $actorId) return false;
    $symbol = ((int)$game['tid'] === $actorId) ? 'x' : 'o';
    $next = ((int)$game['tid'] === $actorId) ? (int)$game['uid'] : (int)$game['tid'];
    if ($next < 1 || (string)$game[$cell] !== '') return false;
    $stmt = $mysqli->prepare("UPDATE ps_box_xo SET `$cell` = ?, turn = ? WHERE id = ? AND turn = ? AND win = 0 AND `$cell` = ''");
    if (!$stmt) return false;
    $stmt->bind_param('siii', $symbol, $next, $gameId, $actorId);
    $ok = $stmt->execute() && $stmt->affected_rows === 1;
    $stmt->close();
    if (!$ok) return false;
    xoFinalizeMove(getDataXo($gameId));
    return true;
}

if (!xoCanUseAddon()) xoReply('0');
$actor = (int)$data['user_id'];

if (isset($_POST['set_Xo_access'])) {
    if (!canManageAddons()) xoReply('0');
    $rank = (int)$_POST['set_Xo_access'];
    if ($rank < 0 || $rank > 100 || !function_exists('validRank') || !validRank($rank)) xoReply('0');
    $stmt = $mysqli->prepare("UPDATE boom_addons SET addons_access = ? WHERE addons = 'aps_box_xo'");
    if (!$stmt) xoReply('0'); $stmt->bind_param('i', $rank); $ok = $stmt->execute(); $stmt->close();
    if ($ok && function_exists('redisUpdateAddons')) redisUpdateAddons('aps_box_xo');
    xoReply($ok ? '5' : '0');
}

if (isset($_POST['startXO'])) {
    if (xoUserHasActiveGame($actor) > 0) xoReply('0');
    $room = (int)$data['user_roomid']; if ($room < 1) xoReply('0'); $now = time(); $type = 1;
    $stmt = $mysqli->prepare('INSERT INTO ps_box_xo (tid, turn, type, room_id, created_at) VALUES (?, ?, ?, ?, ?)');
    if (!$stmt) xoReply('0'); $stmt->bind_param('iiiii', $actor, $actor, $type, $room, $now); $ok = $stmt->execute(); $id = (int)$mysqli->insert_id; $stmt->close();
    if (!$ok || $id < 1 || !xoSetUserGame($actor, $id)) { if ($id > 0) { $cleanup = $mysqli->prepare('DELETE FROM ps_box_xo WHERE id = ?'); if ($cleanup) { $cleanup->bind_param('i', $id); $cleanup->execute(); $cleanup->close(); } } xoReply('0'); }
    $message = 'بدأ بلعب لعبة جديدة <b onclick="userBoxXO('.$id.','.$actor.');" class="p_Xred">اضغط هنا للانضمام</b> '.htmlspecialchars((string)$data['user_name'], ENT_QUOTES, 'UTF-8');
    botPostChat($actor, $room, $message);
    xoReply((string)$id);
}

if (isset($_POST['startXOPriv'], $_POST['target'])) {
    $target = (int)$_POST['target'];
    if ($target < 1 || $target === $actor || xoUserHasActiveGame($actor) > 0) xoReply('0');
    $targetUser = userDetails($target);
    if (empty($targetUser) || isBot($targetUser) || !canSendPrivate($targetUser) || xoUserHasActiveGame($target) > 0) xoReply('0');
    $room = (int)$targetUser['user_roomid']; $now = time(); $type = 2;
    $stmt = $mysqli->prepare('INSERT INTO ps_box_xo (tid, target_id, turn, type, room_id, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    if (!$stmt) xoReply('0'); $stmt->bind_param('iiiiii', $actor, $target, $actor, $type, $room, $now); $ok = $stmt->execute(); $id = (int)$mysqli->insert_id; $stmt->close();
    if (!$ok || $id < 1 || !xoSetUserGame($actor, $id)) { if ($id > 0) { $cleanup = $mysqli->prepare('DELETE FROM ps_box_xo WHERE id = ?'); if ($cleanup) { $cleanup->bind_param('i', $id); $cleanup->execute(); $cleanup->close(); } } xoReply('0'); }
    $message = htmlspecialchars((string)$data['user_name'], ENT_QUOTES, 'UTF-8').' يدعوك للعب <b onclick="userBoxXO('.$id.','.$actor.');" class="p_Xred">اضغط هنا لقبول اللعب</b>';
    botPostPrivate($actor, $target, $message);
    xoReply('1');
}

if (isset($_POST['startXoUser'], $_POST['id'])) {
    $id = (int)$_POST['id']; $game = getDataXo($id);
    if (!$game || (int)$game['win'] !== 0 || (int)$game['uid'] !== 0 || (int)$game['tid'] === $actor) xoReply('0');
    if ((int)$game['type'] === 1) {
        if ((int)$game['room_id'] !== (int)$data['user_roomid']) xoReply('0');
    } else if ((int)$game['type'] === 2) {
        if ((int)$game['target_id'] !== $actor) xoReply('0');
    } else xoReply('0');
    if (xoUserHasActiveGame($actor) > 0) xoReply('0');
    $stmt = $mysqli->prepare('UPDATE ps_box_xo SET uid = ?, turn = ? WHERE id = ? AND uid = 0 AND win = 0');
    if (!$stmt) xoReply('0'); $stmt->bind_param('iii', $actor, $actor, $id); $ok = $stmt->execute() && $stmt->affected_rows === 1; $stmt->close();
    if (!$ok || !xoSetUserGame($actor, $id)) xoReply('0');
    xoReply('1');
}

if (isset($_POST['saveMoveXo'], $_POST['id'], $_POST['uid']) || isset($_POST['saveMoveXouser'], $_POST['id'], $_POST['uid'])) {
    $id = (int)$data['user_Xo'];
    $ok = xoMakeMove($id, $_POST['id'], $actor);
    xoReply($ok ? '1' : '0');
}

if (isset($_POST['EndGameXo'], $_POST['id'])) {
    $id = (int)$_POST['id']; $game = getDataXo($id);
    if (!$game || !xoIsParticipant($game, $actor)) xoReply('0');
    if ((int)$game['win'] !== 0) xoReply('1');
    $winner = xoBoardWinner($game);
    if ($winner === '') xoReply('0');
    $win = $winner === 'draw' ? 2 : 1;
    $winId = $winner === 'x' ? (int)$game['tid'] : ($winner === 'o' ? (int)$game['uid'] : 0);
    $stmt = $mysqli->prepare('UPDATE ps_box_xo SET win = ?, win_id = ?, turn = 0 WHERE id = ? AND win = 0');
    if (!$stmt) xoReply('0'); $stmt->bind_param('iii', $win, $winId, $id); $ok = $stmt->execute(); $stmt->close();
    if ($ok) {
        $winnerUser = $winId ? userDetails($winId) : null;
        $line = $win === 2 ? 'انتهت لعبة XO بالتعادل' : 'الفائز في لعبة XO: '.htmlspecialchars((string)($winnerUser['user_name'] ?? ''), ENT_QUOTES, 'UTF-8');
        if ((int)$game['type'] === 1) botPostChat((int)$game['tid'], (int)$game['room_id'], $line);
        else botPostPrivate((int)$game['tid'], (int)$game['uid'], $line);
    }
    xoReply($ok ? '1' : '0');
}

if (isset($_POST['EndXO'], $_POST['id'])) {
    $id = (int)$_POST['id']; $game = getDataXo($id);
    if (!$game || (int)$game['tid'] !== $actor || (int)$game['uid'] !== 0 || (int)$game['win'] !== 0) xoReply('0');
    $stmt = $mysqli->prepare('DELETE FROM ps_box_xo WHERE id = ? AND tid = ? AND uid = 0');
    if (!$stmt) xoReply('0'); $stmt->bind_param('ii', $id, $actor); $ok = $stmt->execute(); $stmt->close();
    if ($ok) xoSetUserGame($actor, 0);
    xoReply($ok ? '1' : '0');
}

if (isset($_POST['EndUserXO'], $_POST['id'])) {
    $id = (int)$_POST['id']; $game = getDataXo($id);
    if (!$game || !xoIsParticipant($game, $actor)) xoReply('0');
    xoClearGameUsers($game);
    $stmt = $mysqli->prepare('DELETE FROM ps_box_xo WHERE id = ?');
    if (!$stmt) xoReply('0'); $stmt->bind_param('i', $id); $ok = $stmt->execute(); $stmt->close();
    xoReply($ok ? '1' : '0');
}
xoReply('0');
?>
