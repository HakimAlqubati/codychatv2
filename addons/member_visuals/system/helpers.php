<?php
if(!defined('BOOM_PATH')){
    die();
}

function mvAssetUrl($storedFile){
    $storedFile = (string)$storedFile;
    if(preg_match('~^@(frames|colors)/([A-Za-z0-9._-]+)$~', $storedFile, $match)){
        return 'addons/member_visuals/files/' . $match[1] . '/' . rawurlencode($match[2]);
    }
    return $storedFile !== '' ? 'addons/member_visuals/files/uploads/' . rawurlencode(basename($storedFile)) : '';
}

function mvCleanBackgroundValue($raw){
    if(!is_string($raw)){ return false; }
    $value = trim($raw);
    if($value === '' || strlen($value) > 700){ return false; }
    if(preg_match('~[\x00-\x1F\x7F<>{};"\'`\\\\]~u', $value)){ return false; }
    if(!preg_match('/^[A-Za-z0-9#(),.%+\/\-\s]+$/D', $value)){ return false; }
    if(preg_match('/(?:url|var|env|attr|expression|javascript|behavior|binding|image-set|cross-fade|paint)\s*\(/i', $value)){ return false; }
    $depth = 0;
    $length = strlen($value);
    for($i = 0; $i < $length; $i++){
        if($value[$i] === '('){ $depth++; if($depth > 6){ return false; } }
        else if($value[$i] === ')'){ $depth--; if($depth < 0){ return false; } }
    }
    if($depth !== 0){ return false; }
    if(preg_match_all('/([A-Za-z][A-Za-z0-9-]*)\s*\(/', $value, $matches)){
        $allowedFunctions = ['rgb','rgba','hsl','hsla','hwb','lab','lch','oklab','oklch','color','color-mix','linear-gradient','repeating-linear-gradient','radial-gradient','repeating-radial-gradient','conic-gradient','repeating-conic-gradient'];
        foreach($matches[1] as $function){
            if(!in_array(strtolower($function), $allowedFunctions, true)){ return false; }
        }
    }
    if(preg_match_all('/#[A-Za-z0-9]+/', $value, $hexValues)){
        foreach($hexValues[0] as $hex){
            if(!preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $hex)){ return false; }
        }
    }
    return $value;
}

function mvEnsureBundledAssets($mysqli){
    if(!isset($mysqli) || !defined('BOOM_PATH')){ return false; }
    $assets = [
        ['frame', 'owner', '@frames/owner.webp', null, BOOM_PATH . '/addons/member_visuals/files/frames/owner.webp'],
        ['background_color', 'king', '@colors/king.webp', json_encode(['color'=>'linear-gradient(135deg,rgba(255,255,255,.06),rgba(0,0,0,.22))'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), BOOM_PATH . '/addons/member_visuals/files/colors/king.webp'],
    ];
    foreach($assets as $asset){
        if(!is_file($asset[4])){ return false; }
    }
    if(!$mysqli->begin_transaction()){ return false; }
    $select = $mysqli->prepare("SELECT visual_id FROM boom_member_visuals WHERE visual_type = ? AND visual_file = ? LIMIT 1");
    $insert = $mysqli->prepare("INSERT INTO boom_member_visuals (visual_type, visual_name, visual_file, target_rank, places, sizes, settings, is_active, created_at, updated_at) VALUES (?, ?, ?, 0, NULL, NULL, ?, 0, ?, ?)");
    $ok = (bool)$select && (bool)$insert;
    $now = time();
    if($ok){
        foreach($assets as $asset){
            list($type, $name, $file, $settings) = $asset;
            $select->bind_param('ss', $type, $file);
            if(!$select->execute()){
                $ok = false;
                break;
            }
            $select->store_result();
            $exists = $select->num_rows > 0;
            $select->free_result();
            if($exists){ continue; }
            $insert->bind_param('ssssii', $type, $name, $file, $settings, $now, $now);
            if(!$insert->execute()){
                $ok = false;
                break;
            }
        }
    }
    if($select){ $select->close(); }
    if($insert){ $insert->close(); }
    if(!$ok){
        $mysqli->rollback();
        return false;
    }
    if(!$mysqli->commit()){
        $mysqli->rollback();
        return false;
    }
    return true;
}
?>
