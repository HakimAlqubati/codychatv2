<?php
if (!defined('BOOM')) { die(); }

/** Add-on state. The configuration custom1 flag is the single activation switch. */
function cnmIsEnabled(){
    static $enabled = null;
    if ($enabled !== null) return $enabled;
    $addon = function_exists('addonsDetails') ? addonsDetails('chat_news_manager') : array();
    $enabled = !empty($addon) && (int)($addon['custom1'] ?? 1) === 1;
    return $enabled;
}

function cnmTableExists($table){
    global $mysqli;
    $allowed = array('boom_chat_news_meta','boom_chat_comment_reactions','boom_chat_news_manager_settings','boom_chat_room_topics','boom_news','boom_news_reply','boom_post_reply','boom_rooms');
    if (!in_array($table, $allowed, true)) return false;
    $stmt = $mysqli->prepare('SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');
    if (!$stmt) return false;
    $stmt->bind_param('s', $table);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row && (int)$row['n'] > 0;
}

function cnmColumnExists($table, $column){
    global $mysqli;
    $allowed = array(
        'boom_news'=>array('news_pinned','news_pinned_at','news_edited_at','news_edited_by'),
        'boom_chat_news_meta'=>array('news_id','pinned','pinned_at','edited_at','edited_by'),
        'boom_news_reply'=>array('reply_parent'),
        'boom_post_reply'=>array('reply_parent'),
        'boom_chat_news_manager_settings'=>array('setting_id','edit_min_rank','pin_min_rank','view_ranks','comment_ranks','reply_ranks','react_ranks','edit_ranks','pin_ranks','reply_accent','reply_avatar_size','reply_name_size','reply_text_size','view_min_rank','comment_min_rank','reply_min_rank','react_min_rank','topic_enabled','topic_width','topic_align','topic_text_align','topic_bg','topic_bg_opacity','topic_text_color','topic_text_opacity','topic_border_color','topic_border_width','topic_radius','topic_padding','topic_font_size','topic_max_height','schema_version'),
        'boom_chat_comment_reactions'=>array('reaction_id','id','scope','reply_id','comment_id','post_id','user_id','reaction','created_at'),
        'boom_chat_room_topics'=>array('room_id','segments_json','updated_by','updated_at')
    );
    if (!isset($allowed[$table]) || !in_array($column, $allowed[$table], true) || !cnmTableExists($table)) return false;
    $stmt = $mysqli->prepare('SELECT COUNT(*) AS n FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');
    if (!$stmt) return false;
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row && (int)$row['n'] > 0;
}

function cnmValidRankValues($minimum = 1){
    $values = function_exists('rankList') ? rankList() : array(1,50,70,80,90,100);
    $clean = array();
    foreach ($values as $rank) {
        $rank = (int)$rank;
        if ($rank < (int)$minimum || $rank > 100 || $rank === 69 || $rank === 999 || $rank === 0) continue;
        if (!in_array($rank, $clean, true)) $clean[] = $rank;
    }
    sort($clean, SORT_NUMERIC);
    return $clean;
}
function cnmDefaultRankSets(){
    $members = cnmValidRankValues(1);
    $edit = array_values(array_filter($members, function($rank){ return $rank >= 80; }));
    $pin = array(100);
    return array('view_ranks'=>$members,'comment_ranks'=>$members,'reply_ranks'=>$members,'react_ranks'=>$members,'edit_ranks'=>$edit,'pin_ranks'=>$pin);
}
function cnmNormaliseRanks($value, $key){
    if (is_string($value)) $value = json_decode($value, true);
    if (!is_array($value)) $value = array();
    $minimum = ($key === 'edit_ranks') ? 80 : (($key === 'pin_ranks') ? 70 : 1);
    $valid = cnmValidRankValues($minimum);
    $clean = array();
    foreach ($value as $rank) {
        $rank = (int)$rank;
        if (in_array($rank, $valid, true) && !in_array($rank, $clean, true)) $clean[] = $rank;
    }
    sort($clean, SORT_NUMERIC);
    return $clean;
}

/**
 * Idempotent installation/upgrade. DDL is run from install.php or the admin page,
 * never from every member request. Existing news and room-topic data is retained.
 */
