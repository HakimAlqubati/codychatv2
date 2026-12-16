<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow($setting['can_mfilter'])){
	die();
}
start();
?>
<?php echo elementTitle($lang['manage_filter']); ?>
<div class="page_full">
	<div>		
		<div class="tab_menu">
			<ul>
				<li class="tab_menu_item tab_selected" data="filter_tab" data-z="word_filter"><?php echo $lang['word_filter']; ?></li>
				<li class="tab_menu_item" data="filter_tab" data-z="spam_filter"><?php echo $lang['spam_filter']; ?></li>
				<li class="tab_menu_item" data="filter_tab" data-z="username_filter"><?php echo $lang['name_filter']; ?></li>
				<li class="tab_menu_item" data="filter_tab" data-z="email_filter"><?php echo $lang['mail_filter']; ?></li>
			</ul>
		</div>
	</div>
	<div id="filter_tab">
		<div id="word_filter" class="tab_zone">
			<div class="page_element">
				<div id="add_word_form" data-boom="action/action_filter" name="acs_add_word" data-type="word" data-form-check="badword_source">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['add_word']; ?></p>
						<input id="badword_source" class="full_input form_data" name="word"/>
					</div>
				</div>
				<div class="tpad5">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="add_word_form"><?php echo $lang['save']; ?></button>
					<?php if(boomAllow(100)){ ?>
					<button type="button" class="reg_button default_btn boom_request" data-boom="box/action_word"><?php echo $lang['set_action']; ?></button>
					<?php } ?>
				</div>
			</div>
			<div class="page_element">
				<div id="badword_list">
					<?php echo listFilter('word'); ?>
				</div>
			</div>
		</div>
		<div id="spam_filter" class="tab_zone hide_zone">
			<div class="page_element">
				<div id="add_spam_form" data-boom="action/action_filter" name="acs_add_word" data-type="spam" data-form-check="spam_source">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['add_word']; ?></p>
						<input id="spam_source" class="full_input form_data" name="word"/>
					</div>
				</div>
				<div class="tpad5">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="add_spam_form"><?php echo $lang['save']; ?></button>					
					<?php if(boomAllow(100)){ ?>
					<button type="button" class="reg_button default_btn boom_request" data-boom="box/action_spam"><?php echo $lang['set_action']; ?></button>
					<?php } ?>
				</div>
			</div>
			<div class="page_element">
				<div id="spam_list">
					<?php echo listFilter('spam'); ?>
				</div>
			</div>
		</div>
		<div id="username_filter" class="tab_zone hide_zone">
			<div class="page_element">
				<div id="add_name_form" data-boom="action/action_filter" name="acs_add_word" data-type="username" data-form-check="name_source">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['add_word']; ?></p>
						<input id="name_source" class="full_input form_data" name="word"/>
					</div>
				</div>
				<div class="tpad5">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="add_name_form"><?php echo $lang['save']; ?></button>
				</div>
			</div>
			<div class="page_element">
				<div id="name_list">
					<?php echo listFilter('username'); ?>
				</div>
			</div>
		</div>
		<div id="email_filter" class="tab_zone hide_zone">
			<div class="page_element">
				<?php if(boomAllow(100)){ ?>
				<div class="setting_element ">
					<p class="label"><?php echo $lang['email_filter']; ?>  <?php echo createInfo('email_filter'); ?></p>
					<select id="set_email_filter" class="boom_change_request" data-boom="action/action_filter" name="sva_email_filter">
						<?php echo yesNo($setting['email_filter']); ?>
					</select>
				</div>
				<?php } ?>
				<div id="add_email_form" data-boom="action/action_filter" name="acs_add_word" data-type="email" data-form-check="email_source">
					<div class="setting_element ">
						<p class="label"><?php echo $lang['add_word']; ?></p>
						<input id="email_source" class="full_input form_data" name="word"/>
					</div>
				</div>
				<div class="tpad5">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="add_email_form"><?php echo $lang['save']; ?></button>
				</div>
			</div>
			<div class="page_element">
				<div id="email_list">
					<?php echo listFilter('email'); ?>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>