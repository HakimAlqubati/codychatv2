<?php
$load_addons = 'chat_alerts';
require(__DIR__ . '/../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
if(!function_exists('caTickerSettings')){
    echo json_encode(array('code'=>0)); die();
}
$settingsTicker = caTickerSettings();
if((int)$settingsTicker['ticker_enabled'] !== 1 || !boomLogged()){
    echo json_encode(array('code'=>1,'enabled'=>0,'items'=>array())); die();
}
$rank = (int)$data['user_rank'];
$items = array();
$stmt = $mysqli->prepare("SELECT id,title,message,created_at FROM boom_chat_alerts WHERE target_rank=-1 OR target_rank=? ORDER BY created_at DESC,id DESC LIMIT 10");
if($stmt){
    $stmt->bind_param('i',$rank);
    if($stmt->execute()){
        $res = $stmt->get_result();
        if($res){
            while($row=$res->fetch_assoc()){
                $title = trim((string)$row['title']);
                $message = trim(preg_replace('/\\s+/u',' ',strip_tags((string)$row['message'])));
                if($message === ''){ continue; }
                $items[] = array('id'=>(int)$row['id'],'title'=>$title,'message'=>$message,'created_at'=>(int)$row['created_at']);
            }
        }
    }
    $stmt->close();
}
echo json_encode(array('code'=>1,'enabled'=>1,'speed'=>max(15,min(120,(int)$settingsTicker['ticker_speed'])),'items'=>$items),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
?>
