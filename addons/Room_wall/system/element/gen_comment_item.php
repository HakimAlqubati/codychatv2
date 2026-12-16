<?php
$commentId=(int)$boom['reply_id'];
$postId=(int)$boom['parent_id'];
$commentOwner=(int)$boom['reply_user'];
$postOwner=(int)$boom['reply_uid'];
$isRoot=!empty($boom['is_root']);
$depth=isset($boom['reply_depth'])?(int)$boom['reply_depth']:0;
$canReply=rwsCanCommentReply($postOwner,!$isRoot);
$canReact=rwsCanCommentReact($postOwner);
$canEdit=rwsCanAct('diary','edit',$commentOwner);
$canDelete=rwsCanAct('diary','delete',$commentOwner) || rwsCanAct('diary','delete',$postOwner);
$canReport=function_exists('canReport') && canReport() && $commentOwner!==(int)$data['user_id'];
$reaction=(int)(isset($boom['my_reaction'])?$boom['my_reaction']:0);
$reactionIcons=array(1=>'like',2=>'dislike',3=>'love',4=>'funny');
$reactionIcon=$reaction>0?'default_images/reaction/'.$reactionIcons[$reaction].'.svg':'default_images/reaction/love.svg';
$threadCount=isset($boom['thread_count'])?(int)$boom['thread_count']:0;
$commentSettings=rwsSettings()['diaries'];
$commentMax=max(20,min(500,(int)$commentSettings['comment_max_chars']));
$commentLineBreaks=rwsLineBreaksEnabled('diary')?1:0;
$classes=$isRoot?'rws-comment-card rws-root-comment':'rws-reply-card rws-mini-reply';
if(!empty($boom['thread_hidden'])) $classes.=' rws-reply-hidden';
if($depth>0) $classes.=' rws-reply-depth-'.$depth;
$targetName=isset($boom['reply_to_name'])?(string)$boom['reply_to_name']:'';
if($targetName==='' && isset($boom['reply_to_user']) && (int)$boom['reply_to_user']>0){ $targetUser=userDetails((int)$boom['reply_to_user']); if(is_array($targetUser) && isset($targetUser['user_name'])) $targetName=(string)$targetUser['user_name']; }
?>
<div id="rws-comment-<?php echo $commentId; ?>" class="<?php echo $classes; ?>" data-comment-id="<?php echo $commentId; ?>" data-post-id="<?php echo $postId; ?>" data-comment-owner="<?php echo $commentOwner; ?>" data-comment-max="<?php echo $commentMax; ?>" data-comment-lines="<?php echo $commentLineBreaks; ?>">
  <div class="rws-comment-avatar get_info" data="<?php echo $commentOwner; ?>"><img src="<?php echo rwsH(myAvatar($boom['user_tumb'])); ?>" alt=""></div>
  <div class="rws-comment-main">
    <div class="rws-comment-head">
      <div class="rws-comment-author <?php echo myColor($boom); ?>"><?php echo rwsH($boom['user_name']); ?></div>
      <span class="rws-comment-date"><?php echo rwsH(rwsRelativeTime((int)$boom['reply_date'])); ?></span>
    </div>
    <?php if($targetName!==''){ ?><div class="rws-comment-reply-target">ردًا على <b><?php echo rwsH($targetName); ?></b></div><?php } ?>
    <div class="rws-comment-text" data-comment-text="<?php echo $commentId; ?>"><?php echo rwsDisplayText($boom,$boom['reply_content'],'diary'); ?></div>
    <div class="rws-comment-actions">
      <?php if($canReply){ ?><button type="button" class="rws-comment-action rws-comment-reply-btn" onclick="rwsToggleCommentReply(<?php echo $commentId; ?>,this)" aria-label="الرد"><i class="fa fa-reply"></i></button><?php } ?>
      <?php if($canReact){ ?>
      <div class="rws-comment-react-wrap">
        <button type="button" class="rws-comment-action rws-comment-react-btn" onclick="rwsToggleCommentReactions(<?php echo $commentId; ?>,this)" aria-label="التفاعل"><img src="<?php echo $reactionIcon; ?>" alt=""><span class="rws-comment-like-count"><?php echo (int)(isset($boom['reaction_count'])?$boom['reaction_count']:0); ?></span></button>
        <div class="rws-comment-reaction-picker" data-reply-id="<?php echo $commentId; ?>">
          <?php foreach($reactionIcons as $type=>$icon){ ?><button type="button" onclick="rwsReactToComment(<?php echo $commentId; ?>,<?php echo $type; ?>,this)" aria-label="تفاعل <?php echo $type; ?>"><img src="default_images/reaction/<?php echo $icon; ?>.svg" alt=""></button><?php } ?>
        </div>
      </div>
      <?php } ?>
      <div class="rws-comment-menu-wrap"><button type="button" class="rws-comment-dots" onclick="rwsToggleCommentMenu(this)" aria-label="خيارات التعليق"><i class="fa fa-ellipsis-h"></i></button>
        <div class="rws-comment-menu">
          <?php if($canReport){ ?><button type="button" onclick="rwsOpenReport('<?php echo $isRoot?'diary_comment':'diary_reply'; ?>',<?php echo $commentId; ?>)"><i class="fa fa-flag"></i> بلاغ</button><?php } ?>
          <?php if($canEdit){ ?><button type="button" onclick="rwsEditComment(<?php echo $commentId; ?>)"><i class="fa fa-pen"></i> تعديل</button><?php } ?>
          <?php if($canDelete){ ?><button type="button" onclick="rwsDeleteComment(<?php echo $commentId; ?>)"><i class="fa fa-trash"></i> حذف</button><?php } ?>
          <?php if(!$canEdit && !$canDelete && !$canReport){ ?><div class="rws-comment-menu-empty">لا توجد إجراءات متاحة</div><?php } ?>
        </div>
      </div>
    </div>
    <div class="rws-comment-reply-input" id="rws-comment-reply-input-<?php echo $commentId; ?>" style="display:none"><textarea maxlength="<?php echo $commentMax; ?>" data-rws-line-breaks="<?php echo $commentLineBreaks; ?>" placeholder="اكتب ردك…"></textarea><div><button type="button" onclick="rwsSendNestedReply(<?php echo $postId; ?>,<?php echo $commentId; ?>,this)">إرسال</button><button type="button" class="rws-comment-cancel" onclick="rwsToggleCommentReply(<?php echo $commentId; ?>,this)">إلغاء</button></div></div>
    <?php if($isRoot){ ?>
      <div class="rws-comment-thread" data-thread-root="<?php echo $commentId; ?>">
        <?php echo isset($boom['thread_html'])?$boom['thread_html']:''; ?>
        <?php if($threadCount>1){ ?><button type="button" class="rws-thread-more" onclick="rwsExpandThread(<?php echo $commentId; ?>,this)">عرض المزيد (<?php echo $threadCount-1; ?>)</button><?php } ?>
      </div>
    <?php } else { ?>
      <div class="rws-thread-children"><?php echo isset($boom['thread_html'])?$boom['thread_html']:''; ?></div>
    <?php } ?>
  </div>
</div>
