<?php
/* Legacy Room_wall helpers retained for old diary records and markup. */
function newsReplyCountgen($id){
    global $mysqli;
    $id = (int)$id;
    $get_count = $mysqli->query("SELECT COUNT(reply_id) AS total FROM boom_gen_reply WHERE parent_id = '{$id}'");
    $row = $get_count ? $get_count->fetch_assoc() : array('total' => 0);
    return (int)$row['total'];
}

function rwsDiaryById($id){
    global $mysqli;
    $stmt = $mysqli->prepare('SELECT * FROM boom_gen WHERE id=? LIMIT 1');
    if(!$stmt) return null;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row;
}

function showNewsPostgen($id){
    global $mysqli, $data;
    $id = (int)$id;
    $gen_content = '';
    $get_gen = $mysqli->query("SELECT boom_gen.*, boom_users.*,
        (SELECT COUNT(parent_id) FROM boom_gen_reply WHERE parent_id = boom_gen.id) AS reply_count,
        (SELECT like_type FROM boom_gen_like WHERE uid = '{$data['user_id']}' AND like_post = boom_gen.id LIMIT 1) AS liked
        FROM boom_gen JOIN boom_users ON boom_gen.news_poster = boom_users.user_id
        WHERE boom_gen.id = '{$id}' LIMIT 1");
    if($get_gen && $get_gen->num_rows > 0){
        $gen = $get_gen->fetch_assoc();
        if(rwsCanSeeDiary($gen)){
            $gen_content = genTemplate('element/gen', $gen);
        }
    }
    return $gen_content;
}

function getLikesgen($post, $liked, $type){
    global $mysqli;
    if($type !== 'gen') return '';
    $post = (int)$post;
    $result = array('like_post'=>$post,'like_count'=>0,'dislike_count'=>0,'love_count'=>0,'fun_count'=>0,'liked'=>'','disliked'=>'','loved'=>'','funned'=>'');
    switch((int)$liked){
        case 1: $result['liked'] = ' liked'; break;
        case 2: $result['disliked'] = ' liked'; break;
        case 3: $result['loved'] = ' liked'; break;
        case 4: $result['funned'] = ' liked'; break;
    }
    $get_like = $mysqli->query("SELECT like_type FROM boom_gen_like WHERE like_post = '{$post}'");
    if($get_like){
        while($like = $get_like->fetch_assoc()){
            if((int)$like['like_type'] === 1) $result['like_count']++;
            elseif((int)$like['like_type'] === 2) $result['dislike_count']++;
            elseif((int)$like['like_type'] === 3) $result['love_count']++;
            elseif((int)$like['like_type'] === 4) $result['fun_count']++;
        }
    }
    return genTemplate('element/likes_gen', $result);
}

function genTemplate($getpage, $boom = ''){
    global $data, $lang, $mysqli, $cody;
    $allowed = array('element/gen','element/likes_gen','element/gen_reply','element/gen_comment_item','element/user');
    if(!in_array($getpage, $allowed, true)) return '';
    $page = BOOM_PATH . '/addons/Room_wall/system/' . $getpage . '.php';
    if(!is_file($page)) return '';
    ob_start();
    require $page;
    return ob_get_clean();
}

function canPostAdvNews(){ global $data, $addons; return boomAllow((int)$addons['custom1']); }
function canReplyAdvNews(){ global $data, $addons; return boomAllow((int)$addons['custom2']); }
function canpinpost(){ global $data, $addons; return boomAllow((int)$addons['custom7']); }
function canDelPostAdvNews(){ global $data, $addons; return boomAllow((int)$addons['custom3']); }
function canLikeAdvNews(){ global $data, $addons; return boomAllow((int)$addons['custom4']); }
function canDelAdvNewsReply(){ global $data, $addons; return boomAllow((int)$addons['custom5']); }

function checkAdvNewsNotify(){
    global $mysqli, $data;
    $id = (int)$data['user_id'];
    $get = $mysqli->query("SELECT COUNT(*) AS gen_count FROM boom_gen WHERE news_date > '{$data['user_gen']}'");
    $row = $get ? $get->fetch_assoc() : array('gen_count'=>0);
    return (int)$row['gen_count'];
}
function countRoomPostsWall(){ return checkAdvNewsNotify(); }

/* Combined diary + story implementation. All new symbols are namespaced rws*. */
function rwsDefaultSettings(){
    return array(
        'general' => array('stories_enabled'=>1,'diaries_enabled'=>1,'settings_page_enabled'=>1,'menu_enabled'=>1,'menu_label'=>'القصص واليوميات'),
        'stories' => array(
            'view_rank'=>1,'publish_rank'=>1,'free_rank'=>1,'delete_rank'=>100,'edit_rank'=>100,'pin_rank'=>100,
            'own_edit_rank'=>1,'own_delete_rank'=>1,'own_pin_rank'=>1,
            'react_rank'=>1,'reply_rank'=>1,'viewers_rank'=>1,'cooldown_minutes'=>0,'paid_enabled'=>0,
            'notify_friends'=>1,'notify_reactions'=>1,'notify_replies'=>1,'duration_hours'=>24,'display_seconds'=>7,
            'max_video_mb'=>20,'max_image_mb'=>10,'max_audio_mb'=>10,'max_chars'=>1500,'line_breaks_enabled'=>1,
            'card_height'=>170,'circle_size'=>62,'circle_gap'=>12,
            'ring_public'=>'#24b56b','ring_private'=>'#8b5cf6','ring_seen'=>'#9ca3af',
            'ring_public_width'=>3,'ring_private_width'=>3,'ring_seen_width'=>3,
            'ring_places'=>array('public_chat'=>1,'private_chat'=>1,'online_list'=>1,'profile'=>1),
            'ring_public_places'=>array('public_chat'=>1,'private_chat'=>1,'online_list'=>1,'profile'=>1),
            'ring_private_places'=>array('public_chat'=>1,'private_chat'=>1,'online_list'=>1,'profile'=>1),
            'prices'=>array('video'=>array('amount'=>0,'currency'=>'gold'),'image'=>array('amount'=>0,'currency'=>'gold'),'audio'=>array('amount'=>0,'currency'=>'gold'),'text'=>array('amount'=>0,'currency'=>'gold')),'reaction_icons'=>array('','','','')
        ),
        'diaries' => array(
            'view_rank'=>1,'publish_rank'=>1,'free_rank'=>1,'delete_rank'=>100,'edit_rank'=>100,'pin_rank'=>100,
            'own_edit_rank'=>1,'own_delete_rank'=>1,'own_pin_rank'=>1,
            'react_rank'=>1,'reply_rank'=>1,'comments_enabled'=>1,'comment_replies_enabled'=>1,'comment_reply_to_reply_enabled'=>1,'comment_reactions_enabled'=>1,'comment_reply_rank'=>1,'comment_reply_to_reply_rank'=>1,'comment_react_rank'=>1,'comment_max_chars'=>500,'cooldown_minutes'=>0,'paid_enabled'=>0,
            'max_video_mb'=>20,'max_image_mb'=>10,'max_audio_mb'=>10,'max_chars'=>1500,'line_breaks_enabled'=>1,'duration_days'=>30,'notify_reactions'=>1,'notify_replies'=>1,
            'prices'=>array('video'=>array('amount'=>0,'currency'=>'gold'),'image'=>array('amount'=>0,'currency'=>'gold'),'audio'=>array('amount'=>0,'currency'=>'gold'),'text'=>array('amount'=>0,'currency'=>'gold'))
        )
    );
}

function rwsSettings(){
    global $addons;
    $defaults = rwsDefaultSettings();
    $raw = isset($addons['custom10']) ? (string)$addons['custom10'] : '';
    $saved = json_decode($raw, true);
    if(!is_array($saved)) return $defaults;

    // Migrate the previous owner on/off switches to CodyChat rank thresholds.
    // Enabled meant all members; disabled meant nobody except add-on managers.
    foreach(array('stories','diaries') as $section){
        if(!isset($saved[$section]) || !is_array($saved[$section])) continue;
        foreach(array('edit','delete','pin') as $action){
            $rankKey = 'own_' . $action . '_rank';
            $legacyKey = 'own_' . $action . '_enabled';
            if(!array_key_exists($rankKey, $saved[$section]) && array_key_exists($legacyKey, $saved[$section])){
                $saved[$section][$rankKey] = !empty($saved[$section][$legacyKey]) ? 1 : 999;
            }
            unset($saved[$section][$legacyKey]);
        }
    }
    // Retire the previous optional minimum-length settings; comments now allow one character.
    if(isset($saved['diaries']) && is_array($saved['diaries'])){
        unset($saved['diaries']['comment_min_enabled'],$saved['diaries']['comment_min_chars']);
    }
    return array_replace_recursive($defaults, $saved);
}

function rwsSaveSettings($settings){
    global $mysqli;
    if(!canManageAddons() || !is_array($settings)) return false;
    $defaults = rwsDefaultSettings();
    $clean = array_replace_recursive($defaults, $settings);
    unset($clean['diaries']['comment_min_enabled'],$clean['diaries']['comment_min_chars']);
    $menuLabel = isset($clean['general']['menu_label']) ? rwsSafeText($clean['general']['menu_label'], 40) : 'القصص واليوميات';
    $clean['general']['menu_label'] = $menuLabel !== '' ? $menuLabel : 'القصص واليوميات';
    unset($clean['general']['menu_position']);
    foreach(array('stories_enabled','diaries_enabled','settings_page_enabled','menu_enabled') as $toggle){
        $clean['general'][$toggle] = !empty($clean['general'][$toggle]) ? 1 : 0;
    }
    $clean['stories']['circle_gap'] = max(2, min(28, (int)$clean['stories']['circle_gap']));
    $clean['stories']['card_height'] = max(130, min(250, (int)$clean['stories']['card_height']));
    $clean['stories']['circle_size'] = max(48, min(88, (int)$clean['stories']['circle_size']));
    $validRanks = function_exists('rankList') ? rankList() : array(0,1,50,70,80,90,100,999);
    if(function_exists('botRank')) $validRanks = array_values(array_diff($validRanks, array((int)botRank())));
    foreach(array('stories','diaries') as $section){
        foreach(array('edit','delete','pin') as $selfAction){
            $selfRankKey = 'own_' . $selfAction . '_rank';
            $selfRank = isset($clean[$section][$selfRankKey]) ? (int)$clean[$section][$selfRankKey] : 1;
            $clean[$section][$selfRankKey] = in_array($selfRank, $validRanks, true) ? $selfRank : 1;
            unset($clean[$section]['own_' . $selfAction . '_enabled']);
        }
        $clean[$section]['paid_enabled'] = !empty($clean[$section]['paid_enabled']) ? 1 : 0;
        $clean[$section]['cooldown_minutes'] = max(0, min(10080, (int)$clean[$section]['cooldown_minutes']));
        $clean[$section]['max_video_mb'] = max(1, min(50, (int)$clean[$section]['max_video_mb']));
        $clean[$section]['max_image_mb'] = max(1, min(50, (int)$clean[$section]['max_image_mb']));
        $clean[$section]['max_audio_mb'] = max(1, min(50, (int)$clean[$section]['max_audio_mb']));
        $clean[$section]['max_chars'] = max(10, min(1500, (int)$clean[$section]['max_chars']));
        $clean[$section]['line_breaks_enabled'] = !empty($clean[$section]['line_breaks_enabled']) ? 1 : 0;
        if($section === 'diaries'){
            $clean[$section]['comments_enabled'] = !empty($clean[$section]['comments_enabled']) ? 1 : 0;
            $clean[$section]['comment_replies_enabled'] = !empty($clean[$section]['comment_replies_enabled']) ? 1 : 0;
            $clean[$section]['comment_reply_to_reply_enabled'] = !empty($clean[$section]['comment_reply_to_reply_enabled']) ? 1 : 0;
            $clean[$section]['comment_reactions_enabled'] = !empty($clean[$section]['comment_reactions_enabled']) ? 1 : 0;
            // Comments and replies accept any non-empty length; only the admin maximum applies.
            $clean[$section]['comment_max_chars'] = max(20, min(500, (int)$clean[$section]['comment_max_chars']));
            foreach(array('comment_reply_rank','comment_reply_to_reply_rank','comment_react_rank') as $rankField){
                $rank = isset($clean[$section][$rankField]) ? (int)$clean[$section][$rankField] : 1;
                $clean[$section][$rankField] = in_array($rank, $validRanks, true) ? $rank : 1;
            }
        }
        foreach(array('text','image','video','audio') as $kind){
            $clean[$section]['prices'][$kind]['amount'] = max(0, min(1000000, (int)$clean[$section]['prices'][$kind]['amount']));
            if(!in_array($clean[$section]['prices'][$kind]['currency'], array('gold','ruby','both'), true)) $clean[$section]['prices'][$kind]['currency']='gold';
        }
    }
    $clean['stories']['duration_hours'] = max(1, min(168, (int)$clean['stories']['duration_hours']));
    $clean['stories']['display_seconds'] = max(3, min(30, (int)$clean['stories']['display_seconds']));
    foreach(array('notify_friends','notify_reactions','notify_replies') as $notify){ $clean['stories'][$notify]=!empty($clean['stories'][$notify])?1:0; }
    foreach(array('notify_reactions','notify_replies') as $notify){ $clean['diaries'][$notify]=!empty($clean['diaries'][$notify])?1:0; }
    foreach(array('public'=>'#24b56b','private'=>'#8b5cf6','seen'=>'#9ca3af') as $state=>$fallbackColor){
        $colorKey='ring_'.$state;
        $color=isset($clean['stories'][$colorKey])?(string)$clean['stories'][$colorKey]:$fallbackColor;
        $clean['stories'][$colorKey]=preg_match('/^#[0-9a-f]{6}$/i',$color)?$color:$fallbackColor;
        $widthKey='ring_'.$state.'_width';
        $clean['stories'][$widthKey]=max(1,min(6,(int)$clean['stories'][$widthKey]));
        $placesKey='ring_'.$state.'_places';
        if($state!=='seen'){
            foreach(array('public_chat','private_chat','online_list','profile') as $place){
                $clean['stories'][$placesKey][$place]=!empty($clean['stories'][$placesKey][$place])?1:0;
            }
        } else { unset($clean['stories'][$placesKey]); }
    }
    unset($clean['stories']['ring_width']);
    $clean['diaries']['duration_days'] = max(1, min(30, (int)$clean['diaries']['duration_days']));
    $json = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if(!is_string($json) || strlen($json) > 3990) return false;
    $stmt = $mysqli->prepare("UPDATE boom_addons SET custom10 = ? WHERE addons = 'Room_wall' LIMIT 1");
    if(!$stmt) return false;
    $stmt->bind_param('s', $json);
    $ok = $stmt->execute();
    $stmt->close();
    if($ok && function_exists('redisUpdateAddons')) redisUpdateAddons('Room_wall');
    return $ok;
}

function rwsRankAllowed($rank){ return boomAllow((int)$rank); }
function rwsCanManage(){ return function_exists('canManageAddons') && canManageAddons(); }
function rwsFeatureEnabled($feature){
    $s = rwsSettings();
    if(!isset($s['general'][$feature])) return false;
    return (int)$s['general'][$feature] === 1;
}
function rwsCanView($section){
    $s = rwsSettings();
    $key = ($section === 'story') ? 'stories' : 'diaries';
    $enabled = ($section === 'story') ? 'stories_enabled' : 'diaries_enabled';
    return !empty($s['general'][$enabled]) && rwsRankAllowed($s[$key]['view_rank']);
}
function rwsCanPublish($section){
    $s = rwsSettings();
    $key = ($section === 'story') ? 'stories' : 'diaries';
    $enabled = ($section === 'story') ? 'stories_enabled' : 'diaries_enabled';
    return !empty($s['general'][$enabled]) && rwsRankAllowed($s[$key]['publish_rank']) && rwsRankAllowed($s[$key]['view_rank']) && !postBlocked();
}
function rwsCanAct($section, $action, $ownerId = 0){
    global $data;
    $s = rwsSettings();
    $key = ($section === 'story') ? 'stories' : 'diaries';
    $isOwner = (int)$ownerId === (int)$data['user_id'];

    // Member rank thresholds apply only to the member's own content.
    // The edit_rank/delete_rank/pin_rank settings below remain moderation
    // thresholds for other members' content and are intentionally separate.
    if($isOwner && in_array($action, array('edit','delete','pin'), true)){
        if(rwsCanManage()) return true;
        $selfRankKey = 'own_' . $action . '_rank';
        return isset($s[$key][$selfRankKey]) && rwsRankAllowed((int)$s[$key][$selfRankKey]);
    }
    if($isOwner) return true;
    if(rwsCanManage()) return true;

    $rankKey = $action . '_rank';
    return isset($s[$key][$rankKey]) && rwsRankAllowed($s[$key][$rankKey]);
}

function rwsCanCommentReply($postOwner = 0, $parentIsReply = false){
    $s = rwsSettings();
    $enabledKey = $parentIsReply ? 'comment_reply_to_reply_enabled' : 'comment_replies_enabled';
    $rankKey = $parentIsReply ? 'comment_reply_to_reply_rank' : 'comment_reply_rank';
    return !empty($s['diaries']['comments_enabled']) && !empty($s['diaries'][$enabledKey]) && rwsRankAllowed((int)$s['diaries'][$rankKey]) && rwsCanView('diary');
}
function rwsCanCommentReact($postOwner = 0){
    $s = rwsSettings();
    return !empty($s['diaries']['comment_reactions_enabled']) && rwsRankAllowed((int)$s['diaries']['comment_react_rank']) && rwsCanView('diary');
}
function rwsCommentTextCheck($text){
    $s = rwsSettings();
    $text = trim((string)$text);
    $length = function_exists('mb_strlen') ? mb_strlen($text,'UTF-8') : strlen($text);
    $max = max(20,min(500,(int)$s['diaries']['comment_max_chars']));
    if($length < 1) return array(false,'اكتب حرفًا واحدًا على الأقل.');
    if($length > $max) return array(false,'الحد الأقصى للتعليق أو الرد هو '.$max.' حرفًا.');
    return array(true,'');
}
function rwsCommentThreadRows($postId){
    global $mysqli, $data;
    $postId = (int)$postId; $uid = (int)$data['user_id'];
    $rows = array();
    $stmt = $mysqli->prepare("SELECT r.*,u.user_id,u.user_name,u.user_tumb,u.user_rank,u.user_role,u.user_roomid,tu.user_name AS reply_to_name,(SELECT l.reaction_type FROM boom_gen_reply_like l WHERE l.reply_id=r.reply_id AND l.user_id=? LIMIT 1) AS my_reaction,(SELECT COUNT(*) FROM boom_gen_reply_like l WHERE l.reply_id=r.reply_id) AS reaction_count FROM boom_gen_reply r JOIN boom_users u ON u.user_id=r.reply_user LEFT JOIN boom_users tu ON tu.user_id=r.reply_to_user WHERE r.parent_id=? AND r.reply_parent_id<>0 ORDER BY r.reply_date ASC,r.reply_id ASC");
    if(!$stmt) return $rows;
    $stmt->bind_param('ii',$uid,$postId); $stmt->execute(); $res=$stmt->get_result();
    if($res){ while($row=$res->fetch_assoc()) $rows[(int)$row['reply_parent_id']][]=$row; }
    $stmt->close(); return $rows;
}
function rwsThreadDescendantCount($tree,$parentId,$depth=0){
    if($depth>20 || empty($tree[(int)$parentId])) return 0;
    $total=0;
    foreach($tree[(int)$parentId] as $child){ $id=(int)$child['reply_id']; $total++; $total+=rwsThreadDescendantCount($tree,$id,$depth+1); }
    return $total;
}
function rwsRenderThreadChildren($tree,$parentId,$depth=0){
    if($depth>20 || empty($tree[(int)$parentId])) return '';
    $html=''; $index=0;
    foreach($tree[(int)$parentId] as $child){
        $child['is_root']=0;
        $child['reply_depth']=$depth+1;
        $child['thread_hidden']=($depth>0 || $index>0) ? 1 : 0;
        $child['thread_html']=rwsRenderThreadChildren($tree,(int)$child['reply_id'],$depth+1);
        $html.=genTemplate('element/gen_comment_item',$child);
        $index++;
    }
    return $html;
}
function rwsRenderDiaryComment($row,$tree=array()){
    $row['is_root']=1; $row['reply_depth']=0; $row['thread_hidden']=0;
    $row['thread_count']=rwsThreadDescendantCount($tree,(int)$row['reply_id']);
    $row['thread_html']=rwsRenderThreadChildren($tree,(int)$row['reply_id'],0);
    return genTemplate('element/gen_comment_item',$row);
}
function rwsLoadDiaryCommentPage($postId,$beforeId=0){
    global $mysqli, $data;
    $postId=(int)$postId; $beforeId=(int)$beforeId; $uid=(int)$data['user_id'];
    $sql="SELECT r.*,u.user_id,u.user_name,u.user_tumb,u.user_rank,u.user_role,u.user_roomid,(SELECT l.reaction_type FROM boom_gen_reply_like l WHERE l.reply_id=r.reply_id AND l.user_id={$uid} LIMIT 1) AS my_reaction,(SELECT COUNT(*) FROM boom_gen_reply_like l WHERE l.reply_id=r.reply_id) AS reaction_count FROM boom_gen_reply r JOIN boom_users u ON u.user_id=r.reply_user WHERE r.parent_id={$postId} AND r.reply_parent_id=0";
    if($beforeId>0) $sql.=" AND r.reply_id<{$beforeId}";
    $sql.=" ORDER BY r.reply_id DESC LIMIT 10";
    $result=$mysqli->query($sql); $roots=array();
    if($result){ while($row=$result->fetch_assoc()) $roots[]=$row; }
    $tree=rwsCommentThreadRows($postId); $html='';
    foreach($roots as $row) $html.=rwsRenderDiaryComment($row,$tree);
    return array('html'=>$html,'count'=>count($roots),'more'=>count($roots)===10?1:0,'last_id'=>!empty($roots)?(int)$roots[count($roots)-1]['reply_id']:0);
}
function rwsCommentRow($commentId){
    global $mysqli;
    $id=(int)$commentId;
    $stmt=$mysqli->prepare('SELECT r.*,u.user_id,u.user_name,u.user_tumb,u.user_rank,u.user_role,u.user_roomid,tu.user_name AS reply_to_name,(SELECT l.reaction_type FROM boom_gen_reply_like l WHERE l.reply_id=r.reply_id AND l.user_id=? LIMIT 1) AS my_reaction,(SELECT COUNT(*) FROM boom_gen_reply_like l WHERE l.reply_id=r.reply_id) AS reaction_count FROM boom_gen_reply r JOIN boom_users u ON u.user_id=r.reply_user LEFT JOIN boom_users tu ON tu.user_id=r.reply_to_user WHERE r.reply_id=? LIMIT 1');
    if(!$stmt) return null;
    $uid=(int)$GLOBALS['data']['user_id']; $stmt->bind_param('ii',$uid,$id); $stmt->execute(); $res=$stmt->get_result(); $row=$res?$res->fetch_assoc():null; $stmt->close(); return $row;
}
function rwsCommentDescendantIds($postId,$rootId){
    global $mysqli;
    $postId=(int)$postId; $rootId=(int)$rootId;
    if($postId<1 || $rootId<1) return array();
    $all=array($rootId); $seen=array($rootId=>1); $frontier=array($rootId);
    while(!empty($frontier) && count($all)<5000){
        $ids=implode(',',array_map('intval',$frontier));
        $next=array();
        $q=$mysqli->query("SELECT reply_id FROM boom_gen_reply WHERE parent_id='{$postId}' AND reply_parent_id IN ({$ids})");
        if($q){
            while($r=$q->fetch_assoc()){
                $id=(int)$r['reply_id'];
                if($id>0 && !isset($seen[$id])){$seen[$id]=1;$all[]=$id;$next[]=$id;}
            }
        }
        $frontier=$next;
    }
    return $all;
}

function rwsIsFriend($a, $b){
    global $mysqli;
    $a = (int)$a; $b = (int)$b;
    if($a < 1 || $b < 1 || $a === $b) return $a === $b;
    $q = $mysqli->query("SELECT id FROM boom_friends WHERE ((hunter='{$a}' AND target='{$b}') OR (hunter='{$b}' AND target='{$a}')) AND fstatus='3' LIMIT 1");
    return $q && $q->num_rows > 0;
}
function rwsFriendIds($userId = 0){
    global $mysqli, $data;
    $userId = $userId > 0 ? (int)$userId : (int)$data['user_id'];
    $ids = array();
    $q = $mysqli->query("SELECT target AS uid FROM boom_friends WHERE hunter='{$userId}' AND fstatus='3' UNION SELECT hunter AS uid FROM boom_friends WHERE target='{$userId}' AND fstatus='3'");
    if($q){ while($row = $q->fetch_assoc()){ $id=(int)$row['uid']; if($id>0) $ids[$id]=$id; } }
    return array_values($ids);
}
function rwsCanSeeStory($story){
    global $data;
    if(empty($story)) return false;
    $owner = (int)$story['user_id'];
    $expires = isset($story['story_expires_at']) ? (int)$story['story_expires_at'] : 0;
    $created = isset($story['story_time']) ? (int)$story['story_time'] : 0;
    if(($expires > 0 && $expires <= time()) || ($expires === 0 && $created > 0 && $created <= time() - 86400)) return false;
    if($owner === (int)$data['user_id']) return true;
    if((int)$story['story_privacy'] === 1) return rwsIsFriend($owner, (int)$data['user_id']);
    return true;
}
function rwsCanSeeDiary($post){
    global $data;
    if(empty($post)) return false;
    $expires = isset($post['news_expires_at']) ? (int)$post['news_expires_at'] : 0;
    if($expires > 0 && $expires <= time()) return false;
    if((int)$post['news_poster'] === (int)$data['user_id']) return true;
    if(!isset($post['news_privacy']) || (int)$post['news_privacy'] === 0) return true;
    return rwsIsFriend((int)$post['news_poster'], (int)$data['user_id']);
}
function rwsRelativeTime($timestamp){
    $timestamp=(int)$timestamp;
    if($timestamp<1) return '';
    $seconds=max(0,time()-$timestamp);
    if($seconds<45) return 'الآن';
    if($seconds<3600){
        $n=max(1,(int)floor($seconds/60));
        if($n===1) return 'منذ دقيقة';
        if($n===2) return 'منذ دقيقتين';
        if($n<11) return 'منذ '.$n.' دقائق';
        return 'منذ '.$n.' دقيقة';
    }
    if($seconds<86400){
        $n=(int)floor($seconds/3600);
        if($n===1) return 'منذ ساعة';
        if($n===2) return 'منذ ساعتين';
        if($n<11) return 'منذ '.$n.' ساعات';
        return 'منذ '.$n.' ساعة';
    }
    if($seconds<2592000){
        $n=(int)floor($seconds/86400);
        if($n===1) return 'منذ يوم';
        if($n===2) return 'منذ يومين';
        if($n<11) return 'منذ '.$n.' أيام';
        return 'منذ '.$n.' يوم';
    }
    $n=(int)floor($seconds/2592000);
    if($n===1) return 'منذ شهر';
    if($n===2) return 'منذ شهرين';
    if($n<11) return 'منذ '.$n.' أشهر';
    return 'منذ '.$n.' شهر';
}
function rwsRankLabel($user){
    if(isset($user['user_role']) && function_exists('haveRole') && haveRole((int)$user['user_role']) && (!function_exists('isStaff') || !isStaff($user)) && function_exists('roomRankTitle')) return roomRankTitle((int)$user['user_role']);
    return function_exists('rankTitle') ? rankTitle((int)(isset($user['user_rank'])?$user['user_rank']:1)) : '';
}
function rwsRankMarkup($user){
    if(function_exists('userlistRank')) return userlistRank($user,'list_rank');
    if(function_exists('systemRank')) return systemRank((int)(isset($user['user_rank'])?$user['user_rank']:1),'list_rank');
    return '';
}
function rwsSafeText($value, $max = 1500){
    $value = trim((string)$value);
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value);
    if(function_exists('clearBreak')) $value = clearBreak($value);
    if(function_exists('trimContent')) $value = trimContent($value);
    if(function_exists('wordFilter')) $value = wordFilter($value);
    if(function_exists('mb_substr')) $value = mb_substr($value, 0, $max, 'UTF-8');
    else $value = substr($value, 0, $max);
    return $value;
}
function rwsH($value){ return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function rwsLineBreaksEnabled($section){
    $key = $section === 'story' ? 'stories' : 'diaries';
    $settings = rwsSettings();
    return !empty($settings[$key]['line_breaks_enabled']);
}
function rwsApplyLineBreakSetting($text,$section){
    $text = str_replace(array("\r\n","\r"), "\n", (string)$text);
    if(!rwsLineBreaksEnabled($section)) $text = str_replace("\n", ' ', $text);
    return $text;
}
function rwsDisplayText($user,$text,$section='diary'){
    if(!rwsLineBreaksEnabled($section)) $text = preg_replace('/\r\n|\r|\n/u', ' ', (string)$text);
    return boomPostIt($user,(string)$text);
}

function rwsCooldownRemaining($section, $userId = 0){
    global $mysqli, $data;
    $s = rwsSettings();
    $key = ($section === 'story') ? 'stories' : 'diaries';
    $minutes = max(0, (int)$s[$key]['cooldown_minutes']);
    if($minutes < 1) return 0;
    $userId = $userId > 0 ? (int)$userId : (int)$data['user_id'];
    if($section === 'story'){
        $q = $mysqli->query("SELECT story_time AS created_at FROM stories WHERE user_id='{$userId}' ORDER BY story_time DESC LIMIT 1");
    } else {
        $q = $mysqli->query("SELECT news_date AS created_at FROM boom_gen WHERE news_poster='{$userId}' ORDER BY news_date DESC LIMIT 1");
    }
    if($q && $q->num_rows){
        $row = $q->fetch_assoc();
        $remaining = ((int)$row['created_at'] + ($minutes * 60)) - time();
        return max(0, $remaining);
    }
    return 0;
}

function rwsChargeBreakdown($section, $mediaType, $hasText, $currencyChoice = 'gold'){
    $s = rwsSettings();
    $key = ($section === 'story') ? 'stories' : 'diaries';
    $conf = $s[$key];
    if(empty($conf['paid_enabled']) || rwsRankAllowed($conf['free_rank'])) return array('gold'=>0,'ruby'=>0,'items'=>array());
    $types = array();
    if($mediaType !== '') $types[] = $mediaType;
    if($hasText) $types[] = 'text';
    $costs = array('gold'=>0,'ruby'=>0,'items'=>array());
    foreach($types as $type){
        if(!isset($conf['prices'][$type])) continue;
        $price = max(0, (int)$conf['prices'][$type]['amount']);
        $currency = (string)$conf['prices'][$type]['currency'];
        if($currency === 'both') $currency = ($currencyChoice === 'ruby') ? 'ruby' : 'gold';
        if($price > 0){
            if($currency === 'ruby') $costs['ruby'] += $price; else $costs['gold'] += $price;
            $costs['items'][] = array('type'=>$type,'amount'=>$price,'currency'=>$currency);
        }
    }
    return $costs;
}

function rwsAtomicPublishReady($section, $hasUpload = false){
    global $mysqli;
    $contentTable = ($section === 'story') ? 'stories' : 'boom_gen';
    $tables = array('boom_users', $contentTable);
    if($hasUpload) $tables[] = 'boom_upload';
    $stmt = $mysqli->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? LIMIT 1');
    if(!$stmt) return false;
    foreach($tables as $table){
        $engine = '';
        $stmt->bind_param('s', $table);
        if(!$stmt->execute()){$stmt->close();return false;}
        $stmt->bind_result($engineValue);
        $found = $stmt->fetch();
        $stmt->free_result();
        if(!$found || strtolower((string)$engineValue) !== 'innodb'){$stmt->close();return false;}
    }
    $stmt->close();
    return true;
}

function rwsChargeWallet($costs){
    global $mysqli, $data;
    $gold = (int)$costs['gold'];
    $ruby = (int)$costs['ruby'];
    if($gold < 1 && $ruby < 1) return true;
    if(!useWallet()) return false;
    $uid = (int)$data['user_id'];
    $stmt = $mysqli->prepare('SELECT user_gold, user_ruby FROM boom_users WHERE user_id = ? FOR UPDATE');
    if(!$stmt) return false;
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $stmt->bind_result($walletGold, $walletRuby);
    $found = $stmt->fetch();
    $stmt->close();
    if(!$found || (int)$walletGold < $gold || (int)$walletRuby < $ruby) return false;
    $update = $mysqli->prepare('UPDATE boom_users SET user_gold = user_gold - ?, user_sgold = user_sgold + ?, user_ruby = user_ruby - ?, user_sruby = user_sruby + ? WHERE user_id = ?');
    if(!$update) return false;
    $update->bind_param('iiiii', $gold, $gold, $ruby, $ruby, $uid);
    $ok = $update->execute();
    $update->close();
    if($ok && function_exists('redisUpdateUser')) redisUpdateUser($uid);
    return $ok;
}

function rwsNotify($target, $actor, $text, $class = '', $dataValue = ''){
    global $data;
    $target = (int)$target; $actor = (int)$actor;
    if($target < 1 || $target === $actor || !function_exists('boomNotify')) return false;
    // boomNotify() builds its INSERT directly; escape user-generated comment previews here.
    $safeText = function_exists('escape') ? escape((string)$text) : htmlspecialchars((string)$text,ENT_QUOTES,'UTF-8');
    $safeClass = preg_replace('/[^a-zA-Z0-9_-]/','',(string)$class);
    $safeData = preg_replace('/[^0-9:]/','',(string)$dataValue);
    boomNotify('custom', array(
        'hunter'=>$actor,'target'=>$target,'source'=>'system','sourceid'=>0,
        'custom'=>$safeText,'icon'=>'reply','class'=>$safeClass,'data'=>$safeData
    ));
    return true;
}
function rwsNotifyFriends($owner, $storyId){
    global $data;
    $s = rwsSettings();
    if(empty($s['stories']['notify_friends'])) return;
    $friends = rwsFriendIds($owner);
    if(empty($friends) || !function_exists('boomListNotify')) return;
    boomListNotify($friends, 'custom', array(
        'hunter'=>(int)$owner,'source'=>'system','sourceid'=>0,'custom'=>'نشر قصة جديدة',
        'icon'=>'post','class'=>'rws-open-story','data'=>(string)(int)$storyId
    ));
}

function rwsCleanupExpiredStories(){
    global $mysqli;
    $lock = $mysqli->query("SELECT GET_LOCK('rws_story_expiry_cleanup',0) AS acquired");
    $lockRow = $lock ? $lock->fetch_assoc() : null;
    if(!$lockRow || (int)$lockRow['acquired'] !== 1) return 0;
    $removed = 0;
    $now = time();
    $q = $mysqli->query("SELECT story_id,story_source FROM stories WHERE (story_expires_at>0 AND story_expires_at<='{$now}') OR (story_expires_at=0 AND story_time<='" . ($now-86400) . "') ORDER BY story_time ASC LIMIT 50");
    if($q){
        while($row=$q->fetch_assoc()){
            $storyId=(int)$row['story_id'];
            $source=(string)$row['story_source'];
            $mysqli->begin_transaction();
            $ok=true;
            foreach(array('boom_wall_story_view','boom_wall_story_reaction','boom_wall_story_reply') as $table){
                $del=$mysqli->prepare("DELETE FROM {$table} WHERE story_id=?");
                if(!$del){$ok=false;break;}
                $del->bind_param('i',$storyId);
                if(!$del->execute())$ok=false;
                $del->close();
                if(!$ok)break;
            }
            if($ok){
                $del=$mysqli->prepare('DELETE FROM stories WHERE story_id=?');
                if($del){$del->bind_param('i',$storyId);$ok=$del->execute() && $del->affected_rows===1;$del->close();}else{$ok=false;}
            }
            if($ok){$mysqli->commit();$removed++;}
            else{$mysqli->rollback();continue;}
            $ownedSource = $source;
            if(preg_match('~^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|gif|webp|mp4|webm|mov|mp3|ogg|oga|wav|m4a|aac)$~i', $ownedSource)){
                $ownedSource = 'addons/chat_stories/actions/upload/' . basename($ownedSource);
            }
            rwsRemoveOwnedMediaIfUnused($ownedSource, 'rws_story');
        }
    }
    $mysqli->query("SELECT RELEASE_LOCK('rws_story_expiry_cleanup')");
    return $removed;
}

function rwsStoryCards(){
    global $mysqli, $data;
    rwsCleanupExpiredStories();
    $uid = (int)$data['user_id'];
    $friends = rwsFriendIds($uid);
    $allowed = array_merge(array($uid), $friends);
    $allowedCsv = implode(',', array_map('intval', $allowed));
    if($allowedCsv === '') $allowedCsv = (string)$uid;
    $now = time();
    $q = $mysqli->query("SELECT s.*, u.user_name, u.user_tumb, u.user_color, u.user_rank, u.user_role,
        v.view_id AS viewer_seen
        FROM stories s
        JOIN boom_users u ON u.user_id=s.user_id
        LEFT JOIN boom_wall_story_view v ON v.story_id=s.story_id AND v.viewer_id='{$uid}'
        WHERE (s.story_expires_at=0 AND s.story_time>" . ($now - 86400) . " OR s.story_expires_at>{$now})
        AND (s.user_id='{$uid}' OR s.story_privacy=0 OR (s.story_privacy=1 AND s.user_id IN ({$allowedCsv})))
        ORDER BY s.story_pinned DESC, s.story_time DESC");
    $groups = array();
    if($q){
        while($row = $q->fetch_assoc()){
            $id = (int)$row['user_id'];
            if(!isset($groups[$id])){
                $groups[$id] = array('user_id'=>$id,'user_name'=>$row['user_name'],'user_tumb'=>$row['user_tumb'],'user_color'=>$row['user_color'],'user_rank'=>(int)$row['user_rank'],'user_role'=>(int)$row['user_role'],'last_story'=>(int)$row['story_id'],'last_story_time'=>(int)$row['story_time'],'last_room_name'=>isset($row['story_room_name'])?(string)$row['story_room_name']:'','last_privacy'=>(int)$row['story_privacy'],'pinned'=>0,'unseen_public'=>0,'unseen_private'=>0,'count'=>0);
            }
            $groups[$id]['count']++;
            if((int)$row['story_pinned'] === 1 && (int)$row['story_privacy'] === 0) $groups[$id]['pinned']=1;
            $isSeen = !empty($row['viewer_seen']);
            if(!$isSeen && !empty($row['story_seen'])){
                $legacy = json_decode($row['story_seen'], true);
                $isSeen = is_array($legacy) && in_array($uid, array_map('intval', $legacy), true);
            }
            if(!$isSeen && $id !== $uid){
                if((int)$row['story_privacy'] === 1) $groups[$id]['unseen_private']++;
                else $groups[$id]['unseen_public']++;
            }
        }
    }
    if(!isset($groups[$uid])){
        $me = userDetails($uid);
        if(!empty($me)) $groups[$uid] = array('user_id'=>$uid,'user_name'=>$me['user_name'],'user_tumb'=>$me['user_tumb'],'user_color'=>$me['user_color'],'user_rank'=>(int)$me['user_rank'],'user_role'=>(int)$me['user_role'],'last_story'=>0,'last_story_time'=>0,'last_room_name'=>'','pinned'=>0,'unseen_public'=>0,'unseen_private'=>0,'count'=>0);
    }
    foreach($groups as $id=>&$g){
        if($id === $uid) $g['state']='mine';
        elseif($g['unseen_private']>0) $g['state']='private';
        elseif($g['unseen_public']>0) $g['state']='public';
        else $g['state']='seen';
        $g['rank_order'] = ($id === $uid) ? 0 : (($g['pinned'] === 1) ? 1 : (($g['state'] === 'seen') ? 3 : 2));
    }
    unset($g);
    uasort($groups, function($a,$b){
        if($a['rank_order'] !== $b['rank_order']) return $a['rank_order'] <=> $b['rank_order'];
        return $b['last_story'] <=> $a['last_story'];
    });
    return array_values($groups);
}

function rwsRenderStoryStrip(){
    global $data;
    $settings = rwsSettings();
    if(empty($settings['general']['stories_enabled']) || !rwsCanView('story')) return '';
    $cards = rwsStoryCards();
    $size = max(48, min(88, (int)$settings['stories']['circle_size']));
    $gap = max(2, min(28, (int)$settings['stories']['circle_gap']));
    $html = '<section class="rws-story-section" style="--rws-circle:' . $size . 'px;--rws-circle-gap:' . $gap . 'px;--rws-story-height:' . max(130,min(250,(int)$settings['stories']['card_height'])) . 'px;--rws-ring-public:' . rwsH($settings['stories']['ring_public']) . ';--rws-ring-private:' . rwsH($settings['stories']['ring_private']) . ';--rws-ring-seen:' . rwsH($settings['stories']['ring_seen']) . ';--rws-ring-public-width:' . max(1,min(6,(int)$settings['stories']['ring_public_width'])) . 'px;--rws-ring-private-width:' . max(1,min(6,(int)$settings['stories']['ring_private_width'])) . 'px;--rws-ring-seen-width:' . max(1,min(6,(int)$settings['stories']['ring_seen_width'])) . 'px">';
    $html .= '<div class="rws-section-head"><strong>القصص</strong><button type="button" class="rws-close" onclick="rwsCloseHub()" aria-label="إغلاق">×</button></div>';
    $me = userDetails($data['user_id']);
    $myAvatar = !empty($me) ? myAvatar($me['user_tumb']) : '';
    $myCard = null; foreach($cards as $item){ if((int)$item['user_id']===(int)$data['user_id']){$myCard=$item;break;} }
    $ownClick = (!empty($myCard['last_story'])) ? 'rwsOpenStories(' . (int)$data['user_id'] . ')' : "rwsOpenComposer('story')";
    $ownRingClass = !empty($myCard['last_story']) ? ((int)$myCard['last_privacy']===1?'rws-ring-private':'rws-ring-public') : 'rws-ring-add';
    $myRank = !empty($me) ? rwsRankMarkup($me) : '';
    $myRankName = !empty($me) ? rwsRankLabel($me) : '';
    $html .= '<div class="rws-story-strip"><button class="rws-story-card rws-own-story" type="button" onclick="' . $ownClick . '"><span class="rws-story-ring ' . $ownRingClass . '"><img src="' . rwsH($myAvatar) . '" alt=""/><i class="fa fa-plus" onclick="event.stopPropagation();rwsOpenComposer(\'story\')"></i></span><span class="rws-story-name">قصتك</span><span class="rws-story-rank">' . $myRank . '<small>' . rwsH($myRankName) . '</small></span></button>'; 
    foreach($cards as $card){
        if((int)$card['user_id'] === (int)$data['user_id']) continue;
        $state = $card['state'];
        $class = 'rws-ring-' . $state;
        $rankMarkup = rwsRankMarkup($card);
        $rankName = rwsRankLabel($card);
        $html .= '<button class="rws-story-card" type="button" onclick="rwsOpenStories(' . (int)$card['user_id'] . ')"><span class="rws-story-ring ' . $class . '"><img src="' . rwsH(myAvatar($card['user_tumb'])) . '" alt=""/></span><span class="rws-story-name">' . rwsH($card['user_name']) . '</span><span class="rws-story-rank">' . $rankMarkup . '<small>' . rwsH($rankName) . '</small></span>';
        $html .= '</button>';
    }
    $html .= '</div></section>';
    return $html;
}

function rwsStoryMediaUrl($source){
    $source = trim((string)$source);
    if($source === '') return '';
    if(preg_match('~^https?://[^\s<>"\']+$~i', $source)) return $source;
    /* Only paths owned by this add-on or the legacy story upload folder are served. */
    if(preg_match('~^addons/Room_wall/uploads/[a-f0-9]{20,80}\.(jpg|jpeg|png|gif|webp|mp4|webm|mov|mp3|ogg|oga|wav|m4a|aac)$~i', $source)) return $source;
    if(preg_match('~^addons/chat_stories/actions/upload/[a-zA-Z0-9._-]+\.(jpg|jpeg|png|gif|webp|mp4|webm|mov|mp3|ogg|oga|wav|m4a|aac)$~i', $source)) return $source;
    /* Original chat_stories records store only a basename in story_source. */
    if(preg_match('~^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|gif|webp|mp4|webm|mov|mp3|ogg|oga|wav|m4a|aac)$~i', $source)) return 'addons/chat_stories/actions/upload/' . basename($source);
    return '';
}

function rwsRemoveOwnedMediaIfUnused($source, $zone = ''){
    global $mysqli;
    $source = trim((string)$source);
    $legacy = false;
    if(preg_match('~^addons/Room_wall/uploads/[a-f0-9]{20,80}\.(jpg|jpeg|png|gif|webp|mp4|webm|mov|mp3|ogg|oga|wav|m4a|aac)$~i', $source)){
        $path = BOOM_PATH . '/' . $source;
    } elseif(preg_match('~^addons/chat_stories/actions/upload/[a-zA-Z0-9._-]+\.(jpg|jpeg|png|gif|webp|mp4|webm|mov|mp3|ogg|oga|wav|m4a|aac)$~i', $source)){
        $path = BOOM_PATH . '/' . $source;
        $legacy = true;
    } else { return false; }
    /* Legacy stories stored only a basename in stories.story_source. Check both
       canonical path and basename before unlinking so another legacy story can
       never lose a still-referenced media file. */
    $lookup = $legacy ? basename($source) : $source;
    $stmt = $mysqli->prepare('SELECT (SELECT COUNT(*) FROM stories WHERE story_source=? OR story_source=?) + (SELECT COUNT(*) FROM boom_gen WHERE news_file=? OR news_file=?)');
    if(!$stmt) return false;
    $stmt->bind_param('ssss', $source, $lookup, $source, $lookup);
    if(!$stmt->execute()) { $stmt->close(); return false; }
    $stmt->bind_result($used); $stmt->fetch(); $stmt->close();
    if((int)$used > 0) return false;
    if(is_file($path)) @unlink($path);
    if(!$legacy && $zone !== ''){
        $name = basename($source);
        $del = $mysqli->prepare('DELETE FROM boom_upload WHERE file_name=? AND file_zone=?');
        if($del){ $del->bind_param('ss', $name, $zone); $del->execute(); $del->close(); }
    }
    return true;
}
function rwsEnsureSchema(){
    global $mysqli;
    $tables = array(
        "CREATE TABLE IF NOT EXISTS boom_wall_story_view (view_id BIGINT NOT NULL AUTO_INCREMENT,story_id INT NOT NULL DEFAULT 0,viewer_id INT NOT NULL DEFAULT 0,viewed_at INT NOT NULL DEFAULT 0,PRIMARY KEY(view_id),UNIQUE KEY story_viewer(story_id,viewer_id),KEY viewer_id(viewer_id),KEY viewed_at(viewed_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS boom_wall_story_reaction (reaction_id BIGINT NOT NULL AUTO_INCREMENT,story_id INT NOT NULL DEFAULT 0,user_id INT NOT NULL DEFAULT 0,reaction_type TINYINT NOT NULL DEFAULT 1,created_at INT NOT NULL DEFAULT 0,PRIMARY KEY(reaction_id),UNIQUE KEY story_user_reaction(story_id,user_id),KEY user_id(user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS boom_wall_story_reply (reply_id BIGINT NOT NULL AUTO_INCREMENT,story_id INT NOT NULL DEFAULT 0,user_id INT NOT NULL DEFAULT 0,reply_text VARCHAR(1500) NOT NULL DEFAULT '',created_at INT NOT NULL DEFAULT 0,PRIMARY KEY(reply_id),KEY story_id(story_id),KEY user_id(user_id),KEY created_at(created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS boom_gen_reply_like (like_id BIGINT NOT NULL AUTO_INCREMENT,reply_id INT NOT NULL DEFAULT 0,user_id INT NOT NULL DEFAULT 0,reaction_type TINYINT NOT NULL DEFAULT 1,created_at INT NOT NULL DEFAULT 0,PRIMARY KEY(like_id),UNIQUE KEY reply_user_reaction(reply_id,user_id),KEY user_id(user_id),KEY reply_id(reply_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    foreach($tables as $sql){ if(!$mysqli->query($sql)) return false; }
    $columns = array(
        array('boom_users','user_gen',"INT(11) NOT NULL DEFAULT '0'"),
        array('boom_gen','news_privacy',"TINYINT(1) NOT NULL DEFAULT '0'"),
        array('boom_gen','news_edited',"INT(11) NOT NULL DEFAULT '0'"),
        array('boom_gen','news_show_replies',"TINYINT(1) NOT NULL DEFAULT '1'"),
        array('boom_gen','news_show_likes',"TINYINT(1) NOT NULL DEFAULT '1'"),
        array('boom_gen','news_expires_at',"INT(11) NOT NULL DEFAULT '0'"),
        array('boom_gen','news_room_id',"INT(11) NOT NULL DEFAULT '0'"),
        array('boom_gen','news_room_name',"VARCHAR(100) NOT NULL DEFAULT ''"),
        array('stories','story_room_id',"INT(11) NOT NULL DEFAULT '0'"),
        array('stories','story_room_name',"VARCHAR(100) NOT NULL DEFAULT ''"),
        array('stories','story_privacy',"TINYINT(1) NOT NULL DEFAULT '0'"),
        array('stories','story_expires_at',"INT(11) NOT NULL DEFAULT '0'"),
        array('stories','story_pinned',"TINYINT(1) NOT NULL DEFAULT '0'"),
        array('stories','story_edited',"INT(11) NOT NULL DEFAULT '0'"),
        array('stories','story_show_replies',"TINYINT(1) NOT NULL DEFAULT '1'"),
        array('stories','story_show_reactions',"TINYINT(1) NOT NULL DEFAULT '1'"),
        array('boom_gen_reply','reply_parent_id',"INT(11) NOT NULL DEFAULT '0'"),
        array('boom_gen_reply','reply_to_user',"INT(11) NOT NULL DEFAULT '0'"),
        array('boom_report','report_source',"VARCHAR(30) NOT NULL DEFAULT ''"),
        array('boom_report','report_source_id',"BIGINT(20) NOT NULL DEFAULT '0'")
    );
    foreach($columns as $col){
        $table=preg_replace('/[^a-zA-Z0-9_]/','',$col[0]);$name=preg_replace('/[^a-zA-Z0-9_]/','',$col[1]);
        $check=$mysqli->query("SHOW COLUMNS FROM `{$table}` LIKE '{$name}'");
        if(!$check) return false;
        if($check->num_rows===0 && !$mysqli->query("ALTER TABLE `{$table}` ADD COLUMN `{$name}` {$col[2]}")) return false;
    }
    $replyIndex=$mysqli->query("SHOW INDEX FROM boom_gen_reply WHERE Key_name='reply_parent_id'");
    if($replyIndex && $replyIndex->num_rows===0 && !$mysqli->query("ALTER TABLE boom_gen_reply ADD KEY reply_parent_id (reply_parent_id)")) return false;
    $reportIndex=$mysqli->query("SHOW INDEX FROM boom_report WHERE Key_name='report_source_lookup'");
    if($reportIndex && $reportIndex->num_rows===0 && !$mysqli->query("ALTER TABLE boom_report ADD KEY report_source_lookup (report_type,report_source,report_source_id)")) return false;
    $desc=$mysqli->query("SHOW COLUMNS FROM stories LIKE 'story_description'");
    if(!$desc) return false;
    if($desc->num_rows){$c=$desc->fetch_assoc();$type=strtolower($c['Type']);if(preg_match('/varchar\((\d+)\)/',$type,$m) && (int)$m[1]<1500){if(!$mysqli->query("ALTER TABLE stories MODIFY story_description VARCHAR(1500) NOT NULL DEFAULT ''")) return false;}}
    /* Migrate legacy JSON viewer IDs into the indexed viewer table without deleting or rewriting legacy data. */
    $legacy=$mysqli->query("SELECT story_id,story_time,story_seen FROM stories WHERE story_seen IS NOT NULL AND story_seen<>'' AND story_seen<>'[]'");
    if(!$legacy) return false;
    $ins=$mysqli->prepare('INSERT IGNORE INTO boom_wall_story_view (story_id,viewer_id,viewed_at) VALUES (?,?,?)');
    if(!$ins) return false;
    while($row=$legacy->fetch_assoc()){
        $ids=json_decode((string)$row['story_seen'],true);
        if(!is_array($ids)) continue;
        foreach($ids as $viewer){
            $viewer=(int)$viewer;if($viewer<1)continue;
            $sid=(int)$row['story_id'];$seenAt=(int)$row['story_time'];
            $ins->bind_param('iii',$sid,$viewer,$seenAt);
            if(!$ins->execute()){$ins->close();return false;}
        }
    }
    $ins->close();
    return true;
}

function rwsStoryListFor($ownerId){
    global $mysqli, $data;
    $ownerId = (int)$ownerId;
    if($ownerId < 1) return array();
    $q = $mysqli->query("SELECT * FROM stories WHERE user_id='{$ownerId}' AND ((story_expires_at>" . time() . ") OR (story_expires_at=0 AND story_time>" . (time()-86400) . ")) ORDER BY story_time ASC");
    $items = array();
    if($q){ while($row=$q->fetch_assoc()){ if(rwsCanSeeStory($row)) $items[]=$row; } }
    return $items;
}
?>