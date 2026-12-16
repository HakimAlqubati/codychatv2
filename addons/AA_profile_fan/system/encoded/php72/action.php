<?php
/*
 * @ https://EasyToYou.eu - IonCube v11 Decoder Online
 * @ PHP 7.2
 * @ Decoder version: 1.0.4
 * @ Release: 01/09/2021
 */

$load_addons = "AA_profile_fan";
require_once "../../../system/config_addons.php";
if (isset($_POST["set_addon_access"])) {
    echo exdynmthisaddon1();
    exit;
}
if (isset($_POST["target_fan"])) {
    echo exdynmthisaddon2();
    exit;
}
function exDynmThisAddon1()
{
    global $mysqli;
    global $data;
    global $lang;
    global $cody;
    $rank = escape($_POST["set_addon_access"]);
    if (!boomAllow(10)) {
        exit;
    }
    $mysqli->query("UPDATE boom_addons SET addons_access = '" . $rank . "' WHERE addons = 'AA_profile_fan'");
    return 1;
}
function exDynmThisAddon2()
{
    global $mysqli;
    global $data;
    global $lang;
    global $cody;
    $target = escape($_POST["target_fan"]);
    $user = userDetails($target);
    if (!boomAllow(1)) {
        exit;
    }
    $fan_msg = profileFanMsg();
    $result = $mysqli->query("SELECT * FROM profile_fan WHERE target = '" . $target . "' AND hunter = '" . $data["user_id"] . "'");
    if ($result->num_rows == 0) {
        $mysqli->query("INSERT INTO `profile_fan` (hunter, target, msg) VALUES ('" . $data["user_id"] . "', '" . $target . "', '" . $fan_msg . "')");
        $fany_msg = str_ireplace(["@hunter@", "@target@"], [$data["user_name"], $user["user_name"]], $lang["system_send_fan"]);
        systemPostChat($data["user_roomid"], $fany_msg);
        echo 1;
        exit;
    }
    echo 2;
    exit;
}

?>