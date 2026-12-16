<?php
$load_addons='private_status';
require(__DIR__.'/../../../system/config_addons.php');
require_once __DIR__.'/addons_function.php';
if(!canManageAddons() || !isset($_POST['save_private_status']) || (int)$_POST['save_private_status']!==1) die();
if(!psEnsureTables()){ echo 0; die(); }

$flagFields=array('ps_enabled','ps_typing','ps_online','ps_last_seen','ps_receipts','ps_read_label','ps_privacy_presence','ps_privacy_typing','ps_privacy_receipts','ps_reactions_enabled','ps_multiline_enabled');
$flags=array();
foreach($flagFields as $field){
    if(!isset($_POST[$field])){ echo 0; die(); }
    $v=(int)$_POST[$field]; if($v!==0 && $v!==1){ echo 0; die(); }
    $flags[$field]=$v;
}
$scope=isset($_POST['ps_scope'])?(string)$_POST['ps_scope']:'';
if(!in_array($scope,array('all','friends'),true)){ echo 0; die(); }
$rankFields=array('ps_presence_min_rank','ps_reply_min_rank','ps_copy_min_rank','ps_edit_min_rank','ps_report_min_rank','ps_privacy_presence_min_rank','ps_privacy_typing_min_rank','ps_privacy_receipts_min_rank','ps_reaction_min_rank','ps_delete_min_rank');
$ranks=array();
foreach($rankFields as $field){
    if(!isset($_POST[$field])){ echo 0; die(); }
    $v=(int)$_POST[$field]; if(!validRank($v) || $v===botRank()){ echo 0; die(); }
    $ranks[$field]=$v;
}
$rankSets=array();
foreach(array('ps_reaction_ranks','ps_quote_jump_ranks','ps_multiline_ranks') as $field){
    $decoded=json_decode((string)($_POST[$field]??'[]'),true);
    if(!is_array($decoded)){ echo 0; die(); }
    $clean=array();
    foreach($decoded as $rank){
        $rank=(int)$rank;
        if(!validRank($rank) || $rank===botRank() || $rank<1 || $rank>100){ echo 0; die(); }
        if(!in_array($rank,$clean,true)) $clean[]=$rank;
    }
    sort($clean,SORT_NUMERIC);
    $rankSets[$field]=json_encode($clean,JSON_UNESCAPED_UNICODE);
}
$multilineNewlines=max(1,min(5,(int)($_POST['ps_multiline_newlines']??2)));
$editMinutes=isset($_POST['ps_edit_minutes'])?(int)$_POST['ps_edit_minutes']:15;
$editMinutes=max(0,min(10080,$editMinutes));
$galleryRaw=isset($_POST['ps_reaction_gallery'])?(string)$_POST['ps_reaction_gallery']:'[]';
$gallery=json_decode($galleryRaw,true);
if(!is_array($gallery) || count($gallery)>60){ echo 0; die(); }
foreach($gallery as $galleryPath){ if(!is_string($galleryPath) || !psGalleryFile($galleryPath)){ echo 0; die(); } }

$style=psGetStyle();
$style['typing_side']=(isset($_POST['typing_side']) && in_array($_POST['typing_side'],array('left','right','auto'),true))?$_POST['typing_side']:'auto';
$style['presence_align']=(isset($_POST['presence_align']) && in_array($_POST['presence_align'],array('left','center','right'),true))?$_POST['presence_align']:'right';
$style['typing_opacity']=max(5,min(100,isset($_POST['typing_opacity'])?(int)$_POST['typing_opacity']:$style['typing_opacity']));
$style['bubble_colors_enabled']=isset($_POST['bubble_colors_enabled']) && (int)$_POST['bubble_colors_enabled']===1 ? 1 : 0;
$style['quote_bubble_enabled']=isset($_POST['quote_bubble_enabled']) && (int)$_POST['quote_bubble_enabled']===1 ? 1 : 0;
$colors=array('typing_bg','typing_text','presence_online_color','presence_last_color','receipt_delivered_color','receipt_read_color','bubble_out_color','bubble_in_color','edited_text_color');
foreach($colors as $key){
    if(isset($_POST[$key]) && preg_match('/\\A#[0-9a-fA-F]{6}\\z/',(string)$_POST[$key])) $style[$key]=strtoupper((string)$_POST[$key]);
}

