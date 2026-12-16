<?php
$load_addons = 'AA_left_menu_welcome';
require_once('../../../system/config_addons.php');

if(isset($_POST['set_addon_access'])){
    $add = escape($_POST['set_addon_access']);
	if(!boomAllow(9)){
        die();
    }
    $mysqli->query("UPDATE boom_addons SET addons_access = '$add' WHERE addons = 'AA_left_menu_welcome'");
	echo 1;
    die();
}
?>