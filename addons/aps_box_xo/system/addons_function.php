<?php
if (!function_exists('getDataXo')) {
    function getDataXo($id) {
        global $mysqli;
        $id = (int)$id;
        if ($id < 1) return array();
        $stmt = $mysqli->prepare('SELECT * FROM ps_box_xo WHERE id = ? LIMIT 1');
        if (!$stmt) return array();
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row ?: array();
    }
}
if (!function_exists('xoIsParticipant')) {
    function xoIsParticipant($game, $userId) {
        $userId = (int)$userId;
        return !empty($game) && ($userId === (int)$game['tid'] || $userId === (int)$game['uid']);
    }
}
if (!function_exists('xoBoardWinner')) {
    function xoBoardWinner($game) {
        $cells = array();
        for ($i = 1; $i <= 9; $i++) $cells[$i] = isset($game['A'.$i]) ? (string)$game['A'.$i] : '';
        $lines = array(array(1,2,3),array(4,5,6),array(7,8,9),array(1,4,7),array(2,5,8),array(3,6,9),array(1,5,9),array(3,5,7));
        foreach ($lines as $line) {
            $v = $cells[$line[0]];
            if (($v === 'x' || $v === 'o') && $v === $cells[$line[1]] && $v === $cells[$line[2]]) return $v;
        }
        foreach ($cells as $v) if ($v === '') return '';
        return 'draw';
    }
}
