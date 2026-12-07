<?php
/** Compatibility API consumed by the optional frame item in APS Store.
 * Photo-frame administration and ownership remain inside AA_photo_frame.
 */
require_once __DIR__ . '/addons_function.php';
if (!function_exists('aaEnsureFrameSchema')) {
    function aaEnsureFrameSchema() { aaFrameEnsureSchema(); }
}
if (!function_exists('aaSafeFrame')) {
    function aaSafeFrame($name) {
        $safe = aaFrameSafeName($name);
        if ($safe === '') return false;
        return in_array($safe, aaFrameList(), true) ? $safe : false;
    }
}
if (!function_exists('aaFrameFiles')) {
    function aaFrameFiles() { return aaFrameList(); }
}
if (!function_exists('aaFrameImageUrl')) {
    function aaFrameImageUrl($frame) {
        $safe = aaFrameSafeName($frame);
        if ($safe === '' || !is_file(aaFrameDirectory() . $safe)) return '';
        return 'addons/AA_photo_frame/files/frame/' . rawurlencode($safe);
    }
}
if (!function_exists('aaFrameLockedUser')) {
    function aaFrameLockedUser($userId) {
        global $mysqli, $data;
        $userId = (int)$userId;
        if ($userId < 1) return false;
        $rank = 0;
        if (isset($data['user_id']) && (int)$data['user_id'] === $userId) {
            $rank = (int)($data['user_rank'] ?? 0);
        } else {
            $stmt = $mysqli->prepare('SELECT user_rank FROM boom_users WHERE user_id = ? LIMIT 1');
            if (!$stmt) return false;
            $stmt->bind_param('i', $userId);
            if ($stmt->execute()) {
                $stmt->bind_result($rankValue);
                if ($stmt->fetch()) $rank = (int)$rankValue;
            }
            $stmt->close();
        }
        if ($rank < 1) return false;
        foreach (aaFrameGetRules() as $rule) {
            $places = $rule['rank_places'][(string)$rank] ?? array();
            if (is_array($places) && in_array('profile', $places, true)) return true;
        }
        return false;
    }
}
