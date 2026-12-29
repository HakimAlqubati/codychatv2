<?php
$load_addons = 'daily_rewards';
require(__DIR__ . '/../../../system/config_addons.php');
if(!canManageAddons()){
    die();
}
require_once __DIR__ . '/lib.php';

if(!isset($_POST['save'], $_POST['config'])){
    die();
}
$input = json_decode($_POST['config'], true);
if(!is_array($input)){
    echo '0';
    die();
}
$defaults = drDefaultConfig();
$config = $defaults;
$config['general']['enabled'] = !empty($input['general']['enabled']) ? 1 : 0;
$config['general']['min_rank'] = isset($input['general']['min_rank']) ? max(0, min(100, (int)$input['general']['min_rank'])) : 1;

$maxCurrency = 1000000000;
$maxLevels = 10000;
for($i = 0; $i < 7; $i++){
    $day = isset($input['rewards']['days'][$i]) && is_array($input['rewards']['days'][$i]) ? $input['rewards']['days'][$i] : array();
    $config['rewards']['days'][$i] = array(
        'gold' => isset($day['gold']) ? max(0, min($maxCurrency, (int)$day['gold'])) : (int)$defaults['rewards']['days'][$i]['gold'],
        'ruby' => isset($day['ruby']) ? max(0, min($maxCurrency, (int)$day['ruby'])) : (int)$defaults['rewards']['days'][$i]['ruby'],
        'levels' => isset($day['levels']) ? max(0, min($maxLevels, (int)$day['levels'])) : (int)$defaults['rewards']['days'][$i]['levels'],
    );
}
$weekly = isset($input['rewards']['weekly']) && is_array($input['rewards']['weekly']) ? $input['rewards']['weekly'] : array();
$config['rewards']['weekly'] = array(
    'gold' => isset($weekly['gold']) ? max(0, min($maxCurrency, (int)$weekly['gold'])) : (int)$defaults['rewards']['weekly']['gold'],
    'ruby' => isset($weekly['ruby']) ? max(0, min($maxCurrency, (int)$weekly['ruby'])) : (int)$defaults['rewards']['weekly']['ruby'],
    'levels' => isset($weekly['levels']) ? max(0, min($maxLevels, (int)$weekly['levels'])) : (int)$defaults['rewards']['weekly']['levels'],
);

$tasksInput = isset($input['tasks']) && is_array($input['tasks']) ? $input['tasks'] : array();
foreach($defaults['tasks'] as $i => $taskDefault){
    $taskInput = isset($tasksInput[$i]) && is_array($tasksInput[$i]) ? $tasksInput[$i] : array();
    $config['tasks'][$i] = $taskDefault;
    $config['tasks'][$i]['enabled'] = !empty($taskInput['enabled']) ? 1 : 0;
    $title = isset($taskInput['title']) ? trim(strip_tags($taskInput['title'])) : $taskDefault['title'];
    $description = isset($taskInput['description']) ? trim(strip_tags($taskInput['description'])) : $taskDefault['description'];
    $config['tasks'][$i]['title'] = mb_substr($title !== '' ? $title : $taskDefault['title'], 0, 55, 'UTF-8');
    $config['tasks'][$i]['description'] = mb_substr($description !== '' ? $description : $taskDefault['description'], 0, 150, 'UTF-8');
    $config['tasks'][$i]['target'] = isset($taskInput['target']) ? max(1, min(1000000, (int)$taskInput['target'])) : (int)$taskDefault['target'];
}
$activeTaskCount = 0;
foreach($config['tasks'] as $task){ if(!empty($task['enabled'])){ $activeTaskCount++; } }
if($activeTaskCount < 1){ echo '0:يجب إبقاء مهمة واحدة مفعّلة على الأقل حتى لا تصبح المكافآت بلا شروط.'; die(); }

$menu = isset($input['menu']) && is_array($input['menu']) ? $input['menu'] : array();
$config['menu']['enabled'] = !empty($menu['enabled']) ? 1 : 0;
$menuTitle = isset($menu['title']) ? trim(strip_tags($menu['title'])) : $defaults['menu']['title'];
$config['menu']['title'] = mb_substr($menuTitle !== '' ? $menuTitle : $defaults['menu']['title'], 0, 35, 'UTF-8');
$icons = array('gift', 'calendar-check-o', 'trophy', 'star', 'diamond', 'bolt');
$config['menu']['icon'] = isset($menu['icon']) && in_array($menu['icon'], $icons, true) ? $menu['icon'] : 'gift';
$positions = array('after_rooms', 'after_wall', 'after_news', 'after_games', 'after_apps', 'after_tools', 'after_store', 'after_leaderboard', 'bottom');
$config['menu']['position'] = isset($menu['position']) && in_array($menu['position'], $positions, true) ? $menu['position'] : 'after_leaderboard';
$config['menu']['reminder_enabled'] = !empty($menu['reminder_enabled']) ? 1 : 0;

if(drSaveConfig($config)){
    if(function_exists('redisUpdateAddons')){ redisUpdateAddons('daily_rewards'); }
    echo '5';
}
else{
    echo '0';
}
die();
?>
