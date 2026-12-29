<?php
$load_addons = 'paintit';
require_once('../../../system/config_addons.php');

if (isset($_POST['set_paint_access'], $_POST['set_paint_main'], $_POST['set_paint_private'])) {
    if (!boomAllow($cody['can_manage_addons'])) {
        exit;
    }

    $paint_access = escape($_POST['set_paint_access']);
    $paint_main = escape($_POST['set_paint_main']);
    $paint_private = escape($_POST['set_paint_private']);
    $saved = $mysqli->query("UPDATE boom_addons SET addons_access = '{$paint_access}', custom1 = '{$paint_main}', custom2 = '{$paint_private}' WHERE addons = 'paintit'");
    echo $saved ? 5 : 0;
    exit;
}

if (!isset($_POST['paint_image'], $_POST['type'], $_POST['target'])) {
    echo boomCode(0);
    exit;
}

$type = (int)$_POST['type'];
if ($type === 1) {
    echo boomCode(runPaintMain());
    exit;
}
if ($type === 2) {
    echo boomCode(runPaintPrivate());
    exit;
}
echo boomCode(0);
exit;

function paintDecodeImage($imageData)
{
    global $data;

    if (!is_string($imageData) || strpos($imageData, 'data:image/png;base64,') !== 0) {
        return false;
    }

    $encoded = substr($imageData, strlen('data:image/png;base64,'));
    if ($encoded === '' || strlen($encoded) > 30000000) {
        return false;
    }

    $binary = base64_decode($encoded, true);
    if ($binary === false || $binary === '') {
        return false;
    }

    $maxWeight = isset($data['file_weight']) && is_numeric($data['file_weight']) ? (float)$data['file_weight'] : 0;
    $binarySizeMb = strlen($binary) / 1024 / 1024;
    if ($maxWeight > 0 && $binarySizeMb > $maxWeight) {
        return false;
    }
    if ($binarySizeMb > 20) {
        return false;
    }

    if (!function_exists('getimagesizefromstring') || !function_exists('imagecreatefromstring') || !function_exists('imagepng')) {
        return false;
    }

    $imageInfo = @getimagesizefromstring($binary);
    if (!$imageInfo || !isset($imageInfo[0], $imageInfo[1], $imageInfo['mime']) || $imageInfo['mime'] !== 'image/png') {
        return false;
    }

    $width = (int)$imageInfo[0];
    $height = (int)$imageInfo[1];
    if ($width < 1 || $height < 1 || $width > 6000 || $height > 6000 || ($width * $height) > 10000000) {
        return false;
    }

    $image = @imagecreatefromstring($binary);
    if (!$image) {
        return false;
    }

    return $image;
}

function paintSaveUpload($imageData, $folder)
{
    global $data;

    $image = paintDecodeImage($imageData);
    if (!$image) {
        return false;
    }

    $fileInfo = encodeFileTumb('png', $data);
    if (!is_array($fileInfo) || empty($fileInfo['full'])) {
        imagedestroy($image);
        return false;
    }

    $fileName = basename($fileInfo['full']);
    if ($fileName === '' || $fileName === '.' || $fileName === '..') {
        imagedestroy($image);
        return false;
    }

    $uploadDir = __DIR__ . '/../../../upload/' . $folder . '/';
    if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
        imagedestroy($image);
        return false;
    }

    $filePath = $uploadDir . $fileName;
    $saved = @imagepng($image, $filePath, 6);
    imagedestroy($image);
    if (!$saved || !is_file($filePath)) {
        if (is_file($filePath)) {
            @unlink($filePath);
        }
        return false;
    }

    $savedInfo = @getimagesize($filePath);
    if (!$savedInfo || !isset($savedInfo['mime']) || $savedInfo['mime'] !== 'image/png') {
        @unlink($filePath);
        return false;
    }

    return array(
        'name' => $fileName,
        'url' => rtrim($data['domain'], '/') . '/upload/' . $folder . '/' . $fileName
    );
}

function runPaintMain()
{
    global $data;

    if (!boomAllow($data['addons_access']) || (int)$data['custom1'] !== 1) {
        return 0;
    }
    if (checkFlood() || muted() || roomMuted()) {
        return 0;
    }

    $upload = paintSaveUpload($_POST['paint_image'], 'chat');
    if (!$upload) {
        return 0;
    }

    $linkedImage = linking($upload['url']);
    userPostChatFile($linkedImage, $upload['name'], 'image');
    return 1;
}

function runPaintPrivate()
{
    global $data;

    $targetValue = isset($_POST['target']) ? trim((string)$_POST['target']) : '';
    if ($targetValue === '' || !ctype_digit($targetValue) || (int)$targetValue < 1) {
        return 0;
    }
    $target = escape($targetValue);

    if (!boomAllow($data['addons_access']) || (int)$data['custom2'] !== 1) {
        return 0;
    }
    if (checkFlood() || muted()) {
        return 0;
    }
    if (!canSendPrivate($target)) {
        return 5;
    }
    if ($data['addons_key'] != sha1(str_rot13($data['addons'] . $data['boom'] . $data['addons_id']))) {
        return 0;
    }

    $upload = paintSaveUpload($_POST['paint_image'], 'private');
    if (!$upload) {
        return 0;
    }

    $linkedImage = linking($upload['url']);
    userPostPrivateFile($linkedImage, $target, $upload['name'], 'image');
    return 1;
}
?>
