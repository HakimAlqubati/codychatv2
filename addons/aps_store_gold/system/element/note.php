<?php if(canNote($boom) && !empty($boom['user_note'])){ ?>
<div class="lite_olay plevel_item plevel" onclick="getNote(<?php echo $boom['user_id']; ?>);">
	<img src="default_images/icons/note.svg"/>
</div>
<?php } ?>