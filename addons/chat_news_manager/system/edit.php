<?php
$load_addons = 'chat_news_manager';
require('../../../system/config_addons.php');
require_once __DIR__ . '/functions.php';
if (!cnmCanEditNews() || !isset($_POST['id'])) die();
$id = escape($_POST['id'], true);
$get = $mysqli->query("SELECT boom_news.*,boom_users.user_name,boom_users.user_tumb FROM boom_news JOIN boom_users ON boom_users.user_id=boom_news.news_poster WHERE boom_news.id='{$id}' LIMIT 1");
if (!$get || !$get->num_rows) die();
$news = cnmAttachNewsMeta($get->fetch_assoc());
$media = $news['news_file'] !== '' ? boomPostFile($news['news_file'], $news['news_file_type']) : '';
start();
?>
<div class="modal_content cnm-edit-modal">
    <div class="modal_title">تعديل المنشور</div>
    <div class="post_input_container">
        <div class="cnm-edit-owner text_small"><img src="<?php echo myAvatar($news['user_tumb']); ?>" alt=""> <span><?php echo $news['user_name']; ?></span></div>
        <div id="cnm_edit_news_form" data-boom="addons/chat_news_manager/system/action.php" name="cnm_save_news" data-id="<?php echo (int)$id; ?>">
            <textarea id="cnm_edit_news_data" onkeyup="textArea(this, 120);" maxlength="3000" spellcheck="false" placeholder="<?php echo $lang['type_something']; ?>" class="full_textarea form_data" name="content"><?php echo htmlspecialchars($news['news_message'], ENT_QUOTES, 'UTF-8'); ?></textarea>
            <input id="news_file_key" class="form_data" name="post_file" type="hidden" value="" />
            <?php if($media !== ''){ ?><label class="cnm-remove-media"><input class="form_data" type="checkbox" name="remove_media" value="1"> إزالة الوسائط الحالية عند الحفظ</label><?php } ?>
        </div>
        <div id="post_file_data" class="pad10 main_post_data tborder<?php echo $media === '' ? ' hidden' : ''; ?>" data-key=""><?php echo $media; ?></div>
        <div id="post_emo" class="post_emo_content hidden vpad5 back_box tborder"><?php echo listSmilies(4); ?></div>
    </div>
    <div class="main_post_control">
        <div class="main_post_item" onclick="showPostEmoticon();"><i class="fa-regular fa-face-smile"></i></div>
        <div class="main_post_item"><p id="news_trigger"><i class="fa fa-paperclip"></i></p><input id="news_file" class="boom_file_request" data-boom="action/file_news" name="acs_news_upload" data-trigger="news_trigger" data-max="fileMax" data-edit="1" data-newsid="<?php echo (int)$id; ?>" accept=".gif,.jpeg,.jpg,.png,.webp,.mp4,.webm" type="file" /></div>
        <div class="bcell_mid"></div>
        <div class="main_post_item boom_form_request" data-form="cnm_edit_news_form"><i class="fa fa-floppy-o default_color"></i> حفظ</div>
    </div>
</div>
<?php echo boomModal(clean(), 500); ?>
