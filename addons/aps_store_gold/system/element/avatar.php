<div id="proav" class="profile_avatar" data-user="<?php echo (int)$boom['user_id']; ?>" data="<?php echo htmlspecialchars($boom['user_tumb'], ENT_QUOTES, 'UTF-8'); ?>">
    <div class="avatar_spin">
        <img data-fancybox class="avatar_profile" href="<?php echo myAvatar($boom['user_tumb']); ?>" src="<?php echo myAvatar($boom['user_tumb']); ?>" alt=""/>
    </div>
    <img class="state_profile" src="<?php echo userActive($boom); ?>" alt=""/>
    <?php if(canNote($boom) && !empty($boom['user_note'])){ ?>
    <img class="state_note" src="default_images/icons/note.svg" onclick="getNote(<?php echo (int)$boom['user_id']; ?>);" alt=""/>
    <?php } ?>
</div>