if(!$mysqli->begin_transaction()){ echo 0; die(); }
$sql="UPDATE boom_private_status_settings SET enabled=?,typing_enabled=?,online_enabled=?,last_seen_enabled=?,receipts_enabled=?,read_label_enabled=?,reactions_enabled=?,presence_scope=?,presence_min_rank=?,reply_min_rank=?,copy_min_rank=?,edit_min_rank=?,report_min_rank=?,reaction_min_rank=?,edit_minutes=?,privacy_presence=?,privacy_typing=?,privacy_receipts=?,privacy_presence_min_rank=?,privacy_typing_min_rank=?,privacy_receipts_min_rank=? WHERE setting_id=1";
$stmt=$mysqli->prepare($sql);
if(!$stmt){ $mysqli->rollback(); echo 0; die(); }
$enabled=$flags['ps_enabled']; $typing=$flags['ps_typing']; $online=$flags['ps_online']; $lastSeen=$flags['ps_last_seen'];
$receipts=$flags['ps_receipts']; $readLabel=$flags['ps_read_label']; $reactionsEnabled=$flags['ps_reactions_enabled'];
$presenceMin=$ranks['ps_presence_min_rank']; $replyMin=$ranks['ps_reply_min_rank']; $copyMin=$ranks['ps_copy_min_rank'];
$editMin=$ranks['ps_edit_min_rank']; $reportMin=$ranks['ps_report_min_rank']; $reactionMin=$ranks['ps_reaction_min_rank'];
$privacyPresence=$flags['ps_privacy_presence']; $privacyTyping=$flags['ps_privacy_typing']; $privacyReceipts=$flags['ps_privacy_receipts'];
$privacyPresenceMin=$ranks['ps_privacy_presence_min_rank']; $privacyTypingMin=$ranks['ps_privacy_typing_min_rank']; $privacyReceiptsMin=$ranks['ps_privacy_receipts_min_rank'];
$types=str_repeat('i',7).'s'.str_repeat('i',13);
$stmt->bind_param($types,$enabled,$typing,$online,$lastSeen,$receipts,$readLabel,$reactionsEnabled,$scope,$presenceMin,$replyMin,$copyMin,$editMin,$reportMin,$reactionMin,$editMinutes,$privacyPresence,$privacyTyping,$privacyReceipts,$privacyPresenceMin,$privacyTypingMin,$privacyReceiptsMin);
$save1=$stmt->execute(); $stmt->close();
$deleteMin=$ranks['ps_delete_min_rank'];
$multilineEnabled=$flags['ps_multiline_enabled'];
$extra=$mysqli->prepare("UPDATE boom_private_status_settings SET delete_min_rank=?,multiline_enabled=?,multiline_newlines=?,multiline_ranks=?,reaction_ranks=?,quote_jump_ranks=? WHERE setting_id=1");
if(!$extra){ $mysqli->rollback(); echo 0; die(); }
$extra->bind_param('iiisss',$deleteMin,$multilineEnabled,$multilineNewlines,$rankSets['ps_multiline_ranks'],$rankSets['ps_reaction_ranks'],$rankSets['ps_quote_jump_ranks']);
$saveExtra=$extra->execute(); $extra->close();

$styleSql="UPDATE boom_private_status_style SET typing_side=?,typing_opacity=?,typing_bg=?,typing_text=?,presence_align=?,presence_online_color=?,presence_last_color=?,receipt_delivered_color=?,receipt_read_color=?,bubble_colors_enabled=?,bubble_out_color=?,bubble_in_color=?,quote_bubble_enabled=?,edited_text_color=? WHERE style_id=1";
$stmt=$mysqli->prepare($styleSql);
if(!$stmt){ $mysqli->rollback(); echo 0; die(); }
$stmt->bind_param('sisssssssissis',$style['typing_side'],$style['typing_opacity'],$style['typing_bg'],$style['typing_text'],$style['presence_align'],$style['presence_online_color'],$style['presence_last_color'],$style['receipt_delivered_color'],$style['receipt_read_color'],$style['bubble_colors_enabled'],$style['bubble_out_color'],$style['bubble_in_color'],$style['quote_bubble_enabled'],$style['edited_text_color']);
$save2=$stmt->execute(); $stmt->close();
$saveGallery=psSaveReactionGallery($gallery);
if(!$save1 || !$saveExtra || !$save2 || !$saveGallery || !$mysqli->commit()){ $mysqli->rollback(); echo 0; die(); }
redisUpdateAddons('private_status');
echo 5;
?>
