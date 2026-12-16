<?php
/** DSG Admin User Manager v2 installer. */
if(!defined('BOOM') || !isset($mysqli)){
    die();
}

require_once __DIR__ . '/addons_function.php';
if(!dsgEnsureSchema()){
    die('DSG Admin User Manager: unable to create required database tables.');
}

// CodyChat's handleAddonsActivation() reads this array and inserts the addon row itself.
// Do not insert boom_addons here, otherwise the addon can be registered twice.
$ad = array(
    'name' => 'DSG_Admin_User_Manager',
    'access' => 70,
    'load' => 1,
    'custom1' => '2.3.4',
    'custom2' => '',
    'custom3' => '',
    'custom4' => '',
    'custom5' => '',
    'custom6' => '',
    'custom7' => '',
    'custom8' => '',
    'custom9' => '',
    'custom10' => '',
);
?>
