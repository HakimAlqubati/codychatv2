<?php
$load_addons = 'aps_box_xo'; require('../../../system/config_addons.php');
$id = isset($_POST['xo']) ? (int)$_POST['xo'] : (int)($data['user_Xo'] ?? 0);
$xo = getDataXo($id);
if (!$xo || !xoIsParticipant($xo, (int)$data['user_id'])) { echo json_encode(array('error'=>1)); exit; }
$otherId = (int)$xo['tid'] === (int)$data['user_id'] ? (int)$xo['uid'] : (int)$xo['tid'];
$other = $otherId > 0 ? userDetails($otherId) : array(); $winner = !empty($xo['win_id']) ? userDetails((int)$xo['win_id']) : array();
$out = array('id'=>$id,'my'=>$data['user_name'],'user'=>$other['user_name'] ?? 'بانتظار لاعب','A1'=>$xo['A1'],'A2'=>$xo['A2'],'A3'=>$xo['A3'],'A4'=>$xo['A4'],'A5'=>$xo['A5'],'A6'=>$xo['A6'],'A7'=>$xo['A7'],'A8'=>$xo['A8'],'A9'=>$xo['A9'],'turn'=>(int)$xo['turn'],'uid'=>(int)$xo['uid'],'win'=>(int)$xo['win'],'win_user'=>$winner['user_name'] ?? '','my_mark'=>(int)$xo['tid'] === (int)$data['user_id'] ? 'x' : 'o');
header('Content-Type: application/json; charset=utf-8'); echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); exit;
