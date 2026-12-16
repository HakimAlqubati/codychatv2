<?php
/*
 * @ https://EasyToYou.eu - IonCube v11 Decoder Online
 * @ PHP 7.2 & 7.3
 * @ Decoder version: 1.0.5
 * @ Release: 18/07/2022
 */

$load_addons = "location";
require __DIR__ . "/../../../../../system/config_addons.php";
if (!boomAllow($data["addons_access"])) {
    exit;
}
if (isset($_POST["set_addon_access"]) && boomAllow(10)) {
    echo updateLocationAddonSettings();
    exit;
}

if (isset($_POST["fetch_user_location"]) && isset($_POST["target"])) {
    $user_id = boomSanitize($_POST["target"]);
    echo json_encode(fetchUserLocation($user_id));
    exit;
}
function getUserIP($id)
{
    $ip_query = userDetails($id);
    return $ip_query["user_ip"];
}
function fetchUserLocation($user_id)
{
    $ip_fetch_api = "https://ipapi.co/{0}/json/";
    $user_ip = getuserip($user_id);
    $ip_data = ["ip_addr" => $user_ip, "result" => "failure", "reason" => "Unknown error"];
    $ip_fetch_api = str_replace("{0}", $user_ip, $ip_fetch_api);
    $response = doCurl($ip_fetch_api);
    $response_data = json_decode($response);
    if (isset($response_data)) {
        if (isset($response_data->error)) {
            $ip_data = ["ip_addr" => $user_ip, "result" => "failure", "reason" => $response_data->reason];
        } else {
            $ip_data = ["city" => $response_data->city, "region" => $response_data->region, "country" => $response_data->country_name, "postal" => $response_data->postal, "latitude" => $response_data->latitude, "longitude" => $response_data->longitude, "timezone" => $response_data->timezone, "ip_version" => $response_data->version, "result" => "success", "ip_addr" => $user_ip];
        }
    }
    return $ip_data;
}
function updateLocationAddonSettings()
{
    global $mysqli;
    $addons_access = escape($_POST["set_addon_access"]);
    $mysqli->query("UPDATE boom_addons SET addons_access = '" . $addons_access . "' WHERE addons = 'location'");
    return 5;
}


?>