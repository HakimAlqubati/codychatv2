<?php
if(!defined('BOOM')){ die(); }

function psAvailableRanks(){
    $raw=function_exists('rankList')?rankList():array(1,50,70,80,90,100);
    $ranks=array();
    foreach($raw as $rank){
        $rank=(int)$rank;
        if($rank<1 || $rank>100 || (function_exists('botRank') && $rank===botRank()) || $rank===999) continue;
        if(function_exists('validRank') && !validRank($rank)) continue;
        if(!in_array($rank,$ranks,true)) $ranks[]=$rank;
    }
    sort($ranks,SORT_NUMERIC); return $ranks;
}
function psRanksFromMinimum($minimum=0){
    $out=array(); foreach(psAvailableRanks() as $rank) if($rank >= (int)$minimum) $out[]=$rank; return $out;
}
function psCleanRanks($values){
    if(is_string($values)) $values=json_decode($values,true);
    if(!is_array($values)) return array();
    $allowed=psAvailableRanks(); $out=array();
    foreach($values as $rank){ $rank=(int)$rank; if(in_array($rank,$allowed,true) && !in_array($rank,$out,true)) $out[]=$rank; }
    sort($out,SORT_NUMERIC); return $out;
}
function psRankAllowed($rank,$list){ return in_array((int)$rank,psCleanRanks($list),true); }
function psCanDeletePrivate($rank=null){
    global $data;
    $settings=psGetSettings();
    if(empty($settings['enabled'])) return null;
    if($rank===null) $rank=isset($data['user_rank'])?(int)$data['user_rank']:-1;
    if((int)$rank < (int)$settings['delete_min_rank']) return false;
    return true;
}
function psCanUseMultiline($rank=null){
    global $data;
    $settings=psGetSettings();
    if(empty($settings['enabled']) || empty($settings['multiline_enabled'])) return false;
    if($rank===null) $rank=isset($data['user_rank'])?(int)$data['user_rank']:-1;
    return psRankAllowed($rank,$settings['multiline_ranks']);
}
function psCanUseReactions($rank=null){
    global $data;
    $settings=psGetSettings();
    if(empty($settings['enabled']) || empty($settings['reactions_enabled'])) return false;
    if($rank===null) $rank=isset($data['user_rank'])?(int)$data['user_rank']:-1;
    return psRankAllowed($rank,$settings['reaction_ranks']);
}
function psCanJumpToQuote($rank=null){
    global $data;
    $settings=psGetSettings();
    if(empty($settings['enabled'])) return false;
    if($rank===null) $rank=isset($data['user_rank'])?(int)$data['user_rank']:-1;
    return psRankAllowed($rank,$settings['quote_jump_ranks']);
}

