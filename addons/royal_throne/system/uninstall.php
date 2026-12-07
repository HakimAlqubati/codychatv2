<?php
if(!defined('BOOM') || !isset($mysqli)) { die(); }
$tables = array(
    'boom_rt_settings', 'boom_rt_roles', 'boom_rt_assets',
    'boom_rt_awards', 'boom_rt_results', 'boom_rt_king_state',
    'boom_rt_entry_log', 'boom_rt_events', 'boom_rt_admin_log'
);
foreach($tables as $table){
    if(!preg_match('/\\Aboom_rt_[a-z_]+\\z/D', $table)) continue;
    $mysqli->query("DROP TABLE IF EXISTS `{$table}`");
}
?>
