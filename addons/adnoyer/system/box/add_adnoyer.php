<?php
$load_addons = 'adnoyer';
require('../../../../system/config_addons.php');
if(!canManageAddons()) die();
?>
<div class="modal_content">
    <div class="setting_element">
        <p class="label"><?php echo $lang['adnoyer_title']; ?></p>
        <input id="adnoyer_title" class="full_input" type="text" maxlength="200" />
    </div>
    <div class="setting_element">
        <p class="label"><?php echo $lang['adnoyer_content']; ?></p>
        <textarea id="adnoyer_content" class="full_textarea large_textarea" maxlength="8000"></textarea>
        <div class="text_small sub_text">اكتب نص الرسالة ورابطك بصيغة HTML، مثلاً: &lt;a href="https://example.com"&gt;اضغط هنا&lt;/a&gt;</div>
    </div>
    <div class="setting_element">
        <label class="label"><input type="checkbox" id="adnoyer_reward_enabled" value="1" onchange="toggleAdnoyerReward();"> تفعيل مكافأة الذهب لهذا المنشور</label>
    </div>
    <div id="adnoyer_reward_fields" class="hide_zone">
        <div class="setting_element">
            <p class="label">كمية الذهب التي يحصل عليها العضو عند الضغط على الرابط</p>
            <input id="adnoyer_reward_gold" class="full_input" type="number" min="1" max="1000000" value="10" />
        </div>
        <div class="setting_element">
            <p class="label">نص الإشعار الذي سيصل مع الذهب</p>
            <input id="adnoyer_reward_notify" class="full_input" type="text" maxlength="400" value="حصلت على {gold} ذهب من مكافأة البوت" />
            <div class="text_small sub_text">استخدم {gold} لإظهار كمية الذهب داخل الإشعار.</div>
        </div>
    </div>
</div>
<div class="modal_control">
    <button id="add_adnoyer" onclick="addAdnoyerData();" type="button" class="reg_button theme_btn"><?php echo $lang['add']; ?></button>
</div>