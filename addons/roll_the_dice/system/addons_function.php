<?php
if (!function_exists('rollTheDice')) {
    function rollTheDice($targetId) {
        global $data, $addons, $mysqli, $lang;
        $targetId = (int)$targetId;
        $actorId = (int)$data['user_id'];
        if ($targetId < 1 || $targetId === $actorId) return false;

        $stmt = $mysqli->prepare('SELECT user_id, user_name, user_roomid FROM boom_users WHERE user_id = ? LIMIT 1');
        if (!$stmt) return false;
        $stmt->bind_param('i', $targetId);
        $stmt->execute();
        $res = $stmt->get_result();
        $target = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        if (!$target || (int)$target['user_roomid'] !== (int)$data['user_roomid']) {
            echo '1';
            return false;
        }

        $mine = 0;
        $theirs = 0;
        $scoreStmt = $mysqli->prepare('SELECT SUM(CASE WHEN winner = ? THEN 1 ELSE 0 END) AS mine, SUM(CASE WHEN winner = ? THEN 1 ELSE 0 END) AS theirs FROM boom_dicegame_scores WHERE (winner = ? AND looser = ?) OR (winner = ? AND looser = ?)');
        if ($scoreStmt) {
            $scoreStmt->bind_param('iiiiii', $actorId, $targetId, $actorId, $targetId, $targetId, $actorId);
            $scoreStmt->execute();
            $scoreRes = $scoreStmt->get_result();
            if ($scoreRes && ($scoreRow = $scoreRes->fetch_assoc())) {
                $mine = (int)$scoreRow['mine'];
                $theirs = (int)$scoreRow['theirs'];
            }
            $scoreStmt->close();
        }

        $myDice = random_int(1, 6);
        $theirDice = random_int(1, 6);
        $username = htmlspecialchars((string)$target['user_name'], ENT_QUOTES, 'UTF-8');
        $myname = htmlspecialchars((string)$data['user_name'], ENT_QUOTES, 'UTF-8');
        $rollLabel = htmlspecialchars((string)($lang['rolled_the_dice'] ?? 'ألقى النرد'), ENT_QUOTES, 'UTF-8');
        $winnerLabel = htmlspecialchars((string)($lang['dice_winner'] ?? 'الفائز هو'), ENT_QUOTES, 'UTF-8');
        $diceHtml = '<b>'.$myname.'</b>: <img src="addons/roll_the_dice/files/images/'.$myDice.'.png" height="18" width="18" alt="'.$myDice.'"><br>';
        $diceHtml .= '<b>'.$username.'</b>: <img src="addons/roll_the_dice/files/images/'.$theirDice.'.png" height="18" width="18" alt="'.$theirDice.'"><br><br>';

        if ($myDice > $theirDice) {
            $mine++;
            $winnerId = $actorId;
            $loserId = $targetId;
            $result = '<b>'.$myname.'</b> '.$winnerLabel.' <i class="fa fa-trophy" style="color:goldenrod"></i>';
        } elseif ($myDice < $theirDice) {
            $theirs++;
            $winnerId = $targetId;
            $loserId = $actorId;
            $result = '<b>'.$username.'</b> '.$winnerLabel.' <i class="fa fa-trophy" style="color:goldenrod"></i>';
        } else {
            $winnerId = 0;
            $loserId = 0;
            $result = htmlspecialchars((string)($lang['dice_same_number'] ?? 'تعادل'), ENT_QUOTES, 'UTF-8');
        }

        if ($winnerId > 0) {
            $insert = $mysqli->prepare('INSERT INTO boom_dicegame_scores (winner, looser) VALUES (?, ?)');
            if ($insert) {
                $insert->bind_param('ii', $winnerId, $loserId);
                $insert->execute();
                $insert->close();
            }
        }
        $scoreHtml = '';
        if ((int)$addons['custom3'] === 1) {
            $scoreHtml = '<br><br>'.htmlspecialchars((string)($lang['score'] ?? 'النتيجة'), ENT_QUOTES, 'UTF-8').': '.$mine.' - '.$theirs.' ('.$myname.' - '.$username.')';
        }
        userPostChat($diceHtml.$result.$scoreHtml);
        return true;
    }
}
