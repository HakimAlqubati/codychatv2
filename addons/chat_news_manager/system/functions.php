<?php
if (!defined('BOOM')) { return; }

function cnmIsEnabled(){
    if (!function_exists('addonsDetails')) return false;
    $addon = addonsDetails('chat_news_manager');
    return !empty($addon);
}

function cnmEnsureSchema(){
    static $ready = null;
    if ($ready !== null) return $ready;
    global $mysqli;
    if (!isset($mysqli) || !($mysqli instanceof mysqli)) return false;

    $sql = "CREATE TABLE IF NOT EXISTS `boom_chat_news_meta` (
        `news_id` INT NOT NULL,
        `pinned` TINYINT(1) NOT NULL DEFAULT 0,
        `pinned_at` INT NOT NULL DEFAULT 0,
        `edited_at` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`news_id`),
        KEY `pinned_order` (`pinned`,`pinned_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $sql2 = "CREATE TABLE IF NOT EXISTS `boom_chat_comment_reactions` (
        `reaction_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `scope` VARCHAR(8) NOT NULL,
        `reply_id` INT NOT NULL,
        `post_id` INT NOT NULL,
        `user_id` INT NOT NULL,
        `reaction` TINYINT UNSIGNED NOT NULL,
        `created_at` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`reaction_id`),
        UNIQUE KEY `one_reaction` (`scope`,`reply_id`,`user_id`),
        KEY `reply_scope` (`scope`,`reply_id`),
        KEY `post_scope` (`scope`,`post_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    if (!$mysqli->query($sql) || !$mysqli->query($sql2)) { $ready = false; return false; }

    foreach (array('boom_news_reply', 'boom_post_reply') as $table) {
        $col = $mysqli->query("SHOW COLUMNS FROM `{$table}` LIKE 'reply_parent'");
        if (!$col) { $ready = false; return false; }
        if ($col->num_rows === 0 && !$mysqli->query("ALTER TABLE `{$table}` ADD COLUMN `reply_parent` INT NOT NULL DEFAULT 0, ADD KEY `reply_parent` (`reply_parent`)")) {
            $ready = false; return false;
        }
    }
    $ready = true;
    return true;
}

function cnmCanEditNews($news = array()){
    global $data;
    return isset($data['user_rank']) && (int)$data['user_rank'] >= 70;
}
function cnmCanPinNews(){
    global $data;
    return isset($data['user_rank']) && (int)$data['user_rank'] === 100;
}
function cnmNewsMeta($id){
    global $mysqli;
    $id = (int)$id;
    $meta = array('pinned'=>0,'pinned_at'=>0,'edited_at'=>0);
    if ($id < 1 || !cnmEnsureSchema()) return $meta;
    $q = $mysqli->query("SELECT pinned,pinned_at,edited_at FROM boom_chat_news_meta WHERE news_id = '{$id}' LIMIT 1");
    if ($q && $q->num_rows) $meta = array_merge($meta, $q->fetch_assoc());
    return array_map('intval', $meta);
}
function cnmAttachNewsMeta($news){
    if (!is_array($news) || empty($news['id'])) return $news;
    $meta = cnmNewsMeta($news['id']);
    $news['news_pinned'] = $meta['pinned'];
    $news['news_pinned_at'] = $meta['pinned_at'];
    $news['news_edited_at'] = $meta['edited_at'];
    return $news;
}
function cnmNewsOrderBy(){
    if (!cnmEnsureSchema()) return 'news_date DESC';
    return "COALESCE((SELECT pinned FROM boom_chat_news_meta WHERE news_id = boom_news.id),0) DESC, COALESCE((SELECT pinned_at FROM boom_chat_news_meta WHERE news_id = boom_news.id),0) DESC, boom_news.news_date DESC, boom_news.id DESC";
}

function cnmReactionLabels(){
    return array(1=>'إعجاب',2=>'عدم إعجاب',3=>'حب',4=>'ضحك');
}
function cnmCanReactToComment($scope, $postId){
    static $cache = array();
    $scope = $scope === 'wall' ? 'wall' : 'news';
    $key = $scope . ':' . (int)$postId;
    if (array_key_exists($key, $cache)) return $cache[$key];
    if ($scope === 'wall') {
        $post = wallDetails((int)$postId);
        return $cache[$key] = (!empty($post) && allowWallLikes($post));
    }
    $post = newsDetails((int)$postId);
    return $cache[$key] = (!empty($post) && allowNewsLikes($post));
}
function cnmCommentReactionBar($reply, $scope){
    global $mysqli, $data;
    if (!cnmEnsureSchema()) return '';
    $replyId = (int)$reply['reply_id'];
    $postId = (int)($reply['parent_id'] ?? 0);
    $scope = $scope === 'wall' ? 'wall' : 'news';
    if (!cnmCanReactToComment($scope, $postId)) return '';
    $counts = array(1=>0,2=>0,3=>0,4=>0); $mine = 0;
    $q = $mysqli->query("SELECT reaction,user_id FROM boom_chat_comment_reactions WHERE scope='{$scope}' AND reply_id='{$replyId}'");
    if ($q) while ($r = $q->fetch_assoc()) { $type=(int)$r['reaction']; if(isset($counts[$type])) $counts[$type]++; if((int)$r['user_id']===(int)$data['user_id']) $mine=$type; }
    $icons = array(1=>'like.svg',2=>'dislike.svg',3=>'love.svg',4=>'funny.svg');
    $html = '<div class="cnm-reaction-palette" style="display:none">';
    foreach ($icons as $type=>$icon) {
        $active = ($mine === $type) ? ' cnm-reaction-active' : '';
        $html .= '<button type="button" class="cnm-reaction-option boom_request'.$active.'" data-boom="addons/chat_news_manager/system/action.php" name="cnm_comment_react" data-id="'.$replyId.'" data-post="'.$postId.'" data-scope="'.$scope.'" data-type="'.$type.'" title="'.htmlspecialchars(cnmReactionLabels()[$type], ENT_QUOTES, 'UTF-8').'"><img src="default_images/reaction/'.$icon.'" alt=""/><span>'.$counts[$type].'</span></button>';
    }
    $html .= '</div>';
    return '<div class="cnm-comment-reactions" id="cnm-reactions'.$replyId.'"><button type="button" class="cnm-comment-heart" onclick="cnmToggleCommentReactions(this)" aria-label="التفاعلات"><i class="fa fa-heart-o"></i></button>'.$html.'</div>';
}
function cnmRenderReplyTree($reply, $scope, $postId, $depth = 0){
    global $mysqli;
    $scope = $scope === 'wall' ? 'wall' : 'news';
    $table = $scope === 'wall' ? 'boom_post_reply' : 'boom_news_reply';
    $parent = (int)$reply['reply_id'];
    $children = false;
    if ($depth < 3) $children = $mysqli->query("SELECT {$table}.*, boom_users.* FROM {$table} JOIN boom_users ON {$table}.reply_user=boom_users.user_id WHERE {$table}.parent_id='".(int)$postId."' AND {$table}.reply_parent='{$parent}' ORDER BY {$table}.reply_id ASC LIMIT 50");
    $reply['cnm_scope'] = $scope;
    $reply['cnm_post_id'] = (int)$postId;
    $reply['cnm_child_count'] = ($children && $children->num_rows) ? (int)$children->num_rows : 0;
    if (!empty($reply['reply_parent'])) {
        $target = (int)$reply['reply_parent'];
        $targetQ = $mysqli->query("SELECT u.user_name FROM {$table} r JOIN boom_users u ON u.user_id=r.reply_user WHERE r.reply_id='{$target}' LIMIT 1");
        if ($targetQ && $targetQ->num_rows) $reply['cnm_reply_to_name'] = $targetQ->fetch_assoc()['user_name'];
    }
    $html = boomTemplate($scope === 'wall' ? 'element/wall_reply' : 'element/news_reply', $reply);
    if ($children && $children->num_rows) {
        $nested = '';
        while ($child = $children->fetch_assoc()) $nested .= cnmRenderReplyTree($child, $scope, $postId, $depth + 1);
        $nested = '<div class="cnm-nested-replies">'.$nested.'</div>';
        $marker = '<div id="cnm-thread-'.$parent.'" class="cnm-thread"></div>';
        $html = str_replace($marker, $nested, $html);
    }
    return $html;
}

function cnmDeleteReplyBranch($scope, $postId, $replyId){
    global $mysqli;
    $scope = $scope === 'wall' ? 'wall' : 'news';
    $table = $scope === 'wall' ? 'boom_post_reply' : 'boom_news_reply';
    $postId = (int)$postId;
    $replyId = (int)$replyId;
    if ($postId < 1 || $replyId < 1) return 0;
    $all = array($replyId);
    $frontier = array($replyId);
    // Collect all descendants so a deleted parent never leaves orphaned replies.
    for ($depth = 0; $depth < 8 && !empty($frontier); $depth++) {
        $parentList = implode(',', array_map('intval', $frontier));
        $q = $mysqli->query("SELECT reply_id FROM {$table} WHERE parent_id='{$postId}' AND reply_parent IN ({$parentList}) LIMIT 1000");
        $next = array();
        if ($q) {
            while ($row = $q->fetch_assoc()) {
                $childId = (int)$row['reply_id'];
                if ($childId > 0 && !in_array($childId, $all, true)) {
                    $all[] = $childId;
                    $next[] = $childId;
                }
            }
        }
        $frontier = $next;
    }
    $idList = implode(',', array_map('intval', $all));
    if ($idList === '') return 0;
    $mysqli->query("DELETE FROM boom_chat_comment_reactions WHERE scope='{$scope}' AND post_id='{$postId}' AND reply_id IN ({$idList})");
    $mysqli->query("DELETE FROM {$table} WHERE parent_id='{$postId}' AND reply_id IN ({$idList})");
    return count($all);
}

function cnmCanReplyOnComment($scope, $postId){
    static $cache = array();
    $scope = $scope === 'wall' ? 'wall' : 'news';
    $key = $scope . ':' . (int)$postId;
    if (array_key_exists($key, $cache)) return $cache[$key];
    if (function_exists('muted') && muted()) return $cache[$key] = false;
    if (!boomAllow(1)) return $cache[$key] = false;
    if ($scope === 'wall') {
        $post = wallDetails((int)$postId);
        return $cache[$key] = (!empty($post) && allowWallComment($post) && canPostAction((int)$postId));
    }
    $post = newsDetails((int)$postId);
    return $cache[$key] = (!empty($post) && allowNewsComment($post) && canReplyNews());
}

function cnmReplyToCommentForm($reply, $scope, $postId){
    $action = $scope === 'wall' ? 'action/action_wall' : 'action/action_news';
    $name = $scope === 'wall' ? 'acu_reply_wall' : 'acu_nreply';
    $inputId = 'cnm-reply-input-' . (int)$reply['reply_id'];
    $targetName = htmlspecialchars((string)($reply['user_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    return '<div class="cnm-inline-reply" style="display:none"><div class="cnm-replying-to">رداً على '.$targetName.'</div><form class="boom_submit cnm-inline-reply-form" data-boom="'.$action.'" name="'.$name.'" data-id="'.(int)$postId.'" data-form-check="'.$inputId.'"><input class="form_data" type="hidden" name="reply_to" value="'.(int)$reply['reply_id'].'"><input class="add_comment full_input form_data" id="'.$inputId.'" type="text" name="content" maxlength="500" placeholder="اكتب ردك..."><button type="submit" class="reg_button theme_btn"><i class="fa fa-paper-plane"></i></button></form></div>';
}
?>
