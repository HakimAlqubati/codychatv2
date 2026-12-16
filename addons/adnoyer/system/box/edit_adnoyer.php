<?php
$load_addons = 'adnoyer';
require('../../../../system/config_addons.php');
if(!canManageAddons() || !isset($_POST['edit_adnoyer'])){ echo 0; die(); }
if(!adnoyerEnsureSchema()){ echo 0; die(); }
$id = (int)$_POST['edit_adnoyer'];
$stmt = $mysqli->prepare("SELECT a.*, COALESCE(r.reward_enabled,0) AS reward_enabled, COALESCE(r.reward_gold,10) AS reward_gold, COALESCE(r.notification_text,'') AS notification_text FROM boom_adnoyer a LEFT JOIN boom_adnoyer_rewards r ON r.adnoyer_id=a.adnoyer_id WHERE a.adnoyer_id=? LIMIT 1");
if(!$stmt){ echo 0; die(); }
$stmt->bind_param('i',$id); $stmt->execute(); $result=$stmt->get_result(); $adnoyer=$result?$result->fetch_assoc():false; $stmt->close();
if(!$adnoyer){ echo 0; die(); }
$title = htmlspecialchars($adnoyer['adnoyer_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$content = htmlspecialchars($adnoyer['adnoyer_content'], ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
$notify = htmlspecialchars($adnoyer['notification_text'] !== '' ? html_entity_decode($adnoyer['notification_text'], ENT_QUOTES, 'UTF-8') : 'حصلت على {gold} ذهب من مكافأة البوت', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="modal_content">
    <div class="setting_element">
        <p class="label"><?php echo $lang['adnoyer_title']; ?></p>
        <input id="adnoyer_title" class="full_input" type="text" maxlength="200" value="<?php echo $title; ?>" />
    </div>
    <div class="setting_element">
        <p class="label"><?php echo $lang['adnoyer_content']; ?></p>
        <textarea id="adnoyer_content" class="full_textarea large_textarea" maxlength="8000"><?php echo $content; ?></textarea>
        <div class="text_small sub_text">اكتب نص الرسالة ورابطك بصيغة HTML، مثلاً: &lt;a href="https://example.com"&gt;اضغط هنا&lt;/a&gt;</div>
    </div>
    <div class="setting_element">
        <label class="label"><input type="checkbox" id="adnoyer_reward_enabled" value="1" onchange="toggleAdnoyerReward();" <?php echo ((int)$adnoyer['reward_enabled']===1?'checked':''); ?>> تفعيل مكافأة الذهب لهذا المنشور</label>
    </div>
    <div id="adnoyer_reward_fields" class="<?php echo ((int)$adnoyer['reward_enabled']===1?'':'hide_zone'); ?>">
        <div class="setting_element">
            <p class="label">كمية الذهب التي يحصل عليها العضو عند الضغط على الرابط</p>
            <input id="adnoyer_reward_gold" class="full_input" type="number" min="1" max="1000000" value="<?php echo (int)$adnoyer['reward_gold']; ?>" />
        </div>
        <div class="setting_element">
            <p class="label">نص الإشعار الذي سيصل مع الذهب</p>
            <input id="adnoyer_reward_notify" class="full_input" type="text" maxlength="400" value="<?php echo $notify; ?>" />
            <div class="text_small sub_text">استخدم {gold} لإظهار كمية الذهب داخل الإشعار.</div>
        </div>
    </div>
</div>
<div class="modal_control">
    <button id="add_adnoyer" onclick="changeAdnoyer(<?php echo (int)$adnoyer['adnoyer_id']; ?>);" type="button" class="reg_button theme_btn"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>