function psSettingsDefaults(){
    return array(
        'enabled'=>1,'typing_enabled'=>1,'online_enabled'=>1,'last_seen_enabled'=>1,
        'receipts_enabled'=>1,'read_label_enabled'=>1,'presence_scope'=>'all','presence_min_rank'=>0,
        'reply_min_rank'=>0,'copy_min_rank'=>0,'edit_min_rank'=>0,'report_min_rank'=>0,'edit_minutes'=>15,
        'privacy_presence'=>1,'privacy_typing'=>1,'privacy_receipts'=>1,
        'privacy_presence_min_rank'=>0,'privacy_typing_min_rank'=>0,'privacy_receipts_min_rank'=>0,
        'reactions_enabled'=>1,'reaction_min_rank'=>0,'reaction_ranks'=>null,'quote_jump_ranks'=>null,
        'delete_min_rank'=>0,'multiline_enabled'=>0,'multiline_ranks'=>null,'multiline_newlines'=>2
    );
}
function psEnsureSettingsTable(){
    static $ready=false;
    if($ready) return true;
    global $mysqli;
    if(!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
    $sql="CREATE TABLE IF NOT EXISTS `boom_private_status_settings` (
        `setting_id` TINYINT UNSIGNED NOT NULL,
        `enabled` TINYINT(1) NOT NULL DEFAULT 1,
        `typing_enabled` TINYINT(1) NOT NULL DEFAULT 1,
        `online_enabled` TINYINT(1) NOT NULL DEFAULT 1,
        `last_seen_enabled` TINYINT(1) NOT NULL DEFAULT 1,
        `receipts_enabled` TINYINT(1) NOT NULL DEFAULT 1,
        `read_label_enabled` TINYINT(1) NOT NULL DEFAULT 1,
        `presence_scope` VARCHAR(10) NOT NULL DEFAULT 'all',
        `presence_min_rank` INT NOT NULL DEFAULT 0,
        `reply_min_rank` INT NOT NULL DEFAULT 0,
        `copy_min_rank` INT NOT NULL DEFAULT 0,
        `edit_min_rank` INT NOT NULL DEFAULT 0,
        `report_min_rank` INT NOT NULL DEFAULT 0,
        `edit_minutes` INT NOT NULL DEFAULT 15,
        `privacy_presence` TINYINT(1) NOT NULL DEFAULT 1,
        `privacy_typing` TINYINT(1) NOT NULL DEFAULT 1,
        `privacy_receipts` TINYINT(1) NOT NULL DEFAULT 1,
        `privacy_presence_min_rank` INT NOT NULL DEFAULT 0,
        `privacy_typing_min_rank` INT NOT NULL DEFAULT 0,
        `privacy_receipts_min_rank` INT NOT NULL DEFAULT 0,
        `reactions_enabled` TINYINT(1) NOT NULL DEFAULT 1,
        `reaction_min_rank` INT NOT NULL DEFAULT 0,
        `reaction_ranks` MEDIUMTEXT NULL,
        `quote_jump_ranks` MEDIUMTEXT NULL,
        `delete_min_rank` INT NOT NULL DEFAULT 0,
        `multiline_enabled` TINYINT(1) NOT NULL DEFAULT 0,
        `multiline_ranks` MEDIUMTEXT NULL,
        `multiline_newlines` TINYINT UNSIGNED NOT NULL DEFAULT 2,
        PRIMARY KEY (`setting_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    if(!$mysqli->query($sql)) return false;
    // Upgrade existing installations without requiring add-on uninstall/reinstall.
    foreach(array('reactions_enabled'=>"TINYINT(1) NOT NULL DEFAULT 1",'reaction_min_rank'=>'INT NOT NULL DEFAULT 0','reaction_ranks'=>'MEDIUMTEXT NULL','quote_jump_ranks'=>'MEDIUMTEXT NULL','delete_min_rank'=>'INT NOT NULL DEFAULT 0','multiline_enabled'=>'TINYINT(1) NOT NULL DEFAULT 0','multiline_ranks'=>'MEDIUMTEXT NULL','multiline_newlines'=>'TINYINT UNSIGNED NOT NULL DEFAULT 2') as $column=>$definition){
        $exists=$mysqli->query("SHOW COLUMNS FROM `boom_private_status_settings` LIKE '".$mysqli->real_escape_string($column)."'");
        if(!$exists) return false;
        if($exists->num_rows===0 && !$mysqli->query("ALTER TABLE `boom_private_status_settings` ADD COLUMN `{$column}` {$definition}")) return false;
    }
    $d=psSettingsDefaults();
    // Preserve the previous add-on's custom fields during the first upgrade.
    if(function_exists('addonsDetails')){
        $legacy=addonsDetails('private_status');
        if(is_array($legacy) && !empty($legacy)){
            $d['enabled']=isset($legacy['custom1'])?(int)$legacy['custom1']:$d['enabled'];
            $d['typing_enabled']=isset($legacy['custom2'])?(int)$legacy['custom2']:$d['typing_enabled'];
            $d['online_enabled']=isset($legacy['custom3'])?(int)$legacy['custom3']:$d['online_enabled'];
            $d['last_seen_enabled']=isset($legacy['custom4'])?(int)$legacy['custom4']:$d['last_seen_enabled'];
            $d['receipts_enabled']=((isset($legacy['custom5'])?(int)$legacy['custom5']:1) || (isset($legacy['custom6'])?(int)$legacy['custom6']:1))?1:0;
            $d['read_label_enabled']=isset($legacy['custom7'])?(int)$legacy['custom7']:$d['read_label_enabled'];
            $d['presence_scope']=isset($legacy['custom8']) && $legacy['custom8']==='friends'?'friends':'all';
            $d['presence_min_rank']=isset($legacy['custom9'])?(int)$legacy['custom9']:$d['presence_min_rank'];
        }
    }
    $cols=array('setting_id'); $vals=array('1');
    foreach($d as $k=>$v){ $cols[]='`'.$k.'`'; $vals[]="'".$mysqli->real_escape_string((string)$v)."'"; }
    $ready=(bool)$mysqli->query("INSERT IGNORE INTO `boom_private_status_settings` (".implode(',',$cols).") VALUES (".implode(',',$vals).")");
    if(!$ready) return false;
    $old=$mysqli->query("SELECT reaction_min_rank,reaction_ranks,quote_jump_ranks,multiline_ranks FROM boom_private_status_settings WHERE setting_id=1 LIMIT 1");
    if($old && ($row=$old->fetch_assoc())){
        $reactionRaw=$row['reaction_ranks']; $quoteRaw=$row['quote_jump_ranks']; $multiRaw=$row['multiline_ranks'];
        $reactionJson=($reactionRaw===null || trim((string)$reactionRaw)==='')?json_encode(psRanksFromMinimum((int)$row['reaction_min_rank'])):(string)$reactionRaw;
        $quoteJson=($quoteRaw===null || trim((string)$quoteRaw)==='')?json_encode(psRanksFromMinimum(0)):(string)$quoteRaw;
        $multiJson=($multiRaw===null || trim((string)$multiRaw)==='')?'[]':(string)$multiRaw;
        $up=$mysqli->prepare("UPDATE boom_private_status_settings SET reaction_ranks=?,quote_jump_ranks=?,multiline_ranks=? WHERE setting_id=1");
        if(!$up) return false; $up->bind_param('sss',$reactionJson,$quoteJson,$multiJson); $ok=$up->execute(); $up->close(); if(!$ok) return false;
    }
    return true;
}
function psEnsureStyleTable(){
    static $ready=false;
    if($ready) return true;
    global $mysqli;
    if(!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
    $ok=$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_private_status_style` (
        `style_id` TINYINT UNSIGNED NOT NULL,
        `typing_side` VARCHAR(5) NOT NULL DEFAULT 'auto',
        `typing_anchor` VARCHAR(6) NOT NULL DEFAULT 'bottom',
        `typing_offset_x` SMALLINT NOT NULL DEFAULT 12,
        `typing_offset_y` SMALLINT NOT NULL DEFAULT 6,
        `typing_max_width` SMALLINT NOT NULL DEFAULT 280,
        `typing_font_size` SMALLINT NOT NULL DEFAULT 12,
        `typing_scale` SMALLINT NOT NULL DEFAULT 100,
        `typing_radius` SMALLINT NOT NULL DEFAULT 18,
        `typing_padding_x` SMALLINT NOT NULL DEFAULT 12,
        `typing_padding_y` SMALLINT NOT NULL DEFAULT 5,
        `typing_border_width` SMALLINT NOT NULL DEFAULT 1,
        `typing_bg` CHAR(7) NOT NULL DEFAULT '#694A99',
        `typing_text` CHAR(7) NOT NULL DEFAULT '#A983E6',
        `typing_border` CHAR(7) NOT NULL DEFAULT '#9B79D0',
        `typing_opacity` SMALLINT NOT NULL DEFAULT 16,
        `presence_align` VARCHAR(6) NOT NULL DEFAULT 'right',
        `presence_font_size` SMALLINT NOT NULL DEFAULT 11,
        `presence_margin_top` SMALLINT NOT NULL DEFAULT 1,
        `presence_online_color` CHAR(7) NOT NULL DEFAULT '#26C987',
        `presence_last_color` CHAR(7) NOT NULL DEFAULT '#9A9AA0',
        `receipt_align` VARCHAR(6) NOT NULL DEFAULT 'right',
        `receipt_offset_x` SMALLINT NOT NULL DEFAULT 0,
        `receipt_offset_y` SMALLINT NOT NULL DEFAULT 0,
        `receipt_font_size` SMALLINT NOT NULL DEFAULT 10,
        `receipt_delivered_color` CHAR(7) NOT NULL DEFAULT '#A0A0AA',
        `receipt_read_color` CHAR(7) NOT NULL DEFAULT '#2799EC',
        `bubble_colors_enabled` TINYINT(1) NOT NULL DEFAULT 0,
        `bubble_out_color` CHAR(7) NOT NULL DEFAULT '#E7DDF5',
        `bubble_in_color` CHAR(7) NOT NULL DEFAULT '#F0F1F4',
        `quote_bubble_enabled` TINYINT(1) NOT NULL DEFAULT 0,
        `edited_text_color` CHAR(7) NOT NULL DEFAULT '#A0A0AA',
        PRIMARY KEY (`style_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if(!$ok) return false;
    $columns=array(
        'typing_side'=>"VARCHAR(5) NOT NULL DEFAULT 'auto'",'typing_anchor'=>"VARCHAR(6) NOT NULL DEFAULT 'bottom'",
        'typing_offset_x'=>'SMALLINT NOT NULL DEFAULT 12','typing_offset_y'=>'SMALLINT NOT NULL DEFAULT 6',
        'typing_max_width'=>'SMALLINT NOT NULL DEFAULT 280','typing_font_size'=>'SMALLINT NOT NULL DEFAULT 12',
        'typing_scale'=>'SMALLINT NOT NULL DEFAULT 100','typing_radius'=>'SMALLINT NOT NULL DEFAULT 18',
        'typing_padding_x'=>'SMALLINT NOT NULL DEFAULT 12','typing_padding_y'=>'SMALLINT NOT NULL DEFAULT 5',
        'typing_border_width'=>'SMALLINT NOT NULL DEFAULT 1','typing_bg'=>"CHAR(7) NOT NULL DEFAULT '#694A99'",
        'typing_text'=>"CHAR(7) NOT NULL DEFAULT '#A983E6'",'typing_border'=>"CHAR(7) NOT NULL DEFAULT '#9B79D0'",
        'typing_opacity'=>'SMALLINT NOT NULL DEFAULT 16','presence_align'=>"VARCHAR(6) NOT NULL DEFAULT 'right'",
        'presence_font_size'=>'SMALLINT NOT NULL DEFAULT 11','presence_margin_top'=>'SMALLINT NOT NULL DEFAULT 1',
        'presence_online_color'=>"CHAR(7) NOT NULL DEFAULT '#26C987'",'presence_last_color'=>"CHAR(7) NOT NULL DEFAULT '#9A9AA0'",
        'receipt_align'=>"VARCHAR(6) NOT NULL DEFAULT 'right'",'receipt_offset_x'=>'SMALLINT NOT NULL DEFAULT 0',
        'receipt_offset_y'=>'SMALLINT NOT NULL DEFAULT 0','receipt_font_size'=>'SMALLINT NOT NULL DEFAULT 10',
        'receipt_delivered_color'=>"CHAR(7) NOT NULL DEFAULT '#A0A0AA'",'receipt_read_color'=>"CHAR(7) NOT NULL DEFAULT '#2799EC'",
        'bubble_colors_enabled'=>'TINYINT(1) NOT NULL DEFAULT 0','bubble_out_color'=>"CHAR(7) NOT NULL DEFAULT '#E7DDF5'",
        'bubble_in_color'=>"CHAR(7) NOT NULL DEFAULT '#F0F1F4'",'quote_bubble_enabled'=>'TINYINT(1) NOT NULL DEFAULT 0',
        'edited_text_color'=>"CHAR(7) NOT NULL DEFAULT '#A0A0AA'"
    );
    foreach($columns as $column=>$definition){
        $exists=$mysqli->query("SHOW COLUMNS FROM `boom_private_status_style` LIKE '".$mysqli->real_escape_string($column)."'");
        if(!$exists) return false;
        if($exists->num_rows===0 && !$mysqli->query("ALTER TABLE `boom_private_status_style` ADD COLUMN `{$column}` {$definition}")) return false;
    }
    $defaults=psStyleDefaults(); $cols=array('style_id'); $vals=array('1');
    foreach($defaults as $key=>$value){ $cols[]='`'.$key.'`'; $vals[]="'".$mysqli->real_escape_string((string)$value)."'"; }
    $ready=(bool)$mysqli->query("INSERT IGNORE INTO `boom_private_status_style` (".implode(',',$cols).") VALUES (".implode(',',$vals).")");
    return $ready;
}
function psEnsureTables(){
    static $ready=false;
    if($ready) return true;
    global $mysqli;
    if(!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
    $ok1=$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_private_typing` (
        `user_id` INT NOT NULL, `target_id` INT NOT NULL, `updated_at` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`user_id`, `target_id`), KEY `target_updated` (`target_id`, `updated_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ok2=$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_private_status_privacy` (
        `user_id` INT NOT NULL,
        `hide_presence` TINYINT(1) NOT NULL DEFAULT 0,
        `hide_typing` TINYINT(1) NOT NULL DEFAULT 0,
        `hide_receipts` TINYINT(1) NOT NULL DEFAULT 0,
        `updated_at` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ok3=$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_private_status_edits` (
        `message_id` INT NOT NULL,
        `editor_id` INT NOT NULL,
        `edited_at` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`message_id`), KEY `editor_id` (`editor_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ok4=$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_private_status_reaction_options` (
        `reaction_key` VARCHAR(64) NOT NULL,
        `label` VARCHAR(80) NOT NULL DEFAULT '',
        `emoji` VARCHAR(24) NOT NULL DEFAULT '',
        `image_path` VARCHAR(255) NOT NULL DEFAULT '',
        `source` VARCHAR(16) NOT NULL DEFAULT 'builtin',
        `sort_order` INT NOT NULL DEFAULT 0,
        `enabled` TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (`reaction_key`), KEY `enabled_order` (`enabled`,`sort_order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ok5=$mysqli->query("CREATE TABLE IF NOT EXISTS `boom_private_status_reactions` (
        `reaction_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `message_id` INT NOT NULL,
        `user_id` INT NOT NULL,
        `target_id` INT NOT NULL,
        `reaction_key` VARCHAR(64) NOT NULL,
        `created_at` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`reaction_id`),
        UNIQUE KEY `one_reaction_per_user_message` (`message_id`,`user_id`),
        KEY `message_reaction` (`message_id`,`reaction_key`),
        KEY `user_target` (`user_id`,`target_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if($ok4){
        $builtins=array(
            array('emoji_like','إعجاب','👍',1),array('emoji_heart','قلب','❤️',2),
            array('emoji_laugh','ضحك','😂',3),array('emoji_wow','دهشة','😮',4),
            array('emoji_sad','حزن','😢',5),array('emoji_pray','دعاء','🙏',6)
        );
        $seed=$mysqli->prepare("INSERT IGNORE INTO boom_private_status_reaction_options (reaction_key,label,emoji,image_path,source,sort_order,enabled) VALUES (?,?,?,'','builtin',?,1)");
        if($seed){ foreach($builtins as $item){ $seed->bind_param('sssi',$item[0],$item[1],$item[2],$item[3]); $seed->execute(); } $seed->close(); }
        $mysqli->query("UPDATE boom_private_status_reaction_options SET enabled=0 WHERE source='builtin'");
    }
    $ready=(bool)($ok1 && $ok2 && $ok3 && $ok4 && $ok5 && psEnsureSettingsTable() && psEnsureStyleTable());
    return $ready;
}
function psGetSettings(){
    global $mysqli;
    $defaults=psSettingsDefaults();
    if(!isset($mysqli) || !($mysqli instanceof mysqli)) return $defaults;
    $result=$mysqli->query("SELECT * FROM `boom_private_status_settings` WHERE `setting_id`=1 LIMIT 1");
    if(!$result || !$result->num_rows) return $defaults;
    $row=$result->fetch_assoc();
    foreach($defaults as $key=>$value){ if(array_key_exists($key,$row)) $defaults[$key]=$row[$key]; }
    foreach(array('enabled','typing_enabled','online_enabled','last_seen_enabled','receipts_enabled','read_label_enabled','privacy_presence','privacy_typing','privacy_receipts','reactions_enabled','multiline_enabled') as $key){ $defaults[$key]=(int)$defaults[$key] ? 1 : 0; }
    foreach(array('presence_min_rank','reply_min_rank','copy_min_rank','edit_min_rank','report_min_rank','edit_minutes','privacy_presence_min_rank','privacy_typing_min_rank','privacy_receipts_min_rank','reaction_min_rank','delete_min_rank','multiline_newlines') as $key){ $defaults[$key]=(int)$defaults[$key]; }
    $defaults['reaction_ranks']=psCleanRanks($row['reaction_ranks']??psRanksFromMinimum($defaults['reaction_min_rank']));
    $defaults['quote_jump_ranks']=psCleanRanks($row['quote_jump_ranks']??psRanksFromMinimum(0));
    $defaults['multiline_ranks']=psCleanRanks($row['multiline_ranks']??array());
    $defaults['multiline_newlines']=max(1,min(5,$defaults['multiline_newlines']));
    $defaults['presence_scope']=in_array($defaults['presence_scope'],array('all','friends'),true)?$defaults['presence_scope']:'all';
    $defaults['edit_minutes']=max(0,min(10080,$defaults['edit_minutes']));
    return $defaults;
}

function psPrivateReplyPermission($rank=null){
    global $data;
    $settings=psGetSettings();
    // null means the add-on is switched off, so CodyChat's native policy remains in control.
    if(empty($settings['enabled'])) return null;
    if($rank===null) $rank=isset($data['user_rank'])?(int)$data['user_rank']:-1;
    if((int)$rank<0) return false;
    return (int)$rank >= (int)$settings['reply_min_rank'];
}
function psCanUseReply($rank=null){
    return psPrivateReplyPermission($rank) === true;
}

function psPrivacyDefaults(){ return array('hide_presence'=>0,'hide_typing'=>0,'hide_receipts'=>0,'updated_at'=>0); }
function psGetPrivacy($userId){
    global $mysqli;
    $privacy=psPrivacyDefaults(); $userId=(int)$userId;
    if($userId<1 || !isset($mysqli) || !($mysqli instanceof mysqli)) return $privacy;
    $result=$mysqli->query("SELECT hide_presence, hide_typing, hide_receipts, updated_at FROM `boom_private_status_privacy` WHERE user_id='{$userId}' LIMIT 1");
    if($result && $result->num_rows){ $row=$result->fetch_assoc(); foreach(array('hide_presence','hide_typing','hide_receipts') as $k) $privacy[$k]=(int)$row[$k] ? 1 : 0; $privacy['updated_at']=(int)$row['updated_at']; }
    return $privacy;
}
function psStyleDefaults(){
    return array(
        'typing_side'=>'auto','typing_anchor'=>'bottom','typing_offset_x'=>12,'typing_offset_y'=>6,
        'typing_max_width'=>280,'typing_font_size'=>12,'typing_scale'=>100,'typing_radius'=>18,
        'typing_padding_x'=>12,'typing_padding_y'=>5,'typing_border_width'=>1,
        'typing_bg'=>'#694A99','typing_text'=>'#A983E6','typing_border'=>'#9B79D0','typing_opacity'=>16,
        'presence_align'=>'right','presence_font_size'=>11,'presence_margin_top'=>1,
        'presence_online_color'=>'#26C987','presence_last_color'=>'#9A9AA0',
        'receipt_align'=>'right','receipt_offset_x'=>0,'receipt_offset_y'=>0,
        'receipt_font_size'=>10,'receipt_delivered_color'=>'#A0A0AA','receipt_read_color'=>'#2799EC',
        'bubble_colors_enabled'=>0,'bubble_out_color'=>'#E7DDF5','bubble_in_color'=>'#F0F1F4','quote_bubble_enabled'=>0,
        'edited_text_color'=>'#A0A0AA'
    );
}
function psGetStyle(){
    global $mysqli;
    $style=psStyleDefaults();
    if(!isset($mysqli) || !($mysqli instanceof mysqli)) return $style;
    $result=$mysqli->query("SELECT * FROM `boom_private_status_style` WHERE style_id=1 LIMIT 1");
    if(!$result || !$result->num_rows) return $style;
    $row=$result->fetch_assoc();
    foreach($style as $key=>$default){
        if(!array_key_exists($key,$row)) continue;
        if(strpos($key,'color')!==false || in_array($key,array('typing_bg','typing_text','typing_border'),true)){
            $v=(string)$row[$key]; if(preg_match('/\\A#[0-9a-fA-F]{6}\\z/',$v)) $style[$key]=strtoupper($v);
        } elseif(in_array($key,array('typing_side','typing_anchor','presence_align','receipt_align'),true)){
            $allowed=($key==='typing_side')?array('left','right','auto'):(($key==='typing_anchor')?array('top','bottom'):array('left','center','right'));
            if(in_array($row[$key],$allowed,true)) $style[$key]=$row[$key];
        } else { $style[$key]=(int)$row[$key]; }
    }
    $style['bubble_colors_enabled']=(int)$style['bubble_colors_enabled']?1:0;
    $style['quote_bubble_enabled']=(int)$style['quote_bubble_enabled']?1:0;
    $ranges=array(
        'typing_offset_x'=>array(-100,100),'typing_offset_y'=>array(-80,80),'typing_max_width'=>array(100,420),
        'typing_font_size'=>array(8,22),'typing_scale'=>array(70,160),'typing_radius'=>array(0,40),
        'typing_padding_x'=>array(0,28),'typing_padding_y'=>array(0,18),'typing_border_width'=>array(0,5),
        'typing_opacity'=>array(5,100),'presence_font_size'=>array(8,18),'presence_margin_top'=>array(0,10),
        'receipt_offset_x'=>array(-30,30),'receipt_offset_y'=>array(-20,20),'receipt_font_size'=>array(8,16)
    );
    foreach($ranges as $key=>$range) $style[$key]=max($range[0],min($range[1],(int)$style[$key]));
    return $style;
}

function psGalleryFile($relative){
    if(!defined('BOOM_PATH')) return false;
    $relative=str_replace('\\','/',trim((string)$relative));
    if($relative==='' || strpos($relative,"\0")!==false || strpos($relative,'..')!==false || $relative[0]==='/') return false;
    $parts=explode('/',$relative);
    // Emoticon galleries often contain legacy names such as #U0627.gif or Unicode names.
    // Allow those filenames while blocking separators and control characters; realpath below
    // still confines every selected file to the actual emoticon directory.
    foreach($parts as $part){
        if($part==='' || $part==='.' || $part==='..' || preg_match('/[\x00-\x1F\x7F\/]/u',$part)) return false;
    }
    $ext=strtolower(pathinfo($relative,PATHINFO_EXTENSION));
    if(!in_array($ext,array('png','gif','webp','jpg','jpeg'),true)) return false;
    $base=realpath(BOOM_PATH.'/emoticon');
    if(!$base) return false;
    $file=realpath($base.'/'.$relative);
    if(!$file || !is_file($file) || is_link($base.'/'.$relative)) return false;
    if(strncmp($file,$base.DIRECTORY_SEPARATOR,strlen($base.DIRECTORY_SEPARATOR))!==0) return false;
    if(filesize($file)>5*1024*1024) return false;
    return array('path'=>$relative,'file'=>$file,'label'=>pathinfo(basename($relative),PATHINFO_FILENAME));
}
function psReactionKeyForPath($relative){ return 'img_'.substr(hash('sha256',(string)$relative),0,60); }
function psReactionOptionUrl($imagePath){
    if($imagePath==='') return '';
    $parts=explode('/',str_replace('\\','/',(string)$imagePath));
    $encoded=array_map('rawurlencode',$parts);
    return rtrim(BOOM_DOMAIN,'/').'/emoticon/'.implode('/',$encoded);
}
function psEmoticonGallery($limit=250){
    if(!defined('BOOM_PATH')) return array();
    $base=BOOM_PATH.'/emoticon'; if(!is_dir($base)) return array();
    $out=array(); $limit=max(1,min(1000,(int)$limit));
    try{
        $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS));
        foreach($it as $file){
            if(count($out)>=$limit) break;
            if(!$file->isFile() || $file->isLink()) continue;
            $relative=str_replace(DIRECTORY_SEPARATOR,'/',substr($file->getPathname(),strlen(rtrim($base,DIRECTORY_SEPARATOR))+1));
            $valid=psGalleryFile($relative); if(!$valid) continue;
            $out[]=array('path'=>$valid['path'],'label'=>$valid['label'],'url'=>psReactionOptionUrl($valid['path']));
        }
    }catch(Exception $e){ return $out; }
    usort($out,function($a,$b){ return strcasecmp($a['path'],$b['path']); });
    return $out;
}
function psGetSelectedGalleryKeys(){
    global $mysqli; $out=array();
    $q=$mysqli->query("SELECT image_path FROM boom_private_status_reaction_options WHERE source='gallery' AND enabled=1 ORDER BY sort_order ASC");
    if($q){ while($r=$q->fetch_assoc()) $out[]=$r['image_path']; }
    return $out;
}
function psSaveReactionGallery($paths){
    global $mysqli;
    if(!is_array($paths) || count($paths)>60) return false;
    $clean=array();
    foreach($paths as $path){
        $valid=psGalleryFile($path); if(!$valid) return false;
        $clean[$valid['path']]=$valid;
    }
    if(!$mysqli->query("UPDATE boom_private_status_reaction_options SET enabled=0 WHERE source='gallery'")) return false;
    $stmt=$mysqli->prepare("INSERT INTO boom_private_status_reaction_options (reaction_key,label,emoji,image_path,source,sort_order,enabled) VALUES (?,?, '', ?,'gallery',?,1) ON DUPLICATE KEY UPDATE label=VALUES(label),image_path=VALUES(image_path),sort_order=VALUES(sort_order),enabled=1");
    if(!$stmt) return false;
    $order=20;
    foreach($clean as $item){
        $key=psReactionKeyForPath($item['path']); $label=$item['label']; $path=$item['path'];
        $stmt->bind_param('sssi',$key,$label,$path,$order);
        if(!$stmt->execute()){ $stmt->close(); return false; }
        $order++;
    }
    $stmt->close(); return true;
}
function psGetReactionOptions(){
    global $mysqli; $out=array();
    $q=$mysqli->query("SELECT reaction_key,label,image_path FROM boom_private_status_reaction_options WHERE enabled=1 AND source='gallery' AND image_path<>'' ORDER BY sort_order ASC, label ASC");
    if($q){ while($r=$q->fetch_assoc()){
        if($r['image_path']!=='' && !psGalleryFile($r['image_path'])) continue;
        $out[]=array('key'=>$r['reaction_key'],'label'=>$r['label'],'emoji'=>'','src'=>psReactionOptionUrl($r['image_path']));
    }}
    return $out;
}

?>
