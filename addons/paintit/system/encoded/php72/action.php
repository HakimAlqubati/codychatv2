<?php
/*
 * @ https://EasyToYou.eu - IonCube v11 Decoder Online
 * @ PHP 7.2
 * @ Decoder version: 1.0.4
 * @ Release: 01/09/2021
 */

$load_addons = "paintit";
require __DIR__ . "/../../../../../system/config_addons.php";
if (isset($_POST["paint_image"]) && isset($_POST["type"]) && isset($_POST["target"])) {
    $type = escape($_POST["type"]);
    if ($type == 1) {
        echo boomCode(runpaintmain());
        exit;
    }
    if ($type == 2) {
        echo boomCode(runpaintprivate());
        exit;
    }
    echo boomCode(0);
    exit;
}
if (isset($_POST["set_paint_access"]) && isset($_POST["set_paint_main"]) && isset($_POST["set_paint_private"])) {
    if (!boomAllow($cody["can_manage_addons"])) {
        exit;
    }
    $paint_access = escape($_POST["set_paint_access"]);
    $paint_main = escape($_POST["set_paint_main"]);
    $paint_private = escape($_POST["set_paint_private"]);
    $mysqli->query("UPDATE boom_addons set addons_access = '" . $paint_access . "', custom1 = '" . $paint_main . "', custom2 = '" . $paint_private . "' WHERE addons = 'paintit' ");
    echo 5;
}
function paintSize($img)
{
    global $data;
    try {
        $size = strlen($img) * 3 / 4 / 1024 / 1024;
        if ($data["file_weight"] < $size) {
            return false;
        }
        return true;
    } catch (Exception $e) {
        return false;
    }
}
function runPaintMain()
{
    global $data;
    global $mysqli;
    global $lang;
    if (!boomAllow($data["addons_access"])) {
        return 0;
    }
    if (checkFlood()) {
        return 0;
    }
    if ($data["custom1"] < 1) {
        return 0;
    }
    if (muted() || roomMuted()) {
        return 0;
    }
    //if ($data["addons_key"] != sha1(str_rot13($data["addons"] . $data["boom"] . $data["addons_id"]))) {
    //    return 0;
    //}
    $extension = "png";
    $fname = encodeFileTumb($extension, $data);
    $file_name = $fname["full"];
    $file_tumb = $fname["tumb"];
    $img = $_POST["paint_image"];
    if (!paintsize($img)) {
        return 0;
    }
    $img = str_replace("data:image/png;base64,", "", $img);
    $img = imagecreatefromstring(base64_decode($img));
    if (!$img) {
        return 0;
    }
    $loc = __DIR__ . "/../../../../../upload/chat/" . $file_name;
    imagepng($img, $loc);
    $info = getimagesize($loc);
    if (0 < $info[0] && 0 < $info[1] && $info["mime"]) {
        if ($info["mime"] != "image/png") {
            return 0;
        }
        $img_path = $data["domain"] . "/upload/chat/" . $file_name;
        $myimage = linking($img_path);
        userPostChatFile($myimage, $file_name, "image");
        return 1;
    }
    unlink($loc);
    return 0;
}
function runPaintPrivate()
{
    global $data;
    global $mysqli;
    global $lang;
    $target = escape($_POST["target"]);
    if (!boomAllow($data["addons_access"])) {
        return 0;
    }
    if (checkFlood()) {
        return 0;
    }
    if ($data["custom2"] < 1) {
        return 0;
    }
    if (muted()) {
        return 0;
    }
    if (!canSendPrivate($target)) {
        return 5;
    }
    if ($data["addons_key"] != sha1(str_rot13($data["addons"] . $data["boom"] . $data["addons_id"]))) {
        return 0;
    }
    $extension = "png";
    $fname = encodeFileTumb($extension, $data);
    $file_name = $fname["full"];
    $file_tumb = $fname["tumb"];
    $img = $_POST["paint_image"];
    if (!paintsize($img)) {
        return 0;
    }
    $img = str_replace("data:image/png;base64,", "", $img);
    $img = imagecreatefromstring(base64_decode($img));
    if (!$img) {
        return 0;
    }
    $loc = __DIR__ . "/../../../../../upload/private/" . $file_name;
    imagepng($img, $loc);
    $info = getimagesize($loc);
    if (0 < $info[0] && 0 < $info[1] && $info["mime"]) {
        if ($info["mime"] != "image/png") {
            return 0;
        }
        $img_path = $data["domain"] . "/upload/private/" . $file_name;
        $myimage = linking($img_path);
        userPostPrivateFile($myimage, $target, $file_name, "image");
        return 1;
    }
    unlink($loc);
    return 0;
}

?>