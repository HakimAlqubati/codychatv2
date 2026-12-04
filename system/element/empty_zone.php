<?php 
$add_id = '';
if(!empty($boom['id'])){ 
	$add_id = "id=\"{$boom['id']}\"";
}
 ?>
<div <?php echo $add_id; ?> class="empty_zone">
	<img class="empty_zone_icon <?php echo $boom['size']; ?>" src="default_images/icons/<?php echo $boom['icon']; ?>"/>
	<p class="empty_zone_text sub_text"><?php echo $boom['text']; ?></p>
</div>