function cnmUpgradeSchema(){
    global $mysqli;
    if (!isset($mysqli) || !($mysqli instanceof mysqli)) return false;

    $settingsTableExisted = cnmTableExists('boom_chat_news_manager_settings');
    $rankColumnsExisted = $settingsTableExisted && cnmColumnExists('boom_chat_news_manager_settings','view_ranks')
        && cnmColumnExists('boom_chat_news_manager_settings','comment_ranks')
        && cnmColumnExists('boom_chat_news_manager_settings','reply_ranks')
        && cnmColumnExists('boom_chat_news_manager_settings','react_ranks')
        && cnmColumnExists('boom_chat_news_manager_settings','edit_ranks')
        && cnmColumnExists('boom_chat_news_manager_settings','pin_ranks');
    $needsRankMigration = !$settingsTableExisted || !$rankColumnsExisted;

    $metaSql = "CREATE TABLE IF NOT EXISTS boom_chat_news_meta (
        news_id INT NOT NULL,
        pinned TINYINT(1) NOT NULL DEFAULT 0,
        pinned_at INT NOT NULL DEFAULT 0,
        edited_at INT NOT NULL DEFAULT 0,
        edited_by INT NOT NULL DEFAULT 0,
        PRIMARY KEY (news_id),
        KEY pinned_order (pinned,pinned_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $reactionSql = "CREATE TABLE IF NOT EXISTS boom_chat_comment_reactions (
        reaction_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        scope VARCHAR(8) NOT NULL,
        reply_id INT NOT NULL,
        post_id INT NOT NULL,
        user_id INT NOT NULL,
        reaction TINYINT UNSIGNED NOT NULL,
        created_at INT NOT NULL DEFAULT 0,
        PRIMARY KEY (reaction_id),
        UNIQUE KEY one_reaction (scope,reply_id,user_id),
        KEY reply_scope (scope,reply_id),
        KEY post_scope (scope,post_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $settingsSql = "CREATE TABLE IF NOT EXISTS boom_chat_news_manager_settings (
        setting_id TINYINT UNSIGNED NOT NULL,
        edit_min_rank INT NOT NULL DEFAULT 80,
        pin_min_rank INT NOT NULL DEFAULT 100,
        view_min_rank INT NOT NULL DEFAULT 1,
        comment_min_rank INT NOT NULL DEFAULT 1,
        reply_min_rank INT NOT NULL DEFAULT 1,
        react_min_rank INT NOT NULL DEFAULT 1,
        view_ranks MEDIUMTEXT NULL,
        comment_ranks MEDIUMTEXT NULL,
        reply_ranks MEDIUMTEXT NULL,
        react_ranks MEDIUMTEXT NULL,
        edit_ranks MEDIUMTEXT NULL,
        pin_ranks MEDIUMTEXT NULL,
        reply_accent CHAR(7) NOT NULL DEFAULT '#8055BF',
        reply_avatar_size SMALLINT NOT NULL DEFAULT 23,
        reply_name_size SMALLINT NOT NULL DEFAULT 11,
        reply_text_size SMALLINT NOT NULL DEFAULT 12,
        topic_enabled TINYINT(1) NOT NULL DEFAULT 1,
        topic_width SMALLINT NOT NULL DEFAULT 100,
        topic_align VARCHAR(6) NOT NULL DEFAULT 'center',
        topic_text_align VARCHAR(6) NOT NULL DEFAULT 'right',
        topic_bg CHAR(7) NOT NULL DEFAULT '#171321',
        topic_bg_opacity SMALLINT NOT NULL DEFAULT 88,
        topic_text_color CHAR(7) NOT NULL DEFAULT '#FFFFFF',
        topic_text_opacity SMALLINT NOT NULL DEFAULT 100,
        topic_border_color CHAR(7) NOT NULL DEFAULT '#805AD5',
        topic_border_width SMALLINT NOT NULL DEFAULT 1,
        topic_radius SMALLINT NOT NULL DEFAULT 10,
        topic_padding SMALLINT NOT NULL DEFAULT 10,
        topic_font_size SMALLINT NOT NULL DEFAULT 13,
        topic_max_height SMALLINT NOT NULL DEFAULT 180,
        schema_version INT NOT NULL DEFAULT 3,
        PRIMARY KEY (setting_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $topicsSql = "CREATE TABLE IF NOT EXISTS boom_chat_room_topics (
        room_id INT NOT NULL,
        segments_json MEDIUMTEXT NOT NULL,
        updated_by INT NOT NULL DEFAULT 0,
        updated_at INT NOT NULL DEFAULT 0,
        PRIMARY KEY (room_id),
        KEY updated_at (updated_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    foreach (array($metaSql,$reactionSql,$settingsSql,$topicsSql) as $sql) if (!$mysqli->query($sql)) return false;

    if (!cnmColumnExists('boom_chat_news_meta','edited_by')) {
        if (!$mysqli->query('ALTER TABLE boom_chat_news_meta ADD COLUMN edited_by INT NOT NULL DEFAULT 0 AFTER edited_at')) return false;
    }

    $settingsColumns = array(
        'edit_min_rank'=>'INT NOT NULL DEFAULT 80','pin_min_rank'=>'INT NOT NULL DEFAULT 100',
        'view_min_rank'=>'INT NOT NULL DEFAULT 1','comment_min_rank'=>'INT NOT NULL DEFAULT 1',
        'reply_min_rank'=>'INT NOT NULL DEFAULT 1','react_min_rank'=>'INT NOT NULL DEFAULT 1',
        'view_ranks'=>'MEDIUMTEXT NULL','comment_ranks'=>'MEDIUMTEXT NULL','reply_ranks'=>'MEDIUMTEXT NULL',
        'react_ranks'=>'MEDIUMTEXT NULL','edit_ranks'=>'MEDIUMTEXT NULL','pin_ranks'=>'MEDIUMTEXT NULL',
        'reply_accent'=>"CHAR(7) NOT NULL DEFAULT '#8055BF'",'reply_avatar_size'=>'SMALLINT NOT NULL DEFAULT 23',
        'reply_name_size'=>'SMALLINT NOT NULL DEFAULT 11','reply_text_size'=>'SMALLINT NOT NULL DEFAULT 12',
        'topic_enabled'=>'TINYINT(1) NOT NULL DEFAULT 1','topic_width'=>'SMALLINT NOT NULL DEFAULT 100',
        'topic_align'=>"VARCHAR(6) NOT NULL DEFAULT 'center'",'topic_text_align'=>"VARCHAR(6) NOT NULL DEFAULT 'right'",
        'topic_bg'=>"CHAR(7) NOT NULL DEFAULT '#171321'",'topic_bg_opacity'=>'SMALLINT NOT NULL DEFAULT 88',
        'topic_text_color'=>"CHAR(7) NOT NULL DEFAULT '#FFFFFF'",'topic_text_opacity'=>'SMALLINT NOT NULL DEFAULT 100',
        'topic_border_color'=>"CHAR(7) NOT NULL DEFAULT '#805AD5'",'topic_border_width'=>'SMALLINT NOT NULL DEFAULT 1',
        'topic_radius'=>'SMALLINT NOT NULL DEFAULT 10','topic_padding'=>'SMALLINT NOT NULL DEFAULT 10',
        'topic_font_size'=>'SMALLINT NOT NULL DEFAULT 13','topic_max_height'=>'SMALLINT NOT NULL DEFAULT 180',
        'schema_version'=>'INT NOT NULL DEFAULT 3'
    );
    foreach ($settingsColumns as $column=>$definition) {
        if (!cnmColumnExists('boom_chat_news_manager_settings',$column)) {
            if (!$mysqli->query("ALTER TABLE boom_chat_news_manager_settings ADD COLUMN `{$column}` {$definition}")) return false;
        }
    }

    foreach (array('boom_news_reply','boom_post_reply') as $table) {
        if (!cnmColumnExists($table,'reply_parent')) {
            if (!$mysqli->query("ALTER TABLE `{$table}` ADD COLUMN reply_parent INT NOT NULL DEFAULT 0, ADD KEY idx_cnm_reply_parent (reply_parent)")) return false;
        }
    }

    if (!$mysqli->query("INSERT IGNORE INTO boom_chat_news_manager_settings (setting_id) VALUES (1)")) return false;

    // Migrate old pin/edit fields into the add-on's metadata table without deleting legacy columns.
    if (cnmColumnExists('boom_news','news_pinned') && cnmColumnExists('boom_news','news_pinned_at') && cnmColumnExists('boom_news','news_edited_at')) {
        $migrate = "INSERT INTO boom_chat_news_meta (news_id,pinned,pinned_at,edited_at)
            SELECT id,COALESCE(news_pinned,0),COALESCE(news_pinned_at,0),COALESCE(news_edited_at,0) FROM boom_news
            ON DUPLICATE KEY UPDATE pinned=IF(VALUES(pinned)=1,1,pinned),pinned_at=GREATEST(pinned_at,VALUES(pinned_at)),edited_at=GREATEST(edited_at,VALUES(edited_at))";
        if (!$mysqli->query($migrate)) return false;
    }

    // Convert legacy minimum-rank settings only during the first schema migration.
    // An intentionally empty array saved later must remain empty.
    if (!$needsRankMigration) {
        $rankState = $mysqli->query("SELECT view_ranks,comment_ranks,reply_ranks,react_ranks,edit_ranks,pin_ranks FROM boom_chat_news_manager_settings WHERE setting_id=1 LIMIT 1");
        if ($rankState && ($rankRow = $rankState->fetch_assoc())) {
            foreach (array('view_ranks','comment_ranks','reply_ranks','react_ranks','edit_ranks','pin_ranks') as $rankKey) {
                if ($rankRow[$rankKey] === null || trim((string)$rankRow[$rankKey]) === '') { $needsRankMigration = true; break; }
            }
        }
    }
    if ($needsRankMigration) {
        $defaults = cnmDefaultRankSets();
        $settings = $mysqli->query("SELECT edit_min_rank,pin_min_rank,view_min_rank,comment_min_rank,reply_min_rank,react_min_rank FROM boom_chat_news_manager_settings WHERE setting_id=1 LIMIT 1");
        if ($settings && ($row = $settings->fetch_assoc())) {
            $sets = array();
            foreach (array('view','comment','reply','react','edit','pin') as $key) {
                $min = max(1,(int)($row[$key.'_min_rank'] ?? 1));
                $minimum = ($key === 'edit' || $key === 'pin') ? 70 : 1;
                $list = array_values(array_filter(cnmValidRankValues($minimum),function($rank) use ($min){ return $rank >= $min; }));
                if ($key === 'edit') $list = array_values(array_filter($list,function($rank){ return $rank >= 80; }));
                if ($key === 'pin' && $min === 100) $list = array(100);
                $sets[$key.'_ranks'] = json_encode($list,JSON_UNESCAPED_UNICODE);
            }
            $stmt = $mysqli->prepare("UPDATE boom_chat_news_manager_settings SET view_ranks=?,comment_ranks=?,reply_ranks=?,react_ranks=?,edit_ranks=?,pin_ranks=?,schema_version=3 WHERE setting_id=1");
            if (!$stmt) return false;
            $stmt->bind_param('ssssss',$sets['view_ranks'],$sets['comment_ranks'],$sets['reply_ranks'],$sets['react_ranks'],$sets['edit_ranks'],$sets['pin_ranks']);
            $ok=$stmt->execute();$stmt->close();if(!$ok)return false;
        } elseif (!$settings) return false;
    }

    // If an older reaction ledger used id/comment_id, mirror the identifiers into the current columns.
    if (cnmColumnExists('boom_chat_comment_reactions','id') && !cnmColumnExists('boom_chat_comment_reactions','reaction_id')) {
        if (!$mysqli->query('ALTER TABLE boom_chat_comment_reactions ADD COLUMN reaction_id BIGINT UNSIGNED NULL')) return false;
        if (!$mysqli->query('UPDATE boom_chat_comment_reactions SET reaction_id=id WHERE reaction_id IS NULL')) return false;
    }
    if (cnmColumnExists('boom_chat_comment_reactions','comment_id') && !cnmColumnExists('boom_chat_comment_reactions','reply_id')) {
        if (!$mysqli->query('ALTER TABLE boom_chat_comment_reactions ADD COLUMN reply_id INT NOT NULL DEFAULT 0')) return false;
        if (!$mysqli->query('UPDATE boom_chat_comment_reactions SET reply_id=comment_id WHERE reply_id=0')) return false;
    }
    return true;
}

/** Lightweight runtime check: no ALTER/CREATE statements during a member request. */
function cnmEnsureSchema(){
    static $ready = null;
    if ($ready !== null) return $ready;
    global $mysqli;
    if (!isset($mysqli) || !($mysqli instanceof mysqli)) return $ready = false;
    $required = array(
        'boom_chat_news_meta'=>array('news_id','pinned','pinned_at','edited_at','edited_by'),
        'boom_chat_comment_reactions'=>array('scope','reply_id','post_id','user_id','reaction'),
        'boom_chat_news_manager_settings'=>array('setting_id','view_ranks','comment_ranks','reply_ranks','react_ranks','edit_ranks','pin_ranks'),
        'boom_chat_room_topics'=>array('room_id','segments_json'),
        'boom_news_reply'=>array('reply_parent'),
        'boom_post_reply'=>array('reply_parent')
    );
    foreach ($required as $table=>$columns) {
        if (!cnmTableExists($table)) return $ready = false;
        foreach ($columns as $column) if (!cnmColumnExists($table,$column)) return $ready = false;
    }
    return $ready = true;
}

function cnmDefaults(){
    $rankSets = cnmDefaultRankSets();
    return array_merge(array(
        'edit_min_rank'=>80,'pin_min_rank'=>100,'view_min_rank'=>1,'comment_min_rank'=>1,'reply_min_rank'=>1,'react_min_rank'=>1,
        'reply_accent'=>'#8055BF','reply_avatar_size'=>23,'reply_name_size'=>11,'reply_text_size'=>12,
        'topic_enabled'=>1,'topic_width'=>100,'topic_align'=>'center','topic_text_align'=>'right','topic_bg'=>'#171321','topic_bg_opacity'=>88,
        'topic_text_color'=>'#FFFFFF','topic_text_opacity'=>100,'topic_border_color'=>'#805AD5','topic_border_width'=>1,
        'topic_radius'=>10,'topic_padding'=>10,'topic_font_size'=>13,'topic_max_height'=>180
    ),$rankSets);
}
function cnmSettings(){
    global $mysqli;
    static $settingsCache = null;
    if ($settingsCache !== null) return $settingsCache;
    $settings = cnmDefaults();
    if (!cnmEnsureSchema()) return $settingsCache = $settings;
    $result = $mysqli->query('SELECT * FROM boom_chat_news_manager_settings WHERE setting_id=1 LIMIT 1');
    if ($result && ($row=$result->fetch_assoc())) {
        foreach ($settings as $key=>$default) {
            if (!array_key_exists($key,$row)) continue;
            if (in_array($key,array('view_ranks','comment_ranks','reply_ranks','react_ranks','edit_ranks','pin_ranks'),true)) {
                $settings[$key] = cnmNormaliseRanks($row[$key],$key);
            } elseif (in_array($key,array('topic_bg','topic_text_color','topic_border_color','reply_accent'),true)) {
                $color=(string)$row[$key]; if (preg_match('/\A#[0-9a-fA-F]{6}\z/',$color)) $settings[$key]=strtoupper($color);
            } elseif (in_array($key,array('topic_align','topic_text_align'),true)) {
                if (in_array($row[$key],array('left','center','right'),true)) $settings[$key]=$row[$key];
            } else $settings[$key]=(int)$row[$key];
        }
    }
    $settings['reply_avatar_size']=max(18,min(28,(int)$settings['reply_avatar_size']));
    $settings['reply_name_size']=max(10,min(13,(int)$settings['reply_name_size']));
    $settings['reply_text_size']=max(11,min(14,(int)$settings['reply_text_size']));
    $settings['topic_width']=max(45,min(100,(int)$settings['topic_width']));
    $settings['topic_bg_opacity']=max(5,min(100,(int)$settings['topic_bg_opacity']));
    $settings['topic_text_opacity']=max(5,min(100,(int)$settings['topic_text_opacity']));
    $settings['topic_border_width']=max(0,min(8,(int)$settings['topic_border_width']));
    $settings['topic_radius']=max(0,min(32,(int)$settings['topic_radius']));
    $settings['topic_padding']=max(3,min(24,(int)$settings['topic_padding']));
    $settings['topic_font_size']=max(9,min(24,(int)$settings['topic_font_size']));
    $settings['topic_max_height']=max(60,min(320,(int)$settings['topic_max_height']));
    $settings['topic_enabled']=(int)$settings['topic_enabled']===1?1:0;
    return $settingsCache = $settings;
}
function cnmUserRank(){ global $data; return (int)($data['user_rank']??0); }
function cnmUserCan($permission){
    $settings=cnmSettings();
    $key=$permission.'_ranks';
    return isset($settings[$key]) && in_array(cnmUserRank(),$settings[$key],true);
}
function cnmCanViewNews(){ return !cnmIsEnabled() || (!empty($GLOBALS['data']['user_id']) && cnmUserCan('view')); }
function cnmCanCommentNews(){ return !cnmIsEnabled() || (!empty($GLOBALS['data']['user_id']) && cnmUserCan('comment')); }
function cnmCanEditNews($news=array()){
    global $data;
    if (empty($data['user_id']) || !cnmIsEnabled()) return false;
    return cnmUserCan('edit');
}
function cnmCanPinNews(){
    global $data;
    if (empty($data['user_id']) || !cnmIsEnabled()) return false;
    return cnmUserCan('pin');
}
function cnmCanViewCommentThread($scope,$postId){
    global $data;
    if(empty($data['user_id']) || !cnmIsEnabled() || !cnmUserCan('view')) return false;
    if($scope==='wall') return function_exists('useWall') && useWall() && canPostAction((int)$postId) && !empty(wallDetails((int)$postId));
    return !empty(newsDetails((int)$postId));
}
function cnmCanReplyOnComment($scope,$postId){
    global $data;
    if(empty($data['user_id']) || (function_exists('muted') && muted()) || !cnmIsEnabled() || !cnmUserCan('view') || !cnmUserCan('reply') || !boomAllow(1)) return false;
    if(!cnmCanViewCommentThread($scope,(int)$postId)) return false;
    if($scope==='wall'){
        if(!function_exists('useWall') || !useWall() || !canPostAction((int)$postId)) return false;
        $post=wallDetails((int)$postId);
        return !empty($post) && allowWallComment($post);
    }
    $post=newsDetails((int)$postId);
    return !empty($post) && allowNewsComment($post) && canReplyNews();
}
function cnmCanReactToComment($scope,$postId){
    global $data;
    if(empty($data['user_id']) || (function_exists('muted') && muted()) || !cnmIsEnabled() || !cnmUserCan('view') || !cnmUserCan('react') || !boomAllow(1)) return false;
    if(!cnmCanViewCommentThread($scope,(int)$postId)) return false;
    // Comment reactions have their own rank permission. They must not depend on
    // whether the author enabled likes on the parent news/wall post.
    if($scope==='wall'){
        if(!function_exists('useWall') || !useWall() || !canPostAction((int)$postId)) return false;
        return !empty(wallDetails((int)$postId));
    }
    return !empty(newsDetails((int)$postId));
}

function cnmNewsMeta($id){
    global $mysqli;
    $id=(int)$id;$meta=array('pinned'=>0,'pinned_at'=>0,'edited_at'=>0);
    if($id<1 || !cnmEnsureSchema()) return $meta;
    $stmt=$mysqli->prepare('SELECT pinned,pinned_at,edited_at FROM boom_chat_news_meta WHERE news_id=? LIMIT 1');
    if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();if($res && ($row=$res->fetch_assoc()))$meta=array_merge($meta,$row);$stmt->close();}
    else if(cnmColumnExists('boom_news','news_pinned')){
        $stmt=$mysqli->prepare('SELECT news_pinned AS pinned,news_pinned_at AS pinned_at,news_edited_at AS edited_at FROM boom_news WHERE id=? LIMIT 1');
        if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();if($res && ($row=$res->fetch_assoc()))$meta=array_merge($meta,$row);$stmt->close();}
    }
    return array_map('intval',$meta);
}
function cnmAttachNewsMeta($news){
    if(!is_array($news) || empty($news['id'])) return $news;
    $meta=cnmNewsMeta($news['id']);
    $news['news_pinned']=$meta['pinned'];$news['news_pinned_at']=$meta['pinned_at'];$news['news_edited_at']=$meta['edited_at'];
    return $news;
}
function cnmNewsOrderBy(){
    if(!cnmEnsureSchema()) return 'news_date DESC, id DESC';
    return "COALESCE((SELECT pinned FROM boom_chat_news_meta WHERE news_id=boom_news.id),0) DESC, COALESCE((SELECT pinned_at FROM boom_chat_news_meta WHERE news_id=boom_news.id),0) DESC, boom_news.news_date DESC, boom_news.id DESC";
}
function cnmReactionLabels(){ return array(1=>'إعجاب',2=>'عدم إعجاب',3=>'حب',4=>'ضحك'); }
function cnmReactionIconPath($type){
    $icons=array(1=>'like.svg',2=>'dislike.svg',3=>'love.svg',4=>'funny.svg');
    return 'default_images/reaction/'.($icons[(int)$type]??'like.svg');
}
function cnmCommentReactionBar($reply,$scope){
    global $mysqli,$data;
    if(!cnmEnsureSchema() || empty($data['user_id'])) return '';
    $replyId=(int)($reply['reply_id']??0);$postId=(int)($reply['parent_id']??0);$scope=$scope==='wall'?'wall':'news';
    if($replyId<1||$postId<1) return '';
    $allowed=cnmCanReactToComment($scope,$postId);
    $counts=array(1=>0,2=>0,3=>0,4=>0);$mine=0;$total=0;
    $stmt=$mysqli->prepare('SELECT reaction,COUNT(*) AS total,SUM(user_id=?) AS mine FROM boom_chat_comment_reactions WHERE scope=? AND reply_id=? AND post_id=? GROUP BY reaction');
    if($stmt){$uid=(int)$data['user_id'];$stmt->bind_param('isii',$uid,$scope,$replyId,$postId);$stmt->execute();$res=$stmt->get_result();if($res)while($r=$res->fetch_assoc()){$type=(int)$r['reaction'];if(isset($counts[$type])){$counts[$type]=(int)$r['total'];$total+=(int)$r['total'];if((int)$r['mine']>0)$mine=$type;}}$stmt->close();}
    $triggerCount = $mine > 0 ? $counts[$mine] : $total;
    $trigger=$mine>0?'<img class="cnm-reaction-selected-icon" src="'.cnmReactionIconPath($mine).'" alt="'.cnmReactionLabels()[$mine].'">':'<i class="fa fa-heart-o"></i>';
    $html='<div class="cnm-comment-reactions'.($allowed?'':' cnm-reactions-readonly').'" id="cnm-reactions-'.$scope.'-'.$replyId.'">'
        .'<button type="button" class="cnm-reaction-trigger" '.($allowed?'onclick="cnmToggleCommentReactions(this,event)"':'disabled').' aria-expanded="false" aria-label="التفاعلات">'.$trigger.'<span class="cnm-reaction-total">'.$triggerCount.'</span></button>';
    if($allowed){
        $html.='<div class="cnm-reaction-palette" hidden>';
        foreach(cnmReactionLabels() as $type=>$label){
            $active=$mine===$type?' cnm-reaction-active':'';
            $html.='<button type="button" class="cnm-reaction-option boom_request'.$active.'" data-boom="addons/chat_news_manager/system/action.php" name="cnm_comment_react" data-id="'.$replyId.'" data-post="'.$postId.'" data-scope="'.$scope.'" data-type="'.$type.'" title="'.htmlspecialchars($label,ENT_QUOTES,'UTF-8').'">'
                .'<img src="'.cnmReactionIconPath($type).'" alt=""><span>'.$counts[$type].'</span></button>';
        }
        $html.='</div>';
    }
    return $html.'</div>';
}

function cnmReplyCount($scope,$postId,$rootId){
    global $mysqli;
    $table=$scope==='wall'?'boom_post_reply':'boom_news_reply';
    $stmt=$mysqli->prepare("SELECT COUNT(reply_id) AS total FROM `{$table}` WHERE parent_id=? AND reply_parent=?");
    if(!$stmt)return 0;$stmt->bind_param('ii',$postId,$rootId);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():null;$stmt->close();return $row?(int)$row['total']:0;
}
function cnmRenderChildReply($reply,$scope,$postId,$rootId){
    $scope=$scope==='wall'?'wall':'news';
    $replyId=(int)$reply['reply_id'];$userId=(int)$reply['user_id'];
    $idPrefix=$scope==='wall'?'wreply':'nreply';
    $name=htmlspecialchars((string)($reply['user_name']??''),ENT_QUOTES,'UTF-8');
    $date=displayDate($reply['reply_date']);
    $avatar=myAvatar($reply['user_tumb']);
    $content=boomPostIt($reply,$reply['reply_content']);
    $style=cnmSettings();
    $accent=htmlspecialchars($style['reply_accent'],ENT_QUOTES,'UTF-8');
    $avatarSize=(int)$style['reply_avatar_size'];$nameSize=(int)$style['reply_name_size'];$textSize=(int)$style['reply_text_size'];
    $delete='';
    $canDelete=$scope==='wall'?canDeleteWallReply($reply):canDeleteNewsReply($reply);
    if($canDelete){$type=$scope==='wall'?'wall_reply':'news_reply';$delete='<button type="button" class="cnm-child-delete boom_request" data-boom="box/delete_post" data-type="'.$type.'" data-id="'.$replyId.'" title="حذف الرد"><i class="fa fa-times"></i></button>';}
    $html='<div class="cnm-inline-reply-item" id="'.$idPrefix.$replyId.'" data-reply-id="'.$replyId.'" style="--cnm-reply-accent:'.$accent.';--cnm-reply-avatar:'.$avatarSize.'px;--cnm-reply-name:'.$nameSize.'px;--cnm-reply-text:'.$textSize.'px">'
        .'<img class="cnm-inline-reply-avatar" src="'.htmlspecialchars($avatar,ENT_QUOTES,'UTF-8').'" alt="">'
        .'<div class="cnm-inline-reply-body"><div class="cnm-inline-reply-head"><span class="'.myColor($reply).' cnm-inline-reply-name get_info" data="'.$userId.'">'.$name.'</span><time>'.$date.'</time>'.$delete.'</div>'
        .'<div class="cnm-inline-reply-text">'.$content.'</div></div></div>';
    return $html;
}
function cnmRenderReplyTree($reply,$scope,$postId,$depth=0){
    global $mysqli;
    $scope=$scope==='wall'?'wall':'news';$table=$scope==='wall'?'boom_post_reply':'boom_news_reply';
    $replyId=(int)$reply['reply_id'];$postId=(int)$postId;
    if((int)($reply['reply_parent']??0)>0) return cnmRenderChildReply($reply,$scope,$postId,(int)$reply['reply_parent']);
    $reply['cnm_scope']=$scope;$reply['cnm_post_id']=$postId;$reply['cnm_is_child']=0;
    $count=cnmReplyCount($scope,$postId,$replyId);$reply['cnm_child_count']=$count;$reply['cnm_initial_child_html']='';$reply['cnm_last_child_id']=0;$reply['cnm_more_html']='';
    if($count>0){
        $stmt=$mysqli->prepare("SELECT r.*,u.* FROM `{$table}` r JOIN boom_users u ON u.user_id=r.reply_user WHERE r.parent_id=? AND r.reply_parent=? ORDER BY r.reply_id DESC LIMIT 1");
        if($stmt){$stmt->bind_param('ii',$postId,$replyId);$stmt->execute();$res=$stmt->get_result();if($res && ($child=$res->fetch_assoc())){$reply['cnm_initial_child_html']=cnmRenderChildReply($child,$scope,$postId,$replyId);$reply['cnm_last_child_id']=(int)$child['reply_id'];}$stmt->close();}
    }
    if($count>1 && $reply['cnm_last_child_id']>0){
        $moreId='cnm-more-replies-'.$scope.'-'.$replyId;
        $reply['cnm_more_html']='<button type="button" id="'.$moreId.'" class="cnm-more-replies boom_request" data-boom="addons/chat_news_manager/system/action.php" name="cnm_load_replies" data-scope="'.$scope.'" data-post="'.$postId.'" data-comment="'.$replyId.'" data-last="'.(int)$reply['cnm_last_child_id'].'"><i class="fa fa-angle-down"></i> المزيد من الردود</button>';
    }
    return boomTemplate($scope==='wall'?'element/wall_reply':'element/news_reply',$reply);
}
function cnmDeleteReplyBranch($scope,$postId,$replyId){
    global $mysqli;
    $scope=$scope==='wall'?'wall':'news';$table=$scope==='wall'?'boom_post_reply':'boom_news_reply';
    $postId=(int)$postId;$replyId=(int)$replyId;if($postId<1||$replyId<1)return 0;
    $all=array($replyId);$frontier=array($replyId);
    for($depth=0;$depth<8&&!empty($frontier);$depth++){
        $ids=implode(',',array_map('intval',$frontier));
        $q=$mysqli->query("SELECT reply_id FROM `{$table}` WHERE parent_id={$postId} AND reply_parent IN ({$ids}) LIMIT 1000");$next=array();
        if($q)while($r=$q->fetch_assoc()){$child=(int)$r['reply_id'];if($child>0&&!in_array($child,$all,true)){$all[]=$child;$next[]=$child;}}
        $frontier=$next;
    }
    $list=implode(',',array_map('intval',$all));if($list==='')return 0;
    $mysqli->query("DELETE FROM boom_chat_comment_reactions WHERE scope='{$scope}' AND post_id={$postId} AND reply_id IN ({$list})");
    $mysqli->query("DELETE FROM `{$table}` WHERE parent_id={$postId} AND reply_id IN ({$list})");
    return count($all);
}
function cnmReplyToCommentForm($reply,$scope,$postId){
    $scope=$scope==='wall'?'wall':'news';$replyId=(int)$reply['reply_id'];$postId=(int)$postId;
    $action=$scope==='wall'?'action/action_wall':'action/action_news';$name=$scope==='wall'?'acu_reply_wall':'acu_nreply';
    $inputId='cnm-reply-input-'.$scope.'-'.$replyId;$wrapId='cnm-inline-reply-'.$scope.'-'.$replyId;$formId='cnm-inline-reply-form-'.$scope.'-'.$replyId;
    return '<div class="cnm-inline-reply" id="'.$wrapId.'" hidden><form id="'.$formId.'" class="boom_submit cnm-inline-reply-form" data-boom="'.$action.'" name="'.$name.'" data-id="'.$postId.'" data-form-check="'.$inputId.'">'
        .'<input class="form_data" type="hidden" name="reply_to" value="'.$replyId.'">'
        .'<input class="add_comment full_input form_data cnm-inline-reply-input" id="'.$inputId.'" type="text" name="content" maxlength="500" autocomplete="off" placeholder="اكتب ردك...">'
        .'<button type="submit" class="cnm-inline-reply-send" title="إرسال الرد"><i class="fa fa-paper-plane"></i></button></form></div>';
}
function cnmSafeSegments($input){
    if(is_string($input))$input=json_decode($input,true);
    if(!is_array($input)||count($input)>160)return false;
    $clean=array();$total=0;
    foreach($input as $segment){
        if(!is_array($segment)||!isset($segment['text'])||!is_string($segment['text']))continue;
        $text=str_replace(array("\0","\r"),array('',''),$segment['text']);$len=function_exists('mb_strlen')?mb_strlen($text,'UTF-8'):strlen($text);$total+=$len;if($total>4000)return false;if($len===0)continue;
        $color=isset($segment['color'])&&preg_match('/\A#[0-9a-fA-F]{6}\z/',(string)$segment['color'])?strtoupper($segment['color']):'';
        $opacity=isset($segment['opacity'])?(float)$segment['opacity']:1.0;$opacity=max(0.2,min(1.0,$opacity));
        $clean[]=array('text'=>$text,'color'=>$color,'opacity'=>round($opacity,2),'bold'=>!empty($segment['bold'])?1:0,'italic'=>!empty($segment['italic'])?1:0,'underline'=>!empty($segment['underline'])?1:0);
    }
    return $clean;
}
function cnmSegmentsPlain($segments){$text='';foreach($segments as $segment)$text.=(string)$segment['text'];return trim($text);}
function cnmRenderSegments($segments){
    $html='';foreach($segments as $segment){$text=nl2br(htmlspecialchars((string)$segment['text'],ENT_QUOTES,'UTF-8'),false);$styles=array();if(!empty($segment['color']))$styles[]='color:'.$segment['color'];if(isset($segment['opacity'])&&(float)$segment['opacity']<1)$styles[]='opacity:'.number_format((float)$segment['opacity'],2,'.','');if(!empty($segment['bold']))$styles[]='font-weight:700';if(!empty($segment['italic']))$styles[]='font-style:italic';if(!empty($segment['underline']))$styles[]='text-decoration:underline';$html.=$styles?'<span style="'.implode(';',$styles).'">'.$text.'</span>':$text;}
    return $html;
}
function cnmTopicStyle(){
    $s=cnmSettings();return array('width'=>(int)$s['topic_width'],'align'=>$s['topic_align'],'text_align'=>$s['topic_text_align'],'bg'=>$s['topic_bg'],'bg_opacity'=>(int)$s['topic_bg_opacity'],'text_color'=>$s['topic_text_color'],'text_opacity'=>(int)$s['topic_text_opacity'],'border_color'=>$s['topic_border_color'],'border_width'=>(int)$s['topic_border_width'],'radius'=>(int)$s['topic_radius'],'padding'=>(int)$s['topic_padding'],'font_size'=>(int)$s['topic_font_size'],'max_height'=>(int)$s['topic_max_height']);
}
function cnmGetRoomTopic($room){
    global $lang,$mysqli;$roomId=(int)($room['room_id']??0);$plain=trim((string)($room['topic']??''));$settings=cnmSettings();if(!$settings['topic_enabled']||($plain===''&&$roomId<1))return array();$content='';
    if($roomId>0){$stmt=$mysqli->prepare('SELECT segments_json FROM boom_chat_room_topics WHERE room_id=? LIMIT 1');if($stmt){$stmt->bind_param('i',$roomId);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():false;$stmt->close();if($row){$segments=cnmSafeSegments($row['segments_json']);if($segments!==false)$content=cnmRenderSegments($segments);}}}
    if($content===''&&$plain!=='')$content=processUserData($plain);if($content==='')return array();return array('room'=>$roomId,'icon'=>specialLogIcon('topic.svg'),'title'=>$lang['topic_title']??'الموضوع','content'=>$content,'cnm_style'=>cnmTopicStyle());
}
function cnmClearRoomTopic($roomId){global $mysqli;$roomId=(int)$roomId;if($roomId<1)return;$stmt=$mysqli->prepare('DELETE FROM boom_chat_room_topics WHERE room_id=?');if($stmt){$stmt->bind_param('i',$roomId);$stmt->execute();$stmt->close();}}

function cnmPinnedNewsBar(){
    global $mysqli;
    if(!cnmIsEnabled()||!cnmEnsureSchema())return '';
    $q=$mysqli->query("SELECT n.id,n.news_message,n.news_file,n.news_file_type,n.news_date,u.user_name FROM boom_news n JOIN boom_users u ON u.user_id=n.news_poster JOIN boom_chat_news_meta m ON m.news_id=n.id WHERE m.pinned=1 ORDER BY m.pinned_at DESC,n.news_date DESC");
    if(!$q||!$q->num_rows)return '';$html='<div id="cnm_pinned_news" class="cnm-pinned-news" dir="rtl"><div class="cnm-pin-head"><button type="button" class="cnm-pin-expand" onclick="cnmTogglePinned()" aria-label="فتح المنشور المثبت">+</button><span class="cnm-pin-label"><i class="fa fa-thumbtack"></i> المنشورات المثبتة</span></div><div class="cnm-pin-list">';
    while($row=$q->fetch_assoc()){$id=(int)$row['id'];$snippet=trim(strip_tags((string)$row['news_message']));if($snippet==='')$snippet=$row['news_file']!==''?'مرفق منشور':'';$snippet=function_exists('mb_substr')?mb_substr($snippet,0,70,'UTF-8'):substr($snippet,0,70);$html.='<button type="button" class="cnm-pin-item" data-news-id="'.$id.'" onclick="cnmSelectPinned('.$id.',this)"><span class="cnm-pin-item-author">'.htmlspecialchars((string)$row['user_name'],ENT_QUOTES,'UTF-8').'</span><span class="cnm-pin-item-text">'.htmlspecialchars($snippet,ENT_QUOTES,'UTF-8').'</span></button>';}
    return $html.'</div><div id="cnm_pinned_full" class="cnm-pinned-full" hidden></div></div>';
}
function cnmPinnedNewsPostHtml($id){
    global $mysqli,$data;$id=(int)$id;if($id<1)return '';$stmt=$mysqli->prepare("SELECT n.*,u.*,(SELECT COUNT(reply_id) FROM boom_news_reply WHERE parent_id=n.id) AS reply_count,(SELECT like_type FROM boom_news_like WHERE uid=? AND like_post=n.id) AS liked FROM boom_news n JOIN boom_users u ON u.user_id=n.news_poster JOIN boom_chat_news_meta m ON m.news_id=n.id WHERE n.id=? AND m.pinned=1 LIMIT 1");if(!$stmt)return '';$uid=(int)$data['user_id'];$stmt->bind_param('ii',$uid,$id);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():false;$stmt->close();if(!$row)return '';$html=boomTemplate('element/news',$row);return preg_replace('/id="boom_news'.(int)$id.'"/','id="cnm_expanded_news'.(int)$id.'"',$html,1);
}
?>
