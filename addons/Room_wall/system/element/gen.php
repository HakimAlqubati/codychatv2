<?php
$ownerId=(int)$boom['news_poster'];
$isOwner=$ownerId===(int)$data['user_id'];
$canDelete=rwsCanAct('diary','delete',$ownerId);
$canEdit=rwsCanAct('diary','edit',$ownerId);
$canPin=rwsCanAct('diary','pin',$ownerId);
$collapsed=(int)$boom['static']===1;
$diaryRankMarkup=rwsRankMarkup($boom);
$diaryRankLabel=rwsRankLabel($boom);
$diaryRoomName=isset($boom['news_room_name'])?(string)$boom['news_room_name']:'';
$diaryTimeLabel=rwsRelativeTime((int)$boom['news_date']);
$diaryCommentSettings=rwsSettings()['diaries'];
$diaryCommentsEnabled=!empty($diaryCommentSettings['comments_enabled']) && (!isset($boom['news_show_replies']) || (int)$boom['news_show_replies']===1);
$diaryCommentMax=max(20,min(500,(int)$diaryCommentSettings['comment_max_chars']));
?>
<div id="boom_gen<?php echo (int)$boom['id']; ?>" data="<?php echo (int)$boom['id']; ?>" data-rws-diary="<?php echo (int)$boom['id']; ?>" data-show-replies="<?php echo isset($boom['news_show_replies'])?(int)$boom['news_show_replies']:1; ?>" data-show-likes="<?php echo isset($boom['news_show_likes'])?(int)$boom['news_show_likes']:1; ?>" class="gen_box blist post_element rws-diary-post <?php echo $collapsed?'rws-is-pinned':''; ?>">
  <div class="post_title">
    <div class="post_avatar get_info" data="<?php echo $ownerId; ?>"><img src="<?php echo myAvatar($boom['user_tumb']); ?>"/></div>
    <div class="bcell_mid hpad5 maxflow post_info"><p class="username text_small <?php echo myColor($boom); ?>"><?php echo rwsH($boom['user_name']); ?></p><p class="text_xsmall sub_date rws-post-rank"><?php echo $diaryRankMarkup; ?><span><?php echo rwsH($diaryRankLabel); ?></span></p><?php if($diaryRoomName!==''){ ?><p class="text_xsmall sub_date rws-post-room"><?php echo rwsH($diaryRoomName); ?></p><?php } ?><p class="text_xsmall sub_date rws-post-time" title="<?php echo rwsH(displayDate($boom['news_date'])); ?>"><?php echo rwsH($diaryTimeLabel); ?><?php if(!empty($boom['news_edited'])){ ?> · معدّل<?php } ?><?php if(!empty($boom['news_privacy'])){ ?> · <i class="fa fa-lock" title="للأصدقاء"></i><?php } ?></p></div>
    <div onclick="openPostOptionssw(this);" class="post_edit bcell_mid_center"><i class="fa fa-ellipsis-h"></i><div class="post_menu back_menu bshadow fmenu">
      <?php if(!isset($boom['news_show_likes']) || (int)$boom['news_show_likes']===1){ ?><div onclick="viewSxLikes(<?php echo (int)$boom['id']; ?>);" class="submenu_item submenu"><?php echo subMenu('heart',$lang['view_likes'],$lang['like_text']); ?></div><?php } ?>
      <?php if($canEdit){ ?><div onclick="rwsEditDiary(<?php echo (int)$boom['id']; ?>);" class="submenu_item submenu"><?php echo subMenu('edit','تعديل اليومية','تعديل محتوى اليومية'); ?></div><?php } ?>
      <?php if($canDelete){ ?><div onclick="rwsDiaryAction('diary_delete',<?php echo (int)$boom['id']; ?>);" class="submenu_item submenu"><?php echo subMenu('trash',$lang['delete'],$lang['delete_text']); ?></div><?php } ?>
      <?php if($canPin){ ?><div onclick="rwsDiaryAction('diary_pin',<?php echo (int)$boom['id']; ?>);" class="submenu_item submenu"><?php echo subMenu('thumb-tack',empty($boom['static'])?'تثبيت':'إلغاء التثبيت','تثبيت اليومية أعلى القائمة'); ?></div><?php } ?>
      <?php if(canReport() && !$isOwner){ ?><div onclick="rwsOpenReport('diary',<?php echo (int)$boom['id']; ?>);" class="submenu_item submenu"><?php echo subMenu('exclamation-circle',$lang['report'],$lang['report_text']); ?></div><?php } ?>
    </div></div>
    <?php if($collapsed){ ?><div class="rws-pin-indicator"><i class="fa fa-thumb-tack"></i></div><?php } ?>
  </div>
  <div class="rws-diary-body <?php echo $collapsed?'rws-collapsed':''; ?>" id="rws-diary-body-<?php echo (int)$boom['id']; ?>">
    <div class="post_content"><?php echo rwsDisplayText($boom,$boom['news_message'],'diary'); ?><?php echo boomPostFile($boom['news_file'],$boom['news_file_type']); ?></div>
  </div>
  <?php if($collapsed){ ?><button type="button" class="rws-expand-diary" onclick="rwsToggleDiary(<?php echo (int)$boom['id']; ?>,this)"><i class="fa fa-plus"></i> فتح المحتوى</button><?php } ?>
  <div class="post_control btauto">
    <?php if((!isset($boom['news_show_likes']) || (int)$boom['news_show_likes']===1) && rwsCanAct('diary','react',$ownerId)){ ?><div class="bcell_mid like_container swNewsLike<?php echo (int)$boom['id']; ?>"><?php echo getLikesgen($boom['id'],$boom['liked'],'gen'); ?></div><?php } ?>
    <?php if($diaryCommentsEnabled){ ?><div data="0" class="bcell_mid comment_count bcauto load_comment <?php echo ((int)$boom['reply_count']<1?'hidden':''); ?>" onclick="loadSxComment(this,<?php echo (int)$boom['id']; ?>);"><span id="nrepcounts<?php echo (int)$boom['id']; ?>"><?php echo (int)$boom['reply_count']; ?></span> <img class="comment_icon" src="default_images/icons/comment.svg"/></div><?php } ?>
  </div>
  <?php if($diaryCommentsEnabled && rwsCanAct('diary','reply',$ownerId)){ ?><div class="add_comment_zone ncmb<?php echo (int)$boom['id']; ?>"><div class="tpad10 reply_post"><form class="sx_reply_form rws-root-comment-form" data-id="<?php echo (int)$boom['id']; ?>"><textarea maxlength="<?php echo $diaryCommentMax; ?>" data-rws-line-breaks="<?php echo rwsLineBreaksEnabled('diary')?1:0; ?>" placeholder="<?php echo rwsH($lang['comment_here']); ?>" class="add_comment full_input rws-root-comment-field" aria-label="اكتب تعليقك"></textarea><button type="submit" class="rws-root-comment-submit" aria-label="إرسال التعليق"><i class="fa fa-paper-plane"></i></button></form></div></div><?php } ?>
  <?php if($diaryCommentsEnabled){ ?><div class="tpad10 ncmtboxwrap<?php echo (int)$boom['id']; ?>"><div class="ncmtbox ncmtbox<?php echo (int)$boom['id']; ?>"></div><div class="nmorebox nmorebox<?php echo (int)$boom['id']; ?>"></div><div class="clear"></div></div><?php } ?>
</div>
